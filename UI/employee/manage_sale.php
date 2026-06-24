<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include_once 'connectdb.php';

if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("select * from tbl_hire where sponsor_id='$sponsorid' AND  sponsor_pass='$sponsorpass'");
    $select->execute();
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

// Redirect the user to the login page if they're not logged in
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}


// =======================================================
// 1. AJAX HANDLERS (Isse JSON parse error fix ho jayega)
// =======================================================

// --- FETCH CURRENT PLOTS (AJAX) ---
if (isset($_POST['action']) && $_POST['action'] == 'fetch_edit_data') {
    $tx_id = $_POST['tx_id'];
    $stmt = $pdo->prepare("SELECT GROUP_CONCAT(unit_number SEPARATOR ', ') as units, MAX(phase_id) as phase_id FROM tbl_plots WHERE transaction_id = ?");
    $stmt->execute([$tx_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($data);
    exit; // Stop execution here for AJAX
}

// --- UPDATE UNIT LOGIC (AJAX) ---
if (isset($_POST['action']) && $_POST['action'] == 'update_unit') {
    $tx_id = $_POST['tx_id'];
    $new_unit = trim($_POST['new_unit']);
    $new_phase_id = trim($_POST['new_phase']); 

    try {
        $pdo->beginTransaction();

        // ========================================================
        // 1. SMART PLOT REVERT LOGIC (For Coupled/Split Plots)
        // ========================================================
        $stmt_plots = $pdo->prepare("SELECT * FROM tbl_plots WHERE transaction_id = ?");
        $stmt_plots->execute([$tx_id]);
        $booked_plots = $stmt_plots->fetchAll(PDO::FETCH_ASSOC);

        foreach ($booked_plots as $plot) {
            $p_id = $plot['id'];
            $parent_id = $plot['parent_id']; // Parent ID check karega

            if (!empty($parent_id)) {
                // YEH SPLIT PLOT HAI (e.g., 37a)
                $stmt_sibling = $pdo->prepare("SELECT * FROM tbl_plots WHERE parent_id = ? AND id != ? LIMIT 1");
                $stmt_sibling->execute([$parent_id, $p_id]);
                $sibling = $stmt_sibling->fetch(PDO::FETCH_ASSOC);

                if ($sibling) {
                    $sibling_status = strtolower(trim($sibling['status']));
                    
                    if ($sibling_status === 'active' || $sibling_status === 'available') {
                        // CASE A: Coupled (37b) bhi Active hai! 
                        // -> Dono baccho ko delete karo aur Parent (37) ko wapas Active karo
                        $pdo->prepare("DELETE FROM tbl_plots WHERE parent_id = ?")->execute([$parent_id]);
                        $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$parent_id]);
                    } else {
                        // CASE B: Coupled (37b) abhi Booked/Sold hai.
                        // -> Parent inactive rahega, sirf yeh current plot Active ho jayega
                        $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$p_id]);
                    }
                } else {
                    $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$p_id]);
                }
            } else {
                // YEH NORMAL PLOT HAI
                $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$p_id]);
            }
        }

        // ========================================================
        // 2. NAYE UNITS KO BOOK KARNA
        // ========================================================
        $units_array = array_map('trim', explode(',', $new_unit));
        $placeholders = implode(',', array_fill(0, count($units_array), '?'));
        
        // WHERE condition mein phase_id check karna zaroori hai
        $sql = "UPDATE tbl_plots SET status = 'Booked', transaction_id = ?, phase_id = ? WHERE unit_number IN ($placeholders) AND phase_id = ?";
        
        $params = array_merge([$tx_id, $new_phase_id], $units_array, [$new_phase_id]);
        
        $pdo->prepare($sql)->execute($params);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Units and Phase updated successfully!']);
        exit; 
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}


// =======================================================
// 2. NORMAL PAGE LOAD DATA (HTML Tables ke liye)
// =======================================================

// --- GET PHASE LIST ---
$stmt_phase = $pdo->query("SELECT id, phase_name FROM tbl_phase ORDER BY phase_name ASC");
$phases = $stmt_phase->fetchAll(PDO::FETCH_ASSOC);

// --- NEW QUERY: Grouping plots by Transaction ID ---
// 🔥 FIX 1: Changed JOIN to LEFT JOIN so no sales records are hidden.
// 🔥 FIX 2: Added pp.duration to calculate dynamic deadlines.
$query = "SELECT 
            s.id, 
            s.transaction_id, 
            s.booking_date, 
            s.net_amount, 
            s.status AS sale_status,
            c.customer_name,
            c.customer_id,
            
            -- Yahan condition lagai hai ki sirf 'Booked' status wale plots hi comma se juden
            GROUP_CONCAT(
                CASE WHEN p.status = 'Booked' THEN p.unit_number ELSE NULL END 
                SEPARATOR ', '
            ) as units_sold,
            
            pp.plan_name, 
            pp.plan_type,
            pp.duration,
            MAX(p.status) as status, -- Max function for group compatibility
            MAX(p.phase_id) as phase_id,
            JSON_UNQUOTE(JSON_EXTRACT(MAX(p.plot_data), '$.unit_category')) AS unit_category

          FROM tbl_sales s
          LEFT JOIN tbl_plots p ON s.transaction_id COLLATE utf8mb4_general_ci = p.transaction_id COLLATE utf8mb4_general_ci
          LEFT JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
          LEFT JOIN tbl_payment_plans pp ON s.transaction_id COLLATE utf8mb4_general_ci = pp.transaction_id COLLATE utf8mb4_general_ci
          
          GROUP BY s.transaction_id
          ORDER BY s.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute();
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =======================================================
// 3. DELETE/REVERT SALE LOGIC
// =======================================================
if (isset($_GET['del_tx'])) {
    $tx_id = $_GET['del_tx'];
    
    try {
        $pdo->beginTransaction();

        // --- 1. SMART PLOT REVERT LOGIC ---
        // Pehle wo saare plots nikalo jo is sale (tx_id) se jude hain
        $stmt_plots = $pdo->prepare("SELECT * FROM tbl_plots WHERE transaction_id = ?");
        $stmt_plots->execute([$tx_id]);
        $booked_plots = $stmt_plots->fetchAll(PDO::FETCH_ASSOC);

        foreach ($booked_plots as $plot) {
            $p_id = $plot['id'];
            $parent_id = $plot['parent_id']; // Parent ID (e.g., 37 ki ID)

            if (!empty($parent_id)) {
                // YEH SPLIT PLOT HAI (e.g., 37a)
                // Iska coupled/sibling plot (e.g., 37b) dhundho
                $stmt_sibling = $pdo->prepare("SELECT * FROM tbl_plots WHERE parent_id = ? AND id != ? LIMIT 1");
                $stmt_sibling->execute([$parent_id, $p_id]);
                $sibling = $stmt_sibling->fetch(PDO::FETCH_ASSOC);

                if ($sibling) {
                    $sibling_status = strtolower(trim($sibling['status']));
                    
                    if ($sibling_status === 'active' || $sibling_status === 'available') {
                        // CASE A: Coupled (37b) bhi Active hai! 
                        // -> Dono bacchon ko delete karo aur Parent (37) ko wapas Active karo
                        $pdo->prepare("DELETE FROM tbl_plots WHERE parent_id = ?")->execute([$parent_id]);
                        $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$parent_id]);
                    } else {
                        // CASE B: Coupled (37b) Booked/Sold hai.
                        // -> Parent Inactive hi rahega, aur yeh plot (37a) sirf Active ho jayega
                        $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$p_id]);
                    }
                } else {
                    // Agar kisi wajah se sibling nahi milta (Fail-safe)
                    $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$p_id]);
                }
            } else {
                // YEH NORMAL PLOT HAI (Jo split nahi hua tha)
                $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$p_id]);
            }
        }
        // --- END SMART REVERT ---

        // 2. tbl_payment_plans se record delete karo
        $stmt2 = $pdo->prepare("DELETE FROM tbl_payment_plans WHERE transaction_id = ?");
        $stmt2->execute([$tx_id]);

        // 3. tbl_sales se main record delete karo
        $stmt3 = $pdo->prepare("DELETE FROM tbl_sales WHERE transaction_id = ?");
        $stmt3->execute([$tx_id]);

        $pdo->commit();
        echo "<script>alert('Sale record deleted and plots reverted successfully!'); window.location.href='manage_sale.php';</script>";
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Sales Smart Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" type="text/css" href="../resources/js/select.dataTables.min.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/vendors/fullcalendar/fullcalendar.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link href="../assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themify-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    
    <style>
        .navbar .navbar-brand-wrapper .navbar-brand img { margin-top: 0px; }
        #ct7 { color: #fff; padding: 18px 8px; font-size: 16px; font-weight: 900; }
    </style>
    
    <script>
        function display_ct7() {
            var x = new Date();
            var ampm = x.getHours() >= 12 ? ' PM' : ' AM';
            var hours = x.getHours() % 12;
            hours = hours ? hours : 12;
            hours = hours.toString().length == 1 ? '0' + hours.toString() : hours;
            var minutes = x.getMinutes().toString();
            minutes = minutes.length == 1 ? '0' + minutes : minutes;
            var seconds = x.getSeconds().toString();
            seconds = seconds.length == 1 ? '0' + seconds : seconds;
            var month = (x.getMonth() + 1).toString();
            month = month.length == 1 ? '0' + month : month;
            var dt = x.getDate().toString();
            dt = dt.length == 1 ? '0' + dt : dt;
            var x1 = dt + "-" + month + "-" + x.getFullYear();
            x1 = x1 + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            document.getElementById('ct7').innerHTML = x1;
        }
        function startTime() { display_ct7(); setInterval(display_ct7, 1000); }
        window.onload = startTime;
    </script>
</head>
<body class="hold-transition skin-blue sidebar-mini" data-new-gr-c-s-check-loaded="14.1223.0" data-gr-ext-installed="">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "employeesidepanelheader.php"; ?>
                </div>

                <div class="main-panel">
                    <div class="content-wrapper">
                        <div class="card shadow">
                            <div class="card-header bg-dark text-white d-flex justify-content-between">
                                <h5 class="mb-0">Sales History & Payment Tracking</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="salesTable" class="table table-hover table-bordered">
                                        <thead class="table-dark">
                                            <tr>
                                                 <th class="text-dark">Action</th>
                                                <th class="text-dark">Tx ID</th>
                                                <th class="text-dark">Customer & Plan</th>
                                                <th class="text-dark">Units Sold</th>
                                                <th class="text-dark">Unit Category</th>
                                                <th class="text-dark">Unit Phase</th>
                                                <th class="text-dark">Net Amount</th>
                                                <th class="text-dark">Booking Date & Deadline</th>
                                                <th class="text-dark">Booking Status</th>
                                               
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($sales as $s): ?>
                                            <?php 
                                                // --- SMART DEADLINE LOGIC ---
                                                $bDateStr = !empty($s['booking_date']) ? $s['booking_date'] : ($s['sale_date'] ?? date('Y-m-d'));
                                                $bDate = new DateTime($bDateStr); 
                                                $currentDate = new DateTime();
                                                
                                                $deadlineClass = "";
                                                $deadlineText = "";
                                                
                                                $duration_str = strtolower(trim($s['duration'] ?? ''));
                                                $plan_type = strtolower(trim($s['plan_type'] ?? ''));
                                                
                                                preg_match('/(\d+)/', $duration_str, $matches);
                                                $allowed_time = isset($matches[1]) ? (int)$matches[1] : 0;

                                                // Agar duration available hai toh deadline calculate karo
                                                if ($allowed_time > 0) {
                                                    $is_months = (strpos($duration_str, 'month') !== false || $plan_type === 'emi');
                                                    $is_days = (strpos($duration_str, 'day') !== false || $plan_type === 'schedule');
                                                    if (!$is_months && !$is_days) { $is_days = true; } // fallback

                                                    // Clone banakar deadline set karo
                                                    $deadlineDate = clone $bDate;
                                                    if ($is_months) {
                                                        $deadlineDate->modify("+$allowed_time months");
                                                    } else {
                                                        $deadlineDate->modify("+$allowed_time days");
                                                    }

                                                    if ($currentDate > $deadlineDate) {
                                                        // Overdue ho gaya hai
                                                        $overdue_days = $currentDate->diff($deadlineDate)->days;
                                                        $deadlineClass = "text-danger fw-bold";
                                                        $deadlineText = "<br><small>⚠️ Overdue by $overdue_days days</small>";
                                                    } else {
                                                        // Abhi time baaki hai
                                                        $remaining_days = $currentDate->diff($deadlineDate)->days;
                                                        $deadlineClass = "text-success";
                                                        $deadlineText = "<br><small class='text-muted'>($remaining_days days left)</small>";
                                                    }
                                                } else {
                                                    $deadlineText = "<br><small class='text-muted'>(No Deadline Set)</small>";
                                                }
                                            ?>
                                            <tr>
                                                <td>
   <div class="btn-group">
   <?php 
        // Yahan variable pehle hi define kar dijiye
        $currentStatus = strtolower($s['sale_status'] ?? 'active');
        if($currentStatus != 'sold' && $currentStatus != 'cancelled'): 
    ?>
        <button onclick="cancelSale(<?= $s['id'] ?>)" class="btn btn-sm btn-outline-warning">Cancel</button>
    <?php endif; ?>
    <!-- Naya Edit Button -->
    <button onclick="openEditModal('<?= $s['transaction_id'] ?>')" class="btn btn-sm btn-outline-primary">
        <i class="ti-pencil"></i> Edit Unit
    </button>

    <a href="?del_tx=<?= $s['transaction_id'] ?>" 
       class="btn btn-sm btn-outline-danger" 
       onclick="return confirm('WARNING: This will delete the sale record and make plots Active again. Proceed?')">
       <i class="ti-trash"></i> Delete
    </a>
</div>
</td>
                                                <td><span class="badge bg-secondary"><?= $s['transaction_id'] ?></span></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($s['customer_name'] ?? 'N/A') ?></strong><br>
                                                    <small class="text-primary"><?= htmlspecialchars($s['plan_name'] ?? 'N/A') ?> (<?= htmlspecialchars($s['plan_type'] ?? 'N/A') ?>)</small>
                                                    <br>
                                                     <small class="text-primary"><?= htmlspecialchars($s['customer_id'] ?? 'N/A') ?> </small>
                                                </td>
                                                <td><span class="badge bg-info text-dark"><?= htmlspecialchars($s['units_sold'] ?? 'N/A') ?></span></td>
                                                <td><span class="badge bg-success text-white"><?= htmlspecialchars($s['unit_category'] ?? 'N/A') ?></span></td>
                                                <td><span class="badge bg-danger text-white"><?= htmlspecialchars($s['phase_id'] ?? 'N/A') ?></span></td>
                                                <td><strong>₹<?= number_format((float)$s['net_amount'], 2) ?></strong></td>
                                                <td class="<?= $deadlineClass ?>">
                                                    <?= $bDate->format('d M Y') ?>
                                                    <?= $deadlineText ?>
                                                </td>
                                               <?php 
    // Status ke hisaab se color class decide karein
    $statusClass = "bg-secondary"; // Default Grey

    if ($currentStatus == 'booked') {
        $statusClass = "bg-warning text-dark"; // Yellow
    } elseif ($currentStatus == 'sold') {
        $statusClass = "bg-danger"; // Red
    } elseif ($currentStatus == 'active' || $currentStatus == 'available') {
        $statusClass = "bg-success"; // Green
    } elseif ($currentStatus == 'cancelled') {
        $statusClass = "bg-dark"; // Black
    }
?>
                                                <td>
                                                    <span class="badge rounded-pill <?= $statusClass ?> fw-bold">
                                                        <?= strtoupper($s['sale_status'] ?? 'UNKNOWN') ?>
                                                    </span>
                                                </td>
                                                
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include "employee-footer.php"; ?>
                </div>
            </div>
        </div>
    </div>


  <!-- Edit Unit Modal -->
<div class="modal fade" id="editUnitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Edit Allocated Units & Phase</h5>
        <!-- FIX: Naya Cross Button -->
        <button type="button" class="btn-close" aria-label="Close" onclick="closeModalManually()"></button>
      </div>
      <div class="modal-body">
        <form id="editUnitForm">
            <input type="hidden" id="edit_tx_id">
            <div class="mb-3">
                <label class="fw-bold">Transaction ID</label>
                <input type="text" id="display_tx_id" class="form-control" readonly disabled>
            </div>
           <div class="mb-3">
                <label class="fw-bold">Select Phase</label>
                <select id="edit_phase_id" class="form-select" required>
                    <option value="">-- Select Phase --</option>
                    <?php foreach($phases as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= $p['phase_name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="fw-bold">Allotted Plots / Unit Numbers</label>
                <input type="text" id="edit_units" class="form-control" placeholder="e.g. A1, A2" required>
                <small class="text-muted">Separate multiple units by comma.</small>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <!-- FIX: Naya Close Button -->
        <button type="button" class="btn btn-secondary" onclick="closeModalManually()">Close</button>
        <button type="button" class="btn btn-success" onclick="updateUnit()">Update Units</button>
      </div>
    </div>
  </div>
</div>
  <!-- ============================================== -->
    <!-- CLEARED & OPTIMIZED SCRIPTS -->
    <!-- ============================================== -->
    
    <!-- 1. Bootstrap 5 Bundle JS (Yeh modal aur dropdowns ke liye zaroori hai, Bootstrap 3 hata diya gaya hai) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- 2. Core Template JS -->
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
    <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
    <script src="../resources/vendors/quill/quill.min.js"></script>
    <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
    <script src="../resources/js/editorDemo.js"></script>
    <script src="../resources/js/data-table.js"></script>
    
    <!-- 3. Select2 (Single Version) -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <!-- 4. DataTables & Buttons -->
    <!-- (Note: jQuery already head tag me v3.6.0 loaded hai, dobara 3.7 load karne ki zarurat nahi hai) -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    
    <script>
    $(document).ready(function () {
        $('#salesTable').DataTable({
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    filename: 'Sales_Report_' + new Date().toLocaleDateString(),
                    exportOptions: { columns: ':not(:last-child)' }
                }
            ]
        });
    });

    function cancelSale(id) {
        if(!confirm("CANCELLING WILL REVERT LAND TO PARENT. Proceed?")) return;
        $.ajax({
            url: 'cancel_sale.php',
            type: 'POST',
            data: { action: 'cancel_sale', sale_id: id },
            dataType: 'json',
            success: function(data) {
                alert(data.message);
                if(data.status === 'success') location.reload();
            }
        });
    }
function openEditModal(tx_id) {
        $('#edit_tx_id').val(tx_id);
        $('#display_tx_id').val(tx_id);
        $('#edit_units').val('Loading...');
        
        $.ajax({
            url: window.location.href, 
            type: 'POST',
            data: { action: 'fetch_edit_data', tx_id: tx_id },
            dataType: 'json',
            success: function(res) {
                $('#edit_units').val(res.units || '');
                
                if(res.phase_id) {
                    $('#edit_phase_id').val(res.phase_id).change();
                } else {
                    $('#edit_phase_id').val('').change();
                }
                
                // Classic jQuery tarika - Yeh kisi bhi purane template me chal jayega
                $('#editUnitModal').modal('show');
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", error);
                alert("Failed to fetch plot details. Check console.");
            }
        });
    }

    // Modal close karne ka guaranteed function
    function closeModalManually() {
        $('#editUnitModal').modal('hide');
    }
function updateUnit() {
    var tx_id = $('#edit_tx_id').val();
    var units = $('#edit_units').val();
    var phase = $('#edit_phase_id').val();
    
    if(!units || !phase) {
        alert("Please enter both Phase and Unit numbers.");
        return;
    }
    
    if(!confirm("Are you sure you want to change the plot allocation for this transaction?")) return;

    $.ajax({
        // 🔥 FIX 1: Dynamic URL yahan bhi lagayein
        url: window.location.href, 
        type: 'POST',
        data: { action: 'update_unit', tx_id: tx_id, new_unit: units, new_phase: phase },
        dataType: 'json',
        success: function(res) {
            alert(res.message);
            if(res.status === 'success') {
                location.reload();
            }
        },
        error: function(xhr, status, error) {
            console.error("Update AJAX Error:", error);
            alert("An error occurred while updating.");
        }
    });
}
    </script>
</body>
</html>