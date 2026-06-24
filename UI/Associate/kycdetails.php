<?php
session_start();
include_once 'connectdb.php';

if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT * FROM tbl_hire WHERE sponsor_id=? AND sponsor_pass=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$sponsor_id = (string)$_SESSION['sponsor_id'];
$admin_upload_dir = "../admin/member_document/";

// 🔥 SETUP TBL_REQUESTS WITH ALL NECESSARY COLUMNS
$pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_requests` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` varchar(255) DEFAULT NULL,
    `request_type` varchar(100) DEFAULT NULL,
    `remarks` text DEFAULT NULL,
    `admin_response` text DEFAULT NULL,
    `response_date` datetime DEFAULT NULL,
    `uploaded_files` text DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Safely add missing columns if upgrading from old version
$col_check_req = $pdo->query("SHOW COLUMNS FROM `tbl_requests` LIKE 'request_type'")->fetch();
if (!$col_check_req) {
    $pdo->exec("ALTER TABLE `tbl_requests` ADD `request_type` varchar(100) DEFAULT NULL AFTER `user_id`");
}

$col_check_file = $pdo->query("SHOW COLUMNS FROM `tbl_requests` LIKE 'uploaded_files'")->fetch();
if (!$col_check_file) {
    $pdo->exec("ALTER TABLE `tbl_requests` ADD `uploaded_files` text DEFAULT NULL AFTER `response_date`");
}

// FILE UPLOAD HELPER
function uploadFile($file_array, $upload_dir, $is_multiple = false, $index = 0) {
    if (!$is_multiple) {
        if (isset($file_array['error']) && $file_array['error'] == 0) {
            $file_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.-]/", "_", basename($file_array['name']));
            if (move_uploaded_file($file_array['tmp_name'], $upload_dir . $file_name)) return $file_name;
        }
    } else {
        if (isset($file_array['error'][$index]) && $file_array['error'][$index] == 0) {
            $file_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.-]/", "_", basename($file_array['name'][$index]));
            if (move_uploaded_file($file_array['tmp_name'][$index], $upload_dir . $file_name)) return $file_name;
        }
    }
    return false;
}

// ==========================================
// 1. DIRECT UPDATE (FOR EMPTY FIELDS INITIALLY)
// ==========================================
if (isset($_POST['btnUpdateKYC'])) {
    $updates = []; $params = [];
    $docs = ['aadharcard', 'pancard', 'bankpassbook', 'drivinglicense', 'passport'];
    foreach ($docs as $doc) {
        if (isset($_FILES[$doc]) && $_FILES[$doc]['error'] == 0) {
            $uploaded_name = uploadFile($_FILES[$doc], $admin_upload_dir);
            if ($uploaded_name) {
                $updates[] = "$doc = ?";
                $params[] = "member_document/" . $uploaded_name;
            }
        }
    }
    if (!empty($updates)) {
        $params[] = $sponsor_id;
        $sql = "UPDATE tbl_regist SET " . implode(", ", $updates) . " WHERE mem_sid = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo "<script>alert('Documents updated successfully!'); window.location.href=window.location.href;</script>";
        exit;
    }
}

// ==========================================
// 2. MODAL REQUEST (UPDATE KYC DOCUMENTS)
// ==========================================
if (isset($_POST['btnSubmitUpdateRequest'])) {
    $uploaded_files_arr = [];
    $docs_updated = [];
    
    // Map specific file inputs to their readable names
    $docs_mapping = [
        'req_aadharcard' => 'Aadhar Card',
        'req_pancard' => 'PAN Card',
        'req_bankpassbook' => 'Bank Passbook',
        'req_drivinglicense' => 'Driving License',
        'req_passport' => 'Passport'
    ];

    foreach ($docs_mapping as $input_name => $doc_label) {
        if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] == 0) {
            $uploaded_name = uploadFile($_FILES[$input_name], $admin_upload_dir);
            if ($uploaded_name) {
                $uploaded_files_arr[] = $uploaded_name;
                $docs_updated[] = $doc_label;
            }
        }
    }

    $uploaded_files_str = !empty($uploaded_files_arr) ? implode(',', $uploaded_files_arr) : NULL;
    $user_reason = trim($_POST['reqNote']);

    // Create a professional formatted string for admin
    $formatted_remarks = "<b>REQUESTED KYC UPDATE:</b><br>";
    if (!empty($docs_updated)) {
        $formatted_remarks .= "<b>Docs Attached:</b> " . implode(', ', $docs_updated) . "<br>";
    } else {
        $formatted_remarks .= "<b>Docs Attached:</b> None (Text Request Only)<br>";
    }
    $formatted_remarks .= "<b>Reason:</b> " . htmlspecialchars($user_reason);

    // Save with request_type = 'kyc details'
    if (!empty($user_reason) || $uploaded_files_str) {
        $reqQuery = "INSERT INTO tbl_requests (user_id, request_type, remarks, uploaded_files) VALUES (?, 'kyc details', ?, ?)";
        $stmt = $pdo->prepare($reqQuery);
        $stmt->execute([$sponsor_id, $formatted_remarks, $uploaded_files_str]);
        echo "<script>alert('Your KYC update request has been sent successfully!'); window.location.href=window.location.href;</script>";
        exit;
    }
}

// FETCH CURRENT KYC DATA
$stmt_kyc = $pdo->prepare("SELECT aadharcard, pancard, bankpassbook, drivinglicense, passport FROM tbl_regist WHERE mem_sid = ? LIMIT 1");
$stmt_kyc->execute([$sponsor_id]);
$kycData = $stmt_kyc->fetch(PDO::FETCH_ASSOC);

$needsUpdate = false; $hasAnyDoc = false;
foreach(['aadharcard', 'pancard', 'bankpassbook', 'drivinglicense', 'passport'] as $col) {
    if (empty($kycData[$col])) $needsUpdate = true; else $hasAnyDoc = true;
}

// 🔥 FETCH ONLY 'KYC DETAILS' HISTORY
$stmt_req = $pdo->prepare("SELECT * FROM tbl_requests WHERE user_id = ? AND request_type = 'kyc details' ORDER BY id DESC");
$stmt_req->execute([$sponsor_id]);
$requests = $stmt_req->fetchAll(PDO::FETCH_ASSOC);

function displayFilePreview($db_filepath) {
    if (empty($db_filepath)) return "";
    $actual_url = "../admin/" . $db_filepath;
    $ext = strtolower(pathinfo($db_filepath, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
        return "<a href='$actual_url' target='_blank'><img src='$actual_url' style='width: 70px; height: 70px; object-fit: cover; border-radius: 5px; border: 1px solid #ccc; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'></a>";
    } elseif ($ext === 'pdf') {
        return "<a href='$actual_url' target='_blank' class='btn btn-sm btn-danger fw-bold'>PDF</a>";
    }
    return "<a href='$actual_url' target='_blank' class='btn btn-sm btn-info'>View</a>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>KYC Details | Associate Panel</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        .card-custom { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #efefef; }
        .kyc-table th { background: #f8f9fa; color: #333; width: 35%; font-weight: bold; }
        .kyc-table td, .kyc-table th { vertical-align: middle !important; }
        
        /* DataTables Search alignment fix */
        div.dataTables_wrapper div.dataTables_filter { text-align: right; margin-bottom: 10px; }
        div.dataTables_wrapper div.dataTables_filter input { 
            border: 1px solid #ced4da; border-radius: 4px; padding: 5px 10px; margin-left: 10px;
        }
        div.dataTables_wrapper div.dataTables_paginate { margin-top: 15px; text-align: right; }
        table.dataTable thead th { background-color: #4b49ac !important; color: #fff !important; font-size: 13px; text-transform: uppercase; border: none; }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include "associate-headersidepanel.php"; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="mx-3 p-4 card-custom">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                                <h3 class="text-primary fw-bold mb-0">My KYC Documents</h3>
                                <?php if ($hasAnyDoc): ?>
                                    <button type="button" class="btn btn-warning fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#requestUpdateModal">
                                        <i class="ti-pencil-alt me-2"></i> Request for Update
                                    </button>
                                <?php endif; ?>
                            </div>

                            <form method="POST" enctype="multipart/form-data">
                                <div class="table-responsive">
                                    <table class="table table-bordered kyc-table">
                                        <tbody>
                                            <?php 
                                            $documents_list = [
                                                'aadharcard' => 'Aadhar Card', 'pancard' => 'PAN Card',
                                                'bankpassbook' => 'Bank Passbook / Cheque',
                                                'drivinglicense' => 'Driving License', 'passport' => 'Passport'
                                            ];
                                            foreach($documents_list as $col => $label): 
                                                $db_val = $kycData[$col] ?? '';
                                            ?>
                                            <tr>
                                                <th class="fw-bold"><?= $label ?></th>
                                                <td>
                                                    <?php if (!empty($db_val)): ?>
                                                        <div class="d-inline-block align-middle"><?= displayFilePreview($db_val) ?></div>
                                                        <span class="ms-3 badge bg-success px-3 py-2 shadow-sm"><i class="ti-check me-1"></i> Uploaded</span>
                                                    <?php else: ?>
                                                        <input type="file" name="<?= $col ?>" class="form-control border-secondary" accept=".jpg,.jpeg,.png,.pdf">
                                                        <div class="text-danger fw-bold mt-1 small">Kindly update this document</div>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php if ($needsUpdate): ?>
                                    <div class="mt-4 text-center">
                                        <button type="submit" name="btnUpdateKYC" class="btn btn-success btn-lg px-5 shadow fw-bold">Save Missing Documents</button>
                                    </div>
                                <?php endif; ?>
                            </form>
                        </div>

                        <?php if ($hasAnyDoc): ?>
                        <div class="mx-3 p-4 mt-5 card-custom">
                            <h4 class="text-dark fw-bold border-bottom pb-3 mb-4">KYC Update History</h4>
                            <div class="table-responsive">
                                <table id="requestTable" class="table table-striped table-bordered table-hover w-100 align-middle">
                                    <thead>
                                        <tr>
                                            <th class="text-center">Sl</th>
                                            <th>Submission Date</th>
                                            <th>Your Request</th>
                                            <th class="text-center">Attached Files</th>
                                            <th>Admin Response</th>
                                            <th>Action Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $sn = 1;
                                        foreach($requests as $req): 
                                            $reqDate = date('d M Y, h:i A', strtotime($req['created_at']));
                                            if (!empty($req['admin_response'])) {
                                                $respText = htmlspecialchars($req['admin_response']);
                                                $respDate = date('d M Y', strtotime($req['response_date']));
                                            } else {
                                                $respText = '<span class="badge bg-warning text-dark px-3 py-2">Pending Review</span>';
                                                $respDate = '<span class="text-muted">-</span>';
                                            }

                                            $filesHtml = "<span class='text-muted small'>No File</span>";
                                            if (!empty($req['uploaded_files'])) {
                                                $files = explode(',', $req['uploaded_files']); $filesHtml = "";
                                                foreach($files as $f) {
                                                    $filesHtml .= "<a href='{$admin_upload_dir}{$f}' target='_blank' class='btn btn-sm btn-outline-primary mb-1 me-1'>View</a> ";
                                                }
                                            }
                                        ?>
                                            <tr>
                                                <td class="fw-bold text-center"><?= $sn++ ?></td>
                                                <td class="text-secondary fw-bold" style="font-size:12px;"><?= $reqDate ?></td>
                                                <td style="font-size: 13px;"><?= $req['remarks'] ?></td>
                                                <td class="text-center"><?= $filesHtml ?></td>
                                                <td class="fw-bold"><?= $respText ?></td>
                                                <td class="text-secondary fw-bold" style="font-size:12px;"><?= $respDate ?></td>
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
    </div>

    <div class="modal fade" id="requestUpdateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-warning text-dark border-0">
                    <h5 class="modal-title fw-bold">Request KYC Document Update</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <p class="text-danger small fw-bold border-bottom pb-2 mb-3">
                            * Only upload the documents you want to change. Leave the rest empty.
                        </p>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="fw-bold small text-muted">Aadhar Card</label>
                                <input type="file" name="req_aadharcard" class="form-control border-warning" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-md-6">
                                <label class="fw-bold small text-muted">PAN Card</label>
                                <input type="file" name="req_pancard" class="form-control border-warning" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-md-6">
                                <label class="fw-bold small text-muted">Bank Passbook / Cheque</label>
                                <input type="file" name="req_bankpassbook" class="form-control border-warning" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-md-6">
                                <label class="fw-bold small text-muted">Driving License</label>
                                <input type="file" name="req_drivinglicense" class="form-control border-warning" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-md-6">
                                <label class="fw-bold small text-muted">Passport</label>
                                <input type="file" name="req_passport" class="form-control border-warning" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-md-12 mt-3">
                                <label class="fw-bold small text-muted">Reason for Update (Required) <span class="text-danger">*</span></label>
                                <textarea class="form-control border-warning" name="reqNote" rows="3" placeholder="Tell admin why you are uploading new documents (e.g. Old Aadhar card was blurry)..." required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="btnSubmitUpdateRequest" class="btn btn-success px-5 fw-bold shadow">Submit Documents</button>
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
            // Delay initialization slightly to prevent template conflict
            setTimeout(function() {
                if ($.fn.DataTable.isDataTable('#requestTable')) {
                    $('#requestTable').DataTable().destroy();
                }
                $('#requestTable').DataTable({
                    "pageLength": 10,
                    "ordering": false,
                    "language": {
                        "search": "Filter History:",
                        "emptyTable": "No KYC update requests found."
                    }
                });
            }, 300);
        });
    </script>
</body>
</html>