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


$fromDate = $_POST['from_date'] ?? '';
$toDate   = $_POST['to_date'] ?? '';
$referBy   = $_POST['refer_by'] ?? '';
$budgetFrom = $_POST['budget_from'] ?? '';
$budgetTo = $_POST['budget_to'] ?? '';

if (!$fromDate || !$toDate) {
    echo json_encode([]);
    exit;
}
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
        remark,
        reference,
        refer_by,
        required_for,
        email,
        budget
    FROM interested_customer
    WHERE followup_date BETWEEN :fromDate AND :toDate
    AND budget BETWEEN :budgetFrom AND :budgetTo
";

$params = [
    ':fromDate'   => $fromDate,
    ':toDate'     => $toDate,
    ':budgetFrom' => $budgetFrom,
    ':budgetTo'   => $budgetTo
];

/* ✅ referBy agar empty nahi hai tabhi condition add karo */
if (!empty($referBy)) {
    $sql .= " AND refer_by = :referBy";
    $params[':referBy'] = $referBy;
}

$sql .= " ORDER BY followup_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($data);
