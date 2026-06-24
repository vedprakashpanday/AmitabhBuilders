<?php
// ================= ERROR HANDLING SETUP =================

// Production me false rakhna
define('SHOW_ERRORS', true);

error_reporting(E_ALL);

ini_set('display_errors', SHOW_ERRORS ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-error.log');

// Custom Error Handler
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Global Exception Handler
set_exception_handler(function ($e) {
    $msg = "Error: " . $e->getMessage();

    if (SHOW_ERRORS) {
        echo "<div id='errorBox' style='
        background:#ffecec;
        color:#900;
        padding:15px;
        border:1px solid #f5aca6;
        margin:10px;
        font-family:monospace'>
        <b>❌ Something went wrong</b><br>
        {$msg}<br>
        <small>{$e->getFile()} : {$e->getLine()}</small>
        <br><br>
        <i>Going back in <span id='countdown'>5</span> seconds...</i>
    </div>";

        echo "<script>
        let seconds = 5;
        const counter = document.getElementById('countdown');

        const timer = setInterval(function () {
            seconds--;
            counter.textContent = seconds;

            if (seconds <= 0) {
                clearInterval(timer);
                history.back();
            }
        }, 1000);
    </script>";
        exit;
    } else {
        echo "<script>alert('Something went wrong. Please try again.');</script>";
    }

    exit;
});

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include_once 'connectdb.php';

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


if (isset($_POST['check_member_id'])) {

    // PDO connection

    $mid = trim($_POST['check_member_id']);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM adm_regist WHERE member_id = ?");
    $stmt->execute([$mid]);

    echo ($stmt->fetchColumn() > 0) ? 'exists' : 'not_exists';
    exit;
}


if (isset($_POST['btnsubmit'])) {

    try {

        // ================= ENABLE EXCEPTION MODE =================
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // ================= START TRANSACTION =================
        $pdo->beginTransaction();

        $nominee_dob = !empty($_POST['nominee_dob']) ? $_POST['nominee_dob'] : null;

        $datetime = date('Y-m-d H:i:s');
        $date     = date('Y-m-d');

        // ================= EMPLOYEE ID CHECK =================
        $m_id = trim($_POST['m_id']);

        $check = $pdo->prepare("SELECT 1 FROM adm_regist WHERE member_id = ? LIMIT 1");
        $check->execute([$m_id]);

        if ($check->fetch()) {
            throw new Exception("Employee ID already exists");
        }

        // ================= SAFE INPUTS =================
        $mem_name       = $_POST['mem_name'] ?? null;
        $so_do_name     = $_POST['so_do_name'] ?? null;
        $parents_name   = $_POST['parents_name'] ?? null;
        $designation    = $_POST['designation'] ?? null;
        $gender         = $_POST['gender'] ?? null;
        $marital_status = $_POST['marital_status'] ?? null;
        $nationality    = $_POST['nationality'] ?? null;
        $dob            = !empty($_POST['Dob']) ? $_POST['Dob'] : null;
        $doj            = !empty($_POST['Doj']) ? $_POST['Doj'] : null;
        $anniversary    = !empty($_POST['date_of_anniversary']) ? $_POST['date_of_anniversary'] : null;
        $mem_mob        = $_POST['mem_mob'] ?? null;
        $alt_no         = $_POST['alt_no'] ?? null;
        $mem_email      = $_POST['mem_email'] ?? null;
        $pan_number     = $_POST['pan_number'] ?? null;
        $aadhar         = $_POST['aadhar'] ?? null;
        $native_place   = $_POST['native_place'] ?? null;
        $address        = $_POST['Address'] ?? null;
        $city           = $_POST['City'] ?? null;
        $pincode        = $_POST['pincode'] ?? null;
        $mem_pass       = $_POST['mem_pass'] ?? null;
        $bloodgroup     = $_POST['bloodgroup'] ?? null;

        $designations = json_encode([
            [
                'designation' => $designation,
                'date'        => $date
            ]
        ], JSON_UNESCAPED_UNICODE);

        // ================= FILE UPLOAD FUNCTION =================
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
            if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name)) {
                throw new Exception("File upload failed: $field");
            }

            return $dir . $name;
        }

        function uploadPhoto($field, $dir = '/UI/admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0) {
                return null;
            }

            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            $allowedExt  = ['jpg', 'jpeg', 'png', 'webp'];

            $tmp  = $_FILES[$field]['tmp_name'];
            $size = $_FILES[$field]['size'];
            $ext  = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));

            if (!in_array(mime_content_type($tmp), $allowedMime)) {
                throw new Exception("Only image files allowed: $field");
            }

            if (!in_array($ext, $allowedExt)) {
                throw new Exception("Invalid image extension: $field");
            }

            if ($size > (5 * 1024 * 1024)) {
                throw new Exception("Image size max 5MB allowed: $field");
            }

            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            $name = uniqid($field . '_') . '.' . $ext;

            if (!move_uploaded_file($tmp, $dir . $name)) {
                throw new Exception("Image upload failed: $field");
            }

            return $dir . $name;
        }

        // ================= FILES =================
        $aadhar_pdf     = uploadPdf('aadharcard');
        $pan_pdf        = uploadPdf('pancard');
        $bank_pdf       = uploadPdf('bankpassbook');
        $dl_pdf         = uploadPdf('drivinglicense');
        $passport_pdf   = uploadPdf('passport');
        $tenth_pdf      = uploadPdf('tenthmarksheet');
        $twelfth_pdf    = uploadPdf('twelvethmarksheet');
        $graduation_pdf = uploadPdf('graduationcertificate');
        $pg_pdf         = uploadPdf('pgcertificate');
        $other_pdf      = uploadPdf('otherdoc'); 
        $photo          = uploadPhoto('passport_photo'); 
        $signature_photo = uploadPhoto('signature_photo');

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

        // ================= INSERT adm_regist =================
        $sql = "INSERT INTO adm_regist (
            full_name, mother_name, father_spouse_name, gender, designation,
            dob, doj, anniversary_date, contact_no, email, password, create_time,
            communication_address, city, aadhar_no, pan_no, member_id,
            alternate_no, native_place, pin_code, marital_status, nationality,
            designations, blood_group,
            aadhar_pdf, pan_pdf, bank_passbook_pdf, driving_license_pdf,
            passport_pdf, tenth_pdf, twelfth_pdf, graduation_pdf, pg_pdf, other_pdf,passport_photo,emp_status,signature_photo,
            nominee_name,nominee_relation,nominee_so_do_wo,nominee_dob,nominee_mobile,
            nominee_alternate_mobile,nominee_email,nominee_aadhar,nominee_pan,
            nominee_address,nominee_pincode,nominee_state,nominee_district,
            nom_aadhar_pdf,nom_pan_pdf,nom_bank_passbook_pdf,nom_driving_license_pdf,
            nom_passport_pdf,nom_passport_photo,nom_tenth_pdf,nom_twelfth_pdf,
            nom_graduation_pdf,nom_pg_pdf,nom_other_pdf
        ) VALUES (
            :full_name,:mother_name,:father_spouse_name,:gender,:designation,
            :dob,:doj,:anniversary_date,:contact_no,:email,:password,:create_time,
            :communication_address,:city,:aadhar_no,:pan_no,:member_id,
            :alternate_no,:native_place,:pin_code,:marital_status,:nationality,
            :designations,:blood_group,
            :aadhar_pdf,:pan_pdf,:bank_passbook_pdf,:driving_license_pdf,
            :passport_pdf,:tenth_pdf,:twelfth_pdf,:graduation_pdf,:pg_pdf,:other_pdf,:passp,
            :emp_s,:signature_photo,


            :nominee_name,:nominee_relation,:nominee_so_do_wo,:nominee_dob,:nominee_mobile,
            :nominee_alternate_mobile,:nominee_email,:nominee_aadhar,:nominee_pan,
            :nominee_address,:nominee_pincode,:nominee_state,:nominee_district,
            :nom_aadhar_pdf,:nom_pan_pdf,:nom_bank_passbook_pdf,:nom_driving_license_pdf,
            :nom_passport_pdf,:nom_passport_photo,:nom_tenth_pdf,:nom_twelfth_pdf,
            :nom_graduation_pdf,:nom_pg_pdf,:nom_other_pdf
        )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':full_name'=>$mem_name,
            ':mother_name'=>$parents_name,
            ':father_spouse_name'=>$so_do_name,
            ':gender'=>$gender,
            ':designation'=>$designation,
            ':dob'=>$dob,
            ':doj'=>$doj,
            ':anniversary_date'=>$anniversary,
            ':contact_no'=>$mem_mob,
            ':email'=>$mem_email,
            ':password'=>$mem_pass,
            ':create_time'=>$datetime,
            ':communication_address'=>$address,
            ':city'=>$city,
            ':aadhar_no'=>$aadhar,
            ':pan_no'=>$pan_number,
            ':member_id'=>$m_id,
            ':alternate_no'=>$alt_no,
            ':native_place'=>$native_place,
            ':pin_code'=>$pincode,
            ':marital_status'=>$marital_status,
            ':nationality'=>$nationality,
            ':designations'=>$designations,
            ':blood_group'=>$bloodgroup,
            ':aadhar_pdf'=>$aadhar_pdf,
            ':pan_pdf'=>$pan_pdf,
            ':bank_passbook_pdf'=>$bank_pdf,
            ':driving_license_pdf'=>$dl_pdf,
            ':passport_pdf'=>$passport_pdf,
            ':tenth_pdf'=>$tenth_pdf,
            ':twelfth_pdf'=>$twelfth_pdf,
            ':graduation_pdf'=>$graduation_pdf,
            ':pg_pdf'=>$pg_pdf,
            ':other_pdf'=>$other_pdf,
            ':passp'=>$photo,
            ':emp_s'=>'active',
            ':signature_photo'=>$signature_photo,
            ':nominee_name'=>$_POST['nominee_name'] ?? '',
            ':nominee_relation'=>$_POST['nominee_relation'] ?? '',
            ':nominee_so_do_wo'=>$_POST['nominee_so_do_wo'] ?? '',
            ':nominee_dob'=>$nominee_dob,
            ':nominee_mobile'=>$_POST['nominee_mobile'] ?? '',
            ':nominee_alternate_mobile'=>$_POST['nominee_alternate_mobile'] ?? '',
            ':nominee_email'=>$_POST['nominee_email'] ?? '',
            ':nominee_aadhar'=>$_POST['nominee_aadhar'] ?? '',
            ':nominee_pan'=>$_POST['nominee_pan'] ?? '',
            ':nominee_address'=>$_POST['nominee_address'] ?? '',
            ':nominee_pincode'=>$_POST['nominee_pincode'] ?? '',
            ':nominee_state'=>$_POST['nominee_state'] ?? '',
            ':nominee_district'=>$_POST['nominee_district'] ?? '',
            ':nom_aadhar_pdf'=>$nom_aadharcard,
            ':nom_pan_pdf'=>$nom_pancard,
            ':nom_bank_passbook_pdf'=>$nom_bank_passbook_pdf,
            ':nom_driving_license_pdf'=>$nom_drivinglicense,
            ':nom_passport_pdf'=>$nom_passport,
            ':nom_passport_photo'=>$nom_passport_photo,
            ':nom_tenth_pdf'=>$nom_tenthmarksheet,
            ':nom_twelfth_pdf'=>$nom_twelvethmarksheet,
            ':nom_graduation_pdf'=>$nom_graduationcertificate,
            ':nom_pg_pdf'=>$nom_pgcertificate,
            ':nom_other_pdf'=>$nom_otherdoc
        ]);

        // ================= BANK DETAILS =================
       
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

        // ================= LOGIN TABLE =================
        $hire = $pdo->prepare("INSERT INTO tbl_hire (sponsor_id,s_name,sponsor_pass) VALUES (?,?,?)");
        $hire->execute([$m_id,$mem_name,$mem_pass]);

        // ================= COMMIT =================
        $pdo->commit();

        echo "<script>alert('Employee Added Successfully');location='admjoining.php';</script>";
        exit;

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        echo "<script>alert('Error: ".$e->getMessage()."');history.back();</script>";
        exit;
    }
}




if (isset($_POST['btnupdate'])) {

    try {

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        $m_id = trim($_POST['m_id']);
        if (empty($m_id)) {
            throw new Exception("Member ID missing");
        }

        $datetime = date('Y-m-d H:i:s');
        $date     = date('Y-m-d');
        $nominee_dob = !empty($_POST['nominee_dob']) ? $_POST['nominee_dob'] : null;

        // ================= GET OLD RECORD =================
        $oldStmt = $pdo->prepare("SELECT * FROM adm_regist WHERE member_id = ?");
        $oldStmt->execute([$m_id]);
        $oldData = $oldStmt->fetch(PDO::FETCH_ASSOC);

        if (!$oldData) {
            throw new Exception("Member not found");
        }

        // ================= FILE UPLOAD FUNCTIONS =================
        function uploadPdfUpdate($field, $oldFile, $dir = '/UI/admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0 || empty($_FILES[$field]['name'])) {
                return $oldFile;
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
            if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name)) {
                throw new Exception("Upload failed: $field");
            }

            if (!empty($oldFile) && file_exists($oldFile)) {
                unlink($oldFile);
            }

            return $dir . $name;
        }

        function uploadPhotoUpdate($field, $oldFile, $dir = '/UI/admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0) {
                return $oldFile;
            }

            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            $allowedExt  = ['jpg','jpeg','png','webp'];

            $tmp  = $_FILES[$field]['tmp_name'];
            $size = $_FILES[$field]['size'];
            $ext  = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));

            if (!in_array(mime_content_type($tmp), $allowedMime)) {
                throw new Exception("Invalid image type: $field");
            }

            if (!in_array($ext, $allowedExt)) {
                throw new Exception("Invalid extension: $field");
            }

            if ($size > (5 * 1024 * 1024)) {
                throw new Exception("Image max 5MB allowed: $field");
            }

            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            $name = uniqid($field . '_') . '.' . $ext;
            if (!move_uploaded_file($tmp, $dir . $name)) {
                throw new Exception("Upload failed: $field");
            }

            if (!empty($oldFile) && file_exists($oldFile)) {
                unlink($oldFile);
            }

            return $dir . $name;
        }

        // ================= FILES UPDATE =================
        $aadhar_pdf = uploadPdfUpdate('aadharcard', $oldData['aadhar_pdf']);
        $pan_pdf = uploadPdfUpdate('pancard', $oldData['pan_pdf']);
        $bank_pdf = uploadPdfUpdate('bankpassbook', $oldData['bank_passbook_pdf']);
        $dl_pdf = uploadPdfUpdate('drivinglicense', $oldData['driving_license_pdf']);
        $passport_pdf = uploadPdfUpdate('passport', $oldData['passport_pdf']);
        $tenth_pdf = uploadPdfUpdate('tenthmarksheet', $oldData['tenth_pdf']);
        $twelfth_pdf = uploadPdfUpdate('twelvethmarksheet', $oldData['twelfth_pdf']);
        $graduation_pdf = uploadPdfUpdate('graduationcertificate', $oldData['graduation_pdf']);
        $pg_pdf = uploadPdfUpdate('pgcertificate', $oldData['pg_pdf']);
        $other_pdf = uploadPdfUpdate('otherdoc', $oldData['other_pdf']);
        $photo = uploadPhotoUpdate('passport_photo', $oldData['passport_photo']);

        $nom_aadhar_pdf = uploadPdfUpdate('nom_aadharcard', $oldData['nom_aadhar_pdf']);
        $nom_pan_pdf = uploadPdfUpdate('nom_pancard', $oldData['nom_pan_pdf']);
        $nom_bank_pdf = uploadPdfUpdate('nom_bankpassbook', $oldData['nom_bank_passbook_pdf']);
        $nom_dl_pdf = uploadPdfUpdate('nom_drivinglicense', $oldData['nom_driving_license_pdf']);
        $nom_passport_pdf = uploadPdfUpdate('nom_passport', $oldData['nom_passport_pdf']);
        $nom_photo = uploadPhotoUpdate('nom_passport_photo', $oldData['nom_passport_photo']);

        // ================= UPDATE adm_regist =================
        $update = $pdo->prepare("UPDATE adm_regist SET
            full_name = ?, mother_name = ?, father_spouse_name = ?, gender = ?, designation = ?,
            dob = ?, doj = ?, anniversary_date = ?, contact_no = ?, email = ?, password = ?,
            communication_address = ?, city = ?, aadhar_no = ?, pan_no = ?,
            alternate_no = ?, native_place = ?, pin_code = ?, marital_status = ?, nationality = ?,
            blood_group = ?,
            aadhar_pdf = ?, pan_pdf = ?, bank_passbook_pdf = ?, driving_license_pdf = ?,
            passport_pdf = ?, tenth_pdf = ?, twelfth_pdf = ?, graduation_pdf = ?, pg_pdf = ?, other_pdf = ?, passport_photo = ?,
            nominee_name = ?, nominee_relation = ?, nominee_so_do_wo = ?, nominee_dob = ?, nominee_mobile = ?,
            nominee_alternate_mobile = ?, nominee_email = ?, nominee_aadhar = ?, nominee_pan = ?,
            nominee_address = ?, nominee_pincode = ?, nominee_state = ?, nominee_district = ?,
            nom_aadhar_pdf = ?, nom_pan_pdf = ?, nom_bank_passbook_pdf = ?, nom_driving_license_pdf = ?,
            nom_passport_pdf = ?, nom_passport_photo = ?,d_o_l = ?,d_remarks = ?,emp_status = ?
            WHERE member_id = ?");

        $update->execute([
            $_POST['mem_name'] ?? null,
            $_POST['parents_name'] ?? null,
            $_POST['so_do_name'] ?? null,
            $_POST['gender'] ?? null,
            $_POST['designation'] ?? null,
            !empty($_POST['Dob'])?$_POST['Dob']: null,
            !empty($_POST['Doj'])?$_POST['Doj']: null,
            !empty($_POST['date_of_anniversary'])? $_POST['date_of_anniversary']: null,
            $_POST['mem_mob'] ?? null,
            $_POST['mem_email'] ?? null,
            $_POST['mem_pass'] ?? null,
            $_POST['Address'] ?? null,
            $_POST['City'] ?? null,
            $_POST['aadhar'] ?? null,
            $_POST['pan_number'] ?? null,
            $_POST['alt_no'] ?? null,
            $_POST['native_place'] ?? null,
            $_POST['pincode'] ?? null,
            $_POST['marital_status'] ?? null,
            $_POST['nationality'] ?? null,
            $_POST['bloodgroup'] ?? null,
            $aadhar_pdf, $pan_pdf, $bank_pdf, $dl_pdf,
            $passport_pdf, $tenth_pdf, $twelfth_pdf, $graduation_pdf, $pg_pdf, $other_pdf, $photo,
            $_POST['nominee_name'] ?? '',
            $_POST['nominee_relation'] ?? '',
            $_POST['nominee_so_do_wo'] ?? '',
            $nominee_dob,
            $_POST['nominee_mobile'] ?? '',
            $_POST['nominee_alternate_mobile'] ?? '',
            $_POST['nominee_email'] ?? '',
            $_POST['nominee_aadhar'] ?? '',
            $_POST['nominee_pan'] ?? '',
            $_POST['nominee_address'] ?? '',
            $_POST['nominee_pincode'] ?? '',
            $_POST['nominee_state'] ?? '',
            $_POST['nominee_district'] ?? '',
            $nom_aadhar_pdf,
             $nom_pan_pdf, $nom_bank_pdf, $nom_dl_pdf,
            $nom_passport_pdf, $nom_photo,
            !empty($_POST['d_o_l'])?$_POST['d_o_l']: null,
            $_POST['leavingremarks'] ?? null,
            $_POST['emp_status'] ?? null,
            $m_id
        ]);

        // ================= UPDATE BANK =================
        $bank = $pdo->prepare("UPDATE tbl_bank_details SET
            account_name=?, account_no=?, account_type=?, bank_name=?, branch=?, ifsc_code=?
            WHERE member_id=?");

        $bank->execute([
            $_POST['ach_name'] ?? null,
            $_POST['ba_number'] ?? null,
            $_POST['accountType'] ?? null,
            $_POST['b_name'] ?? null,
            $_POST['br_name'] ?? null,
            $_POST['ifsc'] ?? null,
            $m_id
        ]);

        // ================= UPDATE LOGIN =================
        $hire = $pdo->prepare("UPDATE tbl_hire SET s_name=?, sponsor_pass=? WHERE sponsor_id=?");
        $hire->execute([
            $_POST['mem_name'] ?? null,
            $_POST['mem_pass'] ?? null,
            $m_id
        ]);

        $pdo->commit();

        echo "<script>alert('Employee Updated Successfully');location='updateadm.php';</script>";
        exit;

    } catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "<pre>";
    echo "Error: " . $e->getMessage();
    echo "\nFile: " . $e->getFile();
    echo "\nLine: " . $e->getLine();
    echo "</pre>";
    exit;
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

    <style>
        .file-box {
            position: relative;
        }

        .file-remove {
            position: absolute;
            top: 0;
            right: 5px;
            cursor: pointer;
            color: red;
            font-weight: bold;
            font-size: 18px;
        }
    </style>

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


                <div class="main-panel">
                    <style>
                        .col-md-4 {
                            padding: 1rem;
                        }

                        .form-control {
                            margin-top: 7px;
                        }
                    </style>
                    <div class="">
                        <div class="">
                            <div class="card">
                                <div class="container" style="padding-top: 50px; padding-bottom: 50px;">
                                    <div class="row justify-content-center">
                                        <div class="col-md-12">
                                            <?php
                                            $old = []; // Default empty array

                                            if (isset($_GET['id'])) {
                                                $id = $_GET['id'] ?? '';

                                                if (!$id) {
                                                    die("No Employee ID specified");
                                                }

                                                // LEFT JOIN: adm_regist as primary, tbl_bank_details as secondary
                                                $stmt = $pdo->prepare("
        SELECT ar.*, bd.*
        FROM adm_regist AS ar
        LEFT JOIN tbl_bank_details AS bd ON ar.member_id = bd.member_id
        WHERE ar.member_id = ?
        LIMIT 1
    ");
                                                $stmt->execute([$id]);
                                                $old = $stmt->fetch(PDO::FETCH_ASSOC);

                                                if (!$old) {
                                                    die("Record not found");
                                                }
                                            }

                                            ?>




                                            <form method="post" action="" id="form1" enctype="multipart/form-data">
                                                <div style="background:#fff;padding:30px;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f;">
                                                    <h2>Add New Administrative Employee</h2>
                                                    <hr>

                                                    <!-- Sponsor Details -->
                                                    <!-- <div class="row">
                                                        <legend>Sponsor Details</legend>
                                                        <div class="col-md-4">
                                                            <b>Enter Sponsor Id</b>
                                                            <input name="sponsor_id" type="text" id="sponsor_id" class="form-control"
                                                                value="<?php echo $_GET['sponsor_id'] ?? 'JV000001'; ?>"
                                                                placeholder="e.g. JV000001" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Sponsor Name</b>
                                                            <input name="sponsor_name" type="text" id="sponsor_name" value="admin" readonly class="form-control">
                                                        </div>
                                                    </div> -->

                                                    <!-- Personal Details - EXACTLY AS IN PICTURE -->
                                                    <div class="row mt-3">
                                                        <legend>Personal Details</legend>

                                                        <!-- Row 1 -->
                                                        <div class="col-md-4">
                                                            <b>Name in Full</b>
                                                            <input name="mem_name" type="text" class="form-control" placeholder="Enter Full Name" value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>S/O, D/O, Spouse's Name</b>
                                                            <input name="so_do_name" type="text" class="form-control" placeholder="Father/Spouse Name" value="<?= htmlspecialchars($old['father_spouse_name'] ?? '') ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Mother's Name</b>
                                                            <input name="parents_name" type="text" class="form-control" placeholder="Mother's Name" value="<?= htmlspecialchars($old['mother_name'] ?? '') ?>">
                                                        </div>


                                                        <!-- DESIGNATION DROPDOWN -->
                                                        <div class="col-md-4">
                                                            <label><b>Designation</b></label>
                                                            <input
                                                                type="text"
                                                                name="designation"
                                                                id="designation"
                                                                class="form-control"
                                                                list="designationList"
                                                                placeholder="-- Select / Type Designation --"
                                                                value="<?= htmlspecialchars($old['designation'] ?? '') ?>"
                                                                required>

                                                            <datalist id="designationList">
                                                                <?php
                                                                $stmt = $pdo->prepare("SELECT * FROM adm_desig");
                                                                $stmt->execute();
                                                                $sponsor = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                                                foreach ($sponsor as $row):
                                                                ?>
                                                                    <option value="<?php echo htmlspecialchars($row['designation']); ?>">

                                                                    <?php endforeach; ?>
                                                            </datalist>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Gender</b><br>
                                                            <label><input type="radio" name="gender" value="Male" <?= (isset($old['gender']) && $old['gender'] == 'Male') ? 'checked' : '' ?>> Male</label>&nbsp;&nbsp;
                                                            <label><input type="radio" name="gender" value="Female" <?= (isset($old['gender']) && $old['gender'] == 'Female') ? 'checked' : '' ?>> Female</label>&nbsp;&nbsp;
                                                            <label><input type="radio" name="gender" value="Others" <?= (isset($old['gender']) && $old['gender'] == 'Others') ? 'checked' : '' ?>> Others</label>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Marital Status</b><br>
                                                            <label><input type="radio" name="marital_status" id="married" value="Married" <?= (isset($old['marital_status']) && $old['marital_status'] == 'Married') ? 'checked' : '' ?>> Married</label>&nbsp;&nbsp;
                                                            <label><input type="radio" name="marital_status" id="unmarried" value="Unmarried" <?= (isset($old['marital_status']) && $old['marital_status'] == 'Unmarried') ? 'checked' : '' ?>> Unmarried</label>
                                                        </div>

                                                        <!-- Row 3 -->
                                                        <div class="col-md-4">
                                                            <b>Nationality</b>
                                                            <input name="nationality" type="text" class="form-control" value="Indian" placeholder="Nationality">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Date of Birth</b>
                                                            <input name="Dob" type="date" class="form-control" value="<?= htmlspecialchars($old['dob'] ?? '') ?>">
                                                        </div>
                                                        <!-- File Upload -->
                                                        <div class="col-md-4">

                                                            <b>Select Blood Group</b>
                                                            <select name="bloodgroup" class="form-control">
                                                                <option value="">-- Select --</option>
                                                                <option value="A+" <?= (isset($old['blood_group']) && $old['blood_group'] == 'A+') ? 'selected' : '' ?>>A+</option>
                                                                <option value="A-" <?= (isset($old['blood_group']) && $old['blood_group'] == 'A-') ? 'selected' : '' ?>>A-</option>
                                                                <option value="B+" <?= (isset($old['blood_group']) && $old['blood_group'] == 'B+') ? 'selected' : '' ?>>B+</option>
                                                                <option value="B-" <?= (isset($old['blood_group']) && $old['blood_group'] == 'B-') ? 'selected' : '' ?>>B-</option>
                                                                <option value="AB+" <?= (isset($old['blood_group']) && $old['blood_group'] == 'AB+') ? 'selected' : '' ?>>AB+</option>
                                                                <option value="AB-" <?= (isset($old['blood_group']) && $old['blood_group'] == 'AB-') ? 'selected' : '' ?>>AB-</option>
                                                                <option value="O+" <?= (isset($old['blood_group']) && $old['blood_group'] == 'O+') ? 'selected' : '' ?>>O+</option>
                                                                <option value="O-" <?= (isset($old['blood_group']) && $old['blood_group'] == 'O-') ? 'selected' : '' ?>>O-</option>
                                                            </select>

                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Date of Joining</b>
                                                            <input name="Doj" type="date" class="form-control" value="<?= $old['doj'] ?? '' ?>">
                                                        </div>

                                                        <div class="col-md-4" id="DOA">
                                                            <b>Date of Anniversary</b>
                                                            <input name="date_of_anniversary" type="date" class="form-control" value="<?= $old['date_of_anniversary'] ?? '' ?>">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Contact No.</b>
                                                            <input name="mem_mob" type="text" class="form-control" placeholder="Enter Mobile No." required value="<?= $old['contact_no'] ?? '' ?>">
                                                        </div>

                                                        <!-- Row 4 -->
                                                        <div class="col-md-4">
                                                            <b>Alt. No.</b>
                                                            <input name="alt_no" type="text" class="form-control" placeholder="Alternate Number" value="<?= $old['alternate_no'] ?? '' ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Email ID</b>
                                                            <input name="mem_email" type="email" class="form-control" placeholder="Email Id" value="<?= $old['email'] ?? '' ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>PAN No.</b>
                                                            <input name="pan_number" type="text" class="form-control" placeholder="Enter PAN No." value="<?= $old['pan_no'] ?? '' ?>">
                                                        </div>

                                                        <!-- Row 5 -->
                                                        <div class="col-md-4">
                                                            <b>Aadhar Card No.</b>
                                                            <input name="aadhar" type="text" class="form-control" placeholder="Enter Aadhar No." required value="<?= $old['aadhar_no'] ?? '' ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Native Place</b>
                                                            <input name="native_place" type="text" class="form-control" placeholder="Native Place" value="<?= $old['native_place'] ?? '' ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Communication Address</b>
                                                            <textarea name="Address" rows="2" class="form-control" placeholder="Full Address"><?= htmlspecialchars($old['communication_address'] ?? '') ?></textarea>
                                                        </div>

                                                        <!-- Row 6 -->
                                                        <div class="col-md-4">
                                                            <b>City/Town/Village</b>
                                                            <input name="City" type="text" class="form-control" placeholder="City/Town/Village" value="<?= $old['city'] ?? '' ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Pin Code</b>
                                                            <input name="pincode" type="text" class="form-control" placeholder="Pin Code" value="<?= $old['pin_code'] ?? '' ?>">
                                                        </div>


                                                        <!-- ID & Password -->
                                                         
                                                        <?php
// DB connection

// Step 1: Sabse bada member_id fetch karo
$stmt = $pdo->query("SELECT member_id FROM adm_regist ORDER BY CAST(SUBSTRING(member_id, 5) AS UNSIGNED) DESC LIMIT 1");
$last = $stmt->fetch(PDO::FETCH_ASSOC);

// Step 2: Next member_id calculate karo
if($last) {
    // ABA/0015 -> 0015
    $number = (int)substr($last['member_id'], 4); 
    $number++; // Next number
    $new_member_id = 'ABA/' . str_pad($number, 4, '0', STR_PAD_LEFT); // ABA/0016
} else {
    $new_member_id = 'ABA/0001'; // Agar table empty ho
}
?>

<!-- HTML Input -->
<div class="col-md-4">
    <b>Employee ID</b>
    <input name="m_id" id="m_id" type="text" class="form-control" required value="<?= $old['member_id'] ?? $new_member_id ?>">
    <span id="mid_error" style="color:red;"></span>
</div>
                                                        <div class="col-md-4">
                                                            <b>Password</b>
                                                            <input name="mem_pass" id="mem_pass" type="text" class="form-control" placeholder="Enter Password" value="<?= $old['password'] ?? '' ?>" required>
                                                        </div>

                                                        <!-- File Upload -->
                                                        <!-- <div class="col-md-4">
    
                                                            <label><b>Select Proof Type</b></label>
                                                            <select class="form-control" id="proofType" name="proofType">
                                                                <option value="">-- Select Proof --</option>
                                                                <option value="aadhar">Aadhar Card</option>
                                                                <option value="pan">PAN Card</option>
                                                                <option value="passport">Passport</option>
                                                                <option value="passbook">Bank Passbook</option>
                                                            </select>
                                                        </div> -->

                                                        <div class="col-md-4">
                                                            <b>Upload Aadhar Card</b>
                                                            <?php if (!empty($old['aadhar_pdf'])): ?>
                                                                <a href="<?= $old['aadhar_pdf'] ?>" target="_blank">
                                                                    View Aadhar
                                                                </a>

                                                            <?php endif; ?>
                                                            <input name="aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload PAN Card</b>
                                                            <?php if (!empty($old['pan_pdf'])): ?>
                                                                <a href="<?= $old['pan_pdf'] ?>" target="_blank">
                                                                    View PAN Card
                                                                </a>
                                                            <?php endif; ?>
                                                            <input name="pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Bank Passbook</b>
                                                            <?php if (!empty($old['bank_passbook_pdf'])): ?>
                                                                <a href="<?= $old['bank_passbook_pdf'] ?>" target="_blank">
                                                                    View Bank Passbook
                                                                </a>

                                                            <?php endif; ?>
                                                            <input name="bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Driving License</b>
                                                            <?php if (!empty($old['driving_license_pdf'])): ?>
                                                                <a href="<?= $old['driving_license_pdf'] ?>" target="_blank">
                                                                    View Driving License
                                                                </a>
                                                            <?php endif; ?>
                                                            <input name="drivinglicense" type="file" class="form-control" accept=".pdf" id="drivinglicense" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Passport </b>
                                                            <?php if (!empty($old['passport_pdf'])): ?>
                                                                <a href="<?= $old['passport_pdf'] ?>" target="_blank">
                                                                    View Passport
                                                                </a>
                                                            <?php endif; ?>
                                                            <input name="passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Passport Size Photo </b>
                                                            <?php if (!empty($old['passport_photo'])): ?>
                                                                <a href="<?= $old['passport_photo'] ?>" target="_blank">
                                                                    View Passport Photo
                                                                </a>

                                                            <?php endif; ?>
                                                            <input name="passport_photo" type="file" class="form-control" accept="image/*" id="passport_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Signature Photo </b>
                                                            <?php if (!empty($old['signature_photo'])): ?>
                                                                <a href="<?= $old['signature_photo'] ?>" target="_blank">
                                                                    View Signature Photo
                                                                </a>

                                                            <?php endif; ?>
                                                            <input name="signature_photo" type="file" class="form-control" accept="image/*" id="signature_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload 10<sup>th</sup> Marksheet</b>
                                                            <?php if (!empty($old['tenth_pdf'])): ?>
                                                                <a href="<?= $old['tenth_pdf'] ?>" target="_blank">
                                                                    View 10<sup>th</sup> Marksheet
                                                                </a>
                                                            <?php endif; ?>
                                                            <input name="tenthmarksheet" type="file" class="form-control" accept=".pdf" id="tenthmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload 12<sup>th</sup> Marksheet</b>
                                                            <?php if (!empty($old['twelfth_pdf'])): ?>
                                                                <a href="<?= $old['twelfth_pdf'] ?>" target="_blank">
                                                                    View 12<sup>th</sup> Marksheet
                                                                </a>
                                                            <?php endif; ?>
                                                            <input name="twelvethmarksheet" type="file" class="form-control" accept=".pdf" id="twelvethmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Graduation Certificate</b>
                                                            <?php if (!empty($old['graduation_pdf'])): ?>
                                                                <a href="<?= $old['graduation_pdf'] ?>" target="_blank">
                                                                    View Graduation Certificate
                                                                </a>
                                                            <?php endif; ?>
                                                            <input name="graduationcertificate" type="file" class="form-control" accept=".pdf" id="graduationcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload PG Certificate</b>

                                                            <?php if (!empty($old['pg_pdf'])): ?>
                                                                <a href="<?= $old['pg_pdf'] ?>" target="_blank">
                                                                    View PG Certificate
                                                                </a>
                                                            <?php endif; ?>


                                                            <input name="pgcertificate" type="file" class="form-control" accept=".pdf" id="pgcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Other Documents</b>

                                                            <?php if (!empty($old['other_pdf'])): ?>
                                                                <a href="<?= $old['other_pdf'] ?>" target="_blank">
                                                                    View Other Documents
                                                                </a>
                                                            <?php endif; ?>

                                                            <input name="otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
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
                                                                        <option value="saving" <?= ($old['account_type'] ?? '') == 'saving'  ? 'selected' : '' ?>>Saving Account</option>
                                                                        <option value="current" <?= ($old['account_type'] ?? '') == 'current' ? 'selected' : '' ?>>Current Account</option>
                                                                        <option value="cc" <?= ($old['account_type'] ?? '') == 'cc'      ? 'selected' : '' ?>>Cash Credit Account</option>
                                                                        <option value="od" <?= ($old['account_type'] ?? '') == 'od'      ? 'selected' : '' ?>>Over Draft Account</option>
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



                                                        <!-- ==================== NOMINEE DETAILS ==================== -->
                                                        <div class="form-section mt-4 col-12">
                                                            <legend>NOMINEE DETAILS</legend>

                                                            <div class="row g-3">
                                                                <div class="col-md-3">
                                                                    <label><b>Nominee Name</b></label>
                                                                    <input name="nominee_name" type="text" class="form-control" value="<?= $old['nominee_name'] ?? ''  ?>">
                                                                </div>

                                                                <div class="col-md-3">
                                                                    <label><b>Relation</b></label>
                                                                    <input name="nominee_relation" type="text" class="form-control" placeholder="e.g. Father, Wife" value="<?= $old['nominee_relation'] ?? '' ?>">
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label><b>S/o, D/o, W/o</b></label>
                                                                    <input name="nominee_so_do_wo" type="text" class="form-control" value="<?= $old['nominee_so_do_wo'] ?? '' ?>">
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label><b>Date of Birth</b></label>
                                                                    <input name="nominee_dob" type="date" class="form-control" value="<?= $old['nominee_dob'] ?? ''  ?>">
                                                                </div>
                                                            </div>

                                                            <div class="row g-3 mt-2">
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Mobile No</b></label>
                                                                    <input name="nominee_mobile" type="text" class="form-control" maxlength="10" value="<?= $old['nominee_mobile'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Alternate Mobile No</b></label>
                                                                    <input name="nominee_alternate_mobile" type="text" class="form-control" maxlength="10" value="<?= $old['nominee_alternate_mobile'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Email Id</b></label>
                                                                    <input name="nominee_email" type="email" class="form-control" value="<?= $old['nominee_email'] ?? ''  ?>">
                                                                </div>
                                                            </div>

                                                            <div class="row g-3 mt-2">
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Aadhar</b></label>
                                                                    <input name="nominee_aadhar" type="text" class="form-control" maxlength="12" value="<?= $old['nominee_aadhar'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee PAN</b></label>
                                                                    <input name="nominee_pan" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" value="<?= $old['nominee_pan'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Address</b></label>
                                                                    <input name="nominee_address" type="text" class="form-control" value="<?= $old['nominee_address'] ?? ''  ?>">
                                                                </div>
                                                            </div>

                                                            <div class="row g-3 mt-2">
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee PIN Code</b></label>
                                                                    <input name="nominee_pincode" type="text" class="form-control" maxlength="6" value="<?= $old['nominee_pincode'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee State</b></label>
                                                                    <input name="nominee_state" type="text" class="form-control" value="<?= $old['nominee_state'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee District</b></label>
                                                                    <input name="nominee_district" type="text" class="form-control" value="<?= $old['nominee_district'] ?? ''  ?>">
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
                                                                    <?php if (!empty($old['nom_aadhar_pdf'])): ?>
                                                                        <a href="<?= $old['nom_aadhar_pdf'] ?>" target="_blank">
                                                                            View Aadhar
                                                                        </a>

                                                                    <?php endif; ?>
                                                                    <input name="nom_aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload PAN Card</b>
                                                                    <?php if (!empty($old['nom_pan_pdf'])): ?>
                                                                        <a href="<?= $old['nom_pan_pdf'] ?>" target="_blank">
                                                                            View PAN Card
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <input name="nom_pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Bank Passbook</b>
                                                                    <?php if (!empty($old['nom_bank_passbook_pdf'])): ?>
                                                                        <a href="<?= $old['nom_bank_passbook_pdf'] ?>" target="_blank">
                                                                            View Bank Passbook
                                                                        </a>

                                                                    <?php endif; ?>
                                                                    <input name="nom_bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Driving License</b>
                                                                    <?php if (!empty($old['nom_driving_license_pdf'])): ?>
                                                                        <a href="<?= $old['nom_driving_license_pdf'] ?>" target="_blank">
                                                                            View Driving License
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <input name="nom_drivinglicense" type="file" class="form-control" accept=".pdf" id="drivinglicense" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Passport </b>
                                                                    <?php if (!empty($old['nom_passport_pdf'])): ?>
                                                                        <a href="<?= $old['nom_passport_pdf'] ?>" target="_blank">
                                                                            View Passport
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <input name="nom_passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Passport Size Photo </b>
                                                                    <?php if (!empty($old['nom_passport_photo'])): ?>
                                                                        <a href="<?= $old['nom_passport_photo'] ?>" target="_blank">
                                                                            View Passport Photo
                                                                        </a>

                                                                    <?php endif; ?>
                                                                    <input name="nom_passport_photo" type="file" class="form-control" accept="*" id="passport_photo" require>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload 10<sup>th</sup> Marksheet</b>
                                                                    <?php if (!empty($old['nom_tenth_pdf'])): ?>
                                                                        <a href="<?= $old['nom_tenth_pdf'] ?>" target="_blank">
                                                                            View 10<sup>th</sup> Marksheet
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <input name="nom_tenthmarksheet" type="file" class="form-control" accept=".pdf" id="tenthmarksheet" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload 12<sup>th</sup> Marksheet</b>
                                                                    <?php if (!empty($old['nom_twelfth_pdf'])): ?>
                                                                        <a href="<?= $old['nom_twelfth_pdf'] ?>" target="_blank">
                                                                            View 12<sup>th</sup> Marksheet
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <input name="nom_twelvethmarksheet" type="file" class="form-control" accept=".pdf" id="twelvethmarksheet" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Graduation Certificate</b>
                                                                    <?php if (!empty($old['nom_graduation_pdf'])): ?>
                                                                        <a href="<?= $old['nom_graduation_pdf'] ?>" target="_blank">
                                                                            View Graduation Certificate
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <input name="nom_graduationcertificate" type="file" class="form-control" accept=".pdf" id="graduationcertificate" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload PG Certificate</b>

                                                                    <?php if (!empty($old['nom_pg_pdf'])): ?>
                                                                        <a href="<?= $old['nom_pg_pdf'] ?>" target="_blank">
                                                                            View PG Certificate
                                                                        </a>
                                                                    <?php endif; ?>


                                                                    <input name="nom_pgcertificate" type="file" class="form-control" accept=".pdf" id="pgcertificate" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Other Documents</b>

                                                                    <?php if (!empty($old['nom_other_pdf'])): ?>
                                                                        <a href="<?= $old['nom_other_pdf'] ?>" target="_blank">
                                                                            View Other Documents
                                                                        </a>
                                                                    <?php endif; ?>

                                                                    <input name="nom_otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                            </div>


                                                        </div>
                                                        <!-- ==================== Nominee Document Upload  start==================== -->





















                                                        <!-- ==================== Leaving Details Starts Here==================== -->

                                                        <?php if (!empty($old)): ?>
                                                            <div class="col-md-12">

                                                                <h2>Leaving Details</h2>
                                                                <hr>
                                                                <div class="row">
                                                                          <div class="col-md-6 mb-3">

                                                                    <b>Select Employee Status</b>
                                                                    <select class="form-control" id="emp_status" name="emp_status">
                                                                        <option value="">-- Select Account Type --</option>
                                                                        <option value="active" <?= ($old['emp_status'] ?? '') == 'active'  ? 'selected' : '' ?>>Active</option>
                                                                        <option value="inactive" <?= ($old['emp_status'] ?? '') == 'inactive' ? 'selected' : '' ?>>In-Active</option>

                                                                    </select>

                                                                </div>



                                                                    <div class="col-md-6 d-none mb-3 leave-fields">
    <b>Date of Leaving</b>
    <input name="d_o_l" type="date" class="form-control" value="<?= $old['d_o_l'] ?? '' ?>">
</div>

<div class="col-md-6 d-none mb-3 leave-fields">
    <b>Leaving Remarks</b>
    <textarea name="leavingremarks" class="form-control"><?= $old['d_remarks'] ?? '' ?></textarea>
</div>

                                                              
</div>

                                                            </div>
                                                        <?php endif; ?>

                                                        <!-- ==================== Leaving Details Ends Here==================== -->



                                                        <!-- Hidden DateTime -->
                                                        <div style="display:none">
                                                            <input type="text" name="d_time" value="<?php echo date('Y-m-d H:i:s'); ?>">
                                                        </div>
                                                    </div>
                                                    <!-- Submit -->
                                                    <div class="row mt-4">
                                                        <div class="col-md-12 text-center">
                                                            <?php if (!empty($old)): ?>
                                                                <button type="submit" name="btnupdate" class="btn btn-info btn-cons">Update</button>
                                                            <?php else: ?>
                                                                <button type="submit" name="btnsubmit" class="btn btn-info btn-cons">Submit</button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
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
            <!-- <script>
                $(document).ready(function() {
                    $('#sponsor_id').on('mouseleave', function() {
                        var sponsorId = $(this).val().trim();

                        if (sponsorId !== '') {
                            $.ajax({
                                url: 'registration.php',
                                type: 'GET',
                                data: {
                                    action: 'get_sponsor_name',
                                    sponsor_id: sponsorId
                                },
                                dataType: 'json',
                                success: function(response) {
                                    if (response.name) {
                                        $('#sponsor_name').val(response.name);
                                    } else if (response.error) {
                                        $('#sponsor_name').val('Not found');
                                    }
                                },
                                error: function() {
                                    $('#sponsor_name').val('Error fetching name');
                                }
                            });
                        }
                    });

                    
                });

               
            </script> -->

            <script>
$(document).ready(function(){

    function toggleLeaveFields(){
        let status = $('#emp_status').val();

        if(status === 'inactive'){
            $('.leave-fields').removeClass('d-none');
        }else{
            $('.leave-fields').addClass('d-none');
        }
    }

    // Page load par check karega (edit case ke liye)
    toggleLeaveFields();

    // Change event
    $('#emp_status').on('change', function(){
        toggleLeaveFields();
    });

});
</script>

            
<script>
$(document).ready(function() {

    function generatePassword() {

        let fullName = $('input[name="mem_name"]').val().trim();
        let aadhar = $('input[name="aadhar"]').val().replace(/\D/g, '');

        if (fullName.length < 1 || aadhar.length < 4) {
            $('#mem_pass').val('');
            return;
        }

        let firstName = fullName.split(' ')[0];

        let namePart = firstName.substring(0, 3).toLowerCase();
        namePart = namePart.charAt(0).toUpperCase() + namePart.slice(1);

        let aadharPart = aadhar.slice(-4);

        let password = namePart + '@' + aadharPart;

        $('#mem_pass').val(password);
    }

    $('input[name="mem_name"], input[name="aadhar"]').on('keyup change', generatePassword);

});
</script>


            <script>
                document.getElementById('m_id').addEventListener('input', function() {

                    let mid = this.value.trim();
                    let errorSpan = document.getElementById('mid_error');

                    if (mid === '') {
                        errorSpan.textContent = '';
                        return;
                    }

                    let formData = new FormData();
                    formData.append('check_member_id', mid);

                    fetch(window.location.href, {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.text())
                        .then(data => {
                            if (data === 'exists') {
                                errorSpan.textContent = 'Employee ID already exists';
                            } else {
                                errorSpan.textContent = '';
                            }
                        })
                        .catch(err => {
                            console.error(err);
                        });
                });
            </script>

            <script>
                document.getElementById('proofType').addEventListener('change', function() {

                    const uploadBox = document.getElementById('proofUploadBox');
                    const label = document.getElementById('proofLabel');
                    const hint = document.getElementById('proofHint');
                    const fileInput = document.getElementById('proofFile');

                    fileInput.value = ''; // reset file

                    if (!this.value) {
                        uploadBox.classList.add('d-none');
                        return;
                    }

                    uploadBox.classList.remove('d-none');

                    switch (this.value) {
                        case 'aadhar':
                            label.innerText = 'Upload Aadhar Card';
                            hint.innerText = 'Accepted: JPG, PNG, PDF (Max 2MB)';
                            break;

                        case 'pan':
                            label.innerText = 'Upload PAN Card';
                            hint.innerText = 'Accepted: JPG, PNG, PDF (Max 2MB)';
                            break;

                        case 'passport':
                            label.innerText = 'Upload Passport';
                            hint.innerText = 'Accepted: JPG, PNG, PDF (Max 2MB)';
                            break;

                        case 'passbook':
                            label.innerText = 'Upload Bank Passbook';
                            hint.innerText = 'Accepted: JPG, PNG, PDF (Max 2MB)';
                            break;
                    }
                });
            </script>
            <script>
                $(document).on('click', '#unmarried', function() {
                    $('#DOA').css('display', 'none');
                });

                $(document).on('click', '#married', function() {
                    $('#DOA').css('display', 'block');
                });
            </script>
            <script>
                function removeFile(boxId, inputId, hiddenId) {
                    document.getElementById(inputId).value = "";
                    document.getElementById(hiddenId).value = "1";
                    document.getElementById(boxId).style.display = "none";
                }
            </script>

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