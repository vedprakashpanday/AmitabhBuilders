<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check Admin Login
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

// ==========================================
// 1. AUTO CREATE TABLES
// ==========================================
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_appointment` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `member_id` varchar(50) NOT NULL,
      `letter_series` varchar(100) NOT NULL,
      `subject` varchar(255) NOT NULL,
      `reporting_to` varchar(100) NOT NULL,
      `letter_content` longtext NOT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `common_appointment` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `type` varchar(50) NOT NULL,
      `content` longtext NOT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {}



// ==========================================
// 🔥 AUTO ADD 'is_allowed' COLUMN IF NOT EXISTS 🔥
// ==========================================
try {
    $pdo->query("SELECT is_allowed FROM tbl_appointment LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE tbl_appointment ADD COLUMN is_allowed TINYINT(1) NOT NULL DEFAULT 0");
}

// ==========================================
// 2. AJAX HANDLERS
// ==========================================
if (isset($_POST['action'])) {
    
    // 🔥 NEW: TOGGLE ALLOW STATUS 🔥
    if ($_POST['action'] === 'toggle_allow') {
        $id = intval($_POST['id']);
        $status = intval($_POST['status']);
        $pdo->prepare("UPDATE tbl_appointment SET is_allowed = ? WHERE id = ?")->execute([$status, $id]);
        echo 'success';
        exit;
    }
    
  // FETCH EMPLOYEE DATA + SALARY + NEXT SERIES
    if ($_POST['action'] === 'get_emp_data') {
        // 🔥 Buffer check karke clean karega taaki JSON response kharab na ho
        if (ob_get_length()) ob_clean(); 
        header('Content-Type: application/json'); // JSON format force karega

        try {
            $emp_id = trim($_POST['emp_id']);
            
            // 🔥 'SELECT *' use kiya taaki agar column ka naam alag ho, to DB crash na ho
            $stmt = $pdo->prepare("SELECT * FROM adm_regist WHERE member_id = ?");
            $stmt->execute([$emp_id]);
            $emp = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($emp) {
                // 🔥 Fetch Salary (Safe Block: Agar salary table nahi hogi to 0 set kar dega, crash nahi hoga)
                $sal = 0;
                try {
                    $stmt_sal = $pdo->prepare("SELECT salary FROM adm_salary WHERE staff_id = ? ORDER BY id DESC LIMIT 1");
                    $stmt_sal->execute([$emp_id]);
                    $sal = $stmt_sal->fetchColumn() ?: 0;
                } catch (Throwable $e) {
                    $sal = 0; 
                }

                // Generate Series Logic
               $stmt_seq = $pdo->query("SELECT letter_series FROM tbl_appointment ORDER BY id DESC LIMIT 1");
$last_val_str = $stmt_seq->fetchColumn();

// अगर डेटा मौजूद है, तो Regex से ABA-01 में से 01 निकालेंगे
if ($last_val_str) {
    // यह '-' के बाद और '/' से पहले वाले अंकों (\d+) को ढूंढेगा
    preg_match('/-(\d+)\//', $last_val_str, $matches);
    $last_id = isset($matches[1]) ? (int)$matches[1] : 0;
} else {
    $last_id = 0;
}

// अब 01 + 1 = 02 बनेगा
$next_no = sprintf("%02d", $last_id + 1);
                
                // Safe DOJ Extract
                $raw_doj = trim($emp['doj'] ?? '');
                if ($raw_doj !== '' && $raw_doj !== '0000-00-00' && $raw_doj !== '1970-01-01' && $raw_doj !== null) {
                    $doj_year = date('y', strtotime($raw_doj)); 
                    $formatted_doj = date('d F, Y', strtotime($raw_doj));
                } else {
                    $doj_year = date('y'); 
                    $formatted_doj = date('d F, Y'); 
                }

                $series = "ABDPL/APP/ABA-" . $next_no . "/" . $doj_year;

                // Data mapping safely (agar 'father_spouse_name' nahi mila to 'father_name' dhoondhega, nahi to blank dega)
                $data = [
                    'full_name' => $emp['full_name'] ?? 'Unknown',
                    'gender' => $emp['gender'] ?? 'Male',
                    'father_spouse_name' => $emp['father_spouse_name'] ?? $emp['father_name'] ?? '',
                    'communication_address' => $emp['communication_address'] ?? $emp['address'] ?? '',
                    'designation' => $emp['designation'] ?? 'Employee',
                    'formatted_doj' => $formatted_doj,
                    'salary' => $sal,
                    'series' => $series
                ];

                echo json_encode(['status' => 'success', 'data' => $data]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Employee record not found']);
            }
        } catch (Throwable $e) {
            // 🔥 Ab agar koi bhi PHP ka Fatal Error aayega to 500 error ki jagah network tab me uska exact Reason dikhayega!
            echo json_encode(['status' => 'error', 'message' => 'Technical Error: ' . $e->getMessage()]);
        }
        exit;
    }
    // FETCH REPORTING PERSON DETAILS
    if ($_POST['action'] === 'get_reporting_data') {
        $rep_id = trim($_POST['rep_id']);
        $stmt = $pdo->prepare("SELECT full_name, designation FROM adm_regist WHERE member_id = ?");
        $stmt->execute([$rep_id]);
        $rep = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($rep ?: ['full_name' => '', 'designation' => '']);
        exit;
    }

    // FETCH COMMON APPOINTMENT
    if ($_POST['action'] === 'get_common') {
        $stmt = $pdo->prepare("SELECT content FROM common_appointment WHERE type = 'employee' LIMIT 1");
        $stmt->execute();
        $content = $stmt->fetchColumn();
        echo json_encode(['exists' => $content ? true : false, 'content' => $content]);
        exit;
    }

    // SAVE COMMON APPOINTMENT
    if ($_POST['action'] === 'save_common') {
        $content = $_POST['content'];
        $stmt = $pdo->prepare("SELECT id FROM common_appointment WHERE type = 'employee' LIMIT 1");
        $stmt->execute();
        $exists = $stmt->fetchColumn();

        if ($exists) {
            $pdo->prepare("UPDATE common_appointment SET content = ? WHERE id = ?")->execute([$content, $exists]);
        } else {
            $pdo->prepare("INSERT INTO common_appointment (type, content) VALUES ('employee', ?)")->execute([$content]);
        }
        echo 'success';
        exit;
    }

    // DELETE APPOINTMENT
    if ($_POST['action'] === 'delete_app') {
        $pdo->prepare("DELETE FROM tbl_appointment WHERE id = ?")->execute([$_POST['id']]);
        echo 'success';
        exit;
    }
}

// ==========================================
// 3. SAVE / UPDATE APPOINTMENT
// ==========================================
if (isset($_POST['save_appointment'])) {
    $edit_id = $_POST['edit_id'] ?? '';
    $member_id = $_POST['member_id'];
    $letter_series = $_POST['letter_series'];
    $subject = $_POST['subject'];
    $reporting_to = $_POST['reporting_to'];
    $letter_content = $_POST['letter_content'];

    if (!empty($edit_id)) {
        $stmt = $pdo->prepare("UPDATE tbl_appointment SET member_id=?, letter_series=?, subject=?, reporting_to=?, letter_content=? WHERE id=?");
        $stmt->execute([$member_id, $letter_series, $subject, $reporting_to, $letter_content, $edit_id]);
        $msg = "Appointment Letter Updated Successfully!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO tbl_appointment (member_id, letter_series, subject, reporting_to, letter_content) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$member_id, $letter_series, $subject, $reporting_to, $letter_content]);
        $msg = "Appointment Letter Saved Successfully!";
    }
    echo "<script>alert('$msg'); window.location.href='employee_appointment.php';</script>";
    exit;
}

// Fetch All Employees for Select2
$employees = $pdo->query("SELECT member_id, full_name FROM adm_regist where emp_status='active' ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Employee Appointment | Amitabh Builders</title>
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
    
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">

    <style>
        .select2-container .select2-selection--single { height: 45px; border: 1px solid #ced4da; padding-top: 8px; border-radius: 6px; }
        .form-switch .form-check-input { width: 3em; height: 1.5em; cursor: pointer; }
        /* 🔥 Hide salary section inside Summernote editor only 🔥 */
.note-editable .salary-section {
    display: none !important;
}

/* 🔥 Ensure salary section is visible in View Modal and Print 🔥 */
#viewLetterContent .salary-section {
    display: block !important;
}
@media print {
    .salary-section { display: block !important; }
}
    </style>
</head>

<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel w-100">
                    <div class="content-wrapper">
                        
                        <div class="card shadow border-0 rounded-4 mb-4">
                            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center rounded-top-4">
                                <h4 class="mb-0 fw-bold"><i class="mdi mdi-file-document-edit me-2"></i>Employee Appointment Letter</h4>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" id="appointmentForm">
                                    <input type="hidden" name="edit_id" id="edit_id">

                                    <div class="row align-items-center mb-4">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold">Select Employee</label>
                                            <select name="member_id" id="employeeSelect" class="form-control" required>
                                                <option value="">Search by Name or ID...</option>
                                                <?php foreach ($employees as $emp): ?>
                                                    <option value="<?= $emp['member_id'] ?>"><?= $emp['full_name'] ?> (<?= $emp['member_id'] ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-7 d-flex gap-4 mt-4">
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="applyCommonBtn">
                                                <label class="form-check-label fw-bold text-success ms-2" for="applyCommonBtn">Apply Common Appointment</label>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="editCommonBtn">
                                                <label class="form-check-label fw-bold text-warning ms-2" for="editCommonBtn">Edit Common Template</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Appointment Letter Series</label>
                                            <input type="text" name="letter_series" id="letter_series" class="form-control fw-bold text-danger" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Subject</label>
                                            <input type="text" name="subject" id="subject" class="form-control" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Reporting Person</label>
                                            <select name="reporting_to" id="reportingSelect" class="form-control" required>
                                                <option value="">Search Reporting To...</option>
                                                <?php foreach ($employees as $emp): ?>
                                                    <option value="<?= $emp['member_id'] ?>"><?= $emp['full_name'] ?> (<?= $emp['member_id'] ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-bold">Letter Content (Preview & Edit)</label>
                                            <textarea name="letter_content" id="letter_content" class="summernote" required></textarea>
                                        </div>
                                    </div>

                                    <div class="text-center mt-3">
                                        <button type="submit" name="save_appointment" id="submitBtn" class="btn btn-success px-5 fw-bold py-2 rounded-pill shadow">
                                            <i class="mdi mdi-content-save"></i> Save Appointment Letter
                                        </button>
                                        <button type="button" id="cancelEdit" class="btn btn-danger px-4 py-2 rounded-pill ms-2 shadow" style="display:none;">Cancel Edit</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card shadow border-0 rounded-4">
                            <div class="card-header bg-dark text-white py-3 rounded-top-4">
                                <h5 class="mb-0 fw-bold"><i class="mdi mdi-format-list-bulleted me-2"></i>Saved Appointment Letters</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="appTable" class="table table-hover table-bordered w-100">
                                       <thead class="table-light">
                                            <tr>
                                                <th>S.No</th>
                                                <th>Employee Info</th>
                                                <th>Letter Series</th>
                                                <th>Subject</th>
                                                <th>Date Saved</th>
                                                <th>Visibility</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmt = $pdo->query("SELECT ta.*, ar.full_name FROM tbl_appointment ta LEFT JOIN adm_regist ar ON ta.member_id = ar.member_id ORDER BY ta.id DESC");
                                            $i = 1;
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                $safe_content = htmlspecialchars($row['letter_content'], ENT_QUOTES);
                                                
                                                // 🔥 Toggle Button Logic 🔥
                                                $checked = ($row['is_allowed'] == 1) ? 'checked' : '';
                                                $toggle_btn = "<div class='form-check form-switch m-0 d-flex justify-content-center'>
                                                                <input class='form-check-input allow-toggle' type='checkbox' data-id='{$row['id']}' {$checked} style='cursor:pointer;'>
                                                              </div>";

                                                echo "<tr>
                                                    <td>{$i}</td>
                                                    <td class='fw-bold text-primary'>{$row['full_name']} <br><small class='text-dark'>{$row['member_id']}</small></td>
                                                    <td class='fw-bold text-danger'>{$row['letter_series']}</td>
                                                    <td>{$row['subject']}</td>
                                                    <td>" . date('d M, Y', strtotime($row['created_at'])) . "</td>
                                                    
                                                    <td>{$toggle_btn}</td> <td>
                                                    <button class='btn btn-sm btn-primary view-app' data-content='{$safe_content}' title='View Full Letter'><i class='mdi mdi-eye'></i></button>
                                                        <button class='btn btn-sm btn-warning edit-app' 
                                                            data-id='{$row['id']}' data-mid='{$row['member_id']}' data-series='{$row['letter_series']}' 
                                                            data-sub='{$row['subject']}' data-rep='{$row['reporting_to']}' 
                                                            data-content='{$safe_content}'><i class='mdi mdi-pencil'></i></button>
                                                        <button class='btn btn-sm btn-danger del-app' data-id='{$row['id']}'><i class='mdi mdi-delete'></i></button>
                                                        <button class='btn btn-sm btn-info print-app' data-content='{$safe_content}'><i class='mdi mdi-printer'></i></button>
                                                    </td>
                                                </tr>";
                                                $i++;
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="commonModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="mdi mdi-text-box-plus"></i> Set Common Appointment Template</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <b>Use these placeholders:</b> <br>
                        <code>{{SERIES_NO}}</code>, <code>{{CURRENT_DATE}}</code>, <code>{{PREFIX}}</code>, <code>{{EMP_NAME}}</code>, <code>{{FATHER_NAME}}</code>, <code>{{ADDRESS}}</code>, <code>{{SUBJECT}}</code>, <code>{{DESIGNATION}}</code>, <code>{{DOJ}}</code>, <code>{{REPORTING_PERSON}}</code>, <code>{{SALARY}}</code>, <code>{{SALARY_WORDS}}</code>, <code>{{SALARY_BREAKDOWN}}</code>
                    </div>
                    <textarea id="commonEditor" class="summernote"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="saveCommonBtn" class="btn btn-success"><i class="mdi mdi-content-save"></i> Save Template</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white"><i class="mdi mdi-eye"></i> Appointment Letter Preview</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white" style="padding: 40px; font-family: Arial, sans-serif; line-height: 1.6;" id="viewLetterContent">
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
    
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

    <script>
        // Default Template if DB is empty
        const defaultTemplate = `<p>{{SERIES_NO}}&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{CURRENT_DATE}}</p>
<p>To,<br><b>{{PREFIX}} {{EMP_NAME}}</b><br>D/O, S/O: {{FATHER_NAME}}<br>{{ADDRESS}}</p>
<p><b>Subject: {{SUBJECT}}</b></p>
<p>Dear {{PREFIX}} {{EMP_NAME}},<br>In furtherance to receipt of your Job Application and subsequent Personal Interview had with us, we are pleased to Offer you a post of <b>{{DESIGNATION}}</b> on the following terms and condition:</p>
<p>1&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Your Employment takes effect from <b>{{DOJ}}</b>.<br>
2&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Initially Your place of posting will be at Darbhanga Office situated at:<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;First Floor, Pappu Yadav Building, South of NH.27<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Kakarghati Chowk, Bhuskaul , Darbhanga, BIHAR, PIN- 846007<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;In Future, as per requirement of the Company you may be relocated and may have to travel to other places.<br>
3&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;For Day-to-day work and for the purpose of General administration, you will be reporting to <b>{{REPORTING_PERSON}}</b>. The working hours will be 10.00 AM to 06.00 P.M. (SIX days week and Tuesday will be weekly off)<br>
<div class="salary-section">
<p>4&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;You will be paid <b>Rs.{{SALARY}}/- (In word- {{SALARY_WORDS}} only)</b> per month towards monthly Salary.<br>{{SALARY_BREAKDOWN}}The Payments shall be credited to your Bank account as per detail of bank accounts received from you.<br>
5&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Salary Administration: Salary will be prepared as per your attendance record and Payable salary will be credited to your given Bank account only, cash transaction is not admissible.</p>
</div>

<p>6&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Your scope of work and job profile will be explained to you in detail during Joining Formalities / On-Boarding process. In precise, you will be responsible for monitoring and improving Tele calling, dealing with customers, settlement of customer’s grievances (if any). You will remain active and live to responsibilities attached to your job and conduct yourself accordingly. You must be Target- Oriented and will effectively perform to ensure positive outcome.<br>
7&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Apart from the said salary, our company reserves its discretion to pay you an Incentive based on your overall performance during the month and no. of Sales booking, Financial Inputs etc. This will solely be discretion of the management. Decision of the CMD will be Final and No argument on this issue will be entertained,<br>
8&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;INSURANCE : In contemplation of an Unforeseen accident / casualty, Company (ABDPL) shall provide you an Individual Accident Insurance Policy for a period of ONE Year, subject to its renewal every year on due date. Amount of Sum insured will be approx. 11 lacs (Eleven Lacs) only. This will prove to be substantial reserve fund payable to Nominee of deceased in case of an abrupt accidental casualty. This is an additional welfare measure taken by the management.<br>
9&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;For Female employees, the company will arrange to provide Pick and Drop- back Conveyance Facility, To and From- Delhi More. This facility will extend ease and Convenience in maintaining Punctuality. The Pick up and drop facility may be revised from time to time as per the company’s policy.<br>
10&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;You will not, at any time, during and after employment, without the consent of the management, disclose and divulge (except on legal obligation), any information regarding Company’s affairs or administration, whether the same is confided to you or becomes known to you during the course of your services and or otherwise. You are expected to adhere to highest standard of Professional ethics and Confidentiality.<br>
11&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Probation Period will be THREE months, but if your performance is observed to be below mark, Probation period may be extended. During the initial period of Three months of your association with us, Your performance, conduct, Inter personal relation with your colleagues, punctuality, other traits will be closely observed and evaluated. In case of any adverse observation, your employment with us will be terminated forthwith without explaining any reason.<br>
12&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;In the event of your resignation from the services of the company, you will be required to serve ONE MONTH written Notice and you are expected to work during the Notice Period. Similarly, Company can also terminate your services by issuing One month’s Notice or Notice pay in lieu thereof.</p>

<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;But the Company in its absolute prerogative, reserves the right to terminate your Services without intimation if you are found to be guilty of gross misconduct which is serious and grave in nature.<br>
13&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Leave and Holidays: Apart from Festival’s Holidays, you will be Entitled to 18 (Eighteen) days Privilege Leave per year. For Part of the year, this will be calculated on Pro-rata Basis. For festival holidays, Notice /Common Intimation will be given one day before the festival.<br>
14&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Compensatory Off: Owing to pressure of job and/or in order to meet our Target, sometimes you may have to attend office on day of your Weekly Off or on a Normal Festival days. Our management views this very sincerely and making provision for Compensatory Off (C.O.). For working on weekly off, One day Leave will be accruable and can be availed subsequently.<br>
15&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;You will have to abide by Rules and Regulation of our Company (Which may be revised time to time). Deviation and or breach of the set of Rules may attract disciplinary action against you as per Company’s Norms, Policy and Justification of the management.<br>
16&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;You are required to bring with you and submit following documents at the time of Joining / On- Boarding:<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;A) Resume&nbsp;&nbsp;&nbsp;&nbsp;B) Aadhar Card&nbsp;&nbsp;&nbsp;&nbsp;C) PAN card<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;D) Bank Account detail / Cancelled Cheque E) Copy of Educational Certificate<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;F) Copy of Experience certificates and or Testimonials G) 03 Nos. P.P. Size Photos.<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;H) Police Verification Report and I) Driving License (if any)<br>
17&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;You are advised to acknowledge receipt of the Offer cum Appointment Letter and confirm your acceptance on mail. Your signature will be obtained on hard copy of this letter for an official record.<br>
<br>We are excited and looking ahead to have you join our Team rather ABDPL family to work together for mutual rapid growth.<br>
This offer is valid if you join on <b>{{DOJ}}</b>.<br><br>
<b>For AMITABH BUILDERS & DEVELOPERS PVT. LTD.</b><br><br><br>
(Amitabh Kumar)<br>
CHAIRMAN and MANAGING DIRECTOR<br><br>
<b>Declaration:</b> I have read and understood terms and conditions of Employment. All the conditions are ACCEPTABLE to me and I hereby undertake to abide by all the above conditions, rules and regulations of the company in force from time to time.
</p>`;

        // Number to Words Converter
        function numberToWords(num) {
            if (num === 0) return "Zero";
            const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen '];
            const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
            let str = '';
            if (num >= 100000) { str += numberToWords(Math.floor(num / 100000)) + 'Lakh '; num %= 100000; }
            if (num >= 1000) { str += numberToWords(Math.floor(num / 1000)) + 'Thousand '; num %= 1000; }
            if (num >= 100) { str += numberToWords(Math.floor(num / 100)) + 'Hundred '; num %= 100; }
            if (num > 0) {
                if (num < 20) str += a[num];
                else { str += b[Math.floor(num / 10)] + ' '; if (num % 10 > 0) str += a[num % 10]; }
            }
            return str.trim();
        }

        $(document).ready(function() {
            var table = $('#appTable').DataTable();
            $('#employeeSelect').select2({ width: '100%' });
            $('#reportingSelect').select2({ width: '100%' });
            
            // Init Summernote
            $('.summernote').summernote({
                height: 400,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link']],
                    ['view', ['fullscreen', 'codeview']]
                ]
            });

            let currentEmpData = {};

        
           // Fetch Employee details on Select
            $('#employeeSelect').change(function() {
                let emp_id = $(this).val();
                
                // 🔥 यहाँ चेक करें कि क्या हम एडिट मोड में हैं? 🔥
                let edit_id = $('#edit_id').val(); 

                if(emp_id) {
                    $.post('', {action: 'get_emp_data', emp_id: emp_id}, function(res) {
                        try {
                            let result = typeof res === 'object' ? res : JSON.parse(res);
                            if(result.status === 'success') {
                                currentEmpData = result.data;
                                
                                // 🔥 सीरीज़ को तभी ओवरराइट करें जब हम नया रिकॉर्ड बना रहे हों (एडिट न कर रहे हों) 🔥
                                if(!edit_id) {
                                    $('#letter_series').val(currentEmpData.series); 
                                }
                                
                                if($('#applyCommonBtn').is(':checked')) {
                                    processTemplate();
                                }
                            }
                        } catch(e) {
                            console.error("JSON Parsing Error:", res);
                        }
                    });
                } else {
                    if(!edit_id) $('#letter_series').val('');
                }
            });
            // Process & Replace Template logic
            function processTemplate() {
                if(!$('#employeeSelect').val() || !$('#subject').val() || !$('#reportingSelect').val()) {
                    alert("Please select Employee, Subject, and Reporting Person first!");
                    $('#applyCommonBtn').prop('checked', false);
                    return;
                }

                $.post('', {action: 'get_reporting_data', rep_id: $('#reportingSelect').val()}, function(repRes) {
                    let repData = JSON.parse(repRes);
                    let reportingStr = `${repData.full_name}, ${repData.designation}`;
                    
                    $.post('', {action: 'get_common'}, function(res) {
                        let common = JSON.parse(res);
                        if(!common.exists) {
                            $('#commonEditor').summernote('code', defaultTemplate);
                            $('#commonModal').modal('show');
                        } else {
                            let template = common.content;
                            let dateStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                            let prefix = (currentEmpData.gender === 'Male') ? 'Mr.' : 'Ms./Mrs.';
                            let sal = parseFloat(currentEmpData.salary);
                            
                            // Salary Breakdown
                            let basic = (sal * 0.40).toFixed(2);
                            let hra = (sal * 0.08).toFixed(2);
                            let da = (sal * 0.08).toFixed(2);
                            let med = (sal * 0.08).toFixed(2);
                            let other = (sal * 0.36).toFixed(2);

                            let breakdown = `
<div class="salary-section" style="margin:10px 0; padding:10px; width:50%;">
    <b>Salary Breakdown:</b><br>
    Basic Pay (40%): Rs. ${basic}<br>
    HRA (8%): Rs. ${hra}<br>
    DA (8%): Rs. ${da}<br>
    Medical Allowance (8%): Rs. ${med}<br>
    TA (0%): Rs. 0.00<br>
    Other Allowance (36%): Rs. ${other}<br>
    <b>Total: Rs. ${sal.toFixed(2)}</b>
</div>`;

                            // Replacements
                            template = template.replace(/{{SERIES_NO}}/g, $('#letter_series').val());
                            template = template.replace(/{{CURRENT_DATE}}/g, dateStr);
                            template = template.replace(/{{PREFIX}}/g, prefix);
                            template = template.replace(/{{EMP_NAME}}/g, currentEmpData.full_name);
                            template = template.replace(/{{FATHER_NAME}}/g, currentEmpData.father_spouse_name || '-');
                            template = template.replace(/{{ADDRESS}}/g, currentEmpData.communication_address || '-');
                            template = template.replace(/{{SUBJECT}}/g, $('#subject').val());
                            template = template.replace(/{{DESIGNATION}}/g, currentEmpData.designation);
                            template = template.replace(/{{DOJ}}/g, currentEmpData.formatted_doj);
                            template = template.replace(/{{REPORTING_PERSON}}/g, reportingStr);
                            template = template.replace(/{{SALARY}}/g, sal.toFixed(2));
                            template = template.replace(/{{SALARY_WORDS}}/g, numberToWords(Math.floor(sal)));
                            template = template.replace(/{{SALARY_BREAKDOWN}}/g, breakdown);

                            $('#letter_content').summernote('code', template);
                        }
                    });
                });
            }

            $('#applyCommonBtn').change(function() {
                if($(this).is(':checked')) processTemplate();
            });

            $('#editCommonBtn').change(function() {
                if($(this).is(':checked')) {
                    $.post('', {action: 'get_common'}, function(res) {
                        let common = JSON.parse(res);
                        $('#commonEditor').summernote('code', common.exists ? common.content : defaultTemplate);
                        $('#commonModal').modal('show');
                    });
                    setTimeout(() => $(this).prop('checked', false), 300);
                }
            });

            $('#saveCommonBtn').click(function() {
                let content = $('#commonEditor').summernote('code');
                $.post('', {action: 'save_common', content: content}, function(res) {
                    if(res === 'success') {
                        alert("Common Template Saved!");
                        $('#commonModal').modal('hide');
                    }
                });
            });

            // EDIT FUNCTION
            $(document).on('click', '.edit-app', function(e) {
                e.preventDefault();
                $('#edit_id').val($(this).data('id'));
                $('#employeeSelect').val($(this).data('mid')).trigger('change');
                $('#letter_series').val($(this).data('series'));
                $('#subject').val($(this).data('sub'));
                $('#reportingSelect').val($(this).data('rep')).trigger('change');
                $('#letter_content').summernote('code', $(this).data('content'));
                
                $('#submitBtn').removeClass('btn-success').addClass('btn-warning').html('<i class="mdi mdi-content-save"></i> Update Appointment');
                $('#cancelEdit').show();
                window.scrollTo({top:0, behavior:'smooth'});
            });

            $('#cancelEdit').click(function() {
                $('#edit_id').val('');
                $('#appointmentForm')[0].reset();
                $('#employeeSelect').val('').trigger('change');
                $('#reportingSelect').val('').trigger('change');
                $('#letter_content').summernote('code', '');
                $('#submitBtn').removeClass('btn-warning').addClass('btn-success').html('<i class="mdi mdi-content-save"></i> Save Appointment Letter');
                $(this).hide();
            });

            // DELETE FUNCTION
            $(document).on('click', '.del-app', function(e) {
                e.preventDefault();
                if(confirm('Are you sure you want to delete this appointment letter?')) {
                    $.post('', {action: 'delete_app', id: $(this).data('id')}, function(res) {
                        if(res === 'success') window.location.reload();
                    });
                }
            });


            // VIEW FUNCTION
$(document).on('click', '.view-app', function(e) {
    e.preventDefault();
    let content = $(this).data('content');
    $('#viewLetterContent').html(content);
    $('#viewModal').modal('show');
});

            // PRINT FUNCTION
        // PRINT FUNCTION
            $(document).on('click', '.print-app', function(e) {
                e.preventDefault();
                let content = $(this).data('content');
                let win = window.open('', '', 'width=1000,height=800');
                
                win.document.write(`
                <html>
                <head>
                    <title>Print Appointment Letter</title>
                    <style>
                        /* ================= PRINT CSS ================= */
                        body { 
                            font-family: Arial, sans-serif; 
                            font-size: 14px; 
                            line-height: 1.6; 
                            margin: 0;
                            -webkit-print-color-adjust: exact;
                            print-color-adjust: exact;
                            padding: 5px;
                        }
                        
                        /* ================= WATERMARK ================= */
                        .watermark {
                            position: fixed;
                            inset: 0;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            opacity: 0.06;
                            pointer-events: none;
                            z-index: 0;
                        }
                        .watermark img {
                            max-width: 420px;
                        }

                        /* ================= HEADER ================= */
                        .header-wrap {
                            display: flex;
                            align-items: center;
                            justify-content: flex-start;
                            border-bottom: 2px solid #000;
                            padding-bottom: 15px;
                            margin-bottom: 20px;
                            gap: 20px;
                        }
                        .header-logo {
                            width: 15%;
                            text-align: center;
                        }
                        .logo-image {
                            max-width: 130px;
                            height: 80px;
                        }
                        .iso {
                            font-size: 6px;
                            color: red;
                            font-weight: bold;
                            display: block;
                            margin-top: 5px;
                        }
                        .header-text {
                            width: 85%;
                            text-align: center;
                        }
                        .company-title {
                            font-size: 21px;
                            font-weight: 800;
                            margin-bottom: 4px;
                            line-height: 1.2;
                        }
                        .cin-text {
                            font-size: 13px;
                            font-weight: 600;
                            margin-bottom: 4px;
                        }
                        .small-text {
                            font-size: 10px;
                            line-height: 1.4;
                        }
                        
                        /* ================= CONTENT ================= */
                        .letter-content {
                            position: relative;
                            z-index: 1;
                        }
                        table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
                        th, td { padding: 8px; border: 1px solid #ddd; }
                    </style>
                </head>
                <body>
                    <div class="watermark">
                        <img src="../../image/harihomes1-logo.png">
                    </div>

                    <div class="header-wrap">
                        <div class="header-logo">
                            <img src="../../image/harihomes1-logo.png" class="logo-image"><br>
                            <span class="iso">(An ISO 9001:2015 Certified Company)</span>
                        </div>
                        <div class="header-text">
                            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                            <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                            <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                            <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                            <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                        </div>
                    </div>

                    <div class="letter-content">
                        ${content}
                    </div>
                </body>
                </html>`);
                
                win.document.close();
                win.focus();
                
                // Image load hone ke liye thoda extra time diya hai (800ms)
                setTimeout(() => { win.print(); }, 800); 
            });

            // 🔥 TOGGLE VISIBILITY FUNCTION 🔥
            $(document).on('change', '.allow-toggle', function() {
                let id = $(this).data('id');
                let status = $(this).is(':checked') ? 1 : 0;
                
                $.post('', {action: 'toggle_allow', id: id, status: status}, function(res) {
                    if(res.trim() !== 'success') {
                        alert('Error updating visibility status!');
                    }
                });
            });
        });
    </script>
</body>
</html>