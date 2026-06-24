<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

// --- 1. DATA FETCHING FOR DATALISTS ---
$ledgerList = $pdo->query("SELECT ledger_code, ledger_name FROM tbl_ledger WHERE ledger_status != 'full' ORDER BY ledger_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$salesTxns = $pdo->query("SELECT transaction_id FROM tbl_sales WHERE status COLLATE utf8mb4_general_ci NOT IN ('Cancelled', 'Sold') ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$passbookList = $pdo->query("
    SELECT DISTINCT rv.passbook_no 
    FROM receipt_vouchers rv
    JOIN tbl_sales s ON rv.transaction_id COLLATE utf8mb4_general_ci = s.transaction_id COLLATE utf8mb4_general_ci
    WHERE rv.passbook_no != '' 
    AND s.status COLLATE utf8mb4_general_ci NOT IN ('Cancelled', 'Sold')
")->fetchAll(PDO::FETCH_ASSOC);

// --- 2. AUTO GENERATE RV NO ---
$query = $pdo->query("SELECT rv_no FROM receipt_vouchers WHERE rv_no LIKE 'JV/RV/%' ORDER BY id DESC LIMIT 1");
$last_rv = $query->fetchColumn();
$new_rv = $last_rv ? "JV/RV/" . str_pad((int)substr($last_rv, 6) + 1, 6, '0', STR_PAD_LEFT) : "JV/RV/000001";
/* ===================================
   AJAX Logic
=================================== */
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'fetch_txn_details') {
        $query = trim($_POST['search_query']);

        try {
            $stmt = $pdo->prepare("SELECT s.*, c.customer_name, pp.plan_type, pp.duration, c.customer_id
                FROM tbl_sales s 
                JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci 
                LEFT JOIN tbl_payment_plans pp ON s.transaction_id COLLATE utf8mb4_general_ci = pp.transaction_id COLLATE utf8mb4_general_ci
                WHERE s.transaction_id COLLATE utf8mb4_general_ci = ? 
                OR s.transaction_id COLLATE utf8mb4_general_ci = (
                    SELECT transaction_id FROM receipt_vouchers WHERE passbook_no COLLATE utf8mb4_general_ci = ? LIMIT 1
                )");
            $stmt->execute([$query, $query]);
            $sale = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($sale) {
                $tid = $sale['transaction_id'];

                $stmt_pb = $pdo->prepare("SELECT passbook_no FROM receipt_vouchers WHERE transaction_id = ? AND passbook_no != '' LIMIT 1");
                $stmt_pb->execute([$tid]);
                $existing_pb = $stmt_pb->fetchColumn() ?: "";

                // Fetch Payments for all categories
                $st_adm = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Admission'");
                $st_adm->execute([$tid]);
                $paid_adm = (float)($st_adm->fetchColumn() ?: 0);

                $st_enr = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Enrollment'");
                $st_enr->execute([$tid]);
                $paid_enr = (float)($st_enr->fetchColumn() ?: 0);

                $st_alt = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Allotment'");
                $st_alt->execute([$tid]);
                $paid_alt = (float)($st_alt->fetchColumn() ?: 0);

                $st_prm = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Premium'");
                $st_prm->execute([$tid]);
                $paid_prm = (float)($st_prm->fetchColumn() ?: 0);

                $st_pen = $pdo->prepare("SELECT SUM(total_penalty) FROM receipt_vouchers WHERE transaction_id = ?");
                $st_pen->execute([$tid]);
                $total_past_penalty = (float)($st_pen->fetchColumn() ?: 0);

                // 🔥 25% ALLOTMENT CALCULATION LOGIC
                $net_amt = (float)($sale['net_amount'] ?? 0);
                $max_alt = max(0, ($net_amt * 0.25) - 16100);

                $penalty_applicable = false;
                if (!empty($sale['duration']) && !empty($sale['booking_date'])) {
                    $booking = new DateTime($sale['booking_date']);
                    $today = new DateTime();
                    $duration_str = strtolower(trim($sale['duration']));
                    $plan_type = strtolower(trim($sale['plan_type'] ?? ''));

                    preg_match('/(\d+)/', $duration_str, $matches);
                    $allowed_time = isset($matches[1]) ? (int)$matches[1] : 0;

                    if ($allowed_time > 0 && $today > $booking) {
                        $diff = $today->diff($booking);
                        $is_months = (strpos($duration_str, 'month') !== false || $plan_type === 'emi');
                        $is_days = (strpos($duration_str, 'day') !== false || $plan_type === 'schedule');
                        if (!$is_months && !$is_days) {
                            $is_days = true;
                        }

                        if ($is_days) {
                            if ($diff->days > $allowed_time) {
                                $penalty_applicable = true;
                            }
                        } elseif ($is_months) {
                            $months_passed = ($diff->y * 12) + $diff->m;
                            if ($months_passed > $allowed_time) {
                                $penalty_applicable = true;
                            }
                        }
                    }
                }

                // 🔥 MAIN FIX: JSON me 'sale_status' bhejna
                echo json_encode([
                    'status' => 'success',
                    'data' => $sale,
                    'sale_status' => strtoupper(trim($sale['status'] ?? '')), // YAHAN SE STATUS JAYEGA JS ME
                    'paid_sum' => ($paid_adm + $paid_enr + $paid_alt + $paid_prm),
                    'total_past_penalty' => $total_past_penalty,
                    'existing_passbook' => $existing_pb,
                    'penalty_applicable' => $penalty_applicable,
                    'waterfall' => [
                        'paid_admission' => $paid_adm,
                        'rem_admission' => max(0, 1100 - $paid_adm),
                        'paid_enrollment' => $paid_enr,
                        'rem_enrollment' => max(0, 15000 - $paid_enr),
                        'paid_allotment' => $paid_alt,
                        'rem_allotment' => max(0, $max_alt - $paid_alt),
                        'paid_premium' => $paid_prm
                    ],
                    'booking_date' => $sale['booking_date']
                ]);
            } else {
                echo json_encode(['status' => 'error', 'msg' => 'Record Not Found for: ' . $query]);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
        exit;
    }


    if ($_POST['action'] === 'check_receipt_no') {
        $val = trim($_POST['receipt_val']);
        $type = $_POST['type'];
        $col = ($type === 'Admission') ? 'adm_receipt_no' : 'enr_receipt_no';
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE $col = ?");
        $stmt->execute([$val]);
        echo json_encode(['exists' => ($stmt->fetchColumn() > 0)]);
        exit;
    }

    if ($_POST['action'] === 'check_cashback') {
        $date = $_POST['date'];
        $amt = (float)$_POST['amount'];
        $stmt = $pdo->prepare("SELECT cashback_percent FROM cashback_offers WHERE ? BETWEEN offer_from AND offer_to AND ? BETWEEN amount_from AND amount_to LIMIT 1");
        $stmt->execute([$date, $amt]);
        echo json_encode(['cashback_percent' => $stmt->fetchColumn() ?: 0]);
        exit;
    }

    if($_POST['action'] === 'check_passbook_no'){
        $val = trim($_POST['passbook_val']);
        // Hum check kar rahe hain ki kya ye passbook kisi aur ko di ja chuki hai?
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE passbook_no = ? AND passbook_no != ''");
        $stmt->execute([$val]);
        echo json_encode(['exists' => ($stmt->fetchColumn() > 0)]);
        exit;
    }
}

/* ===================================
   SAVE RECEIPT VOUCHER (Cash & Cashback separated + Premium Logic)
=================================== */
$trigger_commission_modal = false;
$newly_assigned_pb = '';

if (isset($_POST['save'])) {
    $txn_id = $_POST['transaction_id'] ?? '';
    $cash_amount = (float)($_POST['actual_paid'] ?? 0);
    $claimed_cb = (float)($_POST['claimed_cb_amount'] ?? 0);
    $total_power = $cash_amount + $claimed_cb;
    
    // Capture the submitted passbook number
    $submitted_pb_no = trim($_POST['passbook_no'] ?? '');

    if (empty($txn_id) || $total_power <= 0) {
        echo "<script>alert('Error: Transaction ID or Amount is missing.');</script>";
    } else {
        try {
            $pdo->beginTransaction();

            // 🔥 CHECK IF PASSBOOK IS NEW FOR THIS TRANSACTION
            $stmt_check_pb = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE transaction_id = ? AND passbook_no = ? AND passbook_no != ''");
            $stmt_check_pb->execute([$txn_id, $submitted_pb_no]);
            $pb_exists_before = $stmt_check_pb->fetchColumn();

            if (!empty($submitted_pb_no) && $pb_exists_before == 0) {
                // Set flags to trigger the modal!
                $trigger_commission_modal = true;
                $newly_assigned_pb = $submitted_pb_no;
            }

            // 1. Net Amount aur 25% threshold nikalna
            $stmt_net = $pdo->prepare("SELECT net_amount FROM tbl_sales WHERE transaction_id = ?");
            $stmt_net->execute([$txn_id]);
            $net_amt = (float)($stmt_net->fetchColumn() ?: 0);
            $threshold_25 = $net_amt * 0.25;

            // 2. Waterfall history check
            $st_h = $pdo->prepare("SELECT 
                (SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Admission') as paid_adm,
                (SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Enrollment') as paid_enr,
                (SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Allotment') as paid_alt
            ");
            $st_h->execute([$txn_id, $txn_id, $txn_id]);
            $hist = $st_h->fetch(PDO::FETCH_ASSOC);

            $already_adm = (float)($hist['paid_adm'] ?? 0);
            $already_enr = (float)($hist['paid_enr'] ?? 0);
            $already_alt = (float)($hist['paid_alt'] ?? 0);

            // 3. Receipt No (RV) Management: RV Number same rahega
            $rv_no_cash = $_POST['rv_no'];
            $enr_recp_cash = $_POST['enr_receipt_no'] ?? '';
            $enr_recp_cb = $enr_recp_cash;

            if ($cash_amount > 0 && $claimed_cb > 0 && !empty($enr_recp_cash)) {
                if (preg_match('/(\d+)$/', $enr_recp_cash, $matches)) {
                    $num = (int)$matches[1];
                    $len = strlen($matches[1]);
                    $new_num = str_pad($num + 1, $len, '0', STR_PAD_LEFT);
                    $enr_recp_cb = preg_replace('/(\d+)$/', $new_num, $enr_recp_cash);
                } else {
                    $enr_recp_cb = $enr_recp_cash . '-CB'; 
                }
            }

            // --- HELPER FUNCTION: Waterfall Bharne Ke Liye ---
            function processWaterfall($pdo, $power, $is_cb, $rv_no, $enr_no, $txn_id, &$already_adm, &$already_enr, &$already_alt, $post, $threshold_25)
            {
                $remaining = $power;
                $penalty_applied = false;

                if ($already_adm < 1100 && $remaining > 0) {
                    $gap = 1100 - $already_adm;
                    $split = min($remaining, $gap);
                    insertVoucherRowExtended($pdo, $split, $is_cb, 'Admission', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb);
                    $penalty_applied = true; 
                    $remaining -= $split;
                    $already_adm += $split;
                }

                if ($already_enr < 15000 && $remaining > 0) {
                    $gap = 15000 - $already_enr;
                    $split = min($remaining, $gap);
                    insertVoucherRowExtended($pdo, $split, $is_cb, 'Enrollment', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb);
                    $penalty_applied = true;
                    $remaining -= $split;
                    $already_enr += $split;
                }

                $max_alt = max(0, $threshold_25 - 16100); 
                if ($already_alt < $max_alt && $remaining > 0) {
                    $gap = $max_alt - $already_alt;
                    $split = min($remaining, $gap);
                    insertVoucherRowExtended($pdo, $split, $is_cb, 'Allotment', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb);
                    $penalty_applied = true;
                    $remaining -= $split;
                    $already_alt += $split;
                }

                if ($remaining > 0) {
                    insertVoucherRowExtended($pdo, $remaining, $is_cb, 'Premium', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb);
                }
            }

            if ($cash_amount > 0) processWaterfall($pdo, $cash_amount, false, $rv_no_cash, $enr_recp_cash, $txn_id, $already_adm, $already_enr, $already_alt, $_POST, $threshold_25);
            if ($claimed_cb > 0) processWaterfall($pdo, $claimed_cb, true, $rv_no_cash, $enr_recp_cb, $txn_id, $already_adm, $already_enr, $already_alt, $_POST, $threshold_25);

            checkAndUpdateSoldStatus($pdo, $txn_id);

           // 🌟 PASSBOOK BACKFILL LOGIC
            if (!empty($submitted_pb_no)) {
                $stmt_backfill = $pdo->prepare("UPDATE receipt_vouchers SET passbook_no = ? WHERE transaction_id = ? AND (passbook_no IS NULL OR passbook_no = '')");
                $stmt_backfill->execute([$submitted_pb_no, $txn_id]);
            }

            $pdo->commit();
            
            // 🔥 ALERT DIKHAO MAGAR REDIRECT MAT KARO (Javascript modal handle karega)
            if ($trigger_commission_modal) {
                echo "<script>
                        // 🔥 FIX: Page Refresh par Form Resubmission rokne ka Jadu
                        if (window.history.replaceState) {
                            window.history.replaceState(null, null, window.location.href);
                        }
                        
                        alert('Voucher Saved! Please Assign Commission Structure for Passbook: {$newly_assigned_pb}.');
                      </script>";
            } else {
                echo "<script>alert('Voucher Saved Successfully!'); window.location.href='recp_voucher.php';</script>";
                exit();
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo "<script>alert('Critical Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

// 📌 NAYA HELPER FUNCTION: Smart Insert ke liye
function insertVoucherRowExtended($pdo, $amount, $is_cb, $type, $post, $rv_no, $enr_no, $apply_penalty)
{
    // Agar Cashback ki entry hai, toh Cash=0 aur CB=amount. Warna ulta.
    $cash = $is_cb ? 0 : $amount;
    $cb = $is_cb ? $amount : 0;

    $cb_perc = $is_cb ? (float)($post['cashback_percent'] ?? 0) : 0;

    // Penalty sirf Cash ke pehle split me lagegi. Cashback me humesha 0.
    $pen_perc = $apply_penalty ? (float)($post['penalty_perc'] ?? 0) : 0;
    $pen_rs = $apply_penalty ? (float)($post['penalty_rs'] ?? 0) : 0;
    $total_penalty = $apply_penalty ? (float)($post['total_penalty'] ?? 0) : 0;

    $sql = "INSERT INTO receipt_vouchers (
        rv_no, voucher_date, head_of_account, transaction_id, passbook_no, 
        customer_id, actual_paid, penalty_percent, penalty_rs, total_penalty, 
        cashback_percent, cashback_amount, fees_type, adm_receipt_no, 
        enr_receipt_no, payment_mode, cheque_no, cheque_date, cheque_bank, 
        utr_no, transfer_type, company_bank, amount_words, remarks, cashier_signature
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $rv_no,
        ($post['voucher_date'] ?? ''),
        ($post['head_of_account'] ?? ''),
        ($post['transaction_id'] ?? ''),
        (!empty($post['passbook_no']) ? $post['passbook_no'] : null),
        ($post['customer_id'] ?? ''),
        $cash,
        $pen_perc,
        $pen_rs,
        $total_penalty,
        $cb_perc,
        $cb,
        $type,
        (!empty($post['adm_receipt_no']) ? $post['adm_receipt_no'] : null),
        (!empty($enr_no) ? $enr_no : null), // 🔥 Naya ENR Number Pass Kiya
        ($post['payment_mode'] ?? ''),
        (!empty($post['cheque_no']) ? $post['cheque_no'] : null),
        (!empty($post['cheque_date']) ? $post['cheque_date'] : null),
        (!empty($post['cheque_bank']) ? $post['cheque_bank'] : null),
        (!empty($post['utr_no']) ? $post['utr_no'] : null),
        (!empty($post['transfer_type']) ? $post['transfer_type'] : null),
        (!empty($post['company_bank']) ? $post['company_bank'] : null),
        ($post['amount_words'] ?? ''),
        ($post['remarks'] ?? ''),
        ($post['cashier_signature'] ?? '')
    ]);
}

// 🔥 AUTO-SOLD CHECKER FUNCTION
function checkAndUpdateSoldStatus($pdo, $txn_id)
{
    $stmt1 = $pdo->prepare("SELECT net_amount FROM tbl_sales WHERE transaction_id = ? LIMIT 1");
    $stmt1->execute([$txn_id]);
    $sale_net_amt = (float)($stmt1->fetchColumn() ?: 0);

    if ($sale_net_amt > 0) {
        $stmt2 = $pdo->prepare("
            SELECT 
                SUM(actual_paid + cashback_amount) as total_paid, 
                SUM(total_penalty) as total_penalty_charged 
            FROM receipt_vouchers 
            WHERE transaction_id = ?
        ");
        $stmt2->execute([$txn_id]);
        $rv_data = $stmt2->fetch(PDO::FETCH_ASSOC);

        $total_paid = (float)($rv_data['total_paid'] ?? 0);
        $total_penalties = (float)($rv_data['total_penalty_charged'] ?? 0);
        $target_amount = $sale_net_amt + $total_penalties;
        $balance_left = $target_amount - $total_paid;

        if ($balance_left <= 0.01) {
            $stmt3 = $pdo->prepare("UPDATE tbl_sales SET status = 'Sold' WHERE transaction_id = ?");
            $stmt3->execute([$txn_id]);
            $stmt4 = $pdo->prepare("UPDATE tbl_plots SET status = 'Sold' WHERE transaction_id = ?");
            $stmt4->execute([$txn_id]);
        }
    }
}

// DELETE ACTION
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt_check = $pdo->prepare("SELECT rv_no, transaction_id, fees_type FROM receipt_vouchers WHERE id = ?");
    $stmt_check->execute([$del_id]);
    $target = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($target) {
        $rv = $target['rv_no'];
        $txn = $target['transaction_id'];

        try {
            $pdo->beginTransaction();
            if ($target['fees_type'] === 'Admission') {
                $del_query = "DELETE FROM receipt_vouchers WHERE rv_no = ? AND transaction_id = ? AND fees_type = 'Admission'";
            } else {
                // Ab premium bhi isme shamil hai delete hone ke liye
                $del_query = "DELETE FROM receipt_vouchers WHERE rv_no = ? AND transaction_id = ? AND fees_type IN ('Enrollment', 'Allotment', 'Premium')";
            }

            $stmt_del = $pdo->prepare($del_query);
            $stmt_del->execute([$rv, $txn]);

            $stmt_revert_sales = $pdo->prepare("UPDATE tbl_sales SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'");
            $stmt_revert_sales->execute([$txn]);

            $stmt_revert_plots = $pdo->prepare("UPDATE tbl_plots SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'");
            $stmt_revert_plots->execute([$txn]);

            $pdo->commit();
            echo "<script>alert('Voucher Deleted Successfully!'); window.location.href='recp_voucher.php';</script>";
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Error in Deleting: " . addslashes($e->getMessage()) . "');</script>";
        }
    } else {
        echo "<script>alert('Record not found!'); window.location.href='recp_voucher.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Sales Smart Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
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

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>

                <div class="main-panel col-10">
                    <div class="content-wrapper p-4">
                        <div class="card shadow p-4">
                            <h4 class="text-center fw-bold text-primary">RECEIPT VOUCHER ENTRY</h4>
                            <hr>
                            <form method="post" id="rvForm">
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="fw-bold small">Serial No.</label><input type="text" name="rv_no" class="form-control readonly-field" value="<?= $new_rv ?>" readonly></div>
                                    <div class="col-md-3"><label class="fw-bold small">Date</label><input type="date" name="voucher_date" id="v_date" value="<?= date('Y-m-d') ?>" class="form-control"></div>
                                    <div class="col-md-3">
                                        <label class="fw-bold small">Head of Account</label>
                                        <select name="head_of_account" class="form-select" required>
                                            <option value="JV/076/26" selected>Prospective Customers</option>
                                            <?php foreach ($ledgerList as $l) if ($l['ledger_code'] !== 'JV/076/26') echo "<option value='{$l['ledger_code']}'>{$l['ledger_name']}</option>"; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="fw-bold text-primary small">Search Txn ID / Passbook</label>
                                        <input type="text" id="txn_search_input" name="search_query" list="combinedList" class="form-control border-primary" placeholder="Type here...">
                                        <datalist id="combinedList">
                                            <?php foreach ($salesTxns as $s) echo "<option value='{$s['transaction_id']}'>Txn ID</option>"; ?>
                                            <?php foreach ($passbookList as $p) echo "<option value='{$p['passbook_no']}'>Passbook</option>"; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div id="dynamic_section" style="display:none;" class="mt-4 border-top pt-4">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="small fw-bold">Received From</label>
                                            <input type="text" id="customer_name_display" class="form-control readonly-field" readonly>
                                            <input type="hidden" name="customer_id" id="customer_id_hidden">
                                            <input type="hidden" name="transaction_id" id="transaction_id_hidden">
                                        </div>
                                        <div class="col-md-3"><label class="small fw-bold">Total Unit Cost</label><input type="text" id="net_amt_display" class="form-control readonly-field" readonly></div>
                                        <div class="col-md-3"><label class="small fw-bold text-primary">Total Down Payment</label><input type="text" id="total_paid_display" class="form-control readonly-field text-primary" readonly></div>
                                        <div class="col-md-3"><label class="small fw-bold text-danger">Total Due Amount</label><input type="text" id="left_amt_display" class="form-control text-danger readonly-field" readonly></div>
                                    </div>

                                    <div id="penalty_row" class="row mt-3 p-2 rounded bg-danger-subtle" style="display:none;">
                                        <div class="col-md-4"><label class="small fw-bold">Penalty (%)</label><input type="number" id="pen_perc" name="penalty_perc" class="form-control" value="0"></div>
                                        <div class="col-md-4"><label class="small fw-bold">Penalty (₹)</label><input type="number" id="pen_rs" name="penalty_rs" class="form-control" value="0"></div>
                                        <div class="col-md-4"><label class="small fw-bold">Total Deduction</label><input type="text" id="total_penalty_display" name="total_penalty" class="form-control readonly-field" value="0" readonly></div>
                                    </div>

                                    <div id="claimed_cb_alert" class="row mt-3 mx-1 p-2 border rounded bg-success-subtle" style="display:none;">
                                        <div class="col-12 d-flex align-items-center justify-content-between">
                                            <span class="fw-bold text-success"><i class="mdi mdi-check-circle"></i> Cashback Claimed & Applied!</span>
                                            <span class="fw-bold text-success fs-5">₹<span id="claimed_cb_amt_span">0</span></span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="claimed_cb_amount" id="claimed_cb_amount" value="0">

                                    <div id="live_cashback_row" class="row mt-3 p-2 rounded bg-warning-subtle" style="display:none;">
                                        <div class="col-md-5"><label class="small fw-bold text-dark">Live Offer Cashback (%)</label><input type="text" id="cb_perc_display" name="cashback_percent" class="form-control border-warning"></div>
                                        <div class="col-md-5"><label class="small fw-bold text-dark">Cashback Amount (Earned)</label><input type="text" id="cb_amt_display" name="cashback_amount" class="form-control readonly-field border-warning" readonly></div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-dark w-100 fw-bold" id="btn_open_cb_modal" style="height: 45px;">Apply Now</button>
                                        </div>
                                    </div>

                                    <div class="row g-3 mt-2">
                                        <div class="col-md-4" id="adm_recp_container" style="display:none;">
                                            <label class="small fw-bold text-success">Admission Receipt No.</label>
                                            <input type="text" name="adm_receipt_no" id="adm_receipt_no" class="form-control border-success receipt-check" data-type="Admission">
                                            <span id="adm_status" class="receipt-status"></span>
                                        </div>

                                        <div class="col-md-4" id="enr_recp_container" style="display:none;">
                                            <label class="small fw-bold text-success">Receipt No.</label>
                                            <input type="text" name="enr_receipt_no" id="enr_receipt_no" class="form-control border-success receipt-check" data-type="Enrollment">
                                            <span id="enr_status" class="receipt-status"></span>
                                        </div>
                                        <div class="col-md-4" id="passbook_container" style="display:none;">
                                            <label class="small fw-bold text-primary">Passbook No.</label>
                                            <input type="text" name="passbook_no" id="passbook_no_input" class="form-control border-primary">
                                            <span id="pb_status" class="receipt-status"></span>
                                        </div>
                                    </div>

                                    <div class="row mt-4 bg-white p-3 border rounded shadow-sm mx-1 mb-3">
                                        <h6 class="fw-bold text-secondary">Fee Category Verification</h6>
                                        <div class="col-md-3">
                                            <div class="form-check"><input class="form-check-input fee-check" type="checkbox" name="fees[]" value="Admission" id="chk_adm"><label class="form-check-label" for="chk_adm">Admission Fee (₹1100)</label></div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-check"><input class="form-check-input fee-check" type="checkbox" name="fees[]" value="Enrollment" id="chk_enr"><label class="form-check-label" for="chk_enr">Enrollment Amount(₹15k)</label></div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-check"><input class="form-check-input fee-check" type="checkbox" name="fees[]" value="Allotment" id="chk_alt"><label class="form-check-label" for="chk_alt">Allotment Amount</label></div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-check"><input class="form-check-input fee-check" type="checkbox" name="fees[]" value="Premium" id="chk_prm"><label class="form-check-label text-primary" for="chk_prm">Premium Amount (>25%)</label></div>
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-3">
                                            <label class="small fw-bold">Payment Mode</label>
                                            <select name="payment_mode" id="payment_mode" class="form-select" required>
                                                <option value="Cash">Cash</option>
                                                <option value="Cheque">Cheque</option>
                                                <option value="Bank Transfer">Bank Transfer</option>
                                            </select>
                                        </div>
                                        <div class="col-md-9" id="cheque_details" style="display:none;">
                                            <div class="row">
                                                <div class="col-md-4"><label class="small fw-bold">Cheque No.</label><input type="text" name="cheque_no" class="form-control"></div>
                                                <div class="col-md-4"><label class="small fw-bold">Date</label><input type="date" name="cheque_date" class="form-control"></div>
                                                <div class="col-md-4"><label class="small fw-bold">Bank Name</label><input type="text" name="cheque_bank" class="form-control"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-9" id="bank_details" style="display:none;">
                                            <div class="row">
                                                <div class="col-md-4"><label class="small fw-bold">UTR / Txn ID</label><input type="text" name="utr_no" class="form-control"></div>
                                                <div class="col-md-4">
                                                    <label class="small fw-bold">Type</label>
                                                    <select name="transfer_type" class="form-select">
                                                        <option>UPI</option>
                                                        <option>NEFT</option>
                                                        <option>IMPS</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4"><label class="small fw-bold">To Company Bank</label>
                                                    <select name="company_bank" class="form-select">
                                                        <option value="">Select Bank</option>
                                                        <?php
                                                        $customers = $pdo->query("SELECT Distinct bank_name FROM tbl_bank_details where member_id='JV000001' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                                                        foreach ($customers as $row): echo "<option value='{$row['bank_name']}'>{$row['bank_name']}</option>";
                                                        endforeach;
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-4"><label class="fw-bold">Amount to Pay</label><input type="number" name="actual_paid" id="amount_input" class="form-control form-control-lg border-success" required></div>
                                        <div class="col-md-8"><label class="fw-bold">Amount in Words</label><input type="text" name="amount_words" id="amount_words_display" class="form-control readonly-field" readonly></div>
                                    </div>

                                    <div class="row mt-4 text-center">
                                        <div class="col-md-12" id="txn_status_alert" style="display:none;"></div>
                                        <div class="col-md-3 mx-auto" id="save_btn_container">
                                            <button type="submit" name="save" class="btn btn-primary btn-lg w-100 shadow fw-bold">SAVE RECEIPT VOUCHER</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card shadow p-4 col-11 overflow-auto mx-auto mb-5">
                        <div class="page-title fw-bold mb-3">Receipt Voucher List</div>
                        <table id="receiptTable" class="table table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th class="text-dark">Sr No.</th>
                                    <th class="text-dark">Action</th>
                                    <th class="text-dark">Serial No</th>
                                    <th class="text-dark">Receipt No</th>
                                    <th class="text-dark">PB No</th>
                                    <th class="text-dark">Transaction Id</th>
                                    <th class="text-dark">Head Of Account</th>
                                    <th class="text-dark">Date</th>
                                    <th class="text-dark">Received From</th>
                                    <th class="text-dark">Amount</th>
                                    <th class="text-dark">Payment Mode</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $i = 1;
                                $res = $pdo->query("
        SELECT 
            MAX(dv.id) AS id,
            dv.rv_no,
            dv.passbook_no,
            dv.transaction_id,
            dv.voucher_date,
            dv.payment_mode,
            GROUP_CONCAT(DISTINCT dv.fees_type SEPARATOR ' & ') AS fees_type,
            MAX(dv.adm_receipt_no) AS adm_receipt_no,
            MAX(dv.enr_receipt_no) AS enr_receipt_no,
            SUM(dv.actual_paid) AS actual_paid,
            tl.ledger_name AS head_of_account_name,
            
            CASE
                WHEN dv.customer_id LIKE 'JV/LO%' THEN (SELECT land_owner_name FROM tbl_landowner WHERE land_owner_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'JV/AG%' THEN (SELECT full_name FROM agent_regist WHERE agent_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'ABM/%' THEN (SELECT m_name FROM tbl_regist WHERE mem_sid COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'ABA/%' THEN (SELECT full_name FROM adm_regist WHERE member_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'JV/VD/%' THEN (SELECT full_name FROM vendor_regist WHERE vendor_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'CUST%' THEN (SELECT customer_name FROM customer_details WHERE customer_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                ELSE dv.customer_id
            END AS receiver_name

        FROM receipt_vouchers dv
        LEFT JOIN tbl_ledger tl ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci 
        
        -- 🔥 NAYA FILTER: Sirf wahi rows dikhayega jisme cash pay hua ho (Cashback wali rows skip ho jayengi)
        WHERE dv.actual_paid > 0
        
        GROUP BY 
            dv.rv_no, 
            dv.passbook_no, 
            dv.transaction_id, 
            dv.voucher_date, 
            dv.payment_mode, 
            dv.customer_id, 
            tl.ledger_name,
            CASE WHEN dv.fees_type = 'Admission' THEN 'Admission' ELSE 'Merged_Rest' END
            
        ORDER BY MAX(dv.id) DESC
    ");

                                while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
                                ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td>
                                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm">Delete</a>
                                            <?php $encrypted_amt = base64_encode(json_encode(['amt' => $row['actual_paid'], 'key' => 'janki123'])); ?>
                                            <a href="print_rv.php?id=<?= $row['id'] ?>&amt=<?= urlencode($encrypted_amt) ?>" target="_blank" class="btn btn-success btn-sm">Print</a>
                                        </td>
                                         <td><?= $row['rv_no'] ?></td>
                                        <td>
                                            <?php
                                            if ($row['fees_type'] == 'Admission') {
                                                echo $row['adm_receipt_no'];
                                            } else {
                                                echo $row['enr_receipt_no'];
                                            }
                                            ?>
                                        </td>
                                        <td><?= $row['passbook_no'] ?></td>
                                        <td><?= $row['transaction_id'] ?></td>
                                        <td><?= $row['head_of_account_name'] ?></td>
                                        <td><?= $row['voucher_date'] ?></td>
                                        <td><?= $row['receiver_name'] ?></td>
                                        <td class="fw-bold text-success">₹<?= number_format($row['actual_paid'], 2) ?></td>
                                        <td><?= $row['payment_mode'] ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php include "adminfooter.php"; ?>
        </div>
    </div>

    <div class="modal fade" id="cashbackIframeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-xl" role="document" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Cashback Settlement (Debit Voucher)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);">
                    <iframe id="cb_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe>
                </div>
            </div>
        </div>
    </div>

   <div class="modal fade" id="structureIframeModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-lg modal-xl" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">⚠️ MANDATORY: Assign Commission Structure</h5>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);">
                    <iframe id="structure_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="modal_trigger_flag" value="<?php echo (isset($trigger_commission_modal) && $trigger_commission_modal) ? 'yes' : 'no'; ?>">
    <input type="hidden" id="modal_pb_val" value="<?php echo isset($newly_assigned_pb) ? htmlspecialchars($newly_assigned_pb, ENT_QUOTES) : ''; ?>">

    <!-- search box for options-->
            <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
            <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
            <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
            <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

            <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
            <!-- endinject -->
            <!-- Plugin js for this page -->
            <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
            <script src="../resources/vendors/select2/select2.min.js"></script>
            <!-- End plugin js for this page -->
            <!-- Plugin js for this page -->
            <script src="../resources/vendors/chart.js/Chart.min.js"></script>
            <script src="../resources/vendors/datatables.net/jquery.dataTables.js"></script>
            <script src="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.js"></script>
            <script src="../resources/js/dataTables.select.min.js"></script>
            <script src="../resources/js/custom.js"></script>
            <!-- End plugin js for this page -->
            <script src="../resources/vendors/moment/moment.min.js"></script>
            <script src="../resources/vendors/fullcalendar/fullcalendar.min.js"></script>

            <!-- inject:js -->
            <script src="../resources/js/off-canvas.js"></script>
            <script src="../resources/js/hoverable-collapse.js"></script>
            <script src="../resources/js/template.js"></script>
            <script src="../resources/js/settings.js"></script>
            <script src="../resources/js/todolist.js"></script>

            <script src="../resources/js/calendar.js"></script>
            <script src="../resources/js/tabs.js"></script>

            <!-- endinject -->
            <!-- Custom js for this page-->
            <script src="../resources/js/dashboard.js"></script>
            <script src="../resources/js/Chart.roundedBarCharts.js"></script>
            <!-- End custom js for this page-->
            <!-- Custom js for this page-->
            <script src="../resources/js/file-upload.js"></script>
            <script src="../resources/js/typeahead.js"></script>
            <script src="../resources/js/select2.js"></script>
            <!-- End custom js for this page-->

            <!-- plugin js for this page -->
            <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
            <script src="../resources/vendors/quill/quill.min.js"></script>
            <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
            <script src="../resources/js/editorDemo.js"></script>

            <!-- Custom js for this page-->
            <script src="../resources/js/data-table.js"></script>

    <!-- //<script src="https://code.jquery.com/jquery-3.7.0.js"></script> -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script>
        $(document).ready(function() {

            var table = $('#receiptTable').DataTable({
                dom: 'Bfrtip',
                pageLength: 10,

                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',

                    // 👇 Yahan file name set karo
                    filename: function() {
                        return "RV's_Details_" +
                            new Date().toLocaleString('default', {
                                month: 'long'
                            }).toLowerCase();
                    },

                    exportOptions: {

                        // 👇 Action column remove (last column)
                        columns: function(idx, data, node) {
                            var header = $('#receiptTable thead th').eq(idx).text().trim().toLowerCase();
                            return header !== "action";
                        },

                        modifier: {
                            page: 'all' // 🔥 IMPORTANT → export all pages
                        },

                        format: {

                            body: function(data, row, column, node) {

                                // If image present
                                if ($(node).find("img").length > 0) {
                                    return "Available on Website";
                                }

                                // If link present
                                if ($(node).find("a").length > 0) {
                                    return "Available on Website";
                                }

                                // If empty
                                if ($(node).text().trim() === "") {
                                    return "No Files";
                                }

                                return $(node).text().trim();
                            }
                        }
                    }
                }]
            });

        });
    </script>

    

    <script>
        let txnData = {
            totalNet: 0,
            totalPaid: 0,
            totalPastPen: 0
        };

        function updateLiveBalance() {
            if (!txnData.totalNet) return;
            let currentPen = parseFloat($('#total_penalty_display').val()) || 0;
            let currentPaid = parseFloat($('#amount_input').val()) || 0;
            let claimedCb = parseFloat($('#claimed_cb_amount').val()) || 0;

            let displayPaid = txnData.totalPaid + currentPaid + claimedCb;
            $('#total_paid_display').val(displayPaid.toFixed(2));

            let displayLeft = (txnData.totalNet + txnData.totalPastPen + currentPen) - (displayPaid - 1100);
            $('#left_amt_display').val(displayLeft.toFixed(2));
        }

        $(document).ready(function() {
            
           // ==========================================
            // 🔥 FIX 1: Search Triggering Logic
            // ==========================================
            
            // Jab koi Enter dabata hai
            $('#txn_search_input').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault(); // Form submit rokna
                    
                    let val = $(this).val().trim();
                    //console.log("👉 ENTER Dabaya! Value hai:", val); // DEBUG
                    
                    if (val.length >= 5) { 
                        //console.log("🚀 Enter wale if condition me ghus gaya. Calling fetchTransactionDetails...");
                        fetchTransactionDetails(val); 
                    } else {
                        //console.log("❌ Enter dabaya par Value 5 akshar se choti hai.");
                    }
                    return false;
                }
            });

            // Jab koi Datalist se select karta hai (Bina enter dabaye)
            $('#txn_search_input').on('input', function() {
                let val = $(this).val().trim();
                
                // Datalist me se matching item dhoondna
                let isDatalistSelection = false;
                $('#combinedList option').each(function() {
                    if ($(this).val() === val) { isDatalistSelection = true; return false; }
                });

                if(isDatalistSelection && val.length >= 1) {
                    //console.log("👉 Datalist se select kiya! Value hai:", val); // DEBUG
                    fetchTransactionDetails(val);
                }
            });

            // Agar koi paste karke seedha bahar click kar de
            $('#txn_search_input').on('change', function() {
                let val = $(this).val().trim();
                //console.log("👉 Bahar Click kiya (Change Event)! Value hai:", val); // DEBUG
                
                if (val.length >= 1) { 
                    fetchTransactionDetails(val); 
                }
            });

            // ==========================================
            // 🔥 FIX 2: AJAX Fetching & Rendering Logic
            // ==========================================
            function fetchTransactionDetails(val) {
                //console.log("📡 AJAX Request bheji ja rahi hai... Value:", val); // DEBUG
                
                $.post('', {
                    action: 'fetch_txn_details',
                    search_query: val
                }, function(res) {
                    //console.log("✅ AJAX Response Aagaya!"); // DEBUG
                    try {
                        let json = JSON.parse(res);
                        //console.log("📦 Parsed JSON Data:", json); // DEBUG
                        
                        if (json.status === 'success') {
                            
                            // 1. Sabse pehle Data bharo taaki user dekh sake kiska account hai
                            $('#customer_name_display').val(json.data.customer_name);
                            $('#customer_id_hidden').val(json.data.customer_id);
                            $('#transaction_id_hidden').val(json.data.transaction_id);

                            txnData.totalNet = parseFloat(json.data.net_amount) || 0;
                            txnData.totalPaid = parseFloat(json.paid_sum) || 0;
                            txnData.totalPastPen = parseFloat(json.total_past_penalty) || 0;

                            $('#net_amt_display').val(txnData.totalNet.toFixed(2));

                            $('#claimed_cb_amount').val(0);
                            $('#claimed_cb_alert').hide();
                            $('#live_cashback_row').hide();
                            $('#amount_input').val('');

                            // Checklist Toggle
                            if (parseFloat(json.waterfall.rem_admission) <= 0) $('#chk_adm').closest('.col-md-3').hide();
                            else $('#chk_adm').closest('.col-md-3').show();
                            
                            if (parseFloat(json.waterfall.rem_enrollment) <= 0) $('#chk_enr').closest('.col-md-3').hide();
                            else $('#chk_enr').closest('.col-md-3').show();
                            
                            if (parseFloat(json.waterfall.rem_allotment) <= 0) $('#chk_alt').closest('.col-md-3').hide();
                            else $('#chk_alt').closest('.col-md-3').show();

                            $('#chk_prm').closest('.col-md-3').show();

                            // Passbook Handle
                            if (json.existing_passbook && json.existing_passbook !== "") {
                                $('#passbook_no_input').val(json.existing_passbook).attr('readonly', 'readonly').addClass('readonly-field');
                                $('#passbook_container').show();
                            } else {
                                $('#passbook_no_input').val('').removeAttr('readonly').removeClass('readonly-field');
                                $('#passbook_container').hide();
                            }

                            // Penalty Handle
                            if (json.penalty_applicable) {
                                $('#penalty_row').slideDown();
                            } else {
                                $('#penalty_row').slideUp();
                                $('#pen_perc, #pen_rs, #total_penalty_display').val(0);
                            }

                            updateLiveBalance();
                            
                            //console.log("🎨 Form dikhane wala hai (fadeIn)"); // DEBUG
                            $('#dynamic_section').fadeIn(); // Form ko dikhao

                            // =====================================
                            // 🔥 FIX 3: STATUS CHECK & ALERT LOGIC
                            // =====================================
                            let s_status = json.sale_status ? json.sale_status.toString().trim().toUpperCase() : 'UNKNOWN';
                            //console.log("🔍 Check Status for Alert:", s_status); // DEBUG
                            
                            if(s_status === 'CANCELLED' || s_status === 'CANCEL' || s_status === 'SOLD') {
                                //console.log("🚨 RED ALERT: Transaction Sold ya Cancelled hai!"); // DEBUG
                                
                                // Red Alert Dikhao
                                $('#txn_status_alert').html(`<div class="alert alert-danger shadow-sm border border-danger fw-bold fs-5 py-3">🚫 THIS TRANSACTION IS ${s_status}</div>`).show();
                                
                                // Save Button Chhupao
                                $('#save_btn_container').hide();
                                
                                // Required fields hatakar input disable karo taaki user edit na kar paye
                                $('#amount_input, #payment_mode').prop('required', false);
                                $('#amount_input').prop('disabled', true);
                                
                                alert(`Notice: This Transaction is already ${s_status}!`); // Screen Par Alert
                                
                            } else {
                                //console.log("🟢 NORMAL TRANSACTION: Sab theek hai."); // DEBUG
                                
                                // Normal Transaction ke liye
                                $('#txn_status_alert').hide();
                                $('#save_btn_container').show();
                                
                                $('#amount_input, #payment_mode').prop('required', true);
                                $('#amount_input').prop('disabled', false);
                            }

                        } else {
                            //console.log("❌ PHP se error aaya:", json.msg); // DEBUG
                            alert(json.msg); // User ko bhi dikhao
                        }
                    } catch (e) {
                        console.error("🔥 AJAX JSON Parse Error:", e);
                        //console.log("❌ Jo kachra aaya PHP se:", res); // Agar PHP warning de raha hoga to yahan dikh jayega
                    }
                });
            }

            // Penalty Calculation
            $('#pen_perc, #pen_rs').on('input', function() {
                let net = parseFloat($('#net_amt_display').val()) || 0;
                let perc = parseFloat($('#pen_perc').val()) || 0;
                let rs = parseFloat($('#pen_rs').val()) || 0;
                let totalPen = (net * perc / 100) + rs;
                $('#total_penalty_display').val(totalPen.toFixed(2));
                updateLiveBalance();
            });

            // Amount Input Logic (Triggers Cashback check)
            $('#amount_input').on('input', function() {
                let amt = parseFloat($(this).val()) || 0;
                let vDate = $('#v_date').val();
                updateLiveBalance();
                $('#amount_words_display').val(numberToWords(amt));

                if (amt > 0) {
                    $.post('', {
                        action: 'check_cashback',
                        amount: amt,
                        date: vDate
                    }, function(res) {
                        try {
                            let json = JSON.parse(res);
                            if (parseFloat(json.cashback_percent) > 0 && parseFloat($('#claimed_cb_amount').val()) === 0) {
                                $('#cb_perc_display').val(json.cashback_percent);
                                calculateCashback();
                                $('#live_cashback_row').slideDown();
                            } else {
                                $('#live_cashback_row').slideUp();
                            }
                        } catch (e) {}
                    });
                } else {
                    $('#live_cashback_row').slideUp();
                }
            });

          // 🔥 1. Jab Percentage change ho, toh Amount auto-fill karein
            $('#cb_perc_display').on('input', function() {
                let baseAmt = parseFloat($('#amount_input').val()) || 0;
                let perc = parseFloat($(this).val()) || 0;
                if (baseAmt > 0) {
                    let cbAmt = (baseAmt * perc) / 100;
                    $('#cb_amt_display').val(cbAmt.toFixed(2));
                } else {
                    $('#cb_amt_display').val('');
                }
            });

            // 🔥 2. Jab Amount change ho, toh Percentage auto-fill karein
            $('#cb_amt_display').on('input', function() {
                let baseAmt = parseFloat($('#amount_input').val()) || 0;
                let cbAmt = parseFloat($(this).val()) || 0;
                if (baseAmt > 0) {
                    let perc = (cbAmt / baseAmt) * 100;
                    $('#cb_perc_display').val(perc.toFixed(2));
                } else {
                    $('#cb_perc_display').val('');
                }
            });

            // Initial AJAX load ke time auto-trigger ke liye
            function calculateCashback() {
                $('#cb_perc_display').trigger('input'); 
            }

            // ==========================================
            // 🔥 FIX: Modal Opening & Closing Logic
            // ==========================================
            $(document).on('click', '#btn_open_cb_modal', function() {
                let customer = $('#customer_id_hidden').val();
                let liveAmt = $('#cb_amt_display').val();
                
                if (liveAmt <= 0) {
                    alert("Cashback amount is 0");
                    return;
                }
                
                let cbUrl = 'dv_cashback.php?amount=' + liveAmt + '&paid_to=' + encodeURIComponent(customer);
                $('#cb_iframe').attr('src', cbUrl);
                
                $('#cashbackIframeModal').modal('show');
            });

            window.addEventListener('message', function(event) {
                if (event.data === 'cashback_applied') {
                    
                    $('#cashbackIframeModal').modal('hide');
                    $('.modal-backdrop').remove(); 
                    $('body').removeClass('modal-open').css('padding-right', '');

                    $('#live_cashback_row').slideUp();
                    let cbAmt = parseFloat($('#cb_amt_display').val()) || 0;
                    $('#claimed_cb_amt_span').text(cbAmt.toFixed(2));
                    $('#claimed_cb_amount').val(cbAmt);
                    $('#claimed_cb_alert').fadeIn();
                    
                    updateLiveBalance();
                    
                } else if (event.data === 'structure_saved') {
                    $('#structureIframeModal').modal('hide');
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open').css('padding-right', '');
                    
                    alert("Commission Structure Assigned Successfully!");
                    window.location.href = 'recp_voucher.php'; 
                }
            }, false);

            // Receipt & Passbook Checker
            $(document).on('input', '.receipt-check', function() {
                let input = $(this);
                let val = input.val().trim();
                let type = input.attr('data-type');
                let statusSpan = (type === 'Admission') ? $('#adm_status') : $('#enr_status');
                
                if (val.length < 1) {
                    statusSpan.text('');
                    return;
                }
                $.post('', { action: 'check_receipt_no', receipt_val: val, type: type }, function(res) {
                    let json = JSON.parse(res);
                    if (json.exists) statusSpan.html('❌ Taken').css('color', 'red');
                    else statusSpan.html('✅ Available').css('color', 'green');
                });
            });

            $(document).on('input', '#passbook_no_input', function() {
                let input = $(this);
                let val = input.val().trim();
                let statusSpan = $('#pb_status');
                
                if (input.attr('readonly') || val.length < 1) {
                    statusSpan.text('');
                    return;
                }
                $.post('', { action: 'check_passbook_no', passbook_val: val }, function(res) {
                    let json = JSON.parse(res);
                    if (json.exists) statusSpan.html('❌ Taken').css('color', 'red');
                    else statusSpan.html('✅ Available').css('color', 'green');
                });
            });

            // Fee Checklist Actions
            $('.fee-check').on('change', function() {
                let adm = $('#chk_adm').is(':checked');
                let enr = $('#chk_enr').is(':checked');
                let alt = $('#chk_alt').is(':checked');
                let prm = $('#chk_prm').is(':checked'); 

                if (adm) $('#adm_recp_container').fadeIn(); else $('#adm_recp_container').fadeOut();
                if (enr || alt || prm) $('#enr_recp_container').fadeIn(); else $('#enr_recp_container').fadeOut();
                
                if (!$('#passbook_no_input').attr('readonly')) {
                    if (enr || alt || prm) $('#passbook_container').fadeIn();
                    else $('#passbook_container').fadeOut();
                }
            });

            $('#payment_mode').on('change', function() {
                let mode = $(this).val();
                $('#cheque_details, #bank_details').hide();
                if (mode === 'Cheque') $('#cheque_details').show();
                else if (mode === 'Bank Transfer') $('#bank_details').show();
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
                if (num >= 10000000) { str += inWords(Math.floor(num / 10000000)) + " Crore "; num %= 10000000; }
                if (num >= 100000) { str += inWords(Math.floor(num / 100000)) + " Lakh "; num %= 100000; }
                if (num >= 1000) { str += inWords(Math.floor(num / 1000)) + " Thousand "; num %= 1000; }
                if (num > 0) { str += inWords(num); }
                return str + "Rupees Only";
            }

            // Form Submit Waterfall & Blank Field Check
            $('#rvForm').on('submit', function(e) {
                if (!txnData.totalNet) return true; 

                let currentCash = parseFloat($('#amount_input').val()) || 0;
                let currentCb = parseFloat($('#claimed_cb_amount').val()) || 0;
                let totalPower = currentCash + currentCb;

                if (totalPower <= 0) return true;

                let projectedTotal = txnData.totalPaid + totalPower;
                let threshold_25 = txnData.totalNet * 0.25;
                let capLevel3 = Math.max(16100, threshold_25); 

                let needsAdm = false, needsEnr = false, needsAlt = false, needsPrm = false;

                if (projectedTotal > 0 && txnData.totalPaid < 1100) needsAdm = true;
                if (projectedTotal > 1100 && txnData.totalPaid < 16100) needsEnr = true;
                if (projectedTotal > 16100 && txnData.totalPaid < capLevel3) needsAlt = true;
                if (projectedTotal > capLevel3) needsPrm = true;

                let missing = [];
                if (needsAdm && !$('#chk_adm').is(':checked')) missing.push("Admission (₹1100)");
                if (needsEnr && !$('#chk_enr').is(':checked')) missing.push("Enrollment (₹15k)");
                if (needsAlt && !$('#chk_alt').is(':checked')) missing.push("Allotment");
                if (needsPrm && !$('#chk_prm').is(':checked')) missing.push("Premium (>25%)");

                if (missing.length > 0) {
                    e.preventDefault(); 
                    alert("⚠️ WARNING!\n\nAmount is crossing limits. The payment falls into these missing categories:\n👉 " + missing.join(", ") + "\n\nPlease TICK these boxes in the 'Fee Category Verification' section to proceed.");
                    return false;
                }

                let isAdmChecked = $('#chk_adm').is(':checked');
                let isEnrChecked = $('#chk_enr').is(':checked') || $('#chk_alt').is(':checked') || $('#chk_prm').is(':checked');
                
                let admReceiptVal = $('#adm_receipt_no').val().trim();
                let enrReceiptVal = $('#enr_receipt_no').val().trim();

                if (isAdmChecked && admReceiptVal === "") {
                    e.preventDefault();
                    alert("❌ ERROR: Please enter the 'Admission Receipt No.' before saving.");
                    $('#adm_receipt_no').focus();
                    return false;
                }

                if (isEnrChecked && enrReceiptVal === "") {
                    e.preventDefault();
                    alert("❌ ERROR: Please enter the 'Receipt No.' for Enrollment/Allotment/Premium before saving.");
                    $('#enr_receipt_no').focus();
                    return false;
                }
                
                let admStatus = $('#adm_status').text();
                let enrStatus = $('#enr_status').text();
                
                if (isAdmChecked && admStatus.includes('Taken')) {
                    e.preventDefault();
                    alert("❌ ERROR: This Admission Receipt No. is already Taken! Please enter a valid one.");
                    $('#adm_receipt_no').focus();
                    return false;
                }
                
                if (isEnrChecked && enrStatus.includes('Taken')) {
                    e.preventDefault();
                    alert("❌ ERROR: This Receipt No. is already Taken! Please enter a valid one.");
                    $('#enr_receipt_no').focus();
                    return false;
                }

                return true;
            });

            // ==========================================
            // 🔥 Commission Structure Auto Modal
            // ==========================================
            let triggerModal = $('#modal_trigger_flag').val();
            let pbToAssign = $('#modal_pb_val').val();
            
            if (triggerModal === 'yes' && pbToAssign !== "") {
                let structureUrl = 'generate_commission_form_only.php?auto_pb=' + encodeURIComponent(pbToAssign);
                $('#structure_iframe').attr('src', structureUrl);
                
                $('#structureIframeModal').modal('show');
            }

        });

        // FORCE CLOSE MODAL FALLBACK
            $(document).on('click', '[data-bs-dismiss="modal"], .btn-close, .btn-secondary', function(e) {
                e.preventDefault();
                let $modal = $(this).closest('.modal');
                try { $modal.modal('hide'); } catch(err) {}
                $modal.removeClass('show').css('display', 'none').attr('aria-hidden', 'true');
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': 'auto'});
            });
    </script>
</body>
</html>




















<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include_once 'connectdb.php';

try {
    $pdo->beginTransaction();

    $tx_id = trim($_POST['tx_id']);
    // 🔥 FIX 1: Agar customer_id form me nahi aayi, par purani entry me hai, toh wahi uthao
    $customer_id = trim($_POST['customer_id'] ?? ''); 
    $booking_date = !empty($_POST['booking_date']) ? $_POST['booking_date'] : date('Y-m-d'); 
    $selling_sqft = (float)($_POST['selling_sqft'] ?? 0);
    $net_amount = (float)($_POST['net_amount_hidden'] ?? 0);
    $plot_phase = trim($_POST['plot_phase'] ?? ''); 
    
    $selected_ids = !empty($_POST['selected_plot_ids']) ? explode(',', $_POST['selected_plot_ids']) : [];
    $adj_from = trim($_POST['adj_from'] ?? ''); 
    $adj_with = trim($_POST['adj_with'] ?? ''); 

    if (empty($selected_ids)) throw new Exception("No plots selected.");

    // --- STEP 0: SMART CLEANUP ---
    // Payment plans delete kar sakte hain kyunki naya plan ban raha hoga
    $pdo->prepare("DELETE FROM tbl_payment_plans WHERE transaction_id = ?")->execute([$tx_id]);
    
    // 🔥 FIX 2: Check if Sale already exists. Agar hai aur naya customer_id blank hai, toh purana wala preserve karo.
    $stmt_check = $pdo->prepare("SELECT customer_name FROM tbl_sales WHERE transaction_id = ? LIMIT 1");
    $stmt_check->execute([$tx_id]);
    $existing_sale = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($existing_sale && empty($customer_id)) {
        $customer_id = $existing_sale['customer_name']; // Use old ID
    }

    if (empty($customer_id)) {
        throw new Exception("Customer ID is missing. Cannot process sale.");
    }

    // 1. Pehle saare primary selected plots ka total nikal lo aur unhe Booked mark karo
    $total_selected_sqft = 0;
    foreach ($selected_ids as $p_id) {
        $stmt_sqft = $pdo->prepare("SELECT actual_sqft FROM tbl_plots WHERE id = ?");
        $stmt_sqft->execute([$p_id]);
        $total_selected_sqft += (float)$stmt_sqft->fetchColumn();

        $stmt = $pdo->prepare("UPDATE tbl_plots SET status = 'Booked', transaction_id = ? WHERE id = ?");
        $stmt->execute([$tx_id, $p_id]);
    }

    // 2. Diff calculate karo
    $diff = $selling_sqft - $total_selected_sqft;
    $final_sale_plot_id = $selected_ids[0]; 

    // 3. ADJUSTMENT LOGIC (Same as yours)
    if (abs($diff) > 0.01) {
        if ($diff > 0) {
            /* CASE A: Selling > Actual (Neighbors se area le rahe hain) */
            if (!empty($adj_from)) {
                $adj_array = array_map('trim', explode(',', $adj_from));
                $target_unit = end($adj_array); 

                $stmt_ph = $pdo->prepare("SELECT id FROM tbl_phase WHERE phase_name = ? LIMIT 1");
                $stmt_ph->execute([$plot_phase]);
                $phase_id = $stmt_ph->fetchColumn();

                $current_base_unit = $adj_with; // Chain starting point

                foreach ($adj_array as $u_num) {
                    $stmt_p = $pdo->prepare("SELECT * FROM tbl_plots WHERE unit_number = ? AND phase_id = ? AND status = 'Active' LIMIT 1");
                    $stmt_p->execute([$u_num, $phase_id]);
                    $p_row = $stmt_p->fetch(PDO::FETCH_ASSOC); 

                    if (!$p_row) continue;

                    // 🔥 STRICT BOUNDARY VALIDATION
                    if ($current_base_unit) {
                        validateAdjacency($pdo, $current_base_unit, $u_num, $phase_id);
                    }

                    // 🔥 NEW SMART FIXED LOGIC
                    $isFixedDependency = false;
                    if ($current_base_unit) {
                        $stmt_base = $pdo->prepare("SELECT plot_data FROM tbl_plots WHERE unit_number = ? AND phase_id = ? ORDER BY id DESC LIMIT 1");
                        $stmt_base->execute([$current_base_unit, $phase_id]);
                        $base_plot_data_str = $stmt_base->fetchColumn();
                        
                        if ($base_plot_data_str) {
                            $base_data = json_decode($base_plot_data_str, true);
                            $base_fixed_str = strtolower((string)($base_data['boundaries']['fixed'] ?? 'no'));

                            if ($base_fixed_str !== 'no' && $base_fixed_str !== 'false' && $base_fixed_str !== '') {
                                if (preg_match('/\b' . preg_quote($u_num, '/') . '\b/i', $base_fixed_str)) {
                                    $isFixedDependency = true;
                                }
                            }
                        }
                    }

                    // Check if plot itself is strictly fixed (true/yes)
                    $p_data_check = json_decode($p_row['plot_data'] ?? '{}', true);
                    $selfFixed = strtolower((string)($p_data_check['boundaries']['fixed'] ?? 'no'));
                    if ($selfFixed === 'yes' || $selfFixed === 'true' || $selfFixed === '1') {
                        $isFixedDependency = true;
                    }

                    if ($u_num !== $target_unit) {
                        $pdo->prepare("UPDATE tbl_plots SET status = 'Booked', transaction_id = ? WHERE id = ?")->execute([$tx_id, $p_row['id']]);
                        $diff -= (float)$p_row['actual_sqft'];
                        $current_base_unit = $p_row['unit_number']; // 🔥 CHAAIIIN UPDATE!
                    } else {
                        if ($isFixedDependency) {
                            throw new Exception("Plot {$u_num} is a Fixed dependency. It cannot be split. Please increase your selling area to buy it completely.");
                        }
                        splitPlot($pdo, $p_row, $diff, $tx_id, $current_base_unit);
                    }
                }
            }
        } else {
            /* CASE B: Selling < Actual */
            // Jab user ek single plot ko split kar raha ho (Self-split)
            $stmt_w = $pdo->prepare("SELECT * FROM tbl_plots WHERE unit_number = ? AND transaction_id = ? AND status = 'Booked' LIMIT 1");
            $stmt_w->execute([$adj_with, $tx_id]);
            $target = $stmt_w->fetch(PDO::FETCH_ASSOC);

            if ($target) {
                $p_data_check = json_decode($target['plot_data'] ?? '{}', true);
                $selfFixed = strtolower((string)($p_data_check['boundaries']['fixed'] ?? 'no'));
                
                // 🔥 FIX: Self-Split me 'Fixed' dependency ko ignore karenge!
                // Fixed dependency tab rokti hai jab aap multiple plots jod rahe ho aur koi ek fixed plot 
                // ko todne ki koshish karo. Agar user sirf 37 (1900 sqft) select karke usey 950 kar raha hai, 
                // to usey azaadi honi chahiye, chahe 37 ki boundary '12' fixed hi kyu na ho!
                
                // Isliye purani throw Exception wali line ko comment/remove kar diya gaya hai.
                
                // if ($selfFixed !== '' && $selfFixed !== 'no' && $selfFixed !== 'false') {
                //     throw new Exception("Plot {$adj_with} has fixed dependencies ({$selfFixed}). It cannot be reduced/split. Please buy the whole plot.");
                // }

                $new_plot_a_sqft = (float)$target['actual_sqft'] + $diff; 
                splitPlot($pdo, $target, $new_plot_a_sqft, $tx_id, null);
            }
        }
    }

    // --- 4. Main Sale Entry (🔥 FIX 3: UPSERT Logic) ---
    // Agar tx_id pehle se hai to update karo, varna nayi entry banao
    if ($existing_sale) {
        $updSale = $pdo->prepare("UPDATE tbl_sales SET plot_id = ?, customer_name = ?, actual_sqft = ?, net_amount = ?, booking_date = ?, status = 'Booked' WHERE transaction_id = ?");
        $updSale->execute([$final_sale_plot_id, $customer_id, $selling_sqft, $net_amount, $booking_date, $tx_id]);
    } else {
        $insSale = $pdo->prepare("INSERT INTO tbl_sales (plot_id, customer_name, actual_sqft, net_amount, transaction_id, booking_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insSale->execute([$final_sale_plot_id, $customer_id, $selling_sqft, $net_amount, $tx_id, $booking_date, 'Booked']);
    }

    // --- 5. Payment Plan Entry ---
    $pref = $_POST['payment_pref'] ?? '';
    $plan_name = $_POST['selected_plan_name'] ?? '';
    $duration = $_POST['plan_duration'] ?? '';

    if (!empty($pref) && !empty($plan_name)) {
        $plan_type = ($pref == 'schedule') ? 'Schedule' : 'EMI';
        $discount_to_save = ($plan_type == 'Schedule') ? 0 : (float)($_POST['plan_discount'] ?? 0);
        $dp_to_save = (float)($_POST['downpayment_amt'] ?? 0);

        $insPlan = $pdo->prepare("INSERT INTO tbl_payment_plans (transaction_id, plan_type, plan_name, duration, down_payment, discount_applied, net_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insPlan->execute([
            $tx_id, 
            $plan_type, 
            $plan_name, 
            $duration,  
            $dp_to_save,
            $discount_to_save,
            $net_amount
        ]);
    }

    $pdo->commit();
    
    echo "<script>alert('Booking Successful!'); window.location.href='unitsale.php';</script>";
    exit;

} catch (Exception $e) { 
    if ($pdo->inTransaction()) $pdo->rollBack(); 
    $error_msg = addslashes($e->getMessage());
    echo "<script>alert('{$error_msg}'); history.back();</script>";
    exit;
}

/**
 * HELPER: 🔥 VALIDATE ADJACENCY (Blocks non-boundary plots)
 */
function validateAdjacency($pdo, $base_unit, $target_unit, $phase_id) {
    if (empty($base_unit)) return true;

    $stmt = $pdo->prepare("SELECT plot_data FROM tbl_plots WHERE unit_number = ? AND phase_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$base_unit, $phase_id]);
    $base_plot = $stmt->fetchColumn();

    if ($base_plot) {
        $base_data = json_decode($base_plot, true);
        $bounds = $base_data['boundaries'] ?? [];
        
        $checkMatch = function($boundary, $target) {
            if (empty($boundary)) return false;
            // Check if the target unit exists in the boundary string (e.g. checks "Plot 45" for "45")
            return preg_match('/\b' . preg_quote($target, '/') . '\b/i', $boundary);
        };

        if (
            $checkMatch($bounds['north'] ?? '', $target_unit) ||
            $checkMatch($bounds['south'] ?? '', $target_unit) ||
            $checkMatch($bounds['east'] ?? '', $target_unit) ||
            $checkMatch($bounds['west'] ?? '', $target_unit)
        ) {
            return true; // Match found, it's a valid neighbor!
        }
    }
    
    // Agar boundary me naam nahi mila toh error throw kardo
    throw new Exception("❌ Error: Plot {$target_unit} is NOT in the boundary of Plot {$base_unit}. You can only merge/split neighboring plots!");
}

/**
 * ADVANCED DIRECTIONAL SPLIT PLOT FUNCTION
 */
function splitPlot($pdo, $target, $sqft_to_book, $tx_id, $adj_with_unit_number) {
    $orig_sqft = (float)$target['actual_sqft'];
    $sqft_active = $orig_sqft - abs($sqft_to_book);
    $unit_num = $target['unit_number'];

    $last_char = substr($unit_num, -1);
    if (is_numeric($last_char)) {
        $u_booked = $unit_num . "a"; $u_active = $unit_num . "b";
    } else {
        $u_booked = $unit_num . "1"; $u_active = $unit_num . "2";
    }

    $pdo->prepare("UPDATE tbl_plots SET status = 'Inactive' WHERE id = ?")->execute([$target['id']]);

    $p_data = json_decode($target['plot_data'] ?? '{}', true);
    $b_booked = $p_data; $b_active = $p_data;
    if(!isset($b_booked['boundaries'])) $b_booked['boundaries'] = [];
    if(!isset($b_active['boundaries'])) $b_active['boundaries'] = [];

    $split_direction = 'east'; 
    $base_data = null;
    $base_plot_id = null;

    // Find Direction logic based on adj_with
    if ($adj_with_unit_number) {
        $stmt_base = $pdo->prepare("SELECT id, plot_data FROM tbl_plots WHERE unit_number = ? AND phase_id = ? ORDER BY id DESC LIMIT 1");
        $stmt_base->execute([$adj_with_unit_number, $target['phase_id']]);
        $base_row = $stmt_base->fetch(PDO::FETCH_ASSOC);
        
        if ($base_row && $base_row['plot_data']) {
            $base_plot_id = $base_row['id'];
            $base_data = json_decode($base_row['plot_data'], true);
            $base_bounds = $base_data['boundaries'] ?? [];

            $checkMatch = function($boundary, $target_unit) {
                if (empty($boundary)) return false;
                return preg_match('/\b' . preg_quote($target_unit, '/') . '\b/i', $boundary);
            };

            $is_adjacent = false;
            if ($checkMatch($base_bounds['north'] ?? '', $unit_num)) { $split_direction = 'north'; $is_adjacent = true; }
            elseif ($checkMatch($base_bounds['south'] ?? '', $unit_num)) { $split_direction = 'south'; $is_adjacent = true; }
            elseif ($checkMatch($base_bounds['east'] ?? '', $unit_num)) { $split_direction = 'east'; $is_adjacent = true; }
            elseif ($checkMatch($base_bounds['west'] ?? '', $unit_num)) { $split_direction = 'west'; $is_adjacent = true; }

            // Double security check during split
            if (!$is_adjacent) {
                throw new Exception("❌ Error: Plot {$unit_num} is NOT a boundary neighbor of Plot {$adj_with_unit_number}.");
            }
        }
    }

    // Dynamic Boundary Assignment Based on Direction
    if ($split_direction == 'north') {
        $b_booked['boundaries']['north'] = "Plot " . $u_active;
        $b_active['boundaries']['south'] = "Plot " . $u_booked;
    } elseif ($split_direction == 'south') {
        $b_booked['boundaries']['south'] = "Plot " . $u_active;
        $b_active['boundaries']['north'] = "Plot " . $u_booked;
    } elseif ($split_direction == 'west') {
        $b_booked['boundaries']['west'] = "Plot " . $u_active;
        $b_active['boundaries']['east'] = "Plot " . $u_booked;
    } else { // default East
        $b_booked['boundaries']['east'] = "Plot " . $u_active;
        $b_active['boundaries']['west'] = "Plot " . $u_booked;
    }

    // Insert Booked Part (8a)
    $insA = $pdo->prepare("INSERT INTO tbl_plots (phase_id, unit_number, actual_sqft, status, transaction_id, parent_id, plot_data) VALUES (?, ?, ?, 'Booked', ?, ?, ?)");
    $insA->execute([$target['phase_id'], $u_booked, abs($sqft_to_book), $tx_id, $target['id'], json_encode($b_booked)]);

    // Insert Active Part (8b)
    $insB = $pdo->prepare("INSERT INTO tbl_plots (phase_id, unit_number, actual_sqft, status, transaction_id, parent_id, plot_data) VALUES (?, ?, ?, 'Active', ?, ?, ?)");
    $insB->execute([$target['phase_id'], $u_active, $sqft_active, NULL, $target['id'], json_encode($b_active)]);
    
    // 🔥 UPDATE BASE PLOT BOUNDARY TOO! 
    if ($base_data && $base_plot_id) {
        $base_data['boundaries'][$split_direction] = "Plot " . $u_booked;
        $pdo->prepare("UPDATE tbl_plots SET plot_data = ? WHERE id = ?")->execute([json_encode($base_data), $base_plot_id]);
    }
}









// fetch multi plots logic (aapke fetch_multi_plots.php se):



<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'connectdb.php';
header('Content-Type: application/json');

$input = $_POST['plot_string'] ?? ''; 
$selected_phase = $_POST['plot_phase'] ?? ''; 
$plots_to_check = [];

// 1. IMPROVED Range logic (Handle 7b-10, 8-12 etc.)
$parts = explode(',', $input);
foreach ($parts as $part) {
    $part = trim($part);
    if (empty($part)) continue;
    
    if (strpos($part, '-') !== false) {
        list($start, $end) = explode('-', $part);
        $start = trim($start);
        $end = trim($end);

        // Numeric extract karne ke liye logic (7b -> 7)
        $start_num = (int)filter_var($start, FILTER_SANITIZE_NUMBER_INT);
        $end_num = (int)filter_var($end, FILTER_SANITIZE_NUMBER_INT);

        // Agar start plot alphabetical hai (jaise 7b), toh pehle usey khud add karo
        if (!is_numeric($start)) {
            $plots_to_check[] = $start;
            // Agar range hai toh next number se start karo
            $start_num++; 
        }

        // Loop for range
        for ($i = $start_num; $i <= $end_num; $i++) { 
            $plots_to_check[] = (string)$i; 
        }
    } else {
        $plots_to_check[] = $part;
    }
}

$plots_to_check = array_unique(array_filter($plots_to_check));

if (empty($plots_to_check)) {
    echo json_encode(['status' => 'error', 'message' => 'No plot numbers entered.']);
    exit;
}

if (empty($selected_phase)) {
    echo json_encode(['status' => 'error', 'message' => 'Kripya pehle Phase select karein.']);
    exit;
}

// Variables initialize
$total_sqft = 0;
$ids = [];
$found_unit_numbers = [];
$found_units_for_js = []; // Map highlight ke liye
$combined_boundaries = ['north' => [], 'south' => [], 'east' => [], 'west' => []];
$sum_charges = []; 

// 2. Database Query
$placeholders = implode(',', array_fill(0, count($plots_to_check), '?'));
$sql = "SELECT p.* FROM tbl_plots p 
        JOIN tbl_phase ph ON p.phase_id = ph.id 
        WHERE p.unit_number IN ($placeholders) 
        AND ph.phase_name = ? 
        AND p.status = 'Active'";

$stmt = $pdo->prepare($sql);
$params = array_merge($plots_to_check, [$selected_phase]);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Process results
foreach($rows as $r) {
    $found_unit_numbers[] = (string)$r['unit_number'];
    $found_units_for_js[] = (string)$r['unit_number'];
    $total_sqft += (float)$r['actual_sqft'];
    $ids[] = $r['id'];

    // JSON Data Decode
    $p_data = !empty($r['plot_data']) ? json_decode($r['plot_data'], true) : null;

    // 🔥 FIX: Check charges inside JSON 'plot_data' first. If not found, check the column 'plc_perc'.
    if ($p_data && isset($p_data['charges'])) {
        // Agar JSON ke andar charges hain (e.g. PLC: 10, Corner: 5), to pura object bhej do
        $sum_charges[$r['unit_number']] = $p_data['charges']; 
    } else {
        // Warna purana logic use karo
        $plc = isset($r['plc_perc']) ? (float)$r['plc_perc'] : 0;
        $sum_charges[$r['unit_number']] = $plc;
    }

    if ($p_data && isset($p_data['boundaries'])) {
        foreach (['north', 'south', 'east', 'west'] as $dir) {
            $val = $p_data['boundaries'][$dir] ?? 'N/A';
            if (!in_array($val, $combined_boundaries[$dir])) {
                $combined_boundaries[$dir][] = $val;
            }
        }
    }
}

// 4. Booking Validation
$booked_or_missing = array_diff($plots_to_check, $found_unit_numbers);

if (!empty($booked_or_missing)) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Units booked or not found: ' . implode(', ', $booked_or_missing)
    ]);
    exit;
}

// 5. Success Response
echo json_encode([
    'status' => 'success',
    'total_sqft' => $total_sqft,
    'ids' => $ids,
    'units' => $found_units_for_js, // JS isey highlight karega
    'plot_count' => count($ids),
    'charges' => $sum_charges, 
    'combined_chauhaddi' => "N: ".implode(' / ', $combined_boundaries['north'])." | S: ".implode(' / ', $combined_boundaries['south'])." | E: ".implode(' / ', $combined_boundaries['east'])." | W: ".implode(' / ', $combined_boundaries['west'])
]);










<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// लॉगिन चेक
if (!isset($_SESSION['sponsor_id'])) {
    die("Unauthorized Access");
}

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_customer_agreement WHERE id=?");
    $stmt->execute([$_GET['id']]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) die("Agreement not found!");
} else {
    die("No ID provided for printing.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Print Agreement - <?= htmlspecialchars($p['vendee_name']) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 5mm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            font-size: 14px;
            line-height: 1.6;
        }

        /* HEADER CSS */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 15px;
            width: 100%;
            position: relative;
            z-index: 1;
            background: #fff;
        }

        .header-logo {
            width: 15%;
            text-align: left;
        }

        .logo-image {
            width: 125px;
            height: 100px;
        }

        .iso {
            font-size: 7px;
            color: #c00000;
            font-weight: bold;
            margin-top: 3px;
            text-align: center;
            width: 125px;
        }

        .header-text {
            width: 85%;
            text-align: center;
        }

        .company-title {
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
            color: #000;
        }

        .cin-text {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .small-text {
            font-size: 12px;
            line-height: 1.3;
        }

        /* WATERMARK */
        .watermark {
            position: fixed;
            top: 40%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.08;
            pointer-events: none;
            z-index: -1;
        }

        .watermark img {
            width: 500px;
        }

        /* DOCUMENT CSS */
        .doc-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 20px;
        }

        .content p {
            text-align: justify;
            margin-bottom: 10px;
        }

        .bold {
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .section-heading {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 20px;
            margin-bottom: 10px;
            display: block;
        }

        .sub-heading {
            font-weight: bold;
            margin-top: 15px;
            text-decoration: underline;
            font-size: 13px;
        }

        .signature-box {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }

        .signature-col {
            width: 30%;
            text-align: center;
            font-weight: bold;
        }

        ul,
        ol {
            margin-top: 5px;
            margin-bottom: 15px;
            padding-left: 25px;
            text-align: justify;
        }

        li {
            margin-bottom: 6px;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>

<body onload="window.print()">
    <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>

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

    <div class="doc-title">AGREEMENT FOR SALE OF PLOT & VILLA</div>

    <div class="content">
        <p>This deed of Sale Agreement is made and executed on this the <span class="bold"><?= date('d-m-Y', strtotime($p['agreement_date'])) ?></span> by and between:</p>

        <p class="text-center bold">M/s. AMITABH BUILDERS & DEVELOPERS PVT. LTD., CIN: U24299BR2024PTC072712</p>

        <p>Branch Address: - 1st Floor, C/O- Pappu Yadav Building, South of National Highway- 27, Kakarghati Chowk, Bhuskaul, Darbhanga (Bihar) Pin Code- 846007, Mob. No.- 9060218- 222/333/666 & 9472467007, Email Id- abdeveloperspl@gmail.com.</p>

        <p>Represented by its Directors: - AMITABH KUMAR, S/O.-MANI BHUSHAN CHOUDHARY aged about 51 years, occupation Branch Address: - 1st Floor, C/O- Pappu Yadav Building, South of National Highway- 27, Kakarghati Chowk, Bhuskaul, Darbhanga (Bihar) Pin Code- 846007, Mob. No.- 9060218- 222/333/666 & 9472467007, Email Id- abdeveloperspl@gmail.com. <br>
            <span class="bold">(Hereinafter called the "VENDORS")</span>
        </p>

        <p class="text-center bold">IN FAVOUR OF</p>

        <p>Name: <span class="bold"><?= strtoupper($p['vendee_name']) ?></span>, S/W/D-O – <span class="bold"><?= strtoupper($p['vendee_relation']) ?></span>, aged about <span class="bold"><?= $p['vendee_age'] ?></span> years, Address: - <span class="bold"><?= strtoupper($p['vendee_address']) ?></span>, Pin Code – <span class="bold"><?= $p['vendee_pin'] ?></span>. <br>
            <span class="bold">(Hereinafter called the "VENDEE (PURCHASER)")</span>
        </p>

        <p>Whereas the Vendor is the absolute owner of the peripheral land in Khata No. - <b><?= $p['khata_no'] ?></b> Khesra No. - <b><?= $p['khesra_no'] ?></b> which has been divided into house site plots. The necessary permissions from the concerned authorities for this process are yet to be obtained. The plot numbers and locations may undergo minor changes. The residential project is named <b>‘JANKI VILLA’ PHASE - <?= strtoupper($p['project_phase']) ?></b>.</p>

        <p>Whereas the Vendor has agreed and offered to plot situated on Plot No.- <b><?= strtoupper($p['plot_no']) ?></b> in Khata No.- <b><?= $p['khata_no'] ?></b> Khesra No. - <b><?= $p['khesra_no'] ?></b>, within the ‘JANKI VILLA PHASE - <b><?= strtoupper($p['project_phase']) ?></b>’ project, admeasuring a Carpet Area(Sq.ft.) <b><?= $p['carpet_area'] ?></b>, Built Up Area (Sq.ft.) <b><?= $p['built_up_area'] ?></b>, Land Area <b><?= $p['land_area'] ?></b>, Dimension(LxW) <b><?= $p['dimension'] ?></b>, (Premium <b><?= $p['facing'] ?></b> Facing), located at Mauja: <b><?= $p['mauja'] ?></b>, Revenue P.S.: <b><?= $p['revenue_ps'] ?></b>, Anchal: <b><?= $p['anchal'] ?></b>, District: <b><?= $p['district'] ?></b>, State: <b><?= $p['state'] ?></b>, Pin Code: <b><?= $p['property_pin'] ?></b> (hereinafter referred to as the ‘said property’), to the Purchaser with the specifications and terms mutually agreed herein.</p>

        <p>Whereas the Vendor has offered to sell, and the Purchaser has agreed to purchase, the said Plot No.– <b><?= strtoupper($p['plot_no']) ?></b>, for a Total consideration of <b>₹ <?= number_format($p['total_amount'], 2) ?>/- (<?= strtoupper($p['total_amount_words']) ?>)</b>, free from all encumbrances and strictly subject to the following Terms & Conditions, and whereas the Purchaser has made the payment through cash and bank transfer, and after applying all types of discounts and adjustments, this amount represents the final plot cost duly settled by the Purchaser in accordance with the agreed terms.</p>

        <p>Whereas the Purchaser has on this day paid a sum of <b>₹ <?= number_format($p['paid_amount'], 2) ?>/- (<?= strtoupper($p['paid_amount_words']) ?>)</b> as part payment towards the said property vide Pass Book No.– <b><?= $p['passbook_no'] ?></b>, and such payment has been successfully made through multiple methods, Payment of ₹ <b><?= number_format($p['paid_amount'], 2) ?></b>/- has been made Through <b><?= strtoupper($p['payment_method']) ?></b> (Transaction No.- <b><?= $p['transaction_no'] ?></b>) On Date:- <b><?= date('d-m-Y', strtotime($p['payment_date'])) ?></b>, bank transfer & Cash and whereas all applicable discounts and adjustments have been duly applied and this amount represents the final plot cost attributable to payments received to date;</p>

        <p>now, therefore, the remaining balance shall be paid within <b><?= $p['balance_months'] ?></b> months from the Date of Booking (<b><?= date('d-m-Y', strtotime($p['booking_date'])) ?></b>) through <b><?= strtoupper($p['emi_outright']) ?></b> as per the payment schedule set out in Pass Book No.– <b><?= $p['passbook_no'] ?></b>. The Vendor hereby agrees to issue a valid receipt for every payment received towards the said plot, and the Purchaser shall make all payments strictly in accordance with the payment schedule provided by the Vendor.</p>

        <p>Any delay or default in payment shall attract applicable penalties, interest, or other charges as determined by the Company.</p>

        <span class="section-heading">Payment Schedule for Simplex Villa (Only for Villa Customer)</span>
        <ul>
            <li>Booking Amount: ₹16,100/-</li>
            <li>Allotment of U/C @ 10% within 7 Days</li>
            <li>B.B.A. Amount @ 20% of U/C within 30 Days</li>
            <li>20% of U/C at First Layer Structure (D.P.C.)</li>
            <li>10% of U/C at Unit Registry</li>
            <li>20% Ground Floor Roof Level</li>
            <li>15% of U/C at Full Finishing</li>
            <li>Remaining Amt. of U/C at before 30 Days Handover</li>
        </ul>

        <span class="section-heading">Payment Schedule for Duplex Villa (Only for Villa Customer)</span>
        <ul>
            <li>Booking Amount: ₹16,100/-</li>
            <li>Allotment of Under Construction (U/C) @ 10% within 7 Days</li>
            <li>B.B.A. Amount @ 15% of U/C within 30 Days</li>
            <li>15% of U/C at First Layer Structure (D.P.C.)</li>
            <li>15% of U/C at Unit Registry</li>
            <li>15% at Ground Floor Roof Level</li>
            <li>15% at First Floor Roof Level</li>
            <li>10% of U/C at Full Finishing</li>
            <li>Remaining Amount to be paid before 30 Days of Handover</li>
        </ul>

        <div class="page-break"></div>

        <span class="section-heading text-center">CONSTRUCTION MATERIAL DETAILS (Only for Villa Customer)</span>

        <div class="sub-heading">Structural Materials</div>
        <ul>
            <li>Cement – Ultratech (or Equivalent)</li>
            <li>Iron/Steel – Balmukund (or Equivalent)</li>
        </ul>

        <div class="sub-heading">Plumbing & Sanitary</div>
        <ul>
            <li>Pipes & Fittings – Ashirvad (or Equivalent)</li>
            <li>Water Tanks – Ashirvad</li>
            <li>Bathroom Fittings – Hind ware (or Equivalent)</li>
        </ul>

        <div class="sub-heading">Electrical Works</div>
        <ul>
            <li>Wires & Cables – Anchor (or Equivalent)</li>
            <li>Switches, Boards & MCBs – Anchor (or Equivalent)</li>
            <li>Lights & Fixtures – Anchor (or Equivalent)</li>
        </ul>

        <div class="sub-heading">Painting & Finishing</div>
        <ul>
            <li>Interior & Exterior Paint – Berger (or Equivalent)</li>
            <li>Primer – Berger (or Equivalent)</li>
        </ul>

        <div class="sub-heading">Fittings & Fixtures</div>
        <ul>
            <li>Doors & Windows – Aluminum + Grill + Wood Combination</li>
        </ul>

        <div class="sub-heading">Flooring & Tiling</div>
        <ul>
            <li>Tiles / Granite – Branded Quality</li>
        </ul>

        <span class="section-heading">VILLA FEATURES Semi-Furnished (Only for Villa Customer)</span>
        <ul>
            <li>Modular Kitchen Setup (Basic)</li>
            <li>Wardrobe Space Provision</li>
            <li>False Ceiling with LED Lights</li>
            <li>Exterior Painting with Weather Shield</li>
            <li>Front Boundary Wall and Gate</li>
            <li>1 Car Parking Space</li>
            <li>Underground Water Tank and Overhead Tank</li>
        </ul>

        <div class="page-break"></div>

        <span class="section-heading text-center">TERMS AND CONDITIONS</span>
        <ol>
            <li>The receipt of which is acknowledge herewith. It shall be a charge on the property here by agreed to sell till sale-deed is registered or cancel this agreement.</li>
            <li>The purchaser shall bear all expenses of sale such as stamp duty, registration fee and drafting charges and all other incidental charges in respect of the sale and the vendor shall bear the cost of obtaining the extra charges any.</li>
            <li>The Vendor assures that the property has no any kind encumbrances or mortgages.</li>
            <li>It is the whole responsibility of the Vendor to rectify in the title deed noticed at a later date.</li>
            <li>If, even after the Purchaser has made full payment of the total consideration, the Vendor fails to execute and register the sale deed, then in such a case, the Company shall, in accordance with its rules and regulations, refund the amount deposited by the Purchaser and, where necessary, pay reasonable compensation/damages to the Purchaser.</li>
            <li>Additionally, with the consent of the Purchaser, the said plot/villa may be transferred to any other phase or project of the Company.</li>
            <li>The developments would be carried out as per the company’s schedule. Example- (i) Grand Entrance Gate (ii) Well design layout as per Vastu (iii) Round the clock 24X7 security (iv) Blacktop or concrete road Electricity Street lights etc.</li>
            <li>All Cash/Bank payment should be deposit in company account only; Otherwise, Company is not liable. Cheque will be valid after Clearation.</li>
            <li>If the Purchaser has purchased the plot or villa under an EMI plan, timely payment of EMIs as per the schedule shall be mandatory. In case of default for three (3) consecutive months or failure to pay EMIs for at least nine (9) months within a year, the Company shall have the right, as per its rules and regulations, to revise the applicable rate or transfer the plot/villa to another phase or project of the Company.</li>
            <li>The sale deed shall be executed by the Vendor in Favor of the purchaser or his nominees. The sale deed shall be drafted with usual and necessary clauses condition and covenants or title and indemnity etc.;</li>
            <li>If, for any reason, the Customer cancels the plot/villa booking or fails to pay the prescribed amount for the plot or villa for any reason whatsoever, the Company shall have the right to refund the amount deposited by the Customer strictly in accordance with the Company’s rules and regulations. The refund process shall be completed within ninety (90) days from the date of receipt of the Customer’s cancellation request, as per the Company’s prescribed procedure.</li>
            <li>If the vendee not full fill / maintain as per agreement clause, the booking plot would be canceled. The company reserves the right to cancel of any defaulted membership without any notice.</li>
            <li>Non-Agricultural Land Assessment and Conversion cess will be taken care of by the company. All legal disputes would be in Darbhanga jurisdiction only.</li>
        </ol>

        <span class="section-heading">SCHEDULE OF PROPERTY AGREED TO BE SOLD</span>
        <p>Carpet Area(Sq.ft.) <b><?= $p['carpet_area'] ?></b>, Built Up Area (Sq.ft.) <b><?= $p['built_up_area'] ?></b>, Land Area <b><?= $p['land_area'] ?></b>, Dimension(LxW) <b><?= $p['dimension'] ?></b>, (Premium <b><?= $p['facing'] ?></b> Facing), in Khata No. – <b><?= $p['khata_no'] ?></b>, Khesra No- <b><?= $p['khesra_no'] ?></b>. Mauja: - <b><?= $p['mauja'] ?></b>, Revenue PS- <b><?= $p['revenue_ps'] ?></b>, Anchal- <b><?= $p['anchal'] ?></b> Dist.- <b><?= $p['district'] ?></b>, State – <b><?= $p['state'] ?></b>, Pin Code- <b><?= $p['property_pin'] ?></b> boundaries of the above plot mentioned below:</p>

        <ul style="list-style-type: none; padding-left: 0;">
            <li><b>NORTH : -</b> <?= strtoupper($p['bound_north']) ?></li>
            <li><b>SOUTH : -</b> <?= strtoupper($p['bound_south']) ?></li>
            <li><b>EAST : -</b> <?= strtoupper($p['bound_east']) ?></li>
            <li><b>WEST : -</b> <?= strtoupper($p['bound_west']) ?></li>
        </ul>

        <p style="margin-top: 20px;">In witness where of the parties hereto set their hands to this deed of agreement of the date first above mentioned in the presence of the following witnesses:</p>

        <p style="margin-top: 20px;" class="bold">NOTE: - I <?= strtoupper($p['vendee_name']) ?> have Carefully read, under stood and agree is this Agreement Before signing it. </p>

        <div class="signature-box">
            <div class="signature-col" style="text-align: left;">
                _______________________<br>VENDEE<br>(<?= strtoupper($p['vendee_name']) ?>)<br>
                <span style="font-size: 11px; font-weight: normal;">(Customer Signature & Date)</span>
            </div>
            <div class="signature-col" style="text-align: center;">
                _______________________<br>MARKETING MEMBER<br>
                <br><br>
                _______________________<br>WITNESS 1<br>
            </div>
            <div class="signature-col" style="text-align: right;">
                _______________________<br>VENDORS<br>(Authorized Signatory)<br>
                <br><br>
                _______________________<br>WITNESS 2<br>
            </div>
        </div>
    </div>

    <!-- <script>
        // Dialog close hone ke baad (chahe save ho ya cancel) window ko close karne ke liye
        window.onafterprint = function() {
            window.close();
        };
    </script> -->
</body>

</html>