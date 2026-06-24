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


$filter_receiver = $_POST['print_receiver'] ?? 'All';
$from_date = $_POST['print_from_date'] ?? '';
$to_date = $_POST['print_to_date'] ?? '';

// 🔥 BASE QUERY: Only 'cheque' and is_bounced = 1
$query = "SELECT * FROM tbl_cash_details WHERE payment_mode = 'cheque' AND is_bounced = 1";
$params = [];

// DYNAMIC DATE LOGIC
if (!empty($from_date) && !empty($to_date)) {
    $query .= " AND cash_received_date BETWEEN :from_date AND :to_date";
    $params[':from_date'] = $from_date;
    $params[':to_date'] = $to_date;
} elseif (!empty($from_date) && empty($to_date)) {
    $query .= " AND cash_received_date BETWEEN :from_date AND :current_date";
    $params[':from_date'] = $from_date;
    $params[':current_date'] = date('Y-m-d');
} elseif (empty($from_date) && !empty($to_date)) {
    $query .= " AND cash_received_date <= :to_date";
    $params[':to_date'] = $to_date;
}

if ($filter_receiver !== 'All') {
    $query .= " AND receiver_name = :receiver_name";
    $params[':receiver_name'] = $filter_receiver;
}

$query .= " ORDER BY cash_received_date ASC, id ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 🔥 PAGINATION LOGIC FOR "PAGE TOTAL"
$rows_per_page = 30;
$chunks = array_chunk($records, $rows_per_page);
$total_pages = count($chunks);
$grand_total = 0;
$sn = 1;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bounced Cheque Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
            color: #000;
            padding: 10px;
        }

        /* ===== HEADER STYLING ===== */
        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .header-logo {
            width: 16%;
            text-align: left;
        }

        .header-text {
            width: 84%;
            text-align: center;
        }

        .logo-image {
            width: 7rem;
            height: 54px;
        }

        .company-title {
            font-size: 21px;
            font-weight: 900;
            margin: 0;
        }

        .cin-text {
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .small-text {
            font-size: 11px;
            line-height: 1.3;
        }

        .iso {
            font-size: 6px;
            font-weight: bold;
        }

        /* ===== WATERMARK ===== */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.15;
            pointer-events: none;
            z-index: -1;
        }

        .watermark img {
            width: 70%;
        }

        /* ===== REGISTER TITLE ===== */
        .register-title-container {
            text-align: center;
            margin-top: -15px;
            margin-bottom: 10px;
        }

        .register-title {
            display: inline-block;
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
            border: 2px solid #000;
            padding: 2px 20px;
            border-radius: 20px;
            background: #fff;
        }

        .register-title::before {
            content: '〈 ';
            font-weight: normal;
        }

        .register-title::after {
            content: ' 〉';
            font-weight: normal;
        }

        /* ===== TABLE STYLING ===== */
        .register-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 10px;
        }

        .register-table th,
        .register-table td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
            vertical-align: middle;
        }

        .register-table th {
            font-weight: bold;
            text-transform: uppercase;
            background-color: #f2f2f2;
        }

        .page-total-row {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .grand-total-row {
            background-color: #e9ecef;
            font-weight: 900;
            font-size: 13px;
        }

        /* ===== PRINT STYLING ===== */
        .page-break {
            page-break-after: always;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }

            body {
                background: none;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .company-title {
                font-size: 20px !important;
            }

            .small-text {
                font-size: 10px !important;
            }

            .logo-image {
                width: 6rem !important;
                height: 55px;
            }

            .iso {
                font-size: 6px !important;
            }

            .register-table th {
                background-color: #f2f2f2 !important;
                -webkit-print-color-adjust: exact;
            }

            .page-total-row {
                background-color: #f8f9fa !important;
                -webkit-print-color-adjust: exact;
            }

            .grand-total-row {
                background-color: #e9ecef !important;
                -webkit-print-color-adjust: exact;
                border-top: 3px double #000;
            }

            .text-danger {
                color: #dc3545 !important;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4 py-2 me-2">Print Register</button>
        <button onclick="window.close()" class="btn btn-outline-danger fw-bold px-4 py-2">Close</button>
    </div>

    <?php if ($total_pages > 0): ?>
        <?php foreach ($chunks as $page_index => $chunk): ?>

            <div class="header-wrap">
                <div class="header-logo d-flex flex-column">
                    <img src="../../image/harihomes1-logo.png" class="logo-image">
                    <span class="text-danger iso">(An ISO 9001:2015 Certified Company)</span>
                </div>
                <div class="header-text">
                    <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                    <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                    <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                    <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                    <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                </div>
            </div>

            <div class="register-title-container">
                <div class="register-title">Cheque Bounce Register</div>
                <!-- <div class="text-end" style="font-size: 10px; font-weight: bold; margin-top: -10px;">Page <?= ($page_index + 1) ?> of <?= $total_pages ?></div> -->
            </div>

            <table class="register-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">S.No.</th>
                        <th style="width: 8%;">P.B. No.</th>
                        <th style="width: 20%;">Customer Name</th>
                        <th style="width: 10%;">Receipt<br>No.</th>
                        <th style="width: 12%;">Cheque No.</th>
                        <th style="width: 15%;">Bank Name</th>
                        <th style="width: 10%;">Bounced<br>Amount</th>
                        <th style="width: 10%;">Bounced<br>Date</th>
                        <th style="width: 11%;">Receiver's<br>Bank</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $page_total = 0;
                    foreach ($chunk as $row):
                        $amt = (float)$row['amount'];
                        $page_total += $amt;
                        $grand_total += $amt;
                    ?>
                        <tr>
                            <td><?= $sn++ ?></td>
                            <td style="font-weight: bold;"><?= htmlspecialchars($row['passbook_no'] ?? '-') ?></td>
                            <td style="text-align: left; padding-left: 5px; font-weight: bold;"><?= htmlspecialchars($row['customer_name'] ?? '-') ?></td>
                            <td>-</td>
                            <td style="font-weight: bold; color: #dc3545;"><?= htmlspecialchars($row['cheque_number'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['bank_name'] ?? '-') ?></td>
                            <td style="font-weight: bold; color: #dc3545;"><?= number_format($amt, 2) ?></td>
                            <td><?= !empty($row['cash_received_date']) ? date('d-m-Y', strtotime($row['cash_received_date'])) : '-' ?></td>
                            <td style="font-weight: bold;"><?= htmlspecialchars($row['receivers_bank'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="page-total-row">
                        <td colspan="6" style="text-align: right; padding-right: 10px;">PAGE TOTAL:</td>
                        <td class="text-danger"><?= number_format($page_total, 2) ?></td>
                        <td colspan="2"></td>
                    </tr>

                    <?php if ($page_index == $total_pages - 1): ?>
                        <tr class="grand-total-row">
                            <td colspan="6" style="text-align: right; padding-right: 10px;">GRAND TOTAL:</td>
                            <td class="text-danger"><?= number_format($grand_total, 2) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    <?php endif; ?>
                </tfoot>
            </table>

            <?php if ($page_index < $total_pages - 1): ?>
                <div class="page-break"></div>
            <?php endif; ?>

        <?php endforeach; ?>

    <?php else: ?>
        <div class="header-wrap">
            <div class="header-logo d-flex flex-column">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="text-danger iso">(An ISO 9001:2015 Certified Company)</span>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>
        <div class="register-title-container">
            <div class="register-title">Cheque Bounce Register</div>
        </div>
        <h4 class="text-center text-danger mt-5">No Bounced Cheque Data Found for the Selected Criteria</h4>
    <?php endif; ?>

</body>

</html>