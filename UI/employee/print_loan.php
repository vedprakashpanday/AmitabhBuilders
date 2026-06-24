<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_GET['mobile']) || empty($_GET['mobile'])) {
    die("Invalid Request. No Mobile Number Provided.");
}

$mobile = trim($_GET['mobile']);

// Fetch Master Details of the person based on mobile number
$stmtMaster = $pdo->prepare("SELECT * FROM loan_register WHERE mobile = ? ORDER BY tx_date ASC LIMIT 1");
$stmtMaster->execute([$mobile]);
$masterInfo = $stmtMaster->fetch(PDO::FETCH_ASSOC);

if (!$masterInfo) {
    die("No records found for this person.");
}

// Calculate initial total principal based on the first entry
$initial_principal = floatval($masterInfo['loan_cash']) + floatval($masterInfo['loan_bank']);

// Fetch all ledger entries for this person, ordered by date
$stmtLedger = $pdo->prepare("SELECT * FROM loan_register WHERE mobile = ? ORDER BY tx_date ASC");
$stmtLedger->execute([$mobile]);
$ledgerEntries = $stmtLedger->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan & Interest Register</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
        }

        .container {
            width: 100%;
            max-width: 1050px; /* Slightly wider to fit columns */
            margin: 0 auto;
            padding: 20px;
        }

        /* --- HEADER SECTION --- */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .logo { width: 150px; }
        
        .header-content {
            text-align: center;
            flex-grow: 1;
        }

        .company-name {
            font-size: 32px;
            font-weight: 900;
            letter-spacing: 1px;
            margin: 0;
            font-family: 'Arial Black', Impact, sans-serif;
        }

        .cin-box {
            background: #000;
            color: #fff;
            display: inline-block;
            padding: 2px 15px;
            font-weight: bold;
            font-size: 14px;
            margin: 5px 0;
            border-radius: 15px;
        }

        .address-text {
            font-size: 12px;
            font-weight: bold;
            margin: 0;
        }

        /* --- TITLE --- */
        .register-title-container {
            text-align: center;
            margin: 15px 0 25px 0;
            position: relative;
        }

        .register-title {
            display: inline-block;
            font-size: 20px;
            font-weight: bold;
            border: 2px solid #000;
            padding: 5px 30px;
            position: relative;
            background: #fff;
            z-index: 2;
        }

        /* Small decorative arrows beside title */
        .register-title::before, .register-title::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 15px;
            height: 15px;
            border-top: 2px solid #000;
            border-left: 2px solid #000;
            background: #fff;
        }
        .register-title::before {
            left: -8px;
            transform: translateY(-50%) rotate(-45deg);
        }
        .register-title::after {
            right: -8px;
            transform: translateY(-50%) rotate(135deg);
        }

        .title-line {
            position: absolute;
            top: 50%;
            left: 0;
            width: 100%;
            border-top: 2px solid #000;
            z-index: 1;
        }

        /* --- MASTER DETAILS SECTION --- */
        .master-details {
            font-size: 14px;
            font-weight: bold;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .dotted-line {
            flex-grow: 1;
            border-bottom: 1.5px dotted #000;
            margin: 0 5px 5px 5px;
        }

        .master-value {
            font-weight: normal; /* To differentiate label from typed value */
            padding: 0 5px;
        }

        /* --- TABLE SECTION --- */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            text-align: center;
        }

        th, td {
            border: 1px solid #000;
            padding: 6px 3px;
        }

        th {
            font-weight: bold;
            background-color: #fff; /* Keep white for printing */
            vertical-align: middle;
        }

        .main-th { font-size: 12px; }
        .sub-th { font-size: 10px; }

        /* Ensure empty cells have some height */
        td { height: 25px; }

        .text-end { text-align: right; padding-right: 5px; }
        .text-start { text-align: left; padding-left: 5px; }

        /* --- PRINT STYLES --- */
        @media print {
            @page {
                size: A4 landscape; /* Image looks wider, landscape might fit columns better */
                margin: 10mm;
            }
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .container { padding: 0; max-width: 100%; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="no-print" style="text-align: center; padding: 15px; background: #f8f9fa; border-bottom: 1px solid #ddd;">
    <button onclick="window.print()" style="padding: 10px 20px; background: #0d6efd; color: white; border: none; font-weight: bold; cursor: pointer; border-radius: 4px;">Print Ledger</button>
</div>

<div class="container">
    
    <!-- HEADER -->
    <div class="header">
        <div class="logo">
            <img src="../../image/harihomes1-logo.png" style="width: 100%;" alt="Logo">
            <div style="font-size: 9px; text-align: center;">(An ISO 9001:2015 Certified Company)</div>
        </div>
        <div class="header-content">
            <h1 class="company-name">AMITABH BUILDERS & DEVELOPERS PVT. LTD.</h1>
            <div class="cin-box">CIN No. : U43299BR2024PTC072712</div>
            <p class="address-text">Address : 1ST FLOOR, PAPPU YADAV BUILDING, SOUTH OF NH-57, KAKARGHATI, ADARSH CHOWK, DARBHANGA (BIHAR) 846007</p>
        </div>
    </div>

    <!-- TITLE -->
    <div class="register-title-container">
        <div class="title-line"></div>
        <div class="register-title">LOAN / INTEREST REGISTER</div>
    </div>

    <!-- MASTER DETAILS -->
    <div class="master-details">
        <div class="detail-row">
            <div>Name of Person :- <span class="master-value"><?= htmlspecialchars($masterInfo['person_name']) ?></span></div>
            <div class="dotted-line"></div>
            <div>S/o, D/o, W/o :- <span class="master-value"><?= htmlspecialchars($masterInfo['relation_name'] ?: '.....................') ?></span></div>
            <div class="dotted-line"></div>
        </div>

        <div class="detail-row">
            <div>Address :- <span class="master-value"><?= htmlspecialchars($masterInfo['address'] ?: '.....................') ?></span></div>
            <div class="dotted-line" style="flex-grow: 2;"></div>
            <div>D.O.B. :- <span class="master-value"><?= !empty($masterInfo['dob']) ? date('d-m-Y', strtotime($masterInfo['dob'])) : '...............' ?></span></div>
            <div class="dotted-line"></div>
            <div>Mob. No. :- <span class="master-value"><?= htmlspecialchars($masterInfo['mobile']) ?></span></div>
        </div>

        <div class="detail-row" style="margin-top: 10px;">
            <div style="display:flex; align-items:center;">
                Aadhar Card :- 
                <!-- Simple visual boxes for Aadhar, assuming typed value for now -->
                <span class="master-value" style="border: 1px solid #000; padding: 2px 10px; margin: 0 10px; letter-spacing: 2px;">
                    <?= htmlspecialchars($masterInfo['aadhar_no'] ?: '____________') ?>
                </span>
            </div>
            
            <div style="display:flex; align-items:center;">
                Pan No.:- 
                <span class="master-value" style="border: 1px solid #000; padding: 2px 10px; margin: 0 10px; letter-spacing: 2px;">
                    <?= htmlspecialchars($masterInfo['pan_no'] ?: '__________') ?>
                </span>
            </div>
            <div class="dotted-line"></div>
            <div>Principal Amt. :- <span class="master-value">₹<?= number_format($initial_principal, 2) ?></span></div>
            <div class="dotted-line"></div>
            <div>Rate of Interest :- <span class="master-value"><?= htmlspecialchars($masterInfo['interest_rate']) ?>%</span></div>
        </div>
    </div>

    <!-- TABLE -->
    <table>
        <thead>
            <tr>
                <th rowspan="2">S. No.</th>
                <th rowspan="2" style="width: 70px;">DATE</th>
                <th colspan="2" class="main-th">PRINCIPAL LOAN AMT.</th>
                <th colspan="2" class="main-th">PRINCIPAL AMT. PAID</th>
                <th rowspan="2" class="main-th" style="width: 80px;">PRINCIPAL<br>AMT. DUES</th>
                <th rowspan="2" class="main-th" style="width: 70px;">INT. DUE<br>MONTH</th>
                <th rowspan="2" class="main-th">INT. AMT.<br>DUE</th>
                <th colspan="2" class="main-th">INT. AMT. PAID</th>
                <th rowspan="2" class="main-th">GROSS<br>INT. DUES</th>
                <th rowspan="2">REMARKS</th>
            </tr>
            <tr>
                <th class="sub-th">CASH</th>
                <th class="sub-th">BANK</th>
                <th class="sub-th">CASH</th>
                <th class="sub-th">BANK</th>
                <th class="sub-th">CASH</th>
                <th class="sub-th">BANK</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $i = 1;
            // Running calculation variables
            $running_principal_dues = 0;
            $running_interest_dues = 0;

            foreach($ledgerEntries as $row): 
                // Calculate Running Principal Dues
                $running_principal_dues += ($row['loan_cash'] + $row['loan_bank']) - ($row['prin_paid_cash'] + $row['prin_paid_bank']);
                
                // For interest calculation logic (which will be finalized in backend), assuming 'int_due_amount' needs to be calculated or saved
                // For display purposes, we show what is saved in DB.
                // Assuming we will calculate and save 'gross_int_dues' in DB in next step. For now, showing dummy calculation based on inputs.
                $int_paid_total = $row['int_paid_cash'] + $row['int_paid_bank'];
                // This is a placeholder for Gross Int Dues. The actual calculation requires complex logic saved per row.
                $gross_int_dues = 0; // We will fix this running total in the backend logic.

            ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= date('d-m-Y', strtotime($row['tx_date'])) ?></td>
                <td class="text-end"><?= $row['loan_cash'] > 0 ? number_format($row['loan_cash'], 2) : '' ?></td>
                <td class="text-end"><?= $row['loan_bank'] > 0 ? number_format($row['loan_bank'], 2) : '' ?></td>
                <td class="text-end"><?= $row['prin_paid_cash'] > 0 ? number_format($row['prin_paid_cash'], 2) : '' ?></td>
                <td class="text-end"><?= $row['prin_paid_bank'] > 0 ? number_format($row['prin_paid_bank'], 2) : '' ?></td>
                
                <td class="text-end fw-bold"><?= number_format($running_principal_dues, 2) ?></td>
                
                <td><?= htmlspecialchars($row['int_due_month'] ?? '') ?></td>
                
                <!-- These fields need proper auto-calc storage in DB. For now, empty or basic display -->
                <td class="text-end"></td> 
                
                <td class="text-end"><?= $row['int_paid_cash'] > 0 ? number_format($row['int_paid_cash'], 2) : '' ?></td>
                <td class="text-end"><?= $row['int_paid_bank'] > 0 ? number_format($row['int_paid_bank'], 2) : '' ?></td>
                
                <td class="text-end fw-bold"></td>
                
                <td class="text-start" style="font-size: 9px;"><?= htmlspecialchars($row['remarks']) ?></td>
            </tr>
            <?php endforeach; ?>

            <!-- Print extra empty rows to match the physical register look -->
            <?php for($j = 0; $j < (15 - count($ledgerEntries)); $j++): ?>
            <tr>
                <td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
            </tr>
            <?php endfor; ?>
            
        </tbody>
    </table>

</div>

</body>
</html>