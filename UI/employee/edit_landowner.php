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

        'aadhar' => 'aadhar_pdf',
        'pan' => 'pan_pdf',
        'bank' => 'bank_passbook_pdf',       
        'other_pdf' => 'other_pdf',
        'photo' => 'passport_photo',
        'signature' => 'sign',
        'khatiyaan' => 'khatiyaan_pdf',
        'jamabandi' => 'jamabandi_pdf',
        'lo_agreement' => 'lo_agreement_pdf',
        'registry_deed' => 'registry_deed_pdf',
        'link_deed' => 'link_deed_pdf',
        'final_deed' => 'final_deed_pdf',

        // nominee
        'nom_aadhar' => 'nom_aadhar_pdf',
        'nom_pan' => 'nom_pan_pdf',
        'nom_bank' => 'nom_bank_passbook_pdf',
      
        'nom_passport' => 'nom_passport_pdf',
        'nom_photo' => 'nom_passport_photo',
        
        'nom_other' => 'nom_other_pdf',
    ];

    // Agar invalid key aaye to stop
    if(!array_key_exists($clearKey, $allowedFiles)){
        die("Invalid file type");
    }

    $columnName = $allowedFiles[$clearKey];

    try{

        // 🔹 Pehle file path nikalo
        $stmt = $pdo->prepare("SELECT $columnName FROM tbl_landowner WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!empty($row[$columnName]) && file_exists($row[$columnName])){
            unlink($row[$columnName]); // folder se delete
        }

        // 🔹 DB me NULL karo
        $update = $pdo->prepare("UPDATE tbl_landowner SET $columnName = NULL WHERE id = ?");
        $update->execute([$id]);

        header("Location: edit_landowner.php?id=".$id);
        exit;

    }catch(PDOException $e){
        echo $e->getMessage();
        exit;
    }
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
   UPDATE EXISTING RECORD
==========================*/
if (isset($_POST['update']) && !empty($_POST['edit_id'])) {

    try {

        $pdo->beginTransaction();

        function nullIfEmpty($value){
            return ($value === "" || $value === "null") ? null : $value;
        }

        $id = $_POST['edit_id'];

        // ================= FETCH OLD RECORD =================
        $oldStmt = $pdo->prepare("SELECT * FROM tbl_landowner WHERE id = ?");
        $oldStmt->execute([$id]);
        $oldData = $oldStmt->fetch(PDO::FETCH_ASSOC);

        if(!$oldData){
            throw new Exception("Record not found.");
        }

        // ================= REQUIRED CHECK =================
        $land_owner_id = $_POST['land_owner_id'] ?? null;
        $land_id = $_POST['land_id'] ?? null;

        if(empty($land_owner_id) || empty($land_id)){
            throw new Exception("Land Owner ID and Land ID are required.");
        }

        // ================= STORE VARIABLES =================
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
        $agent_rate_per_katha = nullIfEmpty($_POST['agent_rate_per_katha'] ?? null);
        $agent_total_land_value = nullIfEmpty($_POST['agent_total_land_value'] ?? null);

        $khesra_no = !empty($_POST['khesra_no']) ? json_encode($_POST['khesra_no']) : null;
        $khata     = !empty($_POST['khata']) ? json_encode($_POST['khata']) : null;
        $rakuwa    = !empty($_POST['rakuwa']) ? json_encode($_POST['rakuwa']) : null;
        $chauhaddi = !empty($_POST['chauhaddi']) ? json_encode($_POST['chauhaddi']) : null;

        $uploadedFiles = [];

        function updateFile($fileInput, $oldValue, &$uploadedFiles){

            if(isset($_FILES[$fileInput]) && $_FILES[$fileInput]['error'] == 0){

                $folder = "/UI/admin/member_document/";
                if(!is_dir($folder)){
                    mkdir($folder,0777,true);
                }

                $filename = time().'_'.uniqid().'_'.basename($_FILES[$fileInput]['name']);
                $path = $folder.$filename;

                if(move_uploaded_file($_FILES[$fileInput]['tmp_name'],$path)){

                    $uploadedFiles[] = $path;

                    if(!empty($oldValue) && file_exists($oldValue)){
                        unlink($oldValue);
                    }

                    return $path;
                } else {
                    throw new Exception("File upload failed: ".$fileInput);
                }
            }

            return $oldValue;
        }

        // ================= OWNER DOCS =================
        $aadhar_pdf = updateFile('aadharcard', $oldData['aadhar_pdf'], $uploadedFiles);
        $pan_pdf = updateFile('pancard', $oldData['pan_pdf'], $uploadedFiles);
        $bank_passbook_pdf = updateFile('bankpassbook', $oldData['bank_passbook_pdf'], $uploadedFiles);
        $sign = updateFile('sign', $oldData['sign'], $uploadedFiles);
        $khatiyaan_pdf = updateFile('khatiyaan_pdf', $oldData['khatiyaan_pdf'], $uploadedFiles);
        $jamabandi_pdf = updateFile('jamabandi_pdf', $oldData['jamabandi_pdf'], $uploadedFiles);
        $lo_agreement_pdf = updateFile('lo_agreement_pdf', $oldData['lo_agreement_pdf'], $uploadedFiles);
        $registry_deed_pdf = updateFile('registry_deed_pdf', $oldData['registry_deed_pdf'], $uploadedFiles);
        $link_deed_pdf = updateFile('link_deed_pdf', $oldData['link_deed_pdf'], $uploadedFiles);
        $final_deed_pdf = updateFile('final_deed_pdf', $oldData['final_deed_pdf'], $uploadedFiles);
        $passport_photo = updateFile('passport_photo', $oldData['passport_photo'], $uploadedFiles);
        $other_pdf = updateFile('otherdoc', $oldData['other_pdf'], $uploadedFiles);

        // ================= BANK =================
        $account_name = nullIfEmpty($_POST['ach_name'] ?? null);
        $account_no = nullIfEmpty($_POST['ba_number'] ?? null);
        $account_type = nullIfEmpty($_POST['accountType'] ?? null);
        $bank_name = nullIfEmpty($_POST['b_name'] ?? null);
        $branch = nullIfEmpty($_POST['br_name'] ?? null);
        $ifsc_code = nullIfEmpty($_POST['ifsc'] ?? null);

        // ================= NOMINEE =================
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

        // ================= NOMINEE DOCS =================
        $nom_aadhar_pdf = updateFile('nom_aadharcard', $oldData['nom_aadhar_pdf'], $uploadedFiles);
        $nom_pan_pdf = updateFile('nom_pancard', $oldData['nom_pan_pdf'], $uploadedFiles);
        $nom_bank_passbook_pdf = updateFile('nom_bankpassbook', $oldData['nom_bank_passbook_pdf'], $uploadedFiles);
        $nom_passport_pdf = updateFile('nom_passport', $oldData['nom_passport_pdf'], $uploadedFiles);
        $nom_passport_photo = updateFile('nom_passport_photo', $oldData['nom_passport_photo'], $uploadedFiles);
        $nom_other_pdf = updateFile('nom_otherdoc', $oldData['nom_other_pdf'], $uploadedFiles);

        // ================= UPDATE QUERY =================
        $sql = "UPDATE tbl_landowner SET
            agent_id = :agent_id,
            land_owner_name = :land_owner_name,
            land_owner_id = :land_owner_id,
            land_id = :land_id,
            relation_name = :relation_name,
            lo_dob = :lo_dob,
            lo_state = :lo_state,
            lo_district = :lo_district,
            lo_block = :lo_block,
            lo_panchayat = :lo_panchayat,
            lo_village = :lo_village,
            lo_aadhar = :lo_aadhar,
            lo_pan = :lo_pan,
            agree_date = :agree_date,
            agree_dur = :agree_dur,
            jamabandi = :jamabandi,
            address = :address,
            mobile1 = :mobile1,
            mobile2 = :mobile2,
            mauze_name = :mauze_name,
            thana_no = :thana_no,
            khesra_no = :khesra_no,
            khata = :khata,
            rakuwa = :rakuwa,
            chauhaddi = :chauhaddi,
            rate_per_katha = :rate_per_katha,
            total_land_value = :total_land_value,
            aadhar_pdf = :aadhar_pdf,
            pan_pdf = :pan_pdf,
            bank_passbook_pdf = :bank_passbook_pdf,
            passport_photo = :passport_photo,
            other_pdf = :other_pdf,
            sign = :sign,
            khatiyaan_pdf = :khatiyaan_pdf,
            jamabandi_pdf = :jamabandi_pdf,
            lo_agreement_pdf = :lo_agreement_pdf,
            registry_deed_pdf = :registry_deed_pdf,
            link_deed_pdf = :link_deed_pdf,
            final_deed_pdf = :final_deed_pdf,
            account_name = :account_name,
            account_no = :account_no,
            account_type = :account_type,
            bank_name = :bank_name,
            branch = :branch,
            ifsc_code = :ifsc_code,
            nominee_name = :nominee_name,
            nominee_relation = :nominee_relation,
            nominee_so_do_wo = :nominee_so_do_wo,
            nominee_dob = :nominee_dob,
            nominee_mobile = :nominee_mobile,
            nominee_alternate_mobile = :nominee_alternate_mobile,
            nominee_email = :nominee_email,
            nominee_aadhar = :nominee_aadhar,
            nominee_pan = :nominee_pan,
            nominee_address = :nominee_address,
            nominee_pincode = :nominee_pincode,
            nominee_state = :nominee_state,
            nominee_district = :nominee_district,
            nom_aadhar_pdf = :nom_aadhar_pdf,
            nom_pan_pdf = :nom_pan_pdf,
            nom_bank_passbook_pdf = :nom_bank_passbook_pdf,
            nom_passport_pdf = :nom_passport_pdf,
            nom_passport_photo = :nom_passport_photo,
            nom_other_pdf = :nom_other_pdf,
            agent_rate_per_katha = :agent_rate_per_katha,
            agent_total_land_value = :agent_total_land_value
            
        WHERE id = :id";

       $stmt = $pdo->prepare($sql);

$stmt->execute([
    ':agent_id' => $agent_id,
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
    ':sign' => $sign,
    ':khatiyaan_pdf' => $khatiyaan_pdf,
    ':jamabandi_pdf' => $jamabandi_pdf,
    ':lo_agreement_pdf' => $lo_agreement_pdf,
    ':registry_deed_pdf' => $registry_deed_pdf,
    ':link_deed_pdf' => $link_deed_pdf,
    ':final_deed_pdf' => $final_deed_pdf,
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
    ':agent_rate_per_katha' => $agent_rate_per_katha,
    ':agent_total_land_value' => $agent_total_land_value,
    ':id' => $id
]);

        $pdo->commit();

        echo "<script>
            alert('Record Updated Successfully!');
            window.location.href='update_landowner.php';
        </script>";
        exit;

    } catch(Exception $e){

        $pdo->rollBack();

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
        $pdo->prepare("DELETE FROM land_payment_transactions WHERE land_owner_id = ?")->execute([$delete_id]);
        // Delete land owner
        $stmt = $pdo->prepare("DELETE FROM land_owner_payments WHERE id = ?");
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
    $stmt = $pdo->prepare("SELECT * FROM tbl_landowner WHERE id = ?");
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
                                Add Land Owner Details
                            </h2>
                            <div class="row justify-content-center col-11 rounded-4" style="margin: unset!important;">
                                <div class="col-md-12 rounded">
                                    <div style="background: #fff; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">

                                        
                                        <div class="">
                                            <div class="col-12 mt-5" style="margin: unset!important;">
                                                <div class="card shadow rounded-4 mb-5 mt-3 shadow-lg">
                                                    <!-- <div class="card-header bg-primary text-white rounded-top-4">
                                                        <h4 class="mb-0">
                                                            <h4 class="mb-0"><?php echo isset($edit_id) ? 'Edit Land Owner Payment' : 'Add Land Owner Payment'; ?></h4>
                                                        </h4>
                                                    </div> -->
                                                    <div class="card-body p-4">

                                              
                                                        <form method="post" id="landOwnerForm" enctype="multipart/form-data">
                                                            <input type="hidden" name="edit_id" value="<?php echo $edit_id ?? ''; ?>">

                                                            <!-- Basic Land Owner Details -->
                                                            <div class="card mb-4">
                                                                <!-- <div class="card-header bg-primary text-white">
                                                                    <h5 class="mb-0">Land Owner Details</h5>
                                                                </div> -->
                                                                <div class="card-body">
                                                                    <div class="row" id="khesraContainer">
                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Land Owner Name <span class="text-danger">*</span></label>
                                                                           <input 
    type="text"
    class="form-control" 
    name="land_owner_name" 
    id="land_owner_name"
    list="designationList"
    placeholder="-- Select/Enter Landowner Name"
    required
    value="<?= htmlspecialchars($edit_data['land_owner_name'] ?? '') ?>"
>

<datalist id="designationList">
    <?php 
        $stmt = $pdo->prepare("SELECT land_owner_id, land_owner_name, nom_name FROM land_owner_payments");
        $stmt->execute();
        $sponsors = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach($sponsors as $row):
    ?>
    <option data-id="<?= $row['land_owner_id'] ?>" value="<?= htmlspecialchars($row['land_owner_id']) ?>">
        <?= htmlspecialchars($row['land_owner_name']) ?>
    </option>
    <?php endforeach; ?>
</datalist>
                                                                        </div>
                                                                        <?php
try {

    // Check max numeric part from land_owner_id
    $stmt = $pdo->prepare("
        SELECT MAX(
            CAST(SUBSTRING_INDEX(land_owner_id, '/', -1) AS UNSIGNED)
        ) as max_id
        FROM tbl_landowner
        WHERE land_owner_id LIKE 'JV/LO/%'
    ");

    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result['max_id']) {
        $nextId = 1;
    } else {
        $nextId = $result['max_id'] + 1;
    }

    // Format with leading zero (01, 02, 03...)
    $formattedId = 'JV/LO/' . str_pad($nextId, 2, '0', STR_PAD_LEFT);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>
                                                     
                                                                        <div class="col-md-6 mb-3">
    <label class="form-label fw-semibold">Land Owner ID</label>
    <input 
        type="text" 
        class="form-control" 
        name="land_owner_id" 
        value="<?php echo htmlspecialchars($edit_data['land_owner_id'] ?? $formattedId); ?>"
        readonly
    >
</div>

    <?php
try {

    // Check max numeric part from land_owner_id
    $stmt = $pdo->prepare("
        SELECT MAX(
            CAST(SUBSTRING_INDEX(land_id, '/', -1) AS UNSIGNED)
        ) as max_id
        FROM tbl_landowner
        WHERE land_id LIKE 'JV/LI/%'
    ");

    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result['max_id']) {
        $nextId = 1;
    } else {
        $nextId = $result['max_id'] + 1;
    }

    // Format with leading zero (01, 02, 03...)
    $formattedId = 'JV/LI/' . str_pad($nextId, 2, '0', STR_PAD_LEFT);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>
                                                     
                                                                        <div class="col-md-6 mb-3">
    <label class="form-label fw-semibold">Land ID</label>
    <input 
        type="text" 
        class="form-control" 
        name="land_id" 
        value="<?php echo htmlspecialchars($edit_data['land_id'] ?? $formattedId); ?>"
        readonly
    >
</div>


 <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Select Agent<span class="text-danger">*</span></label>
                                                                           <input 
    type="text"
    class="form-control" 
    name="agent_id" 
    id="agent_id"
    list="agentList"
    placeholder="-- Select/Enter Agent Name"
    required
    value="<?= htmlspecialchars($edit_data['agent_id'] ?? '') ?>"
>

<datalist id="agentList">
    <?php 
        $stmt = $pdo->prepare("SELECT agent_id, full_name FROM agent_regist");
        $stmt->execute();
        $sponsors = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach($sponsors as $row):
    ?>
    <option value="<?= htmlspecialchars($row['agent_id']) ?>">
        <?= htmlspecialchars($row['full_name']) ?>
    </option>
    <?php endforeach; ?>
</datalist>
                                                                        </div>


                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">S/o, W/o, D/o</label>
                                                                            <input type="text" class="form-control" name="relation_name" value="<?php echo htmlspecialchars($edit_data['relation_name'] ?? ''); ?>">
                                                                        </div>

                                                                         <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Date Of Birth</label>
                                                                            <input type="date" class="form-control" name="lo_dob" value="<?php echo htmlspecialchars($edit_data['lo_dob'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">State</label>
                                                                            <input type="text" class="form-control" name="lo_state" value="<?php echo htmlspecialchars($edit_data['lo_state'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">District</label>
                                                                            <input type="text" class="form-control" name="lo_district" value="<?php echo htmlspecialchars($edit_data['lo_district'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Block</label>
                                                                            <input type="text" class="form-control" name="lo_block" value="<?php echo htmlspecialchars($edit_data['lo_block'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Panchayat</label>
                                                                            <input type="text" class="form-control" name="lo_panchayat" value="<?php echo htmlspecialchars($edit_data['lo_panchayat'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Village</label>
                                                                            <input type="text" class="form-control" name="lo_village" value="<?php echo htmlspecialchars($edit_data['lo_village'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Aadhar Number</label>
                                                                            <input type="number" class="form-control" name="lo_aadhar" value="<?php echo htmlspecialchars($edit_data['lo_aadhar'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">PAN Number</label>
                                                                            <input type="text" class="form-control" name="lo_pan" value="<?php echo htmlspecialchars($edit_data['lo_pan'] ?? ''); ?>">
                                                                        </div>

                                                                         <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Agreement Date</label>
                                                                            <input type="date" class="form-control" name="agree_date" value="<?php echo htmlspecialchars($edit_data['agree_date'] ?? ''); ?>">
                                                                        </div>

                                                                         <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Agreement Duration(In Months)</label>
                                                                            <input type="text" class="form-control" name="agree_dur" value="<?php echo htmlspecialchars($edit_data['agree_dur'] ?? ''); ?>">
                                                                        </div>

                                                                         <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Jamabandi Number</label>
                                                                            <input type="text" class="form-control" name="jamabandi" value="<?php echo htmlspecialchars($edit_data['jamabandi'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-12 mb-3">
                                                                            <label class="form-label fw-semibold">Address</label>
                                                                            <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($edit_data['address'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Mobile No. (1)</label>
                                                                            <input type="text" class="form-control" name="mobile1" value="<?php echo htmlspecialchars($edit_data['mobile1'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Mobile No. (2)</label>
                                                                            <input type="text" class="form-control" name="mobile2" value="<?php echo htmlspecialchars($edit_data['mobile2'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Mauza Name</label>
                                                                            <input type="text" class="form-control" name="mauze_name" value="<?php echo htmlspecialchars($edit_data['mauze_name'] ?? ''); ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Thana No.</label>
                                                                            <input type="text" class="form-control" name="thana_no" value="<?php echo htmlspecialchars($edit_data['thana_no'] ?? ''); ?>">
                                                                        </div>

                                                                         <div class="col-md-6 mb-3">
                                                                        <label class="form-label fw-semibold">Old Khesra No.</label>
                                                                        <input type="text"
                                                                            class="form-control"
                                                                            name="khesra_no[old_khesra_no]"
                                                                            placeholder="Enter Old Khesra No."
                                                                            value="<?= jsonToText1($edit_data['khesra_no'], 'old') ?? 'null' ?>">
                                                                            
                                                                            
                                                                    </div>

                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label fw-semibold">New Khesra No.</label>
                                                                        <input type="text"
                                                                            class="form-control"
                                                                            name="khesra_no[new_khesra_no]"
                                                                            placeholder="Enter New Khesra No."
                                                                             value="<?= jsonToText1($edit_data['khesra_no'], 'new') ?? 'null' ?>">
                                                                            
                                                                            
                                                                            
                                                                    </div>

                                                                     <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Old Khata Number </label>
                                                                            <input type="text"  class="form-control" name="khata[old_khata]" placeholder="Enter Old Khata Number" value="<?= jsonToText1($edit_data['khata'], 'old') ?? 'null' ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">New Khata Number </label>
                                                                            <input type="text"  class="form-control" name="khata[new_khata]" placeholder="Enter New Khata Number" value="<?= jsonToText1($edit_data['khata'], 'new') ?? 'null' ?>">
                                                                        </div>

                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Rate Per Kattha</label>
                                                                            <input type="number" step="0.01" class="form-control" name="rate_per_katha" placeholder="Enter Rate Per Katha" value="<?php echo htmlspecialchars($edit_data['rate_per_katha'] ?? ''); ?>">
                                                                        </div>  

                                                                         <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Total Land Value <span class="text-danger">*</span></label>
                                                                            <input type="number" step="0.01" class="form-control" name="total_land_value" required id="totalLandValue" value="<?php echo htmlspecialchars($edit_data['total_land_value'] ?? ''); ?>">
                                                                        </div>

                                                                         <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Agent Rate Per Kattha(comission)</label>
                                                                            <input type="number" step="0.01" class="form-control" name="agent_rate_per_katha" placeholder="Enter Agent Rate Per Katha" value="<?php echo htmlspecialchars($edit_data['agent_rate_per_katha'] ?? ''); ?>">
                                                                        </div> 
                                                                        
                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label fw-semibold">Agent Total Land Value <span class="text-danger">*</span></label>
                                                                            <input type="number" step="0.01" class="form-control" name="agent_total_land_value" required id="agentTotalLandValue" value="<?php echo htmlspecialchars($edit_data['agent_total_land_value'] ?? ''); ?>">
                                                                        </div>


                                                                    <div class="col align-items-end mb-3 col-md-12">
       <label class="form-label fw-semibold mb-2"><strong>Rakwa</strong></label>
       <div class="row align-items-end mb-3 col-md-12">
        <div class="col-md-2">
            <label class="form-label fw-semibold">Bigha</label>
            <input type="number" step="any" class="form-control" name="rakuwa[bigha]" placeholder="0" value="<?= jsonToText2($edit_data['rakuwa'], 'bigha') ?? 'null' ?>">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Kattha</label>
            <input type="number" step="any" class="form-control" name="rakuwa[kattha]" placeholder="0" value="<?= jsonToText2($edit_data['rakuwa'], 'kattha') ?? 'null' ?>">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Dhoor</label>
            <input type="number" step="any" class="form-control" name="rakuwa[dhoor]" placeholder="0" value="<?= jsonToText2($edit_data['rakuwa'], 'dhoor') ?? 'null' ?>">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Kanma</label>
            <input type="number" step="any" class="form-control" name="rakuwa[kanma]" placeholder="0" value="<?= jsonToText2($edit_data['rakuwa'], 'kanma') ?? 'null' ?>">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Dismil</label>
            <input type="number" step="any" class="form-control" name="rakuwa[dismil]" placeholder="0" value="<?= jsonToText2($edit_data['rakuwa'], 'dismil') ?? 'null' ?>">
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold">Squarefeet</label>
            <input type="number" step="any" class="form-control" name="rakuwa[squarefeet]" placeholder="0" value="<?= jsonToText2($edit_data['rakuwa'], 'squarefeet') ?? 'null' ?>">
        </div>
 </div>
    </div>

     <div class="col align-items-end mb-3 col-md-12">
       <label class="form-label fw-semibold mb-2"><strong>Chauhaddi</strong></label>
       <div class="row align-items-end mb-3 col-md-12">
        <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">North</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[north]" placeholder="North" value="<?= jsonToText2($edit_data['chauhaddi'], 'north') ?? 'null' ?>">
        </div>

        <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">East</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[east]" placeholder="East" value="<?= jsonToText2($edit_data['chauhaddi'], 'east') ?? 'null' ?>">
        </div>

        <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">South</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[south]" placeholder="South" value="<?= jsonToText2($edit_data['chauhaddi'], 'south') ?? 'null' ?>">
        </div>

        <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">West</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[west]" placeholder="West" value="<?= jsonToText2($edit_data['chauhaddi'], 'west') ?? 'null' ?>">
        </div>

        <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">North-East</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[northeast]" placeholder="North-East" value="<?= jsonToText2($edit_data['chauhaddi'], 'northeast') ?? 'null' ?>">
        </div>

        <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">North-West</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[northwest]" placeholder="North-West" value="<?= jsonToText2($edit_data['chauhaddi'], 'northwest') ?? 'null' ?>">
        </div>

         <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">South-West</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[southwest]" placeholder="South-West" value="<?= jsonToText2($edit_data['chauhaddi'], 'southwest') ?? 'null' ?>">
        </div>

         <div class="col-md-3 my-2">
            <label class="form-label fw-semibold">South-East</label>
            <input type="text" step="any" class="form-control" name="chauhaddi[southeast]" placeholder="South-East" value="<?= jsonToText2($edit_data['chauhaddi'], 'southeast') ?? 'null' ?>">
        </div>
 </div>
    </div>

     <!-- File Upload -->
                                                                     
 

                                                                        <div class="col-md-12 mb-3 d-flex align-items-center flex-wrap">
                                                                            

                                                                    <div class="col-md-4 my-3">
                                                            <b>Upload Aadhar Card</b>
                                                             <?php if (!empty($edit_data['aadhar_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['aadhar_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=aadhar"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="aadharcard" type="file" class="form-control" accept=".pdf" id="aadhar" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload PAN Card</b>
                                                            <?php if (!empty($edit_data['pan_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['pan_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=pan"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="pancard" type="file" class="form-control" accept=".pdf" id="pancard" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload Bank Passbook</b>
                                                            <?php if (!empty($edit_data['bank_passbook_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['bank_passbook_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=bank"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        
                                                        <div class="col-md-4 my-3">
                                                            <b>Upload Passport Size Photo </b>
                                                            <?php if (!empty($edit_data['passport_photo'])): ?>
    <a href="/UI/admin/<?= $edit_data['passport_photo'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=photo"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="passport_photo" type="file" class="form-control" accept="image/*" id="passport_photo" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                         <div class="col-md-4 my-3">
                                                            <b>Upload Signature Photo </b>
                                                            <?php if (!empty($edit_data['sign'])): ?>
    <a href="/UI/admin/<?= $edit_data['sign'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=signature"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="sign" type="file" class="form-control" accept="image/*" id="sign" require>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload Khatiyaan PDF</b>
                                                            <?php if (!empty($edit_data['khatiyaan_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['khatiyaan_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=khatiyaan"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="khatiyaan_pdf" type="file" class="form-control" accept=".pdf" id="khatiyaan_pdf" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload Jamabandi PDF</b>
                                                            <?php if (!empty($edit_data['jamabandi_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['jamabandi_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=jamabandi"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="jamabandi_pdf" type="file" class="form-control" accept=".pdf" id="jamabandi_pdf" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload LO Agreement PDF</b>
                                                            <?php if (!empty($edit_data['lo_agreement_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['lo_agreement_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=lo_agreement"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="lo_agreement_pdf" type="file" class="form-control" accept=".pdf" id="lo_agreement_pdf" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload RegistryDeed(Kewala) PDF </b>
                                                             <?php if (!empty($edit_data['registry_deed_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['registry_deed_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=registry_deed"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="registry_deed_pdf" type="file" class="form-control" accept=".pdf" id="registry_deed_pdf" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload LinkDeed PDF </b>
                                                             <?php if (!empty($edit_data['link_deed_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['link_deed_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=link_deed"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="link_deed_pdf" type="file" class="form-control" accept=".pdf" id="link_deed_pdf" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                        <div class="col-md-4 my-3">
                                                            <b>Upload FinalDeed PDF </b>
                                                           <?php if (!empty($edit_data['final_deed_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['final_deed_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=final_deed"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                            <input name="final_deed_pdf" type="file" class="form-control" accept=".pdf" id="final_deed_pdf" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>

                                                       


                                                        <div class="col-md-4 my-3">
                                                            <b>Upload Other Documents</b>

                                                            <?php if (!empty($edit_data['other_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['other_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=other_pdf"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>

                                                            <input name="otherdoc" type="file" class="form-control" accept=".pdf" id="otherdoc" multiple>
                                                            <small class="text-muted" id="proofHint"></small>
                                                        </div>


                                                                        </div>
                                                        <!-- ==================== Bank DETAILS  start==================== -->
                                                        <div class="col-md-12">

                                                            <h2>Bank Details</h2>
                                                            <hr>
                                                            <div class="row">
                                                                <div class="col-md-4">
                                                                    <b>Account Holder Name:</b>
                                                                    <i><input name="ach_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $edit_data['account_name'] ?? '' ?>"></i>
                                                                </div>




                                                                <div class="col-md-4">
                                                                    <b> Bank A/c No:</b>

                                                                    <i> <input name="ba_number" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $edit_data['account_no'] ?? '' ?>"></i>
                                                                </div>

                                                                <div class="col-md-4">

                                                                    <b>Select Account Type</b>
                                                                    <select class="form-control" id="accountType" name="accountType">
                                                                        <option value="">-- Select Account Type --</option>
                                                                        <option value="saving" <?= ($edit_data['account_type'] ?? '') == 'saving'  ? 'selected' : '' ?>>Saving Account</option>
                                                                        <option value="current" <?= ($edit_data['account_type'] ?? '') == 'current' ? 'selected' : '' ?>>Current Account</option>
                                                                        <option value="cc" <?= ($edit_data['account_type'] ?? '') == 'cc'      ? 'selected' : '' ?>>Cash Credit Account</option>
                                                                        <option value="od" <?= ($edit_data['account_type'] ?? '') == 'od'      ? 'selected' : '' ?>>Over Draft Account</option>
                                                                    </select>

                                                                </div>


                                                            </div>

                                                            <div class="row">
                                                                <div class="col-md-4">
                                                                    <b>Bank Name:</b>

                                                                    <i> <input name="b_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $edit_data['bank_name'] ?? '' ?>"></i>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <b>
                                                                        Branch Name:
                                                                    </b>
                                                                    <i>
                                                                        <input name="br_name" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $edit_data['branch'] ?? '' ?>">
                                                                    </i>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>
                                                                        IFSC Code:</b>
                                                                    <i><input name="ifsc" type="text" id="" class="form-control" style="font-weight:bold;" value="<?= $edit_data['ifsc_code'] ?? '' ?>"></i>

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
                                                                    <input name="nominee_name" type="text" class="form-control" value="<?= $edit_data['nominee_name'] ?? ''  ?>">
                                                                </div>

                                                                <div class="col-md-3">
                                                                    <label><b>Relation</b></label>
                                                                    <input name="nominee_relation" type="text" class="form-control" placeholder="e.g. Father, Wife" value="<?= $edit_data['nominee_relation'] ?? '' ?>">
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label><b>S/o, D/o, W/o</b></label>
                                                                    <input name="nominee_so_do_wo" type="text" class="form-control" value="<?= $edit_data['nominee_so_do_wo'] ?? '' ?>">
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <label><b>Date of Birth</b></label>
                                                                    <input name="nominee_dob" type="date" class="form-control" value="<?= $edit_data['nominee_dob'] ?? ''  ?>">
                                                                </div>
                                                            </div>

                                                            <div class="row g-3 mt-2">
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Mobile No</b></label>
                                                                    <input name="nominee_mobile" type="text" class="form-control" maxlength="10" value="<?= $edit_data['nominee_mobile'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Alternate Mobile No</b></label>
                                                                    <input name="nominee_alternate_mobile" type="text" class="form-control" maxlength="10" value="<?= $edit_data['nominee_alternate_mobile'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Email Id</b></label>
                                                                    <input name="nominee_email" type="email" class="form-control" value="<?= $edit_data['nominee_email'] ?? ''  ?>">
                                                                </div>
                                                            </div>

                                                            <div class="row g-3 mt-2">
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Aadhar</b></label>
                                                                    <input name="nominee_aadhar" type="text" class="form-control" maxlength="12" value="<?= $edit_data['nominee_aadhar'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee PAN</b></label>
                                                                    <input name="nominee_pan" type="text" class="form-control" style="text-transform:uppercase;" maxlength="10" value="<?= $edit_data['nominee_pan'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee Address</b></label>
                                                                    <input name="nominee_address" type="text" class="form-control" value="<?= $edit_data['nominee_address'] ?? ''  ?>">
                                                                </div>
                                                            </div>

                                                            <div class="row g-3 mt-2">
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee PIN Code</b></label>
                                                                    <input name="nominee_pincode" type="text" class="form-control" maxlength="6" value="<?= $edit_data['nominee_pincode'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee State</b></label>
                                                                    <input name="nominee_state" type="text" class="form-control" value="<?= $edit_data['nominee_state'] ?? ''  ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label><b>Nominee District</b></label>
                                                                    <input name="nominee_district" type="text" class="form-control" value="<?= $edit_data['nominee_district'] ?? ''  ?>">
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
                                                                   <?php if (!empty($edit_data['nom_aadhar_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['nom_aadhar_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=nom_aadhar"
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
                                                                     <?php if (!empty($edit_data['nom_pan_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['nom_pan_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=nom_pan"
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
                                                                    <?php if (!empty($edit_data['nom_bank_passbook_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['nom_bank_passbook_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=nom_bank"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                                    <input name="nom_bankpassbook" type="file" class="form-control" accept=".pdf" id="bankpassbook" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                               

                                                                <div class="col-md-4">
                                                                    <b>Upload Passport </b>
                                                                   <?php if (!empty($edit_data['nom_passport_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['nom_passport_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=nom_passport"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>                                          <input name="nom_passport" type="file" class="form-control" accept=".pdf" id="passport" multiple>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <b>Upload Passport Size Photo </b>
                                                                    <?php if (!empty($edit_data['nom_passport_photo'])): ?>
    <a href="/UI/admin/<?= $edit_data['nom_passport_photo'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=nom_photo"
       class="btn btn-sm btn-danger text-center"
       onclick="return confirm('Delete this file?')">
       Clear
    </a>
<?php endif; ?>
                                                                    <input name="nom_passport_photo" type="file" class="form-control" accept="image/*" id="passport_photo" require>
                                                                    <small class="text-muted" id="proofHint"></small>
                                                                </div>


                                                                <div class="col-md-4">
                                                                    <b>Upload Other Documents</b>

                                                                      <?php if (!empty($edit_data['nom_other_pdf'])): ?>
    <a href="/UI/admin/<?= $edit_data['nom_other_pdf'] ?>" target="_blank">View</a>

    <a href="?id=<?= $_GET['id'] ?>&clear=nom_other"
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
                                                        <!-- ==================== Nominee Document Upload  start==================== -->

                                                                        





                                                                    </div>

                                                                    <!-- Form Action Buttons for Land Owner Details -->
                                                                    <div class="text-end mt-3">
                                                                        <button type="submit" name="<?php echo isset($edit_id) ? 'update' : 'submit'; ?>" class="btn btn-success px-4 rounded-pill">
                                                                            <i class="fas fa-save"></i> <?php echo isset($edit_id) ? 'Update Land Owner Details' : 'Add Land Owner'; ?>
                                                                        </button>
                                                                        <a href="landowner.php" class="btn btn-warning px-4 rounded-pill text-white" style="text-decoration: none;">
                                                                            <i class="fas fa-times"></i> Cancel
                                                                        </a>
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