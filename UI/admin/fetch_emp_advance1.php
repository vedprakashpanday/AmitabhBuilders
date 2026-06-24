<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in and has admin status
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php'); // Redirect to admin login
    exit();
}

if (!isset($_POST['emp_id']) || $_POST['emp_id'] === '') {
    echo json_encode([
        'total_recover' => 0,
        'total_due' => 0
    ]);
    exit;
}

$emp_id = $_POST['emp_id'];
$stmt = $pdo->prepare("
    SELECT
        latest.total_recover,
        latest.total_due,
        latest.adv_date,
        latest.repayment_date,
        latest.debit_voucher_number,
        latest.loan_id,
        
        totals.total_adv_amount AS adv_amount
    FROM
        (
            SELECT
                total_recover,
                total_due,
                adv_date,
                loan_id,
                repayment_date,
                debit_voucher_number
            FROM emp_advance
            WHERE emp_id = ?
              AND adv_type = ?
              AND advance_status IN ('PENDING','RUNNING','EXTENDED')
            ORDER BY id DESC
            LIMIT 1
        ) AS latest
    CROSS JOIN
        (
            SELECT
                IFNULL(SUM(adv_amount),0) AS total_adv_amount
            FROM emp_advance
            WHERE emp_id = ?
              AND adv_type = ?
              AND advance_status IN ('PENDING','RUNNING','EXTENDED')
        ) AS totals
");

$stmt->execute([
    $emp_id, 'OD',
    $emp_id, 'OD'
]);

$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    echo json_encode([
        'total_recover'   => (float)$row['total_recover'],
        'total_due'       => (float)$row['total_due'],
        'advance_date'    => $row['adv_date'],
        'repayment_date'  => $row['repayment_date'],
        'dv_no'           => $row['debit_voucher_number'],
        'loan_id'           => $row['loan_id'],
        'advance_amount'  => (float)$row['adv_amount']   // ✅ SUM of OD advances
        
    ]);
} else {
    echo json_encode([
        'total_recover'  => 0,
        'total_due'      => 0,
        'advance_amount' => 0
        
    ]);
}