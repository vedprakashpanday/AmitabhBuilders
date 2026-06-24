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

// ==========================================
// 1. Fetch Employee & Associate List (UNION)
// ==========================================
$emp_list = [];
try {
    $userQuery = "
       SELECT 
            mem_sid COLLATE utf8mb4_general_ci AS id, 
            m_name COLLATE utf8mb4_general_ci AS name, 
            'Associate' COLLATE utf8mb4_general_ci AS role 
        FROM tbl_regist where status='active'
        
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
    <title>Amitabh Builders & Developers | Associate Work Report</title>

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
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

    <style>
        .filter-card {
            background: #fff;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .form-label {
            font-weight: 600;
            color: #444;
            font-size: 13px;
            text-transform: uppercase;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #d1d5db;
            padding: 10px 15px;
        }

        .form-control:focus {
            border-color: #5472d4;
            box-shadow: 0 0 0 0.2rem rgba(84, 114, 212, 0.25);
        }

        .result-header {
            background: #5472d4;
            color: #fff;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .result-header h5 {
            margin: 0;
            font-weight: 700;
        }

        /* 🔥 TASK CARD UI (SCREEN ONLY) 🔥 */
     /* 🔥 TASK CARD UI (Equal Height & Flexbox) 🔥 */
        .task-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            height: 100%; 
            display: flex;
            flex-direction: column;
        }
        .task-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            border-color: #5472d4;
            transform: translateY(-2px);
        }
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .task-date { font-size: 15px; color: #333; font-weight: 800; margin: 0; display: flex; align-items: center; }
        .task-label { font-size: 11px; color: #888; text-transform: uppercase; font-weight: 800; margin-bottom: 6px; display: block; letter-spacing: 0.5px; }
        
        /* 🔥 Text Truncate Logic 🔥 */
        .task-text {
            font-size: 14px;
            color: #444;
            line-height: 1.6;
            margin-bottom: 15px;
            background: #f8f9fa;
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #f1f1f1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .task-text-success { color: #0f5132; background-color: #d1e7dd; border: 1px solid #badbcc; }
        .task-text-pending { color: #842029; background-color: #f8d7da; border: 1px solid #f5c2c7; }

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
        .card-actions .btn {
            flex: 1; 
            white-space: nowrap; 
            padding: 8px 4px; 
            font-size: 12px; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-actions .btn i { margin-right: 3px !important; font-size: 14px; }

        /* ==========================================
           🔥 PRINT CSS & WATERMARK LOGIC 🔥
        ========================================== */
        @media screen {
            .print-only {
                display: none !important;
            }
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 15px;
            width: 100%;
            position: relative;
            z-index: 1;
            background: #fff;
        }

        .header-logo {
            width: 22%;
            text-align: left;
        }

        .logo-image {
            width: 140px;
            height: auto;
        }

        .iso {
            font-size: 7px;
            color: #c00000;
            font-weight: bold;
            margin-top: 5px;
            text-align: center;
            width: 140px;
        }

        .header-text {
            width: 78%;
            text-align: center;
        }

        .company-title {
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
            color: #000;
        }

        .cin-text {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .small-text {
            font-size: 11px;
            line-height: 1.2;
        }

        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
        }

        .watermark img {
            width: 70%;
            max-width: 600px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm !important;
            }

            body {
                background: #fff !important;
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

             .header-logo {
            width: 15%;
            text-align: left;
        }

         .header-text {
            width: 70%;
            text-align: center;
        }
            /* Hide elements not needed in print */
            .no-print,
            .filter-card,
            .navbar,
            .sidebar,
            footer,
            .footer {
                display: none !important;
            }

            .print-only {
                display: block !important;
            }

            /* Prevent Table Cutoff */
            .wrapper,
            .container-scroller,
            .container-fluid,
            .page-body-wrapper,
            .main-panel,
            .content-wrapper {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }

            .logo-image {
                width: 140px;
                height: auto;
            }

            .iso {
                font-size: 7px;
                color: #c00000;
                font-weight: bold;
                margin-top: 5px;
                text-align: center;
                width: 140px;
            }

            .company-title {
                font-size: 21px;
                font-weight: 900;
                letter-spacing: 0.5px;
                margin-bottom: 3px;
                color: #000;
            }

            .small-text {
                font-size: 11px;
                line-height: 1.4;
            }

            .watermark {
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                z-index: 0 !important;
            }

            .result-header {
                background: transparent !important;
                color: #000 !important;
                padding: 0 !important;
                margin-bottom: 15px !important;
                border: none !important;
            }

            .result-header h5 {
                font-size: 16px !important;
                font-weight: bold;
            }

            /* PRINT TABLE STYLING */
            .print-table {
                width: 100% !important;
                max-width: 100% !important;
                border-collapse: collapse !important;
                border: 1px solid #000 !important;
                table-layout: fixed !important;
            }

            .print-table th,
            .print-table td {
                border: 1px solid #000 !important;
                padding: 6px !important;
                text-align: left;
                vertical-align: top;
                font-size: 11px !important;
                color: #000 !important;
                white-space: normal !important;
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
            }

            .print-table th {
                background-color: #f2f2f2 !important;
                font-weight: bold;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include "adminheadersidepanel.php"; ?>

                <div class="main-panel w-100">
                    <div class="content-wrapper">

                        <div class="row no-print">
                            <div class="col-12">
                                <h4 class="text-dark fw-bold mb-4"><i class="mdi mdi-text-box-search-outline text-primary me-2"></i> Associate Work Report</h4>
                            </div>
                        </div>

                        <div class="filter-card no-print">
                            <form method="GET" class="row align-items-end">
                                <div class="col-md-5 mb-3 mb-md-0">
                                    <label class="form-label text-muted">Select Associate</label>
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

                        <?php if (!empty($selected_emp_raw)): ?>

                            <div class="print-only">
                                <div class="watermark"><img id="Img" src="../../image/harihomes1-logo.png" /></div>
                                <div class="header-wrap">
                                    <div class="header-logo">
                                        <img src="../../image/harihomes1-logo.png" class="logo-image">
                                        <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>
                                    </div>
                                    <div class="header-text">
                                        <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                        <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                        <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                        <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                                        <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                                    </div>
                                </div>
                                <div class="text-center fw-bold mb-3" style="font-size:18px; text-decoration:underline;">ASSOCIATE WORK REPORT</div>
                            </div>

                            <div class="result-header shadow-sm">
                                <div>
                                    <h5><i class="mdi mdi-account-circle me-2"></i> Work History: <?= htmlspecialchars($searched_emp_name) ?> (<?= htmlspecialchars($searched_emp_id) ?>)</h5>
                                    <span class="mt-1 d-block" style="font-size: 13px;"><i class="mdi mdi-calendar-range me-1"></i> <?= date('d M Y', strtotime($start_date)) ?> to <?= date('d M Y', strtotime($end_date)) ?></span>
                                </div>

                                <button class="btn btn-light fw-bold text-primary no-print col-2" onclick="window.print()"><i class="mdi mdi-printer"></i> Print Report</button>
                            </div>

                            <div class="row no-print">
                                <?php if (count($work_list) > 0): ?>
                                    <?php foreach ($work_list as $row): ?>
                                      <div class="col-md-6 col-xl-4 mb-4">
                                            <div class="task-card">
                                                <div class="task-header">
                                                    <h6 class="task-date">
                                                        <i class="mdi mdi-calendar-check text-primary me-2 fs-4"></i>
                                                        <?= date('d M, Y', strtotime($row['work_date'])) ?>
                                                    </h6>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <a href="assign_members_task.php?edit_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle shadow-sm" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center; padding:0;" title="Edit Task in Assign Panel">
                                                            <i class="mdi mdi-pencil m-0 fs-6"></i>
                                                        </a>
                                                        <span class="badge <?= $row['status'] == 'Completed' ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2 rounded-pill">
                                                            <?= $row['status'] ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <span class="task-label"><i class="mdi mdi-briefcase-outline"></i> Task Assigned</span>
                                                <div class="task-text text-dark">
                                                    <?= htmlspecialchars(strip_tags($row['work_assign'] ?: 'No specific task assigned.')) ?>
                                                </div>

                                                <span class="task-label"><i class="mdi mdi-check-all"></i> Work Done Details</span>
                                                <div class="task-text <?= empty($row['work_done']) ? 'task-text-pending fst-italic' : 'task-text-success fw-bold' ?>">
                                                    <?= htmlspecialchars(strip_tags($row['work_done'] ?: 'Work update is pending from user.')) ?>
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

                                                    <?php if(!empty($row['remarks'])): ?>
                                                        <button type="button" class="btn btn-danger text-white fw-bold view-remarks-btn" data-id="<?= $row['id'] ?>">
                                                            <i class="mdi mdi-comment-alert"></i> Remarks
                                                        </button>
                                                    <?php endif; ?>

                                                    <?php if(!empty($row['uploaded_file'])): ?>
                                                        <a href="/UI/admin/uploads/work_files/<?= $row['uploaded_file'] ?>" target="_blank" class="btn btn-success fw-bold">
                                                            <i class="mdi mdi-download"></i> Mem File
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php if(!empty($row['work_files'])): ?>
                                                        <a href="/UI/admin/uploads/work_files/work_files/<?= $row['work_files'] ?>" target="_blank" class="btn btn-primary fw-bold">
                                                            <i class="mdi mdi-download"></i> Adm File
                                                        </a>
                                                    <?php endif; ?>
                                                </div>

                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-11 text-center py-5 bg-white rounded-3 shadow-sm border mx-5">
                                        <i class="mdi mdi-file-hidden text-muted" style="font-size: 80px;"></i>
                                        <h4 class="text-muted mt-3 fw-bold">No Work Records Found!</h4>
                                        <p class="text-muted">There are no work updates from <?= htmlspecialchars($searched_emp_name) ?> between the selected dates.</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (count($work_list) > 0): ?>
                                <div class="print-only">
                                    <table class="table print-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 15%;">Date</th>
                                                <th style="width: 35%;">Task Assigned</th>
                                                <th style="width: 40%;">Work Done Details</th>
                                                <th style="width: 10%;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($work_list as $row): ?>
                                                <tr>
                                                    <td><b><?= date('d-M-Y', strtotime($row['work_date'])) ?></b></td>
                                                    <td><?= nl2br(htmlspecialchars($row['work_assign'] ?: 'No specific task assigned. User initiated.')) ?></td>
                                                    <td><?= nl2br(htmlspecialchars($row['work_done'] ?: 'Work update is pending from user.')) ?></td>
                                                    <td><?= $row['status'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                        <?php else: ?>
                            <div class="col-12 text-center py-5 mt-4 no-print">
                                <i class="mdi mdi-text-box-search-outline text-secondary" style="font-size: 100px; opacity: 0.5;"></i>
                                <h4 class="text-secondary mt-3 fw-bold">Select an Associate and date range to view their work history.</h4>
                            </div>
                        <?php endif; ?>

                    </div>

                    <div class="no-print">
                        <?php include "adminfooter.php"; ?>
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
                // Fetch hidden HTML
                let assignContent = $('#full-assign-' + id).html();
                let doneContent = $('#full-done-' + id).html();
                
                // Set Modal HTML
                $('#modal-assign-content').html(assignContent);
                $('#modal-done-content').html(doneContent);
                
                // Show Modal
                $('#detailsModal').modal('show');
            });

            // Handle "Remarks" Button Click
            $('.view-remarks-btn').click(function() {
                let id = $(this).data('id');
                // Fetch hidden Remarks HTML
                let remarksContent = $('#full-remarks-' + id).html();
                
                // Set Modal HTML
                $('#modal-remarks-content').html(remarksContent);
                
                // Show Modal
                $('#remarksModal').modal('show');
            });
        });
    </script>
</body>

</html>