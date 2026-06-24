<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

$member_id = trim($_GET['member_id'] ?? '');

if (empty($member_id)) {
    die("<h3 style='color:red; text-align:center; margin-top:50px;'>Error: Member ID is required!</h3>");
}

// 1. Fetch Member Details
$stmt = $pdo->prepare("SELECT m_name, designation FROM tbl_regist WHERE mem_sid = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("<h3 style='color:red; text-align:center; margin-top:50px;'>Error: Member not found!</h3>");
}

$member_name = strtoupper($member['m_name']);
$current_designation = strtoupper($member['designation']);

/// ==========================================
// 🔥 DATE RANGE LOGIC (Clean & Smart)
// ==========================================
$daterange = trim($_GET['daterange'] ?? '');
if (!empty($daterange) && strpos($daterange, ' to ') !== false) {
    $dates = explode(' to ', $daterange);
    $start_date = date('Y-m-d', strtotime(trim($dates[0])));
    $end_date = date('Y-m-d', strtotime(trim($dates[1])));

    $start_my = date('F Y', strtotime($start_date));
    $end_my = date('F Y', strtotime($end_date));

    if ($start_my === $end_my) {
        $title_text = "FOR THE MONTH OF " . strtoupper($start_my);
    } else {
        $title_text = "FROM " . strtoupper(date('d-M-Y', strtotime($start_date))) . " TO " . strtoupper(date('d-M-Y', strtotime($end_date)));
    }
} else {
    // 🔥 NAYA LOGIC: Agar date select nahi hai to "Beginning se Current Date" tak sab dikhao!
    $start_date = '2000-01-01'; // Ek bahut purani date taaki pehla commission bhi cover ho jaye
    $end_date = date('Y-m-d');  // Aaj ki date
    $title_text = "ALL TIME COMMISSION REPORT (TILL " . strtoupper(date('d-M-Y')) . ")";
}

// Master Hierarchy List
$hierarchy_master = ['S.E.', 'S.S.E.', 'A.M.O.', 'M.O.', 'A.M.M.', 'M.M.', 'C.M.M.', 'A.G.M.', 'D.G.M.', 'G.M.', 'M.D.', 'F.M.'];

// ========================================================
// 2. SMART JSON PARSING
// ========================================================
$search_pattern = '%' . str_replace('/', '%', $member_id) . '%';
$stmt_comm = $pdo->prepare("SELECT json_data FROM tbl_comission_amount WHERE json_data LIKE ?");
$stmt_comm->execute([$search_pattern]);
$comm_records = $stmt_comm->fetchAll(PDO::FETCH_ASSOC);

$report_data = [];

foreach ($comm_records as $cr) {
    $json = json_decode($cr['json_data'], true);

    $items = [];
    if (is_array($json)) {
        if (isset($json['member_id'])) {
            $items[] = $json;
        } else {
            $items = $json;
        }
    }

    foreach ($items as $j) {
        if (isset($j['member_id']) && $j['member_id'] === $member_id) {

            $pb_no = trim($j['pb_no'] ?? $j['passbook_no'] ?? '');

            if (!empty($pb_no)) {
                $comm_percentage = (float)($j['commission'] ?? $j['amount'] ?? 0);
                $raw_desig = $j['designation'] ?? $current_designation;

                if (preg_match('/\((.*?)\)/', $raw_desig, $matches)) {
                    $my_desig = strtoupper(trim($matches[1]));
                } else {
                    $my_desig = strtoupper(trim($raw_desig));
                }

                if (!isset($report_data[$pb_no])) {
                    $report_data[$pb_no] = [
                        'pb_no'       => $pb_no,
                        'roles'       => [],
                        'plot_no'     => '-',
                        'sqft'        => 0,
                        'total_unit_cost' => 0,
                        'total_amt'   => 0,
                        'deposit_amt' => 0,
                        'cadre'       => '',
                        'paid_text'   => '0.00',
                        'paid_comm'   => 0,
                        'actual_paid_with_tds_col' => 0,
                        'paid_tds'    => 0,
                        'tds_generated' => 0,
                        'calculated_total_comm' => 0,
                        'cust_mon_deposit' => 0, // 🔥 NAYA KHALI VARIABLE ADD KIYA
                        'role_amounts' => [],
                        'is_cancelled' => false
                    ];
                }

                $report_data[$pb_no]['roles'][] = [
                    'designation' => $my_desig,
                    'percentage'  => $comm_percentage
                ];
            }
        }
    }
}

if (empty($report_data)) {
    die("<h3 style='text-align:center; margin-top:50px;'>No commission data found for {$member_name}.</h3>");
}

// ========================================================
// 3. JOIN DB & CALCULATE ACTUAL COMMISSION & CADRE
// ========================================================
$global_processed_pids = []; // 🔥 GLOBAL TRACKER: Taaki ek hi payment 2 baar na jud jaye!

$current_row_index = 0; // 🔥 NEW: Track current row
$total_rows = count($report_data); // 🔥 NEW: Total rows in table

foreach ($report_data as $pb => &$data) {
    $current_row_index++;
    $is_last_row = ($current_row_index === $total_rows); // Pata chalega ki aakhiri row hai ya nahi

    // 1. Pehle Receipt Vouchers check karo DATE RANGE me
    // 🔥 NAYA FIX: Yahan pure actual_paid ko nikalne ke liye ek naya column "pure_actual_paid" select kiya
    $stmt_rv = $pdo->prepare("
        SELECT (SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(actual_paid AS DECIMAL(12,2)) ELSE 0 END) 
                + SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(cashback_amount AS DECIMAL(12,2)) ELSE 0 END) 
                - SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(total_penalty AS DECIMAL(12,2)) ELSE 0 END)) as deposit,
               SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(actual_paid AS DECIMAL(12,2)) ELSE 0 END) as pure_actual_paid,
               COUNT(id) as rv_count
        FROM receipt_vouchers 
        WHERE TRIM(passbook_no) = ? AND DATE(voucher_date) BETWEEN ? AND ?
    ");
    $stmt_rv->execute([trim($pb), $start_date, $end_date]);
    $rv = $stmt_rv->fetch(PDO::FETCH_ASSOC);

    // 2. Phir Debit Vouchers (MON DIP) check karo
    $stmt_paid = $pdo->prepare("
        SELECT p.id as pid, p.comm_dv_no, p.paid_tds, p.paid_with_tds, p.tds_on_paid, p.paid_comission, p.passbook_no,
               (SELECT SUM(COALESCE(amount, 0) + COALESCE(deducted_adv, 0)) 
                FROM debit_vouchers dc 
                WHERE TRIM(dc.dv_no) COLLATE utf8mb4_general_ci = TRIM(p.comm_dv_no) COLLATE utf8mb4_general_ci) as comm_amount 
        FROM tbl_paid_comission p
        WHERE TRIM(p.member_id) COLLATE utf8mb4_general_ci = ? 
        AND FIND_IN_SET(?, REPLACE(p.passbook_no, ' ', '')) > 0
        AND p.voucher_date BETWEEN ? AND ?
    ");

    // Yahan $start_date aur $end_date pass kiya
    $stmt_paid->execute([trim($member_id), trim($pb), $start_date, $end_date]);
    $paid_records = $stmt_paid->fetchAll(PDO::FETCH_ASSOC);

    // 3. Pehle Transaction check karo taaki uski history nikali ja sake
    $stmt_txn = $pdo->prepare("SELECT MAX(transaction_id) FROM receipt_vouchers WHERE TRIM(passbook_no) = ?");
    $stmt_txn->execute([trim($pb)]);
    $txn_id = $stmt_txn->fetchColumn();

    $is_cancelled = false;
    $total_amt = 0; // By default 0

    if ($txn_id) {
        $stmt_s_stat = $pdo->prepare("SELECT status, net_amount, actual_sqft FROM tbl_sales WHERE transaction_id = ?");
        $stmt_s_stat->execute([$txn_id]);
        $sales = $stmt_s_stat->fetch(PDO::FETCH_ASSOC);

        if ($sales) {
            $sales_status = strtolower(trim($sales['status'] ?? ''));
            if ($sales_status === 'cancel' || $sales_status === 'cancelled') {
                $is_cancelled = true;
            }
            $data['total_unit_cost'] = (float)$sales['net_amount'];
            $data['sqft'] = (float)$sales['actual_sqft'];
        }

        $data['is_cancelled'] = $is_cancelled;

        // MAIN LOGIC: CANCELLATION VS NORMAL
        if ($is_cancelled) {
            $stmt_refund = $pdo->prepare("SELECT left_amount FROM tbl_refund WHERE transaction_id = ? AND DATE(created_at) BETWEEN ? AND ?");
            $stmt_refund->execute([$txn_id, $start_date, $end_date]);
            $refund_data = $stmt_refund->fetch(PDO::FETCH_ASSOC);
            $total_amt = (float)($refund_data['left_amount'] ?? 0);
        } else {
            $total_amt = (float)($rv['deposit'] ?? 0);
        }
    } else {
        // Agar txn_id nahi mila to jo bhi deposit ho wo le lo
        $total_amt = (float)($rv['deposit'] ?? 0);
    }

    if ($rv['rv_count'] == 0 && count($paid_records) == 0 && $total_amt == 0) {
        unset($report_data[$pb]);
        continue;
    }

    $data['total_amt'] = $total_amt;
    $deposit_amt = $total_amt - 15000;
    $data['deposit_amt'] = $deposit_amt > 0 ? $deposit_amt : 0;

    // 🔥 NAYA: CUST. MON. DEPOSIT ko assign karo
    $data['cust_mon_deposit'] = (float)($rv['pure_actual_paid'] ?? 0);

    $stmt_plots = $pdo->prepare("SELECT GROUP_CONCAT(unit_number SEPARATOR ', ') as units FROM tbl_plots WHERE transaction_id = ?");
    $stmt_plots->execute([$txn_id]);
    $plots = $stmt_plots->fetch(PDO::FETCH_ASSOC);
    if ($plots && !empty($plots['units'])) {
        $data['plot_no'] = $plots['units'];
    }

    $ranks = [];
    foreach ($data['roles'] as $role) {
        $safe_role = preg_replace('/[^A-Z0-9]/', '', strtoupper($role['designation']));
        foreach ($hierarchy_master as $idx => $h) {
            if (preg_replace('/[^A-Z0-9]/', '', strtoupper($h)) === $safe_role) {
                $ranks[] = $idx;
                break;
            }
        }
    }
    if (!empty($ranks)) {
        $min_rank = min($ranks);
        $max_rank = max($ranks);
        $data['cadre'] = ($min_rank == $max_rank) ? $hierarchy_master[$min_rank] : $hierarchy_master[$min_rank] . ' - ' . $hierarchy_master[$max_rank];
    } else {
        $data['cadre'] = $current_designation;
    }

    // Commission Calculation
    $row_total_commission = 0;
    foreach ($data['roles'] as $role) {
        $amt_in_rupees = ($data['deposit_amt'] * $role['percentage']) / 100;
        $safe_d = preg_replace('/[^A-Z0-9]/', '', $role['designation']);

        if (!isset($data['role_amounts'][$safe_d])) {
            $data['role_amounts'][$safe_d] = 0;
        }
        $data['role_amounts'][$safe_d] += $amt_in_rupees;
        $row_total_commission += $amt_in_rupees;
    }
    $data['calculated_total_comm'] = $row_total_commission;

    // MON DIP calculation (With Smart Distribution)
    $dv_breakdown = [];
    $total_actual_paid_with_tds = 0;
    $total_tds = 0;
    $total_tds_generated_db = 0;
    $total_paid_mon_dip = 0;

    $has_taken_consolidated = false;

    foreach ($paid_records as $pr) {

        if (in_array($pr['pid'], $global_processed_pids)) {
            continue;
        }

        $is_consolidated = (strpos($pr['passbook_no'] ?? '', ',') !== false);

        if ($is_consolidated) {
            if ($has_taken_consolidated && !$is_last_row) {
                continue;
            }
            $has_taken_consolidated = true;
        }

        $global_processed_pids[] = $pr['pid'];

        $c_amt = (!empty($pr['comm_amount']) && $pr['comm_amount'] > 0) ? (float)$pr['comm_amount'] : (float)$pr['paid_comission'];

        if ($c_amt > 0) {
            $dv_breakdown[] = "<b>" . number_format($c_amt, 2) . "</b>";
            $total_paid_mon_dip += $c_amt;
        }

        $total_actual_paid_with_tds += (float)$pr['paid_with_tds'];
        $total_tds += (float)$pr['paid_tds'];
        $total_tds_generated_db += (float)$pr['tds_on_paid'];
    }

    $data['paid_comm'] = $total_paid_mon_dip;
    $data['actual_paid_with_tds_col'] = $total_actual_paid_with_tds;
    $data['paid_tds'] = $total_tds;
    $data['tds_generated'] = $total_tds_generated_db;

    $data['paid_text'] = count($dv_breakdown) > 0 ? implode('<br>', $dv_breakdown) : '0.00';
}
unset($data);


// ========================================================
// 4. PREPARE EXCEL COLUMNS (DYNAMIC HIERARCHY SLICING)
// ========================================================
$max_used_index = 0;

foreach ($report_data as $row) {
    foreach ($row['roles'] as $role) {
        $safe_role = preg_replace('/[^A-Z0-9]/', '', strtoupper($role['designation']));
        foreach ($hierarchy_master as $idx => $h) {
            $safe_h = preg_replace('/[^A-Z0-9]/', '', strtoupper($h));
            if ($safe_h === $safe_role) {
                if ($idx > $max_used_index) {
                    $max_used_index = $idx;
                }
                break;
            }
        }
    }
}

$hierarchy = array_slice($hierarchy_master, 0, $max_used_index + 1);

foreach ($report_data as $row) {
    foreach ($row['roles'] as $role) {
        $safe_desig = preg_replace('/[^A-Z0-9]/', '', strtoupper($role['designation']));
        $is_existing = false;
        foreach ($hierarchy as $h) {
            if (preg_replace('/[^A-Z0-9]/', '', strtoupper($h)) === $safe_desig) {
                $is_existing = true;
                break;
            }
        }
        if (!$is_existing && !empty($role['designation'])) {
            $hierarchy[] = $role['designation'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Commission Sheet - <?= $member_name ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 11px;
            background: #fff;
            color: #000;
            padding: 15px;
        }

        .report-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .report-header h2 {
            margin: 0;
            font-weight: 900;
            font-size: 24px;
            color: #000;
            text-transform: uppercase;
        }

        .report-header h4 {
            margin: 5px 0;
            font-weight: bold;
            font-size: 18px;
            color: #000;
            text-transform: uppercase;
        }

        .report-header h6 {
            margin: 0;
            font-weight: bold;
            font-size: 14px;
            text-decoration: underline;
        }

        table.dataTable {
            border-collapse: collapse !important;
            width: 100% !important;
            margin-bottom: 10px;
        }

        table.dataTable th,
        table.dataTable td {
            border: 1px solid #000 !important;
            padding: 4px 6px !important;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }

        table.dataTable th {
            background-color: #f2f2f2 !important;
            color: #000 !important;
            font-weight: bold;
            font-size: 10px;
        }

        .designation-col {
            font-weight: bold;
            color: #0d6efd;
        }

        .amt-col {
            font-family: monospace;
            font-size: 12px;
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

        .watermark img {
            width: 70%;
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }

        .header-logo {
            width: 12%;
            text-align: left;
            display: flex;
            flex-direction: column;
        }

        .logo-image {
            width: 14rem;
        }

        .iso {
            font-size: 8px;
            margin-top: 4px;
            font-weight: bold;
            color: #000;
            padding-left: 12px;
        }

        .header-text {
            width: 75%;
            text-align: center;
        }

        .company-title {
            font-size: 24px;
            font-weight: 900;
            margin: 0;
            text-transform: uppercase;
        }

        .cin-text {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .small-text {
            font-size: 12px;
            line-height: 1.5;
        }

        .summary-box {
            border: 1px solid #ccc;
            background: #fafafa;
            font-size: 13px;
            margin-top: 20px;
            padding: 15px;
            width: 100%;
            border-radius: 6px;
        }

        .summary-box h6 {
            font-size: 16px;
            font-weight: 900;
            text-transform: uppercase;
            border-bottom: 2px solid #ccc;
            padding-bottom: 8px;
            margin-bottom: 15px;
            text-align: center;
            letter-spacing: 1px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            padding-bottom: 4px;
            border-bottom: 1px solid #eaeaea;
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-col {
            padding: 0 20px;
        }

        @media (min-width: 768px) {
            .summary-col:not(:last-child) {
                border-right: 1px solid #ddd;
            }
        }

        @media print {
            @page {
                size: A3 landscape;
                margin: 5mm;
            }

            body {
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .no-print-break {
                page-break-inside: avoid !important;
            }

            .dataTables_wrapper .dt-buttons,
            .dataTables_wrapper .dataTables_filter,
            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_info,
            .dataTables_wrapper .dataTables_paginate {
                display: none !important;
            }

            table.dataTable {
                margin-top: 0px !important;
            }

            .header-logo {
                width: 15%;
                text-align: left;
                display: flex;
                flex-direction: column;
                height: 100px;
            }

            .logo-image {
                width: 100%;
                height: 100px;
            }

            .iso {
                font-size: 5px;
                margin-top: 4px;
                font-weight: bold;
                color: #eb1d1d;
                padding-left: 0px;
                width: 100%;
            }

            .small-text {
                font-size: 10px;
                line-height: 1.5;
            }

            .company-title {
                font-size: 20px;
                font-weight: 900;
                margin: 0;
                text-transform: uppercase;
            }

            .summary-box {
                width: 100% !important;
                border: 1px solid #aaa !important;
                background: transparent;
            }

            .summary-box .row {
                display: flex !important;
                flex-wrap: nowrap !important;
            }

            .summary-col {
                flex: 0 0 33.333333% !important;
                max-width: 33.333333% !important;
                padding: 0 15px !important;
            }

            .summary-col:not(:last-child) {
                border-right: 1px solid #aaa !important;
            }
        }
    </style>
</head>

<body>

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4 py-2 me-2">Print Sheet</button>
        <button onclick="window.close()" class="btn btn-outline-danger fw-bold px-4 py-2">Close</button>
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

    <div class="report-header">
        <h2><?= $member_name ?>(<?= $member_id ?>)</h2><span class="fw-bold text-danger" style="font-size: smaller;"><?= $current_designation ?></span>
        <h6>COMMISSION ELIGIBILITY STATEMENT <?= $title_text ?></h6>
    </div>

    <table id="comSheetTable" class="table display nowrap">
        <thead>
            <tr>
                <th rowspan="2">S.N.</th>
                <th rowspan="2">P.B. NO.</th>
                <th rowspan="2">PLOT NO.</th>
                <th rowspan="2">SQ.FT.</th>
                <th rowspan="2">CADRE</th>
                <th rowspan="2">TOTAL UNIT<br>COST</th>
                <th rowspan="2">TOTAL AMT.</th>
                <th rowspan="2">DEPOSIT AMT.</th>
                <th colspan="<?= count($hierarchy) ?>">HIERARCHY DISTRIBUTION</th>
                <th rowspan="2">TOTAL COMM.</th>
                <!-- <th rowspan="2">MON. DIP.</th> -->
                <!-- 🔥 NAYA COLUMN ADD KIYA HAI 🔥 -->
                <th rowspan="2">MON. DIP.</th>
            </tr>
            <tr>
                <?php foreach ($hierarchy as $h): ?>
                    <th><?= htmlspecialchars($h) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $sn = 1;
            $gt_sqft = 0;
            $gt_unit_cost = 0;
            $gt_total = 0;
            $gt_deposit = 0;
            $gt_comm = 0;
            $gt_paid_mon_dip = 0;
            $gt_cust_mon_deposit = 0; // 🔥 NAYA GRAND TOTAL TRACKER
            $gt_exact_paid_with_tds_col = 0;
            $gt_tds_paid = 0;
            $gt_tds_generated = 0;

            $hierarchy_totals = array_fill(0, count($hierarchy), 0);

            foreach ($report_data as $row):
                // Sqft aur Unit Cost sirf tab judega jab booking active ho
                if (!$row['is_cancelled']) {
                    $gt_sqft += $row['sqft'];
                    $gt_unit_cost += $row['total_unit_cost'];
                }

                $gt_total += $row['total_amt'];
                $gt_deposit += $row['deposit_amt'];
                $gt_comm += $row['calculated_total_comm'];

                $gt_paid_mon_dip += $row['paid_comm'];
                $gt_cust_mon_deposit += $row['cust_mon_deposit']; // 🔥 YAHAN JOD RAHE HAIN

                $gt_exact_paid_with_tds_col += $row['actual_paid_with_tds_col'];
                $gt_tds_paid += $row['paid_tds'];
                $gt_tds_generated += $row['tds_generated'];
            ?>
                <tr>
                    <td><?= $sn++ ?></td>
                    <td class="fw-bold"><?= htmlspecialchars($row['pb_no']) ?></td>

                    <?php if ($row['is_cancelled']): ?>
                        <td class="fw-bold text-danger">CANCELLED</td>
                        <td class="fw-bold text-danger">CANCELLED</td>
                        <td class="fw-bold text-danger">CANCELLED</td>
                        <td class="fw-bold text-danger">CANCELLED</td>
                    <?php else: ?>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($row['plot_no']) ?></td>
                        <td><?= number_format($row['sqft'], 2) ?></td>
                        <td class="fw-bold text-success"><?= htmlspecialchars($row['cadre']) ?></td>
                        <td class="amt-col"><?= number_format($row['total_unit_cost'], 2) ?></td>
                    <?php endif; ?>

                    <td class="amt-col <?= $row['is_cancelled'] ? 'text-danger' : '' ?>"><?= number_format($row['total_amt'], 2) ?></td>
                    <td class="amt-col text-primary fw-bold"><?= number_format($row['deposit_amt'], 2) ?></td>

                    <?php foreach ($hierarchy as $index => $h):
                        $safe_h = preg_replace('/[^A-Z0-9]/', '', strtoupper($h));

                        if (isset($row['role_amounts'][$safe_h]) && $row['role_amounts'][$safe_h] > 0) {
                            $amt_val = $row['role_amounts'][$safe_h];
                            $hierarchy_totals[$index] += $amt_val;
                            echo "<td class='designation-col amt-col'>" . number_format($amt_val, 2) . "</td>";
                        } else {
                            echo "<td class='text-muted'>-</td>";
                        }
                    endforeach; ?>

                    <td class="amt-col fw-bold text-success"><?= number_format($row['calculated_total_comm'], 2) ?></td>
                    <!-- <td class="amt-col fw-bold text-primary text-center">
                        <?= $row['paid_text'] ?>
                    </td> -->
                    <!-- 🔥 NAYI VALUE YAHAN DISPLAY HO RAHI HAI 🔥 -->
                    <td class="amt-col fw-bold text-info"><?= number_format($row['cust_mon_deposit'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background:#212529 !important; color:#fff !important; font-weight:bold;">
                <td colspan="3" class="text-end">GRAND TOTAL :</td>
                <td class="text-center"><?= number_format($gt_sqft, 2) ?></td>
                <td></td>
                <td class="text-center"><?= number_format($gt_unit_cost, 2) ?></td>
                <td class="text-center"><?= number_format($gt_total, 2) ?></td>
                <td class="text-center"><?= number_format($gt_deposit, 2) ?></td>

                <?php foreach ($hierarchy_totals as $ht): ?>
                    <td class="text-center"><?= $ht > 0 ? number_format($ht, 2) : '-' ?></td>
                <?php endforeach; ?>

                <td class="text-center"><?= number_format($gt_comm, 2) ?></td>
                <!-- <td class="text-center"><?= number_format($gt_paid_mon_dip, 2) ?></td> -->
                <!-- 🔥 GRAND TOTAL BHI YAHAN PRINT HO RAHA HAI 🔥 -->
                <td class="text-center"><?= number_format($gt_cust_mon_deposit, 2) ?></td>
            </tr>
        </tfoot>
    </table>

    <?php
    // ==========================================
    // 🔥 FINAL SUMMARY BOX CALCULATIONS
    // ==========================================

    $tds_percentage = 5;

    $tds_on_total_generated = ($gt_comm * $tds_percentage) / 100;
    $paid_comm_without_tds = $gt_paid_mon_dip; // Sum from Debit Vouchers
    $paid_comm_with_tds = $gt_exact_paid_with_tds_col; // Sum of paid_with_tds column

    $tds_unpaid = $gt_tds_generated - $gt_tds_paid;

    $total_comm_balance = $gt_comm - $paid_comm_with_tds;
    $tds_on_remaining = ($total_comm_balance * $tds_percentage) / 100;

    $net_payable_after_tds = $total_comm_balance - $tds_on_remaining;
    ?>

    <div class="summary-box no-print-break">
        <h6 class="text-primary">STATEMENT SUMMARY</h6>

        <div class="row">

            <div class="col-md-4 summary-col">
                <div class="summary-row">
                    <span>Total Generated Commission:</span>
                    <span class="fw-bold">₹ <?= number_format($gt_comm, 2) ?></span>
                </div>
                <div class="summary-row text-danger">
                    <span>TDS on Total Generated Comm:</span>
                    <span class="fw-bold">₹ <?= number_format($tds_on_total_generated, 2) ?></span>
                </div>
                <div class="summary-row text-info mt-2 pt-2 border-top border-secondary">
                    <span>After TDS Total Commission:</span>
                    <span class="fw-bold">₹ <?= number_format($gt_comm - $tds_on_total_generated, 2) ?></span>
                </div>
            </div>

            <div class="col-md-4 summary-col">
                <div class="summary-row text-muted">
                    <span>Paid Commission:</span>
                    <span class="fw-bold">₹ <?= number_format($paid_comm_without_tds, 2) ?></span>
                </div>

                <div class="summary-row text-primary">
                    <span>Paid Comm. (Without TDS Deducted):</span>
                    <span class="fw-bold">- ₹ <?= number_format($paid_comm_with_tds, 2) ?></span>
                </div>
                <div class="summary-row text-muted mt-2 pt-2 border-top border-secondary">
                    <span>Total T.D.S. Gen. (On Paid Amt):</span>
                    <span class="fw-bold">₹ <?= number_format($gt_tds_generated, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>T.D.S. Paid: <span class="fw-bold text-success">₹ <?= number_format($gt_tds_paid, 2) ?></span></span>
                    <span>Unpaid: <span class="fw-bold text-danger">₹ <?= number_format($tds_unpaid, 2) ?></span></span>
                </div>
            </div>

            <div class="col-md-4 summary-col">
                <div class="summary-row <?= $total_comm_balance < 0 ? 'text-danger' : 'text-primary' ?> fw-bold">
                    <span><?= $total_comm_balance < 0 ? 'RECOVERY BALANCE:' : 'REMAINING COMM. BALANCE:' ?></span>
                    <span><?= $total_comm_balance < 0 ? '- ₹ ' . number_format(abs($total_comm_balance), 2) : '₹ ' . number_format($total_comm_balance, 2) ?></span>
                </div>
                <div class="summary-row <?= $tds_on_remaining < 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                    <span>T.D.S. on Remaining Balance:</span>
                    <span><?= $tds_on_remaining < 0 ? '+ ₹ ' . number_format(abs($tds_on_remaining), 2) : '- ₹ ' . number_format($tds_on_remaining, 2) ?></span>
                </div>
                <div class="summary-row <?= $net_payable_after_tds < 0 ? 'text-danger' : 'text-success' ?> fw-bold fs-6 mt-2 pt-2 border-top border-secondary">
                    <span><?= $net_payable_after_tds < 0 ? 'NET RECOVERY FROM ASSOCIATE MEMBER :' : 'NET PAYABLE:' ?></span>
                    <span><?= $net_payable_after_tds < 0 ? '- ₹ ' . number_format(abs($net_payable_after_tds), 2) : '₹ ' . number_format($net_payable_after_tds, 2) ?></span>
                </div>
            </div>

        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script>
        $(document).ready(function() {
            let memName = "<?= $member_name ?>";
            let monthTitle = "COMMISSION ELIGIBILITY STATEMENT <?= $title_text ?>";

            $('#comSheetTable').DataTable({
                dom: 'Bfrtip',
                pageLength: 100,
                ordering: false,
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export to Excel',
                    className: 'btn btn-success btn-sm',
                    filename: memName + "_Commission_Sheet",
                    title: '',
                    messageTop: memName + "\r\nJANKI VILLA & NIWAS\r\n" + monthTitle + "\r\n\r\n",
                    footer: true,
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function(data, row, column, node) {
                                return data.replace(/<span.*?>.*?<\/span>/ig, "").replace(/<br\s*\/?>/ig, "\n");
                            }
                        }
                    }
                }]
            });
        });
    </script>
</body>

</html>