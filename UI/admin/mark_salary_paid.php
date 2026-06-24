<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include_once "connectdb.php";

/* =========================
   AUTH CHECK
========================= */
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    http_response_code(401);
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

/* =========================
   INPUT
========================= */
$data = json_decode(file_get_contents("php://input"), true);

$ids      = $data['ids'] ?? [];
$markAll = $data['mark_all'] ?? false;

/* =========================
   MARK ALL AS PAID
========================= */
if ($markAll === true) {

    $stmt = $pdo->prepare("
        UPDATE calc_salary
        SET salary_status = 'PAID'
        WHERE salary_status = 'UNPAID'
    ");

    $stmt->execute();

    echo json_encode(['success' => true, 'type' => 'ALL']);
    exit;
}

/* =========================
   MARK SELECTED AS PAID
========================= */
if (!empty($ids) && is_array($ids)) {

    // safety: only integers
    $ids = array_map('intval', $ids);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        UPDATE calc_salary
        SET salary_status = 'PAID'
            
        WHERE id IN ($placeholders)
          AND salary_status = 'UNPAID'
    ");

    $stmt->execute($ids);

    echo json_encode(['success' => true, 'type' => 'SELECTED']);
    exit;
}

/* =========================
   INVALID REQUEST
========================= */
echo json_encode(['success' => false, 'msg' => 'No valid action']);
exit;
