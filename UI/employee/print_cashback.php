<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Voucher ID");
}

$id = (int)$_GET['id'];

// 🔥 DIRECT QUERY: Fetching from receipt_vouchers using the new layout format
$stmt = $pdo->prepare("
SELECT
 dv.*,
 tl.ledger_name AS head_of_account,

 -- Sirf valid plots aur unka phase name concatenate karega
 GROUP_CONCAT(DISTINCT CONCAT(ph.phase_name, ' - ', p.unit_number) SEPARATOR ' | ') as units_sold,

 COALESCE(
     ar.full_name,
     vd.full_name,
     cd.customer_name,
     tr.m_name,
     lo.land_owner_name,
     dv.customer_id
 ) AS paid_to_name,

 COALESCE(
     ar.member_id,
     vd.vendor_id,
     cd.customer_id,
     tr.mem_sid,
     lo.land_owner_id
 ) AS paid_to_id

FROM receipt_vouchers dv
  
LEFT JOIN tbl_ledger tl ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci
LEFT JOIN adm_regist ar ON dv.customer_id COLLATE utf8mb4_general_ci = ar.member_id COLLATE utf8mb4_general_ci
LEFT JOIN customer_details cd ON dv.customer_id COLLATE utf8mb4_general_ci = cd.customer_id COLLATE utf8mb4_general_ci
LEFT JOIN tbl_regist tr ON dv.customer_id COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci
LEFT JOIN tbl_landowner lo ON dv.customer_id COLLATE utf8mb4_general_ci = lo.land_owner_id COLLATE utf8mb4_general_ci
LEFT JOIN vendor_regist vd ON dv.customer_id COLLATE utf8mb4_general_ci = vd.vendor_id COLLATE utf8mb4_general_ci
LEFT JOIN tbl_plots p ON dv.transaction_id COLLATE utf8mb4_general_ci = p.transaction_id COLLATE utf8mb4_general_ci
LEFT JOIN tbl_phase ph 
    ON p.phase_id = ph.id
WHERE dv.id = ?
GROUP BY dv.id
");

$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die("Voucher Not Found");
}

// Amount to Words Function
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

// 🔥 CASHBACK AMOUNT LOGIC
$cashback_amount = (float)$row['cashback_amount'];
$cashback_words = amountToWords($cashback_amount);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Cashback Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* =================================================================
   🔥 ORIGINAL SCREEN CSS (Screen par sab pehle jaisa rahega) 🔥
   ================================================================= */
        body {
            background: #fff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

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
        }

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

        .voucher-heading {
            text-align: center;
            font-size: 18px;
            font-weight: 800;
            margin: -12px 0 20px;
            letter-spacing: 2px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
            background: transparent;
        }

        .table th {
            background: #f2f2f2 !important;
            font-size: 13px;
        }

        .table td {
            font-size: 13px;
            background: transparent !important;
        }

        .table-bordered> :not(caption)>*>* {
            border-width: 1px;
            border-color: #000;
        }

        .amount-section {
            border: 2px solid #000;
            padding: 20px;
            margin: 20px 0;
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
            color: #198754;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 60px;
            padding-top: 5px;
            font-size: 12px;
            font-weight: 700;
            background: transparent;
        }

        .copy-divider {
            border: 1px dashed #000;
            width: 900px;
            margin: 20px auto;
        }

        /* =================================================================
   🔥 MAGIC PRINT CSS (A4 Page me space ko perfectly spread karega) 🔥
   ================================================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm;
            }

            .iso {
                font-size: 8px;
            }

            body,
            html {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                background: #fff;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
            }

            /* 🔥 BOX KI HEIGHT FIX, AUR CONTENT SPREAD KARNE KE LIYE 'space-between' LAGA DIYA 🔥 */
            .voucher-box {
                width: 100% !important;
                height: 135mm !important;
                /* Perfect half of A4 */
                max-height: 135mm !important;
                margin: 0 auto !important;
                padding: 15px 20px !important;
                /* Padding badhai */
                border: 2px solid #000 !important;
                page-break-inside: avoid !important;
                page-break-after: avoid !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                /* 👈 Ye command content ko pure box me faila dega */
            }

            .copy-divider {
                width: 100% !important;
                margin: 6px 0 !important;
                padding: 0 !important;
                border-top: 1px dashed #000 !important;
                border-bottom: none !important;
            }

            .voucher-box::before {
                width: 320px !important;
                height: 320px !important;
                opacity: 0.12 !important;
            }

            /* 🔥 CONTENT SCALE UP (Sab kuch bada aur khula-khula dikhega) 🔥 */
            .header-wrap {
                padding-bottom: 5px !important;
                margin-bottom: 5px !important;
                border-bottom: 2px solid #000 !important;
            }

            .logo-image {
                width: 140px !important;
            }

            .company-title {
                font-size: 22px !important;
                margin-bottom: 2px !important;
            }

            .cin-text {
                font-size: 11px !important;
                margin-bottom: 2px !important;
            }

            .small-text {
                font-size: 11px !important;
                line-height: 1.3 !important;
            }

            .voucher-heading {
                font-size: 15px !important;
                margin: 0 0 10px !important;
            }

            /* Tables - Row height & font size badhaya */
            .table {
                margin-bottom: 5px !important;
            }

            .table th,
            .table td {
                padding: 6px 8px !important;
                font-size: 12px !important;
                border: 1px solid #000 !important;
            }

            /* Amount Box - Isko bhi bada kiya */
            .amount-section {
                padding: 12px 15px !important;
                margin: 5px 0 !important;
                border: 2px solid #000 !important;
            }

            .amount-title {
                font-size: 12px !important;
                margin-bottom: 2px !important;
            }

            .amount-words {
                font-size: 13px !important;
                border-bottom: 1px dashed #000 !important;
                padding-bottom: 4px !important;
                margin-bottom: 0 !important;
            }

            .amount-number {
                font-size: 20px !important;
                color: #198754 !important;
            }

            /* Signatures hamesha end me chipkegi aur badi dikhegi */
            .signature-line {
                margin-top: auto !important;
                font-size: 11px !important;
                padding-top: 5px !important;
                border-top: 1px solid #000 !important;
            }

            /* Unwanted things hide */
            .no-print,
            .print-new-page {
                display: none !important;
            }

            .text-center.fw-bold {
                display: none !important;
            }

            /* Office copy / Receiver copy text if it takes extra space */
        }
    </style>
</head>

<body>

    <div class="text-end mb-2 no-print mt-3" style="width:900px;margin:auto;">
        <button class="btn btn-dark btn-sm" onclick="window.print()">Print</button>
    </div>

    <div class="text-center fw-bold" style="font-size:12px;">Office's Copy</div>
    <div class="voucher-box">
        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="voucher-heading text-uppercase text-success">
            Cashback Voucher
        </div>

        <table class="table table-bordered">
            <tr>
                <th width="20%">Receipt No.</th>
                <td width="30%"> <?= htmlspecialchars($row['enr_receipt_no'] ?? 'N/A') ?></td>
                <th width="20%">Entry Serial No</th>
                <td width="30%"><?= htmlspecialchars($row['rv_no'] ?? '') ?></td>

            </tr>
            <tr>
                <th width="20%">PB NO.</th>
                <td width="30%"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                <th>Project Name</th>
                <td class="text-uppercase">JANKI VILLA(DARBHANGA)</td>

            </tr>
            <tr>
                <th>Customer Name</th>
                <td class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['customer_id'] ?? '')) ?></td>
                <th width="20%">Date</th>
                <td width="30%"><?= date('d-m-Y', strtotime($row['voucher_date'])) ?></td>

            </tr>
            <tr>
                <th>Plots</th>
                <td class="text-uppercase"><?= htmlspecialchars($row['units_sold'] ?? 'N/A') ?></td>
                <th>Receipt Of</th>
                <td class="text-uppercase fw-bold text-success">CASHBACK APPLIED</td>

            </tr>
        </table>

        <div class="amount-section border-success bg-success bg-opacity-10">
            <div class="amount-title text-success">Final Cashback Adjusted</div>
            <div class="amount-words d-flex align-items-end justify-content-between">
                <div class="amount-number">
                    ₹ <?= number_format($cashback_amount, 2) ?>
                </div>
                (<?= $cashback_words ?>)
            </div>
        </div>

        <div class="row text-center mt-5">
            <div class="col-3">
                <div class="signature-line border-success">Cashier / Accountant</div>
            </div>
            <div class="col-3">
                <div class="signature-line border-success">Approved By</div>
            </div>
            <div class="col-3">
                <div class="signature-line border-success">Managing Director</div>
            </div>
            <div class="col-3">
                <div class="signature-line border-success">Receiver's Signature</div>
            </div>
        </div>
    </div>

    <hr class="copy-divider">

    <div class="print-new-page"></div>
    <div class="text-center fw-bold mt-2" style="font-size:12px;">Receiver's Copy</div>
    <div class="voucher-box">
        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="voucher-heading text-uppercase text-success">
            Cashback Voucher
        </div>

        <table class="table table-bordered">
            <tr>
                <th width="20%">Receipt No.</th>
                <td width="30%"> <?= htmlspecialchars($row['enr_receipt_no'] ?? 'N/A') ?></td>
                <th width="20%">Entry Serial No</th>
                <td width="30%"><?= htmlspecialchars($row['rv_no'] ?? '') ?></td>

            </tr>
            <tr>
                <th width="20%">PB NO.</th>
                <td width="30%"><?= htmlspecialchars($row['passbook_no'] ?? '') ?></td>
                <th>Project Name</th>
                <td class="text-uppercase">JANKI VILLA(DARBHANGA)</td>

            </tr>
            <tr>
                <th>Customer Name</th>
                <td class="text-uppercase fw-bold"><?= htmlspecialchars(!empty($row['paid_to_name']) ? $row['paid_to_name'] . " (" . $row['paid_to_id'] . ")" : ($row['customer_id'] ?? '')) ?></td>
                <th width="20%">Date</th>
                <td width="30%"><?= date('d-m-Y', strtotime($row['voucher_date'])) ?></td>

            </tr>
            <tr>
                <th>Plots</th>
                <td class="text-uppercase"><?= htmlspecialchars($row['units_sold'] ?? 'N/A') ?></td>
                <th>Receipt Of</th>
                <td class="text-uppercase fw-bold text-success">CASHBACK APPLIED</td>

            </tr>
        </table>

        <div class="amount-section border-success bg-success bg-opacity-10">
            <div class="amount-title text-success">Final Cashback Adjusted</div>
            <div class="amount-words d-flex align-items-end justify-content-between">
                <div class="amount-number">
                    ₹ <?= number_format($cashback_amount, 2) ?>
                </div>
                (<?= $cashback_words ?>)
            </div>
        </div>

        <div class="row text-center mt-5">
            <div class="col-3">
                <div class="signature-line border-success">Cashier / Accountant</div>
            </div>
            <div class="col-3">
                <div class="signature-line border-success">Approved By</div>
            </div>
            <div class="col-3">
                <div class="signature-line border-success">Managing Director</div>
            </div>
            <div class="col-3">
                <div class="signature-line border-success">Receiver's Signature</div>
            </div>
        </div>
    </div>


    <script>
        // window.onload = function() { window.print(); }
    </script>
</body>

</html>