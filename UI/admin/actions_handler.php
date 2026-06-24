<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once 'connectdb.php';

// Check if plot_id is sent from frontend
if(isset($_POST['plot_id'])) {
    $id_to_delete = $_POST['plot_id'];

    // 1. Delete query prepare karein
    $stmt = $pdo->prepare("DELETE FROM tbl_plots WHERE id = ?");
    
    // 2. Execute karein aur check karein ki delete hua ya nahi
    if($stmt->execute([$id_to_delete])) {
        // Success response
        echo json_encode(["status" => "success", "message" => "Plot deleted successfully"]);
    } else {
        // Error response
        echo json_encode(["status" => "error", "message" => "Could not delete the plot"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "No ID provided"]);
}
?>