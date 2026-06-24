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


if(isset($_GET['clear']) && !empty($_GET['id'])){

    $id = $_GET['id'];
    $clearKey = $_GET['clear'];

    // 🔥 Allowed columns mapping (security ke liye)
    $allowedFiles = [

        'aadhar' => 'aadharcard',
        'pan' => 'pancard',
        'bank' => 'bankpassbook',
        'dl' => 'drivinglicense',
        'passport' => 'passport',
        'tenthmarksheet' => 'tenthmarksheet',
        'twelvethmarksheet' => 'twelvethmarksheet',
        'graduationcertificate' => 'graduationcertificate',
        'pgcertificate' => 'pgcertificate',
        'otherdoc' => 'otherdoc',
        'passport_photo' => 'passport_photo',
        'signature' => 'sign',

        // nominee
        'nom_aadhar' => 'nom_aadhar',
        'nom_pancard' => 'nom_pancard',
        'nom_bankpassbook' => 'nom_bankpassbook',
        'nom_drivinglicense' => 'nom_drivinglicense',
        'nom_passport' => 'nom_passport',
        'nom_passport_photo' => 'nom_passport_photo',
        'nom_tenthmarksheet' => 'nom_tenthmarksheet',
        'nom_twelvethmarksheet' => 'nom_twelvethmarksheet',
        'nom_graduationcertificate' => 'nom_graduationcertificate',
        'nom_pgcertificate' => 'nom_pgcertificate',
        'nom_otherdoc' => 'nom_otherdoc',
    ];

    // Agar invalid key aaye to stop
    if(!array_key_exists($clearKey, $allowedFiles)){
        die("Invalid file type");
    }

    $columnName = $allowedFiles[$clearKey];

    try{

        // 🔹 Pehle file path nikalo
        $stmt = $pdo->prepare("SELECT $columnName FROM tbl_regist WHERE mem_sid = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!empty($row[$columnName]) && file_exists($row[$columnName])){
            unlink($row[$columnName]); // folder se delete
        }

        // 🔹 DB me NULL karo
        $update = $pdo->prepare("UPDATE tbl_regist SET $columnName = NULL WHERE mem_sid = ?");
        $update->execute([$id]);

        header("Location: edit_member.php?member_id=".$id);
        exit;

    }catch(PDOException $e){
        echo $e->getMessage();
        exit;
    }
}

if (isset($_POST['btnupdate'])) {

try {

    $pdo->beginTransaction();

/* ===================== STORE ALL VARIABLES FIRST ===================== */

    $m_id           = trim($_POST['m_id']);
    $sponsor_id     = trim($_POST['sponsor_id']);
    $sponsor_name   = trim($_POST['sponsor_name']);
    $mem_name       = trim($_POST['mem_name']);
    $so_do_name     = trim($_POST['so_do_name']);
    $parents_name   = trim($_POST['parents_name']);
    $designation    = $_POST['designation'] ?? null;
    $gender         = $_POST['gender'] ?? null;
    $marital_status = $_POST['marital_status'] ?? null;
    $nationality    = trim($_POST['nationality'] ?? null);

    $dob  = !empty($_POST['Dob']) ? $_POST['Dob'] : null;
    $doj  = !empty($_POST['Doj']) ? $_POST['Doj'] : null;

    $date_of_anniversary = !empty($_POST['date_of_anniversary']) ? $_POST['date_of_anniversary'] : null;

    $blood_group = $_POST['bloodgroup'] ?? null;

    $mem_mob      = trim($_POST['mem_mob']);
    $alt_no       = trim($_POST['alt_no']);
    $mem_email    = trim($_POST['mem_email']);
    $pan_number   = trim($_POST['pan_number']);
    $aadhar       = trim($_POST['aadhar']);
    $native_place = trim($_POST['native_place']);
    $address      = trim($_POST['Address']);
    $city         = trim($_POST['City']);
    $pincode      = trim($_POST['pincode']);
    $mem_pass     = $_POST['mem_pass'];

    $datetime = date('Y-m-d H:i:s');
    $date     = date('Y-m-d');

    /* ================= NOMINEE ================= */

    $nominee_name = trim($_POST['nominee_name']);
    $nominee_relation = trim($_POST['nominee_relation']);
    $nominee_so_do_wo = trim($_POST['nominee_so_do_wo']);
    $nominee_dob = !empty($_POST['nominee_dob']) ? $_POST['nominee_dob'] : null;
    $nominee_mobile = trim($_POST['nominee_mobile']);
    $nominee_alternate_mobile = trim($_POST['nominee_alternate_mobile']);
    $nominee_email = trim($_POST['nominee_email']);
    $nominee_aadhar = trim($_POST['nominee_aadhar']);
    $nominee_pan = trim($_POST['nominee_pan']);
    $nominee_address = trim($_POST['nominee_address']);
    $nominee_pincode = trim($_POST['nominee_pincode']);
    $nominee_district = trim($_POST['nominee_district']);

    $designations = json_encode([[
        'designation' => $designation,
        'date' => $date
    ]], JSON_UNESCAPED_UNICODE);

/* ================= FETCH OLD FILE PATHS ================= */

    $customers = $pdo->prepare("SELECT * FROM tbl_regist WHERE mem_sid=?");
    $customers->execute([$m_id]);
    $customersData = $customers->fetch(PDO::FETCH_ASSOC);

    if(!$customersData){
        throw new Exception("Member not found");
    }

/* ================= FILE FUNCTION ================= */

function uploadReplace($field,$customersFile,$dir='member_document/'){
    if(!isset($_FILES[$field]) || $_FILES[$field]['error']!=0){
        return $customersFile;
    }
    if(!is_dir($dir)){ mkdir($dir,0777,true); }
    $ext=strtolower(pathinfo($_FILES[$field]['name'],PATHINFO_EXTENSION));
    $name=uniqid($field.'_').'.'.$ext;
    move_uploaded_file($_FILES[$field]['tmp_name'],$dir.$name);
    if($customersFile && file_exists($customersFile)){ unlink($customersFile); }
    return $dir.$name;
}

/* ================= FILES ================= */

    $aadharcard = uploadReplace('aadharcard',$customersData['aadharcard']);
    $pancard = uploadReplace('pancard',$customersData['pancard']);
    $bankpassbook = uploadReplace('bankpassbook',$customersData['bankpassbook']);
    $passport_photo = uploadReplace('passport_photo',$customersData['passport_photo']);
    $driving_license = uploadReplace('drivinglicense',$customersData['drivinglicense']);
    $passport = uploadReplace('passport',$customersData['passport']);
    $tenthmarksheet = uploadReplace('tenthmarksheet',$customersData['tenthmarksheet']);
    $twelvethmarksheet = uploadReplace('twelvethmarksheet',$customersData['twelvethmarksheet']);
    $graduationcertificate = uploadReplace('graduationcertificate',$customersData['graduationcertificate']);
    $pgcertificate = uploadReplace('pgcertificate',$customersData['pgcertificate']);
    $otherdoc = uploadReplace('otherdoc',$customersData['otherdoc']);
    $sign= uploadReplace('sign',$customersData['sign']);







    $nom_aadharcard = uploadReplace('nom_aadharcard',$customersData['nom_aadharcard']);
    $nom_pancard = uploadReplace('nom_pancard',$customersData['nom_pancard']);
    $nom_passport_photo = uploadReplace('nom_passport_photo',$customersData['nom_passport_photo']);
    $nom_bankpassbook = uploadReplace('nom_bankpassbook',$customersData['nom_bankpassbook']);
    $nom_drivinglicense = uploadReplace('nom_drivinglicense',$customersData['nom_drivinglicense']);
    $nom_passport = uploadReplace('nom_passport',$customersData['nom_passport']);
    $nom_tenthmarksheet = uploadReplace('nom_tenthmarksheet',$customersData['nom_tenthmarksheet']);
    $nom_twelvethmarksheet = uploadReplace('nom_twelvethmarksheet',$customersData['nom_twelvethmarksheet']);
    $nom_graduationcertificate = uploadReplace('nom_graduationcertificate',$customersData['nom_graduationcertificate']);
    $nom_pgcertificate = uploadReplace('nom_pgcertificate',$customersData['nom_pgcertificate']);
    $nom_otherdoc = uploadReplace('nom_otherdoc',$customersData['nom_otherdoc']);


/* ================= UPDATE tbl_regist ================= */

    $stmt = $pdo->prepare("UPDATE tbl_regist SET
        sponsor_id=?, s_name=?, m_name=?, parents_name=?, so_do_name=?, gender=?, designation=?,
        date_of_birth=?, date_of_anniversary=?, m_num=?, m_email=?, m_password=?, address=?, city=?,
        aadhar_number=?, pan_number=?, alt_no=?, native_place=?, pincode=?, marital_status=?, nationality=?,
        designations=?, blood_group=?,

        nominee_fullname=?, nominee_relation=?, nominee_so_do_wo=?, nominee_date_of_birth=?, nominee_contact=?,
        nominee_alternate_mobile=?, nominee_email=?, nominee_aadhar_no=?, nominee_pan_no=?, nominee_address=?,
        nominee_pincode=?, nominee_district=?,

        aadharcard=?, pancard=?, bankpassbook=?, passport_photo=?,drivinglicense=?, passport=?, tenthmarksheet=?, twelvethmarksheet=?, graduationcertificate=?, pgcertificate=?, otherdoc=?,sign=?,

        nom_aadharcard=?, nom_pancard=?, nom_passport_photo=?,nom_bankpassbook=?, nom_drivinglicense=?, nom_passport=?, nom_tenthmarksheet=?, nom_twelvethmarksheet=?, nom_graduationcertificate=?, nom_pgcertificate=?, nom_otherdoc=?,

        d_o_l=?,
        leavingremarks=?,
        status=?,
        doj=?,
        

        date_time=?

        WHERE mem_sid=?");

    $stmt->execute([
        $sponsor_id,$sponsor_name,$mem_name,$parents_name,$so_do_name,$gender,$designation,
        $dob,$date_of_anniversary,$mem_mob,$mem_email,$mem_pass,$address,$city,
        $aadhar,$pan_number,$alt_no,$native_place,$pincode,$marital_status,$nationality,
        $designations,$blood_group,

        $nominee_name,$nominee_relation,$nominee_so_do_wo,$nominee_dob,$nominee_mobile,
        $nominee_alternate_mobile,$nominee_email,$nominee_aadhar,$nominee_pan,$nominee_address,
        $nominee_pincode,$nominee_district,

        $aadharcard,$pancard,$bankpassbook,$passport_photo,$driving_license,$passport,$tenthmarksheet,$twelvethmarksheet,$graduationcertificate,$pgcertificate,$otherdoc,$sign,

        $nom_aadharcard,$nom_pancard,$nom_passport_photo,$nom_bankpassbook,$nom_drivinglicense,$nom_passport,$nom_tenthmarksheet,$nom_twelvethmarksheet,$nom_graduationcertificate,$nom_pgcertificate,
        
        $nom_otherdoc,
        !empty($_POST['d_o_l'])?$_POST['d_o_l']:null,
        $_POST['leavingremarks']??"",
        $_POST['status']??"",
        $doj,

        $datetime,
        $m_id
    ]);

/* ================= BANK UPDATE ================= */

$check=$pdo->prepare("SELECT id FROM tbl_bank_details WHERE member_id=?");
$check->execute([$m_id]);

if($check->rowCount()>0){
    $pdo->prepare("UPDATE tbl_bank_details SET
        account_name=?,account_no=?,bank_name=?,branch=?,ifsc_code=?,account_type=?
        WHERE member_id=?")
    ->execute([
        $_POST['ach_name'],$_POST['ba_number'],$_POST['b_name'],
        $_POST['br_name'],$_POST['ifsc'],$_POST['accountType'],$m_id
    ]);
}else{
    $pdo->prepare("INSERT INTO tbl_bank_details
        (member_id,account_name,account_no,bank_name,branch,ifsc_code,account_type,created_at)
        VALUES (?,?,?,?,?,?,?,NOW())")
    ->execute([
        $m_id,$_POST['ach_name'],$_POST['ba_number'],$_POST['b_name'],
        $_POST['br_name'],$_POST['ifsc'],$_POST['accountType']
    ]);
}

/* ================= KYC UPDATE ================= */

$pdo->prepare("UPDATE tbl_kyc SET address_proof_file=? WHERE sponsor_id=?")
    ->execute([$aadharcard,$m_id]);

/* ================= HIRE UPDATE ================= */

$pdo->prepare("UPDATE tbl_hire SET s_name=?, sponsor_pass=? WHERE sponsor_id=?")
    ->execute([$mem_name,$mem_pass,$m_id]);

/* ================= COMMIT ================= */

    $pdo->commit();

    echo "<script>alert('FULL UPDATE SUCCESSFUL');location='Editprofile.php';</script>";

} catch (Exception $e) {

    $pdo->rollBack();
    echo "<pre>".$e->getMessage()."</pre>";
}

exit;
}




// AJAX: Get allowed designations based on sponsor
if (isset($_GET['get_designations'])) {
    $sponsor_id = trim($_GET['sponsor_id'] ?? '');
    if (empty($sponsor_id)) {
        echo json_encode(['options' => '<option value="">-- Select Designation --</option><option disabled>No Sponsor ID</option>']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT designation FROM tbl_regist WHERE mem_sid = ?");
    $stmt->execute([$sponsor_id]);
    $sponsor = $stmt->fetch(PDO::FETCH_ASSOC); 

    if (!$sponsor) {
        echo json_encode(['options' => '<option value="">-- Select Designation --</option>
                                            <option value="Sales Executive (S.E.)">Sales Executive (S.E.)</option>
                                            <option value="Senior Sales Executive (S.S.E.)">Senior Sales Executive (S.S.E.)</option>
                                            <option value="Assistant Marketing Officer (A.M.O.)">Assistant Marketing Officer (A.M.O.)</option>
                                            <option value="Marketing Officer (M.O.)">Marketing Officer (M.O.)</option>
                                            <option value="Assistant Marketing Manager (A.M.M.)">Assistant Marketing Manager (A.M.M.)</option>
                                            <option value="Marketing Manager (M.M.)">Marketing Manager (M.M.)</option>
                                            <option value="Chief Marketing Manager (C.M.M.)">Chief Marketing Manager (C.M.M.)</option>
                                            <option value="Assistant General Manager (A.G.M.)">Assistant General Manager (A.G.M.)</option>
                                            <option value="Deputy General Manager (D.G.M.)">Deputy General Manager (D.G.M.)</option>
                                            <option value="General Manager (G.M.)">General Manager (G.M.)</option>
                                            <option value="Marketing Director (M.D.)">Marketing Director (M.D.)</option>
                                            <option value="Founder Member (F.M.)">Founder Member (F.M.)</option>
                                            
                                            
                                            ']);
        exit;
    }

    $sponsor_designation = trim($sponsor['designation']);

    // Level mapping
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

    $all_designations = array_flip($designation_to_level); // level => name

    $sponsor_level = $designation_to_level[$sponsor_designation] ?? 0;
    if ($sponsor_level === 0) {
        echo json_encode(['options' => '<option value="">-- Select Designation --</option><option disabled>Invalid sponsor designation</option>']);
        exit;
    }

    // Build allowed options (equal or lower than sponsor)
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



/* ================= FETCH DATA ================= */
$stmt = $pdo->prepare("
SELECT 
cd.*,
bd.bank_name,
bd.branch,
bd.ifsc_code,
bd.account_no,
bd.account_name,
bd.account_type
FROM tbl_regist cd
LEFT JOIN tbl_bank_details bd ON cd.mem_sid COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci 
where cd.mem_sid=?

ORDER BY cd.id DESC
");

$stmt->execute([$_GET['member_id'] ?? '']);
$customers = $stmt->fetch(PDO::FETCH_ASSOC);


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


                <?php include 'adminheadersidepanel.php'; ?>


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
                                            <form method="post" action="" id="form1" enctype="multipart/form-data">
                                                <div style="background:#fff;padding:30px;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f;">
                                                    <h2>Update Member</h2>
                                                    <hr>

                                                    <!-- Sponsor Details -->
                                                    <div class="row">
                                                        <legend>Sponsor Details</legend>
                                                        <div class="col-md-4">
                                                            <b>Enter Sponsor Id</b>
                                                            <input name="sponsor_id" type="text" id="sponsor_id" class="form-control"
                                                                value="<?php echo $customers['sponsor_id'] ?? 'JV000001'; ?>"
                                                                placeholder="e.g. JV000001" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Sponsor Name</b>
                                                            <input name="sponsor_name" type="text" id="sponsor_name" value="<?php echo $customers['s_name'] ?? ''; ?>" readonly class="form-control">
                                                        </div>
                                                    </div>

                                                    <!-- Personal Details - EXACTLY AS IN PICTURE -->
                                                    <div class="row mt-3">
                                                        <legend>Personal Details</legend>

                                                        <!-- Row 1 -->
                                                        <div class="col-md-4">
                                                            <b>Name in Full</b>
                                                            <input name="mem_name" id="mem_name" type="text" class="form-control" placeholder="Enter Full Name" required value="<?php echo $customers['m_name'] ?? ''; ?>">
                                                        </div>

                                                          <div class="col-md-4">
    
                                                            <b>Select Blood Group</b>
                                                            <select class="form-control" id="bloodgroup" name="bloodgroup">
                                                                 <option value="">-- Select Blood Group --</option>
                                                                            <option value="A+" <?= ($customers['blood_group'] ?? '') == 'A+'  ? 'selected' : '' ?>>A+</option>
                                                                            <option value="A-" <?= ($customers['blood_group'] ?? '') == 'A-'  ? 'selected' : '' ?>>A-</option>
                                                                            <option value="B+" <?= ($customers['blood_group'] ?? '') == 'B+'  ? 'selected' : '' ?>>B+</option>
                                                                            <option value="B-" <?= ($customers['blood_group'] ?? '') == 'B-'  ? 'selected' : '' ?>>B-</option>
                                                                            <option value="AB+" <?= ($customers['blood_group'] ?? '') == 'AB+'  ? 'selected' : '' ?>>AB+</option>
                                                                            <option value="AB-" <?= ($customers['blood_group'] ?? '') == 'AB-'  ? 'selected' : '' ?>>AB-</option>
                                                                            <option value="O+" <?= ($customers['blood_group'] ?? '') == 'O+'  ? 'selected' : '' ?>>O+</option>
                                                                            <option value="O-" <?= ($customers['blood_group'] ?? '') == 'O-'  ? 'selected' : '' ?>>O-</option>
                                                            </select>
                                                        </div> 

                                                        <div class="col-md-4">
                                                            <b>S/O, D/O, Spouse's Name</b>
                                                            <input name="so_do_name" type="text" class="form-control" placeholder="Father/Spouse Name" value="<?php echo $customers['so_do_name'] ?? ''; ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Mother's Name</b>
                                                            <input name="parents_name" type="text" class="form-control" placeholder="Mother's Name"  value="<?php echo $customers['parents_name'] ?? ''; ?>">
                                                        </div>


                                                        <!-- DESIGNATION DROPDOWN -->
                                                        <div class="col-md-4">
                                                            <label><b>Designation</b></label>
                                                            <select class="form-control" id="designation" name="designation" 
        data-selected="<?= $customers['designation'] ?? '' ?>">
    <option value="">-- Select Designation --</option>
</select>
                                                            <div id="loading" class="text-muted small mt-1" style="display:none;">Loading...</div>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Gender</b><br>
                                                            <label><input type="radio" name="gender" value="Male" <?= ($customers['gender'] ?? '') == 'Male'  ? 'checked' : '' ?>> Male</label>&nbsp;&nbsp;
                                                            <label><input type="radio" name="gender" value="Female" <?= ($customers['gender'] ?? '') == 'Female'  ? 'checked' : '' ?>> Female</label>&nbsp;&nbsp;
                                                            <label><input type="radio" name="gender" value="Others" <?= ($customers['gender'] ?? '') == 'Others'  ? 'checked' : '' ?>> Others</label>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Marital Status</b><br>
                                                            <label><input type="radio" name="marital_status" id="married" value="Married" <?= ($customers['marital_status'] ?? '') == 'Married'  ? 'checked' : '' ?>> Married</label>&nbsp;&nbsp;
                                                            <label><input type="radio" name="marital_status" id="unmarried" value="Unmarried" <?= ($customers['marital_status'] ?? '') == 'Unmarried'  ? 'checked' : '' ?>> Unmarried</label>
                                                        </div>

                                                        <!-- Row 3 -->
                                                        <div class="col-md-4">
                                                            <b>Nationality</b>
                                                            <input name="nationality" type="text" class="form-control" value="Indian" placeholder="Nationality" >
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Date of Birth</b>
                                                            <input name="Dob" type="date" class="form-control"  value="<?php echo $customers['date_of_birth'] ?? ''; ?>">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Date of Joining</b>
                                                            <input name="Doj" type="date" class="form-control"  value="<?php echo $customers['doj'] ?? ''; ?>">
                                                        </div>

                                                        <div class="col-md-4" id="DOA">
                                                            <b>Date of Anniversary</b>
                                                            <input name="date_of_anniversary" type="date" class="form-control" value="<?php echo $customers['date_of_anniversary'] ?? ''; ?>">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Contact No.</b>
                                                            <input name="mem_mob" type="text" class="form-control" placeholder="Enter Mobile No." required value="<?php echo $customers['m_num'] ?? ''; ?>">
                                                        </div>

                                                        <!-- Row 4 -->
                                                        <div class="col-md-4">
                                                            <b>Alt. No.</b>
                                                            <input name="alt_no" type="text" class="form-control" placeholder="Alternate Number" value="<?php echo $customers['alt_no'] ?? ''; ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Email ID</b>
                                                            <input name="mem_email" type="email" class="form-control" placeholder="Email Id" value="<?php echo $customers['m_email'] ?? ''; ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>PAN No.</b>
                                                            <input name="pan_number" type="text" class="form-control" placeholder="Enter PAN No." value="<?php echo $customers['pan_number'] ?? ''; ?>">
                                                        </div>

                                                        <!-- Row 5 -->
                                                        <div class="col-md-4">
                                                            <b>Aadhar Card No.</b>
                                                            <input name="aadhar" id="aadhar" type="text" class="form-control" placeholder="Enter Aadhar No." required value="<?php echo $customers['aadhar_number'] ?? ''; ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Native Place</b>
                                                            <input name="native_place" type="text" class="form-control" placeholder="Native Place" value="<?php echo $customers['pan_number'] ?? ''; ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Communication Address</b>
                                                            <textarea name="Address" rows="2" class="form-control" placeholder="Full Address"><?php echo $customers['address'] ?? ''; ?></textarea>
                                                        </div>

                                                        <!-- Row 6 -->
                                                        <div class="col-md-4">
                                                            <b>City/Town/Village</b>
                                                            <input name="City" type="text" class="form-control" placeholder="City/Town/Village" value="<?php echo $customers['city'] ?? ''; ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Pin Code</b>
                                                            <input name="pincode" type="text" class="form-control" placeholder="Pin Code" value="<?php echo $customers['pincode'] ?? ''; ?>">
                                                        </div>


                                                        <!-- ID & Password -->
                                                        <div class="col-md-4">
                                                            <b>Member ID</b>
                                                            <input name="m_id" type="text" class="form-control" placeholder="" required value="<?php echo $customers['mem_sid'] ?? ''; ?>" readonly>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <b>Password</b>
                                                            <input name="mem_pass" id="mem_pass" type="text" class="form-control" placeholder="Enter Password" required value="<?php echo $customers['m_password'] ?? ''; ?>">
                                                        </div>

                                                        <!-- File Upload -->
                                                     
                                                         <div class="col-md-4">
                                                           <b>Upload Aadhar Card</b>
                                                          <?php if (!empty($customers['aadharcard'])): ?>
    <a href="/UI/admin/<?= $customers['aadharcard'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=aadhar"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PAN Card</b>
                                                           <?php if (!empty($customers['pancard'])): ?>
    <a href="/UI/admin/<?= $customers['pancard'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=pan"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Bank Passbook</b>
                                                             <?php if (!empty($customers['bankpassbook'])): ?>
    <a href="/UI/admin/<?= $customers['bankpassbook'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=bank"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Driving License</b>
                                                            <?php if (!empty($customers['drivinglicense'])): ?>
    <a href="/UI/admin/<?= $customers['drivinglicense'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=dl"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="drivinglicense" type="file" class="form-control" accept=".pdf" id="drivinglicense" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport </b>
                                                            <?php if (!empty($customers['passport'])): ?>
    <a href="/UI/admin/<?= $customers['passport'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=passport"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport Size Photo </b>
                                                            <?php if (!empty($customers['passport_photo'])): ?>
    <a href="/UI/admin/<?= $customers['passport_photo'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=passport_photo"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="passport_photo" type="file" class="form-control" accept="image/*" id="passport_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <b>Upload Signature </b>
                                                             <?php if (!empty($customers['sign'])): ?>
    <a href="/UI/admin/<?= $customers['sign'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=signature"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="sign" type="file" class="form-control" accept="image/*" id="sign" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 10<sup>th</sup> Marksheet</b>
                                                           <?php if (!empty($customers['tenthmarksheet'])): ?>
    <a href="/UI/admin/<?= $customers['tenthmarksheet'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=tenthmarksheet"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="tenthmarksheet" type="file" class="form-control" accept=".pdf" id="tenthmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 12<sup>th</sup> Marksheet</b>
                                                           <?php if (!empty($customers['twelvethmarksheet'])): ?>
    <a href="/UI/admin/<?= $customers['twelvethmarksheet'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=twelvethmarksheet"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="twelvethmarksheet" type="file" class="form-control" accept=".pdf" id="twelvethmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Graduation Certificate</b>
                                                            <?php if (!empty($customers['graduationcertificate'])): ?>
    <a href="/UI/admin/<?= $customers['graduationcertificate'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=graduationcertificate"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="graduationcertificate" type="file" class="form-control" accept=".pdf" id="graduationcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PG Certificate</b>
                                                        
                                                            <?php if (!empty($customers['pgcertificate'])): ?>
    <a href="/UI/admin/<?= $customers['pgcertificate'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=pgcertificate"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>


                                                            <input name="pgcertificate" type="file" class="form-control" accept=".pdf" id="pgcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Other Documents</b>

                                                           <?php if (!empty($customers['otherdoc'])): ?>
    <a href="/UI/admin/<?= $customers['otherdoc'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=otherdoc"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>

                                                            <input name="otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>


                                                        <!-- Hidden DateTime -->
                                                        <div style="display:none">
                                                            <input type="text" name="d_time" value="<?php echo date('Y-m-d H:i:s'); ?>">
                                                        </div>


                                                          <!-- ==================== Bank DETAILS  start==================== -->
 <div class="col-md-12">
                                                   
                                                        <h2>Bank Details</h2>
                                                        <hr>
                                                        <div class="row">
                                                            <div class="col-md-4">
                                                                <b>Account Holder Name:</b>
                                                                <i><input name="ach_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $customers['account_name'] ?? '' ?>"></i>
                                                            </div>




                                                            <div class="col-md-4">
                                                                <b> Bank A/c No:</b>

                                                                <i> <input name="ba_number" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $customers['account_no'] ?? '' ?>"></i>
                                                            </div>

                                                            <div class="col-md-4">
    
                                                            <b>Select Account Type</b>
<select class="form-control" id="accountType" name="accountType">
    <option value="">-- Select Account Type --</option>
    <option value="saving"  <?= ($customers['account_type'] ?? '') == 'saving'  ? 'selected' : '' ?>>Saving Account</option>
    <option value="current" <?= ($customers['account_type'] ?? '') == 'current' ? 'selected' : '' ?>>Current Account</option>
    <option value="cc"      <?= ($customers['account_type'] ?? '') == 'cc'      ? 'selected' : '' ?>>Cash Credit Account</option>
    <option value="od"      <?= ($customers['account_type'] ?? '') == 'od'      ? 'selected' : '' ?>>Over Draft Account</option>
</select>

                                                        </div>

                                                           
                                                        </div>

                                                        <div class="row">
                                                             <div class="col-md-4">
                                                                <b>Bank Name:</b>

                                                                <i> <input name="b_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $customers['bank_name'] ?? '' ?>"></i>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <b>
                                                                    Branch Name:
                                                                </b>
                                                                <i>
                                                                    <input name="br_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $customers['branch'] ?? '' ?>">
                                                                </i>
                                                            </div>

                                                            <div class="col-md-4">
                                                                <b>
                                                                    IFSC Code:</b>
                                                                <i><input name="ifsc" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $customers['ifsc_code'] ?? '' ?>"></i>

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
                                                            <input name="nominee_name" type="text" class="form-control" value="<?= $customers['nominee_fullname']  ?>">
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
                                                            <input name="nominee_mobile" type="text" class="form-control" maxlength="10" value="<?= $customers['nominee_contact']  ?>">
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
                                                            <input name="nominee_aadhar" type="text" class="form-control" maxlength="12" value="<?= $customers['nominee_aadhar_no']  ?>">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label><b>Nominee PAN</b></label>
                                                            <input name="nominee_pan" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" value="<?= $customers['nominee_pan_no']  ?>">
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
                                                        <!-- <div class="col-md-4">
                                                            <label><b>Nominee State</b></label>
                                                            <input name="nominee_state" type="text" class="form-control" value="<?= $customers['nominee_state']  ?>">
                                                        </div> -->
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
                                                           <?php if (!empty($customers['nom_aadharcard'])): ?>
    <a href="/UI/admin/<?= $customers['nom_aadharcard'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_aadharcard"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PAN Card</b>
                                                           <?php if (!empty($customers['nom_pancard'])): ?>
    <a href="/UI/admin/<?= $customers['nom_pancard'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_pancard"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Bank Passbook</b>
                                                              <?php if (!empty($customers['nom_bankpassbook'])): ?>
    <a href="/UI/admin/<?= $customers['nom_bankpassbook'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_bankpassbook"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Driving License</b>
                                                            <?php if (!empty($customers['nom_drivinglicense'])): ?>
    <a href="/UI/admin/<?= $customers['nom_drivinglicense'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_drivinglicense"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_drivinglicense" type="file" class="form-control" accept=".pdf" id="drivinglicense" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport </b>
                                                            <?php if (!empty($customers['nom_passport'])): ?>
    <a href="/UI/admin/<?= $customers['nom_passport'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_passport"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Passport Size Photo </b>
                                                            <?php if (!empty($customers['nom_passport_photo'])): ?>
    <a href="/UI/admin/<?= $customers['nom_passport_photo'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_passport_photo"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_passport_photo" type="file" class="form-control" accept="*" id="passport_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 10<sup>th</sup> Marksheet</b>
                                                           <?php if (!empty($customers['nom_tenthmarksheet'])): ?>
    <a href="/UI/admin/<?= $customers['nom_tenthmarksheet'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_tenthmarksheet"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_tenthmarksheet" type="file" class="form-control" accept=".pdf" id="tenthmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload 12<sup>th</sup> Marksheet</b>
                                                           <?php if (!empty($customers['nom_twelvethmarksheet'])): ?>
    <a href="/UI/admin/<?= $customers['nom_twelvethmarksheet'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_twelvethmarksheet"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_twelvethmarksheet" type="file" class="form-control" accept=".pdf" id="twelvethmarksheet" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Graduation Certificate</b>
                                                           <?php if (!empty($customers['nom_graduationcertificate'])): ?>
    <a href="/UI/admin/<?= $customers['nom_graduationcertificate'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_graduationcertificate"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="nom_graduationcertificate" type="file" class="form-control" accept=".pdf" id="graduationcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload PG Certificate</b>
                                                        
                                                             <?php if (!empty($customers['nom_pgcertificate'])): ?>
    <a href="/UI/admin/<?= $customers['nom_pgcertificate'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_pgcertificate"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>

                                                            <input name="nom_pgcertificate" type="file" class="form-control" accept=".pdf" id="pgcertificate" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4">
                                                           <b>Upload Other Documents</b>

                                                           <?php if (!empty($customers['nom_otherdoc'])): ?>
    <a href="/UI/admin/<?= $customers['nom_otherdoc'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['member_id'] ?>&clear=nom_otherdoc"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>

                                                            <input name="nom_otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>
                                                            
                                                        </div>
                                                        

                                                    </div>
<!-- ==================== Nominee Document Upload  Ends==================== -->

    <!-- ==================== Leaving Details Starts Here==================== -->

                                                       
                                                            <div class="col-md-12">

                                                                <h2>Leaving Details</h2>
                                                                <hr>
                                                                <div class="row">
                                                                   <div class="col-md-6 mb-3">

                                                                  
                                                                    <b>Select Member's Status</b>
                                                                    <select class="form-control" id="emp_status" name="status">
                                                                        <option value="">-- Select Account Type --</option>
                                                                        <option value="active" <?= ($customers['status'] ?? '') == 'active'  ? 'selected' : '' ?>>Active</option>
                                                                        <option value="inactive" <?= ($customers['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>In-Active</option>

                                                                    </select>

                                                                </div>



                                                                    <div class="col-md-6 d-none mb-3 leave-fields">
    <b>Date of Leaving</b>
    <input name="d_o_l" type="date" class="form-control" value="<?= $customers['d_o_l'] ?? '' ?>">
</div>

<div class="col-md-6 d-none mb-3 leave-fields">
    <b>Leaving Remarks</b>
    <textarea name="leavingremarks" class="form-control"><?= $customers['d_remarks'] ?? '' ?></textarea>
</div>


                                                            </div>
                                                       
                                                        <!-- ==================== Leaving Details Ends Here==================== -->
                                                    </div>
                                                    <!-- Submit -->
                                                    <div class="row mt-4">
                                                        <div class="col-md-12 text-center">
                                                            <button type="submit" name="btnupdate" class="btn btn-success btn-cons">Update</button>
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
$(document).ready(function () {

    function generatePassword() {

        let fullName = $('input[name="mem_name"]').val().trim();
        let aadhar   = $('input[name="aadhar"]').val().replace(/\D/g, '');

        if (fullName.length < 1 || aadhar.length < 4) {
            $('#mem_pass').val('');
            return;
        }

        // first word of name
        let firstName = fullName.split(' ')[0];

        // first 3 letters, first letter capital
        let namePart = firstName.substring(0, 3).toLowerCase();
        namePart = namePart.charAt(0).toUpperCase() + namePart.slice(1);

        // last 4 digits of aadhar
        let aadharPart = aadhar.slice(-4);

        let password = namePart + '@' + aadharPart;

        $('#mem_pass').val(password);
    }

    // generate on typing
    $('input[name="mem_name"], input[name="aadhar"]').on('keyup change', generatePassword);

});
</script>








            <script>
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

               
            </script>

<script>
document.getElementById('proofType').addEventListener('change', function () {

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
document.addEventListener('DOMContentLoaded', function() {
    const sponsorId = document.getElementById('sponsor_id').value.trim();
    if (sponsorId) fetchDesignations(sponsorId);
});

document.getElementById('sponsor_id').addEventListener('input', function() {
    const sponsorId = this.value.trim();
    if (sponsorId.length >= 5) {
        fetchDesignations(sponsorId);
    } else {
        document.getElementById('designation').innerHTML = 
            '<option value="">-- Select Designation --</option>';
    }
});

function fetchDesignations(sponsorId) {

    const select = document.getElementById('designation');
    const loading = document.getElementById('loading');
    const selectedValue = select.getAttribute('data-selected'); // 🔥 important

    loading.style.display = 'block';
    select.innerHTML = '<option value="">-- Loading... --</option>';

    fetch(`?get_designations=1&sponsor_id=${encodeURIComponent(sponsorId)}`)
        .then(res => res.json())
        .then(data => {

            select.innerHTML = data.options;

            // 🔥 Edit mode fix
            if (selectedValue) {
                select.value = selectedValue;
            }

            loading.style.display = 'none';
        })
        .catch(() => {
            select.innerHTML = '<option value="">-- Error --</option>';
            loading.style.display = 'none';
        });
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