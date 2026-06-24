<?php
session_start();
include "connectdb.php";

// Check if user is already logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../../Customer_Login.php");
    exit;
}

$customerid = $_SESSION['customer_id'];
try {
    $sql = "SELECT 
                rv.id AS receipt_id,
                rv.voucher_date,
                rv.adm_receipt_no,
                rv.enr_receipt_no,
                rv.passbook_no,
                rv.actual_paid,
                rv.fees_type,
                s.transaction_id,
                s.net_amount,
                c.customer_name,
                (SELECT GROUP_CONCAT(unit_number SEPARATOR ', ') FROM tbl_plots WHERE transaction_id = s.transaction_id COLLATE utf8mb4_general_ci) AS unit_number
            FROM receipt_vouchers rv
            INNER JOIN tbl_sales s ON rv.transaction_id COLLATE utf8mb4_general_ci = s.transaction_id COLLATE utf8mb4_general_ci
            INNER JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
            WHERE c.customer_id = ? AND rv.recp_status = 'active'
            ORDER BY s.transaction_id DESC, rv.voucher_date ASC, rv.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customerid]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Customer Dashboard | Check Invoices</title>
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <style>
        .card-box-shadow {
            border-radius: 10px;
            box-shadow: 1px 3px 12px 4px #e0e0e0;
            border: none;
        }

        #salesTable thead th {
            background-color: #242b47;
            color: #ffffff;
            font-weight: 600;
            border: none;
        }

        #salesTable tbody td {
            vertical-align: middle;
        }

        .dataTables_wrapper .dataTables_filter {
            float: right;
            text-align: right;
        }
    </style>
</head>

<body>
    <div class="container-scroller">
      
        <div class="container-fluid page-body-wrapper">
             <?php include 'customerheadersidepanel.php'; ?>

            <div class="main-panel w-100 mx-3 my-3">
                <div class="content-wrapper">

                    <div class="row mb-4">
                        <div class="col-12">
                            <h3 class="font-weight-bold text-dark">
                                <i class="mdi mdi-receipt text-primary"></i> Payment Records
                            </h3>
                            <p class="text-muted">Track your individual payments and cumulative balances.</p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-12 grid-margin stretch-card">
                            <div class="card card-box-shadow">
                                <div class="card-body">
                                    <h4 class="card-title text-primary mb-4">Payment History</h4>

                                    <div class="table-responsive pt-3">
                                        <table id="salesTable" class="table table-striped table-bordered" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>S.No</th>
                                                    <th>Date</th>
                                                    <th>Receipt Number</th>
                                                    <th>Fees Type</th>
                                                    <th>Plot Info</th>
                                                    <th>Net Amount</th>
                                                    <th>Paid Amount</th>
                                                    <th>Remaining Balance</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                if (count($result) > 0) {
                                                    $sn = 1;
                                                    $running_balances = [];

                                                    foreach ($result as $row) {
                                                        $txn_id = $row['transaction_id'];
                                                        $net_amount = (float)$row['net_amount'];
                                                        $fees_type = $row['fees_type'];

                                                        // 🔥 LOGIC: Dynamic Receipt Format (ABD/JV/R/No/Year)
                                                        $v_year = date('Y', strtotime($row['voucher_date']));
                                                        $raw_no = (strtolower($fees_type) == 'admission') ? $row['adm_receipt_no'] : $row['enr_receipt_no'];
                                                        $custom_receipt_no = "ABD/JV/R/" . $raw_no . "/" . $v_year;

                                                        if (!isset($running_balances[$txn_id])) {
                                                            $running_balances[$txn_id] = $net_amount;
                                                        }

                                                        $paid = (float)$row['actual_paid'];
                                                        if (strtolower($fees_type) !== 'admission') {
                                                            $running_balances[$txn_id] -= $paid;
                                                        }
                                                        $rem_balance = $running_balances[$txn_id];
                                                ?>
                                                        <tr>
                                                            <td><?= $sn++ ?></td>
                                                            <td><span class="fw-bold text-dark"><?= date('d-m-Y', strtotime($row['voucher_date'])) ?></span></td>
                                                            <td>
                                                                <span class="text-primary fw-bold"><?= htmlspecialchars($custom_receipt_no) ?></span><br>
                                                                <small class="text-muted">PB: <?= htmlspecialchars($row['passbook_no']) ?></small>
                                                            </td>
                                                            <td><span class="badge <?= (strtolower($fees_type) == 'admission') ? 'bg-warning text-dark' : 'bg-success text-white' ?> fw-bold"><?= htmlspecialchars($fees_type) ?></span></td>
                                                            <td>
                                                                <span class="badge bg-info text-white">
                                                                    <i class="mdi mdi-home"></i> Plot: <?= htmlspecialchars($row['unit_number'] ?? 'N/A') ?>
                                                                </span>
                                                            </td>
                                                            <td><span class="fw-bold text-dark">₹ <?= number_format($net_amount, 2) ?></span></td>
                                                            <td><span class="text-success fw-bold">₹ <?= number_format($paid, 2) ?></span></td>
                                                            <td><span class="text-danger fw-bold">₹ <?= number_format($rem_balance, 2) ?></span></td>
                                                        </tr>
                                                <?php
                                                    }
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php include "customerfooter.php"; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            $('#salesTable').DataTable({
                "scrollX": true,
                "ordering": false,
                "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
                "language": {
                    "emptyTable": "No payment records available"
                }
            });
        });

        // Security Scripts (Ctrl+P, Right Click Disable)
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                e.preventDefault();
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'u') {
                e.preventDefault();
            }
            if (e.key === 'F12') {
                e.preventDefault();
            }
        });
    </script>
</body>

</html>