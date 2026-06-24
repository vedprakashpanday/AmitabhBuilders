<?php
include_once "connectdb.php";

// 1. DELETE logic
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    // Delete files from folder first
    $stmt = $pdo->prepare("SELECT * FROM tbl_signature WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        unlink("uploads/" . $row['auth_sign']);
        unlink("uploads/" . $row['approve_sign']);
    }
    $stmt = $pdo->prepare("DELETE FROM tbl_signature WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: uploadsignature.php");
}

// 2. INSERT & UPDATE logic
if (isset($_POST['save_signature'])) {
    $id = $_POST['id'] ?? '';
    $uploadDir = "uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $auth_name = $_POST['old_auth_sign'];
    if (!empty($_FILES['auth_sign']['name'])) {
        $auth_name = time() . "_auth_" . $_FILES['auth_sign']['name'];
        move_uploaded_file($_FILES['auth_sign']['tmp_name'], $uploadDir . $auth_name);
    }

    $approve_name = $_POST['old_approve_sign'];
    if (!empty($_FILES['approve_sign']['name'])) {
        $approve_name = time() . "_appr_" . $_FILES['approve_sign']['name'];
        move_uploaded_file($_FILES['approve_sign']['tmp_name'], $uploadDir . $approve_name);
    }

    if ($id == '') {
        $stmt = $pdo->prepare("INSERT INTO tbl_signature (auth_sign, approve_sign) VALUES (?, ?)");
        $stmt->execute([$auth_name, $approve_name]);
    } else {
        $stmt = $pdo->prepare("UPDATE tbl_signature SET auth_sign=?, approve_sign=? WHERE id=?");
        $stmt->execute([$auth_name, $approve_name, $id]);
    }
    header("Location: uploadsignature.php");
}

// 3. EDIT Fetch logic
$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_signature WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
    <style>
        .preview-container {
            position: relative;
            width: 150px;
            height: 100px;
            border: 2px dashed #ddd;
            display: none;
            margin-top: 10px;
        }

        .preview-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .btn-remove {
            position: absolute;
            top: -10px;
            right: -10px;
            background: red;
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            border: none;
            font-size: 12px;
            cursor: pointer;
        }

        .table-img {
            width: 80px;
            height: 50px;
            object-fit: contain;
            background: #f9f9f9;
            border: 1px solid #eee;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">


    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="container-fluid page-body-wrapper">


                <?php include 'adminheadersidepanel.php'; ?>



                <div class="container" style="margin-top: 50px;">
                    <div class="card shadow-sm mb-5">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><?= $edit_data ? 'Update' : 'Upload' ?> Signature</h5>
                        </div>
                        <div class="card-body">
                            <form action="" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="id" value="<?= $edit_data['id'] ?? '' ?>">
                                <input type="hidden" name="old_auth_sign" value="<?= $edit_data['auth_sign'] ?? '' ?>">
                                <input type="hidden" name="old_approve_sign" value="<?= $edit_data['approve_sign'] ?? '' ?>">

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Authorized Signatory (Max 2MB)</label>
                                        <input type="file" name="auth_sign" class="form-control sig-input" data-preview="preview-auth" accept="image/*">
                                        <div id="preview-auth" class="preview-container mt-2" <?= isset($edit_data) ? 'style="display:block;"' : '' ?>>
                                            <button type="button" class="btn-remove"><i class="fa fa-times"></i></button>
                                            <img src="<?= isset($edit_data) ? 'uploads/' . $edit_data['auth_sign'] : '#' ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Approved By (Max 2MB)</label>
                                        <input type="file" name="approve_sign" class="form-control sig-input" data-preview="preview-appr" accept="image/*">
                                        <div id="preview-appr" class="preview-container mt-2" <?= isset($edit_data) ? 'style="display:block;"' : '' ?>>
                                            <button type="button" class="btn-remove"><i class="fa fa-times"></i></button>
                                            <img src="<?= isset($edit_data) ? 'uploads/' . $edit_data['approve_sign'] : '#' ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <button type="submit" name="save_signature" class="btn btn-success px-4">
                                        <i class="fa fa-save"></i> <?= $edit_data ? 'Update Data' : 'Save Signature' ?>
                                    </button>
                                    <?php if ($edit_data): ?>
                                        <a href="uploadsignature.php" class="btn btn-secondary">Cancel</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card shadow-sm">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0">Signature Records</h5>
                        </div>
                        <div class="card-body">
                            <table id="sigTable" class="table table-bordered table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Authorized Signatory</th>
                                        <th>Approved By</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM tbl_signature ORDER BY id DESC");
                                    while ($row = $stmt->fetch()) {
                                        echo "<tr>
                                <td>{$row['id']}</td>
                                <td class='text-center'><img src='uploads/{$row['auth_sign']}' class='table-img'></td>
                                <td class='text-center'><img src='uploads/{$row['approve_sign']}' class='table-img'></td>
                                <td>
                                    <a href='uploadsignature.php?edit={$row['id']}' class='btn btn-sm btn-info text-white'><i class='fa fa-edit'></i></a>
                                    <a href='uploadsignature.php?delete={$row['id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure?\")'><i class='fa fa-trash'></i></a>
                                </td>
                              </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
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
                    $(document).ready(function() {
                        $('#sigTable').DataTable();

                        // Image Preview Logic
                        $('.sig-input').change(function() {
                            const file = this.files[0];
                            const previewId = $(this).data('preview');
                            const $container = $('#' + previewId);

                            if (file) {
                                // Size Check (2MB)
                                if (file.size > 2 * 1024 * 1024) {
                                    alert("File size 2MB se jyada nahi honi chahiye!");
                                    $(this).val('');
                                    return;
                                }

                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    $container.find('img').attr('src', e.target.result);
                                    $container.fadeIn();
                                }
                                reader.readAsDataURL(file);
                            }
                        });

                        // Remove/Clear Logic
                        $('.btn-remove').click(function() {
                            const $container = $(this).parent();
                            const $input = $container.siblings('.sig-input');
                            $input.val(''); // Clear file input
                            $container.fadeOut(function() {
                                $(this).find('img').attr('src', '#');
                            });
                        });
                    });
                </script>

</body>

</html>