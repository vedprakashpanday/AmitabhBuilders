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


if (isset($_SESSION['success'])) {
    echo "<script>alert('" . $_SESSION['success'] . "');</script>";
    unset($_SESSION['success']);
}

$js_alert = '';

if (isset($_POST['btnsubmit'])) {

    $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
    $nominee_dob = !empty($_POST['nominee_dob']) ? $_POST['nominee_dob'] : null;
    $booking_date = !empty($_POST['booking_date']) ? $_POST['booking_date'] : null;

    try {

        // ================= TRANSACTION START =================
        $pdo->beginTransaction();

        // Generate Unique Customer ID
        do {

            $customer_id = "CUST" . str_pad(rand(0, 99999), 5, "0", STR_PAD_LEFT);

            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM customer_details WHERE customer_id = ?");
            $checkStmt->execute([$customer_id]);

            $exists = $checkStmt->fetchColumn();

        } while ($exists > 0);

        // Generate Password
        $password = str_pad(rand(0, 999999), 6, "0", STR_PAD_LEFT);

        /* ================= BANK INSERT ================= */

if(!empty($_POST['ach_name']) && !empty($_POST['ba_number']) && !empty($_POST['b_name']) && !empty($_POST['br_name']) && !empty($_POST['ifsc'])){
        $bankStmt = $pdo->prepare("INSERT INTO tbl_bank_details 
(member_id, account_name, account_no, bank_name, branch, ifsc_code, created_at, account_type)
VALUES (:id, :acc_name, :acc_no, :b_name, :br, :ifsc, NOW(), :account_type)");

        $bankStmt->execute([
            ':id' => $m_id,
            ':acc_name' => $_POST['ach_name'] ?? null,
            ':acc_no' => $_POST['ba_number'] ?? null,
            ':b_name' => $_POST['b_name'] ?? null,
            ':br' => $_POST['br_name'] ?? null,
            ':ifsc' => $_POST['ifsc'] ?? null,
            ':account_type' => $_POST['accountType'] ?? null
        ]);

}

        /* ================= FILE UPLOAD FUNCTIONS ================= */

        function uploadPdf($field, $dir = '/UI/admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0 || empty($_FILES[$field]['name'])) {
                return null;
            }

            if ($_FILES[$field]['type'] !== 'application/pdf') {
                throw new Exception("Only PDF allowed: $field");
            }

            if ($_FILES[$field]['size'] > (5 * 1024 * 1024)) {
                throw new Exception("Max 5MB allowed: $field");
            }

            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            $name = uniqid($field . '_') . '.pdf';
            move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name);

            return $dir . $name;
        }

        function uploadPhoto($field, $dir = '/UI/admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0) {
                return null;
            }

            $allowedMime = ['image/jpeg','image/png','image/webp'];
            $allowedExt  = ['jpg','jpeg','png','webp'];

            $tmp  = $_FILES[$field]['tmp_name'];
            $size = $_FILES[$field]['size'];
            $ext  = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));

            if (!in_array(mime_content_type($tmp), $allowedMime)) {
                throw new Exception("Only image files allowed");
            }

            if (!in_array($ext, $allowedExt)) {
                throw new Exception("Invalid image extension");
            }

            if ($size > (5 * 1024 * 1024)) {
                throw new Exception("Image size max 5MB allowed");
            }

            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            $name = uniqid($field . '_') . '.' . $ext;
            move_uploaded_file($tmp, $dir . $name);

            return $dir . $name;
        }

        /* ================= FILES ================= */

        $aadharcard = uploadPdf('aadharcard');
        $pancard = uploadPdf('pancard');
        $bank_passbook_pdf = uploadPdf('bankpassbook');
        $drivinglicense = uploadPdf('drivinglicense');
        $passport = uploadPdf('passport');
        $tenthmarksheet = uploadPdf('tenthmarksheet');
        $twelvethmarksheet = uploadPdf('twelvethmarksheet');
        $graduationcertificate = uploadPdf('graduationcertificate');
        $pgcertificate = uploadPdf('pgcertificate');
        $otherdoc = uploadPdf('otherdoc');
        $passport_photo = uploadPhoto('passport_photo');

        $nom_aadharcard = uploadPdf('nom_aadharcard');
        $nom_pancard = uploadPdf('nom_pancard');
        $nom_bank_passbook_pdf = uploadPdf('nom_bankpassbook');
        $nom_drivinglicense = uploadPdf('nom_drivinglicense');
        $nom_passport = uploadPdf('nom_passport');
        $nom_tenthmarksheet = uploadPdf('nom_tenthmarksheet');
        $nom_twelvethmarksheet = uploadPdf('nom_twelvethmarksheet');
        $nom_graduationcertificate = uploadPdf('nom_graduationcertificate');
        $nom_pgcertificate = uploadPdf('nom_pgcertificate');
        $nom_otherdoc = uploadPdf('nom_otherdoc');
        $nom_passport_photo = uploadPhoto('nom_passport_photo');

        /* ================= CUSTOMER INSERT ================= */

        $customerSql = "INSERT INTO customer_details (
            customer_id, password, customer_name, so_do_wo, dob, mothers_name, occupation, gender, marital_status,
            nationality, customer_mobile, alternate_mobile, customer_email, aadhar_number, pan_number,
            native_place, address, city_town_village, pincode, state, district,
            nominee_name, nominee_so_do_wo, nominee_dob, nominee_mobile, nominee_alternate_mobile,
            nominee_email, nominee_aadhar, nominee_pan, nominee_address, nominee_pincode,
            nominee_relation, nominee_district, booking_date,
            aadharcard, pancard, bank_passbook_pdf, drivinglicense, passport, passport_photo,
            tenthmarksheet, twelvethmarksheet, graduationcertificate, pgcertificate, otherdoc,
            nom_aadharcard, nom_pancard, nom_bankpassbook, nom_drivinglicense,
            nom_passport, nom_passport_photo, nom_tenthmarksheet,
            nom_twelvethmarksheet, nom_graduationcertificate, nom_pgcertificate, nom_otherdoc
        ) VALUES (
            :customer_id, :password, :customer_name, :so_do_wo, :dob, :mothers_name, :occupation, :gender, :marital_status,
            :nationality, :customer_mobile, :alternate_mobile, :customer_email, :aadhar_number, :pan_number,
            :native_place, :address, :city_town_village, :pincode, :state, :district,
            :nominee_name, :nominee_so_do_wo, :nominee_dob, :nominee_mobile, :nominee_alternate_mobile,
            :nominee_email, :nominee_aadhar, :nominee_pan, :nominee_address, :nominee_pincode,
            :nominee_relation, :nominee_district, :booking_date,
            :aadharcard, :pancard, :bank_passbook_pdf, :drivinglicense, :passport, :passport_photo,
            :tenthmarksheet, :twelvethmarksheet, :graduationcertificate, :pgcertificate, :otherdoc,
            :nom_aadharcard, :nom_pancard, :nom_bankpassbook, :nom_drivinglicense,
            :nom_passport, :nom_passport_photo, :nom_tenthmarksheet,
            :nom_twelvethmarksheet, :nom_graduationcertificate, :nom_pgcertificate, :nom_otherdoc
        )";

        $customerStmt = $pdo->prepare($customerSql);

        $customerStmt->execute([
            ':customer_id' => $customer_id,
            ':password' => $password,
            ':customer_name' => $_POST['customer_name'] ?? '',
            ':so_do_wo' => $_POST['so_do_wo'] ?? '',
            ':dob' => $dob,
            ':mothers_name' => $_POST['mothers_name'] ?? '',
            ':occupation' => $_POST['occupation'] ?? '',
            ':gender' => $_POST['gender'] ?? '',
            ':marital_status' => $_POST['marital_status'] ?? '',
            ':nationality' => $_POST['nationality'] ?? 'Indian',
            ':customer_mobile' => $_POST['customer_mobile'] ?? '',
            ':alternate_mobile' => $_POST['alternate_mobile'] ?? '',
            ':customer_email' => $_POST['customer_email'] ?? '',
            ':aadhar_number' => $_POST['aadhar_number'] ?? '',
            ':pan_number' => $_POST['pan_number'] ?? '',
            ':native_place' => $_POST['native_place'] ?? '',
            ':address' => $_POST['address'] ?? '',
            ':city_town_village' => $_POST['city_town_village'] ?? '',
            ':pincode' => $_POST['pincode'] ?? '',
            ':state' => $_POST['state'] ?? '',
            ':district' => $_POST['district'] ?? '',
            ':nominee_name' => $_POST['nominee_name'] ?? '',
            ':nominee_so_do_wo' => $_POST['nominee_so_do_wo'] ?? '',
            ':nominee_dob' => $nominee_dob,
            ':nominee_mobile' => $_POST['nominee_mobile'] ?? '',
            ':nominee_alternate_mobile' => $_POST['nominee_alternate_mobile'] ?? '',
            ':nominee_email' => $_POST['nominee_email'] ?? '',
            ':nominee_aadhar' => $_POST['nominee_aadhar'] ?? '',
            ':nominee_pan' => $_POST['nominee_pan'] ?? '',
            ':nominee_address' => $_POST['nominee_address'] ?? '',
            ':nominee_pincode' => $_POST['nominee_pincode'] ?? '',
            ':nominee_relation' => $_POST['nominee_relation'] ?? '',
            ':nominee_district' => $_POST['nominee_district'] ?? '',
            ':booking_date' => $booking_date,
            ':aadharcard' => $aadharcard,
            ':pancard' => $pancard,
            ':bank_passbook_pdf' => $bank_passbook_pdf,
            ':drivinglicense' => $drivinglicense,
            ':passport' => $passport,
            ':passport_photo' => $passport_photo,
            ':tenthmarksheet' => $tenthmarksheet,
            ':twelvethmarksheet' => $twelvethmarksheet,
            ':graduationcertificate' => $graduationcertificate,
            ':pgcertificate' => $pgcertificate,
            ':otherdoc' => $otherdoc,
            ':nom_aadharcard' => $nom_aadharcard,
            ':nom_pancard' => $nom_pancard,
            ':nom_bankpassbook' => $nom_bank_passbook_pdf,
            ':nom_drivinglicense' => $nom_drivinglicense,
            ':nom_passport' => $nom_passport,
            ':nom_passport_photo' => $nom_passport_photo,
            ':nom_tenthmarksheet' => $nom_tenthmarksheet,
            ':nom_twelvethmarksheet' => $nom_twelvethmarksheet,
            ':nom_graduationcertificate' => $nom_graduationcertificate,
            ':nom_pgcertificate' => $nom_pgcertificate,
            ':nom_otherdoc' => $nom_otherdoc
        ]);

        // ================= COMMIT =================
        $pdo->commit();

        $_SESSION['success'] = "Customer registered successfully! ID: $customer_id Password: $password";
header("Location: " . $_SERVER['PHP_SELF']);
exit;

    } catch (Exception $e) {

        // ================= ROLLBACK =================
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>


<html xmlns="http://www.w3.org/1999/xhtml">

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



</head>

<body class="hold-transition skin-blue sidebar-mini">

    <div class="wrapper">
        <div class="container-scroller">

            <!-- partial -->
            <div class="page-body-wrapper">
                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <style>
                        .col-md-4 {
                            padding: 1rem;
                        }

                        .form-control {
                            margin-top: 7px;
                        }
                    </style>
                    <div class="content-wrapper">
                        <div class="">
                            <div class="">
                                <div class="" style="padding-bottom: 50px;">
                                    <div class="">
                                        <div style="background: #fff; padding: 20px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                            <h3><u>Customer Details:-</u></h3>

                                            <?php
if(isset($_GET['customer_id']))
    {
$id=$_GET['customer_id'];
    

$stmt = $pdo->prepare("
                SELECT *
                FROM customer_details 
                Where customer_id = :id
                
            ");
                                                                $stmt->execute(['id'=>$id]);
                                                                $customers = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
                                            <form method="POST" action="" enctype="multipart/form-data">

                                                <!-- ==================== PERSONAL DETAILS ==================== -->
                                                <div class="form-section">
                                                    <legend>PERSONAL DETAILS</legend>

                                                    <div class="row g-3">

                                                        <!-- <div class="col-md-4">
                                                            <label><b>Pass Book No.</b></label>
                                                            <input name="pass_book_no" type="text" class="form-control" value="<?= $customers['pass_book_no'] ?>">
                                                        </div> -->

                                                        <div class="col-md-6">
                                                            <label><b>Name in Full</b></label>
                                                            <input name="customer_name" type="text" class="form-control" value="<?= $customers['customer_name']??'' ?>" required>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <label><b>Booking Date</b></label>
                                                            <input name="booking_date" type="date" class="form-control" value="<?= $customers['booking_date'] ?>" required>
                                                        </div>

                                                    </div>

                                                    <div class="row g-3 mt-2">
                                                        <div class="col-md-4">
                                                            <label><b>S/o, D/o, W/o</b></label>
                                                            <input name="so_do_wo" type="text" class="form-control" value="<?= $customers['so_do_wo'] ?>">
                                                        </div>
                                                       <div class="col-md-4">
                                                            <label><b>Mother's Name</b></label>
                                                            <input name="mothers_name" type="text" class="form-control" value="<?= $customers['mothers_name'] ?>">
                                                        </div>

                                                         <div class="col-md-4">
                                                            <label><b>Occupation</b></label>
                                                            <input name="occupation" type="text" class="form-control" value="<?= $customers['occupation'] ?>">
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2">                                                       
                                                       
                                                        <div class="col-md-4">
                                                            <label><b>Date of Birth</b></label>
                                                            <input name="dob" type="date" class="form-control" value="<?= $customers['dob'] ?>">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label><b>Gender</b></label>
                                                            <div class="d-flex">
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input mt-0 pt-0" type="radio" name="gender" value="Male" id="male" <?= ($customers['gender'] == 'Male') ? 'checked' : '' ?>>
                                                                    <label class="form-check-label" for="male">Male</label>
                                                                </div>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio" name="gender" value="Female" id="female" <?= ($customers['gender'] == 'Female') ? 'checked' : '' ?>>
                                                                    <label class="form-check-label" for="female">Female</label>
                                                                </div>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio" name="gender" value="Others" id="others" <?= ($customers['gender'] == 'Others') ? 'checked' : '' ?>>
                                                                    <label class="form-check-label" for="others">Others</label>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label><b>Marital Status</b></label>
                                                            <div class="d-flex">
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio" name="marital_status" value="Married" id="married" <?= ($customers['marital_status'] == 'Married') ? 'checked' : '' ?>>
                                                                    <label class="form-check-label" for="married">Married</label>
                                                                </div>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio" name="marital_status" value="Unmarried" id="unmarried" <?= ($customers['marital_status'] == 'Unmarried') ? 'checked' : '' ?>>
                                                                    <label class="form-check-label" for="unmarried">Unmarried</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2 align-items-center">                                                        
                                                        
                                                        <div class="col-md-4">
                                                            <label><b>Nationality</b></label>
                                                            <input name="nationality" type="text" class="form-control" value="Indian" readonly>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Alt. No.</b></label>
                                                            <input name="alternate_mobile" type="text" class="form-control" placeholder="Alternate Mobile" value="<?= $customers['alternate_mobile']  ?>">
                                                        </div>
                                                         <div class="col-md-4">
                                                            <label><b>Contact No.</b></label>
                                                            <div class="input-group">
                                                                <span class="input-group-text">+91</span>
                                                                <input name="customer_mobile" type="text" class="form-control" required maxlength="10" value="<?= $customers['customer_mobile']  ?>">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2">
                                                       
                                                        <div class="col-md-4">
                                                            <label><b>Email ID</b></label>
                                                            <input name="customer_email" type="email" class="form-control" value="<?= $customers['customer_email']  ?>">
                                                        </div>
                                                         <div class="col-md-4">
                                                            <label><b>Aadhar Card No.</b></label>
                                                            <input name="aadhar_number" type="text" class="form-control" placeholder="XXXX XXXX XXXX" maxlength="12" value="<?= $customers['aadhar_number']  ?>">
                                                            
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>PAN NO.</b></label>
                                                            <input name="pan_number" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" value="<?= $customers['pan_number']  ?>" >
                                                        </div>
                                                    </div>
                                                  

                                                    <div class="row g-3 mt-2">
                                                        <div class="col-md-4">
                                                            <label><b>Native Place</b></label>
                                                            <input name="native_place" type="text" class="form-control" value="<?= $customers['native_place']  ?>" >
                                                        </div>
                                                        <div class="col-md-8 mt-3">
                                                            <label><b>Communication Address</b></label>
                                                            <input name="address" type="text" class="form-control" value="<?= $customers['address']  ?>" >
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2">
                                                        <div class="col-md-4">
                                                            <label><b>City/Town/Village</b></label>
                                                            <input name="city_town_village" type="text" class="form-control" value="<?= $customers['city_town_village']  ?>" >
                                                        </div>
                                                        <div class="col-md-3 mt-3">
                                                            <label><b>Pin Code</b></label>
                                                            <input name="pincode" type="text" class="form-control" maxlength="6" value="<?= $customers['pincode']  ?>">
                                                        </div>
                                                        <div class="col-md-5 mt-3">
                                                            <div class="row">
                                                                <div class="col-6">
                                                                    <label><b>State</b></label>
                                                                    <input name="state" type="text" class="form-control" value="<?= $customers['state']  ?>">
                                                                </div>
                                                                <div class="col-6">
                                                                    <label><b>District</b></label>
                                                                    <input name="district" type="text" class="form-control" value="<?= $customers['district']  ?>">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
 <!-- ==================== Bank DETAILS  start==================== -->
 <div class="col-md-12">
                                                   
                                                        <h2>Bank Details</h2>
                                                        <hr>
                                                        <div class="row">
                                                            <div class="col-md-4">
                                                                <b>Account Holder Name:</b>
                                                                <i><input name="ach_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $old['account_name'] ?? '' ?>"></i>
                                                            </div>




                                                            <div class="col-md-4">
                                                                <b> Bank A/c No:</b>

                                                                <i> <input name="ba_number" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $old['account_no'] ?? '' ?>"></i>
                                                            </div>

                                                            <div class="col-md-4">
    
                                                            <b>Select Account Type</b>
<select class="form-control" id="accountType" name="accountType">
    <option value="">-- Select Account Type --</option>
    <option value="saving"  <?= ($old['account_type'] ?? '') == 'saving'  ? 'selected' : '' ?>>Saving Account</option>
    <option value="current" <?= ($old['account_type'] ?? '') == 'current' ? 'selected' : '' ?>>Current Account</option>
    <option value="cc"      <?= ($old['account_type'] ?? '') == 'cc'      ? 'selected' : '' ?>>Cash Credit Account</option>
    <option value="od"      <?= ($old['account_type'] ?? '') == 'od'      ? 'selected' : '' ?>>Over Draft Account</option>
</select>

                                                        </div>

                                                           
                                                        </div>

                                                        <div class="row">
                                                             <div class="col-md-4">
                                                                <b>Bank Name:</b>

                                                                <i> <input name="b_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $old['bank_name'] ?? '' ?>"></i>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <b>
                                                                    Branch Name:
                                                                </b>
                                                                <i>
                                                                    <input name="br_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $old['branch'] ?? '' ?>">
                                                                </i>
                                                            </div>

                                                            <div class="col-md-4">
                                                                <b>
                                                                    IFSC Code:</b>
                                                                <i><input name="ifsc" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $old['ifsc_code'] ?? '' ?>"></i>

                                                            </div>
                                                            
                                                        </div>
                                                        

                                                    </div>
                                              


<!-- ==================== Bank DETAILS end ==================== -->






<!-- ==================== Documemnt s  start==================== -->
 <div class="col-md-12">
                                                   
                                                        <h2>Document Upload</h2>
                                                        <hr>
                                                        <div class="row">
                                                          <div class="col-md-4">
                                                           <b>Upload Aadhar Card</b><sup><span class="text-danger">*</span></sup>
                                                           <?php if(!empty($old['aadhar_pdf'])): ?>
                                                            <a href="<?= $old['aadhar_pdf'] ?>" target="_blank">
                                                            View Aadhar
                                                            </a>
                                                            
                                                            <?php endif; ?>
                                                            <input name="aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PAN Card</b><sup><span class="text-danger">*</span></sup>
                                                           <?php if(!empty($old['pan_pdf'])): ?>
                                                        <a href="<?= $old['pan_pdf'] ?>" target="_blank">
                                                        View PAN Card
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Bank Passbook</b><sup><span class="text-danger">*</span></sup>
                                                             <?php if(!empty($old['bank_passbook_pdf'])): ?>
                                                        <a href="<?= $old['bank_passbook_pdf'] ?>" target="_blank">
                                                        View Bank Passbook
                                                        </a>
                                                       
                                                        <?php endif; ?>
                                                            <input name="bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Driving License</b>
                                                             <?php if(!empty($old['driving_license_pdf'])): ?>
                                                        <a href="<?= $old['driving_license_pdf'] ?>" target="_blank">
                                                        View Driving License
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="drivinglicense" type="file" class="form-control" accept=".pdf" id="drivinglicense" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport </b>
                                                            <?php if(!empty($old['passport_pdf'])): ?>
                                                        <a href="<?= $old['passport_pdf'] ?>" target="_blank">
                                                        View Passport
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport Size Photo </b><sup><span class="text-danger">*</span></sup>
                                                            <?php if(!empty($old['passport_photo'])): ?>
                                                        <a href="<?= $old['passport_photo'] ?>" target="_blank">
                                                        View Passport Photo
                                                        </a>
                                                        
                                                        <?php endif; ?>
                                                            <input name="passport_photo" type="file" class="form-control" accept="*" id="passport_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 10<sup>th</sup> Marksheet</b>
                                                           <?php if(!empty($old['tenth_pdf'])): ?>
                                                        <a href="<?= $old['tenth_pdf'] ?>" target="_blank">
                                                        View 10<sup>th</sup> Marksheet
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="tenthmarksheet" type="file" class="form-control" accept=".pdf" id="tenthmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 12<sup>th</sup> Marksheet</b>
                                                           <?php if(!empty($old['twelfth_pdf'])): ?>
                                                        <a href="<?= $old['twelfth_pdf'] ?>" target="_blank">
                                                        View 12<sup>th</sup> Marksheet
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="twelvethmarksheet" type="file" class="form-control" accept=".pdf" id="twelvethmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Graduation Certificate</b>
                                                           <?php if(!empty($old['graduation_pdf'])): ?>
                                                        <a href="<?= $old['graduation_pdf'] ?>" target="_blank">
                                                        View Graduation Certificate
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="graduationcertificate" type="file" class="form-control" accept=".pdf" id="graduationcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PG Certificate</b>
                                                        
                                                            <?php if(!empty($old['pg_pdf'])): ?>
                                                        <a href="<?= $old['pg_pdf'] ?>" target="_blank">
                                                        View PG Certificate
                                                        </a>
                                                        <?php endif; ?>


                                                            <input name="pgcertificate" type="file" class="form-control" accept=".pdf" id="pgcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Other Documents</b>

                                                           <?php if(!empty($old['other_pdf'])): ?>
                                                        <a href="<?= $old['other_pdf'] ?>" target="_blank">
                                                        View Other Documents
                                                        </a>
                                                        <?php endif; ?>

                                                            <input name="otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>
                                                            
                                                        </div>
                                                        

                                                    </div>
<!-- ==================== Document Upload End==================== -->

                                                <!-- ==================== NOMINEE DETAILS ==================== -->
                                                <div class="form-section mt-4">
                                                    <legend>NOMINEE DETAILS</legend>

                                                    <div class="row g-3">
                                                        <div class="col-md-3">
                                                            <label><b>Nominee Name</b></label>
                                                            <input name="nominee_name" type="text" class="form-control" value="<?= $customers['nominee_name']  ?>">
                                                        </div>

                                                            <div class="col-md-3">
                                                            <label><b>Relation</b></label>
                                                            <input name="nominee_relation" type="text" class="form-control" placeholder="e.g. Father, Wife" value="<?= $customers['nominee_relation'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label><b>S/o, D/o, W/o</b></label>
                                                            <input name="nominee_so_do_wo" type="text" class="form-control" value="<?= $customers['nominee_so_do_wo']  ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label><b>Date of Birth</b></label>
                                                            <input name="nominee_dob" type="date" class="form-control" value="<?= $customers['nominee_dob']  ?>">
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2">
                                                        <div class="col-md-4">
                                                            <label><b>Nominee Mobile No</b></label>
                                                            <input name="nominee_mobile" type="text" class="form-control" maxlength="10" value="<?= $customers['nominee_mobile']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Alternate Mobile No</b></label>
                                                            <input name="nominee_alternate_mobile" type="text" class="form-control" maxlength="10" value="<?= $customers['nominee_alternate_mobile']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Nominee Email Id</b></label>
                                                            <input name="nominee_email" type="email" class="form-control" value="<?= $customers['nominee_email']  ?>">
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2">
                                                        <div class="col-md-4">
                                                            <label><b>Nominee Aadhar</b></label>
                                                            <input name="nominee_aadhar" type="text" class="form-control" maxlength="12" value="<?= $customers['nominee_aadhar']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Nominee PAN</b></label>
                                                            <input name="nominee_pan" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" value="<?= $customers['nominee_pan']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Nominee Address</b></label>
                                                            <input name="nominee_address" type="text" class="form-control" value="<?= $customers['nominee_address']  ?>">
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mt-2">
                                                        <div class="col-md-4">
                                                            <label><b>Nominee PIN Code</b></label>
                                                            <input name="nominee_pincode" type="text" class="form-control" maxlength="6" value="<?= $customers['nominee_pincode']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Nominee State</b></label>
                                                            <input name="nominee_state" type="text" class="form-control" value="<?= $customers['nominee_state']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Nominee District</b></label>
                                                            <input name="nominee_district" type="text" class="form-control" value="<?= $customers['nominee_district']  ?>">
                                                        </div>
                                                    </div>
                                                </div>

                                                

<!-- ====================Nominee Documemnts  start==================== -->
 <div class="col-md-12">
                                                   
                                                        <h2>Nominee Document Upload</h2>
                                                        <hr>
                                                        <div class="row">
                                                          <div class="col-md-4">
                                                           <b>Upload Aadhar Card</b>
                                                           <?php if(!empty($old['nom_aadhar_pdf'])): ?>
                                                            <a href="<?= $old['nom_aadhar_pdf'] ?>" target="_blank">
                                                            View Aadhar
                                                            </a>
                                                            
                                                            <?php endif; ?>
                                                            <input name="nom_aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PAN Card</b>
                                                           <?php if(!empty($old['nom_pan_pdf'])): ?>
                                                        <a href="<?= $old['nom_pan_pdf'] ?>" target="_blank">
                                                        View PAN Card
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="nom_pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Bank Passbook</b>
                                                             <?php if(!empty($old['nom_bank_passbook_pdf'])): ?>
                                                        <a href="<?= $old['nom_bank_passbook_pdf'] ?>" target="_blank">
                                                        View Bank Passbook
                                                        </a>
                                                       
                                                        <?php endif; ?>
                                                            <input name="nom_bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Driving License</b>
                                                             <?php if(!empty($old['nom_driving_license_pdf'])): ?>
                                                        <a href="<?= $old['nom_driving_license_pdf'] ?>" target="_blank">
                                                        View Driving License
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="nom_drivinglicense" type="file" class="form-control" accept=".pdf" id="drivinglicense" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport </b>
                                                            <?php if(!empty($old['nom_passport_pdf'])): ?>
                                                        <a href="<?= $old['nom_passport_pdf'] ?>" target="_blank">
                                                        View Passport
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="nom_passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport Size Photo </b>
                                                            <?php if(!empty($old['nom_passport_photo'])): ?>
                                                        <a href="<?= $old['nom_passport_photo'] ?>" target="_blank">
                                                        View Passport Photo
                                                        </a>
                                                        
                                                        <?php endif; ?>
                                                            <input name="nom_passport_photo" type="file" class="form-control" accept="*" id="passport_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 10<sup>th</sup> Marksheet</b>
                                                           <?php if(!empty($old['nom_tenth_pdf'])): ?>
                                                        <a href="<?= $old['nom_tenth_pdf'] ?>" target="_blank">
                                                        View 10<sup>th</sup> Marksheet
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="nom_tenthmarksheet" type="file" class="form-control" accept=".pdf" id="tenthmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 12<sup>th</sup> Marksheet</b>
                                                           <?php if(!empty($old['nom_twelevthmarksheet'])): ?>
                                                        <a href="<?= $old['nom_twelevthmarksheet'] ?>" target="_blank">
                                                        View 12<sup>th</sup> Marksheet
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="nom_twelvethmarksheet" type="file" class="form-control" accept=".pdf" id="twelvethmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Graduation Certificate</b>
                                                           <?php if(!empty($old['nom_graduation_pdf'])): ?>
                                                        <a href="<?= $old['nom_graduation_pdf'] ?>" target="_blank">
                                                        View Graduation Certificate
                                                        </a>
                                                        <?php endif; ?>
                                                            <input name="nom_graduationcertificate" type="file" class="form-control" accept=".pdf" id="graduationcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PG Certificate</b>
                                                        
                                                            <?php if(!empty($old['nom_pgcertificate'])): ?>
                                                        <a href="<?= $old['nom_pgcertificate'] ?>" target="_blank">
                                                        View PG Certificate
                                                        </a>
                                                        <?php endif; ?>


                                                            <input name="nom_pgcertificate" type="file" class="form-control" accept=".pdf" id="pgcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Other Documents</b>

                                                           <?php if(!empty($old['nom_otherdoc'])): ?>
                                                        <a href="<?= $old['nom_otherdoc'] ?>" target="_blank">
                                                        View Other Documents
                                                        </a>
                                                        <?php endif; ?>

                                                            <input name="nom_otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>
                                                            
                                                        </div>
                                                        

                                                    </div>
<!-- ==================== Nominee Document Upload  ends==================== -->

                                                <div class="text-center mt-4">
                                                    <button type="submit" name="btnsubmit" class="btn btn-danger btn-lg px-5">
                                                        Save
                                                    </button>
                                                </div>
                                            </form>

                                        </div>
                                    </div>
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



        </div>
    </div>
    <div style="margin-left:250px">
        <span id="lblMsg"></span>
    </div>
    <style>
        #lblMsg {
            visibility: hidden;
        }
    </style>

</body>

</html>