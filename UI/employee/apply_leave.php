<?php
session_start();
include_once "connectdb.php";

// 1. User Session & Info Fetching Logic
if (!isset($_SESSION['sponsor_id'])) {
    header('Location: ../../employee.php');
    exit();
}

// 🔥 AUTO FIX DATABASE COLUMNS FOR SHORT LEAVE (TIME) 🔥
try {
    $pdo->exec("ALTER TABLE tbl_leave_applications MODIFY leave_from VARCHAR(50), MODIFY leave_to VARCHAR(50), MODIFY resume_on VARCHAR(50)");
} catch (Exception $e) {
}



if (isset($_POST['action']) && $_POST['action'] === 'view_leave') {
    $id = $_POST['id'];
  
    $stmt = $pdo->prepare("SELECT la.*, sig.auth_sign as sign_img FROM tbl_leave_applications la LEFT JOIN tbl_signature sig ON la.auth_sign_id = sig.id WHERE la.id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // User details fetch karna
    $u_id_fetch = $data['user_id'];
    $u_name_fetch = "Unknown";
    $u_desig_fetch = "Staff";

    if (strpos($u_id_fetch, 'ABA') === 0) {
        $s = $pdo->prepare("SELECT full_name, designation FROM adm_regist WHERE member_id = ?");
        $s->execute([$u_id_fetch]);
        $u = $s->fetch(PDO::FETCH_ASSOC);
        if ($u) {
            $u_name_fetch = $u['full_name'];
            $u_desig_fetch = $u['designation'];
        }
    } else {
        $s = $pdo->prepare("SELECT m_name, designation FROM tbl_regist WHERE mem_sid = ?");
        $s->execute([$u_id_fetch]);
        $u = $s->fetch(PDO::FETCH_ASSOC);
        if ($u) {
            $u_name_fetch = $u['m_name'];
            $u_desig_fetch = $u['designation'];
        }
    }

    $data['emp_name'] = $u_name_fetch;
    $data['designation'] = $u_desig_fetch;

    echo json_encode($data);
    exit;
}

// 🔥 AJAX Handler for Delete Leave 🔥
if (isset($_POST['action']) && $_POST['action'] === 'delete_leave') {
    $id = $_POST['id'];
    $pdo->prepare("DELETE FROM tbl_leave_applications WHERE id = ?")->execute([$id]);
    echo 'success';
    exit;
}

$u_id = $_SESSION['sponsor_id'];
$u_name = "Unknown";
$u_designation = "Staff";

// ABA (Employee) logic
if (strpos($u_id, 'ABA') === 0) {
    $stmt = $pdo->prepare("SELECT full_name as name, designation FROM adm_regist WHERE member_id = ?");
    $stmt->execute([$u_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $u_name = $user['name'];
        $u_designation = $user['designation'];
    }
}
// ABM (Member) logic
elseif (strpos($u_id, 'ABM') === 0) {
    $stmt = $pdo->prepare("SELECT m_name as name, designation FROM tbl_regist WHERE mem_sid = ?");
    $stmt->execute([$u_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $u_name = $user['name'];
        $u_designation = $user['designation'];
    }
}

// 2. Handle Form Submission
// 2. Handle Form Submission (Insert & Update)
if (isset($_POST['apply_leave'])) {
    $edit_id = $_POST['edit_id'] ?? '';
    $type    = $_POST['leave_type'];
    $a_date  = $_POST['apply_date'];
    $l_from  = $_POST['leave_from'];
    $l_to    = $_POST['leave_to'];
    $total   = $_POST['total_duration'];
    $resume  = $_POST['resume_on'];
    $reason  = $_POST['reason'];
    $phone   = $_POST['contact_no'];

    if (!empty($edit_id)) {
        // 🔥 UPDATE RECORD 🔥
        $sql = "UPDATE tbl_leave_applications SET leave_type=?, apply_date=?, leave_from=?, leave_to=?, total_duration=?, resume_on=?, reason=?, contact_no=? WHERE id=? AND user_id=?";
        $pdo->prepare($sql)->execute([$type, $a_date, $l_from, $l_to, $total, $resume, $reason, $phone, $edit_id, $u_id]);
        echo "<script>alert('Leave Application Updated Successfully!'); window.location.href='apply_leave.php';</script>";
    } else {
        // 🔥 INSERT NEW RECORD 🔥
        $sql = "INSERT INTO tbl_leave_applications (user_id, leave_type, apply_date, leave_from, leave_to, total_duration, resume_on, reason, contact_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$u_id, $type, $a_date, $l_from, $l_to, $total, $resume, $reason, $phone]);
        echo "<script>alert('Leave Applied Successfully!'); window.location.href='apply_leave.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Apply for Leave</title>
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


    <style>
        /* ================= MODAL VIEW CSS (SAME AS PRINT) ================= */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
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

        .header-wrap {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .header-logo {
            width: 18%;
            text-align: center;
        }

        .logo-image {
            max-width: 130px;
            height: 80px;
        }

        .iso {
            font-size: 7px;
            color: red;
            font-weight: bold;
            display: block;
            margin-top: 5px;
        }

        .header-text {
            width: 75%;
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
            font-size: 11px;
            line-height: 1.4;
        }

        .letter-content {
            position: relative;
            z-index: 1;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">


    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="page-body-wrapper">


                <?php include 'employeesidepanelheader.php'; ?>
                <div class="container bg-white p-4 shadow rounded my-3">
                    <h4 class="text-primary mb-4 border-bottom pb-2">Leave Application Form</h4>

                    <form method="POST" id="leaveForm">
                        <input type="hidden" name="edit_id" id="edit_id" value="">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Emp. Code</label>
                                <input type="text" class="form-control bg-light" value="<?= $u_id ?>" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Emp. Name</label>
                                <input type="text" class="form-control bg-light" value="<?= $u_name ?>" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Designation</label>
                                <input type="text" class="form-control bg-light" value="<?= $u_designation ?>" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Application Date</label>
                                <input type="date" name="apply_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Leave Type</label>
                                <select name="leave_type" id="leave_type" class="form-select" onchange="toggleInputs()" required>
                                    <option value="Leave">Full Day (Leave)</option>
                                    <option value="Short Leave">Half Day (Short Leave)</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label id="label_from" class="form-label fw-bold">From (Date)</label>
                                <input type="date" name="leave_from" id="input_from" class="form-control" required placeholder="YYYY-MM-DD">
                            </div>
                            <div class="col-md-2">
                                <label id="label_to" class="form-label fw-bold">To (Date)</label>
                                <input type="date" name="leave_to" id="input_to" class="form-control" required placeholder="YYYY-MM-DD">
                            </div>
                            <div class="col-md-2">
                                <label id="label_total" class="form-label fw-bold">Total Days</label>
                                <input type="text" name="total_duration" class="form-control" required placeholder="e.g. 2 Days">
                            </div>
                            <div class="col-md-2">
                                <label id="label_resume" class="form-label fw-bold">Resume Duty On</label>
                                <input type="date" name="resume_on" id="input_resume" class="form-control" required placeholder="Date/Time">
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-bold">Reason & Justification</label>
                                <textarea name="reason" class="form-control" rows="3" required placeholder="Mandatory - Detail your reason..."></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Mobile for Urgent Contact</label>
                                <input type="text" name="contact_no" class="form-control" required maxlength="10">
                                <div class="mt-4 border-top pt-2">
                                    <small class="text-muted d-block">Signature of Applicant:</small>
                                    <span class="fw-bold text-dark"><?= $u_id ?></span>
                                </div>
                            </div>

                            <div class="col-12 text-center mt-3">
                                <button type="submit" name="apply_leave" class="btn btn-primary px-5">Submit Application</button>
                            </div>
                        </div>
                    </form>

                    <h5 class="mt-5 text-dark border-bottom pb-2">My Applied Leaves</h5>
                    <div class="table-responsive mt-3">
                        <table class="table table-hover table-bordered text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Type</th>
                                    <th>Applied On</th>
                                    <th>Duration</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Admin Remark</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->prepare("SELECT * FROM tbl_leave_applications WHERE user_id = ? ORDER BY id DESC");
                                $stmt->execute([$u_id]);
                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $statusClass = ($row['status'] == 'Approved') ? 'bg-success' : (($row['status'] == 'Not Approved') ? 'bg-danger' : 'bg-warning text-dark');
                                ?>
                                    <tr>
                                        <td><?= $row['leave_type'] ?></td>
                                        <td><?= date('d-m-Y', strtotime($row['apply_date'])) ?></td>
                                        <td><?= $row['leave_from'] ?> to <?= $row['leave_to'] ?></td>
                                        <td><?= $row['total_duration'] ?></td>
                                        <td><span class="badge <?= $statusClass ?>"><?= $row['status'] ?></span></td>
                                        <td><?= $row['admin_remark'] ?: '-' ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info text-white" onclick="viewLetter(<?= $row['id'] ?>)"><i class="mdi mdi-eye"></i></button>
                                            <?php if ($row['status'] == 'Pending') { ?>
                                                <button class="btn btn-sm btn-warning edit-leave-btn"
                                                    data-id="<?= $row['id'] ?>"
                                                    data-type="<?= $row['leave_type'] ?>"
                                                    data-from="<?= $row['leave_from'] ?>"
                                                    data-to="<?= $row['leave_to'] ?>"
                                                    data-total="<?= htmlspecialchars($row['total_duration'], ENT_QUOTES) ?>"
                                                    data-resume="<?= $row['resume_on'] ?>"
                                                    data-reason="<?= htmlspecialchars($row['reason'], ENT_QUOTES) ?>"
                                                    data-contact="<?= $row['contact_no'] ?>" title="Edit">
                                                    <i class="mdi mdi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger delete-leave-btn" data-id="<?= $row['id'] ?>" title="Delete">
                                                    <i class="mdi mdi-delete"></i>
                                                </button>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>

                        <div class="modal fade" id="viewLeaveModal" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content border-0">
                                    <div class="modal-header bg-primary text-white no-print">
                                        <h5 class="modal-title text-white"><i class="mdi mdi-eye"></i> View Leave Application</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body p-3 bg-white" id="printLeaveArea" style="font-family: Arial, sans-serif; line-height: 1.6; color: #000;">
                                    </div>

                                    <div class="modal-footer no-print">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <!-- <button type="button" class="btn btn-dark" onclick="printLeave()"><i class="mdi mdi-printer"></i> Print</button> -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <a href="#" target="_blank">
        <!-- partial -->
    </a>
    <!-- search box for options-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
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
        function toggleInputs() {
            const type = document.getElementById('leave_type').value;
            const labelFrom = document.getElementById('label_from');
            const labelTo = document.getElementById('label_to');
            const labelTotal = document.getElementById('label_total');
            const labelResume = document.getElementById('label_resume');
            const inputFrom = document.getElementById('input_from');
            const inputTo = document.getElementById('input_to');
            const inputResume = document.getElementById('input_resume');

            if (type === 'Short Leave') {
                labelFrom.innerText = 'From (Time)';
                labelTo.innerText = 'To (Time)';
                labelTotal.innerText = 'Total Hours';
                labelResume.innerText = 'Resume Duty (Time)';
                inputFrom.placeholder = 'e.g. 10:30 AM';
                inputTo.placeholder = 'e.g. 02:00 PM';
                inputResume.placeholder = 'e.g. 02:30 PM';
                inputFrom.type = 'time';
                inputTo.type = 'time';
                inputResume.type = 'time';
            } else {
                labelFrom.innerText = 'From (Date)';
                labelTo.innerText = 'To (Date)';
                labelTotal.innerText = 'Total Days';
                labelResume.innerText = 'Resume Duty (Date)';
                inputFrom.placeholder = 'YYYY-MM-DD';
                inputTo.placeholder = 'YYYY-MM-DD';
                inputResume.placeholder = 'YYYY-MM-DD';
                inputFrom.type = 'date';
                inputTo.type = 'date';
                inputResume.type = 'date';
            }
        }

        
        // 🔥 View Letter Function (EXACT PDF MATCH & ERROR FIXED) 🔥
       // 🔥 View Letter Function (EXACT PDF MATCH & ERROR FIXED) 🔥
        function viewLetter(id) {
            $.post('', {
                action: 'view_leave',
                id: id
            }, function(res) {
                try {
                    let data = typeof res === 'object' ? res : JSON.parse(res);
                    let applyDate = new Date(data.apply_date).toLocaleDateString('en-GB');

                    // आज की तारीख (Approval Date के लिए)
                    let today = new Date();
                    let currentDate = ("0" + today.getDate()).slice(-2) + "/" + ("0" + (today.getMonth() + 1)).slice(-2) + "/" + today.getFullYear();

                    let statusColor = 'text-warning';
                    if (data.status === 'Approved') statusColor = 'text-success';
                    if (data.status === 'Not Approved') statusColor = 'text-danger';

                    // 🔥 अगर पेंडिंग नहीं है, तो डेट और सिग्नेचर टेक्स्ट सेट करें 🔥
                    let officeDate = (data.status !== 'Pending') ? currentDate : ''; 
                    let authSignText = (data.status !== 'Pending' && data.authorized_by) ? `<span class="fw-bold">${data.authorized_by} (${currentDate})</span>` : '<br>';

                    let leavefrom, leaveto, resumefrom;

                    // Time ko AM/PM me badalne ka function
                    function formatAMPM(timeStr) {
                        if (!timeStr || !timeStr.includes(':')) return timeStr;
                        let parts = timeStr.split(':');
                        let h = parseInt(parts[0], 10);
                        let m = parts[1];
                        let ampm = h >= 12 ? 'PM' : 'AM';
                        h = h % 12 || 12;
                        return ("0" + h).slice(-2) + ':' + m + ' ' + ampm;
                    }

                    // Check: Short Leave me Time aur Leave me Date dikhayega
                    if (data.leave_type === 'Short Leave') {
                        leavefrom = formatAMPM(data.leave_from);
                        leaveto = formatAMPM(data.leave_to);
                        resumefrom = formatAMPM(data.resume_on);
                    } else {
                        leavefrom = new Date(data.leave_from).toLocaleDateString('en-GB');
                        leaveto = new Date(data.leave_to).toLocaleDateString('en-GB');
                        resumefrom = new Date(data.resume_on).toLocaleDateString('en-GB');
                    }

                    // 1. HEADER & WATERMARK
                    let headerHtml = `
                        <div class="watermark">
                            <img src="../../image/harihomes1-logo.png" alt="Watermark">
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
                    `;

                    let contentHtml = '';

                    // 2. SHORT LEAVE PDF MATCH
                    if (data.leave_type === 'Short Leave') {
                        contentHtml = `
                            <div class="letter-content">
                                <div class="text-center fw-bold mb-3">
                                    <h5 class="text-decoration-underline fw-bold">SHORT LEAVE APPLICATION FORM</h5>
                                </div>
                                <div class="row mb-3 fw-bold mt-4">
                                    <div class="col-6">TO: The Management,</div>
                                    <div class="col-6 text-end">DATE: <span class="fw-normal border-bottom px-2">${applyDate}</span></div>
                                </div>
                                <div class="row mb-4 fw-bold">
                                    <div class="col-6">EMP. CODE: <span class="fw-normal border-bottom px-2">${data.user_id}</span></div>
                                    <div class="col-6 text-end">EMP. NAME: <span class="fw-normal border-bottom px-2">${data.emp_name}</span></div>
                                    <div class="col-12 mt-2">DESIGNATION: <span class="fw-normal border-bottom px-2">${data.designation}</span></div>
                                </div>

                                <p class="mb-2 fw-bold">Dear Sir/Mam,</p>
                                <p class="mb-4" style="text-align: justify; line-height: 1.8;">
                                    I hereby request your kind approval for <b class="border-bottom px-2">${data.total_duration}</b> of short leave, from <b class="border-bottom px-2">${leavefrom}</b> to <b class="border-bottom px-2">${leaveto}</b>, due to the reason mentioned below. I assure you that I have reviewed my work responsibilities and will ensure smooth coordination during my absence. I will resume duty on <b class="border-bottom px-2">${resumefrom}</b>.
                                </p>

                                <p class="fw-bold mb-1 text-center text-decoration-underline">Reason for short Leave & Justification/Proof of Need for Short Leave</p>
                                <p class="text-center fw-bold mb-3" style="font-size: 12px;">(To be filled by the Employee - Mandatory)</p>

                                <p style="text-align: justify; font-size: 13px; line-height: 1.6;">
                                    I am submitting the exact and genuine reason for requesting leave. I confirm that the below-mentioned reason is true, valid, and necessary. If the given reason is found incorrect, incomplete, or misleading, the management shall be free to take appropriate action as deemed necessary. The short leave is required because:
                                </p>
                                <div class="p-2 mb-4" style="border-bottom: 1px dashed #000; min-height: 30px;"><b>${data.reason}</b></div>

                                <p style="text-align: justify; font-size: 13px; line-height: 1.6;">
                                    <b>I further confirm that:</b><br>
                                    • I have handed over all necessary information and tasks to my colleague/team to ensure that work is not disrupted during my absence.<br>
                                    • I will be available on my mobile phone for any urgent queries or instructions.<br>
                                    • I will return to duty as soon as the approved specified time without fail and will continue my responsibilities with full dedication and sincerity.
                                </p>

                                <div class="mt-4 mb-4">
                                    <b>SIGNATURE OF APPLICANT:</b> <span class="fst-italic text-primary">${data.user_id} (Auto-Signed)</span>
                                </div>
                        `;
                    }
                    // 3. FULL LEAVE PDF MATCH
                    else {
                        contentHtml = `
                            <div class="letter-content">
                                <div class="text-center fw-bold mb-3">
                                    <h5 class="text-decoration-underline fw-bold">LEAVE APPLICATION FORM</h5>
                                </div>
                                <div class="row mb-3 fw-bold mt-4">
                                    <div class="col-6">TO: The Management</div>
                                    <div class="col-6 text-end">DATE: <span class="fw-normal border-bottom px-2">${applyDate}</span></div>
                                </div>
                                <div class="row mb-4 fw-bold">
                                    <div class="col-6">EMP. CODE: <span class="fw-normal border-bottom px-2">${data.user_id}</span></div>
                                    <div class="col-6 text-end">EMP. NAME: <span class="fw-normal border-bottom px-2">${data.emp_name}</span></div>
                                    <div class="col-12 mt-2">DESIGNATION: <span class="fw-normal border-bottom px-2">${data.designation}</span></div>
                                </div>

                                <p class="mb-2 fw-bold">Dear Sir/Mam,</p>
                                <p class="mb-4" style="text-align: justify; line-height: 1.8;">
                                    I hereby request your kind approval for <b class="border-bottom px-2">${data.total_duration}</b>, from <b class="border-bottom px-2">${leavefrom}</b> to <b class="border-bottom px-2">${leaveto}</b> due to the reason mentioned below. I assure you that I have reviewed my work responsibilities and will ensure smooth coordination during my absence. I will resume duty on <b class="border-bottom px-2">${resumefrom}</b> and will remain available on my mobile number <b class="border-bottom px-2">${data.contact_no}</b> in case of urgent communication.
                                </p>

                                <p class="fw-bold mb-1 text-center text-decoration-underline">Reason for Leave & Justification / Proof of Need for Leave</p>
                                <p class="text-center fw-bold mb-3" style="font-size: 12px;">(To be filled by the Employee - Mandatory)</p>

                                <p style="text-align: justify; font-size: 13px; line-height: 1.6;">
                                    I am submitting the exact and genuine reason for requesting leave. I confirm that the below-mentioned reason is true, valid, and necessary. If the given reason is found incorrect, incomplete, or misleading, the management shall be free to take appropriate action as deemed necessary. The leave is required because:
                                </p>
                                <div class="p-2 mb-4" style="border-bottom: 1px dashed #000; min-height: 30px;"><b>${data.reason}</b></div>

                                <p style="text-align: justify; font-size: 13px; line-height: 1.6;">
                                    <b>I further confirm that:</b><br>
                                    • I have handed over all necessary information/tasks to my colleague/team to avoid disruption of work.<br>
                                    • I will be available on my mobile phone for any urgent queries or instructions.<br>
                                    • I will rejoin duty on the specified date without fail and will continue my responsibilities with full dedication.
                                </p>

                                <div class="mt-4 mb-4">
                                    <b>SIGNATURE OF APPLICANT:</b> <span class="fst-italic text-primary">${data.user_id} (Auto-Signed)</span>
                                </div>
                        `;
                    }

                    // 🔥 UPDATED OFFICE USE SECTION (Signature and Admin Details) 🔥
                    let signImgTag = data.sign_img ? `<img src="UI/admin/${data.sign_img}" style="max-width:120px; height:auto;"><br>` : '';

                    contentHtml += `
                                <div class="mt-4 p-3" style="border: 2px solid #000;">
                                    <div class="text-center fw-bold text-decoration-underline mb-4">For Office Use Only</div>
                                    <div class="row">
                                        <div class="col-7">
                                            <b>DATE:</b> <span class="fw-bold">${officeDate}</span> <br><br>
                                            <b>APPROVED/NOT APPROVED:</b> <span class="fw-bold fs-5 ${statusColor}">${data.status.toUpperCase()}</span>
                                            <br><br><b>REMARK:</b> ${data.admin_remark || ''}
                                        </div>
                                        <div class="col-5 text-center d-flex flex-column justify-content-end pb-2">
                                            ${signImgTag}
                                            <div class="mb-1">${authSignText}</div>
                                            <div class="border-top border-dark pt-1">
                                                <b>SIGNATURE & DATE</b><br>
                                                <small>(AUTHORISED SIGNATORY)</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    `;

                    $('#printLeaveArea').html(headerHtml + contentHtml);
                    var myModal = new bootstrap.Modal(document.getElementById('viewLeaveModal'));
                    myModal.show();

                } catch (e) {
                    alert("Error loading data!");
                    console.error(e);
                }
            });
        }





        // 🔥 Print Letter Function 🔥
        function printLeave() {
            let content = document.getElementById('printLeaveArea').innerHTML;
            let win = window.open('', '', 'width=1000,height=800');

            win.document.write(`
                <html>
                <head>
                    <title>Print Leave Application</title>
                    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                    <style>
                        /* ================= PRINT CSS ================= */
                        body { 
                            font-family: Arial, sans-serif; 
                            font-size: 14px; 
                            line-height: 1.6; 
                            margin: 0;
                            -webkit-print-color-adjust: exact;
                            print-color-adjust: exact;
                            padding: 20px;
                        }
                        
                        /* ================= WATERMARK ================= */
                        .watermark { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; opacity: 0.06; pointer-events: none; z-index: 0; }
                        .watermark img { max-width: 420px; }

                        /* ================= HEADER ================= */
                        .header-wrap { display: flex; align-items: center; justify-content: flex-start; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; gap: 20px; }
                        .header-logo { width: 15%; text-align: center; }
                        .logo-image { max-width: 130px; height: 80px; }
                        .iso { font-size: 9px; color: red; font-weight: bold; display: block; margin-top: 5px; }
                        .header-text { width: 85%; text-align: center; }
                        .company-title { font-size: 21px; font-weight: 800; margin-bottom: 4px; line-height: 1.2; }
                        .cin-text { font-size: 13px; font-weight: 600; margin-bottom: 4px; }
                        .small-text { font-size: 11px; line-height: 1.4; }
                        
                        /* ================= CONTENT ================= */
                        .letter-content { position: relative; z-index: 1; }
                        table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
                        th, td { padding: 8px; border: 1px solid #ddd; }
                        
                        @media print { 
                            .no-print { display: none !important; } 
                            /* प्रिंट में वॉटरमार्क को बीच में रखने के लिए फिक्स */
                            .watermark { position: fixed !important; }
                        }
                    </style>
                </head>
                <body>
                    ${content}
                </body>
                </html>
            `);

            win.document.close();
            win.focus();
            setTimeout(() => {
                win.print();
            }, 800);
        }
    </script>

    <script>
        $(document).ready(function() {
            // 🔥 Auto Calculate Days & Time Logic 🔥
            $('#input_from, #input_to').on('change blur', function() {
                let type = $('#leave_type').val();

                // 1. यह कैलकुलेशन सिर्फ "Leave" (Full Day) के लिए काम करेगा
                if (type === 'Leave') {
                    let fromVal = $('#input_from').val();
                    let toVal = $('#input_to').val();

                    if (fromVal !== '' && toVal !== '') {
                        let d1 = new Date(fromVal);
                        let d2 = new Date(toVal);

                        // चेक करें कि 'To Date' हमेशा 'From Date' से आगे या बराबर हो
                        if (d2 >= d1) {
                            let diffTime = Math.abs(d2 - d1);
                            // दिनों का अंतर निकालें और +1 करें
                            let diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

                            // वैल्यू सेट करें
                            $('input[name="total_duration"]').val(diffDays + " Days");
                        } else {
                            $('input[name="total_duration"]').val("");
                        }
                    }
                }
                // 2. यह कैलकुलेशन "Short Leave" (Time/Hours) के लिए काम करेगा
                else if (type === 'Short Leave') {
                    let fromVal = $('#input_from').val();
                    let toVal = $('#input_to').val();

                    if (fromVal !== '' && toVal !== '') {
                        // टाइम कैलकुलेट करने के लिए एक डमी डेट (Dummy Date) के साथ टाइम जोड़ते हैं
                        let t1 = new Date("2000-01-01 " + fromVal);
                        let t2 = new Date("2000-01-01 " + toVal);

                        // चेक करें कि 'To Time' हमेशा 'From Time' से आगे हो
                        if (t2 >= t1) {
                            let diffTime = Math.abs(t2 - t1); // Milliseconds में अंतर

                            // Milliseconds को घंटे (Hours) और मिनट (Minutes) में बदलें
                            let diffHours = Math.floor(diffTime / (1000 * 60 * 60));
                            let diffMinutes = Math.floor((diffTime % (1000 * 60 * 60)) / (1000 * 60));

                            let durationText = "";
                            if (diffHours > 0) durationText += diffHours + " Hours ";
                            if (diffMinutes > 0) durationText += diffMinutes + " Mins";

                            $('input[name="total_duration"]').val(durationText.trim());
                        } else {
                            $('input[name="total_duration"]').val("");
                        }
                    }
                }
            });

            // अगर यूजर "Leave" से "Short Leave" में बदलता है, तो पुराना डेटा क्लियर हो जाए 
            // और तीनों इनपुट टाइप (Date से Time) चेंज हो जाएं
            $('#leave_type').on('change', function() {
                let type = $(this).val();

                $('#input_from').val('');
                $('#input_to').val('');
                $('input[name="total_duration"]').val('');
                $('#input_resume').val('');

                if (type === 'Short Leave') {
                    // 🔥 यहाँ तीनों बॉक्स को 'time' में बदला गया है 🔥
                    $('#input_from, #input_to, #input_resume').attr('type', 'time');
                } else {
                    $('#input_from, #input_to, #input_resume').attr('type', 'date');
                }
            });


            // 🔥 DELETE LEAVE LOGIC 🔥
            $(document).on('click', '.delete-leave-btn', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                if (confirm("Are you sure you want to delete this pending leave application?")) {
                    $.post('', {
                        action: 'delete_leave',
                        id: id
                    }, function(res) {
                        if (res.trim() === 'success') {
                            window.location.reload();
                        } else {
                            alert("Error deleting application.");
                        }
                    });
                }
            });

            // 🔥 EDIT LEAVE LOGIC 🔥
            $(document).on('click', '.edit-leave-btn', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let type = $(this).data('type');

                // Populate ID and Type first
                $('#edit_id').val(id);
                $('#leave_type').val(type).trigger('change'); // trigger change to update fields to time/date

                // Thoda timeout diya taaki Date/Time input box badalne ke baad data fill ho
                setTimeout(() => {
                    $('#input_from').val($(this).data('from'));
                    $('#input_to').val($(this).data('to'));
                    $('input[name="total_duration"]').val($(this).data('total'));
                    $('#input_resume').val($(this).data('resume'));
                    $('textarea[name="reason"]').val($(this).data('reason'));
                    $('input[name="contact_no"]').val($(this).data('contact'));
                }, 150);

                // Change button text and color
                $('button[name="apply_leave"]').text('Update Application').removeClass('btn-primary').addClass('btn-warning');

                // Add Cancel button if not exists
                if ($('#cancelEditBtn').length === 0) {
                    $('button[name="apply_leave"]').after('<button type="button" id="cancelEditBtn" class="btn btn-secondary ms-2 px-4">Cancel</button>');
                }

                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });

            // 🔥 CANCEL EDIT LOGIC 🔥
            $(document).on('click', '#cancelEditBtn', function() {
                $('#leaveForm')[0].reset();
                $('#edit_id').val('');
                $('#leave_type').val('Leave').trigger('change');
                $('button[name="apply_leave"]').text('Submit Application').removeClass('btn-warning').addClass('btn-primary');
                $(this).remove(); // Remove cancel button
            });





        });
    </script>
</body>

</html>