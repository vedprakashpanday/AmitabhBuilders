<?php
// process_allotment.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
include_once 'connectdb.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tx_id = trim($_POST['tx_id']); 
    $plot_id = trim($_POST['selected_plot_id']); // Map se chuna gaya plot ki DB ID
    
    if (empty($tx_id) || empty($plot_id)) {
        echo "<script>alert('Transaction ID or Plot ID missing!'); history.back();</script>";
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Check if plot is actually 'Active' (Double Security)
        $check = $pdo->prepare("SELECT status FROM tbl_plots WHERE id = ? FOR UPDATE");
        $check->execute([$plot_id]);
        $p_status = $check->fetchColumn();

        if (strtolower(trim($p_status)) !== 'active' && !empty($p_status)) {
            throw new Exception("Error: This plot is already Booked or Sold. Please select another.");
        }

        // 2. Plot ko Booked mark karo aur Tx ID update karo
        $stmt_plot = $pdo->prepare("UPDATE tbl_plots SET status = 'Booked', transaction_id = ? WHERE id = ?");
        $stmt_plot->execute([$tx_id, $plot_id]);

        // 3. Sales table me plot_id update kar do (Ab yeh Open booking normal sale ban gayi)
        $stmt_sale = $pdo->prepare("UPDATE tbl_sales SET plot_id = ? WHERE transaction_id = ? AND plot_id IS NULL");
        $stmt_sale->execute([$plot_id, $tx_id]);

        $pdo->commit();
        echo "<script>alert('Plot Successfully Allotted!'); window.location.href='pending_allotments.php';</script>";
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('" . addslashes($e->getMessage()) . "'); history.back();</script>";
        exit;
    }
}
?>