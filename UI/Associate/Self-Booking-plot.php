<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// Check if user is logged in
if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT * FROM tbl_hire WHERE sponsor_id=? AND  sponsor_pass=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$logged_in_member_id = $_SESSION['sponsor_id'];

/* =========================================================================
   🔥 CORE LOGIC: FETCHING PLOTS LINKED TO LOGGED-IN MEMBER'S COMMISSION
========================================================================= */

// STEP 1: Get Passbook Numbers (pb_no) from tbl_comission_amount JSON where member_id matches
$stmt = $pdo->query("SELECT json_data FROM tbl_comission_amount");
$matched_pb_nos = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data = json_decode($row['json_data'], true);
    if (is_array($data)) {
        foreach ($data as $item) {
            if (isset($item['member_id']) && trim($item['member_id']) === $logged_in_member_id) {
                if (!empty($item['pb_no'])) {
                    $matched_pb_nos[] = trim($item['pb_no']);
                }
            }
        }
    }
}
// 🔥 FIX: Added array_values() to reset array keys to 0,1,2... to prevent PDO Exception
$matched_pb_nos = array_values(array_unique($matched_pb_nos)); 

// STEP 2: Get transaction_ids from receipt_vouchers using the matched pb_nos
$matched_transaction_ids = [];
if (!empty($matched_pb_nos)) {
    $in_qs = str_repeat('?,', count($matched_pb_nos) - 1) . '?';
    $stmt = $pdo->prepare("SELECT transaction_id FROM receipt_vouchers WHERE passbook_no IN ($in_qs) AND transaction_id IS NOT NULL AND transaction_id != ''");
    $stmt->execute($matched_pb_nos);
    
    // 🔥 FIX: Added array_values() to reset array keys to 0,1,2... to prevent PDO Exception
    $matched_transaction_ids = array_values(array_unique($stmt->fetchAll(PDO::FETCH_COLUMN)));
}

// STEP 3 & 4: Get Plot details & Phase Name using matched transaction_ids
$plot_details = [];
if (!empty($matched_transaction_ids)) {
    $in_qs = str_repeat('?,', count($matched_transaction_ids) - 1) . '?';
    // JOIN tbl_plots with tbl_phase to get phase_name
    $sql = "SELECT p.unit_number, p.status, ph.phase_name 
            FROM tbl_plots p 
            LEFT JOIN tbl_phase ph ON p.phase_id = ph.id 
            WHERE p.transaction_id IN ($in_qs) And p.status IN ('booked', 'sold')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($matched_transaction_ids);
    $plot_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Self Bookings</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    
    <style>
        .card-custom { 
            background: #fff; 
            border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
            border: 1px solid #efefef; 
            padding: 30px;
        }
        
        /* 🔥 PLOT BOX DESIGN 🔥 */
        .plot-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
        }
        .plot-box {
            width: 140px;
            height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: 2px solid rgba(0,0,0,0.05);
        }
        .plot-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        
        /* STATUS COLORS */
        .plot-booked { 
            background: linear-gradient(135deg, #f1c40f, #f39c12); 
            color: #fff; 
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        .plot-sold { 
            background: linear-gradient(135deg, #e74c3c, #c0392b); 
            color: #fff; 
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        .plot-other { 
            background: linear-gradient(135deg, #ecf0f1, #bdc3c7); 
            color: #333; 
        }

        .unit-num { font-size: 24px; font-weight: 900; line-height: 1.2; }
        .phase-name { font-size: 13px; font-weight: 600; opacity: 0.9; margin-top: 5px; }
        .status-badge { 
            font-size: 10px; 
            text-transform: uppercase; 
            background: rgba(255,255,255,0.2); 
            padding: 2px 8px; 
            border-radius: 20px; 
            margin-top: 8px; 
            letter-spacing: 1px;
        }

        
        /* 🔥 SEARCH BOX STYLING 🔥 */
        .search-wrapper {
            position: relative;
            width: 300px;
        }

        .search-wrapper i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #4b49ac;
            font-size: 18px;
        }

        .search-input {
            padding: 10px 15px 10px 40px !important;
            border-radius: 50px !important;
            border: 2px solid #e1e5ee !important;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: #4b49ac !important;
            box-shadow: 0 0 10px rgba(75, 73, 172, 0.1) !important;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                
                <?php include "associate-headersidepanel.php"; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="col-md-12">
                            <div class="card-custom">
                                
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                                    <div>
                                        <h3 class="text-primary fw-bold mb-1">My Self Bookings</h3>
                                        <p class="text-muted small mb-0">Plots associated with your commission earnings</p>
                                    </div>
                                    <div class="d-flex justify-content-between"  style="width: 125px;">
                                        <div class="d-flex align-items-center">
                                            <div style="width:15px;height:15px;background:#f1c40f;border-radius:3px;margin-right:px;"></div> <small class="fw-bold">Booked</small>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <div style="width:15px;height:15px;background:#e74c3c;border-radius:3px;margin-right:5px;"></div> <small class="fw-bold">Sold</small>
                                        </div>
                                    </div>

                                    <div class="search-wrapper shadow-sm">
                                        <i class="mdi mdi-magnify"></i>
                                        <input type="text" id="plotSearch" class="form-control search-input" placeholder="Search Unit, Phase, Name...">
                                    </div>
                                </div>

                                  <div class="plot-container" id="plotContainer">
                                    <?php if (!empty($plot_details)): ?>
                                        <?php foreach ($plot_details as $plot): 
                                            $status = strtolower(trim($plot['status']));
                                            $bg_class = ($status === 'booked') ? 'plot-booked' : 'plot-sold';
                                        ?>
                                            <div class="plot-box <?= $bg_class ?>">
                                                <div class="unit-num"><?= htmlspecialchars($plot['unit_number'])??"" ?></div>
                                                <div class="phase-name"><?= htmlspecialchars($plot['phase_name'])??"" ?></div>
                                                <div class="status-badge"><?= htmlspecialchars($status)??"" ?></div>
                                               
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center w-100 py-5">
                                            <h4 class="text-muted">No Team Bookings Found</h4>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div id="noResults" class="text-center py-5" style="display: none;">
                                    <i class="mdi mdi-emoticon-confused-outline text-muted fs-1"></i>
                                    <h5 class="text-muted mt-2">No matching plots found!</h5>
                                </div>
                        </div>

                    </div>
                    <?php include "associate-footer.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

     <script>
        $(document).ready(function() {
            // 🔥 LIVE SEARCH LOGIC 🔥
            $("#plotSearch").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                var visibleCount = 0;


                // Loop through each plot box
                $("#plotContainer .plot-box").each(function() {
                    // Check if search value matches text inside the box
                    if ($(this).text().toLowerCase().indexOf(value) > -1) {
                        $(this).fadeIn(200); // Show with smooth effect
                        visibleCount++;
                    } else {
                        $(this).fadeOut(100); // Hide
                    }
                });

                // Show 'No Results' message if nothing matches
                if(visibleCount === 0 && value !== "") {
                    $("#noResults").show();
                } else {
                    $("#noResults").hide();
                }
            });
        });
    </script>
</body>
</html>