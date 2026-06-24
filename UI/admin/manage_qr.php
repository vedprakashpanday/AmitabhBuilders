<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once 'connectdb.php';

// =======================================================
// 2. BACKEND: AJAX REQUESTS HANDLE KARNA
// =======================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    // --- SAVE / UPDATE QR CODE ---
    if ($_POST['action'] == 'save_qr') {
        header('Content-Type: application/json');

        $qr_id = $_POST['qr_id'] ?? '';
        $bank_name = $_POST['bank_name'] ?? '';

        $allow_all = (isset($_POST['allow_all']) && $_POST['allow_all'] == '1') ? 1 : 0;

        $restricted_users = '';
        if ($allow_all == 0 && isset($_POST['restricted_users'])) {
            $restricted_users = implode(',', $_POST['restricted_users']);
        }

        $image_path = "";
        $bank_section_path = ""; // Naya variable

        // 1. QR Image Upload Logic
        if (isset($_FILES['qr_image']['name']) && $_FILES['qr_image']['name'] != '') {
            $target_dir = "uploads/qrcodes/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $image_name = time() . '_' . basename($_FILES["qr_image"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["qr_image"]["tmp_name"], $target_file)) {
                $image_path = $target_file;
            }
        }

        // 2. Bank Section Image Upload Logic
        if (isset($_FILES['bank_section_image']['name']) && $_FILES['bank_section_image']['name'] != '') {
            $bs_target_dir = "uploads/bank_sections/";
            if (!is_dir($bs_target_dir)) mkdir($bs_target_dir, 0777, true);
            $bs_image_name = time() . '_bs_' . basename($_FILES["bank_section_image"]["name"]);
            $bs_target_file = $bs_target_dir . $bs_image_name;
            if (move_uploaded_file($_FILES["bank_section_image"]["tmp_name"], $bs_target_file)) {
                $bank_section_path = $bs_target_file;
            }
        }

        if (!empty($qr_id)) {
            // UPDATE Existing Record
            // Purani images fetch karo delete karne ke liye
            if (!empty($image_path) || !empty($bank_section_path)) {
                $stmtOld = $pdo->prepare("SELECT qr_image, bank_section_image FROM manage_qr_codes WHERE id = ?");
                $stmtOld->execute([$qr_id]);
                $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

                if (!empty($image_path) && $oldData && file_exists($oldData['qr_image'])) {
                    unlink($oldData['qr_image']);
                }
                if (!empty($bank_section_path) && $oldData && file_exists($oldData['bank_section_image'])) {
                    unlink($oldData['bank_section_image']);
                }
            }

            $query = "UPDATE manage_qr_codes SET bank_name = :bank_name, allow_all = :allow_all, restricted_ids = :restricted_ids";

            if (!empty($image_path)) {
                $query .= ", qr_image = :qr_image";
            }
            if (!empty($bank_section_path)) {
                $query .= ", bank_section_image = :bank_section_image";
            }
            $query .= " WHERE id = :id";

            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':bank_name', $bank_name);
            $stmt->bindParam(':allow_all', $allow_all);
            $stmt->bindParam(':restricted_ids', $restricted_users);
            $stmt->bindParam(':id', $qr_id);
            if (!empty($image_path)) {
                $stmt->bindParam(':qr_image', $image_path);
            }
            if (!empty($bank_section_path)) {
                $stmt->bindParam(':bank_section_image', $bank_section_path);
            }
            $stmt->execute();

            echo json_encode(['status' => 'success', 'message' => 'QR Code & Details Updated Successfully!']);
        } else {
            // INSERT New Record
            $query = "INSERT INTO manage_qr_codes (bank_name, qr_image, bank_section_image, allow_all, restricted_ids) VALUES (:bank_name, :qr_image, :bank_section_image, :allow_all, :restricted_ids)";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':bank_name', $bank_name);
            $stmt->bindParam(':qr_image', $image_path);
            $stmt->bindParam(':bank_section_image', $bank_section_path);
            $stmt->bindParam(':allow_all', $allow_all);
            $stmt->bindParam(':restricted_ids', $restricted_users);
            $stmt->execute();

            echo json_encode(['status' => 'success', 'message' => 'Data Saved Successfully!']);
        }
        exit;
    }

    // --- FETCH DATA FOR DATATABLE ---
    if ($_POST['action'] == 'fetch_qrs') {
        header('Content-Type: application/json');

        $stmt = $pdo->query("SELECT * FROM manage_qr_codes ORDER BY id DESC");
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $data = [];
        foreach ($records as $row) {
            $bankName = $row['bank_name'] ?? '';

            // QR Image
            $img = !empty($row['qr_image']) ? '<img src="' . $row['qr_image'] . '" width="60" class="img-thumbnail">' : 'N/A';

            // Bank Section Image
            $bs_img = !empty($row['bank_section_image']) ? '<img src="' . $row['bank_section_image'] . '" width="60" class="img-thumbnail">' : 'N/A';

            $permission = $row['allow_all'] == 1
                ? '<span class="badge bg-success">Allow All</span>'
                : '<span class="badge bg-danger">Restricted</span>';

            $restricted = $row['allow_all'] == 1 ? '-' : '<span class="text-danger fw-bold">' . $row['restricted_ids'] . '</span>';

            $action = '
                <button class="btn btn-sm btn-primary edit-btn mb-1" 
                    data-id="' . $row['id'] . '" 
                    data-bank="' . htmlspecialchars($bankName) . '" 
                    data-img="' . $row['qr_image'] . '" 
                    data-bsimg="' . $row['bank_section_image'] . '" 
                    data-allow="' . $row['allow_all'] . '" 
                    data-restricted="' . $row['restricted_ids'] . '">Edit</button>
                <button class="btn btn-sm btn-danger delete-btn mb-1" data-id="' . $row['id'] . '">Delete</button>
            ';

            $data[] = [
                "id" => $row['id'],
                "bank_name" => $bankName,
                "qr_image" => $img,
                "bank_section_image" => $bs_img, // Naya Table Data
                "permission" => $permission,
                "restricted_ids" => $restricted,
                "action" => $action
            ];
        }

        ob_clean();
        echo json_encode(["data" => $data]);
        exit;
    }

    // --- DELETE QR CODE ---
    if ($_POST['action'] == 'delete_qr') {
        header('Content-Type: application/json');
        $id = $_POST['id'];

        $stmt = $pdo->prepare("SELECT qr_image, bank_section_image FROM manage_qr_codes WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        // Remove both images from server
        if ($row) {
            if (!empty($row['qr_image']) && file_exists($row['qr_image'])) {
                unlink($row['qr_image']);
            }
            if (!empty($row['bank_section_image']) && file_exists($row['bank_section_image'])) {
                unlink($row['bank_section_image']);
            }
        }

        $del = $pdo->prepare("DELETE FROM manage_qr_codes WHERE id = ?");
        $del->execute([$id]);

        echo json_encode(['status' => 'success', 'message' => 'Record Deleted successfully!']);
        exit;
    }
}

// =======================================================
// 3. FRONTEND: FETCH USERS & BANKS
// =======================================================
$query = "
    SELECT CAST(mem_sid AS CHAR) AS id, CAST(m_name AS CHAR) AS name, 'tbl_regist' AS source FROM tbl_regist
    UNION
    SELECT CAST(member_id AS CHAR) AS id, CAST(full_name AS CHAR) AS name, 'adm_regist' AS source FROM adm_regist
    UNION
    SELECT CAST(customer_id AS CHAR) AS id, CAST(customer_name AS CHAR) AS name, 'customer_details' AS source FROM customer_details
";
$stmt = $pdo->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmtBank = $pdo->query("SELECT bank_name FROM tbl_bank_details where member_id='JV000001'");
$banks = $stmtBank->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Manager</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
        .preview-box {
            display: none;
            position: relative;
            width: 120px;
            margin-top: 10px;
        }

        .remove-btn {
            position: absolute;
            top: -10px;
            right: -10px;
            border-radius: 50%;
            padding: 2px 8px;
        }

        .select2-container {
            width: 100% !important;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>

                <div class="main-panel">
                    <div class="container-fluid mt-4 px-4">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card shadow-sm mb-4">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="mb-0">Manage Global QR Code</h5>
                                    </div>
                                    <div class="card-body">
                                        <form id="qrForm" enctype="multipart/form-data">
                                            <input type="hidden" name="action" value="save_qr">
                                            <input type="hidden" name="qr_id" id="qr_id" value="">

                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Select Bank</label>
                                                <select class="form-control" name="bank_name" id="bank_name" required>
                                                    <option value="">-- Select Bank --</option>
                                                    <?php foreach ($banks as $bank): ?>
                                                        <option value="<?= htmlspecialchars($bank['bank_name']) ?>"><?= htmlspecialchars($bank['bank_name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Upload QR Code</label>
                                                <input type="file" class="form-control" name="qr_image" id="qr_image" accept="image/*" required>
                                                <div id="previewContainer" class="preview-box">
                                                    <img id="imagePreview" src="" class="img-thumbnail w-100">
                                                    <button type="button" id="removeImage" class="btn btn-danger btn-sm remove-btn">X</button>
                                                </div>
                                            </div>

                                            <div class="mb-3 border-top pt-3">
                                                <label class="form-label fw-bold text-info">Upload Bank Details Image</label>
                                                <input type="file" class="form-control" name="bank_section_image" id="bank_section_image" accept="image/*" required>
                                                <div id="bsPreviewContainer" class="preview-box">
                                                    <img id="bsImagePreview" src="" class="img-thumbnail w-100">
                                                    <button type="button" id="removeBsImage" class="btn btn-danger btn-sm remove-btn">X</button>
                                                </div>
                                            </div>

                                            <div class="mb-3 border-top pt-3">
                                                <label class="form-label fw-bold">Permissions</label>
                                                <div class="form-check form-switch fs-5">
                                                    <input class="form-check-input" type="checkbox" id="allow_all" name="allow_all" value="1" checked>
                                                    <label class="form-check-label fs-6 mt-1" for="allow_all">Allow All Users</label>
                                                </div>
                                            </div>

                                            <div class="mb-3" id="restrictDiv" style="display: none;">
                                                <label class="form-label fw-bold text-danger">Select Users to Restrict</label>
                                                <select class="form-control select2" id="restricted_users" name="restricted_users[]" multiple="multiple">
                                                    <?php foreach ($users as $user): ?>
                                                        <option value="<?= $user['id'] ?>"><?= $user['name'] ?> (ID: <?= $user['id'] ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <button type="submit" class="btn btn-success w-100">Save Data</button>
                                            <button type="button" class="btn btn-secondary w-100 mt-2 d-none" id="cancelEdit">Cancel</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="card shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title border-bottom pb-2">Active Bank QRs & Details</h5>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped mt-3 w-100" id="qrDataTable">
                                                <thead class="table-dark">
                                                    <tr>
                                                        <th>Bank Name</th>
                                                        <th>QR Code</th>
                                                        <th>Bank Details</th>
                                                        <th>Permission</th>
                                                        <th>Restricted IDs</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                placeholder: "Select users...",
                allowClear: true
            });

            var table = $('#qrDataTable').DataTable({
                "ajax": {
                    "url": "",
                    "type": "POST",
                    "data": function(d) {
                        d.action = 'fetch_qrs';
                    }
                },
                "columns": [{
                        "data": "bank_name"
                    },
                    {
                        "data": "qr_image"
                    },
                    {
                        "data": "bank_section_image"
                    }, // Table Data Maps to Array
                    {
                        "data": "permission"
                    },
                    {
                        "data": "restricted_ids"
                    },
                    {
                        "data": "action"
                    }
                ],
                "bPaginate": true,
                "bFilter": true,
                "bInfo": true
            });

            // 1. QR Image Preview Logic
            $('#qr_image').change(function() {
                const file = this.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(event) {
                        $('#imagePreview').attr('src', event.target.result);
                        $('#previewContainer').fadeIn();
                    }
                    reader.readAsDataURL(file);
                }
            });
            $('#removeImage').click(function() {
                $('#qr_image').val('');
                $('#previewContainer').fadeOut();
            });

            // 2. Bank Section Image Preview Logic
            $('#bank_section_image').change(function() {
                const file = this.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(event) {
                        $('#bsImagePreview').attr('src', event.target.result);
                        $('#bsPreviewContainer').fadeIn();
                    }
                    reader.readAsDataURL(file);
                }
            });
            $('#removeBsImage').click(function() {
                $('#bank_section_image').val('');
                $('#bsPreviewContainer').fadeOut();
            });

            // 3. Permission Toggle
            $('#allow_all').change(function() {
                if ($(this).is(':checked')) {
                    $('#restrictDiv').slideUp();
                    $('#restricted_users').val(null).trigger('change');
                } else {
                    $('#restrictDiv').slideDown();
                }
            });

            // 4. Form Submit
            $('#qrForm').submit(function(e) {
                e.preventDefault();
                let formData = new FormData(this);
                if (!$('#allow_all').is(':checked')) {
                    formData.set('allow_all', '0');
                }

                $.ajax({
                    url: '',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        alert(response.message);
                        resetForm();
                        table.ajax.reload(null, false);
                    }
                });
            });

            // 5. Edit Data
            $(document).on('click', '.edit-btn', function() {
                let id = $(this).data('id');
                let bank = $(this).data('bank');
                let img = $(this).data('img');
                let bsimg = $(this).data('bsimg'); // New Fetch
                let allow = $(this).data('allow');
                let restricted = $(this).data('restricted');

                $('#qr_id').val(id);
                $('#bank_name').val(bank);
                $('#qr_image').removeAttr('required');
                $('#bank_section_image').removeAttr('required'); // Require hatana

                // Populate Previews
                if (img) {
                    $('#imagePreview').attr('src', img);
                    $('#previewContainer').fadeIn();
                }
                if (bsimg) {
                    $('#bsImagePreview').attr('src', bsimg);
                    $('#bsPreviewContainer').fadeIn();
                }

                if (allow == 1) {
                    $('#allow_all').prop('checked', true).trigger('change');
                } else {
                    $('#allow_all').prop('checked', false).trigger('change');
                    if (restricted) {
                        let resArray = restricted.toString().split(',');
                        $('#restricted_users').val(resArray).trigger('change');
                    }
                }
                $('#cancelEdit').removeClass('d-none');
            });

            $('#cancelEdit').click(function() {
                resetForm();
            });

            function resetForm() {
                $('#qrForm')[0].reset();
                $('#qr_id').val('');
                $('#qr_image, #bank_section_image').attr('required', 'required');
                $('#previewContainer, #bsPreviewContainer').hide();
                $('#allow_all').prop('checked', true).trigger('change');
                $('#restricted_users').val(null).trigger('change');
                $('#cancelEdit').addClass('d-none');
            }

            // 6. Delete
            $(document).on('click', '.delete-btn', function() {
                let id = $(this).data('id');
                if (confirm("Are you sure you want to delete this Data?")) {
                    $.ajax({
                        url: '',
                        type: 'POST',
                        data: {
                            action: 'delete_qr',
                            id: id
                        },
                        success: function(response) {
                            alert(response.message);
                            table.ajax.reload(null, false);
                        }
                    });
                }
            });
        });
    </script>
</body>

</html>