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


/* =======================================================
   🔥 DATABASE TABLE AUTO-CREATION FOR REFUNDS
======================================================= */
$pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_refund` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` varchar(100) DEFAULT NULL,
  `pb_no` varchar(100) DEFAULT NULL,
  `customer_id` varchar(100) DEFAULT NULL,
  `net_amount` decimal(15,2) DEFAULT 0.00,
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `refund_amount` decimal(15,2) DEFAULT 0.00,
  `left_amount` decimal(15,2) DEFAULT 0.00,
  `refund_percentage` decimal(5,2) DEFAULT 0.00,
  `paid_refund_amount` decimal(15,2) DEFAULT 0.00,
  `paid_refund_percentage` decimal(5,2) DEFAULT 0.00,
  `ref_dv_no` varchar(100) DEFAULT NULL,
  `refund_status` varchar(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `txn_unique` (`transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

$col_check = $pdo->query("SHOW COLUMNS FROM `tbl_refund` LIKE 'ref_dv_no'")->fetch();
if (!$col_check) {
    $pdo->exec("ALTER TABLE `tbl_refund` ADD `ref_dv_no` varchar(100) DEFAULT NULL AFTER `refund_percentage`");
}

/* =======================================================
   🔥 RBAC ACTIONS (APPROVE, REJECT, RESTORE, DELETE, CANCEL)
======================================================= */
# ---------------- APPROVE ----------------
if (isset($_GET['approve_txn'])) {
    $pdo->prepare("UPDATE tbl_refund SET refund_status = 'Refunded' WHERE transaction_id = ?")->execute([$_GET['approve_txn']]);
    echo "<script>alert('Refund Approved!'); window.location.href=window.location.pathname + window.location.search;</script>";
    exit;
}
# ---------------- REJECT ----------------
if (isset($_GET['reject_txn'])) {
    $pdo->prepare("UPDATE tbl_refund SET refund_status = 'reject' WHERE transaction_id = ?")->execute([$_GET['reject_txn']]);
    echo "<script>alert('Refund Rejected!'); window.location.href=window.location.pathname + window.location.search;</script>";
    exit;
}
# ---------------- RESTORE ----------------
if (isset($_GET['restore_txn'])) {
    $pdo->prepare("UPDATE tbl_refund SET refund_status = 'Pending' WHERE transaction_id = ?")->execute([$_GET['restore_txn']]);
    echo "<script>alert('Refund Restored!'); window.location.href=window.location.pathname + window.location.search;</script>";
    exit;
}
# ---------------- CANCEL ----------------
if (isset($_GET['cancel_txn'])) {
    $pdo->prepare("UPDATE tbl_refund SET refund_status = 'cancel' WHERE transaction_id = ?")->execute([$_GET['cancel_txn']]);
    echo "<script>alert('Refund Cancelled!'); window.location.href=window.location.pathname + window.location.search;</script>";
    exit;
}
# ---------------- DELETE ----------------
if (isset($_GET['delete_txn'])) {
    $pdo->prepare("DELETE FROM tbl_refund WHERE transaction_id = ?")->execute([$_GET['delete_txn']]);
    echo "<script>alert('Refund Deleted!'); window.location.href=window.location.pathname + window.location.search;</script>";
    exit;
}


/* =======================================================
   🔥 AJAX: SET BASE REFUND STRUCTURE (FIRST TIME)
======================================================= */
if (isset($_POST['action']) && $_POST['action'] === 'set_base_refund') {
    $txn_id = trim($_POST['txn_id']);
    $pb_no = trim($_POST['pb_no']);
    $cust_id = trim($_POST['cust_id']);
    $net_amount = (float)$_POST['net_amount'];
    $total_paid = (float)$_POST['total_paid'];
    $refund_perc = (float)$_POST['refund_perc'];
    $refund_amt = (float)$_POST['refund_amt'];

    $left_amt = $total_paid - $refund_amt; // Company profit

    // Check if it's a request
    $is_request = (isset($_GET['request']) && $_GET['request'] == '1');
    $status = $is_request ? 'pending' : 'Pending';

    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbl_refund 
            (transaction_id, pb_no, customer_id, net_amount, paid_amount, refund_amount, left_amount, refund_percentage, refund_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            refund_amount = VALUES(refund_amount), left_amount = VALUES(left_amount), refund_percentage = VALUES(refund_percentage)
        ");
        if ($stmt->execute([$txn_id, $pb_no, $cust_id, $net_amount, $total_paid, $refund_amt, $left_amt, $refund_perc, $status])) {
            echo json_encode(['status' => 'success', 'real_refund' => $refund_amt, 'left_amt' => $left_amt]);
        } else {
            echo json_encode(['status' => 'error']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
    exit;
}

/* =======================================================
   🔥 PROCESS REFUND FORM SUBMISSION
======================================================= */
if (isset($_POST['process_refund'])) {
    $txn_id = trim($_POST['modal_txn_id']);
    $pb_no = trim($_POST['modal_pb_no']);
    $cust_id = trim($_POST['modal_cust_id']);

    $net_amount = (float)($_POST['modal_net_amount'] ?? 0);
    $total_paid = (float)($_POST['modal_total_paid'] ?? 0);

    $chk_base = $pdo->prepare("SELECT refund_amount, left_amount FROM tbl_refund WHERE transaction_id = ?");
    $chk_base->execute([$txn_id]);
    $base_data = $chk_base->fetch(PDO::FETCH_ASSOC);

    $real_refund = $base_data ? (float)$base_data['refund_amount'] : 0;
    $left_amt = $base_data ? (float)$base_data['left_amount'] : 0;

    $now_paying_amt = (float)($_POST['modal_now_paying_amt'] ?? 0);
    $ref_dv_no = trim($_POST['modal_ref_dv_no'] ?? '');

    try {
        $chk = $pdo->prepare("SELECT paid_refund_amount FROM tbl_refund WHERE transaction_id = ?");
        $chk->execute([$txn_id]);
        $existing = $chk->fetch(PDO::FETCH_ASSOC);
        $already_paid = $existing ? (float)$existing['paid_refund_amount'] : 0;

        $new_paid_refund = $already_paid + $now_paying_amt;
        $new_percentage = ($total_paid > 0) ? ($new_paid_refund / $total_paid) * 100 : 0;

        // 🔥 RBAC Request Status Logic
        $is_request = (isset($_GET['request']) && $_GET['request'] == '1');
        $status = ($new_paid_refund >= $real_refund) ? 'Refunded' : 'Partial Refund';
        if ($is_request) {
            $status = 'pending';
        }

        $stmt = $pdo->prepare("
            INSERT INTO tbl_refund 
            (transaction_id, pb_no, customer_id, net_amount, paid_amount, refund_amount, left_amount, paid_refund_amount, paid_refund_percentage, ref_dv_no, refund_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            paid_refund_amount = VALUES(paid_refund_amount), 
            paid_refund_percentage = VALUES(paid_refund_percentage), 
            ref_dv_no = VALUES(ref_dv_no), 
            refund_status = VALUES(refund_status),
            left_amount = VALUES(left_amount)
        ");

        $stmt->execute([
            $txn_id,
            $pb_no,
            $cust_id,
            $net_amount,
            $total_paid,
            $real_refund,
            $left_amt,
            $new_paid_refund,
            $new_percentage,
            $ref_dv_no,
            $status
        ]);

        $msg = $is_request ? 'Refund Requested Successfully!' : 'Refund Processed Successfully!';
        echo "<script>alert('$msg'); window.location.href=window.location.pathname + window.location.search;</script>";
        exit;
    } catch (Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}
/* =======================================================
   🔥 FETCH CANCELLED SALES & REFUND DATA (WITH DATE FILTER)
======================================================= */
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

$date_cond = "";
$params = [];

// Date Filtering Logic (tbl_sales के booking_date के हिसाब से)
if (!empty($start_date) && !empty($end_date)) {
    $date_cond = " AND DATE(s.booking_date) BETWEEN ? AND ? ";
    $params[] = $start_date;
    $params[] = $end_date;
} elseif (!empty($start_date)) {
    $date_cond = " AND DATE(s.booking_date) >= ? ";
    $params[] = $start_date;
} elseif (!empty($end_date)) {
    $date_cond = " AND DATE(s.booking_date) <= ? ";
    $params[] = $end_date;
}

$sql = "
    SELECT 
        s.transaction_id, 
        s.net_amount, 
        c.customer_name AS cust_name, 
        s.customer_name AS cust_id,
        GROUP_CONCAT(DISTINCT p.unit_number SEPARATOR ', ') AS unit_numbers,
        MAX(rv.passbook_no) AS passbook_no,
        (
            SELECT SUM(CAST(actual_paid AS DECIMAL(12,2)) + CAST(cashback_amount AS DECIMAL(12,2)) - CAST(total_penalty AS DECIMAL(12,2)))
            FROM receipt_vouchers 
            WHERE transaction_id = s.transaction_id 
              AND (fees_type IS NULL OR fees_type != 'Admission')
        ) AS total_paid_amount,
        r.id AS refund_id,
        r.refund_amount,
        r.left_amount,
        r.refund_percentage,
        r.paid_refund_amount,
        r.ref_dv_no,
        r.refund_status
    FROM tbl_sales s
    LEFT JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
    LEFT JOIN tbl_plots p ON s.transaction_id COLLATE utf8mb4_general_ci = p.transaction_id COLLATE utf8mb4_general_ci
    LEFT JOIN receipt_vouchers rv ON s.transaction_id COLLATE utf8mb4_general_ci = rv.transaction_id COLLATE utf8mb4_general_ci
    LEFT JOIN tbl_refund r ON s.transaction_id COLLATE utf8mb4_general_ci = r.transaction_id COLLATE utf8mb4_general_ci
    WHERE s.status = 'Cancelled' " . $date_cond . "
    GROUP BY s.transaction_id
    ORDER BY s.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$refundData = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Refund Management</title>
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
    </style>
</head>

<body class="sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">

                <?php include "employeesidepanelheader.php"; ?>

                <div class="main-panel col-10">
                    <div class="content-wrapper p-4">
                        <div class="card shadow p-4 border-0 rounded-3">
                            <h4 class="text-center fw-bold text-danger mb-4 border-bottom pb-3">CANCELLED BOOKINGS & REFUNDS</h4>

                            <div class="table-responsive">
                                <table id="refundTable" class="table table-bordered table-hover text-center align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th class="text-dark">Sl No.</th>
                                             <th class="text-dark">Action</th>
                                            <th class="text-dark">Customer Name</th>
                                            <th class="text-dark">Passbook No</th>
                                            <th class="text-dark">Transaction ID</th>
                                            <th class="text-dark">Unit Number</th>
                                            <th class="text-dark">Total Unit Cost</th>
                                            <th class="text-warning">Down Payment Amount</th>
                                            <th class="text-info">Real Refund Amount</th>
                                            <th class="text-primary">Paid Refund Amt</th>
                                            <th class="text-danger">Left Refund Amt</th>
                                            <th class="text-secondary">Company's Left Amt</th>
                                           
                                           
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sn = 1;
                                        foreach ($refundData as $row) {
                                            $total_paid = (float)$row['total_paid_amount'];
                                            $db_status = $row['refund_status'] ?? 'Pending';
                                            $is_set = (!empty($row['refund_id']) && (float)$row['refund_amount'] > 0) ? 'yes' : 'no';

                                            if ($is_set === 'yes') {
                                                $real_refund_amt = (float)$row['refund_amount'];
                                                $company_profit = (float)$row['left_amount'];
                                                $saved_perc = (float)$row['refund_percentage'];
                                                $paid_refund_amt = (float)$row['paid_refund_amount'];
                                                $left_refund_amt = $real_refund_amt - $paid_refund_amt;
                                                $status = $db_status;

                                                if (strtolower($status) !== 'pending' && strtolower($status) !== 'reject' && strtolower($status) !== 'cancel') {
                                                    if ($left_refund_amt <= 0 && $real_refund_amt > 0) $status = 'Refunded';
                                                    elseif ($paid_refund_amt > 0) $status = 'Partial Refund';
                                                }
                                            } else {
                                                $real_refund_amt = 0;
                                                $company_profit = 0;
                                                $saved_perc = 80;
                                                $paid_refund_amt = 0;
                                                $left_refund_amt = 0;
                                                $status = 'Pending';
                                            }

                                            $pb_no = !empty($row['passbook_no']) ? $row['passbook_no'] : 'N/A';
                                        ?>
                                            <tr>
                                                <td class="fw-bold"><?= $sn++ ?></td>

                                                <td>
                                                    <?php if ($total_paid <= 0): ?>
                                                        <span class="badge bg-secondary px-3 py-2 w-100">No Payment</span>
                                                    <?php else: ?>
                                                        <!-- 🔥 ACTION BUTTON TRIGGER -->
                                                        <button class="btn btn-info btn-sm fw-bold w-100 text-white"
                                                            onclick="openActionModal('<?= htmlspecialchars($row['transaction_id']) ?>', '<?= $status ?>', '<?= $is_set ?>', this)"
                                                            data-txn="<?= htmlspecialchars($row['transaction_id']) ?>"
                                                            data-custid="<?= htmlspecialchars($row['cust_id']) ?>"
                                                            data-custname="<?= htmlspecialchars($row['cust_name']) ?>"
                                                            data-pb="<?= htmlspecialchars($pb_no) ?>"
                                                            data-net="<?= $row['net_amount'] ?>"
                                                            data-paid="<?= $total_paid ?>"
                                                            data-realref="<?= $real_refund_amt ?>"
                                                            data-paidref="<?= $paid_refund_amt ?>"
                                                            data-leftref="<?= $left_refund_amt ?>"
                                                            data-perc="<?= $saved_perc ?>"
                                                            data-isset="<?= $is_set ?>">
                                                            Action
                                                        </button>

                                                        <!-- 🔥 STATUS BADGES -->
                                                        <?php
                                                        if (strtolower($status) === 'pending') echo '<br><span class="badge bg-warning text-dark mt-1 w-100">Pending</span>';
                                                        elseif ($status === 'cancel') echo '<br><span class="badge bg-danger mt-1 w-100">Cancelled</span>';
                                                        elseif ($status === 'reject') echo '<br><span class="badge bg-dark mt-1 w-100">Rejected</span>';
                                                        elseif ($status === 'Refunded') echo '<br><span class="badge bg-success mt-1 w-100"><i class="mdi mdi-check-all"></i> Refunded</span>';
                                                        elseif ($status === 'Partial Refund') echo '<br><span class="badge bg-primary mt-1 w-100">Partial Refund</span>';
                                                        ?>
                                                    <?php endif; ?>
                                                </td>




                                                <td class="text-start fw-bold">
                                                    <?= htmlspecialchars($row['cust_name']) ?><br>
                                                    <small class="text-muted"><?= htmlspecialchars($row['cust_id']) ?></small>
                                                </td>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($pb_no) ?></td>
                                                <td class="fw-bold"><?= htmlspecialchars($row['transaction_id']) ?></td>
                                                <td class="text-dark fw-bold"><?= htmlspecialchars($row['unit_numbers'] ?? 'N/A') ?></td>
                                                <td class="text-dark fw-bold">₹<?= number_format($row['net_amount'], 2) ?></td>
                                                <td class="text-warning fw-bold">₹<?= number_format($total_paid, 2) ?></td>
                                                <td class="text-info fw-bold"><?= ($is_set === 'yes') ? '₹' . number_format($real_refund_amt, 2) : '<span class="text-muted">-</span>' ?></td>
                                                <td class="text-primary fw-bold"><?= ($is_set === 'yes') ? '₹' . number_format($paid_refund_amt, 2) : '<span class="text-muted">-</span>' ?></td>
                                                <td class="text-danger fw-bold"><?= ($is_set === 'yes') ? '₹' . number_format($left_refund_amt, 2) : '<span class="text-muted">-</span>' ?></td>
                                                <td class="text-secondary fw-bold"><?= ($is_set === 'yes') ? '₹' . number_format($company_profit, 2) : '<span class="text-muted">-</span>' ?></td>

                                                
                                                <!-- <td>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input available-toggle" type="checkbox" data-txn="<?= htmlspecialchars($row['transaction_id']) ?>" checked style="cursor: pointer;">
                                                    </div>
                                                </td> -->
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

    <div class="modal fade" id="refundModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="mdi mdi-cash-refund"></i> Process Cancellation Refund</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" id="refundForm">
                    <div class="modal-body p-4">
                        <div class="row mb-3">
                            <div class="col-md-6"><label class="small fw-bold">Transaction ID</label><input type="text" name="modal_txn_id" id="modal_txn_id" class="form-control readonly-field" readonly></div>
                            <div class="col-md-6"><label class="small fw-bold">Passbook No</label><input type="text" name="modal_pb_no" id="modal_pb_no" class="form-control readonly-field" readonly></div>
                        </div>

                        <div class="mb-3">
                            <label class="small fw-bold">Customer</label>
                            <input type="text" id="modal_cust_name" class="form-control readonly-field" readonly>
                            <input type="hidden" name="modal_cust_id" id="modal_cust_id">
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6"><label class="small fw-bold">Total Unit Amount (₹)</label><input type="text" name="modal_net_amount" id="modal_net_amount" class="form-control readonly-field" readonly></div>
                            <div class="col-md-6"><label class="small fw-bold text-success">Down Payment Amount (₹)</label><input type="text" name="modal_total_paid" id="modal_total_paid" class="form-control readonly-field text-success fs-6" readonly></div>
                        </div>
                        <hr>
                        <div class="row mb-3">
                            <div class="col-md-4"><label class="small fw-bold text-info">Real Refund (₹)</label><input type="text" id="modal_real_refund" class="form-control readonly-field text-info fw-bold" readonly></div>
                            <div class="col-md-4"><label class="small fw-bold text-primary">Already Paid (₹)</label><input type="text" id="modal_paid_refund" class="form-control readonly-field text-primary fw-bold" readonly></div>
                            <div class="col-md-4"><label class="small fw-bold text-danger">Pending Refund (₹)</label><input type="text" id="modal_left_refund" class="form-control readonly-field text-danger fw-bold" readonly></div>
                        </div>

                        <div id="set_refund_section" class="mb-3 bg-secondary-subtle p-3 rounded border border-secondary">
                            <label class="small fw-bold text-dark mb-2"><i class="mdi mdi-cog"></i> 1. Set Base Refund Structure (One Time)</label>
                            <div class="row align-items-end">
                                <div class="col-md-4"><label class="small fw-bold">Refund Percentage (%)</label><input type="number" id="setup_refund_perc" class="form-control fw-bold" step="0.01" value="80"></div>
                                <div class="col-md-4"><label class="small fw-bold">Refund Amount (₹)</label><input type="number" id="setup_refund_amt" class="form-control fw-bold" step="0.01"></div>
                                <div class="col-md-4"><button type="button" id="btn_save_structure" class="btn btn-dark w-100 fw-bold">Save Structure</button></div>
                            </div>
                        </div>

                        <div id="payment_section" style="display:none;">
                            <div class="mb-3 bg-warning-subtle p-3 rounded border border-warning">
                                <label class="small fw-bold text-dark">2. Enter Amount Paying Now (₹)</label>
                                <input type="number" name="modal_now_paying_amt" id="modal_now_paying_amt" class="form-control border-warning fw-bold fs-5 shadow-sm" step="0.01" required>
                            </div>
                            <div class="mb-3 p-3 rounded border border-success bg-success-subtle" id="dv_no_container" style="display:none;">
                                <label class="small fw-bold text-success">Generated Debit Voucher No.</label>
                                <input type="text" name="modal_ref_dv_no" id="modal_ref_dv_no" class="form-control readonly-field text-success fw-bold fs-5" readonly>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer bg-light d-flex flex-column align-items-stretch" id="footer_payment_buttons" style="display:none;">
                        <button type="button" class="btn btn-warning fw-bold text-dark w-100 mb-2" id="btn_create_refund_dv">1. Create Debit Voucher</button>

                        <?php if (isset($_GET['request']) && $_GET['request'] == '1'): ?>
                            <button type="submit" name="process_refund" class="btn btn-warning fw-bold shadow w-100" id="btn_confirm_refund" style="display:none;"><i class="mdi mdi-send"></i> Request Refund</button>
                        <?php else: ?>
                            <button type="submit" name="process_refund" class="btn btn-danger fw-bold shadow w-100" id="btn_confirm_refund" style="display:none;"><i class="mdi mdi-check-circle"></i> 2. Confirm Refund</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="refundIframeModal" tabindex="-1" role="dialog" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-xl" role="document" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Refund Settlement (Debit Voucher)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);">
                    <iframe id="refund_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/vendors/datatables.net/jquery.dataTables.js"></script>
    <script src="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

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
        // 🔥 ACTION MODAL LOGIC 🔥
        function openActionModal(txnId, status, isSet, btnElement) {
            let actionHtml = '';
            let searchParams = window.location.search;

            // Map data attributes to the new button
            let dataAttrs = $(btnElement).data();
            let dataString = '';
            for (let key in dataAttrs) {
                dataString += ` data-${key}="${dataAttrs[key]}"`;
            }

            let btnClass = (isSet === 'no') ? 'btn-info text-white' : ((status === 'Partial Refund') ? 'btn-warning' : 'btn-danger');
            let btnText = (isSet === 'no') ? 'Setup Refund' : ((status === 'Partial Refund') ? 'Pay Balance' : 'Process Refund');

            if (status !== 'Refunded' && status !== 'cancel' && status !== 'reject' && status.toLowerCase() !== 'pending') {
                actionHtml += `<button class="btn ${btnClass} fw-bold w-100 mb-2 btn-process-refund" ${dataString}><i class="mdi mdi-cash-refund"></i> ${btnText}</button><hr class="my-2">`;
            }

            if (status.toLowerCase() === 'pending') {
                actionHtml += `<a href="?approve_txn=${txnId}${searchParams.replace('?','&')}" class="btn btn-success fw-bold w-100 mb-2" onclick="return confirm('Approve this refund?')"><i class="mdi mdi-check-circle"></i> Approve</a>`;
                actionHtml += `<a href="?reject_txn=${txnId}${searchParams.replace('?','&')}" class="btn btn-dark fw-bold w-100 mb-2" onclick="return confirm('Reject this refund?')"><i class="mdi mdi-close-circle"></i> Reject</a>`;
                if (ActionPermissions.edit) actionHtml += `<a href="?edit=${txnId}" class="btn btn-warning w-100 mb-2">Edit</a>`;
            } else if (status === 'cancel' || status === 'reject') {
                if (ActionPermissions.print) actionHtml += `<a href="print_refund.php?txn=${txnId}&available=1" id="modal-print-btn" target="_blank" class="btn btn-success w-100 mb-2">Print</a>`;
                if (ActionPermissions.cancel) actionHtml += `<a href="?restore_txn=${txnId}${searchParams.replace('?','&')}" class="btn btn-primary w-100 mb-2" onclick="return confirm('Restore this refund?')">Restore</a>`;
            } else {
                if (ActionPermissions.edit) actionHtml += `<a href="?edit=${txnId}" class="btn btn-warning w-100 mb-2">Edit</a>`;
                if (ActionPermissions.delete) actionHtml += `<a href="?delete_txn=${txnId}${searchParams.replace('?','&')}" class="btn btn-danger w-100 mb-2" onclick="return confirm('Delete this refund?')">Delete</a>`;
                if (ActionPermissions.cancel) actionHtml += `<a href="?cancel_txn=${txnId}${searchParams.replace('?','&')}" class="btn btn-secondary w-100 mb-2" onclick="return confirm('Cancel this refund?')">Cancel</a>`;
                if (ActionPermissions.print) actionHtml += `<a href="print_refund.php?txn=${txnId}&available=1" id="modal-print-btn" target="_blank" class="btn btn-success w-100 mb-2">Print</a>`;
                if (ActionPermissions.allot) actionHtml += `<a href="#" class="btn btn-info w-100 mb-2">Allot</a>`;
            }

            $('#modal-action-buttons').html(actionHtml);

            // Sync toggle state for Print link
            const checkbox = document.querySelector(`.available-toggle[data-txn="${txnId}"]`);
            if (checkbox && ActionPermissions.print) {
                const printBtn = document.getElementById('modal-print-btn');
                if (printBtn) {
                    printBtn.href = `print_refund.php?txn=${txnId}&available=${checkbox.checked ? 1 : 0}`;
                }
            }

            $('#actionModal').modal('show');
        }

        $(document).ready(function() {
            var table = $('#refundTable').DataTable({
                dom: 'Bfrtip',
                pageLength: 25,
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    filename: function() {
                        return "Refund's_Details_" + new Date().toLocaleString('default', {
                            month: 'long'
                        }).toLowerCase();
                    },
                    exportOptions: {
                        columns: function(idx, data, node) {
                            var header = $('#refundTable thead th').eq(idx).text().trim().toLowerCase();
                            return header !== "action";
                        },
                        modifier: {
                            page: 'all'
                        },
                        format: {
                            body: function(data, row, column, node) {
                                if ($(node).find("img").length > 0 || $(node).find("a").length > 0) return "Available on Website";
                                if ($(node).text().trim() === "") return "No Files";
                                return $(node).text().trim();
                            }
                        }
                    }
                }]
            });

            // Handle dynamically generated Process Refund button inside the modal
            $(document).on('click', '.btn-process-refund', function() {
                $('#actionModal').modal('hide'); // Close action modal first

                let btn = $(this);
                let txn = btn.data('txn'),
                    custId = btn.data('custid'),
                    custName = btn.data('custname'),
                    pb = btn.data('pb');
                let net = parseFloat(btn.data('net')) || 0,
                    paid = parseFloat(btn.data('paid')) || 0;
                let realRef = parseFloat(btn.data('realref')) || 0,
                    paidRef = parseFloat(btn.data('paidref')) || 0;
                let leftRef = parseFloat(btn.data('leftref')) || 0,
                    savedPerc = parseFloat(btn.data('perc')) || 80,
                    isSet = btn.data('isset');

                $('#dv_no_container').hide();
                $('#modal_ref_dv_no').val('');
                $('#btn_create_refund_dv').show();
                $('#btn_confirm_refund').hide();

                $('#modal_txn_id').val(txn);
                $('#modal_pb_no').val(pb);
                $('#modal_cust_id').val(custId);
                $('#modal_cust_name').val(custName + ' (' + custId + ')');
                $('#modal_net_amount').val(net.toFixed(2));
                $('#modal_total_paid').val(paid.toFixed(2));
                $('#modal_real_refund').val(realRef.toFixed(2));
                $('#modal_paid_refund').val(paidRef.toFixed(2));
                $('#modal_left_refund').val(leftRef.toFixed(2));

                if (isSet === 'yes') {
                    $('#set_refund_section').hide();
                    $('#payment_section').show();
                    $('#footer_payment_buttons').show();
                    $('#modal_now_paying_amt').val(leftRef.toFixed(2)).prop('readonly', false).removeClass('readonly-field');
                } else {
                    $('#set_refund_section').show();
                    $('#payment_section').hide();
                    $('#footer_payment_buttons').hide();
                    $('#setup_refund_perc').val(savedPerc);
                    calcSetupRefund('perc');
                }

                let refundModal = new bootstrap.Modal(document.getElementById('refundModal'));
                refundModal.show();
            });

            function calcSetupRefund(source) {
                let totalPaid = parseFloat($('#modal_total_paid').val()) || 0;
                if (source === 'perc') {
                    let perc = parseFloat($('#setup_refund_perc').val()) || 0;
                    if (perc > 100) perc = 100;
                    $('#setup_refund_amt').val(((totalPaid * perc) / 100).toFixed(2));
                } else {
                    let amt = parseFloat($('#setup_refund_amt').val()) || 0;
                    if (amt > totalPaid) amt = totalPaid;
                    $('#setup_refund_perc').val((totalPaid > 0 ? (amt / totalPaid) * 100 : 0).toFixed(2));
                }
            }
            $('#setup_refund_perc').on('input', function() {
                calcSetupRefund('perc');
            });
            $('#setup_refund_amt').on('input', function() {
                calcSetupRefund('amt');
            });

            $('#btn_save_structure').click(function() {
                let txn = $('#modal_txn_id').val(),
                    pb = $('#modal_pb_no').val(),
                    custId = $('#modal_cust_id').val();
                let net = $('#modal_net_amount').val(),
                    totalPaid = $('#modal_total_paid').val(),
                    perc = $('#setup_refund_perc').val(),
                    amt = $('#setup_refund_amt').val();

                if (!amt || amt < 0) {
                    alert("Refund Amount must be valid.");
                    return;
                }
                let $btn = $(this);
                $btn.html('Saving...').prop('disabled', true);

                $.ajax({
                    url: window.location.pathname + window.location.search,
                    type: 'POST',
                    data: {
                        action: 'set_base_refund',
                        txn_id: txn,
                        pb_no: pb,
                        cust_id: custId,
                        net_amount: net,
                        total_paid: totalPaid,
                        refund_perc: perc,
                        refund_amt: amt
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status === 'success') {
                            let realAmt = parseFloat(res.real_refund);
                            $('#modal_real_refund').val(realAmt.toFixed(2));
                            $('#modal_left_refund').val(realAmt.toFixed(2));
                            $('#modal_now_paying_amt').val(realAmt.toFixed(2));
                            $('#set_refund_section').slideUp();
                            $('#payment_section').slideDown();
                            $('#footer_payment_buttons').slideDown();
                        } else {
                            alert("Failed to save structure. Try again.");
                        }
                    },
                    error: function() {
                        alert("Server Error occurred.");
                    },
                    complete: function() {
                        $btn.html('Save Structure').prop('disabled', false);
                    }
                });
            });

            $('#btn_create_refund_dv').click(function() {
                let custId = $('#modal_cust_id').val(),
                    payingNowAmt = parseFloat($('#modal_now_paying_amt').val()),
                    leftRef = parseFloat($('#modal_left_refund').val());
                if (payingNowAmt <= 0 || isNaN(payingNowAmt)) {
                    alert("Amount must be greater than 0");
                    return;
                }
                if (payingNowAmt > leftRef) {
                    alert("You cannot pay more than the Pending Refund Amount!");
                    return;
                }

                $('#modal_now_paying_amt').prop('readonly', true).addClass('readonly-field');
                $('#refund_iframe').attr('src', 'refund_dv.php?amount=' + payingNowAmt + '&paid_to=' + encodeURIComponent(custId));
                window.refundDvModalInstance = new bootstrap.Modal(document.getElementById('refundIframeModal'));
                window.refundDvModalInstance.show();
            });

            window.addEventListener('message', function(event) {
                try {
                    let data = JSON.parse(event.data);
                    if (data.status === 'refund_dv_created') {
                        if (window.refundDvModalInstance) {
                            window.refundDvModalInstance.hide();
                        }
                        $('.modal-backdrop').remove();
                        $('body').removeClass('modal-open').css('padding-right', '');
                        $('#modal_ref_dv_no').val(data.dv_no);
                        $('#dv_no_container').slideDown();
                        $('#btn_create_refund_dv').hide();
                        $('#btn_confirm_refund').fadeIn();
                    }
                } catch (e) {}
            });

            // 🔥 100% BULLETPROOF MODAL CLOSE FIX 🔥
            $(document).on('click', '.btn-close, .btn-close-white, [data-bs-dismiss="modal"], [data-dismiss="modal"]', function(e) {
                e.preventDefault();
                let $modal = $(this).closest('.modal');
                try {
                    let bsModal = bootstrap.Modal.getInstance($modal[0]);
                    if (bsModal) {
                        bsModal.hide();
                    }
                } catch (err) {}
                try {
                    $modal.modal('hide');
                } catch (err) {}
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