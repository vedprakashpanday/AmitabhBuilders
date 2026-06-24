<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";   // Make sure $pdo connection is here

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

header('Content-Type: application/json');

// 🔥 1. URL/POST se Data Receive Karna
// Agar AJAX se aa raha hai toh POST, agar direct URL hit hai toh GET (Donon handle kar liya)
$sale_id = trim($_POST['sale_id'] ?? $_GET['sale_id'] ?? '');
$tx_id = trim($_POST['allot_tx'] ?? $_GET['allot_tx'] ?? '');

try {
    if (empty($sale_id) || empty($tx_id)) {
        throw new Exception("Error: Missing Sale ID or Transaction ID.");
    }
    
    $pdo->beginTransaction();

    // 🔥 2. Sirf usi exact Sale ko Verify karna
    $stmt = $pdo->prepare("SELECT id, transaction_id, plot_id FROM tbl_sales WHERE id = ? AND transaction_id = ? AND status != 'Cancelled'");
    $stmt->execute([$sale_id, $tx_id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$sale) {
        throw new Exception("Transaction not found or already cancelled.");
    }

    $has_plot = !empty($sale['plot_id']); // Pata karo ki Plot allot hua tha ya Open Booking thi

    // 🔥 3. Sale ka status 'Cancelled' kar diya
    $pdo->prepare("UPDATE tbl_sales SET status = 'Cancelled' WHERE id = ?")->execute([$sale_id]);

    // ======================================================================
    // 🔥 4. PLOT RESTORATION LOGIC (ONLY IF PLOT WAS ALLOTTED)
    // ======================================================================
    if ($has_plot) {
        
        // Step A: Split Plots (a/b ya 1/2) Handle karein jo is transaction me the
        $stmt_splits = $pdo->prepare("SELECT * FROM tbl_plots WHERE transaction_id = ? AND parent_id IS NOT NULL");
        $stmt_splits->execute([$tx_id]);
        $split_plots = $stmt_splits->fetchAll(PDO::FETCH_ASSOC);

        foreach ($split_plots as $plot_deal) {
            $current = $plot_deal;
            
            while ($current && !empty($current['parent_id'])) {
                $parent_id = $current['parent_id'];
                
                // Taaza data nikalo
                $stmt_curr = $pdo->prepare("SELECT * FROM tbl_plots WHERE id = ?");
                $stmt_curr->execute([$current['id']]);
                $current = $stmt_curr->fetch(PDO::FETCH_ASSOC);
                
                if (!$current) break;

                $unit_name = $current['unit_number'];
                $last_char = substr($unit_name, -1);
                $base_name = substr($unit_name, 0, -1);
                
                // Partner Unit Dhoondho
                $partner_char = '';
                if ($last_char === 'a') $partner_char = 'b';
                elseif ($last_char === 'b') $partner_char = 'a';
                elseif ($last_char === '1') $partner_char = '2';
                elseif ($last_char === '2') $partner_char = '1';
                
                if (!$partner_char) { $current = null; break; }

                $unit_partner = $base_name . $partner_char;

                // Partner Plot check karo
                $stmt_p = $pdo->prepare("SELECT * FROM tbl_plots WHERE unit_number = ? AND parent_id = ? AND status = 'Active'");
                $stmt_p->execute([$unit_partner, $parent_id]);
                $partner_plot = $stmt_p->fetch(PDO::FETCH_ASSOC);

                if ($partner_plot) {
                    // Dono child free hain! Inhe delete karo.
                    $pdo->prepare("DELETE FROM tbl_plots WHERE id = ? OR id = ?")->execute([$current['id'], $partner_plot['id']]);
                    
                    // Baap ko Active karo aur uska transaction_id NULL karo
                    $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE id = ?")->execute([$parent_id]);
                    
                    // Padosiyo (Neighbors) ki boundary theek karo
                    $phase_id = $current['phase_id'];
                    $search1 = '%"Plot ' . $unit_name . '"%';
                    $search2 = '%"Plot ' . $unit_partner . '"%';
                    
                    $stmt_adj = $pdo->prepare("SELECT id, plot_data FROM tbl_plots WHERE phase_id = ? AND (plot_data LIKE ? OR plot_data LIKE ?)");
                    $stmt_adj->execute([$phase_id, $search1, $search2]);
                    $adj_plots = $stmt_adj->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($adj_plots as $adj) {
                        $adj_data = json_decode($adj['plot_data'], true);
                        $changed = false;
                        
                        if (isset($adj_data['boundaries'])) {
                            foreach (['north', 'south', 'east', 'west'] as $dir) {
                                if (isset($adj_data['boundaries'][$dir])) {
                                    if ($adj_data['boundaries'][$dir] === "Plot " . $unit_name || $adj_data['boundaries'][$dir] === "Plot " . $unit_partner) {
                                        $adj_data['boundaries'][$dir] = "Plot " . $base_name;
                                        $changed = true;
                                    }
                                }
                            }
                        }
                        
                        if ($changed) {
                            $pdo->prepare("UPDATE tbl_plots SET plot_data = ? WHERE id = ?")->execute([json_encode($adj_data), $adj['id']]);
                        }
                    }

                    // Chain upar check karne ke liye current ko parent bana do
                    $stmt_next = $pdo->prepare("SELECT * FROM tbl_plots WHERE id = ?");
                    $stmt_next->execute([$parent_id]);
                    $current = $stmt_next->fetch(PDO::FETCH_ASSOC);
                } else {
                    // Partner free nahi hai, isliye ise sirf Active karo, Delete mat karo
                    $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = 'COUPLED' WHERE id = ?")->execute([$current['id']]);
                    $current = null; // Loop break
                }
            }
        }

        // Step B: Jo Normal (bina kate hue) plots is sale me the, unhe Active aur unka transaction_id NULL kar do
        $pdo->prepare("UPDATE tbl_plots SET status = 'Active', transaction_id = NULL WHERE transaction_id = ?")->execute([$tx_id]);
    } 
    // ======================================================================
    // END PLOT RESTORATION LOGIC
    // ======================================================================

    $pdo->commit();
    echo json_encode(["status" => "success", "message" => "Sale successfully cancelled." . ($has_plot ? " Plots are now available." : " Open Booking removed.")]);

    header('Location: pending_allotments.php'); // Redirect back to pending allotments page

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>