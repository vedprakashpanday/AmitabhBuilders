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


// 1. Save Master Menu Logic
if (isset($_POST['save_master'])) {
    $parent = trim($_POST['parent']);
    $child = !empty($_POST['child']) ? trim($_POST['child']) : NULL;
    $subchild = !empty($_POST['subchild']) ? trim($_POST['subchild']) : NULL;
    $url = trim($_POST['url']);

    try {
        $sql = "INSERT INTO master_menus (parent, child, subchild, url) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$parent, $child, $subchild, $url]);
        echo "<script>alert('Master Menu added successfully!'); window.location.href='manage_master_menu.php';</script>";
        exit();
    } catch (Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// 2. Delete Master Menu Logic
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM master_menus WHERE id=?")->execute([$id]);
        header("Location: manage_master_menu.php");
        exit();
    } catch (Exception $e) { }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers</title>
    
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
</head>
<body class="bg-light">

<div class="wrapper">
    <div class="container-scroller">
        <div class="page-body-wrapper">

            <!-- Side Panel Header -->
            <?php include 'employeesidepanelheader.php'; ?>

            <div class="main-panel">
                <div class="content-wrapper">
                    <div class="row">
                        <!-- Form Section -->
                        <div class="col-md-4 mb-4">
                            <div class="card shadow">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0">Add Master Menu</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="manage_master_menu.php">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-bold">Parent Menu</label>
                                            <input type="text" name="parent" class="form-control" placeholder="e.g. Management" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-bold">Child Menu (Optional)</label>
                                            <input type="text" name="child" class="form-control" placeholder="e.g. Ledger Manage">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-bold">Sub-Child Menu (Optional)</label>
                                            <input type="text" name="subchild" class="form-control" placeholder="e.g. Create Ledger">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label class="form-label fw-bold">URL (Link)</label>
                                            <input type="text" name="url" class="form-control" placeholder="e.g. ledger.php" required>
                                        </div>
                                        <button type="submit" name="save_master" class="btn btn-success w-100 fw-bold">Save Master Menu</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Table Section -->
                        <div class="col-md-8">
                            <div class="card shadow">
                                <div class="card-header bg-dark text-white">
                                    <h5 class="mb-0">Master Menus List</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="masterTable" class="table table-bordered table-striped w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Parent</th>
                                                    <th>Child</th>
                                                    <th>Sub-Child</th>
                                                    <th>URL</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                try {
                                                    $stmt = $pdo->query("SELECT * FROM master_menus ORDER BY parent, child, subchild");
                                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                        echo "<tr>
                                                            <td>".htmlspecialchars($row['id'])."</td>
                                                            <td>".htmlspecialchars($row['parent'])."</td>
                                                            <td>".htmlspecialchars($row['child'] ?? '-')."</td>
                                                            <td>".htmlspecialchars($row['subchild'] ?? '-')."</td>
                                                            <td>".htmlspecialchars($row['url'])."</td>
                                                            <td><a href='?delete=".htmlspecialchars($row['id'])."' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure you want to delete this master menu? This will not delete assigned menus from users, but it will remove it from the assignment dropdown.\")'>Delete</a></td>
                                                        </tr>";
                                                    }
                                                } catch(Exception $e) {
                                                    echo "<tr><td colspan='6' class='text-danger'>Please create the 'master_menus' table in your database first.</td></tr>";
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
    </div>
</div>

 <!-- Scripts -->
       <!-- 1. Bootstrap 5 Bundle JS (Yeh modal aur dropdowns ke liye zaroori hai, Bootstrap 3 hata diya gaya hai) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- 2. Core Template JS -->
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
    <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
    <script src="../resources/vendors/quill/quill.min.js"></script>
    <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
    <script src="../resources/js/editorDemo.js"></script>
    <script src="../resources/js/data-table.js"></script>
    
    <!-- 3. Select2 (Single Version) -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <!-- 4. DataTables & Buttons -->
    <!-- (Note: jQuery already head tag me v3.6.0 loaded hai, dobara 3.7 load karne ki zarurat nahi hai) -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#masterTable').DataTable({
        "pageLength": 10,
        "language": {
            "search": "Search Menus:",
            "lengthMenu": "Show _MENU_ entries"
        }
    });
});
</script>

</body>
</html>