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

// ==========================================
// 1. AUTO CREATE TABLE
// ==========================================
$tableQuery = "CREATE TABLE IF NOT EXISTS `cashback_offers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cashback_name` varchar(255) DEFAULT NULL,
  `offer_from` date DEFAULT NULL,
  `offer_to` date DEFAULT NULL,
  `amount_from` decimal(10,2) DEFAULT NULL,
  `amount_to` decimal(23,2) DEFAULT NULL,
  `cashback_percent` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
$pdo->exec($tableQuery);

// ==========================================
// 2. HANDLE ADD OFFER
// ==========================================
if (isset($_POST['add_offer'])) {
    $sql = "INSERT INTO cashback_offers (cashback_name, offer_from, offer_to, amount_from, amount_to, cashback_percent) VALUES (?,?,?,?,?,?)";
    $pdo->prepare($sql)->execute([
        $_POST['cashback_name'], $_POST['offer_from'], $_POST['offer_to'], 
        $_POST['amount_from'], $_POST['amount_to'], $_POST['cashback_percent']
    ]);
    echo "<script>alert('Cashback Offer Added Successfully!'); window.location.href='cashback_offer.php';</script>";
    exit;
}

// ==========================================
// 3. HANDLE DELETE OFFER
// ==========================================
if (isset($_GET['delete_id'])) {
    $pdo->prepare("DELETE FROM cashback_offers WHERE id=?")->execute([$_GET['delete_id']]);
    echo "<script>alert('Offer Deleted Successfully!'); window.location.href='cashback_offer.php';</script>";
    exit;
}

// ==========================================
// 4. FETCH ALL OFFERS (Active & Inactive)
// ==========================================
$all_offers = [];
try {
    // बिना Date Filter के सारे ऑफर्स ला रहे हैं (लेटेस्ट पहले)
    $stmt = $pdo->query("SELECT * FROM cashback_offers ORDER BY id DESC");
    $all_offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $db_error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Cashback Offers</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <style>
        .custom-card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-radius: 12px; padding: 25px; background: #fff; margin-bottom: 30px;}
        
        /* 🔥 COOL CASHBACK CARDS CSS 🔥 */
        .offer-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fc 100%);
            border: 2px dashed;
            border-radius: 15px;
            padding: 25px 20px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.04);
            height: 100%;
        }
        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.1);
        }
        .cashback-badge {
            position: absolute;
            top: 15px;
            right: -35px;
            color: white;
            padding: 5px 40px;
            transform: rotate(45deg);
            font-weight: bold;
            font-size: 13px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            text-transform: uppercase;
            text-align: center;
        }
        .offer-title {
            font-size: 18px;
            font-weight: 900;
            color: #2c3e50;
            margin-bottom: 15px;
            padding-right: 20px;
        }
        .percent-text {
            font-size: 35px;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 15px;
        }
        .offer-detail {
            font-size: 14px;
            color: #555;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            font-weight: 600;
        }
        .offer-detail i {
            font-size: 18px;
            margin-right: 8px;
            width: 20px;
            text-align: center;
        }
        .delete-btn {
            position: absolute;
            bottom: 15px;
            right: 15px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include 'customerheadersidepanel.php'; ?>

                <div class="main-panel w-100 mx-3 my-3">
                    <div class="content-wrapper">
                        
                        <div class="row mb-4 align-items-center">
                            <div class="col-md-6">
                                <h4 class="text-dark fw-bold m-0"><i class="mdi mdi-gift text-primary me-2"></i> All Cashback Offers</h4>
                            </div>
                            <!-- <div class="col-md-6 text-md-end mt-3 mt-md-0">
                                <button class="btn btn-primary fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addOfferModal">
                                    <i class="mdi mdi-plus-circle"></i> Add New Offer
                                </button>
                            </div> -->
                        </div>

                        <div class="row">
                            <?php if (isset($db_error)): ?>
                                <div class="col-12"><div class="alert alert-danger fw-bold">Database Error: <?= $db_error ?></div></div>
                            <?php endif; ?>

                            <?php if (count($all_offers) > 0): ?>
                                <?php 
                                foreach ($all_offers as $offer): 
                                    $current_date = date('Y-m-d');
                                    $start_date = $offer['offer_from'];
                                    $end_date = $offer['offer_to'];
                                    
                                    // 🔥 DYNAMIC STATUS LOGIC 🔥
                                    if ($current_date >= $start_date && $current_date <= $end_date) {
                                        $status = 'Active';
                                        $badge_bg = '#ff4757'; // Red
                                        $border_color = '#5472d4'; // Blue Border
                                        $text_color = '#198754'; // Green Text
                                        $opacity = '1';
                                    } elseif ($current_date < $start_date) {
                                        $status = 'Upcoming';
                                        $badge_bg = '#fd7e14'; // Orange
                                        $border_color = '#fd7e14';
                                        $text_color = '#fd7e14';
                                        $opacity = '1';
                                    } else {
                                        $status = 'Inactive';
                                        $badge_bg = '#6c757d'; // Gray
                                        $border_color = '#b0b5b9';
                                        $text_color = '#6c757d';
                                        $opacity = '0.6'; // Faded for expired
                                    }
                                ?>
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="offer-card" style="border-color: <?= $border_color ?>; opacity: <?= $opacity ?>;">
                                            <div class="cashback-badge" style="background: <?= $badge_bg ?>;"><?= $status ?></div>
                                            
                                            <div class="offer-title"><?= htmlspecialchars($offer['cashback_name']) ?></div>
                                            
                                            <div class="percent-text" style="color: <?= $text_color ?>;">
                                                <?= $offer['cashback_percent'] ?>% <span style="font-size:16px; color:#555;">Cashback</span>
                                            </div>
                                            
                                            <div class="offer-detail">
                                                <i class="mdi mdi-wallet-outline" style="color: <?= $border_color ?>;"></i> 
                                                Amount: ₹<?= number_format($offer['amount_from']) ?> to ₹<?= number_format($offer['amount_to']) ?>
                                            </div>
                                            
                                            <div class="offer-detail">
                                                <i class="mdi mdi-calendar-range" style="color: <?= $border_color ?>;"></i> 
                                                Valid: <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?>
                                            </div>

                                            <!-- <a href="?delete_id=<?= $offer['id'] ?>" class="btn btn-sm btn-danger delete-btn fw-bold shadow-sm" onclick="return confirm('Are you sure you want to delete this offer?')">
                                                <i class="mdi mdi-delete"></i>
                                            </a> -->
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center py-5">
                                    <i class="mdi mdi-ticket-percent-outline text-muted" style="font-size: 80px; opacity:0.5;"></i>
                                    <h4 class="text-muted mt-3 fw-bold">No Offers Found!</h4>
                                    <p class="text-muted">Currently, there are no cashback offers in the system.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                    <?php include "adminfooter.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addOfferModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="mdi mdi-plus-circle"></i> Create Cashback Offer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Cashback Name / Title</label>
                            <input type="text" name="cashback_name" class="form-control" placeholder="e.g. Diwali Dhamaka Offer" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Offer From</label>
                                <input type="date" name="offer_from" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-danger">Offer To (Expiry)</label>
                                <input type="date" name="offer_to" class="form-control" required>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Amount From (₹)</label>
                                <input type="number" name="amount_from" class="form-control" placeholder="e.g. 50000" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Amount To (₹)</label>
                                <input type="number" name="amount_to" class="form-control" placeholder="e.g. 100000" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold text-success">Cashback Percentage (%)</label>
                            <input type="number" name="cashback_percent" class="form-control border-success" placeholder="e.g. 5" required>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_offer" class="btn btn-primary fw-bold px-4">Save Offer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
</body>
</html>