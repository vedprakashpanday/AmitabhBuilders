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


// --- DEBUG BLOCK 1: URL Parameters ---
// echo "<pre style='background:#f4f4f4; padding:10px; border:1px solid #ccc;'>";
// echo "<b>[DEBUG] Incoming GET Data:</b><br>";
// print_r($_GET);
// echo "</pre>";

$selected_ledger_code = urldecode(trim($_GET['type'] ?? ''));
$search_pb = trim($_GET['pb'] ?? '');
$search_dv = trim($_GET['dv'] ?? '');
$search_mem_id = trim($_GET['mem_id'] ?? '');

$raw_from = trim($_GET['from'] ?? '');
$raw_to = trim($_GET['to'] ?? '');

// Date conversion logic
$from_date = !empty($raw_from) ? date('Y-m-d', strtotime(str_replace('/', '-', $raw_from))) : '';
$to_date = !empty($raw_to) ? date('Y-m-d', strtotime(str_replace('/', '-', $raw_to))) : '';

// --- DEBUG BLOCK 2: Processed Variables ---
// echo "<pre style='background:#e9f7fe; padding:10px; border:1px solid #add8e6;'>";
// echo "<b>[DEBUG] Processed Filters:</b><br>";
// echo "Ledger Code: $selected_ledger_code <br>";
// echo "From Date (SQL Format): $from_date <br>";
// echo "To Date (SQL Format): $to_date <br>";
// echo "</pre>";

$sql_final = "SELECT 
                dv.*,
                tl.ledger_name AS head_of_account,
                dv.paid_to as dv_paid,
                COALESCE(ar.full_name, vd.full_name, cd.customer_name, tr.m_name, lo.land_owner_name, agr.full_name) AS paid_to_name,
                COALESCE(ar.member_id, vd.vendor_id, cd.customer_id, tr.mem_sid, lo.land_owner_id, agr.agent_id) AS paid_to_id,
                CASE 
                    WHEN ar.member_id IS NOT NULL AND ar.member_id != '' THEN ar.designation
                    WHEN tr.mem_sid IS NOT NULL AND tr.mem_sid != '' THEN tr.designation
                    WHEN vd.vendor_id IS NOT NULL AND vd.vendor_id != '' THEN 'Vendor'
                    WHEN agr.agent_id IS NOT NULL AND agr.agent_id != '' THEN 'Agent'
                    WHEN lo.land_owner_id IS NOT NULL AND lo.land_owner_id != '' THEN 'Landowner'
                    WHEN cd.customer_id IS NOT NULL AND cd.customer_id != '' THEN 'Customer'
                    ELSE 'Unknown'
                END AS designation
              FROM debit_vouchers dv
              LEFT JOIN tbl_ledger tl ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci
              LEFT JOIN adm_regist ar ON dv.paid_to COLLATE utf8mb4_general_ci = ar.member_id COLLATE utf8mb4_general_ci
              LEFT JOIN agent_regist agr ON dv.paid_to COLLATE utf8mb4_general_ci = agr.agent_id COLLATE utf8mb4_general_ci
              LEFT JOIN customer_details cd ON dv.paid_to COLLATE utf8mb4_general_ci = cd.customer_id COLLATE utf8mb4_general_ci
              LEFT JOIN tbl_regist tr ON dv.paid_to COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci
              LEFT JOIN tbl_landowner lo ON dv.paid_to COLLATE utf8mb4_general_ci = lo.land_owner_id COLLATE utf8mb4_general_ci
              LEFT JOIN vendor_regist vd ON dv.paid_to COLLATE utf8mb4_general_ci = vd.vendor_id COLLATE utf8mb4_general_ci
              WHERE 1=1";

$params = [];

if (!empty($selected_ledger_code)) {
    $sql_final .= " AND dv.head_of_account = ?";
    $params[] = $selected_ledger_code;
}

if (!empty($search_pb)) {
    $sql_final .= " AND dv.passbook_no = ?";
    $params[] = $search_pb;
} elseif (!empty($search_dv)) {
    $sql_final .= " AND dv.dv_no = ?";
    $params[] = $search_dv;
} elseif (!empty($search_mem_id)) {
    $sql_final .= " AND dv.paid_to = ?";
    $params[] = $search_mem_id;
}

if (!empty($from_date) && !empty($to_date)) {
    $sql_final .= " AND dv.voucher_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
} elseif (!empty($from_date)) {
    $current_date = date('Y-m-d');
    $sql_final .= " AND dv.voucher_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $current_date;
} elseif (!empty($to_date)) {
    $sql_final .= " AND dv.voucher_date <= ?";
    $params[] = $to_date;
}

$sql_final .= " ORDER BY dv.voucher_date ASC";

// --- DEBUG BLOCK 3: Final SQL & Params ---
// echo "<pre style='background:#fff3cd; padding:10px; border:1px solid #ffeeba;'>";
// echo "<b>[DEBUG] Final SQL Query:</b><br>$sql_final<br><br>";
// echo "<b>[DEBUG] Query Parameters:</b><br>";
// print_r($params);
// echo "</pre>";

try {
    $stmt_final = $pdo->prepare($sql_final);
    $stmt_final->execute($params);
    $vouchers = $stmt_final->fetchAll(PDO::FETCH_ASSOC);

    // --- DEBUG BLOCK 4: Result Count ---
    // echo "<p style='color:blue;'><b>[DEBUG] Total Records Found: " . count($vouchers) . "</b></p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'><b>[SQL ERROR]: " . $e->getMessage() . "</b></p>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Cash Prize / Incentive Register</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7f2;
        }

        /* 🔥 NAYA: Print Page Wrapper */
        .print-page-wrapper {
            background: #fff;
            padding: 20px;
            position: relative;
            /* Absolute watermark ke liye zaruri */
            font-family: "Times New Roman", serif;
            margin-bottom: 20px;
            border: 1px solid #ddd;
        }

        /* ===== HEADER STYLING ===== */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .header-logo {
            width: 20%;
            text-align: left;
        }

        .header-text {
            width: 70%;
            text-align: center;
        }

        .logo-image {
            width: 15rem;
            height: 100px;
        }

        .company-title {
            font-size: 35px;
            font-weight: 900;
            margin: 0;
            color: #1a4d80;
        }

        .cin-text {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .small-text {
            font-size: 15px;
            line-height: 1.3;
        }

        .iso {
            font-size: 12px;
            font-weight: bold;
            color: #d9534f;
        }

        .register-title {
            border: 2px solid #000;
            padding: 5px;
            text-align: center;
            font-weight: bold;
            margin-bottom: 10px;
            background-color: #f8f9fa;
            font-size: 18px;
        }

        .table th,
        .table td {
            border: 1px solid #000 !important;
            font-size: 13px;
            padding: 6px;
            height: 28px;
            vertical-align: middle;
        }

        .table th {
            text-align: center;
            background-color: #e9ecef !important;
        }

        /* ===== WATERMARK (Fix for Hang Issue) ===== */
        .watermark {
            position: absolute;
            /* Fixed hatakar Absolute kar diya */
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.15;
            pointer-events: none;
            z-index: 0;
        }

        .watermark img {
            width: 95%;
        }

        .action-buttons {
            text-align: right;
            margin-bottom: 10px;
        }

        /* PRINT SETTINGS */
        @media print {
            @page {
                size: A4 landscape;
                margin: 8mm;
            }

            body {
                background: #fff;
                margin: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .container {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 auto !important;
                padding: 0 !important;
            }

            /* 🔥 FIX: Safely break pages without hanging spooler */
            .print-page-wrapper {
                border: none;
                margin: 0;
                padding: 5px;
                page-break-after: always;
                box-shadow: none;
            }

            .print-page-wrapper:last-child {
                page-break-after: auto;
            }

            .action-buttons {
                display: none;
            }

            table {
                width: 100% !important;
                table-layout: fixed;
                border-collapse: collapse;
            }

            tr {
                page-break-inside: avoid !important;
            }

            td,
            th {
                word-wrap: break-word;
            }

            .company-title {
                font-size: 24px !important;
            }

            .small-text {
                font-size: 11px !important;
            }

            .logo-image {
                width: 8rem !important;
                height: auto;
            }

            .iso {
                font-size: 8px !important;
            }

            .page-total-row {
                background-color: #f8f9fa !important;
                font-weight: bold;
                border-top: 2px solid #000;
            }

            .grand-total-row {
                background-color: #d1e7dd !important;
                font-weight: 900;
                font-size: 14px;
                border-top: 3px double #000;
            }
        }
    </style>
</head>

<body>

    <div class="container mt-4">
        <div class="action-buttons">
            <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
            <button class="btn btn-success btn-sm" onclick="downloadPDF()">Download PDF</button>
        </div>

        <div id="printAreaWrapper"></div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        const rawData = <?= json_encode($vouchers) ?>;

        // 20 lines (weight) per page
        const MAX_PAGE_WEIGHT = 20;

        function renderTable() {
            const wrapper = document.getElementById('printAreaWrapper');

            if (rawData.length === 0) {
                wrapper.innerHTML = `<div class="print-page-wrapper text-center py-5 fw-bold text-muted">--- NO DOCUMENT AVAILABLE ---</div>`;
                return;
            }

            let pages = [];
            let currentPage = [];
            let currentWeight = 0;

            // Weight Calculation Logic
            rawData.forEach((row) => {
                let paidToName = row.paid_to_name || row.dv_paid || 'N/A';
                let accHead = row.head_of_account || '';
                let remarks = row.remarks || '';

                let maxTextLength = Math.max(paidToName.length, accHead.length, remarks.length);

                let rowWeight = 1;
                if (maxTextLength > 30) rowWeight = 2;
                if (maxTextLength > 60) rowWeight = 3;

                if (currentWeight + rowWeight > MAX_PAGE_WEIGHT && currentPage.length > 0) {
                    pages.push(currentPage);
                    currentPage = [];
                    currentWeight = 0;
                }

                currentPage.push(row);
                currentWeight += rowWeight;
            });

            if (currentPage.length > 0) {
                pages.push(currentPage);
            }

            let htmlContent = '';
            let grandTotalCash = 0;
            let grandTotalBank = 0;
            let globalSn = 1;

            // Generate Pages
            pages.forEach((pageData, pageIndex) => {
                let pageTotalCash = 0;
                let pageTotalBank = 0;

                let pageHeader = `
        <div class="print-page-wrapper">
            <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>
            
            <div class="header-wrap">
                <div class="header-logo d-flex flex-column">
                    <img src="../../image/harihomes1-logo.png" class="logo-image">
                    <span class="iso">(An ISO 9001:2015 Certified Company)</span>
                </div>
                <div class="header-text">
                    <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                    <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                    <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                    <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                    <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                </div>
            </div>

            <div class="register-title">
                REGISTER OF CASH PRIZE / INCENTIVE / OTHER PERKS
            </div>

            <table class="table table-bordered text-center">
                <thead>
                    <tr>
                        <th style="width: 4%;">S.No.</th>
                        <th style="width: 8%;">Date</th>
                        <th style="width: 7%;">P.B. No.</th>
                        <th style="width: 9%;">D.V. No.</th>
                        <th style="width: 14%;">Name of Receiver</th>
                        <th style="width: 10%;">Code of Receiver</th>
                        <th style="width: 9%;">Designation</th>
                        <th style="width: 13%;">Particulars / Occasion</th>
                        <th colspan="2" style="width: 12%;">Amount Paid</th>
                        <th style="width: 7%;">Signature of Receiver</th>
                        <th style="width: 7%;">Remarks</th>
                    </tr>
                    <tr>
                        <th colspan="8"></th>
                        <th style="width: 6%; background-color:#e9ecef;">Cash</th>
                        <th style="width: 6%; background-color:#e9ecef;">Bank</th>
                        <th colspan="2"></th>
                    </tr>
                </thead>
                <tbody>
        `;

                let rowsHtml = '';

                pageData.forEach(row => {
                    let date = row.voucher_date ? new Date(row.voucher_date).toLocaleDateString('en-GB').replace(/\//g, '-') : '';
                    let cashAmt = (row.payment_mode.toLowerCase() === 'cash') ? parseFloat(row.amount) : 0;
                    let bankAmt = (row.payment_mode.toLowerCase() !== 'cash') ? parseFloat(row.amount) : 0;

                    pageTotalCash += cashAmt;
                    pageTotalBank += bankAmt;
                    grandTotalCash += cashAmt;
                    grandTotalBank += bankAmt;

                    rowsHtml += `
                <tr>
                    <td>${globalSn++}</td>
                    <td>${date}</td>
                    <td>${row.passbook_no || ''}</td>
                    <td>${row.dv_no || ''}</td>
                    <td>${row.paid_to_name || row.dv_paid || 'N/A'}</td>
                    <td>${row.paid_to_id || 'N/A'}</td>
                    <td>${row.designation || ''}</td>
                    <td>${row.head_of_account || ''}</td>
                    <td class="text-end">${cashAmt > 0 ? cashAmt.toFixed(2) : ''}</td>
                    <td class="text-center">${bankAmt > 0 ? bankAmt.toFixed(2) : ''}</td>
                    <td>${row.cashier_signature || ''}</td>
                    <td>${row.remarks || ''}</td>
                </tr>
            `;
                });

                // 🔥 YAHAN SE BLANK ROWS WALA LOOP HATA DIYA GAYA HAI

                let totalsHtml = `
                    <tr class="page-total-row">
                        <td colspan="8" class="text-end" style="font-weight:900; color:#0d6efd;">PAGE TOTAL:</td>
                        <td class="text-end">${pageTotalCash.toFixed(2)}</td>
                        <td class="text-center">${pageTotalBank.toFixed(2)}</td>
                        <td colspan="2"></td>
                    </tr>
        `;

                if (pageIndex === pages.length - 1) {
                    totalsHtml += `
                    <tr class="grand-total-row">
                        <td colspan="8" class="text-end" style="color:#198754;">GRAND TOTAL:</td>
                        <td class="text-end" style="color:#198754;">${grandTotalCash.toFixed(2)}</td>
                        <td class="text-center" style="color:#198754;">${grandTotalBank.toFixed(2)}</td>
                        <td colspan="2"></td>
                    </tr>
            `;
                }

                let tableEnd = `
                </tbody>
            </table>
        </div> `;

                htmlContent += pageHeader + rowsHtml + totalsHtml + tableEnd;
            });

            wrapper.innerHTML = htmlContent;
        }

        window.onload = renderTable;

        function downloadPDF() {
            var element = document.getElementById('printAreaWrapper');
            html2pdf().from(element).set({
                margin: 5,
                filename: 'cash_prize_register.pdf',
                image: {
                    type: 'jpeg',
                    quality: 0.98
                },
                html2canvas: {
                    scale: 2
                },
                jsPDF: {
                    unit: 'mm',
                    format: 'a4',
                    orientation: 'landscape'
                }
            }).save();
        }
    </script>
</body>

</html>