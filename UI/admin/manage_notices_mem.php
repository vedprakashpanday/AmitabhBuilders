<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "connectdb.php";

// 1. AUTO CREATE TABLE & CHECK COLUMN
$tableQuery = "CREATE TABLE IF NOT EXISTS `notices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `notice_for` varchar(100) NOT NULL,
  `user_type` varchar(50) NOT NULL DEFAULT 'employee',
  `subject` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$pdo->exec($tableQuery);

// अगर टेबल पहले से बनी है, तो चेक करें कि user_type कॉलम है या नहीं
try {
    $pdo->query("SELECT user_type FROM notices LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE notices ADD COLUMN user_type VARCHAR(50) NOT NULL DEFAULT 'member' AFTER notice_for");
}

// 🔥 यहाँ पेज का टाइप सेट करें (मेंबर वाले पेज पर इसे 'member' कर दें)
$page_type = 'member';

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
    $pdo->prepare("DELETE FROM notices WHERE id = ?")->execute([$_GET['delete_id']]);
    $_SESSION['msg'] = "Notice deleted successfully!";
    $_SESSION['msgType'] = "success";
    header("Location: manage_notices.php");
    exit();
}

// 3. INSERT / UPDATE LOGIC
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_notice'])) {
    $raw_notice_for = $_POST['notice_for'];
    $subject = trim($_POST['subject']);
    $content = $_POST['content_editor'];
    $notice_id = $_POST['notice_id'];

    // Extract Member ID from "Full Name (MEMBER_ID)"
    if (strtolower(trim($raw_notice_for)) === 'all') {
        $member_id = 'All';
    } else {
        preg_match('/\((.*?)\)/', $raw_notice_for, $matches);
        $member_id = isset($matches[1]) ? trim($matches[1]) : trim($raw_notice_for);
    }

    if (!empty($notice_id)) {
        // UPDATE LOGIC (Wahi purana rahega)
        $stmt = $pdo->prepare("UPDATE notices SET notice_for = ?, user_type = ?, subject = ?, content = ? WHERE id = ?");
        $stmt->execute([$member_id, $page_type, $subject, $content, $notice_id]);
        $_SESSION['msg'] = "Notice updated successfully!";
    } else {
        // INSERT LOGIC (Yahan naya logic add kiya gaya hai)
        
        $prefix = "ABD/JV/ABA/";
        
        // 1. Database se check karein ki sabse bada number kya hai
        // Hum SUBSTRING ka use karke prefix ke baad wala part (number) nikaal rahe hain
        $sql_max = "SELECT MAX(CAST(SUBSTRING(notice_id_col, 12) AS UNSIGNED)) as max_num 
                    FROM notices 
                    WHERE notice_id_col LIKE '$prefix%'";
        
        $res = $pdo->query($sql_max)->fetch();
        $next_num = ($res['max_num']) ? $res['max_num'] + 1 : 1;

        // 2. Number ko 2 digits mein format karein (e.g., 01, 02, 10)
        $formatted_num = str_pad($next_num, 2, "0", STR_PAD_LEFT);
        $new_custom_id = $prefix . $formatted_num;

        // 3. Insert karein naye custom ID ke saath
        // Note: Maan liya hai ki aapke table mein column ka naam 'notice_id_col' hai
        $stmt = $pdo->prepare("INSERT INTO notices (notice_id_col, notice_for, user_type, subject, content) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$new_custom_id, $member_id, $page_type, $subject, $content]);
        
        $_SESSION['msg'] = "Notice created successfully with ID: $new_custom_id";
    }

    $_SESSION['msgType'] = "success";
    header("Location: manage_notices.php");
    exit();
}

// 4. FETCH EMPLOYEES FOR DATALIST
$empStmt = $pdo->query("SELECT mem_sid, m_name FROM tbl_regist where status = 'active' ORDER BY m_name ASC");
$employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);

// 5. FETCH NOTICES FOR DATATABLE (With Specific Page Filter & 'All')
$noticeStmt = $pdo->prepare("
    SELECT n.*, a.m_name, a.designation, a.address 
    FROM notices n 
    LEFT JOIN tbl_regist a ON n.notice_for = a.mem_sid COLLATE utf8mb4_general_ci
    WHERE n.user_type = ? OR n.notice_for = 'All'
    ORDER BY n.id DESC
");
$noticeStmt->execute([$page_type]);
$all_notices = $noticeStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Manage Notices</title>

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

        /* SUMMERNOTE OVERRIDES */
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

        /* ----------------------------------------------------
           🔥 MODAL VIEW CSS (For Screen Only) 🔥 
        ---------------------------------------------------- */
        #printArea {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
            padding: 10px;
            position: relative;
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .header-logo {
            width: 15%;
            text-align: left;
        }

        .header-text {
            width: 82%;
            text-align: center;
        }

        .company-title {
            font-size: 30px;
            font-weight: 700;
            margin: 0;
            color: #000;
        }

        .cin-text {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #000;
        }

        .small-text {
            font-size: 14px;
            line-height: 1.4;
            color: #000;
        }

        .logo-image {
            width: 10rem;
        }

        .iso {
            font-size: 10px;
        }

        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
        }

      /* Notice Content Styles */
#printArea {
    display: flex;
    flex-direction: column;
    min-height: 260mm; /* A4 पेज की हाइट (मार्जिन हटाकर) */
}
.notice-body { 
    font-size: 16px; 
    line-height: 1.6; 
    margin-top: 20px; 
    display: flex;
    flex-direction: column;
    flex-grow: 1; /* यह कंटेंट को फैला देगा और नोट को नीचे धकेल देगा */
}
.text-center { text-align: center; }
.font-weight-bold { font-weight: bold; }
.text-decoration-underline { text-decoration: underline; }
.mb-4 { margin-bottom: 1.5rem; }
.mt-4 { margin-top: 1.5rem; }

.bottom-note { 
    margin-top: auto; /* 🔥 यही वो मैजिक ट्रिक है जो इसे हमेशा पेज के बॉटम में फिक्स रखेगी */
    border-top: 1px solid #000; 
    padding-top: 10px; 
    font-size: 13px; 
    font-weight: bold; 
    color: #000; 
}
        
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel w-100">
                    <div class="content-wrapper col-11">

                        <div class="row mb-4">
                            <div class="col-12">
                                <h3 class="font-weight-bold"><i class="mdi mdi-bullhorn text-primary"></i> Manage Notices</h3>
                                <p class="text-muted">Create notices with letterhead format for employees and members.</p>
                            </div>
                        </div>

                        <?php if ($msg): ?>
                            <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
                                <?= $msg ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card card-box-shadow">
                                    <div class="card-body">
                                        <h4 class="card-title text-primary mb-4" id="form-title">Create / Update Notice</h4>
                                        <form method="POST">
                                            <input type="hidden" name="notice_id" id="notice_id">

                                            <div class="row">
                                                <div class="col-md-4 form-group">
                                                    <label class="font-weight-bold">Notice For</label>
                                                    <input list="empList" name="notice_for" id="notice_for" class="form-control" placeholder="Select Employee or All" required>
                                                    <datalist id="empList">
                                                        <option value="Allm">All Employees/Members</option>
                                                        <option value="All">All Employees/Members</option>
                                                        <?php foreach ($employees as $e): ?>
                                                            <option value="<?= htmlspecialchars($e['m_name']) ?> (<?= htmlspecialchars($e['mem_sid']) ?>)"></option>
                                                        <?php endforeach; ?>
                                                    </datalist>
                                                </div>
                                                <div class="col-md-8 form-group">
                                                    <label class="font-weight-bold">Subject</label>
                                                    <input type="text" name="subject" id="subject" class="form-control" placeholder="Enter Notice Subject" required>
                                                </div>
                                            </div>

                                            <div class="form-group mt-3">
                                                <label class="font-weight-bold">Notice Content</label>
                                                <textarea id="summernote" name="content_editor" required></textarea>
                                            </div>

                                            <div class="mt-4">
                                                <button type="submit" name="save_notice" class="btn btn-primary fw-bold px-4"><i class="mdi mdi-content-save"></i> Save Notice</button>
                                                <button type="button" id="cancel-btn" class="btn btn-secondary fw-bold px-4 d-none ms-2">Cancel Edit</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="card card-box-shadow">
                                    <div class="card-body">
                                        <h4 class="card-title text-success mb-4">Published Notices</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped" style="width: 100%;" id="noticetable">
                                                <thead style="background-color: #242b47; color: #ffffff;">
                                                    <tr>
                                                        <th>Sl.No</th>
                                                        <th>Notice Sl.No</th>
                                                        <th>Date</th>
                                                        <th>Notice For</th>
                                                        <th>Subject</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php $i = 1;
                                                    foreach ($all_notices as $row):
                                                        $displayName = ($row['notice_for'] === 'All') ? 'All Members' : htmlspecialchars($row['m_name'] . " (" . $row['notice_for'] . ")");
                                                    ?>
                                                        <tr>
                                                            <td><?= $i++ ?></td>
                                                            <td><?= $row['notice_id_col']??"-" ?></td>
                                                            <td><span class="badge badge-outline-primary"><?= date('d-m-Y', strtotime($row['created_at'])) ?></span></td>
                                                            <td class="font-weight-bold text-info"><?= $displayName ?></td>
                                                            <td><?= htmlspecialchars($row['subject']) ?></td>
                                                            <td>
                                                                <div id="content-<?= $row['id'] ?>" class="d-none"><?= $row['content'] ?></div>
                                                                <input type="hidden" id="name-<?= $row['id'] ?>" value="<?= htmlspecialchars($row['m_name'] ?? 'All Members') ?>">
                                                                <input type="hidden" id="memid-<?= $row['id'] ?>" value="<?= htmlspecialchars($row['notice_for']) ?>">

                                                                <?php 
    $raw_desig = $row['designation'] ?? '';
    $clean_desig = $raw_desig;
    // JSON format check aur decode karna
    $desig_arr = json_decode($raw_desig, true);
    if(is_array($desig_arr) && count($desig_arr) > 0) {
        $latest_desig = end($desig_arr); // Sabse latest designation uthane ke liye
        $clean_desig = $latest_desig['designation'] ?? $raw_desig;
    }
?>
<input type="hidden" id="desig-<?= $row['id'] ?>" value="<?= htmlspecialchars(trim($clean_desig)) ?>">
                                                                <input type="hidden" id="addr-<?= $row['id'] ?>" value="<?= htmlspecialchars($row['address'] ?? '') ?>">

                                                                <button type="button" class="btn btn-sm btn-info text-white fw-bold view-notice"
                                                                    data-id="<?= $row['id'] ?>" data-subject="<?= htmlspecialchars($row['subject']) ?>">
                                                                    <i class="mdi mdi-eye"></i>
                                                                </button>

                                                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold edit-notice"
                                                                    data-id="<?= $row['id'] ?>" data-subject="<?= htmlspecialchars($row['subject']) ?>" data-for="<?= ($row['notice_for'] === 'All') ? 'All' : htmlspecialchars($row['full_name'] . " (" . $row['notice_for'] . ")") ?>">
                                                                    <i class="mdi mdi-pencil"></i>
                                                                </button>

                                                                <a href="?delete_id=<?= $row['id'] ?>" class="btn btn-sm btn-danger text-white fw-bold" onclick="return confirm('Are you sure?')">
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

    <div class="modal fade" id="viewNoticeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #242b47; color: white;">
                    <h5 class="modal-title"><i class="mdi mdi-file-document"></i> Notice Preview</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-0">

                    <div id="printArea">
                        <div class="watermark"><img src="../../image/harihomes1-logo.png"></div>

                        <div class="header-wrap">
                            <div class="header-logo d-flex flex-column fw-bold">
                                <img src="../../image/harihomes1-logo.png" class="logo-image">
                                <span class="text-danger ms-4 iso">(An ISO 9001:2015 Certified Company)</span>
                            </div>
                            <div class="header-text">
                                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                            </div>
                        </div>

                        <div class="notice-body">
                            <div class="text-center mb-4">
                                <strong>SUBJECT: <span id="modal-subject" class="text-decoration-underline"></span></strong>
                            </div>

                            <div id="to-section" class="mb-4">
                                <strong>To,</strong><br>
                                <span id="modal-name" class="font-weight-bold"></span> <span id="modal-memid" class="font-weight-bold"></span><br>
                                <span id="modal-desig" class="font-weight-bold"></span><br>
                                <span id="modal-addr" class="font-weight-bold"></span>
                            </div>

                            <div id="modal-content" class="mt-4">
                            </div>

                            <div class="bottom-note">
                              <b>Note <sup class="text-danger">*</sup></b> This document is issued strictly for the use of authorized company employees/members only. It shall not be deemed legally valid or enforceable without the physical signature of an authorized signatory and the official company seal.
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary font-weight-bold" onclick="printNotice()"><i class="mdi mdi-printer"></i> Print Notice</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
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


         $('#noticetable').DataTable({
                "pageLength": 10,
                "responsive": true
            });


            // Init Summernote
            $('#summernote').summernote({
                placeholder: 'Type notice content here...',
                tabsize: 2,
                height: 250,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture']],
                    ['view', ['fullscreen', 'codeview']]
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
                    }
                });
            }

            // VIEW MODAL POPUP
            $('.view-notice').click(function() {
                let id = $(this).data('id');

                $('#modal-subject').text($(this).data('subject'));
                $('#modal-content').html($('#content-' + id).html());

                let memid = $('#memid-' + id).val();
                if (memid === 'All') {
                    $('#modal-name').text('All Employees / Members');
                    $('#modal-memid').text('');
                    $('#modal-desig, #modal-addr').text('');
                }
                
                 else if (memid === 'Allm') {
                    $('#modal-name').text('All Members');
                    $('#modal-memid').text('');
                    $('#modal-desig, #modal-addr').text('');
                }
                
                else {
                    $('#modal-name').text($('#name-' + id).val());
                    $('#modal-memid').text('(' + memid + ')');
                    $('#modal-desig').text($('#desig-' + id).val());
                    $('#modal-addr').text($('#addr-' + id).val());
                }

                $('#viewNoticeModal').modal('show');
            });

            // EDIT NOTICE
            $('.edit-notice').click(function() {
                let id = $(this).data('id');
                $('#notice_id').val(id);
                $('#notice_for').val($(this).data('for'));
                $('#subject').val($(this).data('subject'));
                $('#summernote').summernote('code', $('#content-' + id).html());

                $('#form-title').text('Update Notice');
                $('#cancel-btn').removeClass('d-none');
                $('html, body').animate({
                    scrollTop: 0
                }, 500);
            });

            // CANCEL EDIT
            $('#cancel-btn').click(function() {
                $('#notice_id, #notice_for, #subject').val('');
                $('#summernote').summernote('code', '');
                $('#form-title').text('Create / Update Notice');
                $(this).addClass('d-none');
            });
        });

        // 🔥 PERFECT A4 PRINT FUNCTION 🔥
        function printNotice() {
            // MAGIC FIX 1: Use outerHTML to keep the #printArea wrapper intact!
            let content = document.getElementById('printArea').outerHTML;
            let win = window.open('', '', 'width=1000,height=800');

            win.document.write(`
            <html>
            <head>
                <title>Print Notice</title>
                <style>
                    @page { size: A4 portrait; margin: 8mm; }
                    body {
                        font-family: 'Times New Roman', Times, serif;
                        color: #000;
                        margin: 0;
                        padding: 0;
                        box-sizing: border-box;
                    }
                    
                    /* =========================================
                       🔥 THE MAGIC FIX FOR BOTTOM NOTE 🔥
                    ========================================= */
                    #printArea {
                        display: flex;
                        flex-direction: column;
                        /* A4 total height is 297mm. Minus 20mm margin (10 top+10 bottom) = 277mm */
                        height: 275mm; 
                        position: relative;
                        background: #fff;
                    }

                    .notice-body { 
                        font-size: 16px; 
                        line-height: 1.6; 
                        margin-top: 20px; 
                        display: flex;
                        flex-direction: column;
                        flex-grow: 1; /* Pushes the remaining content to fill space */
                    }

                    .bottom-note { 
                        margin-top: auto !important; /* Pushes this div to the absolute bottom */
                        border-top: 1px solid #000; 
                        padding-top: 10px; 
                        font-size: 13px; 
                        font-weight: bold; 
                        color: #000; 
                    }

                    /* Letterhead Styles */
                    .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                    .header-logo { width: 15%; text-align: left; }
                    .header-text { width: 82%; text-align: center; }
                    .company-title { font-size: 24px; font-weight: bold; margin: 0; color: #000; }
                    .cin-text { font-size: 14px; font-weight: bold; margin-bottom: 5px; color: #000; }
                    .small-text { font-size: 12px; line-height: 1.5; color: #000; }
                    .logo-image { width: 120px; }
                    .iso { font-size: 6px; display: block; margin-top: 5px; color: #d9534f; font-weight: bold; }

                    /* Watermark Setup */
                    .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.08; z-index: -1; }
                    .watermark img { width: 450px; }

                    .text-center { text-align: center; }
                    .font-weight-bold { font-weight: bold; }
                    .text-decoration-underline { text-decoration: underline; }
                    .mb-4 { margin-bottom: 1.5rem; }
                    .mt-4 { margin-top: 1.5rem; }

                    /* Fix Summernote Tables for Print */
                    table { width: 100% !important; border-collapse: collapse; margin-top: 15px; margin-bottom: 15px; }
                    table, th, td { border: 1px solid #000; }
                    th, td { padding: 8px; text-align: left; }
                </style>
            </head>
            <body>
                ${content}
            </body>
            </html>
            `);

            win.document.close();
            win.focus();

            // Allow 500ms for images/logos to load in the new window before triggering print
            setTimeout(() => {
                win.print();
                win.close();
            }, 500);
        }
    </script>
</body>

</html>