<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";   // Make sure $pdo connection is here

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

// ========================================================
// AJAX HANDLER: Fetch Child Rows (EMI Details) & Print Details
// ========================================================
if(isset($_POST['action']) && $_POST['action'] === 'fetch_emi_details') {
    $txn_id = trim($_POST['transaction_id']);
    
    // 1. Fetch Plan & Customer Details
    $infoQuery = "SELECT pp.plan_name, pp.duration, pp.net_amount, s.booking_date, c.customer_name, c.customer_id, c.customer_mobile, c.address 
                  FROM tbl_payment_plans pp 
                  JOIN tbl_sales s ON pp.transaction_id = s.transaction_id COLLATE utf8mb4_general_ci 
                  LEFT JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci 
                  WHERE pp.transaction_id = ? LIMIT 1";
    $stmtInfo = $pdo->prepare($infoQuery);
    $stmtInfo->execute([$txn_id]);
    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    // 2. Fetch Passbook Number if allotted
    $pbQuery = "SELECT passbook_no FROM receipt_vouchers WHERE transaction_id = ? AND passbook_no != '' AND passbook_no IS NOT NULL LIMIT 1";
    $stmtPb = $pdo->prepare($pbQuery);
    $stmtPb->execute([$txn_id]);
    $passbook_no = $stmtPb->fetchColumn();

    // 3. Fetch all receipt vouchers for this transaction (ADDED enr_receipt_no)
    $query = "SELECT rv_no, enr_receipt_no, voucher_date, actual_paid 
              FROM receipt_vouchers 
              WHERE transaction_id = ? AND fees_type != 'Admission' AND actual_paid > 0
              ORDER BY voucher_date ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$txn_id]);
    $receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if(count($receipts) > 0) {
        $html = '<div class="p-3 bg-light border rounded" id="printArea_' . $txn_id . '">';
        
        // --- PRINT ONLY HEADER (Hidden on Screen, Visible on Print) ---
        $html .= '<div class="print-header-only d-none">';
        $html .= '    <div class="header-wrap">';
        $html .= '        <div class="header-logo">';
        $html .= '            <img src="../../image/harihomes1-logo.png" class="logo-image">';
        $html .= '            <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>';
        $html .= '        </div>';
        $html .= '        <div class="header-text">';
        $html .= '            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>';
        $html .= '            <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>';
        $html .= '            <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>';
        $html .= '            <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>';
        $html .= '            <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>';
        $html .= '        </div>';
        $html .= '    </div>';
        
        $display_txn_id = $passbook_no ? "Passbook No: " . $passbook_no . " (" . $txn_id . ")" : "Transaction ID: " . $txn_id;

        $html .= '    <div class="voucher-heading-wrapper">';
        $html .= '        <div class="main-heading">EMI STATEMENT</div>';
        $html .= '        <div class="sub-heading">' . $display_txn_id . '</div>';
        $html .= '    </div>';
        
        // 🔥 CUSTOMER DETAILS BOX (Horizontal Flex Wrap) 🔥
        if($info) {
            $html .= '    <div class="print-info-box" style="border: 2px solid #000; padding: 15px; margin-bottom: 20px; font-size: 15px; border-radius: 4px; line-height: 1.6;">';
            $html .= '        <strong style="font-size:16px; text-decoration: underline; display: block; margin-bottom: 8px;">Customer Details</strong>';
            $html .= '        <div style="display: flex; flex-wrap: wrap; gap: 20px;">';
            $html .= '            <div><strong>Name:</strong> ' . htmlspecialchars($info['customer_name'] ?: 'N/A') . ' (' . htmlspecialchars($info['customer_id'] ?: 'N/A') . ')</div>';
            $html .= '            <div><strong>Mobile No:</strong> ' . htmlspecialchars($info['customer_mobile'] ?: 'N/A') . '</div>';
            $html .= '            <div><strong>Address:</strong> ' . htmlspecialchars($info['address'] ?: 'N/A') . '</div>';
            $html .= '        </div>';
            $html .= '    </div>';
        }
        $html .= '</div>';
        // --- END PRINT HEADER ---

        $html .= '<div class="d-flex justify-content-between align-items-center mb-2 no-print">';
        $html .= '  <h6 class="text-primary fw-bold mb-0">EMI Installment Details</h6>';
        $html .= '  <button class="btn btn-sm btn-dark" onclick="printVoucher(\'' . $txn_id . '\')"><i class="ti-printer"></i> Print Statement</button>';
        $html .= '</div>';

        // Table with specific print class
        $html .= '<table class="table table-sm table-bordered bg-white shadow-sm print-table">';
        $html .= '<thead class="table-dark"><tr><th>Installment #</th><th>Receipt No</th><th>Payment Date</th><th>Amount Paid (₹)</th></tr></thead><tbody>';
        
        $count = 1;
        $total_paid = 0;
        foreach($receipts as $r) {
            $date = date('d M Y', strtotime($r['voucher_date']));
            $amt = number_format((float)$r['actual_paid'], 2);
            $total_paid += (float)$r['actual_paid'];
            
            // Priority to enr_receipt_no, fallback to rv_no if missing
            $receipt_display = !empty($r['enr_receipt_no']) ? $r['enr_receipt_no'] : $r['rv_no'];
            
            $html .= "<tr><td>Installment {$count}</td><td>{$receipt_display}</td><td>{$date}</td><td class='text-success fw-bold'>₹ {$amt}</td></tr>";
            $count++;
        }
        $html .= '<tr class="table-light"><td colspan="3" class="text-end fw-bold text-dark">Total Paid Amount:</td><td class="text-success fw-bold" style="font-size: 16px;">₹ ' . number_format($total_paid, 2) . '</td></tr>';
        $html .= '</tbody></table>';
        
        // 🔥 PLAN & SUMMARY SECTION 🔥
        if($info) {
            $net_amount = (float)$info['net_amount'];
            $balance_due = $net_amount - $total_paid;
            $total_installments_paid = $count - 1; 

            $html .= '<div class="print-header-only d-none mt-4" style="border: 2px solid #000; padding: 15px; border-radius: 4px; font-size: 15px; line-height: 1.6;">';
            $html .= '    <h5 style="font-size: 16px; font-weight: 800; border-bottom: 1px solid #000; padding-bottom: 8px; margin-bottom: 12px; text-transform: uppercase;">Plan & Payment Summary</h5>';
            $html .= '    <div style="display: flex; justify-content: space-between;">';
            $html .= '        <div style="width: 48%;">';
            $html .= '            <div style="margin-bottom: 5px;"><strong>Plan Name:</strong> ' . htmlspecialchars($info['plan_name'] ?: 'N/A') . '</div>';
            $html .= '            <div style="margin-bottom: 5px;"><strong>Duration:</strong> ' . htmlspecialchars($info['duration'] ?: 'N/A') . '</div>';
            $html .= '            <div><strong>Booking Date:</strong> ' . date('d M Y', strtotime($info['booking_date'])) . '</div>';
            $html .= '        </div>';
            $html .= '        <div style="width: 48%; text-align: right;">';
            $html .= '            <div style="margin-bottom: 5px;"><strong>Net Amount:</strong> ₹ ' . number_format($net_amount, 2) . '</div>';
            $html .= '            <div style="margin-bottom: 5px;"><strong>Total Installments Paid:</strong> ' . $total_installments_paid . '</div>';
            $html .= '            <div style="margin-bottom: 5px;"><strong>Total Paid Amount:</strong> <span style="color: #198754; font-weight: bold;">₹ ' . number_format($total_paid, 2) . '</span></div>';
            $html .= '            <div><strong>Balance Remaining:</strong> <span style="color: #dc3545; font-weight: bold;">₹ ' . number_format($balance_due, 2) . '</span></div>';
            $html .= '        </div>';
            $html .= '    </div>';
            $html .= '</div>';
        }

        $html .= '</div>'; // End wrapper div
        echo $html;
    } else {
        echo '<div class="p-3 text-danger fw-bold">No EMI payments found for this transaction.</div>';
    }
    exit;
}

// ========================================================
// MAIN LOGIC: Fetch GROUPED Summary for Parent Rows
// ========================================================
$query = "
    SELECT 
        pp.transaction_id, 
        pp.plan_name, 
        pp.duration, 
        pp.net_amount, 
        s.booking_date, 
        c.customer_name,
        c.customer_id,
        c.customer_mobile,
        (SELECT SUM(actual_paid) FROM receipt_vouchers rv WHERE rv.transaction_id = pp.transaction_id AND rv.fees_type != 'Admission') as total_paid
    FROM tbl_payment_plans pp
    JOIN tbl_sales s ON pp.transaction_id = s.transaction_id COLLATE utf8mb4_general_ci
    LEFT JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
    WHERE LOWER(pp.plan_type) = 'emi'
    GROUP BY pp.transaction_id
    ORDER BY s.booking_date DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute();
$summary_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | EMI Tracker</title>
    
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
        .card-header-custom {
            background: linear-gradient(135deg, #4b49ac 0%, #3f3e91 100%);
            color: white;
            border-radius: 8px 8px 0 0;
            padding: 15px 20px;
        }
        td.details-control {
            background: url('https://datatables.net/examples/resources/details_open.png') no-repeat center center;
            cursor: pointer;
            width: 40px;
        }
        tr.shown td.details-control {
            background: url('https://datatables.net/examples/resources/details_close.png') no-repeat center center;
        }
        .table-hover tbody tr.parent-row:hover { background-color: #f1f4f9; }
        .status-badge { font-size: 13px; padding: 6px 10px; }

        /* =================================================================
           🔥 ADVANCED PRINT CSS LOGIC 🔥
           ================================================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
            
            body * { visibility: hidden; }
            .print-section, .print-section * { visibility: visible; }
            
            html, body {
                height: auto !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background-color: #fff !important;
            }

            .container-scroller, .page-body-wrapper, .main-panel, .content-wrapper, .card, .card-body, .table-responsive {
                position: static !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: auto !important;
                min-height: 0 !important;
                overflow: visible !important;
                box-shadow: none !important;
            }
            
            .no-print { display: none !important; }
            .print-header-only { display: block !important; }

            .print-section {
                position: static !important; 
                width: 100% !important; 
                background: white !important;
                page-break-inside: avoid !important;
            }
            
            /* HEADER STYLING */
            .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 15px; }
            .header-logo { width: 22%; }
            .logo-image { width: 140px; }
            .iso { font-size: 11px; margin-left: 10px; color: red !important; -webkit-print-color-adjust: exact !important; }
            .header-text { width: 78%; text-align: center; }
            .company-title { font-size: 24px !important; font-weight: 800; }
            .cin-text { font-size: 14px !important; font-weight: 700; }
            .small-text { font-size: 13px !important; line-height: 1.5; }
            
            .voucher-heading-wrapper { text-align: center; margin: 0 0 15px; border-bottom: 1px solid #000; padding-bottom: 8px; }
            .main-heading { font-size: 20px !important; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 4px; }
            .sub-heading { font-size: 14px !important; font-weight: 600; color: #333; text-transform: uppercase; }

            /* TABLE STYLING */
            .print-table { margin-bottom: 15px !important; width: 100% !important; border-collapse: collapse; }
            .print-table th { 
                background-color: #f2f2f2 !important; 
                color: #000000 !important; 
                font-size: 14px !important; 
                padding: 10px !important; 
                border: 1px solid #000 !important; 
                -webkit-print-color-adjust: exact !important; 
                print-color-adjust: exact !important;
            }
            .print-table td { 
                font-size: 14px !important; 
                padding: 8px !important; 
                border: 1px solid #000 !important; 
            }
            
            /* WATERMARK OVERLAY */
            .print-section::after {
                content: ""; 
                position: fixed; 
                top: 45%; 
                left: 50%; 
                width: 600px; 
                height: 600px;
                background: url('../../image/harihomes1-logo.png') no-repeat center;
                background-size: contain; 
                opacity: 0.15 !important; 
                transform: translate(-50%, -50%);
                pointer-events: none; 
                z-index: 9999 !important; 
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">

                <!-- Side Panel Header -->
                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper p-4">
                        <div class="card shadow-lg border-0 rounded-3">
                            
                            <div class="card-header-custom d-flex justify-content-between align-items-center">
                                <h4 class="mb-0 fw-bold"><i class="ti-wallet me-2"></i> EMI Customer Summary</h4>
                                <span class="badge bg-light text-dark shadow-sm">Click [+] for Details</span>
                            </div>

                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="emiTable" class="table table-bordered table-hover align-middle w-100">
                                        <thead class="table-light">
                                            <tr>
                                                <th></th> <!-- Detail Control Column -->
                                                <th>Txn ID</th>
                                                <th>Customer Info</th>
                                                <th>Plan Details</th>
                                                <th>Net Amount (₹)</th>
                                                <th>Total Paid (₹)</th>
                                                <th>Balance Due (₹)</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            foreach($summary_data as $row): 
                                                $net = (float)$row['net_amount'];
                                                $paid = (float)$row['total_paid'];
                                                $balance = $net - $paid;

                                                if ($balance <= 0) {
                                                    $statusHtml = '<span class="badge bg-success status-badge">Cleared</span>';
                                                } else {
                                                    $bDate = new DateTime($row['booking_date']);
                                                    $now = new DateTime();
                                                    $interval = $bDate->diff($now);
                                                    $months_elapsed = ($interval->y * 12) + $interval->m;

                                                    preg_match('/(\d+)/', $row['duration'], $matches);
                                                    $allowed_months = isset($matches[1]) ? (int)$matches[1] : 0;

                                                    if ($allowed_months > 0 && $months_elapsed > $allowed_months) {
                                                        $statusHtml = '<span class="badge bg-danger status-badge">Overdue (' . ($months_elapsed - $allowed_months) . ' Mo)</span>';
                                                    } else {
                                                        $statusHtml = '<span class="badge bg-warning text-dark status-badge">Running</span>';
                                                    }
                                                }
                                            ?>
                                            <tr class="parent-row" data-txn="<?= htmlspecialchars($row['transaction_id']) ?>">
                                                <td class="details-control"></td>
                                                <td><span class="badge bg-secondary"><?= htmlspecialchars($row['transaction_id']) ?></span></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($row['customer_name'] ?: 'N/A') ?></strong><br>
                                                    <small class="text-muted"><?= htmlspecialchars($row['customer_id'] ?: '') ?></small><br>
                                                    <small class="text-info"><i class="ti-mobile"></i> <?= htmlspecialchars($row['customer_mobile'] ?: 'N/A') ?></small>
                                                </td>
                                                <td>
                                                    <span class="text-primary fw-bold"><?= htmlspecialchars($row['plan_name']) ?></span><br>
                                                    <small class="text-muted"><i class="ti-time"></i> <?= htmlspecialchars($row['duration']) ?></small><br>
                                                    <small>Booked: <?= date('d M Y', strtotime($row['booking_date'])) ?></small>
                                                </td>
                                                <td class="fw-bold">₹ <?= number_format($net, 2) ?></td>
                                                <td class="fw-bold text-success">₹ <?= number_format($paid, 2) ?></td>
                                                <td class="fw-bold text-danger">₹ <?= number_format($balance, 2) ?></td>
                                                <td><?= $statusHtml ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include 'employee-footer.php'; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
       <!-- 1. Bootstrap 5 Bundle JS (Yeh modal aur dropdowns ke liye zaroori hai, Bootstrap 3 hata diya gaya hai) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- 2. Core Template JS -->
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
    <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
    <script src="../resources/vendors/quill/quill.min.js"></script>
    <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
    <script src="../resources/js/editorDemo.js"></script>
    <script src="../resources/js/data-table.js"></script>
    
    <!-- 3. Select2 (Single Version) -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <!-- 4. DataTables & Buttons -->
    <!-- (Note: jQuery already head tag me v3.6.0 loaded hai, dobara 3.7 load karne ki zarurat nahi hai) -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            var table = $('#emiTable').DataTable({
                dom: '<"row"<"col-md-6"B><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="ti-export"></i>',
                        className: 'btn btn-success btn-sm shadow-sm fw-bold',
                        title: 'EMI_Customer_Summary_' + new Date().toISOString().split('T')[0],
                        exportOptions: { columns: [1, 2, 3, 4, 5, 6, 7] }
                    }
                ],
                pageLength: 25,
                order: [[4, 'desc']], 
                language: { search: "Search Customers:" }
            });

            $('#emiTable tbody').on('click', 'td.details-control', function () {
                var tr = $(this).closest('tr');
                var row = table.row(tr);
                var txnId = tr.data('txn');

                if (row.child.isShown()) {
                    row.child.hide();
                    tr.removeClass('shown');
                } else {
                    row.child('<div class="p-3 text-center text-primary"><div class="spinner-border spinner-border-sm"></div> Fetching EMI history...</div>').show();
                    tr.addClass('shown');

                    $.ajax({
                        url: window.location.href, 
                        type: 'POST',
                        data: {
                            action: 'fetch_emi_details',
                            transaction_id: txnId
                        },
                        success: function (html) {
                            row.child(html).show();
                        },
                        error: function () {
                            row.child('<div class="p-3 text-danger fw-bold">Failed to load data. Please check your connection.</div>').show();
                        }
                    });
                }
            });
        });

        function printVoucher(txnId) {
            var printContents = document.getElementById('printArea_' + txnId);
            
            if(printContents) {
                // Temporary wrapper to isolate printing element
                var originalContents = document.body.innerHTML;
                
                printContents.classList.add('print-section');
                
                // Set body strictly to the print area
                document.body.innerHTML = printContents.outerHTML;
                
                window.print();
                
                // Restore body to prevent page breaking functionality
                document.body.innerHTML = originalContents;
                location.reload(); 
            } else {
                alert("Could not find the print area.");
            }
        }
    </script>
</body>
</html>