<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start(); // 🔥 NAYA: Session start kiya gaya hai
include_once 'connectdb.php';

try {
    $pdo->beginTransaction();

    // 🔥 NAYA: Logged-in member ki ID nikalo
    if (!isset($_SESSION['sponsor_id'])) {
        throw new Exception("Session expired! Please login again.");
    }
    $logged_in_member_id = $_SESSION['sponsor_id']; 

    $tx_id = trim($_POST['tx_id']);
    $customer_id = trim($_POST['customer_id'] ?? ''); 
    $booking_date = !empty($_POST['booking_date']) ? $_POST['booking_date'] : date('Y-m-d'); 
    
    $rate_per_sqft = (float)($_POST['rate_sqft'] ?? 0); 
    $selling_sqft = (float)($_POST['selling_sqft'] ?? 0);
    $net_amount = (float)($_POST['net_amount_hidden'] ?? 0);
    
    $plot_phase = trim($_POST['plot_phase'] ?? ''); 
    
    $selected_ids = !empty($_POST['selected_plot_ids']) ? explode(',', $_POST['selected_plot_ids']) : [];
    $adj_from = trim($_POST['adj_from'] ?? ''); 
    $adj_with = trim($_POST['adj_with'] ?? ''); 
    
    $is_open_booking = isset($_POST['is_open_booking']) ? true : false;
    $final_sale_plot_id = NULL; 

    // --- STEP 0: CLEANUP ---
    $pdo->prepare("DELETE FROM tbl_payment_plans WHERE transaction_id = ?")->execute([$tx_id]);
    
    $stmt_check = $pdo->prepare("SELECT customer_name FROM tbl_sales WHERE transaction_id = ? LIMIT 1");
    $stmt_check->execute([$tx_id]);
    $existing_sale = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($existing_sale && empty($customer_id)) {
        $customer_id = $existing_sale['customer_name']; 
    }

    if (empty($customer_id)) {
        throw new Exception("Customer ID is missing. Cannot process request.");
    }

    // ====================================================================
    // 🔥 PLOT SELECTION & ADJUSTMENT LOGIC (STATUS = 'Pending')
    // ====================================================================
    if (!$is_open_booking) {
        if (empty($selected_ids)) {
            throw new Exception("No plots selected.");
        }

        $total_selected_sqft = 0;
        foreach ($selected_ids as $p_id) {
            $stmt_sqft = $pdo->prepare("SELECT actual_sqft FROM tbl_plots WHERE id = ?");
            $stmt_sqft->execute([$p_id]);
            $total_selected_sqft += (float)$stmt_sqft->fetchColumn();

            $stmt = $pdo->prepare("UPDATE tbl_plots SET status = 'Pending', transaction_id = ? WHERE id = ?");
            $stmt->execute([$tx_id, $p_id]);
        }

        $diff = $selling_sqft - $total_selected_sqft;
        $final_sale_plot_id = $selected_ids[0]; 

        // ADJUSTMENT LOGIC
        if (abs($diff) > 0.01) {
            if ($diff > 0) {
                if (!empty($adj_from)) {
                    $adj_array = array_map('trim', explode(',', $adj_from));
                    $target_unit = end($adj_array); 

                    $stmt_ph = $pdo->prepare("SELECT id FROM tbl_phase WHERE phase_name = ? LIMIT 1");
                    $stmt_ph->execute([$plot_phase]);
                    $phase_id = $stmt_ph->fetchColumn();

                    $current_base_unit = $adj_with; 

                    foreach ($adj_array as $u_num) {
                        $stmt_p = $pdo->prepare("SELECT * FROM tbl_plots WHERE unit_number = ? AND phase_id = ? AND status = 'Active' LIMIT 1");
                        $stmt_p->execute([$u_num, $phase_id]);
                        $p_row = $stmt_p->fetch(PDO::FETCH_ASSOC); 

                        if (!$p_row) continue;

                        if ($current_base_unit) validateAdjacency($pdo, $current_base_unit, $u_num, $phase_id);

                        $isFixedDependency = false;
                        $p_data_check = json_decode($p_row['plot_data'] ?? '{}', true);
                        $selfFixed = strtolower((string)($p_data_check['boundaries']['fixed'] ?? 'no'));
                        if ($selfFixed === 'yes' || $selfFixed === 'true' || $selfFixed === '1') {
                            $isFixedDependency = true;
                        }

                        if ($u_num !== $target_unit) {
                            $pdo->prepare("UPDATE tbl_plots SET status = 'Pending', transaction_id = ? WHERE id = ?")->execute([$tx_id, $p_row['id']]);
                            $diff -= (float)$p_row['actual_sqft'];
                            $current_base_unit = $p_row['unit_number'];
                        } else {
                            if ($isFixedDependency) {
                                throw new Exception("Plot {$u_num} is a Fixed dependency. It cannot be split.");
                            }
                            splitPlotPending($pdo, $p_row, $diff, $tx_id, $current_base_unit);
                        }
                    }
                }
            } else {
                $stmt_w = $pdo->prepare("SELECT * FROM tbl_plots WHERE unit_number = ? AND transaction_id = ? AND status = 'Pending' LIMIT 1");
                $stmt_w->execute([$adj_with, $tx_id]);
                $target = $stmt_w->fetch(PDO::FETCH_ASSOC);

                if ($target) {
                    $new_plot_a_sqft = (float)$target['actual_sqft'] + $diff; 
                    splitPlotPending($pdo, $target, $new_plot_a_sqft, $tx_id, null);
                }
            }
        }
    } 

    // --- 4. Main Sale Entry (Status = 'Pending', WITH member_id) ---
    // 🔥 NAYA UPDATE: Queries me 'member_id' add kar diya gaya hai 🔥
    if ($existing_sale) {
        $updSale = $pdo->prepare("UPDATE tbl_sales SET plot_id = ?, customer_name = ?, actual_sqft = ?, rate_per_sqft = ?, net_amount = ?, booking_date = ?, status = 'Pending', member_id = ? WHERE transaction_id = ?");
        $updSale->execute([$final_sale_plot_id, $customer_id, $selling_sqft, $rate_per_sqft, $net_amount, $booking_date, $logged_in_member_id, $tx_id]);
    } else {
        $insSale = $pdo->prepare("INSERT INTO tbl_sales (plot_id, customer_name, actual_sqft, rate_per_sqft, net_amount, transaction_id, booking_date, status, member_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insSale->execute([$final_sale_plot_id, $customer_id, $selling_sqft, $rate_per_sqft, $net_amount, $tx_id, $booking_date, 'Pending', $logged_in_member_id]);
    }

    // --- 5. Payment Plan Entry ---
    $pref = $_POST['payment_pref'] ?? '';
    $plan_name = $_POST['selected_plan_name'] ?? '';
    $duration = $_POST['plan_duration'] ?? '';

    if (!empty($pref) && !empty($plan_name)) {
        $plan_type = ($pref == 'schedule') ? 'Schedule' : 'EMI';
        $discount_to_save = ($plan_type == 'Schedule') ? 0 : (float)($_POST['plan_discount'] ?? 0);
        $dp_to_save = (float)($_POST['downpayment_amt'] ?? 0);

        $insPlan = $pdo->prepare("INSERT INTO tbl_payment_plans (transaction_id, plan_type, plan_name, duration, down_payment, discount_applied, net_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insPlan->execute([$tx_id, $plan_type, $plan_name, $duration, $dp_to_save, $discount_to_save, $net_amount]);
    }

    $pdo->commit();
    echo "<script>alert('Booking Request Sent Successfully! Status is Pending.'); window.location.href='request_sale.php';</script>";
    exit;

} catch (Exception $e) { 
    if ($pdo->inTransaction()) $pdo->rollBack(); 
    $error_msg = addslashes($e->getMessage());
    echo "<script>alert('{$error_msg}'); history.back();</script>";
    exit;
}

// (Yahan neeche validateAdjacency aur splitPlotPending functions wahi same rahenge jo the)
function validateAdjacency($pdo, $base_unit, $target_unit, $phase_id) {
    if (empty($base_unit)) return true;
    $stmt = $pdo->prepare("SELECT plot_data FROM tbl_plots WHERE unit_number = ? AND phase_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$base_unit, $phase_id]);
    $base_plot = $stmt->fetchColumn();
    if ($base_plot) {
        $base_data = json_decode($base_plot, true);
        $bounds = $base_data['boundaries'] ?? [];
        $checkMatch = function($boundary, $target) {
            if (empty($boundary)) return false;
            return preg_match('/\b' . preg_quote($target, '/') . '\b/i', $boundary);
        };
        if ($checkMatch($bounds['north'] ?? '', $target_unit) || $checkMatch($bounds['south'] ?? '', $target_unit) || $checkMatch($bounds['east'] ?? '', $target_unit) || $checkMatch($bounds['west'] ?? '', $target_unit)) return true;
    }
    throw new Exception("Error: Plot {$target_unit} is NOT in the boundary of Plot {$base_unit}.");
}

function splitPlotPending($pdo, $target, $sqft_to_book, $tx_id, $adj_with_unit_number) {
    $orig_sqft = (float)$target['actual_sqft'];
    $sqft_active = $orig_sqft - abs($sqft_to_book);
    $unit_num = $target['unit_number'];

    $last_char = substr($unit_num, -1);
    if (is_numeric($last_char)) { $u_booked = $unit_num . "a"; $u_active = $unit_num . "b"; } 
    else { $u_booked = $unit_num . "1"; $u_active = $unit_num . "2"; }

    $pdo->prepare("UPDATE tbl_plots SET status = 'Inactive' WHERE id = ?")->execute([$target['id']]);

    $p_data = json_decode($target['plot_data'] ?? '{}', true);
    $b_booked = $p_data; $b_active = $p_data;
    if(!isset($b_booked['boundaries'])) $b_booked['boundaries'] = [];
    if(!isset($b_active['boundaries'])) $b_active['boundaries'] = [];

    $split_direction = 'east'; 
    $base_data = null;
    $base_plot_id = null;

    if ($adj_with_unit_number) {
        $stmt_base = $pdo->prepare("SELECT id, plot_data FROM tbl_plots WHERE unit_number = ? AND phase_id = ? ORDER BY id DESC LIMIT 1");
        $stmt_base->execute([$adj_with_unit_number, $target['phase_id']]);
        $base_row = $stmt_base->fetch(PDO::FETCH_ASSOC);
        
        if ($base_row && $base_row['plot_data']) {
            $base_plot_id = $base_row['id'];
            $base_data = json_decode($base_row['plot_data'], true);
            $base_bounds = $base_data['boundaries'] ?? [];

            $checkMatch = function($boundary, $target_unit) {
                if (empty($boundary)) return false;
                return preg_match('/\b' . preg_quote($target_unit, '/') . '\b/i', $boundary);
            };

            if ($checkMatch($base_bounds['north'] ?? '', $unit_num)) { $split_direction = 'north'; }
            elseif ($checkMatch($base_bounds['south'] ?? '', $unit_num)) { $split_direction = 'south'; }
            elseif ($checkMatch($base_bounds['east'] ?? '', $unit_num)) { $split_direction = 'east'; }
            elseif ($checkMatch($base_bounds['west'] ?? '', $unit_num)) { $split_direction = 'west'; }
        }
    }

    if ($split_direction == 'north') { $b_booked['boundaries']['north'] = "Plot " . $u_active; $b_active['boundaries']['south'] = "Plot " . $u_booked; } 
    elseif ($split_direction == 'south') { $b_booked['boundaries']['south'] = "Plot " . $u_active; $b_active['boundaries']['north'] = "Plot " . $u_booked; } 
    elseif ($split_direction == 'west') { $b_booked['boundaries']['west'] = "Plot " . $u_active; $b_active['boundaries']['east'] = "Plot " . $u_booked; } 
    else { $b_booked['boundaries']['east'] = "Plot " . $u_active; $b_active['boundaries']['west'] = "Plot " . $u_booked; }

    $insA = $pdo->prepare("INSERT INTO tbl_plots (phase_id, unit_number, actual_sqft, status, transaction_id, parent_id, plot_data) VALUES (?, ?, ?, 'Pending', ?, ?, ?)");
    $insA->execute([$target['phase_id'], $u_booked, abs($sqft_to_book), $tx_id, $target['id'], json_encode($b_booked)]);

    $insB = $pdo->prepare("INSERT INTO tbl_plots (phase_id, unit_number, actual_sqft, status, transaction_id, parent_id, plot_data) VALUES (?, ?, ?, 'Active', ?, ?, ?)");
    $insB->execute([$target['phase_id'], $u_active, $sqft_active, NULL, $target['id'], json_encode($b_active)]);
    
    if ($base_data && $base_plot_id) {
        $base_data['boundaries'][$split_direction] = "Plot " . $u_booked;
        $pdo->prepare("UPDATE tbl_plots SET plot_data = ? WHERE id = ?")->execute([json_encode($base_data), $base_plot_id]);
    }
}
?>