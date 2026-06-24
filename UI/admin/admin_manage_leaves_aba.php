<?php
session_start();
include_once "connectdb.php";

// Admin check
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

// 🔥 AUTO ADD COLUMNS IF NOT EXISTS (SAFE) 🔥
try {
    $pdo->exec("ALTER TABLE tbl_leave_applications ADD COLUMN authorized_by VARCHAR(50) DEFAULT NULL, ADD COLUMN auth_sign_id INT DEFAULT NULL");
} catch (Exception $e) {
}

// echo "<pre>";
// print_r($_SESSION['sponsor_id']);
// echo "</pre>";
// exit();
// ==============================================================
// 🔥 1. AJAX Handler for Action (Approve/Reject) with tbl_hire 🔥
// ==============================================================
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (ob_get_length()) ob_clean();
    try {
        $id = $_POST['id'];
        $status = $_POST['status'];
        $remark = $_POST['remark'];
        $auth_id = !empty($_POST['auth_sign_id']) ? $_POST['auth_sign_id'] : NULL;
        $is_admin = $_POST['is_admin']; // Toggle Value (1 = ON, 0 = OFF)

        // डिफ़ॉल्ट रूप से करंट सेशन उठाएगा (जब टॉगल OFF हो)
        $admin_id = $_SESSION['sponsor_id']; 


        // 🔥 FIX: अगर टॉगल ON है तो 'tbl_hire' से Admin को लाएगा 🔥
        if ($is_admin == '1') {
            $admin_id = 'admin'; // Fallback: अगर क्वेरी फेल भी हुई, तो एम्प्लॉई की ID नहीं छापेगा!
            try {
                // 's_name' और 'sponsor_name' दोनों चेक करेगा
                $stmt = $pdo->query("SELECT sponsor_id FROM tbl_hire WHERE s_name = 'admin' LIMIT 1");
                $adminData = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($adminData && !empty($adminData['sponsor_id'])) {
                    $admin_id = $adminData['sponsor_id'];
                }
            } catch (Exception $e) {}
        }

        $sql = "UPDATE tbl_leave_applications SET status = ?, admin_remark = ?, authorized_by = ?, auth_sign_id = ? WHERE id = ?";
        $pdo->prepare($sql)->execute([$status, $remark, $admin_id, $auth_id, $id]);
        echo 'success';
    } catch (Exception $e) {
        echo 'error: ' . $e->getMessage();
    }
    exit;
}

// ==============================================================
// 🔥 2. AJAX Handler for Server-Side DataTable (10 records/page) 🔥
// ==============================================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_leaves') {
    if (ob_get_length()) ob_clean();

    $typeFilter = $_POST['user_type'] ?? 'ABA'; // Use ABA for employees

    $start = $_POST['start'] ?? 0;
    $length = $_POST['length'] ?? 10;
    $searchValue = $_POST['search']['value'] ?? '';

    // Base Where
    $whereClause = "user_id LIKE '$typeFilter%'";
    $params = [];

    if (!empty($searchValue)) {
        $whereClause .= " AND (user_id LIKE ? OR leave_type LIKE ? OR status LIKE ?)";
        $searchParam = "%$searchValue%";
        $params = [$searchParam, $searchParam, $searchParam];
    }

    // Count Total Records
    $totStmt = $pdo->query("SELECT COUNT(*) FROM tbl_leave_applications WHERE user_id LIKE '$typeFilter%'");
    $totalRecords = $totStmt->fetchColumn();

    // Count Filtered Records
    $filtStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_leave_applications WHERE $whereClause");
    $filtStmt->execute($params);
    $totalFiltered = $filtStmt->fetchColumn();

    // Fetch Data with LIMIT
    $sql = "SELECT * FROM tbl_leave_applications WHERE $whereClause ORDER BY id DESC LIMIT $start, $length";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $data = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Fetch Name
        $emp_name = "Unknown";
        try {
            if ($typeFilter === 'ABA') {
                $s = $pdo->prepare("SELECT full_name as name FROM adm_regist WHERE member_id = ?");
            } else {
                $s = $pdo->prepare("SELECT m_name as name FROM tbl_regist WHERE mem_sid = ?");
            }
            $s->execute([$row['user_id']]);
            $u = $s->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                $emp_name = $u['name'] ?? 'Unknown';
            }
        } catch (Exception $e) {
        }

        $statusClass = ($row['status'] == 'Approved') ? 'bg-success' : (($row['status'] == 'Not Approved') ? 'bg-danger' : 'bg-warning text-dark');

        if ($row['leave_type'] === 'Short Leave') {
            $dateStr = "<b class='text-danger'>{$row['leave_from']} to {$row['leave_to']}</b> <br><small>(Short Leave)</small>";
        } else {
            $df = date('d/m/Y', strtotime($row['leave_from']));
            $dt = date('d/m/Y', strtotime($row['leave_to']));
            $dateStr = "<b>{$df} to {$dt}</b> <br><small>(Full Day)</small>";
        }

        // Action Buttons
        $actions = "<button class='btn btn-sm btn-info text-white' onclick='viewLetter({$row['id']})' title='View Application'><i class='mdi mdi-eye'></i></button>";
        if ($row['status'] == 'Pending') {
            $actions .= " <button class='btn btn-sm btn-success ms-1' onclick='openActionModal({$row['id']}, \"Approved\")' title='Approve'><i class='mdi mdi-check-circle'></i></button>
                          <button class='btn btn-sm btn-danger ms-1' onclick='openActionModal({$row['id']}, \"Not Approved\")' title='Reject'><i class='mdi mdi-close-circle'></i></button>";
        }

        $data[] = [
            "<div class='text-start'><b>{$emp_name}</b><br><small class='text-muted'>{$row['user_id']}</small></div>",
            "<span class='badge bg-secondary'>{$row['leave_type']}</span>",
            $dateStr,
            "<span class='badge {$statusClass}'>{$row['status']}</span>",
            $row['admin_remark'] ?: '<i class="text-muted small">No remark</i>',
            $actions
        ];
    }

    echo json_encode([
        "draw" => intval($_POST['draw'] ?? 1),
        "recordsTotal" => intval($totalRecords),
        "recordsFiltered" => intval($totalFiltered),
        "data" => $data
    ]);
    exit;
}

// ==============================================================
// 🔥 3. AJAX Handler for View Leave (EXACT FORMAT) 🔥
// ==============================================================
if (isset($_POST['action']) && $_POST['action'] === 'view_leave') {
    if (ob_get_length()) ob_clean();
    try {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("SELECT * FROM tbl_leave_applications WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        $u_id = $data['user_id'];
        $emp_name = "Unknown";
        $designation = "Staff";

        if (strpos($u_id, 'ABA') === 0) {
            try {
                $s = $pdo->prepare("SELECT * FROM adm_regist WHERE member_id = ?");
                $s->execute([$u_id]);
                $u = $s->fetch(PDO::FETCH_ASSOC);
                if ($u) {
                    $emp_name = $u['full_name'] ?? $u['name'] ?? 'Unknown';
                    $designation = $u['designation'] ?? 'Employee';
                }
            } catch (Exception $e) {
            }
        } else {
            try {
                $s = $pdo->prepare("SELECT * FROM tbl_regist WHERE mem_sid = ?");
                $s->execute([$u_id]);
                $u = $s->fetch(PDO::FETCH_ASSOC);
                if ($u) {
                    $emp_name = $u['m_name'] ?? $u['name'] ?? 'Unknown';
                    $designation = $u['designation'] ?? 'Member';
                }
            } catch (Exception $e) {
            }
        }

        $data['emp_name'] = $emp_name;
        $data['designation'] = $designation;

        $data['sign_img'] = null;
        if (!empty($data['auth_sign_id'])) {
            try {
                $sStmt = $pdo->prepare("SELECT * FROM tbl_signature WHERE id = ?");
                $sStmt->execute([$data['auth_sign_id']]);
                $sig = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($sig) {
                    $data['sign_img'] = $sig['auth_sign'] ?? null;
                }
            } catch (Exception $e) {
            }
        }

        echo json_encode($data);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// Fetch signatures safely for Dropdown
$signatures = [];
try {
    $signatures = $pdo->query("SELECT * FROM tbl_signature")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Manage Employee Leaves | Admin</title>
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
</head>
<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
              
            <div class="page-body-wrapper">

  <?php include 'adminheadersidepanel.php'; ?>
               
                 <div class="main-panel">
                    <div class="container-fluid bg-white p-4 shadow rounded mt-3">

                        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                            <h4 class="text-primary fw-bold"><i class="mdi mdi-account-group"></i> Manage Leaves (Employees - ABA)</h4>
                            <div class="d-flex gap-2">
                                <label class="fw-bold mt-1">Select Signatory:</label>
                                <select id="global_auth_sign" class="form-select form-select-sm" style="width: 250px;">
                                    <option value="">Default (Auto Admin ID)</option>
                                    <?php foreach ($signatures as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= $s['auth_sign_name'] ?? 'Signature ' . $s['id'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="leaveTable" class="table table-hover border align-middle text-center w-100">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee (Code)</th>
                                        <th>Leave Type</th>
                                        <th>Requested Date / Time</th>
                                        <th>Status</th>
                                        <th>Admin Remark</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div></div></div></div>
    <div class="modal fade" id="actionModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title text-white" id="actionTitle">Update Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="target_id">
                    <input type="hidden" id="target_status">

                    <label class="form-label fw-bold text-dark">Add Remark (Optional):</label>
                    <textarea id="admin_remark_input" class="form-control mb-3" rows="3" placeholder="Enter reason or remark for approval/rejection..."></textarea>

                    <div class="form-check form-switch border p-2 rounded bg-light">
                        <input class="form-check-input ms-0 me-2" type="checkbox" id="is_admin_toggle" checked style="cursor: pointer;">
                        <label class="form-check-label fw-bold text-primary" for="is_admin_toggle" style="cursor: pointer;">
                            Sign as 'Admin' <small class="text-muted fw-normal">(If OFF, signs as your Session ID)</small>
                        </label>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary fw-bold" onclick="submitStatusUpdate()">Submit Action</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewLeaveModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0">
                <div class="modal-header bg-primary text-white no-print">
                    <h5 class="modal-title text-white"><i class="mdi mdi-eye"></i> View Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-white" id="printLeaveArea"></div>
                <div class="modal-footer bg-light no-print">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-dark" onclick="printLeave()"><i class="mdi mdi-printer"></i> Print Letter</button>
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
        // 🔥 Server-Side DataTable Initialization 🔥
        var leaveTable;
        $(document).ready(function() {
            leaveTable = $('#leaveTable').DataTable({
                "processing": true,
                "serverSide": true,
                "pageLength": 10,
                "ajax": {
                    "url": "admin_manage_leaves_aba.php", // Isi file par request jayegi
                    "type": "POST",
                    "data": function(d) {
                        d.action = 'fetch_leaves';
                        d.user_type = 'ABA'; // ABA Employee filter
                    }
                },
                "order": [], // Disable initial sorting
                "columnDefs": [{
                        "orderable": false,
                        "targets": "_all"
                    } // Sorting UI band kar di gayi hai (Fast load ke liye)
                ]
            });
        });

        // Open Action Modal
        function openActionModal(id, status) {
            $('#target_id').val(id);
            $('#target_status').val(status);
            $('#actionTitle').text(status === 'Approved' ? 'Approve Application' : 'Reject Application');
            $('#admin_remark_input').val(''); // clear old remark
            $('#actionModal').modal('show');
        }

        // Submit Status Update
        function submitStatusUpdate() {
            let id = $('#target_id').val();
            let status = $('#target_status').val();
            let remark = $('#admin_remark_input').val();
            let auth_sign_id = $('#global_auth_sign').val();
            let is_admin = $('#is_admin_toggle').is(':checked') ? 1 : 0; // Check toggle value

            $.post('', {
                action: 'update_status',
                id: id,
                status: status,
                remark: remark,
                auth_sign_id: auth_sign_id,
                is_admin: is_admin
            }, function(res) {
                if (res.trim() === 'success') {
                    $('#actionModal').modal('hide');
                    // Table ko bina refresh kiye reload karna 🔥
                    leaveTable.ajax.reload(null, false);
                } else {
                    alert("Update failed! " + res);
                }
            });
        }

        // View Letter Logics
        function viewLetter(id) {
            $.post('', {
                action: 'view_leave',
                id: id
            }, function(res) {
                try {
                    let data = JSON.parse(res);
                    if (data.error) {
                        alert("Error: " + data.error);
                        return;
                    }

                    let d = new Date(data.apply_date);
                    let applyDate = ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth() + 1)).slice(-2) + "/" + d.getFullYear();

                    let today = new Date();
                    let currentDate = ("0" + today.getDate()).slice(-2) + "/" + ("0" + (today.getMonth() + 1)).slice(-2) + "/" + today.getFullYear();

                    let statusColor = (data.status === 'Approved') ? 'text-success' : (data.status === 'Not Approved' ? 'text-danger' : 'text-warning');

                    let officeDate = (data.status !== 'Pending') ? currentDate : '';
                    let authSignText = (data.status !== 'Pending' && data.authorized_by) ? `<span class="fw-bold">${data.authorized_by} (${currentDate})</span>` : '<br>';

                    function formatAMPM(timeStr) {
                        if (!timeStr || !timeStr.includes(':')) return timeStr;
                        let parts = timeStr.split(':');
                        let h = parseInt(parts[0], 10);
                        let m = parts[1];
                        let ampm = h >= 12 ? 'PM' : 'AM';
                        h = h % 12 || 12;
                        return ("0" + h).slice(-2) + ':' + m + ' ' + ampm;
                    }

                    let leavefrom, leaveto, resumefrom;
                    if (data.leave_type === 'Short Leave') {
                        leavefrom = formatAMPM(data.leave_from);
                        leaveto = formatAMPM(data.leave_to);
                        resumefrom = formatAMPM(data.resume_on);
                    } else {
                        let lf = new Date(data.leave_from);
                        leavefrom = ("0" + lf.getDate()).slice(-2) + "/" + ("0" + (lf.getMonth() + 1)).slice(-2) + "/" + lf.getFullYear();

                        let lt = new Date(data.leave_to);
                        leaveto = ("0" + lt.getDate()).slice(-2) + "/" + ("0" + (lt.getMonth() + 1)).slice(-2) + "/" + lt.getFullYear();

                        let ro = new Date(data.resume_on);
                        resumefrom = ("0" + ro.getDate()).slice(-2) + "/" + ("0" + (ro.getMonth() + 1)).slice(-2) + "/" + ro.getFullYear();
                    }
 
                    let fullHtml = `
                        <style>
                            .letter-wrapper { position: relative; padding: 25px; color: #000; font-family: Arial, sans-serif; line-height: 1.6; }
                            .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.06; z-index: 0; pointer-events: none; }
                            .watermark img { width: 420px; }
                            .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; gap: 20px; position: relative; z-index: 1; }
                            .header-logo { width: 18%; text-align: center; }
                            .logo-image { max-width: 130px; height: 80px; }
                            .iso { font-size: 7px; color: red; font-weight: bold; display: block; margin-top: 5px; }
                            .header-text { width: 75%; text-align: center; }
                            .company-title { font-size: 21px; font-weight: 800; margin-bottom: 4px; line-height: 1.2; }
                            .cin-text { font-size: 13px; font-weight: 600; margin-bottom: 4px; }
                            .small-text { font-size: 10px; line-height: 1.4; }
                            .content-body { position: relative; z-index: 1; }
                            .office-use { border: 2px solid #000; padding: 10px; margin-top: 30px; }
                        </style>

                        <div class="letter-wrapper">
                            <div class="watermark"><img src="../../image/harihomes1-logo.png"></div>
                            <div class="header-wrap">
                                <div class="header-logo"><img src="../../image/harihomes1-logo.png" class="logo-image"><br><span class="iso">(An ISO 9001:2015 Certified Company)</span></div>
                                <div class="header-text">
                                    <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                    <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                    <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                    <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                                    <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                                </div>
                            </div>

                            <div class="content-body">
                                <div class="text-center fw-bold mb-4">
                                    <h5 class="text-decoration-underline fw-bold">${data.leave_type === 'Short Leave' ? 'SHORT LEAVE APPLICATION FORM' : 'LEAVE APPLICATION FORM'}</h5>
                                </div>
                                
                                <div class="row mb-3 fw-bold">
                                    <div class="col-6">TO: The Management${data.leave_type === 'Short Leave' ? ',' : ''}</div>
                                    <div class="col-6 text-end">DATE: <span class="fw-normal border-bottom px-2">${applyDate}</span></div>
                                </div>
                                <div class="row mb-4 fw-bold">
                                    <div class="col-6">EMP. CODE: <span class="fw-normal border-bottom px-2">${data.user_id}</span></div>
                                    <div class="col-6 text-end">EMP. NAME: <span class="fw-normal border-bottom px-2">${data.emp_name}</span></div>
                                    <div class="col-12 mt-2">DESIGNATION: <span class="fw-normal border-bottom px-2">${data.designation}</span></div>
                                </div>

                                <p class="mb-2 fw-bold">Dear Sir/Mam,</p>`;

                    if (data.leave_type === 'Short Leave') {
                        fullHtml += `
                            <p class="mb-4" style="text-align: justify;">
                                I hereby request your kind approval for <b class="border-bottom px-2">${data.total_duration}</b> time of short leave, from <b class="border-bottom px-2">${leavefrom}</b> to <b class="border-bottom px-2">${leaveto}</b>, due to the reason mentioned below. I assure you that I have reviewed my work responsibilities and will ensure smooth coordination during my absence. I will resume duty on <b class="border-bottom px-2">${resumefrom}</b>.
                            </p>
                            <p class="fw-bold mb-1 text-center text-decoration-underline">Reason for short Leave & Justification/Proof of Need for Short Leave</p>
                            <p style="text-align: justify; font-size: 13px; line-height: 1.6;">
                                    I am submitting the exact and genuine reason for requesting leave. I confirm that the below-mentioned reason is true, valid, and necessary. If the given reason is found incorrect, incomplete, or misleading, the management shall be free to take appropriate action as deemed necessary. The leave is required because:
                                </p>`;
                    } else {
                        fullHtml += `
                            <p class="mb-4" style="text-align: justify;">
                                I hereby request your kind approval for <b class="border-bottom px-2">${data.total_duration}</b>, from <b class="border-bottom px-2">${leavefrom}</b> to <b class="border-bottom px-2">${leaveto}</b> due to the reason mentioned below. I assure you that I have reviewed my work responsibilities and will ensure smooth coordination during my absence. I will resume duty on <b class="border-bottom px-2">${resumefrom}</b> and will remain available on my mobile number <b class="border-bottom px-2">${data.contact_no}</b> in case of urgent communication.
                            </p>
                            <p class="fw-bold mb-1 text-center text-decoration-underline">Reason for Leave & Justification / Proof of Need for Leave</p>
                            <p style="text-align: justify; font-size: 13px; line-height: 1.6;">
                                    I am submitting the exact and genuine reason for requesting leave. I confirm that the below-mentioned reason is true, valid, and necessary. If the given reason is found incorrect, incomplete, or misleading, the management shall be free to take appropriate action as deemed necessary. The leave is required because:
                                </p>`;
                    }

                    let signImgTag = data.sign_img ? `<img src="../../image/${data.sign_img}" style="max-width:120px; height:auto;"><br>` : '';

                  fullHtml += `
                                <div class="p-2 mb-4 border-bottom border-dark"><b>${data.reason}</b></div>
                                <p class="fw-bold mb-1">I further confirm that:</p>
                                <ul style="font-size: 13px; list-style: disc; padding-left: 20px;">
                                    <li>${data.leave_type === 'Short Leave' ? 'I have handed over all necessary information and tasks to my colleague/team to ensure that work is not disrupted during my absence.' : 'I have handed over all necessary information/tasks to my colleague/team to avoid disruption of work.'}</li>
                                    <li>I will be available on my mobile phone for any urgent queries or instructions.</li>
                                    <li>${data.leave_type === 'Short Leave' ? 'I will return to duty as soon as the approved specified time without fail and will continue my responsibilities with full dedication and sincerity.' : 'I will rejoin duty on the specified date without fail and will continue my responsibilities with full dedication.'}</li>
                                </ul>

                                <div class="mt-4 mb-5"><b>SIGNATURE OF APPLICANT:</b> <span class="fst-italic">${data.user_id} (E-Signature)</span></div>

                                <div class="office-use mt-5" style="border: 2px solid #000; padding: 20px 30px;">
                                    <div class="text-center fw-bold text-decoration-underline mb-4" style="font-size: 16px;">For Office Use Only</div>
                                    
                                    <div class="row align-items-end" style="min-height: 100px;">
                                        <div class="col-7">
                                            <div class="mb-4"><b>DATE:</b> ${officeDate}</div>
                                            <div class="mb-4"><b>APPROVED/NOT APPROVED:</b> <span class="fw-bold fs-5 ${statusColor}">${data.status.toUpperCase()}</span></div>
                                            <div><b>REMARK:</b> ${data.admin_remark || ''}</div>
                                        </div>
                                        
                                        <div class="col-5 text-center d-flex flex-column justify-content-end">
                                            ${signImgTag}
                                            <div class="mb-1 fw-bold" style="font-size: 15px;">${authSignText}</div>
                                            <div class="border-top border-dark pt-1" style="display: inline-block; width: 100%; text-align: center;">
                                                <b style="font-size: 14px;">SIGNATURE & DATE</b><br>
                                                <small>AUTHORISED SIGNATORY(E-Signature)</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>`;

                    $('#printLeaveArea').html(fullHtml);
                    new bootstrap.Modal(document.getElementById('viewLeaveModal')).show();
                    
                } catch(e) { 
                    console.error("Parse Error: ", res); 
                    alert("Data Parsing Error!"); 
                }
            });
        }

        // 🔥 Print Letter Function 🔥
        function printLeave() {
            let content = document.getElementById('printLeaveArea').innerHTML;
            let win = window.open('', '', 'width=1000,height=800');
            win.document.write(`
                <html><head><title>Print Leave Application</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <style>@media print { body{margin:0;padding:0;} .no-print{display:none !important;} }</style>
                </head><body>${content}</body></html>
            `);
            win.document.close();
            win.focus();
            setTimeout(() => {
                win.print();
            }, 800);
        }
    </script>
</body>

</html>