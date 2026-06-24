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



if (isset($_POST['update'])) {

    try {

        $pdo->beginTransaction();

        // =====================================
        // 1. INPUTS
        // =====================================
        $staff_id = trim($_POST['designation']);
        $sal_date = $_POST['sal_date'] ?? date('Y-m-d');

        $salary_of = (new DateTime($sal_date))
            ->modify('-1 month')
            ->modify('first day of this month')
            ->format('Y-m-d');

        $salary_month = date('Y-m-01', strtotime($sal_date));

        $absent       = max(0, (int)($_POST['absent'] ?? 0));
        $half_day     = max(0, (float)($_POST['half_day'] ?? 0));
        $lwp          = max(0, (int)($_POST['lwp'] ?? 0));
        $recoverInput = max(0, (float)($_POST['recovery'] ?? 0));
        $overtime     = max(0, (float)($_POST['overtime'] ?? 0));
        $fine         = max(0, (float)($_POST['fine'] ?? 0));
        $fine_days    = max(0, (float)($_POST['fine_days'] ?? 0));

        $remarks      = $_POST['remarks'] ?? '';
        $service      = $_POST['service'] ?? '';
        $o_branch     = $_POST['o_branch'] ?? '';
        $adjustment   = $_POST['adjust'] ?? '';
        $ledger_name  = $_POST['head_of_account'] ?? "";

        // =====================================
        // 2. FETCH DOJ & DOL (Date of Leaving)
        // =====================================
        $stmt = $pdo->prepare("SELECT doj, d_o_l FROM adm_regist WHERE member_id = ?");
        $stmt->execute([$staff_id]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);

        $daysInMonth = 30; // Fixed 30-day architecture

        if ($emp) {
            $doj = (!empty($emp['doj']) && $emp['doj'] != '0000-00-00') ? new DateTime($emp['doj']) : null;
            $dol = (!empty($emp['d_o_l']) && $emp['d_o_l'] != '0000-00-00') ? new DateTime($emp['d_o_l']) : null;
            $salaryOf = new DateTime($salary_of);

            $start_day = 1;
            $end_day = 30;

            // Agar ishi mahine join kiya
            if ($doj && $doj->format('Y-m') === $salaryOf->format('Y-m')) {
                $start_day = (int)$doj->format('d');
            }

            // Agar ishi mahine chhod diya
            if ($dol && $dol->format('Y-m') === $salaryOf->format('Y-m')) {
                $end_day = (int)$dol->format('d');
                if ($end_day > 30) $end_day = 30; // Max 30 cap
            }

            // Calculate total active days
            if ($dol && $dol->format('Y-m') < $salaryOf->format('Y-m')) {
                $daysInMonth = 0; // Pura mahina chhod chuka hai
            } else {
                $daysInMonth = max(0, $end_day - $start_day + 1);
            }
        }

        // =====================================
        // 3. FETCH BASIC SALARY
        // =====================================
        $stmt = $pdo->prepare("SELECT salary FROM adm_salary WHERE staff_id = ?");
        $stmt->execute([$staff_id]);
        $basicSalary = (float)$stmt->fetchColumn();
        $actualsal = $basicSalary;
        if ($basicSalary <= 0) {
            throw new Exception("Salary structure not found");
        }

        // =====================================
        // 4. LOCK calc_salary
        // =====================================
        $stmt = $pdo->prepare("
            SELECT pf, esi, other_deduction
            FROM calc_salary
            WHERE staff_id = ?
              AND salary_month = ?
            FOR UPDATE
        ");
        $stmt->execute([$staff_id, $salary_month]);
        $ded = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ded) {
            throw new Exception("Salary record not found");
        }

        $pf    = (float)$ded['pf'];
        $esi   = (float)$ded['esi'];
        $other = (float)$ded['other_deduction'];

        // =====================================
        // 5. SALARY CALCULATION
        // =====================================
        $perDay = round($basicSalary / 30, 2);

        // Apply DOJ/DOL Day Cut
        if ($daysInMonth != 30) {
            $basicSalary = $daysInMonth * $perDay;
        }

        $attendanceCut =
            (max(0, $absent - $lwp) * $perDay) +
            (($half_day * 0.5) * $perDay);

        $fineCut = $fine + ($fine_days * $perDay);

        $paidSalary =
            $basicSalary
            - $attendanceCut
            - $fineCut
            - $pf
            - $esi
            - $other
            + ($overtime * $perDay);

        if ($paidSalary < 0) {
            $paidSalary = 0;
        }

        $basicSalary = round($basicSalary, 2);
        $paidSalary  = round($paidSalary, 2);

        // =====================================
        // 6. RECOVERY & CHRONOLOGICAL LEDGER REBUILD
        // =====================================
        $cutAmount = 0;
        if ($recoverInput > 0) {
            $cutAmount = min($recoverInput, $paidSalary);
            $paidSalary -= $cutAmount;
        }
        $paidSalary = round($paidSalary, 2);
        $total_recover = $cutAmount;

        // Step A: Sync current month's deduction with `emp_advance`
        $stmtFindAdv = $pdo->prepare("SELECT id FROM emp_advance WHERE emp_id = ? AND salary_month = ? AND adv_type = 'FS' LIMIT 1");
        $stmtFindAdv->execute([$staff_id, $salary_month]);
        $existing_adv_id = $stmtFindAdv->fetchColumn();

        if ($existing_adv_id) {
            if ($cutAmount > 0) {
                $pdo->prepare("UPDATE emp_advance SET cut = ?, updated_at = NOW() WHERE id = ?")->execute([$cutAmount, $existing_adv_id]);
            } else {
                $pdo->prepare("DELETE FROM emp_advance WHERE id = ?")->execute([$existing_adv_id]);
            }
        } elseif ($cutAmount > 0) {
            // 🔥 FIX: MySQL Strict Mode error 1364 ko rokne ke liye adv_amount, loan_due, total_due ko 0 set kiya gaya hai
            $pdo->prepare("
                INSERT INTO emp_advance 
                (emp_id, salary_month, adv_amount, cut, loan_due, total_due, total_recover, adv_type, advance_status, created_at) 
                VALUES (?, ?, 0, ?, 0, 0, 0, 'FS', 'RUNNING', NOW())
            ")->execute([$staff_id, $salary_month, $cutAmount]);
        }

        // Date-wise Ledger Rebuild (Fixes Backdated Entries)
        $stmtAll = $pdo->prepare("
            SELECT id, adv_amount, cut
            FROM emp_advance
            WHERE emp_id = ? AND adv_type = 'FS'
            ORDER BY COALESCE(adv_date, salary_month) ASC, id ASC
        ");
        $stmtAll->execute([$staff_id]);
        $advances = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        $running_due = 0;
        $running_recover = 0;

        foreach ($advances as $adv) {
            $running_due += (float)$adv['adv_amount'];
            $running_due -= (float)$adv['cut'];
            $running_recover += (float)$adv['cut'];

            if ($running_due < 0) $running_due = 0;

            $status = ($running_due == 0) ? 'COMPLETED' : 'RUNNING';

            $pdo->prepare("UPDATE emp_advance SET total_due = ?, total_recover = ?, advance_status = ? WHERE id = ?")
                ->execute([$running_due, $running_recover, $status, $adv['id']]);
        }
        $total_due = $running_due; 

        // =====================================
        // 7. UPDATE calc_salary
        // =====================================
        $stmt = $pdo->prepare("
            UPDATE calc_salary SET
                absent = :absent,
                half_day = :half_day,
                actual_salary = :actual_salary,
                paid_salary = :paid_salary,
                overtime = :overtime,
                fine = :fine,
                fine_days = :fine_days,
                cut = :cut,
                total_repay = :total_recover,
                rem_due = :total_due,
                remarks = :remarks,
                service = :service,
                o_branch = :o_branch,
                sal_date = :sal_date,
                adjustment = :adjustment,
                updated_at = NOW(),
                ledger_name = :ledger_code,
                salary_of = :salary_of
            WHERE staff_id = :staff_id
              AND salary_month = :salary_month
        ");

        $stmt->execute([
            ':absent' => $absent,
            ':half_day' => $half_day,
            ':actual_salary' => $actualsal,
            ':paid_salary' => $paidSalary,
            ':overtime' => $overtime,
            ':fine' => $fine,
            ':fine_days' => $fine_days,
            ':cut' => $cutAmount,
            ':total_recover' => $total_recover,
            ':total_due' => $total_due,
            ':remarks' => $remarks,
            ':service' => $service,
            ':o_branch' => $o_branch,
            ':sal_date' => $sal_date,
            ':adjustment' => $adjustment,
            ':staff_id' => $staff_id,
            ':salary_month' => $salary_month,
            ':ledger_code' => $ledger_name,
            ':salary_of' => $salary_of
        ]);

        $pdo->commit();

        header("Location: calc_salary.php");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Error: " . $e->getMessage());
    }
}


    if (isset($_POST['delete'])  && !empty($_POST['del_id']) ) {

  
        $del_id = $_POST['del_id'] ?? '';

        
        $delete_stmt = $pdo->prepare("DELETE FROM calc_salary WHERE id = :member_id");
        $delete_stmt->bindParam(':member_id', $del_id);

        try {
            $delete_stmt->execute();
            echo "<script>alert('Record deleted successfully!');</script>";
            header("Location: calc_salary.php");
            exit;
        } catch (PDOException $e) {
            echo "<pre>";
            echo "SQL ERROR: " . $e->getMessage() . "\n\n";
            print_r($delete_stmt->errorInfo());
            echo "</pre>";
            exit;
        }
    }

// Handle update request





if (isset($_POST['btnsubmit'])) {

   $staff_id = trim($_POST['designation']);
$sal_date = $_POST['sal_date'] ?? date('Y-m-d');

$salaryof = (new DateTime($sal_date))
            ->modify('-1 month')
            ->modify('first day of this month')
            ->format('Y-m-d');



/* ================= DOJ FETCH ================= */
$stmtDoj = $pdo->prepare("
    SELECT doj 
    FROM adm_regist 
    WHERE member_id = ?
");
$stmtDoj->execute([$staff_id]);
$emp = $stmtDoj->fetch(PDO::FETCH_ASSOC);

if (!$emp) {
    echo "<script>alert('Employee not found!'); history.back();</script>";
    exit;
}

$Doj = $emp['doj'];

if (!empty($Doj)) {

    $salYear  = date('Y', strtotime($sal_date));
    $salMonth = date('m', strtotime($sal_date));

    $dojYear  = date('Y', strtotime($Doj));
    $dojMonth = date('m', strtotime($Doj));

    // ❌ Block if salary month <= DOJ month
    if (
        ($salYear < $dojYear) ||
        ($salYear == $dojYear && $salMonth <= $dojMonth)
    ) {
        echo "<script>
            alert('Salary cannot be generated for this month because it falls on or before the employee\\'s Date of Joining.');
            history.back();
        </script>";
        exit;
    }
}
    // ================= DUPLICATE SALARY CHECK =================
    $stmt = $pdo->prepare("
        SELECT COUNT(id)
        FROM calc_salary
        WHERE staff_id = :staff_id
          AND YEAR(sal_date) = YEAR(:sal_date)
          AND MONTH(sal_date) = MONTH(:sal_date)
    ");
    $stmt->execute([
        ':staff_id' => $staff_id,
        ':sal_date' => $sal_date
    ]);

    if ($stmt->fetchColumn() > 0) {
        echo "<script>alert('Salary already made for this month!');history.back();</script>";
        exit;
    }

    try {
        $pdo->beginTransaction();

        // ================= INPUTS =================
        $ta           = (float)($_POST['ta'] ?? 0);
        $absent       = max(0, (int)($_POST['absent'] ?? 0));
        $half_day     = max(0, (float)($_POST['half_day'] ?? 0));
        $lwp          = max(0, (int)($_POST['lwp'] ?? 0));
        $recoverInput = max(0, (float)($_POST['recovery'] ?? 0));
        $overtime     = max(0, (float)($_POST['overtime'] ?? 0));
        $fine         = max(0, (float)($_POST['fine'] ?? 0));
        $fine_days    = max(0, (float)($_POST['fine_days'] ?? 0));
        $remark       = $_POST['remarks'] ?? '';
        $service      = trim($_POST['service'] ?? '');
        $branch_o     = trim($_POST['o_branch'] ?? '');
        $adjustment   = trim($_POST['adjust'] ?? '');
        $dv_no        = $_POST['dv_no'] ?? "";
$ledger_name   = $_POST['head_of_account'] ?? ""; 
        // ================= DOJ =================
        // $stmt = $pdo->prepare("SELECT doj FROM adm_regist WHERE member_id = ?");
        // $stmt->execute([$staff_id]);
        // $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $daysInMonth = 30;
      if (!empty($Doj)) {

    $doj = new DateTime($Doj);
    $salaryOf = new DateTime($salaryof ?? $salary_of); // insert/update safe

    if (
        $doj->format('Y') == $salaryOf->format('Y') &&
        $doj->format('m') == $salaryOf->format('m')
    ) {
        $daysInMonth = 30 - (int)$doj->format('d') + 1;
    }
}

        // ================= BASIC SALARY =================
        $month = date('Y-m-01', strtotime($sal_date));

        $stmt = $pdo->prepare("
            SELECT ar.salary, ads.pf, ads.esi, ads.other_deduction
            FROM adm_salary ar
            LEFT JOIN calc_salary ads 
              ON ar.staff_id = ads.staff_id 
             AND ads.sal_date = :salary_month
            WHERE ar.staff_id = :staff_id
            ORDER BY ads.id DESC
            LIMIT 1
        ");
        $stmt->execute([
            ':staff_id' => $staff_id,
            ':salary_month' => $month
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) throw new Exception('Salary not found');

        $basicSalary = (float)$row['salary'];
        $pf          = (float)$row['pf'];
        $esi         = (float)$row['esi'];
        $otherDed    = (float)$row['other_deduction'];

        $perDay = round($basicSalary / 30, 2);
        if ($daysInMonth != 30) {
            $basicSalary = $daysInMonth * $perDay;
        }

        $attendanceCut = (max(0, $absent - $lwp) + ($half_day * 0.5)) * $perDay;
        $fineCut       = $fine + ($fine_days * $perDay);

        $paidSalary =
            $basicSalary
            - $attendanceCut
            - $fineCut
            - $pf
            - $esi
            - $otherDed
            + ($overtime * $perDay)
            + $ta;

        if ($paidSalary < 0) $paidSalary = 0;

        // ================= RECOVERY VALIDATION =================
if ($recoverInput > 0 && $paidSalary < $recoverInput) {

    echo "<script>
        alert('Paid Salary is ₹{$paidSalary} which is less than Recovery Amount ₹{$recoverInput}. Please reduce recovery amount.');
        history.back();
    </script>";

    exit;
}
 if ($daysInMonth != 30) {
           $basicSalary = (float)$row['salary'];
        }
       // ======================================================
// =============== FIFO LOAN RECOVERY ===================
// ======================================================

$totalRecoverThisMonth = 0;
$remainingRecover      = $recoverInput;

if ($remainingRecover > 0 && $paidSalary > 0) {

    // All running loans FIFO
    $stmt = $pdo->prepare("
        SELECT loan_id
        FROM emp_advance
        WHERE emp_id = ?
          AND adv_type = 'FS'
        GROUP BY loan_id
        HAVING MAX(loan_due) > 0
        ORDER BY MIN(id) ASC
        FOR UPDATE
    ");
    $stmt->execute([$staff_id]);
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($loans as $loan) {

        if ($remainingRecover <= 0 || $paidSalary <= 0) break;

        $loanId = $loan['loan_id'];

        // Latest row of this loan
        $stmtLast = $pdo->prepare("
            SELECT loan_due, total_recover
            FROM emp_advance
            WHERE emp_id = ?
              AND loan_id = ?
            ORDER BY id DESC
            LIMIT 1
            FOR UPDATE
        ");
        $stmtLast->execute([$staff_id, $loanId]);
        $last = $stmtLast->fetch(PDO::FETCH_ASSOC);

        if (!$last) continue;

        $loanDue = (float)$last['loan_due'];
        if ($loanDue <= 0) continue;

        $cut = min($loanDue, $remainingRecover, $paidSalary);

        $newLoanDue = $loanDue - $cut;
        $newRecover = $last['total_recover'] + $cut;

       // -------- Get LAST total_due (Global Outstanding) --------
$stmtLastTotal = $pdo->prepare("
    SELECT total_due
    FROM emp_advance
    WHERE emp_id = ?
      AND adv_type = 'FS'
    ORDER BY id DESC
    LIMIT 1
    FOR UPDATE
");
$stmtLastTotal->execute([$staff_id]);
$lastTotalDue = (float)$stmtLastTotal->fetchColumn();

if (!$lastTotalDue) $lastTotalDue = 0;

// -------- Correct Global Total Due --------
$newTotalDue = $lastTotalDue - $cut;
if ($newTotalDue < 0) $newTotalDue = 0;

        // -------- Insert recovery row --------
        $stmtIns = $pdo->prepare("
            INSERT INTO emp_advance
            (emp_id, adv_date, salary_month, adv_amount, cut,
             loan_due, total_due, total_recover,
             adv_type, advance_status,
             created_at, adjustment, loan_id, debit_voucher_number)
            VALUES (?, NULL, ?, 0, ?, ?, ?, ?,
                    'FS', ?, NOW(), ?, ?, ?)
        ");
        $stmtIns->execute([
            $staff_id,
            $sal_date,
            $cut,
            $newLoanDue,
            $newTotalDue,
            $newRecover,
            ($newLoanDue == 0 ? 'COMPLETED' : 'RUNNING'),
            $adjustment,
            $loanId,
            $dv_no
        ]);

        $remainingRecover      -= $cut;
        $paidSalary            -= $cut;
        $totalRecoverThisMonth += $cut;
    }
}

        // ================= REMAINING DUE =================
        $stmt = $pdo->prepare("
            SELECT SUM(latest_due) FROM (
                SELECT MAX(loan_due) AS latest_due
                FROM emp_advance
                WHERE emp_id = ?
                  AND adv_type = 'FS'
                GROUP BY loan_id
            ) x
        ");
        $stmt->execute([$staff_id]);
        $remainingDue = (float)$stmt->fetchColumn();
        if (!$remainingDue) $remainingDue = 0;

//         $sal_date_obj = new DateTime($sal_date);
// $sal_date_obj->modify('-1 month');
// $sal_date = $sal_date_obj->format('Y-m-d');

        // ================= INSERT calc_salary =================
        $stmt = $pdo->prepare("
            INSERT INTO calc_salary
            (staff_id, salary_month, actual_salary, paid_salary,
             absent, half_day, overtime, fine, fine_days,
             pf, esi, other_deduction,
             cut, total_repay, rem_due,
             remarks, service, o_branch, sal_date,
             created_at, salary_status, adjustment, ta,ledger_name,salary_of)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),'UNPAID',?,?,?,?)
        ");
        $stmt->execute([
            $staff_id,
            $month,
            $basicSalary,
            $paidSalary,
            $absent,
            $half_day,
            $overtime,
            $fine,
            $fine_days,
            $pf,
            $esi,
            $otherDed,
            $totalRecoverThisMonth,
            $totalRecoverThisMonth,
            $remainingDue,
            $remark,
            $service,
            $branch_o,
            $sal_date,
            $adjustment,
            $ta,
            $ledger_name,
            $salaryof    
        ]);

        $pdo->commit();
        header("Location: calc_salary.php");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Transaction Failed: " . $e->getMessage());
    }
}

$id = $_GET['id'] ?? '';
$emp_rid = $_GET['emp_id'] ?? '';

$stmt = $pdo->prepare("
    SELECT
        cs.id AS row_id,
        cs.staff_id,
        cs.sal_date,
        cs.actual_salary,
        cs.paid_salary,
        cs.overtime,
        cs.absent,
        cs.half_day,
        cs.fine,
        cs.fine_days,
        cs.pf,
        cs.esi,
        cs.other_deduction,
        cs.cut,
        cs.remarks,
        cs.service,
        cs.o_branch,
        cs.lwp,
        cs.adjustment,
        cs.ta,
        cs.ledger_name,

        ar.full_name,
        ar.designation,
        ar.member_id,

        /* ===== TOTAL ACTIVE ADVANCE ===== */
        (
            SELECT IFNULL(SUM(ea1.adv_amount), 0)
            FROM emp_advance ea1
            WHERE ea1.emp_id = cs.staff_id
              AND ea1.advance_status IN ('PENDING','RUNNING')
        ) AS total_advance,

        /* ===== TOTAL RECOVER (LATEST ROW) ===== */
        (
            SELECT ea2.total_recover
            FROM emp_advance ea2
            WHERE ea2.emp_id = cs.staff_id
            ORDER BY ea2.id DESC
            LIMIT 1
        ) AS total_recover,

        /* ===== TOTAL DUE (LATEST ROW) ===== */
        (
            SELECT ea3.total_due
            FROM emp_advance ea3
            WHERE ea3.emp_id = cs.staff_id
            ORDER BY ea3.id DESC
            LIMIT 1
        ) AS total_due,

        /* ===== LOAN ID (LATEST ROW) ===== */
        (
            SELECT ea4.loan_id
            FROM emp_advance ea4
            WHERE ea4.emp_id = cs.staff_id
            ORDER BY ea4.id DESC
            LIMIT 1
        ) AS loan_id,

        /* ===== LOAN ID (LATEST ROW) ===== */
        (
            SELECT ea5.debit_voucher_number
            FROM emp_advance ea5
            WHERE ea5.emp_id = cs.staff_id
            ORDER BY ea5.id DESC
            LIMIT 1
        ) AS debit_voucher_number


    FROM calc_salary cs
    INNER JOIN adm_regist ar 
        ON ar.member_id = cs.staff_id

    WHERE cs.id = ?
    LIMIT 1
");

$stmt->execute([$id]);
$old = $stmt->fetch(PDO::FETCH_ASSOC);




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
            <div class="page-body-wrapper">


                <?php include 'employeesidepanelheader.php'; ?>


                <div class="main-panel">
                    <style>
                        .col-md-4 {
                            padding: 1rem;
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
                                            <form method="post" action="" id="form1" enctype="multipart/form-data" style="margin-bottom:10px;">
    <h2>Calculate Salary</h2>
    <hr>

    <div class="col-12"
         style="background:#fff;padding:30px;border:2px solid #fff;
                box-shadow:1px 3px 12px 4px #988f8f;
                display:flex;flex-wrap:wrap;justify-content:center;
                border-radius:10px;">

        <!-- EMPLOYEE (LOCKED IN UPDATE) -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Select Employee</b></label>
              <input 
    type="text" 
    name="designation" 
    id="designation" 
    class="form-control" 
    list="designationList"
    placeholder="-- Select / Type Designation --"
    value="<?= htmlspecialchars($old['staff_id'] ?? '') ?>"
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

        <!-- TOTAL RECOVER -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Total Recover Amount</b></label>
            <input type="number"
                   name="total_recover"
                   id="total_recover"
                   class="form-control"
                   value="<?= htmlspecialchars($old['total_recover'] ?? 0) ?>"
                   readonly>
        </div>

        <!-- TOTAL DUE -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Total Due Amount</b></label>
            <input type="number"
                   name="total_due"
                   id="total_due"
                   class="form-control"
                   value="<?= htmlspecialchars($old['total_due'] ?? 0) ?>"
                   readonly>
        </div>

         <!-- loan ID -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Loan Id</b></label>
            <input type="text"
                   name="loan_id"
                   id="loan_id"
                   class="form-control"
                   value="<?= htmlspecialchars($old['loan_id'] ?? "-") ?>"
                   readonly>
        </div>

        <!-- SALARY DATE -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Select Salary Date</b></label>
            <input type="date"
                   name="sal_date"
                   id="sal_date"
                   class="form-control"
                   value="<?= htmlspecialchars($old['sal_date'] ?? '') ?>"
                   required>
        </div>

        <!-- SERVICE -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Select Service</b></label>
            <select name="service" id="service" class="form-control" required>
                <option value="">-- Select Service --</option>
                <option value="admin" <?= (($old['service'] ?? '')=='admin')?'selected':'' ?>>Admin</option>
                <option value="marketing" <?= (($old['service'] ?? '')=='marketing')?'selected':'' ?>>Marketing</option>
            </select>
        </div>

        <!-- BRANCH -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Select Branch</b></label>
            <select name="o_branch" id="o_branch" class="form-control" required>
                <option value="">-- Select Branch --</option>
                <option value="DBG" <?= (($old['o_branch'] ?? '')=='DBG')?'selected':'' ?>>Darbhanga</option>
                <option value="jjp" <?= (($old['o_branch'] ?? '')=='jjp')?'selected':'' ?>>JJP</option>
            </select>
        </div>

        <!-- ABSENT -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Absent (in days)</b></label>
            <input type="number"
                   name="absent"
                   id="absent"
                   class="form-control"
                   value="<?= htmlspecialchars($old['absent'] ?? '') ?>"
                   required>
        </div>

        <!-- HALF DAY -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Half Day (in days)</b></label>
            <input type="number"
                   name="half_day"
                   id="half_day"
                   class="form-control"
                   value="<?= htmlspecialchars($old['half_day'] ?? '') ?>"
                   required>
        </div>

        <!-- LWP -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>LWP</b></label>
            <input type="number"
                   name="lwp"
                   id="lwp"
                   class="form-control"
                   value="<?= htmlspecialchars($old['lwp'] ?? 1) ?>">
        </div>

         <!-- Travel Allowance(TA) -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>TA</b></label>
            <input type="number"
                   name="ta"
                   id="ta"
                   class="form-control"
                   value="<?= htmlspecialchars($old['ta'] ?? 0) ?>">
        </div>

        

        <!-- OVERTIME -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Overtime (in days)</b></label>
            <input type="number"
                   name="overtime"
                   id="overtime"
                   class="form-control"
                   value="<?= htmlspecialchars($old['overtime'] ?? '') ?>">
        </div>

        <!-- FINE -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Fine (in Rs.)</b></label>
            <input type="number"
                   name="fine"
                   id="fine"
                   class="form-control"
                   value="<?= htmlspecialchars($old['fine'] ?? '') ?>">
        </div>

        <!-- FINE DAYS -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Fine (in Days)</b></label>
            <input type="text"
                   name="fine_days"
                   id="fine_days"
                   class="form-control"
                   value="<?= htmlspecialchars($old['fine_days'] ?? '') ?>">
        </div>

        <!-- RECOVERY INPUT -->
        <div class="col-12 col-md-3 mb-3" id="recoveryp">
            <label><b>Recovery (in Rs.)</b></label>
            <input type="number"
                   name="recovery"
                   id="recovery"
                   class="form-control"
                   value="<?= htmlspecialchars($old['cut'] ?? '') ?>">
            <span id="rec_msg"></span>
        </div>

            <!-- Ledger name-->
        
<?php
// Ledger List (Only those not full)
$ledgerStmt = $pdo->prepare("SELECT ledger_code,ledger_name FROM tbl_ledger WHERE ledger_status != 'full' ORDER BY ledger_name ASC");
$ledgerStmt->execute();
$ledgerList = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="col-md-3">
<label><b>Head of Account</b></label>
<input type="text" 
       name="head_of_account" 
       list="ledgerList"
       value="<?= $old['ledger_name'] ?? '' ?>" 
       class="form-control" 
       autocomplete="off"
       placeholder="Select Ledger Name"
       required>

<datalist id="ledgerList">
    <?php foreach($ledgerList as $ledger){ ?>
        <option value="<?= htmlspecialchars($ledger['ledger_code']) ?>"><?= htmlspecialchars($ledger['ledger_name']) ?></option>
    <?php } ?>
</datalist>
</div>

          <!-- Adjustment -->
        <div class="col-12 col-md-3 mb-3" id="adjustp">
    <label><b>Adjustment Type</b></label>
    <select name="adjust" id="adjust" class="form-control" >
        <option value="">-- Select Adjustment Type --</option>
        <option value="">NO Advance</option>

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

        <!-- REMARKS -->
        <div class="col-12 col-md-3 mb-3">
            <label><b>Remarks</b></label>
            <input type="text"
                   name="remarks"
                   id="remarks"
                   class="form-control"
                   value="<?= htmlspecialchars($old['remarks'] ?? '') ?>">
        </div>

        <!-- SUBMIT -->
 <?php if (empty($_GET['id'])): ?>
    <div class="col-12 col-md-3 mb-3">
        <input type="submit"
               value="Calculate Salary"
               class="form-control btn btn-success"
               name="btnsubmit"
               style="margin-top:32px;">
    </div>
<?php else: ?>
    <div class="col-12 col-md-3 mb-3">
        <input type="submit"
               value="Update"
               class="form-control btn btn-primary"
               name="update"
               style="margin-top:32px;">
    </div>
<?php endif; ?>
    </div>
</form>

                                            <h2 style="margin-top: 30px;">Edit Salary</h2>
                                            <hr>
                                            <div class="col-12" style="background:#fff;padding:30px;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f; display:flex; flex-wrap:wrap; justify-content:center; border-radius:10px;">


                                                <div class="container mt-4 overflow-auto">
                                                   
                                                    <div id="bulkActions" class="mb-2 d-flex align-items-center gap-3 col-12">
                                                        <button class="btn btn-danger  col-2 mb-3" id="markAllPaid">
        Mark All as PAID
    </button> 
    <button class="btn btn-success col-2 mb-3" id="markPaid">
        Mark Selected as PAID
    </button>
</div>
                                                   <table id="staffTable" class="table table-bordered table-striped w-auto">
    <thead>
        <tr>
            <th class="d-none">ID</th>
            <th>
    <input type="checkbox" id="checkAll">
</th>
            <th>Action</th>
            <th>Employee ID</th>
            <th>Employee Name</th>
            <th>Designation</th>

            <th>Salary Date</th>
            <th>Actual Salary</th>
            <th>Paid Salary</th>

            <th>Overtime (Days)</th>
            <th>Absent</th>
            <th>Half Day</th>

            <th>Fine (₹)</th>
            <th>Fine Days</th>

            <th>PF</th>
            <th>ESI</th>
            <th>Other Deduction</th>

            <th>Ledger Name</th>
            <th>Adjustment Type</th>
            <th>Total Advance</th>
            <th>Recovery (This Month)</th>
            <th>Total Recover</th>
            <th>Total Due</th>
        </tr>
    </thead>

    <tbody>
        <?php

$stmt = $pdo->prepare("
SELECT
    cs.id,
    ar.member_id,
    ar.full_name,
    ar.designation,

    cs.salary_status,
    cs.sal_date,
    cs.actual_salary,
    cs.paid_salary,
    cs.overtime,
    cs.absent,
    cs.half_day,
    cs.fine,
    cs.fine_days,
    cs.pf,
    cs.esi,
    cs.other_deduction,
    cs.cut,
    cs.adjustment,


    tl.ledger_name, 

    -- ✅ emp_rid (salary month recovery row id)
    (
        SELECT ea.id
        FROM emp_advance ea
        WHERE ea.emp_id = cs.staff_id
          AND ea.adv_type = 'FS'
          AND ea.salary_month = cs.sal_date
        ORDER BY ea.id DESC
        LIMIT 1
    ) AS emp_rid,

    -- ✅ Total FS Advance till this salary date
    (
        SELECT IFNULL(SUM(ea1.adv_amount),0)
        FROM emp_advance ea1
        WHERE ea1.emp_id = cs.staff_id
          AND ea1.adv_type = 'FS'
          AND ea1.adv_date <= cs.sal_date
    ) AS total_advance,

    -- ✅ Total FS Recovery till this salary date
    (
        SELECT IFNULL(SUM(ea2.cut),0)
        FROM emp_advance ea2
        WHERE ea2.emp_id = cs.staff_id
          AND ea2.adv_type = 'FS'
          AND ea2.salary_month <= cs.sal_date
    ) AS total_recover,

    -- ✅ Running Total Due (Advance - Recover till that date)
    (
        (
            SELECT IFNULL(SUM(ea1.adv_amount),0)
            FROM emp_advance ea1
            WHERE ea1.emp_id = cs.staff_id
              AND ea1.adv_type = 'FS'
              AND ea1.adv_date <= cs.sal_date
        )
        -
        (
            SELECT IFNULL(SUM(ea2.cut),0)
            FROM emp_advance ea2
            WHERE ea2.emp_id = cs.staff_id
              AND ea2.adv_type = 'FS'
              AND ea2.salary_month <= cs.sal_date
        )
    ) AS total_due

FROM calc_salary cs

INNER JOIN adm_regist ar
    ON ar.member_id = cs.staff_id

LEFT JOIN tbl_ledger tl
    ON tl.ledger_code = cs.ledger_name

ORDER BY cs.sal_date DESC
");

$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// $stmt->execute();
// $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row):
            if ($row['salary_status'] == "PAID") continue;
        ?>
        <tr>
            <td class="d-none"><?= htmlspecialchars($row['id']) ?></td>

            <td>
    <input type="checkbox"
           class="row-check"
           value="<?= $row['id'] ?>">
</td>
            <td>
                
                 <a href="?id=<?= $row['id'] ?>?emp_id=<?= $row['emp_rid'] ?>"
                   class="btn btn-sm btn-primary fw-bold text-decoration-none">Edit</a>
                <a href="indv_salary.php?id=<?= $row['id'] ?>"
                   class="btn btn-sm btn-success fw-bold text-decoration-none">Print</a>
            </td>

            <td><?= htmlspecialchars($row['member_id']) ?></td>
            <td><?= htmlspecialchars($row['full_name']) ?></td>
            <td><?= htmlspecialchars($row['designation']) ?></td>

           <td>
    <?= !empty($row['sal_date'])
        ? htmlspecialchars(date('d-m-Y', strtotime($row['sal_date'])))
        : '-' ?>
</td>
            <td><?= number_format($row['actual_salary'], 2) ?></td>
            <td><?= number_format($row['paid_salary'], 2) ?></td>

            <td><?= htmlspecialchars($row['overtime']) ?></td>
            <td><?= $row['absent']==0?0:$row['absent']-1 ?></td>
            <td><?= htmlspecialchars($row['half_day']) ?></td>

            <td><?= number_format($row['fine'], 2) ?></td>
            <td><?= htmlspecialchars($row['fine_days']) ?></td>

            <td><?= number_format($row['pf'], 2) ?></td>
            <td><?= number_format($row['esi'], 2) ?></td>
            <td><?= number_format($row['other_deduction'], 2) ?></td>

             <td><?= htmlspecialchars($row['ledger_name']?? '-') ?></td>
            <td><?= htmlspecialchars($row['adjustment']?? '-') ?></td>
            <td><?= number_format($row['total_advance'], 2) ?></td>
            <td><?= number_format($row['cut'], 2) ?></td>
            <td><?= number_format((float)($row['total_recover'] ?? 0), 2) ?></td>
            <td><?= number_format((float)($row['total_due'] ?? 0), 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>



                                                </div>

                                            </div>
                                            <!-- //end -->
                                            <h2 style="margin-top: 30px;">Print Salary Sheet</h2>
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
                                                                <input type="hidden" id="modal_row_id" class="form-control" name="row">
                                                            </div>

                                                            <div class="mb-3">
                                                                <label>Due Amount</label>
                                                                <input type="number" id="modal_salary" class="form-control" name="salary" required>
                                                            </div>


                                                        </div>

                                                        <div class="modal-footer">

                                                            <button class="btn btn-success" type="submit" name="update">Update</button>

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
            <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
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

    const table = $('#staffTable').DataTable({
        pageLength: 25,
        order: [],
    });

    const markSelectedBtn = $('#markPaid');
    const markAllBtn      = $('#markAllPaid');

    // initially hide "Mark Selected"
    markSelectedBtn.hide();

    function toggleMarkSelectedBtn() {
        let checkedCount = $('.row-check:checked').length;
        if (checkedCount > 0) {
            markSelectedBtn.show();
        } else {
            markSelectedBtn.hide();
        }
    }

    /* =========================
       THEAD CHECKBOX (FIXED)
    ========================== */
    $('#staffTable thead').on('change', '#checkAll', function () {

        let isChecked = $(this).prop('checked');

        let rows = table.rows({ page: 'current' }).nodes();
        $('input.row-check', rows).prop('checked', isChecked);

        toggleMarkSelectedBtn();
    });

    /* =========================
       TBODY ROW CHECKBOX
    ========================== */
    $('#staffTable tbody').on('change', '.row-check', function () {

        let rows      = table.rows({ page: 'current' }).nodes();
        let total     = $('input.row-check', rows).length;
        let checked   = $('input.row-check:checked', rows).length;

        $('#checkAll').prop('checked', total === checked);

        toggleMarkSelectedBtn();
    });

    /* =========================
       DATATABLE DRAW RESET
    ========================== */
    table.on('draw', function () {
        $('#checkAll').prop('checked', false);
        markSelectedBtn.hide();
    });

    /* =========================
       MARK SELECTED AS PAID
    ========================== */
    $('#markPaid').on('click', function () {

        let ids = [];
        $('.row-check:checked').each(function () {
            ids.push($(this).val());
        });

        if (ids.length === 0) return;

        if (!confirm('Mark selected salary as PAID?')) return;

        $.ajax({
            url: 'mark_salary_paid.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ ids: ids }),
            success: function () {
                location.reload();
            }
        });
    });

    /* =========================
       MARK ALL AS PAID (PERMANENT)
       ⚠️ backend me month / filter lagana BEST
    ========================== */
    $('#markAllPaid').on('click', function () {

        if (!confirm('Mark ALL visible salaries as PAID?')) return;

        $.ajax({
            url: 'mark_salary_paid.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ mark_all: true }),
            success: function () {
                location.reload();
            }
        });
    });

});
</script>

            <script>
                $(document).ready(function() {

                    $('#designation').on('change', function() {

                        let member_id = $(this).val();
                        console.log(member_id);

                        if (member_id === '') {
                            return;
                        }

                        $.ajax({
                            url: 'check_recovery.php', // neeche file bana rahe hain
                            type: 'POST',
                            data: {
                                member_id: member_id
                            },
                            dataType: 'json',
                            success: function(res) {
                                console.log(res);

                                if (res.has_due == 1) {
                                    // loan / advance hai
                                    $('#recovery').prop('readonly', false);
                                    $('#rec_msg').html('');
                                } else {
                                    // koi loan / advance nahi
                                    $('#recovery').val('');
                                    $('#recovery').prop('readonly', true);
                                    $('#rec_msg').html(
                                        '<span style="color:red;">This employee doesn\'t have any loan/advance</span>'
                                    );

                                    $('#recoveryp').addClass('d-none');
                                     $('#adjustp').addClass('d-none');
                                     $('#dv_nop').addClass('d-none');
                                }
                            }
                        });

                    });

                });
            </script>
<script>
window.addEventListener('pageshow', function () {

    let designation = document.getElementById('designation');

    if (designation && designation.value.trim() !== '') {

        // Change event manually trigger karo
        designation.dispatchEvent(new Event('change'));
    }

});
</script>




            <script>
document.getElementById('designation').addEventListener('change', function () {

    let emp_id = this.value.trim();
    if (emp_id === '') {
        document.getElementById('total_recover').value = 0;
        document.getElementById('total_due').value = 0;
        return;
    }

    fetch('fetch_emp_advance.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'emp_id=' + encodeURIComponent(emp_id)
    })
    .then(res => res.json())
    .then(data => {
        console.log(data);
        
        document.getElementById('total_recover').value = data.total_recover ?? 0;
        document.getElementById('total_due').value = data.total_due ?? 0;
        document.getElementById('loan_id').value = data.loan_id ?? "-";
    })
    .catch(err => {
        console.error(err);
        document.getElementById('total_recover').value = 0;
        document.getElementById('total_due').value = 0;
         document.getElementById('loan_id').value = "-";
    });
});
</script>

            <script>
function printSalary() {
    let month = parseInt(document.getElementById('months').value);
    let year = parseInt(document.getElementById('years').value);

    

    let url = `print_salary.php?month=${month}&years=${year}`;
    window.open(url, '_blank');
}
</script>


            <script>
                $(document).ready(function() {

                    $('#staffTable').DataTable();

                    $('#staffTable').on('click', '.editBtn', function() {

                        //console.log("clicked");

                        let row = $(this).closest('tr'); // ✅ pehle declare
                        // ✅ ab use karo

                        let rowId = row.find('td:eq(0)').text();
                        let staffId = row.find('td:eq(1)').text();
                        let salary = row.find('td:eq(10)').text();

                        $('#modal_row_id').val(rowId);
                        $('#modal_staff_id').val(staffId);
                        $('#modal_salary').val(salary);

                        // Bootstrap 5 modal open
                        let modal = new bootstrap.Modal(document.getElementById('editModal'));
                        modal.show();
                    });

                });
            </script>



        </div>

        <div style="margin-left:250px">
            <span id="lblMsg"></span>
        </div>
        <style>
            #lblMsg {
                visibility: hidden;
            }
        </style>


</body>

</html>