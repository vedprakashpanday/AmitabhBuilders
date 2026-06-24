<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "connectdb.php";

// Check if user is already logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../../Customer_Login.php"); // Redirect to dashboard
    exit;
}

$customer_id = $_SESSION['customer_id'];

// 1. Fetch Customer Details
try {
    $stmt_cust = $pdo->prepare("SELECT booking_date, customer_name, so_do_wo, address FROM customer_details WHERE customer_id = ? LIMIT 1");
    $stmt_cust->execute([$customer_id]);
    $customer = $stmt_cust->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        die("<div style='text-align:center; margin-top:50px; color:red; font-family:sans-serif;'><h3>Customer details not found!</h3></div>");
    }

    $booking_date = (!empty($customer['booking_date']) && $customer['booking_date'] != '0000-00-00') ? date('d-M-Y', strtotime($customer['booking_date'])) : date('d-M-Y');
    $customer_name = htmlspecialchars(strtoupper($customer['customer_name'] ?? ''));
    $so_do_wo = htmlspecialchars(strtoupper($customer['so_do_wo'] ?? ''));
    $address = htmlspecialchars(strtoupper($customer['address'] ?? ''));
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

// 2. Fetch Passbook Number from Receipt Vouchers
try {
    $stmt_pb = $pdo->prepare("SELECT DISTINCT passbook_no FROM receipt_vouchers WHERE customer_id = ? AND passbook_no IS NOT NULL AND passbook_no != ''");
    $stmt_pb->execute([$customer_id]);
    $pb_rows = $stmt_pb->fetchAll(PDO::FETCH_COLUMN);

    $passbook_no = !empty($pb_rows) ? implode(', ', $pb_rows) : 'N/A';
} catch (Exception $e) {
    $passbook_no = 'N/A';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome Letter - <?= $customer_name ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <style>
        /* A4 Print Setup */
        @page {
            size: A4 portrait;
            margin: 15mm;
        }

        body {
            background-color: #f4f7f6;
            font-family: 'Georgia', 'Times New Roman', serif;
            color: #2c3e50;
        }

        .letter-container {
            max-width: 900px;
            margin: 30px auto;
            background: #fff;
            padding: 40px 32px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border-top: 8px solid #5472d4;
            position: relative;
            overflow: hidden;
        }

        /* Header Style */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #5472d4;
            padding-bottom: 15px;
            margin-bottom: 30px;
            position: relative;
            z-index: 2;
        }

        .header-logo {
            width: 18%;
            text-align: left;
        }

        .logo-image {
            width: 140px;
            height: auto;
        }

        .iso {
            font-size: 6px;
            color: #c00000;
            font-weight: bold;
            margin-top: 5px;
            text-align: center;
            width: 140px;
            text-align: center;
        }

        .header-text {
            width: 75%;
            text-align: center;
        }

        .company-title {
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 1px;
            color: #000;
            margin-bottom: 3px;
            font-family: 'Arial', sans-serif;
        }

        .cin-text {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #555;
            font-family: 'Arial', sans-serif;
        }

        .small-text {
            font-size: 12px;
            line-height: 1.4;
            color: #444;
            font-family: 'Arial', sans-serif;
        }

        /* Watermark */
        .watermark {
            position: absolute;
            top: 55%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.05;
            pointer-events: none;
            z-index: 1;
        }

        .watermark img {
            width: 550px;
        }

        /* Content Styling */
        .content-wrap {
            position: relative;
            z-index: 2;
            line-height: 1.8;
            font-size: 16px;
        }

        .title-box {
            text-align: center;
            margin: 20px 0 40px;
        }

        .title-box h2 {
            font-size: 26px;
            font-weight: bold;
            color: #5472d4;
            letter-spacing: 2px;
            text-decoration: underline;
            text-underline-offset: 6px;
            margin: 0;
        }

        .date-text {
            text-align: right;
            font-weight: bold;
            margin-bottom: 20px;
            font-size: 16px;
            font-family: 'Arial', sans-serif;
        }

        .to-details {
            margin-bottom: 30px;
        }

        .to-details p {
            margin: 5px 0;
        }

        .highlight-data {
            font-weight: bold;
            color: #000;
            border-bottom: 1px dashed #777;
            padding: 0 10px;
            display: inline-block;
            min-width: 250px;
        }

        .property-box {
            background: #f8f9fc;
            border-left: 4px solid #5472d4;
            padding: 15px 20px;
            margin: 30px 0;
            font-family: 'Arial', sans-serif;
        }

        .property-box h5 {
            margin: 0 0 10px;
            font-size: 16px;
            font-weight: bold;
            color: #333;
            text-transform: uppercase;
        }

        .property-box p {
            margin: 0;
            font-size: 15px;
        }

        .body-text p {
            text-align: justify;
            margin-bottom: 15px;
        }

        .signature-box {
            margin-top: 60px;
            font-family: 'Arial', sans-serif;
        }

        .signature-box p {
            margin: 0;
        }

        .sign-line {
            border-top: 1px solid #000;
            width: 250px;
            margin-top: 60px;
            padding-top: 5px;
            font-weight: bold;
        }

        
@media print {
    body * {
        display: none !important;
    }

    body::before {
        content: "Printing Disabled";
        display: block !important;
        text-align: center;
        font-size: 30px;
        margin-top: 200px;
    }
}

/* Text selection block */
body{
    user-select:none;
    -webkit-user-select:none;
}
</style>
   
</head>

<body>

    <!-- <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary fw-bold px-4 py-2 shadow"><i class="mdi mdi-printer"></i> Print Welcome Letter</button>
        <a href="../../Customer_Login.php" class="btn btn-secondary fw-bold px-4 py-2 shadow ms-2">Back to Dashboard</a>
    </div> -->
 <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include 'customerheadersidepanel.php'; ?>

                <div class="main-panel w-100 mx-3 my-3">
    <div class="letter-container">
        <div class="watermark">
            <img src="../../image/harihomes1-logo.png" alt="Watermark">
        </div>

        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <div class="iso">(An ISO 9001:2015 Certified Company)</div>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="content-wrap">
            <div class="date-text">
                Date: <span><?= $booking_date ?></span>
            </div>

            <div class="title-box">
                <h2>WELCOME LETTER</h2>
            </div>

            <div class="to-details">
                <p>To,</p>
                <p>Mr./Mrs./Ms.: <span class="highlight-data"><?= $customer_name ?></span></p>
                <p>Father’s / Husband’s Name: <span class="highlight-data"><?= $so_do_wo ?></span></p>
                <p>Address: <span class="highlight-data" style="min-width: 500px;"><?= $address ?></span></p>
            </div>

            <div class="property-box">
                <h5>Customer Identification & Property Details</h5>
                <p><b>Customer Identification Number / Pass Book Number:</b> <span class="text-primary fw-bold"><?= $passbook_no ?></span></p>
            </div>

            <div class="body-text">
                <p><b>Dear Sir / Madam,</b></p>

                <p>Warm greetings from <b>Amitabh Builders And Developers Pvt. Ltd.</b></p>

                <p>We are extremely pleased that you have chosen to place your trust in our company for your property/investment. We sincerely thank you for deciding to associate with us. Your trust marks the beginning of a long-term relationship built on transparency, confidence, and mutual cooperation.</p>

                <p>Our objective is to provide reliable, well-planned, and affordable real estate opportunities so that every individual and family can achieve the dream of owning land or a home. In all our operations, we prioritize the highest standards of transparency, legal compliance, and customer satisfaction.</p>

                <p>Your association with us is very important. Our team will always be ready to assist and support you in all property-related processes such as documentation, guidance, and other formalities.</p>

                <p>We firmly believe that every customer is an important part of our growing family. Your trust motivates us to continuously develop better projects and deliver excellent services.</p>

                <p>Once again, we warmly welcome you to the <b>Amitabh Builders And Developers Pvt. Ltd.</b> family and wish you a bright future, prosperity, and continued success.</p>
            </div>

            <div class="signature-box">
                <p>Sincerely,</p>
                <p class="fw-bold mt-2">For Amitabh Builders And Developers Pvt. Ltd.</p>

                <div class="sign-line">
                    <p>Authorized Signatory</p>
                    <p style="font-weight: normal; margin-top: 3px;">Name: <b>AMITABH KUMAR</b></p>
                    <p style="font-weight: normal;">Designation: <b>DIRECTOR</b></p>
                </div>
            </div>
        </div>
    </div>
</div>
            </div>
        </div>
 </div>
 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
    <script>
// Right click disable
document.addEventListener('contextmenu', e => e.preventDefault());

// Keyboard shortcuts block
document.addEventListener('keydown', function(e){

    // Ctrl+P
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
        e.preventDefault();
        alert('Printing Disabled');
    }

    // Ctrl+S
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
    }

    // Ctrl+U
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'u') {
        e.preventDefault();
    }

    // F12
    if (e.key === 'F12') {
        e.preventDefault();
    }

    // PrintScreen
    if (e.key === 'PrintScreen') {
        navigator.clipboard.writeText('');
        alert('Screenshot Disabled');
    }
});

// DevTools detect
setInterval(function () {
    if (window.outerWidth - window.innerWidth > 160 ||
        window.outerHeight - window.innerHeight > 160) {

        document.body.innerHTML = '';
    }
}, 1000);


// Mobile app switch/tab inactive par blur
document.addEventListener("visibilitychange", function () {

    if (document.hidden) {
        document.body.style.filter = "blur(20px)";
    } else {
        document.body.style.filter = "blur(0px)";
    }

});
</script>
</body>

</html>