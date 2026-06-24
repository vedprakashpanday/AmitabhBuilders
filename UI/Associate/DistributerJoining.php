<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// Check if Associate is logged in
if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT * FROM tbl_hire WHERE sponsor_id=? AND sponsor_pass=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

/* --------------------------------------------------------------
   1. EDIT MODE – Check if ?edit= matches logged-in $memberid
   -------------------------------------------------------------- */
$memberid = $_SESSION['sponsor_id'];
$membername = $_SESSION['sponsor_name'];

$edit_mode = false;
$edit_data = [];

if (isset($_GET['edit'])) {
    $requested_mem_sid = trim($_GET['edit']);

    // SECURITY: Only allow editing OWN profile
    if ($requested_mem_sid !== $memberid) {
        header('Location: ADistributerJoining.php');
        exit;
    }

    // Fetch own data from tbl_regist, tbl_kyc and tbl_bank_details
    $stmt = $pdo->prepare("
        SELECT r.*, k.address_proof_file, b.account_name, b.account_no, b.bank_name, b.branch, b.ifsc_code, b.account_type 
        FROM tbl_regist AS r
        LEFT JOIN tbl_kyc AS k ON r.mem_sid = k.sponsor_id
        LEFT JOIN tbl_bank_details AS b ON r.mem_sid = b.member_id
        WHERE r.mem_sid = ?
    ");
    $stmt->execute([$memberid]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($edit_data) {
        $edit_mode = true;
    } else {
        header('Location: ADistributerJoining.php');
        exit;
    }
}

// ==============================================
// 2. FORM SUBMISSION (INSERT OR UPDATE)
// ==============================================
if (isset($_POST['btnsubmit'])) {
    try {
        $pdo->beginTransaction();

        // Common Fields
        $mem_name       = mb_strtoupper(trim($_POST['mem_name'] ?? ''), 'UTF-8');
        $so_do_name     = mb_strtoupper(trim($_POST['so_do_name'] ?? ''), 'UTF-8');
        $parents_name   = mb_strtoupper(trim($_POST['parents_name'] ?? ''), 'UTF-8');
        $designation    = $_POST['designation'] ?? '';
        $gender         = $_POST['gender'] ?? '';
        $marital_status = $_POST['marital_status'] ?? '';
        $nationality    = trim($_POST['nationality'] ?? 'Indian');
        $dob            = !empty($_POST['Dob']) ? $_POST['Dob'] : null;
        $bloodgroup     = $_POST['bloodgroup'] ?? '';
        $date_of_anniversary = !empty($_POST['date_of_anniversary']) ? $_POST['date_of_anniversary'] : null;
        $mem_mob        = trim($_POST['mem_mob'] ?? '');
        $alt_no         = trim($_POST['alt_no'] ?? '');
        $mem_email      = trim($_POST['mem_email'] ?? '');
        $pan_number     = trim($_POST['pan_number'] ?? '');
        $aadhar         = trim($_POST['aadhar'] ?? '');
        $native_place   = trim($_POST['native_place'] ?? '');
        $address        = trim($_POST['Address'] ?? '');
        $city           = trim($_POST['City'] ?? '');
        $pincode        = trim($_POST['pincode'] ?? '');
        $datetime       = date('Y-m-d H:i:s');
        $date           = date('Y-m-d');
        $doj            = !empty($_POST['Doj']) ? $_POST['Doj'] : null;

        // Nominee Details
        $nominee_name             = trim($_POST['nominee_name'] ?? '');
        $nominee_relation         = trim($_POST['nominee_relation'] ?? '');
        $nominee_so_do_wo         = trim($_POST['nominee_so_do_wo'] ?? '');
        $nominee_dob              = !empty($_POST['nominee_dob']) ? $_POST['nominee_dob'] : null;
        $nominee_mobile           = trim($_POST['nominee_mobile'] ?? '');
        $nominee_alternate_mobile = trim($_POST['nominee_alternate_mobile'] ?? '');
        $nominee_email            = trim($_POST['nominee_email'] ?? '');
        $nominee_aadhar           = trim($_POST['nominee_aadhar'] ?? '');
        $nominee_pan              = trim($_POST['nominee_pan'] ?? '');
        $nominee_address          = trim($_POST['nominee_address'] ?? '');
        $nominee_pincode          = trim($_POST['nominee_pincode'] ?? '');
        $nominee_district         = trim($_POST['nominee_district'] ?? '');

        // Designations JSON
        $designations = [];
        $designations[] = ['designation' => $designation, 'date' => $date];
        $newJson = json_encode($designations, JSON_UNESCAPED_UNICODE);

        /* ================= FILE UPLOAD FUNCTIONS ================= */
        function uploadPdf($field, $dir = '../admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0 || empty($_FILES[$field]['name'])) return null;
            if (mime_content_type($_FILES[$field]['tmp_name']) !== 'application/pdf') throw new Exception("Only PDF allowed: $field");
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $name = uniqid($field . '_') . '.pdf';
            move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name);
            return $dir . $name;
        }

        function uploadPhoto($field, $dir = '../admin/member_document/')
        {
            if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0) return null;
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
            $tmp = $_FILES[$field]['tmp_name'];
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (!in_array(mime_content_type($tmp), $allowedMime)) throw new Exception("Only image files allowed");
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $name = uniqid($field . '_') . '.' . $ext;
            move_uploaded_file($tmp, $dir . $name);
            return $dir . $name;
        }

        // Uploading Files
        $aadharcard = uploadPdf('aadharcard') ?: ($edit_data['aadharcard'] ?? null);
        $pancard = uploadPdf('pancard') ?: ($edit_data['pancard'] ?? null);
        $bank_passbook_pdf = uploadPdf('bankpassbook') ?: ($edit_data['bankpassbook'] ?? null);
        $drivinglicense = uploadPdf('drivinglicense') ?: ($edit_data['drivinglicense'] ?? null);
        $passport = uploadPdf('passport') ?: ($edit_data['passport'] ?? null);
        $tenthmarksheet = uploadPdf('tenthmarksheet') ?: ($edit_data['tenthmarksheet'] ?? null);
        $twelvethmarksheet = uploadPdf('twelvethmarksheet') ?: ($edit_data['twelvethmarksheet'] ?? null);
        $graduationcertificate = uploadPdf('graduationcertificate') ?: ($edit_data['graduationcertificate'] ?? null);
        $pgcertificate = uploadPdf('pgcertificate') ?: ($edit_data['pgcertificate'] ?? null);
        $otherdoc = uploadPdf('otherdoc') ?: ($edit_data['otherdoc'] ?? null);
        $passport_photo = uploadPhoto('passport_photo') ?: ($edit_data['passport_photo'] ?? null);
        $sign = uploadPhoto('sign') ?: ($edit_data['sign'] ?? null);

        // Nominee files
        $nom_aadharcard = uploadPdf('nom_aadharcard') ?: ($edit_data['nom_aadharcard'] ?? null);
        $nom_pancard = uploadPdf('nom_pancard') ?: ($edit_data['nom_pancard'] ?? null);
        $nom_bank_passbook_pdf = uploadPdf('nom_bankpassbook') ?: ($edit_data['nom_bankpassbook'] ?? null);
        $nom_drivinglicense = uploadPdf('nom_drivinglicense') ?: ($edit_data['nom_drivinglicense'] ?? null);
        $nom_passport = uploadPdf('nom_passport') ?: ($edit_data['nom_passport'] ?? null);
        $nom_tenthmarksheet = uploadPdf('nom_tenthmarksheet') ?: ($edit_data['nom_tenthmarksheet'] ?? null);
        $nom_twelvethmarksheet = uploadPdf('nom_twelvethmarksheet') ?: ($edit_data['nom_twelvethmarksheet'] ?? null);
        $nom_graduationcertificate = uploadPdf('nom_graduationcertificate') ?: ($edit_data['nom_graduationcertificate'] ?? null);
        $nom_pgcertificate = uploadPdf('nom_pgcertificate') ?: ($edit_data['nom_pgcertificate'] ?? null);
        $nom_otherdoc = uploadPdf('nom_otherdoc') ?: ($edit_data['nom_otherdoc'] ?? null);
        $nom_passport_photo = uploadPhoto('nom_passport_photo') ?: ($edit_data['nom_passport_photo'] ?? null);

        // ==============================================
        // A. EDIT MODE (Update own profile)
        // ==============================================
        if (isset($_POST['mem_sid']) && !empty($_POST['mem_sid'])) {
            $mem_sid = $_POST['mem_sid'];

            if ($mem_sid !== $memberid) die("Unauthorized access.");

            $sql = "UPDATE tbl_regist SET 
                    m_name = ?, parents_name = ?, so_do_name = ?, gender = ?, designation = ?, date_of_birth = ?, date_of_anniversary = ?,
                    m_num = ?, m_email = ?, address = ?, city = ?, aadhar_number = ?, pan_number = ?, alt_no = ?, native_place = ?, 
                    pincode = ?, marital_status = ?, nationality = ?, blood_group = ?,
                    nominee_fullname = ?, nominee_relation = ?, nominee_so_do_wo = ?, nominee_date_of_birth = ?, nominee_contact = ?, 
                    nominee_alternate_mobile = ?, nominee_email = ?, nominee_aadhar_no = ?, nominee_pan_no = ?, nominee_address = ?, 
                    nominee_pincode = ?, nominee_district = ?, 
                    aadharcard = ?, pancard = ?, bankpassbook = ?, drivinglicense = ?, passport = ?, tenthmarksheet = ?, 
                    twelvethmarksheet = ?, graduationcertificate = ?, pgcertificate = ?, otherdoc = ?, passport_photo = ?, sign = ?,
                    nom_aadharcard = ?, nom_pancard = ?, nom_bankpassbook = ?, nom_drivinglicense = ?, nom_passport = ?, 
                    nom_tenthmarksheet = ?, nom_twelvethmarksheet = ?, nom_graduationcertificate = ?, nom_pgcertificate = ?, 
                    nom_otherdoc = ?, nom_passport_photo = ?
                    WHERE mem_sid = ?";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $mem_name,
                $parents_name,
                $so_do_name,
                $gender,
                $designation,
                $dob,
                $date_of_anniversary,
                $mem_mob,
                $mem_email,
                $address,
                $city,
                $aadhar,
                $pan_number,
                $alt_no,
                $native_place,
                $pincode,
                $marital_status,
                $nationality,
                $bloodgroup,
                $nominee_name,
                $nominee_relation,
                $nominee_so_do_wo,
                $nominee_dob,
                $nominee_mobile,
                $nominee_alternate_mobile,
                $nominee_email,
                $nominee_aadhar,
                $nominee_pan,
                $nominee_address,
                $nominee_pincode,
                $nominee_district,
                $aadharcard,
                $pancard,
                $bank_passbook_pdf,
                $drivinglicense,
                $passport,
                $tenthmarksheet,
                $twelvethmarksheet,
                $graduationcertificate,
                $pgcertificate,
                $otherdoc,
                $passport_photo,
                $sign,
                $nom_aadharcard,
                $nom_pancard,
                $nom_bank_passbook_pdf,
                $nom_drivinglicense,
                $nom_passport,
                $nom_tenthmarksheet,
                $nom_twelvethmarksheet,
                $nom_graduationcertificate,
                $nom_pgcertificate,
                $nom_otherdoc,
                $nom_passport_photo,
                $mem_sid
            ]);

            // Update Bank Details
            if (!empty($_POST['ach_name']) && !empty($_POST['ba_number'])) {
                $chkBank = $pdo->prepare("SELECT id FROM tbl_bank_details WHERE member_id = ?");
                $chkBank->execute([$mem_sid]);
                if ($chkBank->rowCount() > 0) {
                    $bankStmt = $pdo->prepare("UPDATE tbl_bank_details SET account_name=?, account_no=?, bank_name=?, branch=?, ifsc_code=?, account_type=?, updated_at=NOW() WHERE member_id=?");
                    $bankStmt->execute([$_POST['ach_name'], $_POST['ba_number'], $_POST['b_name'], $_POST['br_name'], $_POST['ifsc'], $_POST['accountType'], $mem_sid]);
                } else {
                    $bankStmt = $pdo->prepare("INSERT INTO tbl_bank_details (member_id, account_name, account_no, bank_name, branch, ifsc_code, created_at, account_type) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
                    $bankStmt->execute([$mem_sid, $_POST['ach_name'], $_POST['ba_number'], $_POST['b_name'], $_POST['br_name'], $_POST['ifsc'], $_POST['accountType']]);
                }
            }

            $pdo->commit();
            echo "<script>alert('Profile updated successfully!'); location='ADistributerJoining.php?edit={$mem_sid}';</script>";
            exit;
        }

        // ==============================================
        // B. ADD NEW MEMBER (Insert Downline)
        // ==============================================
        else {
            $m_id         = trim($_POST['m_id']);
            $sponsor_id   = $memberid;
            $sponsor_name = $membername;
            $mem_pass     = $_POST['mem_pass'];

            $pdo->prepare("INSERT INTO tbl_kyc (sponsor_id, address_proof_file) VALUES (?, ?)")->execute([$m_id, $aadharcard]);

            if (!empty($_POST['ach_name']) && !empty($_POST['ba_number'])) {
                $bankStmt = $pdo->prepare("INSERT INTO tbl_bank_details (member_id, account_name, account_no, bank_name, branch, ifsc_code, created_at, account_type) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
                $bankStmt->execute([$m_id, $_POST['ach_name'], $_POST['ba_number'], $_POST['b_name'], $_POST['br_name'], $_POST['ifsc'], $_POST['accountType']]);
            }

            $sql = "INSERT INTO tbl_regist ( sponsor_id, s_name, m_name, parents_name, so_do_name, gender, designation, date_of_birth, date_of_anniversary, m_num, m_email, m_password, date_time, address, city, aadhar_number, pan_number, mem_sid, alt_no, native_place, pincode, marital_status, nationality, designations, blood_group, status, nominee_fullname, nominee_relation, nominee_so_do_wo, nominee_date_of_birth, nominee_contact, nominee_alternate_mobile, nominee_email, nominee_aadhar_no, nominee_pan_no, nominee_address, nominee_pincode, nominee_district, nom_aadharcard, nom_pancard, nom_bankpassbook, nom_drivinglicense, nom_passport, nom_tenthmarksheet, nom_twelvethmarksheet, nom_graduationcertificate, nom_pgcertificate, nom_otherdoc, nom_passport_photo, aadharcard, pancard, bankpassbook, drivinglicense, passport, tenthmarksheet, twelvethmarksheet, graduationcertificate, pgcertificate, otherdoc, passport_photo, sign, doj ) 
            VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $sponsor_id,
                $sponsor_name,
                $mem_name,
                $parents_name,
                $so_do_name,
                $gender,
                $designation,
                $dob,
                $date_of_anniversary,
                $mem_mob,
                $mem_email,
                $mem_pass,
                $datetime,
                $address,
                $city,
                $aadhar,
                $pan_number,
                $m_id,
                $alt_no,
                $native_place,
                $pincode,
                $marital_status,
                $nationality,
                $newJson,
                $bloodgroup,
                'active',
                $nominee_name,
                $nominee_relation,
                $nominee_so_do_wo,
                $nominee_dob,
                $nominee_mobile,
                $nominee_alternate_mobile,
                $nominee_email,
                $nominee_aadhar,
                $nominee_pan,
                $nominee_address,
                $nominee_pincode,
                $nominee_district,
                $nom_aadharcard,
                $nom_pancard,
                $nom_bank_passbook_pdf,
                $nom_drivinglicense,
                $nom_passport,
                $nom_tenthmarksheet,
                $nom_twelvethmarksheet,
                $nom_graduationcertificate,
                $nom_pgcertificate,
                $nom_otherdoc,
                $nom_passport_photo,
                $aadharcard,
                $pancard,
                $bank_passbook_pdf,
                $drivinglicense,
                $passport,
                $tenthmarksheet,
                $twelvethmarksheet,
                $graduationcertificate,
                $pgcertificate,
                $otherdoc,
                $passport_photo,
                $sign,
                $doj
            ]);

            $hireStmt = $pdo->prepare("INSERT INTO tbl_hire (sponsor_id, s_name, sponsor_pass) VALUES (?, ?, ?)");
            $hireStmt->execute([$m_id, $mem_name, $mem_pass]);

            $pdo->commit();
            echo "<script> if(confirm('Success!\\nID: {$m_id}\\nPass: {$mem_pass}')){ location='ADistributerJoining.php'; } </script>";
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("<h2 class='text-danger text-center mt-5'>ERROR OCCURRED: " . $e->getMessage() . "</h2>");
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Distributor Registration</title>

    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .form-section {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f1f1;
            margin-bottom: 25px;
        }

        .section-title {
            color: #4b49ac;
            font-size: 16px;
            font-weight: 700;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
        }

        .section-title i {
            font-size: 20px;
            margin-right: 8px;
        }

        .form-label-custom {
            font-size: 11px;
            font-weight: 700;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .form-control,
        .form-select {
            border-radius: 6px;
            border: 1px solid #ced4da;
            padding: 10px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #4b49ac;
            box-shadow: 0 0 0 0.2rem rgba(75, 73, 172, 0.15);
        }

        .form-control.bg-light {
            background-color: #f8f9fa !important;
            border-color: #e9ecef;
        }

        .radio-group {
            padding-top: 8px;
        }

        .radio-group label {
            margin-right: 15px;
            font-size: 14px;
            color: #444;
            font-weight: 500;
            cursor: pointer;
        }

        .btn-edit-profile {
            background-color: #fff;
            color: #ffb700;
            border: 1px solid #ffb700;
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .btn-edit-profile:hover {
            background-color: #ffb700;
            color: #fff;
        }

        .file-link {
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 5px;
        }
    </style>
</head>

<body>
    <div class="container-scroller">
        <div class="container-fluid page-body-wrapper">

            <?php include 'associate-headersidepanel.php'; ?>

            <div class="main-panel">
                <div class="content-wrapper bg-light">
                    <div class="row justify-content-center">
                        <div class="col-lg-11 col-xl-10">

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h2 class="fw-bold text-dark m-0">
                                    <i class="mdi <?= $edit_mode ? 'mdi-account-edit' : 'mdi-account-plus' ?> text-primary me-2"></i>
                                    <?= $edit_mode ? 'Edit Member' : 'Register Member' ?>
                                </h2>
                                <!-- <?php if (!$edit_mode): ?>
                                    <a href="edit_member.php?edit=<?= urlencode($memberid) ?>" class="btn-edit-profile shadow-sm">
                                        <i class="mdi mdi-pencil me-1"></i> Edit
                                    </a>
                                <?php endif; ?> -->
                            </div>

                            <form method="post" action="" id="form1" enctype="multipart/form-data">

                                <?php if ($edit_mode): ?>
                                    <input type="hidden" name="mem_sid" value="<?= htmlspecialchars($memberid) ?>">
                                <?php endif; ?>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-account-tie"></i> <?= $edit_mode ? 'Member Details' : 'Sponsor Details' ?></div>
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <div class="form-label-custom"><?= $edit_mode ? 'Member ID' : 'Sponsor ID' ?></div>
                                            <input name="sponsor_id" type="text" class="form-control bg-light fw-bold text-primary" value="<?= htmlspecialchars($memberid) ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label-custom"><?= $edit_mode ? 'Member Name' : 'Sponsor Name' ?></div>
                                            <input name="sponsor_name" type="text" class="form-control bg-light fw-bold" value="<?= htmlspecialchars($membername) ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-card-account-details"></i> Personal Details</div>
                                    <div class="row g-4">
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Full Name</div>
                                            <input name="mem_name" id="mem_name" type="text" class="form-control" placeholder="e.g. John Doe" required value="<?= $edit_mode ? htmlspecialchars($edit_data['m_name'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Blood Group</div>
                                            <select class="form-select" id="bloodgroup" name="bloodgroup">
                                                <option value="">-- Select --</option>
                                                <?php $bg = $edit_mode ? ($edit_data['blood_group'] ?? '') : ''; ?>
                                                <option value="A+" <?= $bg == 'A+' ? 'selected' : '' ?>>A+</option>
                                                <option value="A-" <?= $bg == 'A-' ? 'selected' : '' ?>>A-</option>
                                                <option value="B+" <?= $bg == 'B+' ? 'selected' : '' ?>>B+</option>
                                                <option value="B-" <?= $bg == 'B-' ? 'selected' : '' ?>>B-</option>
                                                <option value="AB+" <?= $bg == 'AB+' ? 'selected' : '' ?>>AB+</option>
                                                <option value="AB-" <?= $bg == 'AB-' ? 'selected' : '' ?>>AB-</option>
                                                <option value="O+" <?= $bg == 'O+' ? 'selected' : '' ?>>O+</option>
                                                <option value="O-" <?= $bg == 'O-' ? 'selected' : '' ?>>O-</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">S/O, D/O, Spouse's Name</div>
                                            <input name="so_do_name" type="text" class="form-control" placeholder="Guardian Name" value="<?= $edit_mode ? htmlspecialchars($edit_data['so_do_name'] ?? '') : '' ?>">
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-label-custom">Mother's Name</div>
                                            <input name="parents_name" type="text" class="form-control" placeholder="Mother's Name" value="<?= $edit_mode ? htmlspecialchars($edit_data['parents_name'] ?? '') : '' ?>">
                                        </div>

                                        <?php
                                        $stmt = $pdo->prepare("SELECT designation FROM tbl_regist WHERE mem_sid = ?");
                                        $stmt->execute([$memberid]);
                                        $sponsor_member = $stmt->fetch(PDO::FETCH_ASSOC);
                                        if (!$sponsor_member) die("Sponsor member not found.");

                                        $sponsor_designation = trim($sponsor_member['designation']);
                                        $designation_to_level = [
                                            'Associate Member (A.M.)' => 0,
                                            'Sales Executive (S.E.)' => 1,
                                            'Senior Sales Executive (S.S.E.)' => 2,
                                            'Assistant Marketing Officer (A.M.O.)' => 3,
                                            'Marketing Officer (M.O.)' => 4,
                                            'Assistant Marketing Manager (A.M.M.)' => 5,
                                            'Marketing Manager (M.M.)' => 6,
                                            'Chief Marketing Manager (C.M.M.)' => 7,
                                            'Assistant General Manager (A.G.M.)' => 8,
                                            'Deputy General Manager (D.G.M.)' => 9,
                                            'General Manager (G.M.)' => 10,
                                            'Marketing Director (M.D.)' => 11,
                                            'Founder Member (F.M.)' => 12
                                        ];
                                        $all_designations = array_flip($designation_to_level);
                                        $sponsor_level = $designation_to_level[$sponsor_designation] ?? 0;
                                        ?>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Designation</div>
                                            <select name="designation" id="designation" class="form-select" required <?= $edit_mode ? 'disabled' : '' ?>>
                                                <option value="">-- Select Role --</option>
                                                <?php
                                                if ($edit_mode) {
                                                    echo '<option value="' . htmlspecialchars($edit_data['designation']) . '" selected>' . htmlspecialchars($edit_data['designation']) . '</option>';
                                                    echo '<input type="hidden" name="designation" value="' . htmlspecialchars($edit_data['designation']) . '">';
                                                } else {
                                                    for ($lvl = 0; $lvl < $sponsor_level; $lvl++) {
                                                        echo '<option value="' . $all_designations[$lvl] . '">' . $all_designations[$lvl] . '</option>';
                                                    }
                                                }
                                                ?>
                                            </select>
                                            <?php if (!$edit_mode && $sponsor_level <= 1): ?>
                                                <small class="text-danger fw-bold mt-1 d-block">No lower rank available.</small>
                                            <?php endif; ?>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-label-custom">Gender</div>
                                            <div class="radio-group">
                                                <?php $g = $edit_mode ? ($edit_data['gender'] ?? '') : ''; ?>
                                                <label><input type="radio" name="gender" value="Male" <?= $g == 'Male' ? 'checked' : '' ?>> Male</label>
                                                <label><input type="radio" name="gender" value="Female" <?= $g == 'Female' ? 'checked' : '' ?>> Female</label>
                                                <label><input type="radio" name="gender" value="Others" <?= $g == 'Others' ? 'checked' : '' ?>> Others</label>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-label-custom">Marital Status</div>
                                            <div class="radio-group">
                                                <?php $ms = $edit_mode ? ($edit_data['marital_status'] ?? '') : ''; ?>
                                                <label><input type="radio" name="marital_status" id="married" value="Married" <?= $ms == 'Married' ? 'checked' : '' ?>> Married</label>
                                                <label><input type="radio" name="marital_status" id="unmarried" value="Unmarried" <?= $ms == 'Unmarried' ? 'checked' : '' ?>> Unmarried</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nationality</div>
                                            <input name="nationality" type="text" class="form-control" value="<?= $edit_mode ? htmlspecialchars($edit_data['nationality'] ?? 'Indian') : 'Indian' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Date of Birth</div>
                                            <input name="Dob" type="date" class="form-control" value="<?= $edit_mode ? ($edit_data['date_of_birth'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Date of Joining</div>
                                            <input name="Doj" type="date" class="form-control" value="<?= $edit_mode ? ($edit_data['doj'] ?? '') : '' ?>" <?= $edit_mode ? 'readonly' : '' ?>>
                                        </div>
                                        <div class="col-md-4" id="DOA" style="<?= $ms == 'Unmarried' ? 'display:none;' : '' ?>">
                                            <div class="form-label-custom">Date of Anniversary</div>
                                            <input name="date_of_anniversary" type="date" class="form-control" value="<?= $edit_mode ? ($edit_data['date_of_anniversary'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Contact No.</div>
                                            <input name="mem_mob" type="text" class="form-control" placeholder="10-digit number" required value="<?= $edit_mode ? htmlspecialchars($edit_data['m_num'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Alternate No.</div>
                                            <input name="alt_no" type="text" class="form-control" placeholder="Optional" value="<?= $edit_mode ? htmlspecialchars($edit_data['alt_no'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Email Address</div>
                                            <input name="mem_email" type="email" class="form-control" placeholder="user@example.com" value="<?= $edit_mode ? htmlspecialchars($edit_data['m_email'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">PAN Number</div>
                                            <input name="pan_number" type="text" class="form-control" placeholder="ABCDE1234F" style="text-transform:uppercase;" value="<?= $edit_mode ? htmlspecialchars($edit_data['pan_number'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Aadhar Number</div>
                                            <input name="aadhar" id="aadhar" type="text" class="form-control" placeholder="12-digit number" required value="<?= $edit_mode ? htmlspecialchars($edit_data['aadhar_number'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Native Place</div>
                                            <input name="native_place" type="text" class="form-control" placeholder="Hometown" value="<?= $edit_mode ? htmlspecialchars($edit_data['native_place'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-label-custom">Communication Address</div>
                                            <textarea name="Address" rows="2" class="form-control" placeholder="Full residential address"><?= $edit_mode ? htmlspecialchars($edit_data['address'] ?? '') : '' ?></textarea>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">City/Town/Village</div>
                                            <input name="City" type="text" class="form-control" placeholder="City name" value="<?= $edit_mode ? htmlspecialchars($edit_data['city'] ?? '') : '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Pin Code</div>
                                            <input name="pincode" type="text" class="form-control" placeholder="6-digit PIN" value="<?= $edit_mode ? htmlspecialchars($edit_data['pincode'] ?? '') : '' ?>">
                                        </div>

                                        <?php if (!$edit_mode):
                                            $stmt = $pdo->query("SELECT mem_sid FROM tbl_regist ORDER BY CAST(SUBSTRING(mem_sid, 5) AS UNSIGNED) DESC LIMIT 1");
                                            $last = $stmt->fetch(PDO::FETCH_ASSOC);
                                            $new_member_id = $last ? 'ABM/' . str_pad((int)substr($last['mem_sid'], 5) + 1, 5, '0', STR_PAD_LEFT) : 'ABM/00001';
                                        ?>
                                            <div class="col-md-4"></div>
                                            <div class="col-md-4">
                                                <div class="form-label-custom text-danger">Generated Member ID</div>
                                                <input name="m_id" type="text" class="form-control bg-light fw-bold text-danger border-danger" value="<?= $new_member_id ?>" required readonly>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-label-custom text-danger">Auto-Generated Password</div>
                                                <input name="mem_pass" id="mem_pass" type="text" class="form-control bg-light fw-bold text-danger border-danger" placeholder="Will generate automatically" required readonly>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-bank"></i> Bank Details</div>
                                    <div class="row g-4">
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Account Holder Name</div>
                                            <input name="ach_name" type="text" class="form-control" placeholder="As per bank records" value="<?= htmlspecialchars($edit_data['account_name'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Account Number</div>
                                            <input name="ba_number" type="text" class="form-control" placeholder="A/C Number" value="<?= htmlspecialchars($edit_data['account_no'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Account Type</div>
                                            <select class="form-select" name="accountType">
                                                <option value="">-- Select Type --</option>
                                                <?php $at = $edit_data['account_type'] ?? ''; ?>
                                                <option value="saving" <?= $at == 'saving' ? 'selected' : '' ?>>Saving Account</option>
                                                <option value="current" <?= $at == 'current' ? 'selected' : '' ?>>Current Account</option>
                                                <option value="cc" <?= $at == 'cc' ? 'selected' : '' ?>>Cash Credit Account</option>
                                                <option value="od" <?= $at == 'od' ? 'selected' : '' ?>>Over Draft Account</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Bank Name</div>
                                            <input name="b_name" type="text" class="form-control" placeholder="e.g. State Bank of India" value="<?= htmlspecialchars($edit_data['bank_name'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Branch Name</div>
                                            <input name="br_name" type="text" class="form-control" placeholder="Branch location" value="<?= htmlspecialchars($edit_data['branch'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">IFSC Code</div>
                                            <input name="ifsc" type="text" class="form-control" placeholder="e.g. SBIN000XXXX" value="<?= htmlspecialchars($edit_data['ifsc_code'] ?? '') ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-account-multiple"></i> Nominee Details</div>
                                    <div class="row g-4">
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Nominee Name</div>
                                            <input name="nominee_name" type="text" class="form-control" placeholder="Full Name" value="<?= htmlspecialchars($edit_data['nominee_fullname'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Relation</div>
                                            <input name="nominee_relation" type="text" class="form-control" placeholder="e.g. Wife, Son" value="<?= htmlspecialchars($edit_data['nominee_relation'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">S/o, D/o, W/o</div>
                                            <input name="nominee_so_do_wo" type="text" class="form-control" placeholder="Guardian Name" value="<?= htmlspecialchars($edit_data['nominee_so_do_wo'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Date of Birth</div>
                                            <input name="nominee_dob" type="date" class="form-control" value="<?= $edit_data['nominee_date_of_birth'] ?? '' ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee Mobile No</div>
                                            <input name="nominee_mobile" type="text" class="form-control" maxlength="10" placeholder="10-digit number" value="<?= htmlspecialchars($edit_data['nominee_contact'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Alternate Mobile No</div>
                                            <input name="nominee_alternate_mobile" type="text" class="form-control" maxlength="10" placeholder="Optional" value="<?= htmlspecialchars($edit_data['nominee_alternate_mobile'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee Email Id</div>
                                            <input name="nominee_email" type="email" class="form-control" placeholder="Email Address" value="<?= htmlspecialchars($edit_data['nominee_email'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee Aadhar</div>
                                            <input name="nominee_aadhar" type="text" class="form-control" maxlength="12" placeholder="12-digit number" value="<?= htmlspecialchars($edit_data['nominee_aadhar_no'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee PAN</div>
                                            <input name="nominee_pan" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" placeholder="ABCDE1234F" value="<?= htmlspecialchars($edit_data['nominee_pan_no'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee PIN Code</div>
                                            <input name="nominee_pincode" type="text" class="form-control" maxlength="6" placeholder="6-digit PIN" value="<?= htmlspecialchars($edit_data['nominee_pincode'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label-custom">Nominee Address</div>
                                            <input name="nominee_address" type="text" class="form-control" placeholder="Full residential address" value="<?= htmlspecialchars($edit_data['nominee_address'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label-custom">Nominee District</div>
                                            <input name="nominee_district" type="text" class="form-control" placeholder="District name" value="<?= htmlspecialchars($edit_data['nominee_district'] ?? '') ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-file-document-box-multiple"></i> Upload Documents</div>

                                    <h6 class="fw-bold mb-3 text-dark">Personal Documents</h6>
                                    <div class="row g-4 mb-4">
                                        <?php
                                        $docs = [
                                            ['aadharcard', 'Aadhar Card'],
                                            ['pancard', 'PAN Card'],
                                            ['bankpassbook', 'Bank Passbook'],
                                            ['drivinglicense', 'Driving License'],
                                            ['passport', 'Passport'],
                                            ['tenthmarksheet', '10th Marksheet'],
                                            ['twelvethmarksheet', '12th Marksheet'],
                                            ['graduationcertificate', 'Graduation Cert'],
                                            ['pgcertificate', 'PG Cert'],
                                            ['otherdoc', 'Other Docs']
                                        ];
                                        foreach ($docs as $doc): ?>
                                            <div class="col-md-3">
                                                <div class="form-label-custom"><?= $doc[1] ?> (PDF)</div>
                                                <input name="<?= $doc[0] ?>" type="file" class="form-control form-control-sm" accept=".pdf">
                                                <?php if ($edit_mode && !empty($edit_data[$doc[0]])): ?>
                                                    <a href="<?= $edit_data[$doc[0]] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View File</a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Passport Photo (IMG)</div>
                                            <input name="passport_photo" type="file" class="form-control form-control-sm" accept="image/*">
                                            <?php if ($edit_mode && !empty($edit_data['passport_photo'])): ?>
                                                <a href="<?= $edit_data['passport_photo'] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View File</a>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Signature (IMG)</div>
                                            <input name="sign" type="file" class="form-control form-control-sm" accept="image/*">
                                            <?php if ($edit_mode && !empty($edit_data['sign'])): ?>
                                                <a href="<?= $edit_data['sign'] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View File</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <hr class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Nominee Documents</h6>
                                    <div class="row g-4">
                                        <?php
                                        $nom_docs = [
                                            ['nom_aadharcard', 'Nom. Aadhar'],
                                            ['nom_pancard', 'Nom. PAN'],
                                            ['nom_bankpassbook', 'Nom. Passbook'],
                                            ['nom_drivinglicense', 'Nom. License'],
                                            ['nom_passport', 'Nom. Passport'],
                                            ['nom_tenthmarksheet', 'Nom. 10th Marksheet'],
                                            ['nom_twelvethmarksheet', 'Nom. 12th Marksheet'],
                                            ['nom_graduationcertificate', 'Nom. Graduation'],
                                            ['nom_pgcertificate', 'Nom. PG Cert'],
                                            ['nom_otherdoc', 'Nom. Other Docs']
                                        ];
                                        foreach ($nom_docs as $ndoc): ?>
                                            <div class="col-md-3">
                                                <div class="form-label-custom"><?= $ndoc[1] ?> (PDF)</div>
                                                <input name="<?= $ndoc[0] ?>" type="file" class="form-control form-control-sm" accept=".pdf">
                                                <?php if ($edit_mode && !empty($edit_data[$ndoc[0]])): ?>
                                                    <a href="<?= $edit_data[$ndoc[0]] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View File</a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Nominee Photo (IMG)</div>
                                            <input name="nom_passport_photo" type="file" class="form-control form-control-sm" accept="image/*">
                                            <?php if ($edit_mode && !empty($edit_data['nom_passport_photo'])): ?>
                                                <a href="<?= $edit_data['nom_passport_photo'] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View File</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-center mt-5 mb-5">
                                    <button type="submit" name="btnsubmit" class="btn btn-primary btn-lg px-5 py-3 shadow fw-bold" style="font-size: 16px; border-radius: 30px;">
                                        <?= $edit_mode ? '<i class="mdi mdi-content-save"></i> Update Profile Securely' : 'Register Member ' ?>
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
                <?php include 'associate-footer.php'; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            // Auto Password Generation Logic (Only for New Registration)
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

            // Bind keyup only if #mem_pass exists (not edit mode)
            if ($('#mem_pass').length) {
                $('input[name="mem_name"], input[name="aadhar"]').on('keyup change', generatePassword);
            }

            // Marital Status Toggle Date of Anniversary
            $(document).on('change', 'input[name="marital_status"]', function() {
                if ($(this).val() === 'Unmarried') {
                    $('#DOA').hide();
                } else {
                    $('#DOA').show();
                }
            });
        });
    </script>
</body>

</html>