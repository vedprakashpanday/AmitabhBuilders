<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once 'connectdb.php';


if(isset($_POST['id'])) {
    $stmt = $pdo->prepare("SELECT plot_data, phase_id, actual_sqft FROM tbl_plots WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $data = json_decode($row['plot_data'], true);
    $phase_id = $row['phase_id'];
    $current_sqft = $row['actual_sqft'];

    $directions = ['east', 'west', 'north', 'south'];
    $suggestions = [];

    foreach($directions as $dir) {
        $val = $data['boundaries'][$dir] ?? '';
        
        // If the Chauhaddi entry is a number, it's a potential plot to merge width into
        if (is_numeric($val)) {
            $check = $pdo->prepare("SELECT id, unit_number, actual_sqft FROM tbl_plots 
                                    WHERE unit_number = ? AND phase_id = ? AND status = 'Active'");
            $check->execute([$val, $phase_id]);
            $neighbor = $check->fetch(PDO::FETCH_ASSOC);
            
            if ($neighbor) {
                $suggestions[] = [
                    'id' => $neighbor['id'],
                    'unit' => $neighbor['unit_number'],
                    'direction' => ucfirst($dir),
                    'current_sqft' => $neighbor['actual_sqft']
                ];
            }
        }
    }

    echo json_encode([
        'suggestions' => $suggestions,
        'original_sqft' => $current_sqft
    ]);
}