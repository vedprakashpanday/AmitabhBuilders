<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// Check login
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$member_id = $_SESSION['sponsor_id']; // Logged in user ID
$today_date = date('Y-m-d'); // Current Date

// Auto-create table if not exists
$pdo->exec("CREATE TABLE IF NOT EXISTS tbl_daily_work (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id VARCHAR(50) NOT NULL,
    work_date DATE NOT NULL,
    work_assign TEXT,
    work_done TEXT,
    uploaded_file VARCHAR(255),
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$edit_id = $_GET['edit_id'] ?? '';
$editData = [];
$assigned_by_admin = false; // Flag to check if task was given by admin

// =======================================================
// FETCH LOGIC: 
// 1. If edit_id is passed, fetch that specific record.
// 2. Else, check if Admin assigned any task for TODAY.
// =======================================================
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_daily_work WHERE id = ? AND member_id = ?");
    $stmt->execute([$edit_id, $member_id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM tbl_daily_work WHERE member_id = ? AND work_date = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$member_id, $today_date]);
    $existingTask = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($existingTask) {
        $editData = $existingTask;
        $edit_id = $existingTask['id']; // Auto-set edit_id if today's task exists
    }
}

// If task has assign data but NO done data, it means Admin assigned it.
if (!empty($editData['work_assign']) && empty($editData['work_done'])) {
    $assigned_by_admin = true; 
}


// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_work'])) {
    $work_date = $_POST['work_date'];
    
    // If admin assigned it, keep the original text, else take from input
    $work_assign = $assigned_by_admin ? $editData['work_assign'] : trim($_POST['work_assign']);
    
    $work_done = trim($_POST['work_done']);
    $db_id = $_POST['db_id'];
    
    $file_name = $editData['uploaded_file'] ?? ''; // Keep old file by default

    // =====================================
    // 🔥 FIXED FILE UPLOAD LOGIC 🔥
    // =====================================
    if (isset($_FILES['work_file']) && $_FILES['work_file']['error'] == 0) {
        $allowed = ['pdf', 'xls', 'xlsx', 'csv'];
        $ext = pathinfo($_FILES['work_file']['name'], PATHINFO_EXTENSION);
        
        if (in_array(strtolower($ext), $allowed)) {
            // 1. EXACT SERVER PATH
            $upload_dir = '/var/www/html/jankivilla.com/UI/admin/uploads/work_files/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            // 2. FIX SLASH (/) IN ID BUG
            $safe_member_id = str_replace('/', '_', $member_id);
            $file_name = $safe_member_id . '_DONE_' . time() . '.' . $ext; 
            
            if (!move_uploaded_file($_FILES['work_file']['tmp_name'], $upload_dir . $file_name)) {
                echo "<script>alert('File moving failed! Check server permissions.');</script>";
                $file_name = $editData['uploaded_file'] ?? ''; // Restore old file if upload fails
            }
        } else {
            echo "<script>alert('Invalid file format. Only PDF and Excel allowed.');</script>";
        }
    }

    $status = empty($work_done) ? 'Pending' : 'Completed';

    if (empty($db_id)) {
        // Insert New
        $stmt = $pdo->prepare("INSERT INTO tbl_daily_work (member_id, work_date, work_assign, work_done, uploaded_file, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$member_id, $work_date, $work_assign, $work_done, $file_name, $status]);
        echo "<script>alert('Work Submitted Successfully!'); window.location.href='work_list.php';</script>";
    } else {
        // Update Existing
        $stmt = $pdo->prepare("UPDATE tbl_daily_work SET work_date=?, work_assign=?, work_done=?, uploaded_file=?, status=? WHERE id=? AND member_id=?");
        $stmt->execute([$work_date, $work_assign, $work_done, $file_name, $status, $db_id, $member_id]);
        echo "<script>alert('Work Updated Successfully!'); window.location.href='work_list.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Daily List</title>
    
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

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <style>
        .work-card { border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #0056b3; }
        .work-header { background: #f4f8ff; padding: 15px 25px; border-bottom: 1px solid #cce0ff; border-radius: 12px 12px 0 0; }
        .work-title { color: #0056b3; font-weight: 700; margin: 0; display: flex; align-items: center; }
        .form-label { font-weight: 600; color: #555; font-size: 13px; }
        .form-control { border-radius: 8px; border: 1px solid #ccc; padding: 10px 15px; }
        .form-control:focus { border-color: #0056b3; box-shadow: 0 0 0 0.2rem rgba(0, 86, 179, 0.25); }
        .bg-readonly { background-color: #f8f9fa !important; border-color: #e2e8f0; color: #495057; font-weight: bold; }
        .admin-task-alert { background: #e0f2f1; border-left: 4px solid #009688; padding: 10px 15px; margin-bottom: 20px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <?php include "associate-headersidepanel.php"; ?>
                
                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="row justify-content-center">
                            <div class="col-md-9">
                                <div class="card work-card">
                                    <div class="work-header">
                                        <h4 class="work-title">
                                            <i class="mdi mdi-clipboard-text me-2 fs-3"></i> Daily Worksheet
                                        </h4>
                                    </div>
                                    <div class="card-body p-4">
                                        
                                        <?php if($assigned_by_admin): ?>
                                            <div class="admin-task-alert">
                                                <i class="mdi mdi-bell-ring text-teal me-2"></i> 
                                                <strong>New Task Assigned!</strong> Please complete the work described below.
                                            </div>
                                        <?php endif; ?>

                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="db_id" value="<?= $edit_id ?>">
                                            
                                            

                                            <div class="row mb-3">
                                                <div class="col-md-12 ">
                                                    <label class="form-label"><i class="mdi mdi-briefcase-outline"></i> Work Assign</label>
                                                    <textarea name="work_assign" class="form-control <?= $assigned_by_admin ? 'bg-readonly' : '' ?>" rows="3" placeholder="Describe the assigned task..." <?= $assigned_by_admin ? 'readonly' : '' ?> style="height:750px"><?= htmlspecialchars($editData['work_assign'] ?? '') ?></textarea>
                                                </div>

                                            </div>
                                                <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label class="form-label"><i class="mdi mdi-calendar"></i> Date</label>
                                                    <input type="date" name="work_date" class="form-control <?= $assigned_by_admin ? 'bg-readonly' : '' ?>" required value="<?= $editData['work_date'] ?? $today_date ?>" <?= $assigned_by_admin ? 'readonly' : '' ?>>
                                                </div>
                                            
                                                
                                                <div class="col-md-6">
                                                    <?php if($assigned_by_admin && !empty($editData['uploaded_file'])): ?>
                                                        <!-- Admin uploaded a file for employee -->
                                                        <label class="form-label text-primary"><i class="mdi mdi-download"></i> Task Reference File (From Admin)</label>
                                                        <div class="p-2 border rounded bg-light mb-2">
                                                            <a href="/UI/admin/uploads/work_files/work_files/<?= $editData['uploaded_file'] ?>" target="_blank" class="btn text-center btn-outline-primary w-50 fw-bold">
                                                                <i class="mdi mdi-eye"></i> View / Download File
                                                            </a>
                                                        </div>
                                                        <!-- Option for employee to upload their own done file -->
                                                        <label class="form-label mt-2"><i class="mdi mdi-upload"></i> Upload Completed Work (Excel/PDF)</label>
                                                        <input type="file" name="work_file" class="form-control" accept=".pdf, .xls, .xlsx, .csv">
                                                    
                                                    <?php else: ?>
                                                        <!-- Normal User Upload -->
                                                        <label class="form-label"><i class="mdi mdi-upload"></i> Upload File (Excel / PDF)</label>
                                                        <input type="file" name="work_file" class="form-control" accept=".pdf, .xls, .xlsx, .csv">
                                                        <?php if(!empty($editData['uploaded_file'])): ?>
                                                            <small class="text-success mt-1 d-block"><i class="mdi mdi-check-circle"></i> Current File: <a href="/UI/admin/uploads/work_files/<?= $editData['uploaded_file'] ?>" target="_blank" class="text-decoration-none fw-bold"><?= $editData['uploaded_file'] ?></a></small>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            

                                            <div class="row mb-4">
                                                <div class="col-md-12">
                                                    <label class="form-label"><i class="mdi mdi-check-all"></i> Work Done</label>
                                                    <textarea name="work_done" class="form-control border-success" rows="4" placeholder="Update your daily progress here..." required style="height: 750px;"><?= htmlspecialchars($editData['work_done'] ?? '') ?></textarea>
                                                </div>
                                            </div>

                                            <div class="text-center">
                                                <button type="submit" name="save_work" class="btn btn-primary px-5 py-2 fw-bold rounded-pill shadow-sm">
                                                    <i class="mdi mdi-check-circle-outline me-1"></i> Submit Work
                                                </button>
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
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
    <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
    <script src="../resources/vendors/quill/quill.min.js"></script>
    <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
    <script src="../resources/js/editorDemo.js"></script>
    <script src="../resources/js/data-table.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
</body>
</html>