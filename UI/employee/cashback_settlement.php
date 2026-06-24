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


// --- 1. AUTO GENERATE RV NO ---
$query = $pdo->query("SELECT rv_no FROM receipt_vouchers WHERE rv_no LIKE 'JV/RV/%' ORDER BY id DESC LIMIT 1");
$last_rv = $query->fetchColumn();
$new_rv = $last_rv ? "JV/RV/" . str_pad((int)substr($last_rv, 6) + 1, 6, '0', STR_PAD_LEFT) : "JV/RV/000001";

/* ===================================
   AJAX LOGIC (NEW: Fetch By Passbook)
=================================== */
if (isset($_POST['action'])) {

    // 1. FETCH DATA BY PASSBOOK NUMBER
    if ($_POST['action'] === 'fetch_data_by_passbook') {
        $pb_no = trim($_POST['passbook_no']);
        try {
            // A. Get Customer ID from this passbook
            $stmt = $pdo->prepare("SELECT customer_id FROM receipt_vouchers WHERE passbook_no = ? LIMIT 1");
            $stmt->execute([$pb_no]);
            $customer_id = $stmt->fetchColumn();

            if (!$customer_id) {
                throw new Exception("No customer linked with this passbook.");
            }

            // B. Get Customer Name
            $stmt_name = $pdo->prepare("SELECT customer_name FROM customer_details WHERE customer_id = ? LIMIT 1");
            $stmt_name->execute([$customer_id]);
            $customer_name = $stmt_name->fetchColumn() ?: "Name Not Found";

            // C. Fetch all unsettled receipts for this customer (Across ALL their passbooks)
            $stmt_rec = $pdo->prepare("
                SELECT id, rv_no, enr_receipt_no, passbook_no, actual_paid, fees_type 
                FROM receipt_vouchers 
                WHERE customer_id = ? 
                AND cb_settled_status = 0 
                AND actual_paid > 0 
                AND fees_type != 'Admission'
                AND passbook_no != '' 
                AND passbook_no IS NOT NULL
            ");
            $stmt_rec->execute([$customer_id]);
            $receipts = $stmt_rec->fetchAll(PDO::FETCH_ASSOC);

            // D. Extract unique passbooks directly from the unsettled receipts
            $stmt_txns = $pdo->prepare("
                SELECT DISTINCT transaction_id, passbook_no 
                FROM receipt_vouchers 
                WHERE customer_id = ? 
                AND cb_settled_status = 0 
                AND actual_paid > 0 
                AND fees_type != 'Admission'
                AND passbook_no != '' 
                AND passbook_no IS NOT NULL
            ");
            $stmt_txns->execute([$customer_id]);
            $targets = $stmt_txns->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'status' => 'success', 
                'customer_id' => $customer_id,
                'customer_name' => $customer_name,
                'receipts' => $receipts, 
                'targets' => $targets
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
        exit;
    }

    // 2. CHECK RECEIPT NO AVAILABILITY
    if ($_POST['action'] === 'check_receipt_no') {
        $val = trim($_POST['receipt_val']);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM receipt_vouchers WHERE enr_receipt_no = ?");
        $stmt->execute([$val]);
        echo json_encode(['exists' => ($stmt->fetchColumn() > 0)]);
        exit;
    }

    // 3. CALCULATE CASHBACK %
    if ($_POST['action'] === 'check_cashback') {
        $date = $_POST['date'];
        $amt = (float)$_POST['amount'];
        $stmt = $pdo->prepare("SELECT cashback_percent FROM cashback_offers WHERE ? BETWEEN offer_from AND offer_to AND ? BETWEEN amount_from AND amount_to LIMIT 1");
        $stmt->execute([$date, $amt]);
        echo json_encode(['cashback_percent' => $stmt->fetchColumn() ?: 0]);
        exit;
    }
}

/* ===================================
   SAVE CASHBACK VOUCHER (SAFE TRANSACTION FIX)
=================================== */
if (isset($_POST['save_cashback'])) {
    $customer_id = $_POST['customer_id'] ?? '';
    $target_txn_pb = $_POST['target_transaction'] ?? ''; 
    $cb_amount = (float)($_POST['cashback_amount'] ?? 0);
    $selected_receipts = $_POST['selected_receipts'] ?? [];
    $voucher_date = $_POST['voucher_date'];
    
    if (empty($customer_id) || empty($target_txn_pb) || empty($selected_receipts) || $cb_amount <= 0) {
        echo "<script>alert('Invalid Request or No Receipts Selected!');</script>";
    } else {
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
            }

            $exp = explode('|', $target_txn_pb);
            $txn_id = $exp[0];
            $passbook_no = $exp[1] ?? '';
            $rv_no = $_POST['rv_no'];
            $enr_no = $_POST['enr_receipt_no'];
            $cb_percent = (float)($_POST['cashback_percent'] ?? 0);

            $fetched_fees_type = 'Enrollment'; 
            if (!empty($selected_receipts)) {
                $first_receipt_id = $selected_receipts[0]; 
                $stmt_ft = $pdo->prepare("SELECT fees_type FROM receipt_vouchers WHERE id = ? LIMIT 1");
                $stmt_ft->execute([$first_receipt_id]);
                $ft_res = $stmt_ft->fetchColumn();
                if ($ft_res) {
                    $fetched_fees_type = $ft_res; 
                }
            }

            $sql = "INSERT INTO receipt_vouchers (
                rv_no, voucher_date, head_of_account, transaction_id, passbook_no, 
                customer_id, actual_paid, penalty_percent, penalty_rs, total_penalty, 
                cashback_percent, cashback_amount, fees_type, adm_receipt_no, 
                enr_receipt_no, payment_mode, remarks, cashier_signature, cb_settled_status
            ) VALUES (?, ?, 'JV/076/26', ?, ?, ?, 0, 0, 0, 0, ?, ?, ?, NULL, ?, 'Cashback', 'Consolidated Cashback Adjustment', 'Admin', 1)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $rv_no, 
                $voucher_date, 
                $txn_id, 
                $passbook_no, 
                $customer_id,
                $cb_percent, 
                $cb_amount, 
                $fetched_fees_type,
                $enr_no
            ]);

            $inQuery = implode(',', array_fill(0, count($selected_receipts), '?'));
            $stmt_update = $pdo->prepare("UPDATE receipt_vouchers SET cb_settled_status = 1 WHERE id IN ($inQuery)");
            $stmt_update->execute($selected_receipts);

            $stmt1 = $pdo->prepare("SELECT net_amount FROM tbl_sales WHERE transaction_id = ? LIMIT 1");
            $stmt1->execute([$txn_id]);
            if (($sale_net = (float)$stmt1->fetchColumn()) > 0) {
                $stmt2 = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) as tp, SUM(total_penalty) as pen FROM receipt_vouchers WHERE transaction_id = ?");
                $stmt2->execute([$txn_id]);
                $rv_data = $stmt2->fetch(PDO::FETCH_ASSOC);
                if (($sale_net + (float)$rv_data['pen']) - (float)$rv_data['tp'] <= 0.01) {
                    $pdo->prepare("UPDATE tbl_sales SET status = 'Sold' WHERE transaction_id = ?")->execute([$txn_id]);
                    $pdo->prepare("UPDATE tbl_plots SET status = 'Sold' WHERE transaction_id = ?")->execute([$txn_id]);
                }
            }

            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
            
            echo "<script>alert('Consolidated Cashback Settled Successfully!'); window.location.href='cashback_settlement.php';</script>";
            exit();

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

// Get All Passbooks with Unsettled Amount
$unsettled_passbooks = $pdo->query("
    SELECT DISTINCT rv.passbook_no
    FROM receipt_vouchers rv 
    WHERE rv.cb_settled_status = 0 
    AND rv.actual_paid > 0 
    AND rv.fees_type != 'Admission'
    AND rv.passbook_no != '' 
    AND rv.passbook_no IS NOT NULL
    ORDER BY rv.passbook_no ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers|Ledger Management</title>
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
    
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; min-width: 250px !important; }
        .select2-container .select2-selection--multiple {
            min-height: 55px !important; border: 1px solid #0d6efd !important;
            border-radius: 0.375rem !important; padding: 5px 10px !important;
        }
        .select2-container .select2-selection--multiple .select2-selection__choice {
            background-color: #0d6efd !important; color: #fff !important;
            border: none !important; border-radius: 5px !important;
            padding: 5px 10px !important; font-size: 14px !important; font-weight: 600 !important;
        }
        .select2-container .select2-selection--multiple .select2-selection__choice__remove {
            color: #fff !important; margin-right: 8px !important;
            border-right: 1px solid rgba(255, 255, 255, 0.3) !important;
        }
        .readonly-field { background-color: #e9ecef !important; cursor: not-allowed; font-weight: bold; }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "employeesidepanelheader.php"; ?>
                </div>

                <div class="main-panel col-10">
                    <div class="content-wrapper p-4">
                        <div class="card shadow p-4 border-warning" style="border-top: 4px solid #ffc107;">
                            <h4 class="text-center fw-bold text-warning mb-0">CONSOLIDATED CASHBACK SETTLEMENT</h4>
                            <p class="text-center text-muted small">Search Passbook -> Combine Multiple Receipts/Passbooks -> Generate Single Voucher</p>
                            <hr>

                            <form method="post" id="cbForm">
                                <input type="hidden" name="save_cashback" value="1">
                                <!-- Hidden field to store Customer ID -->
                                <input type="hidden" name="customer_id" id="hidden_customer_id" value="">

                                <div class="row g-3">
                                    <div class="col-md-2">
                                        <label class="fw-bold small">Cashback RV No.</label>
                                        <input type="text" name="rv_no" class="form-control readonly-field" value="<?= $new_rv ?>" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="fw-bold small text-primary">Search Passbook Number</label>
                                        <select id="primary_passbook_search" class="form-select border-primary" required>
                                            <option value="">-- Type Passbook No --</option>
                                            <?php foreach ($unsettled_passbooks as $pb) {
                                                echo "<option value='{$pb['passbook_no']}'>PB-{$pb['passbook_no']}</option>";
                                            } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="fw-bold small text-info">Customer Name (Auto-Fetched)</label>
                                        <input type="text" id="customer_name_display" class="form-control readonly-field text-info" value="Awaiting Passbook..." readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="fw-bold small text-danger">Settlement Date</label>
                                        <input type="date" name="voucher_date" id="voucher_date" value="<?= date('Y-m-d') ?>" class="form-control border-danger fw-bold shadow-sm">
                                    </div>
                                </div>

                                <div id="cb_details_section" style="display:none;" class="mt-4 border-top pt-4">
    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label class="small fw-bold text-primary">All Passbooks of this Customer</label>
                                            <select id="source_passbooks" class="form-control" multiple required></select>
                                            <small class="text-muted d-block mt-1">Select multiple to combine.</small>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="small fw-bold text-success">Target Passbook (For Credit)</label>
                                            <select name="target_transaction" id="target_transaction" class="form-select border-success shadow-sm" required>
                                                <option value="">-- Choose Where to Credit --</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="small fw-bold">Generate Receipt No (ENR/ALT)</label>
                                            <input type="text" name="enr_receipt_no" id="enr_receipt_no" class="form-control border-dark" placeholder="e.g. 2489-CB" required>
                                            <span id="enr_status" class="fw-bold small mt-1 d-block"></span>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label class="small fw-bold text-primary">Select Receipts to Combine</label>
                                            <select id="receipts_select" name="selected_receipts[]" class="form-control" multiple required></select>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="small fw-bold">Combined Paid</label>
                                            <div class="input-group input-group-lg shadow-sm">
                                                <span class="input-group-text bg-light text-primary fw-bold">₹</span>
                                                <input type="text" id="unsettled_amount" class="form-control readonly-field text-primary fw-bold" value="0.00" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="small fw-bold text-success">Cashback (%)</label>
                                            <div class="input-group input-group-lg shadow-sm">
                                                <input type="number" name="cashback_percent" id="cb_percent" class="form-control border-success fw-bold text-success" step="0.01" value="0">
                                                <span class="input-group-text bg-success text-white fw-bold">%</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="small fw-bold text-success">Cashback (₹)</label>
                                            <div class="input-group input-group-lg shadow-sm">
                                                <span class="input-group-text bg-success text-white fw-bold">₹</span>
                                                <input type="number" name="cashback_flat" id="cb_flat" class="form-control border-success fw-bold text-success" step="0.01" value="0">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="small fw-bold text-danger">Total Cashback</label>
                                            <div class="input-group input-group-lg shadow-sm">
                                                <span class="input-group-text bg-danger text-white fw-bold">₹</span>
                                                <input type="number" name="cashback_amount" id="cb_total_amount" class="form-control border-danger fw-bold text-danger readonly-field" step="0.01" readonly required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-center mt-4">
                                        <button type="submit" id="btn_save_cb" class="btn btn-warning btn-lg px-5 fw-bold shadow">SETTLE & GENERATE CASHBACK</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Iframe Modal -->
    <div class="modal fade" id="cashbackIframeModal" tabindex="-1" role="dialog" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-xl" role="document" style="width: 90%; max-width: 1200px;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Step 1: Generate Debit Voucher for Cashback</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="height: calc(100% - 56px);">
                    <iframe id="cb_iframe" src="" style="width:100%; height:100%; border:none; background-color: #f4f7f6;"></iframe>
                </div>
            </div>
        </div>
    </div>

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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {

            // Dropdowns Setup
            $('#primary_passbook_search').select2({ theme: 'bootstrap', width: '100%', placeholder: "-- Type Passbook No --", allowClear: true });
            $('#receipts_select').select2({ theme: 'bootstrap', width: '100%', placeholder: "Select receipts to combine...", allowClear: true });
            $('#source_passbooks').select2({ theme: 'bootstrap', width: '100%', placeholder: "Passbooks to combine" });
            $('#target_transaction').select2({ theme: 'bootstrap', width: '100%', placeholder: "-- Choose Target Passbook --" });

            let globalReceipts = []; 

            // STEP 1: JAB PASSBOOK SELECT HOGA
           // STEP 1: JAB PASSBOOK SELECT HOGA
            $('#primary_passbook_search').on('change', function() {
                let pbNo = $(this).val();
                if (!pbNo) {
                    $('#cb_details_section').slideUp();
                    $('#customer_name_display').val('Awaiting Passbook...');
                    $('#hidden_customer_id').val('');
                    return;
                }

                $('#customer_name_display').val('Fetching Customer...');

                $.post('', {
                    action: 'fetch_data_by_passbook',
                    passbook_no: pbNo
                }, function(res) {
                    let json = JSON.parse(res);
                    if (json.status === 'success') {
                        // Customer Details Update
                        $('#hidden_customer_id').val(json.customer_id);
                        $('#customer_name_display').val(json.customer_name + ' (' + json.customer_id + ')');
                        
                        globalReceipts = json.receipts; 

                        let srcSelect = $('#source_passbooks');
                        let tgtSelect = $('#target_transaction');
                        
                        srcSelect.empty();
                        tgtSelect.empty().append('<option value="">-- Choose Target Passbook --</option>');

                        // Load All Passbooks of this customer
                        let allPassbooks = [];
                        if (json.targets.length > 0) {
                            json.targets.forEach(t => {
                                srcSelect.append(`<option value="${t.passbook_no}">PB-${t.passbook_no}</option>`);
                                // 🔥 CLEAN TEXT FOR TARGET PASSBOOK
                                tgtSelect.append(`<option value="${t.transaction_id}|${t.passbook_no}">PB-${t.passbook_no}</option>`);
                                allPassbooks.push(t.passbook_no);
                            });
                        }

                        // 🔥 BUG FIX: Amount calculations se pehle fields ko reset karein
                        $('#unsettled_amount').val('0.00');
                        $('#cb_percent').val(0);
                        $('#cb_flat').val(0);
                        $('#cb_total_amount').val('0.00');

                        // Auto-select source passbooks (Yeh automatically amount calculate kar dega)
                        srcSelect.val(allPassbooks).trigger('change');

                        // 🔥 NAYA FIX: Target Passbook ko Auto-Select karo
                        if (json.targets.length > 0) {
                            tgtSelect.val(json.targets[0].transaction_id + '|' + json.targets[0].passbook_no).trigger('change');
                        }

                        $('#cb_details_section').slideDown();
                    } else {
                        alert("Error: " + json.msg);
                        $('#customer_name_display').val('Not Found');
                    }
                });
            });
            // STEP 2: Filter receipts based on selected passbooks
            $('#source_passbooks').on('change', function() {
                let selectedPBs = $(this).val() || []; 
                let recSelect = $('#receipts_select');
                recSelect.empty(); 
                
                if (selectedPBs.length > 0) {
                    let filteredReceipts = globalReceipts.filter(r => selectedPBs.includes(r.passbook_no));

                    if (filteredReceipts.length > 0) {
                        filteredReceipts.forEach(r => {
                            let recNo = r.enr_receipt_no || r.rv_no;
                            recSelect.append(`<option value="${r.id}" data-amount="${r.actual_paid}">[PB-${r.passbook_no}] ENR: ${recNo} | Amt: ₹${r.actual_paid}</option>`);
                        });
                        // Automatically select all receipts for user convenience
                        let allRecIds = filteredReceipts.map(r => r.id);
                        recSelect.val(allRecIds);
                    }
                }
                recSelect.trigger('change'); 
            });

            // STEP 3: Cashback Calculation
            function fetchCashbackPercent(amount, date) {
                if (amount > 0) {
                    $.post('', { action: 'check_cashback', amount: amount, date: date }, function(res) {
                        let json = JSON.parse(res);
                        $('#cb_percent').val(json.cashback_percent);
                        calculateFinalCashback();
                    });
                } else {
                    $('#cb_percent').val(0); $('#cb_flat').val(0); $('#cb_total_amount').val(0);
                }
            }

            $('#receipts_select').on('change', function() {
                let total = 0;
                $(this).find('option:selected').each(function() {
                    total += parseFloat($(this).attr('data-amount')) || 0;
                });
                $('#unsettled_amount').val(total.toFixed(2));
                fetchCashbackPercent(total, $('#voucher_date').val());
            });

            $('#voucher_date').on('change', function() { 
                fetchCashbackPercent(parseFloat($('#unsettled_amount').val()) || 0, $(this).val()); 
            });

            function calculateFinalCashback() {
                let base = parseFloat($('#unsettled_amount').val()) || 0;
                let perc = parseFloat($('#cb_percent').val()) || 0;
                let flat = parseFloat($('#cb_flat').val()) || 0;
                $('#cb_total_amount').val((((base * perc) / 100) + flat).toFixed(2));
            }
            $('#cb_percent, #cb_flat').on('input', calculateFinalCashback);

            // STEP 4: Live Check
            let receiptTimeout;
            $('#enr_receipt_no').on('input', function() {
                clearTimeout(receiptTimeout);
                let val = $(this).val().trim();
                let statusSpan = $('#enr_status');
                
                if (val.length < 1) {
                    statusSpan.text('');
                    return;
                }

                receiptTimeout = setTimeout(() => {
                    $.post('', {
                        action: 'check_receipt_no',
                        receipt_val: val
                    }, function(res) {
                        let json = JSON.parse(res);
                        if (json.exists) {
                            statusSpan.html('❌ this receipt number already taken').css('color', 'red');
                        } else {
                            statusSpan.html('✅ Available').css('color', 'green');
                        }
                    });
                }, 300);
            });

            // Save Flow
            let isDebitVoucherCreated = false;
            $('#cbForm').on('submit', function(e) {
                if ($('#enr_status').text().includes('taken')) {
                    e.preventDefault();
                    alert("❌ Cannot save! The Receipt No is already taken.");
                    $('#enr_receipt_no').focus();
                    return false;
                }
                
                let selectedRecs = $('#receipts_select').val();
                if (!selectedRecs || selectedRecs.length === 0) {
                    e.preventDefault();
                    alert("❌ ERROR: Please select at least one receipt!");
                    return false;
                }

                if (!isDebitVoucherCreated) {
                    e.preventDefault();
                    let customerId = $('#hidden_customer_id').val();
                    let cbAmt = parseFloat($('#cb_total_amount').val()) || 0;
                    if (cbAmt <= 0) return false;

                    let cbUrl = 'dv_cashback.php?amount=' + cbAmt + '&paid_to=' + encodeURIComponent(customerId);
                    $('#cb_iframe').attr('src', cbUrl);
                    $('#cashbackIframeModal').modal('show');
                    return false;
                }
                return true;
            });

            window.addEventListener('message', function(event) {
                if (event.data === 'cashback_applied') {
                    $('#cashbackIframeModal').modal('hide');
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open').css('padding-right', '');
                    isDebitVoucherCreated = true;
                    $('#btn_save_cb').text('PROCESSING...').prop('disabled', true);
                    document.getElementById('cbForm').submit();
                }
            }, false);
        });
    </script>
</body>
</html>