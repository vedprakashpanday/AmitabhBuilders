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



// echo "<pre>";
// print_r($_GET);
// echo "</pre>";
// exit();


$type = ($_GET['type'] == "JV/126/26") ? "Site Visit 1" : "Site Visit 2";

// URL Parameters se data pakdo
// URL Parameters se data pakdo
$get_type = trim($_GET['type'] ?? '');
$search_pb = trim($_GET['pb'] ?? '');
$search_dv = trim($_GET['dv'] ?? '');
$search_mem_id = trim($_GET['mem_id'] ?? ''); 

// Type ke hisaab se label set karo (Agar HTML me dikhana ho)
if ($get_type === "JV/126/26") {
    $type_label = "Site Visit 1";
} elseif ($get_type === "JV/127/26") {
    $type_label = "Site Visit 2";
} else {
    $type_label = "All Site Visits";
}
// 🔥 DATE FORMAT FIX: User kisi bhi format me date dale, hum use DB ke format (YYYY-MM-DD) me set karenge
$raw_from = trim($_GET['from'] ?? '');
$raw_to = trim($_GET['to'] ?? '');

// str_replace '/' ko '-' banata hai taaki strtotime usey sahi se DD-MM-YYYY samajh sake
$from_date = !empty($raw_from) ? date('Y-m-d', strtotime(str_replace('/', '-', $raw_from))) : '';
$to_date = !empty($raw_to) ? date('Y-m-d', strtotime(str_replace('/', '-', $raw_to))) : '';

$final_data = [];

// --- LOGIC START ---

// 1. Base Query: Pehle saare Debit Vouchers pakdo jisme passbook_no khali na ho
$sql_final = "SELECT passbook_no, dv_no, MAX(cashier_signature) as cashier_signature, MAX(voucher_date) as voucher_date, MAX(amount) as amount, MAX(payment_mode) as payment_mode 
              FROM debit_vouchers 
              WHERE passbook_no != '' AND passbook_no IS NOT NULL";
$params = [];

// 🔥 NAYA LOGIC: head_of_account filter
if ($get_type === 'JV/126/26' || $get_type === 'JV/127/26') {
    $sql_final .= " AND head_of_account = ?";
    $params[] = $get_type;
}
if (!empty($search_pb)) {
    $sql_final .= " AND passbook_no = ?";
    $params[] = $search_pb;
} elseif (!empty($search_dv)) {
    $sql_final .= " AND dv_no = ?";
    $params[] = $search_dv;
} elseif (!empty($search_mem_id)) {
    $sql_final .= " AND paid_to = ?";
    $params[] = $search_mem_id;
}

// 🔥 NAYA: Date Filtering Logic (Ye filter upar wale condition ke saath jud jayega)
if (!empty($from_date) && !empty($to_date)) {
    // Dono dates aayi hain
    $sql_final .= " AND voucher_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
} elseif (!empty($from_date)) {
    // Sirf From date aayi hai, to current date tak ka data lo
    $current_date = date('Y-m-d');
    $sql_final .= " AND voucher_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $current_date;
} elseif (!empty($to_date)) {
    // Sirf To date aayi hai
    $sql_final .= " AND voucher_date <= ?";
    $params[] = $to_date;
}

// 3. GROUP BY karke duplicates hatao aur sort karo
$sql_final .= " GROUP BY passbook_no, dv_no ORDER BY MAX(voucher_date) ASC";

$stmt_final = $pdo->prepare($sql_final);
$stmt_final->execute($params);
$vouchers = $stmt_final->fetchAll(PDO::FETCH_ASSOC);

// Optimization Array: Ek hi passbook ka plot number DB se baar-baar fetch hone se bachane ke liye
$pb_to_plot_cache = [];

foreach ($vouchers as $v) {
    $current_pb = $v['passbook_no'];
    $unit_numbers = "N/A";

    // 4. Check karo agar is passbook_no ka plot number cache me pehle se hai ya nahi
    if (!isset($pb_to_plot_cache[$current_pb])) {
        
        // Receipt Vouchers se Transaction ID nikalo (First matching row)
        $stmt_rv = $pdo->prepare("SELECT transaction_id FROM receipt_vouchers WHERE passbook_no = ? AND transaction_id != '' LIMIT 1");
        $stmt_rv->execute([$current_pb]);
        $tx_id = $stmt_rv->fetchColumn();

        if ($tx_id) {
            // tbl_plots se saare Unit Numbers le aao us Tx ID ke zariye
            $stmt_plots = $pdo->prepare("SELECT unit_number FROM tbl_plots WHERE transaction_id = ?");
            $stmt_plots->execute([$tx_id]);
            $units = $stmt_plots->fetchAll(PDO::FETCH_COLUMN);
            
            if ($units) { 
                $pb_to_plot_cache[$current_pb] = implode(", ", $units); 
            } else {
                $pb_to_plot_cache[$current_pb] = "N/A";
            }
        } else {
            $pb_to_plot_cache[$current_pb] = "N/A";
        }
    }

    // 5. Array se assign kar do
    $unit_numbers = $pb_to_plot_cache[$current_pb];

    // 6. Final array me push kar do (Jo HTML Table me loop hoga)
    $final_data[] = [
        'pb_no' => $current_pb,
        'date' => date('d-M-Y', strtotime($v['voucher_date'])),
        'plot_no' => $unit_numbers,
        'dv_no' => $v['dv_no'],
        'amount' => (float)$v['amount'],
        'mode' => strtolower(trim($v['payment_mode'])),
        'marketing_sign' => $v['cashier_signature']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Site Visit - II Register | Amitabh Builders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            padding: 20px;
        }

        .register-container {
            background: #fff;
            padding: 15px;
            position: relative;
            min-height: 100vh;
            border: 1px solid #ddd;
            width: 210mm;
            /* A4 Width */
            margin: auto;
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
            width: 75%;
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

        /* ===== REGISTER TITLE ===== */
        .register-title-box {
            text-align: center;
            margin: 10px 0;
        }

        .register-title {
            display: inline-block;
            border: 2px solid #000;
            border-radius: 20px;
            padding: 2px 30px;
            font-weight: 900;
            font-size: 18px;
            text-transform: uppercase;
            position: relative;
        }

        .register-title::before,
        .register-title::after {
            content: "✦";
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
        }

        .register-title::before {
            left: 10px;
        }

        .register-title::after {
            right: 10px;
        }

        /* ===== TABLE STYLING ===== */
        .register-table {
            width: 100%;
            border-collapse: collapse;
            z-index: 1;
            position: relative;
        }

        .register-table th,
        .register-table td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            font-size: 11px;
            height: 30px;
            /* Empty rows height */
        }

        .register-table thead th {
            background-color: #f2f2f2 !important;
            font-weight: bold;
            vertical-align: middle;
        }

        /* ===== WATERMARK ===== */
        .watermark {
            position: fixed; /* 🔥 FIX: Ye watermark ko har page par repeat karega */
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%); /* 🔥 FIX: Screen aur page ke bilkul center me set karega */
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.15; /* 🔥 FIX: Ise dull se thoda dark kiya hai (0.06 se 0.15 kar diya) */
            pointer-events: none;
            z-index: 1; /* Table ke text ke piche rakhne ke liye */
        }

        .watermark img {
            width: 95%; /* Agar logo jyada bada/chhota lage to isko 50% ya 60% kar lijiye */
        }

        /* ===== PRINT STYLING ===== */
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }

            body {
                background: none;
                padding: 0;
            }

            .register-container {
                border: none;
                width: 100%;
                margin: 0;
                padding: 0;
            }

            .no-print {
                display: none;
            }

            .register-table thead th {
                background-color: #f2f2f2 !important;
                -webkit-print-color-adjust: exact;
            }

            .company-title {
                font-size: 21px;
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

            tfoot {
                display: table-footer-group;
            }

            tr {
                page-break-inside: avoid;
            }

            .page-total-row {
                background-color: #f8f9fa !important;
                font-weight: bold;
                border-top: 2px solid #000;
            }

            .grand-total-row {
                background-color: #eee !important;
                font-weight: 900;
                font-size: 13px;
                border-top: 3px double #000;
            }
        }
    </style>
</head>

<body>

    <div class="text-center no-print mb-3">
        <button onclick="window.print()" class="btn btn-primary">Print Register</button>
    </div>

    <div class="register-container">
        <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>

        <div class="header-wrap">
            <div class="header-logo d-flex flex-column">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="text-danger  iso">(An ISO 9001:2015 Certified Company)</span>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="register-title-box">
            <div class="register-title"><?= $type ?> REGISTER</div>
        </div>

        <table class="register-table" id="printableTable">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 8%;">PASS BOOK NO.</th>
                    <th rowspan="2" style="width: 10%;">DATE</th>
                    <th rowspan="2" style="width: 8%;">PLOT NO.</th>
                    <th rowspan="2" style="width: 8%;">EXTENT</th>
                    <th rowspan="2" style="width: 12%;">DEBIT VOUCHER NO.</th>
                    <th colspan="2">AMOUNT</th>
                    <th rowspan="2" style="width: 12%;">MARKETING SIGN.</th>
                    <th rowspan="2" style="width: 12%;">AUTHORISED SIGN.</th>
                </tr>
                <tr>
                    <th style="width: 10%;">CASH</th>
                    <th style="width: 10%;">BANK</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                </tbody>
        </table>
    </div>

     </div>
            <a href="#" target="_blank">
                </a>
                 <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
                <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
                <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
                <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

                <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
                <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
                <script src="../resources/vendors/select2/select2.min.js"></script>
                <script src="../resources/vendors/chart.js/Chart.min.js"></script>
                <script src="../resources/vendors/datatables.net/jquery.dataTables.js"></script>
                <script src="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.js"></script>
                <script src="../resources/js/dataTables.select.min.js"></script>
                <script src="../resources/js/custom.js"></script>
                <script src="../resources/vendors/moment/moment.min.js"></script>
                <script src="../resources/vendors/fullcalendar/fullcalendar.min.js"></script>

                <script src="../resources/js/off-canvas.js"></script>
                <script src="../resources/js/hoverable-collapse.js"></script>
                <script src="../resources/js/template.js"></script>
                <script src="../resources/js/settings.js"></script>
                <script src="../resources/js/todolist.js"></script>

                <script src="../resources/js/calendar.js"></script>
                <script src="../resources/js/tabs.js"></script>

                <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
                <script src="../resources/js/dashboard.js"></script>
                <script src="../resources/js/Chart.roundedBarCharts.js"></script>
                <script src="../resources/js/file-upload.js"></script>
                <script src="../resources/js/typeahead.js"></script>
                <script src="../resources/js/select2.js"></script>
                <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
                <script src="../resources/vendors/quill/quill.min.js"></script>
                <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
                <script src="../resources/js/editorDemo.js"></script>

                <script src="../resources/js/data-table.js"></script>



<script>
const data = <?= json_encode($final_data) ?>;

// 🔥 Naya Logic: Har page par maximum kitni rows dikhani hain
const MAX_DATA_ROWS_PER_PAGE = 26; 

function renderTable() {
    const container = document.getElementById('tableBody');
    if (data.length === 0) {
        container.innerHTML = `<tr><td colspan="9" class="text-center py-4 fw-bold text-muted">--- NO DOCUMENT AVAILABLE ---</td></tr>`;
        return;
    }

    let currentPageTotalCash = 0;
    let currentPageTotalBank = 0;
    let grandTotalCash = 0;
    let grandTotalBank = 0;
    
    let currentRowCount = 0;

    data.forEach((row, index) => {
        const cashAmt = (row.mode === 'cash') ? parseFloat(row.amount) : 0;
        const bankAmt = (row.mode !== 'cash') ? parseFloat(row.amount) : 0;
        
        currentPageTotalCash += cashAmt;
        currentPageTotalBank += bankAmt;
        grandTotalCash += cashAmt;
        grandTotalBank += bankAmt;

        const trHtml = `
            <tr>
                <td>${row.pb_no}</td>
                <td>${row.date}</td>
                <td>${row.plot_no}</td>
                <td></td>
                <td>${row.dv_no}</td>
                <td>${cashAmt > 0 ? cashAmt.toFixed(2) : ''}</td>
                <td>${bankAmt > 0 ? bankAmt.toFixed(2) : ''}</td>
                <td></td>
                <td>${row.marketing_sign}</td>
            </tr>`;
        
        container.insertAdjacentHTML('beforeend', trHtml);
        currentRowCount++;

        // 🔥 LOGIC: Agar page bhar gaya (26 data rows) aur abhi aur data bacha hai
        if (currentRowCount === MAX_DATA_ROWS_PER_PAGE && index < data.length - 1) {
            const pageTotalHtml = `
                <tr class="page-total-row">
                    <td colspan="5" class="text-end" style="font-weight:900;color:green;">PAGE TOTAL:</td>
                    <td>${currentPageTotalCash.toFixed(2)}</td>
                    <td>${currentPageTotalBank.toFixed(2)}</td>
                    <td colspan="2"></td>
                </tr>
                <tr style="border:0;"><td colspan="9" style="border:0; page-break-after: always; height:1px; padding:0;"></td></tr>
            `;
            container.insertAdjacentHTML('beforeend', pageTotalHtml);
            
            // Reset agle page ke liye
            currentRowCount = 0; 
            currentPageTotalCash = 0;
            currentPageTotalBank = 0;
        }

        // 🔥 LOGIC: Aakhiri data row aane par.
        if (index === data.length - 1) {
            
            // 🔥 NAYA FIX: Yahan se "empty rows needed" wala loop hata diya gaya hai.
            // Ab jitna data hoga, sirf utni hi rows banengi.

            // Phir PAGE TOTAL aur GRAND TOTAL lagao
            const finalHtml = `
                <tr class="page-total-row">
                    <td colspan="5" class="text-end" style="font-weight:900;color:green;">PAGE TOTAL:</td>
                    <td>${currentPageTotalCash.toFixed(2)}</td>
                    <td>${currentPageTotalBank.toFixed(2)}</td>
                    <td colspan="2"></td>
                </tr>
                <tr class="grand-total-row">
                    <td colspan="5" class="text-end" style="font-size:14px;font-weight:900;color:#000;">GRAND TOTAL:</td>
                    <td style="font-size:14px; font-weight:900;">${grandTotalCash.toFixed(2)}</td>
                    <td style="font-size:14px; font-weight:900;">${grandTotalBank.toFixed(2)}</td>
                    <td colspan="2"></td>
                </tr>
            `;
            container.insertAdjacentHTML('beforeend', finalHtml);
        }
    });
}

window.onload = renderTable;
</script>
</body>
</html>