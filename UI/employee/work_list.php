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

$member_id = $_SESSION['sponsor_id'];

// Fetch Employee Details for Top Bar
$stmt_emp = $pdo->prepare("SELECT member_id, full_name, designation FROM adm_regist WHERE member_id = ?");
$stmt_emp->execute([$member_id]);
$emp_info = $stmt_emp->fetch(PDO::FETCH_ASSOC);

if (!$emp_info) {
    $emp_name = "User";
    $emp_desig = "Associate";
} else {
    $emp_name = $emp_info['full_name'];
    $emp_desig = $emp_info['designation'];
}

// Filter Logic
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month default
$end_date = $_GET['end_date'] ?? date('Y-m-t');      // Last day of current month default

$stmt_work = $pdo->prepare("SELECT * FROM tbl_daily_work WHERE member_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date DESC");
$stmt_work->execute([$member_id, $start_date, $end_date]);
$work_list = $stmt_work->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers |Work List</title>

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
        .profile-bar {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background: #fff;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .profile-item {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            text-align: center;
        }

        .profile-item i {
            font-size: 24px;
            color: #0d6efd;
            margin-bottom: 5px;
        }

        .profile-item span {
            font-size: 12px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .profile-item strong {
            font-size: 15px;
            color: #333;
        }

        .filter-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #eee;
        }

        /* 🔥 NEW FIXED CARD UI 🔥 */
        /* 🔥 FIXED CARD UI (Equal Height) 🔥 */
        .task-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .task-card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border-color: #0d6efd;
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }

        .task-date {
            font-size: 14px;
            color: #6c757d;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
        }

        .task-label {
            font-size: 12px;
            color: #888;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 5px;
            display: block;
        }

        /* 🔥 Text Truncate Logic 🔥 */
        .task-text {
            font-size: 14px;
            color: #444;
            line-height: 1.6;
            margin-bottom: 15px;
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 6px;
            border: 1px solid #f1f1f1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .task-text-success {
            color: #0f5132;
            background-color: #d1e7dd;
            border: 1px solid #badbcc;
        }

        /* 🔥 Button Fix - Single Line 🔥 */
        .card-actions {
            margin-top: auto;
            border-top: 1px solid #eee;
            padding-top: 15px;
            display: flex;
            flex-wrap: nowrap;
            gap: 5px;
            overflow-x: auto;
        }

        .card-actions .btn,
        .card-actions .edit-btn {
            flex: 1;
            white-space: nowrap;
            padding: 8px 4px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            border-radius: 5px;
        }

        .card-actions i {
            margin-right: 3px !important;
            font-size: 14px;
        }

        .edit-btn {
            background: #ffc107;
            color: #000;
            font-weight: bold;
        }

        .edit-btn:hover {
            background: #e0a800;
            color: #000;
        }

        .task-label {
            font-size: 12px;
            color: #888;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 5px;
            display: block;
        }

        .task-text {
            font-size: 14px;
            color: #444;
            line-height: 1.6;
            margin-bottom: 15px;
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 6px;
            border: 1px solid #f1f1f1;
        }

        /* Green box for completed work */
        .task-text-success {
            color: #0f5132;
            background-color: #d1e7dd;
            border: 1px solid #badbcc;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <?php include "employeesidepanelheader.php"; // Ya adminheadersidepanel.php 
                ?>

                <div class="main-panel">
                    <div class="content-wrapper mx-3 pt-3">

                        <!-- Top Profile Info Bar -->
                        <div class="row">
                            <div class="col-12">
                                <div class="profile-bar row">
                                    <div class="col-md-4 profile-item border-end">
                                        <i class="mdi mdi-account-outline"></i>
                                        <span>Employee ID</span>
                                        <strong><?= htmlspecialchars($member_id) ?></strong>
                                    </div>
                                    <div class="col-md-4 profile-item border-end">
                                        <i class="mdi mdi-card-account-details-outline"></i>
                                        <span>Name</span>
                                        <strong><?= htmlspecialchars(strtoupper($emp_name)) ?></strong>
                                    </div>
                                    <div class="col-md-4 profile-item">
                                        <i class="mdi mdi-tie"></i>
                                        <span>Designation</span>
                                        <strong><?= htmlspecialchars(strtoupper($emp_desig)) ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Date Filter Form -->
                        <div class="filter-card shadow-sm">
                            <form method="GET" class="row align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label text-muted fw-bold small">Start Date</label>
                                    <input type="date" name="start_date" class="form-control border-primary" value="<?= $start_date ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-muted fw-bold small">End Date</label>
                                    <input type="date" name="end_date" class="form-control border-primary" value="<?= $end_date ?>">
                                </div>
                                <div class="col-md-4 mt-3 mt-md-0">
                                    <button type="submit" class="btn btn-dark w-100 fw-bold py-2"><i class="mdi mdi-filter me-1"></i> Fetch Work List</button>
                                </div>
                            </form>
                        </div>

                        <!-- Work List Cards -->
                        <div class="row">
                            <?php if (count($work_list) > 0): ?>
                                <?php foreach ($work_list as $row): ?>
                                 <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="task-card">
                                            
                                            <div class="task-header">
                                                <h6 class="task-date">
                                                    <i class="mdi mdi-calendar-check text-primary me-2 fs-5"></i> 
                                                    <?= date('d M, Y', strtotime($row['work_date'])) ?>
                                                </h6>
                                                <span class="badge <?= $row['status'] == 'Completed' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                                    <?= $row['status'] ?>
                                                </span>
                                            </div>

                                            <span class="task-label">Work Assigned</span>
                                            <div class="task-text text-dark">
                                                <?= htmlspecialchars(strip_tags($row['work_assign'] ?: 'No assignment details.')) ?>
                                            </div>

                                            <span class="task-label">Work Done</span>
                                            <div class="task-text <?= empty($row['work_done']) ? 'text-danger fst-italic' : 'task-text-success fw-bold' ?>">
                                                <?= htmlspecialchars(strip_tags($row['work_done'] ?: 'Not updated yet.')) ?>
                                            </div>

                                            <div id="full-assign-<?= $row['id'] ?>" class="d-none"><?= nl2br(htmlspecialchars($row['work_assign'] ?? '')) ?></div>
                                            <div id="full-done-<?= $row['id'] ?>" class="d-none">
                                                <?php 
                                                    $wd_text = trim($row['work_done'] ?? '');
                                                    if($wd_text !== '') {
                                                        echo "<ul style='padding-left:15px; margin:0; font-size:14px;'>";
                                                        foreach(explode("\n", $wd_text) as $line) {
                                                            if(trim($line) !== '') echo "<li>".htmlspecialchars(trim($line))."</li>";
                                                        }
                                                        echo "</ul>";
                                                    } else {
                                                        echo "<em>Pending...</em>";
                                                    }
                                                ?>
                                            </div>
                                            <div id="full-remarks-<?= $row['id'] ?>" class="d-none"><?= nl2br(htmlspecialchars($row['remarks'] ?? 'No remarks provided.')) ?></div>

                                            <div class="card-actions">
                                                <button type="button" class="btn btn-info text-white fw-bold view-details-btn" data-id="<?= $row['id'] ?>">
                                                    <i class="mdi mdi-eye"></i> View
                                                </button>

                                                <?php if(date('Y-m-d', strtotime($row['work_date'])) === date('Y-m-d')): ?>
                                                    <a href="daily_sheet.php?edit_id=<?= $row['id'] ?>" class="edit-btn shadow-sm" title="Edit Task">
                                                        <i class="mdi mdi-pencil"></i> Edit
                                                    </a>
                                                <?php endif; ?>

                                                <?php if(!empty($row['remarks'])): ?>
                                                    <button type="button" class="btn btn-danger text-white fw-bold view-remarks-btn" data-id="<?= $row['id'] ?>">
                                                        <i class="mdi mdi-comment-alert"></i> Remarks
                                                    </button>
                                                <?php endif; ?>

                                                <?php if(!empty($row['uploaded_file'])): ?>
                                                    <a href="/UI/admin/uploads/work_files/<?= $row['uploaded_file'] ?>" target="_blank" class="btn btn-success text-white fw-bold">
                                                        <i class="mdi mdi-download"></i> My File
                                                    </a>
                                                <?php endif; ?>

                                                <?php if(!empty($row['work_files'])): ?>
                                                    <a href="/UI/admin/uploads/work_files/work_files/<?= $row['work_files'] ?>" target="_blank" class="btn btn-primary text-white fw-bold">
                                                        <i class="mdi mdi-download"></i> Adm File
                                                    </a>
                                                <?php endif; ?>
                                            </div>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center py-5">
                                    <h4 class="text-muted"><i class="mdi mdi-emoticon-sad-outline fs-1"></i><br>No work records found for this date range.</h4>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="mdi mdi-information-outline"></i> Full Work Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 class="text-primary fw-bold border-bottom pb-2">Task Assigned</h6>
                    <div id="modal-assign-content" class="mb-4 text-dark" style="font-size: 15px; line-height: 1.6;"></div>

                    <h6 class="text-success fw-bold border-bottom pb-2">Work Done</h6>
                    <div id="modal-done-content" class="text-dark" style="font-size: 15px; line-height: 1.6;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="remarksModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="mdi mdi-comment-alert"></i> Admin Remarks</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="modal-remarks-content" class="text-danger fw-bold" style="font-size: 16px; line-height: 1.6;"></div>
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
            // Handle "View Full Details" Button Click
            $('.view-details-btn').click(function() {
                let id = $(this).data('id');
                let assignContent = $('#full-assign-' + id).html();
                let doneContent = $('#full-done-' + id).html();
                
                $('#modal-assign-content').html(assignContent);
                $('#modal-done-content').html(doneContent);
                $('#detailsModal').modal('show');
            });

            // Handle "Remarks" Button Click
            $('.view-remarks-btn').click(function() {
                let id = $(this).data('id');
                let remarksContent = $('#full-remarks-' + id).html();
                
                $('#modal-remarks-content').html(remarksContent);
                $('#remarksModal').modal('show');
            });
        });
    </script>
</body>

</html>