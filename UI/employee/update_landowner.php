<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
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


function jsonToText1($json, $type = 'old')
{
    if(!empty($json))
        {
    $data = json_decode($json, true);
    if (!is_array($data)) return '';

    if ($type === 'old' && !empty($data['old_khesra_no'])) {
        return htmlspecialchars($data['old_khesra_no']);
    }

    if ($type === 'new' && !empty($data['new_khesra_no'])) {
        return htmlspecialchars($data['new_khesra_no']);
    }

if ($type === 'new' && !empty($data['new_khata'])) {
        return htmlspecialchars($data['new_khata']);
    }

    if ($type === 'old' && !empty($data['old_khata'])) {
        return htmlspecialchars($data['old_khata']);
    }
        }
    return '';
}

function jsonToText($json)
{
    $data = json_decode($json, true);
    if (!is_array($data)) return '';

    // Measurement order + labels
    $units = [
        'bigha'   => 'Bigha',
        'kattha'  => 'Kattha',
        'dhoor'    => 'Dhoor',
        'kanma'   => 'Kanma',
        'dismil'  => 'Dismil'
    ];

    $output = [];

    foreach ($units as $key => $label) {
        if (isset($data[$key]) && is_numeric($data[$key]) && $data[$key] > 0) {
            $output[] = $data[$key] . ' ' . $label;
        }
    }

    return htmlspecialchars(implode(' ', $output));
}

function jsonToText2($json, $type = '')
{
    if (empty($json) || empty($type)) {
        return '';
    }

    $data = json_decode($json, true);

    if (!is_array($data)) {
        return '';
    }

    // direct key access
    if (isset($data[$type]) && $data[$type] !== '') {
        return htmlspecialchars($data[$type]);
    }

    return '';
}


if(isset($_POST['action']) && $_POST['action'] == 'fetch_land_owner' && isset($_POST['id'])){
    $id = $_POST['id'];
    $stmt = $pdo->prepare("SELECT * FROM land_owner_payments WHERE land_owner_id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if($data){
        echo json_encode([
            'status' => 'success',
            'data' => $data
        ]);
    } else {
        echo json_encode(['status' => 'error','id'=>$id]);
    }
    exit;
}



// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* =========================
       INSERT NEW RECORD
    ==========================*/
   if(isset($_POST['submit'])){

  

    try{

        // ===================== START TRANSACTION =====================
        $pdo->beginTransaction();

        function nullIfEmpty($value){
            return ($value === "" || $value === "null") ? null : $value;
        }

        // ===================== REQUIRED CHECK =====================
        $land_owner_id = $_POST['land_owner_id'] ?? null;
        $land_id = $_POST['land_id'] ?? null;

        if(empty($land_owner_id) || empty($land_id)){
            throw new Exception("Land Owner ID and Land ID are required.");
        }

        // ===================== STORE ALL VARIABLES =====================
        $agent_id = nullIfEmpty($_POST['agent_id'] ?? null);
        $land_owner_name = nullIfEmpty($_POST['land_owner_name'] ?? null);
        $relation_name   = nullIfEmpty($_POST['relation_name'] ?? null);
        $lo_dob          = nullIfEmpty($_POST['lo_dob'] ?? null);
        $lo_state        = nullIfEmpty($_POST['lo_state'] ?? null);
        $lo_district     = nullIfEmpty($_POST['lo_district'] ?? null);
        $lo_block        = nullIfEmpty($_POST['lo_block'] ?? null);
        $lo_panchayat    = nullIfEmpty($_POST['lo_panchayat'] ?? null);
        $lo_village      = nullIfEmpty($_POST['lo_village'] ?? null);
        $lo_aadhar       = nullIfEmpty($_POST['lo_aadhar'] ?? null);
        $lo_pan          = nullIfEmpty($_POST['lo_pan'] ?? null);
        $agree_date      = nullIfEmpty($_POST['agree_date'] ?? null);
        $agree_dur       = nullIfEmpty($_POST['agree_dur'] ?? null);
        $jamabandi       = nullIfEmpty($_POST['jamabandi'] ?? null);
        $address         = nullIfEmpty($_POST['address'] ?? null);
        $mobile1         = nullIfEmpty($_POST['mobile1'] ?? null);
        $mobile2         = nullIfEmpty($_POST['mobile2'] ?? null);
        $mauze_name      = nullIfEmpty($_POST['mauze_name'] ?? null);
        $thana_no        = nullIfEmpty($_POST['thana_no'] ?? null);
        $rate_per_katha  = nullIfEmpty($_POST['rate_per_katha'] ?? null);
        $total_land_value= nullIfEmpty($_POST['total_land_value'] ?? null);

        $khesra_no = !empty($_POST['khesra_no']) ? json_encode($_POST['khesra_no']) : null;
        $khata     = !empty($_POST['khata']) ? json_encode($_POST['khata']) : null;
        $rakuwa    = !empty($_POST['rakuwa']) ? json_encode($_POST['rakuwa']) : null;
        $chauhaddi = !empty($_POST['chauhaddi']) ? json_encode($_POST['chauhaddi']) : null;

        // ===================== FILE UPLOAD FUNCTION =====================
        $uploadedFiles = [];

        function uploadFile($fileInput, &$uploadedFiles){
            if(isset($_FILES[$fileInput]) && $_FILES[$fileInput]['error'] == 0){

                $folder = "member_document/";
                if(!is_dir($folder)){
                    mkdir($folder,0777,true);
                }

                $filename = time().'_'.uniqid().'_'.basename($_FILES[$fileInput]['name']);
                $path = $folder.$filename;

                if(move_uploaded_file($_FILES[$fileInput]['tmp_name'],$path)){
                    $uploadedFiles[] = $path;
                    return $path;
                } else {
                    throw new Exception("File upload failed: ".$fileInput);
                }
            }
            return null;
        }

        // Owner Docs
        $aadhar_pdf = uploadFile('aadharcard',$uploadedFiles);
        $pan_pdf = uploadFile('pancard',$uploadedFiles);
        $bank_passbook_pdf = uploadFile('bankpassbook',$uploadedFiles);
        $sign=uploadFile('sign',$uploadedFiles);
        $khatiyaan_pdf = uploadFile('khatiyaan_pdf',$uploadedFiles);  
        $jamabandi_pdf = uploadFile('jamabandi_pdf',$uploadedFiles);
        $lo_agreement_pdf = uploadFile('lo_agreement_pdf',$uploadedFiles);
        $registry_deed_pdf = uploadFile('registry_deed_pdf',$uploadedFiles);
        $link_deed_pdf = uploadFile('link_deed_pdf',$uploadedFiles);

        $passport_photo = uploadFile('passport_photo',$uploadedFiles);
        $other_pdf = uploadFile('otherdoc',$uploadedFiles);

        // Bank
        $account_name = nullIfEmpty($_POST['ach_name'] ?? null);
        $account_no = nullIfEmpty($_POST['ba_number'] ?? null);
        $account_type = nullIfEmpty($_POST['accountType'] ?? null);
        $bank_name = nullIfEmpty($_POST['b_name'] ?? null);
        $branch = nullIfEmpty($_POST['br_name'] ?? null);
        $ifsc_code = nullIfEmpty($_POST['ifsc'] ?? null);

        // Nominee
        $nominee_name = nullIfEmpty($_POST['nominee_name'] ?? null);
        $nominee_relation = nullIfEmpty($_POST['nominee_relation'] ?? null);
        $nominee_so_do_wo = nullIfEmpty($_POST['nominee_so_do_wo'] ?? null);
        $nominee_dob = nullIfEmpty($_POST['nominee_dob'] ?? null);
        $nominee_mobile = nullIfEmpty($_POST['nominee_mobile'] ?? null);
        $nominee_alternate_mobile = nullIfEmpty($_POST['nominee_alternate_mobile'] ?? null);
        $nominee_email = nullIfEmpty($_POST['nominee_email'] ?? null);
        $nominee_aadhar = nullIfEmpty($_POST['nominee_aadhar'] ?? null);
        $nominee_pan = nullIfEmpty($_POST['nominee_pan'] ?? null);
        $nominee_address = nullIfEmpty($_POST['nominee_address'] ?? null);
        $nominee_pincode = nullIfEmpty($_POST['nominee_pincode'] ?? null);
        $nominee_state = nullIfEmpty($_POST['nominee_state'] ?? null);
        $nominee_district = nullIfEmpty($_POST['nominee_district'] ?? null);

        // Nominee Docs
        $nom_aadhar_pdf = uploadFile('nom_aadharcard',$uploadedFiles);
        $nom_pan_pdf = uploadFile('nom_pancard',$uploadedFiles);
        $nom_bank_passbook_pdf = uploadFile('nom_bankpassbook',$uploadedFiles);
        $nom_passport_pdf = uploadFile('nom_passport',$uploadedFiles);
        $nom_passport_photo = uploadFile('nom_passport_photo',$uploadedFiles);
        $nom_other_pdf = uploadFile('nom_otherdoc',$uploadedFiles);

        // ===================== INSERT =====================

        $sql = "INSERT INTO tbl_landowner (
    land_owner_name, land_owner_id, land_id, relation_name,
    lo_dob, lo_state, lo_district, lo_block, lo_panchayat, lo_village,
    lo_aadhar, lo_pan, agree_date, agree_dur, jamabandi, address,
    mobile1, mobile2, mauze_name, thana_no,
    khesra_no, khata, rakuwa, chauhaddi,
    rate_per_katha, total_land_value,
    aadhar_pdf, pan_pdf, bank_passbook_pdf, passport_photo, other_pdf,
    account_name, account_no, account_type, bank_name, branch, ifsc_code,
    nominee_name, nominee_relation, nominee_so_do_wo, nominee_dob,
    nominee_mobile, nominee_alternate_mobile, nominee_email,
    nominee_aadhar, nominee_pan, nominee_address, nominee_pincode,
    nominee_state, nominee_district,
    nom_aadhar_pdf, nom_pan_pdf, nom_bank_passbook_pdf, nom_passport_pdf, nom_passport_photo, nom_other_pdf,sign,khatiyaan_pdf,jamabandi_pdf,lo_agreement_pdf,registry_deed_pdf,link_deed_pdf,agent_id
) VALUES (
    :land_owner_name, :land_owner_id, :land_id, :relation_name,
    :lo_dob, :lo_state, :lo_district, :lo_block, :lo_panchayat, :lo_village,
    :lo_aadhar, :lo_pan, :agree_date, :agree_dur, :jamabandi, :address,
    :mobile1, :mobile2, :mauze_name, :thana_no,
    :khesra_no, :khata, :rakuwa, :chauhaddi,
    :rate_per_katha, :total_land_value,
    :aadhar_pdf, :pan_pdf, :bank_passbook_pdf, :passport_photo, :other_pdf,
    :account_name, :account_no, :account_type, :bank_name, :branch, :ifsc_code,
    :nominee_name, :nominee_relation, :nominee_so_do_wo, :nominee_dob,
    :nominee_mobile, :nominee_alternate_mobile, :nominee_email,
    :nominee_aadhar, :nominee_pan, :nominee_address, :nominee_pincode,
    :nominee_state, :nominee_district,
    :nom_aadhar_pdf, :nom_pan_pdf, :nom_bank_passbook_pdf, :nom_passport_pdf, :nom_passport_photo, :nom_other_pdf,:sign,:khatiyaan_pdf,:jamabandi_pdf,:lo_agreement_pdf,:registry_deed_pdf,:link_deed_pdf,:agent_id
)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':land_owner_name' => $land_owner_name,
    ':land_owner_id' => $land_owner_id,
    ':land_id' => $land_id,
    ':relation_name' => $relation_name,

    ':lo_dob' => $lo_dob,
    ':lo_state' => $lo_state,
    ':lo_district' => $lo_district,
    ':lo_block' => $lo_block,
    ':lo_panchayat' => $lo_panchayat,
    ':lo_village' => $lo_village,

    ':lo_aadhar' => $lo_aadhar,
    ':lo_pan' => $lo_pan,
    ':agree_date' => $agree_date,
    ':agree_dur' => $agree_dur,
    ':jamabandi' => $jamabandi,
    ':address' => $address,

    ':mobile1' => $mobile1,
    ':mobile2' => $mobile2,
    ':mauze_name' => $mauze_name,
    ':thana_no' => $thana_no,

    ':khesra_no' => $khesra_no,
    ':khata' => $khata,
    ':rakuwa' => $rakuwa,
    ':chauhaddi' => $chauhaddi,

    ':rate_per_katha' => $rate_per_katha,
    ':total_land_value' => $total_land_value,

    ':aadhar_pdf' => $aadhar_pdf,
    ':pan_pdf' => $pan_pdf,
    ':bank_passbook_pdf' => $bank_passbook_pdf,
   
    ':passport_photo' => $passport_photo,
    ':other_pdf' => $other_pdf,

    ':account_name' => $account_name,
    ':account_no' => $account_no,
    ':account_type' => $account_type,
    ':bank_name' => $bank_name,
    ':branch' => $branch,
    ':ifsc_code' => $ifsc_code,

    ':nominee_name' => $nominee_name,
    ':nominee_relation' => $nominee_relation,
    ':nominee_so_do_wo' => $nominee_so_do_wo,
    ':nominee_dob' => $nominee_dob,

    ':nominee_mobile' => $nominee_mobile,
    ':nominee_alternate_mobile' => $nominee_alternate_mobile,
    ':nominee_email' => $nominee_email,

    ':nominee_aadhar' => $nominee_aadhar,
    ':nominee_pan' => $nominee_pan,
    ':nominee_address' => $nominee_address,
    ':nominee_pincode' => $nominee_pincode,

    ':nominee_state' => $nominee_state,
    ':nominee_district' => $nominee_district,

    ':nom_aadhar_pdf' => $nom_aadhar_pdf,
    ':nom_pan_pdf' => $nom_pan_pdf,
    ':nom_bank_passbook_pdf' => $nom_bank_passbook_pdf,
    ':nom_passport_pdf' => $nom_passport_pdf,
    ':nom_passport_photo' => $nom_passport_photo,
    ':nom_other_pdf' => $nom_other_pdf,

    ':sign' => $sign,
    ':khatiyaan_pdf' => $khatiyaan_pdf,
    ':jamabandi_pdf' => $jamabandi_pdf,
    ':lo_agreement_pdf' => $lo_agreement_pdf,
    ':registry_deed_pdf' => $registry_deed_pdf,
    ':link_deed_pdf' => $link_deed_pdf,
    ':agent_id' => $agent_id
]);

        // ===================== COMMIT =====================
        $pdo->commit();

         echo "<script>
        alert('Record Inserted successfully!');
        window.location.href='landowner.php';
    </script>";
    exit;

    } catch(Exception $e){

        // ===================== ROLLBACK =====================
        $pdo->rollBack();

        // Delete uploaded files
        if(!empty($uploadedFiles)){
            foreach($uploadedFiles as $file){
                if(file_exists($file)){
                    unlink($file);
                }
            }
        }

        echo "Error: " . $e->getMessage();
    }
}

  

    
    // Delete land owner record
    if (isset($_POST['delete_id'])) {
        $delete_id = $_POST['delete_id'];
        // Delete transactions first (if not using CASCADE)
       
        // Delete land owner
        $stmt = $pdo->prepare("DELETE FROM tbl_landowner WHERE id = ?");
        if ($stmt->execute([$delete_id])) {
            echo "<script>alert('Record deleted successfully!'); window.location.href='landowner.php';</script>";
        }
        exit;
    }
}

// Fetch single record for edit
$edit_data = null;
$edit_id = null;
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_landowner WHERE land_onwer_id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($edit_data) {
        $edit_id = $_GET['id'];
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
 <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">

    <style>
        .navbar .navbar-brand-wrapper .navbar-brand img {
            margin-top: 0px;
        }

        #ct7 {
            color: #fff;
            padding: 18px 8px;
            font-size: 16px;
            font-weight: 900;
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


    <style type="text/css">
        /* Chart.js */
        @keyframes chartjs-render-animation {
            from {
                opacity: .99
            }

            to {
                opacity: 1
            }
        }

        .chartjs-render-monitor {
            animation: chartjs-render-animation 1ms
        }

        .chartjs-size-monitor,
        .chartjs-size-monitor-expand,
        .chartjs-size-monitor-shrink {
            position: absolute;
            direction: ltr;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            pointer-events: none;
            visibility: hidden;
            z-index: -1
        }

        .chartjs-size-monitor-expand>div {
            position: absolute;
            width: 1000000px;
            height: 1000000px;
            left: 0;
            top: 0
        }

        .chartjs-size-monitor-shrink>div {
            position: absolute;
            width: 200%;
            height: 200%;
            left: 0;
            top: 0
        }


        .franchiseSidebar:hover {
            background: #ff9027 !important;
        }



        /* Form Container */
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
            width: 400px;
            max-width: 100%;
        }

        /* Heading Styling */
        .form-container h2 {
            font-size: 24px;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 20px;
        }

        /* Label Styling */
        .form-group label {
            display: block;
            font-size: 16px;
            margin-bottom: 5px;
            color: #333;
        }

        /* Input Fields */
        .form-group input[type="text"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="file"]:focus {
            border-color: #4A90E2;
            outline: none;
        }

        /* Button Styling */
        .submit-btn {
            width: 100%;
            padding: 12px;
            background-color: #4A90E2;
            color: #fff;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .submit-btn:hover {
            background-color: #357ABD;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .form-container {
                width: 90%;
                padding: 20px;
            }

            .form-container h2 {
                font-size: 20px;
            }
        }
    </style>

    <script type="text/ecmascript">
        var loadFile = function(event) {
            var image = document.getElementById('output');
            image.src = URL.createObjectURL(event.target.files[0]);
        };
    </script>



</head>

<body class="hold-transition skin-blue sidebar-mini" data-new-gr-c-s-check-loaded="14.1223.0" data-gr-ext-installed="">
    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "employeesidepanelheader.php"; ?>
                </div>


                <div class="main-panel ">
                    <div class="card px-5">
                        <div class="" style="padding-top: 50px; padding-bottom: 50px;">
                            <h2>
                                Land Owner List
                            </h2>
                            <div class="row justify-content-center col-11 rounded-4" style="margin: unset!important;">
                                <div class="col-md-12 rounded">
                                    <div style="background: #fff; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">

                                        

<?php
// ================= DATABASE FETCH =================
$records = $pdo->query("SELECT tl.*, ta.full_name AS agent_name FROM tbl_landowner tl LEFT JOIN agent_regist ta ON tl.agent_id = ta.agent_id ORDER BY tl.id DESC")
               ->fetchAll(PDO::FETCH_ASSOC);

// ================= HELPER FUNCTIONS =================


// ================= RAKWA =================
function jsonRakwa($json)
{
    if (empty($json)) return '';

    $data = json_decode($json, true);
    if (!is_array($data)) return '';

    $bigha  = (int)($data['bigha'] ?? 0);
    $kattha = (int)($data['kattha'] ?? 0);
    $dhoor  = (int)($data['dhoor'] ?? 0);
    $kanma  = (int)($data['kanma'] ?? 0);
    $dismil = (int)($data['dismil'] ?? 0);
    $sqft   = (int)($data['squarefeet'] ?? 0);

    $output = [];

    if ($bigha > 0)  $output[] = $bigha . " Bigha";
    if ($kattha > 0) $output[] = $kattha . " Kattha";
    if ($dhoor > 0)  $output[] = $dhoor . " Dhoor";
    if ($kanma > 0)  $output[] = $kanma . " Kanma";
    if ($dismil > 0) $output[] = $dismil . " Dismil";
    if ($sqft > 0)   $output[] = $sqft . " Sq Ft";

    return implode(", ", $output);
}


// ================= OLD / NEW KHESRA & KHATA =================
function jsonOldNew($json, $key)
{
    if (empty($json)) return '';

    $data = json_decode($json, true);
    if (!is_array($data)) return '';

    return htmlspecialchars($data[$key] ?? '');
}


// ================= CHAUHADDI =================
function jsonChauhaddi($json)
{
    if (empty($json)) return '';

    $data = json_decode($json, true);
    if (!is_array($data)) return '';

    return "
        <b class='mx-2'>N:</b> ".htmlspecialchars($data['north'] ?? '').",
        <b class='mx-2'>S:</b> ".htmlspecialchars($data['south'] ?? '').",
        <b class='mx-2'>E:</b> ".htmlspecialchars($data['east'] ?? '').",
        <b class='mx-2'>W:</b> ".htmlspecialchars($data['west'] ?? '').",
        <b class='mx-2'>NE:</b> ".htmlspecialchars($data['northeast'] ?? '').",
        <b class='mx-2'>NW:</b> ".htmlspecialchars($data['northwest'] ?? '').",
        <b class='mx-2'>SE:</b> ".htmlspecialchars($data['southeast'] ?? '').",
        <b class='mx-2'>SW:</b> ".htmlspecialchars($data['southwest'] ?? '').",
    ";
}


// ================= IMAGE / PDF =================
function showDocument($file)
{
    if (empty($file)) return '';

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
        return "<img src='".htmlspecialchars($file)."' width='70' height='70' 
                style='object-fit:cover;border-radius:6px'>";
    }

    if ($ext == 'pdf') {
        return "<a href='".htmlspecialchars($file)."' target='_blank' 
                class='btn btn-sm btn-info'>View PDF</a>";
    }

    return '';
}
?>
<div class="table-responsive">
<table class="table table-bordered table-striped mt-3" id="landownerTable">

<thead class="table-dark">
<tr>
<th class="text-dark">Action</th>
<th class="text-dark" >ID</th>
<th class="text-dark" >Land Owner Name</th>
<th class="text-dark" >Land Owner ID</th>
<th class="text-dark" >Land ID</th>

<th class="text-dark" >Agent Name</th>
<th class="text-dark" >Agent Per Kattha Comission</th>
<th class="text-dark" >Agent Total Comission</th>



<th class="text-dark" >S/o, W/o, D/o</th>
<th class="text-dark" >DOB</th>
<th class="text-dark" >State</th>
<th class="text-dark" >District</th>
<th class="text-dark" >Village</th>
<th class="text-dark" >Aadhar</th>
<th class="text-dark" >PAN</th>
<th class="text-dark" >Mobile1</th>
<th class="text-dark" >Mobile2</th>
<th class="text-dark" >Mauza</th>
<th class="text-dark" >Thana</th>
<th class="text-dark" >Old Khesra</th>
<th class="text-dark" >New Khesra</th>
<th class="text-dark" >Old Khata</th>
<th class="text-dark" >New Khata</th>
<th class="text-dark" >Rakwa</th>
<th class="text-dark" >Chauhaddi</th>
<th class="text-dark" >Rate/Katha</th>
<th class="text-dark" >Total Value</th>

<th class="text-dark" >Aadhar Doc</th>
<th class="text-dark" >PAN Doc</th>
<th class="text-dark" >Bank Doc</th>
<th class="text-dark" >Khatiyaan Pdf</th>
<th class="text-dark" >JamaBandi Pdf</th>
<th class="text-dark" >LandOwner Agreement Pdf</th>
<th class="text-dark" >Registry Deed Pdf</th>
<th class="text-dark" >Link Deed Pdf</th>
<th class="text-dark" >Final Deed Pdf</th>
<th class="text-dark" >Photo</th>
<th class="text-dark" >Signature</th>
<th class="text-dark" >Other Doc</th>

<th class="text-dark" >Nominee Name</th>
<th class="text-dark" >Nominee Mobile</th>
<th class="text-dark" >Nominee Aadhar</th>
<th class="text-dark" >Nominee PAN</th>

<th class="text-dark" >Nom Aadhar Doc</th>
<th class="text-dark" >Nom PAN Doc</th>
<th class="text-dark" >Nom Bank Doc</th>
<th class="text-dark" >Nom Passport</th>
<th class="text-dark" >Nom Photo</th>
<th class="text-dark" >Nom Other</th>

<th class="text-dark" >Created</th>
</tr>
</thead>

<tbody>
<?php $i=1; foreach ($records as $row): ?>
<tr>

<td>
<a href="edit_landowner.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>

<form method="post" class="d-inline"
onsubmit="return confirm('Delete this record?');">
<input type="hidden" name="delete_id" value="<?= (int)$row['id'] ?>">
<button type="submit" class="btn btn-sm btn-danger">Delete</button>
</form>


</td>

<td><?= $i++ ?></td>
<td><?= htmlspecialchars($row['land_owner_name'] ?? '') ?></td>
<td><?= htmlspecialchars($row['land_owner_id'] ?? '') ?></td>
<td><?= htmlspecialchars($row['land_id'] ?? '') ?></td>

<td><?= htmlspecialchars($row['agent_name'] ?? '') ?></td>
<td><?= htmlspecialchars($row['agent_rate_per_katha'] ?? '') ?></td>
<td><?= htmlspecialchars($row['agent_total_land_value'] ?? '') ?></td>


<td><?= htmlspecialchars($row['relation_name'] ?? '') ?></td>
<td><?= htmlspecialchars($row['lo_dob'] ?? '') ?></td>
<td><?= htmlspecialchars($row['lo_state'] ?? '') ?></td>
<td><?= htmlspecialchars($row['lo_district'] ?? '') ?></td>
<td><?= htmlspecialchars($row['lo_village'] ?? '') ?></td>
<td><?= htmlspecialchars($row['lo_aadhar'] ?? '') ?></td>
<td><?= htmlspecialchars($row['lo_pan'] ?? '') ?></td>
<td><?= htmlspecialchars($row['mobile1'] ?? '') ?></td>
<td><?= htmlspecialchars($row['mobile2'] ?? '') ?></td>
<td><?= htmlspecialchars($row['mauze_name'] ?? '') ?></td>
<td><?= htmlspecialchars($row['thana_no'] ?? '') ?></td>

<!-- FIXED JSON KEYS -->
<td><?= jsonOldNew($row['khesra_no'], 'old_khesra_no') ?></td>
<td><?= jsonOldNew($row['khesra_no'], 'new_khesra_no') ?></td>
<td><?= jsonOldNew($row['khata'], 'old_khata') ?></td>
<td><?= jsonOldNew($row['khata'], 'new_khata') ?></td>

<td><?= jsonRakwa($row['rakuwa']) ?></td>

<td style="min-width:180px;vertical-align:middle;" class="d-flex align-items-center">
<?= jsonChauhaddi($row['chauhaddi']) ?>
</td>

<td>₹ <?= number_format((float)$row['rate_per_katha'], 2) ?></td>
<td>₹ <?= number_format((float)$row['total_land_value'], 2) ?></td>

<td><?= showDocument($row['aadhar_pdf']) ?></td>
<td><?= showDocument($row['pan_pdf']) ?></td>
<td><?= showDocument($row['bank_passbook_pdf']) ?></td>
<td><?= showDocument($row['khatiyaan_pdf']) ?></td>
<td><?= showDocument($row['jamabandi_pdf']) ?></td>
<td><?= showDocument($row['lo_agreement_pdf']) ?></td>
<td><?= showDocument($row['registry_deed_pdf']) ?></td>
<td><?= showDocument($row['link_deed_pdf']) ?></td>
<td><?= showDocument($row['final_deed_pdf']) ?></td>

<td><?= showDocument($row['passport_photo']) ?></td>
<td><?= showDocument($row['sign']) ?></td>
<td><?= showDocument($row['other_pdf']) ?></td>

<td><?= htmlspecialchars($row['nominee_name'] ?? '') ?></td>
<td><?= htmlspecialchars($row['nominee_mobile'] ?? '') ?></td>
<td><?= htmlspecialchars($row['nominee_aadhar'] ?? '') ?></td>
<td><?= htmlspecialchars($row['nominee_pan'] ?? '') ?></td>

<td><?= showDocument($row['nom_aadhar_pdf']) ?></td>
<td><?= showDocument($row['nom_pan_pdf']) ?></td>
<td><?= showDocument($row['nom_bank_passbook_pdf']) ?></td>
<td><?= showDocument($row['nom_passport_pdf']) ?></td>
<td><?= showDocument($row['nom_passport_photo']) ?></td>
<td><?= showDocument($row['nom_other_pdf']) ?></td>

<td><?= htmlspecialchars($row['created_at'] ?? '') ?></td>

</tr>
<?php endforeach; ?>
</tbody>

</table>
</div>
                                    </div>
                                </div>
                            </div>

                        </div>

                    </div>

                    <?php include "employee-footer.php"; ?>
                </div>




            </div>

            <a href="#" target="_blank">
                <!-- partial -->
            </a>
            <!-- search box for options-->
            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
            <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
    $('#landownerTable').DataTable();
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

   <script>
$(document).ready(function(){

    $('#land_owner_name').on('change', function(){ // use change instead of input
        let val = $(this).val().trim();

        // Find the matching option
        let option = $("#designationList option").filter(function() {
            return $(this).val() === val;
        });

        if(option.length){
            let id = option.data('id');
            console.log("Selected ID:", id);

            $.ajax({
                url: '<?= $_SERVER['PHP_SELF']; ?>',
                type: 'POST',
                dataType: 'json',
                data: { action: 'fetch_land_owner', id: id },
                success: function(response){
                    console.log(response);
                    if(response.status === 'success'){
                        console.log(response.data.land_owner_name);
                        
                        $('input[name="land_owner_name"]').val(response.data.land_owner_name);
                        $('input[name="land_owner_id"]').val(response.data.land_owner_id);
                         $('input[name="relation_name"]').val(response.data.relation_name);
                        $('input[name="lo_dob"]').val(response.data.lo_dob);
                        $('input[name="lo_state"]').val(response.data.lo_state);
                        $('input[name="lo_district"]').val(response.data.lo_district);
                        $('input[name="lo_block"]').val(response.data.lo_block);
                        $('input[name="lo_panchayat"]').val(response.data.lo_panchayat);
                        $('input[name="lo_village"]').val(response.data.lo_village);
                        $('input[name="lo_aadhar"]').val(response.data.lo_aadhar);
                        $('input[name="lo_pan"]').val(response.data.lo_pan);
                        $('input[name="address"]').val(response.data.address);
                        $('input[name="mobile1"]').val(response.data.mobile1);
                        $('input[name="mobile2"]').val(response.data.mobile2);
                        $('input[name="nominee_name"]').val(response.data.nom_name);
                        $('input[name="nominee_mobile"]').val(response.data.nom_mobile);
                        $('input[name="nominee_address"]').val(response.data.nom_address);
                        
                    } else {
                        alert('Data not found!');
                    }
                }
            });
        } else {
            console.log("No matching option found for:", val);
        }
    });

});
</script>


    <script>
        // Show/hide bank name field based on payment mode
        document.getElementById('paymentMode').addEventListener('change', function() {
            const bankField = document.getElementById('bankNameField');
            const bankAccountField = document.getElementById('bankAccountField');
            const bankIfscField = document.getElementById('bankIfscField');
            if (this.value === 'bank') {
                bankField.style.display = 'block';
                bankAccountField.style.display = 'block';
                bankIfscField.style.display = 'block';
                bankField.querySelector('input').required = true;
                bankAccountField.querySelector('input').required = true;
                bankIfscField.querySelector('input').required = true;
            } else {
                bankField.style.display = 'none';
                bankAccountField.style.display = 'none';
                bankIfscField.style.display = 'none';
                bankField.querySelector('input').required = false;
                bankAccountField.querySelector('input').required = false;
                bankIfscField.querySelector('input').required = false;
            }
        });
    </script>
   <script>
$(document).ready(function () {

    $('#num_o_k').on('change', function () {

        let selectedValue = parseInt($(this).val()) || 0;

        // Clear old fields
        $('#khesraFields').html('');
        $('#rakwaFields').html('');
        $('#rateFields').html('');

        for (let i = 1; i <= selectedValue; i++) {
            $('#khesraFields').append(`
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Khesra No. ${i}</label>
                    <input type="text"
                           class="form-control"
                           name="khesra_no[]"
                           placeholder="Enter Khesra No. ${i}">
                </div>
            `);

            $('#rakwaFields').append(`
             
    <div class="col align-items-end mb-3 col-md-6">
       <label class="form-label fw-semibold mb-2"><strong>Rakuwa ${i}</strong></label>
       <div class="row align-items-end mb-3 col-md-12">
        <div class="col-md-3">
            <label class="form-label fw-semibold">Bigha</label>
            <input type="number" step="any" class="form-control" name="rakuwa[${i}][bigha]" placeholder="0">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Kattha</label>
            <input type="number" step="any" class="form-control" name="rakuwa[${i}][kattha]" placeholder="0">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Dhoor</label>
            <input type="number" step="any" class="form-control" name="rakuwa[${i}][dhoor]" placeholder="0">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Kadi</label>
            <input type="number" step="any" class="form-control" name="rakuwa[${i}][kadi]" placeholder="0">
        </div>

        <div class="col-md-3">
            <label class="form-label fw-semibold">Decimal</label>
            <input type="number" step="any" class="form-control" name="rakuwa[${i}][decimal]" placeholder="0">
        </div>
 </div>
    </div>
`);


                 $('#khataFields').append(`
               <div class="col-md-4 mb-3">
                                                                            <label class="form-label fw-semibold">Khata Number ${i}</label>
                                                                            <input type="number" step="0.01" class="form-control" name="khata[]" placeholder="Enter Khata Number - ${i}"">
                                                                        </div>  
            `);

           $('#rateFields').append(`
               <div class="col-md-4 mb-3">
                                                                            <label class="form-label fw-semibold">Rate Per Kattha ${i}</label>
                                                                            <input type="number" step="0.01" class="form-control" name="rate_per_katha[]" placeholder="Enter Rate Per Katha - ${i}"">
                                                                        </div>  
            `);
    

         
        }
    });

});
</script>

   
        <script>
document.getElementById('rakuwa').addEventListener('input', function () {
    let val = this.value;

    // allow only digits + one dot
    val = val.replace(/[^0-9.]/g, '');

    // allow only one dot
    const parts = val.split('.');
    if (parts.length > 2) {
        val = parts[0] + '.' + parts.slice(1).join('');
    }

    // ❌ integer not allowed → must contain dot
    if (!val.includes('.') && val.length > 0) {
        this.setCustomValidity("Only decimal value allowed (e.g. 10.25)");
    } else {
        this.setCustomValidity("");
    }

    this.value = val;
});
</script>

    


</body><grammarly-desktop-integration data-grammarly-shadow-root="true"></grammarly-desktop-integration>

</html>