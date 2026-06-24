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


// =========================================================
// 1. AJAX HANDLER: FETCH PLOTS BASED ON PHASE & STATUS
// =========================================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_plots') {
    $phase_id = $_POST['phase_id'];
    $status = $_POST['status'];

    try {
        // Query to get plots, total paid sum, and single net amount
        $sql = "SELECT 
                    p.unit_number, 
                    p.status, 
                    p.transaction_id,
                    (SELECT SUM(actual_paid) FROM receipt_vouchers WHERE transaction_id = p.transaction_id AND fees_type != 'Admission') as total_paid,
                    (SELECT net_amount FROM tbl_sales WHERE transaction_id = p.transaction_id LIMIT 1) as net_amount
                FROM tbl_plots p
                WHERE p.phase_id = :phase_id AND p.status = :status ORDER BY CAST(REGEXP_SUBSTR(p.unit_number, '^[0-9]+') AS UNSIGNED), p.unit_number";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['phase_id' => $phase_id, 'status' => $status]);
        $plots = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($plots as $plot) {
            $color = 'gray'; // Default
            $status_lower = strtolower(trim($plot['status']));

            // 🔥 FIXED STATUS COLORS
            if ($status_lower === 'sold') {
                $color = '#dc3545'; // RED
            } elseif ($status_lower === 'active' || $status_lower === 'available') {
                $color = '#198754'; // GREEN
            } else {
                // 🔥 BOOKED SLABS LOGIC
                $net = (float)$plot['net_amount'];
                $paid = (float)$plot['total_paid'];

                $perc = ($net > 0) ? ($paid / $net * 100) : 0;

                if ($perc >= 0 && $perc <= 10) {
                    $color = '#0d6efd'; // Blue
                } elseif ($perc > 10 && $perc <= 30) {
                    $color = '#d63384'; // Pink
                } elseif ($perc > 30 && $perc <= 70) {
                    $color = '#fd7e14'; // Orange
                } else {
                    $color = '#6f42c1'; // Purple
                }
            }

            $result[] = [
                'unit_number' => $plot['unit_number'],
                'color' => $color
            ];
        }

        echo json_encode(['status' => 'success', 'data' => $result]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// --- GET PHASE LIST FOR DROPDOWN ---
$stmt_phases = $pdo->query("SELECT id, phase_name FROM tbl_phase ORDER BY phase_name ASC");
$phases = $stmt_phases->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers</title>

    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link href="../assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themify-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .remarks-cell textarea {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            width: 100%;
            min-width: 200px;
            min-height: 80px;
            box-sizing: border-box;
            resize: vertical;
        }

        .plots-container {
            background: #fff;
            padding: 20px;
            border: 2px solid #fff;
            box-shadow: 1px 3px 12px 4px #988f8f;
            border-radius: 8px;
            margin-bottom: 20px;
            min-height: 200px;
        }

        .plots-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding: 10px;
        }

        .plot-square {
            width: 70px;
            height: 50px;
            border-radius: 6px;
            line-height: 50px;
            border: 2px solid #000;
            color: white;
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s ease;
            font-size: 14px;
            font-weight: bold;
            box-sizing: border-box;
        }

        .plot-square:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        /* LEGEND CSS */
        .slab-legend {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        .slab-item {
            display: flex;
            align-items: center;
            margin: 5px 15px 5px 0;
        }
        .slab-color {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            margin-right: 8px;
            border: 1px solid #000;
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            animation: fadeIn 0.3s ease-in-out;
        }

        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            width: 95%;
            max-width: 1200px;
            max-height: 90vh;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideIn 0.3s ease-in-out;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .close-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-body {
            padding: 0;
            max-height: calc(90vh - 80px);
            overflow-y: auto;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            min-width: 1000px;
        }

        .details-table th {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 15px 12px;
            border-bottom: 2px solid #dee2e6;
        }

        .details-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }

        /* =========================================
           🔥 VOUCHER & PRINT CSS FOR MODAL
           ========================================= */
        @media screen {
            .print-only-header { display: none !important; }
            .voucher-box {
                width: 100%;
                border: none;
                padding: 0;
                margin: 0;
                background: transparent;
            }
            .voucher-box::before { display: none; }
        }

        .voucher-box {
            position: relative;
            overflow: hidden;
            border-radius: 5px;
            z-index: 1;
            box-sizing: border-box;
        }

        .voucher-box::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 500px;
            height: 500px;
            background: url('../../image/harihomes1-logo.png') no-repeat center;
            background-size: contain;
            opacity: 0.12;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: -1;
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 15px;
            background: transparent;
        }
        .header-logo { width: 22%; }
        .logo-image { width: 180px; }
        .iso { font-size: 10px; margin-left: 10px; }
        .header-text { width: 78%; text-align: center; }
        .company-title { font-size: 29px; font-weight: 700; }
        .cin-text { font-size: 13px; font-weight: 700; }
        .small-text { font-size: 13px; line-height: 1.4; }

        .voucher-heading-wrapper {
            text-align: center;
            margin: -5px 0 15px;
            border-bottom: 1px solid #000;
            padding-bottom: 8px;
        }
        .main-heading {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .sub-heading { font-size: 13px; font-weight: 600; text-transform: uppercase; }

        /* =========================================
           🔥 PRINT CSS: ABSOLUTE DOM ISOLATION 🔥
           ========================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm !important;
            }
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                background: #fff !important;
            }
            .no-print { display: none !important; }

            /* --- 1. MAIN GRID PRINTING --- */
            /* Hide all direct children of body EXCEPT our print area */
            body.printing-main-active > *:not(#printable-area) {
                display: none !important;
            }
            
            body.printing-main-active {
                margin: 0 !important;
                padding: 0 !important;
            }
            
            #printable-area {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 auto !important;
                padding: 10px !important;
                border: none !important;
                box-shadow: none !important;
            }
            
            #printable-area .plots-grid {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 15px !important; /* Perfect gap */
                width: 100% !important;
                justify-content: flex-start !important;
            }
            
            #printable-area .plot-square {
                width: 60px !important;  /* Good readable size */
                height: 40px !important; 
                line-height: 40px !important;
                font-size: 14px !important; 
                border: 2px solid #000 !important;
                border-radius: 4px !important;
            }

            #printable-area .slab-legend {
                padding: 10px 15px !important;
                margin-bottom: 15px !important;
                border: 1px solid #000 !important;
                width: 100% !important;
                display: block !important;
            }
            #printable-area .slab-legend h5 {
                font-size: 13px !important;
                margin-bottom: 8px !important;
                color: #000 !important;
            }
            #printable-area .slab-item span {
                font-size: 11px !important;
                color: #000 !important;
            }
            #printable-area .slab-color {
                width: 14px !important;
                height: 14px !important;
                margin-right: 6px !important;
            }

            #printable-area .print-only-header { display: block !important; margin-bottom: 15px !important; width: 100% !important;}
            #printable-area .header-logo img { width: 150px !important; }
            #printable-area .company-title { font-size: 22px !important; }
            #printable-area .small-text { font-size: 11px !important; }
            #printable-area .main-heading { font-size: 18px !important; margin-bottom: 5px !important;}

            /* --- 2. MODAL RECORD PRINTING --- */
            body.printing-modal-active > *:not(#detailsModal) {
                display: none !important;
            }
            body.printing-modal-active { margin: 0 !important; padding: 0 !important; }
            
            #detailsModal {
                position: relative !important;
                display: block !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            #detailsModal .modal-content {
                border: none !important;
                box-shadow: none !important;
                width: 100% !important;
                position: static !important;
                transform: none !important;
            }
            #detailsModal .modal-header { display: none !important; }
            #detailsModal .print-only-header { display: block !important; }
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">

                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper">

                        <div class="filter-section border-primary bg-white p-3 rounded shadow-sm mb-3" style="border-top: 4px solid #0d6efd;">
                            <h4 class="mb-4 text-primary fw-bold">Dynamic Plot Status Monitor</h4>
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="fw-bold">Select Phase</label>
                                    <select id="filter_phase" class="form-control border-primary">
                                        <option value="">-- Choose Phase --</option>
                                        <?php foreach ($phases as $ph): ?>
                                            <option value="<?= $ph['id'] ?>"><?= htmlspecialchars($ph['phase_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold">Booking Status</label>
                                    <select id="filter_status" class="form-control border-primary">
                                        <option value="Booked">Booked</option>
                                        <option value="Sold">Sold</option>
                                        <option value="Active">Active</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12 stretch-card p-0">
                            <div class="card">
                                <div class="card-body">

                                    <div class="plots-container voucher-box" id="printable-area">
                                        
                                        <!-- PRINT HEADER -->
                                        <div class="print-only-header">
                                            <div class="header-wrap">
                                                <div class="header-logo">
                                                    <img src="../../image/harihomes1-logo.png" class="logo-image">
                                                    <div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div>
                                                </div>
                                                <div class="header-text">
                                                    <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                                    <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                                    <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                                    <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                                                    <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                                                </div>
                                            </div>
                                            <div class="voucher-heading-wrapper">
                                                <div class="main-heading">Dynamic Plot Status Report</div>
                                            </div>
                                        </div>

                                        <!-- PRINT BUTTON AREA -->
                                        <div class="row align-items-center mb-3 no-print bg-light p-2 rounded border">
                                            <div class="col-md-8">
                                                <h4 id="display_title" class="mb-0 text-dark fw-bold">Select a Phase to view plots</h4>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <button type="button" class="btn btn-primary btn-sm shadow" onclick="printMainScreen()">
                                                    <i class="fas fa-print"></i> Print Plots Grid
                                                </button>
                                            </div>
                                        </div>

                                        <!-- LEGEND -->
                                        <div class="slab-legend">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h5 class="fw-bold text-primary">Booked Plots (Payment Slabs):</h5>
                                                    <div class="d-flex flex-wrap">
                                                        <div class="slab-item"><div class="slab-color" style="background-color: #0d6efd;"></div><span class="fw-bold">0% - 10%</span></div>
                                                        <div class="slab-item"><div class="slab-color" style="background-color: #d63384;"></div><span class="fw-bold">10% - 30%</span></div>
                                                        <div class="slab-item"><div class="slab-color" style="background-color: #fd7e14;"></div><span class="fw-bold">30% - 70%</span></div>
                                                        <div class="slab-item"><div class="slab-color" style="background-color: #6f42c1;"></div><span class="fw-bold">70% - 100%</span></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 border-start">
                                                    <h5 class="fw-bold text-dark">Other Plot Status:</h5>
                                                    <div class="d-flex flex-wrap">
                                                        <div class="slab-item"><div class="slab-color" style="background-color: #dc3545;"></div><span class="fw-bold text-danger">Sold Plots</span></div>
                                                        <div class="slab-item"><div class="slab-color" style="background-color: #198754;"></div><span class="fw-bold text-success">Active Plots</span></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="plots-grid" id="dynamic-plots-grid">
                                            <div class="no-data" style="width: 100%;">Please select a Phase from the dropdown above.</div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <div id="detailsModal" class="modal-overlay" onclick="closeModal(event)">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h4 id="detailsTitle" class="modal-title">Plot/Payment Details</h4>
                                    <div style="display:flex; gap:10px; align-items:center;">
                                        <!-- Update Print function call here -->
                                        <button class="btn btn-light btn-sm fw-bold no-print" onclick="printModalScreen()" style="color:#000;">
                                            <i class="fas fa-print"></i> Print Records
                                        </button>
                                        <button class="close-btn no-print" onclick="closeDetails()">×</button>
                                    </div>
                                </div>
                                <div class="modal-body">
                                    <div id="detailsContent">
                                        <div class="loading">Loading records...</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <?php include 'employee-footer.php'; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function() {
            function loadPlots() {
                let phase_id = $('#filter_phase').val();
                let status = $('#filter_status').val();
                let phase_name = $('#filter_phase option:selected').text();

                if (!phase_id) {
                    $('#display_title').text('Select a Phase to view plots');
                    $('#dynamic-plots-grid').html('<div class="no-data" style="width: 100%;">Please select a Phase from the dropdown above.</div>');
                    return;
                }

                $('#display_title').text(`${status} Plots in ${phase_name}`);
                $('#dynamic-plots-grid').html('<div class="loading" style="width: 100%;">Fetching data from server...</div>');

                $.ajax({
                    url: window.location.href, 
                    type: 'POST',
                    data: { action: 'fetch_plots', phase_id: phase_id, status: status },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status === 'success') {
                            let html = '';
                            if (res.data.length > 0) {
                                res.data.forEach(function(plot) {
                                    html += `<div class="plot-square shadow-sm" style="background: ${plot.color};" onclick="fetchProductDetails('${plot.unit_number}')">
                                                <span>${plot.unit_number}</span>
                                             </div>`;
                                });
                            } else {
                                html = `<div class="no-data text-danger" style="width: 100%;">No ${status} plots found in this phase.</div>`;
                            }
                            $('#dynamic-plots-grid').html(html);
                        } else {
                            $('#dynamic-plots-grid').html(`<div class="no-data text-danger" style="width: 100%;">Error: ${res.message}</div>`);
                        }
                    },
                    error: function(xhr, err) {
                        $('#dynamic-plots-grid').html('<div class="no-data text-danger" style="width: 100%;">Critical Error. Check console.</div>');
                    }
                });
            }

            $('#filter_phase, #filter_status').on('change', loadPlots);
        });

        function fetchProductDetails(productName) {
            const detailsModal = document.getElementById('detailsModal');
            const detailsContent = document.getElementById('detailsContent');
            const detailsTitle = document.getElementById('detailsTitle');

            detailsModal.style.display = 'block';
            document.body.style.overflow = 'hidden'; 
            detailsTitle.textContent = `Payment Details - Unit: ${productName}`;
            detailsContent.innerHTML = '<div class="loading">Loading payment records...</div>';

            fetch('fetch_productplot_details.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'productname=' + encodeURIComponent(productName)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.records.length > 0) {
                        displayProductDetails(data.records, productName);
                    } else {
                        detailsContent.innerHTML = '<div class="no-data">No payment records found for this unit.</div>';
                    }
                })
                .catch(error => {
                    detailsContent.innerHTML = '<div class="no-data">Error loading data. Please try again.</div>';
                });
        }

        function displayProductDetails(records, productName) {
            const detailsContent = document.getElementById('detailsContent');
            
            let tableHTML = `
            <div class="voucher-box">
                <div class="print-only-header">
                    <div class="header-wrap">
                        <div class="header-logo"><img src="../../image/harihomes1-logo.png" class="logo-image"><div class="iso text-danger">(An ISO 9001:2015 Certified Company)</div></div>
                        <div class="header-text">
                            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                            <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                            <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                        </div>
                    </div>
                    <div class="voucher-heading-wrapper"><div class="main-heading">Plot Payment Details</div><div class="sub-heading">Unit No : ${productName}</div></div>
                </div>
                <div class="table-container">
                    <table class="details-table table table-bordered">
                        <thead>
                            <tr>
                                <th>Sr. No.</th><th>Invoice ID</th><th>Customer Name</th><th>Net Amount</th><th>Pay Amount</th><th>Created Date</th><th>Due Amount</th><th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            records.forEach((record, index) => {
                tableHTML += `<tr>
                    <td>${index + 1}</td>
                    <td><strong>${record.invoice_id || '-'}</strong></td>
                    <td>${record.customer_name || '-'}</td>
                    <td class="amount-cell">₹${parseFloat(record.net_amount||0).toLocaleString('en-IN')}</td>
                    <td class="amount-cell">₹${parseFloat(record.payamount||0).toLocaleString('en-IN')}</td>
                    <td>${formatDate(record.created_date)}</td>
                    <td class="due-amount">₹${parseFloat(record.due_amount||0).toLocaleString('en-IN')}</td>
                    <td>${record.remarks || '-'}</td>
                </tr>`;
            });
            tableHTML += `</tbody></table></div></div>`;
            detailsContent.innerHTML = tableHTML;
        }

        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-IN') + ' ' + date.toLocaleTimeString('en-IN', {hour: '2-digit', minute: '2-digit'});
        }

        function closeDetails() {
            document.getElementById('detailsModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function closeModal(event) { if (event.target === event.currentTarget) closeDetails(); }
        document.addEventListener('keydown', function(event) { if (event.key === 'Escape') closeDetails(); });

        /* =========================================
           🔥 THE ULTIMATE JS PRINT FIX 🔥
           ========================================= */
        function printMainScreen() {
            var printArea = document.getElementById('printable-area');
            var originalParent = printArea.parentNode;
            var placeholder = document.createElement('div');
            placeholder.id = 'print-placeholder';
            
            // Mark original location
            originalParent.insertBefore(placeholder, printArea);

            // Move the grid OUT of the dashboard to the very top (Body)
            document.body.appendChild(printArea);
            document.body.classList.add('printing-main-active');

            window.print();

            // Put it right back instantly after print dialog closes
            setTimeout(function() {
                document.body.classList.remove('printing-main-active');
                originalParent.insertBefore(printArea, placeholder);
                originalParent.removeChild(placeholder);
            }, 500);
        }

        function printModalScreen() {
            var modalArea = document.getElementById('detailsModal');
            document.body.appendChild(modalArea);
            document.body.classList.add('printing-modal-active');
            
            window.print();
            
            setTimeout(function() {
                document.body.classList.remove('printing-modal-active');
                document.querySelector('.content-wrapper').appendChild(modalArea);
            }, 500);
        }
    </script>
</body>

</html>