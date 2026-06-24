<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php"; 

// 1. Check if Member ID is passed (Compulsory)
$member_id = trim($_GET['member_name'] ?? '');
if (empty($member_id)) {
    die("<div style='text-align:center; font-family:sans-serif; margin-top:50px; color:red;'>
            <h2>❌ Error: Member ID is Required!</h2>
            <p>Please go back to the Ledger form and select a Member.</p>
         </div>");
}

// 2. Fetch Member Details from tbl_regist
$stmt_mem = $pdo->prepare("SELECT m_name, so_do_name, date_of_birth, address, m_num, m_email, designation FROM tbl_regist WHERE mem_sid = ?");
$stmt_mem->execute([$member_id]);
$member = $stmt_mem->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("<div style='text-align:center; font-family:sans-serif; margin-top:50px; color:red;'><h2>❌ Error: Member not found in database!</h2></div>");
}

// Format DOB
$dob = !empty($member['date_of_birth']) ? date('d-m-Y', strtotime($member['date_of_birth'])) : 'N/A';

// 3. Setup Filters (Form Inputs)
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

// 4. Build Dynamic SQL Query with Debit Vouchers JOIN
// 🔥 FIX: Ab debit_vouchers se comm aur tds dono ki Date, Amount, aur Sign alag-alag aayenge
$sql = "SELECT p.*, 
        dc.voucher_date AS comm_voucher_date,
        dc.payment_mode AS comm_pay_mode,
        dc.amount AS comm_voucher_amount,
        dc.cashier_signature AS comm_sign,
        dt.voucher_date AS tds_voucher_date,
        dt.payment_mode AS tds_pay_mode,
        dt.amount AS tds_voucher_amount,
        dt.cashier_signature AS tds_sign
        FROM tbl_paid_comission p
        LEFT JOIN debit_vouchers dc ON p.comm_dv_no COLLATE utf8mb4_general_ci = dc.dv_no COLLATE utf8mb4_general_ci
        LEFT JOIN debit_vouchers dt ON p.tds_dv_no COLLATE utf8mb4_general_ci = dt.dv_no COLLATE utf8mb4_general_ci
        WHERE p.member_id COLLATE utf8mb4_general_ci = ?";
$params = [$member_id];

// Dynamic Appending
if (!empty($ledger_code)) {
    $sql .= " AND dc.head_of_account COLLATE utf8mb4_general_ci = ?";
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

// Query Execute karna
$stmt_ledger = $pdo->prepare($sql);
$stmt_ledger->execute($params);
$ledger_data = $stmt_ledger->fetchAll(PDO::FETCH_ASSOC);

// Helper function
function isBankPayment($mode)
{
    $mode = strtolower(trim($mode ?? ''));
    return in_array($mode, ['bank', 'cheque', 'neft', 'rtgs', 'imps', 'upi', 'bank transfer']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Commission Register - <?= htmlspecialchars($member['m_name'] ?? '') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 14px;
            background-color: #fff;
            color: #000;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .watermark {
            position: fixed;
            inset: 0;
            top: 15%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.15;
            pointer-events: none;
            z-index: 9999;
        }

        .watermark img { width: 70%; }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }

        .header-logo { width: 12%; text-align: left; display: flex; flex-direction: column; }
        .logo-image { width: 14rem; }
        .iso { font-size: 8px; margin-top: 4px; font-weight: bold; color: #000; padding-left: 12px; }
        .header-text { width: 75%; text-align: center; }
        .company-title { font-size: 24px; font-weight: 900; margin: 0; text-transform: uppercase; }
        .cin-text { font-size: 13px; font-weight: bold; margin-bottom: 5px; }
        .small-text { font-size: 12px; line-height: 1.5; }

        .register-title-container {
            text-align: center;
            margin: 15px 0 25px 0;
            position: relative;
            z-index: 1;
        }

        .register-title {
            display: inline-block;
            font-size: 20px;
            font-weight: 900;
            text-decoration: underline;
            text-underline-offset: 4px;
            letter-spacing: 1px;
            padding: 5px 20px;
            border: 2px solid #000;
            border-radius: 5px;
            box-shadow: 2px 2px 0px #000;
        }

        .details-box {
            margin-bottom: 20px;
            font-size: 15px;
            font-weight: bold;
            position: relative;
            z-index: 1;
        }

        .detail-row { display: flex; align-items: end; margin-bottom: 12px; }
        .label-text { white-space: nowrap; margin-right: 5px; }
        .line-fill {
            flex-grow: 1;
            border-bottom: 1px solid #000;
            height: 20px;
            padding-left: 5px;
            color: #000;
            font-family: monospace;
            font-size: 16px;
            text-transform: uppercase;
        }

        .ledger-table { width: 100%; border-collapse: collapse; position: relative; z-index: 1; }
        .ledger-table th, .ledger-table td {
            border: 1px solid #000 !important;
            padding: 6px 4px !important;
            text-align: center;
            vertical-align: middle;
        }
        .ledger-table th { font-size: 12px; font-weight: bold; background-color: #f8f9fa !important; }
        .ledger-table td { font-size: 12px; height: 28px; }

        @media print {
            @page { size: A4 portrait; margin: 5mm; }
            .header-logo { width: 15%; text-align: left; display: flex; flex-direction: column; height: 100px; }
            .logo-image { width: 100%; height: 100px; }
            .iso { font-size: 5px; margin-top: 4px; font-weight: bold; color: #eb1d1d; padding-left: 0px; width: 100%; }
            .small-text { font-size: 10px; line-height: 1.5; }
            .company-title { font-size: 20px; font-weight: 900; margin: 0; text-transform: uppercase; }
            .details-box { margin-bottom: 20px; font-size: 10px; font-weight: bold; position: relative; z-index: 1; width: 100%; }
            body { padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
            .no-print-break { page-break-inside: avoid !important; }
        }
    </style>
</head>

<body>

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4 py-2 shadow">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-printer me-1" viewBox="0 0 16 16">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z" />
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z" />
            </svg>
            Print Ledger
        </button>
        <button onclick="window.close()" class="btn btn-outline-danger fw-bold px-4 py-2 ms-2 shadow">Close</button>
    </div>

    <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>

    <div class="header-wrap">
        <div class="header-logo d-flex flex-column fw-bold ">
            <img src="../../image/harihomes1-logo.png" class="logo-image">
            <span class="text-danger ms-4 iso">(An ISO 9001:2015 Certified Company)</span>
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
            COMMISSION PAYMENT REGISTER 
            <?php 
                if($payment_mode_filter == 'bank') echo " (BANK ONLY)";
                elseif($payment_mode_filter == 'cash') echo " (CASH ONLY)";
            ?>
        </div>
    </div>

    <div class="details-box px-2">
        <div class="detail-row">
            <div class="label-text">Name :</div>
            <div class="line-fill"><?= !empty($member['m_name']) ? htmlspecialchars($member['m_name']) : 'N/A' ?></div>
        </div>

        <div class="row m-0 p-0">
            <div class="col-9 p-0 detail-row pe-3">
                <div class="label-text">S/o, W/o, D/o :</div>
                <div class="line-fill"><?= !empty($member['so_do_name']) ? htmlspecialchars($member['so_do_name']) : 'N/A' ?></div>
            </div>
            <div class="col-3 p-0 detail-row ps-1">
                <div class="label-text">DOB :</div>
                <div class="line-fill text-center"><?= $dob ?></div>
            </div>
        </div>

        <div class="detail-row">
            <div class="label-text">Address :</div>
            <div class="line-fill"><?= !empty($member['address']) ? htmlspecialchars($member['address']) : 'N/A' ?></div>
        </div>

        <div class="row m-0 p-0">
            <div class="col-6 p-0 detail-row pe-3">
                <div class="label-text">Mobile No. :</div>
                <div class="line-fill"><?= !empty($member['m_num']) ? htmlspecialchars($member['m_num']) : 'N/A' ?></div>
            </div>
            <div class="col-6 p-0 detail-row ps-1">
                <div class="label-text">Email Address :</div>
                <div class="line-fill" style="text-transform: lowercase;">
                    <?= !empty($member['m_email']) ? htmlspecialchars($member['m_email']) : 'n/a' ?>
                </div>
            </div>
        </div>

        <div class="row m-0 p-0">
            <div class="col-6 p-0 detail-row pe-3">
                <div class="label-text">Post :</div>
                <div class="line-fill"><?= !empty($member['designation']) ? htmlspecialchars($member['designation']) : 'N/A' ?></div>
            </div>
            <div class="col-6 p-0 detail-row ps-1">
                <div class="label-text">Passbook No :</div>
                <div class="line-fill text-danger fw-bold">
                    <?= !empty($pb_no) ? htmlspecialchars($pb_no) : 'ALL PASSBOOKS' ?>
                </div>
            </div>
        </div>
    </div>

    <table class="table ledger-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">S.No</th>
                <th rowspan="2" style="width: 8%;">Payment Date</th>
                <th rowspan="2" style="width: 10%;">Commission<br>D.V. No.</th>
                
                <th colspan="<?= $col_span ?>">Commission Amount</th>
                
                <th rowspan="2" style="width: 10%;">Total Commission<br>Amount</th>
                
                <th rowspan="2" style="width: 8%;">T.D.S.<br>(Generated)</th>
                <th rowspan="2" style="width: 10%;">Total T.D.S.<br>(Generated)</th>

                
                
               
                <th rowspan="2" style="width: 10%;">Cashier/<br>Accountant<br>Sign.</th>
            </tr>
            <tr>
                <?php if($show_bank): ?><th style="width: 8%;">Bank</th><?php endif; ?>
                <?php if($show_cash): ?><th style="width: 8%;">Cash</th><?php endif; ?>
                
                
            </tr>
        </thead>
        <tbody>
            <?php
            $run_comm = 0;
            $run_comm_bank = 0;
            $run_comm_cash = 0;
            
            $run_gen_tds = 0; // Cumulative Generated TDS

            $run_paid_tds = 0; // Cumulative Paid TDS
            $run_paid_tds_bank = 0;
            $run_paid_tds_cash = 0;
            
            $processed_tds_dvs = []; 
            $sn = 1;

            if (count($ledger_data) > 0) {
                foreach ($ledger_data as $row) {
                    
                    // --- DATE LOGIC ---
                    $comm_date_raw = !empty($row['comm_voucher_date']) ? $row['comm_voucher_date'] : $row['voucher_date'];
                    $display_date = !empty($comm_date_raw) ? date('d-m-Y', strtotime($comm_date_raw)) : 'N/A';

                    // --- 1. COMMISSION LOGIC ---
                    $c_amt = (float)($row['comm_voucher_amount'] ?? 0);
                    $run_comm += $c_amt;
                    
                    $curr_comm_bank = 0;
                    $curr_comm_cash = 0;

                    if ($c_amt > 0) {
                        if (isBankPayment($row['comm_pay_mode'])) {
                            $curr_comm_bank = $c_amt;
                            $run_comm_bank += $c_amt;
                        } else {
                            $curr_comm_cash = $c_amt;
                            $run_comm_cash += $c_amt;
                        }
                    }

                    // --- 2. GENERATED TDS LOGIC ---
                    $gen_tds = (float)($row['tds_on_paid'] ?? 0);
                    $run_gen_tds += $gen_tds;

                    // --- 3. PAID TDS LOGIC (Bank DV vs Cash Auto-Paid) ---
                    $t_amt_raw = (float)($row['tds_voucher_amount'] ?? 0);
                    $auto_paid_tds = (float)($row['paid_tds'] ?? 0); // Cash auto-paid tds from DB
                    
                    $curr_tds_bank = 0;
                    $curr_tds_cash = 0;
                    $current_tds_dv = trim($row['tds_dv_no'] ?? '');

                    $show_paid_tds = false;

                    // CASE A: Agar Bank/Cheque ki wajah se alag se TDS Voucher (DV) bana hai
                    if ($t_amt_raw > 0 && !empty($current_tds_dv)) {
                        if (!in_array($current_tds_dv, $processed_tds_dvs)) {
                            if (isBankPayment($row['tds_pay_mode'])) {
                                $curr_tds_bank = $t_amt_raw;
                                $run_paid_tds_bank += $t_amt_raw;
                            } else {
                                $curr_tds_cash = $t_amt_raw;
                                $run_paid_tds_cash += $t_amt_raw;
                            }
                            $run_paid_tds += $t_amt_raw;
                            $processed_tds_dvs[] = $current_tds_dv; 
                            $show_paid_tds = true;
                        }
                    } 
                    // CASE B: 🔥 Agar Cash Payment tha, aur TDS bina DV ke hi turant "Paid" man liya gaya tha
                    elseif ($auto_paid_tds > 0 && empty($current_tds_dv)) {
                        $curr_tds_cash = $auto_paid_tds; // Ise direct Cash me dalenge
                        $run_paid_tds_cash += $curr_tds_cash;
                        $run_paid_tds += $curr_tds_cash;
                        $show_paid_tds = true;
                    }

                    // --- 4. SIGNATURE LOGIC ---
                    $cashier_sign = !empty($row['comm_sign']) ? trim($row['comm_sign']) : '-';
            ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= $display_date ?></td>
                        <td class="fw-bold"><?= !empty($row['comm_dv_no']) ? htmlspecialchars($row['comm_dv_no']) : '-' ?></td>
                        
                        <?php if($show_bank): ?>
                            <td class="text-primary"><?= $curr_comm_bank > 0 ? number_format($curr_comm_bank, 2) : '-' ?></td>
                        <?php endif; ?>
                        
                        <?php if($show_cash): ?>
                            <td class="text-secondary"><?= $curr_comm_cash > 0 ? number_format($curr_comm_cash, 2) : '-' ?></td>
                        <?php endif; ?>
                        
                        <td class="fw-bold text-success"><?= $run_comm > 0 ? number_format($run_comm, 2) : '-' ?></td>
                        
                        <td class="text-danger fw-bold"><?= $gen_tds > 0 ? number_format($gen_tds, 2) : '-' ?></td>
                        <td class="text-danger fw-bold"><?= $run_gen_tds > 0 ? number_format($run_gen_tds, 2) : '-' ?></td>

                       
                        
                        <td class="fw-bold text-dark" style="font-size: 10px;">
                            <?= htmlspecialchars($cashier_sign) ?>
                        </td>
                    </tr>
            <?php
                } 
            } else {
                $empty_colspan = 7 + ($col_span * 2);
                echo "<tr><td colspan='{$empty_colspan}' class='text-center text-muted fw-bold py-3'>No commission records found for this selection.</td></tr>";
            }
            ?>
            
            <?php if (count($ledger_data) > 0): ?>
            <tr class="table-white text-white fw-bold">
                <td colspan="3" class="text-end">GRAND TOTAL :</td>
                
                <?php if($show_bank): ?>
                    <td class="text-info"><?= number_format($run_comm_bank, 2) ?></td>
                <?php endif; ?>
                
                <?php if($show_cash): ?>
                    <td class="text-warning"><?= number_format($run_comm_cash, 2) ?></td>
                <?php endif; ?>
                
                <td class="text-success fs-6"><?= number_format($run_comm, 2) ?></td>
                
                <td class="text-danger"><?= number_format($run_gen_tds, 2) ?></td>
                <td class="text-danger fs-6"><?= number_format($run_gen_tds, 2) ?></td>
                
                
                <td></td>
            </tr>
            <?php endif; ?>

        </tbody>
    </table>
    

</body>
</html>