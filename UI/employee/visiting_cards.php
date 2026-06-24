<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in
// Aapke hisaab se ID sponsor_id me hai, main backup ke liye baaki variables bhi de raha hu
$loggedInId = $_SESSION['sponsor_id'] ?? $_SESSION['member_id'] ?? $_SESSION['emp_id'] ?? null;

if (!$loggedInId) {
    header('location:../../employee.php');
    exit();
}



// if (isset($_POST['btnsubmit'])) {


//     $m_id           = trim($_POST['designation']);    
//     $mem_salary       = trim($_POST['salary']);        // Full Name
    
   

//     // Insert into tbl_regist
//     $sql = "INSERT INTO adm_salary 
//             (staff_id, salary)
//             VALUES 
//             ( ?, ?)";

//     $stmt = $pdo->prepare($sql);
//     $stmt->execute([
        
//         $m_id,
//         $mem_salary
       
//     ]);

   

//     echo "<script>
//         if(confirm('Success!\\nID: {$row['sponsor_id']}\\nPass: {$row['sponsor_pass']}')){
//             location='adm_salary.php';
//         }
//     </script>";
//     exit;
// }


// Handle update request
if (isset($_POST['update'])|| isset($_POST['btnsubmit'])) {


    // --- SAFE INPUT FETCH (NO warnings, no undefined index) ---
    $m_id           = trim($_POST['designation']);    
    $mem_salary       = trim($_POST['salary']); 
    


   $sql = "
    INSERT INTO adm_salary (staff_id, salary)
    VALUES (:staff_id, :salary)
    ON DUPLICATE KEY UPDATE
        salary = VALUES(salary)
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'staff_id' => $m_id,
    'salary'   => $mem_salary
]);

header("Location: adm_salary.php");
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
                                  
                                       <div class="col-md-12 my-5">
                                            <form method="post" action="" id="form1" enctype="multipart/form-data" style="margin-bottom: 10px;">
                                                <h2>Generate Visiting Card</h2>
                                                    <hr>
                                                <div class="col-12" style="background:#fff;padding:30px;border:2px solid #fff;box-shadow:1px 3px 12px 4px #988f8f; display:flex; flex-wrap:wrap; justify-content:center; align-items:center;border-radius:10px;">
                                                    

                                               
                                                <?php
// Database connection assumed $pdo already created

try {

   $stmt = $pdo->prepare("
    SELECT 
        member_id COLLATE utf8mb4_general_ci AS id,
        full_name COLLATE utf8mb4_general_ci AS name,
        emp_status COLLATE utf8mb4_general_ci AS status
    FROM adm_regist
    WHERE emp_status = 'active' -- Pehli table ka filter

    UNION ALL

    SELECT 
        mem_sid COLLATE utf8mb4_general_ci AS id,
        m_name COLLATE utf8mb4_general_ci AS name,
        status COLLATE utf8mb4_general_ci AS status
    FROM tbl_regist
    WHERE status = 'active' -- Dusri table ka filter

    ORDER BY name ASC
");

    $stmt->execute();
    $employees1 = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>

<div class="col-12 col-md-4">
    <label><b>Select Employee/Member</b></label>

    <input 
        type="text" 
        name="employee_id1" 
        id="employee_id1" 
        class="form-control" 
        list="designationList1"
        placeholder="-- Select / Type Employee --"
        required
    >

    <datalist id="designationList1">
        <?php foreach($employees1 as $row): ?>
            <option value="<?= htmlspecialchars($row['id']) ?>">
                <?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endforeach; ?>
    </datalist>
</div>

<div class="col-12 col-md-4 mt-4 pt-4 ">
    <a href="#" id="printBtn1" 
       class="btn  btn-outline-primary px-2">
       Print Visiting Card Normal
    </a>
</div>

<div class="col-12 col-md-4 mt-4 pt-4">
    <a href="#" id="printBtn2" 
       class="btn btn-outline-dark px-2">
       Print Visiting Card Premium
    </a>
</div>
                                                    </div>
                                            </form>

                                                    <!-- //end -->

                                        </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include 'adminfooter.php'; ?>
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

                <script>
document.getElementById('employee_id').addEventListener('change', function() {
    let selectedId = this.value.trim();
    let printBtn = document.getElementById('printBtn');

    if(selectedId !== "") {
        printBtn.href = "emp_id_card.php?member_id=" + encodeURIComponent(selectedId);
    } else {
        printBtn.href = "#";
    }
});
</script>

   <script>
document.getElementById('employee_id1').addEventListener('change', function() {
    let selectedId = this.value.trim();
    let printBtn = document.getElementById('printBtn1');

    if(selectedId !== "") {
        printBtn.href = "visiting_card.php?member_id=" + encodeURIComponent(selectedId);
    } else {
        printBtn.href = "#";
    }
});
</script>

   <script>
document.getElementById('employee_id1').addEventListener('change', function() {
    let selectedId = this.value.trim();
    let printBtn = document.getElementById('printBtn2');

    if(selectedId !== "") {
        printBtn.href = "visiting_card2.php?member_id=" + encodeURIComponent(selectedId);
    } else {
        printBtn.href = "#";
    }
});
</script>
            

<script>
$(document).ready(function () {

    $('#staffTable').DataTable();

    $('#staffTable').on('click', '.editBtn', function () {

        //console.log("clicked");

        let row = $(this).closest('tr'); // ✅ pehle declare
                     // ✅ ab use karo

        let staffId = row.find('td:eq(0)').text();
        let salary  = row.find('td:eq(3)').text();

        $('#modal_staff_id').val(staffId);
        $('#modal_salary').val(salary);

        // Bootstrap 5 modal open
        let modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
    });

});
</script>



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