<?php
session_start();
include_once "connectdb.php";

// Check if Employee is Logged In
if (!isset($_SESSION['sponsor_id'])) {
    header('Location: ../../login.php'); // Redirect to employee login
    exit();
}

$emp_id = $_SESSION['sponsor_id'];
$letterFound = false;
$letterContent = "";

try {
    // Fetch the latest appointment letter for the logged-in employee
  // Fetch the latest appointment letter for the logged-in employee ONLY IF ALLOWED
    $stmt = $pdo->prepare("SELECT * FROM tbl_appointment WHERE member_id = ? AND is_allowed = 1 ORDER BY id DESC LIMIT 1");
    $stmt->execute([$emp_id]);
    $letter = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($letter) {
        $letterFound = true;
        $letterContent = $letter['letter_content'];
    }
} catch (Exception $e) {
    // Handle error quietly
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>My Appointment Letter | Amitabh Builders</title>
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

    <style>
        /* ================= SECURITY CSS ================= */
        body {
            /* Prevent text selection */
            -webkit-user-select: none; 
            -moz-user-select: none;    
            -ms-user-select: none;     
            user-select: none;         
        }

        /* Prevent Print - Page will be completely blank if someone presses Ctrl+P */
        @media print {
            html, body {
                display: none !important;
                visibility: hidden !important;
            }
        }

        /* ================= A4 LETTER CSS ================= */
        .a4-container {
            max-width: 900px;
            margin: 20px auto;
            background: #fff;
            padding: 40px 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-radius: 8px;
            position: relative;
            overflow: hidden;
            font-family: Arial, sans-serif; 
            font-size: 14px; 
            line-height: 1.6;
            color: #000;
        }

        /* Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
        .watermark img {
            max-width: 450px;
        }

        /* Header */
        .header-wrap {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
            gap: 20px;
            position: relative;
            z-index: 1;
        }
        .header-logo {
            width: 15%;
            text-align: center;
        }
        .logo-image {
            max-width: 130px;
            height: 70px;
        }
        .iso {
            font-size: 6px;
            color: red;
            font-weight: bold;
            display: block;
            margin-top: 5px;
        }
        .header-text {
            width: 75%;
            text-align: center;
        }
        .company-title {
            font-size: 21px;
            font-weight: 800;
            margin-bottom: 4px;
            line-height: 1.2;
        }
        .cin-text {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .small-text {
            font-size: 10px;
            line-height: 1.4;
        }

        /* Content Area */
        .letter-content {
            position: relative;
            z-index: 1;
        }
        .letter-content table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        .letter-content th, .letter-content td { 
            padding: 8px; 
            border: 1px solid #ddd; 
        }
    </style>
</head>

<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                
                <?php  include 'employeesidepanelheader.php'; ?> 

                <div class="main-panel w-100">
                    <div class="content-wrapper">
                        
                        <div class="row mb-3">
                            <div class="col-12 text-center">
                                <h3 class="fw-bold text-primary"><i class="mdi mdi-file-document-outline"></i> My Appointment Letter</h3>
                                <p class="text-danger fw-bold"><i class="mdi mdi-shield-lock-outline"></i> Confidential Document. Printing, Copying, and Screenshots are restricted.</p>
                            </div>
                        </div>

                        <?php if ($letterFound): ?>
                            <div class="a4-container">
                                
                                <div class="watermark">
                                    <img src="../../image/harihomes1-logo.png" alt="Watermark">
                                </div>

                                <div class="header-wrap">
                                    <div class="header-logo">
                                        <img src="../../image/harihomes1-logo.png" class="logo-image"><br>
                                        <span class="iso">(An ISO 9001:2015 Certified Company)</span>
                                    </div>
                                    <div class="header-text">
                                        <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                        <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                        <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                        <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                                        <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                                    </div>
                                </div>

                                <div class="letter-content">
                                    <?= $letterContent ?>
                                </div>

                            </div>
                        <?php else: ?>
                            <div class="text-center bg-white p-5 rounded-4 shadow-sm border mt-5" style="max-width: 600px; margin: auto;">
                                <i class="mdi mdi-file-hidden text-muted" style="font-size: 80px;"></i>
                                <h4 class="fw-bold mt-3 text-dark">No Appointment Letter Found!</h4>
                                <p class="text-muted">Your appointment letter has not been generated or uploaded yet. Please contact the Admin / HR department.</p>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        $(document).ready(function () {

            // 1. Disable Right Click (Context Menu)
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
            });

            // 2. Disable Specific Keyboard Shortcuts
            document.addEventListener('keydown', function(e) {
                // Prevent F12 (Inspect Element)
                if (e.key === 'F12') {
                    e.preventDefault();
                }
                
                // Prevent Ctrl+C (Copy), Ctrl+P (Print), Ctrl+S (Save), Ctrl+U (View Source)
                if (e.ctrlKey && ['c', 'p', 's', 'u'].includes(e.key.toLowerCase())) {
                    e.preventDefault();
                    alert("⚠️ Security Alert: This action is disabled for confidential documents.");
                }

                // Prevent Print Screen Key
                if (e.key === 'PrintScreen') {
                    copyToClipboard();
                    alert("⚠️ Security Alert: Screenshots are restricted.");
                }
            });

            // 3. Clear Clipboard on PrintScreen keyup (Extra layer for screenshots)
            document.addEventListener('keyup', function(e) {
                if (e.key === 'PrintScreen') {
                    copyToClipboard();
                }
            });

            // Function to overwrite clipboard with blank text
            function copyToClipboard() {
                let dummy = document.createElement("input");
                document.body.appendChild(dummy);
                dummy.setAttribute("value", "Screenshot Disabled!");
                dummy.select();
                document.execCommand("copy");
                document.body.removeChild(dummy);
            }

            // 4. Blur screen when window loses focus (e.g. Snipping tool opened)
            $(window).on('blur', function() {
                $('.a4-container').css('filter', 'blur(10px)');
            });

            $(window).on('focus', function() {
                $('.a4-container').css('filter', 'none');
            });

            // 5. Disable drag and drop of text/images
            document.addEventListener('dragstart', function(e) {
                e.preventDefault();
            });
        });
    </script>
</body>
</html>