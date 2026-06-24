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


$id = $_GET['id'] ?? '';
if (!$id) die('Invalid ID');

$stmt = $pdo->prepare("
    SELECT
        cs.*,

        ar.full_name,
        ar.designation,
        ar.designations,
        ar.member_id,
        ar.doj,

        bd.bank_name,
        bd.account_no,
        bd.ifsc_code,
        bd.branch,

        -- latest ACTIVE advance only
        ea.debit_voucher_number,
        ea.cut        AS adv_cut,
        ea.total_recover,
        ea.total_due,
        ea.adv_amount

    FROM calc_salary cs
    INNER JOIN adm_regist ar ON ar.member_id = cs.staff_id
    LEFT JOIN tbl_bank_details bd ON bd.member_id = cs.staff_id

    LEFT JOIN emp_advance ea 
        ON ea.id = (
            SELECT id
            FROM emp_advance
            WHERE emp_id = cs.staff_id
              AND advance_status IN ('PENDING','RUNNING')
            ORDER BY adv_date DESC, id DESC
            LIMIT 1
        )

    WHERE cs.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$sponsor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sponsor) die('Record not found');

$absent    = (int)($sponsor['absent'] ?? 0);
$half_day  = (float)($sponsor['half_day'] ?? 0);
$overtime  = (float)($sponsor['overtime'] ?? 0);
$fine_days = (float)($sponsor['fine_days'] ?? 0);





$paidDays = 30 - (($absent > 1 ? $absent - 1 : 0) + ($half_day * 0.5)) + $overtime;
$paidDays = min(30, max(0, $paidDays));

$total_leave = max(
    0,
    ($absent - (1 + $overtime)) + ($half_day * 0.5) + $fine_days
);

$act_salary = (float)$sponsor['actual_salary'];
$perday_salary = $act_salary / 30;


$basic_pay = $act_salary * 0.40;
$hra       = $basic_pay * 0.20;
$da        = $basic_pay * 0.20;
$ma        = $basic_pay * 0.20;
$oa        = $act_salary  - ($basic_pay + $hra + $da + $ma);
$ta= (float)($sponsor['ta'] ?? 0);
$pf    = (float)($sponsor['pf'] ?? 0);
$esi   = (float)($sponsor['esi'] ?? 0);
$other_deduction = (float)($sponsor['other_deduction'] ?? 0);

$loanamount = (float)($sponsor['adv_amount'] ?? 0);
$totalloan  = (float)($sponsor['total_due'] ?? 0);

$gross_cut = $pf + $esi + $other_deduction + (float)($sponsor['adv_cut'] ?? 0);

$total_cut = $act_salary - (float)$sponsor['paid_salary'];
?>





<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Salary Slip Full Entry Form</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container my-4">
<div class="card shadow">
<div class="card-header bg-primary text-white">
<h5 class="mb-0">Salary Slip – Complete Entry Form</h5>
</div>

<div class="card-body">
<form action="generatesalary.php" method="get">

<!-- EMPLOYEE DETAILS -->
<h6 class="text-primary">Employee Details</h6>



<div class="row">
<div class="col-md-3 mb-2">
<label>Employee Code</label>
<input type="text" name="emp_code" class="form-control" value="<?= $sponsor['staff_id'] ?>" readonly>
</div>
<div class="col-md-3 mb-2">
<label>Employee Name</label>
<input type="text" name="emp_name" class="form-control" value="<?= $sponsor['full_name'] ?>" required>
</div>
<div class="col-md-3 mb-2">
<label>Date of Joining</label>
<input type="date" name="doj" class="form-control" value="<?= $sponsor['doj'] ?? '-' ?>">
</div>
<div class="col-md-3 mb-2">
<label>Service</label>
<input type="text" name="service" class="form-control" value="<?= $sponsor['service'] ?? '-' ?>">
</div>
</div>

<div class="row">
<div class="col-md-3 mb-2">
<label>Designation</label>
<input type="text" name="designation" class="form-control"
value="<?= htmlspecialchars(json_decode($sponsor['designations'], true)[0]['designation'] ?? '-') ?>">
</div>
<div class="col-md-3 mb-2">
<label>Branch</label>
<input type="text" name="branch" class="form-control" value="<?= $sponsor['o_branch'] ?? '-' ?>">
</div>
</div>

<hr>

<!-- BANK DETAILS -->
<h6 class="text-primary">Bank Details</h6>
<div class="row">
<div class="col-md-3 mb-2">
<label>Bank Name</label>
<input type="text" name="bank_name" class="form-control" value="<?= $sponsor['bank_name'] ?? null ?>">
</div>
<div class="col-md-3 mb-2">
<label>Account No</label>
<input type="text" name="account_no" class="form-control" value="<?= $sponsor['account_no'] ?? null ?>">
</div>
<div class="col-md-3 mb-2">
<label>IFSC</label>
<input type="text" name="ifsc" class="form-control" value="<?= $sponsor['ifsc_code'] ?? null ?>">
</div>
<div class="col-md-3 mb-2">
<label>Bank Branch</label>
<input type="text" name="bank_branch" class="form-control" value="<?= $sponsor['branch'] ?? null ?>">
</div>
</div>

<hr>

<!-- ATTENDANCE -->
<h6 class="text-primary">Attendance Details</h6>

<?php
$paiddays = 30 - (($sponsor['absent'] - 1) + ($sponsor['half_day'] * 0.5)) + $sponsor['overtime'];
if ($paiddays > 30) $paiddays = 30;

$total_leave = ($sponsor['absent'] - (1 + $sponsor['overtime']))
             + ($sponsor['half_day'] * 0.5)
             + ($sponsor['fine_days'] ?? 0);
if ($total_leave <= 0) $total_leave = 0;
?>

<div class="row">
<div class="col-md-3 mb-2"><label>Total Days</label><input type="number" name="total_days" class="form-control" value="30"></div>
<div class="col-md-3 mb-2"><label>Paid Days</label><input type="number" name="paid_days" class="form-control" value="<?= $paiddays ?>"></div>
<div class="col-md-3 mb-2"><label>LWP</label><input type="number" name="lwp" class="form-control" value="<?= $sponsor['lwp'] ?? '-' ?>"></div>
<div class="col-md-3 mb-2"><label>Overtime</label><input type="number" name="overtime" class="form-control" value="<?= $sponsor['overtime'] ?? '-' ?>"></div>
</div>

<div class="row">
<div class="col-md-3 mb-2"><label>Fine(₹)</label><input type="number" name="fine" class="form-control" value="<?= $sponsor['fine'] ?? '-' ?>"></div>
<div class="col-md-3 mb-2"><label>Fine(days)</label><input type="number" name="fine_days" class="form-control" value="<?= $sponsor['fine_days'] ?? '-' ?>"></div>
<div class="col-md-3 mb-2"><label>Leave</label><input type="number" name="leave" class="form-control" value="<?= $sponsor['absent'] ?? '-' ?>"></div>
<div class="col-md-3 mb-2"><label>Half Day</label><input type="number" name="half_day" class="form-control" value="<?= $sponsor['half_day'] ?? '-' ?>"></div>
<div class="col-md-3 mb-2"><label>Total Leave</label><input type="number" name="total_leave" class="form-control" value="<?= $total_leave ?>"></div>
</div>

<hr>

<!-- EARNINGS -->
<h6 class="text-primary">Earning Details</h6>

<?php
$act_salary = $sponsor['actual_salary'];
$basic_pay  = $act_salary * 0.4;
$hra        = $basic_pay * 0.2;
$da         = $basic_pay * 0.2;
$ma         = $basic_pay * 0.2;
$oa         = $act_salary+ ($perday_salary * $overtime) - ($basic_pay + $hra + $da + $ma);

$pf    = (float)($sponsor['pf'] ?? 0);
$esi   = (float)($sponsor['esi'] ?? 0);
$other_deduction = (float)($sponsor['other_deduction'] ?? 0);

$loanamount = (float)($sponsor['advance'] ?? 0);
$totalloan  = (float)($sponsor['rem_due'] ?? 0);
$gross_cut  = $pf + $esi + $other_deduction + (float)($sponsor['cut'] ?? 0);

$sal_month = $sponsor['sal_date'];
$cut       = (float)($sponsor['cut'] ?? 0);
$total_cut = (float)$sponsor['actual_salary'] - (float)$sponsor['paid_salary'];
if($total_cut < 0) $total_cut = 0;

$repay_type_label = !empty($sponsor['repayment_type']) ? $sponsor['repayment_type'] : '-';
$gross_cutting = $gross_cut+$total_cut;
if($gross_cutting < 0) $gross_cutting = 0;
?>

<!-- BASIC EARNING ROWS -->
<div class="row">
<div class="col-md-4 mb-2"><label>Basic Pay</label><input type="number" name="basic_pay" class="form-control" value="<?= $basic_pay ?>" readonly></div>
<div class="col-md-4 mb-2"><label>HRA</label><input type="number" name="hra" class="form-control" value="<?= $hra ?>" readonly></div>
<div class="col-md-4 mb-2"><label>DA</label><input type="number" name="da" class="form-control" value="<?= $da ?>" readonly></div>
</div>

<div class="row">
<div class="col-md-4 mb-2"><label>Medical Allowance</label><input type="number" name="medical" class="form-control" value="<?= $ma ?>" readonly></div>
<div class="col-md-4 mb-2"><label>Travel Allowance</label><input type="number" name="travel" class="form-control" value="<?= $ta ?>" readonly></div>
<div class="col-md-4 mb-2"><label>Other Allowance</label><input type="number" name="other_allowance" class="form-control" value="<?= $oa ?>" readonly></div>
</div>

<hr>

<!-- LOAN -->
<h6 class="text-primary">Deduction Details</h6>


<div class="row">
<div class="col-md-4 mb-2"><label>Deduction Month</label><input type="text" name="deduction_month" class="form-control" value="<?= $sal_month ?>"></div>
<div class="col-md-4 mb-2"><label>Recovery Amount</label><input type="number" name="deduction_amt" class="form-control" value="<?= $cut ?>"></div>
<div class="col-md-4 mb-2"><label>Total Deduction Amount</label><input type="number" name="total_deduction_amt" class="form-control" value="<?= $total_cut ?>"></div>
</div>

<hr>

<!-- DEDUCTION -->
<h6 class="text-primary">Deduction</h6>
<div class="row">
<div class="col-md-3 mb-2"><label>PF</label><input type="number" name="pf" class="form-control" value="<?= $pf ?>"></div>
<div class="col-md-3 mb-2"><label>ESI</label><input type="number" name="esi" class="form-control" value="<?= $esi ?>"></div>
<div class="col-md-3 mb-2"><label>Other Deduction</label><input type="number" name="other_deduction" class="form-control" value="<?= $other_deduction ?>"></div>
<div class="col-md-3 mb-2"><label>Adjustment Type</label><input type="text" name="adjust" class="form-control" value="<?= $sponsor['adjustment']??'-' ?>"></div>

</div>

<hr>

<!-- FINAL -->
<h6 class="text-primary">Final Amount</h6>
<div class="row">
<div class="col-md-3 mb-2"><label>Gross Earning</label><input type="number" name="gross_earning" class="form-control" value="<?= $basic_pay + $hra + $da + $ma + $oa + $ta?>"></div>
<div class="col-md-3 mb-2"><label>Gross Deduction</label><input type="number" name="gross_deduction" class="form-control" value="<?= $gross_cutting ?>"></div>
<div class="col-md-3 mb-2">
    <label>Net Pay</label>
    <input type="number" name="net_pay" id="netPay" class="form-control"
           value="<?= $sponsor['paid_salary'] ?? '' ?>">
</div>

<div class="col-md-3 mb-2">
    <label>Rupees In Words</label>
    <input type="text" name="rupees_words" id="rupeesWords" class="form-control" readonly>
</div>

</div>

<div class="text-end mt-3">
<button class="btn btn-success">Generate Salary Slip</button>
</div>

</form>
</div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/number-to-words@1.2.4/dist/numberToWords.min.js"></script>

<script>
function numberToWordsIndian(num) {

    num = Math.floor(num); // remove decimals

    if (num === 0) return 'Zero only';

    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen',
        'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty',
        'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    function twoDigits(n) {
        return n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
    }

    function threeDigits(n) {
        let str = '';
        if (n >= 100) {
            str += ones[Math.floor(n / 100)] + ' Hundred';
            n = n % 100;
            if (n > 0) str += ' ';
        }
        if (n > 0) str += twoDigits(n);
        return str;
    }

    let result = '';
    let crore = Math.floor(num / 10000000);
    let lakh = Math.floor((num / 100000) % 100);
    let thousand = Math.floor((num / 1000) % 100);
    let hundred = num % 1000;

    if (crore) result += twoDigits(crore) + ' Crore ';
    if (lakh) result += twoDigits(lakh) + ' Lakh ';
    if (thousand) result += twoDigits(thousand) + ' Thousand ';
    if (hundred) result += threeDigits(hundred);

    return result.trim() + ' only';
}
</script>

<script>
$(function () {

    function updateRupeesWords() {
        let netPay = parseInt($('#netPay').val());

        if (!isNaN(netPay)) {
            $('#rupeesWords').val(numberToWordsIndian(netPay));
        } else {
            $('#rupeesWords').val('');
        }
    }

    updateRupeesWords();
    $('#netPay').on('input change', updateRupeesWords);
});
</script>

</body>
</html>
