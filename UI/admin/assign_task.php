<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// Check login
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

// 🔥 AUTO ADD 'remarks' COLUMN IF NOT EXISTS 🔥
try {
    $pdo->query("SELECT remarks FROM tbl_daily_work LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE tbl_daily_work ADD COLUMN remarks TEXT NULL AFTER work_done");
}

// 🔥 AUTO CREATE COMMON TASK TABLE 🔥
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_common_tasks` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `work_date` date NOT NULL,
      `common_task_desc` longtext NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `work_date` (`work_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {}

// 🔥 COMMON TASK AJAX LOGIC 🔥
if(isset($_POST['action'])) {
    if($_POST['action'] == 'check_common_task') {
        $date = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT common_task_desc FROM tbl_common_tasks WHERE work_date = ?");
        $stmt->execute([$date]);
        $res = $stmt->fetchColumn();
        echo json_encode(['exists' => $res ? true : false, 'task' => $res]);
        exit;
    }

    if($_POST['action'] == 'save_common_task') {
        $date = date('Y-m-d');
        $task = trim($_POST['common_task']);
        
        // 1. Save in Common Task Table (Upsert)
        $stmt = $pdo->prepare("INSERT INTO tbl_common_tasks (work_date, common_task_desc) VALUES (?, ?) ON DUPLICATE KEY UPDATE common_task_desc = ?");
        $stmt->execute([$date, $task, $task]);

        // 2. Assign to ALL Active Employees
        $empStmt = $pdo->query("SELECT member_id FROM adm_regist WHERE emp_status = 'Active' AND member_id LIKE 'ABA%'");
        $employees = $empStmt->fetchAll(PDO::FETCH_COLUMN);

        foreach($employees as $emp_id) {
            // Check if employee already has task today
            $chk = $pdo->prepare("SELECT id, work_assign FROM tbl_daily_work WHERE member_id = ? AND work_date = ?");
            $chk->execute([$emp_id, $date]);
            $existing = $chk->fetch(PDO::FETCH_ASSOC);

            $formatted_task = "**[COMMON TASK FOR TODAY]**\n" . $task;

            if($existing) {
                // If common task string not in work_assign, append it (Upsert logic)
                if (strpos($existing['work_assign'], "[COMMON TASK FOR TODAY]") === false) {
                    $new_work = $formatted_task . "\n\n**[PERSONAL TASK]**\n" . $existing['work_assign'];
                    $pdo->prepare("UPDATE tbl_daily_work SET work_assign = ? WHERE id = ?")->execute([$new_work, $existing['id']]);
                }
            } else {
                $pdo->prepare("INSERT INTO tbl_daily_work (member_id, work_date, work_assign, status) VALUES (?, ?, ?, 'Pending')")->execute([$emp_id, $date, $formatted_task]);
            }
        }
        echo 'success'; exit;
    }
}

// ==========================================
// 1. AJAX ACTIONS (SAFE JSON HANDLING)
// ==========================================
if(isset($_POST['action'])) {
    
    // FETCH DESIGNATION
    if($_POST['action'] == 'get_designation') {
        $emp_id = trim($_POST['emp_id']);
        $designation = "Associate";
        if (strpos($emp_id, 'ABA') === 0) {
            $stmt = $pdo->prepare("SELECT designation FROM adm_regist WHERE member_id = ?");
            $stmt->execute([$emp_id]);
            $designation = $stmt->fetchColumn() ?: "Employee";
        } elseif (strpos($emp_id, 'ABM') === 0) {
            $stmt = $pdo->prepare("SELECT designation FROM tbl_regist WHERE mem_sid = ?");
            $stmt->execute([$emp_id]);
            $designation = $stmt->fetchColumn() ?: "Associate";
        }
        echo $designation; exit;
    }

    // DELETE TASK
    if($_POST['action'] == 'delete_task') {
        $del_id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM tbl_daily_work WHERE id = ?");
        echo $stmt->execute([$del_id]) ? 'success' : 'error'; exit;
    }

    // SERVER-SIDE DATATABLE (SSP) FIX
    if($_POST['action'] == 'fetch_assigned_work') {
        $draw = intval($_POST['draw']);
        $start = intval($_POST['start']);
        $length = intval($_POST['length']);
        $today = date('Y-m-d');

        try {
            // Total count for today
            $stmtCount = $pdo->prepare("SELECT COUNT(id) FROM tbl_daily_work WHERE work_date = ?");
            $stmtCount->execute([$today]);
            $totalRecords = $stmtCount->fetchColumn();

            // Fetch Data with COLLATE to prevent JSON errors
            $sql = "SELECT dw.*, 
                    COALESCE(adm.full_name, dw.member_id) as member_name
                    FROM tbl_daily_work dw
                    LEFT JOIN adm_regist adm ON dw.member_id COLLATE utf8mb4_general_ci = adm.member_id COLLATE utf8mb4_general_ci
                   
                    WHERE dw.work_date = ? AND dw.member_id LIKE 'ABA%'
                    ORDER BY dw.id DESC LIMIT ?, ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $today, PDO::PARAM_STR);
            $stmt->bindValue(2, $start, PDO::PARAM_INT);
            $stmt->bindValue(3, $length, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];
            foreach($rows as $row) {
               // Web URL Path start with / to automatically pick the root domain
$file_link = !empty($row['work_files']) ? '<a href="/UI/admin/uploads/work_files/work_files/'.$row['work_files'].'" target="_blank" class="btn btn-xs btn-outline-info">View</a>' : '-';

$uploaded_file_link = !empty($row['uploaded_file']) ? '<a href="/UI/admin/uploads/work_files/'.$row['uploaded_file'].'" target="_blank" class="btn btn-xs btn-outline-info">View</a>' : '-';
                
                $wd_text = trim($row['work_done'] ?? '');
$wd_list = "-";
if($wd_text !== '') {
    $lines = explode("\n", $wd_text);
    $wd_list = "<ul style='padding-left:15px; margin:0; text-align:left; font-size:12px;'>";
    foreach($lines as $line) {
        if(trim($line) !== '') $wd_list .= "<li>".htmlspecialchars(trim($line))."</li>";
    }
    $wd_list .= "</ul>";
}

$action_btns = '<div class="btn-group">
    <button type="button" class="btn btn-sm btn-warning edit-task" data-id="'.$row['id'].'" data-mid="'.$row['member_id'].'" data-mname="'.htmlspecialchars($row['member_name']).'" data-work="'.htmlspecialchars($row['work_assign']).'" data-date="'.$row['work_date'].'" data-remarks="'.htmlspecialchars($row['remarks'] ?? '').'"><i class="mdi mdi-pencil"></i></button>
    <button type="button" class="btn btn-sm btn-danger delete-task" data-id="'.$row['id'].'"><i class="mdi mdi-delete"></i></button>
</div>';

$data[] = [
    "sr_no" => $row['id'],
    "name" => '<b>'.htmlspecialchars($row['member_name']).'</b><br><small>'.$row['member_id'].'</small>',
    "work" => nl2br(htmlspecialchars($row['work_assign'])),
    "file" => $file_link,
    "status" => '<span class="badge '.($row['status'] == 'Completed' ? 'bg-success' : 'bg-warning').'">'.$row['status'].'</span>',
    "work_done" => $wd_list, // 🔥 Point wise format applied
    "remarks" => nl2br(htmlspecialchars($row['remarks'] ?? '-')), // 🔥 Remarks Column
    "uploaded_file" => $uploaded_file_link,
    "action" => $action_btns
];
            }

            // Clean output buffer before sending JSON
            if (ob_get_length()) ob_clean();
            header('Content-Type: application/json');
            echo json_encode([
                "draw" => $draw,
                "recordsTotal" => intval($totalRecords),
                "recordsFiltered" => intval($totalRecords),
                "data" => $data
            ]);
        } catch (Exception $e) {
            echo json_encode(["error" => $e->getMessage()]);
        }
        exit;
    }
}

// ==========================================
// 2. HANDLE FORM SUBMISSION (SAVE/UPDATE)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_task'])) {
    $raw_emp = $_POST['employee_name'];
    $parts = explode(" - ", $raw_emp);
    $member_id = trim(end($parts)); 

    $work_date = $_POST['work_date'];
    $work_assign = trim($_POST['work_assign']);
    $db_id = $_POST['edit_db_id'] ?? '';
    $file_name = $_POST['old_file'] ?? '';
$remarks = trim($_POST['remarks'] ?? '');
    // 🔥 BULLETPROOF FILE UPLOAD LOGIC 🔥
    if (isset($_FILES['work_file']) && $_FILES['work_file']['name'] != '') {
        
        if ($_FILES['work_file']['error'] !== UPLOAD_ERR_OK) {
            $err_code = $_FILES['work_file']['error'];
            echo "<script>alert('Upload Failed! Error Code: $err_code');</script>";
        } else {
            $ext = pathinfo($_FILES['work_file']['name'], PATHINFO_EXTENSION);
            
            // THE FIX: Remove slash (/) from ID so it doesn't create fake folders
            $safe_member_id = str_replace('/', '_', $member_id); 
            $file_name = "Task_" . $safe_member_id . '_' . time() . '.' . $ext;
            
            // EXACT ABSOLUTE PATH
            $upload_dir = '/var/www/html/jankivilla.com/UI/admin/uploads/work_files/work_files/';
            
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Move file to exact destination
            if (!move_uploaded_file($_FILES['work_file']['tmp_name'], $upload_dir . $file_name)) {
                echo "<script>alert('File moving failed! Check folder permissions.');</script>";
                $file_name = $_POST['old_file'] ?? ''; // fallback
            }
        }
    }

  // 🔥 UPSERT LOGIC WITH COMMON TASK 🔥
    $apply_common = isset($_POST['apply_common']) ? true : false;
    $final_task = $work_assign;

    if ($apply_common) {
        $stmt_ct = $pdo->prepare("SELECT common_task_desc FROM tbl_common_tasks WHERE work_date = ?");
        $stmt_ct->execute([$work_date]);
        $ct = $stmt_ct->fetchColumn();
        if ($ct) {
            $final_task = "**[COMMON TASK FOR TODAY]**\n" . $ct;
            if(!empty($work_assign)) {
                $final_task .= "\n\n**[PERSONAL TASK]**\n" . $work_assign;
            }
        }
    }

    // Check if entry already exists for today to force UPSERT
    if(empty($db_id)) {
        $chk = $pdo->prepare("SELECT id FROM tbl_daily_work WHERE member_id = ? AND work_date = ?");
        $chk->execute([$member_id, $work_date]);
        $exists_id = $chk->fetchColumn();
        if($exists_id) $db_id = $exists_id;
    }

    if (empty($db_id)) {
        $stmt = $pdo->prepare("INSERT INTO tbl_daily_work (member_id, work_date, work_assign, work_files, remarks, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->execute([$member_id, $work_date, $final_task, $file_name, $remarks]);
        $msg = "Assigned Successfully!";
    } else {
        $stmt = $pdo->prepare("UPDATE tbl_daily_work SET member_id=?, work_date=?, work_assign=?, work_files=?, remarks=? WHERE id=?");
        $stmt->execute([$member_id, $work_date, $final_task, $file_name, $remarks, $db_id]);
        $msg = "Updated Successfully!";
    }
    echo "<script>alert('$msg'); window.location.href='';</script>";
    exit;
}
// Fetch Data for Datalist
try {
    $userQuery = "
       
        
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id, 
            full_name COLLATE utf8mb4_general_ci AS name, 
            'Employee' COLLATE utf8mb4_general_ci AS role 
        FROM adm_regist where emp_status='active'
        
        ORDER BY name ASC
    ";
    $stmtUsers = $pdo->query($userQuery);
    $emp_list = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $emp_list = []; 
    $userDbError = $e->getMessage(); 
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
        .custom-card { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border: none; overflow: hidden; margin-top: 20px; }
        .card-header-blue { background: #5472d4; color: #fff; text-align: center; padding: 15px; font-size: 20px; font-weight: 600; }
        .form-label { font-weight: 600; font-size: 13px; }
        .btn-submit { background: #4e66ea; border: none; padding: 10px 30px; font-weight: bold; border-radius: 30px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <?php include "adminheadersidepanel.php"; ?>
                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="row justify-content-center">
                            <div class="col-md-11">
                                <div class="custom-card mb-4">
                                    <div class="card-header-blue" id="form_title">Assign Employee Task for Today</div>
                                    <div class="card-body p-4">
                                        <form method="POST" enctype="multipart/form-data" id="taskForm">
                                            <input type="hidden" name="edit_db_id" id="edit_db_id">
                                            <input type="hidden" name="old_file" id="old_file">
                                            <div class="row mb-3">
                                                <div class="col-md-4">
                                                    <label class="form-label text-primary">Select Employee</label>
                                                    <input type="text" name="employee_name" id="emp_name_input" class="form-control fw-bold" list="empList" placeholder="Type name..." required>
                                                    <datalist id="empList">
                                                        <?php foreach ($emp_list as $emp): ?>
                                                            <option value="<?= htmlspecialchars($emp['name']) ?> - <?= htmlspecialchars($emp['id']) ?>"></option>
                                                        <?php endforeach; ?>
                                                    </datalist>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Designation</label>
                                                    <input type="text" id="designation_input" class="form-control bg-light fw-bold" readonly>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Task Date</label>
                                                    <input type="date" name="work_date" id="work_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                                </div>
                                            </div>
                                            <div class="row mb-3">
                                              <div class="col-md-8">
    <div class="d-flex justify-content-between align-items-center">
        <label class="form-label mb-0">Work Description (Personal)</label>
        
        <div class="d-flex gap-3">
            <div class="form-check form-switch m-0">
                <input class="form-check-input cursor-pointer" type="checkbox" id="applyCommonTaskToggle" name="apply_common" value="1">
                <label class="form-check-label text-primary fw-bold" for="applyCommonTaskToggle">Apply Common Task</label>
            </div>
            <div class="form-check form-switch m-0">
                <input class="form-check-input cursor-pointer" type="checkbox" id="editCommonTaskToggle">
                <label class="form-check-label text-warning fw-bold" for="editCommonTaskToggle">Edit Common Work</label>
            </div>
        </div>
    </div>
    
    <textarea name="work_assign" id="work_assign" class="form-control mt-2 mb-2" style="min-height: 450px;" placeholder="Type personal task here..."></textarea>
    
    <div id="remarks_div" style="display: none;">
        <label class="form-label text-danger">Admin Remarks</label>
        <textarea name="remarks" id="remarks" class="form-control border-danger" rows="2" placeholder="Enter remarks here..."></textarea>
    </div>
</div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Attachment</label>
                                                    <input type="file" name="work_file" class="form-control">
                                                </div>
                                            </div>
                                            <div class="text-center">
                                                <button type="submit" name="submit_task" id="btn_submit" class="btn btn-primary btn-submit text-white">Submit Task</button>
                                                <button type="button" onclick="window.location.reload()" class="btn btn-secondary rounded-pill ms-2">Reset</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="custom-card">
                                    <div class="p-3 border-bottom">
                                        <h5 class="fw-bold mb-0">Today's Assigned Tasks (<?= date('d-M-Y') ?>)</h5>
                                    </div>
                                    <div class="p-3 table-responsive">
                                        <table id="workTable" class="table table-hover w-100">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Employee Details</th>
                                                    <th>Task Description</th>
                                                    <th>File</th>
                                                    
                                                    <th>Status</th>
<th>Work Done</th>
<th>Remarks</th> <th>Uploaded File</th>
<th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="commonTaskModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white"><i class="mdi mdi-bullseye"></i> Manage Common Task for Today</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label fw-bold text-dark">Common Task Details</label>
                    <textarea id="common_task_desc" class="form-control border-primary" style="min-height: 450px;" placeholder="Write a common task to be assigned to all active employees..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success fw-bold" id="saveCommonTaskBtn"><i class="mdi mdi-content-save"></i> Save & Assign to All Active Employees</button>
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

    <script>
        $(document).ready(function() {
            var table = $('#workTable').DataTable({
                "processing": true,
                "serverSide": true,
                "dom": 'Bfrtip',
                "buttons": [
                    {
                        extend: 'excelHtml5',
                        text: 'Export Excel',
                        className: 'btn btn-success fw-bold mb-3'
                    }
                ],
                "ajax": {
                    "url": "",
                    "type": "POST",
                    "data": { "action": "fetch_assigned_work" }
                },
                "columns": [
                    { "data": "sr_no" },
                    { "data": "name" },
                    { "data": "work" },
                    { "data": "file" },
                    { "data": "status" },
                    { "data": "work_done" },
                    { "data": "remarks" }, /* 🔥 NEW */
                    { "data": "uploaded_file" },
                    { "data": "action" }
                ],
                "pageLength": 10
            });

            $('#emp_name_input').on('input', function() {
                let val = $(this).val();
                if(val.includes(" - ")) {
                    let id = val.split(" - ").pop().trim();
                    $.post('', { action: 'get_designation', emp_id: id }, function(res) {
                        $('#designation_input').val(res);
                    });
                }
            });

           $(document).on('click', '.edit-task', function() {
                $('#edit_db_id').val($(this).data('id'));
                $('#emp_name_input').val($(this).data('mname') + ' - ' + $(this).data('mid')).trigger('input');
                $('#work_date').val($(this).data('date'));
                $('#work_assign').val($(this).data('work'));
                
                // 🔥 Show & Fill Remarks Box 🔥
                $('#remarks').val($(this).data('remarks'));
                $('#remarks_div').show();

                $('#form_title').text("Update Task Details");
                $('#btn_submit').text("Update Worksheet").addClass('btn-info');
                window.scrollTo(0,0);
            });

            $(document).on('click', '.delete-task', function() {
                if(confirm("Confirm delete this assigned task?")) {
                    $.post('', { action: 'delete_task', id: $(this).data('id') }, function(res) {
                        if(res == 'success') table.ajax.reload();
                    });
                }
            });
        });

        // 🔥 APPLY COMMON TASK TOGGLE 🔥
            $('#applyCommonTaskToggle').change(function() {
                if($(this).is(':checked')) {
                    $.post('', {action: 'check_common_task'}, function(res) {
                        let data = JSON.parse(res);
                        if(!data.exists) {
                            $('#common_task_desc').val('');
                            $('#commonTaskModal').modal('show');
                        }
                    });
                }
            });

            // 🔥 EDIT COMMON TASK TOGGLE 🔥
            $('#editCommonTaskToggle').change(function() {
                if($(this).is(':checked')) {
                    $.post('', {action: 'check_common_task'}, function(res) {
                        let data = JSON.parse(res);
                        $('#common_task_desc').val(data.task || '');
                        $('#commonTaskModal').modal('show');
                    });
                    // Uncheck immediately so it acts like a trigger button
                    setTimeout(() => $(this).prop('checked', false), 300);
                }
            });

            // 🔥 SAVE COMMON TASK BUTTON 🔥
            $('#saveCommonTaskBtn').click(function() {
                let task = $('#common_task_desc').val();
                if(task.trim() === '') {
                    alert("Please write the common task!"); return;
                }
                
                $(this).text("Assigning...").prop('disabled', true);

                $.post('', {action: 'save_common_task', common_task: task}, function(res) {
                    if(res === 'success') {
                        alert('Common Task assigned to all active employees successfully!');
                        $('#commonTaskModal').modal('hide');
                        $('#applyCommonTaskToggle').prop('checked', true); // Keep it ON
                        table.ajax.reload(); // Refresh Datatable
                    } else {
                        alert("Error assigning tasks!");
                    }
                    $('#saveCommonTaskBtn').html('<i class="mdi mdi-content-save"></i> Save & Assign to All Active Employees').prop('disabled', false);
                });
            });
    </script>

    <?php if(isset($_GET['edit_id']) && !empty($_GET['edit_id'])): 
        $edit_id = intval($_GET['edit_id']);
        $stmt = $pdo->prepare("SELECT dw.*, adm.full_name FROM tbl_daily_work dw LEFT JOIN adm_regist adm ON dw.member_id COLLATE utf8mb4_general_ci = adm.member_id COLLATE utf8mb4_general_ci WHERE dw.id = ?");
        $stmt->execute([$edit_id]);
        $editData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($editData):
    ?>
    <script>
        $(document).ready(function() {
            // आधा सेकंड (500ms) का डिले ताकि पेज पूरी तरह लोड हो जाए
            setTimeout(function() {
                let editData = <?= json_encode($editData) ?>;
                
                // Form में डेटा भरें
                $('#edit_db_id').val(editData.id);
                $('#emp_name_input').val((editData.full_name || editData.member_id) + ' - ' + editData.member_id).trigger('input');
                $('#work_date').val(editData.work_date);
                $('#work_assign').val(editData.work_assign);
                
                // Remarks भरें और बॉक्स दिखाएँ
                $('#remarks').val(editData.remarks || '');
                $('#remarks_div').show();

                // Button और Title बदलें
                $('#form_title').text("Update Task Details");
                $('#btn_submit').text("Update Worksheet").addClass('btn-info');
                
                // पेज को एकदम ऊपर (Top) स्क्रॉल कर दें
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }, 500); 
        });
    </script>
    <?php endif; endif; ?>
</body>
</html>