<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header("Location: ../../adminlogin.php");
    exit;
}

// =======================================================
// 🔥 AJAX: FETCH JSON DATA FOR EDIT MODE
// =======================================================
if (isset($_POST['action']) && $_POST['action'] == 'fetch_commission_data') {
    $pb_no = trim($_POST['pb_no']);

    // JSON_PRETTY_PRINT ki wajah se space aati hai, isliye dono condition check karenge
    $search_str1 = '%"pb_no":"' . $pb_no . '"%';       // Bina space ke
    $search_str2 = '%"pb_no": "' . $pb_no . '"%';      // Space ke sath

    $stmt = $pdo->prepare("SELECT json_data FROM tbl_comission_amount WHERE json_data LIKE ? OR json_data LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$search_str1, $search_str2]);
    $result = $stmt->fetchColumn();

    if ($result) {
        echo json_encode(["status" => "success", "data" => json_decode($result, true)]);
    } else {
        echo json_encode(["status" => "error", "message" => "No commission structure found for this Passbook!"]);
    }
    exit;
}

/* =======================================================
   🔥 DATABASE TABLES AUTO-CREATION & SMART MIGRATION
======================================================= */
$pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_paid_comission` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `passbook_no` varchar(100) DEFAULT NULL,
  `member_id` varchar(100) DEFAULT NULL,
  `voucher_date` date DEFAULT NULL,
  
  `real_comission` decimal(15,2) DEFAULT 0.00,
  `net_comission` decimal(15,2) DEFAULT 0.00,
  `tds_on_net` decimal(15,2) DEFAULT 0.00,
  `payable_comission` decimal(15,2) DEFAULT 0.00,
  
  `paid_comission` decimal(15,2) DEFAULT 0.00,
  `paid_with_tds` decimal(15,2) DEFAULT 0.00,
  `tds_on_paid` decimal(15,2) DEFAULT 0.00,
  
  `left_comission` decimal(15,2) DEFAULT 0.00,
  `tds_on_left` decimal(15,2) DEFAULT 0.00,
  `payable_left_comission` decimal(15,2) DEFAULT 0.00,
  
  `comm_dv_no` varchar(100) DEFAULT NULL,
  `tds_dv_no` varchar(100) DEFAULT NULL,
  `tds_status` varchar(20) DEFAULT 'Unpaid',
  
  `paid_tds` decimal(15,2) DEFAULT 0.00,
  `left_tds` decimal(15,2) DEFAULT 0.00,
  
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

// Update table dynamically if running old version
$col_check_tds_paid = $pdo->query("SHOW COLUMNS FROM `tbl_paid_comission` LIKE 'paid_tds'")->fetch();
if (!$col_check_tds_paid) {
    $pdo->exec("ALTER TABLE `tbl_paid_comission` ADD `paid_tds` DECIMAL(15,2) DEFAULT '0.00' AFTER `tds_status`");
    $pdo->exec("ALTER TABLE `tbl_paid_comission` ADD `left_tds` DECIMAL(15,2) DEFAULT '0.00' AFTER `paid_tds`");
    // Old rows fallback
    $pdo->exec("UPDATE `tbl_paid_comission` SET `left_tds` = `tds_on_paid` WHERE `paid_tds` = 0 AND `left_tds` = 0");
}

// 1. DATA FETCHING FOR DROPDOWNS
$passbooks = $pdo->query("SELECT DISTINCT passbook_no FROM receipt_vouchers WHERE passbook_no != '' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$designations = $pdo->query("SELECT id, designation, commission FROM tbl_commision ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$members = $pdo->query("SELECT mem_sid, m_name, designation FROM tbl_regist WHERE status = 'active' ORDER BY m_name ASC")->fetchAll(PDO::FETCH_ASSOC);


// =======================================================
// 🔥 MODIFIED: SAVE OR UPDATE COMMISSION STRUCTURE (FOOLPROOF DELETION & CUSTOM %)
// =======================================================
if (isset($_POST['save_commission']) || isset($_POST['update_commission'])) {

    $pb_no = trim($_POST['passbook_no'] ?? '');
    $old_pb = trim($_POST['old_passbook_no'] ?? '');

    // Agar "UPDATE" button daba hai aur pichla (old) passbook number available hai
    if (isset($_POST['update_commission']) && !empty($old_pb)) {
        $search_str = '%"pb_no"%"' . $old_pb . '"%';
        $stmt_del = $pdo->prepare("DELETE FROM tbl_comission_amount WHERE json_data LIKE ?");
        $stmt_del->execute([$search_str]);
    }

    $desig_from_arr = $_POST['desig_from'] ?? [];
    $desig_to_arr = $_POST['desig_to'] ?? [];
    $member_arr = $_POST['member_id'] ?? [];
    $custom_percent_arr = $_POST['custom_percent'] ?? []; // 🔥 NEW: Capture custom percentages
    $json_array = [];

    for ($i = 0; $i < count($desig_from_arr); $i++) {
        $from_id = (int)$desig_from_arr[$i];
        $to_id = (int)$desig_to_arr[$i];
        $member = trim($member_arr[$i]);
        $custom_perc = !empty($custom_percent_arr[$i]) ? (float)$custom_percent_arr[$i] : null;

        if ($from_id > 0 && !empty($member)) {
            if ($to_id <= 0) $to_id = $from_id;
            $min_id = min($from_id, $to_id);
            $max_id = max($from_id, $to_id);

            $stmt_desig = $pdo->prepare("SELECT id, designation, commission FROM tbl_commision WHERE id BETWEEN ? AND ? ORDER BY id ASC");
            $stmt_desig->execute([$min_id, $max_id]);
            $desig_data_list = $stmt_desig->fetchAll(PDO::FETCH_ASSOC);

            foreach ($desig_data_list as $row) {
                // 🔥 NAYA: Agar custom percentage diya hai to wo replace ho jayega, warna master ka aayega
                $final_commission = ($custom_perc !== null) ? $custom_perc : $row['commission'];

                $json_array[] = [
                    "pb_no" => $pb_no,
                    "designation" => $row['designation'],
                    "commission" => $final_commission,
                    "member_id" => $member
                ];
            }
        }
    }

    if (!empty($json_array)) {
        try {
            $json_string = json_encode($json_array, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            $pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_comission_amount` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `json_data` longtext NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

            $stmt_insert = $pdo->prepare("INSERT INTO tbl_comission_amount (json_data) VALUES (?)");

            if ($stmt_insert->execute([$json_string])) {
                $msg = isset($_POST['update_commission']) ? 'Updated' : 'Saved';
                echo "<script>alert('Commission Structure {$msg} Successfully!'); window.location.href=window.location.href;</script>";
                exit;
            }
        } catch (PDOException $e) {
            echo "<script>alert('Error inserting data: " . addslashes($e->getMessage()) . "'); history.back();</script>";
            exit;
        }
    } else {
        echo "<script>alert('Please fill at least one row correctly!'); history.back();</script>";
        exit;
    }
}
// =======================================================

// 3. SAVE PAID COMMISSION LOGIC (With Left TDS tracking & CASH Rule)
if (isset($_POST['save_paid_commission'])) {
    $p_pb_no = $_POST['modal_pb_no'];
    $p_member_id = $_POST['modal_member_id'];
    $p_v_date = date('Y-m-d');

    $real_comission = (float)$_POST['modal_real_comm'];
    $net_comission = (float)$_POST['modal_max_net'];
    $paid_cash = (float)$_POST['modal_pay_amount'];
    $comm_dv_no = $_POST['generated_comm_dv_no'] ?? null;

    if ($paid_cash > 0) {

        $payment_mode = 'bank';
        if (!empty($comm_dv_no)) {
            $stmt_mode = $pdo->prepare("SELECT payment_mode FROM debit_vouchers WHERE dv_no = ?");
            $stmt_mode->execute([$comm_dv_no]);
            $fetched_mode = $stmt_mode->fetchColumn();
            if ($fetched_mode) {
                $payment_mode = strtolower(trim($fetched_mode));
            }
        }
        $is_cash = ($payment_mode === 'cash');

        $tds_on_net = round($net_comission * 0.05, 2);
        $payable_comission = round($net_comission - $tds_on_net, 2);

        if (abs($paid_cash - $payable_comission) < 0.10) {
            $paid_with_tds = $net_comission;
        } else {
            $paid_with_tds = round(($paid_cash * 100) / 95, 2);
        }

        $tds_on_paid = round($paid_with_tds - $paid_cash, 2);

        $left_comission = round($net_comission - $paid_with_tds, 2);
        if ($left_comission < 0.01) $left_comission = 0;

        $tds_on_left = round($left_comission * 0.05, 2);
        $payable_left_comission = round($left_comission - $tds_on_left, 2);

        if ($is_cash) {
            $actual_paid_tds = $tds_on_paid;
            $actual_left_tds = 0.00;
            $tds_status = 'Paid';
        } else {
            $actual_paid_tds = 0.00;
            $actual_left_tds = $tds_on_paid;
            $tds_status = 'Unpaid';
        }

        $stmt_pay = $pdo->prepare("
            INSERT INTO tbl_paid_comission 
            (passbook_no, member_id, voucher_date, real_comission, net_comission, tds_on_net, payable_comission, paid_comission, paid_with_tds, tds_on_paid, left_comission, tds_on_left, payable_left_comission, comm_dv_no, tds_status, paid_tds, left_tds) 
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?, ?, ?, ?)
        ");

        $stmt_pay->execute([
            $p_pb_no,
            $p_member_id,
            $p_v_date,
            $real_comission,
            $net_comission,
            $tds_on_net,
            $payable_comission,
            $paid_cash,
            $paid_with_tds,
            $tds_on_paid,
            $left_comission,
            $tds_on_left,
            $payable_left_comission,
            $comm_dv_no,
            $tds_status,
            $actual_paid_tds,
            $actual_left_tds
        ]);

        echo "<script>alert('Commission Payment Saved Successfully!'); window.location.href='generate_commission.php';</script>";
        exit;
    }
}

// 4. FIFO TDS PAYMENT LOGIC
if (isset($_POST['save_tds_payment'])) {
    $mem_id = $_POST['tds_member_id'];
    $tds_dv_no = $_POST['generated_tds_dv_no'];
    $paying_amt = (float)$_POST['modal_tds_amount'];

    if ($paying_amt > 0) {
        $stmt_unpaid = $pdo->prepare("SELECT id, paid_tds, left_tds FROM tbl_paid_comission WHERE member_id = ? AND tds_status = 'Unpaid' AND left_tds > 0 ORDER BY id ASC");
        $stmt_unpaid->execute([$mem_id]);
        $unpaid_rows = $stmt_unpaid->fetchAll(PDO::FETCH_ASSOC);

        foreach ($unpaid_rows as $row) {
            if ($paying_amt <= 0.01) break;

            $row_id = $row['id'];
            $current_left = (float)$row['left_tds'];
            $current_paid = (float)$row['paid_tds'];

            if ($paying_amt >= $current_left) {
                $paying_amt -= $current_left;
                $new_paid = $current_paid + $current_left;
                $new_left = 0;
                $new_status = 'Paid';
            } else {
                $new_paid = $current_paid + $paying_amt;
                $new_left = $current_left - $paying_amt;
                $new_status = 'Unpaid';
                $paying_amt = 0;
            }

            $stmt_upd = $pdo->prepare("UPDATE tbl_paid_comission SET paid_tds = ?, left_tds = ?, tds_status = ?, tds_dv_no = ? WHERE id = ?");
            $stmt_upd->execute([$new_paid, $new_left, $new_status, $tds_dv_no, $row_id]);
        }

        echo "<script>alert('TDS Deducted & Adjusted Successfully!'); window.location.href='generate_commission.php';</script>";
        exit;
    }
}

/* =======================================================
   5. MASTER DATA PROCESSING FOR SUMMARY DATATABLE
======================================================= */
$member_info = [];
foreach ($members as $m) {
    $member_info[$m['mem_sid']] = [
        'name' => $m['m_name'],
        'designation' => $m['designation']
    ];
}

$all_comms = $pdo->query("SELECT json_data FROM tbl_comission_amount ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$configs_by_pb = [];
foreach ($all_comms as $row) {
    $arr = json_decode($row['json_data'], true);
    if (is_array($arr) && count($arr) > 0) {
        $pb = trim($arr[0]['pb_no']);
        $configs_by_pb[$pb] = [];
        foreach ($arr as $item) {
            $mem = trim($item['member_id']);
            if (!isset($configs_by_pb[$pb][$mem])) {
                $configs_by_pb[$pb][$mem] = ['total_percent' => 0];
            }
            $configs_by_pb[$pb][$mem]['total_percent'] += (float)$item['commission'];
        }
    }
}

// FETCH RECEIPTS DATA
$pb_receipts_totals = [];
$stmt_pmt = $pdo->query("
    SELECT 
        TRIM(passbook_no) as passbook_no, 
        MAX(voucher_date) as last_receipt_date,
        SUM(COALESCE(actual_paid, 0)) as sum_actual_paid,
        SUM(COALESCE(cashback_amount, 0)) as sum_cashback,
        SUM(COALESCE(total_penalty, 0)) as sum_penalty
    FROM receipt_vouchers
    WHERE passbook_no != '' 
    AND (fees_type IS NULL OR fees_type NOT LIKE '%Admission%')
    GROUP BY TRIM(passbook_no)
");

while ($r = $stmt_pmt->fetch(PDO::FETCH_ASSOC)) {
    $pb = $r['passbook_no'];
    $pb_receipts_totals[$pb] = [
        'last_receipt_date' => $r['last_receipt_date'],
        'sum_actual_paid'   => (float)$r['sum_actual_paid'],
        'sum_cashback'      => (float)$r['sum_cashback'],
        'sum_penalty'       => (float)$r['sum_penalty']
    ];
}

// FETCH REFUNDS DATA
$refunds_data = [];
try {
    $stmt_refunds = $pdo->query("SELECT TRIM(pb_no) as passbook_no, left_amount FROM tbl_refund WHERE pb_no != ''");
    if ($stmt_refunds) {
        while ($row = $stmt_refunds->fetch(PDO::FETCH_ASSOC)) {
            $refunds_data[$row['passbook_no']] = (float)$row['left_amount'];
        }
    }
} catch (PDOException $e) {
}

// CALCULATE COMMISSION PER MEMBER
$member_totals = [];

foreach ($configs_by_pb as $pb => $members_in_pb) {
    $base_amount = 0;
    $last_date = '';

    if (isset($refunds_data[$pb])) {
        $base_amount = max(0, $refunds_data[$pb] - 15000);
        if (isset($pb_receipts_totals[$pb])) {
            $last_date = $pb_receipts_totals[$pb]['last_receipt_date'];
        }
    } elseif (isset($pb_receipts_totals[$pb])) {
        $receipt = $pb_receipts_totals[$pb];
        $calc_paid = ($receipt['sum_actual_paid'] + $receipt['sum_cashback']) - $receipt['sum_penalty'];
        $base_amount = max(0, $calc_paid - 15000);
        $last_date = $receipt['last_receipt_date'];
    }

    if ($base_amount > 0) {
        foreach ($members_in_pb as $mem_id => $config) {
            if (!isset($member_totals[$mem_id])) {
                $member_totals[$mem_id] = [
                    'real_comm' => 0,
                    'passbooks' => [],
                    'is_eligible_in_any' => false,
                    'latest_date' => ''
                ];
            }

            $earned_here = ($base_amount * $config['total_percent']) / 100;
            $member_totals[$mem_id]['real_comm'] += $earned_here;
            $member_totals[$mem_id]['is_eligible_in_any'] = true;

            if ($last_date > $member_totals[$mem_id]['latest_date']) {
                $member_totals[$mem_id]['latest_date'] = $last_date;
            }
            if (!in_array($pb, $member_totals[$mem_id]['passbooks'])) {
                $member_totals[$mem_id]['passbooks'][] = $pb;
            }
        }
    }
}

// Fetch Grouped Payments
$paid_comms = [];
$stmt_paid = $pdo->query("
    SELECT 
        TRIM(member_id) as member_id, 
        SUM(paid_comission) as total_cash_paid, 
        SUM(paid_with_tds) as total_gross_paid,
        SUM(tds_on_paid) as total_tds_generated,
        SUM(paid_tds) as total_paid_tds,
        SUM(left_tds) as total_left_tds
    FROM tbl_paid_comission 
    GROUP BY TRIM(member_id)
");
while ($r = $stmt_paid->fetch(PDO::FETCH_ASSOC)) {
    $paid_comms[$r['member_id']] = $r;
}

// Fetch Advances
$advances = [];
$stmt_adv = $pdo->query("
    SELECT TRIM(paid_to) as member_id, 
           SUM(CASE WHEN dv_adv = 1 THEN amount ELSE 0 END) as total_advance, 
           SUM(CASE WHEN dv_adv = 0 THEN deducted_adv ELSE 0 END) as total_deducted 
    FROM debit_vouchers 
    WHERE head_of_account IN ('JV/014/26', 'JV/COM/07')
    GROUP BY TRIM(paid_to)
");

while ($r = $stmt_adv->fetch(PDO::FETCH_ASSOC)) {
    $safe_key = strtoupper(trim($r['member_id']));
    $total_adv = (float)$r['total_advance'];
    $total_ded = (float)$r['total_deducted'];
    $left_adv = $total_adv - $total_ded;

    $advances[$safe_key] = [
        'total' => $total_adv,
        'left'  => max(0, $left_adv)
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers
    </title>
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

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

    <script>
        function display_ct7() {
            var x = new Date();
            var ampm = x.getHours() >= 12 ? ' PM' : ' AM';
            var hours = x.getHours() % 12;
            hours = hours ? hours : 12;
            hours = hours.toString().length == 1 ? '0' + hours.toString() : hours;
            var minutes = x.getMinutes().toString();
            minutes = minutes.length == 1 ? '0' + minutes : minutes;
            var seconds = x.getSeconds().toString();
            seconds = seconds.length == 1 ? '0' + seconds : seconds;
            var month = (x.getMonth() + 1).toString();
            month = month.length == 1 ? '0' + month : month;
            var dt = x.getDate().toString();
            dt = dt.length == 1 ? '0' + dt : dt;
            var x1 = dt + "-" + month + "-" + x.getFullYear();
            x1 = x1 + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            document.getElementById('ct7').innerHTML = x1;
        }

        function startTime() {
            display_ct7();
            setInterval(display_ct7, 1000);
        }
        window.onload = startTime;
    </script>

    <style>
        .readonly-field {
            background-color: #e9ecef !important;
            cursor: not-allowed;
            font-weight: bold;
        }

        /* SELECT2 HIDE DISABLED OPTIONS MAGIC */
        .select2-container--default .select2-results__option[aria-disabled=true] {
            display: none !important;
        }

        .receipt-status {
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
            display: block;
        }

        .status-available {
            color: green;
        }

        .status-taken {
            color: red;
        }
    </style>

</head>

<body class="sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <?php include "adminheadersidepanel.php"; ?>

                <div class="main-panel col-10">
                    <div class="content-wrapper p-4">

                        <div class="card shadow p-4 mb-5">
                            <h4 class="text-center fw-bold text-primary mb-4">GENERATE COMMISSION STRUCTURE</h4>
                            <div class="form-check form-switch d-flex justify-content-center align-items-center mb-4 gap-2">
                                <input class="form-check-input mt-0 " type="checkbox" id="editModeToggle" style="cursor: pointer; margin-right: 150px;">
                                <label class="form-check-label fw-bold text-danger fs-5" for="editModeToggle" style="cursor:pointer;">Enable Edit Mode</label>
                            </div>

                            <form method="post" id="commissionForm">
                                <input type="hidden" name="old_passbook_no" id="old_passbook_no" value="">

                                <div class="row g-3 mb-4 border-bottom pb-4">
                                    <div class="col-md-3">
                                        <label class="fw-bold small">Choose Date</label>
                                        <input type="date" name="comm_date" value="<?= date('Y-m-d') ?>" class="form-control border-primary" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="fw-bold small">Select Passbook Number</label>
                                        <input type="text" name="passbook_no" list="pb_list" class="form-control border-primary" autocomplete="off" required>
                                        <datalist id="pb_list">
                                            <?php foreach ($passbooks as $pb): ?><option value="<?= htmlspecialchars($pb['passbook_no']) ?>"></option><?php endforeach; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div id="dynamic_rows_container">
                                    <!-- 🔥 ADJUSTED COLUMNS FOR DYNAMIC PERCENT BOX -->
                                    <div class="row g-3 align-items-end commission-row mb-3 pb-3 border-bottom border-light">
                                        <div class="col-md-3 from-col">
                                            <label class="small fw-bold">Designation From</label>
                                            <select name="desig_from[]" class="form-select select2" required>
                                                <option value="">Select...</option>
                                                <?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['designation']) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3 to-col">
                                            <label class="small fw-bold">Designation To</label>
                                            <select name="desig_to[]" class="form-select select2">
                                                <option value="">Select...</option>
                                                <?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['designation']) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mem-col">
                                            <label class="small fw-bold">Select Member</label>
                                            <select name="member_id[]" class="form-select select2" required>
                                                <option value="">Search Member...</option>
                                                <?php foreach ($members as $m): ?><option value="<?= $m['mem_sid'] ?>"><?= htmlspecialchars($m['m_name']) ?> (<?= $m['mem_sid'] ?>)</option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <!-- 🔥 NEW HIDDEN CUSTOM PERCENT BOX 🔥 -->
                                        <div class="col-md-2 custom-percent-div" style="display: none;">
                                            <label class="small fw-bold text-danger">Comm %</label>
                                            <input type="number" name="custom_percent[]" class="form-control border-danger fw-bold custom-percent-input" step="0.01" placeholder="Enter %">
                                        </div>

                                        <div class="col-md-2 btn-col d-flex gap-2 btn-action-container">
                                            <button type="button" class="btn btn-success add-row fw-bold px-3"><i class="mdi mdi-plus fs-5"></i></button>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-md-12">
                                        <button type="submit" name="save_commission" id="btn_save_structure" class="btn btn-primary btn-lg w-25 shadow fw-bold">SAVE STRUCTURE</button>
                                        <button type="submit" name="update_commission" id="btn_update_structure" class="btn btn-warning btn-lg w-25 shadow fw-bold" style="display:none;">UPDATE STRUCTURE</button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="card shadow p-4 overflow-auto mt-4">
                            <h4 class="text-center fw-bold text-success mb-4">TOTAL COMMISSION REPORT</h4>
                            <table id="commissionTable" class="table table-bordered table-hover table-xs text-center w-100">
                                <thead class="table-dark align-middle">
                                    <tr>
                                        <th class="text-dark">Sl No</th>
                                        <th class="text-dark">Name & Details</th>
                                        <th class="bg-primary text-white">Total<br>Commission</th>
                                        <th class="text-danger text-dark">TDS on<br> Total</th>
                                        <th class="bg-info text-dark">After TDS<br> Total Commission</th>

                                        <th class="bg-success text-white">Total Paid <br> commission</th>
                                        <th class="text-danger text-dark">Paid TDS <br> on Commission</th>
                                        <th class="bg-secondary text-white">Gross Paid<br> Commission</th>
                                        <th class="bg-danger text-white">Total<br>Advance</th>
                                        <th class="bg-danger text-white">Left<br>Advance</th>
                                        <th class="text-danger text-dark">Left TDS<br>to Pay</th>

                                        <th class="bg-warning text-dark">Eligibility Comm<br> Before TDS</th>
                                        <th class="text-danger text-dark">Less<br> TDS</th>

                                        <th class="bg-secondary text-white">Net Eligibility <br> commission</th>

                                        <!-- <th class="text-dark">Action</th> -->
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sn = 1;
                                    foreach ($member_totals as $mem_id => $data) {
                                        $m_name = $member_info[$mem_id]['name'] ?? 'Unknown';
                                        $m_desig = $member_info[$mem_id]['designation'] ?? 'Unknown';

                                        $safe_m_name = htmlspecialchars($m_name, ENT_QUOTES);
                                        $safe_m_desig = htmlspecialchars($m_desig, ENT_QUOTES);

                                        $total_real_comm = (float)$data['real_comm'];
                                        $is_eligible = $data['is_eligible_in_any'];

                                        $display_date = !empty($data['latest_date']) ? date('d-M-Y', strtotime($data['latest_date'])) : 'No Receipts';

                                        if ($total_real_comm > 0) {
                                            $tds_on_total = $total_real_comm * 0.05;
                                            $total_after_tds = $total_real_comm - $tds_on_total;

                                            $paid_cash = (float)($paid_comms[$mem_id]['total_cash_paid'] ?? 0);
                                            $paid_gross = (float)($paid_comms[$mem_id]['total_gross_paid'] ?? 0);
                                            $tds_paid_already = (float)($paid_comms[$mem_id]['total_paid_tds'] ?? 0);

                                            $safe_loop_key = strtoupper(trim($mem_id));
                                            $adv_data = $advances[$safe_loop_key] ?? ['total' => 0.00, 'left' => 0.00];
                                            $total_advance_taken = $adv_data['total'];
                                            $left_advance_pending = $adv_data['left'];

                                            $left_comm = max(0, $total_real_comm - $paid_gross);
                                            $tds_on_left = $left_comm * 0.05;
                                            $payable_left = $left_comm - $tds_on_left;

                                            $linked_pbs = implode(", ", array_unique($data['passbooks']));
                                            $safe_pb = htmlspecialchars($linked_pbs, ENT_QUOTES);

                                            $stmt_unpaid = $pdo->prepare("SELECT id, left_tds FROM tbl_paid_comission WHERE member_id = ? AND tds_status = 'Unpaid' AND left_tds > 0 ORDER BY id ASC");
                                            $stmt_unpaid->execute([$mem_id]);
                                            $unpaid_rows = $stmt_unpaid->fetchAll(PDO::FETCH_ASSOC);

                                            $total_unpaid_tds = 0;
                                            foreach ($unpaid_rows as $ur) {
                                                $total_unpaid_tds += (float)$ur['left_tds'];
                                            }

                                            echo "<tr>";
                                            echo "<td class='fw-bold text-primary'>{$sn}</td>";

                                            echo "<td class='text-start fw-bold'>{$safe_m_name} <br>
                  <span class='text-muted' style='font-size:10px;'>ID: {$mem_id}</span><br>
                  <span class='text-danger' style='font-size:11px;'>{$safe_m_desig}</span><br>
                 </td>";

                                            echo "<td class='fw-bold text-primary bg-light'>" . number_format($total_real_comm, 2) . "</td>";
                                            echo "<td class='text-danger fw-bold'>" . number_format($tds_on_total, 2) . "</td>";
                                            echo "<td class='text-info fw-bold bg-light'>" . number_format($total_after_tds, 2) . "</td>";

                                            echo "<td class='text-success fw-bold'>" . number_format($paid_cash, 2) . "</td>";
                                            echo "<td class='text-danger fw-bold'>" . number_format($tds_paid_already, 2) . "</td>";
                                            echo "<td class='text-secondary fw-bold bg-light'>" . number_format($paid_gross, 2) . "</td>";

                                            echo "<td class='text-danger fw-bold bg-light'>" . number_format($total_advance_taken, 2) . "</td>";
                                            echo "<td class='text-danger fw-bold bg-light'>" . number_format($left_advance_pending, 2) . "</td>";
                                            echo "<td class='text-danger fw-bold'>" . number_format($total_unpaid_tds, 2) . "</td>";

                                            echo "<td class='text-warning fw-bold text-dark bg-light'>" . number_format($left_comm, 2) . "</td>";
                                            echo "<td class='text-danger fw-bold'>" . number_format($tds_on_left, 2) . "</td>";
                                            echo "<td class='text-secondary fw-bold bg-light'>" . number_format($payable_left, 2) . "</td>";

                        //                     echo "<td class='d-flex flex-column gap-1'>";

                        //                     if ($left_comm > 0) {
                        //                         echo "<button type='button' class='btn btn-sm btn-dark fw-bold btn-give-comm w-100' 
                        // data-pb='{$safe_pb}' data-memid='{$mem_id}' data-memname='{$safe_m_name}' 
                        // data-real='{$total_real_comm}' data-net='{$left_comm}' data-pay='{$payable_left}'>Pay Comm</button>";
                        //                     } else {
                        //                         echo "<span class='badge bg-success w-100'>Settled</span>";
                        //                     }

                        //                     if ($total_unpaid_tds > 0) {
                        //                         echo "<button type='button' class='btn btn-sm btn-danger fw-bold btn-pay-tds w-100 mt-1' 
                        // data-memid='{$mem_id}' data-memname='{$safe_m_name}' 
                        // data-tdsamt='{$total_unpaid_tds}'>Pay TDS</button>";
                        //                     }

                        //                     echo "</td>";
                                            echo "</tr>";
                                            $sn++;
                                        }
                                    }

                                    if ($sn == 1) {
                                        echo "<tr><td colspan='13' class='text-muted'>No commission records found.</td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td><td style='display:none;'></td></tr>";
                                    }
                                    ?>
                                </tbody>
                                <tfoot class="table-dark align-middle">
                                    <tr>
                                        <th></th>
                                        <th class="text-end fw-bold text-white fs-6">GRAND TOTAL:</th>
                                        <th class="text-primary bg-light fs-6"></th>
                                        <th class="text-danger fs-6"></th>
                                        <th class="text-info bg-light fs-6"></th>
                                        <th class="text-success fs-6"></th>
                                        <th class="text-danger fs-6"></th>
                                        <th class="text-secondary bg-light fs-6"></th>
                                        <th class="text-danger fs-6"></th>
                                        <th class="text-warning text-dark bg-light fs-6"></th>
                                        <th class="text-danger fs-6"></th>
                                        <th class="text-secondary bg-light fs-6"></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                            </table>
                        </div>
                    </div>
                    <?php include "adminfooter.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="giveCommissionModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title text-white">Pay Commission (Generate Voucher)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" id="payForm">
                    <div class="modal-body p-4">
                        <input type="hidden" name="modal_member_id" id="modal_member_id">
                        <input type="hidden" name="modal_pb_no" id="modal_pb_no_hidden">
                        <input type="hidden" name="modal_real_comm" id="modal_real_comm">
                        <input type="hidden" name="generated_comm_dv_no" id="generated_comm_dv_no">

                        <div class="mb-3"><label class="fw-bold">Member</label><input type="text" id="modal_member_name" class="form-control readonly-field" readonly></div>

                        <div class="mb-3 text-info">
                            <label class="fw-bold">Payable Commission Available</label>
                            <input type="text" id="modal_payable_available" class="form-control readonly-field fw-bold text-info" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="fw-bold text-success">Enter Cash Amount to Pay</label>
                            <input type="number" name="modal_pay_amount" id="modal_pay_amount" class="form-control border-success fw-bold" step="0.01" required>
                            <input type="hidden" id="modal_max_net" name="modal_max_net" value="">
                        </div>

                        <div id="dv_status_msg" class="alert alert-success fw-bold text-center" style="display:none;">
                            <i class="mdi mdi-check-circle"></i> Voucher <span id="dv_no_display" class="fw-bold"></span> Created! Now Save.
                        </div>
                    </div>
                    <div class="modal-footer d-flex flex-column align-items-stretch">
                        <button type="button" class="btn btn-warning fw-bold text-dark w-100 mb-2" id="btn_create_debit">Create Debit Voucher</button>
                        <button type="submit" name="save_paid_commission" class="btn btn-success fw-bold w-100" id="btn_save_paid_comm" style="display:none;">2. Save Commission</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="payTDSModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Pay TDS (Generate Voucher)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" id="tdsForm">
                    <div class="modal-body p-4">
                        <input type="hidden" name="tds_member_id" id="tds_member_id">
                        <input type="hidden" name="generated_tds_dv_no" id="generated_tds_dv_no">

                        <div class="mb-3"><label class="fw-bold">Member</label><input type="text" id="tds_member_name" class="form-control readonly-field" readonly></div>
                        <div class="mb-3">
                            <label class="fw-bold text-danger">TDS Amount Available to Pay</label>
                            <input type="number" name="modal_tds_amount" id="modal_tds_amount" class="form-control border-danger fw-bold" step="0.01" required>
                        </div>

                        <div id="tds_status_msg" class="alert alert-success fw-bold text-center" style="display:none;">
                            <i class="mdi mdi-check-circle"></i> TDS Voucher <span id="tds_dv_display" class="fw-bold"></span> Created! Now Save.
                        </div>
                    </div>
                    <div class="modal-footer d-flex flex-column align-items-stretch">
                        <button type="button" class="btn btn-warning fw-bold text-dark w-100 mb-2" id="btn_create_tds_voucher">Create TDS Voucher</button>
                        <button type="submit" name="save_tds_payment" class="btn btn-success fw-bold w-100" id="btn_save_tds" style="display:none;">Save TDS Ledger</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="debitIframeModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-lg modal-xl" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="iframeTitle">Voucher Generation</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);">
                    <iframe id="debit_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script>
        // PASS PHP DATA TO JS FOR MEMBER FILTERING & CUSTOM % LOGIC
        const masterMembers = <?= json_encode($members) ?>;
        const masterDesignations = <?= json_encode($designations) ?>;

        $(document).ready(function() {

            $('.select2').select2({
                width: '100%'
            });

            // ==========================================
            // 2. MASTER HIERARCHY LOGIC
            // ==========================================
            function enforceHierarchy() {
                let globalMinIndexForFrom = 1;

                $('.commission-row').each(function() {
                    let $row = $(this);
                    let $fromSelect = $row.find('select[name="desig_from[]"]');
                    let $toSelect = $row.find('select[name="desig_to[]"]');

                    $fromSelect.find('option').each(function(optIndex) {
                        if (optIndex === 0) return;
                        if (optIndex < globalMinIndexForFrom) {
                            $(this).prop('disabled', true);
                        } else {
                            $(this).prop('disabled', false);
                        }
                    });

                    if ($fromSelect.find('option:selected').prop('disabled')) {
                        $fromSelect.val('');
                    }
                    let fromIndex = $fromSelect.find('option:selected').index();

                    let minForTo = (fromIndex > 0) ? (fromIndex + 1) : globalMinIndexForFrom;

                    $toSelect.find('option').each(function(optIndex) {
                        if (optIndex === 0) return;
                        if (optIndex < minForTo) {
                            $(this).prop('disabled', true);
                        } else {
                            $(this).prop('disabled', false);
                        }
                    });

                    if ($toSelect.find('option:selected').prop('disabled')) {
                        $toSelect.val('');
                    }
                    let toIndex = $toSelect.find('option:selected').index();

                    if (toIndex > 0) {
                        globalMinIndexForFrom = toIndex + 1;
                    } else if (fromIndex > 0) {
                        globalMinIndexForFrom = fromIndex + 1;
                    }

                    if ($fromSelect.hasClass('select2-hidden-accessible')) {
                        $fromSelect.select2('destroy').select2({
                            width: '100%'
                        });
                    }
                    if ($toSelect.hasClass('select2-hidden-accessible')) {
                        $toSelect.select2('destroy').select2({
                            width: '100%'
                        });
                    }
                });
            }

            // 🔥 NEW: DYNAMIC PERCENTAGE BOX TOGGLE
            $(document).on('change', 'select[name="desig_from[]"], select[name="desig_to[]"]', function() {
                enforceHierarchy();

                let $row = $(this).closest('.commission-row');
                let fromText = $row.find('select[name="desig_from[]"] option:selected').text().toLowerCase();
                let toText = $row.find('select[name="desig_to[]"] option:selected').text().toLowerCase();

                // Check if text includes 'associate member' or 'founder member'
                if (fromText.includes('associate member') || fromText.includes('founder member') ||
                    toText.includes('associate member') || toText.includes('founder member')) {

                    $row.find('.custom-percent-div').show();
                    $row.find('.to-col').removeClass('col-md-3').addClass('col-md-2');
                    $row.find('.mem-col').removeClass('col-md-4').addClass('col-md-3');
                } else {
                    $row.find('.custom-percent-div').hide();
                    $row.find('.to-col').removeClass('col-md-2').addClass('col-md-3');
                    $row.find('.mem-col').removeClass('col-md-3').addClass('col-md-4');
                    $row.find('.custom-percent-input').val('');
                }
            });

            enforceHierarchy();

        // ==========================================
// 3. ADD / REMOVE ROW LOGIC (WITH CUMULATIVE PERCENTAGE LOGIC)
// ==========================================
$(document).on('click', '.add-row', function() {
    let $lastRow = $('.commission-row').last();
    let lastFrom = $lastRow.find('select[name="desig_from[]"]').val();
    let lastTo = $lastRow.find('select[name="desig_to[]"]').val();

    let effectiveLastVal = lastTo ? lastTo : lastFrom;

    if (!effectiveLastVal) {
        alert("Please select a Designation in the current row before adding a new one!");
        return;
    }

    let $masterSelect = $('.commission-row:first').find('select[name="desig_from[]"]');
    let $effectiveOption = $masterSelect.find('option[value="' + effectiveLastVal + '"]');
    let $nextOption = $effectiveOption.next('option[value!=""]');

    let nextFromVal = $nextOption.length ? $nextOption.val() : "";

    // 🔥 CUMULATIVE PERCENTAGE LOGIC FOR 'ASSOCIATE MEMBER'
    let fromText = $lastRow.find('select[name="desig_from[]"] option:selected').text().toLowerCase();
    if (fromText.includes('associate member')) {
        let inputtedPercent = parseFloat($lastRow.find('.custom-percent-input').val());
        if (!isNaN(inputtedPercent) && inputtedPercent > 0) {
            let selId = $lastRow.find('select[name="desig_from[]"]').val();
            let mIndex = masterDesignations.findIndex(d => d.id == selId);
            if (mIndex !== -1) {
                let sum = 0;
                for(let i = mIndex; i < masterDesignations.length; i++) {
                    sum += parseFloat(masterDesignations[i].commission);
                    if (sum >= inputtedPercent) {
                        if (i + 1 < masterDesignations.length) {
                            nextFromVal = masterDesignations[i+1].id;
                        } else {
                            nextFromVal = ""; // Reached End
                        }
                        break;
                    }
                }
            }
        }
    }

    if (!nextFromVal) {
        alert("Top Hierarchy Reached! No more designations available above this.");
        return;
    }

    // Clone row
    let $firstRow = $('.commission-row:first');
    $firstRow.find('.select2').each(function() { if ($(this).hasClass('select2-hidden-accessible')) { $(this).select2('destroy'); } });
    
    let newRow = $firstRow.clone();
    
    $firstRow.find('.select2').select2({ width: '100%' }); 

    newRow.find('select, input').val('');
    newRow.find('.select2-container').remove();
    newRow.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
    newRow.find('select option').removeAttr('data-select2-id disabled'); 
    
    // Hide custom percent box in cloned row initially
    newRow.find('.custom-percent-div').hide();
    newRow.find('.to-col').removeClass('col-md-2').addClass('col-md-3');
    newRow.find('.mem-col').removeClass('col-md-3').addClass('col-md-4');

    let btnContainer = newRow.find('.btn-action-container');
    btnContainer.html(`<button type="button" class="btn btn-success add-row fw-bold px-3"><i class="mdi mdi-plus fs-5"></i></button>
                       <button type="button" class="btn btn-danger remove-row fw-bold px-3"><i class="mdi mdi-minus fs-5"></i></button>`);

    newRow.find('select[name="desig_from[]"]').val(nextFromVal);

    newRow.hide().appendTo('#dynamic_rows_container').slideDown(200, function() { 
        $(this).find('.select2').select2({ width: '100%' }); 
        enforceHierarchy(); 
        
        // 🔥 NAYA FIX: Trigger change event so the percent box shows up automatically if it's Founder Member!
        $(this).find('select[name="desig_from[]"]').trigger('change');
    });
});
            $(document).on('click', '.remove-row', function() {
                if ($('.commission-row').length > 1) {
                    $(this).closest('.commission-row').slideUp(200, function() {
                        $(this).remove();
                        enforceHierarchy();
                    });
                } else {
                    alert("You must keep at least one row!");
                }
            });

            // ==========================================
            // 4. DATATABLES INITIALIZATION
            // ==========================================
            if ($('#commissionTable').length) {
                $('#commissionTable').DataTable({
                    destroy: true,
                    dom: 'Bfrtip',
                    pageLength: 10,
                    footerCallback: function(row, data, start, end, display) {
                        var api = this.api();
                        var intVal = function(i) {
                            return typeof i === 'string' ? i.replace(/[\$,]/g, '') * 1 : typeof i === 'number' ? i : 0;
                        };
                        var columnsToSum = [2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
                        columnsToSum.forEach(function(colIndex) {
                            var total = api.column(colIndex).data().reduce(function(a, b) {
                                return intVal(a) + intVal(b);
                            }, 0);
                            $(api.column(colIndex).footer()).html(total.toLocaleString('en-IN', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }));
                        });
                    },
                    buttons: [{
                        extend: 'excelHtml5',
                        className: 'btn btn-success'
                    }, {
                        extend: 'print',
                        className: 'btn btn-primary'
                    }]
                });
            }

            // ==========================================
            // 5. PAYMENT MODALS
            // ==========================================
            $(document).on('click', '.btn-give-comm', function() {
                let pb = $(this).data('pb'),
                    memId = $(this).data('memid'),
                    memName = $(this).data('memname');
                let realComm = parseFloat($(this).data('real')).toFixed(2);
                let nextNet = parseFloat($(this).data('net')).toFixed(2);
                let nextPayable = parseFloat($(this).data('pay')).toFixed(2);

                $('#modal_pb_no, #modal_pb_no_hidden').val(pb);
                $('#modal_member_id').val(memId);
                $('#modal_member_name').val(memName);
                $('#modal_real_comm').val(realComm);
                $('#modal_payable_available').val(nextPayable);
                $('#modal_max_net').val(nextNet);
                $('#modal_pay_amount').val(nextPayable).attr('max', nextPayable).removeAttr('readonly');

                $('#btn_create_debit').show();
                $('#btn_save_paid_comm').hide();
                $('#dv_status_msg').hide();
                new bootstrap.Modal(document.getElementById('giveCommissionModal')).show();
            });

            $('#btn_create_debit').click(function() {
                let amt = parseFloat($('#modal_pay_amount').val()),
                    maxPayable = parseFloat($('#modal_payable_available').val()),
                    memId = $('#modal_member_id').val();
                if (amt <= 0 || isNaN(amt)) {
                    alert("Amount must be > 0");
                    return;
                }
                if (amt > maxPayable + 0.1) {
                    alert("Cannot pay more than Payable balance!");
                    return;
                }

                $('#iframeTitle').text('Commission Debit Voucher');
                $('#debit_iframe').attr('src', 'debit_comission.php?amount=' + amt + '&paid_to=' + encodeURIComponent(memId) + '&type=comm');
                new bootstrap.Modal(document.getElementById('debitIframeModal')).show();
            });

            $(document).on('click', '.btn-pay-tds', function() {
                let memId = $(this).data('memid'),
                    memName = $(this).data('memname'),
                    tdsAmt = $(this).data('tdsamt');
                $('#tds_member_id').val(memId);
                $('#tds_member_name').val(memName);
                $('#modal_tds_amount').val(tdsAmt).attr('max', tdsAmt).removeAttr('readonly');

                $('#btn_create_tds_voucher').show();
                $('#btn_save_tds').hide();
                $('#tds_status_msg').hide();
                new bootstrap.Modal(document.getElementById('payTDSModal')).show();
            });

            $('#btn_create_tds_voucher').click(function() {
                let amt = $('#modal_tds_amount').val(),
                    memId = $('#tds_member_id').val(),
                    maxTds = parseFloat($('#modal_tds_amount').attr('max'));
                if (amt <= 0 || isNaN(amt)) {
                    alert("Amount must be > 0");
                    return;
                }
                if (amt > maxTds + 0.1) {
                    alert("Cannot pay more than left TDS!");
                    return;
                }

                $('#iframeTitle').text('TDS Voucher');
                $('#debit_iframe').attr('src', 'debit_comission.php?amount=' + amt + '&paid_to=' + encodeURIComponent(memId) + '&is_tds=1');
                new bootstrap.Modal(document.getElementById('debitIframeModal')).show();
            });

            window.addEventListener('message', function(event) {
                try {
                    let data = JSON.parse(event.data);
                    if (data.status === 'comm_voucher_created') {
                        bootstrap.Modal.getInstance(document.getElementById('debitIframeModal'))?.hide();
                        $('#generated_comm_dv_no').val(data.dv_no);
                        $('#dv_no_display').text(data.dv_no);
                        $('#btn_create_debit').hide();
                        $('#dv_status_msg, #btn_save_paid_comm').fadeIn();
                        $('#modal_pay_amount').attr('readonly', true);
                    } else if (data.status === 'tds_voucher_created') {
                        bootstrap.Modal.getInstance(document.getElementById('debitIframeModal'))?.hide();
                        $('#generated_tds_dv_no').val(data.dv_no);
                        $('#tds_dv_display').text(data.dv_no);
                        $('#btn_create_tds_voucher').hide();
                        $('#tds_status_msg, #btn_save_tds').fadeIn();
                        $('#modal_tds_amount').attr('readonly', true);
                    }
                } catch (e) {}
            });

            // ==========================================
            // 🔥 EDITED: EDIT MODE TOGGLE & LOOP FIX
            // ==========================================
            let isEditMode = false;
            let lastFetchedPb = ""; // 🔥 Yahan passbook save hoga taki loop na bane

            $('#editModeToggle').change(function() {
                isEditMode = $(this).is(':checked');

                if (isEditMode) {
                    $('#btn_save_structure').hide();
                    $('#btn_update_structure').show().removeClass('d-none');
                    $('input[name="passbook_no"]').attr('placeholder', 'Enter Passbook to Edit...').css('border', '2px solid red');
                } else {
                    $('#btn_save_structure').show();
                    $('#btn_update_structure').hide();
                    $('input[name="passbook_no"]').attr('placeholder', '').css('border', '1px solid #0d6efd');
                    $('#old_passbook_no').val('');
                    lastFetchedPb = "";
                    resetRows();
                }
            });

            // 🔥 FIX: Sirf "change" trigger kiya hai, "blur" hata diya gaya taaki double fire na ho.
            $('input[name="passbook_no"]').on('change', function() {
                if (!isEditMode) return;

                let pb_val = $(this).val().trim();
                if (pb_val.length < 1) return;
                if (pb_val === lastFetchedPb) return; // Agar same hai to dobara hit mat karo

                $.post('', {
                    action: 'fetch_commission_data',
                    pb_no: pb_val
                }, function(res) {
                    try {
                        let json = JSON.parse(res);
                        if (json.status === 'success') {

                            lastFetchedPb = pb_val; // Save hit 
                            $('#old_passbook_no').val(pb_val);

                            let commData = json.data;
                            resetRows();

                            let currentMember = null;
                            let startIndex = -1;
                            let endIndex = -1;
                            let chunks = [];

                            for (let i = 0; i < commData.length; i++) {
                                let item = commData[i];
                                let idx = masterDesignations.findIndex(d => d.designation === item.designation);

                                if (currentMember === null) {
                                    currentMember = item.member_id;
                                    startIndex = idx;
                                    endIndex = idx;
                                } else if (currentMember === item.member_id) {
                                    endIndex = idx;
                                } else {
                                    chunks.push({
                                        member: currentMember,
                                        start: startIndex,
                                        end: endIndex
                                    });
                                    currentMember = item.member_id;
                                    startIndex = idx;
                                    endIndex = idx;
                                }
                            }
                            if (currentMember !== null) {
                                chunks.push({
                                    member: currentMember,
                                    start: startIndex,
                                    end: endIndex
                                });
                            }

                            for (let c = 0; c < chunks.length; c++) {
                                let chunk = chunks[c];
                                let $row;

                                if (c === 0) {
                                    $row = $('.commission-row').first();
                                } else {
                                    let $firstRow = $('.commission-row').first();
                                    $firstRow.find('.select2').each(function() {
                                        if ($(this).hasClass('select2-hidden-accessible')) {
                                            $(this).select2('destroy');
                                        }
                                    });
                                    $row = $firstRow.clone();
                                    $firstRow.find('.select2').select2({
                                        width: '100%'
                                    });

                                    $row.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
                                    $row.find('.select2-container').remove();
                                    $row.find('.btn-action-container').html(`<button type="button" class="btn btn-success add-row fw-bold px-3"><i class="mdi mdi-plus fs-5"></i></button><button type="button" class="btn btn-danger remove-row fw-bold px-3"><i class="mdi mdi-minus fs-5"></i></button>`);
                                    $('#dynamic_rows_container').append($row);
                                }

                                let fromId = masterDesignations[chunk.start].id;
                                let toId = masterDesignations[chunk.end].id;
                                let dbComm = commData[chunk.start].commission; // Extract DB Comm (if custom)

                                $row.find('select[name="desig_from[]"]').val(fromId);
                                $row.find('select[name="desig_to[]"]').val(toId);
                                $row.find('select[name="member_id[]"]').val(chunk.member);

                                // Check & trigger custom percentage box if needed
                                let fromText = masterDesignations[chunk.start].designation.toLowerCase();
                                let toText = masterDesignations[chunk.end].designation.toLowerCase();
                                if (fromText.includes('associate member') || fromText.includes('founder member') ||
                                    toText.includes('associate member') || toText.includes('founder member')) {
                                    $row.find('.custom-percent-div').show();
                                    $row.find('.to-col').removeClass('col-md-3').addClass('col-md-2');
                                    $row.find('.mem-col').removeClass('col-md-4').addClass('col-md-3');
                                    $row.find('.custom-percent-input').val(dbComm);
                                }

                                $row.find('.select2').select2({
                                    width: '100%'
                                });
                            }

                            enforceHierarchy();
                            // 🔥 Removed blocking alert() to prevent UI focus loops
                            console.log("Structure loaded for Edit!");

                        } else {
                            lastFetchedPb = "";
                            alert(json.message);
                            resetRows();
                        }
                    } catch (e) {
                        console.error(e);
                    }
                });
            });

            function resetRows() {
                let $first = $('.commission-row').first();
                $('.commission-row').not(':first').remove();

                $first.find('select, input').val('');
                $first.find('select').trigger('change');

                $first.find('.custom-percent-div').hide();
                $first.find('.to-col').removeClass('col-md-2').addClass('col-md-3');
                $first.find('.mem-col').removeClass('col-md-3').addClass('col-md-4');

                enforceHierarchy();
            }

        });
    </script>
</body>

</html>