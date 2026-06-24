<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Voucher ID");
}

$id = (int)$_GET['id'];


$available = isset($_GET['available']) ? (int)$_GET['available'] : 1;

// Fetch Signatures
$sig_stmt = $pdo->query("SELECT auth_sign, approve_sign FROM tbl_signature ORDER BY id DESC LIMIT 1");
$sig_data = $sig_stmt->fetch(PDO::FETCH_ASSOC);

$auth_sign_img = '';
$approve_sign_img = '';

if ($sig_data) {
    if (!empty($sig_data['auth_sign']) && file_exists('uploads/' . $sig_data['auth_sign'])) {
        $auth_sign_img = 'uploads/' . $sig_data['auth_sign'];
    }
    if (!empty($sig_data['approve_sign']) && file_exists('uploads/' . $sig_data['approve_sign'])) {
        $approve_sign_img = 'uploads/' . $sig_data['approve_sign'];
    }
}

$stmt = $pdo->prepare("
SELECT
 dv.*,
 tl.ledger_name AS head_of_account,
 GROUP_CONCAT(DISTINCT CONCAT(ph.phase_name, ' - ', p.unit_number) SEPARATOR ' | ') as units_sold,
 COALESCE(ar.full_name, vd.full_name, cd.customer_name, tr.m_name, lo.land_owner_name, dv.customer_id) AS paid_to_name,
 COALESCE(ar.member_id, vd.vendor_id, cd.customer_id, tr.mem_sid, lo.land_owner_id) AS paid_to_id,
 ar_cashier.full_name AS cashier_full_name,
 dv.cashier_signature AS cashier_code,
 ar_auth.full_name AS auth_full_name,
 dv.authorized_signature AS auth_code

FROM receipt_vouchers dv
LEFT JOIN tbl_ledger tl ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci
LEFT JOIN adm_regist ar ON dv.customer_id COLLATE utf8mb4_general_ci = ar.member_id COLLATE utf8mb4_general_ci
LEFT JOIN customer_details cd ON dv.customer_id COLLATE utf8mb4_general_ci = cd.customer_id COLLATE utf8mb4_general_ci
LEFT JOIN tbl_regist tr ON dv.customer_id COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci
LEFT JOIN tbl_landowner lo ON dv.customer_id COLLATE utf8mb4_general_ci = lo.land_owner_id COLLATE utf8mb4_general_ci
LEFT JOIN vendor_regist vd ON dv.customer_id COLLATE utf8mb4_general_ci = vd.vendor_id COLLATE utf8mb4_general_ci
LEFT JOIN tbl_plots p ON dv.transaction_id COLLATE utf8mb4_general_ci = p.transaction_id COLLATE utf8mb4_general_ci AND p.status NOT IN ('Inactive', 'Available')
LEFT JOIN tbl_phase ph ON p.phase_id = ph.id
LEFT JOIN adm_regist ar_cashier ON dv.cashier_signature COLLATE utf8mb4_general_ci = ar_cashier.member_id COLLATE utf8mb4_general_ci
LEFT JOIN adm_regist ar_auth ON dv.authorized_signature COLLATE utf8mb4_general_ci = ar_auth.member_id COLLATE utf8mb4_general_ci
WHERE dv.id = ?
GROUP BY dv.id
");

$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);


$v_date = $row['voucher_date'];
$v_year = date('Y', strtotime($v_date)); // e.g. 2025

// ----------------------------------------------------
// 🔥 NEW LOGIC: FORMAT ADM / ENR RECEIPT NUMBERS
// ----------------------------------------------------
function formatCustomReceipt($raw_no, $year)
{
    // Sirf number extract karna (e.g., ADM-004 me se 4, ya 530 me se 530)
    if (preg_match('/(\d+)$/', $raw_no, $matches)) {
        $num = (int)$matches[1];
        return "ABD/JV/R/" . $num . "/" . $year;
    }
    return "ABD/JV/R/" . $raw_no . "/" . $year; // Fallback
}

$recp_display = [];
if ($row['fees_type'] == 'Admission') {
    $formatted_adm = formatCustomReceipt($row['adm_receipt_no'], $v_year);
    $recp_display[] = htmlspecialchars($formatted_adm);
}
if ($row['fees_type'] != 'Admission') {
    $formatted_enr = formatCustomReceipt($row['enr_receipt_no'], $v_year);
    $recp_display[] = htmlspecialchars($formatted_enr);
}

$display_receipt_no = implode(' | ', $recp_display);
if (empty($display_receipt_no)) {
    $display_receipt_no = "N/A";
}

if (!$row) {
    die("Voucher Not Found");
}

// 🔥 SMART RECEIPT OF LOGIC
if ($row['fees_type'] === 'Admission') {
    $display_fees_type = 'Admission Fee';
} else {
    $rv = $row['rv_no'];
    $txn = $row['transaction_id'];

    $stmt_fees = $pdo->prepare("SELECT DISTINCT fees_type FROM receipt_vouchers WHERE rv_no = ? AND transaction_id = ? AND fees_type != 'Admission' ORDER BY id ASC");
    $stmt_fees->execute([$rv, $txn]);
    $found_fees = $stmt_fees->fetchAll(PDO::FETCH_COLUMN);

    if (count($found_fees) > 0) {
        $display_fees_type = implode(' & ', $found_fees) . ' Amount';
    } else {
        $display_fees_type = $row['fees_type'] . ' Amount';
    }
}

// PHP Number to Words Function
function amountToWords($number)
{
    $no = floor($number);
    $point = round($number - $no, 2) * 100;
    $hundred = null;
    $digits_1 = strlen($no);
    $i = 0;
    $str = array();
    $words = array(
        '0' => '',
        '1' => 'One',
        '2' => 'Two',
        '3' => 'Three',
        '4' => 'Four',
        '5' => 'Five',
        '6' => 'Six',
        '7' => 'Seven',
        '8' => 'Eight',
        '9' => 'Nine',
        '10' => 'Ten',
        '11' => 'Eleven',
        '12' => 'Twelve',
        '13' => 'Thirteen',
        '14' => 'Fourteen',
        '15' => 'Fifteen',
        '16' => 'Sixteen',
        '17' => 'Seventeen',
        '18' => 'Eighteen',
        '19' => 'Nineteen',
        '20' => 'Twenty',
        '30' => 'Thirty',
        '40' => 'Forty',
        '50' => 'Fifty',
        '60' => 'Sixty',
        '70' => 'Seventy',
        '80' => 'Eighty',
        '90' => 'Ninety'
    );
    $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');

    while ($i < $digits_1) {
        $divider = ($i == 2) ? 10 : 100;
        $number = floor($no % $divider);
        $no = floor($no / $divider);
        $i += ($divider == 10) ? 1 : 2;
        if ($number) {
            $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str[] = ($number < 21) ? $words[$number] . " " . $digits[$counter] . $plural . " " . $hundred
                : $words[floor($number / 10) * 10] . " " . $words[$number % 10] . " " . $digits[$counter] . $plural . " " . $hundred;
        } else $str[] = null;
    }

    $str = array_reverse($str);
    $result = implode('', $str);
    if ($result == '') {
        $result = "Zero ";
    }
    $points = ($point) ? " and " . $words[floor($point / 10) * 10] . " " . $words[$point = $point % 10] . " Paise" : '';
    return $result . "Rupees  " . $points . " Only";
}

// 🔥 URL SE AMOUNT CATCH KARNA
$passed_amount = null;
if (isset($_GET['amt']) && !empty($_GET['amt'])) {
    $decoded_str = base64_decode($_GET['amt']);
    if ($decoded_str) {
        $decoded_json = json_decode($decoded_str, true);
        if (isset($decoded_json['key']) && $decoded_json['key'] === 'janki123') {
            $passed_amount = (float)$decoded_json['amt'];
        }
    }
}

if ($passed_amount !== null) {
    $final_amount = $passed_amount;
} else {
    $final_amount = ($row['actual_paid'] + $row['cashback_amount']) - $row['total_penalty'];
}

$final_amount_words = amountToWords($final_amount);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Payment Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* 🔥 BULLETPROOF A4 PRINT CSS (WATERMARK FIXED) 🔥 */
        * {
            box-sizing: border-box;
        }

        body,
        html {
            background: #f4f7f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        /* Screen View Container */
        .voucher-container {
            width: 100%;
            max-width: 900px;
            margin: 10px auto;
        }

        .voucher-wrapper {
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }

        /* Box Styling */
        .voucher-box {
            flex-grow: 1;
            padding: 12px 15px;
            border: 2px solid #000;
            position: relative;
            border-radius: 5px;
            z-index: 1;
            display: flex;
            flex-direction: column;
            background: #fff;
            margin-bottom: 5px;
        }

        /* 🔥 WATERMARK FIX */
        .voucher-box::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 350px;
            height: 350px;
            background: url('../../image/harihomes1-logo.png') no-repeat center;
            background-size: contain;
            opacity: 0.15 !important;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
        }

        .voucher-box>* {
            position: relative;
            z-index: 1;
        }

        /* Header & Fonts */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }

        .header-logo {
            width: 20%;
        }

        .logo-image {
            width: 130px;
        }

        .iso {
            font-size: 8px;
            margin-left: 5px;
            font-weight: bold;
        }

        .header-text {
            width: 80%;
            text-align: center;
        }

        .company-title {
            font-size: 20px;
            font-weight: 900;
            color: #000;
            margin-bottom: 2px;
        }

        .cin-text {
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .small-text {
            font-size: 10px;
            line-height: 1.3;
        }

        /* Heading */
        .voucher-heading-wrapper {
            text-align: center;
            margin: 0px 0 8px;
            padding-bottom: 4px;
        }

        .main-heading {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            text-decoration: underline;
            margin-bottom: 2px;
        }

        .sub-heading {
            font-size: 11px;
            font-weight: 600;
            color: #333;
            text-transform: uppercase;
        }

        /* Tables - 🔥 FLEX-GROW ADDED SO THEY STRETCH 🔥 */
        .table {
            margin-bottom: 8px;
            width: 100%;
            border-collapse: collapse;
            background: transparent !important;
            flex-grow: 1;
            /* 🔥 Stretches table to fill empty gap */
        }

        .table th,
        .table td {
            padding: 6px 8px !important;
            font-size: 11px !important;
            border: 1px solid #000 !important;
            vertical-align: middle;
        }

        .table th {
            background: #f2f2f2 !important;
            font-weight: bold;
        }

        .table td {
            background: transparent !important;
        }

        /* Amount Section */
        .amount-section {
            border: 2px solid #000;
            padding: 6px 12px;
            margin: 8px 0;
            border-radius: 4px;
            background: transparent !important;
        }

        .amount-title {
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .amount-words {
            font-size: 13px;
            font-weight: bold;
            border-bottom: 1px dashed #000;
            padding-bottom: 3px;
        }

        .amount-number {
            font-size: 20px;
            font-weight: 900;
            text-align: right;
        }

        /* Signatures */
        .signature-row {
            display: flex;
            justify-content: space-between;
            padding-top: 10px;
            margin-top: 5px;
        }

        .signature-line {
            border-top: 1px solid #000;
            padding-top: 5px;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            width: 30%;
        }

        /* Scissor Divider */
        .copy-divider {
            border-bottom: 1px dashed #000;
            position: relative;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 5px;
        }

        .copy-divider span {
            font-size: 11px;
            background: #fff;
            padding: 0 10px;
            position: absolute;
            z-index: 2;
        }


        /* 🔥 THE MAGIC BULLET FOR A4 PRINTING 🔥 */
        @media print {
            @page {
                size: A4 portrait;
                margin: 0 !important;
            }

            html,
            body {
                background: #fff !important;
                width: 210mm !important;
                height: 297mm !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Scissor Divider */
            .copy-divider {
                border-bottom: 1px dashed #000;
                position: relative;
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 2px;
            }

            .copy-divider span {
                font-size: 11px;
                background: #fff;
                padding: 0 10px;
                position: absolute;
                z-index: 2;
            }

            .voucher-container {
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                width: 100% !important;
                height: 290mm !important;
                max-height: 290mm !important;
                padding: 8mm 12mm !important;
                margin: 0 !important;
                overflow: hidden !important;
            }

            .voucher-wrapper {
                display: flex;
                flex-direction: column;
                height: 134mm !important;
                max-height: 134mm !important;
                margin-bottom: 0 !important;
                overflow: hidden !important;
                page-break-inside: avoid;
            }

            .voucher-box {
                width: 100% !important;
                flex-grow: 1 !important;
                /* Box ko poora stretch karega */
                padding: 4mm 5mm !important;
                margin: 0 auto !important;
                border: 2px solid #000 !important;
                border-radius: 4px !important;
                page-break-inside: avoid !important;
                display: flex !important;
                flex-direction: column !important;
                box-sizing: border-box !important;
            }

            .copy-divider {
                height: 6mm !important;
                margin: 0 !important;
                display: flex !important;
                align-items: center !important;
            }

            .voucher-box::before {
                opacity: 0.15 !important;
            }

            .no-print {
                display: none !important;
            }

            .text-center.fw-bold {
                font-size: 11px !important;
                margin: 0 !important;
                padding: 1mm 0 !important;
            }

            .header-wrap {
                padding-bottom: 2px !important;
                margin-bottom: 2px !important;
            }

            .company-title {
                font-size: 18px !important;
                margin-bottom: 0 !important;
            }

            .cin-text {
                font-size: 10px !important;
                margin-bottom: 0 !important;
            }

            .small-text {
                font-size: 9px !important;
                line-height: 1.1 !important;
            }

            .voucher-heading-wrapper {
                margin: 0 0 5px !important;
                padding-bottom: 2px !important;
            }

            .main-heading {
                font-size: 15px !important;
                margin-bottom: 0 !important;
                line-height: 1.1 !important;
            }

            .sub-heading {
                font-size: 10px !important;
                line-height: 1 !important;
            }

            /* 🔥 TABLES: FLEX-GROW TAAKI GAP BHAR JAYE AUR ROWS TALL DIKHEIN 🔥 */
            .table {
                margin-bottom: 4px !important;
                flex-grow: 1 !important;
                /* Yeh khali jagah ko automatic kha lega */
            }

            .table th,
            .table td {
                padding: 5px 6px !important;
                /* Table ke andar height auto-adjust hogi */
                font-size: 10px !important;
                border: 1px solid #000 !important;
                line-height: 1.3 !important;
            }

            /* Amount */
            .amount-section {
                padding: 4px 8px !important;
                margin-top: 5px !important;
                margin-bottom: 5px !important;
            }

            .amount-title {
                font-size: 10px !important;
                margin-bottom: 0 !important;
            }

            .amount-words {
                font-size: 11px !important;
                border-bottom: none !important;
                padding-bottom: 0 !important;
                margin-bottom: 0 !important;
            }

            .amount-number {
                font-size: 16px !important;
                line-height: 1 !important;
            }

            /* Signature */
            .signature-row {
                margin-top: 4px !important;
                padding-top: 2px !important;
            }

            .signature-line {
                font-size: 9px !important;
                padding-top: 2px !important;
            }
        }

        /* CANCELLED WATERMARK */
        .cancelled-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 85px;
            font-weight: 900;
            color: rgba(255, 0, 0, 0.15);
            text-transform: uppercase;
            pointer-events: none;
            z-index: 999;
            letter-spacing: 15px;
            white-space: nowrap;
        }

        @media print {
            .cancelled-watermark {
                color: rgba(255, 0, 0, 0.2) !important;
            }
        }

        /* SIGNATURE BOX SETUP */
        .signature-row {
            display: flex;
            justify-content: space-between;
            margin-top: auto;
            /* Pushes to bottom */
        }

        .sig-box {
            width: 30%;
            position: relative;
            height: 50px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .sig-img {
            max-width: 140px;
            max-height: 45px;
            position: absolute;
            bottom: 20px;
            object-fit: contain;
            mix-blend-mode: multiply;
        }

        .signature-line {
            border-top: 1px solid #000;
            width: 100%;
            padding-top: 5px;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="text-end mb-3 no-print" style="max-width: 900px; margin: 0 auto;">
        <button class="btn btn-dark px-4 fw-bold shadow-sm" onclick="window.print()">🖨️ Print Receipt</button>
    </div>

    <div class="voucher-container">

        <div class="voucher-wrapper">
            <div class="text-center fw-bold" style="font-size:11px; margin-bottom:2px;">Office's Copy</div>
            <div class="voucher-box">
                <?php if (isset($row['recp_status']) && $row['recp_status'] === 'cancel'): ?>
                    <div class="cancelled-watermark">CANCELLED</div>
                <?php endif; ?>
                <div class="header-wrap">
                    <div class="header-logo">
                        <img src="../../image/harihomes1-logo.png" class="logo-image">
                        <div class="iso text-danger">(An ISO 9001:2015 Certified)</div>
                    </div>
                    <div class="header-text">
                        <div class="company-title">AMITABH BUILDERS & DEVELOPERS PVT LTD</div>
                        <div class="cin-text">CIN NO. : U43299BR2024PTC072712</div>
                        <div class="small-text"><b>H.O. :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007</div>
                       
                        <div class="small-text">Ph: <b>9060218 - 222/333/666</b> | WA: <b>9472467007</b> | Web: <b>www.jankivilla.com</b></div>
                    </div>
                </div>

                <div class="voucher-heading-wrapper">
                    <div class="main-heading">
                        <?= $row['fees_type'] == 'Admission' ? 'Admission Receipt Voucher' : 'Receipt Voucher' ?>
                    </div>
                    <div class="sub-heading fw-bold">(Payment Acknowledgement Voucher)</div>
                </div>

                <table class="table table-bordered">
                    <tr>
                        <th width="20%">Receipt Voucher No.</th>
                        <td width="30%" class="text-uppercase fw-bold">
                            <?php
                            if ($row['fees_type'] == 'Admission') {
                                echo htmlspecialchars($display_receipt_no  ?? '');
                            } else {
                                echo htmlspecialchars($display_receipt_no ?? '');
                            }
                            ?>
                        </td>
                        <th width="20%">Entry Serial No</th>
                        <td width="30%" class="fw-bold"><?= htmlspecialchars($row['rv_no'] ?? '') ?></td>

                    </tr>
                    <tr>
                        <th width="20%">PB NO.</th>
                        <td width="30%" class="fw-bold"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                        <th>Project Name</th>
                        <td class="text-uppercase fw-bold">JANKI VILLA (DARBHANGA)</td>

                    </tr>
                    <tr>
                        <th>Date</th>
                        <td class="fw-bold"><?= date('d-m-Y', strtotime($row['voucher_date'])) ?></td>
                        <th>Received From</th>
                        <td class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['customer_id'] ?? '')) ?></td>

                    </tr>
                    <tr>
                        <th>Mode Of Payment</th>
                        <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['payment_mode'] ?? '') ?></td>
                        <th>Phase & Plots</th>
                        <td class="text-uppercase fw-bold text-primary"><?= htmlspecialchars($row['units_sold'] ?? 'N/A') ?></td>

                    </tr>
                    <tr>
                        <th>Penalty Amount</th>
                        <td class="text-uppercase fw-bold text-danger">₹ <?= htmlspecialchars($row['total_penalty'] ?? '0.00') ?></td>
                        <th>Receipt Of</th>
                        <td class="text-uppercase fw-bold text-primary"><?= htmlspecialchars($display_fees_type) ?></td>
                    </tr>
                </table>

                <?php if (isset($row['payment_mode']) && strtoupper($row['payment_mode']) !== 'CASH'): ?>
                    <table class="table table-bordered">
                        <tr>
                            <th width="20%">
                                <?= !empty($row['cheque_no']) ? 'Cheque No' : (!empty($row['utr_no']) ? 'Txn Number' : 'Txn / Cheque No') ?>
                            </th>

                            <td class="text-uppercase fw-bold" <?= empty($row['cheque_no']) ? 'colspan="3"' : 'width="30%"' ?>>
                                <?= htmlspecialchars(($row['cheque_no'] ?? '') ?: ($row['utr_no'] ?? '-')) ?>
                            </td>

                            <?php if (!empty($row['cheque_no'])): ?>
                                <th width="20%">Cheque Date</th>
                                <td width="30%" class="fw-bold">
                                    <?= htmlspecialchars(!empty($row['cheque_date']) ? date('d-m-Y', strtotime($row['cheque_date'])) : '-') ?>
                                </td>
                            <?php endif; ?>
                        </tr>

                        <tr>
                            <th width="20%">Receiver’s Bank</th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($row['company_bank'] ?? 'N/A') ?></td>
                            <th width="20%">Sender's Bank</th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($row['cheque_bank'] ?? 'N/A') ?></td>
                        </tr>
                        <!-- <tr>
                        <th width="20%">Remarks</th>
                        <td width="80%" colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
                    </tr> -->
                    </table>
                <?php else: ?>
                    <!-- <table class="table table-bordered">
                    <tr>
                        <th width="20%">Remarks</th>
                        <td width="80%" colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
                    </tr>
                </table> -->
                <?php endif; ?>

                <div class="amount-section">
                    <div class="amount-title text-success">Final Amount Adjusted</div>
                    <div class="amount-words d-flex align-items-end justify-content-between">
                        <div class="amount-number text-success">₹ <?= number_format($final_amount, 2) ?></div>
                        <div class="text-dark">(<?= $final_amount_words ?>)</div>
                    </div>
                </div>

                <div class="signature-row">
                    <div class="sig-box" style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                        <?php if (!empty($row['cashier_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                                <?= htmlspecialchars($row['cashier_full_name']) ?> (<?= htmlspecialchars($row['cashier_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($approve_sign_img): ?>
                            <img src="<?= $approve_sign_img ?>" class="sig-img" alt="Approved Sign" style="position: absolute; bottom: 20px;">
                        <?php endif; ?>
                        <div class="signature-line">Approved By</div>
                    </div>

                    <div class="sig-box" style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                        <?php if (!empty($row['auth_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                                <?= htmlspecialchars($row['auth_full_name']) ?> (<?= htmlspecialchars($row['auth_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($available == 0 && $auth_sign_img): ?>
                            <img src="<?= $auth_sign_img ?>" class="sig-img" alt="Auth Sign" style="position: absolute; bottom: 20px;">
                        <?php endif; ?>
                        <div class="signature-line">Authorized Signatory</div>
                    </div>

                    <div class="sig-box" style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                        <div class="signature-line">Receiver's Sign</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="copy-divider position-relative text-center">
            <span class="position-absolute px-2 mt-3" style="top: -10px; left: 50%; transform: translateX(-50%); font-size: 12px; background: transparent;">✂️ Cut Here</span>
        </div>

        <div class="voucher-wrapper">
            <div class="text-center fw-bold" style="font-size:11px; margin-bottom:2px; z-index: 2;">Receiver's Copy</div>
            <div class="voucher-box">

                <?php if (isset($row['recp_status']) && $row['recp_status'] === 'cancel'): ?>
                    <div class="cancelled-watermark">CANCELLED</div>
                <?php endif; ?>
                <div class="header-wrap">
                    <div class="header-logo">
                        <img src="../../image/harihomes1-logo.png" class="logo-image">
                        <div class="iso text-danger">(An ISO 9001:2015 Certified)</div>
                    </div>
                    <div class="header-text">
                        <div class="company-title">AMITABH BUILDERS & DEVELOPERS PVT LTD</div>
                        <div class="cin-text">CIN NO. : U43299BR2024PTC072712</div>
                        <div class="small-text"><b>H.O. :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007</div>
                       
                        <div class="small-text">Ph: <b>9060218 - 222/333/666</b> | WA: <b>9472467007</b> | Web: <b>www.jankivilla.com</b></div>
                    </div>
                </div>

                <div class="voucher-heading-wrapper">
                    <div class="main-heading">
                        <?= $row['fees_type'] == 'Admission' ? 'Admission Receipt Voucher' : 'Receipt Voucher' ?>
                    </div>
                    <div class="sub-heading fw-bold">(Payment Acknowledgement Voucher)</div>
                </div>

                <table class="table table-bordered">
                    <tr>
                        <th width="20%">Receipt Voucher No.</th>
                        <td width="30%" class="text-uppercase fw-bold">
                            <?php
                            if ($row['fees_type'] == 'Admission') {
                                echo htmlspecialchars($display_receipt_no  ?? '');
                            } else {
                                echo htmlspecialchars($display_receipt_no  ?? '');
                            }
                            ?>
                        </td>
                        <th width="20%">Entry Serial No</th>
                        <td width="30%" class="fw-bold"><?= htmlspecialchars($row['rv_no'] ?? '') ?></td>

                    </tr>
                    <tr>
                        <th width="20%">PB NO.</th>
                        <td width="30%" class="fw-bold"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                        <th>Project Name</th>
                        <td class="text-uppercase fw-bold">JANKI VILLA (DARBHANGA)</td>

                    </tr>
                    <tr>
                        <th>Date</th>
                        <td class="fw-bold"><?= date('d-m-Y', strtotime($row['voucher_date'])) ?></td>
                        <th>Received From</th>
                        <td class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['customer_id'] ?? '')) ?></td>

                    </tr>
                    <tr>
                        <th>Mode Of Payment</th>
                        <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['payment_mode'] ?? '') ?></td>
                        <th>Phase & Plots</th>
                        <td class="text-uppercase fw-bold text-primary"><?= htmlspecialchars($row['units_sold'] ?? 'N/A') ?></td>

                    </tr>
                    <tr>
                        <th>Penalty Amount</th>
                        <td class="text-uppercase fw-bold text-danger">₹ <?= htmlspecialchars($row['total_penalty'] ?? '0.00') ?></td>
                        <th>Receipt Of</th>
                        <td class="text-uppercase fw-bold text-primary"><?= htmlspecialchars($display_fees_type) ?></td>
                    </tr>
                </table>

                <?php if (isset($row['payment_mode']) && strtoupper($row['payment_mode']) !== 'CASH'): ?>
                    <table class="table table-bordered">
                        <tr>
                            <th width="20%">
                                <?= !empty($row['cheque_no']) ? 'Cheque No' : (!empty($row['utr_no']) ? 'Txn Number' : 'Txn / Cheque No') ?>
                            </th>

                            <td class="text-uppercase fw-bold" <?= empty($row['cheque_no']) ? 'colspan="3"' : 'width="30%"' ?>>
                                <?= htmlspecialchars(($row['cheque_no'] ?? '') ?: ($row['utr_no'] ?? '-')) ?>
                            </td>

                            <?php if (!empty($row['cheque_no'])): ?>
                                <th width="20%">Cheque Date</th>
                                <td width="30%" class="fw-bold">
                                    <?= htmlspecialchars(!empty($row['cheque_date']) ? date('d-m-Y', strtotime($row['cheque_date'])) : '-') ?>
                                </td>
                            <?php endif; ?>
                        </tr>

                        <tr>
                            <th width="20%">Receiver’s Bank</th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($row['company_bank'] ?? 'N/A') ?></td>
                            <th width="20%">Sender's Bank</th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($row['cheque_bank'] ?? 'N/A') ?></td>
                        </tr>
                        <!-- <tr>
                        <th width="20%">Remarks</th>
                        <td width="80%" colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
                    </tr> -->
                    </table>
                <?php else: ?>
                    <!-- <table class="table table-bordered">
                    <tr>
                        <th width="20%">Remarks</th>
                        <td width="80%" colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
                    </tr>
                </table> -->
                <?php endif; ?>

                <div class="amount-section">
                    <div class="amount-title text-success">Final Amount Adjusted</div>
                    <div class="amount-words d-flex align-items-end justify-content-between">
                        <div class="amount-number text-success">₹ <?= number_format($final_amount, 2) ?></div>
                        <div class="text-dark">(<?= $final_amount_words ?>)</div>
                    </div>
                </div>

                <div class="signature-row">
                    <div class="sig-box" style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                        <?php if (!empty($row['cashier_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                                <?= htmlspecialchars($row['cashier_full_name']) ?> (<?= htmlspecialchars($row['cashier_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($approve_sign_img): ?>
                            <img src="<?= $approve_sign_img ?>" class="sig-img" alt="Approved Sign" style="position: absolute; bottom: 20px;">
                        <?php endif; ?>
                        <div class="signature-line">Approved By</div>
                    </div>

                    <div class="sig-box" style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                        <?php if (!empty($row['auth_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                                <?= htmlspecialchars($row['auth_full_name']) ?> (<?= htmlspecialchars($row['auth_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($available == 0 && $auth_sign_img): ?>
                            <img src="<?= $auth_sign_img ?>" class="sig-img" alt="Auth Sign" style="position: absolute; bottom: 20px;">
                        <?php endif; ?>
                        <div class="signature-line">Authorized Signatory</div>
                    </div>

                    <div class="sig-box" style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                        <div class="signature-line">Receiver's Sign</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

</body>

</html>