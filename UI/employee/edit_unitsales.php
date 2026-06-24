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


$edit_mode = false;
$sale_json = "null"; // JS ke liye placeholder

if (isset($_GET['tx_id'])) {
    $edit_mode = true;
    $tx_id = $_GET['tx_id'];

    // 1. Fetch Main Sale & Plot Info
    // Hum multiple plots support karte hain, isliye GROUP_CONCAT use karenge unit numbers ke liye
    $stmt = $pdo->prepare("SELECT s.*, p.phase_name, 
                           GROUP_CONCAT(pl.unit_number SEPARATOR ', ') as units_string,
                           GROUP_CONCAT(pl.id SEPARATOR ',') as ids_string
                           FROM tbl_sales s 
                           JOIN tbl_plots pl ON s.transaction_id = pl.transaction_id 
                           JOIN tbl_phase p ON pl.phase_id = p.id 
                           WHERE s.transaction_id = ?
                           GROUP BY s.transaction_id");
    $stmt->execute([$tx_id]);
    $sale_data = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Fetch Payment Plan Info
    $stmt_plan = $pdo->prepare("SELECT * FROM tbl_payment_plans WHERE transaction_id = ?");
    $stmt_plan->execute([$tx_id]);
    $plan_data = $stmt_plan->fetch(PDO::FETCH_ASSOC);

    if ($sale_data) {
        $sale_data['plan'] = $plan_data ? $plan_data : null;
        $sale_json = json_encode($sale_data);
    }
}

$stmt = $pdo->query("SELECT phase_name FROM tbl_phase ORDER BY phase_name");
$phaseOptions = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Edit Sale Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        /* Edit mode mein current booked plot ko alag dikhayenge */
        .plot-current-edit {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 2px solid #0043a4 !important;
        }

        .selected-plot {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 2px solid #0043a4 !important;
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
    </style>
</head>

<body class="bg-light p-4">

    <div class="container bg-white p-4 rounded shadow-sm">
        <form id="saleForm" method="POST" action="update_sale.php">
            <h4 class="text-primary mb-4 border-bottom pb-2">Edit Transaction: <?= $edit_mode ? $tx_id : 'N/A' ?></h4>

            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <label class="fw-bold small">Tx ID</label>
                    <input type="text" name="tx_id" class="form-control readonly-gray" value="<?= $edit_mode ? $sale_data['transaction_id'] : '' ?>" readonly>
                </div>
                <div class="col-md-2">
                    <label class="fw-bold small">Phase</label>
                    <select name="plot_phase" id="plot_phase_input" class="form-select border-primary" required>
                        <option value="">Select Phase</option>
                        <?php foreach ($phaseOptions as $phase): ?>
                            <option value="<?= $phase ?>" <?= ($edit_mode && $sale_data['phase_name'] == $phase) ? 'selected' : '' ?>><?= $phase ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="fw-bold small text-primary">Selected Plots</label>
                    <input type="text" id="multi_plots" name="multi_plots" class="form-control border-primary" value="<?= $edit_mode ? $sale_data['units_string'] : '' ?>">
                    <input type="hidden" name="selected_plot_ids" id="selected_plot_ids" value="<?= $edit_mode ? $sale_data['ids_string'] : '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="fw-bold small">Customer Name</label>
                    <input type="text" name="customer_name" class="form-control" value="<?= $edit_mode ? $sale_data['customer_name'] : '' ?>" required>
                </div>
            </div>

            <div class="row g-3 mb-4 p-3 bg-light rounded border">
                <div class="col-md-3"><label class="small fw-bold">Actual Total Area</label><input type="text" id="orig_sqft" class="form-control readonly-gray" readonly></div>
                <div class="col-md-3"><label class="small fw-bold text-danger">Selling Sqft</label><input type="number" name="selling_sqft" id="selling_sqft" class="form-control border-danger fw-bold" value="<?= $edit_mode ? $sale_data['actual_sqft'] : '' ?>"></div>
                <div class="col-md-3"><label class="small fw-bold">Rate/Sqft</label><input type="number" id="rate_sqft" name="rate_sqft" class="form-control" value="1000"></div>

                <div class="col-md-3 mt-3"><label class="small fw-bold text-success">Discount (%)</label><input type="number" id="disc_perc" name="disc_perc" class="form-control border-success" value="0"></div>
                <div class="col-md-3 mt-3"><label class="small fw-bold text-success">Discount (₹)</label><input type="number" id="disc_amt" name="disc_amt" class="form-control border-success" value="0"></div>
                <div class="col-md-3 mt-3"><label class="small fw-bold text-warning">Penalty (%)</label><input type="number" id="penalty_perc" name="penalty_perc" class="form-control border-warning" value="0"></div>
                <div class="col-md-3 mt-3"><label class="small fw-bold text-warning">Penalty (₹)</label><input type="number" id="penalty_amt" name="penalty_amt" class="form-control border-warning" value="0"></div>
            </div>

            <div class="card p-3 mb-4 border-info">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <label class="fw-bold mb-2">Customer Payment Preference</label>
                        <select id="payment_pref" name="payment_pref" class="form-select border-info">
                            <option value="">-- Select Option --</option>
                            <option value="schedule" <?= ($edit_mode && strtolower($sale_data['plan']['plan_type'] ?? '') == 'schedule') ? 'selected' : '' ?>>Payment Schedule</option>
                            <option value="emi" <?= ($edit_mode && strtolower($sale_data['plan']['plan_type'] ?? '') == 'emi') ? 'selected' : '' ?>>Installment Schedule</option>
                        </select>
                    </div>
                    <div class="col-md-9">
                        <div id="plan_options_container" class="row g-2"></div>
                    </div>
                </div>
                <input type="hidden" name="selected_plan_name" id="selected_plan_name" value="<?= $edit_mode ? $sale_data['plan']['plan_name'] ?? '' : '' ?>">
                <input type="hidden" name="plan_discount" id="plan_discount" value="<?= $edit_mode ? $sale_data['plan']['discount_applied'] ?? '0' : '0' ?>">
                <input type="hidden" name="downpayment_amt" id="input_dp_amt" value="<?= $edit_mode ? $sale_data['plan']['down_payment'] ?? '0' : '0' ?>">
            </div>

            <div class="bg-dark text-white p-3 rounded d-flex justify-content-between align-items-center mb-4">
                <span>Actual Amt: ₹<span id="actual_amt_display">0.00</span></span>
                <span>PLC Avg: <span id="plc_display">0.00</span>%</span>
                <span>Total Disc: ₹<span id="total_disc_val">0</span></span>
                <h4 class="mb-0 text-warning">NET: ₹<span id="net_amt"><?= $edit_mode ? number_format($sale_data['net_amount'], 2) : '0.00' ?></span></h4>
                <input type="hidden" name="net_amount_hidden" id="net_amount_hidden" value="<?= $edit_mode ? $sale_data['net_amount'] : '0' ?>">
            </div>

            <div id="adj_panel" class="card p-3 mb-4 bg-warning-subtle border-warning" style="display:none;">
                <div class="row small align-items-center">
                    <div class="col-md-3"><b id="adj_status" class="text-danger"></b></div>
                    <div class="col-md-3">Adj With: <input type="text" id="adj_with" name="adj_with" class="border-0 bg-transparent fw-bold" readonly></div>
                    <div class="col-md-6">Adj From: <input type="text" id="adj_from" name="adj_from" class="border-0 bg-transparent fw-bold" readonly></div>
                </div>
            </div>

            <div id="plot_map_container" class="card shadow-sm mt-5">
                <div class="card-header bg-secondary text-white fw-bold d-flex justify-content-between">
                    <span>Map Grid Selection</span>
                    <span class="badge bg-light text-dark">Editing Tx: <?= $edit_mode ? $tx_id : 'New' ?></span>
                </div>
                <div id="plot_grid" class="bg-light"></div>
            </div>

            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-success btn-lg px-5 shadow">Update Sale Record</button>
            </div>
        </form>
    </div>

    <script>
        // --- PHP DATA TO JS BRIDGE ---
        const editData = <?= $sale_json ?>;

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
                    months: '24 Months',
                    dp_perc: 10,
                    disc_perc: 15
                },
                {
                    name: 'Standard EMI Plan',
                    months: '36 Months',
                    dp_perc: 10,
                    disc_perc: 10
                },
                {
                    name: 'Extended EMI Plan',
                    months: '48 Months',
                    dp_perc: 10,
                    disc_perc: 5
                },
                {
                    name: 'Premium EMI Plan',
                    months: '60 Months',
                    dp_perc: 10,
                    disc_perc: 0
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

        // --- LOGIC FUNCTIONS ---

        function calculateEverything() {
            let sellSqft = parseFloat($('#selling_sqft').val()) || 0;
            let rate = parseFloat($('#rate_sqft').val()) || 0;
            let actualAmt = sellSqft * rate;

            $('#actual_amt_display').text(actualAmt.toLocaleString('en-IN'));
            let sumPerc = Object.values(state.charges).reduce((a, b) => a + (parseFloat(b) || 0), 0);
            let avgPlc = sumPerc / (state.plotCount || 1);
            $('#plc_display').text(avgPlc.toFixed(2));

            let planDiscPerc = parseFloat($('#plan_discount').val()) || 0;
            let totalDisc = (actualAmt * planDiscPerc / 100);
            let net = (actualAmt + (actualAmt * avgPlc / 100)) - totalDisc;

            $('#total_disc_val').text(totalDisc.toFixed(0));
            $('#net_amt').text(net.toLocaleString('en-IN', {
                minimumFractionDigits: 2
            }));
            $('#net_amount_hidden').val(net.toFixed(2));

            let diff = sellSqft - state.origSqft;
            if (Math.abs(diff) > 0.1) {
                state.adjMode = true;
                recalculateAdj();
                $('#adj_panel').show();
                updateAdjUI();
            } else {
                state.adjMode = false;
                $('#adj_panel').hide();
            }
        }

        function syncPlotData(input) {
            let phase = $('#plot_phase_input').val();
            if (!input || !phase) return;

            $.post('fetch_multi_plots.php', {
                plot_string: input,
                plot_phase: phase
            }, function(res) {
                let data = (typeof res === 'object') ? res : JSON.parse(res);
                if (data.status === "success") {
                    state.origSqft = parseFloat(data.total_sqft) || 0;
                    state.charges = data.charges || {};
                    state.plotCount = parseInt(data.plot_count) || 1;
                    $('#orig_sqft').val(state.origSqft);
                    $('#selected_plot_ids').val(data.ids.join(','));

                    // Map Update
                    $('.plot-box').removeClass('selected-plot');
                    input.split(',').forEach(u => {
                        $(`.plot-box[data-unit="${u.trim()}"]`).addClass('selected-plot');
                    });

                    calculateEverything();
                    renderPaymentPlans();
                }
            });
        }

        function renderPaymentPlans() {
            let type = $('#payment_pref').val();
            let container = $('#plan_options_container').empty();
            if (!type) return;

            let sellSqft = parseFloat($('#selling_sqft').val()) || 0;
            let rate = parseFloat($('#rate_sqft').val()) || 0;
            let actualAmt = sellSqft * rate;

            plans[type].forEach(p => {
                let duration = (type === 'schedule') ? p.days : p.months;
                let isSelected = (editData && editData.plan && editData.plan.plan_name === p.name) ? 'selected-plan-border' : '';

                container.append(`
            <div class="col-md-3">
                <div class="card plan-card p-2 text-center shadow-sm ${isSelected}" onclick="selectPlan('${p.name}', ${p.disc_perc}, ${p.dp_perc})">
                    <small class="fw-bold d-block">${p.name}</small>
                    <small class="badge bg-light text-dark mb-1">${duration}</small>
                </div>
            </div>
        `);
            });
        }

        function selectPlan(name, discPerc, dpPerc) {
            $('.plan-card').removeClass('selected-plan-border');
            $(event.currentTarget).addClass('selected-plan-border');
            $('#selected_plan_name').val(name);
            $('#plan_discount').val(discPerc);
            calculateEverything();
        }

        function recalculateAdj() {
            let chainSum = 0;
            state.adjFrom.forEach(u => {
                let val = parseFloat($(`.plot-box[data-unit="${u}"]`).data('sqft')) || 0;
                chainSum += val;
            });
            state.adjRequired = Math.abs(parseFloat($('#selling_sqft').val()) - state.origSqft) - chainSum;
            if (state.adjRequired < 0) state.adjRequired = 0;
        }

        function updateAdjUI() {
            $('#adj_status').text((state.adjRequired > 0.1 ? "Pending: " : "Covered: ") + Math.abs(state.adjRequired).toFixed(2));
            $('#adj_with').val(state.adjWith || "");
            $('#adj_from').val(state.adjFrom.join(', '));
        }

        // --- INITIAL LOAD & EVENTS ---
        $(document).ready(function() {
            // 1. Phase change and Grid Load
            $('#plot_phase_input').on('change', function() {
                let phase = $(this).val();
                if (!phase) return;
                $.post('get_phase_map.php', {
                    phase_name: phase
                }, function(res) {
                    let plots = (typeof res === 'object') ? res : JSON.parse(res);
                    let html = '';
                    plots.forEach(p => {
                        // Edit Mode Check: Agar plot current transaction ka hai toh ise 'Active' ki tarah behave karna chahiye
                        let isCurrentPlot = (editData && p.transaction_id === editData.transaction_id) ? 'plot-current-edit' : p.status_class;

                        if (p.status === 'Inactive' || p.status === 'Old') return;
                        html += `<div class="plot-box ${isCurrentPlot}" data-unit="${p.unit_number}" data-id="${p.id}" data-sqft="${p.sqft}">${p.unit_number}<br><small class="xsmall">${p.sqft}</small></div>`;
                    });
                    $('#plot_grid').html(html);

                    // Agar Edit Mode hai toh map par plots auto-highlight karein
                    if (editData) {
                        syncPlotData($('#multi_plots').val());
                    }
                });
            });

            // Auto-trigger grid load for Edit Mode
            if ($('#plot_phase_input').val() !== "") {
                $('#plot_phase_input').trigger('change');
            }

            $(document).on('input', '#multi_plots', function() {
                syncPlotData($(this).val());
            });
            $(document).on('input', '#selling_sqft', function() {
                calculateEverything();
            });
            $('#payment_pref').on('change', renderPaymentPlans);

            $(document).on('click', '.plot-box', function() {
                let el = $(this);
                let unit = el.data('unit').toString();
                // Allow selection if Active OR if it belongs to current Edit Tx
                if (el.hasClass('plot-sold') || (el.hasClass('plot-booked') && !el.hasClass('plot-current-edit'))) return;

                el.toggleClass('selected-plot');
                let selected = [];
                $('.selected-plot').each(function() {
                    selected.push($(this).data('unit').toString());
                });
                $('#multi_plots').val(selected.join(', '));
                syncPlotData($('#multi_plots').val());
            });
        });
    </script>
</body>

</html>