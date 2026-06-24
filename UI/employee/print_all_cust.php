<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in and has admin status
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php'); // Redirect to admin login
    exit();
}


// require_once "db_connection.php";

/* ================= DELETE ================= */
if(isset($_POST['delete'])){
    $pdo->prepare("DELETE FROM customer_details WHERE customer_id=?")
        ->execute([$_POST['customer_id']]);

    $pdo->prepare("DELETE FROM tbl_bank_details WHERE member_id=?")
        ->execute([$_POST['customer_id']]);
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
FROM customer_details cd
LEFT JOIN tbl_bank_details bd ON cd.customer_id COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci ORDER BY cd.id DESC
");

$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);



?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Advance Sheet</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-size: 12px;
            color: #000;
        }

  
/* ================= HEADER BALANCE FIX ================= */
.header-wrap{
    display: flex;
    align-items: center;
    justify-content: flex-start;
    border-bottom: 2px solid #000;
    padding: 12px 10px;
    margin-bottom: 12px;
    gap: 220px;
}

/* 20% - 60% - 20% Perfect Ratio */
.header-logo{
    width: 15%;
}

.header-text{
    width: 45%;
    text-align: center;
}

.header-right{
    width: 20%;
    text-align: right;
}

/* Logo control */
.logo-image{
    max-width: 285px;
    height: auto;
}

/* Company title balance */
.company-title{
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 4px;
    line-height: 1.2;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}

.iso{
    font-size: 10px;
}
        /* ================= TITLE ================= */
        .salary-title {
            border: 1px solid #000;
            padding: 6px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 6px;
        }

        /* ================= TABLE ================= */
        table {
            border-collapse: collapse;
        }

        table th,
        table td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            vertical-align: middle;
        }

        table th {
            background: #f2f2f2;
            font-size: 12px;
        }

        /* ================= FOOTER ================= */
        .footer-box {
            height: 80px;
            border: 1px solid #000;
            text-align: center;
            padding-top: 35px;
            font-weight: bold;
        }

        .sign-title {
            font-weight: normal;
            font-size: 12px;
        }

        /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }

        .watermark img {
            max-width: 420px;
        }
/* ================= LANDSCAPE FULL COLUMN PRINT ================= */
@media print {

    @page {
        size: A4 portrait;
        margin: 4mm;
    }

    html, body {
        width: 297mm;
        height: 210mm;
        margin: 0;
        padding: 0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .no-print {
        display: none !important;
    }

    .container-fluid,
    .parent-control {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
    }

    /* ===== TABLE FULL WIDTH CONTROL ===== */
    #staffTable {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse;
        font-size: 6.5px !important;
    }

    #staffTable th,
    #staffTable td {
        border: 1px solid #000 !important;
        padding: 2px !important;
        font-size: 6.5px !important;
        word-break: break-word;
        white-space: normal;
    }

    #staffTable th {
        background: #f2f2f2 !important;
    }

    thead {
        display: table-header-group;
    }

    tr {
        page-break-inside: avoid;
    }

    img {
        max-width: 18px !important;
        height: auto !important;
    }

}

    </style>
</head>

<body>

    <div class="text-end p-2 no-print">
      <button onclick="printSheet()" class="btn btn-primary no-print">
🖨️ Print Advance Sheet
</button>

<script>
function printSheet(){
    document.body.style.zoom = "100%";
    window.print();
    document.body.style.zoom = "100%";
}
</script>
    </div>

    <div class="container-fluid p-0 position-relative parent-control">
        <div class="watermark">
            <img src="../../image/harihomes1-logo.png">
        </div>

          
 <!-- ================= HEADER ================= -->
       <div class="header-wrap">
    <div class="header-logo d-flex flex-column fw-bold ">
        <img src="../../image/harihomes1-logo.png" class="logo-image">
<span class="text-danger ms-4 iso" >(An ISO 9001:2015 Certified Company)</span>
    </div>
    

    <div class="header-text">
        <div class="company-title">
            AMITABH BUILDERS AND DEVELOPERS PVT LTD
        </div>

        <div class="cin-text">
            CIN NO. : U24299BR2024PTC072712
        </div>

       

        <div class="-smalltext">
            <b>Head Office :</b>
            1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk,
            Bhuskaul, Darbhanga-846007
        </div>

        <div class="small-text">
            <b>Branch Office :</b>
            Near Jha Indian Petrol Pump, Mohana Chowk,
            Jhanjharpur, Madhubani, Pin-847404 (Bihar)
        </div>

        <!-- ❌ Icons hata diye (PDF issue) -->
        <div class="small-text">
            Phone : <b>9060218 / 222 / 333 / 666</b> |
            WhatsApp : <b>9472467007</b> |
            Website : <b>www.jankivilla.com</b>
        </div>
    </div>
</div>
            

       

        <!-- ================= TITLE ================= -->
        <div class="salary-title"> <strong class="text-uppercase">All Customer's List</strong> </div>
<div id="" style="overflow:auto;">

                                                
        <!-- TABLE -->
      <table id="staffTable" class="table table-bordered table-striped">
    <thead class="">
     
        <tr>
            <th>Sl No.</th>
            <!-- <th>
    <input type="checkbox" id="checkAll">
</th> -->
            <!-- <th>Action</th> -->
            <th>Customer's ID</th>
            <th>Customer's Name</th>
            <th>Customer's So/Do/WO</th>
            <th>Mother's Name</th>
            <th>Customer's Occupation</th>
            <th>Customer's DOB</th>
            <th>Customer's Gender</th>
            <th>Customer's Marital Status</th>
            <th>Customer's Nationality</th>
            <th>Customer's Alt. Mobile</th>
            <th>Customer's Mobile</th>
            <th>Customer's Email</th>
            <th>Customer's AAdhar</th>
            <th>Customer's PAN</th>
            <th>Customer's Native Place</th>
            <th>Customer's Address</th>
            <th>Customer's City/Town/Village</th>
            <th>Customer's Pincode</th>
            <th>Customer's State</th>
            <th>Customer's District</th>
            <th>Customer's BankAccount Holder's Name</th>
            <th>Customer's BankAccount Number</th>
            <th>Customer's Account Type</th>
            <th>Customer's Bank Name</th>
            <th>Customer's Branch Name</th>
            <th>Customer's IFSC Code</th>
            <th>Customer's AAdhar PDF</th>
            <th>Customer's PAN PDF</th>
            <th>Customer's BANK Passbook PDF</th>
            <th>Customer's Driving License</th>
            <th>Customer's Passport</th>
            <th>Customer's Passport Photo</th>
            <th>Customer's 10<sup>Th</sup>Marksheet</th>
            <th>Customer's 12<sup>Th</sup>Marksheet</th>
            <th>Customer's GraduationCertificate</th>
            <th>Customer's PGCertificate</th>
            <th>Customer's OtherDoc</th>

            <th>Nominee's Name</th>            
            <th>Nominee's SO/DO/WO</th>
            <th>Nominee's Relation</th>
            <th>Nominee's DOB</th>
            <th>Nominee's Mobile</th>
            <th>Nominee's Alt. Mobile</th>
            <th>Nominee's Email</th>
            <th>Nominee's Aadhar</th>
            <th>Nominee's PAN</th>
            <th>Nominee's Address</th>
            <th>Nominee's Pincode</th>
            <th>Nominee's District</th>
            <!-- <th>Nominee's Aadhar PDF</th>
            <th>Nominee's PAN PDF</th>
            <th>Nominee's BANK Passbook PDf</th>
            <th>Nominee's DL PDF</th>
            <th>Nominee's PassPort PDF</th>
            <th>Nominee's PassPort Photo</th>
            <th>Nominee's 10<sup>Th</sup>Marksheet</th>
            <th>Nominee's 12<sup>Th</sup>Marksheet</th>
            <th>Nominee's GraduationCertificate</th>
            <th>Nominee's PGCertificate</th>
            <th>Nominee's OtherDoc</th> -->
            

        </tr>
    </thead>

    <tbody>

<?php
$i=1;
foreach($customers as $c){

echo "<tr>";

echo "<td>".$i++."</td>";

// echo '<td class="d-flex align-items-center gap-3">
// <form method="POST" onsubmit="return confirm(\'Delete?\');">
// <input type="hidden" name="customer_id" value="'.$c['customer_id'].'">
// <button type="submit" name="delete" class="btn btn-danger">Delete</button>
// </form>
// <a href="edit_customer.php?customer_id='.$c['customer_id'].'" class="btn btn-primary">Edit</a>
// </td>';



echo "<td>{$c['customer_id']}</td>";
echo "<td>{$c['customer_name']}</td>";
echo "<td>{$c['so_do_wo']}</td>";
echo "<td>{$c['mothers_name']}</td>";
echo "<td>{$c['occupation']}</td>";
echo "<td>{$c['dob']}</td>";
echo "<td>{$c['gender']}</td>";
echo "<td>{$c['marital_status']}</td>";
echo "<td>{$c['nationality']}</td>";

echo "<td>{$c['alternate_mobile']}</td>";
echo "<td>{$c['customer_mobile']}</td>";
echo "<td>{$c['customer_email']}</td>";
echo "<td>{$c['aadhar_number']}</td>";

echo "<td>{$c['pan_number']}</td>";
echo "<td>{$c['native_place']}</td>";
echo "<td>{$c['address']}</td>";

echo "<td>{$c['city_town_village']}</td>";
echo "<td>{$c['pincode']}</td>";
echo "<td>{$c['state']}</td>";
echo "<td>{$c['district']}</td>";
echo "<td>{$c['account_name']}</td>";
echo "<td>{$c['account_no']}</td>";
echo "<td>{$c['account_type']}</td>";
echo "<td>{$c['bank_name']}</td>";
echo "<td>{$c['branch']}</td>";
echo "<td>{$c['ifsc_code']}</td>";

echo "<td>";

if(!empty($c['aadharcard'])){
    echo "<a href='".htmlspecialchars($c['aadharcard'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['pancard'])){
    echo "<a href='".htmlspecialchars($c['pancard'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['bank_passbook_pdf'])){
    echo "<a href='".htmlspecialchars($c['bank_passbook_pdf'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['drivinglicense'])){
    echo "<a href='".htmlspecialchars($c['drivinglicense'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['passport'])){
    echo "<a href='".htmlspecialchars($c['passport'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['passport_photo'])){
    echo "<a href='".htmlspecialchars($c['passport_photo'])."' target='_blank'><img src='".htmlspecialchars($c['passport_photo'])."' width='60' height='60' style='object-fit:cover; border-radius:4px;' /></a>";
}else{
    echo "No Image";
}

echo "</td>";

echo "<td>";

if(!empty($c['tenthmarksheet'])){
    echo "<a href='".htmlspecialchars($c['tenthmarksheet'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['twelvethmarksheet'])){
    echo "<a href='".htmlspecialchars($c['twelvethmarksheet'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['graduationcertificate'])){
    echo "<a href='".htmlspecialchars($c['graduationcertificate'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['pgcertificate'])){
    echo "<a href='".htmlspecialchars($c['pgcertificate'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['otherdoc'])){
    echo "<a href='".htmlspecialchars($c['otherdoc'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>{$c['nominee_name']}</td>";
echo "<td>{$c['nominee_so_do_wo']}</td>";
echo "<td>{$c['nominee_relation']}</td>";
echo "<td>{$c['nominee_dob']}</td>";
echo "<td>{$c['nominee_mobile']}</td>";
echo "<td>{$c['nominee_alternate_mobile']}</td>";
echo "<td>{$c['nominee_email']}</td>";
echo "<td>{$c['nominee_aadhar']}</td>";
echo "<td>{$c['nominee_pan']}</td>";
echo "<td>{$c['nominee_address']}</td>";
echo "<td>{$c['nominee_pincode']}</td>";
echo "<td>{$c['nominee_district']}</td>";




// echo "<td>";

// if(!empty($c['nom_aadharcard'])){
//     echo "<a href='".htmlspecialchars($c['nom_aadharcard'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_pancard'])){
//     echo "<a href='".htmlspecialchars($c['nom_pancard'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_bankpassbook'])){
//     echo "<a href='".htmlspecialchars($c['nom_bankpassbook'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_drivinglicense'])){
//     echo "<a href='".htmlspecialchars($c['nom_drivinglicense'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_passport'])){
//     echo "<a href='".htmlspecialchars($c['nom_passport'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_passport_photo'])){
//     echo "<a href='".htmlspecialchars($c['nom_passport_photo'])."' target='_blank'><img src='".htmlspecialchars($c['nom_passport_photo'])."' width='60' height='60' style='object-fit:cover; border-radius:4px;' /></a>";
// }else{
//     echo "No Image";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_tenthmarksheet'])){
//     echo "<a href='".htmlspecialchars($c['nom_tenthmarksheet'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_twelevthmarksheet'])){
//     echo "<a href='".htmlspecialchars($c['nom_twelevthmarksheet'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_graduationcertificate'])){
//     echo "<a href='".htmlspecialchars($c['nom_graduationcertificate'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_pgcertificate'])){
//     echo "<a href='".htmlspecialchars($c['nom_pgcertificate'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";

// echo "<td>";

// if(!empty($c['nom_otherdoc'])){
//     echo "<a href='".htmlspecialchars($c['nom_otherdoc'])."' target='_blank'>View PDF</a>";
// }else{
//     echo "No File";
// }

// echo "</td>";


echo "</tr>";
}
?>

</tbody>

</table>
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
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>


         <!-- <script>
$(document).ready(function () {

    const table = $('#staffTable').DataTable({
        pageLength: 10,
        order: [],
    });

    
});
</script> -->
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