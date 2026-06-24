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


$current_member_id = $_SESSION['sponsor_id'];

try {
    // 2. Fetch notices: Either 'All' or specific to this Member ID
    // Also fetching this member's details for the "To" section in Modal
   // 2. Fetch notices: Either 'All' or specific to this Member ID
    $sql = "SELECT * FROM notices 
            WHERE notice_for = 'All' OR notice_for = ?
            ORDER BY id DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$current_member_id]);
    $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch logged-in user specific details for the TO section
    $userStmt = $pdo->prepare("SELECT m_name, designation, address FROM tbl_regist WHERE mem_sid = ? and status = 'active'");
    $userStmt->execute([$current_member_id]);
    $userData = $userStmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Official Notices | Portal</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <style>
        .card-box-shadow { border-radius: 10px; box-shadow: 1px 3px 12px 4px #e0e0e0; border: none; }
        #noticeTable thead th { background-color: #242b47; color: #ffffff; font-weight: 600; }
        
        /* ----------------------------------------------------
           🔥 LETTERHEAD MODAL VIEW (Print-like Look) 🔥 
        ---------------------------------------------------- */
        .letterhead-container {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
            padding: 20px;
            position: relative;
            min-height: 250mm; /* A4 proportionality */
            display: flex;
            flex-direction: column;
        }
        .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 10px; }
        .header-logo { width: 15%; text-align: left; }
        .header-text { width: 82%; text-align: center; }
        .company-title { font-size: 24px; font-weight: 700; margin: 0; color: #000; }
        .cin-text { font-size: 12px; font-weight: 600; margin-bottom: 4px; }
        .small-text { font-size: 13px; line-height: 1.4; color: #000; }
        .logo-image { width: 8rem; }
        .iso { font-size: 9px; display: block; color: red; font-weight: bold; }
        
        .watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; opacity: 0.06; pointer-events: none; z-index: 0; }
        .watermark img { width: 400px; }

        .notice-content-area { position: relative; z-index: 1; flex-grow: 1; display: flex; flex-direction: column; margin-top: 20px; font-size: 15px; line-height: 1.6; }
        .bottom-note { 
            margin-top: auto; 
            border-top: 1px solid #000; 
            padding-top: 10px; 
            font-size: 12px; 
            font-weight: bold; 
            color: #000; 
        }

        /* Security Blur */
        body.blurred { filter: blur(20px); }
        
        @media print { body { display: none !important; } }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                
                <?php include 'associate-headersidepanel.php'; ?>
            <div class="main-panel w-100 mx-3 my-3">
                <div class="content-wrapper">
                    
                    <div class="row mb-4">
                        <div class="col-12">
                            <h3 class="font-weight-bold text-dark"><i class="mdi mdi-bell-ring text-primary"></i> Official Notices</h3>
                            <p class="text-muted">View important updates and official communications from the management.</p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-12 grid-margin stretch-card">
                            <div class="card card-box-shadow">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="noticeTable" class="table table-striped table-bordered" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>S.No</th>
                                                    <th>Date</th>
                                                    <th>Subject</th>
                                                   
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $i = 1;
                                                foreach ($notices as $row): 
                                                ?>
                                                <tr>
                                                    <td><?= $i++ ?></td>
                                                    <td><span class="fw-bold"><?= date('d M Y', strtotime($row['created_at'])) ?></span></td>
                                                    <td><?= htmlspecialchars($row['subject']) ?></td>
                                                    <!-- <td><span class="badge badge-outline-dark">ABD/JV/NT/<?= $row['id'] ?></span></td> -->
                                                    <td>
                                                        <div id="content-<?= $row['id'] ?>" class="d-none"><?= $row['content'] ?></div>
                                                        
                                                        <button type="button" class="btn btn-sm btn-primary fw-bold view-btn" data-id="<?= $row['id'] ?>" data-subject="<?= htmlspecialchars($row['subject']) ?>">
                                                            <i class="mdi mdi-eye"></i>
                                                        </button>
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

    <div class="modal fade" id="noticeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content" style="border: none;">
                <div class="modal-header" style="background-color: #242b47; color: white;">
                    <h5 class="modal-title">Notice Details</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-0">
                    
                    <div class="letterhead-container">
                        <div class="watermark"><img src="../../image/harihomes1-logo.png"></div>
                        
                        <div class="header-wrap">
                            <div class="header-logo d-flex flex-column fw-bold">
                                <img src="../../image/harihomes1-logo.png" class="logo-image">
                                <span class="text-danger iso">(An ISO 9001:2015 Certified Company)</span>
                            </div>
                            <div class="header-text">
                                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | Website : <b>www.jankivilla.com</b></div>
                            </div>
                        </div>

                        <div class="notice-content-area">
                            <div class="text-center mb-4">
                                <strong style="font-size: 18px; text-decoration: underline;">SUBJECT: <span id="modal-subject"></span></strong>
                            </div>

                            <div class="mb-4">
                                <strong>To,</strong><br>
                                <span class="font-weight-bold"><?= strtoupper($userData['m_name'] ?? 'Authorized Member') ?></span> (<?= $current_member_id ?>)<br>
                                <?php 
                                    $raw_desig = $userData['designation'] ?? '';
                                    $desig_arr = json_decode($raw_desig, true);
                                    $final_desig = (is_array($desig_arr) && count($desig_arr) > 0) ? end($desig_arr)['designation'] : $raw_desig;
                                    echo "<strong>" . htmlspecialchars($final_desig) . "</strong>";
                                ?><br>
                                <span><?= htmlspecialchars($userData['address'] ?? '') ?></span>
                            </div>

                            <div id="modal-body-content">
                                </div>

                            <div class="bottom-note">
                                <b>Note <sup class="text-danger">*</sup></b> This document is for viewing purposes only. Unauthorized reproduction, screenshots, or printing of this internal communication is strictly prohibited and subject to company policy.
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary fw-bold" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#noticeTable').DataTable({
                "ordering": false,
                "language": { "emptyTable": "No notices found for you." }
            });

           $('.view-btn').click(function() {
    let btn = $(this);
    let id = btn.data('id');
    
    // 1. Modal में डेटा भरना
    $('#modal-subject').text(btn.data('subject'));
    $('#modal-body-content').html($('#content-' + id).html());
    $('#noticeModal').modal('show');

    // 2. 🔥 AJAX: नोटिस को "Read" मार्क करना 🔥
    // अगर बटन में 'read-done' क्लास नहीं है, तभी AJAX कॉल करेगा
    if (!btn.hasClass('read-done')) {
        $.post('mark_notice_read.php', { notice_id: id }, function(response) {
            btn.addClass('read-done'); // ताकि दोबारा क्लिक पर गिनती कम न हो
            btn.removeClass('btn-primary').addClass('btn-secondary'); // (Optional) बटन का रंग हल्का कर देगा
            
            // 3. साइडबार का बैज ऑटोमैटिकली कम करना
            let badge = $('#sidebar-notice-badge');
            if (badge.length > 0) {
                let currentCount = parseInt(badge.text()) - 1;
                if (currentCount > 0) {
                    badge.text(currentCount); // नंबर कम कर दो
                } else {
                    badge.remove(); // 0 हो गया तो बैज हटा दो
                }
            }
        });
    }
});
        });

        // ==========================================
        // 🔥 STRICT SECURITY SCRIPTS 🔥
        // ==========================================
        
        // 1. Right Click Disable
        document.addEventListener('contextmenu', e => e.preventDefault());

        // 2. Keyboard Shortcuts Block (Print, Save, Inspect)
        document.addEventListener('keydown', function(e){
            if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P' || e.key === 's' || e.key === 'S' || e.key === 'u' || e.key === 'U')) {
                e.preventDefault();
                return false;
            }
            if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J'))) {
                e.preventDefault();
                return false;
            }
            if (e.key === 'PrintScreen') {
                navigator.clipboard.writeText('');
                alert('Screenshots are disabled for security reasons.');
            }
        });

        // 3. Tab/Window Switch Blur
        document.addEventListener("visibilitychange", function () {
            if (document.hidden) {
                document.body.classList.add('blurred');
            } else {
                document.body.classList.remove('blurred');
            }
        });

        // 4. Inspect Element Protection
        setInterval(function () {
            if (window.outerWidth - window.innerWidth > 160 || window.outerHeight - window.innerHeight > 160) {
                document.body.innerHTML = '<h2 style="color:red; text-align:center; margin-top:20%;">Security Alert: Inspecting is not allowed!</h2>';
            }
        }, 1000);
    </script>
</body>
</html>