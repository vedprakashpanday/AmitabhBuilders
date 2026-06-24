<?php
session_start();
include "connectdb.php";

if (!isset($_SESSION['sponsor_id']) || !isset($_POST['notice_id'])) {
    exit(json_encode(['status' => 'error', 'msg' => 'Unauthorized']));
}

$member_id = $_SESSION['sponsor_id'];
$notice_id = (int) $_POST['notice_id'];

try {
    // Insert Ignore: अगर पहले से रीड हो चुका है तो दोबारा एंट्री नहीं करेगा
    $stmt = $pdo->prepare("INSERT IGNORE INTO notice_reads (notice_id, member_id) VALUES (?, ?)");
    $stmt->execute([$notice_id, $member_id]);
    
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
}
?>