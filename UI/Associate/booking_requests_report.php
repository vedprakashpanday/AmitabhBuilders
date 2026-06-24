<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// Check login
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$logged_in_sponsor_id = $_SESSION['sponsor_id'];

/* =========================================================================
   🔥 CORE LOGIC: FETCHING ALL SALES/BOOKING REQUESTS
========================================================================= */

// 1. Fetch Main Sales Data with Joins
// Note: Assuming customer_details has customer_name. If you only want to show 
// this logged-in associate's data, you might need to add a WHERE clause if 
// customer_details has a sponsor_id column. Currently fetching all requests.
$query = "
    SELECT 
        s.transaction_id,
        s.actual_sqft,
        s.net_amount,
        s.booking_date,
        s.status,
        c.customer_name as cust_name,
        ph.phase_name,
        p.plot_data
    FROM tbl_sales s
    LEFT JOIN customer_details c ON s.customer_name = c.customer_id COLLATE utf8mb4_general_ci
    LEFT JOIN tbl_plots p ON s.plot_id = p.id
    LEFT JOIN tbl_phase ph ON p.phase_id = ph.id
    WHERE s.member_id = ?
    ORDER BY s.id DESC
";
$stmt = $pdo->prepare($query);
// 🔥 Execute with logged_in_sponsor_id 🔥
$stmt->execute([$logged_in_sponsor_id]);
$sales_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch All Plots Grouped by Transaction ID (To show comma separated multiple plots)
$plot_query = "SELECT transaction_id, unit_number FROM tbl_plots WHERE transaction_id IS NOT NULL AND transaction_id != ''";
$plot_stmt = $pdo->prepare($plot_query);
$plot_stmt->execute();

$tx_plots_map = [];
while ($row = $plot_stmt->fetch(PDO::FETCH_ASSOC)) {
    $tx_plots_map[$row['transaction_id']][] = $row['unit_number'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Booking Requests</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .card-custom { 
            background: #fff; 
            border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
            border: 1px solid #efefef; 
            padding: 30px;
        }
        .table thead th { 
            background: #f8f9fa !important; 
            color: #4b49ac !important; 
            font-size: 12px; 
            font-weight: 700; 
            text-transform: uppercase; 
            border-bottom: 2px solid #e1e5ee;
            padding: 15px 10px;
        }
        .table tbody td { 
            vertical-align: middle; 
            font-size: 13px;
            padding: 12px 10px;
            border-bottom: 1px solid #f1f3f9;
        }
        .table tbody tr:hover { background-color: #fbfcff !important; }

        /* Custom Search Box & Buttons Layout */
        div.dataTables_wrapper div.dataTables_filter { text-align: right; margin-bottom: 0; }
        div.dataTables_wrapper div.dataTables_filter input { 
            width: 250px;
            border: 1px solid #ced4da; 
            border-radius: 30px; 
            padding: 6px 15px; 
            outline: none;
        }
        div.dataTables_wrapper div.dataTables_length { display: none; }
        
        .badge-soft-warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .badge-soft-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .badge-soft-danger  { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include "associate-headersidepanel.php"; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        
                        <div class="col-md-12">
                            <div class="card-custom">
                                
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                                    <div>
                                        <h3 class="text-primary fw-bold mb-1"><i class="mdi mdi-file-document-box-multiple-outline me-2"></i>Booking Requests Report</h3>
                                        <p class="text-muted small mb-0">View all your submitted sales requests and their current status.</p>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="bookingRequestTable" class="table table-hover w-100">
                                        <thead>
                                            <tr>
                                                <th>Tx ID</th>
                                                <th>Customer Name</th>
                                                <th>Phase</th>
                                                <th>Category</th>
                                                <th>Selected Plots</th>
                                                <th class="text-center">Area (SqFt)</th>
                                                <th class="text-end">Net Amount</th>
                                                <th>Booking Date</th>
                                                <th class="text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sales_data as $row): 
                                                $tx_id = $row['transaction_id'];
                                                $phase = !empty($row['phase_name']) ? $row['phase_name'] : 'N/A';
                                                $customer = !empty($row['cust_name']) ? $row['cust_name'] : 'Unknown Customer';
                                                
                                                // Extract Unit Category from JSON
                                                $category = 'Plot';
                                                if (!empty($row['plot_data'])) {
                                                    $jd = json_decode($row['plot_data'], true);
                                                    if (isset($jd['unit_category'])) {
                                                        $category = ucfirst($jd['unit_category']);
                                                    }
                                                }

                                                // Get all plots for this transaction
                                                $selected_plots = 'N/A';
                                                if (isset($tx_plots_map[$tx_id])) {
                                                    $selected_plots = implode(', ', $tx_plots_map[$tx_id]);
                                                }

                                                // Formatting
                                                $sqft = (float)$row['actual_sqft'];
                                                $amount = number_format((float)$row['net_amount'], 2);
                                                $date = date('d M Y', strtotime($row['booking_date']));
                                                $status = ucfirst(strtolower(trim($row['status'] ?? 'Pending')));

                                                // Status Badge Logic
                                                $badge_class = 'badge-soft-warning'; // Default Pending
                                                if ($status === 'Booked') $badge_class = 'badge-soft-success';
                                                elseif ($status === 'Sold') $badge_class = 'badge-soft-danger';
                                            ?>
                                                <tr>
                                                    <td class="fw-bold text-primary"><?= htmlspecialchars($tx_id) ?></td>
                                                    <td class="fw-bold text-dark"><?= htmlspecialchars($customer) ?></td>
                                                    <td><?= htmlspecialchars($phase) ?></td>
                                                    <td><span class="badge bg-light text-secondary border"><?= htmlspecialchars($category) ?></span></td>
                                                    <td class="fw-bold text-info"><?= htmlspecialchars($selected_plots) ?></td>
                                                    <td class="text-center fw-bold"><?= $sqft ?></td>
                                                    <td class="text-end fw-bold text-success">₹ <?= $amount ?></td>
                                                    <td class="text-muted fw-bold"><?= $date ?></td>
                                                    <td class="text-center">
                                                        <span class="badge <?= $badge_class ?> px-3 py-2 shadow-sm"><?= htmlspecialchars($status) ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>

                    </div>
                    <?php include "associate-footer.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            setTimeout(function() {
                $('#bookingRequestTable').DataTable({
                    "pageLength": 15,
                    "ordering": true,
                    "order": [[0, "desc"]], // Automatically sort by newest transaction first
                    "language": {
                        "search": "",
                        "searchPlaceholder": "Search anything...",
                        "emptyTable": "No booking requests found."
                    },
                    // Custom DOM to align Excel button and Search box
                    "dom": '<"d-flex justify-content-between align-items-center mb-3"<"export-btn"B><"search-box"f>>rt<"bottom"p><"clear">',
                    "buttons": [
                        {
                            extend: 'excelHtml5',
                            text: '<i class="mdi mdi-file-excel me-1"></i> Download Excel',
                            className: 'btn btn-success btn-sm fw-bold shadow-sm rounded-pill px-4',
                            title: 'Booking_Requests_Report',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5, 6, 7, 8]
                            }
                        }
                    ]
                });
            }, 300);
        });
    </script>
</body>
</html>