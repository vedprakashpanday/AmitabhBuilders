<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Voucher ID");
}

$id = (int)$_GET['id'];
$available = isset($_GET['available']) ? (int)$_GET['available'] : 1; // Default 1 (ON)

// 🔥 QUERY: Fetches Debit Voucher details, Cashier Name & Authorized Signatory Name
$stmt = $pdo->prepare("
SELECT
 dv.*,
 tl.ledger_name AS head_of_account,
 dv.head_of_account AS head_of_account_code,
 bd.branch AS branch_name,

 COALESCE(
     ar.full_name,
     vd.full_name,
     cd.customer_name,
     tr.m_name,
     lo.land_owner_name,
     tlo.person_name
 ) AS paid_to_name,

 COALESCE(
     ar.member_id,
     vd.vendor_id,
     cd.customer_id,
     tr.mem_sid,
     lo.land_owner_id,
     tlo.person_id
 ) AS paid_to_id,

 ar_cashier.full_name AS cashier_full_name,
 dv.cashier_signature AS cashier_code,

 ar_auth.full_name AS auth_full_name,
 dv.authorized_signature AS auth_code

FROM debit_vouchers dv
  
LEFT JOIN tbl_ledger tl  
    ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci
       
LEFT JOIN adm_regist ar 
    ON dv.paid_to COLLATE utf8mb4_general_ci = ar.member_id COLLATE utf8mb4_general_ci

    LEFT JOIN tbl_loan tlo 
    ON dv.paid_to COLLATE utf8mb4_general_ci = tlo.person_id COLLATE utf8mb4_general_ci

LEFT JOIN customer_details cd 
    ON dv.paid_to COLLATE utf8mb4_general_ci = cd.customer_id COLLATE utf8mb4_general_ci

LEFT JOIN tbl_bank_details bd
    ON dv.bank_account COLLATE utf8mb4_general_ci = bd.account_no COLLATE utf8mb4_general_ci
    
LEFT JOIN tbl_regist tr 
    ON dv.paid_to COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci

LEFT JOIN tbl_landowner lo 
    ON dv.paid_to COLLATE utf8mb4_general_ci = lo.land_owner_id COLLATE utf8mb4_general_ci

LEFT JOIN vendor_regist vd 
    ON dv.paid_to COLLATE utf8mb4_general_ci = vd.vendor_id COLLATE utf8mb4_general_ci

LEFT JOIN adm_regist ar_cashier
    ON dv.cashier_signature COLLATE utf8mb4_general_ci = ar_cashier.member_id COLLATE utf8mb4_general_ci

LEFT JOIN adm_regist ar_auth
    ON dv.authorized_signature COLLATE utf8mb4_general_ci = ar_auth.member_id COLLATE utf8mb4_general_ci
     
WHERE dv.id = ?
");

$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die("Voucher Not Found");
}

// FORMAT DV NO
$raw_dv = $row['dv_no'];
$dv_number_only = 0;
if (preg_match('/(\d+)$/', $raw_dv, $matches)) {
    $dv_number_only = (int)$matches[1];
}
$v_date = $row['voucher_date'];
$v_year = date('Y', strtotime($v_date));
$custom_dv_no = "ABD/JV/D/" . $dv_number_only . "/" . $v_year;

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

// PHP Number to Words Function
function amountToWords($number)
{
    $no = floor($number);
    $point = round($number - $no, 2) * 100;
    $hundred = null;
    $digits_1 = strlen($no);
    $i = 0;
    $str = array();
    $words = array('0' => '', '1' => 'One', '2' => 'Two', '3' => 'Three', '4' => 'Four', '5' => 'Five', '6' => 'Six', '7' => 'Seven', '8' => 'Eight', '9' => 'Nine', '10' => 'Ten', '11' => 'Eleven', '12' => 'Twelve', '13' => 'Thirteen', '14' => 'Fourteen', '15' => 'Fifteen', '16' => 'Sixteen', '17' => 'Seventeen', '18' => 'Eighteen', '19' => 'Nineteen', '20' => 'Twenty', '30' => 'Thirty', '40' => 'Forty', '50' => 'Fifty', '60' => 'Sixty', '70' => 'Seventy', '80' => 'Eighty', '90' => 'Ninety');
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

$final_amount = (float)($row['amount'] ?? 0);
$final_amount_words = amountToWords($final_amount);
$allowed_codes = ['JV/011/26', 'JV/013/26', 'JV/126/26', 'JV/127/26'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Debit Voucher - <?= htmlspecialchars($custom_dv_no) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* 🔥 BULLETPROOF A4 PRINT CSS (SAME AS RV) 🔥 */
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

        .table {
            margin-bottom: 8px;
            width: 100%;
            border-collapse: collapse;
            background: transparent !important;
            flex-grow: 1;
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

        .signature-row {
            display: flex;
            justify-content: space-between;
            margin-top: auto;
            padding-top: 10px;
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
            padding-top: 5px;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            width: 100%;
        }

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

        /* 🔥 PRINT CSS MAGIC 🔥 */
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

            .no-print {
                display: none !important;
            }

            .copy-divider {
                border-bottom: 1px dashed #000;
                position: relative;
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 2px;
                height: 6mm !important;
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
                padding: 4mm 5mm !important;
                margin: 0 auto !important;
                border: 2px solid #000 !important;
                border-radius: 4px !important;
                page-break-inside: avoid !important;
                display: flex !important;
                flex-direction: column !important;
                box-sizing: border-box !important;
            }

            .voucher-box::before {
                opacity: 0.15 !important;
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

            .table {
                margin-bottom: 4px !important;
                flex-grow: 1 !important;
            }

            .table th,
            .table td {
                padding: 5px 6px !important;
                font-size: 10px !important;
                border: 1px solid #000 !important;
                line-height: 1.3 !important;
            }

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

            .signature-row {
                margin-top: auto !important;
                padding-top: 2px !important;
            }

            .signature-line {
                font-size: 9px !important;
                padding-top: 2px !important;
            }
        }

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
    </style>
</head>

<body>

    <div class="text-end mb-3 no-print" style="max-width: 900px; margin: 0 auto;">
        <button class="btn btn-dark px-4 fw-bold shadow-sm" onclick="window.print()">🖨️ Print Voucher</button>
    </div>

    <div class="voucher-container">
        <div class="voucher-wrapper">
            <div class="text-center fw-bold" style="font-size:11px; margin-bottom:2px; z-index: 2;">Office's Copy</div>
            <div class="voucher-box">
                <?php if (isset($row['dv_status']) && $row['dv_status'] === 'cancel'): ?>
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
                    <div class="main-heading">Debit Voucher</div>
                    <div class="sub-heading fw-bold">(Payment Authorization Voucher)</div>
                </div>

                <table class="table table-bordered">
                    <tr>
                        <th width="20%">Debit Voucher No</th>
                        <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($custom_dv_no) ?></td>
                        <th width="20%">Date</th>
                        <td width="30%" class="fw-bold"><?= date('d-m-Y', strtotime($row['voucher_date'] ?? date('Y-m-d'))) ?></td>
                    </tr>
                    <tr>
                        <th>Project Name</th>
                        <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['project_name'] ?? '') ?> (DARBHANGA)</td>
                        <th>Head of Account</th>
                        <td class="text-uppercase fw-bold text-primary"><?= htmlspecialchars($row['head_of_account'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <th>Paid To</th>
                        <?php if (in_array(trim($row['head_of_account_code'] ?? ''), $allowed_codes)): ?>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                            <th>Passbook Number</th>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                        <?php else: ?>
                            <td colspan="3" class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <th>Remarks</th>
                        <td colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
                    </tr>
                    <?php if (($row['deducted_adv'] ?? 0) > 0): ?>
                        <tr>
                            <th>Advance Recovered</th>
                            <td colspan="3" class="text-uppercase text-danger fw-bold">₹ <?= htmlspecialchars($row['deducted_adv'] ?? '') ?></td>
                        </tr>
                    <?php endif; ?>
                </table>

                <?php if (!in_array(strtolower($row['payment_mode'] ?? ''), ['cash', ''])): ?>
                    <table class="table table-bordered">
                        <tr>
                            <th width="20%">Mode Of Payment</th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($row['payment_mode'] ?? '') ?></td>
                            <th width="20%"><?= !empty($row['cheque_no']) ? 'Cheque No' : 'Transaction No' ?></th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['cheque_no']) ? $row['cheque_no'] : ($row['transaction_no'] ?? '-')) ?></td>
                        </tr>
                        <tr>
                            <th><?= !empty($row['cheque_no']) ? 'Cheque Date' : 'Transfer Date' ?></th>
                            <td class="fw-bold">
                                <?php
                                if (!empty($row['cheque_no']) && !empty($row['cheque_date'])) echo date('d-m-Y', strtotime($row['cheque_date']));
                                elseif (empty($row['cheque_no']) && !empty($row['voucher_date'])) echo date('d-m-Y', strtotime($row['voucher_date']));
                                else echo '-';
                                ?>
                            </td>
                            <th>Sender’s Bank Name</th>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['sender_bank'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Receiver's Bank</th>
                            <td class="text-uppercase fw-bold">
                                <?= htmlspecialchars($row['bank_name'] ?? '') ?>
                                <?= !empty($row['branch_name']) ? ' - ' . htmlspecialchars($row['branch_name']) : '' ?>
                            </td>
                            <th>Receiver's A/c No</th>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['bank_account'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>IFSC Code</th>
                            <td colspan="3" class="text-uppercase fw-bold"><?= htmlspecialchars($row['ifsc'] ?? '-') ?></td>
                        </tr>
                    </table>
                <?php endif; ?>

                <div class="amount-section">
                    <div class="amount-title text-success">Amount Paid</div>
                    <div class="amount-words d-flex align-items-end justify-content-between">
                        <div class="amount-number text-success">₹ <?= number_format($final_amount, 2) ?></div>
                        <div class="text-dark">(<?= $final_amount_words ?>)</div>
                    </div>
                </div>

                <div class="signature-row">
                    <div class="sig-box">
                        <?php if (!empty($row['cashier_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px; text-align:center; position:absolute; bottom:20px; width:100%;">
                                <?= htmlspecialchars($row['cashier_full_name']) ?> <br>(<?= htmlspecialchars($row['cashier_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <div class="signature-line">Approved By</div>
                    </div>

                    <div class="sig-box">
                        <?php if (!empty($row['auth_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px; text-align:center; position:absolute; bottom:20px; width:100%;">
                                <?= htmlspecialchars($row['auth_full_name']) ?> <br>(<?= htmlspecialchars($row['auth_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($available == 0 && $auth_sign_img): ?>
                            <img src="<?= $auth_sign_img ?>" class="sig-img" alt="Auth Sign">
                        <?php endif; ?>
                        <div class="signature-line">Authorized Signatory</div>
                    </div>

                    <div class="sig-box">
                        <div class="signature-line">Receiver's Signature</div>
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
                <?php if (isset($row['dv_status']) && $row['dv_status'] === 'cancel'): ?>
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
                    <div class="main-heading">Debit Voucher</div>
                    <div class="sub-heading fw-bold">(Payment Authorization Voucher)</div>
                </div>

                <table class="table table-bordered">
                    <tr>
                        <th width="20%">Debit Voucher No</th>
                        <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($custom_dv_no) ?></td>
                        <th width="20%">Date</th>
                        <td width="30%" class="fw-bold"><?= date('d-m-Y', strtotime($row['voucher_date'] ?? date('Y-m-d'))) ?></td>
                    </tr>
                    <tr>
                        <th>Project Name</th>
                        <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['project_name'] ?? '') ?> (DARBHANGA)</td>
                        <th>Head of Account</th>
                        <td class="text-uppercase fw-bold text-primary"><?= htmlspecialchars($row['head_of_account'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <th>Paid To</th>
                        <?php if (in_array(trim($row['head_of_account_code'] ?? ''), $allowed_codes)): ?>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                            <th>Passbook Number</th>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                        <?php else: ?>
                            <td colspan="3" class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <th>Remarks</th>
                        <td colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
                    </tr>
                    <?php if (($row['deducted_adv'] ?? 0) > 0): ?>
                        <tr>
                            <th>Advance Recovered</th>
                            <td colspan="3" class="text-uppercase text-danger fw-bold">₹ <?= htmlspecialchars($row['deducted_adv'] ?? '') ?></td>
                        </tr>
                    <?php endif; ?>
                </table>

                <?php if (!in_array(strtolower($row['payment_mode'] ?? ''), ['cash', ''])): ?>
                    <table class="table table-bordered">
                        <tr>
                            <th width="20%">Mode Of Payment</th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars($row['payment_mode'] ?? '') ?></td>
                            <th width="20%"><?= !empty($row['cheque_no']) ? 'Cheque No' : 'Transaction No' ?></th>
                            <td width="30%" class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['cheque_no']) ? $row['cheque_no'] : ($row['transaction_no'] ?? '-')) ?></td>
                        </tr>
                        <tr>
                            <th><?= !empty($row['cheque_no']) ? 'Cheque Date' : 'Transfer Date' ?></th>
                            <td class="fw-bold">
                                <?php
                                if (!empty($row['cheque_no']) && !empty($row['cheque_date'])) echo date('d-m-Y', strtotime($row['cheque_date']));
                                elseif (empty($row['cheque_no']) && !empty($row['voucher_date'])) echo date('d-m-Y', strtotime($row['voucher_date']));
                                else echo '-';
                                ?>
                            </td>
                            <th>Sender’s Bank Name</th>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['sender_bank'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Receiver's Bank</th>
                            <td class="text-uppercase fw-bold">
                                <?= htmlspecialchars($row['bank_name'] ?? '') ?>
                                <?= !empty($row['branch_name']) ? ' - ' . htmlspecialchars($row['branch_name']) : '' ?>
                            </td>
                            <th>Receiver's A/c No</th>
                            <td class="text-uppercase fw-bold"><?= htmlspecialchars($row['bank_account'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>IFSC Code</th>
                            <td colspan="3" class="text-uppercase fw-bold"><?= htmlspecialchars($row['ifsc'] ?? '-') ?></td>
                        </tr>
                    </table>
                <?php endif; ?>

                <div class="amount-section">
                    <div class="amount-title text-success">Amount Paid</div>
                    <div class="amount-words d-flex align-items-end justify-content-between">
                        <div class="amount-number text-success">₹ <?= number_format($final_amount, 2) ?></div>
                        <div class="text-dark">(<?= $final_amount_words ?>)</div>
                    </div>
                </div>

                <div class="signature-row">
                    <div class="sig-box">
                        <?php if (!empty($row['cashier_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px; text-align:center; position:absolute; bottom:20px; width:100%;">
                                <?= htmlspecialchars($row['cashier_full_name']) ?> <br>(<?= htmlspecialchars($row['cashier_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <div class="signature-line">Approved By</div>
                    </div>

                    <div class="sig-box">
                        <?php if (!empty($row['auth_full_name'])): ?>
                            <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px; text-align:center; position:absolute; bottom:20px; width:100%;">
                                <?= htmlspecialchars($row['auth_full_name']) ?> <br>(<?= htmlspecialchars($row['auth_code']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($available == 0 && $auth_sign_img): ?>
                            <img src="<?= $auth_sign_img ?>" class="sig-img" alt="Auth Sign">
                        <?php endif; ?>
                        <div class="signature-line">Authorized Signatory</div>
                    </div>

                    <div class="sig-box">
                        <div class="signature-line">Receiver's Signature</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

</body>

</html>