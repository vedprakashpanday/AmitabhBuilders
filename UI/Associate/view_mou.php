<?php
session_start();
include_once "connectdb.php";

// Member check
if (!isset($_SESSION['sponsor_id'])) {
    header('Location: ../../login.php');
    exit();
}

$u_id = $_SESSION['sponsor_id'];

// 🔥 Fetch MOU only if allowed 🔥
$stmt = $pdo->prepare("SELECT * FROM tbl_mou WHERE member_id = ? AND is_allowed = 1 LIMIT 1");
$stmt->execute([$u_id]);
$mou = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mou) {
    echo "<div style='text-align:center; margin-top:50px; font-family:Arial;'>
            <h3 style='color:red;'>MOU Not Available!</h3>
            <p>Your MOU is either not generated or not yet allowed by the administration.</p>
            <a href='Default.php' style='text-decoration:none; border:1px solid black; padding:10px; font-weight:900; border-radius:10px; '>Go Back</a>
          </div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>View Your MOU | Amitabh Builders</title>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        /* 🔥 SECURITY CSS 🔥 */
        body {
            -webkit-user-select: none;
            /* Safari */
            -ms-user-select: none;
            /* IE 10+ and Edge */
            user-select: none;
            /* Standard syntax */
            background-color: #f4f4f4;
        }

        /* Print Prevention */
        @media print {
            body {
                display: none !important;
            }
        }

        .mou-container {
            max-width: 900px;
            margin: 30px auto;
            background: #fff;
            padding: 50px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            position: relative;
            min-height: 1000px;
        }

        /* Design consistency with Admin Print */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }

        .watermark img {
            width: 450px;
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .header-logo {
            width: 18%;
            text-align: center;
        }

        .logo-image {
            max-width: 130px;
            height: auto;
        }

        .header-text {
            width: 82%;
            text-align: center;
        }

        .company-title {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 4px;
            color: #000;
        }

        .small-text {
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }

        .letter-content {
            position: relative;
            z-index: 1;
            font-family: Arial, sans-serif;
            line-height: 1.7;
            color: #000;
            text-align: justify;
        }

        /* Disable dragging of images */
        img {
            -webkit-user-drag: none;
            pointer-events: none;
        }
    </style>
</head>

<body oncontextmenu="return false;">

    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include "associate-headersidepanel.php"; ?>
                <div class="mou-container">
                    <div class="watermark">
                        <img src="../../image/harihomes1-logo.png" alt="Watermark">
                    </div>

                    <div class="header-wrap">
                        <div class="header-logo">
                            <img src="../../image/harihomes1-logo.png" class="logo-image"><br>
                            <small style="font-size: 7px; color: red; font-weight: bold;">(An ISO 9001:2015 Certified Company)</small>
                        </div>
                        <div class="header-text">
                            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                            <div style="font-size: 13px; font-weight: 600;">CIN NO. : U24299BR2024PTC072712</div>
                            <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                            <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | Website : <b>www.jankivilla.com</b></div>
                        </div>
                    </div>

                    <div class="letter-content">
                        <?= $mou['letter_content']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Disable keyboard shortcuts (Ctrl+C, Ctrl+U, Ctrl+S, Ctrl+P, F12)
        document.onkeydown = function(e) {
            if (e.ctrlKey && (e.keyCode === 67 || e.keyCode === 86 || e.keyCode === 85 || e.keyCode === 83 || e.keyCode === 80)) {
                return false;
            }
            if (e.keyCode === 123) { // F12
                return false;
            }
        };

        // Extra protection against PrintScreen/Screenshot attempts
        document.addEventListener('keyup', (e) => {
            if (e.key === 'PrintScreen') {
                navigator.clipboard.writeText('');
                alert('Screenshots are disabled for this document.');
            }
        });
    </script>
</body>

</html>