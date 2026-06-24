<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

/* =======================================================
   🔥 DATABASE TABLE AUTO-CREATION FOR REFUNDS (Added ref_dv_no)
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

// Update table dynamically if running old version
$col_check = $pdo->query("SHOW COLUMNS FROM `tbl_refund` LIKE 'ref_dv_no'")->fetch();
if (!$col_check) {
    $pdo->exec("ALTER TABLE `tbl_refund` ADD `ref_dv_no` varchar(100) DEFAULT NULL AFTER `refund_percentage`");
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

    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbl_refund 
            (transaction_id, pb_no, customer_id, net_amount, paid_amount, refund_amount, left_amount, refund_percentage, refund_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
            ON DUPLICATE KEY UPDATE 
            refund_amount = VALUES(refund_amount), left_amount = VALUES(left_amount), refund_percentage = VALUES(refund_percentage)
        ");
        if($stmt->execute([$txn_id, $pb_no, $cust_id, $net_amount, $total_paid, $refund_amt, $left_amt, $refund_perc])){
            echo json_encode(['status'=>'success', 'real_refund'=>$refund_amt, 'left_amt'=>$left_amt]);
        } else {
            echo json_encode(['status'=>'error']);
        }
    } catch(Exception $e) {
        echo json_encode(['status'=>'error', 'msg'=>$e->getMessage()]);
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
    
    // Database se set kiya hua base refund uthayenge
    $chk_base = $pdo->prepare("SELECT refund_amount, left_amount FROM tbl_refund WHERE transaction_id = ?");
    $chk_base->execute([$txn_id]);
    $base_data = $chk_base->fetch(PDO::FETCH_ASSOC);
    
    $real_refund = $base_data ? (float)$base_data['refund_amount'] : 0;
    $left_amt = $base_data ? (float)$base_data['left_amount'] : 0;
    
    $now_paying_amt = (float)($_POST['modal_now_paying_amt'] ?? 0);
    $ref_dv_no = trim($_POST['modal_ref_dv_no'] ?? ''); 
    
    try {
        // Pehle check karein ki kitna paid ho chuka hai
        $chk = $pdo->prepare("SELECT paid_refund_amount FROM tbl_refund WHERE transaction_id = ?");
        $chk->execute([$txn_id]);
        $existing = $chk->fetch(PDO::FETCH_ASSOC);
        $already_paid = $existing ? (float)$existing['paid_refund_amount'] : 0;
        
        $new_paid_refund = $already_paid + $now_paying_amt;
        $new_percentage = ($total_paid > 0) ? ($new_paid_refund / $total_paid) * 100 : 0;
        
        // Status Check
        $status = ($new_paid_refund >= $real_refund) ? 'Refunded' : 'Partial Refund';
        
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
            $txn_id, $pb_no, $cust_id, $net_amount, $total_paid, 
            $real_refund, $left_amt, $new_paid_refund, $new_percentage, 
            $ref_dv_no, $status
        ]);
        
        echo "<script>alert('Refund Processed Successfully!'); window.location.href='refund_list.php';</script>";
        exit;
    } catch(Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}

/* =======================================================
   🔥 FETCH CANCELLED SALES & REFUND DATA
======================================================= */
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
    WHERE s.status = 'Cancelled'
    GROUP BY s.transaction_id
    ORDER BY s.id DESC
";
$stmt = $pdo->query($sql);
$refundData = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

<body class="sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include "adminheadersidepanel.php"; ?>
                
                <div class="main-panel col-10">
                    <div class="content-wrapper p-4">
                        <div class="card shadow p-4 border-0 rounded-3">
                            <h4 class="text-center fw-bold text-danger mb-4 border-bottom pb-3">CANCELLED BOOKINGS & REFUNDS</h4>
                            
                            <div class="table-responsive">
                               <table id="refundTable" class="table table-bordered table-hover text-center align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th class="text-dark">Sl No.</th>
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
                                            <th class="text-dark">Action</th>
                                        </tr>
                                    </thead>
                                  <tbody>
       <?php 
        $sn = 1;
        foreach($refundData as $row) {
            $total_paid = (float)$row['total_paid_amount'];
            $db_status = $row['refund_status']; 
            
            // 🔥 FIX: Ab system sirf tabhi 'yes' manega jab database me refund_amount 0 se zyada set ho chuka ho.
            // Agar purana test data pada hai, to wo usey ignore karke aapko 'First Time' wala Setup form hi dikhayega!
            $is_set = (!empty($row['refund_id']) && (float)$row['refund_amount'] > 0) ? 'yes' : 'no';

            if ($is_set === 'yes') {
           
                // Agar set hai to database ki values uthayen
                $real_refund_amt = (float)$row['refund_amount']; 
                $company_profit = (float)$row['left_amount'];
                $saved_perc = (float)$row['refund_percentage']; 

                $paid_refund_amt = (float)$row['paid_refund_amount'];
                $left_refund_amt = $real_refund_amt - $paid_refund_amt;
                
                $status = $db_status;
                // Auto status check for partial or full
                if ($left_refund_amt <= 0 && $real_refund_amt > 0) $status = 'Refunded';
                elseif ($paid_refund_amt > 0) $status = 'Partial Refund';

            } else {
                // Agar pehli baar hai (Structure set nahi hai) to sab 0/Pending rahega
                $real_refund_amt = 0; 
                $company_profit = 0;
                $saved_perc = 80; // UI me default 80% dikhane ke liye

                $paid_refund_amt = 0;
                $left_refund_amt = 0;
                $status = 'Pending';
            }
            
            $pb_no = !empty($row['passbook_no']) ? $row['passbook_no'] : 'N/A';
        ?>
        <tr>
            <td class="fw-bold"><?= $sn++ ?></td>
            <td class="text-start fw-bold">
                <?= htmlspecialchars($row['cust_name']) ?><br>
                <small class="text-muted"><?= htmlspecialchars($row['cust_id']) ?></small>
            </td>
            <td class="fw-bold text-primary"><?= htmlspecialchars($pb_no) ?></td>
            <td class="fw-bold"><?= htmlspecialchars($row['transaction_id']) ?></td>
            <td class="text-dark fw-bold"><?= htmlspecialchars($row['unit_numbers'] ?? 'N/A') ?></td>
            <td class="text-dark fw-bold">₹<?= number_format($row['net_amount'], 2) ?></td>
            <td class="text-warning fw-bold">₹<?= number_format($total_paid, 2) ?></td>
            
            <td class="text-info fw-bold"><?= ($is_set === 'yes') ? '₹'.number_format($real_refund_amt, 2) : '<span class="text-muted">-</span>' ?></td>
            <td class="text-primary fw-bold"><?= ($is_set === 'yes') ? '₹'.number_format($paid_refund_amt, 2) : '<span class="text-muted">-</span>' ?></td>
            <td class="text-danger fw-bold"><?= ($is_set === 'yes') ? '₹'.number_format($left_refund_amt, 2) : '<span class="text-muted">-</span>' ?></td>
            <td class="text-secondary fw-bold"><?= ($is_set === 'yes') ? '₹'.number_format($company_profit, 2) : '<span class="text-muted">-</span>' ?></td>
            
            <td>
                <?php if($total_paid <= 0): ?>
                    <span class="badge bg-secondary px-3 py-2 w-100">No Payment</span>
                <?php elseif($is_set === 'yes' && $status === 'Refunded'): ?>
                    <span class="badge bg-success px-3 py-2 w-100"><i class="mdi mdi-check-all"></i> Refunded</span>
                <?php else: ?>
                    <button class="btn <?= ($is_set == 'no') ? 'btn-info' : (($status == 'Partial Refund') ? 'btn-warning' : 'btn-danger') ?> btn-sm fw-bold w-100 btn-process-refund"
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
                        data-isset="<?= $is_set ?>"
                    >
                        <i class="mdi mdi-cash-refund"></i> 
                        <?= ($is_set == 'no') ? 'Setup Refund' : (($status == 'Partial Refund') ? 'Pay Balance' : 'Process Refund') ?>
                    </button>
                <?php endif; ?>
            </td>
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
                            <div class="col-md-6">
                                <label class="small fw-bold">Transaction ID</label>
                                <input type="text" name="modal_txn_id" id="modal_txn_id" class="form-control readonly-field" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Passbook No</label>
                                <input type="text" name="modal_pb_no" id="modal_pb_no" class="form-control readonly-field" readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="small fw-bold">Customer</label>
                            <input type="text" id="modal_cust_name" class="form-control readonly-field" readonly>
                            <input type="hidden" name="modal_cust_id" id="modal_cust_id">
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="small fw-bold">Total Unit Amount (₹)</label>
                                <input type="text" name="modal_net_amount" id="modal_net_amount" class="form-control readonly-field" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold text-success">Down Payment Amount (₹)</label>
                                <input type="text" name="modal_total_paid" id="modal_total_paid" class="form-control readonly-field text-success fs-6" readonly>
                            </div>
                        </div>

                        <hr>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="small fw-bold text-info">Real Refund (₹)</label>
                                <input type="text" id="modal_real_refund" class="form-control readonly-field text-info fw-bold" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold text-primary">Already Paid (₹)</label>
                                <input type="text" id="modal_paid_refund" class="form-control readonly-field text-primary fw-bold" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold text-danger">Pending Refund (₹)</label>
                                <input type="text" id="modal_left_refund" class="form-control readonly-field text-danger fw-bold" readonly>
                            </div>
                        </div>

                        <div id="set_refund_section" class="mb-3 bg-secondary-subtle p-3 rounded border border-secondary">
                            <label class="small fw-bold text-dark mb-2"><i class="mdi mdi-cog"></i> 1. Set Base Refund Structure (One Time)</label>
                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <label class="small fw-bold">Refund Percentage (%)</label>
                                    <input type="number" id="setup_refund_perc" class="form-control fw-bold" step="0.01" value="80">
                                </div>
                                <div class="col-md-4">
                                    <label class="small fw-bold">Refund Amount (₹)</label>
                                    <input type="number" id="setup_refund_amt" class="form-control fw-bold" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <button type="button" id="btn_save_structure" class="btn btn-dark w-100 fw-bold">Save Structure</button>
                                </div>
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
                        <button type="submit" name="process_refund" class="btn btn-danger fw-bold shadow w-100" id="btn_confirm_refund" style="display:none;"><i class="mdi mdi-check-circle"></i> 2. Confirm Refund</button>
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

    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script>
        $(document).ready(function() {
            var table = $('#refundTable').DataTable({
                dom: 'Bfrtip',
                pageLength: 25,
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    filename: function() {
                        return "Refund's_Details_" + new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
                    },
                    exportOptions: {
                        columns: function(idx, data, node) {
                            var header = $('#refundTable thead th').eq(idx).text().trim().toLowerCase();
                            return header !== "action";
                        },
                        modifier: { page: 'all' },
                        format: {
                            body: function(data, row, column, node) {
                                if ($(node).find("img").length > 0) return "Available on Website";
                                if ($(node).find("a").length > 0) return "Available on Website";
                                if ($(node).text().trim() === "") return "No Files";
                                return $(node).text().trim();
                            }
                        }
                    }
                }]
            });

            // On Process/Setup Refund Click
            $(document).on('click', '.btn-process-refund', function() {
                let btn = $(this);
                let txn = btn.data('txn');
                let custId = btn.data('custid');
                let custName = btn.data('custname');
                let pb = btn.data('pb');
                let net = parseFloat(btn.data('net')) || 0;
                let paid = parseFloat(btn.data('paid')) || 0;
                
                let realRef = parseFloat(btn.data('realref')) || 0;
                let paidRef = parseFloat(btn.data('paidref')) || 0;
                let leftRef = parseFloat(btn.data('leftref')) || 0;
                let savedPerc = parseFloat(btn.data('perc')) || 80;
                let isSet = btn.data('isset'); // 'yes' or 'no'

                // Reset Modal UI
                $('#dv_no_container').hide();
                $('#modal_ref_dv_no').val('');
                $('#btn_create_refund_dv').show();
                $('#btn_confirm_refund').hide();

                // Fill Base Info
                $('#modal_txn_id').val(txn);
                $('#modal_pb_no').val(pb);
                $('#modal_cust_id').val(custId);
                $('#modal_cust_name').val(custName + ' (' + custId + ')');
                $('#modal_net_amount').val(net.toFixed(2));
                $('#modal_total_paid').val(paid.toFixed(2));
                
                $('#modal_real_refund').val(realRef.toFixed(2));
                $('#modal_paid_refund').val(paidRef.toFixed(2));
                $('#modal_left_refund').val(leftRef.toFixed(2));

                // Contextual Logic
                if(isSet === 'yes') {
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

            // Calculate Setup Amounts Real-time
            function calcSetupRefund(source) {
                let totalPaid = parseFloat($('#modal_total_paid').val()) || 0;
                if(source === 'perc') {
                    let perc = parseFloat($('#setup_refund_perc').val()) || 0;
                    if(perc > 100) perc = 100;
                    let amt = (totalPaid * perc) / 100;
                    $('#setup_refund_amt').val(amt.toFixed(2));
                } else {
                    let amt = parseFloat($('#setup_refund_amt').val()) || 0;
                    if(amt > totalPaid) amt = totalPaid;
                    let perc = (totalPaid > 0) ? (amt / totalPaid) * 100 : 0;
                    $('#setup_refund_perc').val(perc.toFixed(2));
                }
            }
            $('#setup_refund_perc').on('input', function() { calcSetupRefund('perc'); });
            $('#setup_refund_amt').on('input', function() { calcSetupRefund('amt'); });

            // 🔥 SAVE BASE STRUCTURE VIA AJAX
            $('#btn_save_structure').click(function() {
                let txn = $('#modal_txn_id').val();
                let pb = $('#modal_pb_no').val();
                let custId = $('#modal_cust_id').val();
                let net = $('#modal_net_amount').val();
                let totalPaid = $('#modal_total_paid').val();
                let perc = $('#setup_refund_perc').val();
                let amt = $('#setup_refund_amt').val();

                if(!amt || amt < 0) { alert("Refund Amount must be valid."); return; }

                // Save button styling to show it's working
                let $btn = $(this);
                $btn.html('Saving...').prop('disabled', true);

                $.ajax({
                    url: '', // Posts to itself
                    type: 'POST',
                    data: {
                        action: 'set_base_refund',
                        txn_id: txn, pb_no: pb, cust_id: custId,
                        net_amount: net, total_paid: totalPaid,
                        refund_perc: perc, refund_amt: amt
                    },
                    dataType: 'json',
                    success: function(res) {
                        if(res.status === 'success') {
                            let realAmt = parseFloat(res.real_refund);
                            $('#modal_real_refund').val(realAmt.toFixed(2));
                            $('#modal_left_refund').val(realAmt.toFixed(2)); // Initially, left = real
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

            // 🔥 OPEN IFRAME FOR DEBIT VOUCHER
            $('#btn_create_refund_dv').click(function() {
                let custId = $('#modal_cust_id').val();
                let payingNowAmt = parseFloat($('#modal_now_paying_amt').val());
                let leftRef = parseFloat($('#modal_left_refund').val());
                
                if(payingNowAmt <= 0 || isNaN(payingNowAmt)) { alert("Amount must be greater than 0"); return; }
                if(payingNowAmt > leftRef) { alert("You cannot pay more than the Pending Refund Amount!"); return; }
                
                $('#modal_now_paying_amt').prop('readonly', true).addClass('readonly-field');
                
                let url = 'refund_dv.php?amount=' + payingNowAmt + '&paid_to=' + encodeURIComponent(custId);
                $('#refund_iframe').attr('src', url);
                
                window.refundDvModalInstance = new bootstrap.Modal(document.getElementById('refundIframeModal'));
                window.refundDvModalInstance.show();
            });

            // LISTEN FOR IFRAME SUCCESS
            window.addEventListener('message', function(event) {
                try {
                    let data = JSON.parse(event.data);
                    if (data.status === 'refund_dv_created') {
                        if(window.refundDvModalInstance) { window.refundDvModalInstance.hide(); }
                        $('.modal-backdrop').remove(); 
                        $('body').removeClass('modal-open').css('padding-right', '');

                        $('#modal_ref_dv_no').val(data.dv_no);
                        $('#dv_no_container').slideDown();
                        $('#btn_create_refund_dv').hide();
                        $('#btn_confirm_refund').fadeIn();
                    }
                } catch(e) {}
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
        });
    </script>
</body>
</html>