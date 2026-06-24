<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// लॉगिन चेक
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

// ==========================================
// 🔥 AJAX 1: FETCH TRANSACTIONS BASED ON CUSTOMER
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_txns') {
    ob_start();
    header('Content-Type: application/json');
    $cust_id = trim($_POST['cust_id']);
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.transaction_id, rv.passbook_no
            FROM tbl_sales s
            LEFT JOIN receipt_vouchers rv ON s.transaction_id COLLATE utf8mb4_general_ci = rv.transaction_id COLLATE utf8mb4_general_ci AND rv.recp_status = 'active'
            WHERE s.customer_name = ?
            ORDER BY s.id DESC
        ");
        $stmt->execute([$cust_id]);
        $txns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $output = ob_get_clean();
        echo json_encode(['status' => 'success', 'data' => $txns]);
    } catch (Exception $e) {
        $output = ob_get_clean();
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 🔥 AJAX 2: FETCH FULL AUTO-FILL DATA BASED ON TXN ID
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_autofill') {
    ob_start();
    header('Content-Type: application/json');
    $txn_id = trim($_POST['txn_id']);
    try {
        // 1. Customer & Basic Sales Data
        $stmt1 = $pdo->prepare("
            SELECT s.net_amount, s.booking_date, c.customer_name, c.so_do_wo, c.dob, c.address, c.pincode
            FROM tbl_sales s
            JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
            WHERE s.transaction_id = ? LIMIT 1
        ");
        $stmt1->execute([$txn_id]);
        $base = $stmt1->fetch(PDO::FETCH_ASSOC);
        if (!$base) $base = [];

        // Age Calculation from DOB 
        $age = '';
        if (!empty($base['dob']) && $base['dob'] != '0000-00-00' && $base['dob'] != '1970-01-01') {
            try {
                $dob = new DateTime($base['dob']);
                $now = new DateTime();
                $age = $now->diff($dob)->y;
            } catch (Exception $e) {
                $age = '';
            }
        }

        // 2. Receipt Vouchers Data
        $stmt_sum = $pdo->prepare("SELECT SUM(actual_paid) FROM receipt_vouchers WHERE transaction_id = ? AND recp_status = 'active'");
        $stmt_sum->execute([$txn_id]);
        $total_paid = (float)($stmt_sum->fetchColumn() ?: 0);

        $stmt_latest = $pdo->prepare("SELECT passbook_no, payment_mode, cheque_no, utr_no, voucher_date FROM receipt_vouchers WHERE transaction_id = ? AND recp_status = 'active' ORDER BY id DESC LIMIT 1");
        $stmt_latest->execute([$txn_id]);
        $latest_rv = $stmt_latest->fetch(PDO::FETCH_ASSOC);
        if (!$latest_rv) $latest_rv = [];

        // 3. Payment Plans Data
        $stmt3 = $pdo->prepare("SELECT plan_type, duration FROM tbl_payment_plans WHERE transaction_id = ? LIMIT 1");
        $stmt3->execute([$txn_id]);
        $plan = $stmt3->fetch(PDO::FETCH_ASSOC);
        if (!$plan) $plan = [];

        // Balance Time Calculation
        $balance_months = '';
        if (!empty($plan['duration']) && !empty($base['booking_date']) && $base['booking_date'] != '0000-00-00') {
            preg_match('/\d+/', $plan['duration'], $matches);
            $total_duration = isset($matches[0]) ? (int)$matches[0] : 0;

            try {
                $bookingDate = new DateTime($base['booking_date']);
                $currentDate = new DateTime();
                $months_passed = ($currentDate->diff($bookingDate)->y * 12) + $currentDate->diff($bookingDate)->m;
                $balance_months = max(0, $total_duration - $months_passed);
            } catch (Exception $ex) {
                $balance_months = $total_duration;
            }
        }

        // 4. Plot Details & Boundaries
        $stmt4 = $pdo->prepare("
            SELECT p.unit_number, p.actual_sqft, p.plot_data, ph.phase_name
            FROM tbl_plots p
            LEFT JOIN tbl_phase ph ON p.phase_id = ph.id
            WHERE p.transaction_id = ?
        ");
        $stmt4->execute([$txn_id]);
        $plots = $stmt4->fetchAll(PDO::FETCH_ASSOC);

        $plot_nos = [];
        $phases = [];
        $total_area = 0;
        $dims = [];
        $b_north = '';
        $b_south = '';
        $b_east = '';
        $b_west = '';

        $all_parsed_dims = []; // To store parsed numbers for math calculation

        foreach ($plots as $idx => $p) {
            $plot_nos[] = $p['unit_number'];
            if (!empty($p['phase_name'])) $phases[] = $p['phase_name'];
            $total_area += (float)($p['actual_sqft'] ?? 0);

            // Safely decode JSON
            $pdata = !empty($p['plot_data']) ? json_decode($p['plot_data'], true) : [];
            if (is_array($pdata)) {

                $dim_val = $pdata['dimension'] ?? ($pdata['dimensions'] ?? '');

                // String collection (Fallback mechanism)
                if (is_array($dim_val)) {
                    $dims[] = implode(' x ', array_filter($dim_val));
                } elseif (!empty($dim_val)) {
                    $dims[] = $dim_val;
                }

                // 🌟 SMART ALGORITHM: Parse numbers from dimension string
                $parsed_arr = [];
                if (is_array($dim_val)) {
                    $parsed_arr = array_values(array_filter($dim_val, 'is_numeric'));
                } elseif (is_string($dim_val) && !empty($dim_val)) {
                    // Replace X, *, etc. with standard small 'x'
                    $dim_str = str_ireplace(['x', '*', '×'], 'x', $dim_val);
                    $parts = explode('x', $dim_str);
                    if (count($parts) >= 2) {
                        $parsed_arr = [trim($parts[0]), trim($parts[1])];
                    }
                }

                // Store [Length, Width] for math analysis
                if (count($parsed_arr) >= 2) {
                    $all_parsed_dims[] = [(float)$parsed_arr[0], (float)$parsed_arr[1]];
                }

                if (isset($pdata['boundaries']) && $idx == 0) {
                    $b_north = $pdata['boundaries']['north'] ?? '';
                    $b_south = $pdata['boundaries']['south'] ?? '';
                    $b_east = $pdata['boundaries']['east'] ?? '';
                    $b_west = $pdata['boundaries']['west'] ?? '';
                }
            }
        }

        // 🌟 SMART ALGORITHM: Calculate final dimension based on Total Land Area
        $final_dimension_str = '';
        if (!empty($all_parsed_dims) && $total_area > 0) {
            $fixed_side = 0;
            $fixed_side_index = 1; // Default assume 2nd parameter (Depth) is fixed

            if (count($all_parsed_dims) > 1) {
                $d1 = $all_parsed_dims[0];
                $d2 = $all_parsed_dims[1];

                // Check if both dimensions are exactly identical (e.g., 21.11x45 & 21.11x45)
                if (abs($d1[0] - $d2[0]) < 0.1 && abs($d1[1] - $d2[1]) < 0.1) {
                    $fixed_side_index = 1; // Real estate defaults depth as fixed
                    $fixed_side = $d1[1];
                } else {
                    // Check which side is matching/fixed between two different plots
                    if (abs($d1[0] - $d2[0]) < 0.1 || abs($d1[0] - $d2[1]) < 0.1) {
                        $fixed_side_index = 0;
                        $fixed_side = $d1[0];
                    } elseif (abs($d1[1] - $d2[0]) < 0.1 || abs($d1[1] - $d2[1]) < 0.1) {
                        $fixed_side_index = 1;
                        $fixed_side = $d1[1];
                    }
                }
            }

            // Fallback for single plot
            if ($fixed_side == 0 && isset($all_parsed_dims[0][1])) {
                $fixed_side_index = 1;
                $fixed_side = $all_parsed_dims[0][1]; // Assume Depth is fixed
            }

            // FINAL MATH CALCULATION
            if ($fixed_side > 0) {
                // Frontage = Total Area / Fixed Depth
                $calc_var = $total_area / $fixed_side;

                // Format decimal to max 2 places (Removes trailing zeros automatically)
                $calc_var = (float) number_format($calc_var, 2, '.', '');
                $fixed_side = (float) number_format($fixed_side, 2, '.', '');

                // Construct string in same format (Front x Depth)
                if ($fixed_side_index == 0) {
                    $final_dimension_str = $fixed_side . " x " . $calc_var;
                } else {
                    $final_dimension_str = $calc_var . " x " . $fixed_side;
                }
            } else {
                $final_dimension_str = implode(' + ', array_filter($dims));
            }
        } else {
            $final_dimension_str = implode(' + ', array_filter($dims));
        }

        // HTML date inputs MUST have YYYY-MM-DD format exactly.
        $safe_payment_date = (!empty($latest_rv['voucher_date']) && $latest_rv['voucher_date'] != '0000-00-00') ? date('Y-m-d', strtotime($latest_rv['voucher_date'])) : '';
        $safe_booking_date = (!empty($base['booking_date']) && $base['booking_date'] != '0000-00-00') ? date('Y-m-d', strtotime($base['booking_date'])) : '';

        $response_data = [
            'status' => 'success',
            'vendee_name' => $base['customer_name'] ?? '',
            'vendee_relation' => $base['so_do_wo'] ?? '',
            'vendee_age' => $age,
            'vendee_address' => $base['address'] ?? '',
            'vendee_pin' => $base['pincode'] ?? '',
            'project_phase' => implode(', ', array_unique($phases)),
            'plot_no' => implode(', ', $plot_nos),
            'land_area' => $total_area,
            'dimension' => $final_dimension_str, // 🔥 FIXED DIMENSION ASSIGNED HERE
            'bound_north' => $b_north,
            'bound_south' => $b_south,
            'bound_east' => $b_east,
            'bound_west' => $b_west,
            'total_amount' => $base['net_amount'] ?? 0,
            'paid_amount' => $total_paid,
            'passbook_no' => $latest_rv['passbook_no'] ?? '',
            'payment_method' => $latest_rv['payment_mode'] ?? '',
            'transaction_no' => !empty($latest_rv['utr_no']) ? $latest_rv['utr_no'] : ($latest_rv['cheque_no'] ?? ''),
            'payment_date' => $safe_payment_date,
            'booking_date' => $safe_booking_date,
            'emi_outright' => $plan['plan_type'] ?? '',
            'balance_months' => $balance_months
        ];

        $output = ob_get_clean();
        echo json_encode($response_data);
    } catch (Exception $e) {
        $output = ob_get_clean();
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 1. AUTO CREATE TABLE FOR AGREEMENT
// ==========================================
$tableQuery = "CREATE TABLE IF NOT EXISTS `tbl_customer_agreement` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agreement_date` date DEFAULT NULL,
  `vendee_name` varchar(150) DEFAULT NULL,
  `vendee_relation` varchar(150) DEFAULT NULL,
  `vendee_age` int(11) DEFAULT NULL,
  `vendee_address` text DEFAULT NULL,
  `vendee_pin` varchar(20) DEFAULT NULL,
  
  `project_phase` varchar(100) DEFAULT NULL,
  `plot_no` varchar(50) DEFAULT NULL,
  `khata_no` varchar(50) DEFAULT NULL,
  `khesra_no` varchar(50) DEFAULT NULL,
  `carpet_area` varchar(50) DEFAULT NULL,
  `built_up_area` varchar(50) DEFAULT NULL,
  `land_area` varchar(50) DEFAULT NULL,
  `dimension` varchar(50) DEFAULT NULL,
  `facing` varchar(50) DEFAULT NULL,
  
  `mauja` varchar(100) DEFAULT NULL,
  `revenue_ps` varchar(100) DEFAULT NULL,
  `anchal` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `property_pin` varchar(20) DEFAULT NULL,
  
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount_words` varchar(255) DEFAULT NULL,
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `paid_amount_words` varchar(255) DEFAULT NULL,
  
  `passbook_no` varchar(50) DEFAULT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `transaction_no` varchar(100) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `balance_months` int(11) DEFAULT NULL,
  `booking_date` date DEFAULT NULL,
  `emi_outright` varchar(100) DEFAULT NULL,
  
  `bound_north` varchar(100) DEFAULT NULL,
  `bound_south` varchar(100) DEFAULT NULL,
  `bound_east` varchar(100) DEFAULT NULL,
  `bound_west` varchar(100) DEFAULT NULL,
  
  `signed_document` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
$pdo->exec($tableQuery);

// ==========================================
// 2. HANDLE DELETE
// ==========================================
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    $stmt = $pdo->prepare("SELECT signed_document FROM tbl_customer_agreement WHERE id=?");
    $stmt->execute([$del_id]);
    $doc = $stmt->fetchColumn();
    if ($doc && file_exists('../../uploads/agreements/' . $doc)) {
        unlink('../../uploads/agreements/' . $doc);
    }
    $pdo->prepare("DELETE FROM tbl_customer_agreement WHERE id=?")->execute([$del_id]);
    echo "<script>alert('Agreement Deleted Successfully!'); window.location.href='customer_agreement.php';</script>";
    exit;
}

// ==========================================
// 3. HANDLE DOCUMENT UPLOAD (PDF up to 5MB)
// ==========================================
if (isset($_POST['upload_doc'])) {
    $upload_id = $_POST['upload_id'];
    $file = $_FILES['signed_pdf'];

    if ($file['error'] == 0) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $size = $file['size'];

        if ($ext !== 'pdf') {
            echo "<script>alert('Error: Only PDF files are allowed!');</script>";
        } elseif ($size > 5 * 1024 * 1024) {
            echo "<script>alert('Error: File size must be less than 5MB!');</script>";
        } else {
            $upload_dir = '../../uploads/agreements/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $new_name = 'Agreement_' . $upload_id . '_' . time() . '.pdf';
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_name)) {
                $stmt = $pdo->prepare("SELECT signed_document FROM tbl_customer_agreement WHERE id=?");
                $stmt->execute([$upload_id]);
                $old = $stmt->fetchColumn();
                if ($old && file_exists($upload_dir . $old)) {
                    unlink($upload_dir . $old);
                }
                $pdo->prepare("UPDATE tbl_customer_agreement SET signed_document=? WHERE id=?")->execute([$new_name, $upload_id]);
                echo "<script>alert('Signed Document Uploaded Successfully!'); window.location.href='customer_agreement.php';</script>";
                exit;
            }
        }
    }
}

// ==========================================
// 4. HANDLE FORM SAVE / UPDATE
// ==========================================
if (isset($_POST['save_agreement']) || isset($_POST['update_agreement'])) {
    $id = $_POST['id'] ?? '';
    $data = [
        $_POST['agreement_date'],
        $_POST['vendee_name'],
        $_POST['vendee_relation'],
        $_POST['vendee_age'],
        $_POST['vendee_address'],
        $_POST['vendee_pin'],
        $_POST['project_phase'],
        $_POST['plot_no'],
        $_POST['khata_no'],
        $_POST['khesra_no'],
        $_POST['carpet_area'],
        $_POST['built_up_area'],
        $_POST['land_area'],
        $_POST['dimension'],
        $_POST['facing'],
        $_POST['mauja'],
        $_POST['revenue_ps'],
        $_POST['anchal'],
        $_POST['district'],
        $_POST['state'],
        $_POST['property_pin'],
        $_POST['total_amount'],
        $_POST['total_amount_words'],
        $_POST['paid_amount'],
        $_POST['paid_amount_words'],
        $_POST['passbook_no'],
        $_POST['payment_method'],
        $_POST['transaction_no'],
        $_POST['payment_date'],
        $_POST['balance_months'],
        $_POST['booking_date'],
        $_POST['emi_outright'],
        $_POST['bound_north'],
        $_POST['bound_south'],
        $_POST['bound_east'],
        $_POST['bound_west']
    ];

    if (empty($id)) {
        $sql = "INSERT INTO tbl_customer_agreement (
            agreement_date, vendee_name, vendee_relation, vendee_age, vendee_address, vendee_pin,
            project_phase, plot_no, khata_no, khesra_no, carpet_area, built_up_area, land_area, dimension, facing,
            mauja, revenue_ps, anchal, district, state, property_pin,
            total_amount, total_amount_words, paid_amount, paid_amount_words, passbook_no, payment_method,
            transaction_no, payment_date, balance_months, booking_date, emi_outright,
            bound_north, bound_south, bound_east, bound_west
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $pdo->prepare($sql)->execute($data);
        $msg = "Saved";
    } else {
        $sql = "UPDATE tbl_customer_agreement SET 
            agreement_date=?, vendee_name=?, vendee_relation=?, vendee_age=?, vendee_address=?, vendee_pin=?,
            project_phase=?, plot_no=?, khata_no=?, khesra_no=?, carpet_area=?, built_up_area=?, land_area=?, dimension=?, facing=?,
            mauja=?, revenue_ps=?, anchal=?, district=?, state=?, property_pin=?,
            total_amount=?, total_amount_words=?, paid_amount=?, paid_amount_words=?, passbook_no=?, payment_method=?,
            transaction_no=?, payment_date=?, balance_months=?, booking_date=?, emi_outright=?,
            bound_north=?, bound_south=?, bound_east=?, bound_west=? 
            WHERE id=?";
        $data[] = $id;
        $pdo->prepare($sql)->execute($data);
        $msg = "Updated";
    }
    echo "<script>alert('Agreement $msg Successfully!'); window.location.href='customer_agreement.php';</script>";
    exit;
}

// Fetch for Edit
$editData = [];
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_customer_agreement WHERE id=?");
    $stmt->execute([$_GET['edit_id']]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ==========================================
// 5. Fetch Master Customer List for Datalist
// ==========================================
$custList = [];
$db_error_msg = "";
try {
    $stmt = $pdo->query("
        SELECT DISTINCT s.customer_name as cust_id, c.customer_name as name 
        FROM tbl_sales s 
        JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
    ");
    if ($stmt) {
        $custList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $db_error_msg = $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Customer Agreement</title>
       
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

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <style>
        .section-title {
            background: #5472d4;
            color: white;
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 20px;
            margin-top: 10px;
        }

        .form-label {
            font-weight: bold;
            font-size: 12px;
            color: #444;
        }

        .custom-card {
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            padding: 25px;
            background: #fff;
            margin-bottom: 30px;
        }
    </style>
</head>

<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <?php include 'adminheadersidepanel.php'; ?>
                <div class="main-panel w-100">
                    <div class="content-wrapper">
                        <div class="row">
                            <div class="col-12">
                                <h4 class="text-dark fw-bold mb-4"><i class="mdi mdi-file-document-edit text-primary me-2"></i> Customer Agreement Entry</h4>
                            </div>
                        </div>
                        <div class="custom-card">
                            <?php if (!empty($db_error_msg)): ?>
                                <div class="alert alert-danger fw-bold"><i class="mdi mdi-alert"></i> Datalist Error: <?= htmlspecialchars($db_error_msg) ?></div>
                            <?php endif; ?>
                            <form method="POST">
                                <input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">
                                <div class="row mb-3 align-items-end border-bottom pb-4">
                                    <div class="col-md-3">
                                        <label class="form-label text-danger">Agreement Date</label>
                                        <input type="date" name="agreement_date" class="form-control fw-bold border-danger" value="<?= $editData['agreement_date'] ?? date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label text-primary">🔍 Search Customer (Auto-Fill)</label>
                                        <input type="text" id="search_cust" class="form-control border-primary bg-primary-subtle fw-bold" list="customerDataList" placeholder="Type Name or ID...">
                                        <datalist id="customerDataList">
                                            <?php foreach ($custList as $c): ?>
                                                <option value="<?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['cust_id']) ?>)"></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-success">📜 Select Passbook / Txn ID</label>
                                        <input type="text" id="search_txn" class="form-control border-success bg-success-subtle fw-bold" list="txnDataList" placeholder="Select Customer First..." disabled>
                                        <datalist id="txnDataList"></datalist>
                                    </div>
                                </div>

                                <div class="section-title"><i class="mdi mdi-account"></i> 1. Vendee (Purchaser) Details</div>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label">Full Name</label><input type="text" id="vendee_name" name="vendee_name" class="form-control" value="<?= $editData['vendee_name'] ?? '' ?>" required></div>
                                    <div class="col-md-4"><label class="form-label">S/W/D-O (Relation Name)</label><input type="text" id="vendee_relation" name="vendee_relation" class="form-control" value="<?= $editData['vendee_relation'] ?? '' ?>" required></div>
                                    <div class="col-md-2"><label class="form-label">Age</label><input type="number" id="vendee_age" name="vendee_age" class="form-control" value="<?= $editData['vendee_age'] ?? '' ?>" required></div>
                                    <div class="col-md-10"><label class="form-label">Full Address</label><input type="text" id="vendee_address" name="vendee_address" class="form-control" value="<?= $editData['vendee_address'] ?? '' ?>" required></div>
                                    <div class="col-md-2"><label class="form-label">Pin Code</label><input type="text" id="vendee_pin" name="vendee_pin" class="form-control" value="<?= $editData['vendee_pin'] ?? '' ?>" required></div>
                                </div>

                                <div class="section-title"><i class="mdi mdi-home-map-marker"></i> 2. Property & Plot Details</div>
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="form-label">Project Phase</label><input type="text" id="project_phase" name="project_phase" class="form-control" value="<?= $editData['project_phase'] ?? '' ?>" placeholder="e.g. PHASE-1"></div>
                                    <div class="col-md-3"><label class="form-label">Plot No</label><input type="text" id="plot_no" name="plot_no" class="form-control" value="<?= $editData['plot_no'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">Khata No</label><input type="text" name="khata_no" class="form-control" value="<?= $editData['khata_no'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">Khesra No</label><input type="text" name="khesra_no" class="form-control" value="<?= $editData['khesra_no'] ?? '' ?>"></div>

                                    <div class="col-md-3"><label class="form-label">Carpet Area (Sq.ft)</label><input type="text" name="carpet_area" class="form-control" value="<?= $editData['carpet_area'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">Built Up Area (Sq.ft)</label><input type="text" name="built_up_area" class="form-control" value="<?= $editData['built_up_area'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Land Area</label><input type="text" id="land_area" name="land_area" class="form-control" value="<?= $editData['land_area'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Dimension (LxW)</label><input type="text" id="dimension" name="dimension" class="form-control" value="<?= $editData['dimension'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Premium Facing</label><input type="text" name="facing" class="form-control" value="<?= $editData['facing'] ?? '' ?>"></div>

                                    <div class="col-md-2"><label class="form-label">Mauja</label><input type="text" name="mauja" class="form-control" value="<?= $editData['mauja'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">Revenue P.S</label><input type="text" name="revenue_ps" class="form-control" value="<?= $editData['revenue_ps'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Anchal</label><input type="text" name="anchal" class="form-control" value="<?= $editData['anchal'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">District</label><input type="text" name="district" class="form-control" value="<?= $editData['district'] ?? '' ?>"></div>
                                    <div class="col-md-1"><label class="form-label">State</label><input type="text" name="state" class="form-control" value="<?= $editData['state'] ?? 'Bihar' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Prop. Pin</label><input type="text" name="property_pin" class="form-control" value="<?= $editData['property_pin'] ?? '' ?>"></div>
                                </div>

                                <div class="section-title"><i class="mdi mdi-cash-multiple"></i> 3. Financial & Payment Details</div>
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="form-label text-primary">Total Consideration (₹)</label><input type="number" step="0.01" id="total_amount" name="total_amount" class="form-control border-primary" value="<?= $editData['total_amount'] ?? '' ?>"></div>
                                    <div class="col-md-9"><label class="form-label">Total Amount in Words</label><input type="text" id="total_amount_words" name="total_amount_words" class="form-control" value="<?= $editData['total_amount_words'] ?? '' ?>"></div>

                                    <div class="col-md-3"><label class="form-label text-success">Paid Amount (₹)</label><input type="number" step="0.01" id="paid_amount" name="paid_amount" class="form-control border-success" value="<?= $editData['paid_amount'] ?? '' ?>"></div>
                                    <div class="col-md-9"><label class="form-label">Paid Amount in Words</label><input type="text" id="paid_amount_words" name="paid_amount_words" class="form-control" value="<?= $editData['paid_amount_words'] ?? '' ?>"></div>

                                    <div class="col-md-2"><label class="form-label">Pass Book No</label><input type="text" id="passbook_no" name="passbook_no" class="form-control" value="<?= $editData['passbook_no'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">Payment Method</label><input type="text" id="payment_method" name="payment_method" class="form-control" value="<?= $editData['payment_method'] ?? '' ?>" placeholder="UPI/NEFT/CHEQUE"></div>
                                    <div class="col-md-3"><label class="form-label">Transaction/Cheque No</label><input type="text" id="transaction_no" name="transaction_no" class="form-control" value="<?= $editData['transaction_no'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Payment Date</label><input type="date" id="payment_date" name="payment_date" class="form-control" value="<?= $editData['payment_date'] ?? '' ?>"></div>

                                    <div class="col-md-2"><label class="form-label">Balance Time (Months)</label><input type="number" id="balance_months" name="balance_months" class="form-control" value="<?= $editData['balance_months'] ?? '' ?>"></div>
                                    <div class="col-md-2"><label class="form-label">Booking Date</label><input type="date" id="booking_date" name="booking_date" class="form-control" value="<?= $editData['booking_date'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">Plan Type</label><input type="text" id="emi_outright" name="emi_outright" class="form-control" value="<?= $editData['emi_outright'] ?? '' ?>" placeholder="OUTRIGHT / EMIs"></div>
                                </div>

                                <div class="section-title bg-dark"><i class="mdi mdi-compass-outline"></i> 4. Plot Boundaries</div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-3"><label class="form-label">NORTH</label><input type="text" id="bound_north" name="bound_north" class="form-control border-dark" value="<?= $editData['bound_north'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">SOUTH</label><input type="text" id="bound_south" name="bound_south" class="form-control border-dark" value="<?= $editData['bound_south'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">EAST</label><input type="text" id="bound_east" name="bound_east" class="form-control border-dark" value="<?= $editData['bound_east'] ?? '' ?>"></div>
                                    <div class="col-md-3"><label class="form-label">WEST</label><input type="text" id="bound_west" name="bound_west" class="form-control border-dark" value="<?= $editData['bound_west'] ?? '' ?>"></div>
                                </div>

                                <div class="text-center border-top pt-4">
                                    <button type="submit" name="<?= isset($editData['id']) ? 'update_agreement' : 'save_agreement' ?>" class="btn <?= isset($editData['id']) ? 'btn-warning' : 'btn-primary' ?> px-5 py-2 fw-bold fs-5 shadow">
                                        <?= isset($editData['id']) ? 'UPDATE AGREEMENT' : 'SAVE AGREEMENT' ?>
                                    </button>
                                    <?php if (isset($editData['id'])): ?>
                                        <a href="customer_agreement.php" class="btn btn-secondary px-4 py-2 fw-bold fs-5 shadow ms-2">Cancel Edit</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>

                        <div class="custom-card">
                            <h4 class="fw-bold mb-4">Generated Agreements</h4>
                            <div class="table-responsive">
                                <table id="agreementTable" class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Date</th>
                                            <th>Customer Name</th>
                                            <th>Plot Info</th>
                                            <th>Total Amt</th>
                                            <th>Paid Amt</th>
                                            <th>Document</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $agreements = $pdo->query("SELECT * FROM tbl_customer_agreement ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($agreements as $row):
                                        ?>
                                            <tr>
                                                <td class="fw-bold"><?= $row['id'] ?></td>
                                                <td><?= date('d-m-Y', strtotime($row['agreement_date'])) ?></td>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['vendee_name']) ?></td>
                                                <td><?= htmlspecialchars($row['plot_no']) ?> (<?= htmlspecialchars($row['project_phase']) ?>)</td>
                                                <td class="text-success fw-bold">₹<?= number_format($row['total_amount'], 2) ?></td>
                                                <td class="text-warning fw-bold text-dark">₹<?= number_format($row['paid_amount'], 2) ?></td>
                                                <td>
                                                    <?php if (!empty($row['signed_document'])): ?>
                                                        <a href="../../uploads/agreements/<?= $row['signed_document'] ?>" target="_blank" class="btn btn-success btn-sm w-100 fw-bold mb-1"><i class="mdi mdi-eye"></i> View Doc</a>
                                                    <?php endif; ?>
                                                    <button class="btn btn-dark btn-sm w-100 fw-bold" onclick="openUploadModal(<?= $row['id'] ?>)"><i class="mdi mdi-upload"></i> Upload</button>
                                                </td>
                                                <td>
                                                    <div class="d-flex gap-1 flex-wrap">
                                                        <a href="print_agreement.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-info btn-sm text-white fw-bold"><i class="mdi mdi-printer"></i> Print</a>
                                                        <a href="?edit_id=<?= $row['id'] ?>" class="btn btn-warning btn-sm fw-bold"><i class="mdi mdi-pencil"></i> Edit</a>
                                                        <a href="?delete_id=<?= $row['id'] ?>" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('Are you sure you want to delete this agreement?')"><i class="mdi mdi-delete"></i></a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php include "adminfooter.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="mdi mdi-file-pdf"></i> Upload Signed Agreement</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4 text-center">
                        <input type="hidden" name="upload_id" id="upload_id">
                        <i class="mdi mdi-cloud-upload text-primary" style="font-size: 60px;"></i>
                        <p class="text-muted mt-2 mb-4">Please upload the physical signed copy of the agreement. <br><b>Allowed Format: PDF | Max Size: 5MB</b></p>
                        <input type="file" name="signed_pdf" class="form-control border-primary p-2" accept=".pdf" required>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="upload_doc" class="btn btn-primary fw-bold px-4">Upload Document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            $('#agreementTable').DataTable({
                "order": [
                    [0, "desc"]
                ],
                "pageLength": 10
            });

            function numberToWords(num) {
                if (num == 0) return "Zero Rupees Only";
                var a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen '];
                var b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

                function inWords(n) {
                    if (n < 20) return a[n];
                    if (n < 100) return b[Math.floor(n / 10)] + " " + a[n % 10];
                    if (n < 1000) return a[Math.floor(n / 100)] + " Hundred " + (n % 100 != 0 ? inWords(n % 100) : "");
                    return "";
                }
                let str = "";
                if (num >= 10000000) {
                    str += inWords(Math.floor(num / 10000000)) + " Crore ";
                    num %= 10000000;
                }
                if (num >= 100000) {
                    str += inWords(Math.floor(num / 100000)) + " Lakh ";
                    num %= 100000;
                }
                if (num >= 1000) {
                    str += inWords(Math.floor(num / 1000)) + " Thousand ";
                    num %= 1000;
                }
                if (num > 0) {
                    str += inWords(num);
                }
                return str.trim() + " Rupees Only";
            }

            // Customer Search
            $('#search_cust').on('input', function() {
                let val = $(this).val();
                let match = val.match(/\((.*?)\)$/);
                if (match) {
                    let custId = match[1];
                    $.post('', {
                        action: 'fetch_txns',
                        cust_id: custId
                    }, function(res) {
                        try {
                            let json = (typeof res === 'object') ? res : JSON.parse(res);
                            if (json.status === 'success') {
                                let dl = $('#txnDataList');
                                dl.empty();
                                json.data.forEach(txn => {
                                    dl.append(`<option value="${txn.transaction_id}">${txn.passbook_no} (${txn.transaction_id})</option>`);
                                });
                                $('#search_txn').prop('disabled', false).val('').focus();
                            } else {
                                alert("Failed to fetch transactions: " + json.msg);
                            }
                        } catch (e) {
                            alert("System Error: Could not process the transaction list. Please check console.");
                            console.error(res);
                        }
                    }).fail(function() {
                        alert("Network Error! Could not connect to the server.");
                    });
                }
            });

            // Passbook/Txn Search & Autofill (DEBUG MODE)
            $('#search_txn').on('input', function() {
                let txnId = $(this).val();
                let isValid = false;
                $('#txnDataList option').each(function() {
                    if (this.value === txnId) isValid = true;
                });

                if (isValid) {
                    $.ajax({
                        url: '',
                        type: 'POST',
                        data: {
                            action: 'fetch_autofill',
                            txn_id: txnId
                        },
                        dataType: 'text',
                        success: function(raw_response) {
                            try {
                                let json = JSON.parse(raw_response);
                                if (json.status === 'success') {
                                    // Assigning Values Safely
                                    $('#vendee_name').val(json.vendee_name);
                                    $('#vendee_relation').val(json.vendee_relation);
                                    $('#vendee_age').val(json.vendee_age);
                                    $('#vendee_address').val(json.vendee_address);
                                    $('#vendee_pin').val(json.vendee_pin);
                                    $('#project_phase').val(json.project_phase);
                                    $('#plot_no').val(json.plot_no);
                                    $('#land_area').val(json.land_area);
                                    $('#dimension').val(json.dimension); // 🔥 NAYA DIMENSION YAHAN FILL HOGA
                                    $('#bound_north').val(json.bound_north);
                                    $('#bound_south').val(json.bound_south);
                                    $('#bound_east').val(json.bound_east);
                                    $('#bound_west').val(json.bound_west);

                                    $('#total_amount').val(json.total_amount).trigger('input');
                                    $('#paid_amount').val(json.paid_amount).trigger('input');

                                    $('#passbook_no').val(json.passbook_no);
                                    $('#payment_method').val(json.payment_method);
                                    $('#transaction_no').val(json.transaction_no);
                                    $('#emi_outright').val(json.emi_outright);
                                    $('#balance_months').val(json.balance_months);

                                    $('#payment_date').val(json.payment_date);
                                    $('#booking_date').val(json.booking_date);

                                } else {
                                    alert("Backend Error: " + json.msg);
                                }
                            } catch (e) {
                                console.error("RAW SERVER RESPONSE:", raw_response);
                                alert("Server se JSON ki jagah kuch aur aa raha hai!\n\nRAW DATA: " + raw_response.substring(0, 150) + "...\n\nBrowser console (F12) check karo.");
                            }
                        },
                        error: function(xhr) {
                            alert("HTTP Error: " + xhr.status);
                        }
                    });
                }
            });

            // Convert amount to words dynamically
            $('#total_amount').on('input', function() {
                $('#total_amount_words').val(numberToWords(parseFloat($(this).val()) || 0));
            });
            $('#paid_amount').on('input', function() {
                $('#paid_amount_words').val(numberToWords(parseFloat($(this).val()) || 0));
            });
        });

        function openUploadModal(id) {
            $('#upload_id').val(id);
            var myModal = new bootstrap.Modal(document.getElementById('uploadModal'));
            myModal.show();
        }
    </script>
</body>

</html>