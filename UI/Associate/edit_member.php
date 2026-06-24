<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in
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
    header('Location: ../../login.php'); 
    exit();
}

$logged_in_sponsor_id = $_SESSION['sponsor_id'];
$logged_in_sponsor_name = $_SESSION['sponsor_name'];

/* =======================================================
   🔥 AJAX: GET DESIGNATIONS BASED ON LOGGED-IN USER
   ======================================================= */
if (isset($_GET['get_designations'])) {
    $sponsor_id = trim($_GET['sponsor_id'] ?? '');
    if (empty($sponsor_id)) {
        echo json_encode(['options' => '<option value="">-- Select Designation --</option>']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT designation FROM tbl_regist WHERE mem_sid = ?");
    $stmt->execute([$sponsor_id]);
    $sponsor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sponsor) {
        echo json_encode(['options' => '<option value="">-- Error: Sponsor not found --</option>']);
        exit;
    }

    $sponsor_designation = trim($sponsor['designation']);

    $designation_to_level = [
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
        'Founder Member (F.M.)' => 12,
    ];

    $all_designations = array_flip($designation_to_level);
    $sponsor_level = $designation_to_level[$sponsor_designation] ?? 0;

    if ($sponsor_level === 0) {
        echo json_encode(['options' => '<option value="">-- Invalid sponsor designation --</option>']);
        exit;
    }

    $options = '<option value="">-- Select Designation --</option>';
    for ($level = 1; $level < $sponsor_level; $level++) {
        $name = $all_designations[$level];
        $options .= "<option value=\"$name\">$name</option>";
    }
    if ($sponsor_level == 1) {
        $options .= '<option disabled>(No lower rank available)</option>';
    }

    echo json_encode(['options' => $options]);
    exit;
}

/* =======================================================
   🔥 CLEAR FILE LOGIC (DELETE UPLOADED DOC)
   ======================================================= */
if(isset($_GET['clear']) && !empty($_GET['edit'])){
    $id = $_GET['edit'];
    $clearKey = $_GET['clear'];

    if($id !== $logged_in_sponsor_id) {
        die("Unauthorized file deletion.");
    }

    $allowedFiles = [
        'aadhar' => 'aadharcard', 'pan' => 'pancard', 'bank' => 'bankpassbook', 'dl' => 'drivinglicense',
        'passport' => 'passport', 'tenthmarksheet' => 'tenthmarksheet', 'twelvethmarksheet' => 'twelvethmarksheet',
        'graduationcertificate' => 'graduationcertificate', 'pgcertificate' => 'pgcertificate', 'otherdoc' => 'otherdoc',
        'passport_photo' => 'passport_photo', 'signature' => 'sign',
        'nom_aadhar' => 'nom_aadharcard', 'nom_pancard' => 'nom_pancard', 'nom_bankpassbook' => 'nom_bankpassbook',
        'nom_drivinglicense' => 'nom_drivinglicense', 'nom_passport' => 'nom_passport', 'nom_passport_photo' => 'nom_passport_photo',
        'nom_tenthmarksheet' => 'nom_tenthmarksheet', 'nom_twelvethmarksheet' => 'nom_twelvethmarksheet',
        'nom_graduationcertificate' => 'nom_graduationcertificate', 'nom_pgcertificate' => 'nom_pgcertificate', 'nom_otherdoc' => 'nom_otherdoc'
    ];

    if(array_key_exists($clearKey, $allowedFiles)){
        $columnName = $allowedFiles[$clearKey];
        try{
            $stmt = $pdo->prepare("SELECT $columnName FROM tbl_regist WHERE mem_sid = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if(!empty($row[$columnName]) && file_exists($row[$columnName])){
                unlink($row[$columnName]); 
            }
            $update = $pdo->prepare("UPDATE tbl_regist SET $columnName = NULL WHERE mem_sid = ?");
            $update->execute([$id]);

            header("Location: Editprofile.php?edit=".$id);
            exit;
        }catch(PDOException $e){ echo $e->getMessage(); exit; }
    }
}

/* =======================================================
   🔥 CHECK EDIT MODE OR ADD MODE (WITH COLLATION FIX)
   ======================================================= */
$edit_mode = false;
$customers = [];

if (isset($_GET['edit'])) {
    $requested_mem_sid = trim($_GET['edit']);
    
    // 🔥 SQL FIX: Added COLLATE to both ON and WHERE clause to fix the Collation Mismatch Error
    $stmt = $pdo->prepare("
        SELECT cd.*, bd.bank_name, bd.branch, bd.ifsc_code, bd.account_no, bd.account_name, bd.account_type
        FROM tbl_regist cd
        LEFT JOIN tbl_bank_details bd ON cd.mem_sid COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci 
        WHERE cd.mem_sid COLLATE utf8mb4_general_ci = ? LIMIT 1
    ");
    $stmt->execute([$requested_mem_sid]);
    $customers = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($customers) {
        $edit_mode = true;
    }
}

/* =======================================================
   🔥 FORM SUBMIT LOGIC (INSERT OR UPDATE)
   ======================================================= */
if (isset($_POST['btnsubmit']) || isset($_POST['btnupdate'])) {
    try {
        $pdo->beginTransaction();

        $m_id           = trim($_POST['m_id']);
        $sponsor_id     = trim($_POST['sponsor_id']);
        $sponsor_name   = trim($_POST['sponsor_name']);
        $mem_name       = trim($_POST['mem_name']);
        $so_do_name     = trim($_POST['so_do_name'] ?? '');
        $parents_name   = trim($_POST['parents_name'] ?? '');
        $designation    = $_POST['designation'] ?? null;
        $gender         = $_POST['gender'] ?? null;
        $marital_status = $_POST['marital_status'] ?? null;
        $nationality    = trim($_POST['nationality'] ?? 'Indian');
        $dob            = !empty($_POST['Dob']) ? $_POST['Dob'] : null;
        $doj            = !empty($_POST['Doj']) ? $_POST['Doj'] : null;
        $date_of_anniversary = !empty($_POST['date_of_anniversary']) ? $_POST['date_of_anniversary'] : null;
        $blood_group    = $_POST['bloodgroup'] ?? null;
        $mem_mob        = trim($_POST['mem_mob']);
        $alt_no         = trim($_POST['alt_no'] ?? '');
        $mem_email      = trim($_POST['mem_email'] ?? '');
        $pan_number     = trim($_POST['pan_number'] ?? '');
        $aadhar         = trim($_POST['aadhar']);
        $native_place   = trim($_POST['native_place'] ?? '');
        $address        = trim($_POST['Address'] ?? '');
        $city           = trim($_POST['City'] ?? '');
        $pincode        = trim($_POST['pincode'] ?? '');
        $mem_pass       = $_POST['mem_pass'];
        $datetime       = date('Y-m-d H:i:s');
        $date           = date('Y-m-d');

        // Nominee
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

        $designations = json_encode([['designation' => $designation, 'date' => $date]], JSON_UNESCAPED_UNICODE);

        /* ================= FILE FUNCTION ================= */
        function uploadReplace($field, $oldFile, $dir='../admin/member_document/'){
            if(!isset($_FILES[$field]) || $_FILES[$field]['error']!=0) return $oldFile;
            if(!is_dir($dir)) mkdir($dir,0777,true);
            $ext=strtolower(pathinfo($_FILES[$field]['name'],PATHINFO_EXTENSION));
            $name=uniqid($field.'_').'.'.$ext;
            move_uploaded_file($_FILES[$field]['tmp_name'],$dir.$name);
            if($oldFile && file_exists($oldFile)) unlink($oldFile);
            return $dir.$name;
        }

        // Processing Files
        $aadharcard = uploadReplace('aadharcard', $customers['aadharcard'] ?? null);
        $pancard = uploadReplace('pancard', $customers['pancard'] ?? null);
        $bankpassbook = uploadReplace('bankpassbook', $customers['bankpassbook'] ?? null);
        $passport_photo = uploadReplace('passport_photo', $customers['passport_photo'] ?? null);
        $driving_license = uploadReplace('drivinglicense', $customers['drivinglicense'] ?? null);
        $passport = uploadReplace('passport', $customers['passport'] ?? null);
        $tenthmarksheet = uploadReplace('tenthmarksheet', $customers['tenthmarksheet'] ?? null);
        $twelvethmarksheet = uploadReplace('twelvethmarksheet', $customers['twelvethmarksheet'] ?? null);
        $graduationcertificate = uploadReplace('graduationcertificate', $customers['graduationcertificate'] ?? null);
        $pgcertificate = uploadReplace('pgcertificate', $customers['pgcertificate'] ?? null);
        $otherdoc = uploadReplace('otherdoc', $customers['otherdoc'] ?? null);
        $sign = uploadReplace('sign', $customers['sign'] ?? null);

        $nom_aadharcard = uploadReplace('nom_aadharcard', $customers['nom_aadharcard'] ?? null);
        $nom_pancard = uploadReplace('nom_pancard', $customers['nom_pancard'] ?? null);
        $nom_passport_photo = uploadReplace('nom_passport_photo', $customers['nom_passport_photo'] ?? null);
        $nom_bankpassbook = uploadReplace('nom_bankpassbook', $customers['nom_bankpassbook'] ?? null);
        $nom_drivinglicense = uploadReplace('nom_drivinglicense', $customers['nom_drivinglicense'] ?? null);
        $nom_passport = uploadReplace('nom_passport', $customers['nom_passport'] ?? null);
        $nom_tenthmarksheet = uploadReplace('nom_tenthmarksheet', $customers['nom_tenthmarksheet'] ?? null);
        $nom_twelvethmarksheet = uploadReplace('nom_twelvethmarksheet', $customers['nom_twelvethmarksheet'] ?? null);
        $nom_graduationcertificate = uploadReplace('nom_graduationcertificate', $customers['nom_graduationcertificate'] ?? null);
        $nom_pgcertificate = uploadReplace('nom_pgcertificate', $customers['nom_pgcertificate'] ?? null);
        $nom_otherdoc = uploadReplace('nom_otherdoc', $customers['nom_otherdoc'] ?? null);

        if (isset($_POST['btnupdate'])) {
            // ================= UPDATE (EDIT MODE) =================
            $stmt = $pdo->prepare("UPDATE tbl_regist SET
                sponsor_id=?, s_name=?, m_name=?, parents_name=?, so_do_name=?, gender=?, designation=?,
                date_of_birth=?, date_of_anniversary=?, m_num=?, m_email=?, m_password=?, address=?, city=?,
                aadhar_number=?, pan_number=?, alt_no=?, native_place=?, pincode=?, marital_status=?, nationality=?,
                designations=?, blood_group=?, nominee_fullname=?, nominee_relation=?, nominee_so_do_wo=?, nominee_date_of_birth=?, nominee_contact=?,
                nominee_alternate_mobile=?, nominee_email=?, nominee_aadhar_no=?, nominee_pan_no=?, nominee_address=?,
                nominee_pincode=?, nominee_district=?, aadharcard=?, pancard=?, bankpassbook=?, passport_photo=?,drivinglicense=?, passport=?, tenthmarksheet=?, twelvethmarksheet=?, graduationcertificate=?, pgcertificate=?, otherdoc=?,sign=?,
                nom_aadharcard=?, nom_pancard=?, nom_passport_photo=?,nom_bankpassbook=?, nom_drivinglicense=?, nom_passport=?, nom_tenthmarksheet=?, nom_twelvethmarksheet=?, nom_graduationcertificate=?, nom_pgcertificate=?, nom_otherdoc=?,
                d_o_l=?, leavingremarks=?, status=?, doj=?, date_time=?
                WHERE mem_sid=?");

            $stmt->execute([
                $sponsor_id,$sponsor_name,$mem_name,$parents_name,$so_do_name,$gender,$designation,
                $dob,$date_of_anniversary,$mem_mob,$mem_email,$mem_pass,$address,$city,
                $aadhar,$pan_number,$alt_no,$native_place,$pincode,$marital_status,$nationality,
                $designations,$blood_group,$nominee_name,$nominee_relation,$nominee_so_do_wo,$nominee_dob,$nominee_mobile,
                $nominee_alternate_mobile,$nominee_email,$nominee_aadhar,$nominee_pan,$nominee_address,
                $nominee_pincode,$nominee_district,$aadharcard,$pancard,$bankpassbook,$passport_photo,$driving_license,$passport,$tenthmarksheet,$twelvethmarksheet,$graduationcertificate,$pgcertificate,$otherdoc,$sign,
                $nom_aadharcard,$nom_pancard,$nom_passport_photo,$nom_bankpassbook,$nom_drivinglicense,$nom_passport,$nom_tenthmarksheet,$nom_twelvethmarksheet,$nom_graduationcertificate,$nom_pgcertificate,$nom_otherdoc,
                !empty($_POST['d_o_l'])?$_POST['d_o_l']:null, $_POST['leavingremarks']??"", $_POST['status']??"", $doj, $datetime, $m_id
            ]);

            // Bank Update
            $check=$pdo->prepare("SELECT id FROM tbl_bank_details WHERE member_id=?");
            $check->execute([$m_id]);
            if($check->rowCount()>0){
                $pdo->prepare("UPDATE tbl_bank_details SET account_name=?,account_no=?,bank_name=?,branch=?,ifsc_code=?,account_type=? WHERE member_id=?")
                ->execute([$_POST['ach_name'],$_POST['ba_number'],$_POST['b_name'],$_POST['br_name'],$_POST['ifsc'],$_POST['accountType'],$m_id]);
            }else{
                $pdo->prepare("INSERT INTO tbl_bank_details (member_id,account_name,account_no,bank_name,branch,ifsc_code,account_type,created_at) VALUES (?,?,?,?,?,?,?,NOW())")
                ->execute([$m_id,$_POST['ach_name'],$_POST['ba_number'],$_POST['b_name'],$_POST['br_name'],$_POST['ifsc'],$_POST['accountType']]);
            }

            // KYC & Hire Updates
            $pdo->prepare("UPDATE tbl_kyc SET address_proof_file=? WHERE sponsor_id=?")->execute([$aadharcard,$m_id]);
            $pdo->prepare("UPDATE tbl_hire SET s_name=?, sponsor_pass=? WHERE sponsor_id=?")->execute([$mem_name,$mem_pass,$m_id]);

            $pdo->commit();
            echo "<script>alert('Profile updated successfully!');location='Editprofile.php?edit={$m_id}';</script>";

        } else {
            // ================= INSERT (ADD MODE) =================
            $pdo->prepare("INSERT INTO tbl_kyc (sponsor_id, address_proof_file) VALUES (?, ?)")->execute([$m_id, $aadharcard]);

            if(!empty($_POST['ach_name']) && !empty($_POST['ba_number'])) {
                $bankStmt = $pdo->prepare("INSERT INTO tbl_bank_details (member_id, account_name, account_no, bank_name, branch, ifsc_code, created_at, account_type) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
                $bankStmt->execute([$m_id, $_POST['ach_name'], $_POST['ba_number'], $_POST['b_name'], $_POST['br_name'], $_POST['ifsc'], $_POST['accountType']]);
            }

            $sql = "INSERT INTO tbl_regist ( sponsor_id, s_name, m_name, parents_name, so_do_name, gender, designation, date_of_birth, date_of_anniversary, m_num, m_email, m_password, date_time, address, city, aadhar_number, pan_number, mem_sid, alt_no, native_place, pincode, marital_status, nationality, designations, blood_group, status, nominee_fullname, nominee_relation, nominee_so_do_wo, nominee_date_of_birth, nominee_contact, nominee_alternate_mobile, nominee_email, nominee_aadhar_no, nominee_pan_no, nominee_address, nominee_pincode, nominee_district, nom_aadharcard, nom_pancard, nom_bankpassbook, nom_drivinglicense, nom_passport, nom_tenthmarksheet, nom_twelvethmarksheet, nom_graduationcertificate, nom_pgcertificate, nom_otherdoc, nom_passport_photo, aadharcard, pancard, bankpassbook, drivinglicense, passport, tenthmarksheet, twelvethmarksheet, graduationcertificate, pgcertificate, otherdoc, passport_photo, sign, doj ) 
            VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $sponsor_id, $sponsor_name, $mem_name, $parents_name, $so_do_name, $gender, $designation, $dob, $date_of_anniversary, 
                $mem_mob, $mem_email, $mem_pass, $datetime, $address, $city, $aadhar, $pan_number, $m_id, $alt_no, $native_place, 
                $pincode, $marital_status, $nationality, $newJson, $blood_group, 'active', 
                $nominee_name, $nominee_relation, $nominee_so_do_wo, $nominee_dob, $nominee_mobile, $nominee_alternate_mobile, 
                $nominee_email, $nominee_aadhar, $nominee_pan, $nominee_address, $nominee_pincode, $nominee_district, 
                $nom_aadharcard, $nom_pancard, $nom_bankpassbook, $nom_drivinglicense, $nom_passport, $nom_tenthmarksheet, 
                $nom_twelvethmarksheet, $nom_graduationcertificate, $nom_pgcertificate, $nom_otherdoc, $nom_passport_photo, 
                $aadharcard, $pancard, $bankpassbook, $driving_license, $passport, $tenthmarksheet, $twelvethmarksheet, 
                $graduationcertificate, $pgcertificate, $otherdoc, $passport_photo, $sign, $doj
            ]);

            $hireStmt = $pdo->prepare("INSERT INTO tbl_hire (sponsor_id, s_name, sponsor_pass) VALUES (?, ?, ?)");
            $hireStmt->execute([$m_id, $mem_name, $mem_pass]);

            $pdo->commit();
            echo "<script> if(confirm('Success!\\nID: {$m_id}\\nPass: {$mem_pass}')){ location='Editprofile.php'; } </script>";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("<h2 class='text-danger text-center mt-5'>ERROR: " . $e->getMessage() . "</h2>");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Member Management</title>
    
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
            background: #ffffff; padding: 25px 30px; border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f1f1f1; margin-bottom: 25px;
        }
        .section-title { 
            color: #4b49ac; font-size: 16px; font-weight: 700; border-bottom: 2px solid #e9ecef; 
            padding-bottom: 10px; margin-bottom: 25px; display: flex; align-items: center;
        }
        .section-title i { font-size: 20px; margin-right: 8px; }
        
        .form-label-custom { 
            font-size: 11px; font-weight: 700; color: #6c757d; text-transform: uppercase; 
            letter-spacing: 0.5px; margin-bottom: 6px;
        }
        .form-control, .form-select {
            border-radius: 6px; border: 1px solid #ced4da; padding: 10px 15px; font-size: 14px;
        }
        .form-control:focus, .form-select:focus { border-color: #4b49ac; box-shadow: 0 0 0 0.2rem rgba(75, 73, 172, 0.15); }
        .form-control.bg-light { background-color: #f8f9fa !important; border-color: #e9ecef; }
        
        .radio-group { padding-top: 8px; }
        .radio-group label { margin-right: 15px; font-size: 14px; color: #444; font-weight: 500; cursor: pointer; }
        
        .btn-edit-profile {
            background-color: #fff; color: #ffb700; border: 1px solid #ffb700;
            border-radius: 50px; padding: 8px 20px; font-weight: 700; font-size: 13px; transition: all 0.3s ease;
        }
        .btn-edit-profile:hover { background-color: #ffb700; color: #fff; }
        
        .file-link { font-size: 12px; font-weight: 600; display: inline-block; margin-top: 5px; }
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
                                    <?= $edit_mode ? 'Update Member Profile' : 'Register Downline Member' ?>
                                </h2>
                                <?php if (!$edit_mode): ?>
                                    <a href="ADistributerJoining.php?edit=<?= urlencode($logged_in_sponsor_id) ?>" class="btn-edit-profile shadow-sm">
                                        <i class="mdi mdi-pencil me-1"></i> View My Profile
                                    </a>
                                <?php endif; ?>
                            </div>

                            <form method="post" action="" id="form1" enctype="multipart/form-data">
                                
                                <?php if ($edit_mode): ?>
                                    <input type="hidden" name="mem_sid" value="<?= htmlspecialchars($customers['mem_sid']) ?>">
                                <?php endif; ?>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-account-tie"></i> <?= $edit_mode ? 'Sponsor Details' : 'Sponsor Details' ?></div>
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <div class="form-label-custom">Sponsor ID</div>
                                            <input name="sponsor_id" id="sponsor_id" type="text" class="form-control fw-bold" 
                                                value="<?= $edit_mode ? htmlspecialchars($customers['sponsor_id']) : htmlspecialchars($logged_in_sponsor_id) ?>" 
                                                <?= $edit_mode ? 'readonly bg-light' : 'required' ?>>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label-custom">Sponsor Name</div>
                                            <input name="sponsor_name" id="sponsor_name" type="text" class="form-control bg-light fw-bold" 
                                                value="<?= $edit_mode ? htmlspecialchars($customers['s_name']) : htmlspecialchars($logged_in_sponsor_name) ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-card-account-details"></i> Personal Details</div>
                                    <div class="row g-4">
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Full Name</div>
                                            <input name="mem_name" id="mem_name" type="text" class="form-control" placeholder="Enter Full Name" required value="<?= $edit_mode ? htmlspecialchars($customers['m_name'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Blood Group</div>
                                            <select class="form-select" id="bloodgroup" name="bloodgroup" readonly>
                                                <option value="">-- Select Blood Group --</option>
                                                <?php $bg = $edit_mode ? ($customers['blood_group'] ?? '') : ''; ?>
                                                <option value="A+" <?= $bg=='A+'?'selected':'' ?>>A+</option>
                                                <option value="A-" <?= $bg=='A-'?'selected':'' ?>>A-</option>
                                                <option value="B+" <?= $bg=='B+'?'selected':'' ?>>B+</option>
                                                <option value="B-" <?= $bg=='B-'?'selected':'' ?>>B-</option>
                                                <option value="AB+" <?= $bg=='AB+'?'selected':'' ?>>AB+</option>
                                                <option value="AB-" <?= $bg=='AB-'?'selected':'' ?>>AB-</option>
                                                <option value="O+" <?= $bg=='O+'?'selected':'' ?>>O+</option>
                                                <option value="O-" <?= $bg=='O-'?'selected':'' ?>>O-</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">S/O, D/O, Spouse's Name</div>
                                            <input name="so_do_name" type="text" class="form-control" placeholder="Guardian Name" value="<?= $edit_mode ? htmlspecialchars($customers['so_do_name'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Mother's Name</div>
                                            <input name="parents_name" type="text" class="form-control" placeholder="Mother's Name" value="<?= $edit_mode ? htmlspecialchars($customers['parents_name'] ?? '') : '' ?>" readonly>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-label-custom">Designation</div>
                                            <select name="designation" id="designation" class="form-select" required data-selected="<?= $edit_mode ? htmlspecialchars($customers['designation'] ?? '') : '' ?>" <?= $edit_mode ? 'disabled' : '' ?> readonly>
                                                <option value="">-- Select Designation --</option>
                                            </select>
                                            <?php if($edit_mode): ?>
                                                <input type="hidden" name="designation" value="<?= htmlspecialchars($customers['designation'] ?? '') ?>">
                                            <?php endif; ?>
                                            <div id="loading" class="text-muted small mt-1" style="display:none;">Loading ranks...</div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-label-custom">Gender</div>
                                            <div class="radio-group">
                                                <?php $g = $edit_mode ? ($customers['gender'] ?? '') : ''; ?>
                                                <label><input type="radio" name="gender" value="Male" <?= $g=='Male'?'checked':'' ?> readonly> Male</label>
                                                <label><input type="radio" name="gender" value="Female" <?= $g=='Female'?'checked':'' ?> readonly> Female</label>
                                                <label><input type="radio" name="gender" value="Others" <?= $g=='Others'?'checked':'' ?> readonly> Others</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Marital Status</div>
                                            <div class="radio-group">
                                                <?php $ms = $edit_mode ? ($customers['marital_status'] ?? '') : ''; ?>
                                                <label><input type="radio" name="marital_status" id="married" value="Married" <?= $ms=='Married'?'checked':'' ?> readonly> Married</label>
                                                <label><input type="radio" name="marital_status" id="unmarried" value="Unmarried" <?= $ms=='Unmarried'?'checked':'' ?> readonly> Unmarried</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nationality</div>
                                            <input name="nationality" type="text" class="form-control" value="<?= $edit_mode ? htmlspecialchars($customers['nationality'] ?? 'Indian') : 'Indian' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Date of Birth</div>
                                            <input name="Dob" type="date" class="form-control" value="<?= $edit_mode ? ($customers['date_of_birth'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Date of Joining</div>
                                            <input name="Doj" type="date" class="form-control" value="<?= $edit_mode ? ($customers['doj'] ?? '') : '' ?>" <?= $edit_mode ? 'readonly bg-light' : '' ?> readonly>
                                        </div>
                                        <div class="col-md-4" id="DOA" style="<?= $ms=='Unmarried' ? 'display:none;' : '' ?>">
                                            <div class="form-label-custom">Date of Anniversary</div>
                                            <input name="date_of_anniversary" type="date" class="form-control" value="<?= $edit_mode ? ($customers['date_of_anniversary'] ?? '') : '' ?>" readonly>
                                        </div>
                                       
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Email ID</div>
                                            <input name="mem_email" type="email" class="form-control" placeholder="Email Id" value="<?= $edit_mode ? htmlspecialchars($customers['m_email'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">PAN No.</div>
                                            <input name="pan_number" type="text" class="form-control" placeholder="PAN No." style="text-transform:uppercase;" value="<?= $edit_mode ? htmlspecialchars($customers['pan_number'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Aadhar Card No.</div>
                                            <input name="aadhar" id="aadhar" type="text" class="form-control" placeholder="Aadhar No." required value="<?= $edit_mode ? htmlspecialchars($customers['aadhar_number'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Native Place</div>
                                            <input name="native_place" type="text" class="form-control" placeholder="Native Place" value="<?= $edit_mode ? htmlspecialchars($customers['native_place'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-label-custom">Communication Address</div>
                                            <textarea name="Address" rows="2" class="form-control" placeholder="Full Address" readonly><?= $edit_mode ? htmlspecialchars($customers['address'] ?? '') : '' ?></textarea>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">City/Town/Village</div>
                                            <input name="City" type="text" class="form-control" placeholder="City" value="<?= $edit_mode ? htmlspecialchars($customers['city'] ?? '') : '' ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Pin Code</div>
                                            <input name="pincode" type="text" class="form-control" placeholder="Pin Code" value="<?= $edit_mode ? htmlspecialchars($customers['pincode'] ?? '') : '' ?>" readonly>
                                        </div>

                                        <?php if (!$edit_mode): 
                                            $stmt = $pdo->query("SELECT mem_sid FROM tbl_regist ORDER BY CAST(SUBSTRING(mem_sid, 5) AS UNSIGNED) DESC LIMIT 1");
                                            $last = $stmt->fetch(PDO::FETCH_ASSOC);
                                            $new_member_id = $last ? 'ABM/' . str_pad((int)substr($last['mem_sid'], 5) + 1, 5, '0', STR_PAD_LEFT) : 'ABM/00001';
                                        ?>
                                            <div class="col-md-4"></div>
                                            <div class="col-md-4">
                                                <div class="form-label-custom text-danger">Generated Member ID</div>
                                                <input name="m_id" type="text" class="form-control bg-light text-danger fw-bold" value="<?= $new_member_id ?>" required readonly>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-label-custom text-danger">Auto-Generated Password</div>
                                                <input name="mem_pass" id="mem_pass" type="text" class="form-control bg-light text-danger fw-bold" placeholder="Auto Generate" required readonly>
                                            </div>
                                        <?php else: ?>
                                            <div class="col-md-4">
                                                <div class="form-label-custom">Member ID</div>
                                                <input name="m_id" type="text" class="form-control bg-light fw-bold" value="<?= htmlspecialchars($customers['mem_sid'] ?? '') ?>" readonly>
                                            </div>
                                           
                                        <?php endif; ?>
                                    </div>
                                </div>

                               

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-account-multiple"></i> Nominee Details</div>
                                    <div class="row g-4">
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Nominee Name</div>
                                            <input name="nominee_name" type="text" class="form-control" value="<?= htmlspecialchars($customers['nominee_fullname'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Relation</div>
                                            <input name="nominee_relation" type="text" class="form-control" value="<?= htmlspecialchars($customers['nominee_relation'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">S/o, D/o, W/o</div>
                                            <input name="nominee_so_do_wo" type="text" class="form-control" value="<?= htmlspecialchars($customers['nominee_so_do_wo'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Date of Birth</div>
                                            <input name="nominee_dob" type="date" class="form-control" value="<?= $customers['nominee_date_of_birth'] ?? '' ?>" readonly>
                                        </div>
                                       
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee Email Id</div>
                                            <input name="nominee_email" type="email" class="form-control" value="<?= htmlspecialchars($customers['nominee_email'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee Aadhar</div>
                                            <input name="nominee_aadhar" type="text" class="form-control" maxlength="12" value="<?= htmlspecialchars($customers['nominee_aadhar_no'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee PAN</div>
                                            <input name="nominee_pan" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" value="<?= htmlspecialchars($customers['nominee_pan_no'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-label-custom">Nominee PIN Code</div>
                                            <input name="nominee_pincode" type="text" class="form-control" maxlength="6" value="<?= htmlspecialchars($customers['nominee_pincode'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label-custom">Nominee Address</div>
                                            <input name="nominee_address" type="text" class="form-control" value="<?= htmlspecialchars($customers['nominee_address'] ?? '') ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label-custom">Nominee District</div>
                                            <input name="nominee_district" type="text" class="form-control" value="<?= htmlspecialchars($customers['nominee_district'] ?? '') ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="section-title"><i class="mdi mdi-file-document-box-multiple"></i> Upload Documents</div>
                                    
                                    <h6 class="fw-bold mb-3 text-dark">Personal Documents</h6>
                                    <div class="row g-4 mb-4">
                                        <?php 
                                        $docs = [
                                            ['aadharcard', 'Aadhar Card', 'aadhar'], ['pancard', 'PAN Card', 'pan'], ['bankpassbook', 'Bank Passbook', 'bank'],
                                            ['drivinglicense', 'Driving License', 'dl'], ['passport', 'Passport', 'passport'], ['tenthmarksheet', '10th Marksheet', 'tenthmarksheet'],
                                            ['twelvethmarksheet', '12th Marksheet', 'twelvethmarksheet'], ['graduationcertificate', 'Graduation Cert', 'graduationcertificate'],
                                            ['pgcertificate', 'PG Cert', 'pgcertificate'], ['otherdoc', 'Other Docs', 'otherdoc']
                                        ];
                                        foreach($docs as $doc): ?>
                                            <div class="col-md-3">
                                                <div class="form-label-custom"><?= $doc[1] ?></div>
                                                <input name="<?= $doc[0] ?>" type="file" class="form-control form-control-sm" accept=".pdf" readonly>
                                                <?php if ($edit_mode && !empty($customers[$doc[0]])): ?>
                                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                                        <a href="<?= $customers[$doc[0]] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View</a>
                                                        <a href="?edit=<?= $_GET['edit'] ?>&clear=<?= $doc[2] ?>" class="file-link text-danger" onclick="return confirm('Delete this file?')"><i class="mdi mdi-delete"></i> Clear</a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Passport Photo</div>
                                            <input name="passport_photo" type="file" class="form-control form-control-sm" accept="image/*" readonly>
                                            <?php if ($edit_mode && !empty($customers['passport_photo'])): ?>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <a href="<?= $customers['passport_photo'] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View</a>
                                                    <a href="?edit=<?= $_GET['edit'] ?>&clear=passport_photo" class="file-link text-danger" onclick="return confirm('Delete this file?')"><i class="mdi mdi-delete"></i> Clear</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Signature</div>
                                            <input name="sign" type="file" class="form-control form-control-sm" accept="image/*" readonly>
                                            <?php if ($edit_mode && !empty($customers['sign'])): ?>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <a href="<?= $customers['sign'] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View</a>
                                                    <a href="?edit=<?= $_GET['edit'] ?>&clear=signature" class="file-link text-danger" onclick="return confirm('Delete this file?')"><i class="mdi mdi-delete"></i> Clear</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <hr class="mb-4">
                                    <h6 class="fw-bold mb-3 text-dark">Nominee Documents</h6>
                                    <div class="row g-4">
                                        <?php 
                                        $nom_docs = [
                                            ['nom_aadharcard', 'Nom. Aadhar', 'nom_aadhar'], ['nom_pancard', 'Nom. PAN', 'nom_pancard'], ['nom_bankpassbook', 'Nom. Passbook', 'nom_bankpassbook'],
                                            ['nom_drivinglicense', 'Nom. License', 'nom_drivinglicense'], ['nom_passport', 'Nom. Passport', 'nom_passport'], ['nom_tenthmarksheet', 'Nom. 10th', 'nom_tenthmarksheet'],
                                            ['nom_twelvethmarksheet', 'Nom. 12th', 'nom_twelvethmarksheet'], ['nom_graduationcertificate', 'Nom. Graduation', 'nom_graduationcertificate'],
                                            ['nom_pgcertificate', 'Nom. PG Cert', 'nom_pgcertificate'], ['nom_otherdoc', 'Nom. Other Docs', 'nom_otherdoc']
                                        ];
                                        foreach($nom_docs as $ndoc): ?>
                                            <div class="col-md-3">
                                                <div class="form-label-custom"><?= $ndoc[1] ?></div>
                                                <input name="<?= $ndoc[0] ?>" type="file" class="form-control form-control-sm" accept=".pdf" readonly>
                                                <?php if ($edit_mode && !empty($customers[$ndoc[0]])): ?>
                                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                                        <a href="<?= $customers[$ndoc[0]] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View</a>
                                                        <a href="?edit=<?= $_GET['edit'] ?>&clear=<?= $ndoc[2] ?>" class="file-link text-danger" onclick="return confirm('Delete this file?')"><i class="mdi mdi-delete"></i> Clear</a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="col-md-3">
                                            <div class="form-label-custom">Nominee Photo</div>
                                            <input name="nom_passport_photo" type="file" class="form-control form-control-sm" accept="image/*" readonly>
                                            <?php if ($edit_mode && !empty($customers['nom_passport_photo'])): ?>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <a href="<?= $customers['nom_passport_photo'] ?>" target="_blank" class="file-link text-success"><i class="mdi mdi-eye"></i> View</a>
                                                    <a href="?edit=<?= $_GET['edit'] ?>&clear=nom_passport_photo" class="file-link text-danger" onclick="return confirm('Delete this file?')"><i class="mdi mdi-delete"></i> Clear</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($edit_mode): ?>
                                <div class="form-section bg-white border border-danger">
                                    <div class="section-title text-danger border-danger"><i class="mdi mdi-account-remove"></i> Leaving Details</div>
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <div class="form-label-custom text-danger">Select Member's Status</div>
                                            <select class="form-select border-danger" id="emp_status" name="status" readonly>
                                                <option value="active" <?= ($customers['status'] ?? '') == 'active'  ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= ($customers['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>In-Active</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 d-none leave-fields">
                                            <div class="form-label-custom text-danger">Date of Leaving</div>
                                            <input name="d_o_l" type="date" class="form-control border-danger" value="<?= $customers['d_o_l'] ?? '' ?>" readonly>
                                        </div>
                                        <div class="col-md-12 d-none leave-fields">
                                            <div class="form-label-custom text-danger">Leaving Remarks</div>
                                            <textarea name="leavingremarks" class="form-control border-danger" rows="2" readonly><?= $customers['leavingremarks'] ?? '' ?></textarea>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- <div class="text-center mt-5 mb-5">
                                    <button type="submit" name="<?= $edit_mode ? 'btnupdate' : 'btnsubmit' ?>" class="btn <?= $edit_mode ? 'btn-success' : 'btn-primary' ?> btn-lg px-5 py-3 shadow fw-bold" style="font-size: 16px; border-radius: 30px;">
                                        <?= $edit_mode ? '<i class="mdi mdi-content-save me-1"></i> Update Profile Securely' : '<i class="mdi mdi-account-check me-1"></i> Register Member Now' ?>
                                    </button>
                                </div> -->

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
            
            // 1. Auto Password Generation (Only when not editing)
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
                $('#mem_pass').val(namePart + '@' + aadharPart);
            }

            if ($('#mem_pass').length && !$('#mem_pass').attr('value')) {
                $('input[name="mem_name"], input[name="aadhar"]').on('keyup change', generatePassword);
            }

            // 2. Marital Status Toggle Date of Anniversary
            $(document).on('change', 'input[name="marital_status"]', function() {
                if ($(this).val() === 'Unmarried') {
                    $('#DOA').hide();
                } else {
                    $('#DOA').show();
                }
            });

            // 3. Leaving Details Toggle
            function toggleLeaveFields(){
                if($('#emp_status').val() === 'inactive'){
                    $('.leave-fields').removeClass('d-none');
                } else {
                    $('.leave-fields').addClass('d-none');
                }
            }
            if ($('#emp_status').length) {
                toggleLeaveFields();
                $('#emp_status').on('change', toggleLeaveFields);
            }

            // 4. Designation Fetch Logic
            const sponsorIdInput = document.getElementById('sponsor_id');
            const selectDesig = document.getElementById('designation');

            function fetchDesignations(sponsorId) {
                const selectedValue = selectDesig.getAttribute('data-selected');
                document.getElementById('loading').style.display = 'block';
                selectDesig.innerHTML = '<option value="">-- Loading... --</option>';

                fetch(`?get_designations=1&sponsor_id=${encodeURIComponent(sponsorId)}`)
                    .then(res => res.json())
                    .then(data => {
                        selectDesig.innerHTML = data.options;
                        if (selectedValue) { selectDesig.value = selectedValue; }
                        document.getElementById('loading').style.display = 'none';
                    })
                    .catch(() => {
                        selectDesig.innerHTML = '<option value="">-- Error --</option>';
                        document.getElementById('loading').style.display = 'none';
                    });
            }

            // Fetch on page load
            if (sponsorIdInput && sponsorIdInput.value.trim().length >= 5) {
                fetchDesignations(sponsorIdInput.value.trim());
            }

        });
    </script>
</body>
</html>