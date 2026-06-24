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
     lo.land_owner_name
 ) AS paid_to_name,

 COALESCE(
     ar.member_id,
     vd.vendor_id,
     cd.customer_id,
     tr.mem_sid,
     lo.land_owner_id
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

$final_amount = (float)($row['amount'] ?? 0);
$final_amount_words = amountToWords($final_amount);

// 🔥 CONTROLLED DYNAMIC SPACING LOGIC 🔥
$is_bank_mode = in_array(strtolower($row['payment_mode'] ?? ''), ['cheque', 'bank transfer', 'neft', 'rtgs']);
$sig_margin_class = !$is_bank_mode ? "signature-gap-cash" : "signature-gap-bank";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Payment Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #fff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* MAIN BOX */
        .voucher-box {
            width: 900px;
            margin: 20px auto;
            padding: 25px;
            border: 2px solid #000;
            background: #fff;
            position: relative;
            overflow: hidden;
            border-radius: 5px;
            z-index: 1;
            box-sizing: border-box;
        }

        /* WATERMARK */
        .voucher-box::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 500px;
            height: 500px;
            background: url('../../image/harihomes1-logo.png') no-repeat center;
            background-size: contain;
            opacity: 0.12;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: -1;
        }

        /* HEADER */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 15px;
            background: transparent;
        }

        .header-logo {
            width: 22%;
            background: transparent;
        }

        .logo-image {
            width: 180px;
        }

        .iso {
            font-size: 10px;
            margin-left: 10px;
        }

        .header-text {
            width: 78%;
            text-align: center;
            background: transparent;
        }

        .company-title {
            font-size: 29px;
            font-weight: 700;
        }

        .cin-text {
            font-size: 13px;
            font-weight: 700;
        }

        .small-text {
            font-size: 13px;
            line-height: 1.4;
        }

        /* HEADING CSS */
        .voucher-heading-wrapper {
            text-align: center;
            margin: -5px 0 15px;
            border-bottom: 1px solid #000;
            padding-bottom: 8px;
        }

        .main-heading {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .sub-heading {
            font-size: 13px;
            font-weight: 600;
            color: #333;
            text-transform: uppercase;
        }

        /* TABLE */
        .table {
            margin-bottom: 15px !important;
        }

        .table th {
            background: #f2f2f2 !important;
            font-size: 13px;
            padding: 8px !important;
        }

        .table td {
            font-size: 13px;
            background: rgba(255, 255, 255, 0.4) !important;
            padding: 8px !important;
        }

        .table-bordered> :not(caption)>*>* {
            border-width: 1px;
            border-color: #000;
        }

        /* AMOUNT SECTION */
        .amount-section {
            border: 2px solid #000;
            padding: 15px 20px;
            border-radius: 5px;
            background: transparent;
        }

        .amount-title {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .amount-words {
            font-size: 15px;
            font-weight: 600;
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
            margin-bottom: 0px;
        }

        .amount-number {
            font-size: 26px;
            font-weight: 800;
            text-align: right;
            letter-spacing: 1px;
            width: fit-content;
        }

        /* SIGNATURES */
        .signature-gap-cash {
            margin-top: 75px !important;
            /* Perfect gap for cash payment */
        }

        .signature-gap-bank {
            margin-top: 30px !important;
            /* Normal gap for bank payment */
        }

        .signature-container {
            position: relative;
            height: 50px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
        }

        .signature-img {
            max-width: 150px;
            max-height: 50px;
            position: absolute;
            bottom: 20px;
            object-fit: contain;
            mix-blend-mode: multiply;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 5px;
            padding-top: 5px;
            font-size: 12px;
            font-weight: 700;
            background: transparent;
            width: 100%;
            text-align: center;
        }

        .copy-divider {
            border: 1px dashed #000;
            width: 900px;
            margin: 20px auto;
        }

        /* =================================================================
           🔥 FIXED PRINT CSS 🔥
           ================================================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 0 !important;
            }

            html,
            body {
                width: 100% !important;
                height: auto !important;
                margin: 0 !important;
                padding: 4mm 6mm !important;
                background: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                display: block !important;
            }

            .no-print {
                display: none !important;
            }

             .iso {
            font-size: 6px;
           
        }

            .text-center.fw-bold {
                font-size: 11px !important;
                margin: 0 !important;
                padding: 1mm 0 1mm 0 !important;
                line-height: 1 !important;
            }

            .voucher-box {
                width: 100% !important;
                height: auto !important;
                /* Removed fixed minimum height */
                margin: 0 auto !important;
                padding: 4mm 2mm !important;
                border: 2px solid #000 !important;
                border-radius: 4px !important;
                page-break-inside: avoid !important;
                display: block !important;
                /* Removed flex stretch */
                box-sizing: border-box !important;
            }

            .copy-divider {
                display: block !important;
                width: 100% !important;
                margin: 3mm 0 !important;
                padding: 0 !important;
                border-top: 1px dashed #000 !important;
                border-bottom: none !important;
            }

            .voucher-box::before {
                width: 300px !important;
                height: 300px !important;
                opacity: 0.15 !important;
            }

            .table td {
                background: transparent !important;
            }

            .header-wrap {
                padding-bottom: 2px !important;
                margin-bottom: 4px !important;
            }

            .voucher-heading-wrapper {
                margin: 0 0 5px !important;
                padding-bottom: 2px !important;
            }

            .main-heading {
                font-size: 17px !important;
                margin-bottom: 0 !important;
                line-height: 1.1 !important;
            }

            .sub-heading {
                font-size: 10px !important;
                line-height: 1 !important;
            }

            .logo-image {
                width: 120px !important;
            }

            .company-title {
                font-size: 18px !important;
                margin-bottom: 0 !important;
                line-height: 1.1 !important;
            }

            .cin-text {
                font-size: 10px !important;
                margin-bottom: 0 !important;
            }

            .small-text {
                font-size: 9px !important;
                line-height: 1.1 !important;
                margin-bottom: 0 !important;
            }

            .table {
                margin-bottom: 8px !important;
            }

            .table th,
            .table td {
                padding: 5px 4px !important;
                font-size: 10px !important;
                border: 1px solid #000 !important;
                line-height: 1.2 !important;
            }

            .amount-section {
                padding: 8px 10px !important;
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

            /* Adjusted Print Margins for Signatures */
            .signature-gap-cash {
                margin-top: 55px !important;
            }

            .signature-gap-bank {
                margin-top: 20px !important;
            }

            .signature-container {
                height: 40px !important;
            }

            .signature-img {
                max-width: 120px !important;
                max-height: 40px !important;
                bottom: 15px !important;
            }

            .signature-line {
                font-size: 10px !important;
                padding-top: 3px !important;
                margin-top: 5px !important;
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
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body>

    <div class="text-end mb-2 no-print mt-3" style="width:900px;margin:auto;">
        <button class="btn btn-dark btn-sm" onclick="window.print()">Print</button>
    </div>

    <div class="text-center fw-bold mt-2" style="font-size:12px;">Office's Copy</div>
    <div class="voucher-box">

        <?php if (isset($row['dv_status']) && $row['dv_status'] === 'cancel'): ?>
            <div class="cancelled-watermark">CANCELLED</div>
        <?php endif; ?>

        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="voucher-heading-wrapper">
            <div class="main-heading">Debit Voucher</div>
            <div class="sub-heading fw-bold">(Payment Authorization Voucher)</div>
        </div>

        <table class="table table-bordered mb-2">
            <tr>
                <th width="20%">Debit Voucher No</th>
                <td width="30%"><?= htmlspecialchars($row['dv_no'] ?? '') ?></td>
                <th width="20%">Date</th>
                <td width="30%"><?= date('d-m-Y', strtotime($row['voucher_date'] ?? date('Y-m-d'))) ?></td>
            </tr>
            <tr>
                <th>Project Name</th>
                <td class="text-uppercase"><?= htmlspecialchars($row['project_name'] ?? '') ?> (DARBHANGA)</td>
                <th>Head of Account</th>
                <td class="text-uppercase"><?= htmlspecialchars($row['head_of_account'] ?? '') ?></td>
            </tr>
            <tr>
                <th>Paid To</th>
                <?php
                $allowed_codes = ['JV/011/26', 'JV/013/26', 'JV/126/26', 'JV/127/26'];
                if (in_array(trim($row['head_of_account_code'] ?? ''), $allowed_codes)):
                ?>
                    <td class="text-uppercase"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                    <th>Passbook Number</th>
                    <td class="text-uppercase"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                <?php else: ?>
                    <td colspan="3" class="text-uppercase"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                <?php endif; ?>
            </tr>
            <tr>
                <th>Remarks</th>
                <td colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
            </tr>
            <?php if (($row['deducted_adv'] ?? 0) > 0): ?>
                <tr>
                    <th>Advance Recovered</th>
                    <td colspan="3" class="text-uppercase text-danger fw-bold"><?= htmlspecialchars($row['deducted_adv'] ?? '') ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <?php if ($is_bank_mode): ?>
            <table class="table table-bordered">
                <tr>
                    <th width="20%">Mode Of Payment</th>
                    <td width="30%" class="text-uppercase"><?= htmlspecialchars($row['payment_mode'] ?? '') ?></td>

                    <th width="20%">
                        <?= !empty($row['cheque_no']) ? 'Cheque No' : 'Transaction No' ?>
                    </th>
                    <td width="30%" class="text-uppercase">
                        <?= htmlspecialchars(!empty($row['cheque_no']) ? $row['cheque_no'] : ($row['transaction_no'] ?? '-')) ?>
                    </td>
                </tr>
                <tr>
                    <th>
                        <?= !empty($row['cheque_no']) ? 'Cheque Date' : 'Transfer Date' ?>
                    </th>
                    <td>
                        <?php
                        if (!empty($row['cheque_no']) && !empty($row['cheque_date'])) {
                            echo date('d-m-Y', strtotime($row['cheque_date']));
                        } elseif (empty($row['cheque_no']) && !empty($row['voucher_date'])) {
                            echo date('d-m-Y', strtotime($row['voucher_date']));
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>

                    <th>Sender’s Bank Name</th>
                    <td class="text-uppercase"><?= htmlspecialchars($row['sender_bank'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th>Receiver's Bank</th>
                    <td class="text-uppercase">
                        <?= htmlspecialchars($row['bank_name'] ?? '') ?>
                        <?= !empty($row['branch_name']) ? ' - ' . htmlspecialchars($row['branch_name']) : '' ?>
                    </td>

                    <th>Receiver's A/c No</th>
                    <td class="text-uppercase"><?= htmlspecialchars($row['bank_account'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th>IFSC Code</th>
                    <td colspan="3" class="text-uppercase"><?= htmlspecialchars($row['ifsc'] ?? '-') ?></td>
                </tr>
            </table>
        <?php endif; ?>

        <div class="amount-section">
            <div class="amount-title">Amount Paid</div>
            <div class="amount-words d-flex align-items-end justify-content-between">
                <div class="amount-number">₹ <?= number_format($final_amount, 2) ?></div>
                (<?= $final_amount_words ?>)
            </div>
        </div>

        <div class="row text-center <?= $sig_margin_class ?>">
            <div class="col-4">
                <div class="signature-container">
                    <?php if (!empty($row['cashier_full_name'])): ?>
                        <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                            <?= htmlspecialchars($row['cashier_full_name']) ?> (<?= htmlspecialchars($row['cashier_code']) ?>)
                        </div>
                    <?php endif; ?>
                    <div class="signature-line">Approved By</div>
                </div>
            </div>
            <div class="col-4">
                <div class="signature-container">
                    <?php if (!empty($row['auth_full_name'])): ?>
                        <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                            <?= htmlspecialchars($row['auth_full_name']) ?> (<?= htmlspecialchars($row['auth_code']) ?>)
                        </div>
                    <?php endif; ?>
                    <?php if ($available == 0 && $auth_sign_img): ?>
                        <img src="<?= $auth_sign_img ?>" class="signature-img" alt="Auth Sign">
                    <?php endif; ?>
                    <div class="signature-line">Authorize Signatory</div>
                </div>
            </div>
            <div class="col-4">
                <div class="signature-container">
                    <div class="signature-line">Receiver's Signature</div>
                </div>
            </div>
        </div>
    </div>

    <hr class="copy-divider">

    <div class="text-center fw-bold mt-2" style="font-size:12px;">Receiver's Copy</div>
    <div class="voucher-box">

        <?php if (isset($row['dv_status']) && $row['dv_status'] === 'cancel'): ?>
            <div class="cancelled-watermark">CANCELLED</div>
        <?php endif; ?>

        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
              
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="voucher-heading-wrapper">
            <div class="main-heading">Debit Voucher</div>
            <div class="sub-heading fw-bold">(Payment Authorization Voucher)</div>
        </div>

        <table class="table table-bordered mb-2">
            <tr>
                <th width="20%">Debit Voucher No</th>
                <td width="30%"><?= htmlspecialchars($row['dv_no'] ?? '') ?></td>
                <th width="20%">Date</th>
                <td width="30%"><?= date('d-m-Y', strtotime($row['voucher_date'] ?? date('Y-m-d'))) ?></td>
            </tr>
            <tr>
                <th>Project Name</th>
                <td class="text-uppercase"><?= htmlspecialchars($row['project_name'] ?? '') ?> (DARBHANGA)</td>
                <th>Head of Account</th>
                <td class="text-uppercase"><?= htmlspecialchars($row['head_of_account'] ?? '') ?></td>
            </tr>
            <tr>
                <th>Paid To</th>
                <?php
                if (in_array(strtoupper(trim($row['head_of_account_code'] ?? '')), $allowed_codes)):
                ?>
                    <td class="text-uppercase"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                    <th>Passbook Number</th>
                    <td class="text-uppercase"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                <?php else: ?>
                    <td colspan="3" class="text-uppercase"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['paid_to'] ?? '')) ?></td>
                <?php endif; ?>
            </tr>
            <tr>
                <th>Remarks</th>
                <td colspan="3" class="text-uppercase"><?= nl2br(htmlspecialchars($row['remarks'] ?? '-')) ?></td>
            </tr>
            <?php if (($row['deducted_adv'] ?? 0) > 0): ?>
                <tr>
                    <th>Advance Recovered</th>
                    <td colspan="3" class="text-uppercase text-danger fw-bold"><?= htmlspecialchars($row['deducted_adv'] ?? '') ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <?php if ($is_bank_mode): ?>
            <table class="table table-bordered">
                <tr>
                    <th width="20%">Mode Of Payment</th>
                    <td width="30%" class="text-uppercase"><?= htmlspecialchars($row['payment_mode'] ?? '') ?></td>

                    <th width="20%">
                        <?= !empty($row['cheque_no']) ? 'Cheque No' : 'Transaction No' ?>
                    </th>
                    <td width="30%" class="text-uppercase">
                        <?= htmlspecialchars(!empty($row['cheque_no']) ? $row['cheque_no'] : ($row['transaction_no'] ?? '-')) ?>
                    </td>
                </tr>
                <tr>
                    <th>
                        <?= !empty($row['cheque_no']) ? 'Cheque Date' : 'Transfer Date' ?>
                    </th>
                    <td>
                        <?php
                        if (!empty($row['cheque_no']) && !empty($row['cheque_date'])) {
                            echo date('d-m-Y', strtotime($row['cheque_date']));
                        } elseif (empty($row['cheque_no']) && !empty($row['voucher_date'])) {
                            echo date('d-m-Y', strtotime($row['voucher_date']));
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>

                    <th>Sender’s Bank Name</th>
                    <td class="text-uppercase"><?= htmlspecialchars($row['sender_bank'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th>Receiver's Bank</th>
                    <td class="text-uppercase">
                        <?= htmlspecialchars($row['bank_name'] ?? '') ?>
                        <?= !empty($row['branch_name']) ? ' - ' . htmlspecialchars($row['branch_name']) : '' ?>
                    </td>

                    <th>Receiver's A/c No</th>
                    <td class="text-uppercase"><?= htmlspecialchars($row['bank_account'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th>IFSC Code</th>
                    <td colspan="3" class="text-uppercase"><?= htmlspecialchars($row['ifsc'] ?? '-') ?></td>
                </tr>
            </table>
        <?php endif; ?>

        <div class="amount-section">
            <div class="amount-title">Amount Paid</div>
            <div class="amount-words d-flex align-items-end justify-content-between">
                <div class="amount-number">₹ <?= number_format($final_amount, 2) ?></div>
                (<?= $final_amount_words ?>)
            </div>
        </div>

        <div class="row text-center <?= $sig_margin_class ?>">
            <div class="col-4">
                <div class="signature-container">
                    <?php if (!empty($row['cashier_full_name'])): ?>
                        <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                            <?= htmlspecialchars($row['cashier_full_name']) ?> (<?= htmlspecialchars($row['cashier_code']) ?>)
                        </div>
                    <?php endif; ?>
                    <div class="signature-line">Approved By</div>
                </div>
            </div>
            <div class="col-4">
                <div class="signature-container">
                    <?php if (!empty($row['auth_full_name'])): ?>
                        <div style="font-size: 11px; font-weight: bold; margin-bottom: 2px;">
                            <?= htmlspecialchars($row['auth_full_name']) ?> (<?= htmlspecialchars($row['auth_code']) ?>)
                        </div>
                    <?php endif; ?>
                    <?php if ($available == 0 && $auth_sign_img): ?>
                        <img src="<?= $auth_sign_img ?>" class="signature-img" alt="Auth Sign">
                    <?php endif; ?>
                    <div class="signature-line">Authorize Signatory</div>
                </div>
            </div>
            <div class="col-4">
                <div class="signature-container">
                    <div class="signature-line">Receiver's Signature</div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>