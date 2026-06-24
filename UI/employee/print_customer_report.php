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


// 1. Get Parameters from URL
$customer_id = $_GET['customer_id'] ?? '';
$passbook_no = $_GET['passbook_no'] ?? '';
$date_from   = $_GET['date_from'] ?? '';
$date_to     = $_GET['date_to'] ?? '';

// 2. Fetch Customer Details
$stmt_cust = $pdo->prepare("SELECT * FROM customer_details WHERE customer_id = ?");
$stmt_cust->execute([$customer_id]);
$customer = $stmt_cust->fetch(PDO::FETCH_ASSOC) ?: [];

// 3. Fetch Transaction & Plot/Sales Details using Passbook No
$txn_id = '';
$net_amount = 0;
$sales_data = [];

if ($passbook_no) {
    // Pehle receipt se transaction_id nikalenge
    $stmt_txn = $pdo->prepare("SELECT transaction_id FROM receipt_vouchers WHERE passbook_no = ? LIMIT 1");
    $stmt_txn->execute([$passbook_no]);
    $txn_id = $stmt_txn->fetchColumn();

    if ($txn_id) {
        // Query me 'p.dimension' ki jagah 'p.plot_data' fetch karenge
        $stmt_sale = $pdo->prepare("
            SELECT s.*, p.unit_number as plot_id, p.actual_sqft, p.plot_data 
            FROM tbl_sales s 
            LEFT JOIN tbl_plots p ON s.plot_id = p.id 
            WHERE s.transaction_id = ? LIMIT 1
        ");
        $stmt_sale->execute([$txn_id]);
        $sales_data = $stmt_sale->fetch(PDO::FETCH_ASSOC) ?: [];
        $net_amount = (float)($sales_data['net_amount'] ?? 0);

        // JSON Data me se Length aur Width nikal kar 'dimension' banayenge
        $sales_data['dimension'] = ''; // Default empty

        if (!empty($sales_data['plot_data'])) {
            $plot_json = json_decode($sales_data['plot_data'], true); // JSON ko array me convert kiya

            if (is_array($plot_json)) {
                $length = $plot_json['length'] ?? '';
                $width  = $plot_json['width'] ?? '';

                // Dono mil gaye toh 'Length x Width' ke format me save kardo
                if ($length != '' && $width != '') {
                    $sales_data['dimension'] = $length . ' x ' . $width;
                } elseif ($length != '') {
                    $sales_data['dimension'] = $length;
                } elseif ($width != '') {
                    $sales_data['dimension'] = $width;
                }
            }
        }
    }
}

// 4. Fetch Hierarchy from tbl_comission_amount (JSON Parsing)
$hierarchy = array_fill_keys(['S.E.', 'S.S.E.', 'A.M.O.', 'M.O.', 'A.M.M.', 'M.M.', 'C.M.M.', 'A.G.M.', 'D.G.M.', 'G.M.', 'M.D.'], '');

if ($passbook_no) {
    // Sirf json_data mein search karenge
    $stmt_comm = $pdo->prepare("SELECT json_data FROM tbl_comission_amount WHERE json_data LIKE ?");
    $stmt_comm->execute(["%$passbook_no%"]);

    // Multiples rows ho sakti hain, isliye while loop lagaya
    while ($comm_row = $stmt_comm->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($comm_row['json_data'])) {
            $json = json_decode($comm_row['json_data'], true);

            if (is_array($json)) {
                foreach ($json as $item) {
                    // EXACT MATCH CHECK: Ensure it's the exact passbook number
                    if (isset($item['pb_no']) && trim($item['pb_no']) === $passbook_no) {

                        // Check if designation and member_id exist
                        if (isset($item['designation']) && isset($item['member_id'])) {

                            $raw_desig = trim($item['designation']);
                            $short_desig = "";

                            // Brackets () ke andar ka text nikalne ke liye Regex
                            if (preg_match('/\((.*?)\)/', $raw_desig, $matches)) {
                                $short_desig = strtoupper(trim($matches[1])); // Result: "M.D."
                            } else {
                                // Agar bracket nahi hai, to direct use karlo
                                $short_desig = strtoupper($raw_desig);
                            }

                            // Agar designation hamare predefined array me hai, to uski ID set kardo
                            if (array_key_exists($short_desig, $hierarchy)) {
                                $hierarchy[$short_desig] = trim($item['member_id']);
                            }
                        }
                    }
                }
            }
        }
    }
}

// NAYA CODE: tbl_regist se member ka naam (m_name) nikalne ke liye
$stmt_name = $pdo->prepare("SELECT m_name FROM tbl_regist WHERE mem_sid = ? LIMIT 1");

foreach ($hierarchy as $deg => $mem_id) {
    if (!empty($mem_id)) {
        $stmt_name->execute([$mem_id]);
        $m_name = $stmt_name->fetchColumn();
        
        if ($m_name) {
            // Agar naam mil gaya, toh usko 'm_name <br> member_id' format mein set kar do
            $hierarchy[$deg] = htmlspecialchars($m_name) . "<br>" . htmlspecialchars($mem_id);
        }
    }
}
// 5. Fetch Ledger Entries (Receipts & Debits)
$ledger = [];

if ($passbook_no) {
    // Params setup for Date Filters
    $params_rcpt = [$passbook_no];
    $params_debt = [$passbook_no];

    $date_sql_rcpt = "";
    $date_sql_debt = "";

    if (!empty($date_from) && !empty($date_to)) {
        $date_sql_rcpt = " AND voucher_date BETWEEN ? AND ?";
        $date_sql_debt = " AND voucher_date BETWEEN ? AND ?";
        array_push($params_rcpt, $date_from, $date_to);
        array_push($params_debt, $date_from, $date_to);
    }

   // Fetch Receipts (Credits) - EXCLUDING 'Admission' fees
    // NAYA: 'company_bank' column query me add kiya gaya hai
    $stmt_r = $pdo->prepare("
        SELECT voucher_date, enr_receipt_no as ref_no, payment_mode, company_bank, actual_paid as amount, 'Credit' as type 
        FROM receipt_vouchers 
        WHERE passbook_no = ? 
        AND cb_settled_status = 0 
        AND fees_type != 'Admission' 
        $date_sql_rcpt
    ");
    $stmt_r->execute($params_rcpt);
    while ($r = $stmt_r->fetch(PDO::FETCH_ASSOC)) {
        $ledger[] = $r;
    }

    // Fetch Debits (Debits)
    // NAYA: Match karne ke liye isme bhi blank 'company_bank' add kiya gaya hai
    $stmt_d = $pdo->prepare("
        SELECT voucher_date, dv_no as ref_no, payment_mode, 'bank_name' as company_bank, amount, 'Debit' as type 
        FROM debit_vouchers 
        WHERE passbook_no = ? 
        $date_sql_debt
    ");
    $stmt_d->execute($params_debt);
    while ($d = $stmt_d->fetch(PDO::FETCH_ASSOC)) {
        $ledger[] = $d;
    }

    // Sort Ledger by Date
    usort($ledger, function ($a, $b) {
        return strtotime($a['voucher_date']) - strtotime($b['voucher_date']);
    });
}
// Function to split amount into Rs and Ps
function splitAmount($amt)
{
    $rs = floor($amt);
    $ps = str_pad(round(($amt - $rs) * 100), 2, '0', STR_PAD_RIGHT);
    return ['rs' => $rs, 'ps' => $ps];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Passbook - <?= htmlspecialchars($passbook_no) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: #525659;
            margin: 0;
            padding: 20px;
        }

        .page-container {
            width: 210mm;
            min-height: 297mm;
            background: #fff;
            margin: 0 auto;
            padding: 10mm;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
            position: relative;
            box-sizing: border-box;
        }

        /* 🔥 NEW HEADER STYLING INCORPORATED 🔥 */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 5px;
        }

        .header-logo {
            width: 25%;
            text-align: left;
        }

        .logo-image {
            width: 110px;
        }

        .iso {
            font-size: 8px;
            display: block;
            margin-top: 3px;
        }

        .header-text {
            width: 75%;
            text-align: center;
        }

        .company-title {
            font-size: 19px;
            font-weight: 900;
            margin: 0;
            color: #000000 !important;
        }

        .cin-text {
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .small-text {
            font-size: 9px;
            line-height: 1.3;
        }

        /* Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.15;
            width: 70%;
            z-index: 1;
            pointer-events: none;
        }

        .content-wrapper {
            position: relative;
            z-index: 2;
        }

        /* Common Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 15px;
            page-break-inside: avoid;
        }

        th, td {
            border: 1px solid #000;
            padding: 5px;
        }

        .input-title {
            display: block;
            font-size: 9px;
            font-weight: bold;
            color: #555;
            border-bottom: 1px solid #eee;
            margin-bottom: 3px;
        }

        /* Form Tables */
        .form-table td {
            height: 35px;
            vertical-align: top;
        }

        .info-table td {
            border: none;
            padding: 3px 0;
            font-size: 12px;
        }

        .info-table .border-bottom-line {
            border-bottom: 1px solid #000;
            display: inline-block;
            width: 100%;
            min-height: 16px;
            font-weight: bold;
        }

        /* Ledger Table */
        .ledger-table th {
            background: #2b3a6b;
            color: #fff;
            text-align: center;
            font-size: 10px;
            border: 1px solid #fff;
        }

        .ledger-table td {
            text-align: right;
            height: 25px;
        }

        .ledger-table td.center {
            text-align: center;
        }

        .ledger-table td.left {
            text-align: left;
        }

        .sub-th {
            display: flex;
            width: 100%;
        }

        .sub-th div {
            flex: 1;
            text-align: center;
            border-right: 1px solid #fff;
        }

        .sub-th div:last-child {
            border-right: none;
        }

        .btn-print {
            display: block;
            width: 200px;
            margin: 20px auto;
            padding: 10px;
            background: #28a745;
            color: #fff;
            text-align: center;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            border: none;
            font-size: 16px;
        }

        /* Hierarchy Table */
        .hierarchy-table th {
            background: #3b2c58;
            color: #fff;
            text-align: center;
            font-size: 9px;
        }

        .hierarchy-table td {
            text-align: center;
            height: 25px;
            font-weight: bold;
        }

        /* 🔥 A5 Print Media Queries (From User) 🔥 */
        @media print {
            body, html {
                background: #fff;
                padding: 0;
                margin: 0;
                height: 100%;
            }

            .page-container {
                box-shadow: none;
                width: 100%;
                max-width: 100%;
                padding: 5mm;
                margin: 0;
                page-break-after: avoid;
            }

            .page-container + .page-container {
                page-break-before: always;
            }

            .btn-print, .no-print {
                display: none !important;
            }

            .iso { font-size: 7px; }
            .company-title { font-size: 16px !important; color: #000 !important; }
            .small-text { font-size: 8px !important; }
            .logo-image { width: 90px !important; }

            @page {
                size: A5 landscape;
                margin: 5mm;
            }

            .report-table th, table th { font-size: 9px !important; padding: 2px !important; }
            .report-table td, table td { font-size: 8px !important; padding: 2px !important; }

            table { page-break-inside: avoid; margin-bottom: 0; }
            tr { page-break-inside: avoid; page-break-after: auto; }

            * {
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
    </style>
</head>

<body>

    <button onclick="window.print()" class="btn-print">🖨️ Print Passbook</button>

    <div class="page-container">

        <div class="watermark">
            <img src="../../image/harihomes1-logo.png" alt="Watermark" />
        </div>

        <div class="content-wrapper">
            
            <div class="header-wrap">
                <div class="header-logo d-flex flex-column fw-bold">
                    <img src="../../image/harihomes1-logo.png" class="logo-image" alt="Logo">
                    <span class="text-danger iso">(An ISO 9001:2015 Certified)</span>
                </div>

                <div class="header-text">
                    <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                    <div class="cin-text">CIN NO. : U43299BR2024PTC072712</div>

                    <div class="small-text">
                        <b>H.O. :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007<br>
                        <b>B.O. :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani-847404<br>
                        <b>Ph:</b> 9060218-222/333/666 | <b>WA:</b> 9472467007 | <b>Web:</b> www.jankivilla.com
                    </div>
                </div>
            </div>

            <table class="form-table">
                <tr>
                    <td width="15%"><span class="input-title">Project Name</span><?= $sales_data['project_name'] ?? '' ?></td>
                    <td width="15%"><span class="input-title">Pass Book No.</span><b><?= htmlspecialchars($passbook_no) ?></b></td>
                    <td width="15%"><span class="input-title">Date of Booking</span><?= isset($sales_data['booking_date']) ? date('d-m-Y', strtotime($sales_data['booking_date'])) : '' ?></td>
                    <td width="15%"><span class="input-title">Unit / Plot No.</span><?= $sales_data['plot_no'] ?? '' ?></td>
                    <td width="13%"><span class="input-title">Carpet Area (Sq.Ft.)</span></td>
                    <td width="13%"><span class="input-title">Built Up Area (Sq.Ft.)</span></td>
                    <td width="14%"><span class="input-title">Land Area (Sq.Ft.)</span><?= $sales_data['plot_area'] ?? '' ?></td>
                </tr>
                <tr>
                    <td><span class="input-title">Extent (Sq. Ft.)</span></td>
                    <td><span class="input-title">Dimension (LxW)</span><?= $sales_data['dimension'] ?? '' ?></td>
                    <td><span class="input-title">Booking Rate (Sq. Ft.)</span></td>
                    <td><span class="input-title">Prem. Charge (Sq. Ft.)</span></td>
                    <td><span class="input-title">Corner Charge (Sq. Ft.)</span></td>
                    <td><span class="input-title">Offer/Discount (Sq. Ft.)</span></td>
                    <td><span class="input-title">Other Charges</span></td>
                </tr>
            </table>

            <table class="info-table" style="width: 100%; margin-bottom: 20px;">
                <tr>
                    <td width="15%">Customer Name :</td>
                    <td width="60%"><span class="border-bottom-line"><?= htmlspecialchars($customer['customer_name'] ?? '') ?></span></td>
                    <td width="5%"></td>
                    <td width="20%" style="border: 1px solid #000; padding: 5px;">
                        <span class="input-title">Final Rate (Sq. Ft.)</span><br>
                    </td>
                </tr>
                <tr>
                    <td>S/o, D/o, W/o :</td>
                    <td><span class="border-bottom-line"><?= htmlspecialchars($customer['so_do_wo'] ?? '') ?></span></td>
                    <td></td>
                    <td style="border: 1px solid #000; padding: 5px;">
                        <span class="input-title">Cost of Unit/Plot</span>
                        <b>₹ <?= number_format($net_amount, 2) ?></b>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <table class="info-table" style="margin: 0;">
                            <tr>
                                <td width="12%">Date of Birth :</td>
                                <td width="25%"><span class="border-bottom-line"><?= isset($customer['dob']) ? date('d-m-Y', strtotime($customer['dob'])) : '' ?></span></td>
                                <td width="6%">Mob. :</td>
                                <td width="25%"><span class="border-bottom-line"><?= htmlspecialchars($customer['customer_mobile'] ?? '') ?></span></td>
                                <td width="8%">Alt. Mob. :</td>
                                <td width="24%"><span class="border-bottom-line"><?= htmlspecialchars($customer['alternate_mobile'] ?? '') ?></span></td>
                            </tr>
                        </table>
                    </td>
                    <td></td>
                    <td style="border: 1px solid #000; padding: 5px;">
                        <span class="input-title">Date of Registry</span><br>
                    </td>
                </tr>
                <tr>
                    <td>Address :</td>
                    <td><span class="border-bottom-line"><?= htmlspecialchars($customer['address'] ?? '') ?></span></td>
                    <td></td>
                    <td style="border: 1px solid #000; padding: 5px;">
                        <span class="input-title">Deed No.</span><br>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <table class="info-table" style="margin: 0;">
                            <tr>
                                <td width="80%"></td>
                                <td width="8%">PIN Code :</td>
                                <td width="12%"><span class="border-bottom-line"><?= htmlspecialchars($customer['pincode'] ?? '') ?></span></td>
                            </tr>
                        </table>
                    </td>
                    <td></td>
                    <td style="border: 1px solid #000; padding: 5px;">
                        <span class="input-title">Link Deed No.</span><br>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <table class="info-table" style="margin: 0;">
                            <tr>
                                <td width="15%">Agreement No. :</td>
                                <td width="30%"><span class="border-bottom-line"></span></td>
                                <td width="15%">Agreement Date :</td>
                                <td width="40%"><span class="border-bottom-line"></span></td>
                            </tr>
                        </table>
                    </td>
                    <td></td>
                    <td style="border: 1px solid #000; padding: 5px;">
                        <span class="input-title">Dispatch Date</span><br>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <table class="info-table" style="margin: 0;">
                            <tr>
                                <td width="10%">Khata No. :</td>
                                <td width="20%"><span class="border-bottom-line"></span></td>
                                <td width="10%">Khesra No. :</td>
                                <td width="20%"><span class="border-bottom-line"></span></td>
                                <td width="8%">Rakwa :</td>
                                <td width="32%"><span class="border-bottom-line"></span></td>
                            </tr>
                        </table>
                    </td>
                    <td colspan="2"></td>
                </tr>
                <tr>
                    <td>Remarks :</td>
                    <td colspan="3"><span class="border-bottom-line"></span></td>
                </tr>
            </table>

            <table class="hierarchy-table col-12">
                <tr>
                    <?php foreach ($hierarchy as $deg => $id): ?>
                        <th><?= $deg ?></th>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <?php foreach ($hierarchy as $deg => $id): ?>
                        <td><?= $id ?></td>
                    <?php endforeach; ?>
                </tr>
            </table>

            <div style="background: #b13333; color: white; text-align: center; font-weight: bold; padding: 5px; border-radius: 20px; width: 300px; margin: 0 auto -1px auto; position: relative; z-index: 5;">
                CUSTOMER PAYMENT DETAILS
            </div>

            <table class="ledger-table">
                <tr>
                    <th rowspan="2" width="10%">Receipt<br>Date</th>
                    <th rowspan="2" width="12%">Receipt<br>No.</th>
                    <th colspan="2" width="15%">Particulars</th>
                    <th colspan="2" width="15%">CREDIT</th>
                    <th colspan="2" width="15%">DEBIT</th>
                    <th rowspan="2" width="10%">DEBIT<br>NOTE</th>
                    <th colspan="2" width="15%">BALANCE</th>
                    <th rowspan="2" width="8%">Authorised<br>Sign.</th>
                </tr>
                <tr>
                    <th>Cash</th>
                    <th>Bank</th>
                    <th>Rs.</th>
                    <th>Ps.</th>
                    <th>Rs.</th>
                    <th>Ps.</th>
                    <th>Rs.</th>
                    <th>Ps.</th>
                </tr>

             <?php
                // NAYA: Balance ab 0 se start hoga cumulative sum ke liye
                $running_balance = 0; 

                // (Puraana Opening Balance wala IF block hata diya gaya hai)

                // 2. Loop through Ledger Entries
                foreach ($ledger as $l) {
                    $date = date('d-m-Y', strtotime($l['voucher_date']));
                    $ref = htmlspecialchars($l['ref_no']);
                    
                    $is_cash = (strtolower($l['payment_mode']) === 'cash') ? '✔' : '';
                    
                    // NAYA: Bank name lane ka logic
                    $is_bank = '';
                    if (strtolower($l['payment_mode']) !== 'cash') {
                        // Agar company_bank me naam hai toh wo dikhega, warna default tick (✔)
                        $is_bank = !empty($l['company_bank']) ? htmlspecialchars($l['company_bank']) : '✔';
                    }

                    $cr_rs = $cr_ps = $dr_rs = $dr_ps = '';
                    $note = '-';

                    if ($l['type'] === 'Credit') {
                        // Customer Pays -> Balance me amount JUDEGA (Cumulative Sum)
                        $running_balance += (float)$l['amount'];
                        
                        $amt_split = splitAmount($l['amount']);
                        $cr_rs = $amt_split['rs'];
                        $cr_ps = $amt_split['ps'];
                    } else {
                        // Company Refunds/Debits -> Balance se GHEATEGA
                        $running_balance -= (float)$l['amount'];
                        
                        $amt_split = splitAmount($l['amount']);
                        $dr_rs = $amt_split['rs'];
                        $dr_ps = $amt_split['ps'];
                        $note = 'DBT';
                    }

                    // Format running balance
                    $bal_split = splitAmount($running_balance);

                    echo "<tr>
                            <td class='center'>{$date}</td>
                            <td class='center'>{$ref}</td>
                            <td class='center'><b>{$is_cash}</b></td>
                            <td class='center' style='font-size:8px; line-height:1.1;'><b>{$is_bank}</b></td>
                            <td>{$cr_rs}</td><td class='center'>{$cr_ps}</td>
                            <td>{$dr_rs}</td><td class='center'>{$dr_ps}</td>
                            <td class='center'>{$note}</td>
                            <td><b>{$bal_split['rs']}</b></td><td class='center'><b>{$bal_split['ps']}</b></td>
                            <td></td>
                          </tr>";
                }

                // Print empty rows to fill the page layout
                $rows_printed = count($ledger);
                $empty_rows_needed = 20 - $rows_printed;

                for ($i = 0; $i < $empty_rows_needed; $i++) {
                    echo "<tr>
                            <td></td><td></td><td></td><td></td><td></td><td></td>
                            <td></td><td></td><td></td><td></td><td></td><td></td>
                          </tr>";
                }
                ?>
            </table>
        </div>
    </div>
</body>

</html>