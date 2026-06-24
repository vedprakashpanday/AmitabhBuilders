<?php
session_start();
include "connectdb.php";

// 1. Check if user is logged in
if (!isset($_SESSION['sponsor_id'])) {
    header("Location: ../../employee.php");
    exit;
}

// =======================================================
// 1. CURRENT USER ID FETCH KARNA
// =======================================================
$current_user_id = $_SESSION['sponsor_id'];

// =======================================================
// 2. FETCH ALL QR CODES & CHECK PERMISSIONS
// =======================================================
// LIMIT 1 hata diya, ab table ke saare records aayenge
$stmt = $pdo->query("SELECT * FROM manage_qr_codes ORDER BY id DESC");
$qr_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$visible_qrs = []; // Jinko user dekh sakta hai wo isme jayenge

if ($qr_records) {
    foreach ($qr_records as $qr_data) {
        if ($qr_data['allow_all'] == 1) {
            $visible_qrs[] = $qr_data; // Sabko allowed hai
        } else {
            // Agar restricted hai, to check karo ki current user blocked list me hai ya nahi
            $restricted_array = explode(',', $qr_data['restricted_ids']);

            // Agar list me nahi hai, tabhi show karo
            if (!in_array($current_user_id, $restricted_array)) {
                $visible_qrs[] = $qr_data;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View QR Codes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="assets/css/themify-icons.css">

    <style>
        body {
            background-color: #f4f6f9;
        }

        .qr-wrapper {
            padding: 40px 15px;
            min-height: 80vh;
        }

        /* Naye Card Design ki CSS */
        .qr-card {
            border-radius: 15px;
            box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.1);
            border: none;
            overflow: hidden;
            transition: transform 0.3s ease;
            background: #fff;
        }

        .qr-card:hover {
            transform: translateY(-5px);
        }

        .qr-header {
            background-color: #0d6efd;
            color: white;
            font-weight: bold;
            font-size: 1.25rem;
            padding: 15px;
            text-align: center;
            text-transform: uppercase;
        }

        .bank-section-img {
            width: 100%;
            height: auto;
            border-bottom: 2px dashed #eee;
            /* Image ke niche ek light line */
        }

        .qr-image {
            max-width: 220px;
            width: 100%;
            height: auto;
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 8px;
            margin-top: 15px;
            background: #fff;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "employeesidepanelheader.php"; ?>
                </div>

                <div class="main-panel">
                    <div class="container qr-wrapper">

                        <?php if (count($visible_qrs) > 0): ?>
                            <h3 class="mb-4 text-center text-dark fw-bold">Available Payment Options</h3>

                            <div class="row justify-content-center">
                                <?php foreach ($visible_qrs as $qr): ?>
                                    <div class="col-12 col-md-6 col-lg-4 mb-4">
                                        <div class="card qr-card h-100">

                                            <div class="qr-header">
                                                <?= htmlspecialchars($qr['bank_name'] ?? 'BANK QR') ?>
                                            </div>

                                            <?php if (!empty($qr['bank_section_image'])): ?>
                                                <img src="/UI/admin/<?= htmlspecialchars($qr['bank_section_image']) ?>" class="bank-section-img" alt="Bank Details">
                                            <?php endif; ?>

                                            <div class="card-body text-center d-flex flex-column align-items-center">
                                                <p class="text-muted mb-1 fw-bold">Scan to Proceed</p>
                                                <?php if (!empty($qr['qr_image'])): ?>
                                                    <img src="/UI/admin/<?= htmlspecialchars($qr['qr_image']) ?>" class="qr-image" alt="QR Code">
                                                <?php else: ?>
                                                    <span class="text-danger">QR Code not uploaded</span>
                                                <?php endif; ?>
                                            </div>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <?php elseif (count($qr_records) > 0): ?>
                            <div class="alert alert-danger text-center p-5 shadow-sm rounded mx-auto" style="max-width: 600px;">
                                <h1 class="display-3">🚫</h1>
                                <h2>Access Denied</h2>
                                <p class="lead">You do not have permission to view the payment details.</p>
                            </div>

                        <?php else: ?>
                            <div class="alert alert-warning text-center p-5 shadow-sm rounded mx-auto" style="max-width: 600px;">
                                <h2>No Information Available</h2>
                                <p>Admin has not uploaded any payment details or QR codes yet.</p>
                            </div>

                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
</body>

</html>