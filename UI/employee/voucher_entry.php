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


if (isset($_POST['view_report'])) {

// echo "<pre>";

// print_r($_POST);

// echo "</pre>";
// exit();
   // 1. Data Capture aur URL Encoding
    $passbook_no = urlencode(trim($_POST['passbook_no'] ?? ''));
    $dv_no       = urlencode(trim($_POST['dv_no'] ?? ''));
    $mem_id      = urlencode(trim($_POST['mem_id'] ?? ''));
    $from        = urlencode(trim($_POST['dv_from'] ?? ''));
    $to          = urlencode(trim($_POST['dv_to'] ?? ''));

    // 2. Ledger Code pakdo jo select box se aaya hai (e.g., 'JV/013/26')
    $ledger_code = trim($_POST['voucher_type'] ?? ''); 

    // 🔥 FIX: URL me bhejne ke liye ledger code ko encode karna zaroori hai (Taaki '/' slash crash na kare)
    $encoded_ledger = urlencode($ledger_code);

    // 3. Base URL Params (Ab URL me encoded ledger code jayega)
    $params = "pb=$passbook_no&dv=$dv_no&type=$encoded_ledger&mem_id=$mem_id&from=$from&to=$to";

    // 4. Switch case for Redirection (Ab ye Ledger Code ko check karega)
    switch ($ledger_code) {
        
        // 👉 Rewards / Cashback / Cashprize ke Ledger Codes yahan daalein
        case 'JV/013/26':
        case 'JV/011/26':
            header("Location: print_rewards.php?$params");
            exit;
            
        // 👉 Site Visit ke Ledger Codes yahan daalein
        case 'JV/126/26':
            header("Location: print_sitevisit.php?$params");
            exit;

            case 'JV/127/26':
            header("Location: print_sitevisit.php?$params");
            exit;
            
        // Agar DB se koi aur code aa gaya jo map nahi hai
        default:
            $safe_code = htmlspecialchars($ledger_code);
            echo "<script>alert('Invalid or Unmapped Ledger Code: $safe_code'); window.history.back();</script>";
            exit;
    }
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

</head>

<body class="hold-transition skin-blue sidebar-mini">


    <div class="wrapper">
        <div class="container-scroller">
            
            <!-- partial -->
            <div class="page-body-wrapper">


                <?php include 'employeesidepanelheader.php'; ?>


<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow-sm p-4">
                <h4 class="text-primary mb-4 border-bottom pb-2">
                    <i class="mdi mdi-file-find"></i> Voucher Search Interface
                </h4>
                
                <form action="" method="POST">
                    <div class="row g-3">

                     <?php
// Database connection assumed $pdo already created

try {

   $stmt = $pdo->prepare("
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM adm_regist

        UNION ALL

        SELECT 
            mem_sid COLLATE utf8mb4_general_ci AS id,
            m_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_regist

        UNION ALL

        SELECT
            customer_id COLLATE utf8mb4_general_ci AS id,
            customer_name COLLATE utf8mb4_general_ci AS name
        FROM customer_details

        UNION ALL

        SELECT
            agent_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM agent_regist

        UNION ALL

        SELECT
            vendor_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM vendor_regist

        UNION ALL

        SELECT
            land_owner_id COLLATE utf8mb4_general_ci AS id,
            land_owner_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_landowner

        ORDER BY name ASC
    ");

    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>

<div class="col-12 col-md-4">
    <label><b>Member ID</b></label>

    <input 
        type="text" 
        name="mem_id" 
        id="paid_to_input" 
        
        class="form-control" 
        list="designationList"
        placeholder="-- Select / Type  --"
       
    >

    <datalist id="designationList">
        <?php foreach($employees as $row): ?>
            <option value="<?= htmlspecialchars($row['id']) ?>">
                <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endforeach; ?>
    </datalist>
</div>



                        <div class="col-md-4">
                            <label for="passbook_no" class="form-label">Passbook Number</label>
                            <input type="text" name="passbook_no" id="passbook_no" class="form-control" placeholder="Enter PB No." >
                        </div>

                        <div class="col-md-4">
                            <label for="dv_no" class="form-label">Debit Voucher Number</label>
                            <input type="text" name="dv_no" id="dv_no" class="form-control" placeholder="Enter DV No.">
                        </div>

                        <div class="col-md-4">
                            <label for="dv_from" class="form-label">Date From</label>
                            <input type="date" name="dv_from" id="dv_from" class="form-control" p>
                        </div>

                        <div class="col-md-4">
                            <label for="dv_to" class="form-label">Date To</label>
                            <input type="date" name="dv_to" id="dv_to" class="form-control" >
                        </div>
<?php
// ... (Aapka connectdb.php aur session check wala code yahan hoga) ...

// 1. Un 3 ledger codes ko ek array me rakhein
$target_ledgers = ['JV/013/26', 'JV/011/26', 'JV/127/26', 'JV/126/26'];

// 2. PDO prepare statement ke liye placeholders (?, ?, ?) banayein
$placeholders = implode(',', array_fill(0, count($target_ledgers), '?'));

// 3. Query chalayein
$stmt_ledgers = $pdo->prepare("SELECT ledger_code, ledger_name FROM tbl_ledger WHERE ledger_code IN ($placeholders)");
$stmt_ledgers->execute($target_ledgers);
$voucher_options = $stmt_ledgers->fetchAll(PDO::FETCH_ASSOC);

?>
                       <div class="col-md-4">
    <label for="voucher_type" class="form-label">Voucher Type</label>
    <select name="voucher_type" id="voucher_type" class="form-select" required>
        <option value="" selected disabled>-- Select Option --</option>
        
        <?php if (!empty($voucher_options)): ?>
            <?php foreach ($voucher_options as $opt): ?>
                <option value="<?= htmlspecialchars($opt['ledger_code']) ?>">
                    <?= htmlspecialchars($opt['ledger_name']) ?>
                </option>
            <?php endforeach; ?>
        <?php else: ?>
            <option value="" disabled>No Vouchers Found in DB</option>
        <?php endif; ?>
        
    </select>
</div>

                        <div class="col-12 text-end mt-3">
                            <button type="submit" name="view_report" class="btn btn-primary btn-view rounded-pill shadow-sm">
                                <i class="mdi mdi-eye"></i> VIEW REPORT
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <?php if (isset($_POST['view_report'])): ?>
            <div class="mt-4 alert alert-info text-center shadow-sm">
                Result displaying for <b><?= htmlspecialchars($voucher_type) ?></b> 
                against Passbook: <b><?= htmlspecialchars($passbook_no) ?></b>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

  </div>
                    <?php include 'employee-footer.php'; ?>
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



</body>
</html>