<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

$stmt = $pdo->query("
    SELECT member_id, full_name
    FROM adm_regist
    ORDER BY full_name
");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));