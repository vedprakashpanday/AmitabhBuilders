<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_GET['person_id']) || empty($_GET['person_id'])) {
    die("Invalid Request. No Person ID Provided.");
}

$person_id = trim($_GET['person_id']);
$specific_loan_id = isset($_GET['loan_id']) ? trim($_GET['loan_id']) : '';
$print_type = isset($_GET['type']) ? trim($_GET['type']) : 'both'; // both, loan, or interest

// 1. Fetch Master Details
$stmtMaster = $pdo->prepare("SELECT * FROM tbl_loan WHERE person_id = ? ORDER BY id ASC LIMIT 1");
$stmtMaster->execute([$person_id]);
$masterInfo = $stmtMaster->fetch(PDO::FETCH_ASSOC);

if (!$masterInfo) {
    die("<h3 style='text-align:center; margin-top:50px; color:red;'>User Not Found! Is ID ka koi loan record nahi hai.</h3>");
}

// 2. Fetch Loans
if ($specific_loan_id !== '') {
    $stmtLoans = $pdo->prepare("SELECT interest_date, net_principal_amount, cut_from, payment_mode, loan_id, interest_rate FROM tbl_loan WHERE person_id = ? AND loan_id = ?");
    $stmtLoans->execute([$person_id, $specific_loan_id]);
} else {
    $stmtLoans = $pdo->prepare("SELECT interest_date, net_principal_amount, cut_from, payment_mode, loan_id, interest_rate FROM tbl_loan WHERE person_id = ?");
    $stmtLoans->execute([$person_id]);
}
$loans = $stmtLoans->fetchAll(PDO::FETCH_ASSOC);

if (!$loans) {
    die("<h3 style='text-align:center; margin-top:50px; color:red;'>Loan record not found.</h3>");
}

$initial_principal = 0;
$rate_data = [];
$ledgerEntries = [];

foreach ($loans as $l) {
    $initial_principal += (float)$l['net_principal_amount'];
    $rate_data[] = ['id' => $l['loan_id'], 'rate' => $l['interest_rate']];

    $mode_val = !empty($l['payment_mode']) ? $l['payment_mode'] : ($l['cut_from'] ?? '');
    $is_cash = (strtolower(trim($mode_val)) === 'cash');

    $ledgerEntries[] = [
        'timestamp' => strtotime($l['interest_date']),
        'tx_date' => $l['interest_date'],
        'loan_cash' => $is_cash ? (float)$l['net_principal_amount'] : 0,
        'loan_bank' => !$is_cash ? (float)$l['net_principal_amount'] : 0,
        'prin_paid_cash' => 0,
        'prin_paid_bank' => 0,
        'int_paid_cash' => 0,
        'int_paid_bank' => 0,
        'remarks' => 'Loan Sanctioned (' . $l['loan_id'] . ')'
    ];
}

if (count($rate_data) > 1) {
    $parts = [];
    foreach ($rate_data as $rd) {
        $parts[] = $rd['id'] . " -> " . $rd['rate'] . "%";
    }
    $interest_rate_display = implode(" | ", $parts);
} else {
    $interest_rate_display = $rate_data[0]['rate'] . "%";
}

// 3. Fetch Payments
if ($specific_loan_id !== '') {
    $stmtPays = $pdo->prepare("SELECT p.payment_date, p.principal_paid, p.interest_paid, p.dv_no, dv.payment_mode, dv.remarks FROM tbl_loan_payments p JOIN debit_vouchers dv ON p.dv_no = dv.dv_no WHERE p.loan_id = ? AND dv.dv_status != 'cancel' ORDER BY p.payment_date ASC");
    $stmtPays->execute([$specific_loan_id]);
} else {
    $stmtPays = $pdo->prepare("SELECT p.payment_date, p.principal_paid, p.interest_paid, p.dv_no, dv.payment_mode, dv.remarks FROM tbl_loan_payments p JOIN debit_vouchers dv ON p.dv_no = dv.dv_no WHERE p.loan_id IN (SELECT loan_id FROM tbl_loan WHERE person_id = ?) AND dv.dv_status != 'cancel' ORDER BY p.payment_date ASC");
    $stmtPays->execute([$person_id]);
}
$pays = $stmtPays->fetchAll(PDO::FETCH_ASSOC);

foreach ($pays as $p) {
    $is_cash = (strtolower(trim($p['payment_mode'] ?? '')) === 'cash');
    $ledgerEntries[] = [
        'timestamp' => strtotime($p['payment_date']),
        'tx_date' => $p['payment_date'],
        'loan_cash' => 0,
        'loan_bank' => 0,
        'prin_paid_cash' => $is_cash ? (float)$p['principal_paid'] : 0,
        'prin_paid_bank' => !$is_cash ? (float)$p['principal_paid'] : 0,
        'int_paid_cash' => $is_cash ? (float)$p['interest_paid'] : 0,
        'int_paid_bank' => !$is_cash ? (float)$p['interest_paid'] : 0,
        'remarks' => "DV: " . $p['dv_no'] . ($p['remarks'] !== '-' && !empty($p['remarks']) ? " - " . $p['remarks'] : "")
    ];
}

usort($ledgerEntries, function ($a, $b) {
    return $a['timestamp'] - $b['timestamp'];
});

// Dynamic Title Logic
$title_prefix = "LOAN / INTEREST";
if ($print_type === 'loan') $title_prefix = "LOAN";
if ($print_type === 'interest') $title_prefix = "INTEREST";
$title_text = $title_prefix . " REGISTER " . ($specific_loan_id ? "(" . htmlspecialchars($specific_loan_id) . ")" : "");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= $title_text ?> | <?= htmlspecialchars($masterInfo['person_name']) ?></title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        #printArea {
            position: relative;
            background: #fff;
            width: 100%;
            max-width: 1050px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            min-height: 275mm;
        }

        .watermark {
            position: absolute;
            top: 55%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.12;
            z-index: -1;
            pointer-events: none;
        }

        .watermark img {
            width: 450px;
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header-logo {
            width: 15%;
            text-align: left;
        }

        .header-text {
            width: 82%;
            text-align: center;
        }

        .company-title {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }

        .cin-text {
            font-size: 14px;
            font-weight: bold;
        }

        .small-text {
            font-size: 12px;
            line-height: 1.4;
        }

        .logo-image {
            width: 110px;
        }

        .iso {
            font-size: 8px;
            color: #d9534f;
            font-weight: bold;
            display: block;
            margin-top: 3px;
        }

        .register-title-container {
            text-align: center;
            margin: 10px 0;
            position: relative;
        }

        .register-title {
            display: inline-block;
            font-size: 18px;
            font-weight: bold;
            border: 2px solid #000;
            padding: 4px 25px;
            background: #fff;
            z-index: 2;
            position: relative;
        }

        .title-line {
            position: absolute;
            top: 50%;
            left: 0;
            width: 100%;
            border-top: 1.5px solid #000;
            z-index: 1;
        }

        /* CLEANED UP MASTER DETAILS */
        .master-details {
            font-size: 13px;
            font-weight: bold;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .master-value {
            font-weight: normal;
            color: #333;
            padding-left: 5px;
        }

        .box-val {
            border: 1px solid #000;
            padding: 2px 10px;
            letter-spacing: 1px;
            display: inline-block;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            text-align: center;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px 3px;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .main-th {
            font-size: 11px;
        }

        .sub-th {
            font-size: 9px;
        }

        .text-end {
            text-align: right;
            padding-right: 5px;
        }

        .text-start {
            text-align: left;
            padding-left: 5px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body>

    <div class="no-print" style="text-align: center; padding: 10px; background: #eee; margin-bottom:10px;">
        <button onclick="window.print()" style="padding: 8px 20px; background: #0d6efd; color: #fff; border: none; cursor: pointer; font-weight: bold; border-radius: 4px;">Print Ledger</button>
    </div>

    <div id="printArea">
        <div class="watermark"><img src="../../image/harihomes1-logo.png"></div>

        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="iso" style="margin-left: 1.5rem;">(An ISO 9001:2015 Certified Company)</span>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div style="flex-grow: 1;">
            <div class="register-title-container">
                <div class="title-line"></div>
                <div class="register-title"><?= $title_text ?></div>
            </div>

            <div class="master-details">
                <div class="detail-row">
                    <div>Name of Person :- <span class="master-value fw-bold text-uppercase"><?= htmlspecialchars($masterInfo['person_name']) ?></span></div>
                    <div>S/o, D/o, W/o :- <span class="master-value text-uppercase"><?= htmlspecialchars($masterInfo['so_do_wo']) ?></span></div>
                    <div>Mob. No. :- <span class="master-value"><?= htmlspecialchars($masterInfo['person_num']) ?></span></div>
                </div>
                <div class="detail-row">
                    <div>Address :- <span class="master-value text-uppercase"><?= htmlspecialchars($masterInfo['address']) ?></span></div>
                    <div>D.O.B. :- <span class="master-value"><?= !empty($masterInfo['dob']) ? date('d-m-Y', strtotime($masterInfo['dob'])) : '' ?></span></div>
                </div>
                <div class="detail-row" style="margin-top: 12px; align-items: center;">
                    <div>Aadhar Card :- <span class="master-value box-val"><?= htmlspecialchars($masterInfo['aadhar_number']) ?></span></div>
                    <div>Pan No.:- <span class="master-value box-val"><?= htmlspecialchars($masterInfo['pan_number']) ?></span></div>
                    <div>Total Sanctioned Amt. :- <span class="master-value fw-bold text-success" style="font-size: 14px;">₹<?= number_format($initial_principal, 2) ?></span></div>
                    <div>Rate of Interest :- <span class="master-value fw-bold text-danger" style="font-size: 12px;"><?= $interest_rate_display ?></span></div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 40px;">S. No.</th>
                        <th rowspan="2" style="width: 75px;">DATE</th>

                        <?php if ($print_type === 'both' || $print_type === 'loan'): ?>
                            <th colspan="2" class="main-th">PRINCIPAL LOAN AMT.</th>
                            <th colspan="2" class="main-th">PRINCIPAL AMT. PAID</th>
                            <th rowspan="2" class="main-th">PRINCIPAL<br>DUES</th>
                        <?php endif; ?>

                        <?php if ($print_type === 'both' || $print_type === 'interest'): ?>
                            <th rowspan="2" class="main-th">INT. DUE<br>MONTH</th>
                            <th rowspan="2" class="main-th">INT. AMT.<br>DUE</th>
                            <th colspan="2" class="main-th">INT. AMT. PAID</th>
                            <th rowspan="2" class="main-th">GROSS<br>INT. DUES</th>
                        <?php endif; ?>

                        <th rowspan="2">REMARKS</th>
                    </tr>
                    <tr>
                        <?php if ($print_type === 'both' || $print_type === 'loan'): ?>
                            <th class="sub-th">CASH</th>
                            <th class="sub-th">BANK</th>
                            <th class="sub-th">CASH</th>
                            <th class="sub-th">BANK</th>
                        <?php endif; ?>

                        <?php if ($print_type === 'both' || $print_type === 'interest'): ?>
                            <th class="sub-th">CASH</th>
                            <th class="sub-th">BANK</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    $running_bal = 0;
                    foreach ($ledgerEntries as $row):
                        $running_bal += ($row['loan_cash'] + $row['loan_bank']) - ($row['prin_paid_cash'] + $row['prin_paid_bank']);
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= date('d-m-Y', strtotime($row['tx_date'])) ?></td>

                            <?php if ($print_type === 'both' || $print_type === 'loan'): ?>
                                <td class="text-end"><?= $row['loan_cash'] > 0 ? number_format($row['loan_cash'], 2) : '' ?></td>
                                <td class="text-end"><?= $row['loan_bank'] > 0 ? number_format($row['loan_bank'], 2) : '' ?></td>
                                <td class="text-end"><?= $row['prin_paid_cash'] > 0 ? number_format($row['prin_paid_cash'], 2) : '' ?></td>
                                <td class="text-end"><?= $row['prin_paid_bank'] > 0 ? number_format($row['prin_paid_bank'], 2) : '' ?></td>
                                <td class="text-end fw-bold"><?= number_format($running_bal, 2) ?></td>
                            <?php endif; ?>

                            <?php if ($print_type === 'both' || $print_type === 'interest'): ?>
                                <td></td>
                                <td></td>
                                <td class="text-end"><?= $row['int_paid_cash'] > 0 ? number_format($row['int_paid_cash'], 2) : '' ?></td>
                                <td class="text-end"><?= $row['int_paid_bank'] > 0 ? number_format($row['int_paid_bank'], 2) : '' ?></td>
                                <td></td>
                            <?php endif; ?>

                            <td class="text-start" style="font-size: 10px;"><?= htmlspecialchars($row['remarks']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php for ($j = 0; $j < (10 - count($ledgerEntries)); $j++): ?>
                        <tr>
                            <td>&nbsp;</td>
                            <td></td>
                            <?php if ($print_type === 'both' || $print_type === 'loan'): ?>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            <?php endif; ?>
                            <?php if ($print_type === 'both' || $print_type === 'interest'): ?>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            <?php endif; ?>
                            <td></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>