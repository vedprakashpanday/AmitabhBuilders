<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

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

// --- 3. AUTO GENERATE ADM & ENR RECEIPT NO ---
function getNextReceiptNo($pdo, $colName)
{
    $stmt = $pdo->query("SELECT $colName FROM receipt_vouchers WHERE $colName IS NOT NULL AND $colName != ''");
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $max_num = 0;
    $best_prefix = '';
    $best_length = 0;

    foreach ($rows as $val) {
        if (preg_match('/^(\D*)(\d+)$/', $val, $m)) {
            $num = (int)$m[2];
            if ($num > $max_num) {
                $max_num = $num;
                $best_prefix = $m[1];
                $best_length = strlen($m[2]);
            }
        } elseif (is_numeric($val)) {
            $num = (int)$val;
            if ($num > $max_num) {
                $max_num = $num;
                $best_prefix = '';
                $best_length = strlen($val);
            }
        }
    }
    if ($max_num > 0) {
        return $best_prefix . str_pad($max_num + 1, $best_length, '0', STR_PAD_LEFT);
    }
    return 1;
}

$next_adm_no = getNextReceiptNo($pdo, 'adm_receipt_no');
$next_enr_no = getNextReceiptNo($pdo, 'enr_receipt_no');

/* ===================================
   AJAX Logic
=================================== */
if (isset($_POST['action'])) {

    // Fetch Data for Edit Mode
    if ($_POST['action'] === 'fetch_edit_voucher') {
        $rv_no = trim($_POST['rv_no']);
        $stmt = $pdo->prepare("
            SELECT 
                transaction_id, passbook_no, payment_mode, cheque_no, cheque_date, cheque_bank, 
                utr_no, transfer_type, company_bank, remarks,
                SUM(actual_paid) as total_cash, 
                SUM(cashback_amount) as total_cb,
                MAX(penalty_percent) as pen_perc, 
                MAX(penalty_rs) as pen_rs, 
                SUM(total_penalty) as total_pen, 
                MAX(cashback_percent) as cb_perc,
                MAX(adm_receipt_no) as adm_recp,
                MAX(enr_receipt_no) as enr_recp,
                MAX(cashier_signature) as cashier_signature,
                MAX(authorized_signature) as authorized_signature,
                GROUP_CONCAT(DISTINCT fees_type) as paid_fees
            FROM receipt_vouchers 
            WHERE rv_no = ? 
            GROUP BY rv_no
        ");
        $stmt->execute([$rv_no]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            echo json_encode(['status' => 'success', 'data' => $data]);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Voucher data not found.']);
        }
        exit;
    }

    // Fetch Transaction Details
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

                $exclude_rv = $_POST['exclude_rv'] ?? '';

                $st_adm = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Admission' AND rv_no != ? AND recp_status = 'active'");
                $st_adm->execute([$tid, $exclude_rv]);
                $paid_adm = (float)($st_adm->fetchColumn() ?: 0);

                $st_enr = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Enrollment' AND rv_no != ? AND recp_status = 'active'");
                $st_enr->execute([$tid, $exclude_rv]);
                $paid_enr = (float)($st_enr->fetchColumn() ?: 0);

                $st_alt = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Allotment' AND rv_no != ? AND recp_status = 'active'");
                $st_alt->execute([$tid, $exclude_rv]);
                $paid_alt = (float)($st_alt->fetchColumn() ?: 0);

                $st_prm = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Premium' AND rv_no != ? AND recp_status = 'active'");
                $st_prm->execute([$tid, $exclude_rv]);
                $paid_prm = (float)($st_prm->fetchColumn() ?: 0);

                $st_pen = $pdo->prepare("SELECT SUM(total_penalty) FROM receipt_vouchers WHERE transaction_id = ? AND rv_no != ? AND recp_status = 'active'");
                $st_pen->execute([$tid, $exclude_rv]);
                $total_past_penalty = (float)($st_pen->fetchColumn() ?: 0);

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

                echo json_encode([
                    'status' => 'success',
                    'data' => $sale,
                    'sale_status' => strtoupper(trim($sale['status'] ?? '')),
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
        $exclude_rv = trim($_POST['exclude_rv'] ?? '');
        $col = ($type === 'Admission') ? 'adm_receipt_no' : 'enr_receipt_no';

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE $col = ? AND rv_no != ? AND recp_status = 'active'");
        $stmt->execute([$val, $exclude_rv]);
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

    if ($_POST['action'] === 'check_passbook_no') {
        $val = trim($_POST['passbook_val']);
        $exclude_txn = trim($_POST['exclude_txn'] ?? '');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE passbook_no = ? AND passbook_no != '' AND transaction_id != ? AND recp_status = 'active'");
        $stmt->execute([$val, $exclude_txn]);
        echo json_encode(['exists' => ($stmt->fetchColumn() > 0)]);
        exit;
    }
}

// =======================================================
// 🔥 AUTO-SOLD CHECKER FUNCTION
// =======================================================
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
            WHERE transaction_id = ? AND recp_status = 'active'
        ");
        $stmt2->execute([$txn_id]);
        $rv_data = $stmt2->fetch(PDO::FETCH_ASSOC);

        $total_paid = (float)($rv_data['total_paid'] ?? 0);
        $total_penalties = (float)($rv_data['total_penalty_charged'] ?? 0);
        $target_amount = $sale_net_amt + $total_penalties;
        $balance_left = $target_amount - $total_paid;

        if ($balance_left <= 0.01) {
            $pdo->prepare("UPDATE tbl_sales SET status = 'Sold' WHERE transaction_id = ?")->execute([$txn_id]);
            $pdo->prepare("UPDATE tbl_plots SET status = 'Sold' WHERE transaction_id = ?")->execute([$txn_id]);
        }
    }
}

// =======================================================
// 🔥 RBAC ACTIONS (APPROVE, REJECT, RESTORE, DELETE, CANCEL)
// =======================================================
# ---------------- APPROVE ----------------
if (isset($_GET['approve_id'])) {
    $approve_id = (int)$_GET['approve_id'];
    try {
        $stmt = $pdo->prepare("SELECT rv_no, transaction_id FROM receipt_vouchers WHERE id = ?");
        $stmt->execute([$approve_id]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($target) {
            $pdo->prepare("UPDATE receipt_vouchers SET recp_status = 'active' WHERE rv_no = ?")->execute([$target['rv_no']]);
            checkAndUpdateSoldStatus($pdo, $target['transaction_id']);
        }
        echo "<script>alert('Voucher Approved Successfully!'); window.location.href=window.location.pathname + window.location.search;</script>";
        exit;
    } catch (Exception $e) {
    }
}

# ---------------- REJECT ----------------
if (isset($_GET['reject_id'])) {
    $reject_id = (int)$_GET['reject_id'];
    try {
        $stmt = $pdo->prepare("SELECT rv_no FROM receipt_vouchers WHERE id = ?");
        $stmt->execute([$reject_id]);
        $rv_no = $stmt->fetchColumn();
        if ($rv_no) {
            $pdo->prepare("UPDATE receipt_vouchers SET recp_status = 'reject' WHERE rv_no = ?")->execute([$rv_no]);
        }
        echo "<script>alert('Voucher Rejected Successfully!'); window.location.href=window.location.pathname + window.location.search;</script>";
        exit;
    } catch (Exception $e) {
    }
}

# ---------------- RESTORE ----------------
if (isset($_GET['restore_id'])) {
    $restore_id = (int)$_GET['restore_id'];
    try {
        $stmt = $pdo->prepare("SELECT rv_no, transaction_id FROM receipt_vouchers WHERE id = ?");
        $stmt->execute([$restore_id]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($target) {
            $pdo->prepare("UPDATE receipt_vouchers SET recp_status = 'active' WHERE rv_no = ?")->execute([$target['rv_no']]);
            checkAndUpdateSoldStatus($pdo, $target['transaction_id']);
        }
        echo "<script>alert('Voucher Restored Successfully!'); window.location.href=window.location.pathname + window.location.search;</script>";
        exit;
    } catch (Exception $e) {
    }
}

# ---------------- CANCEL ----------------
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int)$_GET['cancel_id'];
    $stmt_check = $pdo->prepare("SELECT rv_no, transaction_id FROM receipt_vouchers WHERE id = ?");
    $stmt_check->execute([$cancel_id]);
    $target = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($target) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE receipt_vouchers SET recp_status = 'cancel' WHERE rv_no = ? AND transaction_id = ? AND recp_status = 'active'")->execute([$target['rv_no'], $target['transaction_id']]);
            $pdo->prepare("UPDATE tbl_sales SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'")->execute([$target['transaction_id']]);
            $pdo->prepare("UPDATE tbl_plots SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'")->execute([$target['transaction_id']]);
            $pdo->commit();
            echo "<script>alert('Voucher Cancelled Successfully!'); window.location.href=window.location.pathname + window.location.search;</script>";
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}

# ---------------- DELETE ----------------
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt_check = $pdo->prepare("SELECT rv_no, transaction_id, fees_type FROM receipt_vouchers WHERE id = ?");
    $stmt_check->execute([$del_id]);
    $target = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($target) {
        try {
            $pdo->beginTransaction();
            if ($target['fees_type'] === 'Admission') {
                $del_query = "DELETE FROM receipt_vouchers WHERE rv_no = ? AND transaction_id = ? AND fees_type = 'Admission'";
            } else {
                $del_query = "DELETE FROM receipt_vouchers WHERE rv_no = ? AND transaction_id = ? AND fees_type IN ('Enrollment', 'Allotment', 'Premium')";
            }
            $pdo->prepare($del_query)->execute([$target['rv_no'], $target['transaction_id']]);
            $pdo->prepare("UPDATE tbl_sales SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'")->execute([$target['transaction_id']]);
            $pdo->prepare("UPDATE tbl_plots SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'")->execute([$target['transaction_id']]);
            $pdo->commit();
            echo "<script>alert('Voucher Deleted Successfully!'); window.location.href=window.location.pathname + window.location.search;</script>";
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}

// =======================================================
// 🔥 SAVE / REQUEST UPSERT LOGIC
// =======================================================
$trigger_commission_modal = false;
$newly_assigned_pb = '';

if (isset($_POST['save']) || isset($_POST['update']) || isset($_POST['request_rv'])) {

    // Status Logic (Request == Pending)
    $is_request = (isset($_POST['request_rv']) || (isset($_POST['update']) && isset($_GET['request']) && $_GET['request'] == '1'));
    $final_status = $is_request ? 'pending' : 'active';

    $txn_id = $_POST['transaction_id'] ?? '';
    $cash_amount = (float)($_POST['actual_paid'] ?? 0);
    $claimed_cb = (float)($_POST['claimed_cb_amount'] ?? 0);
    $total_power = $cash_amount + $claimed_cb;

    $submitted_pb_no = trim($_POST['passbook_no'] ?? '');
    $is_update = isset($_POST['update']);

    if (empty($txn_id) || $total_power <= 0) {
        echo "<script>alert('Error: Transaction ID or Amount is missing.');</script>";
    } else {
        try {
            $pdo->beginTransaction();

            if ($is_update) {
                $edit_rv = trim($_POST['edit_rv_no']);
                $pdo->prepare("DELETE FROM receipt_vouchers WHERE rv_no = ?")->execute([$edit_rv]);
                $_POST['rv_no'] = $edit_rv;
            }

            $stmt_check_pb = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE transaction_id = ? AND passbook_no = ? AND passbook_no != ''");
            $stmt_check_pb->execute([$txn_id, $submitted_pb_no]);
            $pb_exists_before = $stmt_check_pb->fetchColumn();

            if (!empty($submitted_pb_no) && $pb_exists_before == 0 && $final_status === 'active') {
                $trigger_commission_modal = true;
                $newly_assigned_pb = $submitted_pb_no;
            }

            $stmt_net = $pdo->prepare("SELECT net_amount FROM tbl_sales WHERE transaction_id = ?");
            $stmt_net->execute([$txn_id]);
            $net_amt = (float)($stmt_net->fetchColumn() ?: 0);
            $threshold_25 = $net_amt * 0.25;

            $st_h = $pdo->prepare("SELECT 
                (SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Admission' AND recp_status='active') as paid_adm,
                (SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Enrollment' AND recp_status='active') as paid_enr,
                (SELECT SUM(actual_paid + cashback_amount) FROM receipt_vouchers WHERE transaction_id = ? AND fees_type = 'Allotment' AND recp_status='active') as paid_alt
            ");
            $st_h->execute([$txn_id, $txn_id, $txn_id]);
            $hist = $st_h->fetch(PDO::FETCH_ASSOC);

            $already_adm = (float)($hist['paid_adm'] ?? 0);
            $already_enr = (float)($hist['paid_enr'] ?? 0);
            $already_alt = (float)($hist['paid_alt'] ?? 0);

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

            if ($cash_amount > 0) processWaterfall($pdo, $cash_amount, false, $rv_no_cash, $enr_recp_cash, $txn_id, $already_adm, $already_enr, $already_alt, $_POST, $threshold_25, $final_status);
            if ($claimed_cb > 0) processWaterfall($pdo, $claimed_cb, true, $rv_no_cash, $enr_recp_cb, $txn_id, $already_adm, $already_enr, $already_alt, $_POST, $threshold_25, $final_status);

            if ($final_status === 'active') {
                checkAndUpdateSoldStatus($pdo, $txn_id);
            }

            if (!empty($submitted_pb_no)) {
                if ($is_update) {
                    $pdo->prepare("UPDATE receipt_vouchers SET passbook_no = ? WHERE transaction_id = ?")->execute([$submitted_pb_no, $txn_id]);
                } else {
                    $pdo->prepare("UPDATE receipt_vouchers SET passbook_no = ? WHERE transaction_id = ? AND (passbook_no IS NULL OR passbook_no = '')")->execute([$submitted_pb_no, $txn_id]);
                }
            }

            $pdo->commit();

            $success_msg = $is_request ? 'Voucher Requested Successfully!' : 'Voucher Saved Successfully!';

            if ($trigger_commission_modal) {
                echo "<script>
                        if (window.history.replaceState) { window.history.replaceState(null, null, window.location.href); }
                        alert('Voucher Saved! Please Assign Commission Structure for Passbook: {$newly_assigned_pb}.');
                      </script>";
            } else {
                echo "<script>alert('{$success_msg}'); window.location.href=window.location.pathname + window.location.search;</script>";
                exit();
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo "<script>alert('Critical Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

// 📌 HELPER FUNCTIONS
function processWaterfall($pdo, $power, $is_cb, $rv_no, $enr_no, $txn_id, &$already_adm, &$already_enr, &$already_alt, $post, $threshold_25, $status)
{
    $remaining = $power;
    $penalty_applied = false;

    if ($already_adm < 1100 && $remaining > 0) {
        $gap = 1100 - $already_adm;
        $split = min($remaining, $gap);
        insertVoucherRowExtended($pdo, $split, $is_cb, 'Admission', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb, $status);
        $penalty_applied = true;
        $remaining -= $split;
        $already_adm += $split;
    }
    if ($already_enr < 15000 && $remaining > 0) {
        $gap = 15000 - $already_enr;
        $split = min($remaining, $gap);
        insertVoucherRowExtended($pdo, $split, $is_cb, 'Enrollment', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb, $status);
        $penalty_applied = true;
        $remaining -= $split;
        $already_enr += $split;
    }
    $max_alt = max(0, $threshold_25 - 16100);
    if ($already_alt < $max_alt && $remaining > 0) {
        $gap = $max_alt - $already_alt;
        $split = min($remaining, $gap);
        insertVoucherRowExtended($pdo, $split, $is_cb, 'Allotment', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb, $status);
        $penalty_applied = true;
        $remaining -= $split;
        $already_alt += $split;
    }
    if ($remaining > 0) {
        insertVoucherRowExtended($pdo, $remaining, $is_cb, 'Premium', $post, $rv_no, $enr_no, !$penalty_applied && !$is_cb, $status);
    }
}

function insertVoucherRowExtended($pdo, $amount, $is_cb, $type, $post, $rv_no, $enr_no, $apply_penalty, $status)
{
    $cash = $is_cb ? 0 : $amount;
    $cb = $is_cb ? $amount : 0;
    $cb_perc = $is_cb ? (float)($post['cashback_percent'] ?? 0) : 0;
    $pen_perc = $apply_penalty ? (float)($post['penalty_perc'] ?? 0) : 0;
    $pen_rs = $apply_penalty ? (float)($post['penalty_rs'] ?? 0) : 0;
    $total_penalty = $apply_penalty ? (float)($post['total_penalty'] ?? 0) : 0;

    $sql = "INSERT INTO receipt_vouchers (
        rv_no, voucher_date, head_of_account, transaction_id, passbook_no, 
        customer_id, actual_paid, penalty_percent, penalty_rs, total_penalty, 
        cashback_percent, cashback_amount, fees_type, adm_receipt_no, 
        enr_receipt_no, payment_mode, cheque_no, cheque_date, cheque_bank, 
        utr_no, transfer_type, company_bank, amount_words, remarks, cashier_signature, authorized_signature, recp_status
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

    $pdo->prepare($sql)->execute([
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
        (!empty($enr_no) ? $enr_no : null),
        ($post['payment_mode'] ?? ''),
        (!empty($post['cheque_no']) ? $post['cheque_no'] : null),
        (!empty($post['cheque_date']) ? $post['cheque_date'] : null),
        (!empty($post['cheque_bank']) ? $post['cheque_bank'] : null),
        (!empty($post['utr_no']) ? $post['utr_no'] : null),
        (!empty($post['transfer_type']) ? $post['transfer_type'] : null),
        (!empty($post['company_bank']) ? $post['company_bank'] : null),
        ($post['amount_words'] ?? ''),
        ($post['remarks'] ?? ''),
        ($post['cashier_signature'] ?? ''),
        ($post['authorized_signature'] ?? ''),
        $status
    ]);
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
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "employeesidepanelheader.php"; ?>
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
                                        <label class="fw-bold text-primary small">Search Sales ID / Passbook</label>
                                        <input type="text" id="txn_search_input" name="search_query" list="combinedList" class="form-control border-primary" placeholder="Type here...">
                                        <datalist id="combinedList">
                                            <?php foreach ($salesTxns as $s) echo "<option value='{$s['transaction_id']}'>Txn ID</option>"; ?>
                                            <?php foreach ($passbookList as $p) echo "<option value='{$p['passbook_no']}'>Passbook</option>"; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div id="dynamic_section" style="display:none;" class="mt-4 border-top pt-4">
                                    <div class="row g-3">
                                        <div class="col-md-3"><label class="small fw-bold">Received From</label><input type="text" id="customer_name_display" class="form-control readonly-field" readonly><input type="hidden" name="customer_id" id="customer_id_hidden"><input type="hidden" name="transaction_id" id="transaction_id_hidden"></div>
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
                                        <div class="col-md-2 d-flex align-items-end"><button type="button" class="btn btn-dark w-100 fw-bold" id="btn_open_cb_modal" style="height: 45px;">Apply Now</button></div>
                                    </div>

                                    <div class="row g-3 mt-2">
                                        <div class="col-md-4" id="adm_recp_container" style="display:none;">
                                            <label class="small fw-bold text-success">Admission Receipt No.</label>
                                            <input type="text" name="adm_receipt_no" id="adm_receipt_no" class="form-control border-success receipt-check" data-type="Admission" value="<?= $next_adm_no ?>">
                                            <span id="adm_status" class="receipt-status"></span>
                                        </div>
                                        <div class="col-md-4" id="enr_recp_container" style="display:none;">
                                            <label class="small fw-bold text-success">Receipt No.</label>
                                            <input type="text" name="enr_receipt_no" id="enr_receipt_no" class="form-control border-success receipt-check" data-type="Enrollment" value="<?= $next_enr_no ?>">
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

                                    <?php
                                    try {
                                        $stmtEmp = $pdo->prepare("SELECT member_id COLLATE utf8mb4_general_ci AS id, full_name COLLATE utf8mb4_general_ci AS name FROM adm_regist WHERE emp_status='active' ORDER BY name ASC");
                                        $stmtEmp->execute();
                                        $allEmployees = $stmtEmp->fetchAll(PDO::FETCH_ASSOC);
                                    } catch (PDOException $e) {
                                    }

                                    try {
                                        $stmtAcc = $pdo->prepare("SELECT member_id COLLATE utf8mb4_general_ci AS id, full_name COLLATE utf8mb4_general_ci AS name FROM adm_regist WHERE emp_status = 'active' AND (designation = 'ACCOUNTANT' OR TRIM(REPLACE(designation, ',', '')) = 'ACCOUNT OFFICER') ORDER BY name ASC");
                                        $stmtAcc->execute();
                                        $accountants = $stmtAcc->fetchAll(PDO::FETCH_ASSOC);
                                    } catch (PDOException $e) {
                                    }
                                    ?>
                                    <div class="row mt-4">
                                        <div class="col-md-6">
                                            <label class="small fw-bold">Approved By Signature</label>
                                            <input type="text" name="cashier_signature" id="cashier_signature_input" class="form-control" list="signatureListRV" placeholder="-- Select / Type Employee --" required>
                                            <datalist id="signatureListRV">
                                                <?php foreach ($allEmployees as $row): ?><option value="<?= htmlspecialchars($row['id']) ?>"><?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?></option><?php endforeach; ?>
                                            </datalist>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="small fw-bold">Authorized Signatory</label>
                                            <input type="text" name="authorized_signature" id="authorized_signature_input" class="form-control" list="signatureListRV1" placeholder="-- Select / Type Employee --" required>
                                            <datalist id="signatureListRV1">
                                                <?php foreach ($accountants as $row): ?><option value="<?= htmlspecialchars($row['id']) ?>"><?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?></option><?php endforeach; ?>
                                            </datalist>
                                        </div>
                                    </div>

                                    <div class="row mt-4">
                                        <div class="col-md-4"><label class="fw-bold">Amount to Pay</label><input type="number" name="actual_paid" id="amount_input" class="form-control form-control-lg border-success" required></div>
                                        <div class="col-md-8"><label class="fw-bold">Amount in Words</label><input type="text" name="amount_words" id="amount_words_display" class="form-control readonly-field" readonly></div>
                                    </div>

                                    <div class="row mt-4 text-center">
                                        <div class="col-md-12" id="txn_status_alert" style="display:none;"></div>
                                        <input type="hidden" name="edit_rv_no" id="edit_rv_no" value="">

                                        <!-- 🔥 RBAC CONDITIONAL SAVE / REQUEST BUTTONS 🔥 -->
                                        <div class="col-md-3 mx-auto" id="save_btn_container">
                                            <?php if (isset($_GET['request']) && $_GET['request'] == '1'): ?>
                                                <button type="submit" name="request_rv" id="btn_save" class="btn btn-warning btn-lg w-100 shadow fw-bold"><i class="mdi mdi-send"></i> REQUEST VOUCHER</button>
                                            <?php else: ?>
                                                <button type="submit" name="save" id="btn_save" class="btn btn-primary btn-lg w-100 shadow fw-bold">SAVE RECEIPT VOUCHER</button>
                                            <?php endif; ?>

                                            <button type="submit" name="update" id="btn_update" class="btn btn-warning btn-lg w-100 shadow fw-bold" style="display:none;">
                                                <?= (isset($_GET['request']) && $_GET['request'] == '1') ? 'UPDATE REQUEST' : 'UPDATE RECEIPT VOUCHER' ?>
                                            </button>
                                            <button type="button" id="btn_cancel_edit" class="btn btn-secondary btn-sm mt-2 w-100 fw-bold" style="display:none;">Cancel Edit</button>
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
                                    <th class="text-dark">Available</th>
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
                                    SELECT MAX(dv.id) AS id, dv.rv_no, MAX(dv.recp_status) AS recp_status,
                                        dv.passbook_no, dv.transaction_id, dv.voucher_date, dv.payment_mode,
                                        GROUP_CONCAT(DISTINCT dv.fees_type SEPARATOR ' & ') AS fees_type,
                                        MAX(dv.adm_receipt_no) AS adm_receipt_no, MAX(dv.enr_receipt_no) AS enr_receipt_no,
                                        SUM(dv.actual_paid) AS actual_paid, tl.ledger_name AS head_of_account_name,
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
                                    WHERE dv.actual_paid > 0
                                    GROUP BY dv.rv_no, dv.passbook_no, dv.transaction_id, dv.voucher_date, dv.payment_mode, dv.customer_id, tl.ledger_name,
                                        CASE WHEN dv.fees_type = 'Admission' THEN 'Admission' ELSE 'Merged_Rest' END
                                    ORDER BY MAX(dv.id) DESC
                                ");

                                while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
                                    $status = $row['recp_status'] ?? 'active';

                                    // 🔥 ACTION BUTTON FOR MODAL
                                    $btnAction = '<button type="button" class="btn btn-info btn-sm text-white" onclick="openActionModal(' . $row['id'] . ', \'' . $status . '\', \'' . $row['rv_no'] . '\', \'' . $row['transaction_id'] . '\')">Action</button>';

                                    if ($status === 'cancel') {
                                        $btnAction .= '<br><span class="badge bg-danger mt-1">Cancelled</span>';
                                    } elseif ($status === 'pending') {
                                        $btnAction .= '<br><span class="badge bg-warning text-dark mt-1">Pending</span>';
                                    } elseif ($status === 'reject') {
                                        $btnAction .= '<br><span class="badge bg-dark mt-1">Rejected</span>';
                                    }

                                    $encrypted_amt = base64_encode(json_encode(['amt' => $row['actual_paid'], 'key' => 'janki123']));
                                ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= $btnAction ?></td>
                                        <td>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input available-toggle" type="checkbox" data-row-id="<?= $row['id'] ?>" data-amt="<?= urlencode($encrypted_amt) ?>" checked style="cursor: pointer;">
                                            </div>
                                        </td>
                                        <td><?= $row['rv_no'] ?></td>
                                        <td><?= ($row['fees_type'] == 'Admission') ? $row['adm_receipt_no'] : $row['enr_receipt_no'] ?></td>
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
            <?php include "employee-footer.php"; ?>
        </div>
    </div>

    <!-- Action Buttons Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1" aria-labelledby="actionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalLabel">Choose Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center d-grid gap-2">
                    <div id="modal-action-buttons"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals for IFRAME -->
    <div class="modal fade" id="cashbackIframeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-xl" role="document" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Cashback Settlement (Debit Voucher)</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);"><iframe id="cb_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe></div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="structureIframeModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-lg modal-xl" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">⚠️ MANDATORY: Assign Commission Structure</h5>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);"><iframe id="structure_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe></div>
            </div>
        </div>
    </div>

    <input type="hidden" id="modal_trigger_flag" value="<?php echo (isset($trigger_commission_modal) && $trigger_commission_modal) ? 'yes' : 'no'; ?>">
    <input type="hidden" id="modal_pb_val" value="<?php echo isset($newly_assigned_pb) ? htmlspecialchars($newly_assigned_pb, ENT_QUOTES) : ''; ?>">

    <!-- Scripts -->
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

    <!-- JS VARIABLES FOR PERMISSIONS -->
    <script>
        const ActionPermissions = {
            print: <?= (isset($_GET['print']) && $_GET['print'] == '1') ? 'true' : 'false' ?>,
            edit: <?= (isset($_GET['edit']) && $_GET['edit'] == '1') ? 'true' : 'false' ?>,
            cancel: <?= (isset($_GET['cancel']) && $_GET['cancel'] == '1') ? 'true' : 'false' ?>,
            delete: <?= (isset($_GET['delete']) && $_GET['delete'] == '1') ? 'true' : 'false' ?>,
            allot: <?= (isset($_GET['allot']) && $_GET['allot'] == '1') ? 'true' : 'false' ?>
        };
    </script>

    <script>
        // DataTables Init
        $(document).ready(function() {
            var table = $('#receiptTable').DataTable({
                dom: 'Bfrtip',
                pageLength: 10,
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    filename: function() {
                        return "RV's_Details_" + new Date().toLocaleString('default', {
                            month: 'long'
                        }).toLowerCase();
                    },
                    exportOptions: {
                        columns: function(idx, data, node) {
                            var header = $('#receiptTable thead th').eq(idx).text().trim().toLowerCase();
                            return header !== "action";
                        },
                        modifier: {
                            page: 'all'
                        },
                        format: {
                            body: function(data, row, column, node) {
                                if ($(node).find("img").length > 0 || $(node).find("a").length > 0) {
                                    return "Available on Website";
                                }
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
            return str + "Rupees Only";
        }

        $(document).ready(function() {
            $('#txn_search_input').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    let val = $(this).val().trim();
                    if (val.length >= 5) {
                        window.fetchTransactionDetails(val);
                    }
                    return false;
                }
            });

            $('#txn_search_input').on('input', function() {
                let val = $(this).val().trim();
                let isDatalistSelection = false;
                $('#combinedList option').each(function() {
                    if ($(this).val() === val) {
                        isDatalistSelection = true;
                        return false;
                    }
                });
                if (isDatalistSelection && val.length >= 1) {
                    window.fetchTransactionDetails(val);
                }
            });

            $('#txn_search_input').on('change', function() {
                let val = $(this).val().trim();
                if (val.length >= 1) {
                    window.fetchTransactionDetails(val);
                }
            });

            window.fetchTransactionDetails = function(val, exclude_rv = '', callback = null) {
                $.post('', {
                    action: 'fetch_txn_details',
                    search_query: val,
                    exclude_rv: exclude_rv
                }, function(res) {
                    try {
                        let json = JSON.parse(res);
                        if (json.status === 'success') {
                            $('#customer_name_display').val(json.data.customer_name);
                            $('#customer_id_hidden').val(json.data.customer_id);
                            $('#transaction_id_hidden').val(json.data.transaction_id);

                            txnData.totalNet = parseFloat(json.data.net_amount) || 0;
                            txnData.totalPaid = parseFloat(json.paid_sum) || 0;
                            txnData.totalPastPen = parseFloat(json.total_past_penalty) || 0;

                            $('#net_amt_display').val(txnData.totalNet.toFixed(2));
                            $('#claimed_cb_amount').val(0);
                            $('#claimed_cb_alert, #live_cashback_row').hide();
                            $('#amount_input, #amount_words_display').val('');

                            if (parseFloat(json.waterfall.rem_admission) <= 0) $('#chk_adm').closest('.col-md-3').hide();
                            else $('#chk_adm').closest('.col-md-3').show();
                            if (parseFloat(json.waterfall.rem_enrollment) <= 0) $('#chk_enr').closest('.col-md-3').hide();
                            else $('#chk_enr').closest('.col-md-3').show();
                            if (parseFloat(json.waterfall.rem_allotment) <= 0) $('#chk_alt').closest('.col-md-3').hide();
                            else $('#chk_alt').closest('.col-md-3').show();
                            $('#chk_prm').closest('.col-md-3').show();

                            if (json.existing_passbook && json.existing_passbook !== "") {
                                $('#passbook_no_input').val(json.existing_passbook).attr('readonly', 'readonly').addClass('readonly-field');
                                $('#passbook_container').show();
                            } else {
                                $('#passbook_no_input').val('').removeAttr('readonly').removeClass('readonly-field');
                                $('#passbook_container').hide();
                            }

                            if (json.penalty_applicable) {
                                $('#penalty_row').slideDown();
                            } else {
                                $('#penalty_row').slideUp();
                                $('#pen_perc, #pen_rs, #total_penalty_display').val(0);
                            }

                            updateLiveBalance();
                            $('#dynamic_section').fadeIn();

                            let s_status = json.sale_status ? json.sale_status.toString().trim().toUpperCase() : 'UNKNOWN';
                            if (s_status === 'CANCELLED' || s_status === 'CANCEL' || s_status === 'SOLD') {
                                $('#txn_status_alert').html(`<div class="alert alert-danger shadow-sm border border-danger fw-bold fs-5 py-3">🚫 THIS TRANSACTION IS ${s_status}</div>`).show();
                                $('#save_btn_container').hide();
                                $('#amount_input, #payment_mode').prop('required', false).prop('disabled', true);
                            } else {
                                $('#txn_status_alert').hide();
                                $('#save_btn_container').show();
                                $('#amount_input, #payment_mode').prop('required', true).prop('disabled', false);
                            }
                            if (callback) callback();
                        } else {
                            alert(json.msg);
                        }
                    } catch (e) {}
                });
            }

            // A helper to mimic clicking edit
            window.triggerEdit = function(rv_no, txn_id) {
                $('#actionModal').modal('hide');

                $('#edit_rv_no').val(rv_no);
                $('#btn_save').hide();
                $('#btn_update, #btn_cancel_edit').show();
                $('#txn_search_input').val(txn_id);

                window.fetchTransactionDetails(txn_id, rv_no, function() {
                    $.post('', {
                        action: 'fetch_edit_voucher',
                        rv_no: rv_no
                    }, function(res) {
                        try {
                            let json = JSON.parse(res);
                            if (json.status === 'success') {
                                let d = json.data;
                                let totalAmt = parseFloat(d.total_cash) || 0;
                                $('#amount_input').val(totalAmt);
                                $('#amount_words_display').val(numberToWords(totalAmt));
                                $('#cashier_signature_input').val(d.cashier_signature);
                                $('#authorized_signature_input').val(d.authorized_signature);
                                $('#payment_mode').val(d.payment_mode).trigger('change');

                                if (parseFloat(d.total_pen) > 0) {
                                    $('#penalty_row').show();
                                    $('#pen_perc').val(d.pen_perc);
                                    $('#pen_rs').val(d.pen_rs);
                                    $('#total_penalty_display').val(d.total_pen);
                                }
                                if (parseFloat(d.total_cb) > 0) {
                                    $('#live_cashback_row').show();
                                    $('#cb_perc_display').val(d.cb_perc);
                                    $('#cb_amt_display').val(d.total_cb);
                                    $('#claimed_cb_amount').val(d.total_cb);
                                    $('#claimed_cb_amt_span').text(d.total_cb);
                                    $('#claimed_cb_alert').show();
                                }
                                if (d.payment_mode === 'Cheque') {
                                    $('input[name="cheque_no"]').val(d.cheque_no);
                                    $('input[name="cheque_date"]').val(d.cheque_date);
                                    $('input[name="cheque_bank"]').val(d.cheque_bank);
                                } else if (d.payment_mode === 'Bank Transfer') {
                                    $('input[name="utr_no"]').val(d.utr_no);
                                    $('select[name="transfer_type"]').val(d.transfer_type);
                                    $('select[name="company_bank"]').val(d.company_bank);
                                }
                                $('textarea[name="remarks"]').val(d.remarks);

                                let paidFees = d.paid_fees ? d.paid_fees.split(',') : [];
                                if (paidFees.includes('Admission')) {
                                    $('#chk_adm').prop('checked', true).trigger('change');
                                }
                                if (paidFees.includes('Enrollment')) {
                                    $('#chk_enr').prop('checked', true).trigger('change');
                                }
                                if (paidFees.includes('Allotment')) {
                                    $('#chk_alt').prop('checked', true).trigger('change');
                                }
                                if (paidFees.includes('Premium')) {
                                    $('#chk_prm').prop('checked', true).trigger('change');
                                }

                                if (d.adm_recp) {
                                    $('#adm_receipt_no').val(d.adm_recp).trigger('input');
                                }
                                if (d.enr_recp) {
                                    $('#enr_receipt_no').val(d.enr_recp).trigger('input');
                                }

                                $('#passbook_no_input').val(d.passbook_no).removeAttr('readonly').removeClass('readonly-field').trigger('input');
                                $('#passbook_container').show();

                                updateLiveBalance();
                                $('html, body').animate({
                                    scrollTop: $('#rvForm').offset().top - 50
                                }, 'slow');
                            } else {
                                alert(json.msg);
                            }
                        } catch (e) {}
                    });
                });
            }

            $(document).on('click', '.edit-btn', function() {
                window.triggerEdit($(this).attr('data-rv'), $(this).attr('data-txn'));
            });

            $('#btn_cancel_edit').on('click', function() {
                $('#rvForm')[0].reset();
                $('#edit_rv_no').val('');
                $('#dynamic_section').fadeOut();
                $('#btn_save').show();
                $('#btn_update, #btn_cancel_edit').hide();
                $('#amount_words_display').val('');
                $('.receipt-status').text('');
            });

            $('#pen_perc, #pen_rs').on('input', function() {
                let net = parseFloat($('#net_amt_display').val()) || 0,
                    perc = parseFloat($('#pen_perc').val()) || 0,
                    rs = parseFloat($('#pen_rs').val()) || 0;
                $('#total_penalty_display').val(((net * perc / 100) + rs).toFixed(2));
                updateLiveBalance();
            });

            $('#amount_input').on('input', function() {
                let amt = parseFloat($(this).val()) || 0,
                    vDate = $('#v_date').val();
                updateLiveBalance();
                $('#amount_words_display').val(numberToWords(amt));

                if (amt > 0 && !$('#edit_rv_no').val()) {
                    $.post('', {
                        action: 'check_cashback',
                        amount: amt,
                        date: vDate
                    }, function(res) {
                        try {
                            let json = JSON.parse(res);
                            if (parseFloat(json.cashback_percent) > 0 && parseFloat($('#claimed_cb_amount').val()) === 0) {
                                $('#cb_perc_display').val(json.cashback_percent).trigger('input');
                                $('#live_cashback_row').slideDown();
                            } else {
                                $('#live_cashback_row').slideUp();
                            }
                        } catch (e) {}
                    });
                } else if (!$('#edit_rv_no').val()) {
                    $('#live_cashback_row').slideUp();
                }
            });

            $('#cb_perc_display').on('input', function() {
                let baseAmt = parseFloat($('#amount_input').val()) || 0,
                    perc = parseFloat($(this).val()) || 0;
                if (baseAmt > 0) {
                    $('#cb_amt_display').val(((baseAmt * perc) / 100).toFixed(2));
                } else {
                    $('#cb_amt_display').val('');
                }
            });

            $('#cb_amt_display').on('input', function() {
                let baseAmt = parseFloat($('#amount_input').val()) || 0,
                    cbAmt = parseFloat($(this).val()) || 0;
                if (baseAmt > 0) {
                    $('#cb_perc_display').val(((cbAmt / baseAmt) * 100).toFixed(2));
                } else {
                    $('#cb_perc_display').val('');
                }
            });

            $(document).on('input', '.receipt-check', function() {
                let input = $(this),
                    val = input.val().trim(),
                    type = input.attr('data-type'),
                    excludeRv = $('#edit_rv_no').val() || '';
                let statusSpan = (type === 'Admission') ? $('#adm_status') : $('#enr_status');

                if (val.length < 1) {
                    statusSpan.text('');
                    return;
                }
                $.post('', {
                    action: 'check_receipt_no',
                    receipt_val: val,
                    type: type,
                    exclude_rv: excludeRv
                }, function(res) {
                    let json = JSON.parse(res);
                    if (json.exists) statusSpan.html('❌ Taken').css('color', 'red');
                    else statusSpan.html('✅ Available').css('color', 'green');
                });
            });

            $(document).on('input', '#passbook_no_input', function() {
                let input = $(this),
                    val = input.val().trim(),
                    excludeTxn = $('#transaction_id_hidden').val() || '',
                    statusSpan = $('#pb_status');
                if (input.attr('readonly') || val.length < 1) {
                    statusSpan.text('');
                    return;
                }
                $.post('', {
                    action: 'check_passbook_no',
                    passbook_val: val,
                    exclude_txn: excludeTxn
                }, function(res) {
                    let json = JSON.parse(res);
                    if (json.exists) statusSpan.html('❌ Taken by another Txn').css('color', 'red');
                    else statusSpan.html('✅ Available').css('color', 'green');
                });
            });

            $('.fee-check').on('change', function() {
                let adm = $('#chk_adm').is(':checked'),
                    enr = $('#chk_enr').is(':checked'),
                    alt = $('#chk_alt').is(':checked'),
                    prm = $('#chk_prm').is(':checked');
                if (adm) $('#adm_recp_container').fadeIn();
                else $('#adm_recp_container').fadeOut();
                if (enr || alt || prm) $('#enr_recp_container').fadeIn();
                else $('#enr_recp_container').fadeOut();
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

            $('#rvForm').on('submit', function(e) {
                if (!txnData.totalNet) return true;

                let currentCash = parseFloat($('#amount_input').val()) || 0,
                    currentCb = parseFloat($('#claimed_cb_amount').val()) || 0;
                let totalPower = currentCash + currentCb;
                if (totalPower <= 0) return true;

                let projectedTotal = txnData.totalPaid + totalPower,
                    threshold_25 = txnData.totalNet * 0.25,
                    capLevel3 = Math.max(16100, threshold_25);
                let needsAdm = false,
                    needsEnr = false,
                    needsAlt = false,
                    needsPrm = false;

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
                    alert("⚠️ WARNING!\nAmount is crossing limits. The payment falls into these missing categories:\n👉 " + missing.join(", ") + "\nPlease TICK these boxes.");
                    return false;
                }

                let isAdmChecked = $('#chk_adm').is(':checked'),
                    isEnrChecked = $('#chk_enr').is(':checked') || $('#chk_alt').is(':checked') || $('#chk_prm').is(':checked');
                let admReceiptVal = $('#adm_receipt_no').val().trim(),
                    enrReceiptVal = $('#enr_receipt_no').val().trim();

                if (isAdmChecked && admReceiptVal === "") {
                    e.preventDefault();
                    alert("❌ ERROR: Please enter the 'Admission Receipt No.'");
                    $('#adm_receipt_no').focus();
                    return false;
                }
                if (isEnrChecked && enrReceiptVal === "") {
                    e.preventDefault();
                    alert("❌ ERROR: Please enter the 'Receipt No.'");
                    $('#enr_receipt_no').focus();
                    return false;
                }

                let admStatus = $('#adm_status').text(),
                    enrStatus = $('#enr_status').text(),
                    pbStatus = $('#pb_status').text();

                if (isAdmChecked && admStatus.includes('Taken')) {
                    e.preventDefault();
                    alert("❌ ERROR: Admission Receipt No. is Taken!");
                    $('#adm_receipt_no').focus();
                    return false;
                }
                if (isEnrChecked && enrStatus.includes('Taken')) {
                    e.preventDefault();
                    alert("❌ ERROR: Receipt No. is Taken!");
                    $('#enr_receipt_no').focus();
                    return false;
                }
                if (pbStatus.includes('Taken')) {
                    e.preventDefault();
                    alert("❌ ERROR: Passbook is assigned to another user!");
                    $('#passbook_no_input').focus();
                    return false;
                }

                return true;
            });

            $(document).on('click', '#btn_open_cb_modal', function() {
                let customer = $('#customer_id_hidden').val(),
                    liveAmt = $('#cb_amt_display').val();
                if (liveAmt <= 0) {
                    alert("Cashback amount is 0");
                    return;
                }
                $('#cb_iframe').attr('src', 'dv_cashback.php?amount=' + liveAmt + '&paid_to=' + encodeURIComponent(customer));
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
                    window.location.href = window.location.pathname + window.location.search;
                }
            }, false);

            let triggerModal = $('#modal_trigger_flag').val(),
                pbToAssign = $('#modal_pb_val').val();
            if (triggerModal === 'yes' && pbToAssign !== "") {
                $('#structure_iframe').attr('src', 'generate_commission_form_only.php?auto_pb=' + encodeURIComponent(pbToAssign));
                $('#structureIframeModal').modal('show');
            }
        });

        // 🔥 SMART ACTION MODAL LOGIC (RBAC) 🔥
        function openActionModal(id, status, rv_no, txn_id) {
            let actionHtml = '';
            let searchParams = window.location.search; // Retain current URL permissions

            if (status === 'pending') {
                actionHtml += `<a href="?approve_id=${id}${searchParams.replace('?','&')}" class="btn btn-success fw-bold w-100 mb-2" onclick="return confirm('Approve this voucher?')"><i class="mdi mdi-check-circle"></i> Approve</a>`;
                actionHtml += `<a href="?reject_id=${id}${searchParams.replace('?','&')}" class="btn btn-dark fw-bold w-100 mb-2" onclick="return confirm('Reject this voucher?')"><i class="mdi mdi-close-circle"></i> Reject</a>`;
                if (ActionPermissions.edit) actionHtml += `<button type="button" class="btn btn-warning w-100 mb-2" onclick="window.triggerEdit('${rv_no}', '${txn_id}')">Edit</button>`;
            } else if (status === 'cancel' || status === 'reject') {
                if (ActionPermissions.print) {
                    let amtStr = document.querySelector(`.available-toggle[data-row-id="${id}"]`)?.getAttribute('data-amt') || '';
                    actionHtml += `<a href="print_rv.php?id=${id}&amt=${amtStr}&available=1" id="modal-print-btn" target="_blank" class="btn btn-success w-100 mb-2">Print</a>`;
                }
                if (ActionPermissions.cancel) actionHtml += `<a href="?restore_id=${id}${searchParams.replace('?','&')}" class="btn btn-primary w-100 mb-2" onclick="return confirm('Are you sure you want to restore this voucher back to active?')">Restore</a>`;
            } else {
                // Active Status
                if (ActionPermissions.edit) actionHtml += `<button type="button" class="btn btn-warning w-100 mb-2" onclick="window.triggerEdit('${rv_no}', '${txn_id}')">Edit</button>`;
                if (ActionPermissions.delete) actionHtml += `<a href="?delete=${id}${searchParams.replace('?','&')}" class="btn btn-danger w-100 mb-2" onclick="return confirm('Are you sure you want to delete this voucher?')">Delete</a>`;
                if (ActionPermissions.cancel) actionHtml += `<a href="?cancel_id=${id}${searchParams.replace('?','&')}" class="btn btn-secondary w-100 mb-2" onclick="return confirm('Are you sure you want to cancel this voucher?')">Cancel</a>`;
                if (ActionPermissions.print) {
                    let amtStr = document.querySelector(`.available-toggle[data-row-id="${id}"]`)?.getAttribute('data-amt') || '';
                    actionHtml += `<a href="print_rv.php?id=${id}&amt=${amtStr}&available=1" id="modal-print-btn" target="_blank" class="btn btn-success w-100 mb-2">Print</a>`;
                }
                if (ActionPermissions.allot) actionHtml += `<a href="#" class="btn btn-info w-100 mb-2">Allot</a>`;
            }

            $('#modal-action-buttons').html(actionHtml);

            const checkbox = document.querySelector(`.available-toggle[data-row-id="${id}"]`);
            if (checkbox && ActionPermissions.print) {
                const printBtn = document.getElementById('modal-print-btn');
                if (printBtn) {
                    printBtn.href = `print_rv.php?id=${id}&amt=${checkbox.getAttribute('data-amt')}&available=${checkbox.checked ? 1 : 0}`;
                }
            }

            $('#actionModal').modal('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('change', function(e) {
                if (e.target && e.target.classList.contains('available-toggle')) {
                    const rowId = e.target.getAttribute('data-row-id'),
                        amtStr = e.target.getAttribute('data-amt');
                    const printLink = document.getElementById('print-link-' + rowId);
                    if (printLink) {
                        printLink.href = "print_rv.php?id=" + rowId + "&amt=" + amtStr + "&available=" + (e.target.checked ? 1 : 0);
                    }
                }
            });
        });
    </script>

    <script>
$(document).ready(function() {
    // 🔥 100% BULLETPROOF MODAL CLOSE FIX 🔥
    $(document).on('click', '.btn-close, .btn-close-white, [data-bs-dismiss="modal"], [data-dismiss="modal"]', function(e) {
        e.preventDefault();
        
        let $modal = $(this).closest('.modal');
        
        // 1. Try Bootstrap 5 standard hide
        try {
            let bsModal = bootstrap.Modal.getInstance($modal[0]);
            if (bsModal) { bsModal.hide(); }
        } catch (err) { console.log(err); }

        // 2. Try Bootstrap 3/4 jQuery hide
        try {
            $modal.modal('hide');
        } catch(err) {}

        // 3. Force CSS & Backdrop cleanup (Ultimate Fallback)
        $modal.removeClass('show').css('display', 'none').attr('aria-hidden', 'true');
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open').css({
            'padding-right': '', 
            'overflow': 'auto'
        });
    });
});
</script>
</body>

</html>