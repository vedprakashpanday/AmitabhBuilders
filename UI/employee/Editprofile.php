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



// require_once "db_connection.php";

/* ================= DELETE ================= */
if(isset($_POST['delete'])){
    $pdo->prepare("DELETE FROM tbl_regist WHERE mem_sid=?")
        ->execute([$_POST['member_id']]);

    $pdo->prepare("DELETE FROM tbl_bank_details WHERE member_id=?")
        ->execute([$_POST['member_id']]);

        $pdo->prepare("DELETE FROM tbl_kyc WHERE sponsor_id=?")
        ->execute([$_POST['member_id']]);

        $pdo->prepare("DELETE FROM tbl_hire WHERE sponsor_id=?")
        ->execute([$_POST['member_id']]);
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
LEFT JOIN tbl_bank_details bd ON cd.mem_sid COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci ORDER BY cd.id DESC
");

$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);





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

                <!-- side panel header -->
                <?php include 'employeesidepanelheader.php'; ?>
                <div class="main-panel">

                    <div class="col-md-12 stretch-card">
                        <div class="card rounded">


                            <div class="" style="padding-top: 50px; padding-bottom: 50px;">
                                <div class="row justify-content-center col-11 ">

                                    <div class="col-md-12">
                                        <div style="background: #fff; padding: 0px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f; border-radius: 10px;">
                                            
                                            <div class="d-flex align-items-center justify-content-between">
                                                <h1 class="px-3 py-3">Member's Details</h1>
                                              <!-- <button id="exportExcel" class="btn btn-success mx-5">
    Download Excel
</button> -->
                                            </div>
                                            <div id="" style="width:95%;overflow:auto;padding:20px; height:80vh;">

                                                <div>
                                                 <table id="staffTable" class="table table-bordered table-striped w-auto">
    <thead>
        <tr>
            <th>Sl No.</th>
            <!-- <th>
    <input type="checkbox" id="checkAll">
</th> -->
            <th>Action</th>
            <th>Member's Status</th>
            <th>Sponsor's ID</th>
            <th>Sponsor's Name</th>
            <th>Member's ID</th>
            <th>Member's Name</th>
            <th>Member's Blood Group</th>
            <th>Member's So/Do/WO</th>
            <th>Mother's Name</th>
            <th>Member's Designation</th>
            <th>Member's DOB</th>
            <th>Member's Gender</th>
            <th>Member's Marital Status</th>
            <th>Member's Nationality</th>
            <th>Member's Alt. Mobile</th>
            <th>Member's Mobile</th>
            <th>Member's Email</th>
            <th>Member's AAdhar</th>
            <th>Member's PAN</th>
            <th>Member's Native Place</th>
            <!-- <th>Member's Address</th> -->
            <th>Member's Communication Address</th>
            <th>Member's City/Town/Village</th>
            <th>Member's Pincode</th>
            <th>Member's Password</th>
            <th>Member's Date Of Anniversary</th>
            <th>Member's BankAccount Holder's Name</th>
            <th>Member's BankAccount Number</th>
            <th>Member's Account Type</th>
            <th>Member's Bank Name</th>
            <th>Member's Branch Name</th>
            <th>Member's IFSC Code</th>
            <th>Member's AAdhar PDF</th>
            <th>Member's PAN PDF</th>
            <th>Member's BANK Passbook PDF</th>
            <th>Member's Driving License</th>
            <th>Member's Passport</th>
            <th>Member's Passport Photo</th>
            <th>Member's Signature Photo</th>
            <th>Member's 10<sup>Th</sup>Marksheet</th>
            <th>Member's 12<sup>Th</sup>Marksheet</th>
            <th>Member's GraduationCertificate</th>
            <th>Member's PGCertificate</th>
            <th>Member's OtherDoc</th>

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
            <th>Nominee's Aadhar PDF</th>
            <th>Nominee's PAN PDF</th>
            <th>Nominee's BANK Passbook PDf</th>
            <th>Nominee's DL PDF</th>
            <th>Nominee's PassPort PDF</th>
            <th>Nominee's PassPort Photo</th>
            <th>Nominee's 10<sup>Th</sup>Marksheet</th>
            <th>Nominee's 12<sup>Th</sup>Marksheet</th>
            <th>Nominee's GraduationCertificate</th>
            <th>Nominee's PGCertificate</th>
            <th>Nominee's OtherDoc</th>
            

        </tr>
    </thead>

    <tbody>

<?php
$i=1;
foreach($customers as $c){

echo "<tr>";

echo "<td>".$i++."</td>";

echo '<td class="d-flex align-items-center gap-2">

<form method="POST" onsubmit="return confirm(\'Delete?\');">
<input type="hidden" name="member_id" value="'.$c['mem_sid'].'">
<button type="submit" name="delete" class="btn btn-danger btn-sm">Delete</button>
</form>

<a href="edit_member.php?member_id='.$c['mem_sid'].'" 
class="btn btn-primary btn-sm">Edit</a>

<a href="print_member.php?member_id='.$c['mem_sid'].'" 
class="btn btn-success btn-sm" target="_blank">
Print
</a>

</td>';

echo "<td>{$c['status']}</td>";
echo "<td>{$c['sponsor_id']}</td>";
echo "<td>{$c['s_name']}</td>";
echo "<td>{$c['mem_sid']}</td>";
echo "<td>{$c['m_name']}</td>";
echo "<td>{$c['blood_group']}</td>";
echo "<td>{$c['so_do_name']}</td>";
echo "<td>{$c['parents_name']}</td>";
echo "<td>{$c['designation']}</td>";
echo "<td>{$c['date_of_birth']}</td>";
echo "<td>{$c['gender']}</td>";
echo "<td>{$c['marital_status']}</td>";
echo "<td>{$c['nationality']}</td>";

echo "<td>{$c['alt_no']}</td>";
echo "<td>{$c['m_num']}</td>";
echo "<td>{$c['m_email']}</td>";
echo "<td>{$c['aadhar_number']}</td>";

echo "<td>{$c['pan_number']}</td>";
echo "<td>{$c['native_place']}</td>";
// echo "<td>{$c['address']}</td>";
echo "<td>{$c['address']}</td>";

echo "<td>{$c['city']}</td>";
echo "<td>{$c['pincode']}</td>";
echo "<td>{$c['m_password']}</td>";
echo "<td>{$c['date_of_anniversary']}</td>";
echo "<td>{$c['account_name']}</td>";
echo "<td>{$c['account_no']}</td>";
echo "<td>{$c['account_type']}</td>";
echo "<td>{$c['bank_name']}</td>";
echo "<td>{$c['branch']}</td>";
echo "<td>{$c['ifsc_code']}</td>";

echo "<td>";

if(!empty($c['aadharcard'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['aadharcard'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['pancard'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['pancard'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['bank_passbook_pdf'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['bank_passbook_pdf'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['drivinglicense'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['drivinglicense'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['passport'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['passport'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['passport_photo'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['passport_photo'])."' target='_blank'><img src='".htmlspecialchars('/UI/admin/' . $c['passport_photo'])."' width='60' height='60' style='object-fit:cover; border-radius:4px;' /></a>";
}else{
    echo "No Image";
}

echo "</td>";

echo "<td>";

if(!empty($c['sign'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['sign'])."' target='_blank'><img src='".htmlspecialchars('/UI/admin/' . $c['sign'])."' width='60' height='60' style='object-fit:cover; border-radius:4px;' /></a>";
}else{
    echo "No Image";
}

echo "</td>";

echo "<td>";

if(!empty($c['tenthmarksheet'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['tenthmarksheet'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['twelvethmarksheet'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['twelvethmarksheet'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['graduationcertificate'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['graduationcertificate'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['pgcertificate'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['pgcertificate'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['otherdoc'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['otherdoc'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>{$c['nominee_fullname']}</td>";
echo "<td>{$c['nominee_so_do_wo']}</td>";
echo "<td>{$c['nominee_relation']}</td>";
echo "<td>{$c['nominee_date_of_birth']}</td>";
echo "<td>{$c['nominee_contact']}</td>";
echo "<td>{$c['nominee_alternate_mobile']}</td>";
echo "<td>{$c['nominee_email']}</td>";
echo "<td>{$c['nominee_aadhar_no']}</td>";
echo "<td>{$c['nominee_pan_no']}</td>";
echo "<td>{$c['nominee_address']}</td>";
echo "<td>{$c['nominee_pincode']}</td>";
echo "<td>{$c['nominee_district']}</td>";




echo "<td>";

if(!empty($c['nom_aadharcard'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_aadharcard'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_pancard'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_pancard'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_bankpassbook'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_bankpassbook'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_drivinglicense'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_drivinglicense'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_passport'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_passport'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_passport_photo'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_passport_photo'])."' target='_blank'><img src='".htmlspecialchars('/UI/admin/' . $c['nom_passport_photo'])."' width='60' height='60' style='object-fit:cover; border-radius:4px;' /></a>";
}else{
    echo "No Image";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_tenthmarksheet'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_tenthmarksheet'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_twelevthmarksheet'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_twelevthmarksheet'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_graduationcertificate'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_graduationcertificate'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_pgcertificate'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_pgcertificate'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";

echo "<td>";

if(!empty($c['nom_otherdoc'])){
    echo "<a href='".htmlspecialchars('/UI/admin/' . $c['nom_otherdoc'])."' target='_blank'>View PDF</a>";
}else{
    echo "No File";
}

echo "</td>";


echo "</tr>";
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
                        </div>
                    </div>


                    <!-- footer -->

                    <?php include 'employee-footer.php'; ?>
                </div>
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
                    return "Member_Details_" +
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