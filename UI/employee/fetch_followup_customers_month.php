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



$telecaller = $_SESSION['sponsor_id'] ?? '';

$month = trim($_POST['followup_month']); // e.g., February
$month = ucfirst(strtolower($month));   // safe capitalization

// Manual month mapping
$months = [
    'January'   => '01',
    'February'  => '02',
    'March'     => '03',
    'April'     => '04',
    'May'       => '05',
    'June'      => '06',
    'July'      => '07',
    'August'    => '08',
    'September' => '09',
    'October'   => '10',
    'November'  => '11',
    'December'  => '12'
];

if (!isset($months[$month])) {
    echo json_encode([
        'error' => "Invalid month name: $month",
        'fromDate' => null,
        'toDate' => null,
        'data' => []
    ]);
    exit;
}

$monthNumber = $months[$month];
$year = date('Y'); // current year, ya fixed 2026

$fromDate = "$year-$monthNumber-01";
$toDate   = date("Y-m-t", strtotime($fromDate));


/**
 * Step 3: SQL with month + date range condition
 */
$sql = "
    SELECT 
        cust_name,
        assigned_telecaller,
        mobile,
        alternate_no,
        address,
        date,
        interested_for,
        status,
        followup_date,
        followup_month,
        remark
    FROM interested_customer
    WHERE assigned_telecaller = :telecaller
      AND (
            followup_month = :followup_month
            OR followup_date BETWEEN :from_date AND :to_date
          )
    ORDER BY followup_date ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':followup_month' => $month,
    ':telecaller'     => $telecaller,
    ':from_date'      => $fromDate,
    ':to_date'        => $toDate
]);

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($data);