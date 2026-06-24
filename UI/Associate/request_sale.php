<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include_once 'connectdb.php';

// Check login
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$is_allotment_mode = false;
$allot_data = [];
$next_tx_id = "JV/SALE/00001";

// Agar URL me allot_tx aaya hai, toh Allotment Mode ON karo
if (isset($_GET['allot_tx'])) {
    $is_allotment_mode = true;
    $tx_id_to_allot = urldecode($_GET['allot_tx']);

    $stmt_allot = $pdo->prepare("SELECT s.*, c.customer_name as cust_name FROM tbl_sales s LEFT JOIN customer_details c ON s.customer_name = c.customer_id COLLATE utf8mb4_general_ci WHERE s.transaction_id = ? LIMIT 1");
    $stmt_allot->execute([$tx_id_to_allot]);
    $allot_data = $stmt_allot->fetch(PDO::FETCH_ASSOC);

    if ($allot_data) {
        $next_tx_id = $allot_data['transaction_id'];
    } else {
        echo "<script>alert('Transaction not found!'); window.location.href='dashboard.php';</script>";
        exit;
    }
} else {
    // 🔥 ORIGINAL LOGIC: Next Sale ID generate karo (JV/SALE/...) 🔥
    try {
        $stmt = $pdo->query("SELECT transaction_id FROM tbl_sales ORDER BY id DESC LIMIT 1");
        $last_tx = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($last_tx) {
            $parts = explode('/', $last_tx['transaction_id']);
            $last_num = (int)end($parts);
            $next_tx_id = "JV/SALE/" . str_pad($last_num + 1, 5, '0', STR_PAD_LEFT);
        }
    } catch (Exception $e) {
        $next_tx_id = "JV/SALE/00001";
    }
}

$stmt = $pdo->query("SELECT phase_name FROM tbl_phase ORDER BY phase_name");
$phaseOptions = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Request Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">

    <style>
        .readonly-gray {
            background-color: #f8f9fa !important;
            border: 1px solid #ddd;
        }

        #plot_grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(75px, 1fr));
            gap: 12px;
            padding: 25px;
            background: #fff;
        }

        .plot-box {
            width: 75px;
            height: 75px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
            border-radius: 8px;
            border: 1px solid #ddd;
            transition: 0.2s;
            position: relative;
            font-size: 13px;
        }

        .plot-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .plot-sold {
            background-color: #ffebee;
            color: #c62828;
            cursor: not-allowed;
        }

        .plot-booked {
            background-color: #fff3cd;
            color: #856404;
            cursor: not-allowed;
        }

        .selected-plot {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 2px solid #0043a4 !important;
        }

        .plot-coupled {
            background-color: #f3e5f5 !important;
            color: #6a1b9a !important;
            border: 2px solid #9c27b0 !important;
        }

        .plan-card {
            cursor: pointer;
            border: 2px solid #eee;
            border-radius: 10px;
            transition: 0.3s;
        }

        .selected-plan-border {
            border-color: #198754 !important;
            background-color: #f0fff4 !important;
        }

        .xsmall {
            font-size: 11px;
        }

        .adj-selected {
            border: 4px solid #ffc107 !important;
            box-shadow: 0 0 10px #ffc107;
        }

        .chain-member {
            background-color: #fd7e14 !important;
            color: white !important;
            border: 2px solid #d45700 !important;
        }



        .plot-pending {
            background-color: #fff3cd;
            color: #856404;
            cursor: not-allowed;
            border: 2px solid #ffeeba;
        }

        .selected-plot {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 2px solid #0043a4 !important;
        }

        .form-switch .form-check-input {
    --bs-form-switch-bg: url(data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='rgba%280, 0, 0, 0.25%29'/%3e%3c/svg%3e);
    width: 2em;
    margin-left: -0.5em;
    background-image: var(--bs-form-switch-bg);
    background-position: left center;
    border-radius: 2em;
    transition: background-position .15s 
ease-in-out;
    }
    </style>
</head>

<body class="sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include "associate-headersidepanel.php"; ?>

                <div class="container bg-white p-4 rounded shadow-sm mt-4 mb-5">

                    <form id="saleForm" method="POST" action="process_sale_request.php">
                        <h4 class="text-warning mb-4 border-bottom pb-2"><i class="mdi mdi-clipboard-text"></i> Unit Booking Request</h4>

                        <div class="row g-3 mb-4">
                            <div class="col-md-2">
                                <label class="fw-bold small">Tx ID</label>
                                <input type="text" class="form-control readonly-gray" value="<?= $next_tx_id; ?>" readonly>
                                <input type="hidden" name="tx_id" value="<?= $next_tx_id; ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="fw-bold small">Phase</label>
                                <select name="plot_phase" id="plot_phase_input" class="form-select border-primary" required>
                                    <option value="">Select Phase</option>
                                    <?php foreach ($phaseOptions as $phase) echo "<option value='$phase'>$phase</option>"; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="fw-bold small">Unit Category</label>
                                <select name="unit_category" id="unit_category_input" class="form-select border-primary" required>
                                    <option value="">Select Category</option>
                                    <option value="plot">Plot</option>
                                    <option value="villa">Villa</option>
                                    <option value="both">Plot & Villa</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="fw-bold small text-primary">Selected Plots (Type or Click)</label>
                                <input type="text" id="multi_plots" name="multi_plots" class="form-control border-primary" placeholder="e.g. 5, 6, 9a">
                                <input type="hidden" name="selected_plot_ids" id="selected_plot_ids">
                            </div>

                            <?php
                            $stmt_cust = $pdo->query("SELECT customer_id, customer_name FROM customer_details ORDER BY customer_name ASC");
                            $customers = $stmt_cust->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <div class="col-md-3">
                                <label class="fw-bold small">Customer Name</label>
                                <input type="text" name="customer_name" id="customer_name_input" class="form-control" list="customerList" autocomplete="off" required
                                    value="<?= $is_allotment_mode ? htmlspecialchars($allot_data['cust_name'] ?? '') : '' ?>"
                                    <?= $is_allotment_mode ? 'readonly style="background-color: #e9ecef;"' : '' ?>>
                                <input type="hidden" name="customer_id" id="customer_id_hidden" value="<?= $is_allotment_mode ? htmlspecialchars($allot_data['customer_name'] ?? '') : '' ?>">
                                <datalist id="customerList">
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['customer_id'] ?> - <?= htmlspecialchars($c['customer_name']) ?>" data-id="<?= $c['customer_id'] ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>

                            <?php if (!$is_allotment_mode): ?>
                                <div class="col-md-3 mt-4">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input border-primary" type="checkbox" id="is_open_booking" name="is_open_booking" value="1">
                                        <label class="form-check-label fw-bold text-primary" for="is_open_booking">Open Booking (No Plot)</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-4 p-3 bg-light rounded border">
                            <div class="col-md-4"><label class="small fw-bold">Actual Total Area</label><input type="text" id="orig_sqft" class="form-control readonly-gray" readonly></div>
                            <div class="col-md-4">
                                <label class="small fw-bold text-danger">Selling Sqft</label>
                                <input type="number" name="selling_sqft" id="selling_sqft" class="form-control border-danger fw-bold"
                                    value="<?= $is_allotment_mode ? htmlspecialchars($allot_data['actual_sqft'] ?? '') : '' ?>"
                                    <?= $is_allotment_mode ? 'readonly style="background-color: #f8d7da;"' : '' ?>>
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold">Rate/Sqft</label>
                                <?php
                                $calc_rate = '';
                                if ($is_allotment_mode && !empty($allot_data['actual_sqft'])) {
                                    $calc_rate = round($allot_data['net_amount'] / $allot_data['actual_sqft'], 2);
                                }
                                ?>
                                <input type="number" id="rate_sqft" name="rate_sqft" class="form-control" step="0.01" value="<?= htmlspecialchars($calc_rate) ?>">
                            </div>
                            <div class="col-md-3"><label class="small fw-bold text-success">Discount (%)</label><input type="number" id="disc_perc" class="form-control border-success" value="0"></div>
                            <div class="col-md-3"><label class="small fw-bold text-success">Discount (₹)</label><input type="number" id="disc_amt" class="form-control border-success" value="0"></div>
                            <div class="col-md-3">
                                <label class="small fw-bold text-primary">Booking Date</label>
                                <input type="date" name="booking_date" id="booking_date" class="form-control border-primary" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="card p-3 mb-4 border-info">
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    <label class="fw-bold mb-2">Customer Payment Preference</label>
                                    <select id="payment_pref" name="payment_pref" class="form-select border-info">
                                        <option value="">-- Select Option --</option>
                                        <option value="schedule">Payment Schedule Option</option>
                                        <option value="emi">Installment Schedule Option</option>
                                    </select>
                                </div>
                                <div class="col-md-9">
                                    <div id="plan_options_container" class="row g-2"></div>
                                </div>
                                <div id="discount_adjust_container" class="mt-3 p-3 border rounded bg-white" style="display:none;">
                                    <div class="row align-items-center">
                                        <div class="col-md-5">
                                            <label class="fw-bold small text-muted">Adjust Discount (%)</label>
                                            <div class="input-group">
                                                <input type="number" id="adj_disc_perc" name="adj_disc_perc" class="form-control border-primary fw-bold" step="0.01" value="0">
                                                <span class="input-group-text bg-primary text-white">%</span>
                                            </div>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="p-2 border-start">
                                                <small class="d-block text-muted">Selected Plan Default:</small>
                                                <span id="plan_default_display" class="badge bg-info text-dark fs-6">0%</span>
                                                <input type="hidden" id="original_plan_disc">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="selected_plan_name" id="selected_plan_name">
                            <input type="hidden" name="plan_discount" id="plan_discount" value="0">
                            <input type="hidden" name="downpayment_amt" id="input_dp_amt">
                            <input type="hidden" name="plan_duration" id="plan_duration">
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-8">
                                <div class="bg-dark text-white p-3 rounded d-flex justify-content-between align-items-center">
                                    <span>Actual Amt: ₹<span id="actual_amt_display">0.00</span></span>
                                    <span>PLC Avg: <span id="plc_display">0.00</span>%</span>
                                    <span>Discount: ₹<span id="total_disc_val">0</span></span>
                                    <h4 class="mb-0 text-warning">NET: ₹<span id="net_amt">0.00</span></h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" id="submit_btn" class="btn btn-warning w-100 fw-bold py-3 shadow-sm text-dark fs-6">
                                    <i class="mdi mdi-send"></i> Request Booking
                                </button>
                            </div>
                        </div>

                        <div id="adj_panel" class="card p-3 mb-4 bg-warning-subtle border-warning" style="display:none;">
                            <div class="row small align-items-center">
                                <div class="col-md-3"><b id="adj_status" class="text-danger"></b></div>
                                <div class="col-md-3">Adj With: <input type="text" id="adj_with" name="adj_with" class="border-0 bg-transparent fw-bold" readonly></div>
                                <div class="col-md-6">Adj From: <input type="text" id="adj_from" name="adj_from" class="border-0 bg-transparent fw-bold" readonly></div>
                            </div>
                        </div>

                        <input type="hidden" name="net_amount_hidden" id="net_amount_hidden">
                        <input type="hidden" name="selected_adjust_plot" id="selected_adjust_plot">
                        <input type="hidden" name="adjustment_type" id="adjustment_type">

                        <div id="plot_map_container" class="card shadow-sm mt-5" style="display:none;">
                            <div class="card-header bg-secondary text-white fw-bold d-flex justify-content-between align-items-center">
                                <span>Map Grid Selection</span>
                                <div class="d-flex gap-2">
                                    <input type="text" id="grid_search" class="form-control form-control-sm" style="width: 200px;" placeholder="Search Plot (e.g. 5 or 1-10)">
                                    <button type="button" id="clear_search" class="btn btn-light btn-sm">Clear</button>
                                </div>
                            </div>
                            <div id="plot_grid" class="bg-light"></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php include "associate-footer.php"; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        const plans = {
            schedule: [{
                    name: 'Immediate Payment',
                    days: '30 Days',
                    dp_perc: 15,
                    disc_perc: 0
                },
                {
                    name: 'Short Term Payment',
                    days: '90 Days',
                    dp_perc: 25,
                    disc_perc: 0
                },
                {
                    name: 'Mid-term Payment',
                    days: '180 Days',
                    dp_perc: 40,
                    disc_perc: 0
                },
                {
                    name: 'Annual Payment',
                    days: '360 Days',
                    dp_perc: 50,
                    disc_perc: 0
                }
            ],
            emi: [{
                    name: 'Executive EMI Plan',
                    months: '24 Months'
                },
                {
                    name: 'Standard EMI Plan',
                    months: '36 Months'
                },
                {
                    name: 'Extended EMI Plan',
                    months: '48 Months'
                },
                {
                    name: 'Premium EMI Plan',
                    months: '60 Months'
                }
            ]
        };

        let state = {
            origSqft: 0,
            sellSqft: 0,
            charges: {},
            plotCount: 0,
            adjMode: false,
            adjRequired: 0,
            adjWith: null,
            adjFrom: [],
            sellSqftManuallyChanged: false
        };

        function calculateEverything() {
            let sellInput = document.getElementById('selling_sqft');
            let rateInput = document.getElementById('rate_sqft');
            let sellSqft = parseFloat(sellInput.value) || 0;
            let rate = parseFloat(rateInput.value) || 0;
            let actualAmt = sellSqft * rate;

            document.getElementById('actual_amt_display').innerText = actualAmt.toLocaleString('en-IN');

            let sumPerc = 0;
            if (state.charges && typeof state.charges === 'object') {
                Object.values(state.charges).forEach(val => {
                    if (typeof val === 'object' && val !== null) {
                        Object.values(val).forEach(v => sumPerc += (parseFloat(v) || 0));
                    } else {
                        sumPerc += (parseFloat(val) || 0);
                    }
                });
            } else {
                sumPerc = parseFloat(state.charges) || 0;
            }

            let avgPlc = sumPerc / (state.plotCount || 1);
            document.getElementById('plc_display').innerText = avgPlc.toFixed(2);

            let dPerc = parseFloat(document.getElementById('disc_perc').value) || 0;
            let dAmt = parseFloat(document.getElementById('disc_amt').value) || 0;
            let pDiscPerc = parseFloat(document.getElementById('plan_discount').value) || 0;

            let totalDisc = (actualAmt * (dPerc + pDiscPerc) / 100) + dAmt;
            let net = (actualAmt + (actualAmt * avgPlc / 100)) - totalDisc;

            document.getElementById('total_disc_val').innerText = totalDisc.toFixed(0);
            document.getElementById('net_amt').innerText = net.toLocaleString('en-IN', {
                minimumFractionDigits: 2
            });
            document.getElementById('net_amount_hidden').value = net.toFixed(2);

            let diff = sellSqft - state.origSqft;

            if (Math.abs(diff) > 0.1) {
                state.adjMode = true;
                $('#adj_panel').show();
                if (diff < 0) {
                    $('#adj_status').html(`<b class="text-success">Case: Split Selection.</b> Click a plot to split.`);
                    $('#adj_from').closest('.col-md-6').hide();
                    state.adjFrom = [];
                } else {
                    $('#adj_from').closest('.col-md-6').show();
                    recalculateAdj();
                    updateAdjUI();
                }
            } else {
                state.adjMode = false;
                $('#adj_panel').hide();
                resetAdj();
            }
        }

        function syncPlotData(input) {
            let phase = $('#plot_phase_input').val();
            let category = $('#unit_category_input').val();
            if (!input || !phase) return;

            $.ajax({
                url: 'fetch_multi_plots.php',
                method: 'POST',
                data: {
                    plot_string: input,
                    plot_phase: phase,
                    unit_category: category
                },
                success: function(res) {
                    let data = (typeof res === 'object') ? res : JSON.parse(res);
                    if (data.status === "success") {
                        state.origSqft = parseFloat(data.total_sqft) || 0;
                        state.charges = data.charges || {};
                        state.plotCount = parseInt(data.plot_count) || 1;
                        $('#orig_sqft').val(state.origSqft);

                        <?php if (!isset($is_allotment_mode) || !$is_allotment_mode): ?>
                            if (!state.sellSqftManuallyChanged) {
                                $('#selling_sqft').val(state.origSqft);
                            }
                        <?php endif; ?>

                        $('#selected_plot_ids').val(data.ids.join(','));
                        $('.plot-box').removeClass('selected-plot');
                        if (data.units) {
                            data.units.forEach(u => {
                                $(`.plot-box[data-unit="${u.toString()}"]`).addClass('selected-plot');
                            });
                        }
                        calculateEverything();
                        renderPaymentPlans();
                    } else {
                        // 🔥 NEW SECURITY: Show Backend Alert and Clear inputs
                        alert("❌ " + data.message);

                        // Clear inputs because invalid plot was typed
                        $('#multi_plots').val('');
                        $('#orig_sqft').val('0');
                        $('#selling_sqft').val('');
                        $('.plot-box').removeClass('selected-plot');
                        state.origSqft = 0;
                        calculateEverything();

                    }
                }
            });
        }

        function recalculateAdj() {
            let chainSum = 0;
            state.adjFrom.forEach(u => {
                chainSum += parseFloat($(`.plot-box[data-unit="${u}"]`).attr('data-sqft')) || 0;
            });
            state.adjRequired = Math.abs(parseFloat($('#selling_sqft').val()) - state.origSqft) - chainSum;
            if (state.adjRequired < 0) state.adjRequired = 0;
        }

        function updateAdjUI() {
            $('#adj_status').text((state.adjRequired > 0.1 ? "Pending Area: " : "Covered: ") + Math.abs(state.adjRequired).toFixed(2) + " sqft");
            $('#adj_with').val(state.adjWith || "");
            $('#adj_from').val(state.adjFrom.join(', '));
        }

        function resetAdj() {
            state.adjWith = null;
            state.adjFrom = [];
            $('.plot-box').removeClass('adj-selected chain-member');
        }

        function renderPaymentPlans() {
            let type = $('#payment_pref').val();
            let container = $('#plan_options_container').empty();
            $('#plan_discount').val(0);
            if (!type) return;

            let actualAmt = (parseFloat($('#selling_sqft').val()) || 0) * (parseFloat($('#rate_sqft').val()) || 0);

            plans[type].forEach(p => {
                let durationLabel = (type === 'schedule') ? p.days : p.months;
                let dpValue = p.dp_perc || 0;
                let priceLabel = (type === 'schedule') ? `DP: ₹${(actualAmt * dpValue / 100).toLocaleString('en-IN')}` : `Flexible EMI`;

                container.append(`<div class="col-md-3"><div class="card plan-card p-2 text-center shadow-sm" onclick="selectPlan('${p.name}', ${dpValue}, '${durationLabel}')"><small class="fw-bold d-block text-truncate">${p.name}</small><small class="badge bg-light text-dark mb-1">${durationLabel}</small><div class="mt-1 xsmall text-primary">${priceLabel}</div></div></div>`);
            });
            calculateEverything();
        }

        function selectPlan(name, dpPerc, duration) {
            $('.plan-card').removeClass('selected-plan-border');
            $(event.currentTarget).addClass('selected-plan-border');
            $('#selected_plan_name').val(name);
            $('#plan_duration').val(duration);
            let sellSqft = parseFloat($('#selling_sqft').val()) || 0;
            let rate = parseFloat($('#rate_sqft').val()) || 0;
            let dpAmount = (sellSqft * rate) * (dpPerc / 100);
            $('#input_dp_amt').val(dpAmount.toFixed(2));
            calculateEverything();
        }

        function applyMapFilters() {
            let selectedCat = $('#unit_category_input').val().toLowerCase();
            let query = $('#grid_search').val().trim().toLowerCase();
            let rangeMatch = query.match(/^(\d+)\s*-\s*(\d+)$/);

            $('.plot-box').each(function() {
                let el = $(this);
                let u = el.attr('data-unit').toLowerCase();
                let boxCat = el.attr('data-category') ? el.attr('data-category').toLowerCase() : 'plot';

                if (selectedCat !== "" && boxCat !== selectedCat) {
                    el.hide();
                    return;
                }
                if (query === "") {
                    el.show();
                    return;
                }

                if (rangeMatch) {
                    let start = parseInt(rangeMatch[1]);
                    let end = parseInt(rangeMatch[2]);
                    if (start > end) {
                        let temp = start;
                        start = end;
                        end = temp;
                    }
                    let unitNumMatch = u.match(/^(\d+)/);
                    if (unitNumMatch) {
                        let unitNum = parseInt(unitNumMatch[1]);
                        if (unitNum >= start && unitNum <= end) el.show();
                        else el.hide();
                    } else {
                        el.hide();
                    }
                } else {
                    if (u.includes(query)) el.show();
                    else el.hide();
                }
            });
        }

        $(document).ready(function() {
            $('#unit_category_input, #grid_search').on('input change', function() {
                applyMapFilters();
            });
            $('#clear_search').on('click', function() {
                $('#grid_search').val('');
                applyMapFilters();
            });

            $(document).on('change', '#multi_plots', function() {
                let val = $(this).val();
                let rawArr = val.split(',');
                let expandedArr = [];
                let hasDuplicate = false;
                let categoryMismatch = [];
                let selectedCategory = $('#unit_category_input').val().toLowerCase();

                if (!selectedCategory) {
                    alert("Please select a Unit Category first!");
                    $(this).val('');
                    return;
                }

                rawArr.forEach(item => {
                    let trimmed = item.trim();
                    if (trimmed === "") return;
                    let rangeMatch = trimmed.match(/^(\d+)\s*-\s*(\d+)$/);
                    let itemsToCheck = [];

                    if (rangeMatch) {
                        let start = parseInt(rangeMatch[1]);
                        let end = parseInt(rangeMatch[2]);
                        if (start > end) {
                            let temp = start;
                            start = end;
                            end = temp;
                        }
                        for (let i = start; i <= end; i++) itemsToCheck.push(i.toString());
                    } else {
                        itemsToCheck.push(trimmed);
                    }

                    itemsToCheck.forEach(plotStr => {
                        let box = $(`.plot-box[data-unit="${plotStr}"]`);
                        if (box.length > 0) {
                            let boxCat = box.attr('data-category');
                            if (boxCat && boxCat !== selectedCategory) {
                                categoryMismatch.push({
                                    unit: plotStr,
                                    cat: boxCat
                                });
                                return;
                            }
                        }
                        if (expandedArr.includes(plotStr)) hasDuplicate = true;
                        else expandedArr.push(plotStr);
                    });
                });

                if (categoryMismatch.length > 0) {
                    let msg = `Category mismatch:\n`;
                    categoryMismatch.forEach(m => {
                        msg += `- Unit ${m.unit} is '${m.cat.toUpperCase()}'\n`;
                    });
                    alert(msg);
                }
                if (hasDuplicate) alert("Duplicate entry removed!");

                $(this).val(expandedArr.join(', '));
                syncPlotData($(this).val().trim());
            });

            $('#plot_phase_input').on('change', function() {
                $.post('get_phase_map.php', {
                    phase_name: $(this).val()
                }, function(res) {
                    let plots = (typeof res === 'object') ? res : JSON.parse(res);
                    let html = '';

                    plots.forEach(p => {
                        if (p.status === 'Inactive' || p.status === 'Old') return;

                        // 🔥 Yahan humne plot_class calculate kiya hai
                        let plot_class = 'plot-active';
                        if (p.status.toLowerCase() === 'pending') plot_class = 'plot-pending';
                        else if (p.status.toLowerCase() === 'booked') plot_class = 'plot-booked';
                        else if (p.status.toLowerCase() === 'sold') plot_class = 'plot-sold';

                        let b = {
                            north: p.north || 'N/A',
                            south: p.south || 'N/A',
                            east: p.east || 'N/A',
                            west: p.west || 'N/A'
                        };
                        let tooltipText = `North: ${b.north} | South: ${b.south} | East: ${b.east} | West: ${b.west}`;
                        let u_cat = 'plot';
                        let fixed_units = 'no';
                        try {
                            let pd = (typeof p.plot_data === 'string') ? JSON.parse(p.plot_data) : p.plot_data;
                            if (pd && pd.unit_category) u_cat = pd.unit_category.toLowerCase();
                            if (pd && pd.boundaries && pd.boundaries.fixed) fixed_units = pd.boundaries.fixed.toString().trim();
                        } catch (e) {}

                        // 🔥 FIX: p.status_class ki jagah plot_class ka use kiya hai 🔥
                        html += `<div class="plot-box ${plot_class}" data-unit="${p.unit_number}" data-id="${p.id}" data-sqft="${p.sqft}" data-category="${u_cat}" data-fixed="${fixed_units}" data-bs-toggle="tooltip" data-bs-placement="top" title="${tooltipText} ${fixed_units !== 'no' ? ' | (FIXED NEIGHBORS)' : ''}">${p.unit_number}<br><small class="xsmall">${p.sqft}</small></div>`;
                    });
                    
                    $('#plot_grid').html(html);
                    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                    tooltipTriggerList.map(function(el) {
                        return new bootstrap.Tooltip(el, {
                            trigger: 'hover'
                        });
                    });
                    $('#plot_map_container').show();
                    applyMapFilters();
                });
            });

            $(document).on('input', '#selling_sqft', function() {
                state.sellSqftManuallyChanged = true;
                calculateEverything();
            });
            $(document).on('input change', '#rate_sqft, #disc_perc, #disc_amt', calculateEverything);
            $(document).on('change', '#payment_pref', function() {
                renderPaymentPlans();
                calculateEverything();
            });

            $(document).on('click', '.plot-box', function() {
                let el = $(this);

                // 🔥 NEW SECURITY: Block clicks on unavailable plots
                let classes = (el.attr('class') || '').toLowerCase();
                if (classes.includes('sold') || classes.includes('booked') || classes.includes('pending')) {
                    alert(`❌ This unit is not available! It is already marked as Booked, Sold, or Pending Approval.`);
                    return;
                }

                let unit = el.attr('data-unit').toString();
                let plotSqft = parseFloat(el.attr('data-sqft')) || 0;
                let diff = (parseFloat($('#selling_sqft').val()) || 0) - state.origSqft;
                let isFixedDependency = false;
                let selfFixedAttr = el.attr('data-fixed').toLowerCase();

                if (selfFixedAttr === 'yes' || selfFixedAttr === 'true' || selfFixedAttr === '1') isFixedDependency = true;

                if (state.adjMode && state.adjWith) {
                    let chainUnits = [state.adjWith, ...state.adjFrom];
                    chainUnits.forEach(cu => {
                        let cuFixedStr = $(`.plot-box[data-unit="${cu}"]`).attr('data-fixed');
                        if (cuFixedStr && cuFixedStr !== 'no' && cuFixedStr !== 'false') {
                            if (new RegExp('\\b' + unit + '\\b', 'i').test(cuFixedStr)) isFixedDependency = true;
                        }
                    });
                }

                if (state.adjMode) {
                    if (diff > 0.1 && state.adjWith === unit) {
                        state.adjWith = null;
                        el.removeClass('adj-selected');
                        updateAdjUI();
                        return;
                    }
                    if (state.adjFrom.includes(unit)) {
                        state.adjFrom = state.adjFrom.filter(u => u !== unit);
                        el.removeClass('chain-member');
                        recalculateAdj();
                        updateAdjUI();
                        return;
                    }

                    if (diff > 0.1) {
                        if (!state.adjWith || state.adjWith === unit) {
                            if (!el.hasClass('selected-plot')) {
                                alert("Select primary plot first.");
                                return;
                            }
                            state.adjWith = unit;
                            $('.plot-box').removeClass('adj-selected');
                            el.addClass('adj-selected');
                            updateAdjUI();
                        } else {
                            if (state.adjRequired <= 0.01) {
                                alert("✅ Area requirement is completely fulfilled!");
                                return;
                            }
                            let isBoundary = false;
                            let chainUnits = [state.adjWith, ...state.adjFrom];
                            for (let i = 0; i < chainUnits.length; i++) {
                                let cuEl = $(`.plot-box[data-unit="${chainUnits[i]}"]`);
                                let boundsStr = cuEl.attr('data-original-title') || cuEl.attr('title') || "";
                                if (new RegExp('\\b' + unit + '\\b', 'i').test(boundsStr)) {
                                    isBoundary = true;
                                    break;
                                }
                            }
                            if (!isBoundary) {
                                alert(`❌ Unit ${unit} is NOT a boundary/neighbor of any currently selected plots.`);
                                return;
                            }
                            if (isFixedDependency && state.adjRequired < plotSqft) {
                                alert(`⚠️ You can't split this plot. Required area is less than plot size.`);
                                return;
                            }

                            state.adjFrom.push(unit);
                            el.addClass('chain-member');
                            recalculateAdj();
                            updateAdjUI();
                        }
                    } else if (diff < -0.1) {
                        if (!el.hasClass('selected-plot')) {
                            alert("Select a blue plot to split.");
                            return;
                        }
                        state.adjWith = unit;
                        $('.plot-box').removeClass('adj-selected');
                        el.addClass('adj-selected');
                        $('#adj_with').val(unit);
                        $('#adj_status').html(`<b class="text-success">Ready to Split: Unit ${unit}</b>`);
                    }
                } else {
                    el.toggleClass('selected-plot');
                    let selected = [];
                    $('.selected-plot').each(function() {
                        selected.push($(this).attr('data-unit').toString());
                    });
                    $('#multi_plots').val(selected.join(', '));
                    syncPlotData($('#multi_plots').val());
                }
            });

            $('#saleForm').on('submit', function(e) {
                let isOpenBooking = $('#is_open_booking').is(':checked');
                if (!isOpenBooking && state.adjMode && Math.abs((parseFloat($('#selling_sqft').val()) || 0) - state.origSqft) > 0.1 && !state.adjWith) {
                    e.preventDefault();
                    alert("❌ Please select a plot on map to adjust/split.");
                    return false;
                }
                $('#submit_btn').prop('disabled', true).text('Sending Request...');
            });

            $('#customer_name_input').on('input', function() {
                var selectedValue = $(this).val();
                var selectedId = "";
                $('#customerList option').each(function() {
                    if ($(this).val() === selectedValue) {
                        selectedId = $(this).attr('data-id');
                        return false;
                    }
                });
                $('#customer_id_hidden').val(selectedId);
            });

            $('#is_open_booking').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#plot_map_container').slideUp();
                    $('#multi_plots').val('').prop('readonly', true);
                    $('#selected_plot_ids').val('');
                    $('#orig_sqft').val('0');
                    $('#selling_sqft').val('').attr('placeholder', 'Enter Tentative Area').focus();
                    state.origSqft = 0;
                    state.adjMode = false;
                    state.charges = {};
                    state.plotCount = 0;
                    $('#adj_panel').hide();
                    resetAdj();
                    calculateEverything();
                } else {
                    $('#plot_map_container').slideDown();
                    $('#multi_plots').prop('readonly', false);
                    $('#selling_sqft').attr('placeholder', '');
                    $('#multi_plots').val('').trigger('change');
                    calculateEverything();
                }
            });

            <?php if ($is_allotment_mode): ?> setTimeout(function() {
                    calculateEverything();
                }, 500);
            <?php endif; ?>
        });
    </script>
</body>

</html>