<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// लॉगिन चेक
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

// ==========================================
// 1. AJAX ACTION: FETCH REPORT & SUMMARY
// ==========================================
if (isset($_POST['action']) && $_POST['action'] == 'fetch_report') {
    $raw_telecaller = trim($_POST['telecaller']);
    // ID निकालने के लिए (Name (ID) से ID अलग करना)
    preg_match('/\((.*?)\)/', $raw_telecaller, $matches);
    $telecaller_id = isset($matches[1]) ? $matches[1] : $raw_telecaller;

    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $category = $_POST['category']; // 'all', 'general', or 'interested'

if ($category == 'general') {
    $where_status = "status = 'general'";
} elseif ($category == 'interested') {
    $where_status = "status != 'general'";
} else {
    $where_status = "1=1"; // 'All' के लिए कोई फ़िल्टर नहीं (1=1 हमेशा true होता है)
}

    try {
        // 1. वर्क समरी के लिए काउंट
        $sqlCount = "SELECT COUNT(*) FROM interested_customer 
                     WHERE assigned_telecaller = ? 
                     AND DATE(created_at) BETWEEN ? AND ? 
                     AND $where_status";
        $stmtCount = $pdo->prepare($sqlCount);
        $stmtCount->execute([$telecaller_id, $start_date, $end_date]);
        $lead_count = $stmtCount->fetchColumn();

        // 2. डेटा लिस्ट के लिए रोज (Rows)
        $sqlData = "SELECT * FROM interested_customer 
                    WHERE assigned_telecaller = ? 
                    AND DATE(created_at) BETWEEN ? AND ? 
                    AND $where_status 
                    ORDER BY Date(created_at) DESC";
        $stmtData = $pdo->prepare($sqlData);
        $stmtData->execute([$telecaller_id, $start_date, $end_date]);
        $rows = $stmtData->fetchAll(PDO::FETCH_ASSOC);

        // ==========================================
        // 🔥 PRINT ONLY HEADER & WATERMARK 🔥
        // ==========================================
        echo '<div class="print-only">
                <div class="watermark"><img id="Img" src="../../image/harihomes1-logo.png" /></div>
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
                <div class="text-center fw-bold mb-3" style="font-size:18px; text-decoration:underline;">TELECALLER PERFORMANCE REPORT</div>
              </div>';

        // ==========================================
        // 🔥 WORK SUMMARY (WITH PRINT BUTTON) 🔥
        // ==========================================
        echo '<div class="card shadow-sm mb-4 border-primary">
                <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                    <span>WORK SUMMARY</span>
                    <button class="btn btn-light btn-sm fw-bold text-primary no-print" onclick="window.print()"><i class="mdi mdi-printer"></i> Print</button>
                </div>
                <div class="card-body">
                    <div class="row text-center summary-row">
                        <div class="col-md-3 border-end"><b>Telecaller:</b> <br>' . htmlspecialchars($raw_telecaller) . '</div>
                        <div class="col-md-3 border-end"><b>Date Range:</b> <br>' . date('d-M-y', strtotime($start_date)) . ' to ' . date('d-M-y', strtotime($end_date)) . '</div>
                        <div class="col-md-3 border-end"><b>Category:</b> <br>' . ucfirst($category) . '</div>
                        <div class="col-md-3"><h4 class="text-primary mb-0">' . $lead_count . '</h4><b>Leads Found</b></div>
                    </div>
                </div>
            </div>';

        if (count($rows) > 0) {
            echo '<div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <th>Customer Name</th>
                                <th>Mobile</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>';
            foreach ($rows as $row) {
                echo '<tr>
                      <td>' . (!empty($row['date']) ? date('d-M-Y', strtotime($row['date'])) : '-') . '</td>
                        <td>' . htmlspecialchars($row['cust_name'] ?? 'N/A') . '</td>
                        <td>' . htmlspecialchars($row['mobile'] ?? 'N/A') . '</td>
                        <td><span class="badge ' . ($row['status'] == 'general' ? 'bg-secondary' : 'bg-success') . '">' . strtoupper($row['status']) . '</span></td>
                        <td>' . htmlspecialchars($row['remark'] ?? '-') . '</td>
                      </tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="alert alert-warning text-center">No leads found for this criteria.</div>';
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
    exit;
}

// ==========================================
// 2. FETCH TELECALLERS FOR DATALIST
// ==========================================
$telecaller_list = [];
$db_error_msg = "";

try {
    $sqlTid = "SELECT DISTINCT ic.assigned_telecaller, 
                      COALESCE(adm.full_name, tr.m_name, 'Unknown') as name
               FROM interested_customer ic
               LEFT JOIN adm_regist adm ON ic.assigned_telecaller COLLATE utf8mb4_general_ci = adm.member_id COLLATE utf8mb4_general_ci
               LEFT JOIN tbl_regist tr ON ic.assigned_telecaller COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci
               WHERE ic.assigned_telecaller IS NOT NULL AND TRIM(ic.assigned_telecaller) != ''";

    $stmtTid = $pdo->query($sqlTid);

    if ($stmtTid) {
        $telecaller_list = $stmtTid->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $db_error_msg = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Telecaller Work Report | Amitabh Builders</title>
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
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">

    <style>
        .custom-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: none;
            margin-top: 20px;
        }

        .card-header-blue {
            background: #5472d4;
            color: #fff;
            text-align: center;
            padding: 15px;
            font-size: 20px;
            font-weight: 600;
            border-radius: 12px 12px 0 0;
        }

        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: #555;
        }

        /* HEADER CSS (Visible only on print) */
        @media screen {
            .print-only {
                display: none !important;
            }
        }

        .header-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 15px;
            width: 100%;
            position: relative;
            z-index: 1;
            background: #fff;
        }

        .header-logo {
            width: 18%;
            text-align: left;
        }

        .logo-image {
            width: 140px;
            height: auto;
        }

        .iso {
            font-size: 7px;
            color: #c00000;
            font-weight: bold;
            margin-top: 5px;
            text-align: center;
            width: 140px;
        }

        .header-text {
            width: 65%;
            text-align: center;
        }

        .company-title {
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
            color: #000;
        }

        .cin-text {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .small-text {
            font-size: 11px;
            line-height: 1.2;
        }

        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
        }

        .watermark img {
            width: 70%;
            max-width: 600px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 10mm 15mm 10mm !important;
            }

            body {
                background: #fff !important;
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            .franchise_nav_menu,
            .navbar {
                display: none !important;
            }

            .print-only {
                display: block !important;
            }

            .logo-image {
                width: 140px;
                height: auto;
            }

            .iso {
                font-size: 7px;
                color: #c00000;
                font-weight: bold;
                margin-top: 5px;
                text-align: center;
                width: 140px;
            }

            .company-title {
                font-size: 21px;
                font-weight: 900;
                letter-spacing: 0.5px;
                margin-bottom: 3px;
                color: #000;
            }

            .small-text {
                font-size: 11px;
                line-height: 1.4;
            }

            .custom-card {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .watermark {
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                z-index: 0 !important;
            }

            table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            table,
            th,
            td {
                border: 1px solid #000 !important;
            }

            th {
                background-color: #f2f2f2 !important;
                color: #000 !important;
            }

            #reportResult {
                width: 100% !important;
                display: block !important;
            }

            /* 🔥 FIX FOR SUMMARY COLUMNS STACKING IN PRINT 🔥 */
            .card {
                border: 1px solid #ccc !important;
                margin-bottom: 20px !important;
            }

            .card-header {
                padding: 10px !important;
                border-bottom: 1px solid #ccc !important;
            }

            .row {
                display: flex !important;
                flex-wrap: nowrap !important;
                width: 100% !important;
                margin: 0 !important;
                align-items: center !important;
            }

            .col-md-3 {
                flex: 0 0 25% !important;
                max-width: 25% !important;
                width: 25% !important;
                padding: 10px !important;
            }

            .border-end {
                border-right: 1px solid #ccc !important;
            }
        }
    </style>
</head>

<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <div class="franchise_nav_menu no-print">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>

                <div class="main-panel w-100">
                    <div class="content-wrapper p-4">
                        <div class="row justify-content-center">
                            <div class="col-md-11">

                                <div class="custom-card mb-4 no-print border">
                                    <div class="card-header-blue">Telecaller Performance Report</div>
                                    <div class="card-body p-4">
                                        <?php if (!empty($db_error_msg)): ?>
                                            <div class="alert alert-danger fw-bold"><i class="mdi mdi-alert"></i> Database Error: <?= htmlspecialchars($db_error_msg) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($telecaller_list) && empty($db_error_msg)): ?>
                                            <div class="alert alert-warning fw-bold"><i class="mdi mdi-information"></i> No Telecallers found! (Table is empty or no one is assigned yet).</div>
                                        <?php endif; ?>

                                        <form id="reportForm">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label text-primary">Assigned Telecaller</label>
                                                    <input type="text" id="tele_input" class="form-control fw-bold border-primary" list="teleList" placeholder="Search Telecaller..." required>
                                                    <datalist id="teleList">
                                                        <?php foreach ($telecaller_list as $tc): ?>
                                                            <option value="<?= htmlspecialchars($tc['name']) ?> (<?= htmlspecialchars($tc['assigned_telecaller']) ?>)"></option>
                                                        <?php endforeach; ?>
                                                    </datalist>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Start Date</label>
                                                    <input type="date" id="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">End Date</label>
                                                    <input type="date" id="end_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                                </div>
                                                <div class="col-md-2">
                                                     <label class="form-label">Category</label>
                                               <select id="category" class="form-select fw-bold">
                                                    <option value="all">All</option>
                                                    <option value="general">General</option>
                                                    <option value="interested">Interested</option>
                                                </select>
                                                </div>
                                            </div>
                                            <div class="text-center mt-4 border-top pt-3">
                                                <button type="submit" class="btn btn-primary px-5 rounded-pill shadow">Generate Report</button>
                                                <button type="button" onclick="window.location.reload()" class="btn btn-secondary px-4 rounded-pill ms-2">Reset</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div id="reportResult" class="custom-card p-4" style="display:none;"></div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>

    <script>
        $(document).ready(function() {
            $('#reportForm').on('submit', function(e) {
                e.preventDefault();

                let data = {
                    action: 'fetch_report',
                    telecaller: $('#tele_input').val(),
                    start_date: $('#start_date').val(),
                    end_date: $('#end_date').val(),
                    category: $('#category').val()
                };

                $('#reportResult').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><br>Processing Report...</div>').show();

                $.post('', data, function(res) {
                    $('#reportResult').html(res);
                });
            });
        });
    </script>
</body>

</html>