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


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../vendor/autoload.php';

// =======================================================
// 🔥 AUTO MIGRATION: Table me naye columns automatically jodein
// =======================================================
$check_cols = $pdo->query("SHOW COLUMNS FROM `tbl_cash_details` LIKE 'passbook_no'")->fetch();
if (!$check_cols) {
    $pdo->exec("ALTER TABLE `tbl_cash_details` 
        ADD `passbook_no` VARCHAR(100) NULL AFTER `id`,
        ADD `utr_number` VARCHAR(100) NULL AFTER `payment_mode`,
        ADD `bank_transfer_type` VARCHAR(50) NULL AFTER `utr_number`,
        ADD `receivers_bank` VARCHAR(100) NULL AFTER `bank_transfer_type`,
        ADD `is_bounced` TINYINT(1) DEFAULT 0 AFTER `receivers_bank`");
}

// =======================================================
// 🔥 AJAX: Fetch Passbook Details (Auto Fill Logic)
// =======================================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_pb_data') {
    $pb = trim($_POST['pb_no']);

    $stmt = $pdo->prepare("
        SELECT rv.transaction_id, cd.customer_name 
        FROM receipt_vouchers rv
        JOIN customer_details cd ON rv.customer_id COLLATE utf8mb4_general_ci = cd.customer_id COLLATE utf8mb4_general_ci
        WHERE rv.passbook_no = ? LIMIT 1
    ");
    $stmt->execute([$pb]);
    $rv_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($rv_data) {
        $txn_id = $rv_data['transaction_id'];
        $cust_name = $rv_data['customer_name'];

        $stmt_plots = $pdo->prepare("SELECT GROUP_CONCAT(unit_number SEPARATOR ', ') FROM tbl_plots WHERE transaction_id = ?");
        $stmt_plots->execute([$txn_id]);
        $plot_nos = $stmt_plots->fetchColumn();

        $stmt_chq = $pdo->prepare("SELECT cheque_date FROM tbl_cash_details WHERE passbook_no = ? AND payment_mode = 'cheque' AND cheque_date IS NOT NULL ORDER BY id DESC LIMIT 1");
        $stmt_chq->execute([$pb]);
        $last_chq = $stmt_chq->fetchColumn();

        echo json_encode([
            'status' => 'success',
            'customer_name' => $cust_name,
            'plot_no' => $plot_nos,
            'last_cheque_date' => $last_chq
        ]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}

// Mail functions
function sendOTP($email, $otp)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'amitabhkmr989@gmail.com';
        $mail->Password = 'ronurtvturnjongr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('amitabhkmr989@gmail.com', 'Payment System');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'OTP for Payment Deletion';
        $mail->Body = "<h3>Payment Deletion OTP</h3><p>Your OTP for deleting payment record is: <strong>{$otp}</strong></p><p>This OTP will expire in 5 minutes.</p>";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function generateOTP()
{
    return sprintf('%06d', mt_rand(0, 999999));
}

$modal_trigger = '';

// =======================================================
// 🔥 SAVE / UPDATE FORM DATA
// =======================================================
if (isset($_POST['btnsubmit'])) {
    $id = $_POST['id'] ?? null;

    // Core Fields
    $passbook_no = $_POST['passbook_no'] ?? '';
    $plot_no = $_POST['plot_no'] ?? '';
    $customer_name = $_POST['customer_name'] ?? '';
    $receiver_name = $_POST['receiver_name'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $cash_received_date = $_POST['cash_received_date'] ?? '';
    $remark = $_POST['remark'] ?? '';
    $payment_mode = $_POST['payment_mode'] ?? 'cash';

    // Conditional Fields
    $bank_name = $_POST['bank_name'] ?? null;
    $cheque_no = $_POST['cheque_no'] ?? null;
    $cheque_date = (!empty($_POST['cheque_date'])) ? $_POST['cheque_date'] : null;
    $is_bounced = isset($_POST['is_bounced']) ? 1 : 0;

    $utr_number = $_POST['utr_number'] ?? null;
    $bank_transfer_type = $_POST['bank_transfer_type'] ?? null;
    $receivers_bank = $_POST['receivers_bank'] ?? null;

    $created_at = date('Y-m-d H:i:s');

    if (empty($passbook_no) || empty($customer_name) || empty($amount) || empty($cash_received_date)) {
        echo "<script>alert('Please fill all mandatory fields.');</script>";
    } else {
        if ($id) {
            $sql = "UPDATE tbl_cash_details SET 
                    passbook_no=?, plot_no=?, customer_name=?, receiver_name=?, amount=?, cash_received_date=?, remark=?, 
                    payment_mode=?, bank_name=?, cheque_number=?, cheque_date=?, is_bounced=?, utr_number=?, bank_transfer_type=?, receivers_bank=? 
                    WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $passbook_no,
                $plot_no,
                $customer_name,
                $receiver_name,
                $amount,
                $cash_received_date,
                $remark,
                $payment_mode,
                $bank_name,
                $cheque_no,
                $cheque_date,
                $is_bounced,
                $utr_number,
                $bank_transfer_type,
                $receivers_bank,
                $id
            ]);
        } else {
            $sql = "INSERT INTO tbl_cash_details 
                    (passbook_no, plot_no, customer_name, receiver_name, amount, cash_received_date, remark, 
                     payment_mode, bank_name, cheque_number, cheque_date, is_bounced, utr_number, bank_transfer_type, receivers_bank, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $passbook_no,
                $plot_no,
                $customer_name,
                $receiver_name,
                $amount,
                $cash_received_date,
                $remark,
                $payment_mode,
                $bank_name,
                $cheque_no,
                $cheque_date,
                $is_bounced,
                $utr_number,
                $bank_transfer_type,
                $receivers_bank,
                $created_at
            ]);
        }
        echo "<script>alert('Payment Details " . ($id ? "updated" : "added") . " successfully!'); window.location.href = 'cashreceived.php';</script>";
    }
}

// Deletion OTP Logic
if (isset($_POST['initiate_delete']) && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    $otp = generateOTP();
    $otp_expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    $update = $pdo->prepare("UPDATE tbl_cash_details SET otp = ?, otp_expires = ? WHERE id = ?");
    $update->execute([$otp, $otp_expires, $delete_id]);

    if (sendOTP('amitabhkmr989@gmail.com', $otp)) {
        $modal_trigger = "<script>document.addEventListener('DOMContentLoaded', function() { showOTPModal($delete_id); });</script>";
    } else {
        echo "<script>alert('Failed to send OTP.');</script>";
    }
}

if (isset($_POST['verify_otp']) && isset($_POST['delete_id']) && isset($_POST['otp'])) {
    $delete_id = $_POST['delete_id'];
    $submitted_otp = $_POST['otp'];

    $stmt = $pdo->prepare("SELECT otp, otp_expires FROM tbl_cash_details WHERE id = ?");
    $stmt->execute([$delete_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['otp'] === $submitted_otp && strtotime($row['otp_expires']) > time()) {
        $pdo->prepare("DELETE FROM tbl_cash_details WHERE id = ?")->execute([$delete_id]);
        echo "<script>alert('Payment record deleted successfully!'); window.location.href = 'cashreceived.php';</script>";
    } else {
        $modal_trigger = "<script>document.addEventListener('DOMContentLoaded', function() { alert('Invalid/Expired OTP.'); showOTPModal($delete_id); });</script>";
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
        .readonly-auto {
            background-color: #e9ecef !important;
            font-weight: bold;
            color: #495057;
            border: 1px solid #ced4da;
        }

        .dynamic-section {
            display: none;
            background: #f8fcfd;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #b8daff;
            margin-top: 15px;
        }

        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: #4b5563;
            margin-bottom: 5px;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #4b49ac 0%, #6e6cf1 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 10px 10px 0 0;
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
            border-color: #4b49ac;
            box-shadow: 0 0 0 0.2rem rgba(75, 73, 172, 0.25);
        }

        .btn-custom-primary {
            background-color: #4b49ac;
            color: white;
            border: none;
            font-weight: bold;
        }

        .btn-custom-primary:hover {
            background-color: #3f3e91;
            color: white;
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
                                        <h4 class="mb-0 fw-bold" id="formTitle"><i class="mdi mdi-cash-multiple me-2"></i> Manage Cash / Bank Payments</h4>
                                        <button class="btn btn-light fw-bold text-dark" onclick="resetForm()"><i class="mdi mdi-refresh me-1"></i> New Payment</button>
                                    </div>
                                    <div class="card-body p-4 bg-white">
                                        <form method="post" id="cashForm">
                                            <input type="hidden" name="id" id="id">

                                            <div class="row g-4">
                                                <div class="col-md-3">
                                                    <label class="form-label">Passbook No. <span class="text-danger">*</span></label>
                                                    <input type="text" name="passbook_no" id="passbook_no" class="form-control" placeholder="Enter Passbook & Press Tab" required>
                                                    <small class="fw-bold mt-1 d-block" style="font-size:11px;" id="pb_loading"></small>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Customer Name</label>
                                                    <input type="text" name="customer_name" id="customer_name" class="form-control readonly-auto" readonly required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Plot / Unit No.</label>
                                                    <input type="text" name="plot_no" id="plot_no" class="form-control readonly-auto" readonly required>
                                                </div>
                                                <div class="col-md-3">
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

       

        ORDER BY name ASC
    ");

    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>

                                                    <label class="form-label">Receiver Name (Agent/Staff) <span class="text-danger">*</span></label>
                                                    <!-- <input type="text" name="receiver_name" id="receiver_name" class="form-control" placeholder="Who collected the payment?" required> -->
                                                    <input 
        type="text" 
        name="receiver_name" 
        id="receiver_name" 
         value="<?= htmlspecialchars($editData['receiver_name'] ?? '') ?>"
        class="form-control" 
        list="designationList"
        placeholder="-- Select / Type  --"
        required
    >

    <datalist id="designationList">
        <?php foreach($employees as $row): ?>
            <option value="<?= htmlspecialchars($row['id']) ?>">
                <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endforeach; ?>
    </datalist>
                                                </div>
                                            </div>

                                            <div class="row g-4 mt-1">
                                                <div class="col-md-4">
                                                    <label class="form-label">Received Amount (₹) <span class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" name="amount" id="amount" class="form-control border-success fw-bold text-success fs-6" placeholder="0.00" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Date of Receipt <span class="text-danger">*</span></label>
                                                    <input type="date" name="cash_received_date" id="cash_received_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
                                                    <select name="payment_mode" id="paymentMode" class="form-select border-primary fw-bold text-primary" required>
                                                        <option value="cash">💵 Cash</option>
                                                        <option value="cheque">📄 Cheque</option>
                                                        <option value="bank_transfer">🏦 Bank Transfer (NEFT/UPI/RTGS)</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="row g-3 dynamic-section" id="receiversBankSec">
                                                <div class="col-md-4">
                                                    <label class="form-label text-primary">Credited To (Company's Bank) <span class="text-danger">*</span></label>
                                                 
                                                     <select name="receivers_bank" id="receivers_bank" class="form-control bank-transfer-field">
                                    <option >Select  Bank</option>
                                     <?php
    $customers = $pdo->query(
        "SELECT Distinct bank_name FROM tbl_bank_details where member_id='JV000001' ORDER BY id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach($customers as $row):  
    ?>
                                    <option value="<?= $row['bank_name'] ?>"><?= $row['bank_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                                </div>
                                            </div>

                                            <div class="row g-3 dynamic-section" id="chequeSec">
                                                <div class="col-md-3">
                                                    <label class="form-label">Customer's Bank Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="bank_name" id="bank_name" class="form-control req-chq" placeholder="e.g. ICICI Bank">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Cheque Number <span class="text-danger">*</span></label>
                                                    <input type="text" name="cheque_no" id="cheque_no" class="form-control req-chq" placeholder="6 digit cheque no">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Cheque Date <span class="text-danger">*</span></label>
                                                    <input type="date" name="cheque_date" id="cheque_date" class="form-control req-chq">
                                                    <input type="hidden" id="fetched_last_cheque_date">
                                                </div>
                                                <div class="col-md-3 d-flex align-items-center mt-4">
                                                    <div class="form-check form-switch fs-6">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="is_bounced" id="is_bounced" value="1">
                                                        <label class="form-check-label text-danger fw-bold ms-2" for="is_bounced">Bounced Cheque Recovery?</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row g-3 dynamic-section" id="transferSec">
                                                <div class="col-md-4">
                                                    <label class="form-label">Transfer Type <span class="text-danger">*</span></label>
                                                    <select name="bank_transfer_type" id="bank_transfer_type" class="form-select req-trf">
                                                        <option value="">Select Type</option>
                                                        <option value="NEFT">NEFT</option>
                                                        <option value="RTGS">RTGS</option>
                                                        <option value="IMPS">IMPS</option>
                                                        <option value="UPI">UPI (GPay/PhonePe/Paytm)</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label">UTR / Transaction Number <span class="text-danger">*</span></label>
                                                    <input type="text" name="utr_number" id="utr_number" class="form-control req-trf" placeholder="Enter valid UTR / Ref Number">
                                                </div>
                                            </div>

                                            <div class="row g-4 mt-1">
                                                <div class="col-md-12">
                                                    <label class="form-label">Additional Remarks</label>
                                                    <textarea name="remark" id="remark" class="form-control" rows="2" placeholder="Any extra notes or details about the payment..."></textarea>
                                                </div>
                                            </div>

                                            <div class="row mt-4 pt-2 border-top">
                                                <div class="col-md-12 text-end">
                                                    <button type="submit" name="btnsubmit" class="btn btn-custom-primary btn-lg px-5 shadow-sm"><i class="mdi mdi-content-save"></i> SAVE PAYMENT</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="card shadow-sm border-0" style="border-radius: 10px;">
                                    <div class="card-body p-4">
                                        <h4 class="mb-4 fw-bold text-dark border-bottom pb-3"><i class="mdi mdi-history"></i> Recent Payment Records</h4>
                                       <div class="table-responsive">
                                            <!-- Print Button yahan se hata diya gaya hai -->

<div class="text-end mb-3">
    <!-- Naya Print Button jo sidha naye tab me print_cash.php kholega -->
    <a href="print_cash.php" target="_blank" class="btn btn-dark fw-bold">
        <i class="mdi mdi-printer"></i> Print All Data
    </a>
</div>

<table class="table table-striped table-bordered text-center align-middle" id="paymentTable" style="width:100%">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>Action</th>
            <th>PB No.</th>
            <th>Customer & Plot</th>
            <th>Amount</th>
            <th>Mode</th>
            <th>Bank/UTR Details</th>
            <th>Date</th>
            <th>Receiver</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // LEFT JOIN logic
       $query = "SELECT c.*, a.full_name, t.m_name 
          FROM tbl_cash_details c 
          LEFT JOIN adm_regist a ON c.receiver_name COLLATE utf8mb4_general_ci = a.member_id COLLATE utf8mb4_general_ci
          LEFT JOIN tbl_regist t ON c.receiver_name COLLATE utf8mb4_general_ci = t.mem_sid COLLATE utf8mb4_general_ci
          ORDER BY c.id DESC LIMIT 500";

        $stmt = $pdo->query($query);
        $sn = 1;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

            $actual_receiver_name = !empty($row['full_name']) ? $row['full_name'] : (!empty($row['m_name']) ? $row['m_name'] : $row['receiver_name']);

            $details = "-";
            if ($row['payment_mode'] == 'cheque') {
                $bounced = $row['is_bounced'] ? "<span class='badge bg-danger ms-1'>Bounced Rec.</span>" : "";
                $details = "Chq: <b>" . htmlspecialchars($row['cheque_number'] ?? '') . "</b> <br><small class='text-muted'>Bank: " . htmlspecialchars($row['bank_name'] ?? '') . " | Dt: " . htmlspecialchars($row['cheque_date'] ?? '') . "</small> " . $bounced;
            } elseif ($row['payment_mode'] == 'bank_transfer') {
                $details = "<span class='badge bg-info text-dark mb-1'>" . htmlspecialchars($row['bank_transfer_type'] ?? '') . "</span><br><small class='fw-bold'>UTR: " . htmlspecialchars($row['utr_number'] ?? '') . "</small>";
            }

            $rx_bank = !empty($row['receivers_bank']) ? "<br><span class='badge bg-secondary mt-1'>To: " . htmlspecialchars($row['receivers_bank']) . "</span>" : "";
            $fmt_date = !empty($row['cash_received_date']) ? date('d-M-Y', strtotime($row['cash_received_date'])) : '-';

            echo "<tr>";
            echo "<td>{$sn}</td>";
            
            // 🔥 YAHAN NAYA PRINT BUTTON ADD KIYA GAYA HAI ACTION COLUMN ME 🔥
            echo "<td>
                    <div class='d-flex gap-1'>
                        <a href='print_cash.php?id=" . $row['id'] . "' target='_blank' class='btn btn-sm btn-outline-info'><i class='mdi mdi-printer'></i> Print</a>
                        <button class='btn btn-sm btn-outline-primary' onclick='editData(" . json_encode($row) . ")'><i class='mdi mdi-pencil'></i> Edit</button>
                        <form method='post' style='margin:0;'>
                            <input type='hidden' name='delete_id' value='" . $row['id'] . "'>
                            <button type='submit' name='initiate_delete' class='btn btn-sm btn-outline-danger'><i class='mdi mdi-delete'></i> Del</button>
                        </form>
                    </div>
                  </td>";
                  
            echo "<td class='fw-bold text-primary'>" . htmlspecialchars($row['passbook_no'] ?? '') . "</td>";
            echo "<td class='text-start'><b>" . htmlspecialchars($row['customer_name'] ?? '') . "</b><br><small class='text-muted'>Plot: " . htmlspecialchars($row['plot_no'] ?? '') . "</small></td>";
            echo "<td class='fw-bold text-success fs-6'>₹" . htmlspecialchars($row['amount'] ?? '') . "</td>";
            echo "<td><span class='text-uppercase fw-bold text-dark'>" . htmlspecialchars($row['payment_mode'] ?? '') . "</span>" . $rx_bank . "</td>";
            echo "<td class='text-start'>{$details}</td>";
            echo "<td><span class='badge bg-light text-dark border'>{$fmt_date}</span></td>";
            echo "<td class='fw-bold text-dark'>" . htmlspecialchars($actual_receiver_name ?? '') . "</td>";
            echo "</tr>";
            $sn++;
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
                    <?php include 'employee-footer.php.php'; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="otpModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="mdi mdi-shield-lock"></i> Authentication Required</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="post">
                        <input type="hidden" name="delete_id" id="otp_delete_id">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Enter OTP sent to Admin Email</label>
                            <input type="text" class="form-control form-control-lg text-center fw-bold text-danger" style="letter-spacing: 5px;" name="otp" required>
                        </div>
                        <button type="submit" name="verify_otp" class="btn btn-danger btn-lg w-100 fw-bold">Verify & Delete</button>
                    </form>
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
    >

     <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script>
   
       $(document).ready(function() {
            // DataTables ko normal mode me initialize karein
            $('#paymentTable').DataTable({
                pageLength: 50,
                ordering: false
            });

            // 1. AJAX Passbook Fetch Logic
            $('#passbook_no').on('blur', function() {
                let pb = $(this).val();
                if (pb !== '') {
                    $('#pb_loading').text('Fetching data...').removeClass('text-danger text-success').addClass('text-primary');
                    $.post('', {
                        action: 'fetch_pb_data',
                        pb_no: pb
                    }, function(res) {
                        try {
                            let json = JSON.parse(res);
                            if (json.status === 'success') {
                                $('#customer_name').val(json.customer_name);
                                $('#plot_no').val(json.plot_no);
                                $('#fetched_last_cheque_date').val(json.last_cheque_date);
                                $('#pb_loading').text('✔ Data Auto-filled successfully.').removeClass('text-primary text-danger').addClass('text-success');
                            } else {
                                $('#customer_name').val('');
                                $('#plot_no').val('');
                                $('#fetched_last_cheque_date').val('');
                                $('#pb_loading').text('❌ Invalid Passbook No.').removeClass('text-primary text-success').addClass('text-danger');
                            }
                        } catch (e) {
                            $('#pb_loading').text('❌ System Error.').addClass('text-danger');
                        }
                    });
                }
            });

            // 2. Dynamic Field Toggle Logic
            function toggleFields() {
                let mode = $('#paymentMode').val();
                $('.dynamic-section').slideUp(200);
                $('.req-chq, .req-trf, .r-bank').prop('required', false);

                if (mode === 'cheque') {
                    $('#chequeSec').slideDown(200);
                    $('#receiversBankSec').slideDown(200);
                    $('.req-chq').prop('required', true);
                    $('#receivers_bank').prop('required', true);
                } else if (mode === 'bank_transfer') {
                    $('#transferSec').slideDown(200);
                    $('#receiversBankSec').slideDown(200);
                    $('.req-trf').prop('required', true);
                    $('#receivers_bank').prop('required', true);
                }
            }

            $('#paymentMode').on('change', toggleFields);

            // 3. Auto-fill bounced cheque date
            $('#is_bounced').on('change', function() {
                if ($(this).is(':checked')) {
                    let lastDt = $('#fetched_last_cheque_date').val();
                    if (lastDt) {
                        $('#cheque_date').val(lastDt);
                        $('#pb_loading').text('✔ Old Cheque Date Restored').css('color', '#fd7e14');
                    }
                } else {
                    $('#cheque_date').val('');
                }
            });

            // Run once on load
            toggleFields();
        });

        // 4. Edit Function
        function editData(data) {
            $('#formTitle').html('<i class="mdi mdi-pencil me-2"></i> Edit Payment Details');
            $('#id').val(data.id);
            $('#passbook_no').val(data.passbook_no);
            $('#plot_no').val(data.plot_no);
            $('#customer_name').val(data.customer_name);
            $('#receiver_name').val(data.receiver_name);
            $('#amount').val(data.amount);
            $('#cash_received_date').val(data.cash_received_date);
            $('#remark').val(data.remark);

            $('#paymentMode').val(data.payment_mode).trigger('change');

            if (data.payment_mode === 'cheque') {
                $('#bank_name').val(data.bank_name);
                $('#cheque_no').val(data.cheque_number);
                $('#cheque_date').val(data.cheque_date);
                if (data.is_bounced == 1) {
                    $('#is_bounced').prop('checked', true);
                }
            } else if (data.payment_mode === 'bank_transfer') {
                $('#bank_transfer_type').val(data.bank_transfer_type);
                $('#utr_number').val(data.utr_number);
            }

            // 🔥 FIXED: Radio ki jagah ab Select dropdown ki value set ho rahi hai
            $('#receivers_bank').val(data.receivers_bank);

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // 5. Reset Form
        function resetForm() {
            $('#cashForm')[0].reset();
            $('#id').val('');
            $('#formTitle').html('<i class="mdi mdi-cash-multiple me-2"></i> Manage Cash / Bank Payments');
            $('#paymentMode').val('cash').trigger('change');
            $('#pb_loading').text('');
        }

        // 6. OTP Modal
        function showOTPModal(deleteId) {
            $('#otp_delete_id').val(deleteId);
            let otpModal = new bootstrap.Modal(document.getElementById('otpModal'));
            otpModal.show();
        }
    </script>

    <?= $modal_trigger ?>
</body>

</html>