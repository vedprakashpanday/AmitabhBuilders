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


/* =========================
   AUTO REF NO GENERATOR
========================= */
function generateRefNo($pdo, $year){

    $shortYear = substr($year, -2); // 2026 → 26

    $stmt = $pdo->prepare("
        SELECT ref_no 
        FROM letterheads 
        WHERE ref_year = ? 
        ORDER BY id DESC 
        LIMIT 1
    ");
    $stmt->execute([$year]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if($row){
        // Extract middle number
        preg_match('/ABDPL\/(\d+)\/\d+/', $row['ref_no'], $matches);
        $nextNumber = intval($matches[1]) + 1;
    } else {
        $nextNumber = 1;
    }

    $formattedNumber = str_pad($nextNumber, 5, "0", STR_PAD_LEFT);

    return "ABDPL/$formattedNumber/$shortYear";
}

/* =========================
   INSERT
========================= */
if(isset($_POST['btnsubmit'])){

    $emp_code   = trim($_POST['employee_id']);
    $year       = trim($_POST['letter_year']);
    $date       = trim($_POST['letter_date']);
    $message    = $_POST['message'];
    $ref_no     = trim($_POST['ref_no'] ?? '');

    if(empty($ref_no)){
        $ref_no = generateRefNo($pdo, $year);
    }

    $sql = "INSERT INTO letterheads 
            (ref_no, ref_year, letter_date, emp_code, message, letter_title)
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ref_no, $year, $date, $emp_code, $message, $_POST['letter_title']]);

    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

/* =========================
   UPDATE
========================= */
if(isset($_POST['update'])){

    $id         = $_POST['edit_id'];
    $emp_code   = trim($_POST['employee_id']);
    $year       = trim($_POST['letter_year']);
    $date       = trim($_POST['letter_date']);
    $message    = $_POST['message'];

    $sql = "UPDATE letterheads 
            SET emp_code=?, ref_year=?, letter_date=?, message=?
            WHERE id=?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$emp_code, $year, $date, $message, $id]);

    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

/* =========================
   DELETE
========================= */
if(isset($_GET['delete'])){

    $id = $_GET['delete'];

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

    <!-- SUMMERNOTE CSS -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Kalam:wght@300;400;700&family=Mukta:wght@200;300;400;500;600;700;800&family=Noto+Sans+Devanagari:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Yatra+One&display=swap" rel="stylesheet">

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
                                                <input type="hidden" name="ref_no" value="">
                                                <h2>Generate Letter Head</h2>
                                                    <hr>
                                            <div class="col-12" 
     style="background:#fff;padding:30px;border:2px solid #fff;
     box-shadow:1px 3px 12px 4px #988f8f;
     border-radius:10px;">

    <!-- ROW: EMPLOYEE LEFT | DATE RIGHT -->
    <div class="row align-items-end mb-4">

        <!-- LEFT SIDE: SELECT EMPLOYEE -->
       <?php
// Database connection assumed $pdo already created

try {

   $stmt = $pdo->prepare("
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM adm_regist

        UNION ALL

        SELECT 
            mem_sid COLLATE utf8mb4_general_ci AS id,
            m_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_regist

        UNION ALL

        SELECT
            customer_id COLLATE utf8mb4_general_ci AS id,
            customer_name COLLATE utf8mb4_general_ci AS name
        FROM customer_details

        UNION ALL

        SELECT
            agent_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM agent_regist

        UNION ALL

        SELECT
            vendor_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM vendor_regist

        UNION ALL

        SELECT
            land_owner_id COLLATE utf8mb4_general_ci AS id,
            land_owner_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_landowner

        ORDER BY name ASC
    ");

    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>

<div class="col-12 col-md-3">
    <label><b>Writing To</b></label>

    <input 
        type="text" 
        name="employee_id" 
        id="employee_id_input" 
         value="<?= htmlspecialchars($editData['emp_code'] ?? 'All') ?>"
        class="form-control" 
        list="designationList"
        placeholder="-- Select / Type  --"
       
    >

    <datalist id="designationList">
        <option value="All">All</option>
        <?php foreach($employees as $row): ?>
            
            <option value="<?= htmlspecialchars($row['id']) ?>">
                <?= htmlspecialchars($row['name']) ?>
            </option>
        <?php endforeach; ?>
    </datalist>
</div>

<div class="col-md-3 ">
    <label class="form-label ms-auto"><b>Ref NO. Year</b></label>

    <?php
        $currentYear = date('Y');
    ?>

    <select name="letter_year" 
            class="form-control ms-auto" 
            required>

        <?php for($i = 0; $i < 3; $i++): 
            $year = $currentYear - $i;
        ?>
            <option value="<?= $year ?>" 
                <?= ($year == $currentYear) ? 'selected' : '' ?>>
                <?= $year ?>
            </option>
        <?php endfor; ?>

    </select>
</div>


        <!-- RIGHT SIDE: DATE -->
        <div class="col-md-3">
            <label class="form-label"><b>Enter LetterHead Title</b></label>
            <input type="text" 
                   name="letter_title" 
                   class="form-control  ms-auto"
                   placeholder="Enter Letter Title"
                   required>
        </div>

         <div class="col-md-3">
            <label class="form-label"><b>Select Date</b></label>
            <input type="date" 
                   name="letter_date" 
                   class="form-control  ms-auto"
                   value="<?= date('Y-m-d') ?>"
                   required>
        </div>

    </div>

    <!-- LABEL -->
    <div class="mb-2">
        <label class="form-label"><b>Your Message</b></label>
    </div>

    <!-- SUMMERNOTE FULL WIDTH -->
    <div class="mb-3">
        <textarea id="summernote" name="message"></textarea>
    </div>

    <!-- SUBMIT BUTTON -->
    <div class="text-center mt-3">
        <button type="submit" name="btnsubmit" class="btn btn-primary px-4">
            Save Letter
        </button>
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

<script>
$(document).ready(function() {
    // 1. Array of all fonts (System + Google Fonts)
    var allFonts = [
        'Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Helvetica', 
        'Impact', 'Tahoma', 'Times New Roman', 'Verdana', 
        // Google Fonts (Global & Hindi)
        'Roboto', 'Open Sans', 'Poppins', 'Noto Sans Devanagari', 'Mukta', 'Kalam', 'Yatra One'
    ];

    $('#summernote').summernote({
        height: 400,
        placeholder: 'Write your official letter message here (Type in any language)...',
        
        // 2. Register fonts in Summernote
        fontNames: allFonts,
        
        // 3. 🔥 VERY IMPORTANT: Iske bina custom Google fonts load nahi honge
        fontNamesIgnoreCheck: ['Poppins', 'Noto Sans Devanagari', 'Mukta', 'Kalam', 'Yatra One'],
        
        addDefaultFonts: false, // Custom array use kar rahe hain isliye false
        
        toolbar: [
            ['style', ['style']], 
            ['fontname', ['fontname']], // Font selector
            ['font', ['bold', 'italic', 'underline', 'clear', 'strikethrough', 'superscript', 'subscript']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph', 'height']], // Height option added for line-spacing
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video', 'hr']], 
            ['view', ['fullscreen', 'codeview', 'help']]
        ],

        callbacks: {
            onImageUpload: function(files) {
                uploadImage(files[0]);
            }
        }
    });
});
</script>

<script>
function uploadImage(file) {

    let data = new FormData();
    data.append("file", file);

    $.ajax({
        url: "upload_image.php",   // 👈 PHP upload file
        type: "POST",
        data: data,
        contentType: false,
        processData: false,
        success: function(response) {
            $('#summernote').summernote('insertImage', response);
        },
        error: function() {
            alert("Image upload failed");
        }
    });
}


// Ensure "All" is correctly captured from the datalist input
    document.addEventListener('DOMContentLoaded', function() {
        const employeeInput = document.getElementById('employee_id_input');
        
        // This runs just before the form is submitted
        document.getElementById('form1').addEventListener('submit', function(e) {
            // Get the current value
            let val = employeeInput.value.trim().toLowerCase();
            
            // If the user typed "all" (case-insensitive), force it to be "All"
            if (val === 'all') {
                employeeInput.value = 'All';
            }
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

            

<!-- SUMMERNOTE JS -->
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
</body>

</html>