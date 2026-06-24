<?php
header('Content-Type: application/json');
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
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
 // Ensure this file sets up $pdo

if (!isset($_POST['invoice_id']) || empty($_POST['invoice_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid invoice ID']);
    exit;
}

$invoice_id = $_POST['invoice_id'];

// Query to fetch EMI schedule details
$query = "
    SELECT month_number, emi_amount, DATE_FORMAT(due_date, '%d-%m-%Y') AS due_date
    FROM emi_schedule_records
    WHERE invoice_id = :invoice_id AND month_number IS NOT NULL
    ORDER BY month_number
";

$stmt = $pdo->prepare($query);
$stmt->execute([':invoice_id' => $invoice_id]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format emi_amount in Indian style
foreach ($data as &$row) {
    $row['emi_amount'] = number_format($row['emi_amount'], 2, '.', ',');
}

echo json_encode(['success' => true, 'data' => $data]);
