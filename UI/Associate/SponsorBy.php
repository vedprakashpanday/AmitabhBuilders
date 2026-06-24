<?php
session_start();
include_once 'connectdb.php';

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

$member_id = $_SESSION['sponsor_id'];

// Query to fetch the sponsor data based on the logged-in user's sponsor ID (mem_sid)
$sql = "SELECT * FROM tbl_regist WHERE mem_sid = :member_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':member_id', $member_id, PDO::PARAM_STR);
$stmt->execute();

// Fetch the sponsor's data
$sponsor_data = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head>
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

<body>

    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="container-fluid page-body-wrapper">

                <?php include "associate-headersidepanel.php"; ?>

                <div class="main-panel p-1">

                   <div class="d-flex align-items-center justify-content-center" style="min-height: 80vh;">
    
    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="mdi mdi-account-circle" style="color:#4948ab"></i>
            </div>
            <h3 class="member-name"><?php echo htmlspecialchars($sponsor_data['s_name']); ?></h3>
            <span class="member-badge">Verified Associate</span>
        </div>

        <div class="profile-body">
            <div class="info-row">
                <div class="info-item">
                    <label>User ID</label>
                    <p><?php echo htmlspecialchars($sponsor_data['mem_sid']); ?></p>
                </div>
                <div class="info-item">
                    <label>Mobile No</label>
                    <p>+91 <?php echo htmlspecialchars($sponsor_data['m_num']); ?></p>
                </div>
            </div>

            <div class="info-footer">
                <div class="footer-item">
                    <i class="mdi mdi-calendar-range me-2"></i>
                    <span>Member Since: <b><?php echo date("d M Y", strtotime($sponsor_data['date_time'])); ?></b></span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* ✅ Premium Styling */
    .profile-card {
        background: #ffffff;
        width: 100%;
        max-width: 450px;
        border-radius: 24px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        border: 1px solid #f0f0f0;
        overflow: hidden;
        text-align: center;
        transition: all 0.3s ease;
    }

    .profile-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.12);
    }

    /* Header Section */
    .profile-header {
        padding: 40px 30px 20px;
        background: linear-gradient(180deg, #f8f9ff 0%, #ffffff 100%);
    }

    .profile-avatar {
        font-size: 80px;
        color: #4b49ac;
        line-height: 1;
        margin-bottom: 15px;
    }

    .member-name {
        font-size: 1.5rem;
        font-weight: 800;
        color: #1a1a1a;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .member-badge {
        display: inline-block;
        padding: 5px 15px;
        background: rgba(75, 73, 172, 0.1);
        color: #4b49ac;
        font-size: 12px;
        font-weight: 700;
        border-radius: 50px;
        text-transform: uppercase;
    }

    /* Body Section */
    .profile-body {
        padding: 20px 30px 40px;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 25px;
        border-top: 1px solid #f5f5f5;
        padding-top: 25px;
    }

    .info-item {
        flex: 1;
    }

    .info-item label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: #999;
        text-transform: uppercase;
        margin-bottom: 5px;
        letter-spacing: 1px;
    }

    .info-item p {
        font-size: 15px;
        font-weight: 600;
        color: #333;
        margin: 0;
    }

    .info-footer {
        background: #fcfcfd;
        padding: 12px;
        border-radius: 12px;
        color: #666;
        font-size: 13px;
    }

    /* Responsive */
    @media (max-width: 480px) {
        .profile-card {
            margin: 20px;
        }
    }
</style>

                    <?php include "associate-footer.php"; ?>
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



        </div>
    </div>
    <style>
        i {
            color: yellow;
        }
    </style>
    </form>


</body><grammarly-desktop-integration data-grammarly-shadow-root="true"></grammarly-desktop-integration>

</html>