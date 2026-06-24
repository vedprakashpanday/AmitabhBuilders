<?php
include('connectdb.php');
session_start();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Check login
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$member_id = $_GET['member_id'] ?? $_SESSION['sponsor_id'];
$logged_in_name = $_SESSION['sponsor_name'] ?? 'Self';

/* ================= DATE LOGIC ================= */
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

if (empty($from) && empty($to)) {
    $date_condition = "";
} else {
    if (!empty($from) && empty($to)) {
        $to = date('Y-m-d');
    }
    if (empty($from) && !empty($to)) {
        $stmt = $pdo->query("SELECT MIN(date_time) as first_date FROM tbl_regist");
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $from = date('Y-m-d', strtotime($row['first_date']));
        } else {
            $from = date('Y-m-d');
        }
    }
    $date_condition = " AND DATE(created_at) BETWEEN '$from' AND '$to' ";
}

/* ================= 1. TEAM LOGIC (SELF + DOWNLINE) ================= */
function getTeam($pdo, $member_id) {
    $team = [$member_id]; // Include Self
    $queue = [$member_id];

    while (!empty($queue)) {
        $current = array_shift($queue);
        $stmt = $pdo->prepare("SELECT mem_sid FROM tbl_regist WHERE sponsor_id = ?");
        $stmt->execute([$current]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $team[] = $row['mem_sid'];
            $queue[] = $row['mem_sid'];
        }
    }
    return array_values(array_unique($team));
}

/* ================= 2. EXTRACT & AGGREGATE PERCENTAGE FROM JSON ================= */
// GROUP BY Passbook No and SUM the percentages
function getMemberCommissions($pdo, $team) {
    $stmt = $pdo->query("SELECT json_data FROM tbl_comission_amount"); 
    $commissions = []; 

    while ($row = $stmt->fetch()) {
        $data = json_decode($row['json_data'], true);
        if (is_array($data)) {
            foreach ($data as $item) {
                $json_mid = trim($item['member_id']);
                $pb_no = trim($item['pb_no']);
                $percent = (float)$item['commission'];
                
                // Only take data if this member is in our Team Array
                if (in_array($json_mid, $team)) {
                    // Agar passbook pehle se array me nahi hai, to initialize karo
                    if (!isset($commissions[$pb_no])) {
                        $commissions[$pb_no] = [
                            'member_id' => $json_mid,
                            'total_percentage' => 0
                        ];
                    }
                    // Agar same passbook dobara mili, to purane me percentage jodd do (SUM)
                    $commissions[$pb_no]['total_percentage'] += $percent;
                }
            }
        }
    }
    return $commissions; // Returns: ['PB001' => ['member_id'=>'...', 'total_percentage'=>15]]
}

/* ================= 3. FETCH BUSINESS AMOUNT FROM RECEIPTS ================= */
function getPbBusiness($pdo, $pb_nos, $date_condition) {
    if (empty($pb_nos)) return [];

    $placeholders = implode(',', array_fill(0, count($pb_nos), '?'));
    $sql = "
        SELECT passbook_no, SUM(actual_paid) as total
        FROM receipt_vouchers
        WHERE passbook_no IN ($placeholders)
        AND fees_type != 'Admission'
        $date_condition
        GROUP BY passbook_no
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($pb_nos);
    
    $result = [];
    foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[$row['passbook_no']] = (float)$row['total'];
    }
    return $result;
}

/* ================= EXECUTION ================= */

// A. Get Team
$team = getTeam($pdo, $member_id);

// B. Get Name Mapping for Table
$member_names = [];
if (!empty($team)) {
    $placeholders = implode(',', array_fill(0, count($team), '?'));
    $stmt = $pdo->prepare("SELECT mem_sid, m_name FROM tbl_regist WHERE mem_sid IN ($placeholders)");
    $stmt->execute($team);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $member_names[$r['mem_sid']] = $r['m_name'];
    }
}
if(!isset($member_names[$member_id])) $member_names[$member_id] = $logged_in_name;

// C. Get Grouped Commissions Mapping from JSON
$memberCommissions = getMemberCommissions($pdo, $team);

// D. Extract unique PB Nos from the Grouped Array
$unique_pbs = array_keys($memberCommissions);

// E. Get Actual Business amount for these PBs
$pb_business_map = getPbBusiness($pdo, $unique_pbs, $date_condition);

// F. CALCULATE FINAL DATA
$finalTableData = [];
$total_commission_earned = 0;
$total_business_volume = array_sum($pb_business_map); // Total distinct business

foreach ($memberCommissions as $pb => $mc) {
    $business_amount = $pb_business_map[$pb] ?? 0;
    
    // Only process if there is business for this PB in the selected date range
    if ($business_amount > 0) {
        // Calculate Commission on the SUMMED percentage
        $calculated_commission = ($business_amount * $mc['total_percentage']) / 100;
        
        $total_commission_earned += $calculated_commission;
        
        $finalTableData[] = [
            'member_id' => $mc['member_id'],
            'pb_no' => $pb,
            'percentage' => $mc['total_percentage'],
            'business' => $business_amount,
            'commission' => $calculated_commission
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Team Commission Report</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root { --primary-color: #2c3e50; --accent-color: #4b49ac; }
        body { background: #f4f7ff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .stat-card { border-left: 5px solid var(--accent-color); }
        .stat-title { font-size: 0.85rem; color: #6c757d; text-transform: uppercase; font-weight: 700; }
        .stat-value { font-size: 1.6rem; font-weight: 800; color: var(--primary-color); }
        .filter-btn { border-radius: 8px; font-weight: 600; background: var(--accent-color); border: none; }
        .table thead { background: #f8f9fa; color: var(--primary-color); text-transform: uppercase; font-size: 12px; }
        div.dataTables_wrapper div.dataTables_filter { text-align: right; margin-bottom: 15px; }
        div.dataTables_wrapper div.dataTables_filter input { border-radius: 6px; border: 1px solid #ddd; padding: 5px 10px; margin-left: 10px; }
        @media print {
    body {
        display: none !important;
    }
}
    </style>
</head>
<body>
 <div class="wrapper">
    <div class="container-scroller">
        <div class="container-fluid page-body-wrapper">
            
            <?php include "associate-headersidepanel.php"; ?>

            <div class="main-panel">
                <div class="content-wrapper">
                    <div class="container py-4">
                        
                        <div class="card p-4 mb-4">
                            <form method="GET" class="row g-3 align-items-end">
                                <input type="hidden" name="member_id" value="<?= htmlspecialchars($member_id) ?>">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-muted small">FROM DATE</label>
                                    <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control border-secondary">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-muted small">TO DATE</label>
                                    <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control border-secondary">
                                </div>
                                <div class="col-md-4">
                                    <button class="btn btn-primary filter-btn w-100 shadow"><i class="bi bi-funnel me-2"></i>GENERATE REPORT</button>
                                </div>
                            </form>
                        </div>

                        <div class="row g-4 mb-4 justify-content-center">
                            <div class="col-md-4">
                                <div class="card p-4 stat-card">
                                    <div class="stat-title">Network Size (Self+Team)</div>
                                    <div class="stat-value"><?= number_format(count($team)) ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card p-4 stat-card" style="border-left-color: #f39c12;">
                                    <div class="stat-title">Total Business Volume</div>
                                    <div class="stat-value text-warning">₹ <?= number_format($total_business_volume, 2) ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card p-4 stat-card" style="border-left-color: #28a745;">
                                    <div class="stat-title">Total Commission Earned</div>
                                    <div class="stat-value text-success">₹ <?= number_format($total_commission_earned, 2) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="card p-4 mb-5">
                            <h5 class="fw-bold mb-4 text-dark"><i class="bi bi-calculator text-primary me-2"></i>COMMISSION CALCULATION SHEET</h5>
                            <div class="table-responsive">
                                <table id="businessTable" class="table table-hover align-middle border w-100">
                                    <thead>
                                        <tr>
                                            <th class="py-3 text-center">#</th>
                                            <th class="py-3">Member Details</th>
                                            <th class="py-3">Passbook No</th>
                                            <th class="py-3 text-end">Business (₹)</th>
                                            <th class="py-3 text-center">Total Comm. %</th>
                                            <th class="py-3 text-end">Your Payout (₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $i=1; foreach($finalTableData as $row): 
                                            $mem_id = $row['member_id'];
                                            $mem_name = $member_names[$mem_id] ?? 'Unknown Member';
                                            $is_self = ($mem_id === $member_id);
                                        ?>
                                        <tr class="<?= $is_self ? 'table-warning' : '' ?>">
                                            <td class="text-center"><span class="badge bg-secondary border"><?= $i++ ?></span></td>
                                            
                                            <td>
                                                <div class="fw-bold text-dark">
                                                    <?= htmlspecialchars($mem_name) ?>
                                                    <?php if($is_self): ?>
                                                        <span class="badge bg-success ms-2" style="font-size:10px;">SELF</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="small text-muted"><?= htmlspecialchars($mem_id) ?></div>
                                            </td>

                                            <td class="fw-bold text-primary"><?= htmlspecialchars($row['pb_no']) ?></td>
                                            
                                            <td class="text-end fw-semibold">₹ <?= number_format($row['business'], 2) ?></td>
                                            
                                            <td class="text-center fw-bold text-info"><?= $row['percentage'] ?>%</td>
                                            
                                            <td class="text-end fw-bold text-success fs-6">₹ <?= number_format($row['commission'], 2) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <?php if($total_commission_earned > 0): ?>
                                    <tfoot>
                                        <tr class="table-dark">
                                            <th colspan="5" class="text-end py-3 fw-bold">TOTAL EARNINGS:</th>
                                            <th class="text-end py-3 text-white fs-5 fw-bold">₹ <?= number_format($total_commission_earned, 2) ?></th>
                                        </tr>
                                    </tfoot>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                        
                    </div>
                </div>
                <?php include "associate-footer.php"; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function(){
        $('#businessTable').DataTable({
            pageLength: 25,
            ordering: true,
            language: { searchPlaceholder: "Search ID, PB..." }
        });

         // 1. Right Click Disable
document.addEventListener('contextmenu', event => event.preventDefault());

// 2. Keyboard Shortcuts Disable (Ctrl+P, Ctrl+S, Ctrl+U, F12)
document.onkeydown = function(e) {
    if (e.ctrlKey && 
        (e.keyCode === 85 || // Ctrl+U (View Source)
         e.keyCode === 80 || // Ctrl+P (Print)
         e.keyCode === 83 || // Ctrl+S (Save)
         e.keyCode === 73 || // Ctrl+Shift+I (Inspect)
         e.keyCode === 74)) { // Ctrl+Shift+J (Console)
        return false;
    }
    
    // F12 Disable
    if (e.keyCode === 123) {
        return false;
    }
};

window.addEventListener('blur', () => {
    document.body.style.filter = 'blur(10px)';
});
window.addEventListener('focus', () => {
    document.body.style.filter = 'none';
});
    });
    </script>
</body>
</html>