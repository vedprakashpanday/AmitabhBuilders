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


$HOA      = $_GET['ledger_input'] ?? null;
$fromDate = $_GET['from_date'] ?? null;
$toDate   = $_GET['to_date'] ?? null;
$person   = $_GET['person'] ?? null; 

/* ================= CLEAN HOA ================= */
if ($HOA === "All Expense" || empty($HOA)) {
    $HOA = null;
}

/* ================= TITLE LOGIC ================= */
$ledgerTitle = "ALL EXPENSE";

if (!empty($HOA)) {
    // Collation added here
    $stmtLedger = $pdo->prepare("
        SELECT ledger_name 
        FROM tbl_ledger 
        WHERE ledger_code COLLATE utf8mb4_general_ci = ?
    ");

    $stmtLedger->execute([$HOA]);
    $ledgerData = $stmtLedger->fetch(PDO::FETCH_ASSOC);

    if ($ledgerData) {
        $ledgerTitle = $ledgerData['ledger_name'];
    }
}

/* ================= MAIN QUERY ================= */

// CASE statement ke andar har sub-query mein COLLATE apply kiya gaya hai
$sql = "
SELECT 
    dv.*,
    tl.ledger_name,

    CASE
        WHEN dv.paid_to COLLATE utf8mb4_general_ci LIKE 'JV/LO%' 
            THEN (SELECT land_owner_name 
                  FROM tbl_landowner 
                  WHERE land_owner_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci 
                  LIMIT 1)

        WHEN dv.paid_to COLLATE utf8mb4_general_ci LIKE 'JV/AG%' 
            THEN (SELECT full_name 
                  FROM agent_regist 
                  WHERE agent_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci 
                  LIMIT 1)

        WHEN dv.paid_to COLLATE utf8mb4_general_ci LIKE 'ABM/%' 
            THEN (SELECT m_name 
                  FROM tbl_regist 
                  WHERE mem_sid COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci 
                  LIMIT 1)

        WHEN dv.paid_to COLLATE utf8mb4_general_ci LIKE 'ABA/%' 
            THEN (SELECT full_name 
                  FROM adm_regist 
                  WHERE member_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci 
                  LIMIT 1)

        WHEN dv.paid_to COLLATE utf8mb4_general_ci LIKE 'JV/VD/%' 
            THEN (SELECT full_name 
                  FROM vendor_regist 
                  WHERE vendor_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci 
                  LIMIT 1)

        WHEN dv.paid_to COLLATE utf8mb4_general_ci LIKE 'CUST%' 
            THEN (SELECT customer_name 
                  FROM customer_details 
                  WHERE customer_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci 
                  LIMIT 1)

        ELSE dv.paid_to
    END AS receiver_name

FROM debit_vouchers dv
LEFT JOIN tbl_ledger tl 
    ON dv.head_of_account COLLATE utf8mb4_general_ci 
       = tl.ledger_code COLLATE utf8mb4_general_ci
";

$where = [];
$params = [];

/* ================= FILTER CONDITIONS ================= */

// 1. HOA Filter
if (!empty($HOA)) {
    $where[] = "dv.head_of_account COLLATE utf8mb4_general_ci = :hoa";
    $params[':hoa'] = $HOA;
}

// 2. PERSON Filter
if (!empty($person)) {
    // Idhar COLLATE ke sath comparison ensure kiya gaya hai
    $where[] = "dv.paid_to COLLATE utf8mb4_general_ci = :person";
    $params[':person'] = trim($person);
}

// 3. DATE Filters
if (!empty($fromDate) && !empty($toDate)) {
    $where[] = "dv.voucher_date BETWEEN :fromDate AND :toDate";
    $params[':fromDate'] = $fromDate;
    $params[':toDate']   = $toDate;
} elseif (!empty($fromDate)) {
    $where[] = "dv.voucher_date >= :fromDate";
    $params[':fromDate'] = $fromDate;
} elseif (!empty($toDate)) {
    $where[] = "dv.voucher_date <= :toDate";
    $params[':toDate']   = $toDate;
}

/* ================= APPLY WHERE ================= */

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY CAST(dv.dv_no AS UNSIGNED) ASC";

/* ================= EXECUTE ================= */
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug Info
// echo "<pre>";
// echo "SQL: " . $sql . "<br>"; 
// echo "Params: "; print_r($params); echo "<br>";
// echo "Rows Found: " . count($rows);
// echo "</pre>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Expense Register - Amitabh Builders</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background:#e9ecef;
    font-family:'Segoe UI',sans-serif;
}

/* A4 PAGE */
.page-container{
    width:210mm;
    /* min-height:297mm; */
    padding:15mm;
    margin:30px auto;
    background:#fff;
    position:relative;
    box-shadow:0 0 15px rgba(0,0,0,0.15);
}

/* WATERMARK */
/* WATERMARK */
.watermark {
    position: fixed; /* 'absolute' ki jagah 'fixed' karein */
    top: 55%;
    left: 50%;
    transform: translate(-50%, -50%); /* Thoda rotate karne se look better aata hai */
    opacity: 0.08;
    z-index: -1; /* Isse table ke peeche rahega */
    pointer-events: none;
    width: 500px;
    text-align: center;
}

.content-wrapper{
    position:relative;
    z-index:2;
}

/* HEADER */
.header-wrap{
    display:flex;
    align-items:center;
    border-bottom:2px solid #000;
    padding-bottom:10px;
    margin-bottom:10px;
}

.header-logo{
    width:20%;
}

.logo-image{
    max-width:120px;
    height:75px;
}

.iso{
    font-size:6px;
    display:block;
    margin-top:5px;
    color:red;
}

.header-text{
    width:80%;
    text-align:center;
}

.company-title{
    font-size:22px;
    font-weight:800;
}

.cin-text{
    font-size:12px;
    font-weight:700;
    margin-bottom:5px;
}

.small-text{
    font-size:11px;
    line-height:1.3;
}

/* SECTION TITLE */
.section-title-wrap{
    text-align:center;
    margin:15px 0;
}

.section-title{
    display:inline-block;
    border:2px solid #000;
    padding:6px 50px;
    border-radius:50px;
    font-weight:800;
    font-size:18px;
}

/* TABLE */
.table-custom{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;   /* important for equal width */
}

.table-custom th,
.table-custom td{
    border:1px solid #000;
    text-align:center;
    vertical-align:middle;
    font-size:10px;
    padding:0;              /* remove extra padding */
    height:30px;            /* 👈 row height increase */
    line-height:30px;       /* 👈 perfect vertical center */
    overflow:hidden;
    word-wrap:break-word;
}

.table-custom thead th{
    background:#8aa7df !important;
    font-weight:700;
}

/* PRINT BUTTON */
.print-btn-fixed{
    position:fixed;
    top:20px;
    right:30px;
    z-index:9999;
}

@media print {
    @page {
        size: A4;
        margin: 10mm; /* Page margins */
    }
   

    html, body {
        width: 210mm;
        height: 297mm;
        background: #fff;
    }

    .page-container {
        width: 100%;
        height: auto;
        margin: 0;
        padding: 0;
        box-shadow: none;
    }

     .watermark {
        display: block !important;
        -webkit-print-color-adjust: exact !important;
    }

    /* 🔵 Sabhi colors ko print me dikhane ke liye */
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
    }

    /* 🔵 Table row height ko 21 rows ke hisaab se adjust kiya (A4 height check) */
    .table-custom th,
    .table-custom td {
        height: 42px !important; /* Is value ko 40-44 ke beech adjust karke perfect fit paayein */
        line-height: normal !important;
        padding: 4px 2px !important;
        font-size: 10px;
        border: 1px solid #000 !important;
    }

    .no-print {
        display: none !important;
    }
    
    tr {
        page-break-inside: avoid;
    }
    .company-title{
    font-size:26px;
    font-weight:800;
}

.header-logo{
    width:15%;
}
}

/* Screen par bhi background color dikhe */
.table-custom thead th {
    background-color: #8aa7df !important;
}
.bg-page-total { background-color: #f2f2f2 !important; }
.bg-grand-total { background-color: #d9edf7 !important; }
</style>
</head>

<body>

<div class="no-print print-btn-fixed">
    <button class="btn btn-dark btn-lg px-4 py-2" onclick="window.print()">
        🖨️ Print Register
    </button>
</div>

<div class="page-container">

    

    <div class="content-wrapper">

        <!-- HEADER -->
        <div class="header-wrap">

            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image" onerror="this.style.display='none'">
                <span class="iso fw-bold">(An ISO 9001:2015 Certified Company)</span>
            </div>

            <div class="header-text">
                <div class="company-title">
                    AMITABH BUILDERS AND DEVELOPERS PVT LTD
                </div>

                <div class="cin-text">
                    CIN NO. : U24299BR2024PTC072712
                </div>

                <div class="small-text">
                    <b>Head Office :</b>
                    1st Floor, Pappu Yadav Building, South of NH-27,
                    Kakarghati Chowk, Bhuskaul, Darbhanga-846007
                </div>

                <div class="small-text">
                    <b>Branch Office :</b>
                    Near Jha Indian Petrol Pump, Mohana Chowk,
                    Jhanjharpur, Madhubani, Pin-847404 (Bihar)
                </div>

                <div class="small-text">
                    Phone : <b>9060218/222/333/666</b> |
                    WhatsApp : <b>9472467007</b> |
                    Website : <b>www.jankivilla.com</b>
                </div>
            </div>

        </div>

        <!-- TITLE -->
        <div class="section-title-wrap">
            <div class="section-title text-uppercase">
                <?= htmlspecialchars($ledgerTitle) ?> REGISTER
            </div>
        </div>

      <?php
$dataRowsPerPage = 20; // Ek page par kitne data rows dikhane hain

$pageCashTotal  = 0;
$pageBankTotal  = 0;
$grandCashTotal = 0;
$grandBankTotal = 0;

$totalRows   = count($rows);
$currentRow  = 0;
$pageRow     = 0;
$serial      = 1;
?>

<div class="watermark">
    <img src="../../image/harihomes1-logo.png" width="550">
</div>

<table class="table-custom">
<colgroup>
    <col style="width:5%;">
    <col style="width:5%;">
    <col style="width:9%;">
    <col style="width:21%;">
    <col style="width:22%;">
    <col style="width:12%;">
    <col style="width:12%;">
    <col style="width:12%;">
</colgroup>

<thead>
<tr style="background-color: #8aa7df !important; -webkit-print-color-adjust: exact;">
    <th rowspan="2">Sl No.</th>
    <th rowspan="2">DV No.</th>
    <th rowspan="2">Date</th>
    <th rowspan="2">Head Of Account</th>
    <th rowspan="2">Receiver Name</th>
    <th colspan="2">EXPENSE</th>
    <th rowspan="2">AUTHORISED SIGN</th>
</tr>
<tr style="background-color: #8aa7df !important; -webkit-print-color-adjust: exact;">
    <th>CASH</th>
    <th>BANK</th>
</tr>
</thead>

<tbody>

<?php foreach ($rows as $row):
    $currentRow++;
    $pageRow++;

    $isCash = strtolower(trim($row['payment_mode'])) === 'cash';
    $amount = (float)$row['amount'];

    if ($isCash) {
        $pageCashTotal  += $amount;
        $grandCashTotal += $amount;
    } else {
        $pageBankTotal  += $amount;
        $grandBankTotal += $amount;
    }
?>

<tr>
    <td><?= $serial++ ?></td>
    <td><?= htmlspecialchars($row['dv_no']) ?></td>
    <td><?= !empty($row['voucher_date']) ? date("d/m/Y", strtotime($row['voucher_date'])) : '' ?></td>
    <td><?= htmlspecialchars($row['ledger_name']) ?></td>
    <td><?= htmlspecialchars($row['receiver_name']) ?></td>
    <td><?= $isCash ? number_format($amount,2) : '-' ?></td>
    <td><?= !$isCash ? number_format($amount,2) : '-' ?></td>
    <td><?= htmlspecialchars($row['cashier_signature']) ?></td>
</tr>

<?php
// ===== PAGE BREAK OR LAST ROW LOGIC =====
if ($pageRow == $dataRowsPerPage || $currentRow == $totalRows):

    // Check: Agar ye last page nahi hai, tabhi blank rows bharein (Bottom tak stretch karne ke liye)
    // Agar ye last page hai, to blank rows skip ho jayengi aur total turant niche aayega
    if ($currentRow < $totalRows) {
        while ($pageRow < $dataRowsPerPage):
?>
        <tr>
            <td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
        </tr>
<?php
            $pageRow++;
        endwhile;
    }
?>

<tr style="font-weight:bold; background-color: #f2f2f2 !important; -webkit-print-color-adjust: exact;">
    <td colspan="5">PAGE TOTAL</td>
    <td><?= number_format($pageCashTotal,2) ?></td>
    <td><?= number_format($pageBankTotal,2) ?></td>
    <td></td>
</tr>

<?php
    // Reset page totals
    $pageCashTotal = 0;
    $pageBankTotal = 0;
    $pageRow = 0;

    // Naya Page Start karein agar data bacha hai
    if ($currentRow < $totalRows):
?>
</tbody>
</table>

<div style="page-break-after:always;"></div>

<div class="watermark">
    <img src="../../image/harihomes1-logo.png" width="550">
</div>

<table class="table-custom" style="margin-top: 20px;">
<colgroup>
    <col style="width:5%;"><col style="width:5%;"><col style="width:9%;">
    <col style="width:21%;"><col style="width:22%;"><col style="width:12%;">
    <col style="width:12%;"><col style="width:12%;">
</colgroup>
<thead>
<tr style="background-color: #8aa7df !important; -webkit-print-color-adjust: exact;">
    <th rowspan="2">Sl No.</th><th rowspan="2">DV No.</th><th rowspan="2">Date</th>
    <th rowspan="2">Head Of Account</th><th rowspan="2">Receiver Name</th>
    <th colspan="2">EXPENSE</th><th rowspan="2">AUTHORISED SIGN</th>
</tr>
<tr style="background-color: #8aa7df !important; -webkit-print-color-adjust: exact;">
    <th>CASH</th><th>BANK</th>
</tr>
</thead>
<tbody>
<?php
    endif;
endif;
endforeach;
?>

<tr style="font-weight:bold; background-color: #d9edf7 !important; -webkit-print-color-adjust: exact;">
    <td colspan="5">GRAND TOTAL</td>
    <td><?= number_format($grandCashTotal,2) ?></td>
    <td><?= number_format($grandBankTotal,2) ?></td>
    <td></td>
</tr>

</tbody>
</table>
    </div>
</div>

</body>
</html>