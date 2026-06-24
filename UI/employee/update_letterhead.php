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


/* =========================
   DELETE
========================= */
if(isset($_POST['delete'])){

    $id = $_POST['del_id'];

    $stmt = $pdo->prepare("DELETE FROM letterheads WHERE id=?");
    $stmt->execute([$id]);

    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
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
                            Print/Edit Letterhead
                            </h2>
                            <div class="row justify-content-center col-11 rounded-4" style="margin: unset!important;">
                                <div class="col-md-12 rounded">
                                    <div style="background: #fff; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">

                                        

<?php
// ================= DATABASE FETCH =================
$stmt = $pdo->prepare("
SELECT
 dv.*,
 

 COALESCE(
     ar.full_name,
     vd.full_name,
     cd.customer_name,
     tr.m_name,
     lo.land_owner_name
 ) AS paid_to_name,

 COALESCE(
     ar.member_id,
     vd.vendor_id,
     cd.customer_id,
     tr.mem_sid,
     lo.land_owner_id
 ) AS paid_to_id


FROM letterheads dv
  


LEFT JOIN adm_regist ar 
    ON dv.emp_code COLLATE utf8mb4_general_ci 
       = ar.member_id COLLATE utf8mb4_general_ci

LEFT JOIN customer_details cd 
    ON dv.emp_code COLLATE utf8mb4_general_ci 
       = cd.customer_id COLLATE utf8mb4_general_ci

LEFT JOIN tbl_regist tr 
    ON dv.emp_code COLLATE utf8mb4_general_ci 
       = tr.mem_sid COLLATE utf8mb4_general_ci

LEFT JOIN tbl_landowner lo 
    ON dv.emp_code COLLATE utf8mb4_general_ci 
       = lo.land_owner_id COLLATE utf8mb4_general_ci

       LEFT JOIN vendor_regist vd 
    ON dv.emp_code COLLATE utf8mb4_general_ci 
       = vd.vendor_id COLLATE utf8mb4_general_ci
     
order by dv.created_at desc
");

$stmt->execute();
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================= HELPER FUNCTIONS =================


?>
<div class="table-responsive">
<table class="table table-bordered table-striped mt-3" id="landownerTable">

<thead class="table-dark">
<tr>
<th class="text-dark">Action</th>
<th class="text-dark" >Sl No</th>
<th class="text-dark" >Ref No.</th>
<th class="text-dark" >Date</th>
<th class="text-dark" >Wrote TO</th>
<th class="text-dark" >Created</th>
</tr>
</thead>

<tbody>
<?php $i=1; foreach ($records as $row): ?>
<tr>

<td class="d-flex align-items-center gap-1">
    <a href="edit_letterhead.php?id=<?= htmlspecialchars($row['id']) ?>" 
       class="btn btn-sm btn-primary">Edit</a>

    <form method="post" class="m-0">
        <input type="hidden" name="del_id" value="<?= htmlspecialchars($row['id']) ?>">
        <input type="submit" class="btn btn-sm btn-danger" name="delete" value="Delete">
    </form>
    <a href="print_letterhead.php?id=<?= $row['id'] ?>"
class="btn btn-sm btn-primary">Print</a>
</td>
<td><?= $i++ ?></td>
<td><?= htmlspecialchars($row['ref_no'] ?? '') ?></td>
<td><?= htmlspecialchars($row['letter_date'] ?? '') ?></td>
<td><?= htmlspecialchars($row['paid_to_name'] ?? $row['emp_code']) ?></td>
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

                    </div>

                    
                </div>




            </div>
<?php include "employee-footer.php"; ?>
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
             <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
$(document).ready(function () {

    var table = $('#landownerTable').DataTable({
        dom: 'Bfrtip',
        pageLength: 10,

        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                
                // 👇 Yahan file name set karo
                filename: function () {
                    return "LetterHead's_Details_" +
                        new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
                },

                exportOptions: {

                    // 👇 Action column remove (last column)
                    columns: function (idx, data, node) {
                        var header = $('#landownerTable thead th').eq(idx).text().trim().toLowerCase();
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

  


</body><grammarly-desktop-integration data-grammarly-shadow-root="true"></grammarly-desktop-integration>

</html>