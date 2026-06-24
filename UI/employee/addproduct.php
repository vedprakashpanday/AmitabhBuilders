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
// ================= FETCH DATA FOR EDIT =================
$edit_data = null;
$edit_id = $_GET['id'] ?? null;
$json_fields = [];

if ($edit_id) {
    $stmt = $pdo->prepare("SELECT p.*, ph.phase_name FROM tbl_plots p JOIN tbl_phase ph ON p.phase_id = ph.id WHERE p.id = ?");
    $stmt->execute([$edit_id]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($edit_data) {
        $json_fields = json_decode($edit_data['plot_data'], true);
        $edit_data['ProductName'] = $edit_data['unit_number'];
        $edit_data['Squarefeet'] = $edit_data['actual_sqft'];
        $edit_data['phase'] = $edit_data['phase_name'];
    }
}

// ================= HANDLE FORM SUBMISSION (INSERT/UPDATE) =================
if (isset($_POST['submit']) || isset($_POST['update'])) {
    
    $phase = $_POST['plot_phase'];
    $category = $_POST['product_category'];
    $unit_number = $_POST['ProductName'];
    $sqft = (float)$_POST['Squarefeet'];
    $length = (float)$_POST['length'] ?: 45;
    $width = (float)$_POST['width'] ?: ($sqft / $length);
    $status = $_POST['Status'] ?? 'Active'; // Status input from form

    $plot_data = [
        "unit_category" => $category,
        "dimensions" => ["width" => round($width, 2), "length" => round($length, 2)],
        "charges" => [
            "commercial" => $_POST['commercial_charge'] ?? 0,
            "north_east" => $_POST['ne_corner_charge'] ?? 0,
            "main_road" => $_POST['mainroad_corner_charge'] ?? 0,
            "east_facing" => $_POST['east_facing_charge'] ?? 0,
            "west_facing" => $_POST['west_facing_charge'] ?? 0
        ],
        "boundaries" => [
            "east" => $_POST['chauhaddi_east'] ?? '', 
            "west" => $_POST['chauhaddi_west'] ?? '',
            "north" => $_POST['chauhaddi_north'] ?? '', 
            "south" => $_POST['chauhaddi_south'] ?? '',
            "fixed" => $_POST['chauhaddi_fixed'] ?? ''
        ]
    ];
    $json_data = json_encode($plot_data);

    if (isset($_POST['submit'])) {
        $sql = "INSERT INTO tbl_plots (phase_id, unit_number, plot_data, actual_sqft, status) 
                VALUES ((SELECT id FROM tbl_phase WHERE phase_name = ? LIMIT 1), ?, ?, ?, 'Active')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$phase, $unit_number, $json_data, $sqft]);
        $_SESSION['success_msg'] = "Unit Added Successfully";
    } elseif (isset($_POST['update']) && !empty($_POST['edit_id'])) {
        $update_id = $_POST['edit_id'];
        // Status update logic added here
        $sql = "UPDATE tbl_plots SET 
                phase_id = (SELECT id FROM tbl_phase WHERE phase_name = ? LIMIT 1),
                unit_number = ?, plot_data = ?, actual_sqft = ?, status = ? 
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$phase, $unit_number, $json_data, $sqft, $status, $update_id]);
        $_SESSION['success_msg'] = "Unit Updated Successfully";
    }
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit();
}

$plots = $pdo->query("SELECT p.*, ph.phase_name FROM tbl_plots p JOIN tbl_phase ph ON p.phase_id = ph.id ORDER BY p.id DESC")->fetchAll();

if (isset($_GET['del_id'])) {
    $del_id = $_GET['del_id'];
    $stmt_del = $pdo->prepare("DELETE FROM tbl_plots WHERE id = ?");
    if ($stmt_del->execute([$del_id])) {
        echo "<script>alert('Unit Deleted Successfully!'); window.location.href='addproduct.php';</script>";
    }
}
?>

<!DOCTYPE html>  
<html lang="en">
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
                    
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><?= isset($edit_id) ? 'Edit Unit: '.$edit_data['unit_number'] : 'Add New Unit'; ?></h4>
                        </div>
                        <div class="card-body p-4 border shadow-sm">
                            <form method="post">
                                <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
                                
                                <div class="row g-3">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">Unit Phase</label>
                                        <input type="text" name="plot_phase" class="form-control" list="plotPhaseList" value="<?= $edit_data['phase'] ?? '' ?>" required>
                                        <datalist id="plotPhaseList">
                                            <?php 
                                            $phaseList = $pdo->query("SELECT phase_name FROM tbl_phase")->fetchAll(PDO::FETCH_COLUMN);
                                            foreach($phaseList as $pl) echo "<option value='$pl'>"; 
                                            ?>
                                        </datalist>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">Unit Category</label>
                                        <select class="form-control" name="product_category" required>
                                            <option value="">Select Category</option>
                                            <option value="plot" <?= (@$json_fields['unit_category']=='plot')?'selected':''; ?>>Plot</option>
                                            <option value="villa" <?= (@$json_fields['unit_category']=='villa')?'selected':''; ?>>Villa</option>
                                            <option value="both" <?= (@$json_fields['unit_category']=='both')?'selected':''; ?>>Plot & Villa</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">Unit Number</label>
                                        <input type="text" class="form-control" name="ProductName" value="<?= $edit_data['ProductName'] ?? ''; ?>" required>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-bold">Unit Square Feet</label>
                                        <input type="number" class="form-control" name="Squarefeet" value="<?= $edit_data['Squarefeet'] ?? '950'; ?>">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-bold">Width (Feet)</label>
                                        <input type="number" step="0.01" class="form-control" name="width" value="<?= $json_fields['dimensions']['width'] ?? '21.11'; ?>">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fw-bold">Length (Feet)</label>
                                        <input type="number" step="0.01" class="form-control" name="length" value="<?= $json_fields['dimensions']['length'] ?? '45'; ?>">
                                    </div>

                                    <?php if(isset($edit_id)): ?>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold text-primary">Unit Status</label>
                                        <select class="form-select border-primary fw-bold" name="Status">
                                            <option value="Active" <?= ($edit_data['status']=='Active')?'selected':''; ?>>Active (Free)</option>
                                            <option value="Booked" <?= ($edit_data['status']=='Booked')?'selected':''; ?>>Booked</option>
                                            <option value="Sold" <?= ($edit_data['status']=='Sold')?'selected':''; ?>>Sold</option>
                                             <option value="Inactive" <?= ($edit_data['status']=='Inactive')?'selected':''; ?>>Inactive</option>
                                             <!-- <option value="Sold" <?= ($edit_data['status']=='Sold')?'selected':''; ?>>Sold</option> -->
                                        </select>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-4 border-top pt-3">
                                    <h6 class="text-danger fw-bold">Extra Charges (%)</h6>
                                    <div class="row g-2">
                                        <div class="col-md-2"><label class="small">Commercial</label><input type="number" step="0.01" class="form-control" name="commercial_charge" value="<?= $json_fields['charges']['commercial'] ?? '0'; ?>"></div>
                                        <div class="col-md-2"><label class="small">North-East</label><input type="number" step="0.01" class="form-control" name="ne_corner_charge" value="<?= $json_fields['charges']['north_east'] ?? '0'; ?>"></div>
                                        <div class="col-md-2"><label class="small">Main Road</label><input type="number" step="0.01" class="form-control" name="mainroad_corner_charge" value="<?= $json_fields['charges']['main_road'] ?? '0'; ?>"></div>
                                        <div class="col-md-2"><label class="small">East Facing</label><input type="number" step="0.01" class="form-control" name="east_facing_charge" value="<?= $json_fields['charges']['east_facing'] ?? '0'; ?>"></div>
                                        <div class="col-md-2"><label class="small">West Facing</label><input type="number" step="0.01" class="form-control" name="west_facing_charge" value="<?= $json_fields['charges']['west_facing'] ?? '0'; ?>"></div>
                                    </div>
                                </div>

                                <div class="mt-4 border-top pt-3">
                                    <h6 class="text-secondary fw-bold">Unit Chauhaddi</h6>
                                    <div class="row g-2">
                                        <div class="col-md-2"><label class="small">East</label><input type="text" class="form-control" name="chauhaddi_east" value="<?= $json_fields['boundaries']['east'] ?? ''; ?>"></div>
                                        <div class="col-md-2"><label class="small">West</label><input type="text" class="form-control" name="chauhaddi_west" value="<?= $json_fields['boundaries']['west'] ?? ''; ?>"></div>
                                        <div class="col-md-2"><label class="small">North</label><input type="text" class="form-control" name="chauhaddi_north" value="<?= $json_fields['boundaries']['north'] ?? ''; ?>"></div>
                                        <div class="col-md-2"><label class="small">South</label><input type="text" class="form-control" name="chauhaddi_south" value="<?= $json_fields['boundaries']['south'] ?? ''; ?>"></div>
                                        <div class="col-md-2"><label class="small text-primary">Fixed</label><input type="text" class="form-control border-primary" name="chauhaddi_fixed" value="<?= $json_fields['boundaries']['fixed'] ?? ''; ?>"></div>
                                    </div>
                                </div>

                                <div class="text-end mt-5">
                                    <button type="submit" name="<?= isset($edit_id) ? 'update' : 'submit'; ?>" class="btn btn-<?= isset($edit_id)?'warning':'success' ?> px-5 rounded-pill shadow">
                                        <?= isset($edit_id) ? 'Update Unit Info' : 'Add Unit'; ?>
                                    </button>
                                    <?php if(isset($edit_id)): ?>
                                        <a href="<?= strtok($_SERVER["REQUEST_URI"], '?') ?>" class="btn btn-secondary px-4 rounded-pill">Cancel</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>

                 <div class="card shadow mt-5">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Unit Inventory List</h5>
    </div>
    <div class="card-body" style="overflow:auto;">
        <table id="inventoryTable" class="table table-bordered table-hover table-sm">
            <thead class="table-light">
                <tr class="text-center small">
                    <th>Phase</th>
                    <th>Unit No</th>
                    <th>Category</th>
                    <th>SqFt</th>
                    <th>Dimensions (W×L)</th>
                    <th>Extra Charges (%)</th>
                    <th>Boundaries (E/W/N/S/F)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($plots as $row): 
                    // JSON data ko decode kar rahe hain display ke liye
                    $p_data = json_decode($row['plot_data'], true);
                    $dim = $p_data['dimensions'] ?? [];
                    $chr = $p_data['charges'] ?? [];
                    $bnd = $p_data['boundaries'] ?? [];
                ?>
                <tr class="small text-center">
                    <td><?= $row['phase_name'] ?></td>
                    <td><strong><?= $row['unit_number'] ?></strong></td>
                    <td class="text-capitalize"><?= $p_data['unit_category'] ?? '-' ?></td>
                    <td><?= $row['actual_sqft'] ?></td>
                    
                    <td><?= ($dim['width'] ?? '-').' × '.($dim['length'] ?? '-') ?></td>
                    
                    <td class="text-start" style="font-size: 10px;">
                        <span class="badge bg-light text-dark">Comm: <?= $chr['commercial'] ?? 0 ?>%</span>
                        <span class="badge bg-light text-dark">N-E: <?= $chr['north_east'] ?? 0 ?>%</span><br>
                        <span class="badge bg-light text-dark">Road: <?= $chr['main_road'] ?? 0 ?>%</span>
                        <span class="badge bg-light text-dark">Facing: E-<?= $chr['east_facing'] ?? 0 ?>% | W-<?= $chr['west_facing'] ?? 0 ?>%</span>
                    </td>

                    <td class="text-start" style="font-size: 10px;">
                        E: <?= $bnd['east'] ?? '-' ?> | W: <?= $bnd['west'] ?? '-' ?><br>
                        N: <?= $bnd['north'] ?? '-' ?> | S: <?= $bnd['south'] ?? '-' ?><br>
                        <span class="text-primary fw-bold">F: <?= $bnd['fixed'] ?? 'None' ?></span>
                    </td>

                    <td>
                        <span class="badge rounded-pill bg-<?= ($row['status']=='Active'?'success':($row['status']=='Booked'?'warning':'danger')) ?>">
                            <?= $row['status'] ?>
                        </span>
                    </td>
                    
                    <td class="text-center">
                        <div class="btn-group">
                            <a href="?id=<?= $row['id'] ?>" class="btn btn-xs btn-info text-white me-1">Edit</a>
                            <a href="?del_id=<?= $row['id'] ?>" 
                               class="btn btn-xs btn-danger text-white" 
                               onclick="return confirm('Are you sure you want to delete this unit?')">Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

                </div>
            </div>
            <?php include "employee-footer.php"; ?>
        </div>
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
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script>
    $(document).ready(function() {
    $('#inventoryTable').DataTable({
        "order": [[ 0, "desc" ]], 
        "pageLength": 10,
        "dom": 'Bfrtip', // 'B' बटन के लिए, 'f' सर्च के लिए, 'r' प्रोसेसिंग, 't' टेबल, 'i' इन्फो, 'p' पेजिंग
        "buttons": [
            {
                extend: 'excelHtml5',
                text: 'Excel',
                className: 'btn btn-success mb-2',
                title: 'Unit Inventory List',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7] // सिर्फ डेटा वाले कॉलम एक्सपोर्ट करें, 'Action' बटन वाला कॉलम छोड़ दें
                }
            }
        ],
        "language": {
            "search": "Quick Search Plot:"
        }
    });
});
    </script>
    
</body>
</html>