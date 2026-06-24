<?php
session_start();
include "connectdb.php";

// 1. Fetch alert messages from Session (PRG Pattern)
$msg = "";
$msgType = "";
if (isset($_SESSION['msg'])) {
    $msg = $_SESSION['msg'];
    $msgType = $_SESSION['msgType'];
    unset($_SESSION['msg']);
    unset($_SESSION['msgType']);
}

// 2. Handle DELETE Request
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    
    // Physical file ko delete karne ke liye path fetch karein
    $stmt = $pdo->prepare("SELECT file_path FROM tbl_brochures WHERE id = ?");
    $stmt->execute([$del_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row) {
        if (file_exists($row['file_path'])) {
            unlink($row['file_path']); // Delete PDF file from server
        }
        // Database se record delete karein
        $pdo->prepare("DELETE FROM tbl_brochures WHERE id = ?")->execute([$del_id]);
        $_SESSION['msg'] = "Brochure deleted successfully!";
        $_SESSION['msgType'] = "success";
    }
    
    header("Location: upload_brochure.php");
    exit();
}

// 3. Handle File Upload (INSERT & UPDATE)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_btn'])) {
    $phase_id = $_POST['phase_id'];
    $brochure_id = isset($_POST['brochure_id']) ? $_POST['brochure_id'] : '';
    
    $has_file = isset($_FILES['brochure_file']) && $_FILES['brochure_file']['error'] == 0;
    $upload_dir = "uploads/brochures/"; 

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if ($brochure_id != '') {
        // ================= UPDATE MODE =================
        if ($has_file) {
            $allowed_ext = ['pdf'];
            $file_name = $_FILES['brochure_file']['name'];
            $file_size = $_FILES['brochure_file']['size'];
            $file_tmp = $_FILES['brochure_file']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if ($file_size > 5242880) {
                $_SESSION['msg'] = "Error: File size exceeds 5MB limit.";
                $_SESSION['msgType'] = "danger";
            } elseif (!in_array($file_ext, $allowed_ext)) {
                $_SESSION['msg'] = "Error: Only PDF files are allowed.";
                $_SESSION['msgType'] = "danger";
            } else {
                $new_file_name = "Phase_" . $phase_id . "_" . time() . ".pdf";
                $file_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $file_path)) {
                    // Fetch old file path to delete it
                    $stmt = $pdo->prepare("SELECT file_path FROM tbl_brochures WHERE id = ?");
                    $stmt->execute([$brochure_id]);
                    $old_file = $stmt->fetchColumn();
                    if ($old_file && file_exists($old_file)) {
                        unlink($old_file);
                    }

                    // Update DB with new file
                    $sql = "UPDATE tbl_brochures SET phase_id = ?, file_name = ?, file_path = ? WHERE id = ?";
                    $pdo->prepare($sql)->execute([$phase_id, $file_name, $file_path, $brochure_id]);
                    
                    $_SESSION['msg'] = "Brochure updated successfully!";
                    $_SESSION['msgType'] = "success";
                } else {
                    $_SESSION['msg'] = "Error: Failed to move uploaded file.";
                    $_SESSION['msgType'] = "danger";
                }
            }
        } else {
            // Sirf phase change kiya hai, file wahi rakhi hai
            $sql = "UPDATE tbl_brochures SET phase_id = ? WHERE id = ?";
            $pdo->prepare($sql)->execute([$phase_id, $brochure_id]);
            $_SESSION['msg'] = "Phase details updated successfully!";
            $_SESSION['msgType'] = "success";
        }
    } else {
        // ================= INSERT MODE =================
        if ($has_file) {
            $allowed_ext = ['pdf'];
            $file_name = $_FILES['brochure_file']['name'];
            $file_size = $_FILES['brochure_file']['size'];
            $file_tmp = $_FILES['brochure_file']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if ($file_size > 5242880) {
                $_SESSION['msg'] = "Error: File size exceeds 5MB limit.";
                $_SESSION['msgType'] = "danger";
            } elseif (!in_array($file_ext, $allowed_ext)) {
                $_SESSION['msg'] = "Error: Only PDF files are allowed.";
                $_SESSION['msgType'] = "danger";
            } else {
                $new_file_name = "Phase_" . $phase_id . "_" . time() . ".pdf";
                $file_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $file_path)) {
                    $sql = "INSERT INTO tbl_brochures (phase_id, file_name, file_path) VALUES (:phase_id, :file_name, :file_path)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':phase_id' => $phase_id,
                        ':file_name' => $file_name,
                        ':file_path' => $file_path
                    ]);
                    $_SESSION['msg'] = "Brochure uploaded successfully!";
                    $_SESSION['msgType'] = "success";
                } else {
                    $_SESSION['msg'] = "Error: Failed to move uploaded file.";
                    $_SESSION['msgType'] = "danger";
                }
            }
        } else {
             $_SESSION['msg'] = "Error: Please select a valid file.";
             $_SESSION['msgType'] = "danger";
        }
    }

    // Redirect to avoid form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 4. Fetch Phases for Dropdown
try {
    $phase_stmt = $pdo->query("SELECT id, phase_name FROM tbl_phase");
    $phases = $phase_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $phases = [];
}

// 5. Fetch Brochures for DataTable
try {
    $brochures_stmt = $pdo->query("
        SELECT b.id, b.phase_id, b.file_name, b.file_path, b.upload_date, p.phase_name 
        FROM tbl_brochures b 
        LEFT JOIN tbl_phase p ON b.phase_id = p.id 
        ORDER BY b.id DESC
    ");
    $brochures = $brochures_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $brochures = [];
}
?>

<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Manage Brochures</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link href="../assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themify-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .card-box-shadow {
            border-radius: 10px; 
            box-shadow: 1px 3px 12px 4px #e0e0e0;
            border: none;
        }
        .text-danger-live {
            color: #dc3545;
            font-size: 0.875em;
            margin-top: 5px;
            display: none;
            font-weight: bold;
        }
        #brochureTable thead th {
            background-color: #242b47;
            color: #ffffff;
            font-weight: 600;
            border: none;
        }
        #brochureTable tbody td {
            vertical-align: middle;
        }
        .preview-box {
            display: none; 
            margin-top: 10px; 
            padding: 10px; 
            background: #f8f9fa; 
            border: 1px dashed #ccc; 
            border-radius: 5px;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
               
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include 'adminheadersidepanel.php'; ?> 

                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="row mb-4">
                            <div class="col-12">
                                <h3 class="font-weight-bold">Upload & Manage Brochures</h3>
                            </div>
                        </div>

                        <?php if(!empty($msg)): ?>
                        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
                            <?= $msg ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <!-- Left Col: Form -->
                            <div class="col-md-4 mb-4">
                                <div class="card card-box-shadow" id="formCard">
                                    <div class="card-body">
                                        <h4 class="card-title" id="form_title">Upload New PDF</h4>
                                        <hr>
                                        <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                                            
                                            <!-- Hidden Inputs for Edit Mode -->
                                            <input type="hidden" name="brochure_id" id="brochure_id" value="">
                                            <input type="hidden" id="existing_file_path" value="">

                                            <div class="form-group mb-3">
                                                <label>Select Phase <span class="text-danger">*</span></label>
                                                <select name="phase_id" id="phase_id" class="form-control form-control-sm" required>
                                                    <option value="">-- Select Phase --</option>
                                                    <?php foreach($phases as $p): ?>
                                                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['phase_name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label>Upload PDF (Max 5MB) <span class="text-danger" id="file_req_star">*</span></label>
                                                <input type="file" name="brochure_file" id="brochure_file" class="form-control form-control-sm" accept=".pdf" required>
                                                
                                                <div id="size_error" class="text-danger-live">
                                                    <i class="mdi mdi-alert-circle"></i> File size is exceeding 5MB!
                                                </div>

                                                <!-- File Preview Box -->
                                                <div class="preview-box" id="preview_section">
                                                    <p class="mb-2 text-muted" style="font-size:12px;">Selected/Current File:</p>
                                                    <a href="#" id="preview_link" target="_blank" class="btn btn-sm btn-info text-white">
                                                        <i class="mdi mdi-eye"></i> View
                                                    </a>
                                                    <button type="button" id="clear_btn" class="btn btn-sm btn-danger ml-2">
                                                        <i class="mdi mdi-close"></i> Clear
                                                    </button>
                                                </div>

                                            </div>

                                            <button type="submit" name="upload_btn" id="submit_btn" class="btn btn-primary btn-block text-white" style="background-color: #242b47; border:none; width: 100%;">
                                                <i class="mdi mdi-cloud-upload"></i> Upload Brochure
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Col: Datatable -->
                            <div class="col-md-8 mb-4">
                                <div class="card card-box-shadow">
                                    <div class="card-body">
                                        <h4 class="card-title">Uploaded Brochures</h4>
                                        <div class="table-responsive pt-3">
                                            <table id="brochureTable" class="table table-striped table-bordered" style="width:100%">
                                                <thead>
                                                    <tr>
                                                        <th>S.No</th>
                                                        <th>Phase Name</th>
                                                        <th>File Name</th>
                                                        <th>Upload Date</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php 
                                                    $sn = 1;
                                                    foreach($brochures as $b): 
                                                    ?>
                                                    <tr>
                                                        <td><?= $sn++ ?></td>
                                                        <td><b><?= htmlspecialchars($b['phase_name']) ?></b></td>
                                                        <td><?= htmlspecialchars($b['file_name']) ?></td>
                                                        <td><?= date('d-m-Y H:i A', strtotime($b['upload_date'])) ?></td>
                                                        <td>
                                                            <!-- View -->
                                                            <a href="<?= htmlspecialchars($b['file_path']) ?>" target="_blank" class="btn btn-sm btn-info text-white" title="View PDF">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                            <!-- Edit -->
                                                            <button type="button" class="btn btn-sm btn-warning text-white edit-btn" 
                                                                data-id="<?= $b['id'] ?>" 
                                                                data-phase="<?= $b['phase_id'] ?>" 
                                                                data-path="<?= htmlspecialchars($b['file_path']) ?>" title="Edit">
                                                                <i class="mdi mdi-pencil"></i>
                                                            </button>
                                                            <!-- Delete -->
                                                            <a href="upload_brochure.php?delete_id=<?= $b['id'] ?>" class="btn btn-sm btn-danger text-white" onclick="return confirm('Are you sure you want to delete this brochure?');" title="Delete">
                                                                <i class="mdi mdi-delete"></i>
                                                            </a>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#brochureTable').DataTable({
                "scrollX": true,
                "ordering": false 
            });

            // Triggered when file is selected
            $('#brochure_file').on('change', function() {
                var maxSize = 5 * 1024 * 1024; // 5MB limit
                var errorDiv = $('#size_error');
                var submitBtn = $('#submit_btn');

                if (this.files && this.files[0]) {
                    if (this.files[0].size > maxSize) {
                        errorDiv.slideDown();
                        submitBtn.prop('disabled', true).css('opacity', '0.5');
                        $('#preview_section').hide();
                    } else {
                        errorDiv.slideUp();
                        submitBtn.prop('disabled', false).css('opacity', '1');
                        
                        // Generate object URL for PDF preview
                        var fileURL = URL.createObjectURL(this.files[0]);
                        $('#preview_link').attr('href', fileURL);
                        $('#preview_section').show();
                    }
                } else {
                    // Cancel selection popup
                    if($('#brochure_id').val() == '') {
                        $('#preview_section').hide();
                    } else {
                        $('#preview_link').attr('href', $('#existing_file_path').val());
                    }
                }
            });

            // Clear Button Logic
            $('#clear_btn').click(function() {
                $('#brochure_file').val(''); // Empty the file input
                $('#size_error').slideUp();
                $('#submit_btn').prop('disabled', false).css('opacity', '1');
                
                if($('#brochure_id').val() != '') {
                    // During Edit Mode: Revert back to original DB file
                    $('#preview_link').attr('href', $('#existing_file_path').val());
                } else {
                    // During Insert Mode: Hide the box entirely
                    $('#preview_section').hide();
                }
            });

            // Edit Button Click Logic
            $('.edit-btn').click(function() {
                var id = $(this).data('id');
                var phaseId = $(this).data('phase');
                var path = $(this).data('path');

                // Fill form
                $('#brochure_id').val(id);
                $('#phase_id').val(phaseId);
                $('#existing_file_path').val(path);
                
                // Form UI tweaks
                $('#form_title').text('Edit Brochure');
                $('#submit_btn').html('<i class="mdi mdi-content-save"></i> Update Brochure');
                $('#brochure_file').removeAttr('required'); // File not strictly required during update
                $('#file_req_star').hide();

                // Show preview of current database file
                $('#preview_link').attr('href', path);
                $('#preview_section').show();

                // Add cancel button if not present
                if ($('#cancel_edit_btn').length === 0) {
                    $('#submit_btn').after('<button type="button" id="cancel_edit_btn" class="btn btn-secondary btn-block mt-2" style="width:100%;">Cancel Edit</button>');
                }

                // Smooth scroll to form
                $('html, body').animate({ scrollTop: $('#formCard').offset().top - 50 }, 500);
            });

            // Cancel Edit Logic
            $(document).on('click', '#cancel_edit_btn', function() {
                $('#uploadForm')[0].reset();
                $('#brochure_id').val('');
                $('#existing_file_path').val('');
                
                $('#form_title').text('Upload New PDF');
                $('#submit_btn').html('<i class="mdi mdi-cloud-upload"></i> Upload Brochure');
                $('#brochure_file').attr('required', 'required');
                $('#file_req_star').show();
                $('#preview_section').hide();
                
                $(this).remove(); // Remove cancel button
            });
        });
    </script>
</body>
</html>