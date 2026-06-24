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


// Fetch all distinct receiver names for the dropdown
$stmt_receivers = $pdo->query("SELECT DISTINCT receiver_name FROM tbl_cash_details WHERE receiver_name IS NOT NULL AND receiver_name != '' ORDER BY receiver_name ASC");
$receivers = $stmt_receivers->fetchAll(PDO::FETCH_COLUMN);

// Filters
$filter_receiver = $_POST['receiver_name'] ?? 'All';
$from_date = $_POST['from_date'] ?? ''; 
$to_date = $_POST['to_date'] ?? '';     

$records = [];
$is_searched = false;

// When "View Ledger" is clicked
if (isset($_POST['btn_view_ledger'])) {
    $is_searched = true;
    
    // Base query: Only 'cheque' and not bounced
    $query = "SELECT * FROM tbl_cash_details WHERE payment_mode = 'cheque' AND is_bounced = 0";
    $params = [];

    // 🔥 DYNAMIC DATE LOGIC
    if (!empty($from_date) && !empty($to_date)) {
        // Condition 1: Dono dates di gayi hain
        $query .= " AND cash_received_date BETWEEN :from_date AND :to_date";
        $params[':from_date'] = $from_date;
        $params[':to_date'] = $to_date;
    } elseif (!empty($from_date) && empty($to_date)) {
        // Condition 2: Sirf From Date hai -> From date se aaj tak (Current Date)
        $query .= " AND cash_received_date BETWEEN :from_date AND :current_date";
        $params[':from_date'] = $from_date;
        $params[':current_date'] = date('Y-m-d'); // Aaj ki date
    } elseif (empty($from_date) && !empty($to_date)) {
        // Condition 3: Sirf To Date hai -> Shuruwaat se lekar To date tak
        $query .= " AND cash_received_date <= :to_date";
        $params[':to_date'] = $to_date;
    }
    // Condition 4: Agar dono empty hain, to Date ka koi filter nahi lagega (All records)

    // Add receiver filter
    if ($filter_receiver !== 'All') {
        $query .= " AND receiver_name = :receiver_name";
        $params[':receiver_name'] = $filter_receiver;
    }

    $query .= " ORDER BY cash_received_date DESC, id DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers
    </title>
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


    <link href="../css/jquery-ui.css" rel="stylesheet" type="text/css">
    <script src="../js/jquery-1.8.2.js" type="text/javascript"></script>
    <script src="../js/jquery-ui.js" type="text/javascript"></script>
    <script type="text/javascript">
        jQuery(function() {
            var date = new Date();
            var currentMonth = date.getMonth();
            var currentDate = date.getDate();
            var currentYear = date.getFullYear();

            jQuery("#").datepicker({
                dateFormat: 'dd/mm/yy',
                maxDate: new Date(currentYear - 18, currentMonth, currentDate),
                changeMonth: true,
                changeYear: true
            });
        });
    </script>

    <style>
        .card-header-custom {
            background: linear-gradient(135deg, #198754 0%, #20c997 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 10px 10px 0 0;
        }

        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: #4b5563;
            margin-bottom: 5px;
        }

        .form-control,
        .form-select {
            font-size: 14px;
            padding: 10px 15px;
            border-radius: 6px;
            border: 1px solid #ced4da;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        }

        .btn-custom-success {
            background-color: #198754;
            color: white;
            border: none;
            font-weight: bold;
        }

        .btn-custom-success:hover {
            background-color: #146c43;
            color: white;
        }

        .btn-custom-print {
            background-color: #0dcaf0;
            color: #000;
            border: none;
            font-weight: bold;
        }

        .btn-custom-print:hover {
            background-color: #0bacce;
            color: #fff;
        }

        /* Custom clean styling for table headers */
        .table-custom-header {
            background-color: #f8f9fa !important;
            color: #212529 !important;
            font-weight: bold;
            border-bottom: 2px solid #dee2e6;
        }

        .table-custom-footer {
            background-color: #f8f9fa !important;
            color: #212529 !important;
            font-weight: bold;
            border-top: 2px solid #dee2e6;
        }
    </style>
</head>

<body class="sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper p-4">
                        
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card shadow-sm border-0" style="border-radius: 10px;">
                                    <div class="card-header-custom d-flex justify-content-between align-items-center">
                                        <h4 class="mb-0 fw-bold"><i class="mdi mdi-bank me-2"></i> View Cheque Deposit Record</h4>
                                    </div>
                                    <div class="card-body p-4 bg-white">
                                        <form method="post" action="">
                                            <div class="row g-4 align-items-end">
                                                
                                                <div class="col-md-4">
                                                    <label class="form-label">Receiver Name</label>
                                                    <select name="receiver_name" class="form-select border-success fw-bold text-success">
                                                        <option value="All" <?= ($filter_receiver === 'All') ? 'selected' : '' ?>>-- All Receivers --</option>
                                                        <?php foreach ($receivers as $rec): ?>
                                                            <option value="<?= htmlspecialchars($rec) ?>" <?= ($filter_receiver === $rec) ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($rec) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Date From</label>
                                                    <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($from_date) ?>" >
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Date To</label>
                                                    <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($to_date) ?>" >
                                                </div>

                                                <div class="col-md-2 d-grid">
                                                    <button type="submit" name="btn_view_ledger" class="btn btn-custom-success btn-lg shadow-sm"><i class="mdi mdi-eye me-1"></i> VIEW LEDGER</button>
                                                </div>

                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <?php if ($is_searched): ?>
                            <div class="col-md-12">
                                <div class="card shadow-sm border-0" style="border-radius: 10px;">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                                            <h4 class="mb-0 fw-bold text-dark"><i class="mdi mdi-format-list-bulleted me-2"></i> Deposit Ledger Results</h4>
                                            
                                            <?php if (count($records) > 0): ?>
                                                <form action="print_cheque_deposit.php" method="post" target="_blank" class="m-0">
                                                    <input type="hidden" name="print_receiver" value="<?= htmlspecialchars($filter_receiver) ?>">
                                                    <input type="hidden" name="print_from_date" value="<?= htmlspecialchars($from_date) ?>">
                                                    <input type="hidden" name="print_to_date" value="<?= htmlspecialchars($to_date) ?>">
                                                    <button type="submit" class="btn btn-custom-print shadow-sm px-4"><i class="mdi mdi-printer me-1"></i> Print Ledger</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered text-center align-middle" id="depositTable" style="width:100%">
                                                <thead class="table-custom-header align-middle">
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Passbook No.</th>
                                                        <th>Customer Name</th>
                                                        <th>Plot No.</th>
                                                        <th>Receiver Name</th>
                                                        <th>Cheque Number</th>
                                                        <th>Bank Name</th>
                                                        <th>Cheque Date</th>
                                                        <th>Received Date</th>
                                                        <th class="bg-success text-white">Amount (₹)</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (count($records) > 0): ?>
                                                        <?php 
                                                        $sn = 1; 
                                                        $total_amount = 0;
                                                        foreach ($records as $row): 
                                                            $total_amount += (float)$row['amount'];
                                                        ?>
                                                            <tr>
                                                                <td><?= $sn++ ?></td>
                                                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['passbook_no'] ?? '-') ?></td>
                                                                <td class="text-start fw-bold"><?= htmlspecialchars($row['customer_name'] ?? '-') ?></td>
                                                                <td><?= htmlspecialchars($row['plot_no'] ?? '-') ?></td>
                                                                <td><?= htmlspecialchars($row['receiver_name'] ?? '-') ?></td>
                                                                <td class="fw-bold"><?= htmlspecialchars($row['cheque_number'] ?? '-') ?></td>
                                                                <td><?= htmlspecialchars($row['bank_name'] ?? '-') ?></td>
                                                                <td><?= !empty($row['cheque_date']) ? date('d-M-Y', strtotime($row['cheque_date'])) : '-' ?></td>
                                                                <td><span class="badge bg-light text-dark border"><?= date('d-M-Y', strtotime($row['cash_received_date'])) ?></span></td>
                                                                <td class="fw-bold text-success fs-6">₹ <?= number_format($row['amount'], 2) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td colspan="10" class="text-danger fw-bold py-4">No Cheque Deposit Records Found For Selected Criteria.</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                                <?php if (count($records) > 0): ?>
                                                <tfoot class="table-custom-footer">
                                                    <tr>
                                                        <th colspan="9" class="text-end fs-6">GRAND TOTAL :</th>
                                                        <th class="fs-6 text-success">₹ <?= number_format($total_amount, 2) ?></th>
                                                    </tr>
                                                </tfoot>
                                                <?php endif; ?>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                        </div>

                    </div>
                    <?php include 'employee-footer.php'; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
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
        $(document).ready(function() {
            // Initialize DataTable
            if ($('#depositTable').length) {
                $('#depositTable').DataTable({
                    pageLength: 50,
                    ordering: false,
                    searching: true,
                    lengthChange: true
                });
            }
        });
    </script>
</body>

</html>