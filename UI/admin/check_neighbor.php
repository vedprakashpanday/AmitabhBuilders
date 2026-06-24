<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'connectdb.php';

header('Content-Type: application/json');

$selected = $_POST['selected_plots'] ?? []; 
$target = $_POST['target_plot'] ?? ''; 

if (empty($selected) || empty($target)) {
    echo json_encode(['is_neighbor' => false]);
    exit;
}

$isNeighbor = false;

// Function jo exact plot number match karega string ke andar
function isExactMatch($searchPlot, $boundaryValue) {
    // Regex explanation: \b boundary check karta hai taaki '5' sirf '5' match ho, '50' ya '5b' nahi
    // Lekin hume '5b' ko bhi exact match karna hai, isliye hum word boundaries use karenge
    $searchPlot = preg_quote(trim($searchPlot), '/');
    $pattern = "/\b" . $searchPlot . "\b/i";
    return preg_match($pattern, $boundaryValue);
}

// Check 1: Target ki chauhaddi mein Selected hai?
$stmt = $pdo->prepare("SELECT plot_data FROM tbl_plots WHERE unit_number = ? AND status != 'Inactive'");
$stmt->execute([$target]);
$targetRow = $stmt->fetch(PDO::FETCH_ASSOC);

if ($targetRow) {
    $targetData = json_decode($targetRow['plot_data'], true);
    $targetBoundaries = $targetData['boundaries'] ?? [];
    
    foreach ($selected as $s) {
        foreach ($targetBoundaries as $val) {
            if (isExactMatch($s, $val)) {
                $isNeighbor = true;
                break 2;
            }
        }
    }
}

// Check 2: (Reverse Check) Agar upar nahi mila, toh Selected ki chauhaddi mein Target ko dhundho
if (!$isNeighbor) {
    foreach ($selected as $s) {
        $stmt = $pdo->prepare("SELECT plot_data FROM tbl_plots WHERE unit_number = ? AND status != 'Inactive'");
        $stmt->execute([$s]);
        $sRow = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($sRow) {
            $sData = json_decode($sRow['plot_data'], true);
            $sBoundaries = $sData['boundaries'] ?? [];
            foreach ($sBoundaries as $val) {
                if (isExactMatch($target, $val)) {
                    $isNeighbor = true;
                    break 2;
                }
            }
        }
    }
}

echo json_encode(['is_neighbor' => $isNeighbor]);
?>