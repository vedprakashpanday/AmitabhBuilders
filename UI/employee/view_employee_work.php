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


// ==========================================
// 1. Fetch Employee & Associate List (UNION)
// ==========================================
$emp_list = [];
try {
    $userQuery = "
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id, 
            full_name COLLATE utf8mb4_general_ci AS name, 
            'Associate' COLLATE utf8mb4_general_ci AS role 
        FROM adm_regist
        
   
        
        ORDER BY name ASC
    ";
    $stmtUsers = $pdo->query($userQuery);
    $emp_list = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $emp_list = []; 
    $userDbError = $e->getMessage();  
}

// ==========================================
// 2. Filter Logic
// ==========================================
$selected_emp_raw = $_GET['employee_name'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default to start of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t');      // Default to end of current month
$work_list = [];
$searched_emp_id = '';
$searched_emp_name = '';

if (!empty($selected_emp_raw)) {
    // Extract ID from "Name - ID" format
    $parts = explode(" - ", $selected_emp_raw);
    $searched_emp_id = trim(end($parts));
    $searched_emp_name = trim($parts[0]);

    try {
        $stmt_work = $pdo->prepare("SELECT * FROM tbl_daily_work WHERE member_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date DESC");
        $stmt_work->execute([$searched_emp_id, $start_date, $end_date]);
        $work_list = $stmt_work->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<script>alert('Error fetching data.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Employee Work Report</title>
    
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
        .filter-card { background: #fff; border-radius: 12px; padding: 25px; margin-bottom: 25px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .form-label { font-weight: 600; color: #444; font-size: 13px; text-transform: uppercase; }
        .form-control { border-radius: 8px; border: 1px solid #d1d5db; padding: 10px 15px; }
        .form-control:focus { border-color: #5472d4; box-shadow: 0 0 0 0.2rem rgba(84, 114, 212, 0.25); }
        
        .result-header { background: #5472d4; color: #fff; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; }
        .result-header h5 { margin: 0; font-weight: 700; }
        
        /* 🔥 TASK CARD UI 🔥 */
        .task-card { background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 20px; border: 1px solid #e2e8f0; transition: all 0.3s; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .task-card:hover { box-shadow: 0 8px 20px rgba(0,0,0,0.08); border-color: #5472d4; transform: translateY(-2px); }
        
        .task-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 12px; margin-bottom: 15px; }
        .task-date { font-size: 15px; color: #333; font-weight: 800; margin: 0; display: flex; align-items: center; }
        
        .task-label { font-size: 11px; color: #888; text-transform: uppercase; font-weight: 800; margin-bottom: 6px; display: block; letter-spacing: 0.5px; }
        .task-text { font-size: 14px; color: #444; line-height: 1.6; margin-bottom: 15px; background: #f8f9fa; padding: 12px 15px; border-radius: 8px; border: 1px solid #f1f1f1; }
        
        /* Green box for completed work */
        .task-text-success { color: #0f5132; background-color: #d1e7dd; border: 1px solid #badbcc; }
        .task-text-pending { color: #842029; background-color: #f8d7da; border: 1px solid #f5c2c7; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                
                <?php include "employeesidepanelheader.php"; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="row">
                            <div class="col-12">
                                <h4 class="text-dark fw-bold mb-4"><i class="mdi mdi-text-box-search-outline text-primary me-2"></i> Employee Work Report</h4>
                            </div>
                        </div>

                        <!-- 1. FILTER CARD -->
                        <div class="filter-card">
                            <form method="GET" class="row align-items-end">
                                <div class="col-md-5 mb-3 mb-md-0">
                                    <label class="form-label text-muted">Select Employee / Associate</label>
                                    <input type="text" name="employee_name" class="form-control fw-bold text-primary" list="empList" placeholder="Search by Name or ID..." autocomplete="off" required value="<?= htmlspecialchars($selected_emp_raw) ?>">
                                    <datalist id="empList">
                                        <?php foreach ($emp_list as $emp): ?>
                                            <option value="<?= htmlspecialchars($emp['name']) ?> - <?= htmlspecialchars($emp['id']) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="col-md-3 mb-3 mb-md-0">
                                    <label class="form-label text-muted">Start Date</label>
                                    <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>" required>
                                </div>
                                <div class="col-md-3 mb-3 mb-md-0">
                                    <label class="form-label text-muted">End Date</label>
                                    <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>" required>
                                </div>
                                <div class="col-md-1">
                                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm rounded-3"><i class="mdi mdi-magnify fs-5"></i></button>
                                </div>
                            </form>
                        </div>

                        <!-- 2. RESULT SECTION -->
                        <?php if (!empty($selected_emp_raw)): ?>
                            
                            <div class="result-header shadow-sm">
                                <h5><i class="mdi mdi-account-circle me-2"></i> Work History: <?= htmlspecialchars($searched_emp_name) ?> (<?= htmlspecialchars($searched_emp_id) ?>)</h5>
                                <span><i class="mdi mdi-calendar-range me-1"></i> <?= date('d M Y', strtotime($start_date)) ?> to <?= date('d M Y', strtotime($end_date)) ?></span>
                            </div>

                            <div class="row">
                                <?php if(count($work_list) > 0): ?>
                                    <?php foreach($work_list as $row): ?>
                                        <div class="col-md-6 col-xl-4">
                                            <div class="task-card">
                                                
                                                <div class="task-header">
                                                    <h6 class="task-date">
                                                        <i class="mdi mdi-calendar-check text-primary me-2 fs-4"></i> 
                                                        <?= date('d M, Y', strtotime($row['work_date'])) ?>
                                                    </h6>
                                                    <div>
                                                        <span class="badge <?= $row['status'] == 'Completed' ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2 rounded-pill">
                                                            <?= $row['status'] ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <span class="task-label"><i class="mdi mdi-briefcase-outline"></i> Task Assigned</span>
                                                <div class="task-text text-dark">
                                                    <?= nl2br(htmlspecialchars($row['work_assign'] ?: 'No specific task assigned. User initiated.')) ?>
                                                </div>

                                                <span class="task-label"><i class="mdi mdi-check-all"></i> Work Done Details</span>
                                                <div class="task-text <?= empty($row['work_done']) ? 'task-text-pending fst-italic' : 'task-text-success fw-bold' ?>">
                                                    <?= nl2br(htmlspecialchars($row['work_done'] ?: 'Work update is pending from user.')) ?>
                                                </div>

                                                <?php if(!empty($row['uploaded_file'])): ?>
                                                    <div class="mt-3 pt-3 border-top text-end">
                                                        <a href="/UI/admin/uploads/work_files/<?= $row['uploaded_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill fw-bold px-3">
                                                            <i class="mdi mdi-file-download-outline me-1"></i> View
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                                
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm border">
                                        <i class="mdi mdi-file-hidden text-muted" style="font-size: 80px;"></i>
                                        <h4 class="text-muted mt-3 fw-bold">No Work Records Found!</h4>
                                        <p class="text-muted">There are no work updates from <?= htmlspecialchars($searched_emp_name) ?> between the selected dates.</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                        <?php else: ?>
                            <!-- Empty State BEFORE Search -->
                            <div class="col-12 text-center py-5 mt-4">
                                <i class="mdi mdi-text-box-search-outline text-secondary" style="font-size: 100px; opacity: 0.5;"></i>
                                <h4 class="text-secondary mt-3 fw-bold">Select an employee and date range to view their work history.</h4>
                            </div>
                        <?php endif; ?>

                    </div>
                    <?php include "employee-footer.php"; ?>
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