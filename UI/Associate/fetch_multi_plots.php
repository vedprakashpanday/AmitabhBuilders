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

        $start_num = (int)filter_var($start, FILTER_SANITIZE_NUMBER_INT);
        $end_num = (int)filter_var($end, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($start)) {
            $plots_to_check[] = $start;
            $start_num++; 
        }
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
$found_units_for_js = []; 
$combined_boundaries = ['north' => [], 'south' => [], 'east' => [], 'west' => []];
$sum_charges = []; 
$unavailable_units = []; // 🔥 NAYA: Jo available nahi hain unka record
$active_rows = [];

// 2. Database Query (Without hardcoded Active check so we can identify status)
$placeholders = implode(',', array_fill(0, count($plots_to_check), '?'));
$sql = "SELECT p.* FROM tbl_plots p 
        JOIN tbl_phase ph ON p.phase_id = ph.id 
        WHERE p.unit_number IN ($placeholders) 
        AND ph.phase_name = ?";

$stmt = $pdo->prepare($sql);
$params = array_merge($plots_to_check, [$selected_phase]);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Process results & Validate Status
foreach($rows as $r) {
    $found_unit_numbers[] = (string)$r['unit_number'];
    
    $status = strtolower(trim($r['status'] ?? ''));
    // Agar Active nahi hai (Ya NULL nahi hai, kyunki blank ko bhi Active maante hain kabhi)
    if ($status === 'pending' || $status === 'booked' || $status === 'sold' || $status === 'inactive') {
        $unavailable_units[] = $r['unit_number'] . " (" . ucfirst($status) . ")";
    } else {
        $active_rows[] = $r;
    }
}

// Check for missing units
$booked_or_missing = array_diff($plots_to_check, $found_unit_numbers);
if (!empty($booked_or_missing)) {
    echo json_encode(['status' => 'error', 'message' => 'Units not found in this Phase: ' . implode(', ', $booked_or_missing)]);
    exit;
}

// 🔥 FAIL IF ANY UNIT IS PENDING/BOOKED/SOLD 🔥
if (!empty($unavailable_units)) {
    echo json_encode(['status' => 'error', 'message' => 'These units are NOT available: ' . implode(', ', $unavailable_units)]);
    exit;
}

// 4. Process Data for Valid (Active) Plots
foreach($active_rows as $r) {
    $found_units_for_js[] = (string)$r['unit_number'];
    $total_sqft += (float)$r['actual_sqft'];
    $ids[] = $r['id'];

    $p_data = !empty($r['plot_data']) ? json_decode($r['plot_data'], true) : null;

    if ($p_data && isset($p_data['charges'])) {
        $sum_charges[$r['unit_number']] = $p_data['charges']; 
    } else {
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

// 5. Success Response
echo json_encode([
    'status' => 'success',
    'total_sqft' => $total_sqft,
    'ids' => $ids,
    'units' => $found_units_for_js, 
    'plot_count' => count($ids),
    'charges' => $sum_charges, 
    'combined_chauhaddi' => "N: ".implode(' / ', $combined_boundaries['north'])." | S: ".implode(' / ', $combined_boundaries['south'])." | E: ".implode(' / ', $combined_boundaries['east'])." | W: ".implode(' / ', $combined_boundaries['west'])
]);
?>