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


/* ===================================
   AJAX: FETCH PASSBOOKS FOR CUSTOMER
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_passbooks') {
    $customer_id = trim($_POST['customer_id']);
    try {
        // Sirf wahi passbooks layega jo empty ya null nahi hain
        $stmt = $pdo->prepare("
            SELECT DISTINCT passbook_no 
            FROM receipt_vouchers 
            WHERE customer_id = ? AND passbook_no IS NOT NULL AND passbook_no != ''
            ORDER BY passbook_no ASC
        ");
        $stmt->execute([$customer_id]);
        $passbooks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'success', 'data' => $passbooks]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
    exit;
}

// Fetch all customers for the first dropdown
$customers = $pdo->query("SELECT customer_id, customer_name FROM customer_details ORDER BY customer_name ASC")->fetchAll(PDO::FETCH_ASSOC);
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
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .filter-card { border-radius: 12px; border-top: 4px solid #0d6efd; }
        
        /* Select2 Customization to match Bootstrap 5 */
        .select2-container .select2-selection--single {
            height: 45px !important;
            border: 1px solid #ced4da !important;
            border-radius: 8px !important;
            display: flex;
            align-items: center;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 43px !important;
        }
        .form-control {
            height: 45px;
            border-radius: 8px;
        }
        .btn-view {
            height: 45px;
            border-radius: 8px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
    </style>
</head>


<body class="hold-transition skin-blue sidebar-mini">


    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="page-body-wrapper">
            <?php include "employeesidepanelheader.php"; ?>
        
            <div class="main-panel col-12">
                <div class="content-wrapper p-4">
                    
                    <div class="col-md-10 mx-auto">
                        <div class="card shadow-sm p-4 filter-card bg-white">
                            <div class="text-center mb-4">
                                <h3 class="fw-bold text-primary mb-1"><i class="mdi mdi-file-document-box"></i> Customer Ledger Report</h3>
                                <p class="text-muted small">Select a customer to view their complete passbook and transaction history.</p>
                            </div>

                            <form action="print_customer_report.php" method="GET" target="_blank">
                                <div class="row g-3 align-items-end">
                                    
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small text-dark mb-1">Customer Name</label>
                                        <select name="customer_id" id="customer_select" class="form-control w-100">
                                            <option value="">-- All Customers --</option>
                                            <?php foreach ($customers as $c): ?>
                                                <option value="<?= htmlspecialchars($c['customer_id']) ?>">
                                                    <?= htmlspecialchars($c['customer_name']) ?> - <?= htmlspecialchars($c['customer_id']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-bold small text-dark mb-1">Select Passbook</label>
                                        <select name="passbook_no" id="passbook_select" class="form-control w-100">
                                            <option value="">-- All Passbooks --</option>
                                        </select>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label fw-bold small text-dark mb-1">Date From</label>
                                        <input type="date" name="date_from" class="form-control">
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label fw-bold small text-dark mb-1">Date To</label>
                                        <input type="date" name="date_to" class="form-control">
                                    </div>

                                    <div class="col-md-1">
                                        <button type="submit" class="btn btn-primary w-100 btn-view shadow-sm" title="View Ledger">
                                            <i class="mdi mdi-eye fs-5"></i>
                                        </button>
                                    </div>

                                </div>
                            </form>
                        </div>
                    </div>

                </div>
                <?php include 'employee-footer.php'; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            
            // Initialize Select2 for nice search functionality
            $('#customer_select').select2({
                theme: 'bootstrap',
                placeholder: "-- Select Customer --",
                allowClear: true
            });

            $('#passbook_select').select2({
                theme: 'bootstrap',
                placeholder: "-- All Passbooks --",
                allowClear: true
            });

            // AJAX trigger when Customer changes
            $('#customer_select').on('change', function() {
                let custId = $(this).val();
                let passbookSelect = $('#passbook_select');
                
                // Clear old options and show loading text
                passbookSelect.empty().append('<option value="">-- All Passbooks --</option>');
                
                if (custId !== '') {
                    // Fetch passbooks for selected customer
                    $.post('', { action: 'fetch_passbooks', customer_id: custId }, function(response) {
                        try {
                            let res = JSON.parse(response);
                            if (res.status === 'success' && res.data.length > 0) {
                                // Add options to the dropdown
                                res.data.forEach(function(pb) {
                                    passbookSelect.append(`<option value="${pb.passbook_no}">${pb.passbook_no}</option>`);
                                });
                            }
                        } catch (e) {
                            console.error("Invalid JSON response", response);
                        }
                        passbookSelect.trigger('change'); // Refresh Select2 UI
                    });
                } else {
                    passbookSelect.trigger('change');
                }
            });

        });
    </script>
</body>
</html>