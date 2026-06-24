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


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle update request
if (isset($_POST['update'])) {
// $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "<pre>";
    // var_dump($_POST);    
    // echo "</pre>";
    // exit();
   $m_id      = $_POST['staff_id'];
$proofType = $_POST['proofType'] ?? null;

/* -----------------------------
   1️⃣ Get old file name
--------------------------------*/
$old = $pdo->prepare("SELECT address_proof_file FROM tbl_kyc WHERE sponsor_id = ?");
$old->execute([$m_id]);
$oldFile = $old->fetchColumn();   // may be null or comma string

/* -----------------------------
   2️⃣ File upload config
--------------------------------*/
$upload_dir = '/UI/admin/member_document/';
$allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
$files = [];

/* -----------------------------
   3️⃣ Check if NEW file uploaded
--------------------------------*/
if (
    isset($_FILES['address_proof_file']) &&
    !empty($_FILES['address_proof_file']['name'][0])
) {

    // 🔥 NEW FILE UPLOADED → delete old files
    if ($oldFile) {
        foreach (explode(',', $oldFile) as $f) {
            $path = $upload_dir . $f;
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    // Upload new files
    foreach ($_FILES['address_proof_file']['name'] as $k => $n) {

        if ($_FILES['address_proof_file']['error'][$k] !== UPLOAD_ERR_OK) {
            continue;
        }

        $tmp  = $_FILES['address_proof_file']['tmp_name'][$k];
        $type = mime_content_type($tmp);

        if (in_array($type, $allowed)) {
            $ext   = pathinfo($n, PATHINFO_EXTENSION);
            $fname = time() . rand(1000, 9999) . '.' . $ext;

            if (move_uploaded_file($tmp, $upload_dir . $fname)) {
                $files[] = $fname;
            }
        }
    }

    // Safety check
    if (empty($files)) {
        die("File upload failed");
    }

    $all_files = implode(',', $files);

} else {
    // 🔥 NO NEW FILE → keep old file
    $all_files = $oldFile;
}

$kyc = $pdo->prepare("
    INSERT INTO tbl_kyc (sponsor_id, address_proof_file)
    VALUES (:sid, :file)
    ON DUPLICATE KEY UPDATE
        address_proof_file = VALUES(address_proof_file),
        updated_at = NOW()
");

$kyc->execute([
    'sid'  => $m_id,
    'file' => $all_files
]);





    $sql = "
INSERT INTO tbl_bank_details 
(member_id, account_name, account_no, bank_name, branch, ifsc_code, created_at,updated_at)
VALUES 
(:id, :acc_name, :acc_no, :b_name, :br, :ifsc, NOW(),NOW())
ON DUPLICATE KEY UPDATE
    account_name = VALUES(account_name),
    account_no   = VALUES(account_no),
    bank_name    = VALUES(bank_name),
    branch       = VALUES(branch),
    ifsc_code    = VALUES(ifsc_code),
    updated_at   = NOW()
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id'       => $_POST['staff_id'],
    'acc_name' => $_POST['ach_name'] ?? null,
    'acc_no'   => $_POST['ba_number'] ?? null,
    'b_name'   => $_POST['b_name'] ?? null,
    'br'       => $_POST['br_name'] ?? null,
    'ifsc'     => $_POST['ifsc'] ?? null
]);

    // --- SAFE INPUT FETCH (NO warnings, no undefined index) ---
     $member_id        = $_POST['staff_id']        ?? '';   
    $s_name            = $_POST['staff_name']      ?? '';
    $spouse            = $_POST['spouse']          ?? '';
    $parents           = $_POST['parents']         ?? '';
    $gender            = $_POST['gender']            ?? '';
    $date_of_birth     = $_POST['dob']     ?? '';
    $doj     = $_POST['doj']     ?? '';
    $m_email           = $_POST['email']           ?? '';
    $m_num             = $_POST['mobile']             ?? '';
    $address           = $_POST['address']           ?? '';
    $city              = $_POST['city']              ?? '';
    $state_name        = $_POST['state_name']        ?? '';
    $aadhar            = $_POST['aadhar']            ?? '';
    $pan        = $_POST['pan']        ?? '';
    $designation       = $_POST['designation']       ?? '';
    $address_proof_type= $_POST['proofType']?? '';
    $martial        = $_POST['marital']        ?? '';
    $anniversary       = $_POST['anniversary'] ?? null;
    $alternate      = $_POST['alternate']        ?? '';
    $native       = $_POST['native']        ?? '';
    $pin       = $_POST['pincode']        ?? '';
    $password       = $_POST['password']        ?? '';
    $nationality       = $_POST['nationality']        ?? '';
  $bloodgroup    = $_POST['bloodgroup'] ?? null;
    


    // --- UPDATE QUERY WITH JSON APPEND ---
  $update_regist = "
    UPDATE adm_regist
    SET 

    full_name = :full_name,
    mother_name = :mother_name,
    father_spouse_name = :father_spouse_name,
    gender = :gender,
    designation = :designation1,
    dob = :dob,
    doj = :doj,
    anniversary_date = :anniversary_date,
    contact_no = :contact_no,
    email = :email,
    password = :password,
    create_time = :create_time,
    communication_address = :communication_address,
    city = :city,
    aadhar_no = :aadhar_no,
    pan_no = :pan_no,   
    alternate_no = :alternate_no,
    native_place = :native_place,
    pin_code = :pin_code,
    marital_status = :marital_status,
    nationality = :nationality,    
    proof_type=:proof_type,
    blood_group = :blood_group,

    

        designations = JSON_ARRAY_APPEND(
            COALESCE(designations, JSON_ARRAY()),
            '$',
            JSON_OBJECT(
                'designation', :designation123,
                'date', :designation_date
            )
        )

    WHERE member_id = :member_id
";

    $stmt_regist = $pdo->prepare($update_regist);

   $params = [
    'full_name'       => $s_name,
    'mother_name'     => $parents,
    'father_spouse_name' => $spouse,
    'gender'          => $gender,
    'designation1'    => $designation,
    'dob'             => $date_of_birth,
    'doj'             => $doj,
    'anniversary_date'=> $anniversary,
    'contact_no'      => $m_num,
    'email'           => $m_email,
    'password'        => $password,
    'create_time'     => date('Y-m-d H:i:s'),
    'communication_address' => $address,
    'city'            => $city,
    'aadhar_no'       => $aadhar,
    'pan_no'          => $pan,
    'member_id'       => $member_id,
    'alternate_no'    => $alternate,
    'native_place'    => $native,
    'pin_code'        => $pin,
    'marital_status'  => $martial,
    'nationality'       => $nationality,
    'proof_type'      => $address_proof_type,
    'designation123'   => $designation,
    'designation_date' => date('Y-m-d'),
    'blood_group'     => $bloodgroup,
];

try {
    $stmt_regist = $pdo->prepare($update_regist);
    $stmt_regist->execute($params);

     echo "<script>alert('Profile Updated Successfully!');</script>";
    header("Location: updateadm.php");
     exit;

} catch (PDOException $e) {

    echo "<pre>";
    echo "SQL ERROR: " . $e->getMessage() . "\n\n";
    print_r($stmt_regist->errorInfo());
    echo "</pre>";
    exit;
}


  

//     echo "<script>alert('Member data including KYC updated successfully!');</script>";
//    header("Location: Editprofile.php");
// exit();
}

if (isset($_POST['delete']) && !empty($_POST['del_id'])) {
    $del_id = $_POST['del_id'];

    try {
        // ================= START TRANSACTION =================
        $pdo->beginTransaction();

        // ================= DELETE adm_regist =================
        $stmt1 = $pdo->prepare("DELETE FROM adm_regist WHERE member_id = :member_id");
        $stmt1->execute([':member_id' => $del_id]);

        // ================= DELETE tbl_bank_details =================
        $stmt2 = $pdo->prepare("DELETE FROM tbl_bank_details WHERE member_id = :member_id");
        $stmt2->execute([':member_id' => $del_id]);

        // ================= DELETE tbl_kyc =================
        $stmt3 = $pdo->prepare("DELETE FROM tbl_kyc WHERE sponsor_id = :member_id");
        $stmt3->execute([':member_id' => $del_id]);

          // ================= DELETE adm_salary =================
        $stmt4 = $pdo->prepare("DELETE FROM adm_salary WHERE staff_id = :member_id");
        $stmt4->execute([':member_id' => $del_id]);

          // ================= DELETE adm_salary =================
        $stmt4 = $pdo->prepare("DELETE FROM tbl_hire WHERE sponsor_id = :member_id");
        $stmt4->execute([':member_id' => $del_id]);
        // ================= COMMIT =================
        $pdo->commit();

        echo "<script>alert('Record deleted successfully!');</script>";
        header("Location: updateadm.php");
        exit;

    } catch (PDOException $e) {
        // ================= ROLLBACK IF ANY ERROR =================
        $pdo->rollBack();
        echo "<pre>";
        echo "SQL ERROR: " . $e->getMessage() . "\n\n";
        echo "Error info: ";
        print_r($pdo->errorInfo());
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


</head>

<body class="hold-transition skin-blue sidebar-mini">

    <div class="wrapper">
        <div class="container-scroller">

            <!-- partial -->
            <div class="page-body-wrapper">

                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        <div class="col-md-11 rounded">
                            <div class="card">


                                <div class="container" style="padding-top: 50px; padding-bottom: 50px;">

                                    <div class="col-md-12">
                                        <div style="background: #fff; padding: 20px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                            <h2>Edit Employee Profile</h2>
                                            <hr>



                                            <div id="">

                                                <hr>
                                                <div class="box-contant" style="padding: 10px 0px;overflow-x:auto;">
                                                   <table id="staffTable" class="display table table-bordered table-striped" style="width:100%;">
<thead>
<tr> 
    <th>Action</th>
     <th>Employee ID</th>
    <th>Employee Status</th>
   
    <th>Employee Name</th>
    <th>Blood Group</th>
    <th>S/O, D/O, Spouse's Name</th>
    <th>Parents Name</th>
    <th>Designation</th>
    <th>Bank Name</th>
    <th>Bank Account Type</th>
    <th>Branch Name</th>
    <th>IFSC Code</th>
    <th>Bank Account Number</th>
    <th>Bank Account Holder Name</th>
    <th>Gender</th>
    <th>Marital Status</th>
    <th>Nationality</th>
    <th>DOB</th>
    <th>DOJ</th>
    <th>Date of Anniversary</th>
    <th>Mobile</th>
    <th>Alternate</th>
    <th>Email</th>
     <th>PAN</th>
    <th>Aadhar</th>
    <th>Native Place</th>
    <th>Address</th>
    <th>City</th>
    <th>Pincode</th>
    <th>Password</th>
    <th>Passport Size Photo</th>
    <th>Adhar PDF</th>
    <th>PAN PDF</th>
    <th>Bank PassBook PDF</th>
    <th>Driving License PDF</th>
    <th>Passport PDF</th>
    <th>Tenth Marksheet PDF</th>
    <th>Twelveth Marksheet PDF</th>
    <th>Graduation Certificate PDF</th>
    <th>PG Certificate PDF</th>
    <th>Others PDF</th>
    
</tr>
</thead>

<tbody>
    <?php 
        $stmt = $pdo->prepare("
    SELECT 
        ar.member_id AS ar_member_id,
        ar.full_name,
        ar.father_spouse_name,
        ar.mother_name,
        ar.designation,
        ar.gender,
        ar.marital_status,
        ar.nationality,
        ar.dob,
        ar.anniversary_date,
        ar.contact_no,
        ar.alternate_no,
        ar.email,
        ar.pan_no,
        ar.aadhar_no,
        ar.native_place,
        ar.communication_address,
        ar.city,
        ar.pin_code,
        ar.password,
        ar.proof_type,
        ar.doj,
        ar.blood_group,
        ar.aadhar_pdf,
        ar.pan_pdf,
        ar.bank_passbook_pdf,
        ar.driving_license_pdf,
        ar.passport_pdf,
        ar.tenth_pdf,
        ar.twelfth_pdf,
        ar.graduation_pdf,
        ar.pg_pdf,
        ar.other_pdf,
        ar.passport_photo,
        ar.emp_status,

        bd.bank_name,
        bd.branch,
        bd.ifsc_code,
        bd.account_no,
        bd.account_name,
        bd.account_type,

        kyc.address_proof_file
    FROM adm_regist ar
    LEFT JOIN tbl_bank_details bd
        ON ar.member_id COLLATE utf8mb4_general_ci
           = bd.member_id COLLATE utf8mb4_general_ci

           LEFT JOIN tbl_kyc kyc
        ON ar.member_id COLLATE utf8mb4_general_ci
           = kyc.sponsor_id COLLATE utf8mb4_general_ci

           ORDER BY ar.member_id DESC
");
    $stmt->execute();
    $sponsor = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($sponsor as $row):
    ?>
<tr>
     <td class="d-flex align-items-center "> 
        
        <!-- <input type="submit" class="btn btn-sm btn-primary editBtn" name="edit" value="Edit" /> -->
<a href="edit_adm.php?id=<?= $row['ar_member_id'] ?>" class="btn btn-sm btn-primary">Edit</a>

        <form  method="post">
        <input type="hidden" name="del_id" value="<?= $row['ar_member_id'] ?>" />
        <input type="submit" class="btn btn-sm btn-danger mt-2 " name="delete" value="Delete" />
        </form>

        
    </td>
    <td><?= $row['ar_member_id'] ?></td>
    <td><?= $row['emp_status'] ?></td>
    <td><?= $row['full_name'] ?></td>
    <td><?= $row['blood_group'] ?></td>
    <td><?= $row['father_spouse_name'] ?></td>
    <td><?= $row['mother_name'] ?></td>
    <td><?= $row['designation'] ?></td>
    <td><?= $row['bank_name'] ?></td>
    <td><?= $row['account_type'] ?></td>
    <td><?= $row['branch'] ?></td>
    <td><?= $row['ifsc_code'] ?></td>
    <td><?= $row['account_no'] ?></td>
    <td><?= $row['account_name'] ?></td>
    <td><?= $row['gender'] ?></td>
    <td><?= $row['marital_status'] ?></td>
    <td><?= $row['nationality'] ?></td>
    <td><?= $row['dob'] ?></td>
    <td><?= $row['doj'] ?></td>
    <td><?= $row['anniversary_date'] ?></td>
    <td><?= $row['contact_no'] ?></td>
    <td><?= $row['alternate_no'] ?></td>
    <td><?= $row['email'] ?></td>
    <td><?= $row['pan_no'] ?></td>
    <td><?= $row['aadhar_no'] ?></td>
    <td><?= $row['native_place'] ?></td>
    <td><?= $row['communication_address'] ?></td>
    <td><?= $row['city'] ?></td>
    <td><?= $row['pin_code'] ?></td>
    <td><?= $row['password'] ?></td>
    <td>
    <?php if (!empty($row['passport_photo'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['passport_photo'] ?>" target="_blank"><img src="/UI/admin/<?= htmlspecialchars($row['passport_photo']) ?>"
             style="width:100px;height:60px;object-fit:cover;border-radius:4px;"> </a>
    <?php else: ?>
        <span>No Photo</span>
    <?php endif; ?>
</td>
    <td>
    <?php if(!empty($row['aadhar_pdf']) && file_exists($row['aadhar_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['aadhar_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['pan_pdf']) && file_exists($row['pan_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['pan_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['bank_passbook_pdf']) && file_exists($row['bank_passbook_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['bank_passbook_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['driving_license_pdf']) && file_exists($row['driving_license_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['driving_license_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['passport_pdf']) && file_exists($row['passport_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['passport_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['tenth_pdf']) && file_exists($row['tenth_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['tenth_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['twelfth_pdf']) && file_exists($row['twelfth_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['twelfth_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['graduation_pdf']) && file_exists($row['graduation_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['graduation_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['pg_pdf']) && file_exists($row['pg_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['pg_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>
<td>
    <?php if(!empty($row['other_pdf']) && file_exists($row['other_pdf'])): ?>
        <a class="text-decoration-none" href="/UI/admin/<?= $row['other_pdf'] ?>" target="_blank">View PDF</a>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>

  
   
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

                <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
$(document).ready(function () {

    var table = $('#staffTable').DataTable({
        dom: 'Bfrtip',
        pageLength: 10,

        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                
                // 👇 Yahan file name set karo
                filename: function () {
                    return "Employee's_Details_" +
                        new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
                },

                exportOptions: {

                    // 👇 Action column remove (last column)
                    columns: function (idx, data, node) {
                        var header = $('#staffTable thead th').eq(idx).text().trim().toLowerCase();
                        return header !== "action";
                    },

                    modifier: {
                        page: 'all'   // 🔥 IMPORTANT → export all pages
                    },

                    format: {

                        body: function (data, row, column, node) {

                            // If image present
                            if ($(node).find("img").length > 0) {
                                return "Available on Website";
                            }

                            // If link present
                            if ($(node).find("a").length > 0) {
                                return "Available on Website";
                            }

                            // If empty
                            if ($(node).text().trim() === "") {
                                return "No Files";
                            }

                            return $(node).text().trim();
                        }
                    }
                }
            }
        ]
    });

});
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