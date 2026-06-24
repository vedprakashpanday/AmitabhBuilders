<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

$member_id = $_POST['member_id'] ?? '';

if (!$member_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT ea.loan_id, ea.advance_status,ea.debit_voucher_number
    FROM emp_advance ea
    INNER JOIN (
        SELECT loan_id, MAX(id) AS max_id
        FROM emp_advance
        WHERE emp_id = :emp_id
          AND advance_status != 'DELETED'
        GROUP BY loan_id
    ) latest
      ON latest.loan_id = ea.loan_id
     AND latest.max_id = ea.id
    ORDER BY ea.id DESC
");

$stmt->execute(['emp_id' => $member_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));