<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";   // Make sure $pdo connection is here

if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("select * from tbl_hire where sponsor_id='$sponsorid' AND  sponsor_pass='$sponsorpass'");
    $select->execute();
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

// Redirect the user to the login page if they're not logged in
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}


if (isset($_POST['check_dv'])) {
   

    $dv = trim($_POST['debit_voucher_number']);

    $stmt = $pdo->prepare("
        SELECT id 
        FROM emp_advance 
        WHERE debit_voucher_number = ?
        LIMIT 1
    ");
    $stmt->execute([$dv]);

    if ($stmt->fetch()) {
        echo 'exists';
    } else {
        echo 'ok';
    }
    exit; // IMPORTANT
}


// ===============================
// HANDLE OD REPAYMENT (FIFO FIXED)
// ===============================

if (isset($_POST['btnsubmit'])) {

    try {

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        /* ================= INPUTS ================= */
        $emp_id        = $_POST['designation'] ?? null;
        $repay_amount  = (float)($_POST['repay_amount'] ?? 0);
        $adv_date      = $_POST['adv_date'] ?? date('Y-m-d');
        $adjustment    = $_POST['adjust'] ?? null;
        $debit_voucher = $_POST['debit_voucher_number'] ?? null;
        $extended_date = !empty($_POST['extended_date'])?$_POST['extended_date']:null;
        $repayment_date = !empty($_POST['repayment_date'])?$_POST['repayment_date']:null;





        if (empty($emp_id) || $repay_amount <= 0) {
            throw new Exception("Invalid input");
        }

        $remainingRecover = $repay_amount;

        /* =====================================================
           STEP 1: GET ALL RUNNING OD LOANS (FIFO ORDER)
        ===================================================== */

        $stmt = $pdo->prepare("
            SELECT loan_id
            FROM emp_advance
            WHERE emp_id = ?
              AND adv_type = 'OD'
            GROUP BY loan_id
            HAVING SUM(loan_due) > 0
            ORDER BY MIN(id) ASC
            FOR UPDATE
        ");

        $stmt->execute([$emp_id]);
        $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$loans) {
            throw new Exception("No running OD loan found");
        }

        /* =====================================================
           STEP 2: FIFO LOOP
        ===================================================== */

        foreach ($loans as $loan) {

            if ($remainingRecover <= 0) break;

            $loanId = $loan['loan_id'];

            // Get latest row of this loan
            $stmtLast = $pdo->prepare("
                SELECT id, loan_due, total_recover
                FROM emp_advance
                WHERE emp_id = ?
                  AND loan_id = ?
                  AND adv_type = 'OD'
                ORDER BY id DESC
                LIMIT 1
                FOR UPDATE
            ");

            $stmtLast->execute([$emp_id, $loanId]);
            $last = $stmtLast->fetch(PDO::FETCH_ASSOC);

            if (!$last) continue;

            $loanDue = (float)$last['loan_due'];
            if ($loanDue <= 0) continue;

            // FIFO cut
            $cut = min($loanDue, $remainingRecover);

            $newLoanDue = $loanDue - $cut;
            $newRecover = $last['total_recover'] + $cut;

            /* =====================================================
               STEP 3: CALCULATE CURRENT TOTAL OD DUE (LATEST ROW BASED)
            ===================================================== */

            $stmtTotal = $pdo->prepare("
                SELECT SUM(t.loan_due)
                FROM emp_advance t
                INNER JOIN (
                    SELECT loan_id, MAX(id) as max_id
                    FROM emp_advance
                    WHERE emp_id = ?
                      AND adv_type = 'OD'
                    GROUP BY loan_id
                ) latest
                ON t.id = latest.max_id
            ");

            $stmtTotal->execute([$emp_id]);
            $currentTotalDue = (float)$stmtTotal->fetchColumn();

            // Reduce only by cut amount (SAFEST METHOD)
            $newTotalDue = $currentTotalDue - $cut;

            if ($newTotalDue < 0) {
                $newTotalDue = 0;
            }

            /* =====================================================
               STEP 4: INSERT REPAYMENT ROW
            ===================================================== */

            $stmtInsert = $pdo->prepare("
                INSERT INTO emp_advance
                (
                    emp_id,
                    adv_date,
                    adv_amount,
                    debit_voucher_number,
                    adv_type,
                    cut,
                    total_recover,
                    total_due,
                    advance_status,
                    adjustment,
                    loan_id,
                    loan_due,
                    created_at,
                    updated_at,
                    repayment_date,
                    extended_date
                )
                VALUES
                (
                    ?, ?, 0, ?, 'OD',
                    ?, ?, ?,
                    ?, ?, ?, ?,
                    NOW(), NOW(),
                    ?, ?
                )
            ");

            $stmtInsert->execute([
                $emp_id,
                $adv_date,
                $debit_voucher,
                $cut,
                $newRecover,
                $newTotalDue,
                ($newLoanDue == 0 ? 'COMPLETED' : 'RUNNING'),
                $adjustment,
                $loanId,
                $newLoanDue,
                $repayment_date,
                $extended_date
            ]);

            $remainingRecover -= $cut;
        }

        $pdo->commit();

        header("Location: repayment_emp.php");
        exit;

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        echo "<pre style='color:red'>ERROR:\n" . $e->getMessage() . "</pre>";
        exit;
    }
}


if(isset($_GET['member_id'])) {
    $member_id = $_GET['member_id'];

    $stmt = $pdo->prepare("SELECT * FROM emp_advance WHERE id = ?");
    $stmt->execute([$member_id]);
    $old = $stmt->fetch(PDO::FETCH_ASSOC);
}


// Handle UPDATE request
if (isset($_POST['btnupdate'])) {

    try {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        /* ================= INPUTS ================= */
        $advance_id = (int)($_POST['id'] ?? 0);
        $emp_id     = $_POST['designation'] ?? null;
        $adv_date   = $_POST['adv_date'] ?? null;
        
        $adv_amount   = (float)($_POST['adv_amount'] ?? 0);
        $repay_amount = (float)($_POST['repay_amount'] ?? 0);

        $debit_voucher_number = $_POST['debit_voucher_number'] ?? null;
        $repay_stat = $_POST['repay_stat'] ?? null;

        $repayment_date = !empty($_POST['repayment_date']) ? $_POST['repayment_date'] : null;
        $extended_date  = !empty($_POST['extended_date'])  ? $_POST['extended_date']  : null;
        $adjustment     = $_POST['adjust'] ?? null;

        /* ================= VALIDATION ================= */
        if ($advance_id <= 0 || empty($emp_id) || empty($adv_date) || empty($repay_stat)) {
            throw new Exception("Invalid input");
        }

        if ($repay_amount < 0) {
            throw new Exception("Invalid repayment amount");
        }

        /* =====================================================
           FETCH PREVIOUS ROW (BASE DATA)
           ===================================================== */
        $prevStmt = $pdo->prepare("
            SELECT total_due, total_recover
            FROM emp_advance
            WHERE emp_id = :emp_id
              AND adv_type = 'OD'
              AND id < :id
            ORDER BY id DESC
            LIMIT 1
        ");
        $prevStmt->execute([
            ':emp_id' => $emp_id,
            ':id'     => $advance_id
        ]);

        $prev = $prevStmt->fetch(PDO::FETCH_ASSOC);

        $base_due     = $prev ? (float)$prev['total_due']     : 0;
        $base_recover = $prev ? (float)$prev['total_recover'] : 0;

        /* =====================================================
           OD RECALCULATION (EDIT MODE)
           ===================================================== */
        if ($repay_stat === 'Paid') {

            $total_recover  = $base_recover + $adv_amount;
            $total_due      = 0;
            $cut            = $adv_amount;
            $advance_status = 'COMPLETED';

        } elseif ($repay_stat === 'UnPaid') {

            $total_recover  = $base_recover;
            $total_due      = $base_due + $adv_amount;
            $cut            = 0;
            $repayment_date = null;
            $extended_date  = null;
            $advance_status = 'PENDING';

        } elseif ($repay_stat === 'Extend_date') {

            if (empty($extended_date)) {
                throw new Exception("Extended date required");
            }

            $total_recover  = $base_recover + $repay_amount;
            $total_due      = ($base_due + $adv_amount) - $repay_amount;

            if ($total_due < 0) {
                throw new Exception("Total due cannot be negative");
            }

            $cut            = $repay_amount;
            $advance_status = 'EXTENDED';

        } else {
            throw new Exception("Invalid repayment status");
        }

        /* =====================================================
           UPDATE CURRENT ROW ONLY
           ===================================================== */
        $stmt = $pdo->prepare("
            UPDATE emp_advance
            SET
                emp_id               = :emp_id,
                adv_date             = :adv_date,
                adv_amount           = :adv_amount,
                debit_voucher_number = :dv_no,
                cut                  = :cut,
                repayment_date       = :repayment_date,
                total_recover        = :total_recover,
                total_due            = :total_due,
                advance_status       = :advance_status,
                adjustment           = :adjustment,
                extended_date        = :extended_date,
                updated_at           = NOW()
               
            WHERE id = :id
              AND adv_type = 'OD'
        ");

        $stmt->execute([
            ':emp_id'         => $emp_id,
            ':adv_date'       => $adv_date,
            ':adv_amount'     => $adv_amount,
            ':dv_no'          => $debit_voucher_number,
            ':cut'            => $cut,
            ':repayment_date' => $repayment_date,
            ':total_recover'  => $total_recover,
            ':total_due'      => $total_due,
            ':advance_status' => $advance_status,
            ':adjustment'     => $adjustment,
            ':extended_date'  => $extended_date,
            ':id'             => $advance_id
            
        ]);

        $pdo->commit();
        header("Location: repayment_emp.php");
        exit;

    } catch (Exception $e) {

        $pdo->rollBack();
        echo "<pre style='color:red'>ERROR:\n" . $e->getMessage() . "</pre>";
        exit;
    }
}



if (isset($_POST['btndelete'])) {

    try {

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        $id = (int)$_POST['del_id'];

        /* ================= CURRENT ROW ================= */
        $stmt = $pdo->prepare("
            SELECT emp_id
            FROM emp_advance
            WHERE id = ?
              AND advance_status != 'DELETED'
        ");
        $stmt->execute([$id]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$current) {
            throw new Exception('Record not found');
        }

        $emp_id = $current['emp_id'];

        /* =================================================
           🔒 CHECK: IS THERE ANY ROW AFTER THIS ID?
           ================================================= */
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM emp_advance
            WHERE emp_id = ?
              AND id > ?
              AND advance_status != 'DELETED'
        ");
        $stmt->execute([$emp_id, $id]);
        $afterCount = (int)$stmt->fetchColumn();

        if ($afterCount > 0) {
            throw new Exception("❌ We can't delete this row. Newer entries exist.");
        }

        /* =================================================
           SAFE TO DELETE (SOFT DELETE)
           ================================================= */
        $del = $pdo->prepare("
            UPDATE emp_advance
            SET advance_status = 'DELETED',
                updated_at = NOW()
            WHERE id = ?
        ");
        $del->execute([$id]);

        $pdo->commit();

        header("Location: repayment_emp.php?msg=deleted");
        exit;

    } catch (Exception $e) {

        $pdo->rollBack();

        echo "<script>
            alert(" . json_encode($e->getMessage()) . ");
            window.history.back();
        </script>";
        exit;
    }
}

?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers
    </title>
  <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" type="text/css" href="../resources/js/select.dataTables.min.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/vendors/fullcalendar/fullcalendar.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link href="../assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themify-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script>
        function display_ct7() {
            var x = new Date();
            var ampm = x.getHours() >= 12 ? ' PM' : ' AM';
            var hours = x.getHours() % 12;
            hours = hours ? hours : 12;
            hours = hours.toString().length == 1 ? '0' + hours.toString() : hours;

            var minutes = x.getMinutes().toString();
            minutes = minutes.length == 1 ? '0' + minutes : minutes;

            var seconds = x.getSeconds().toString();
            seconds = seconds.length == 1 ? '0' + seconds : seconds;

            var month = (x.getMonth() + 1).toString();
            month = month.length == 1 ? '0' + month : month;

            var dt = x.getDate().toString();
            dt = dt.length == 1 ? '0' + dt : dt;

            var x1 = dt + "-" + month + "-" + x.getFullYear();
            x1 = x1 + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            document.getElementById('ct7').innerHTML = x1;
        }

        function startTime() {
            display_ct7();
            setInterval(display_ct7, 1000);
        }

        window.onload = startTime;
    </script>


    <link href="../css/jquery-ui.css" rel="stylesheet" type="text/css">
    <script src="../js/jquery-1.8.2.js" type="text/javascript"></script>
    <script src="../js/jquery-ui.js" type="text/javascript"></script>
    <script type="text/javascript">
        jQuery(function() {
            var date = new Date();
            var currentMonth = date.getMonth();
            var currentDate = date.getDate();
            var currentYear = date.getFullYear();

            jQuery("#").datepicker({
                dateFormat: 'dd/mm/yy',
                maxDate: new Date(currentYear - 18, currentMonth, currentDate),
                changeMonth: true,
                changeYear: true
            });
        });
    </script>

</head>

<body class="hold-transition skin-blue sidebar-mini">


    <div class="wrapper">
        <div class="container-scroller">
            
            <!-- partial -->
            <div class="page-body-wrapper ">


                <?php include 'employeesidepanelheader.php'; ?>


                <div class="main-panel">
                    <style>
                        .col-md-4 {
                            padding: 1rem 1rem 1rem 0rem;
                        }

                        .form-control {
                            margin-top: 7px;
                        }
                    </style>
                    <div class="">
                        <div class="">
                            <div class="card">
                                <div class="container" style="padding-top: 50px; padding-bottom: 50px;">
                                    <div class="row justify-content-center col-md-11">
                                        <div class="col-md-12">
                                           <form method="post" action="" id="form1" enctype="multipart/form-data" style="margin-bottom: 10px;">
    <h2><?= !empty($old) ? "Update Employee OD Repayment" : "Add Employee OD Repayment" ?></h2>
    <hr>
    <div class="col-12" style="background:#fff;padding:30px;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f; display:flex; flex-wrap:wrap; justify-content:center; border-radius:10px;">

    <input type="hidden" name="id" value="<?= htmlspecialchars($old['id']) ?>">
        <!-- Select Employee -->
        <div class="col-12 col-md-4">
            <label><b>Select Employee</b></label>
            <input 
    type="text" 
    name="designation" 
    id="designation" 
    class="form-control" 
    list="designationList"
    placeholder="-- Select / Type Designation --"
    value="<?= htmlspecialchars($old['emp_id'] ?? '') ?>"
    <?= !empty($old) ? 'readonly' : '' ?>
    required
>
            <datalist id="designationList">
                <?php 
                $stmt = $pdo->prepare("SELECT full_name,designation,member_id FROM adm_regist");
                $stmt->execute();
                $sponsor = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach($sponsor as $row):
                ?>
                    <option value="<?= htmlspecialchars($row['member_id']) ?>">
                        <?= htmlspecialchars($row['full_name']) ?> — <?= htmlspecialchars($row['designation']) ?>
                    </option>
                <?php endforeach; ?>
            </datalist>
        </div>

      
<!-- Advance Amount -->
        <div class="col-12 col-md-4">
            <label><b>Advance Date</b></label>
            <input type="date" name="adv_date" id="adv_date" class="form-control" 
                   value="<?= htmlspecialchars($old['adv_date'] ?? '') ?>" required>
        </div>

          <!-- Repayment Date -->
        <div class="col-12 col-md-4" id="repaymentDateDiv">
            <label><b>Repayment Date</b></label>
            <input type="date" name="repayment_date" id="repayment_date" class="form-control" 
                   value="<?= htmlspecialchars($old['repayment_date'] ?? '') ?>" placeholder="Enter Repayment Date">
        </div>

 <!-- loan ID -->
        <div class="col-12 col-md-4 mb-3">
            <label><b>Loan Id</b></label>
            <input type="text"
                   name="loan_id"
                   id="loan_id"
                   class="form-control"
                   value="<?= htmlspecialchars($old['loan_id'] ?? "-") ?>"
                   readonly>
        </div>




        <!-- total recover -->
          <div class="col-12 col-md-4">
            <label><b>Total Recover Amount</b></label>
            <input type="number" name="total_recover" id="total_recover" class="form-control" 
                   value="<?= htmlspecialchars($old['total_recover'] ?? '0') ?>" readonly>
        </div>

        <!-- total DUE -->
          <div class="col-12 col-md-4">
            <label><b>Total Due Amount</b></label>
            <input type="number" name="total_due" id="total_due" class="form-control" 
                   value="<?= htmlspecialchars($old['total_due'] ?? '0') ?>" readonly>
        </div>
      
       
        <!-- Advance Amount -->
        <div class="col-12 col-md-4">
            <label><b>Enter Advance Amount</b></label>
            <input type="number" name="adv_amount" id="adv_amount" class="form-control" 
                   value="<?= htmlspecialchars($old['adv_amount'] ?? '') ?>" required readonly>
        </div>

        <!-- Debit Voucher Number -->
      <div class="col-12 col-md-4">
    <label><b>Enter Debit Voucher Number</b></label>
    <input type="text" name="debit_voucher_number" id="debit_voucher_number"
           class="form-control mb-2"
           value="<?= htmlspecialchars($old['debit_voucher_number'] ?? '') ?>"
           required>

    <span id="dv_error" style="font-size:13px;" class="mt-5"></span>
</div>
 

         <!-- repayment Amount -->
        <div class="col-12 col-md-4">
            <label><b>Enter Repayment Amount</b></label>
            <input type="number" name="repay_amount" id="repay_amount" class="form-control" 
                   value="<?= htmlspecialchars($old['cut'] ?? '') ?>" required>
        </div>

         <div class="col-12 col-md-4 mb-3" id="adjustp">
    <label><b>Adjustment Type</b></label>
    <select name="adjust" id="adjust" class="form-control" >
        <option value="">-- Select Adjustment Type --</option>
        

        <option value="cash"
    <?= (($old['adjustment'] ?? '') === 'cash') ? 'selected' : '' ?>>
    Cash
</option>

        <?php
        $customers = $pdo->query("
            SELECT DISTINCT bank_name 
            FROM tbl_bank_details 
            WHERE member_id = 'JV000001'
            ORDER BY id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($customers as $row):
            $bank = $row['bank_name'];
        ?>
            <option value="<?= htmlspecialchars($bank) ?>"
    <?= (($old['adjustment'] ?? '') === $bank) ? 'selected' : '' ?>>
    <?= htmlspecialchars($bank) ?>
</option>
        <?php endforeach; ?>
    </select>
</div>

        <!-- Repayment status -->
<div class="col-12 col-md-4">
    <label><b>Repayment Status</b></label>
    <select name="repay_stat" id="repay_stat" class="form-control" required onchange="adv_type()">
        <option value="">-- Select Type --</option>
        <option value="Extend_date"
            <?= (isset($old['advance_status']) && $old['advance_status'] == 'EXTENDED') ? 'selected' : '' ?>>
            Extend
        </option>
        <option value="Paid"
            <?= (isset($old['advance_status']) && $old['advance_status'] == 'Paid') ? 'selected' : '' ?>>
            Paid
        </option>
        <option value="UnPaid"
            <?= (isset($old['advance_status']) && $old['advance_status'] == 'UnPaid') ? 'selected' : '' ?>>
            UnPaid
        </option>
    </select>
</div>

<!-- Extended Date -->
<div class="col-12 col-md-4 <?= (isset($old['advance_status']) && $old['advance_status'] == 'EXTENDED') ? '' : 'd-none' ?>"
     id="extendedDateDiv">
    <label><b>Extended Date</b></label>
    <input type="date" name="extended_date" id="extended_date"
           class="form-control"
           value="<?= htmlspecialchars($old['extended_date'] ?? '') ?>">
</div>


       

        <!-- Submit Button -->
        <div class="col-12 col-md-4">
            <input type="submit" value="<?= !empty($old) ? 'Update Repayment' : 'Add Repayment' ?>" 
                   class="form-control btn btn-primary" name="<?= !empty($old) ? 'btnupdate' : 'btnsubmit' ?>" 
                   style="margin-top:32px;">
        </div>
    </div>
</form>

                                            <h2 style="margin-top: 30px;">All Employee Advance Table</h2>
                                                    <hr>
                                                <div class="col-12" style="background:#fff;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f; display:flex; flex-wrap:wrap; justify-content:center; border-radius:10px;">

    <div class="container mt-4 overflow-auto">
        <table id="staffTable" class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Action</th>
            <th>Advance Status</th>
            <th>Loan ID</th>
            <th>Employee ID</th>
            <th>Employee Name</th>
            <th>Employee Designation</th>
            <th>Basic Salary</th>           
            <th>Advance Amount</th>
            <th>Extended Date</th>
            <th>Advance Date</th>
            <th>Debit Voucher No</th>
            <th>Repayment Type</th>
            <th>Adjustment</th>
            <th>Repayment Date</th>
            <th>Total Recover</th>
            <th>Due Amount</th>
            <th>Cut</th>
            
        </tr>
    </thead>
    <tbody>
        <?php
       $stmt = $pdo->prepare("
    SELECT 
        ar.full_name,
        ar.designation,
        ar.member_id,

        ads.*,

        sal.salary
      
    FROM adm_regist ar

    INNER JOIN emp_advance ads 
        ON ar.member_id = ads.emp_id

    LEFT JOIN adm_salary sal
        ON sal.staff_id = ar.member_id

    WHERE ads.advance_status IN ('RUNNING','PENDING','COMPLETED','EXTENDED')
   
    ORDER BY ads.id DESC
");

$stmt->execute();
$sponsor = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sponsor as $row):
            if($row['adv_type']=='OD'):
        ?>
        <tr>
            <td class="d-flex align-items-center justify-content-center">
                <a href="?member_id=<?= urlencode($row['id']) ?>"
                   class="btn btn-sm btn-primary text-decoration-none">
                    Edit
                </a>

                <form  method="post" class="mt-3">
        <input type="hidden" name="del_id" value="<?= $row['id'] ?>" />
        <input type="submit" class="btn btn-sm btn-danger" name="btndelete" value="Delete" />
        </form>
            </td>
            <td><?= htmlspecialchars($row['advance_status'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['loan_id'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['member_id']) ?></td>
            <td><?= htmlspecialchars($row['full_name']) ?></td>
            <td><?= htmlspecialchars($row['designation']) ?></td>
            <td><?= htmlspecialchars($row['salary'] ?? '') ?></td>
          
            <td><?= htmlspecialchars($row['adv_amount'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['extended_date'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['adv_date'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['debit_voucher_number'] ?? '') ?></td>

            <td><?= htmlspecialchars($row['adv_type'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['adjustment'] ?? '') ?></td>

            <td>
                <?= !empty($row['repayment_date']) 
                    ? date('d-m-Y', strtotime($row['repayment_date'])) 
                    : '' 
                ?>
            </td>
            <td><?= htmlspecialchars($row['total_recover'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['total_due'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['cut'] ?? '') ?></td>
           
        </tr>
        <?php endif; endforeach; ?>
    </tbody>
</table>
    </div>

</div>

                                                     <!-- //end -->
                                            <h2 style="margin-top: 30px;">Print Advance Sheet</h2>
                                            <hr>
                                            <div class="col-12 d-flex align-items-end " style="background:#fff;padding:30px;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f;  border-radius:10px;">

                                                <div class="col-12 col-md-3">
                                                    <label><b>Select Month</b></label>
                                                    <select name="month" id="months" class="form-control" required>
                                                        <option value="">-- Select Month --</option>
                                                        <option value="01">January</option>
                                                        <option value="02">February</option>
                                                        <option value="03">March</option>
                                                        <option value="04">April</option>
                                                        <option value="05">May</option>
                                                        <option value="06">June</option>
                                                        <option value="07">July</option>
                                                        <option value="08">August</option>
                                                        <option value="09">September</option>
                                                        <option value="10">October</option>
                                                        <option value="11">November</option>
                                                        <option value="12">December</option>
                                                    </select>
                                                </div>

                                                <div class="col-12 col-md-3">
                                                    <label><b>Select Year</b></label>
                                                    <select name="years" id="years" class="form-control" required>
                                                        <option value="">-- Select Year --</option>

                                                        <?php
                                                        $currentYear = date('Y'); // eg: 2026
                                                        for ($i = 0; $i < 5; $i++) {
                                                            $year = $currentYear - $i;
                                                        ?>
                                                            <option value="<?= $year ?>" <?= ($year == $currentYear) ? 'selected' : '' ?>>
                                                                <?= $year ?>
                                                            </option>
                                                        <?php
                                                        }
                                                        ?>
                                                    </select>
                                                </div>


                                                <div class="col-12 col-md-3">
                                                    <button type="button" onclick="printSalary()" class="form-control btn btn-success">
                                                        Print
                                                    </button>
                                                </div>

                                            </div>


                                            <div class="card mt-5">
    <div class="card-header fw-bold">
       <h2> Loan Id Details</h2>
    </div>

    <div class="card-body">

        <!-- Employee Search -->
        <div class="mb-3">
            <label class="form-label">Employee ID</label>
            <input type="text"
                   id="employeeSearch"
                   class="form-control col-4"
                   list="employeeList"
                   placeholder="Type Employee ID or Name">
            <datalist id="employeeList"></datalist>
        </div>

        <!-- Result Table -->
        <div class="table-responsive" id="loanTableWrapper" style="display:none;">
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>SL No</th>
                        <th>Loan ID</th>
                        <th>Loan Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="loanTableBody"></tbody>
            </table>
        </div>

    </div>
</div>

                                        </div>
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Update Salary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
<form method="post" action="">
            <div class="modal-body">
                <div class="mb-3">
                    <label>Staff ID</label>
                    <input type="text" id="modal_staff_id" class="form-control" name="designation" readonly>
                </div>

                <div class="mb-3">
                    <label>Salary</label>
                    <input type="number" id="modal_salary" class="form-control" name="salary" required>
                </div>
            </div>

            <div class="modal-footer">
                
                <button class="btn btn-success"  type="submit" name="update">Update</button>
                
            </div>
</form>
        </div>
    </div>
</div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include 'employee-footer.php'; ?>
                </div>


            </div>
            <a href="#" target="_blank">
                <!-- partial -->
            </a>
                 <!-- search box for options-->
                <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
                <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
                <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
                <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

                <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
                <!-- endinject -->
                <!-- Plugin js for this page -->
                <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
                <script src="../resources/vendors/select2/select2.min.js"></script>
                <!-- End plugin js for this page -->
                <!-- Plugin js for this page -->
                <script src="../resources/vendors/chart.js/Chart.min.js"></script>
                <script src="../resources/vendors/datatables.net/jquery.dataTables.js"></script>
                <script src="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.js"></script>
                <script src="../resources/js/dataTables.select.min.js"></script>
                <script src="../resources/js/custom.js"></script>
                <!-- End plugin js for this page -->
                <script src="../resources/vendors/moment/moment.min.js"></script>
                <script src="../resources/vendors/fullcalendar/fullcalendar.min.js"></script>

                <!-- inject:js -->
                <script src="../resources/js/off-canvas.js"></script>
                <script src="../resources/js/hoverable-collapse.js"></script>
                <script src="../resources/js/template.js"></script>
                <script src="../resources/js/settings.js"></script>
                <script src="../resources/js/todolist.js"></script>

                <script src="../resources/js/calendar.js"></script>
                <script src="../resources/js/tabs.js"></script>

                <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
                <!-- endinject -->
                <!-- Custom js for this page-->
                <script src="../resources/js/dashboard.js"></script>
                <script src="../resources/js/Chart.roundedBarCharts.js"></script>
                <!-- End custom js for this page-->
                <!-- Custom js for this page-->
                <script src="../resources/js/file-upload.js"></script>
                <script src="../resources/js/typeahead.js"></script>
                <script src="../resources/js/select2.js"></script>
                <!-- End custom js for this page-->

                <!-- plugin js for this page -->
                <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
                <script src="../resources/vendors/quill/quill.min.js"></script>
                <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
                <script src="../resources/js/editorDemo.js"></script>

                <!-- Custom js for this page-->
                <script src="../resources/js/data-table.js"></script>

                <script>
$(document).ready(function () {

    /* 🔹 Load employees into datalist */
    $.getJSON('fetch_employees.php', function (data) {
        let options = '';
        data.forEach(row => {
            options += `<option value="${row.member_id}" label="${row.full_name}"></option>`;
        });
        $('#employeeList').html(options);
    });

    /* 🔹 On employee select */
    $('#employeeSearch').on('change', function () {

        let memberId = $(this).val();
        if (!memberId) return;

        $.ajax({
            url: 'fetch_loan_details.php',
            type: 'POST',
            data: { member_id: memberId },
            dataType: 'json',
            success: function (res) {

                let tbody = '';
                let i = 1;

                if (res.length === 0) {
                    $('#loanTableWrapper').hide();
                    alert('No loan record found');
                    return;
                }

                res.forEach(row => {
                    tbody += `
                        <tr>
                            <td>${i++}</td>
                            <td>${row.loan_id}</td>
                            <td>${row.advance_status}</td>
                            <td>
                                <a href="loan_details.php?loan_id=${row.loan_id}"
                                   class="btn btn-sm btn-primary">
                                    See Details
                                </a>
                            </td>
                        </tr>
                    `;
                });

                $('#loanTableBody').html(tbody);
                $('#loanTableWrapper').show();
            }
        });
    });

});


/* 🔁 Handle browser back cache issue */
window.addEventListener("pageshow", function (event) {

    if (event.persisted || performance.getEntriesByType("navigation")[0].type === "back_forward") {

        // Reset input
        $('#employeeSearch').val('');

        // Hide table
        $('#loanTableWrapper').hide();
        $('#loanTableBody').html('');
    }
});
</script>













            

<script>
$(document).ready(function () {

    $('#staffTable').DataTable();

    $('#staffTable').on('click', '.editBtn', function () {

        //console.log("clicked");

        let row = $(this).closest('tr'); // ✅ pehle declare
                     // ✅ ab use karo

        let staffId = row.find('td:eq(0)').text();
        let salary  = row.find('td:eq(3)').text();

        $('#modal_staff_id').val(staffId);
        $('#modal_salary').val(salary);

        // Bootstrap 5 modal open
        let modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
    });



  
});


</script>

   <script>
                function printSalary() {
                    let month = document.getElementById('months').value;
                    let year = document.getElementById('years').value;
                    console.log(month);

                    if (month === '') {
                        alert('Please select month');
                        return;
                    }


                    let url = `print_advance1.php?month=${month}&years=${year}`;

                    window.open(url, '_blank');
                }
            </script>





<script>
document.getElementById('designation').addEventListener('change', function () {

    let emp_id = this.value.trim();
    if (emp_id === '') {
        document.getElementById('total_recover').value = 0;
        document.getElementById('total_due').value = 0;
        return;
    }

    fetch('fetch_emp_advance1.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'emp_id=' + encodeURIComponent(emp_id)
    })
    .then(res => res.json())
    .then(data => {
        console.log(data);
        
        document.getElementById('total_recover').value = data.total_recover ?? 0;
        document.getElementById('total_due').value = data.total_due ?? 0;
         document.getElementById('adv_date').value = data.advance_date;
         document.getElementById('repayment_date').value = data.repayment_date;
         document.getElementById('loan_id').value = data.loan_id ?? "-";
        document.getElementById('adv_amount').value = data.advance_amount ?? 0;
    })
    .catch(err => {
        console.error(err);
        document.getElementById('total_recover').value = 0;
        document.getElementById('total_due').value = 0;
    });
});
</script>



<script>
   document.addEventListener("DOMContentLoaded", function () {

    document.getElementById("adv_type").addEventListener("change", adv_type);

});
function adv_type() {
    var repayType = document.getElementById("repay_stat").value;
    var repaymentDateDiv = document.getElementById("extendedDateDiv");

    if (repayType === "Extend_date") {
        repaymentDateDiv.classList.remove("d-none");
    } else {
        repaymentDateDiv.classList.add("d-none");
    }
}

// page load pe bhi check ho (edit case)
document.addEventListener("DOMContentLoaded", adv_type);
</script>

<script>
document.getElementById('debit_voucher_number').addEventListener('keyup', function () {
    let dv = this.value.trim();
    let errorSpan = document.getElementById('dv_error');

    if (dv === '') {
        errorSpan.innerHTML = '';
        return;
    }

    let xhr = new XMLHttpRequest();
    xhr.open("POST", "", true); // same page
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

    xhr.onload = function () {
        if (this.status === 200) {
            if (this.responseText === 'exists') {
                errorSpan.innerHTML = '❌ Debit Voucher Number already exists';
                errorSpan.style.color = 'red';
            } else {
                errorSpan.innerHTML = '✅ Debit Voucher Number available';
                errorSpan.style.color = 'green';
            }
        }
    };

    xhr.send("check_dv=1&debit_voucher_number=" + encodeURIComponent(dv));
});
</script>

 </div>

            <div style="margin-left:0px">
                <span id="lblMsg"></span>
            </div>
            <style>
                #lblMsg {
                    visibility: hidden;
                }
            </style>


</body>

</html>