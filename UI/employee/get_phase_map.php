<?php
include 'connectdb.php';
header('Content-Type: application/json');

$phase_name = $_POST['phase_name'] ?? '';

if (empty($phase_name)) {
    echo json_encode([]);
    exit;
}

try {
    // Natural Sorting Logic
    $sql = "SELECT p.* FROM tbl_plots p 
            JOIN tbl_phase ph ON p.phase_id = ph.id 
            WHERE ph.phase_name = ? 
            AND p.status NOT IN ('Inactive', 'Old')
            ORDER BY 
                CAST(p.unit_number AS UNSIGNED) ASC, 
                p.unit_number ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$phase_name]);
    $plots = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    foreach ($plots as $p) {
        $p_data = json_decode($p['plot_data'] ?? '{}', true);
        
        // --- Status Logic ---
        $statusClass = 'plot-active';
        
        if($p['transaction_id'] == 'COUPLED') {
            $statusClass = 'plot-coupled';
        } elseif($p['status'] == 'Booked') {
            $statusClass = 'plot-booked';
        } elseif($p['status'] == 'Sold') {
            $statusClass = 'plot-sold';
        }

        $result[] = [
            'id' => $p['id'],
            'unit_number' => (string)$p['unit_number'],
            'sqft' => (float)$p['actual_sqft'],
            'status' => $p['status'],
            'status_class' => $statusClass,
            'plot_data' => $p['plot_data'], // 🔥 FIX: Ye line chhut gayi thi! Iske bina JS filter nahi kar payega.
            'chauhaddi' => $p_data['boundaries'] ?? null
        ];
    }

    echo json_encode($result);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>