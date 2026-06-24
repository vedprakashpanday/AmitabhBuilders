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


$message = "";
$editData = null;

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM tbl_ledger WHERE id=?");
    $stmt->execute([$id]);

    $_SESSION['msg'] = "<div class='alert alert-danger'>Ledger Deleted Successfully</div>";

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

/* ================= EDIT FETCH ================= */
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM tbl_ledger WHERE id=?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}
/* ================= INSERT / UPDATE ================= */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ledger_name'])) {

    $id = $_POST['id'] ?? '';
    $ledger_name = mb_convert_case(trim($_POST['ledger_name'] ?? ''), MB_CASE_TITLE, 'UTF-8');
    $ledger_code = trim($_POST['ledger_code']);
    $from_date   = $_POST['from_date'];
    $to_date     = !empty($_POST['to_date']) ? $_POST['to_date'] : null;
    $ledger_status = $_POST['ledger_status'];

    if ($from_date > $to_date && $to_date !== null) {
        $_SESSION['msg'] = "<div class='alert alert-danger'>From Date cannot be greater than To Date</div>";
    } else {

        if ($id == "") {

            $check = $pdo->prepare("SELECT id FROM tbl_ledger WHERE ledger_code=?");
            $check->execute([$ledger_code]);

            if ($check->rowCount() > 0) {
                $_SESSION['msg'] = "<div class='alert alert-warning'>Ledger Code already exists!</div>";
            } else {

                $stmt = $pdo->prepare("INSERT INTO tbl_ledger 
                (ledger_name, ledger_code, from_date, to_date, ledger_status)
                VALUES (?,?,?,?,?)");

                $stmt->execute([$ledger_name,$ledger_code,$from_date,$to_date,$ledger_status]);

                $_SESSION['msg'] = "<div class='alert alert-success'>Ledger Saved Successfully</div>";
            }

        } else {

            $check = $pdo->prepare("SELECT id FROM tbl_ledger WHERE ledger_code=? AND id!=?");
            $check->execute([$ledger_code,$id]);

            if ($check->rowCount() > 0) {
                $_SESSION['msg'] = "<div class='alert alert-warning'>Ledger Code already exists!</div>";
            } else {

                $stmt = $pdo->prepare("UPDATE tbl_ledger SET
                    ledger_name=?,
                    ledger_code=?,
                    from_date=?,
                    to_date=?,
                    ledger_status=?
                    WHERE id=?");

                $stmt->execute([$ledger_name,$ledger_code,$from_date,$to_date,$ledger_status,$id]);

                $_SESSION['msg'] = "<div class='alert alert-info'>Ledger Updated Successfully</div>";
            }
        }
    }

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

?>

<!DOCTYPE html>
<html>
<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers|Ledger Management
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
<style>
select[name="ledgerTable_length"] {
    color: #000 !important;
}

</style>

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
<div class="container mt-5">

    <div class="card shadow p-4 mb-4">
        <h4 class="mb-3 text-primary">Ledger Entry Form</h4>

       <?php
if(isset($_SESSION['msg'])){
    echo "<div id='alertMessage'>".$_SESSION['msg']."</div>";
    unset($_SESSION['msg']);
}
?>


       <form method="POST">
<input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">

<div class="row mb-3">
    <div class="col-md-6">
        <label>Ledger Name</label>
        <input type="text" name="ledger_name" class="form-control"
        value="<?= $editData['ledger_name'] ?? '' ?>" required>
    </div>
<?php
if (!isset($editData['ledger_code'])) {

    $yearLastTwo = date('y');

    // Current year ke codes nikalo
    $stmt = $pdo->prepare("
        SELECT ledger_code 
        FROM tbl_ledger 
        WHERE ledger_code LIKE ?
        ORDER BY ledger_code DESC 
        LIMIT 1
    ");

    $likePattern = "JV/%/$yearLastTwo";
    $stmt->execute([$likePattern]);

    $lastCode = $stmt->fetchColumn();

    if ($lastCode) {

        // Example: JV/258/26
        $parts = explode('/', $lastCode);
        $lastNumber = (int)$parts[1];

        $nextNumber = $lastNumber + 1;

    } else {

        // Agar is saal ka koi record nahi
        $nextNumber = 1;
    }

    // 3 digit padding
    $middleCode = str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

    $generatedCode = "JV/$middleCode/$yearLastTwo";
}
?>

   <div class="col-md-6">
    <label>Ledger Code</label>
    <input type="text" name="ledger_code" class="form-control"
    value="<?= $editData['ledger_code'] ?? $generatedCode ?>" required>
</div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <label>From Date</label>
        <input type="date" name="from_date" class="form-control"
        value="<?= $editData['from_date'] ?? '' ?>" required>
    </div>

    <div class="col-md-4">
        <label>To Date</label>
        <input type="date" name="to_date" class="form-control"
        value="<?= $editData['to_date'] ?? '' ?>">
    </div>

    <div class="col-md-4">
        <label>Status</label>
        <select name="ledger_status" class="form-select" required>
            <option value="running"
            <?= (isset($editData['ledger_status']) && $editData['ledger_status']=='running')?'selected':'' ?>>
            Running</option>

            <option value="full"
            <?= (isset($editData['ledger_status']) && $editData['ledger_status']=='full')?'selected':'' ?>>
            Full</option>
        </select>
    </div>
</div>

<button type="submit" class="btn btn-primary">
<?= isset($editData) ? 'Update Ledger' : 'Save Ledger' ?>
</button>
</form>
    </div>

    <!-- Ledger Table -->
    <div class="card shadow p-4">
        <h4 class="mb-3 text-success">Ledger List</h4>

        <table id="ledgerTable" class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr class="text-dark">
                    <th class="text-dark">Sl No.</th>
    <th class="text-dark d-none">ID</th>
    <th class="text-dark">Action</th>
    <th class="text-dark">Ledger Name</th>
    <th class="text-dark">Ledger Code</th>
    <th class="text-dark">Status</th>
    <th class="text-dark">From Date</th>
    <th class="text-dark">To Date</th>
    <!-- <th class="text-dark">Created At</th> -->
</tr>
            </thead>

            <tbody>
                <?php
                $stmt = $pdo->query("SELECT * FROM tbl_ledger ORDER BY id DESC");
               $i=1;
              while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
echo "<tr>
 <td>".$i++."</td>
<td class='d-none'>{$row['id']}</td>

<td>
<a href='?edit={$row['id']}' class='btn btn-sm btn-warning'>Edit</a>
<a href='?delete={$row['id']}' 
class='btn btn-sm btn-danger'
onclick=\"return confirm('Are you sure?')\">Delete</a>
</td>

<td>{$row['ledger_name']}</td>
<td>{$row['ledger_code']}</td>
<td>
<span class='badge ".($row['ledger_status']=='running'?'bg-success':'bg-danger')."'>
{$row['ledger_status']}
</span>
</td>
 <td>" . (!empty($row['from_date']) ? date('d-m-Y', strtotime($row['from_date'])) : '') . "</td>
        <td>" . (!empty($row['to_date']) ? date('d-m-Y', strtotime($row['to_date'])) : '') . "</td>
   
<!-- <td>{$row['created_at']}</td> -->
</tr>";
}   ?>
            </tbody>
        </table>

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
            <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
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







<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
$(document).ready(function () {

    var table = $('#ledgerTable').DataTable({
        dom: 'Bfrtip',
        pageLength: 10,

        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                
                // 👇 Yahan file name set karo
                filename: function () {
                    return "Ledger register's_Details_" +
                        new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
                },

                exportOptions: {

                    // 👇 Action column remove (last column)
                    columns: function (idx, data, node) {
                        var header = $('#ledgerTable thead th').eq(idx).text().trim().toLowerCase();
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

<script>
    $(document).ready(function() {

    // $('#ledgerTable').DataTable({
    //     pageLength: 5
    // });

    // Auto hide alert after 3 seconds
    setTimeout(function() {
        $('#alertMessage').fadeOut('slow');
    }, 3000);

});

</script>

</body>
</html>