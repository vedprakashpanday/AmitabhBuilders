<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once 'connectdb.php';
if(isset($_POST['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_plots WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    $plot = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Convert the string JSON from DB into a PHP Array so it travels correctly to JS
    $plot['plot_data'] = json_decode($plot['plot_data'], true);
    
    echo json_encode($plot);
}
?>