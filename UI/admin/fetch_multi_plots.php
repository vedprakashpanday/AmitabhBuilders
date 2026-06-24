


<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'connectdb.php';
header('Content-Type: application/json');

$input = $_POST['plot_string'] ?? ''; 
$selected_phase = $_POST['plot_phase'] ?? ''; 
$plots_to_check = [];

// 1. IMPROVED Range logic (Handle 7b-10, 8-12 etc.)
$parts = explode(',', $input);
foreach ($parts as $part) {
    $part = trim($part);
    if (empty($part)) continue;
    
    if (strpos($part, '-') !== false) {
        list($start, $end) = explode('-', $part);
        $start = trim($start);
        $end = trim($end);

        // Numeric extract karne ke liye logic (7b -> 7)
        $start_num = (int)filter_var($start, FILTER_SANITIZE_NUMBER_INT);
        $end_num = (int)filter_var($end, FILTER_SANITIZE_NUMBER_INT);

        // Agar start plot alphabetical hai (jaise 7b), toh pehle usey khud add karo
        if (!is_numeric($start)) {
            $plots_to_check[] = $start;
            // Agar range hai toh next number se start karo
            $start_num++; 
        }

        // Loop for range
        for ($i = $start_num; $i <= $end_num; $i++) { 
            $plots_to_check[] = (string)$i; 
        }
    } else {
        $plots_to_check[] = $part;
    }
}

$plots_to_check = array_unique(array_filter($plots_to_check));

if (empty($plots_to_check)) {
    echo json_encode(['status' => 'error', 'message' => 'No plot numbers entered.']);
    exit;
}

if (empty($selected_phase)) {
    echo json_encode(['status' => 'error', 'message' => 'Kripya pehle Phase select karein.']);
    exit;
}

// Variables initialize
$total_sqft = 0;
$ids = [];
$found_unit_numbers = [];
$found_units_for_js = []; // Map highlight ke liye
$combined_boundaries = ['north' => [], 'south' => [], 'east' => [], 'west' => []];
$sum_charges = []; 

// 2. Database Query
$placeholders = implode(',', array_fill(0, count($plots_to_check), '?'));
$sql = "SELECT p.* FROM tbl_plots p 
        JOIN tbl_phase ph ON p.phase_id = ph.id 
        WHERE p.unit_number IN ($placeholders) 
        AND ph.phase_name = ? 
        AND p.status = 'Active'";

$stmt = $pdo->prepare($sql);
$params = array_merge($plots_to_check, [$selected_phase]);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Process results
foreach($rows as $r) {
    $found_unit_numbers[] = (string)$r['unit_number'];
    $found_units_for_js[] = (string)$r['unit_number'];
    $total_sqft += (float)$r['actual_sqft'];
    $ids[] = $r['id'];

    // JSON Data Decode
    $p_data = !empty($r['plot_data']) ? json_decode($r['plot_data'], true) : null;

    // 🔥 FIX: Check charges inside JSON 'plot_data' first. If not found, check the column 'plc_perc'.
    if ($p_data && isset($p_data['charges'])) {
        // Agar JSON ke andar charges hain (e.g. PLC: 10, Corner: 5), to pura object bhej do
        $sum_charges[$r['unit_number']] = $p_data['charges']; 
    } else {
        // Warna purana logic use karo
        $plc = isset($r['plc_perc']) ? (float)$r['plc_perc'] : 0;
        $sum_charges[$r['unit_number']] = $plc;
    }

    if ($p_data && isset($p_data['boundaries'])) {
        foreach (['north', 'south', 'east', 'west'] as $dir) {
            $val = $p_data['boundaries'][$dir] ?? 'N/A';
            if (!in_array($val, $combined_boundaries[$dir])) {
                $combined_boundaries[$dir][] = $val;
            }
        }
    }
}

// 4. Booking Validation
$booked_or_missing = array_diff($plots_to_check, $found_unit_numbers);

if (!empty($booked_or_missing)) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Units booked or not found: ' . implode(', ', $booked_or_missing)
    ]);
    exit;
}

// 5. Success Response
echo json_encode([
    'status' => 'success',
    'total_sqft' => $total_sqft,
    'ids' => $ids,
    'units' => $found_units_for_js, // JS isey highlight karega
    'plot_count' => count($ids),
    'charges' => $sum_charges, 
    'combined_chauhaddi' => "N: ".implode(' / ', $combined_boundaries['north'])." | S: ".implode(' / ', $combined_boundaries['south'])." | E: ".implode(' / ', $combined_boundaries['east'])." | W: ".implode(' / ', $combined_boundaries['west'])
]);

