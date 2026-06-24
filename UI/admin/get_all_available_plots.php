<?php
include 'connectdb.php';

$exclude_ids = isset($_POST['exclude_ids']) ? explode(',', $_POST['exclude_ids']) : [];
$placeholders = count($exclude_ids) > 0 ? "AND id NOT IN (" . implode(',', array_fill(0, count($exclude_ids), '?')) . ")" : "";

// Status Active wale plots fetch karein
$query = "SELECT id, unit_number, actual_sqft, plot_data FROM tbl_plots WHERE status = 'Active' $placeholders ORDER BY CAST(unit_number AS UNSIGNED) ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($exclude_ids);
$plots = $stmt->fetchAll(PDO::FETCH_ASSOC);

$result = [];

foreach($plots as $p) {
    $p_data = json_decode($p['plot_data'] ?? '{}', true);
    $b = $p_data['boundaries'] ?? ['north'=>'N/A','south'=>'N/A','east'=>'N/A','west'=>'N/A'];
    
    $facing_directions = [];

    // Hum charo directions (N, S, E, W) ko check karenge
    foreach ($b as $dir => $value) {
        $val_lower = strtolower(trim((string)$value));
        
        // Agar value mein "road" word kahin bhi maujood hai
        if (strpos($val_lower, 'road') !== false) {
            // Hum direction ka naam Capitalize karke store karenge (North, South, etc.)
            $facing_directions[] = ucfirst($dir);
        }
    }

    // Facing String Logic
    $facing_display = "";
    if (!empty($facing_directions)) {
        // Agar North aur East dono mein road hai, toh "North-East" ban jayega
        $facing_label = implode('-', $facing_directions); 
        $facing_display = " | <span style='color:red !important; font-weight:bold;'>Facing: " . $facing_label . "</span>";
    }

    $result[] = [
        'id' => $p['id'],
        'unit' => $p['unit_number'],
        'sqft' => $p['actual_sqft'],
        'chauhaddi' => "N: {$b['north']} | S: {$b['south']} | E: {$b['east']} | W: {$b['west']}" . $facing_display
    ];
}
echo json_encode($result);