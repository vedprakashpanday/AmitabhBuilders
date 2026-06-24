<?php
session_start();
include_once 'connectdb.php';

// Check if user is logged in
if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT password,member_id,full_name FROM adm_regist WHERE member_id=? AND password=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['member_id'] === $sponsorid and $row['password'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['member_id'];
        $_SESSION['sponsor_pass'] = $row['password'];
        $_SESSION['sponsor_name'] = $row['full_name'];
    }
}

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}
$sponsor_id = (string)$_SESSION['sponsor_id'];
$clean_sponsor_id = trim((string)$sponsor_id);

// 🔥 SETUP TBL_REQUESTS (Fixed SQL Syntax to avoid Server Error)
$pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_requests` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` varchar(255) DEFAULT NULL,
    `request_type` varchar(100) DEFAULT NULL,
    `remarks` text DEFAULT NULL,
    `admin_response` text DEFAULT NULL,
    `response_date` datetime DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Fix request_type column logic
$col_check = $pdo->query("SHOW COLUMNS FROM `tbl_requests` LIKE 'request_type'")->fetch();
if (!$col_check) {
    // 🔥 FIXED SYNTAX: Removed extra 'text' keyword
    $pdo->exec("ALTER TABLE `tbl_requests` ADD `request_type` varchar(100) DEFAULT NULL AFTER `user_id` ");
}

// FETCH EXISTING BANK DETAILS
$query = "SELECT * FROM tbl_bank_details WHERE member_id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$sponsor_id]);
$bankDetails = $stmt->fetch(PDO::FETCH_ASSOC);
$hasBankDetails = ($bankDetails !== false);

// echo "<pre>"; // Debugging: View fetched bank details
// print_r($bankDetails);
// print_r($sponsor_id);
// echo "</pre>";
// exit();
// ==========================================
// 1. HANDLE INITIAL SAVE
// ==========================================
if (isset($_POST['btnSaveBank'])) {
    if (!$hasBankDetails) {
        $account_name = trim($_POST['txtACName']);
        $account_no   = trim($_POST['txtACNo']);
        $account_type = trim($_POST['txtACType']);
        $bank_name    = trim($_POST['txtBName']);
        $branch       = trim($_POST['txtBranch']);
        $ifsc_code    = trim($_POST['txtIFSCCode']);

        $insertQuery = "INSERT INTO tbl_bank_details (member_id, account_name, account_no, account_type, bank_name, branch, ifsc_code, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $pdo->prepare($insertQuery);
        $stmt->execute([$sponsor_id, $account_name, $account_no, $account_type, $bank_name, $branch, $ifsc_code]);
        
        echo "<script>alert('Bank details saved successfully!'); window.location.href=window.location.href;</script>";
        exit;
    }
}

// ==========================================
// 2. HANDLE UPDATE REQUEST (MODAL)
// ==========================================
if (isset($_POST['btnSubmitUpdateRequest'])) {
    // Format details for admin into the remarks field
    $req_remarks = "<b>REQUESTED NEW BANK DETAILS:</b><br>";
    $req_remarks .= "Name: " . htmlspecialchars($_POST['reqACName']) . "<br>";
    $req_remarks .= "A/C: " . htmlspecialchars($_POST['reqACNo']) . " (" . htmlspecialchars($_POST['reqACType']) . ")<br>";
    $req_remarks .= "Bank: " . htmlspecialchars($_POST['reqBName']) . "<br>";
    $req_remarks .= "Branch: " . htmlspecialchars($_POST['reqBranch']) . "<br>";
    $req_remarks .= "IFSC: " . htmlspecialchars($_POST['reqIFSCCode']) . "<br>";
    $req_remarks .= "Reason: " . htmlspecialchars($_POST['reqNote']);

    $reqQuery = "INSERT INTO tbl_requests (user_id, request_type, remarks) VALUES (?, 'bank details', ?)";
    $stmt = $pdo->prepare($reqQuery);
    $stmt->execute([$sponsor_id, $req_remarks]);
    
    echo "<script>alert('Bank update request sent successfully!'); window.location.href=window.location.href;</script>";
    exit;
}

// 🔥 FETCH HISTORY (Condition: request_type = 'bank details')
$reqStmt = $pdo->prepare("SELECT * FROM tbl_requests WHERE user_id = ? AND request_type = 'bank details' ORDER BY id DESC");
$reqStmt->execute([$sponsor_id]);
$userRequests = $reqStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Bank Details Management</title>
    
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        .card-custom { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #efefef; }
        .table thead th { background: #4b49ac !important; color: #fff !important; font-size: 13px; text-transform: uppercase; border: none; }
        
        /* DataTable Fixes */
        div.dataTables_wrapper div.dataTables_filter { text-align: right; margin-bottom: 10px; }
        div.dataTables_wrapper div.dataTables_filter input { 
            border: 1px solid #ced4da; border-radius: 4px; padding: 6px 12px; margin-left: 10px; 
        }
        div.dataTables_wrapper div.dataTables_paginate { margin-top: 15px; text-align: right; }
    </style>
</head>

<body>
    <div class="container-scroller">
        <div class="page-body-wrapper">
            <?php include "employeesidepanelheader.php"; ?>

            <div class="main-panel">
                <div class="content-wrapper">
                    
                    <div class="mx-3 p-4 card-custom">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                            <h3 class="text-primary fw-bold mb-0">My Bank Details</h3>
                            <?php if ($hasBankDetails): ?>
                                <button type="button" class="btn btn-warning fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#requestUpdateModal">
                                    <i class="ti-pencil-alt me-2"></i>Request New Details
                                </button>
                            <?php endif; ?>
                        </div>

                        <form method="post">
                            <div class="row g-4 text-uppercase">
                                <div class="col-md-4">
                                    <label class="fw-bold small text-muted">A/C Holder Name</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($bankDetails['account_name'] ?? '') ?>" <?= $hasBankDetails ? 'readonly' : 'name="txtACName" required' ?>>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold small text-muted">Account Number</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($bankDetails['account_no'] ?? '') ?>" <?= $hasBankDetails ? 'readonly' : 'name="txtACNo" required' ?>>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold small text-muted">Account Type</label>
                                    <?php if ($hasBankDetails): ?>
                                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($bankDetails['account_type'] ?? '') ?>" readonly>
                                    <?php else: ?>
                                        <select name="txtACType" class="form-select border-primary" required>
                                            <option value="Savings">Savings</option>
                                            <option value="Current">Current</option>
                                        </select>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold small text-muted">Bank Name</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($bankDetails['bank_name'] ?? '') ?>" <?= $hasBankDetails ? 'readonly' : 'name="txtBName" required' ?>>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold small text-muted">Branch Name</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($bankDetails['branch'] ?? '') ?>" <?= $hasBankDetails ? 'readonly' : 'name="txtBranch" required' ?>>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold small text-muted">IFSC Code</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($bankDetails['ifsc_code'] ?? '') ?>" <?= $hasBankDetails ? 'readonly' : 'name="txtIFSCCode" required' ?>>
                                </div>
                            </div>
                            <?php if (!$hasBankDetails): ?>
                                <div class="text-center mt-5"><button type="submit" name="btnSaveBank" class="btn btn-success btn-lg px-5 fw-bold shadow">Submit Initial Details</button></div>
                            <?php endif; ?>
                        </form>
                    </div>

                    <?php if ($hasBankDetails): ?>
                    <div class="mx-3 p-4 mt-5 card-custom">
                        <h4 class="text-dark fw-bold mb-4 border-bottom pb-2">Bank Detail Request History</h4>
                        <div class="table-responsive">
                            <table id="requestTable" class="table table-striped table-bordered w-100 align-middle">
                                <thead>
                                    <tr>
                                        <th class="text-center">Sl</th>
                                        <th>Submission Date</th>
                                        <th>Requested Details</th>
                                        <th>Admin Status</th>
                                        <th>Action Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $sn = 1; foreach($userRequests as $req): ?>
                                        <tr>
                                            <td class="text-center fw-bold"><?= $sn++ ?></td>
                                            <td class="small"><?= date('d M Y, h:i A', strtotime($req['created_at'])) ?></td>
                                            <td class="small"><?= $req['remarks'] ?></td>
                                            <td>
                                                <?php if($req['admin_response']): ?>
                                                    <span class="text-success fw-bold"><?= $req['admin_response'] ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small"><?= $req['response_date'] ? date('d M Y', strtotime($req['response_date'])) : '-' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php include "associate-footer.php"; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="requestUpdateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-warning text-dark border-0">
                    <h5 class="modal-title fw-bold">Submit New Bank Details Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body p-4 row g-3 text-uppercase">
                        <div class="col-md-6"><label class="fw-bold small">New A/C Name</label><input name="reqACName" type="text" class="form-control border-warning" required></div>
                        <div class="col-md-6"><label class="fw-bold small">New A/C No</label><input name="reqACNo" type="text" class="form-control border-warning" required></div>
                        <div class="col-md-6">
                            <label class="fw-bold small">A/C Type</label>
                            <select name="reqACType" class="form-select border-warning"><option value="Savings">Savings</option><option value="Current">Current</option></select>
                        </div>
                        <div class="col-md-6"><label class="fw-bold small">New Bank Name</label><input name="reqBName" type="text" class="form-control border-warning" required></div>
                        <div class="col-md-6"><label class="fw-bold small">New Branch</label><input name="reqBranch" type="text" class="form-control border-warning" required></div>
                        <div class="col-md-6"><label class="fw-bold small">New IFSC Code</label><input name="reqIFSCCode" type="text" class="form-control border-warning" required></div>
                        <div class="col-md-12"><label class="fw-bold small">Reason for Change</label><textarea name="reqNote" class="form-control" rows="2" placeholder="e.g. My old account is closed..."></textarea></div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="btnSubmitUpdateRequest" class="btn btn-success px-5 fw-bold shadow">Submit to Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            // Slight delay ensures the theme scripts don't wipe out DataTables
            setTimeout(function() {
                $('#requestTable').DataTable({
                    "pageLength": 10,
                    "ordering": false,
                    "language": { 
                        "search": "Filter History:",
                        "emptyTable": "No bank update requests found."
                    }
                });
            }, 350);
        });
    </script>
</body>
</html>