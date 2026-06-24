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


// Check & Create Upload Directories
$upload_dir = '/uploads/agreements/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// =======================================================
// 🔥 AUTO MIGRATION: Table me 4 naye columns automatically jodein
// =======================================================
$check_cols = $pdo->query("SHOW COLUMNS FROM `tbl_cust_agreement` LIKE 'stamp_amount'")->fetch();
if (!$check_cols) {
    $pdo->exec("ALTER TABLE `tbl_cust_agreement` 
        ADD `stamp_amount` DECIMAL(15,2) NULL AFTER `sqft`,
        ADD `receiver_name_relation` VARCHAR(255) NULL AFTER `stamp_amount`,
        ADD `receiver_mobile` VARCHAR(20) NULL AFTER `receiver_name_relation`,
        ADD `receiver_alt_mobile` VARCHAR(20) NULL AFTER `receiver_mobile`");
}

/* ===================================
   AJAX: FETCH PASSBOOKS & SQFT
=================================== */
if (isset($_POST['action'])) {

    // 1. Fetch Passbooks by Customer ID
    if ($_POST['action'] === 'fetch_passbooks') {
        $customer_id = trim($_POST['customer_id']);
        try {
            $stmt = $pdo->prepare("SELECT DISTINCT passbook_no FROM receipt_vouchers WHERE customer_id = ? AND passbook_no != ''");
            $stmt->execute([$customer_id]);
            $passbooks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => $passbooks]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
        exit;
    }

    // 2. Fetch Sqft & Plot No by Passbook No
    if ($_POST['action'] === 'fetch_sqft') {
        $passbook_no = trim($_POST['passbook_no']);
        try {
            // Get transaction_id from receipt, then actual_sqft from tbl_sales, and plot_no from tbl_plots
            $stmt = $pdo->prepare("
                SELECT s.actual_sqft, (SELECT GROUP_CONCAT(unit_number SEPARATOR ', ') FROM tbl_plots p WHERE p.transaction_id = rv.transaction_id) as plot_nos 
                FROM receipt_vouchers rv 
                JOIN tbl_sales s ON rv.transaction_id COLLATE utf8mb4_general_ci = s.transaction_id COLLATE utf8mb4_general_ci 
                WHERE rv.passbook_no = ? LIMIT 1
            ");
            $stmt->execute([$passbook_no]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'sqft' => $res['actual_sqft'] ?: '0', 'plot_nos' => $res['plot_nos'] ?: '-']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
        exit;
    }

    // 3. Delete Agreement
    if ($_POST['action'] === 'delete_agreement') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM tbl_cust_agreement WHERE id = ?");
        if ($stmt->execute([$id])) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }
}

/* ===================================
   SAVE / UPDATE AGREEMENT DATA
=================================== */
if (isset($_POST['save_agreement'])) {
    $edit_id = $_POST['edit_id'] ?? '';
    $customer_id = $_POST['customer_id'];
    $passbook_no = $_POST['passbook_no'];
    $phase_id = $_POST['phase_id'];
    $sqft = $_POST['sqft'];
    
    // 🔥 New Fields
    $stamp_amount = !empty($_POST['stamp_amount']) ? $_POST['stamp_amount'] : null;
    $receiver_name_relation = $_POST['receiver_name_relation'] ?? '';
    $receiver_mobile = $_POST['receiver_mobile'] ?? '';
    $receiver_alt_mobile = $_POST['receiver_alt_mobile'] ?? '';

    $agreement_no = $_POST['agreement_no'];
    $agreement_date = $_POST['agreement_date'] ?: null;
    $khata_no = $_POST['khata_no'];
    $khesra_no = $_POST['khesra_no'];
    $date_of_registry = $_POST['date_of_registry'] ?: null;
    $link_deed_no = $_POST['link_deed_no'];
    $deed_no = $_POST['deed_no'];
    $dispatch_date = $_POST['dispatch_date'] ?: null;
    $remarks = $_POST['remarks'];

    // --- File Upload Logic ---
    $agreement_doc_path = $_POST['existing_agreement_doc'] ?? '';
    $other_docs_paths = !empty($_POST['existing_other_docs']) ? json_decode($_POST['existing_other_docs'], true) : [];

    $max_size = 5 * 1024 * 1024; // 5MB

    if (isset($_FILES['agreement_doc']) && $_FILES['agreement_doc']['error'] == 0) {
        if ($_FILES['agreement_doc']['type'] == 'application/pdf' && $_FILES['agreement_doc']['size'] <= $max_size) {
            $filename = time() . "_AGR_" . preg_replace('/[^a-zA-Z0-9.-]/', '_', $_FILES['agreement_doc']['name']);
            move_uploaded_file($_FILES['agreement_doc']['tmp_name'], $upload_dir . $filename);
            $agreement_doc_path = $filename;
        } else {
            echo "<script>alert('Agreement Doc must be a PDF and under 5MB.');</script>";
        }
    }

    if (isset($_FILES['other_docs']) && !empty($_FILES['other_docs']['name'][0])) {
        foreach ($_FILES['other_docs']['name'] as $key => $name) {
            if ($_FILES['other_docs']['error'][$key] == 0) {
                if ($_FILES['other_docs']['type'][$key] == 'application/pdf' && $_FILES['other_docs']['size'][$key] <= $max_size) {
                    $filename = time() . "_OTH_" . preg_replace('/[^a-zA-Z0-9.-]/', '_', $name);
                    move_uploaded_file($_FILES['other_docs']['tmp_name'][$key], $upload_dir . $filename);
                    $other_docs_paths[] = $filename;
                }
            }
        }
    }

    $other_docs_json = json_encode($other_docs_paths);

    if ($edit_id) {
        // UPDATE
        $sql = "UPDATE tbl_cust_agreement SET customer_id=?, passbook_no=?, phase_id=?, sqft=?, stamp_amount=?, receiver_name_relation=?, receiver_mobile=?, receiver_alt_mobile=?, agreement_no=?, agreement_date=?, khata_no=?, khesra_no=?, remarks=?, date_of_registry=?, link_deed_no=?, deed_no=?, dispatch_date=?, agreement_doc=?, other_docs=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$customer_id, $passbook_no, $phase_id, $sqft, $stamp_amount, $receiver_name_relation, $receiver_mobile, $receiver_alt_mobile, $agreement_no, $agreement_date, $khata_no, $khesra_no, $remarks, $date_of_registry, $link_deed_no, $deed_no, $dispatch_date, $agreement_doc_path, $other_docs_json, $edit_id]);
        echo "<script>alert('Agreement Updated Successfully!'); window.location.href='customer_agreement.php';</script>";
    } else {
        // INSERT
        $sql = "INSERT INTO tbl_cust_agreement (customer_id, passbook_no, phase_id, sqft, stamp_amount, receiver_name_relation, receiver_mobile, receiver_alt_mobile, agreement_no, agreement_date, khata_no, khesra_no, remarks, date_of_registry, link_deed_no, deed_no, dispatch_date, agreement_doc, other_docs) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$customer_id, $passbook_no, $phase_id, $sqft, $stamp_amount, $receiver_name_relation, $receiver_mobile, $receiver_alt_mobile, $agreement_no, $agreement_date, $khata_no, $khesra_no, $remarks, $date_of_registry, $link_deed_no, $deed_no, $dispatch_date, $agreement_doc_path, $other_docs_json]);
        echo "<script>alert('Agreement Added Successfully!'); window.location.href='customer_agreement.php';</script>";
    }
}

// Fetch Dropdown Data
$customers = $pdo->query("SELECT customer_id, customer_name FROM customer_details ORDER BY customer_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$phases = $pdo->query("SELECT id, phase_name FROM tbl_phase ORDER BY phase_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Table Data
$agreements = $pdo->query("
    SELECT a.*, c.customer_name, p.phase_name,
           (SELECT GROUP_CONCAT(unit_number SEPARATOR ', ') FROM receipt_vouchers rv JOIN tbl_plots pl ON rv.transaction_id = pl.transaction_id WHERE rv.passbook_no = a.passbook_no LIMIT 1) as plot_nos
    FROM tbl_cust_agreement a 
    LEFT JOIN customer_details c ON a.customer_id COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci 
    LEFT JOIN tbl_phase p ON a.phase_id = p.id 
    ORDER BY a.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Customer Agreements</title>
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

    <style>
        body {
            background-color: #f4f7f6;
            font-size: 13px;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border: none;
        }

        .form-label {
            font-weight: 700;
            color: #4a4a4a;
            margin-bottom: 2px;
        }

        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            display: flex;
            align-items: center;
        }

        .form-control {
            border-radius: 6px;
        }
    </style>
</head>

<body class="sidebar-mini">
    <div class="container-scroller">
        <div class="page-body-wrapper">
             <?php include "employeesidepanelheader.php"; ?>
            <div class="main-panel">
                <div class="content-wrapper p-4">

                    <div class="card mb-4 border-top border-primary border-4 no-print">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold text-primary mb-0" id="formTitle">Add New Agreement</h5>
                            <button type="button" class="btn btn-sm btn-outline-danger d-none" id="btnCancelEdit" onclick="resetForm()">Cancel Edit</button>
                        </div>
                        <div class="card-body">
                            <form action="" method="POST" enctype="multipart/form-data" id="agreementForm">
                                <input type="hidden" name="save_agreement" value="1">
                                <input type="hidden" name="edit_id" id="edit_id">
                                <input type="hidden" name="existing_agreement_doc" id="existing_agreement_doc">
                                <input type="hidden" name="existing_other_docs" id="existing_other_docs">

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Select Customer <span class="text-danger">*</span></label>
                                        <select name="customer_id" id="customer_id" class="form-control" required>
                                            <option value="">-- Search Customer --</option>
                                            <?php foreach ($customers as $c): ?>
                                                <option value="<?= $c['customer_id'] ?>"><?= htmlspecialchars($c['customer_name']) ?> - <?= $c['customer_id'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Passbook No. <span class="text-danger">*</span></label>
                                        <select name="passbook_no" id="passbook_no" class="form-control" required>
                                            <option value="">-- Select Customer First --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Phase</label>
                                        <select name="phase_id" id="phase_id" class="form-select">
                                            <option value="">-- Select Phase --</option>
                                            <?php foreach ($phases as $p): ?>
                                                <option value="<?= $p['id'] ?>"><?= $p['phase_name'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label">Plot No.</label>
                                        <input type="text" id="plot_no" class="form-control bg-light fw-bold" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Total Sqft.</label>
                                        <input type="text" name="sqft" id="sqft" class="form-control bg-light fw-bold" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Agreement No.</label>
                                        <input type="text" name="agreement_no" id="agreement_no" class="form-control border-primary">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Agreement Date</label>
                                        <input type="date" name="agreement_date" id="agreement_date" class="form-control border-primary">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label text-success">Stamp Amount (₹)</label>
                                        <input type="number" step="0.01" name="stamp_amount" id="stamp_amount" class="form-control border-success">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-success">Receiver Name & Relation</label>
                                        <input type="text" name="receiver_name_relation" id="receiver_name_relation" class="form-control border-success">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-success">Receiver Mobile No.</label>
                                        <input type="text" name="receiver_mobile" id="receiver_mobile" class="form-control border-success">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label text-success">Receiver Alt. Mobile</label>
                                        <input type="text" name="receiver_alt_mobile" id="receiver_alt_mobile" class="form-control border-success">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Date of Registry</label>
                                        <input type="date" name="date_of_registry" id="date_of_registry" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Khata No.</label>
                                        <input type="text" name="khata_no" id="khata_no" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Khesra No.</label>
                                        <input type="text" name="khesra_no" id="khesra_no" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Deed No.</label>
                                        <input type="text" name="deed_no" id="deed_no" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Link Deed No.</label>
                                        <input type="text" name="link_deed_no" id="link_deed_no" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Dispatch Date</label>
                                        <input type="date" name="dispatch_date" id="dispatch_date" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Remarks</label>
                                        <input type="text" name="remarks" id="remarks" class="form-control" placeholder="Any additional details...">
                                    </div>

                                    <div class="col-md-6 border rounded p-3 bg-light">
                                        <label class="form-label text-danger">Agreement Document (PDF ONLY, Max 5MB)</label>
                                        <input type="file" name="agreement_doc" id="agreement_doc" class="form-control file-check" accept=".pdf">
                                        <div id="aggr_doc_link" class="mt-2 small"></div>
                                    </div>
                                    <div class="col-md-6 border rounded p-3 bg-light">
                                        <label class="form-label text-danger">Other Documents (Multiple PDFs allowed, Max 5MB each)</label>
                                        <input type="file" name="other_docs[]" id="other_docs" class="form-control file-check" accept=".pdf" multiple>
                                        <div id="oth_doc_link" class="mt-2 small"></div>
                                    </div>

                                </div>
                                <div class="text-center mt-4 border-top pt-3">
                                    <button type="submit" class="btn btn-primary px-5 fw-bold" id="submitBtn">SAVE AGREEMENT</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card border-top border-dark border-4">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">All Agreements</h5>
                            <div class="table-responsive overflow-auto">
                                <table class="table table-bordered table-hover align-middle" id="agreementTable" style="font-size: 12px; white-space: nowrap; width:100%;">
                                    <thead class="table-dark">
                                        <tr>
                                            <th class="text-dark">#</th>
                                            <th class="text-dark">Action</th>
                                            <th class="text-dark">Customer & PB</th>
                                            <th class="d-none">Agreement No.</th>
                                            <th class="d-none">Agreement Date</th>
                                            <th class="d-none">PB No.</th>
                                            <th class="d-none">Customer Name</th>
                                            <th class="d-none">Plot No.</th>
                                            <th class="d-none">Extent (Sqft)</th>
                                            <th class="d-none">Stamp Amount</th>
                                            <th class="d-none">Receiver Name & Rel.</th>
                                            <th class="d-none">Receiver Mobile</th>
                                            <th class="d-none">Receiver Sign.</th>
                                            <th class="text-dark">Property Details</th>
                                            <th class="text-dark">Agreement Info</th>
                                            <th class="text-dark">Receiver Info</th>
                                            <th class="text-dark">Registry Info</th>
                                            <th class="text-dark">Remarks</th>
                                            <th class="text-dark">Documents</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($agreements as $k => $row): ?>
                                            <tr>
                                                <td class="text-center"><?= $k + 1 ?></td>
                                                
                                                <td class="text-center">
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-info text-white" onclick='editData(<?= json_encode($row) ?>)' title="Edit"><i class="mdi mdi-pencil"></i></button>
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteData(<?= $row['id'] ?>)" title="Delete"><i class="mdi mdi-delete"></i></button>
                                                    </div>
                                                </td>

                                                <td>
                                                    <span class="fw-bold text-primary"><?= htmlspecialchars($row['customer_name'] ?? 'N/A') ?></span><br>
                                                    <small class="text-muted border-bottom d-inline-block mb-1 pb-1">ID: <?= htmlspecialchars($row['customer_id'] ?? 'N/A') ?></small><br>
                                                    <span class="badge bg-secondary">PB: <?= htmlspecialchars($row['passbook_no'] ?? 'N/A') ?></span>
                                                </td>

                                                <td class="d-none"><?= htmlspecialchars($row['agreement_no'] ?? '') ?></td>
                                                <td class="d-none"><?= !empty($row['agreement_date']) ? date('d-m-Y', strtotime($row['agreement_date'])) : '' ?></td>
                                                <td class="d-none"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                                                <td class="d-none"><?= htmlspecialchars($row['customer_name'] ?? '') ?></td>
                                                <td class="d-none"><?= htmlspecialchars($row['plot_nos'] ?? '-') ?></td>
                                                <td class="d-none"><?= htmlspecialchars($row['sqft'] ?? '0') ?></td>
                                                <td class="d-none"><?= !empty($row['stamp_amount']) ? number_format($row['stamp_amount'], 2) : '' ?></td>
                                                <td class="d-none"><?= htmlspecialchars($row['receiver_name_relation'] ?? '') ?></td>
                                                <td class="d-none"><?= htmlspecialchars($row['receiver_mobile'] ?? '') ?></td>
                                                <td class="d-none"></td> <td>
                                                    <b>Phase:</b> <?= htmlspecialchars($row['phase_name'] ?? 'N/A') ?><br>
                                                    <b>Area:</b> <span class="text-success fw-bold"><?= htmlspecialchars($row['sqft'] ?? '0') ?> Sqft</span><br>
                                                    <b>Plot:</b> <?= htmlspecialchars($row['plot_nos'] ?? '-') ?><br>
                                                    <b>Khata/Khesra:</b> <?= htmlspecialchars($row['khata_no'] ?: '-') ?> / <?= htmlspecialchars($row['khesra_no'] ?: '-') ?>
                                                </td>

                                                <td>
                                                    <b>Agrm No:</b> <span class="text-dark fw-bold"><?= htmlspecialchars($row['agreement_no'] ?: '-') ?></span><br>
                                                    <b>Agrm Date:</b> <?= !empty($row['agreement_date']) ? date('d-M-Y', strtotime($row['agreement_date'])) : '-' ?>
                                                </td>

                                                <td>
                                                    <b>Stamp:</b> ₹ <?= !empty($row['stamp_amount']) ? number_format($row['stamp_amount'], 2) : '-' ?><br>
                                                    <b>Receiver:</b> <?= htmlspecialchars($row['receiver_name_relation'] ?: '-') ?><br>
                                                    <b>Mobile:</b> <?= htmlspecialchars($row['receiver_mobile'] ?: '-') ?>
                                                </td>

                                                <td>
                                                    <b>Reg. Date:</b> <?= !empty($row['date_of_registry']) ? date('d-M-Y', strtotime($row['date_of_registry'])) : '-' ?><br>
                                                    <b>Deed No:</b> <?= htmlspecialchars($row['deed_no'] ?: '-') ?><br>
                                                    <b>Link Deed:</b> <?= htmlspecialchars($row['link_deed_no'] ?: '-') ?><br>
                                                    <b>Dispatch:</b> <span class="text-danger fw-bold"><?= !empty($row['dispatch_date']) ? date('d-M-Y', strtotime($row['dispatch_date'])) : '-' ?></span>
                                                </td>

                                                <td style="white-space: normal; min-width: 150px; max-width: 250px;">
                                                    <p class="mb-0 text-wrap text-muted" style="font-size: 11px; line-height: 1.4;">
                                                        <?= htmlspecialchars($row['remarks'] ?: 'No Remarks') ?>
                                                    </p>
                                                </td>

                                                <td>
                                                    <?php if (!empty($row['agreement_doc'])): ?>
                                                        <a href="../../uploads/agreements/<?= htmlspecialchars($row['agreement_doc']) ?>" target="_blank" class="btn btn-sm btn-outline-danger mb-1 py-0 px-1 w-100" style="font-size:11px;">
                                                            <i class="mdi mdi-file-pdf"></i> Main Agrm.
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="d-block text-muted small mb-1">- No Main PDF -</span>
                                                    <?php endif; ?>

                                                    <?php 
                                                        $oth = !empty($row['other_docs']) ? json_decode($row['other_docs'], true) : [];
                                                        if (is_array($oth) && count($oth) > 0) {
                                                            echo '<div class="dropdown mt-1">';
                                                            echo '<button class="btn btn-sm btn-dark dropdown-toggle py-0 px-1 w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:11px;">';
                                                            echo '<i class="mdi mdi-folder-multiple"></i> ' . count($oth) . ' Other Docs';
                                                            echo '</button>';
                                                            echo '<ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 12px;">';
                                                            foreach ($oth as $idx => $docName) {
                                                                echo '<li><a class="dropdown-item" href="../../uploads/agreements/' . htmlspecialchars($docName) . '" target="_blank"><i class="mdi mdi-file-pdf text-danger"></i> File ' . ($idx + 1) . '</a></li>';
                                                            }
                                                            echo '</ul></div>';
                                                        } else {
                                                            echo '<span class="d-block text-muted small mt-1">- No Other Docs -</span>';
                                                        }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                <?php include 'employee-footer.php'; ?>
            </div>
        </div>
    </div>
 <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
        <!-- endinject -->
        <!-- Plugin js for this page -->
        <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
        <script src="../resources/vendors/select2/select2.min.js"></script>

        <!-- End custom js for this page-->

        <!-- plugin js for this page -->
        <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
        <script src="../resources/vendors/quill/quill.min.js"></script>
        <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
        <script src="../resources/js/editorDemo.js"></script>

        <!-- Custom js for this page-->
        <script src="../resources/js/data-table.js"></script>
       <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

<link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
   <script>
        $(document).ready(function() {

            // ===============================================
            // 🔥 INITIALIZE DATATABLES WITH CUSTOM PRINT
            // ===============================================
            $('#agreementTable').DataTable({
                pageLength: 50,
                dom: "<'row mb-3'<'col-sm-12 col-md-4 d-flex align-items-center'l><'col-sm-12 col-md-4 d-flex justify-content-center'B><'col-sm-12 col-md-4 d-flex justify-content-end'f>>" +
                     "<'row'<'col-sm-12'tr>>" +
                     "<'row mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="mdi mdi-file-excel"></i> Export to Excel',
                        className: 'btn btn-success text-white fw-bold', 
                        title: 'Customer_Agreements_Report',
                        exportOptions: {
                            columns: ':visible' // Export visible ones normally
                        }
                    },
          // 🔥 CUSTOM PRINT BUTTON FOR REGISTER 🔥
                    {
                        extend: 'print',
                        text: '<i class="mdi mdi-printer"></i> Print Register',
                        className: 'btn btn-dark text-white fw-bold ms-2',
                        title: '',
                        exportOptions: {
                            // Column mapping based on exactly what is needed for the Register Format
                            columns: [0, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
                            stripHtml: true
                        },
                        customize: function (win) {
                            var css = `
                                @page { size: A5 landscape; margin: 5mm; }
                                body, html { background: #fff; padding: 0; margin: 0; height: 100%; font-family: Arial, sans-serif; }
                                
                                .page-container { box-shadow: none; width: 100%; max-width: 100%; padding: 5mm; margin: 0; page-break-after: avoid; }
                                .page-container + .page-container { page-break-before: always; }
                                .btn-print, .no-print { display: none !important; }
                                * { -webkit-print-color-adjust: exact !important; color-adjust: exact !important; }

                                /* ===== HEADER FIX FOR A5 ===== */
                                .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 5px; margin-bottom: 5px; }
                                .header-logo { width: 22%; text-align: left; }
                                .logo-image { width: 110px; }
                                .iso { font-size: 8px; display: block; margin-top: 3px; font-weight: bold; color: #dc3545 !important; }
                                .header-text { width: 55%; text-align: center; }
                                .company-title { font-size: 19px; font-weight: 900; margin: 0; color: #000000 !important; }
                                .cin-text { font-size: 11px; font-weight: 600; margin-bottom: 2px; }
                                .small-text { font-size: 11px; line-height: 1.3; }

                                /* ===== WATERMARK ===== */
                                .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); display: flex; align-items: center; justify-content: center; opacity: 0.15; pointer-events: none; z-index: -1; }
                                .watermark img { width: 90px !important; } /* As per your CSS */

                                /* ===== REGISTER TITLE ===== */
                                .register-title-container { text-align: center; margin-top: 2px; margin-bottom: 5px; }
                                .register-title { display: inline-block; font-size: 13px; font-weight: 900; border: 1px solid #000; padding: 2px 15px; border-radius: 15px; background: #fff; }
                                .register-title::before { content: '〈 '; font-weight: normal; }
                                .register-title::after { content: ' 〉'; font-weight: normal; }

                                /* ===== TABLE STYLING (Light Borders & Bold Header) ===== */
                                table { page-break-inside: avoid; margin-bottom: 0; width: 100% !important; border-collapse: collapse !important; border: 1px solid #000000 !important; }
                                
                                table.dataTable td { border: 1px solid #000000 !important; padding: 6px 4px !important; text-align: center; vertical-align: middle; color: #222 !important; font-size: 8px !important; }
                                
                                table.dataTable th { 
                                    border: 1px solid #000000 !important; 
                                    background-color: #da7272 !important; 
                                    -webkit-print-color-adjust: exact; 
                                    font-weight: 900 !important; 
                                    font-size: 9px !important; 
                                    color: #fffdfd !important; 
                                    padding: 6px 4px !important; 
                                    text-align: center; 
                                    vertical-align: middle; 
                                }

                                tr { page-break-inside: avoid; page-break-after: auto; }
                            `;

                            // 🔥 EXACT HEADER PROVIDED BY YOU 🔥
                            var headerHtml = `
                                <div class="watermark">
                                    <img src="../../image/harihomes1-logo.png" alt="Watermark" />
                                </div>
                                <div class="header-wrap">
                                    <div class="header-logo d-flex flex-column fw-bold">
                                        <img src="../../image/harihomes1-logo.png" class="logo-image" alt="Logo">
                                        <span class="text-danger iso">(An ISO 9001:2015 Certified)</span>
                                    </div>

                                    <div class="header-text">
                                        <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                        <div class="cin-text">CIN NO. : U43299BR2024PTC072712</div>

                                        <div class="small-text">
                                            <b>H.O. :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007<br>
                                            <b>B.O. :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani-847404<br>
                                            <b>Ph:</b> 9060218-222/333/666 | <b>WA:</b> 9472467007 | <b>Web:</b> www.jankivilla.com
                                        </div>
                                    </div>
                                </div>
                                <div class="register-title-container">
                                    <div class="register-title">CUSTOMER AGREEMENT REGISTER</div>
                                </div>
                            `;

                            $(win.document.head).append('<style>' + css + '</style>');
                            $(win.document.body).prepend(headerHtml);

                            // Format table headers to match the image structure
                            $(win.document.body).find('table thead tr').html(`
                                <th style="width: 3%;">S.No.</th>
                                <th style="width: 8%;">Agreement<br>No.</th>
                                <th style="width: 8%;">Agreement<br>Date</th>
                                <th style="width: 8%;">Pass Book<br>No.</th>
                                <th style="width: 15%;">Customer Name</th>
                                <th style="width: 8%;">Plot No.</th>
                                <th style="width: 8%;">Extent</th>
                                <th style="width: 8%;">Stamp<br>Amount</th>
                                <th style="width: 13%;">Receiver Name &<br>Relation</th>
                                <th style="width: 10%;">Receiver Mobile<br>No.</th>
                                <th style="width: 11%;">Receiver Sign.</th>
                            `);
                        }
                    }
                ]
            });

            // Select2 Init
            $('#customer_id, #passbook_no, #phase_id').select2({ theme: 'bootstrap' });

            // Fetch Passbook List via AJAX
            $('#customer_id').on('change', function() {
                let custId = $(this).val();
                let pbSelect = $('#passbook_no');
                pbSelect.empty().append('<option value="">-- Select Passbook --</option>');
                $('#sqft, #plot_no').val(''); 

                if (custId) {
                    $.post('', { action: 'fetch_passbooks', customer_id: custId }, function(res) {
                        let json = JSON.parse(res);
                        if (json.status === 'success' && json.data.length > 0) {
                            json.data.forEach(p => { pbSelect.append(`<option value="${p.passbook_no}">${p.passbook_no}</option>`); });
                        }
                    });
                }
            });

            // Fetch Sqft & Plot No via AJAX
            $('#passbook_no').on('change', function() {
                let pbNo = $(this).val();
                if (pbNo) {
                    $.post('', { action: 'fetch_sqft', passbook_no: pbNo }, function(res) {
                        let json = JSON.parse(res);
                        if (json.status === 'success') {
                            $('#sqft').val(json.sqft);
                            $('#plot_no').val(json.plot_nos);
                        }
                    });
                } else {
                    $('#sqft, #plot_no').val('');
                }
            });

            // File limits
            $('.file-check').on('change', function() {
                const maxSize = 5 * 1024 * 1024;
                let files = this.files;
                for (let i = 0; i < files.length; i++) {
                    if (files[i].type !== 'application/pdf') {
                        alert("❌ Only PDF files are allowed!");
                        $(this).val(''); return;
                    }
                    if (files[i].size > maxSize) {
                        alert("❌ File '" + files[i].name + "' exceeds 5MB size limit.");
                        $(this).val(''); return;
                    }
                }
            });
        });

        // Edit Function
        function editData(data) {
            $('#formTitle').text('Edit Agreement').removeClass('text-primary').addClass('text-info');
            $('#btnCancelEdit').removeClass('d-none');
            $('#submitBtn').text('UPDATE AGREEMENT').removeClass('btn-primary').addClass('btn-info');

            $('#edit_id').val(data.id);
            $('#customer_id').val(data.customer_id).trigger('change');

            setTimeout(() => { $('#passbook_no').val(data.passbook_no).trigger('change'); }, 500);

            $('#phase_id').val(data.phase_id).trigger('change');
            $('#sqft').val(data.sqft);
            $('#agreement_no').val(data.agreement_no);
            $('#agreement_date').val(data.agreement_date);
            
            // 🔥 Map New Fields
            $('#stamp_amount').val(data.stamp_amount);
            $('#receiver_name_relation').val(data.receiver_name_relation);
            $('#receiver_mobile').val(data.receiver_mobile);
            $('#receiver_alt_mobile').val(data.receiver_alt_mobile);

            $('#khata_no').val(data.khata_no);
            $('#khesra_no').val(data.khesra_no);
            $('#remarks').val(data.remarks);
            $('#date_of_registry').val(data.date_of_registry);
            $('#link_deed_no').val(data.link_deed_no);
            $('#deed_no').val(data.deed_no);
            $('#dispatch_date').val(data.dispatch_date);

            $('#existing_agreement_doc').val(data.agreement_doc);
            $('#existing_other_docs').val(data.other_docs);

            if (data.agreement_doc) $('#aggr_doc_link').html(`<b>Current:</b> <a href="../../uploads/agreements/${data.agreement_doc}" target="_blank">View PDF</a>`);
            else $('#aggr_doc_link').html('');

            if (data.other_docs && data.other_docs !== '[]') $('#oth_doc_link').html(`<b>Current:</b> PDF Files Uploaded.`);
            else $('#oth_doc_link').html('');

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function resetForm() {
            $('#agreementForm')[0].reset();
            $('#edit_id, #existing_agreement_doc, #existing_other_docs').val('');
            $('#aggr_doc_link, #oth_doc_link').html('');
            $('#customer_id, #passbook_no, #phase_id').val('').trigger('change');
            $('#formTitle').text('Add New Agreement').addClass('text-primary').removeClass('text-info');
            $('#btnCancelEdit').addClass('d-none');
            $('#submitBtn').text('SAVE AGREEMENT').addClass('btn-primary').removeClass('btn-info');
        }

        function deleteData(id) {
            if (confirm("Are you sure you want to delete this agreement?")) {
                $.post('', { action: 'delete_agreement', id: id }, function(res) {
                    if (JSON.parse(res).status === 'success') {
                        alert("✅ Deleted Successfully."); location.reload();
                    } else alert("❌ Delete Failed.");
                });
            }
        }
    </script>
</body>
</html>