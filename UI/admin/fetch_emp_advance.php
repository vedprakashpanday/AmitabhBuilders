<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

if (empty($_POST['emp_id'])) {
    echo json_encode([
        'total_recover' => 0,
        'total_due' => 0
    ]);
    exit;
}

$emp_id = $_POST['emp_id'];

/*
 STEP 1:
  - FIFO order se loan_id uthao (oldest running loan)
 STEP 2:
  - us loan_id ki latest row se total_due & total_recover uthao
*/

$stmt = $pdo->prepare("
    SELECT 
        l.loan_id,
        lr.total_due,
        lr.total_recover
    FROM
    (
        SELECT loan_id, MIN(id) AS first_id
        FROM emp_advance
        WHERE emp_id = ?
          AND adv_type = 'FS'
          AND advance_status IN ('PENDING','RUNNING')
          AND total_due > 0
        GROUP BY loan_id
        ORDER BY first_id ASC 
        LIMIT 1
    ) l
    INNER JOIN emp_advance lr
        ON lr.loan_id = l.loan_id
       AND lr.emp_id = ?
    ORDER BY lr.id DESC
    LIMIT 1
");

$stmt->execute([$emp_id, $emp_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    echo json_encode([
        'total_recover' => (float)$row['total_recover'],
        'total_due'     => (float)$row['total_due'],
        'loan_id'       => $row['loan_id']
    ]);
} else {
    echo json_encode([
        'total_recover' => 0,
        'total_due'     => 0
    ]);
}
