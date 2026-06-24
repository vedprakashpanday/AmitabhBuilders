<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "connectdb.php";

// 1. AUTO CREATE TABLE
$tableQuery = "CREATE TABLE IF NOT EXISTS `rules_regulations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rules` longtext NOT NULL,
  `type` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$pdo->exec($tableQuery);

$page_type = 'member'; // 🔥 Type defined for this page
$msg = "";
$msgType = "";

if (isset($_SESSION['msg'])) {
    $msg = $_SESSION['msg'];
    $msgType = $_SESSION['msgType'];
    unset($_SESSION['msg']);
    unset($_SESSION['msgType']);
}

// 2. DELETE LOGIC
if (isset($_GET['delete_id'])) {
    $pdo->prepare("DELETE FROM rules_regulations WHERE id = ?")->execute([$_GET['delete_id']]);
    $_SESSION['msg'] = "Rule deleted successfully!";
    $_SESSION['msgType'] = "success";
    header("Location: member_rules.php");
    exit();
}

// 3. INSERT / UPDATE LOGIC
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_rules'])) {
    $rules_content = $_POST['rules_editor'];
    $rule_id = $_POST['rule_id'];

    if (!empty($rule_id)) {
        // Update
        $stmt = $pdo->prepare("UPDATE rules_regulations SET rules = ? WHERE id = ?");
        $stmt->execute([$rules_content, $rule_id]);
        $_SESSION['msg'] = "Rules updated successfully!";
    } else {
        // Insert
        $stmt = $pdo->prepare("INSERT INTO rules_regulations (rules, type) VALUES (?, ?)");
        $stmt->execute([$rules_content, $page_type]);
        $_SESSION['msg'] = "Rules saved successfully!";
    }
    $_SESSION['msgType'] = "success";
    header("Location: member_rules.php");
    exit();
}

// 4. FETCH RULES
$stmt = $pdo->prepare("SELECT * FROM rules_regulations WHERE type = ? ORDER BY id DESC");
$stmt->execute([$page_type]);
$all_rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Manage Member Rules</title>

      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-lite.min.css" rel="stylesheet">

    <style>
        .card-box-shadow {
            border-radius: 10px;
            box-shadow: 1px 3px 12px 4px #e0e0e0;
            border: none;
        }

        /* 🔥 THEME OVERRIDES FOR SUMMERNOTE 🔥 */
        .note-editor.note-frame {
            border: 1px solid #ced4da;
            border-radius: 8px;
            background: #fff;
        }

        .note-toolbar {
            background-color: #f8f9fa !important;
            border-bottom: 1px solid #e0e0e0 !important;
            padding: 10px !important;
        }

        .note-btn {
            background-color: #ffffff !important;
            border: 1px solid #d1d1d1 !important;
            color: #333333 !important;
            padding: 5px 10px !important;
            margin-right: 4px !important;
            border-radius: 4px !important;
        }

        .note-btn:hover {
            background-color: #e2e6ea !important;
        }

        .note-icon-caret {
            display: none !important;
        }

        .note-modal-content {
            background: #fff;
        }

        /* Prevent table from overflowing */
        .table td {
            white-space: normal !important;
            word-wrap: break-word;
        }

        /* Modal content styling */
        #viewRuleContent {
            font-size: 14px;
            color: #333;
            line-height: 1.6;
            overflow-wrap: break-word;
        }
    </style>

    <style>
          @page {
    size: A4 portrait; /* Rules mostly portrait me print hote hain, landscape chahiye to landscape kar lena */
    margin: 8mm;
}

#printArea {
    position: relative;
    background: #fff;
    width: 100%;
    max-width: 1050px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    min-height: 275mm;
}

.watermark {
    position: absolute;
    top: 55%;
    left: 50%;
    transform: translate(-50%, -50%);
    opacity: 0.12;
    z-index: 1;
    pointer-events: none;
}
.watermark img { width: 650px; }

.header-wrap {
    display: flex;
    align-items: center;
    border-bottom: 2px solid #000;
    padding-bottom: 10px;
    margin-bottom: 15px;
}

.header-logo { width: 18%; text-align: left; }
.header-text { width: 75%; text-align: center; }
.company-title { font-size: 24px; font-weight: bold; margin: 0; }
.cin-text { font-size: 14px; font-weight: bold; }
.small-text { font-size: 12px; line-height: 1.4; }
.logo-image { width: 145px; }
.iso { font-size: 8px; color: #d9534f; font-weight: bold; display: block; margin-top: 3px; }

/* ✅ PRINT MAGIC CSS */
@media print {
    body * {
        visibility: hidden; /* Hide whole website */
    }
    #printArea, #printArea * {
        visibility: visible; /* Show only print area */
    }
    #printArea {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    /* 🔥 Ye naya code add karna hai har page par watermark laane ke liye 🔥 */
    .watermark {
        position: fixed !important; 
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        z-index: 1;
    }
}
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel w-100">
                    <div class="content-wrapper">

                        <div class="row mb-4">
                            <div class="col-12">
                                <h3 class="font-weight-bold"><i class="mdi mdi-account-tie text-primary"></i> Member Rules & Regulations</h3>
                                <p class="text-muted">Manage the terms, conditions, and rules for all members.</p>
                            </div>
                        </div>

                        <?php if ($msg): ?>
                            <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
                                <?= $msg ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card card-box-shadow">
                                    <div class="card-body">
                                        <h4 class="card-title text-primary mb-4" id="form-title">Create / Update Rules</h4>
                                        <form method="POST">
                                            <input type="hidden" name="rule_id" id="rule_id">

                                            <div class="form-group">
                                                <textarea id="summernote" name="rules_editor" required></textarea>
                                            </div>

                                            <div class="mt-4">
                                                <button type="submit" name="save_rules" class="btn btn-primary fw-bold px-4">
                                                    <i class="mdi mdi-content-save"></i> Save Rules
                                                </button>
                                                <button type="button" id="cancel-btn" class="btn btn-secondary fw-bold px-4 d-none ms-2">
                                                    Cancel Edit
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="card card-box-shadow">
                                    <div class="card-body">
                                        <h4 class="card-title text-success mb-4">Published Rules</h4>
                                        <div class="table-responsive">
                                            <table id="memberRulesTable" class="table table-bordered table-striped" style="width: 100%; table-layout: fixed;">
                                                <thead style="background-color: #242b47; color: #ffffff;">
                                                    <tr>
                                                        <th style="width: 10%;">S.No</th>
                                                        <th style="width: 45%;">Content Preview</th>
                                                        <th style="width: 20%;">Last Updated</th>
                                                        <th style="width: 25%;">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php $i = 1;
                                                    foreach ($all_rules as $row): ?>
                                                        <tr>
                                                            <td><?= $i++ ?></td>
                                                            <td>
                                                                <?php
                                                                // 🔥 Strict Truncation Logic to Prevent Table Overflow
                                                                $raw_text = strip_tags($row['rules']);
                                                                $preview = mb_strlen($raw_text) > 80 ? mb_substr($raw_text, 0, 80) . '...' : $raw_text;
                                                                echo "<span style='font-size: 13px; color: #555;'>" . $preview . "</span>";
                                                                ?>
                                                                <div id="rule-content-<?= $row['id'] ?>" class="d-none"><?= $row['rules'] ?></div>
                                                            </td>
                                                            <td><span class="badge badge-outline-primary"><?= date('d M Y, h:i A', strtotime($row['created_at'])) ?></span></td>
                                                            <td class="d-flex">
                                                                <button type="button" class="btn btn-sm btn-info text-white fw-bold view-rule shadow-sm" data-id="<?= $row['id'] ?>">
                                                                    <i class="mdi mdi-eye"></i>
                                                                </button>

                                                                <button type="button" class="btn btn-sm btn-success text-white fw-bold print-rule shadow-sm me-1" data-id="<?= $row['id'] ?>" title="Print Rule">
    <i class="mdi mdi-printer"></i>
</button>

                                                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold edit-rule shadow-sm" data-id="<?= $row['id'] ?>">
                                                                    <i class="mdi mdi-pencil"></i> 
                                                                </button>

                                                                <a href="?delete_id=<?= $row['id'] ?>" class="btn btn-sm btn-danger text-white fw-bold shadow-sm" onclick="return confirm('Are you sure you want to delete this rule?')">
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
                    <?php include "adminfooter.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewRuleModal" tabindex="-1" role="dialog" aria-labelledby="viewRuleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #242b47; color: white;">
                    <h5 class="modal-title text-white" id="viewRuleModalLabel"><i class="mdi mdi-eye"></i> Rule Details</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="viewRuleContent" class="p-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary fw-bold" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div id="printArea">
        <div class="watermark"><img src="../../image/harihomes1-logo.png"></div>
        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="iso">(An ISO 9001:2015 Certified Company)</span>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>
        <div id="printContentBox" style="margin-top: 20px; font-size:14px;">
            </div>
    </div>
  

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-lite.min.js"></script>

    <script>
        $(document).ready(function() {

        // Initialize DataTable for Member Rules
            $('#memberRulesTable').DataTable({
                "pageLength": 10,
                "responsive": true
            });

            // 🔥 Handle Print Button 🔥
            $(document).on('click', '.print-rule', function() {
                let id = $(this).data('id');
                let content = $('#rule-content-' + id).html();
                
                $('#printContentBox').html(content);
                window.print();
            });



            // Initialize Summernote
            $('#summernote').summernote({
                placeholder: 'Type the rules and regulations here...',
                tabsize: 2,
                height: 350,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ],
                callbacks: {
                    onImageUpload: function(files) {
                        uploadImage(files[0]);
                    }
                }
            });

            function uploadImage(file) {
                let data = new FormData();
                data.append("file", file);

                $.ajax({
                    url: "upload_image.php",
                    type: "POST",
                    data: data,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        $('#summernote').summernote('insertImage', response);
                    },
                    error: function() {
                        alert("Image upload failed. Please try again.");
                    }
                });
            }

            // 🔥 SAFELY Fetch data and show in View Modal 🔥
            $('.view-rule').click(function() {
                let id = $(this).data('id');
                // Get HTML from the hidden div (Safe from quote issues)
                let content = $('#rule-content-' + id).html();

                $('#viewRuleContent').html(content);
                $('#viewRuleModal').modal('show'); // Force open modal
            });

            // 🔥 SAFELY Handle Edit Button 🔥
            $('.edit-rule').click(function() {
                let id = $(this).data('id');
                let content = $('#rule-content-' + id).html();

                $('#rule_id').val(id);
                $('#summernote').summernote('code', content);
                $('#form-title').text('Update Rules');
                $('#cancel-btn').removeClass('d-none');

                $('html, body').animate({
                    scrollTop: 0
                }, 500);
            });

            // Handle Cancel Button
            $('#cancel-btn').click(function() {
                $('#rule_id').val('');
                $('#summernote').summernote('code', '');
                $('#form-title').text('Create / Update Rules');
                $(this).addClass('d-none');
            });
        });
    </script>
</body>

</html>