<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   $phase_name = $_POST['phase_name'];

    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare("INSERT INTO tbl_phase (
            phase_name,phase_location,phase_address
        ) VALUES (?,?,?)");
        
        $stmt->execute([
            $phase_name,$_POST['phase_location']??null,$_POST['phase_address']??null
        ]);
        echo "<script>alert('Phase inserted');window.location.href='';</script>";
    }

    if (isset($_POST['update']) && !empty($_POST['edit_id'])) {
        $edit_id = $_POST['edit_id'];
        $stmt = $pdo->prepare("UPDATE tbl_phase SET 
            phase_name=?,phase_location=?,phase_address=?
            WHERE id=?");

        $stmt->execute([
            $phase_name,
            $_POST['phase_location']??null,
            $_POST['phase_address']??null,
            $edit_id
        ]);
        echo "<script>alert('Phase updated');window.location.href='addphase.php';</script>";
           
       
        
    }
}

// Fetch single product for edit (unchanged)
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_phase WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $edit_id = $_GET['id'];
}

// Delete product (unchanged)
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM tbl_phase WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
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

    <style>
.custom-table thead {
    background-color: #f8f9fa;
    border-bottom: 2px solid #198754;
}

.custom-table thead th {
    font-weight: 600;
    color: #198754;
}

.custom-table tbody tr {
    transition: 0.2s ease-in-out;
}

.custom-table tbody tr:hover {
    background-color: rgba(25, 135, 84, 0.05);
}

.map-link {
    text-decoration: none;
    font-weight: 500;
    color: #198754;
}

.map-link:hover {
    text-decoration: underline;
}

.address-cell {
    max-height: 45px;
    overflow: hidden;
    text-overflow: ellipsis;
    font-size: 14px;
    color: #555;
}
</style>
<style>
body {
    background: #ffffff;
}

.glass-card {
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-radius: 20px;
    border: 1px solid rgba(0, 0, 0, 0.08);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
}

.glass-card .form-control {
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 12px;
    transition: 0.3s ease;
}

.glass-card .form-control:focus {
    border-color: #198754;
    box-shadow: 0 0 0 0.15rem rgba(25, 135, 84, 0.2);
}

.glass-btn {
    background: linear-gradient(135deg, #198754, #20c997);
    border: none;
    color: #fff;
    border-radius: 50px;
    padding: 8px 25px;
    transition: 0.3s ease;
}

.glass-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(25, 135, 84, 0.3);
}
</style>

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


                <div class="main-panel">
                    <div class="content-wrapper">
                        <div class="">
                            <div class="card">
                                <div class="" style="padding-top: 50px; padding-bottom: 50px;">
                                    <div class="row justify-content-center">
                                        <div class="col-md-12">
                                            <div style="background: #fff; padding: 20px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                                <h2>
                                                    Add Plot Phase
                                                </h2>
                                                <hr>
                                                <div class="">
                                                    <div class="container d-flex justify-content-center align-items-center" style="min-height:100vh;">
    <div class="col-md-8 col-lg-6">
        <div class="glass-card p-4">

            <h4 class="text-center mb-4 fw-bold">
                <?php echo isset($edit_id) ? 'Update Plot Phase' : 'Add Plot Phase'; ?>
            </h4>

            <form action="" method="post">
                <input type="hidden" name="edit_id" value="<?php echo $edit_id ?? ''; ?>">

                <!-- Phase Name -->
                <div class="mb-3">
                    <label class="form-label">Phase Name</label>
                    <input type="text"
                           class="form-control rounded-pill px-3"
                           name="phase_name"
                           placeholder="Enter Phase Name"
                           value="<?php echo $edit_data['phase_name'] ?? ''; ?>"
                           required>
                </div>

                <!-- Phase Location -->
                <div class="mb-3">
                    <label class="form-label">Phase Location (URL)</label>
                    <input type="text"
                           class="form-control rounded-pill px-3"
                           name="phase_location"
                           placeholder="https://maps.google.com/..."
                           value="<?php echo $edit_data['phase_location'] ?? ''; ?>"
                           required>
                </div>

                <!-- Phase Address -->
                <div class="mb-4">
                    <label class="form-label">Phase Address</label>
                    <textarea name="phase_address"
                              class="form-control rounded-4 px-3"
                              rows="3"
                              placeholder="Enter full address"><?php echo $edit_data['phase_address'] ?? ''; ?></textarea>
                </div>

                <!-- Buttons -->
                <div class="d-flex justify-content-between">
                    <a href="phase_list.php" class="btn glass-btn rounded-pill px-4">
                        Cancel
                    </a>

                    <button type="submit"
                            name="<?php echo isset($edit_id) ? 'update' : 'submit'; ?>"
                            class="btn glass-btn rounded-pill px-4">
                        <?php echo isset($edit_id) ? 'Update Phase' : 'Add Phase'; ?>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
                                                <hr>
                                   <div class="container mt-4">
    <div class="card border-0 shadow rounded-4">

        <div class="card-header bg-white border-0 pt-4">
            <h5 class="fw-bold text-success">Plot Phase List</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">
                <table id="phaseTable" class="table align-middle table-hover">

                    <thead class="table-light">
                        <tr>
                            <th>Actions</th>
                            <th>ID</th>
                            <th>Phase</th>
                            <th>Location</th>
                            <th>Address</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $products = $pdo->query("SELECT * FROM tbl_phase ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($products as $row): ?>
                            <tr>

                                <td>
                                    <a href="?id=<?php echo $row['id']; ?>"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-3 me-1">
                                        Edit
                                    </a>

                                    <form method="post" style="display:inline;"
                                          onsubmit="return confirm('Delete this phase?');">
                                        <input type="hidden" name="delete_id"
                                               value="<?php echo $row['id']; ?>">
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                            Delete
                                        </button>
                                    </form>
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                                        #<?php echo $row['id']; ?>
                                    </span>
                                </td>

                                <td class="fw-semibold">
                                    <?php echo $row['phase_name']; ?>
                                </td>

                                <!-- Location (Modal Trigger) -->
                                <td>
                                    <?php if(!empty($row['phase_location'])): ?>
                                        <a href="<?= htmlspecialchars($row['phase_location']) ?>"
   target="_blank"
   class="btn btn-sm btn-success rounded-pill col-12">
   View 
</a>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Address with Tooltip -->
                                <?php
$address = $row['phase_address'] ?? '';
?>
<td>
    <?php if($address): ?>
        <span data-bs-toggle="tooltip"
              title="<?= htmlspecialchars($address) ?>">
            <?= htmlspecialchars(mb_substr($address,0,40)) ?>
            <?= strlen($address) > 40 ? '...' : '' ?>
        </span>
    <?php else: ?>
        <span class="text-muted">N/A</span>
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
                            </div>

                        </div>
                    </div>
                    <?php include "employee-footer.php"; ?>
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
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {

    // DataTable
    $('#phaseTable').DataTable({
        pageLength: 5,
        lengthMenu: [5, 10, 25, 50],
        ordering: true
    });

    // Tooltip
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Map Modal
   $(document).on('click', '.view-map-btn', function () {

    let mapUrl = $(this).data('map');

    // Agar normal google link hai to embed me convert karo
    let embedUrl = "";

    if(mapUrl.includes("google.com/maps")) {

        embedUrl = mapUrl + "&output=embed";

    } else {

        embedUrl = "https://www.google.com/maps?q=" + 
                    encodeURIComponent(mapUrl) + 
                    "&output=embed";
    }

    $('#mapFrame').attr('src', embedUrl);

    new bootstrap.Modal(document.getElementById('mapModal')).show();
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