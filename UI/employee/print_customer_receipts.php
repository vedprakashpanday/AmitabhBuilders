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


// 1. Get Parameters from URL
$customer_id = $_GET['customer_id'] ?? '';
$passbook_no = $_GET['passbook_no'] ?? '';
$date_from   = $_GET['date_from'] ?? '';
$date_to     = $_GET['date_to'] ?? '';

// 2. Build Dynamic Query
$where_clauses = ["rv.fees_type != 'Admission'", "rv.actual_paid > 0"];
$params = [];

if (!empty($customer_id)) {
    $where_clauses[] = "rv.customer_id = ?";
    $params[] = $customer_id;
}
if (!empty($passbook_no)) {
    $where_clauses[] = "rv.passbook_no = ?";
    $params[] = $passbook_no;
}
// Date Filtering Logic
if (!empty($date_from) && !empty($date_to)) {
    // Condition 1: Dono date di gayi hain
    $where_clauses[] = "rv.voucher_date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
} elseif (!empty($date_from)) {
    // Condition 2: Sirf 'From Date' di gayi hai (From date se lekar Aaj tak)
    $current_date = date('Y-m-d');
    $where_clauses[] = "rv.voucher_date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $current_date;
} elseif (!empty($date_to)) {
    // Condition 3: Sirf 'To Date' di gayi hai (Shuru se lekar To Date tak)
    $where_clauses[] = "rv.voucher_date <= ?";
    $params[] = $date_to;
}

$where_sql = implode(" AND ", $where_clauses);

// 3. Main Master Query (Order BY adjusted to prioritize receipt no)
$sql = "
    SELECT 
        rv.voucher_date, 
        rv.enr_receipt_no, 
        rv.payment_mode, 
        rv.actual_paid, 
        rv.passbook_no,
        c.customer_name,
        c.customer_id,
        s.actual_sqft,
        p.unit_number
    FROM receipt_vouchers rv
    LEFT JOIN customer_details c ON rv.customer_id COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
    LEFT JOIN tbl_sales s ON rv.transaction_id COLLATE utf8mb4_general_ci = s.transaction_id COLLATE utf8mb4_general_ci
    LEFT JOIN tbl_plots p ON s.plot_id = p.id
    WHERE $where_sql
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$raw_receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 🔥 NEW LOGIC: Grouping & Summing Data 🔥
// ==========================================
$grouped_receipts = [];
foreach ($raw_receipts as $r) {
    $rec_no = trim($r['enr_receipt_no']);

    // Agar receipt number khali ho, to use alag rakhne ke liye unique key denge
    $key = !empty($rec_no) ? $rec_no : 'empty_' . uniqid();

    if (isset($grouped_receipts[$key])) {
        // Agar same receipt number pehle se hai, to bas amount sum kar do
        $grouped_receipts[$key]['actual_paid'] += $r['actual_paid'];
    } else {
        // First time entry
        $grouped_receipts[$key] = $r;
    }
}

// 🔥 NEW LOGIC: Sort by Receipt Number Ascending 🔥
usort($grouped_receipts, function ($a, $b) {
    // strnatcasecmp naturally numbers ko sort karta hai (e.g., 26 will come before 521)
    return strnatcasecmp($a['enr_receipt_no'], $b['enr_receipt_no']);
});

$receipts = array_values($grouped_receipts); // Final Processed Array

// ==========================================
// 🔥 A5 PAGINATION LOGIC 🔥
// ==========================================
$rows_per_page = 10;
$pages = array_chunk($receipts, $rows_per_page);

$grand_total_cash = 0;
$grand_total_bank = 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Receipt Ledger Report (A5 Format)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: #f4f7f6;
            font-size: 11px;
            margin: 0;
            padding: 20px;
        }

        .page-container {
            width: 100%;
            max-width: 210mm;
            /* A5 Landscape width */
            background: #fff;
            margin: 0 auto 20px auto;
            padding: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        /* Watermark */
        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
        }

        .watermark img {
            width: 50%;
        }

        .content-wrapper {
            position: relative;
            z-index: 2;
        }

        /* ===== HEADER FIX FOR A5 ===== */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 5px;
        }

        .header-logo {
            width: 25%;
            text-align: left;
        }

        .logo-image {
            width: 110px;
        }

        .iso {
            font-size: 8px;
            display: block;
            margin-top: 3px;
        }

        .header-text {
            width: 55%;
            text-align: center;
        }

        .company-title {
            font-size: 19px;
            font-weight: 900;
            margin: 0;
            color: #000000 !important;
        }

        .cin-text {
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .small-text {
            font-size: 9px;
            line-height: 1.3;
        }

        /* Table Styles for A5 */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            background: #fff;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #000;
            padding: 3px 4px;
            vertical-align: middle;
        }

        .report-table th {
            background-color: #2b3a6b !important;
            color: #ffffff !important;
            text-align: center;
            font-size: 10px;
            -webkit-print-color-adjust: exact;
        }

        .report-table td {
            font-size: 9px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .btn-print {
            display: block;
            width: 200px;
            margin: 0 auto 20px auto;
            padding: 8px;
            background: #28a745;
            color: #fff;
            text-align: center;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            border: none;
            font-size: 14px;
        }

        /* 🔥 A5 Print Media Queries 🔥 */
        @media print {

            body,
            html {
                background: #fff;
                padding: 0;
                margin: 0;
                height: 100%;
            }

            .page-container {
                box-shadow: none;
                width: 100%;
                max-width: 100%;
                padding: 5mm;
                margin: 0;
                page-break-after: avoid;
                /* Chhella page pachi break thava nai de */
            }

            /* 🔥 SOLUTION: Pela page sivay na badha page ni aagal break aapse, etle extra page nahi aave */
            .page-container+.page-container {
                page-break-before: always;
            }

            .btn-print,
            .no-print {
                display: none !important;
            }

            .iso {
                font-size: 7px;
            }

            .company-title {
                font-size: 16px !important;
                color: #000 !important;
            }

            .small-text {
                font-size: 8px !important;
            }

            .logo-image {
                width: 90px !important;
            }

            @page {
                size: A5 landscape;
                margin: 5mm;
            }

            .report-table th {
                font-size: 9px !important;
                padding: 2px !important;
            }

            .report-table td {
                font-size: 8px !important;
                padding: 2px !important;
            }

            table {
                page-break-inside: avoid;
                margin-bottom: 0;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
    </style>
</head>

<body>

    <button onclick="window.print()" class="btn-print no-print"><i class="mdi mdi-printer"></i> 🖨️ Print Ledger (A5)</button>

    <?php if (empty($pages)): ?>
        <div class="page-container text-center text-danger fw-bold py-5">
            No Receipt Data Found for the Selected Criteria.
        </div>
    <?php else: ?>

        <?php foreach ($pages as $page_index => $page_receipts):
            $page_total_cash = 0;
            $page_total_bank = 0;
            $is_last_page = ($page_index === count($pages) - 1);
        ?>

            <div class="page-container">
                <div class="watermark">
                    <img src="../../image/harihomes1-logo.png" alt="Watermark" />
                </div>

                <div class="content-wrapper">
                    <div class="header-wrap">
                        <div class="header-logo d-flex flex-column fw-bold">
                            <img src="../../image/harihomes1-logo.png" class="logo-image" alt="Logo">
                            <span class="text-danger iso">(An ISO 9001:2015 Certified)</span>
                        </div>

                        <div class="header-text">
                            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                            <div class="cin-text">CIN NO. : U43299BR2024PTC072712</div>

                            <div class="small-text">
                                <b>H.O. :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007<br>
                                <b>B.O. :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani-847404<br>
                                <b>Ph:</b> 9060218-222/333/666 | <b>WA:</b> 9472467007 | <b>Web:</b> www.jankivilla.com
                            </div>
                        </div>
                    </div>

                    <div class="text-center my-2 border-bottom border-top py-1" style="background: #f8f9fa;">
                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 12px;">CUSTOMER RECEIPT LEDGER REPORT (Page <?= $page_index + 1 ?> of <?= count($pages) ?>)</h6>
                        <?php if (!empty($date_from) && !empty($date_to)): ?>
                            <span style="font-size:9px;" class="fw-bold text-danger">From: <?= date('d-M-y', strtotime($date_from)) ?> To: <?= date('d-M-y', strtotime($date_to)) ?></span>
                        <?php elseif (!empty($date_from)): ?>
                            <span style="font-size:9px;" class="fw-bold text-danger">From: <?= date('d-M-y', strtotime($date_from)) ?> To: <?= date('d-M-y') ?> (Current)</span>
                        <?php elseif (!empty($date_to)): ?>
                            <span style="font-size:9px;" class="fw-bold text-danger">Record Upto: <?= date('d-M-y', strtotime($date_to)) ?></span>
                        <?php else: ?>
                            <span style="font-size:9px;" class="fw-bold text-muted">Complete Record Statement</span>
                        <?php endif; ?>
                    </div>

                    <table class="report-table">
                        <thead>
                            <tr>
                                <th width="4%">#</th>
                                <th width="16%">Customer Details</th>
                                <th width="14%">Passbook & Plot</th>
                                <th width="10%">Receipt Date</th>
                                <th width="13%">Receipt No.</th>
                                <th width="9%">Mode</th>
                                <th width="12%">Cash (₹)</th>
                                <th width="12%">Bank (₹)</th>
                                <th width="10%">Auth. Sign</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($page_receipts as $i => $r):
                                $date = date('d-M-Y', strtotime($r['voucher_date']));
                                $mode = strtolower(trim($r['payment_mode']));
                                $amt = (float)$r['actual_paid'];

                                $cash_amt = ($mode === 'cash') ? $amt : 0;
                                $bank_amt = ($mode !== 'cash') ? $amt : 0;

                                $page_total_cash += $cash_amt;
                                $page_total_bank += $bank_amt;
                                $grand_total_cash += $cash_amt;
                                $grand_total_bank += $bank_amt;

                                $serial_no = ($page_index * $rows_per_page) + $i + 1;
                            ?>
                                <tr>
                                    <td class="text-center"><?= $serial_no ?></td>
                                    <td>
                                        <b class="text-primary"><?= htmlspecialchars($r['customer_name'] ?? 'N/A') ?></b><br>
                                        <span class="text-muted"><?= htmlspecialchars($r['customer_id'] ?? '-') ?></span>
                                    </td>
                                    <td>
                                        <b>PB:</b> <?= htmlspecialchars($r['passbook_no'] ?? '-') ?><br>
                                        <b>Unit:</b> <?= htmlspecialchars($r['unit_number'] ?? '-') ?>
                                    </td>
                                    <td class="text-center fw-bold"><?= $date ?></td>
                                    <td class="text-center text-danger fw-bold"><?= htmlspecialchars($r['enr_receipt_no'] ?: '-') ?></td>
                                    <td class="text-center">
                                        <?= strtoupper($r['payment_mode']) ?>
                                    </td>
                                    <td class="text-right fw-bold text-success"><?= ($cash_amt > 0) ? number_format($cash_amt, 2) : '-' ?></td>
                                    <td class="text-right fw-bold text-primary"><?= ($bank_amt > 0) ? number_format($bank_amt, 2) : '-' ?></td>
                                    <td></td>
                                </tr>
                            <?php endforeach; ?>

                            <tr style="background-color: #fcfcfc; border-top: 1.5px solid #666;">
                                <td colspan="6" class="text-right fw-bold text-dark" style="padding-right: 10px;">PAGE TOTAL</td>
                                <td class="text-right fw-bold text-success">₹ <?= number_format($page_total_cash, 2) ?></td>
                                <td class="text-right fw-bold text-primary">₹ <?= number_format($page_total_bank, 2) ?></td>
                                <td></td>
                            </tr>

                            <?php if ($is_last_page): ?>
                                <tr style="background-color: #e9ecef; border-top: 2px solid #000;">
                                    <td colspan="6" class="text-right fw-bold text-dark" style="padding-right: 10px;">GRAND TOTAL</td>
                                    <td class="text-right fw-bold text-success">₹ <?= number_format($grand_total_cash, 2) ?></td>
                                    <td class="text-right fw-bold text-primary">₹ <?= number_format($grand_total_bank, 2) ?></td>
                                    <td></td>
                                </tr>
                                <tr style="background-color: #2b3a6b; color: white;">
                                    <td colspan="6" class="text-right fw-bold" style="padding-right: 10px;">TOTAL COLLECTION</td>
                                    <td colspan="2" class="text-center fw-bold">₹ <?= number_format($grand_total_cash + $grand_total_bank, 2) ?></td>
                                    <td></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</body>

</html>