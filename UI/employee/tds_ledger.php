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
// 🔥 FETCH DATA FOR DATALISTS
// ==========================================

// 1. Fetch Members (Only active members)
$stmt_members = $pdo->query("SELECT mem_sid, m_name FROM tbl_regist WHERE status = 'active' ORDER BY m_name ASC");
$membersList = $stmt_members->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch Ledgers (Only those containing "TDS" in their name)
$stmt_ledgers = $pdo->query("SELECT ledger_code, ledger_name FROM tbl_ledger WHERE ledger_name LIKE '%TDS%' ORDER BY ledger_name ASC");
$ledgersList = $stmt_ledgers->fetchAll(PDO::FETCH_ASSOC);

// 3. Fetch Unique Passbook Numbers
$stmt_passbooks = $pdo->query("SELECT DISTINCT passbook_no FROM receipt_vouchers WHERE passbook_no != '' ORDER BY passbook_no ASC");
$passbooksList = $stmt_passbooks->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Sales Smart Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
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

    <script>
        function display_ct7() {
            var x = new Date();
            var ampm = x.getHours() >= 12 ? ' PM' : ' AM';
            var hours = x.getHours() % 12;
            hours = hours ? hours : 12;
            hours = hours.toString().length == 1 ? '0' + hours.toString() : hours;

            var minutes = x.getMinutes().toString();
            minutes = minutes.length == 1 ? '0' + minutes : minutes;

            var seconds = x.getSeconds().toString();
            seconds = seconds.length == 1 ? '0' + seconds : seconds;

            var month = (x.getMonth() + 1).toString();
            month = month.length == 1 ? '0' + month : month;

            var dt = x.getDate().toString();
            dt = dt.length == 1 ? '0' + dt : dt;

            var x1 = dt + "-" + month + "-" + x.getFullYear();
            x1 = x1 + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            document.getElementById('ct7').innerHTML = x1;
        }

        function startTime() {
            display_ct7();
            setInterval(display_ct7, 1000);
        }

        window.onload = startTime;
    </script>

    <style>
        .readonly-field {
            background-color: #e9ecef !important;
            cursor: not-allowed;
            font-weight: bold;
        }

        .receipt-status {
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
            display: block;
        }

        .status-available {
            color: green;
        }

        .status-taken {
            color: red;
        }
    </style>
</head>
<body class="sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                
                <?php include "employeesidepanelheader.php"; ?>
                
                <div class="main-panel col-10">
                    <div class="content-wrapper p-4">
                        <div class="card shadow p-4 rounded-3 border-0">
                            <h4 class="text-center fw-bold text-danger mb-4 border-bottom pb-3">T.D.S. LEDGER</h4>
                            
                           <form action="view_tds_ledger.php" method="GET" target="_blank">
                                <div class="row g-4">
                                    
                                    <div class="col-md-4">
                                        <label class="fw-bold small">Member Name / ID</label>
                                        <input type="text" name="member_name" list="memberList" class="form-control border-secondary" placeholder="Search Member...">
                                        <datalist id="memberList">
                                            <?php foreach($membersList as $mem): ?>
                                                <option value="<?= htmlspecialchars($mem['mem_sid']) ?>"><?= htmlspecialchars($mem['m_name']) ?> (<?= htmlspecialchars($mem['mem_sid']) ?>)</option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label class="fw-bold small">Ledger Name</label>
                                        <input type="text" name="ledger_name" list="ledgerList" class="form-control border-secondary" placeholder="Search Ledger...">
                                        <datalist id="ledgerList">
                                            <?php foreach($ledgersList as $ldg): ?>
                                                <option value="<?= htmlspecialchars($ldg['ledger_code']) ?>"><?= htmlspecialchars($ldg['ledger_name']) ?></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="fw-bold small">Passbook Number</label>
                                        <input type="text" name="passbook_no" list="pbList" class="form-control border-secondary" placeholder="Enter Passbook No...">
                                        <datalist id="pbList">
                                            <?php foreach($passbooksList as $pb): ?>
                                                <option value="<?= htmlspecialchars($pb['passbook_no']) ?>"></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="fw-bold small">Select Payment Mode <span class="text-danger">*</span></label>
                                        <select name="payment_mode" class="form-select border-secondary fw-bold" required>
                                            <option value="">-- Select Mode --</option>
                                            <option value="bank_cash">Bank & Cash (Both)</option>
                                            <option value="bank">Bank</option>
                                            <option value="cash">Cash</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="fw-bold small">Date From</label>
                                        <input type="date" name="date_from" class="form-control border-secondary">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="fw-bold small">Date To</label>
                                        <input type="date" name="date_to" class="form-control border-secondary" value="<?= date('Y-m-d') ?>">
                                    </div>
                                    
                                    <div class="col-md-12 d-flex justify-content-end mt-4">
                                        <button type="submit" class="btn btn-danger px-5 py-2 fw-bold shadow-sm" style="height: 45px;">
                                            <i class="mdi mdi-file-document-outline"></i> VIEW LEDGER
                                        </button>
                                    </div>
                                    
                                </div>
                            </form>
                            
                        </div>
                    </div>
                    <?php include "employee-footer.php"; ?>
                </div>
            </div>
        </div>
    </div>
    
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

    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
</body>
</html>