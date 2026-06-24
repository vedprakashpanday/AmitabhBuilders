





















<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include_once 'connectdb.php';

$next_tx_id = "JV/SALE/00001";
try {
    $stmt = $pdo->query("SELECT transaction_id FROM tbl_sales ORDER BY id DESC LIMIT 1");
    $last_tx = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($last_tx) {
        $parts = explode('/', $last_tx['transaction_id']);
        $last_num = (int)end($parts);
        $next_tx_id = "JV/SALE/" . str_pad($last_num + 1, 5, '0', STR_PAD_LEFT);
    }
} catch (Exception $e) { $next_tx_id = "JV/SALE/00001"; }

$stmt = $pdo->query("SELECT phase_name FROM tbl_phase ORDER BY phase_name");
$phaseOptions = $stmt->fetchAll(PDO::FETCH_COLUMN);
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
        .navbar .navbar-brand-wrapper .navbar-brand img {
            margin-top: 0px;
        }

        #ct7 {
            color: #fff;
            padding: 18px 8px;
            font-size: 16px;
            font-weight: 900;
        }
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

        function startTime() {
            display_ct7();
            setInterval(display_ct7, 1000);
        }

        window.onload = startTime;
    </script>
    <style>
        .readonly-gray { background-color: #f8f9fa !important; border: 1px solid #ddd; }
        #plot_grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(75px, 1fr)); gap: 12px; padding: 25px; background: #fff; }
        .plot-box { width: 75px; height: 75px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-weight: bold; cursor: pointer; border-radius: 8px; border: 1px solid #ddd; transition: 0.2s; position: relative; font-size: 13px;}
        .plot-active { background-color: #e8f5e9; color: #2e7d32; }
        .plot-sold { background-color: #ffebee; color: #c62828; cursor: not-allowed; }
        .plot-booked { background-color: #fff3cd; color: #856404; cursor: not-allowed; }
        .selected-plot { background-color: #0d6efd !important; color: #fff !important; border: 2px solid #0043a4 !important; }
        .plot-coupled { background-color: #f3e5f5 !important; color: #6a1b9a !important; border: 2px solid #9c27b0 !important; }
        .plan-card { cursor: pointer; border: 2px solid #eee; border-radius: 10px; transition: 0.3s; }
        .selected-plan-border { border-color: #198754 !important; background-color: #f0fff4 !important; }
        .xsmall { font-size: 11px; }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini" data-new-gr-c-s-check-loaded="14.1223.0" data-gr-ext-installed="">
    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="container-fluid page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>

<div class="container bg-white p-4 rounded shadow-sm">
    <form id="saleForm" method="POST" action="process_sale.php">
        <h4 class="text-primary mb-4 border-bottom pb-2">Unit Sales & Financial Configuration</h4>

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
// Fetch all customers for the datalist
$stmt_cust = $pdo->query("SELECT customer_id, customer_name FROM customer_details ORDER BY customer_name ASC");
$customers = $stmt_cust->fetchAll(PDO::FETCH_ASSOC);
?>
            <div class="col-md-3">
    <label class="fw-bold small">Customer Name</label>
    <input type="text" 
           name="customer_name" 
           id="customer_name_input" 
           class="form-control" 
           list="customerList" 
           autocomplete="off" 
           required>
    
    <input type="hidden" name="customer_id" id="customer_id_hidden">

    <datalist id="customerList">
        <?php foreach ($customers as $c): ?>
            <option value="<?= htmlspecialchars($c['customer_name']) ?>" data-id="<?= $c['customer_id'] ?>">
                ID: <?= $c['customer_id'] ?>
            </option>
        <?php endforeach; ?>
    </datalist>
</div>
        </div>

       <div class="row g-3 mb-4 p-3 bg-light rounded border">
    <div class="col-md-4"><label class="small fw-bold">Actual Total Area</label><input type="text" id="orig_sqft" class="form-control readonly-gray" readonly></div>
    <div class="col-md-4"><label class="small fw-bold text-danger">Selling Sqft</label><input type="number" name="selling_sqft" id="selling_sqft" class="form-control border-danger fw-bold"></div>
    <div class="col-md-4"><label class="small fw-bold">Rate/Sqft</label><input type="number" id="rate_sqft" name="rate_sqft" class="form-control" value="" step="0.01"></div>
    
    <div class="col-md-3"><label class="small fw-bold text-success">Discount (%)</label><input type="number" id="disc_perc" class="form-control border-success" value="0"></div>
    <div class="col-md-3"><label class="small fw-bold text-success">Discount (₹)</label><input type="number" id="disc_amt" class="form-control border-success" value="0"></div>
    
    <div class="col-md-3">
    <label class="small fw-bold text-primary">Booking Date</label>
    <input type="date" name="booking_date" id="booking_date" class="form-control border-primary" value="<?= date('Y-m-d'); ?>" required>
</div>
    <!-- <div class="col-md-3"><label class="small fw-bold text-warning">Penalty (%)</label><input type="number" id="penalty_perc" name="penalty_perc" class="form-control border-warning" value="0"></div>
    <div class="col-md-3"><label class="small fw-bold text-warning">Penalty (₹)</label><input type="number" id="penalty_amt" name="penalty_amt" class="form-control border-warning" value="0"></div> -->
</div>

<!-- <div class="bg-dark text-white p-3 rounded d-flex justify-content-between align-items-center mb-4">
    <span>Actual Amt: ₹<span id="actual_amt_display">0.00</span></span>
    <span>PLC Avg: <span id="plc_display">0.00</span>%</span>
    <span>Total Disc: ₹<span id="total_disc_val">0</span></span>
    <h3 class="mb-0 text-warning">NET: ₹<span id="net_amt">0.00</span></h3>
</div> -->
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
                <input type="hidden" id="original_plan_disc"> </div>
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
                <button type="submit" id="submit_btn" class="btn btn-primary w-100 fw-bold py-3 shadow-sm">Confirm Sale</button>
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

            </div></div>
          <?php include "adminfooter.php"; ?>
            <a href="#" target="_blank">
                <!-- partial -->
            </a>
            <!-- search box for options-->
       
           

            <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
            <!-- endinject -->
            <!-- Plugin js for this page -->
            <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
            <script src="../resources/vendors/select2/select2.min.js"></script>
        
            <!-- End custom js for this page-->

            <!-- plugin js for this page -->
            <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
            <script src="../resources/vendors/quill/quill.min.js"></script>
            <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
            <script src="../resources/js/editorDemo.js"></script>

            <!-- Custom js for this page-->
            <script src="../resources/js/data-table.js"></script>
             <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
 <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
            <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
            <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
$(document).ready(function () {

    var table = $('#landownerTable').DataTable({
        dom: 'Bfrtip',
        pageLength: 10,

        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                
                // 👇 Yahan file name set karo
                filename: function () {
                    return "LetterHead's_Details_" +
                        new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
                },

                exportOptions: {

                    // 👇 Action column remove (last column)
                    columns: function (idx, data, node) {
                        var header = $('#landownerTable thead th').eq(idx).text().trim().toLowerCase();
                        return header !== "action";
                    },

                    modifier: {
                        page: 'all'   // 🔥 IMPORTANT → export all pages
                    },

                    format: {

                        body: function (data, row, column, node) {

                            // If image present
                            if ($(node).find("img").length > 0) {
                                return "Available on Website";
                            }

                            // If link present
                            if ($(node).find("a").length > 0) {
                                return "Available on Website";
                            }

                            // If empty
                            if ($(node).text().trim() === "") {
                                return "No Files";
                            }

                            return $(node).text().trim();
                        }
                    }
                }
            }
        ]
    });

});
</script>
        
        
        
        </div>

<script>
// 1. GLOBAL SETTINGS
const plans = {
    schedule: [
        { name: 'Immediate Payment', days: '30 Days', dp_perc: 15, disc_perc: 0 },
        { name: 'Short Term Payment', days: '90 Days', dp_perc: 25, disc_perc: 0 },
        { name: 'Mid-term Payment', days: '180 Days', dp_perc: 40, disc_perc: 0 },
        { name: 'Annual Payment', days: '360 Days', dp_perc: 50, disc_perc: 0 }
    ],
    emi: [
        // 🔥 FIX: EMI me ab dp_perc ki zarurat nahi hai
        { name: 'Executive EMI Plan', months: '24 Months' },
        { name: 'Standard EMI Plan', months: '36 Months' },
        { name: 'Extended EMI Plan', months: '48 Months' },
        { name: 'Premium EMI Plan', months: '60 Months' }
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

// 2. RE-CALCULATION ENGINE (Updated for Multi-Plots)
function calculateEverything() {
    let sellInput = document.getElementById('selling_sqft');
    let rateInput = document.getElementById('rate_sqft');
    
    // Selling Sqft total (Agar manually change nahi kiya to origSqft hi rahega)
    let sellSqft = parseFloat(sellInput.value) || 0;
    let rate = parseFloat(rateInput.value) || 0;
    
    // 1. Actual Amount = Total Selling Sqft * Rate
    let actualAmt = sellSqft * rate;
    document.getElementById('actual_amt_display').innerText = actualAmt.toLocaleString('en-IN', { minimumFractionDigits: 2 });
    
    // 2. Calculate Average PLC across ALL selected plots
    let sumPerc = 0;
    if (state.charges && typeof state.charges === 'object') {
        Object.values(state.charges).forEach(plotCharges => {
            if (typeof plotCharges === 'object' && plotCharges !== null) {
                // Agar ek plot par multiple PLC hain (Corner + Park Facing)
                Object.values(plotCharges).forEach(val => sumPerc += (parseFloat(val) || 0));
            } else {
                sumPerc += (parseFloat(plotCharges) || 0);
            }
        });
    } else {
        sumPerc = parseFloat(state.charges) || 0;
    }

    // Average PLC = Total PLC % / Number of Plots
    let avgPlc = sumPerc / (state.plotCount > 0 ? state.plotCount : 1);
    document.getElementById('plc_display').innerText = avgPlc.toFixed(2);

    // 3. Calculate Discounts
    let dPerc = parseFloat(document.getElementById('disc_perc').value) || 0;
    let dAmt = parseFloat(document.getElementById('disc_amt').value) || 0;
    let pDiscPerc = parseFloat(document.getElementById('plan_discount').value) || 0;
    
    // Total Discount = (Actual Amt * Total Discount %) + Flat Discount Amount
    let totalDisc = (actualAmt * (dPerc + pDiscPerc) / 100) + dAmt;
    document.getElementById('total_disc_val').innerText = totalDisc.toFixed(0);
    
    // 4. Calculate Net Amount = Actual + PLC - Discount
    let plcAmount = (actualAmt * avgPlc) / 100;
    let net = (actualAmt + plcAmount) - totalDisc;
    
    // UI Update
    document.getElementById('net_amt').innerText = net.toLocaleString('en-IN', { minimumFractionDigits: 2 });
    document.getElementById('net_amount_hidden').value = net.toFixed(2);

    // 5. Adjustment / Split Logic (If selling sqft is changed manually)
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
    
    // Agar Payment Plan Render karna ho to yahan kar sakte hain
    if($('#payment_pref').val() !== "") {
        // Sirf display update karne ke liye plan function ko data bhejna
        let selectedPlan = $('#selected_plan_name').val();
        if(selectedPlan) {
            // Re-render UI prices without resetting selection
        }
    }
}

// 3. SYNC PLOT DATA (Updated for Multi-Plots JSON response)
function syncPlotData(input) {
    let phase = $('#plot_phase_input').val();
    let category = $('#unit_category_input').val(); 
    
    if (!input || !phase) return;

    $.ajax({
        url: 'fetch_multi_plots.php', // Is file se backend calculation aayegi
        method: 'POST',
        data: { plot_string: input, plot_phase: phase, unit_category: category }, 
        success: function(res) {
            let data = (typeof res === 'object') ? res : JSON.parse(res);
            if(data.status === "success") {
                // Backend se combined Sqft aur details aayengi
                state.origSqft = parseFloat(data.total_sqft) || 0;
                state.charges = data.charges || {}; // Object jisme har plot ki PLC hogi { "5": { "corner": 10 }, "6": { "park": 5 } }
                state.plotCount = parseInt(data.plot_count) || 1;
                
                $('#orig_sqft').val(state.origSqft.toFixed(2));
                
                // Agar user ne manually selling sqft change nahi kiya hai, to original set kardo
                if(!state.sellSqftManuallyChanged) {
                    $('#selling_sqft').val(state.origSqft.toFixed(2));
                }
                
                // Hidden field me aage bhej ne ke liye
                $('#selected_plot_ids').val(data.ids.join(','));
                
                // UI Par Map me color change karo
                $('.plot-box').removeClass('selected-plot');
                if(data.units) {
                    data.units.forEach(u => { 
                        $(`.plot-box[data-unit="${u.toString()}"]`).addClass('selected-plot'); 
                    });
                }
                
                calculateEverything(); 
                renderPaymentPlans();
            } else {
                console.error("Fetch Error:", data.message);
                alert("❌ " + data.message); 
            }
        }
    });
}

function resetCalculations() {
    state.origSqft = 0;
    $('#orig_sqft').val(''); $('#selling_sqft').val('');
}

function recalculateAdj() {
    let chainSum = 0;
    state.adjFrom.forEach(u => { chainSum += parseFloat($(`.plot-box[data-unit="${u}"]`).attr('data-sqft')) || 0; });
    state.adjRequired = Math.abs(parseFloat($('#selling_sqft').val()) - state.origSqft) - chainSum;
    if(state.adjRequired < 0) state.adjRequired = 0;
}

function updateAdjUI() {
    $('#adj_status').text((state.adjRequired > 0.1 ? "Pending Area: " : "Covered: ") + Math.abs(state.adjRequired).toFixed(2) + " sqft");
    $('#adj_with').val(state.adjWith || "");
    $('#adj_from').val(state.adjFrom.join(', '));
}

function resetAdj() { 
    state.adjWith = null; state.adjFrom = []; 
    $('.plot-box').removeClass('adj-selected chain-member');
}

function renderPaymentPlans() {
    let type = $('#payment_pref').val();
    let container = $('#plan_options_container').empty();
    
    $('#plan_discount').val(0); 

    if(!type) return;
    
    let actualAmt = (parseFloat($('#selling_sqft').val()) || 0) * (parseFloat($('#rate_sqft').val()) || 0);

    plans[type].forEach(p => {
        let durationLabel = (type === 'schedule') ? p.days : p.months;
        
        // 🔥 FIX: dp_perc check (Agar EMI hai to dp_perc nahi hoga, isliye usko 0 maan lenge)
        let dpValue = p.dp_perc || 0; 
        
        // 🔥 FIX: Label Logic (Sirf Schedule me DP dikhega, EMI me blank ya custom message)
        let priceLabel = (type === 'schedule') 
            ? `DP: ₹${(actualAmt * dpValue / 100).toLocaleString('en-IN')}` 
            : `Flexible EMI`; // Yahan aap 'No DP' bhi likh sakte hain
        
        container.append(`<div class="col-md-3"><div class="card plan-card p-2 text-center shadow-sm" onclick="selectPlan('${p.name}', ${dpValue}, '${durationLabel}')"><small class="fw-bold d-block text-truncate">${p.name}</small><small class="badge bg-light text-dark mb-1">${durationLabel}</small><div class="mt-1 xsmall text-primary">${priceLabel}</div></div></div>`);
    });
    
    calculateEverything(); 
}

function selectPlan(name, dpPerc, duration) {
    $('.plan-card').removeClass('selected-plan-border');
    $(event.currentTarget).addClass('selected-plan-border');
    
    $('#selected_plan_name').val(name);
    $('#plan_duration').val(duration);
    
    // 🔥 DOWNPAYMENT CALCULATION 
    // (Agar EMI hai to dpPerc 0 aayega, isliye dpAmount apne aap 0 ho jayega)
    let sellSqft = parseFloat($('#selling_sqft').val()) || 0;
    let rate = parseFloat($('#rate_sqft').val()) || 0;
    let dpAmount = (sellSqft * rate) * (dpPerc / 100);
    
    $('#input_dp_amt').val(dpAmount.toFixed(2)); // Hidden input update for DB
    
    calculateEverything();
}


$(document).on('input', '#adj_disc_perc', function() {
    let newVal = parseFloat($(this).val()) || 0;
    $('#plan_discount').val(newVal); // Hidden field update karo jo DB me jayegi
    calculateEverything();
});

// 🔥 MASTER FILTER FUNCTION (WITH LOGS)
function applyMapFilters() {
    let selectedCat = $('#unit_category_input').val().toLowerCase();
    let query = $('#grid_search').val().trim().toLowerCase();
    let rangeMatch = query.match(/^(\d+)\s*-\s*(\d+)$/);

    console.log("============== FILTERING START ==============");
    console.log("Selected Category Filter:", selectedCat || "ALL");
    console.log("Search Query:", query || "NONE");

    let visibleCount = 0;
    let hiddenCount = 0;

    $('.plot-box').each(function() {
        let el = $(this);
        let u = el.attr('data-unit').toLowerCase(); 
        let boxCat = el.attr('data-category') ? el.attr('data-category').toLowerCase() : 'plot'; // Default plot
        
        // 1. Category Check
        let isCatMatch = (selectedCat === "" || boxCat === selectedCat);
        
        // 🚨 DEBUG LOG: Har plot ki category print karega jab filter active ho
        if(selectedCat !== "") {
            console.log(`[Unit: ${u}] | Assigned Category: '${boxCat}' | Matches Filter? ${isCatMatch ? 'YES' : 'NO'}`);
        }

        if (!isCatMatch) {
            el.hide();
            hiddenCount++;
            return; 
        }

        // 2. Search Box Check
        if (query === "") { 
            el.show(); 
            visibleCount++;
            return; 
        }

        if (rangeMatch) {
            let start = parseInt(rangeMatch[1]);
            let end = parseInt(rangeMatch[2]);
            if (start > end) { let temp = start; start = end; end = temp; }
            
            let unitNumMatch = u.match(/^(\d+)/);
            if (unitNumMatch) {
                let unitNum = parseInt(unitNumMatch[1]);
                if (unitNum >= start && unitNum <= end) {
                    el.show(); visibleCount++;
                } else {
                    el.hide(); hiddenCount++;
                }
            } else {
                el.hide(); hiddenCount++;
            }
        } else {
            if (u.includes(query)) { el.show(); visibleCount++; } 
            else { el.hide(); hiddenCount++; }
        }
    });

    console.log(`Result: ${visibleCount} Units Shown, ${hiddenCount} Units Hidden.`);
    console.log("============== FILTERING END ==============");
}

$(document).ready(function() {

    // Filter Listeners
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
    let statusMismatch = []; // 🔥 NAYA: Sold/Booked plots track karne ke liye array
    let selectedCategory = $('#unit_category_input').val().toLowerCase();

    if (!selectedCategory) {
        alert("Please select a Unit Category first!");
        $(this).val('');
        return;
    }

    rawArr.forEach(item => {
        let trimmed = item.trim();
        if(trimmed === "") return;

        let rangeMatch = trimmed.match(/^(\d+)\s*-\s*(\d+)$/);
        let itemsToCheck = [];
        
        if (rangeMatch) {
            let start = parseInt(rangeMatch[1]);
            let end = parseInt(rangeMatch[2]);
            if (start > end) { let temp = start; start = end; end = temp; }
            for (let i = start; i <= end; i++) itemsToCheck.push(i.toString());
        } else {
            itemsToCheck.push(trimmed);
        }

        itemsToCheck.forEach(plotStr => {
            let box = $(`.plot-box[data-unit="${plotStr}"]`);
            if (box.length > 0) {
                
                // 🔥 FIX 2: Check if manually typed plot is Booked/Sold
                let classes = (box.attr('class') || '').toLowerCase();
                if (classes.includes('sold') || classes.includes('booked')) {
                    let statusName = classes.includes('sold') ? "Sold" : "Booked";
                    statusMismatch.push({unit: plotStr, status: statusName});
                    return; // Is plot ko select hone se block karo
                }

                let boxCat = box.attr('data-category'); 
                if (boxCat && boxCat !== selectedCategory) {
                    categoryMismatch.push({unit: plotStr, cat: boxCat});
                    return; 
                }
            }

            if (expandedArr.includes(plotStr)) {
                hasDuplicate = true;
            } else {
                expandedArr.push(plotStr);
            }
        });
    });

    // 🔥 FIX 3: Booked/Sold ka Alert User ko dikhao
    if (statusMismatch.length > 0) {
        let msg = `❌ The following units are NOT AVAILABLE:\n\n`;
        statusMismatch.forEach(m => { msg += `- Unit ${m.unit} is already ${m.status}\n`; });
        msg += `\nThey have been automatically removed from your selection.`;
        alert(msg);
    }

    if (categoryMismatch.length > 0) {
        let msg = `You have selected Unit Category '${selectedCategory.toUpperCase()}'. But the following units belong to different categories:\n\n`;
        categoryMismatch.forEach(m => { msg += `- Unit ${m.unit} is '${m.cat.toUpperCase()}'\n`; });
        msg += `\nThey have been removed from your selection.`;
        alert(msg);
    }
    
    if (hasDuplicate) {
        alert("You can only enter a single unit once. Duplicate entry removed!");
    }
    
    $(this).val(expandedArr.join(', '));
    syncPlotData($(this).val().trim()); 
});


  // Map Load Logic (AJAX WITH LOGS)
    $('#plot_phase_input').on('change', function() {
        console.log("Fetching phase data for:", $(this).val());
        $.post('get_phase_map.php', { phase_name: $(this).val() }, function(res) {
            let plots = (typeof res === 'object') ? res : JSON.parse(res);
            let html = '';
            
            plots.forEach(p => {
                if (p.status === 'Inactive' || p.status === 'Old') return;
                
                let b = {north:'N/A', south:'N/A', east:'N/A', west:'N/A'};
                if (p.north) {
                    b = {north: p.north, south: p.south, east: p.east, west: p.west};
                } else if (p.plot_data) {
                    try {
                        let pd = (typeof p.plot_data === 'string') ? JSON.parse(p.plot_data) : p.plot_data;
                        if (pd.boundaries) { b = pd.boundaries; } else if (pd.north) { b = pd; }
                    } catch(e) {}
                } else if (p.chauhaddi) {
                    b = (typeof p.chauhaddi === 'string') ? JSON.parse(p.chauhaddi) : p.chauhaddi;
                }

                let tooltipText = `North: ${b.north} | South: ${b.south} | East: ${b.east} | West: ${b.west}`;
                
                let u_cat = 'plot'; 
                let fixed_units = 'no'; // Default 'no'
                
                try {
                    let pd = (typeof p.plot_data === 'string') ? JSON.parse(p.plot_data) : p.plot_data;
                    if(pd && pd.unit_category) {
                        u_cat = pd.unit_category.toLowerCase();
                    }
                    
                    // 🔥 FIX 1: Ab 'fixed' column me unit numbers aayenge (jaise "35" ya "12,14")
                    if(pd && pd.boundaries && pd.boundaries.fixed) {
                        // Agar boolean true/yes hai to use waise hi rakhenge, warna unit numbers store karenge
                        fixed_units = pd.boundaries.fixed.toString().trim(); 
                    }
                } catch(e) {}

                html += `<div class="plot-box ${p.status_class}" 
                              data-unit="${p.unit_number}" 
                              data-id="${p.id}" 
                              data-sqft="${p.sqft}" 
                              data-category="${u_cat}" 
                              data-fixed="${fixed_units}" 
                              data-bs-toggle="tooltip" 
                              data-bs-placement="top" 
                              title="${tooltipText} ${fixed_units !== 'no' ? ' | (HAS FIXED NEIGHBORS)' : ''}">
                              ${p.unit_number}<br><small class="xsmall">${p.sqft}</small>
                         </div>`;
            });
            $('#plot_grid').html(html);
            
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el, { trigger: 'hover' }); });
            
            $('#plot_map_container').show();
            applyMapFilters();
        });
    });

    $(document).on('input', '#selling_sqft', function() { state.sellSqftManuallyChanged = true; calculateEverything(); });
    $(document).on('input change', '#rate_sqft, #disc_perc, #disc_amt', calculateEverything);
  // Is line ko replace karein:
$(document).on('change', '#payment_pref', function() {
    renderPaymentPlans();
    calculateEverything(); 
});


// Map Interaction (Adjustment Logic & Deselection)
    $(document).on('click', '.plot-box', function() {
        let el = $(this); 
        let unit = el.attr('data-unit').toString();
        let plotSqft = parseFloat(el.attr('data-sqft')) || 0;
        
        let classes = (el.attr('class') || '').toLowerCase();
        if (classes.includes('sold') || classes.includes('booked')) {
            let statusName = classes.includes('sold') ? "Sold" : "Booked";
            alert(`❌ This unit is already ${statusName}! Please select an available unit.`);
            return;
        }
        
        let diff = (parseFloat($('#selling_sqft').val()) || 0) - state.origSqft;

        let isFixedDependency = false;
        let selfFixedAttr = el.attr('data-fixed').toLowerCase();

        if (selfFixedAttr === 'yes' || selfFixedAttr === 'true' || selfFixedAttr === '1') {
            isFixedDependency = true;
        }

        // Chain loop to check if any selected plot fixed this clicked unit
        if (state.adjMode && state.adjWith) {
            let chainUnits = [state.adjWith, ...state.adjFrom];
            chainUnits.forEach(cu => {
                let cuFixedStr = $(`.plot-box[data-unit="${cu}"]`).attr('data-fixed');
                if (cuFixedStr && cuFixedStr !== 'no' && cuFixedStr !== 'false') {
                    let regex = new RegExp('\\b' + unit + '\\b', 'i');
                    if (regex.test(cuFixedStr)) {
                        isFixedDependency = true;
                    }
                }
            });
        }

        if (state.adjMode) {
            // Deselect logic
            if (diff > 0.1 && state.adjWith === unit) { 
                state.adjWith = null; el.removeClass('adj-selected'); updateAdjUI(); return; 
            }
            if (state.adjFrom.includes(unit)) { 
                state.adjFrom = state.adjFrom.filter(u => u !== unit); el.removeClass('chain-member'); recalculateAdj(); updateAdjUI(); return; 
            }

            if (diff > 0.1) {
                // CASE A: Neighbor plot ko jodhna (Adding Area)
                if (!state.adjWith || state.adjWith === unit) {
                    if (!el.hasClass('selected-plot')) { alert("Select primary plot first."); return; }
                    state.adjWith = unit; $('.plot-box').removeClass('adj-selected'); el.addClass('adj-selected'); updateAdjUI();
                } else {
                    
                    // 🔥 FIX: PENDING 0 HONE PAR AAGE BADHNE SE ROKO (84 select nahi hoga)
                    if (state.adjRequired <= 0.01) {
                        alert("✅ Area requirement is completely fulfilled! You don't need to select any more plots.");
                        return;
                    }

                    // Boundary check against ALL selected units in the chain
                    let isBoundary = false;
                    let validNeighbor = null;
                    let chainUnits = [state.adjWith, ...state.adjFrom];
                    
                    for (let i = 0; i < chainUnits.length; i++) {
                        let cu = chainUnits[i];
                        let cuEl = $(`.plot-box[data-unit="${cu}"]`);
                        let boundsStr = cuEl.attr('data-original-title') || cuEl.attr('title') || ""; 
                        if (new RegExp('\\b' + unit + '\\b', 'i').test(boundsStr)) {
                            isBoundary = true;
                            validNeighbor = cu;
                            break; // Mil gaya ek bhi padosi, to aage badho
                        }
                    }

                    if (!isBoundary) {
                        alert(`❌ Unit ${unit} is NOT a boundary/neighbor of any currently selected plots in this chain.`);
                        return;
                    }

                    if (isFixedDependency && state.adjRequired < plotSqft) {
                        alert(`⚠️ You can't split this plot (Unit ${unit} is Fixed - ${plotSqft} SqFt). Required area is only ${state.adjRequired.toFixed(2)} SqFt. Either select another unit or increase Selling SqFt to buy it completely!`);
                        return; 
                    }
                    
                    state.adjFrom.push(unit); el.addClass('chain-member'); recalculateAdj(); updateAdjUI();
                }
            } else if (diff < -0.1) {
                if (!el.hasClass('selected-plot')) { alert("Select a blue plot to split."); return; }
                
                // 🔥 FIX: Splitting Main Unit Logic
                // Agar plot khud me hi split ho raha hai (sirf 37 ko 950 kar rahe hain), toh uski "Fixed" dependencies
                // use rokni nahi chahiye. 'Fixed' tab rokti hai jab 37 aur 12 dono select kiye hon aur area kam ho.
                // Isliye self-split ke time hum is strict validation ko bypass kar denge.
                
                if (isFixedDependency) {
                    // Agar chain me kisi aur plot ne ise fixed kiya hua hai, to warning dikhao (Optional)
                    console.log(`Unit ${unit} has a fixed dependency in the chain, but allowing self-split.`);
                }

                // Purana strict check hata diya gaya hai. Ab user aaraam se 37 ko select karke usko split kar sakta hai.

                state.adjWith = unit;
                $('.plot-box').removeClass('adj-selected'); el.addClass('adj-selected');
                $('#adj_with').val(unit);
                $('#adj_status').html(`<b class="text-success">Ready to Split: Unit ${unit}</b>`);
            }
        } else {
            el.toggleClass('selected-plot');
            let selected = []; $('.selected-plot').each(function() { selected.push($(this).attr('data-unit').toString()); });
            $('#multi_plots').val(selected.join(', '));
            syncPlotData($('#multi_plots').val());
        }
    });

    $('#saleForm').on('submit', function(e) {
        if (state.adjMode && Math.abs((parseFloat($('#selling_sqft').val()) || 0) - state.origSqft) > 0.1 && !state.adjWith) {
            e.preventDefault(); alert("❌ Please select a plot on map to adjust/split."); return false;
        }
        $('#submit_btn').prop('disabled', true).text('Confirming...');
    });

    // Customer Dropdown logic
    $('#customer_name_input').on('input', function() {
        var selectedName = $(this).val();
        var selectedId = "";
        $('#customerList option').each(function() {
            if ($(this).val() === selectedName) { selectedId = $(this).attr('data-id'); }
        });
        $('#customer_id_hidden').val(selectedId);
    });

   $(document).on('input', '#grid_search', function() {
        let query = $(this).val().trim().toLowerCase();
        let plots = $('.plot-box');
        if (query === "") { plots.show(); return; }
        
        // Check karte hain ki kya user ne "Number-Number" format type kiya hai (jaise 1-4)
        let rangeMatch = query.match(/^(\d+)\s*-\s*(\d+)$/);
        
        plots.each(function() { 
            let u = $(this).data('unit').toString().toLowerCase(); 
            
            if (rangeMatch) {
                // Agar range format hai
                let start = parseInt(rangeMatch[1]);
                let end = parseInt(rangeMatch[2]);
                
                // Agar user ne galti se 4-1 likh diya, toh usko 1-4 bana do
                if (start > end) { let temp = start; start = end; end = temp; }
                
                // Plot number me se digits nikalo (jaise "9a" me se "9" niklega)
                let unitNumMatch = u.match(/^(\d+)/);
                if (unitNumMatch) {
                    let unitNum = parseInt(unitNumMatch[1]);
                    if (unitNum >= start && unitNum <= end) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                } else {
                    $(this).hide(); // Agar plot number me koi digit nahi hai
                }
            } else {
                // Agar normal search hai (jaise sirf "5" ya "9a")
                u.includes(query) ? $(this).show() : $(this).hide(); 
            }
        });
    });
    $('#clear_search').on('click', function() { $('#grid_search').val('').trigger('input'); });
});
</script>
<style>
.adj-selected { border: 4px solid #ffc107 !important; box-shadow: 0 0 10px #ffc107; }
.chain-member { background-color: #fd7e14 !important; color: white !important; border: 2px solid #d45700 !important; }
</style>
</body>
</html>








        <!-- Interested customer starts here -->

<!--
//------------------------------------------------------------------------//
//------------------------------------------------------------------------//
//------------------------------------------------------------------------//
        -->
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in and has admin status
if (!isset($_SESSION['sponsor_id'])) {
    header('Location: ../../adminlogin.php'); // Redirect to admin login
    exit();
}


require '../../vendor/autoload.php'; 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// require 'PHPMailer/src/Exception.php';
// require 'PHPMailer/src/PHPMailer.php';
// require 'PHPMailer/src/SMTP.php';
if (isset($_POST['action']) && $_POST['action'] === 'assign_telecaller') {

    $telecaller = $_POST['telecaller'];
    $dataFrom   = (int)$_POST['data_from'];
    $dataTo     = (int)$_POST['data_to'];
    $status     = $_POST['status'] ?? 'General';

    // 🔥 Decide condition
    if ($status === 'General') {
        $whereCondition = "status = :status";
        $params = [':status' => 'General'];
    } else {
        $whereCondition = "status != :status";
        $params = [':status' => 'General'];
    }

    // ✅ Total Count (SAFE)
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM interested_customer 
        WHERE $whereCondition
    ");
    $countStmt->execute($params);
    $totalRows = $countStmt->fetchColumn();

    if ($dataTo > $totalRows) {
        echo json_encode([
            'status' => false,
            'message' => "Only $totalRows records available."
        ]);
        exit;
    }

    $limit  = $dataTo - $dataFrom + 1;
    $offset = $dataFrom - 1;

    // ✅ Select IDs
    $selectStmt = $pdo->prepare("
        SELECT id
        FROM interested_customer
        WHERE $whereCondition
        ORDER BY id ASC
        LIMIT :offset, :limit
    ");

    foreach ($params as $key => $val) {
        $selectStmt->bindValue($key, $val);
    }

    $selectStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $selectStmt->bindValue(':limit', $limit, PDO::PARAM_INT);

    $selectStmt->execute();
    $ids = $selectStmt->fetchAll(PDO::FETCH_COLUMN);

    if ($ids) {

        $inQuery = implode(',', array_fill(0, count($ids), '?'));

        $updateStmt = $pdo->prepare("
            UPDATE interested_customer
            SET assigned_telecaller = ?
            WHERE id IN ($inQuery)
        ");

        $updateStmt->execute(array_merge([$telecaller], $ids));

        echo json_encode([
            'status' => true,
            'message' => "Telecaller Assigned Successfully!"
        ]);

    } else {

        echo json_encode([
            'status' => false,
            'message' => "No records found."
        ]);
    }

    exit;
}





// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Common fields
    $cust_name           = $_POST['cus_name'] ?? '';
    $mobile              = $_POST['mobile'] ?? '';
    $alternate_no        = $_POST['alternate_no'] ?? '';
    $address             = $_POST['address'] ?? '';
    $date                = !empty($_POST['date']) ? $_POST['date'] : null;
    $interested_for      = $_POST['interested_for'] ?? null;
    $status              = $_POST['status'] ?? null;
    $followup_date       = !empty($_POST['followup_date']) ? $_POST['followup_date'] : null;
    $remark              = $_POST['remark'] ?? '';
    $assigned_telecaller = $_POST['telecaller'] ?? '';
    $email               = $_POST['email'] ?? '';   // ⭐ customer email
    $followup_month      = $_POST['followup_month'] ?? '';
    $reference           = $_POST['reference'] ?? '-';
    $required_for        = $_POST['required_for'] ?? "-";
    $refer_by = strtoupper(trim($_POST['refer_by'] ?? "-"));
    $budget =$_POST['budget']?? "-";
    $created_at = date('Y-m-d H:i:s');
    /* =======================
       INSERT NEW RECORD
    ======================== */
    if (isset($_POST['submit'])) {

        $stmt = $pdo->prepare("
    INSERT INTO interested_customer
    (
        assigned_telecaller,
        cust_name,
        mobile,
        alternate_no,
        address,
        date,
        interested_for,
        status,
        followup_date,
        followup_month,
        remark,
        email,
        required_for,
        reference,
        refer_by,
        budget,
        created_at
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

        $stmt->execute([
    $assigned_telecaller,
    $cust_name,
    $mobile,
    $alternate_no,
    $address,
    $date,
    $interested_for,
    $status,
    $followup_date,
    $followup_month,
    $remark,
    $email,
    $required_for,
    $reference,
    $refer_by,
    $budget,
    $created_at
]);

        /* =======================
           SEND EMAIL TO CUSTOMER
        ======================== */
        if (!empty($email)) {
            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'amitabhkmr989@gmail.com';
                $mail->Password   = 'ronurtvturnjongr';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('amitabhkmr989@gmail.com', 'Amitabh Builders & Developers');
                $mail->addAddress($email, $cust_name);

                $mail->isHTML(true);
                $mail->Subject = 'Thank you for contacting Amitabh Builders';

                $mail->Body = "
                    <h3>Dear $cust_name,</h3>
                    <p>Thank you for your interest in <b>Amitabh Builders & Developers</b>.</p>

                    <p><b>Interested For:</b> $interested_for</p>
                    <p><b>Assigned Telecaller:</b> $assigned_telecaller</p>
                    <p><b>Status:</b> $status</p>

                    <p>Our team will contact you shortly.</p>

                    <br>
                    <p>Regards,<br>
                    Amitabh Builders & Developers<br>
                    📞 9472467007</p>
                ";

                $mail->send();
            } catch (Exception $e) {
                // Email failure ignored but record saved
            }
        }

        echo "<script>
                alert('Customer Added Successfully');
                window.location.href='interested_customer.php';
              </script>";
        exit;
    }

    /* =======================
       UPDATE EXISTING RECORD
    ======================== */
    if (isset($_POST['update']) && !empty($_POST['edit_id'])) {

        $id = $_POST['edit_id'];
 $created_at = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("
            UPDATE interested_customer SET
                assigned_telecaller = ?,
                cust_name           = ?,
                mobile              = ?,
                alternate_no        = ?,
                address             = ?,
                date                = ?,
                interested_for      = ?,
                status              = ?,
                followup_date       = ?,
                followup_month      = ?,
                remark              = ?,
                email               = ?,
                reference           = ?,
                required_for        = ?,
                refer_by =?,
                budget = ?,
                created_at = ?
            WHERE id = ?
        ");

        $stmt->execute([
    $assigned_telecaller,
    $cust_name,
    $mobile,
    $alternate_no,
    $address,
    $date,
    $interested_for,
    $status,
    $followup_date,
    $followup_month,
    $remark,
    $email,
    $reference,
    $required_for,
    $refer_by,
    $budget,
    $created_at,
    $id   // ✅ id LAST me hona chahiye
]);

        echo "<script>
                alert('Customer Updated Successfully');
                window.location.href='interested_customer.php';
              </script>";
        exit;
    }
}

// Fetch single employee for edit
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM interested_customer WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $edit_id = $_GET['id'];
}

// Delete employee
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM interested_customer WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    echo "<script>alert('Customer Deleted'); window.location.href='interested_customer.php';</script>";
}
?>


<html xmlns="http://www.w3.org/1999/xhtml">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers
    </title>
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
        .navbar .navbar-brand-wrapper .navbar-brand img {
            margin-top: 0px;
        }

        #ct7 {
            color: #fff;
            padding: 18px 8px;
            font-size: 16px;
            font-weight: 900;
        }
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

        function startTime() {
            display_ct7();
            setInterval(display_ct7, 1000);
        }

        window.onload = startTime;
    </script>


    <style type="text/css">
        /* Chart.js */
        @keyframes chartjs-render-animation {
            from {
                opacity: .99
            }

            to {
                opacity: 1
            }
        }

        .chartjs-render-monitor {
            animation: chartjs-render-animation 1ms
        }
       

        .chartjs-size-monitor,
        .chartjs-size-monitor-expand,
        .chartjs-size-monitor-shrink {
            position: absolute;
            direction: ltr;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            pointer-events: none;
            visibility: hidden;
            z-index: -1
        }

        .chartjs-size-monitor-expand>div {
            position: absolute;
            width: 1000000px;
            height: 1000000px;
            left: 0;
            top: 0
        }

        .chartjs-size-monitor-shrink>div {
            position: absolute;
            width: 200%;
            height: 200%;
            left: 0;
            top: 0
        }


        .franchiseSidebar:hover {
            background: #ff9027 !important;
        }



        /* Form Container */
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
            width: 400px;
            max-width: 100%;
        }

        /* Heading Styling */
        .form-container h2 {
            font-size: 24px;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 20px;
        }

        /* Label Styling */
        .form-group label {
            display: block;
            font-size: 16px;
            margin-bottom: 5px;
            color: #333;
        }

        /* Input Fields */
        .form-group input[type="text"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="file"]:focus {
            border-color: #4A90E2;
            outline: none;
        }

        /* Button Styling */
        .submit-btn {
            width: 100%;
            padding: 12px;
            background-color: #4A90E2;
            color: #fff;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .submit-btn:hover {
            background-color: #357ABD;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .form-container {
                width: 90%;
                padding: 20px;
            }

            .form-container h2 {
                font-size: 20px;
            }
        }
    </style>

    <script type="text/ecmascript">
        var loadFile = function(event) {
            var image = document.getElementById('output');
            image.src = URL.createObjectURL(event.target.files[0]);
        };
    </script>



</head>

<body class="hold-transition skin-blue sidebar-mini" data-new-gr-c-s-check-loaded="14.1223.0" data-gr-ext-installed="">
    <div class="wrapper">
        <div class="container-scroller ">
            <!-- partial -->
            <div class="container-fluid page-body-wrapper rounded">
                <div class="franchise_nav_menu">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>



                <div class="content-wrapper ">
                    <div class="card col-11">
                        <div class="p-3 mb-5 container rounded" style="background: #fff; box-shadow: 1px 3px 12px 4px #988f8f;">

                            <!-- Add/Edit Employee Form -->
                            <h2>Add Interested Leads Data</h2>
                            <hr>
                            <div class="">
                                <div class="card shadow rounded-4">
                                    <div class="card-header bg-primary text-white rounded-top-4">
                                        <h4 class="mb-0">
                                            <?php echo isset($edit_id) ? 'Edit Interested Leads' : 'Add New Interested Leads'; ?>
                                        </h4>
                                    </div>
                                    <div class="card-body p-4">
<form method="post">

    <input type="hidden" name="edit_id" value="<?php echo $edit_id ?? ''; ?>">

    <!-- Customer Name -->
     <div class="row">
    <div class="mb-3 col-md-6">
        <label class="form-label fw-semibold">Lead's Name</label>
        <input type="text" class="form-control" name="cus_name" required
               placeholder="Enter Lead's Name"
               value="<?php echo $edit_data['cust_name'] ?? ''; ?>">
    </div>

    <div class="mb-3 col-md-6">
        <label class="form-label fw-semibold">Assigned Tele-Caller</label>
        
        <select name="telecaller" class="form-control" >
    <option value="">Select Telecaller</option>

    <?php
  $stmt = $pdo->prepare("SELECT ta.emp_code,ar.full_name AS emp_name FROM tbl_access ta JOIN adm_regist ar ON ta.emp_code = ar.member_id");
                                                    $stmt->execute();
                                                    $accessList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedTelecaller = $edit_data['assigned_telecaller'] ?? '';
if(!empty($accessList)):
    foreach ($accessList as $row):
        $selected = ($row['emp_code'] == $selectedTelecaller) ? 'selected' : '';
    ?>
        <option value="<?= htmlspecialchars($row['emp_code']) ?>" <?= $selected ?>>
           <?= htmlspecialchars($row['emp_code']) ?> - <?= htmlspecialchars($row['emp_name']) ?>
        </option>
    <?php endforeach; ?>
    <?php else: ?>
        <option value="">No Telecallers Available</option>
    <?php endif; ?>
</select>
        
    </div>
</div>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Mobile Number</label>
            <input type="text" class="form-control" name="mobile" 
                   placeholder="Enter Mobile Number"
                   value="<?php echo $edit_data['mobile'] ?? ''; ?>">
        </div>

        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Alternate Number</label>
            <input type="text" class="form-control" name="alternate_no"
                   placeholder="Alternate Number"
                   value="<?php echo $edit_data['alternate_no'] ?? ''; ?>">
        </div>

             <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Email Id</label>
            <input type="email" class="form-control" name="email"
                   placeholder="Enter Email Number"
                   value="<?php echo $edit_data['email'] ?? ''; ?>">
        </div>

        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Date of Calling</label>
            <input type="date" class="form-control" name="date" 
                   value="<?php echo $edit_data['date'] ?? ''; ?>">
        </div>
    </div>

    <div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Address</label>
        <input type="text" class="form-control" name="address"
               placeholder="Customer Address"
               value="<?php echo $edit_data['address'] ?? ''; ?>">
    </div>

    <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Reference</label>
            <select name="reference" class="form-control" >
                <option value="">-- Select --</option>

                <option value="ADMIN"
                    <?php if(($edit_data['reference'] ?? '')=='ADMIN') echo 'selected'; ?>>
                    Admin
                </option>

                <option value="MARKETING"
                    <?php if(($edit_data['reference'] ?? '')=='MARKETING') echo 'selected'; ?>>
                    Marketing
                </option>

               

                <option value="OTHER"
                    <?php if(($edit_data['reference'] ?? '')=='OTHER') echo 'selected'; ?>>
                    Others
                </option>
            </select>
        </div>

         <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Refer By</label>
            <input type="text" class="form-control" name="refer_by" id="refer_by"
                   placeholder="Refer By Name"
                   value="<?php echo $edit_data['refer_by'] ?? ''; ?>">
        </div>
</div>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Interested For</label>
            <select name="interested_for" class="form-control" >
                <option value="">-- Select --</option>

                <option value="villa"
                    <?php if(($edit_data['interested_for'] ?? '')=='villa') echo 'selected'; ?>>
                    Villa
                </option>

                <option value="plot"
                    <?php if(($edit_data['interested_for'] ?? '')=='plot') echo 'selected'; ?>>
                    Plot
                </option>

               

                <option value="villa&plot"
                    <?php if(($edit_data['interested_for'] ?? '')=='villa&plot') echo 'selected'; ?>>
                    Villa & Plot
                </option>
            </select>
        </div>
<div class="col-md-3 mb-3">
    <label class="form-label fw-semibold">Required For</label>

    <select name="required_for" class="form-control" >
        <option value="">-- Select Phase --</option>

        <?php
        $stmt = $pdo->prepare("SELECT phase_name FROM tbl_phase");
        $stmt->execute();
        $phases = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($phases as $phase):
            $phaseName = $phase['phase_name'];
            $selected = (($edit_data['required_for'] ?? '') === $phaseName) ? 'selected' : '';
        ?>
            <option value="<?= htmlspecialchars($phaseName) ?>" <?= $selected ?>>
                <?= htmlspecialchars($phaseName) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Budget</label>
            <input type="text" class="form-control" name="budget" id="budget"
                   placeholder="Budget"
                   value="<?php echo $edit_data['budget'] ?? ''; ?>">
        </div>

        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Status</label>
            <select name="status" class="form-control" required>
                <option value="">-- Select --</option>
                <option value="General" <?php if(($edit_data['status'] ?? '')=='General') echo 'selected'; ?>>General</option>
                <option value="Connected" <?php if(($edit_data['status'] ?? '')=='Connected') echo 'selected'; ?>>Connected</option>
                <option value="Not Reachable" <?php if(($edit_data['status'] ?? '')=='Not Reachable') echo 'selected'; ?>>Not Reachable</option>
                <option value="Follow Up" <?php if(($edit_data['status'] ?? '')=='Follow Up') echo 'selected'; ?>>Follow Up</option>
                <option value="Site Visit Schedule" <?php if(($edit_data['status'] ?? '')=='Site Visit Schedule') echo 'selected'; ?>>Site Visit Schedule</option>
                <option value="Site Visit Done" <?php if(($edit_data['status'] ?? '')=='Site Visit Done') echo 'selected'; ?>>Site Visit Done</option>
                <option value="Booking Done" <?php if(($edit_data['status'] ?? '')=='Booking Done') echo 'selected'; ?>>Booking Done</option>
                <option value="Lost" <?php if(($edit_data['status'] ?? '')=='Lost') echo 'selected'; ?>>Lost</option>
            </select>
        </div>

        
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Follow-up Date</label>
            <input type="date" class="form-control" name="followup_date"
                   value="<?php echo $edit_data['followup_date'] ?? ''; ?>">
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Follow-up Month</label>
            
                   <select name="followup_month" class="form-control">
                    <option value="">-- Select Month --</option>
                    <option value="January" <?php if(($edit_data['followup_month'] ?? '')=='January') echo 'selected'; ?>>January</option>
                    <option value="February" <?php if(($edit_data['followup_month'] ?? '')=='February') echo 'selected'; ?>>February</option>
                    <option value="March" <?php if(($edit_data['followup_month'] ?? '')=='March') echo 'selected'; ?>>March</option>
                    <option value="April" <?php if(($edit_data['followup_month'] ?? '')=='April') echo 'selected'; ?>>April</option>
                    <option value="May" <?php if(($edit_data['followup_month'] ?? '')=='May') echo 'selected'; ?>>May</option>
                    <option value="June" <?php if(($edit_data['followup_month'] ?? '')=='June') echo 'selected'; ?>>June</option>
                    <option value="July" <?php if(($edit_data['followup_month'] ?? '')=='July') echo 'selected'; ?>>July</option>
                    <option value="August" <?php if(($edit_data['followup_month'] ?? '')=='August') echo 'selected'; ?>>August</option>
                    <option value="September" <?php if(($edit_data['followup_month'] ?? '')=='September') echo 'selected'; ?>>September</option>
                    <option value="October" <?php if(($edit_data['followup_month'] ?? '')=='October') echo 'selected'; ?>>October</option>
                    <option value="November" <?php if(($edit_data['followup_month'] ?? '')=='November') echo 'selected'; ?>>November</option>
                    <option value="December" <?php if(($edit_data['followup_month'] ?? '')=='December') echo 'selected'; ?>>December</option>
                   </select>
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Remarks</label>
            <input type="text" class="form-control" name="remark"
                   placeholder="Enter Remark Here"
                   value="<?php echo $edit_data['remark'] ?? ''; ?>">
        </div>
    </div>

    <div class="text-end">
        <button type="submit"
                name="<?php echo isset($edit_id) ? 'update' : 'submit'; ?>"
                class="btn btn-success px-4 rounded-pill">
            <?php echo isset($edit_id) ? 'Update' : 'Add'; ?> Calling Report
        </button>
    </div>

</form>
</div>
 
                                </div>
                            </div>

 <!-- Assign Telecaller -->
                            <hr >
                            <h4 class="my-3 py-3">Assign Telecaller</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

                <!--Telecalle Name -->
                <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">Assigned Tele-Caller</label>
        
        <select id="telecallerSelect" name="telecaller" class="form-control" >
    <option value="">Select Telecaller</option>

   <?php
  $stmt = $pdo->prepare("SELECT ta.emp_code,ar.full_name AS emp_name FROM tbl_access ta JOIN adm_regist ar ON ta.emp_code = ar.member_id");
                                                    $stmt->execute();
                                                    $accessList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedTelecaller = $edit_data['assigned_telecaller'] ?? '';
if(!empty($accessList)):
    foreach ($accessList as $row):
        $selected = ($row['emp_code'] == $selectedTelecaller) ? 'selected' : '';
    ?>
        <option value="<?= htmlspecialchars($row['emp_code']) ?>" <?= $selected ?>>
           <?= htmlspecialchars($row['emp_code']) ?> - <?= htmlspecialchars($row['emp_name']) ?>
        </option>
    <?php endforeach; ?>
    <?php else: ?>
        <option value="">No Telecallers Available</option>
    <?php endif; ?>
</select>
        
    </div>

                <!-- general DATA -->
                <div class="col-md-4 mb-3">
    <label class="form-label fw-bold">General Data Present</label>

    <?php
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM interested_customer 
        WHERE status = ?
    ");
    $stmt->execute(['General']);
    $generalCount = $stmt->fetchColumn();
    ?>

    <input type="text"
           class="form-control fw-bold text-primary"
           value="<?= $generalCount ?>"
           readonly>
</div>

<!-- interested data -->
  <div class="col-md-4 mb-3">
    <label class="form-label fw-bold">Interested Data Present</label>

    <?php
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM interested_customer 
        WHERE status != ?
    ");
    $stmt->execute(['General']);
    $generalCount = $stmt->fetchColumn();
    ?>

    <input type="text"
           class="form-control fw-bold text-primary"
           value="<?= $generalCount ?>"
           readonly>
</div>

  <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Status</label>
            <select name="status" id="statusSelect" class="form-control" required>
                <option value="">-- Select --</option>
                <option value="General" <?php if(($edit_data['status'] ?? '')=='General') echo 'selected'; ?>>General</option>
                <option value="Interested" <?php if(($edit_data['status'] ?? '')=='Interested') echo 'selected'; ?>>Interested</option>
            </select>
        </div>

               <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Data From</label>
            <input type="text" class="form-control" name="data_from"
                   placeholder="Enter Data From Here"
                   value="<?php echo $edit_data['data_from'] ?? ''; ?>">
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Data To</label>
            <input type="text" class="form-control" name="data_to"
                   placeholder="Enter Data To Here"
                   value="<?php echo $edit_data['data_to'] ?? ''; ?>">
        </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary w-100 mt-3" onclick="assignTelecaller()">
    Assign Telecaller
</button>
                </div>

                 

            </div>
        </div>
    </div>
</div>

                            <!-- Employee Table -->
                            <hr >
                            <h4 class="my-3 py-3">Download Interested Leads List</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

                <!-- From Date -->
                <div class="col-md-6">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" id="fromDate" class="form-control">
                </div>

                <!-- To Date -->
                <div class="col-md-6">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" id="toDate" class="form-control">
                </div>

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable()">
                        🖨 Print
                    </button>
                </div>

                  <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel()">
                        📥 Today Excel
                    </button>
                </div>

                 <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable()">
                        🖨 Today Print
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>


<!-- Employee Table -->
                             <hr >
                            <h4 class="my-3 py-3">Download Interested Leads List MonthWise</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-center">

                <!-- From Date -->
                <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Follow-up Month</label>
            
                   <select name="followup_month" id="followup_month"    class="form-control">
                    <option value="">-- Select Month --</option>
                    <option value="January">January</option>
                    <option value="February">February</option>
                    <option value="March">March</option>
                    <option value="April">April</option>
                    <option value="May">May</option>
                    <option value="June">June</option>
                    <option value="July">July</option>
                    <option value="August">August</option>
                    <option value="September">September</option>
                    <option value="October">October</option>
                    <option value="November">November</option>
                    <option value="December">December</option>
                   </select>
        </div>

                

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel1()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable1()">
                        🖨 Print
                    </button>
                </div>

                  

            </div>
        </div>
    </div>
</div>

   <!-- Employee ReferBY  -->
                            <hr >
                            <h4 class="my-3 py-3">Search By Refer</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

            <!-- Refer BY -->
<?php
$stmt = $pdo->prepare("SELECT DISTINCT refer_by FROM interested_customer WHERE refer_by IS NOT NULL AND refer_by != '' ORDER BY refer_by ASC");
$stmt->execute();
$referList = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
               <div class="col-md-4">
    <label class="form-label fw-bold">Refer By</label>
    <input type="text" 
           id="referBy" 
           name="refer_by"
           class="form-control" 
           list="referByList"
           placeholder="Enter ReferBy">

    <datalist id="referByList">
        <?php foreach ($referList as $refer): ?>
            <option value="<?= htmlspecialchars($refer) ?>">
        <?php endforeach; ?>
    </datalist>
</div>

                <!-- From Date -->
                <div class="col-md-4">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" id="fromDate1" class="form-control">
                </div>

                <!-- To Date -->
                <div class="col-md-4">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" id="toDate1" class="form-control">
                </div>

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel2()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable2()">
                        🖨 Print
                    </button>
                </div>

                  <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel2()">
                        📥 Today Excel
                    </button>
                </div>

                 <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable2()">
                        🖨 Today Print
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>

  <!-- Employee Budget  -->
                            <hr >
                            <h4 class="my-3 py-3">Search By Budget</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

             <!-- Refer BY -->
<?php
$stmt = $pdo->prepare("SELECT DISTINCT refer_by FROM interested_customer WHERE refer_by IS NOT NULL AND refer_by != '' ORDER BY refer_by ASC");
$stmt->execute();
$referList = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
               <div class="col-md-2">
    <label class="form-label fw-bold">Refer By</label>
    <input type="text" 
           id="referBy1" 
           name="refer_by1"
           class="form-control" 
           list="referByList"
           placeholder="Enter ReferBy">

    <datalist id="referByList">
        <?php foreach ($referList as $refer): ?>
            <option value="<?= htmlspecialchars($refer) ?>">
        <?php endforeach; ?>
    </datalist>
</div>

        <div class="col-md-3">
            <label class="form-label fw-semibold">Budget FROM</label>
            <input type="text" class="form-control" name="budget_from" id="budget_from"
                   placeholder="Budget From"
                   value="<?php echo $edit_data['budget_from'] ?? ''; ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Budget To</label>
            <input type="text" class="form-control" name="budget_to" id="budget_to"
                   placeholder="Budget To"
                   value="<?php echo $edit_data['budget_to'] ?? ''; ?>">
        </div>


                <!-- From Date -->
                <div class="col-md-2">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" id="fromDate2" class="form-control">
                </div>

                <!-- To Date -->
                <div class="col-md-2">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" id="toDate2" class="form-control">
                </div>

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel3()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable3()">
                        🖨 Print
                    </button>
                </div>

                  <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel3()">
                        📥 Today Excel
                    </button>
                </div>

                 <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable2()">
                        🖨 Today Print
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>



                           <hr>
                            <h4 class="my-3 py-3">Interested Leads List</h4>
                            <hr>
                   <div class="table-responsive mt-3" style="overflow-x:auto;">
<table class="table table-bordered table-striped" style="min-width: 1600px;" id="employeeTable">
    <thead class="table-dark text-dark">
        <tr >
            <th class="text-dark">Action</th>
            <th class="text-dark">SL No</th>
            <th class="text-dark">Lead's Name</th>
            <th class="text-dark">Lead's Email</th>
            <th class="text-dark">Lead's Budget</th>
            <th class="text-dark">Assigned Telecaller</th> 
            <th class="text-dark">Reference</th> 
            <th class="text-dark">Refer By</th>          
            <th class="text-dark">Mobile</th>
            <th class="text-dark">Alternate No</th>
            <th class="text-dark">Address</th>
            <th class="text-dark">Date of Calling</th>
            <th class="text-dark">Interested For</th>
            <th class="text-dark">Required For</th>
            <th class="text-dark">Status</th>
            <th class="text-dark">Follow-up Date</th>
            <th class="text-dark">Follow-up Month</th>
            <th class="text-dark">Remarks</th>

        </tr>
    </thead>
    <!-- PHP Loop iski jagah JS me shift kiya gaya hai -->
    <tbody>
    </tbody>
</table>

<div id="printArea" style="display:none"  class="text-center">
 <div class="watermark">
            <img src="../../image/harihomes1-logo.png">
        </div>
     <div class="header-wrap">
            <div class="header-logo d-flex flex-column fw-bold ">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="text-danger iso">(An ISO 9001:2015 Certified Company)</span>
            </div>


            <div class="header-text">
                <div class="company-title">
                    AMITABH BUILDERS AND DEVELOPERS PVT LTD
                </div>

                <div class="cin-text">
                    CIN NO. : U24299BR2024PTC072712
                </div>



                <div class="-smalltext">
                    <b>Head Office :</b>
                    1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk,
                    Bhuskaul, Darbhanga-846007
                </div>

                <div class="small-text">
                    <b>Branch Office :</b>
                    Near Jha Indian Petrol Pump, Mohana Chowk,
                    Jhanjharpur, Madhubani, Pin-847404 (Bihar)
                </div>

                <!-- ❌ Icons hata diye (PDF issue) -->
                <div class="small-text">
                    Phone : <b>9060218 / 222 / 333 / 666</b> |
                    WhatsApp : <b>9472467007</b> |
                    Website : <b>www.jankivilla.com</b>
                </div>
            </div>
        </div>

    <table border="1" width="100%" cellspacing="0" cellpadding="6" id="excelTable">
        <thead>
            <tr>
                <th>SL No</th>
                <th>Lead's Name</th>
                <th>Lead's Email</th>
                <th>Refer By</th>
                <th>Assigned Telecaller</th>
                <th>Reference</th>                
                <th>Budget</th>
                <th>Mobile</th>
                <th>Alternate No</th>
                <th>Address</th>
                <th>Date of Calling</th>
                <th>Interested For</th>
                <th>Required For</th>
                <th>Status</th>
                <th>Follow-up Date</th>
                <th>Follow-up Month</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody id="tableBody">
           
        </tbody>
    </table>
</div>

</div> <!-- /.table-responsive -->

<!-- General Customer List Start -->
 <hr>
                            <h4 class="my-3 py-3">General Lead's List</h4>
                            <hr>
                   <div class="table-responsive mt-3" style="overflow-x:auto;">
<table class="table table-bordered table-striped" style="min-width: 1600px;" id="genemployeeTable">
    <thead class="table-dark text-dark">
        <tr >
            <th class="text-dark">Action</th>
            <th class="text-dark">SL No</th>
            <th class="text-dark">Lead's Name</th>
            <th class="text-dark">Lead's Email</th>
            <th class="text-dark">Lead's Budget</th>
            <th class="text-dark">Assigned Telecaller</th> 
            <th class="text-dark">Reference</th> 
            <th class="text-dark">Refer By</th>          
            <th class="text-dark">Mobile</th>
            <th class="text-dark">Alternate No</th>
            <th class="text-dark">Address</th>
            <th class="text-dark">Date of Calling</th>
            <th class="text-dark">Interested For</th>
            <th class="text-dark">Required For</th>
            <th class="text-dark">Status</th>
            <th class="text-dark">Follow-up Date</th>
            <th class="text-dark">Follow-up Month</th>
            <th class="text-dark">Remarks</th>

        </tr>
    </thead>
    <!-- PHP Loop iski jagah JS me shift kiya gaya hai -->
    <tbody>
    </tbody>
</table>

<div id="printArea" style="display:none"  class="text-center">

    <!-- HEADER (IMAGE जैसा) -->
    <div class="header-text ">
        <div class="company-title">
            AMITABH BUILDERS AND DEVELOPERS PVT LTD
        </div>

        <div class="cin-text">
            CIN NO. : U24299BR2024PTC072712
        </div>

        <div class="small-text">
            <b>Head Office :</b>
            1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk,
            Bhuskaul, Darbhanga-846007
        </div>

        <div class="small-text">
            <b>Branch Office :</b>
            Near Jha Indian Petrol Pump, Mohana Chowk,
            Jhanjharpur, Madhubani, Pin-847404 (Bihar)
        </div>

        <!-- ❌ Icons hata diye (PDF issue) -->
        <div class="small-text">
            Phone : <b>9060218 / 222 / 333 / 666</b> |
            WhatsApp : <b>9472467007</b> |
            Website : <b>www.jankivilla.com</b>
        </div>
    </div>

    <table border="1" width="100%" cellspacing="0" cellpadding="6" id="excelTable">
        <thead>
            <tr>
                <th>SL No</th>
                <th>Lead's Name</th>
                <th>Lead's Email</th>
                <th>Lead's Budget</th>
                <th>Assigned Telecaller</th>
                <th>Reference</th>
                <th>Refer By</th>
                <th>Mobile</th>
                <th>Alternate No</th>
                <th>Address</th>
                <th>Date of Calling</th>
                <th>Interested For</th>
                <th>Required For</th>
                <th>Status</th>
                <th>Follow-up Date</th>
                <th>Follow-up Month</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody id="tableBody">
           
        </tbody>
    </table>
</div>

</div>
<!-- General Customer List End -->

                        </div>
                         <?php include "adminfooter.php"; ?> 
                    </div>
                   
                </div>


                
            </div>



                
        </div>
      

        <a href="#" target="_blank">
            <!-- partial -->
        </a>
       <!-- search box for options-->
                <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
                <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
                <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
                <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
                <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

                <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
                <!-- endinject -->
                <!-- Plugin js for this page -->
                <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
                <script src="../resources/vendors/select2/select2.min.js"></script>
                <!-- End plugin js for this page -->
                <!-- Plugin js for this page -->
                <script src="../resources/vendors/chart.js/Chart.min.js"></script>
                <script src="../resources/vendors/datatables.net/jquery.dataTables.js"></script>
                <script src="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.js"></script>
                <script src="../resources/js/dataTables.select.min.js"></script>
                <script src="../resources/js/custom.js"></script>
                <!-- End plugin js for this page -->
                <script src="../resources/vendors/moment/moment.min.js"></script>
                <script src="../resources/vendors/fullcalendar/fullcalendar.min.js"></script>

                <!-- inject:js -->
                <script src="../resources/js/off-canvas.js"></script>
                <script src="../resources/js/hoverable-collapse.js"></script>
                <script src="../resources/js/template.js"></script>
                <script src="../resources/js/settings.js"></script>
                <script src="../resources/js/todolist.js"></script>

                <script src="../resources/js/calendar.js"></script>
                <script src="../resources/js/tabs.js"></script>

                <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
                <!-- endinject -->
                <!-- Custom js for this page-->
                <script src="../resources/js/dashboard.js"></script>
                <script src="../resources/js/Chart.roundedBarCharts.js"></script>
                <!-- End custom js for this page-->
                <!-- Custom js for this page-->
                <script src="../resources/js/file-upload.js"></script>
                <script src="../resources/js/typeahead.js"></script>
                <script src="../resources/js/select2.js"></script>
                <!-- End custom js for this page-->

                <!-- plugin js for this page -->
                <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
                <script src="../resources/vendors/quill/quill.min.js"></script>
                <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
                <script src="../resources/js/editorDemo.js"></script>

                <!-- Custom js for this page-->
                <script src="../resources/js/data-table.js"></script>


                <!-- excel file -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<!-- assign telecaller -->

<script>
function assignTelecaller() {
    let status = document.querySelector('#statusSelect').value;
    let telecaller = document.querySelector('#telecallerSelect').value;
    let dataFrom   = document.querySelector('[name="data_from"]').value;
    let dataTo     = document.querySelector('[name="data_to"]').value;

    console.log(telecaller);
    console.log(dataFrom);
    console.log(dataTo);
    
    if (!telecaller || !dataFrom || !dataTo) {
        alert("Please fill all fields");
        return;
    }

    fetch("interested_customer.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: new URLSearchParams({
            action: "assign_telecaller",
            telecaller: telecaller,
            data_from: dataFrom,
            data_to: dataTo,
            status: status
        })
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        location.reload();
    })
    .catch(err => {
        alert("Server Error");
        console.log(err);
    });
}
</script>

<?php
// PHP ARRAY PREPARATION FOR DEFER RENDER
$intCustomers = $pdo->query("SELECT * FROM interested_customer WHERE status != 'General' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$intData = [];
$i = 1;
foreach ($intCustomers as $row) {
    $action = '<a href="?id='.$row['id'].'" class="btn btn-sm btn-success">Update</a> ' .
              '<form method="post" class="d-inline" onsubmit="return confirm(\'Delete this record?\');">' .
              '<input type="hidden" name="delete_id" value="'.$row['id'].'">' .
              '<button type="submit" class="btn btn-sm btn-danger">Delete</button></form>';
    $intData[] = [
        $action,
        $i++,
        !empty($row['cust_name']) ? htmlspecialchars($row['cust_name']) : "-",
        !empty($row['email']) ? htmlspecialchars($row['email']) : '-',
        !empty($row['budget']) ? htmlspecialchars($row['budget']) : '-',
        !empty($row['assigned_telecaller']) ? htmlspecialchars($row['assigned_telecaller']) : '-',
        !empty($row['reference']) ? htmlspecialchars($row['reference']) : '-',
        !empty($row['refer_by']) ? htmlspecialchars($row['refer_by']) : '-',
        !empty($row['mobile']) ? htmlspecialchars($row['mobile']) : '-',
        !empty($row['alternate_no']) ? htmlspecialchars($row['alternate_no']) : '-',
        !empty($row['address']) ? htmlspecialchars($row['address']) : '-',
        !empty($row['date']) ? date('d/m/Y', strtotime($row['date'])) : '-',
        !empty($row['interested_for']) ? htmlspecialchars($row['interested_for']) : '-',
        !empty($row['required_for']) ? htmlspecialchars($row['required_for']) : '-',
        !empty($row['status']) ? htmlspecialchars($row['status']) : '-',
        !empty($row['followup_date']) ? date('d/m/Y', strtotime($row['followup_date'])) : '-',
        !empty($row['followup_month']) ? htmlspecialchars($row['followup_month']) : '-',
        !empty($row['remark']) ? htmlspecialchars($row['remark']) : '-'
    ];
}

$genCustomers = $pdo->query("SELECT * FROM interested_customer WHERE status = 'General' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$genData = [];
$j = 1;
foreach ($genCustomers as $row) {
    $action = '<a href="?id='.$row['id'].'" class="btn btn-sm btn-success">Update</a> ' .
              '<form method="post" class="d-inline" onsubmit="return confirm(\'Delete this record?\');">' .
              '<input type="hidden" name="delete_id" value="'.$row['id'].'">' .
              '<button type="submit" class="btn btn-sm btn-danger">Delete</button></form>';
    $genData[] = [
        $action,
        $j++,
        !empty($row['cust_name']) ? htmlspecialchars($row['cust_name']) : "-",
        !empty($row['email']) ? htmlspecialchars($row['email']) : '-',
        !empty($row['budget']) ? htmlspecialchars($row['budget']) : '-',
        !empty($row['assigned_telecaller']) ? htmlspecialchars($row['assigned_telecaller']) : '-',
        !empty($row['reference']) ? htmlspecialchars($row['reference']) : '-',
        !empty($row['refer_by']) ? htmlspecialchars($row['refer_by']) : '-',
        !empty($row['mobile']) ? htmlspecialchars($row['mobile']) : '-',
        !empty($row['alternate_no']) ? htmlspecialchars($row['alternate_no']) : '-',
        !empty($row['address']) ? htmlspecialchars($row['address']) : '-',
        !empty($row['date']) ? date('d/m/Y', strtotime($row['date'])) : '-',
        !empty($row['interested_for']) ? htmlspecialchars($row['interested_for']) : '-',
        !empty($row['required_for']) ? htmlspecialchars($row['required_for']) : '-',
        !empty($row['status']) ? htmlspecialchars($row['status']) : '-',
        !empty($row['followup_date']) ? date('d/m/Y', strtotime($row['followup_date'])) : '-',
        !empty($row['followup_month']) ? htmlspecialchars($row['followup_month']) : '-',
        !empty($row['remark']) ? htmlspecialchars($row['remark']) : '-'
    ];
}
?>

<script>
    // JS JSON Array assigned from PHP
    var interestedData = <?= json_encode($intData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    var generalData = <?= json_encode($genData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>

<script>
$(document).ready(function () {

var table = $('#employeeTable').DataTable({
    data: interestedData, 
    // deferRender: true, <-- इसे हटा दिया गया है
    dom: 'Bfrtip',
    pageLength: 10,

    buttons: [
        {
            extend: 'excelHtml5',
            text: 'Export Excel',
            filename: function () {
                return "Interested Customer's_Details_" + new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
            },
            exportOptions: {
                columns: function (idx, data, node) {
                    var header = $('#employeeTable thead th').eq(idx).text().trim().toLowerCase();
                    return header !== "action";
                },
                modifier: {
                    page: 'all'   // 🔥 Export all pages
                },
                format: {
                    body: function (data, row, column, node) {
                        // Safe Data Conversion (No DOM node needed)
                        let cellData = (data !== null && data !== undefined) ? data.toString() : "";

                        if (cellData.includes("<img") || cellData.includes("<a")) {
                            return "Available on Website";
                        }

                        let cleanText = cellData.replace(/<\/?[^>]+(>|$)/g, "").trim();

                        if (cleanText === "") { return "-"; }

                        return cleanText;
                    }
                }
            }
        }
    ]
});

});
</script>

<!-- general table -->
 <script>
$(document).ready(function () {


   var table = $('#genemployeeTable').DataTable({
    data: generalData,
    // deferRender: true, <-- इसे हटा दिया गया है
    dom: 'Bfrtip',
    pageLength: 10,

    buttons: [
        {
            extend: 'excelHtml5',
            text: 'Export Excel',
            filename: function () {
                return "General Customer's_Details_" + new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
            },
            exportOptions: {
                columns: function (idx, data, node) {
                    var header = $('#genemployeeTable thead th').eq(idx).text().trim().toLowerCase();
                    return header !== "action";
                },
                modifier: {
                    page: 'all'   // 🔥 Export all pages
                },
                format: {
                    body: function (data, row, column, node) {
                        // Safe Data Conversion (No DOM node needed)
                        let cellData = (data !== null && data !== undefined) ? data.toString() : "";

                        if (cellData.includes("<img") || cellData.includes("<a")) {
                            return "Available on Website";
                        }

                        let cleanText = cellData.replace(/<\/?[^>]+(>|$)/g, "").trim();

                        if (cleanText === "") { return "-"; }

                        return cleanText;
                    }
                }
            }
        }
    ]
});
});

</script>


<script>
function formatDateForFile(dateStr) {
    // input: 2026-02-01 → output: 01-02
    let d = new Date(dateStr);
    let day = String(d.getDate()).padStart(2, '0');
    let month = String(d.getMonth() + 1).padStart(2, '0');
    return `${day}-${month}`;
}


function getMonthName(monthValue) {

    const monthNames = [
        'January','February','March','April','May','June',
        'July','August','September','October','November','December'
    ];

    // Case 1: YYYY-MM
    if (monthValue.includes('-')) {
        let [year, month] = monthValue.split('-');
        return `${monthNames[parseInt(month, 10) - 1]} ${year}`;
    }

    // Case 2: Numeric month (02)
    if (!isNaN(monthValue)) {
        let year = new Date().getFullYear();
        return `${monthNames[parseInt(monthValue, 10) - 1]} ${year}`;
    }

    // Case 3: Month name already (February / Feb)
    let year = new Date().getFullYear();
    return `${monthValue} ${year}`;
}

</script>
  
      <script>

        // followupdata start

function loadFollowupData(callback = null) {

var today = new Date().toISOString().split('T')[0];


    let fromDate = document.getElementById('fromDate').value;
    let toDate   = document.getElementById('toDate').value;
    

    if (!fromDate && !toDate) {
        fromDate = today;
        toDate = today;
    }

    else if (!fromDate || !toDate) {    

    
        alert('Please select From Date and To Date');
        return;
   
    }
    let formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);
    // formData.append('s_id', s_id);

    fetch('fetch_followup_customers.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
console.log(data);

        if (data.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        data.forEach(row => {
            tbody.innerHTML += `
                <tr>
                    <td>${i++}</td>
                    <td>${row.cust_name ?? '-'}</td>
                    <td>${row.email ?? '-'}</td>
                    <td>${row.budget ?? '-'}</td>
                    <td>${row.assigned_telecaller ?? '-'}</td>
                    <td>${row.reference ?? '-'}</td>
                    <td>${row.refer_by ?? '-'}</td>
                    <td>${row.mobile ?? '-'}</td>
                    <td>${row.alternate_no ?? '-'}</td>
                    <td>${row.address ?? '-'}</td>
                    <td>${row.date ?? '-'}</td>
                    <td>${row.interested_for ?? '-'}</td>
                    <td>${row.required_for ?? '-'}</td>
                    <td>${row.status ?? '-'}</td>
                    <td>${row.followup_date ?? '-'}</td>
                    <td>${row.followup_month ?? '-'}</td>
                    <td>${row.remark ?? '-'}</td>
                </tr>
            `;
        });

        // 👉 callback (Excel / Print)
        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}

// followup data ends


// followup data1 starts

function loadFollowupData1(callback = null) {
    let month = document.getElementById('followup_month').value;

    if (!month) {    
        alert('Please select a month');
        return;
    }

    let formData = new FormData();
    formData.append('followup_month', month);

    fetch('fetch_followup_customers_month.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
        //console.log(data);

        // Ensure data is an array
        let rows = Array.isArray(data) ? data : (data.data ?? []);

        if (rows.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        rows.forEach(row => {
            tbody.innerHTML += `
                <tr>
                    <td>${i++}</td>
                    <td>${row.cust_name ?? '-'}</td>
                    <td>${row.email ?? '-'}</td>
                    <td>${row.budget ?? '-'}</td>
                    <td>${row.assigned_telecaller ?? '-'}</td>
                    <td>${row.reference ?? '-'}</td>
                    <td>${row.refer_by ?? '-'}</td>
                    <td>${row.mobile ?? '-'}</td>
                    <td>${row.alternate_no ?? '-'}</td>
                    <td>${row.address ?? '-'}</td>
                    <td>${row.date ?? '-'}</td>
                    <td>${row.interested_for ?? '-'}</td>
                    <td>${row.required_for ?? '-'}</td>
                    <td>${row.status ?? '-'}</td>
                    <td>${row.followup_date ?? '-'}</td>
                    <td>${row.followup_month ?? '-'}</td>
                    <td>${row.remark ?? '-'}</td>
                </tr>
            `;
        });

        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}
// followup data1 ends

// followup data2 starts

function loadFollowupData2(callback = null) {

var today = new Date().toISOString().split('T')[0];

let referBy = document.getElementById('referBy').value;
    let fromDate = document.getElementById('fromDate1').value;
    let toDate   = document.getElementById('toDate1').value;
    

    if (!fromDate && !toDate) {
        fromDate = today;
        toDate = today;
    }

    else if (!fromDate || !toDate) {    

    
        alert('Please select From Date and To Date');
        return;
   
    }
    
    let formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);
    formData.append('refer_by', referBy);
    // formData.append('s_id', s_id);

    console.log('Form Data:', {
        from_date: fromDate,
        to_date: toDate,
        refer_by: referBy
    });
    fetch('fetch_refer_customers.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
console.log(data);

        if (data.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        data.forEach(row => {
            tbody.innerHTML += `
                <tr>
                    <td>${i++}</td>
                    <td>${row.cust_name ?? '-'}</td>
                    <td>${row.email ?? '-'}</td>
                    <td>${row.refer_by ?? '-'}</td>
                    
                    <td>${row.assigned_telecaller ?? '-'}</td>
                    <td>${row.reference ?? '-'}</td>
                    <td>${row.budget ?? '-'}</td>
                    <td>${row.mobile ?? '-'}</td>
                    <td>${row.alternate_no ?? '-'}</td>
                    <td>${row.address ?? '-'}</td>
                    <td>${row.date ?? '-'}</td>
                    <td>${row.interested_for ?? '-'}</td>
                    <td>${row.required_for ?? '-'}</td>
                    <td>${row.status ?? '-'}</td>
                    <td>${row.followup_date ?? '-'}</td>
                    <td>${row.followup_month ?? '-'}</td>
                    <td>${row.remark ?? '-'}</td>
                </tr>
            `;
        });

        // 👉 callback (Excel / Print)
        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}


// followup data3 starts

function loadFollowupData3(callback = null) {

var today = new Date().toISOString().split('T')[0];

let referBy = document.getElementById('referBy1').value;
let budgetFrom = document.getElementById('budget_from').value;
let budgetTo = document.getElementById('budget_to').value;
    let fromDate = document.getElementById('fromDate2').value;
    let toDate   = document.getElementById('toDate2').value;
    

    if (!fromDate && !toDate) {
        fromDate = today;
        toDate = today;
    }

    else if (!fromDate || !toDate) {    

    
        alert('Please select From Date and To Date');
        return;
   
    }
    
    let formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);
    formData.append('refer_by', referBy);
    formData.append('budget_from', budgetFrom);
    formData.append('budget_to', budgetTo);
    // formData.append('s_id', s_id);

    // console.log('Form Data:', {
    //     from_date: fromDate,
    //     to_date: toDate,
    //     refer_by: referBy
    // });
    fetch('fetch_budget_customers.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
console.log(data);

        if (data.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        data.forEach(row => {
            tbody.innerHTML += `
                <tr>
                    <td>${i++}</td>
                    <td>${row.cust_name ?? '-'}</td>
                    <td>${row.email ?? '-'}</td>
                    <td>${row.refer_by ?? '-'}</td>
                    
                    <td>${row.assigned_telecaller ?? '-'}</td>
                    <td>${row.reference ?? '-'}</td>
                    <td>${row.budget ?? '-'}</td>
                    <td>${row.mobile ?? '-'}</td>
                    <td>${row.alternate_no ?? '-'}</td>
                    <td>${row.address ?? '-'}</td>
                    <td>${row.date ?? '-'}</td>
                    <td>${row.interested_for ?? '-'}</td>
                    <td>${row.required_for ?? '-'}</td>
                    <td>${row.status ?? '-'}</td>
                    <td>${row.followup_date ?? '-'}</td>
                    <td>${row.followup_month ?? '-'}</td>
                    <td>${row.remark ?? '-'}</td>
                </tr>
            `;
        });

        // 👉 callback (Excel / Print)
        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}
</script>

<!-- download excel 1 -->

<script>
function downloadExcel() {

    loadFollowupData(() => {

        let fromDate = document.getElementById('fromDate').value;
        let toDate   = document.getElementById('toDate').value;

        let fileName = 'customer_followup.xlsx';

        if (fromDate && toDate) {
            let from = formatDateForFile(fromDate);
            let to   = formatDateForFile(toDate);
            fileName = `customer_followup_${from}_to_${to}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>

<!-- downlaodexcel 2 -->
 <script>
function downloadExcel1() {

    loadFollowupData1(() => {

        let monthValue = document.getElementById('followup_month').value;
        let fileName = 'customer_followup.xlsx';

        if (monthValue) {
            let monthName = getMonthName(monthValue);
            fileName = `customer_followup_${monthName}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>


<!-- downlaodexcel 2 -->
 <script>
function downloadExcel2() {

    loadFollowupData2(() => {

         let fromDate = document.getElementById('fromDate1').value;
        let toDate   = document.getElementById('toDate1').value;

        let fileName = 'customer_followup.xlsx';

        if (fromDate && toDate) {
            let from = formatDateForFile(fromDate);
            let to   = formatDateForFile(toDate);
            fileName = `customer_followup_${from}_to_${to}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>


<!-- downlaodexcel 3 -->
 <script>
function downloadExcel3() {

    loadFollowupData3(() => {

         let fromDate = document.getElementById('fromDate1').value;
        let toDate   = document.getElementById('toDate1').value;

        let fileName = 'customer_followup.xlsx';

        if (fromDate && toDate) {
            let from = formatDateForFile(fromDate);
            let to   = formatDateForFile(toDate);
            fileName = `customer_followup_${from}_to_${to}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>

<script>
function printTable() {
     let win = window.open('', '', 'width=1200,height=800');
    loadFollowupData(() => {

        let content = document.getElementById('printArea').innerHTML;
        // let win = window.open('', '', 'width=1200,height=800');

        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                      .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}

function printTable1() {

loadFollowupData1(() => {

        let content = document.getElementById('printArea').innerHTML;
        let win = window.open('', '', 'width=1200,height=800');

        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                      .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}


function printTable2() {
    loadFollowupData2(() => {

        let content = document.getElementById('printArea').innerHTML;
        let win = window.open('', '', 'width=1200,height=800');
            
            
        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                     .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}
    


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}


function printTable3() {
    loadFollowupData3(() => {

        let content = document.getElementById('printArea').innerHTML;
        let win = window.open('', '', 'width=1200,height=800');
            
            
        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                     .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}
    


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}
</script>

        <!-- <script>
           // $('#staffTable').DataTable();
            $('#employeeTable').DataTable();
        </script> -->



    
    </div>
    <div style="margin-left:250px">
        <span id="lblMsg"></span>
    </div>
    <style>
        #lblMsg {
            visibility: hidden;
        }
    </style>

</body><grammarly-desktop-integration data-grammarly-shadow-root="true"></grammarly-desktop-integration>

</html>
        <!-- Interested customer starts here -->
