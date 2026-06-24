<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in
// Aapke hisaab se ID sponsor_id me hai, main backup ke liye baaki variables bhi de raha hu
$loggedInId = $_SESSION['sponsor_id'] ?? $_SESSION['member_id'] ?? $_SESSION['emp_id'] ?? null;

if (!$loggedInId) {
    header('location:../../login.php');
    exit();
}

// Database se user ka naam fetch kar lete hain taaki screen par dikha sakein
$userName = "Employee / Member";
try {
    $stmt = $pdo->prepare("
        SELECT name FROM (
            SELECT member_id AS id, full_name AS name FROM adm_regist
            UNION ALL
            SELECT mem_sid AS id, m_name AS name FROM tbl_regist
        ) AS all_users 
        WHERE id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $loggedInId]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($userRow) {
        $userName = $userRow['name'];
    }
} catch (PDOException $e) {
    // Agar query fail hoti hai to ignore karega
}
?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" type="text/css" href="../resources/js/select.dataTables.min.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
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
            var timeElem = document.getElementById('ct7');
            if(timeElem) timeElem.innerHTML = x1;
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
            <div class=" page-body-wrapper">


                <?php include 'employeesidepanelheader.php'; ?>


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
                                            <form method="post" action="" id="form1" enctype="multipart/form-data" style="margin-bottom: 10px;">
                                                <h2>Generate ID</h2>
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
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>

<div class="col-12 col-md-4">
    <label><b>Select Employee/Member</b></label>

    <input 
        type="text" 
        name="employee_id" 
        id="employee_id" 
        class="form-control" 
        list="designationList"
        placeholder="-- Select / Type Employee --"
        required
    >

    <datalist id="designationList">
        <?php foreach($employees as $row): ?>
            <option value="<?= htmlspecialchars($row['id']) ?>">
                <?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endforeach; ?>
    </datalist>
</div>

<div class="col-12 col-md-4 mt-4">
    <a href="#" id="printBtn" 
       class="btn  btn-primary px-3">
       Print Id Card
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