<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php"; 

// 1. Get Filters
$member_id   = trim($_GET['member_name'] ?? '');
$ledger_code = trim($_GET['ledger_name'] ?? ''); 
$pb_no       = trim($_GET['passbook_no'] ?? '');
$date_from   = trim($_GET['date_from'] ?? '');
$date_to     = trim($_GET['date_to'] ?? '');

// Payment Mode Filter Catch karna
$payment_mode_filter = trim($_GET['payment_mode'] ?? 'bank_cash');

// Decide which columns to show based on filter
$show_bank = ($payment_mode_filter === 'bank' || $payment_mode_filter === 'bank_cash' || empty($payment_mode_filter));
$show_cash = ($payment_mode_filter === 'cash' || $payment_mode_filter === 'bank_cash' || empty($payment_mode_filter));
$col_span  = ($show_bank && $show_cash) ? 2 : 1;

// 2. Build Dynamic SQL Query with tbl_regist JOIN
// 🔥 FIX: Ab debit_vouchers se Comm aur TDS dono ki alag-alag details fetch ho rahi hain
$sql = "SELECT p.*, 
        dc.payment_mode AS comm_pay_mode,
        dc.amount AS comm_voucher_amount,
        dt.voucher_date AS tds_voucher_date,
        dt.payment_mode AS tds_pay_mode,
        dt.amount AS tds_voucher_amount,
        dt.cashier_signature AS tds_sign,
        r.m_name AS dynamic_member_name 
        FROM tbl_paid_comission p
        LEFT JOIN debit_vouchers dc ON p.comm_dv_no COLLATE utf8mb4_general_ci = dc.dv_no COLLATE utf8mb4_general_ci
        LEFT JOIN debit_vouchers dt ON p.tds_dv_no COLLATE utf8mb4_general_ci = dt.dv_no COLLATE utf8mb4_general_ci
        LEFT JOIN tbl_regist r ON p.member_id COLLATE utf8mb4_general_ci = r.mem_sid COLLATE utf8mb4_general_ci
        WHERE p.tds_on_paid > 0"; 

$params = [];

// DYNAMIC FILTERS 
if (!empty($member_id)) {
    $sql .= " AND p.member_id COLLATE utf8mb4_general_ci = ?";
    $params[] = $member_id;
}
if (!empty($ledger_code)) {
    $sql .= " AND dt.head_of_account COLLATE utf8mb4_general_ci = ?";
    $params[] = $ledger_code;
}
if (!empty($pb_no)) {
    $sql .= " AND p.passbook_no COLLATE utf8mb4_general_ci = ?";
    $params[] = $pb_no;
}
if (!empty($date_from)) {
    $sql .= " AND p.voucher_date >= ?";
    $params[] = $date_from;
}
if (!empty($date_to)) {
    $sql .= " AND p.voucher_date <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY p.voucher_date ASC, p.id ASC";

$stmt_ledger = $pdo->prepare($sql);
$stmt_ledger->execute($params);
$ledger_data = $stmt_ledger->fetchAll(PDO::FETCH_ASSOC);

function isBankPayment($mode) {
    $mode = strtolower(trim($mode ?? ''));
    return in_array($mode, ['bank', 'cheque', 'neft', 'rtgs', 'imps', 'upi', 'bank transfer']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>TDS Register - <?= !empty($member_id) ? 'Member ID: '.$member_id : 'All Members' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 14px; background-color: #fff; color: #000; font-family: Arial, sans-serif; margin: 0; padding: 20px; }

        @media print {
            @page { size: A4 portrait; margin: 5mm; }
            body { padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
            .no-print-break { page-break-inside: avoid !important; }
            
            .header-logo { width: 15%; text-align: left; display: flex; flex-direction: column; height:100px; }
            .logo-image { width: 100%; height: 100px; }
            .iso { font-size: 5px; margin-top: 4px; font-weight: bold; color: #eb1d1d; padding-left: 0px; width: 100%; }
            .small-text { font-size: 10px; line-height: 1.5; }
            .company-title { font-size: 20px; font-weight: 900; margin: 0; text-transform: uppercase; }
        }

        .watermark { position: fixed; inset: 0; top: 15%; display: flex; align-items: center; justify-content: center; opacity: 0.15; pointer-events: none; z-index: 9999; }
        .watermark img { width: 70%; }

        .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 10px; position: relative; z-index: 1; }
        .header-logo { width: 12%; text-align: left; display: flex; flex-direction: column; }
        .logo-image { width: 14rem; }
        .iso { font-size: 8px; margin-top: 4px; font-weight: bold; color: #000; padding-left: 12px; }
        .header-text { width: 75%; text-align: center; }
        .company-title { font-size: 24px; font-weight: 900; margin: 0; text-transform: uppercase; }
        .cin-text { font-size: 13px; font-weight: bold; margin-bottom: 5px; }
        .small-text { font-size: 12px; line-height: 1.5; }

        .register-title-container { text-align: center; margin: 15px 0 25px 0; position: relative; z-index: 1; }
        .register-title { display: inline-block; font-size: 20px; font-weight: 900; text-decoration: underline; text-underline-offset: 4px; letter-spacing: 1px; padding: 5px 20px; border: 2px solid #000; border-radius: 5px; box-shadow: 2px 2px 0px #000; text-transform: uppercase;}

        .ledger-table { width: 100%; border-collapse: collapse; position: relative; z-index: 1; }
        .ledger-table th, .ledger-table td { border: 1px solid #000 !important; padding: 6px 4px !important; text-align: center; vertical-align: middle; }
        .ledger-table th { font-size: 12px; font-weight: bold; background-color: #f8f9fa !important; }
        .ledger-table td { font-size: 12px; height: 28px; }
    </style>
</head>

<body>

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4 py-2 shadow">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-printer me-1" viewBox="0 0 16 16">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z" />
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z" />
            </svg>
            Print TDS Ledger
        </button>
        <button onclick="window.close()" class="btn btn-outline-danger fw-bold px-4 py-2 ms-2 shadow">Close</button>
    </div>

    <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>

    <div class="header-wrap">
        <div class="header-logo d-flex flex-column fw-bold ">
            <img src="../../image/harihomes1-logo.png" class="logo-image">
            <span class="text-danger ms-4 iso" >(An ISO 9001:2015 Certified Company)</span>
        </div>
        <div class="header-text">
            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
            <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
            <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
            <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
            <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
        </div>
    </div>

    <div class="register-title-container">
        <div class="register-title">
            T.D.S REGISTER 
            <?php 
                if($payment_mode_filter == 'bank') echo " (BANK ONLY)";
                elseif($payment_mode_filter == 'cash') echo " (CASH ONLY)";
                else echo " (ALL MODES)";
            ?>
        </div>
    </div>

    <table class="table ledger-table">
       <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">S.No</th>
                <th rowspan="2" style="width: 8%;">Date</th>
                <th rowspan="2" style="width: 15%;">Marketing<br>Person Name</th>
                <th rowspan="2" style="width: 8%;">Month<br>/Year</th>
                
                <th colspan="<?= $col_span ?>">Commission Amount</th>
                
                <th rowspan="2" style="width: 10%;">T.D.S.<br>D.V. No.</th>
                <th rowspan="2" style="width: 8%;">T.D.S.<br>(Generated)</th>
                <th rowspan="2" style="width: 10%;">Total T.D.S.<br>(Generated)</th>
                
                <th colspan="<?= $col_span ?>">Paid T.D.S. Amount</th>
                
                <th rowspan="2" style="width: 10%;">Total Paid<br>T.D.S. Amount</th>
                <th rowspan="2" style="width: 9%;">Cashier/<br>Accountant<br>Sign.</th>
            </tr>
            <tr>
                <?php if($show_bank): ?><th style="width: 8%;">Bank</th><?php endif; ?>
                <?php if($show_cash): ?><th style="width: 8%;">Cash</th><?php endif; ?>
                
                <?php if($show_bank): ?><th style="width: 8%;">Bank</th><?php endif; ?>
                <?php if($show_cash): ?><th style="width: 8%;">Cash</th><?php endif; ?>
            </tr>
        </thead>
    <tbody>
            <?php
            $run_gen_tds = 0; 
            
            // 🔥 NAYA: Cumulative TDS sirf unke liye banega jo Bank/Cheque hain
            $run_paid_tds_cumulative = 0; 
            
            $run_comm_bank = 0;
            $run_comm_cash = 0;
            
            $run_paid_tds_bank = 0;
            $run_paid_tds_cash = 0; // Ye chalega, lekin cumulative ('Total Paid TDS') me add nahi hoga
            
            $processed_tds_dvs = []; 
            $processed_comm_dvs = []; 
            $sn = 1;

            if (count($ledger_data) > 0) {
                foreach ($ledger_data as $row) {
                    
                    $raw_date = !empty($row['tds_voucher_date']) ? $row['tds_voucher_date'] : $row['voucher_date'];
                    $fmt_date = !empty($raw_date) ? date('d-m-Y', strtotime($raw_date)) : '-';
                    $fmt_month = !empty($raw_date) ? date('M-Y', strtotime($raw_date)) : '-';
                    $display_name = !empty($row['dynamic_member_name']) ? htmlspecialchars($row['dynamic_member_name']) : '-';

                    // --- 1. COMMISSION LOGIC (No Cumulative Sum) ---
                    $c_amt_raw = (float)($row['comm_voucher_amount'] ?? 0);
                    $curr_comm_bank = 0;
                    $curr_comm_cash = 0;
                    $current_comm_dv = trim($row['comm_dv_no'] ?? '');

                    $show_comm_amt = false;
                    if ($c_amt_raw > 0 && !empty($current_comm_dv) && !in_array($current_comm_dv, $processed_comm_dvs)) {
                        if (isBankPayment($row['comm_pay_mode'])) {
                            $curr_comm_bank = $c_amt_raw;
                            $run_comm_bank += $c_amt_raw;
                        } else {
                            $curr_comm_cash = $c_amt_raw;
                            $run_comm_cash += $c_amt_raw;
                        }
                        $processed_comm_dvs[] = $current_comm_dv;
                        $show_comm_amt = true;
                    }

                    // --- 2. GENERATED TDS LOGIC (Cumulative) ---
                    $gen_tds = (float)($row['tds_on_paid'] ?? 0);
                    $run_gen_tds += $gen_tds;

                    // --- 3. PAID TDS LOGIC (Bank DV vs Cash Auto-Paid) ---
                    $t_amt_raw = (float)($row['tds_voucher_amount'] ?? 0);
                    $auto_paid_tds = (float)($row['paid_tds'] ?? 0); 
                    
                    $curr_tds_bank = 0;
                    $curr_tds_cash = 0;
                    $current_tds_dv = trim($row['tds_dv_no'] ?? '');

                    $show_paid_tds = false;

                    // CASE A: Agar DV bana hai (Bank/Cheque wala TDS)
                    if ($t_amt_raw > 0 && !empty($current_tds_dv)) {
                        if (!in_array($current_tds_dv, $processed_tds_dvs)) {
                            if (isBankPayment($row['tds_pay_mode'])) {
                                $curr_tds_bank = $t_amt_raw;
                                $run_paid_tds_bank += $t_amt_raw;
                            } else {
                                // Rare case: Agar DV bana hai lekin mode 'cash' hai, fir bhi use exclude nahi kar rahe kyunki DV bana hai
                                $curr_tds_cash = $t_amt_raw;
                                $run_paid_tds_cash += $t_amt_raw;
                            }
                            
                            // 🔥 Yahan Cumulative me jodenge kyunki yeh proper DV wala transaction hai
                            $run_paid_tds_cumulative += $t_amt_raw;
                            
                            $processed_tds_dvs[] = $current_tds_dv; 
                            $show_paid_tds = true;
                        }
                    }
                    // CASE B: Agar DV nahi hai, lekin Cash Paid TDS data me maujud hai
                    elseif ($auto_paid_tds > 0 && empty($current_tds_dv)) {
                        $curr_tds_cash = $auto_paid_tds; 
                        $run_paid_tds_cash += $auto_paid_tds;
                        
                        // 🔥 YAHAN CUMULATIVE ME NAHI JODENGE! (Client ka rule)
                        
                        $show_paid_tds = true;
                    }

                    $cashier_sign = !empty($row['tds_sign']) ? htmlspecialchars(trim($row['tds_sign'])) : '-';
            ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= $fmt_date ?></td>
                        <td class=" fw-bold px-2"><?= $display_name ?></td>
                        <td><?= $fmt_month ?></td>
                        
                        <?php if($show_bank): ?>
                            <td class="text-primary"><?= $show_comm_amt && $curr_comm_bank > 0 ? number_format($curr_comm_bank, 2) : '-' ?></td>
                        <?php endif; ?>
                        
                        <?php if($show_cash): ?>
                            <td class="text-secondary"><?= $show_comm_amt && $curr_comm_cash > 0 ? number_format($curr_comm_cash, 2) : '-' ?></td>
                        <?php endif; ?>
                        
                        <td class="text-danger fw-bold"><?= !empty($current_tds_dv) ? htmlspecialchars($current_tds_dv) : '-' ?></td>
                        
                        <td class="text-danger"><?= $gen_tds > 0 ? number_format($gen_tds, 2) : '-' ?></td>
                        <td class="text-danger fw-bold"><?= $run_gen_tds > 0 ? number_format($run_gen_tds, 2) : '-' ?></td>
                        
                        <?php if($show_bank): ?>
                            <td class="text-primary"><?= ($show_paid_tds && $curr_tds_bank > 0) ? number_format($curr_tds_bank, 2) : '-' ?></td>
                        <?php endif; ?>
                        
                        <?php if($show_cash): ?>
                            <td class="text-secondary"><?= ($show_paid_tds && $curr_tds_cash > 0) ? number_format($curr_tds_cash, 2) : '-' ?></td>
                        <?php endif; ?>
                        
                        <td class="fw-bold text-danger"><?= $run_paid_tds_cumulative > 0 ? number_format($run_paid_tds_cumulative, 2) : '-' ?></td>
                        
                        <td class="fw-bold text-dark" style="font-size: 10px;">
                            <?= $cashier_sign ?>
                        </td>
                    </tr>
            <?php
                } 
            } else {
                $empty_colspan = 8 + ($col_span * 2); 
                echo "<tr><td colspan='{$empty_colspan}' class='text-center text-muted fw-bold py-3'>No TDS records found for this selection.</td></tr>";
            }
            ?>
            
            <?php if (count($ledger_data) > 0): ?>
            <tr class="table-white text-white fw-bold">
                
                <td colspan="4" class=" pe-3 fw-bolder">GRAND TOTAL :</td>
                
                <?php if($show_bank): ?>
                    <td class="text-info"><?= number_format($run_comm_bank, 2) ?></td>
                <?php endif; ?>
                <?php if($show_cash): ?>
                    <td class="text-warning"><?= number_format($run_comm_cash, 2) ?></td>
                <?php endif; ?>
                
                <td></td> 
                
                <td class="text-danger"><?= number_format($run_gen_tds, 2) ?></td>
                <td class="text-danger fs-6"><?= number_format($run_gen_tds, 2) ?></td>
                
                <?php if($show_bank): ?>
                    <td class="text-info"><?= number_format($run_paid_tds_bank, 2) ?></td>
                <?php endif; ?>
                <?php if($show_cash): ?>
                    <td class="text-warning"><?= number_format($run_paid_tds_cash, 2) ?></td>
                <?php endif; ?>
                
                <td class="text-danger fs-6"><?= number_format($run_paid_tds_cumulative, 2) ?></td>
                <td></td> 
                
            </tr>
            <?php endif; ?>

        </tbody>
    </table>

</body>
</html>