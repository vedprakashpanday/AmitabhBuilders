<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

if (!isset($_SESSION['sponsor_id'])) {
    die("Unauthorized Access");
}

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_customer_agreement WHERE id=?");
    $stmt->execute([$_GET['id']]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) die("Agreement not found!");
} else {
    die("No ID provided.");
}

// --- 1. FETCH DYNAMIC PAYMENTS (Excluding Admission) ---
$passbook_no = $p['passbook_no'];
$receipts = [];
$total_paid_valid = 0;
try {
    $stmt_rv = $pdo->prepare("SELECT actual_paid, payment_mode, utr_no, cheque_no, voucher_date FROM receipt_vouchers WHERE passbook_no = ? AND fees_type != 'Admission' AND recp_status = 'active' ORDER BY voucher_date ASC");
    $stmt_rv->execute([$passbook_no]);
    $receipts = $stmt_rv->fetchAll(PDO::FETCH_ASSOC);
    foreach ($receipts as $r) {
        $total_paid_valid += (float)$r['actual_paid'];
    }
} catch (Exception $e) {
}

// --- 2. FETCH PLOT BOUNDARIES ---
$plots_data = [];
try {
    $stmt_txn = $pdo->prepare("SELECT DISTINCT transaction_id FROM receipt_vouchers WHERE passbook_no = ? LIMIT 1");
    $stmt_txn->execute([$passbook_no]);
    $txn_id = $stmt_txn->fetchColumn();
    if ($txn_id) {
        $stmt_plots = $pdo->prepare("SELECT unit_number, plot_data FROM tbl_plots WHERE transaction_id = ?");
        $stmt_plots->execute([$txn_id]);
        $plots_rows = $stmt_plots->fetchAll(PDO::FETCH_ASSOC);
        foreach ($plots_rows as $row) {
            $json = json_decode($row['plot_data'], true);
            $plots_data[] = ['unit' => $row['unit_number'], 'bounds' => $json['boundaries'] ?? ['north' => '-', 'south' => '-', 'east' => '-', 'west' => '-']];
        }
    }
} catch (Exception $e) {
}

function numberToWords($num)
{
    $f = new NumberFormatter("en", NumberFormatter::SPELLOUT);
    return strtoupper($f->format($num)) . " RUPEES ONLY";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Agreement - <?= htmlspecialchars($p['vendee_name']) ?></title>
    <style>
        /* ----------------------------------------------------
           1. COMMON CSS (Fonts & Typography)
        ---------------------------------------------------- */
        @page {
            size: A4 portrait;
            margin: 15mm 12mm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            font-size: 12.5pt;
            line-height: 1.4;
            margin: 0;
        }

        .text-center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .justify {
            text-align: justify;
        }

        .underline {
            text-decoration: underline;
        }

        /* Watermark Image Style */
        .wm-img {
            width: 550px;
            opacity: 0.07;
            pointer-events: none;
        }

        /* Page 1: Notary Space */
        .notary-gap {
            height: 13cm;
        }

        .first-page-title {
            font-size: 18pt;
            font-weight: bold;
            text-decoration: underline;
            text-align: center;
            margin-bottom: 40px;
        }

        /* Boundaries Grid */
        .bounds-container {
            display: flex;
            flex-wrap: wrap;
            gap: 4%;
            margin: 20px 0;
        }

        .bound-box {
            width: 48%;
            border: none;
            margin-bottom: 15px;
            font-size: 11pt;
            padding-bottom: 5px;
        }

        .bound-head {
            margin-bottom: 5px;
            font-weight: bold;
            font-size: 12pt;
            text-decoration: underline;
        }

        .bound-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        /* Coverage Classes */
        .full-page-cover {
            min-height: 260mm;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            padding-top: 20px;
        }

        .section-h {
            font-size: 15pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 20px;
            display: block;
        }

        /* Bullets Spacing */
        .page-ul {
            padding-left: 25px;
            margin-bottom: 30px;
        }

        .page-ul li {
            margin-bottom: 12px;
            font-size: 13.5pt;
            list-style-type: disc;
        }

        /* Construction Material Grid */
        .feat-grid {
            display: flex;
            justify-content: space-between;
            gap: 30px;
            margin-top: 20px;
        }

        .feat-col {
            width: 48%;
        }

        .feat-col h5 {
            font-size: 14pt;
            margin: 20px 0 10px;
            text-decoration: underline;
        }

        .feat-col ul {
            padding-left: 20px;
        }

        .feat-col ul li {
            font-size: 12pt;
            margin-bottom: 10px;
            list-style-type: square;
        }

        /* T&C Styles */
        .tc-page {
            font-size: 13pt;
            line-height: 1.5;
        }

        .tc-page ol li {
            margin-bottom: 15px;
            text-align: justify;
        }

        /* Signatures */
        .sig-row {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            text-align: center;
            font-weight: bold;
        }

        .sig-space {
            height: 60px;
        }

        .note-box {
            border: 1px solid #000;
            padding: 12px;
            margin: 20px 0;
            font-weight: bold;
            font-size: 10pt;
        }

        /* ----------------------------------------------------
           2. SCREEN ONLY CSS (Realistic PDF Viewer Look)
        ---------------------------------------------------- */
        @media screen {
            body {
                background-color: #525659;
                padding: 40px 0;
            }

            /* Each A4 Sheet separated visually */
            .a4-sheet {
                background-color: #fff;
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto 40px auto;
                /* 40px gap between pages */
                padding: 15mm 12mm;
                box-shadow: 0 5px 20px rgba(0, 0, 0, 0.6);
                /* Paper shadow */
                box-sizing: border-box;
                position: relative;
                overflow: hidden;
            }

            /* Watermark placed exactly in the center of EACH sheet */
            .wm-screen {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                z-index: 0;
            }

            .wm-print {
                display: none;
            }

            /* Floating Buttons */
            .print-btn-wrapper {
                position: fixed;
                top: 20px;
                right: 30px;
                z-index: 10000;
            }

            .print-btn-wrapper button {
                padding: 10px 20px;
                font-size: 14pt;
                font-weight: bold;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
                margin-left: 10px;
            }

            .btn-print {
                background-color: #28a745;
                color: #fff;
            }

            .btn-close {
                background-color: #dc3545;
                color: #fff;
            }

            .print-btn-wrapper button:hover {
                opacity: 0.9;
            }
        }

        /* ----------------------------------------------------
           3. PRINT ONLY CSS (Clean Layout for Printer)
        ---------------------------------------------------- */
        @media print {
            body {
                background-color: #fff;
                padding: 0;
                margin: 0;
            }

            .a4-sheet {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
                page-break-after: always;
                /* Creates the printer page break */
                position: relative;
            }

            .a4-sheet:last-child {
                page-break-after: auto;
            }

            .no-print {
                display: none !important;
            }

            /* Watermark fixed to repeat seamlessly on every printed page */
            .wm-screen {
                display: none;
            }

            .wm-print {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                z-index: -1;
                display: block;
            }
        }
    </style>
</head>

<body>

    <div class="print-btn-wrapper no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Print Agreement</button>
        <button class="btn-close" onclick="window.close()">❌ Close</button>
    </div>

    <div class="wm-print"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>


    <div class="a4-sheet">
        <div class="wm-screen"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>

        <div class="notary-gap"></div>
        <div class="first-page-title">AGREEMENT FOR SALE OF PLOT & VILLA</div>
        <div class="justify" style="position: relative; z-index: 2;">
            <p>This deed of Sale Agreement is made and executed on this the <span class="bold"><?= date('d-m-Y', strtotime($p['agreement_date'])) ?></span> by and between:</p>
            <p class="text-center bold" style="font-size: 14pt; margin: 20px 0;">M/s. AMITABH BUILDERS & DEVELOPERS PVT. LTD.</p>
            <p>Branch Address: - 1st Floor, C/O- Pappu Yadav Building, South of National Highway- 27, Kakarghati Chowk, Bhuskaul, Darbhanga (Bihar) Pin Code- 846007, Mob. No.- 9060218- 222/333/666, Email Id- abdeveloperspl@gmail.com.</p>
            <p>Represented by its Directors: - AMITABH KUMAR, S/O.-MANI BHUSHAN CHOUDHARY aged about 51 years, occupation Branch Address: - 1st Floor, C/O- Pappu Yadav Building, South of National Highway- 27, Kakarghati Chowk, Bhuskaul, Darbhanga (Bihar) Pin Code- 846007.</p>
        </div>
        <div class="text-center bold" style="margin-top: 120px;">(Hereinafter called the "VENDORS")</div>
    </div>


    <div class="a4-sheet">
        <div class="wm-screen"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>

        <div class="text-center bold" style="margin-bottom: 30px; font-size: 15pt; position: relative; z-index: 2;">IN FAVOUR OF</div>
        <p class="justify" style="font-size: 13pt; position: relative; z-index: 2;">Name: <span class="bold"><?= strtoupper($p['vendee_name']) ?></span>, S/W/D-O – <span class="bold"><?= strtoupper($p['vendee_relation']) ?></span>, aged about <span class="bold"><?= $p['vendee_age'] ?></span> years, Address: - <span class="bold"><?= strtoupper($p['vendee_address']) ?></span>, Pin Code – <span class="bold"><?= $p['vendee_pin'] ?></span>. <br>
            <span class="bold">(Hereinafter called the "VENDEE (PURCHASER)")</span>
        </p>

        <p class="justify" style="position: relative; z-index: 2;">Whereas the Vendor is the absolute owner of the land in Khata No. - <b><?= $p['khata_no'] ?></b> Khesra No. - <b><?= $p['khesra_no'] ?></b>. The residential project is named <b>‘JANKI VILLA’ PHASE - <?= strtoupper($p['project_phase']) ?></b>. Vendor has offered to sell Plot No.– <b><?= strtoupper($p['plot_no']) ?></b>, for consideration of <b>₹ <?= number_format($p['total_amount'], 2) ?>/- (<?= numberToWords($p['total_amount']) ?>)</b>.</p>

        <div class="justify" style="margin-bottom: 30px; position: relative; z-index: 2;">
            Whereas the Purchaser has paid <b>₹ <?= number_format($total_paid_valid, 2) ?>/- (<?= numberToWords($total_paid_valid) ?>)</b> via Pass Book No.– <b><?= $p['passbook_no'] ?></b>,
            <?php
            foreach ($receipts as $idx => $r) {
                $m = strtoupper($r['payment_mode']);
                $amt_f = number_format($r['actual_paid'], 2);
                $dt_f = date('d-m-Y', strtotime($r['voucher_date']));
                $txn = ($m !== 'CASH') ? "(No.- " . ($r['utr_no'] ?: $r['cheque_no']) . ")" : "";
                echo "Payment of ₹ {$amt_f}/- made Through {$m} {$txn} On {$dt_f}";
                if ($idx < count($receipts) - 1) echo ", ";
            }
            ?>. Remaining balance shall be paid within <b><?= $p['balance_months'] ?></b> months through <b><?= strtoupper($p['emi_outright']) ?></b>.
        </div>

        <h4 class="underline" style="position: relative; z-index: 2;">SCHEDULE OF PROPERTY & BOUNDARIES</h4>
        <div class="bounds-container" style="position: relative; z-index: 2;">
            <?php foreach ($plots_data as $plot): ?>
                <div class="bound-box">
                    <div class="bound-head">PLOT NO.- <?= $plot['unit'] ?></div>
                    <div class="bound-line"><span>NORTH :</span> <span class="bold"><?= strtoupper($plot['bounds']['north']) ?></span></div>
                    <div class="bound-line"><span>SOUTH :</span> <span class="bold"><?= strtoupper($plot['bounds']['south']) ?></span></div>
                    <div class="bound-line"><span>EAST :</span> <span class="bold"><?= strtoupper($plot['bounds']['east']) ?></span></div>
                    <div class="bound-line"><span>WEST :</span> <span class="bold"><?= strtoupper($plot['bounds']['west']) ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>


    <div class="a4-sheet">
        <div class="wm-screen"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>

        <div class="full-page-cover" style="position: relative; z-index: 2;">
            <span class="section-h">Payment Schedule for Simplex Villa (Only for Villa Customer)</span>
            <ul class="page-ul">
                <li>Booking Amount: ₹16,100/-</li>
                <li>Allotment of U/C @ 10% within 7 Days</li>
                <li>B.B.A. Amount @ 20% of U/C within 30 Days</li>
                <li>20% of U/C at First Layer Structure (D.P.C.)</li>
                <li>10% of U/C at Unit Registry</li>
                <li>20% Ground Floor Roof Level</li>
                <li>15% of U/C at Full Finishing</li>
                <li>Remaining Amt. of U/C at before 30 Days Handover</li>
            </ul>

            <span class="section-h" style="margin-top: 40px;">Payment Schedule for Duplex Villa (Only for Villa Customer)</span>
            <ul class="page-ul">
                <li>Booking Amount: ₹16,100/-</li>
                <li>Allotment of Under Construction (U/C) @ 10% within 7 Days</li>
                <li>B.B.A. Amount @ 15% of U/C within 30 Days</li>
                <li>15% of U/C at First Layer Structure (D.P.C.)</li>
                <li>15% of U/C at Unit Registry</li>
                <li>15% at Ground Floor Roof Level</li>
                <li>15% at First Floor Roof Level</li>
                <li>10% of U/C at Full Finishing</li>
                <li>Remaining Amount to be paid before 30 Days of Handover</li>
            </ul>
        </div>
    </div>


    <div class="a4-sheet">
        <div class="wm-screen"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>

        <div class="full-page-cover" style="position: relative; z-index: 2;">
            <div class="text-center bold underline" style="font-size: 17pt; margin-bottom: 40px;">CONSTRUCTION MATERIAL DETAILS (Only for Villa Customer)</div>
            <div class="feat-grid">
                <div class="feat-col">
                    <h5>Structural Materials</h5>
                    <ul>
                        <li>Cement – Ultratech (or Equivalent)</li>
                        <li>Iron/Steel – Balmukund (or Equivalent)</li>
                    </ul>
                    <h5>Plumbing & Sanitary</h5>
                    <ul>
                        <li>Pipes & Fittings – Ashirvad (or Equivalent)</li>
                        <li>Water Tanks – Ashirvad</li>
                        <li>Bathroom Fittings – Hind ware (or Equivalent)</li>
                    </ul>
                    <h5>Electrical Works</h5>
                    <ul>
                        <li>Wires & Cables – Anchor (or Equivalent)</li>
                        <li>Switches, Boards & MCBs – Anchor</li>
                        <li>Lights & Fixtures – Anchor (or Equivalent)</li>
                    </ul>
                    <h5>Painting & Finishing</h5>
                    <ul>
                        <li>Interior & Exterior Paint – Berger</li>
                        <li>Primer – Berger (or Equivalent)</li>
                    </ul>
                </div>
                <div class="feat-col">
                    <h5>Fittings & Fixtures</h5>
                    <ul>
                        <li>Doors & Windows – Aluminum</li>
                        <li>Grill & Wood Combination</li>
                    </ul>
                    <h5>Flooring & Tiling</h5>
                    <ul>
                        <li>Tiles / Granite – Branded Quality</li>
                    </ul>
                    <h5>VILLA FEATURES (Semi-Furnished)</h5>
                    <ul>
                        <li>Modular Kitchen Setup (Basic)</li>
                        <li>Wardrobe Space Provision</li>
                        <li>False Ceiling with LED Lights</li>
                        <li>1 Car Parking Space</li>
                        <li>Front Boundary Wall and Gate</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>


    <div class="a4-sheet">
        <div class="wm-screen"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>

        <div class="full-page-cover tc-page" style="position: relative; z-index: 2;">
            <h4 class="text-center bold underline">TERMS AND CONDITIONS</h4>
            <ol>
                <li>The receipt of which is acknowledge herewith. It shall be a charge on the property until registered.</li>
                <li>Purchaser shall bear all expenses of sale such as stamp duty, registration fee and drafting charges.</li>
                <li>The Vendor assures that the property has no any kind encumbrances or mortgages.</li>
                <li>It is the whole responsibility of the Vendor to rectify in the title deed noticed at a later date.</li>
                <li>If Vendor fails to execute sale deed, Company shall refund amount with reasonable compensation.</li>
                <li>Additionally, plot/villa may be transferred to any other phase or project with Purchaser's consent.</li>
                <li>Developments (Gate, Security, Roads, Lights) will be carried out as per the company’s schedule.</li>
                <li>All Cash/Bank payments should be deposited in company account only; otherwise, Company is not liable.</li>
                <li>In case of EMI default for 3 consecutive months, Company has right to revise rates or transfer plot.</li>
                <li>Sale deed shall be executed in Favor of the purchaser or his nominees with usual indemnity clauses.</li>
                <li>On cancellation, refund process completes within 90 days as per Company procedure.</li>
                <li>If vendee fails to maintain agreement clauses, booking plot would be canceled without notice.</li>
                <li>Non-Agricultural Land Assessment handled by company. Legal disputes in Darbhanga jurisdiction.</li>
            </ol>
        </div>
    </div>


    <div class="a4-sheet">
        <div class="wm-screen"><img src="../../image/harihomes1-logo.png" class="wm-img"></div>

        <div style="padding-top: 30px; position: relative; z-index: 2;">
            <div class="sig-row">
                <div>
                    <div class="sig-space"></div>MARKETING MEMBER
                </div>
                <div>
                    <div class="sig-space"></div>TEAM HEAD
                </div>
                <div>
                    <div class="sig-space"></div>PROJECT DIRECTOR
                </div>
            </div>
            <div class="sig-row" style="margin-top: 80px;">
                <div style="text-align: left;">
                    <div class="sig-space"></div>_______________________<br>VENDEE
                </div>
                <div style="text-align: right;">
                    <div class="sig-space"></div>_______________________<br>VENDORS
                </div>
            </div>
            <div class="note-box">
                NOTE: - I <?= strtoupper($p['vendee_name']) ?> have Carefully read, understood and agree to this Agreement Before signing it.
            </div>
            <div class="text-center" style="margin-top: 80px;">
                <div class="sig-space"></div>
                <div class="bold" style="font-size: 14pt;">_______________________________________<br>Customer Signature and Date</div>
            </div>
            <div class="sig-row" style="margin-top: 80px;">
                <div style="text-align: left;">
                    <div class="sig-space"></div>_______________________<br>WITNESS 1
                </div>
                <div style="text-align: right;">
                    <div class="sig-space"></div>_______________________<br>WITNESS 2
                </div>
            </div>
        </div>
    </div>

</body>

</html>