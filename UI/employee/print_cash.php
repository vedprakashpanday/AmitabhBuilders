<?php
// Session and DB connection
session_start();
include_once "connectdb.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Cash Details</title>
    <!-- Sirf Bootstrap ki zarurat hai -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }

        .print-container {
            background-color: white;
            padding: 20px;
            margin: auto;
            max-width: 100%;
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .header-logo {
            width: 20%;
            text-align: left;
        }

        .header-text {
            width: 80%;
            text-align: center;
        }

        .company-title {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }

        .cin-text {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .small-text,
        .-smalltext {
            font-size: 11px;
            line-height: 1.4;
        }

        .logo-image {
            width: 12rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        .table-bordered td,
        .table-bordered th {
            border: 1px solid #000 !important;
            vertical-align: middle;
            padding: 6px !important;
            font-size: 11px;
            word-wrap: break-word;
            /* Text ko line break karega */
        }

        .table-light th {
            background-color: #f0f0f0 !important;
            font-size: 12px;
        }

        /* 🔥 PRINT KE LIYE SPECIFIC CSS 🔥 */
        @media print {
            body {
                background-color: white;
            }

            .print-container {
                padding: 0;
                margin: 0;
                width: 100%;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Ye rule Page ko forcefully Landscape karta hai */
            @page {
                size: A4 landscape;
                margin: 5mm;
                /* Page margins kam kar diye */
            }

            table {
                width: 100% !important;
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            .company-title {
            font-size: 24px;
            font-weight: 700;
            margin: 0;
        }

         .header-text {
            width: 65%;
            text-align: center;
        }

            td,
            th {
                padding: 4px !important;
                font-size: 10px !important;
            }

            /* Print me font chhota hoga */

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="print-container">

        <div class="header-wrap">
            <div class="header-logo d-flex flex-column fw-bold ">
                <img src="../../image/harihomes1-logo.png" class="logo-image" alt="Logo">
                <span class="text-danger ms-4 iso" style="font-size: 8px;">(An ISO 9001:2015 Certified Company)</span>
            </div>

            <div class="header-text">
                <div class="company-title">
                    AMITABH BUILDERS AND DEVELOPERS PVT LTD
                </div>
                <div class="cin-text">
                    CIN NO. : U24299BR2024PTC072712
                </div>
                <div class="-smalltext">
                    <b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007
                </div>
                <div class="small-text">
                    <b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)
                </div>
                <div class="small-text">
                    Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b>
                </div>
            </div>
        </div>

        <h5 class="text-center text-uppercase text-decoration-underline mb-3 mt-2"><b>Cash Details Report</b></h5>

        <table class="table table-bordered text-center align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width: 3%;">#</th>
                    <th style="width: 10%;">PB No.</th>
                    <th style="width: 20%;">Customer & Plot</th>
                    <th style="width: 12%;">Amount</th>
                    <th style="width: 15%;">Mode & Bank</th>
                    <th style="width: 15%;">Bank/UTR Details</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 15%;">Receiver</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // ID check for single or all records
                $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

                if ($id > 0) {
                    $query = "SELECT c.*, a.full_name, t.m_name 
                          FROM tbl_cash_details c 
                          LEFT JOIN adm_regist a ON c.receiver_name COLLATE utf8mb4_general_ci = a.member_id COLLATE utf8mb4_general_ci
                          LEFT JOIN tbl_regist t ON c.receiver_name COLLATE utf8mb4_general_ci = t.mem_sid COLLATE utf8mb4_general_ci
                          WHERE c.id = :id";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute(['id' => $id]);
                } else {
                    $query = "SELECT c.*, a.full_name, t.m_name 
                          FROM tbl_cash_details c 
                          LEFT JOIN adm_regist a ON c.receiver_name COLLATE utf8mb4_general_ci = a.member_id COLLATE utf8mb4_general_ci
                          LEFT JOIN tbl_regist t ON c.receiver_name COLLATE utf8mb4_general_ci = t.mem_sid COLLATE utf8mb4_general_ci
                          ORDER BY c.id DESC LIMIT 500";
                    $stmt = $pdo->query($query);
                }

                $sn = 1;
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $actual_receiver_name = !empty($row['full_name']) ? $row['full_name'] : (!empty($row['m_name']) ? $row['m_name'] : $row['receiver_name']);

                    $details = "-";
                    if ($row['payment_mode'] == 'cheque') {
                        $bounced = $row['is_bounced'] ? " (Bounced)" : "";
                        $details = "Chq: " . htmlspecialchars($row['cheque_number'] ?? '') . "<br><span style='font-size:10px;'>Bank: " . htmlspecialchars($row['bank_name'] ?? '') . " | Dt: " . htmlspecialchars($row['cheque_date'] ?? '') . "</span>" . $bounced;
                    } elseif ($row['payment_mode'] == 'bank_transfer') {
                        $details = htmlspecialchars($row['bank_transfer_type'] ?? '') . "<br>UTR: " . htmlspecialchars($row['utr_number'] ?? '');
                    }

                    $rx_bank = !empty($row['receivers_bank']) ? "<br>To: " . htmlspecialchars($row['receivers_bank']) : "";
                    $fmt_date = !empty($row['cash_received_date']) ? date('d-M-Y', strtotime($row['cash_received_date'])) : '-';

                    echo "<tr>";
                    echo "<td>{$sn}</td>";
                    echo "<td>" . htmlspecialchars($row['passbook_no'] ?? '') . "</td>";
                    echo "<td class='text-start'><b>" . htmlspecialchars($row['customer_name'] ?? '') . "</b><br><span style='font-size:10px;'>Plot: " . htmlspecialchars($row['plot_no'] ?? '') . "</span></td>";
                    echo "<td><b>₹" . htmlspecialchars($row['amount'] ?? '') . "</b></td>";
                    echo "<td><span class='text-uppercase'>" . htmlspecialchars($row['payment_mode'] ?? '') . "</span>" . $rx_bank . "</td>";
                    echo "<td class='text-start'>{$details}</td>";
                    echo "<td>{$fmt_date}</td>";
                    echo "<td><b>" . htmlspecialchars($actual_receiver_name ?? '') . "</b></td>";
                    echo "</tr>";
                    $sn++;
                }
                ?>
            </tbody>
        </table>

        <div class="text-center mt-3 no-print">
            <button class="btn btn-primary" onclick="window.print()">Print Again</button>
            <button class="btn btn-secondary" onclick="window.close()">Close Tab</button>
        </div>

    </div>

</body>

</html>