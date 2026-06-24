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

if (isset($_POST['delete']) && !empty($_POST['del_id'])) {
    $del_id = $_POST['del_id'];

    try {
        // ================= START TRANSACTION =================
        $pdo->beginTransaction();

        // ================= DELETE adm_regist =================
        $stmt1 = $pdo->prepare("DELETE FROM vendor_regist WHERE vendor_id = :vendor_id");
        $stmt1->execute([':vendor_id' => $del_id]);

        // ================= DELETE tbl_bank_details =================
        $stmt2 = $pdo->prepare("DELETE FROM tbl_bank_details WHERE member_id = :member_id");
        $stmt2->execute([':member_id' => $del_id]);

        // ================= DELETE tbl_kyc =================
        $stmt3 = $pdo->prepare("DELETE FROM tbl_kyc WHERE sponsor_id = :member_id");
        $stmt3->execute([':member_id' => $del_id]);

         

          // ================= DELETE adm_salary =================
        $stmt4 = $pdo->prepare("DELETE FROM tbl_hire WHERE sponsor_id = :member_id");
        $stmt4->execute([':member_id' => $del_id]);
        // ================= COMMIT =================
        $pdo->commit();

        echo "<script>alert('Record deleted successfully!');</script>";
        header("Location: update_vendor.php");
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
            <div class="container-fluid page-body-wrapper">

                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        <div class="col-md-11 rounded">
                            <div class="card">


                                <div class="container" style="padding-top: 50px; padding-bottom: 50px;">

                                    <div class="col-md-12">
                                        <div style="background: #fff; padding: 20px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                            <h2>Edit vendor Profile</h2>
                                            <hr>



                                            <div id="">

                                                <hr>
                                                <div class="box-contant" style="padding: 10px 0px;overflow-x:auto;">
                                                  <table id="staffTable" class="display table table-bordered table-striped" style="width:100%;">

<thead>
<tr> 
    <th>Action</th>
    <th>vendor ID</th>
    <th>vendor Status</th>
    <th>vendor Name</th>
    <th>Vendor Type</th>
    <th>Vendor GSTIN</th>
    <th>Blood Group</th>
    <th>S/O, D/O, Spouse's Name</th>
    <th>Parents Name</th>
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
    <th>Date of Anniversary</th>
    <th>Mobile</th>
    <th>Alternate</th>
    <th>Email</th>
    <th>PAN</th>
    <th>Aadhar</th>
    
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
    <th>Others PDF</th>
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
    <th>Nominee's BANK Passbook PDF</th>            
    <th>Nominee's PassPort Photo</th>            
    <th>Nominee's OtherDoc</th>
</tr>
</thead>

<tbody>

<?php 
$stmt = $pdo->prepare("SELECT * FROM vendor_regist ar
LEFT JOIN tbl_bank_details bd 
ON ar.vendor_id COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci
LEFT JOIN tbl_kyc kyc 
ON ar.vendor_id COLLATE utf8mb4_general_ci = kyc.sponsor_id COLLATE utf8mb4_general_ci
ORDER BY ar.vendor_id DESC");

$stmt->execute();
$sponsor = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($sponsor as $row):
?>

<tr>
<td class="d-flex align-items-center gap-1">
    <a href="edit_vendor.php?id=<?= htmlspecialchars($row['vendor_id']) ?>" 
       class="btn btn-sm btn-primary">Edit</a>

    <form method="post" class="m-0">
        <input type="hidden" name="del_id" value="<?= htmlspecialchars($row['vendor_id']) ?>">
        <input type="submit" class="btn btn-sm btn-danger" name="delete" value="Delete">
    </form>
</td>

<td><?= htmlspecialchars(!empty($row['vendor_id']) ? $row['vendor_id'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['vendor_status']) ? ($row['vendor_status'] == 'Active' ? 'Active' : 'Inactive') : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['full_name']) ? $row['full_name'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['vendor_type']) ? $row['vendor_type'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['vendor_gstin']) ? $row['vendor_gstin'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['blood_group']) ? $row['blood_group'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['father_spouse_name']) ? $row['father_spouse_name'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['mother_name']) ? $row['mother_name'] : 'N/A') ?></td>

<td><?= htmlspecialchars(!empty($row['bank_name']) ? $row['bank_name'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['account_type']) ? $row['account_type'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['branch']) ? $row['branch'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['ifsc_code']) ? $row['ifsc_code'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['account_no']) ? $row['account_no'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['account_name']) ? $row['account_name'] : 'N/A') ?></td>

<td><?= htmlspecialchars(!empty($row['gender']) ? $row['gender'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['marital_status']) ? $row['marital_status'] : 'N/A') ?></td>
<td><?= htmlspecialchars($row['nationality']) ?></td>
<td><?= htmlspecialchars(!empty($row['dob']) ? $row['dob'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['anniversary_date']) ? $row['anniversary_date'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['contact_no']) ? $row['contact_no'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['alternate_no']) ? $row['alternate_no'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['email']) ? $row['email'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['pan_no']) ? $row['pan_no'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['aadhar_no']) ? $row['aadhar_no'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['communication_address']) ? $row['communication_address'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['city']) ? $row['city'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['pin_code']) ? $row['pin_code'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['password']) ? $row['password'] : 'N/A') ?></td>

<td>
<?php if(!empty($row['passport_photo'])): ?>
<a href="<?= htmlspecialchars('/UI/admin/'.$row['passport_photo']) ?>" target="_blank">
<img src="<?= htmlspecialchars('/UI/admin/'.$row['passport_photo']) ?>" width="80" height="60" style="object-fit:cover;border-radius:4px;">
</a>
<?php else: ?> N/A <?php endif; ?>
</td>

<td><?php if(!empty($row['aadhar_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['aadhar_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['pan_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['pan_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['bank_passbook_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['bank_passbook_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['driving_license_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['driving_license_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['passport_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['passport_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['other_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['other_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>

<td><?= htmlspecialchars(!empty($row['nominee_name']) ? $row['nominee_name'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_so_do_wo']) ? $row['nominee_so_do_wo'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_relation']) ? $row['nominee_relation'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_dob']) ? $row['nominee_dob'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_mobile']) ? $row['nominee_mobile'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_alternate_mobile']) ? $row['nominee_alternate_mobile'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_email']) ? $row['nominee_email'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_aadhar']) ? $row['nominee_aadhar'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_pan']) ? $row['nominee_pan'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_address']) ? $row['nominee_address'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_pincode']) ? $row['nominee_pincode'] : 'N/A') ?></td>
<td><?= htmlspecialchars(!empty($row['nominee_district']) ? $row['nominee_district'] : 'N/A') ?></td>

<td><?php if(!empty($row['nom_aadhar_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['nom_aadhar_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['nom_pan_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['nom_pan_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>
<td><?php if(!empty($row['nom_bank_passbook_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['nom_bank_passbook_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>

<td>
<?php if(!empty($row['nom_passport_photo'])): ?>
<a href="<?= htmlspecialchars('/UI/admin/'.$row['nom_passport_photo']) ?>" target="_blank">
<img src="<?= htmlspecialchars('/UI/admin/'.$row['nom_passport_photo']) ?>" width="60" height="60" style="object-fit:cover;border-radius:4px;">
</a>
<?php else: ?> N/A <?php endif; ?>
</td>

<td><?php if(!empty($row['nom_other_pdf'])): ?><a href="<?= htmlspecialchars('/UI/admin/'.$row['nom_other_pdf']) ?>" target="_blank">View PDF</a><?php else: ?>N/A<?php endif; ?></td>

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
                    return "vendor's_Details_" +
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