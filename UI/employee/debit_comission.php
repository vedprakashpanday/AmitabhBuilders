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


// --- RECEIVE DATA FROM MAIN PAGE ---
$passed_amount = $_GET['amount'] ?? '';
$passed_paid_to = $_GET['paid_to'] ?? ''; // Ye Customer ID hogi
$is_tds = isset($_GET['is_tds']) && $_GET['is_tds'] == '1';

$page_title = $is_tds ? "TDS Voucher Entry" : "Debit Voucher Entry (Commission)";
$default_remark = $is_tds ? "TDS Deducted for Commission (Janki Villa)" : "Commission Paid for Project Janki Villa";
$post_msg = $is_tds ? "tds_voucher_created" : "debit_voucher_created";
$success_alert = $is_tds ? "TDS Voucher Created Successfully!" : "Commission Debit Voucher Created Successfully!";
/* ===============================
   CHECK DV NO AVAILABILITY
================================ */
if(isset($_POST['action']) && $_POST['action'] === 'check_dv_no'){
    $dv_no = trim($_POST['dv_no']);
    try{
        $stmt = $pdo->prepare("SELECT id FROM debit_vouchers WHERE dv_no = ? LIMIT 1");
        $stmt->execute([$dv_no]);
        if($stmt->rowCount() > 0){ echo 'exists'; } else { echo 'available'; }
        exit;
    }catch(PDOException $e){ echo 'error'; exit; }
}

/* ===================================
   FETCH UNPAID SALARY
=================================== */
if(isset($_POST['action']) && $_POST['action'] === 'fetch_unpaid_salary'){
    $member_id = $_POST['paid_to'];
    try{
        $stmt = $pdo->prepare("SELECT paid_salary FROM calc_salary WHERE staff_id = ? AND salary_status = 'UNPAID' LIMIT 1");
        $stmt->execute([$member_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['paid_salary' => $data ? $data['paid_salary'] : '']);
        exit;
    }catch(PDOException $e){ echo json_encode(['error' => $e->getMessage()]); exit; }
}

/* ===================================
   FETCH BANK DETAILS
=================================== */
if(isset($_POST['action']) && $_POST['action'] === 'fetch_bank'){
    $member_id = $_POST['member_id'];
    try{
        if(strpos($member_id, 'JV/LO') !== false){
            $stmt = $pdo->prepare("SELECT bank_name, account_no, ifsc_code FROM tbl_landowner WHERE member_id = ? LIMIT 1");
        }else{
            $stmt = $pdo->prepare("SELECT bank_name, account_no, ifsc_code FROM tbl_bank_details WHERE member_id = ? LIMIT 1");
        }
        $stmt->execute([$member_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'bank_name' => $data['bank_name'] ?? '',
            'account_no' => $data['account_no'] ?? '',
            'ifsc_code' => $data['ifsc_code'] ?? ''
        ]);
        exit;
    }catch(PDOException $e){ echo json_encode(['error' => $e->getMessage()]); exit; }
}

# ---------------- SAVE ONLY LOGIC ----------------
if(isset($_POST['save']))
{
    $project = "Janki Villa";
    try {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        $sql = "INSERT INTO debit_vouchers 
        (dv_no,voucher_date,head_of_account,paid_to,project_name,amount,amount_words,
        payment_mode,cheque_no,cheque_date,bank_name,bank_account,ifsc,
        transaction_type,transaction_no,sender_bank,remarks,land_id,payment_type,cashier_signature)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $data = [
            $_POST['dv_no'] ?? '',
            $_POST['voucher_date'] ?? null,
            $_POST['head_of_account'] ?? '',
            ucwords(strtolower(trim($_POST['paid_to']))) ?? '',
            $project,
            $_POST['amount'] ?? 0,
            $_POST['amount_words'] ?? '',
            $_POST['payment_mode'] ?? '',
            $_POST['cheque_no'] ?? "-",
            !empty($_POST['cheque_date']) ? $_POST['cheque_date'] : null,
            $_POST['bank_name'] ?? "-",
            $_POST['bank_account'] ?? "-",
            $_POST['ifsc'] ?? "-",
            $_POST['transaction_type'] ?? "debit",
            $_POST['transaction_no'] ?? "-",
            $_POST['sender_bank'] ?? "-",
            $_POST['remarks'] ?? "-",
            $_POST['land_id'] ?? "-",
            $_POST['payment_type'] ?? "-",
            $_POST['cashier_signature'] ?? "-"
        ];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
        
       $pdo->commit();
        
        // Form submit hone ke baad generate hua DV No nikalna:
        $generated_dv = $_POST['dv_no'] ?? 'DV_UNKNOWN';
        $is_tds = isset($_GET['is_tds']) && $_GET['is_tds'] == '1';
        
        $status_msg = $is_tds ? 'tds_voucher_created' : 'comm_voucher_created';
        $alert_msg = $is_tds ? "TDS Voucher Created Successfully!" : "Commission Debit Voucher Created Successfully!";

        // 🔥 JSON String pass karna jisse Javascript automatically iframe band kare
        echo "<script>
                alert('{$alert_msg}');
                var messageObj = {
                    status: '{$status_msg}',
                    dv_no: '{$generated_dv}'
                };
                window.parent.postMessage(JSON.stringify(messageObj), '*');
              </script>";
        exit;

    } catch (PDOException $e) {
        if($pdo->inTransaction()){ $pdo->rollBack(); }
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// Gen Auto DV No
// $query = $pdo->query("SELECT dv_no FROM debit_vouchers WHERE dv_no LIKE 'JV/DV/%' ORDER BY id DESC LIMIT 1");
// $last_dv = $query->fetchColumn();
// $new_dv = $last_dv ? "JV/DV/" . str_pad((int)substr($last_dv, 6) + 1, 6, '0', STR_PAD_LEFT) : "JV/DV/000001";
?>

<!DOCTYPE html>
<html>
<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
   <title>Commission Settlement DV</title>
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: white; } /* Modal ke andar clean background ke liye */
        .page-title { font-size:24px; font-weight:700; text-align:center; color: #0d6efd; }
        .readonly-lock { background-color: #e9ecef !important; border: 1px solid #ccc; pointer-events: none; }
    </style>
</head>

<body>
<div class="container-fluid mt-3">
    <div class="card shadow-sm p-4 mb-4 col-12">
      <div class="page-title"><?= $page_title ?></div>
        <hr>

        <form method="post">
            <div class="row">
                <div class="col-md-3">
                    <label><b>Debit Voucher No.</b></label>
                    <input type="text" name="dv_no" id="dv_no" value="" class="form-control" placeholder="Enter DV. No." required>
                    <span id="dv_msg"></span>
                </div>

                <div class="col-md-3">
                    <label><b>Date</b></label>
                    <input type="date" name="voucher_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                </div>
                
                <?php
                $ledgerStmt = $pdo->prepare("SELECT ledger_code,ledger_name FROM tbl_ledger WHERE ledger_status != 'full' ORDER BY ledger_name ASC");
                $ledgerStmt->execute();
                $ledgerList = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div class="col-md-3">
                    <label><b>Head of Account</b></label>
                    <input type="text" id="ledger_input" name="head_of_account" list="ledgerList" class="form-control" autocomplete="off" placeholder="Select Ledger Name" required>
                    <datalist id="ledgerList">
                        <?php foreach($ledgerList as $ledger){ ?>
                            <option value="<?= htmlspecialchars($ledger['ledger_code']) ?>" data-code="<?= htmlspecialchars($ledger['ledger_code']) ?>">
                                <?= htmlspecialchars($ledger['ledger_name']) ?> (<?= htmlspecialchars($ledger['ledger_code']) ?>)
                            </option>
                        <?php } ?>
                    </datalist>
                    <input type="hidden" id="ledger_code" name="ledger_code">
                </div>

                <?php
                try {
                   $stmt = $pdo->prepare("
                        SELECT member_id COLLATE utf8mb4_general_ci AS id, full_name COLLATE utf8mb4_general_ci AS name FROM adm_regist
                        UNION ALL SELECT mem_sid COLLATE utf8mb4_general_ci AS id, m_name COLLATE utf8mb4_general_ci AS name FROM tbl_regist
                        UNION ALL SELECT customer_id COLLATE utf8mb4_general_ci AS id, customer_name COLLATE utf8mb4_general_ci AS name FROM customer_details
                        UNION ALL SELECT agent_id COLLATE utf8mb4_general_ci AS id, full_name COLLATE utf8mb4_general_ci AS name FROM agent_regist
                        UNION ALL SELECT vendor_id COLLATE utf8mb4_general_ci AS id, full_name COLLATE utf8mb4_general_ci AS name FROM vendor_regist
                        UNION ALL SELECT land_owner_id COLLATE utf8mb4_general_ci AS id, land_owner_name COLLATE utf8mb4_general_ci AS name FROM tbl_landowner
                        ORDER BY name ASC
                    ");
                    $stmt->execute();
                    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {}
                ?>
                
                <div class="col-12 col-md-3">
                    <label><b>Paid To</b></label>
                    <input type="text" name="paid_to" id="paid_to_input" value="<?= htmlspecialchars($passed_paid_to) ?>" class="form-control" list="designationList" placeholder="-- Select / Type --" required>
                    <datalist id="designationList">
                        <?php foreach($employees as $row): ?>
                            <option value="<?= htmlspecialchars($row['id']) ?>">
                                <?= htmlspecialchars($row['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <?php
                $ledgerStmt = $pdo->prepare("SELECT land_id,land_owner_name FROM tbl_landowner ORDER BY land_owner_name ASC");
                $ledgerStmt->execute();
                $landList = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div class="col-md-3 mt-3 d-none" id="land_id_div">
                    <label><b>Land Id</b></label>
                    <input type="text" id="land_id_input" name="land_id" list="landList" class="form-control" autocomplete="off" placeholder="Select Land Id">
                    <datalist id="landList">
                        <?php foreach($landList as $ledger){ ?>
                            <option value="<?= htmlspecialchars($ledger['land_id']) ?>"> <?= htmlspecialchars($ledger['land_owner_name']) ?> </option>
                        <?php } ?>
                    </datalist>
                </div>

                <div class="col-md-3 mt-3">
                    <label><b>Product Name</b></label>
                    <input type="text" class="form-control" value="JANKI VILLA" name="pro_name" readonly>
                </div>

                <div class="col-md-3 mt-3">
                    <label><b>Amount</b></label>
                    <input type="number" id="amount" name="amount" value="<?= htmlspecialchars($passed_amount) ?>" class="form-control readonly-lock" readonly>
                </div>

                <div class="col-md-3 mt-3">
                    <label><b>Amount in Words</b></label>
                    <input type="text" id="amount_words" name="amount_words" class="form-control readonly-lock" readonly>
                </div>

                <div class="col-12 col-md-3 mt-3">
                    <label><b>Cashier Signature</b></label>
                    <input type="text" name="cashier_signature" id="cashier_signature_input" class="form-control" list="signatureList" placeholder="-- Select / Type Employee --" required>
                    <datalist id="signatureList">
                        <?php foreach($employees as $row): ?>
                            <option value="<?= htmlspecialchars($row['id']) ?>"><?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="col-md-3 mt-3">
                    <label><b>Payment Mode</b></label>
                    <select name="payment_mode" id="payment_mode" class="form-select" required>
                        <option value="">Select</option>
                        <option value="Cash">Cash</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>

                <div class="col-md-3 mt-3">
                    <label><b>Transaction Type</b></label>
                    <select name="transaction_type" class="form-select">
                        <option value="debit" selected>Debit</option>
                        <option value="credit">Credit</option>
                    </select>
                </div>
            </div>

            <div id="cheque_fields" class="row mt-3" style="display:none;">
                <div class="col-md-3"><label><b>Cheque No.</b></label><input type="text" name="cheque_no" class="form-control"></div>
                <div class="col-md-3"><label><b>Cheque Date</b></label><input type="date" name="cheque_date" class="form-control"></div>
                <div class="form-group col-md-3">
                    <label><b>Select Sender's Bank:</b></label>
                    <select name="s_bank" id="s_bank" class="form-control bank-transfer-field">
                        <option value="">Select Bank</option>
                        <?php
                        $customers = $pdo->query("SELECT Distinct bank_name FROM tbl_bank_details where member_id='JV000001' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                        foreach($customers as $row): ?>
                            <option value="<?= $row['bank_name'] ?>"><?= $row['bank_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="bank_fields" class="row mt-3" style="display:none;">
                <div class="col-md-3"><label><b>Bank Name</b></label><input type="text" name="bank_name" id="bank_name_input" class="form-control"></div>
                <div class="col-md-3"><label><b>Account No.</b></label><input type="text" name="bank_account" id="bank_account_input" class="form-control"></div>
                <div class="col-md-3"><label><b>IFSC</b></label><input type="text" name="ifsc" id="ifsc_input" class="form-control"></div>
                <div class="col-md-3">
                    <label><b>Payment Type</b></label>
                    <select name="payment_type" class="form-select">
                        <option value="NEFT">NEFT</option><option value="RTGS">RTGS</option><option value="IMPS">IMPS</option><option value="UPI">UPI</option>
                    </select>
                </div>
                <div class="col-md-3 mt-3"><label><b>Transaction No.</b></label><input type="text" name="transaction_no" class="form-control"></div>
                <div class="form-group col-md-3 mt-3">
                    <label><b>Select Sender's Bank:</b></label>
                    <select name="sender_bank" class="form-control bank-transfer-field">
                        <option value="">Select Bank</option>
                        <?php foreach ($customers as $row): ?>
                            <option value="<?= htmlspecialchars($row['bank_name']) ?>"><?= htmlspecialchars($row['bank_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

           <div class="mt-3">
                <label><b>Remarks</b></label>
             <textarea name="remarks" class="form-control"><?= $default_remark ?></textarea>
            </div>

            <button name="save" class="btn btn-primary mt-4 w-100 fs-5 fw-bold shadow">SAVE DEBIT VOUCHER</button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
$(document).ready(function(){

    // 1. Initial Amount Words Trigger
    if($('#amount').val() !== '') {
        $('#amount_words').val(numberToWords($('#amount').val()));
    }

    // 2. Toggle Land Div
    function toggleLandDiv(){
        var paidTo = $('#paid_to_input').val().trim().toUpperCase();
        if(paidTo.startsWith('JV/LO') || paidTo.startsWith('JV/AG')){
            $('#land_id_div').removeClass('d-none');
        } else {
            $('#land_id_div').addClass('d-none');
            $('#land_id_input').val('');
        }
    }
    $('#paid_to_input').on('input change', toggleLandDiv);
    toggleLandDiv();

    // 3. Auto Fetch Bank Details
    function loadBankDetails(){
        let mode = $('#payment_mode').val();
        let memberId = $('#paid_to_input').val().trim();

        $('#bank_name_input, #bank_account_input, #ifsc_input').val('');

        if(mode === 'Bank Transfer' && memberId !== ''){
            $.ajax({
                url: '', type: 'POST', dataType: 'json',
                data: { action: 'fetch_bank', member_id: memberId },
                success: function(response){
                    if(response && response.bank_name){
                        $('#bank_name_input').val(response.bank_name);
                        $('#bank_account_input').val(response.account_no);
                        $('#ifsc_input').val(response.ifsc_code);
                    }
                }
            });
        }
    }
    $('#payment_mode, #paid_to_input').on('change', loadBankDetails);

    // 4. Toggle Payment Fields
    function togglePaymentFields(){
        let val = $('#payment_mode').val();
        if(val == "Cheque"){ $('#cheque_fields').show(); $('#bank_fields').hide(); }
        else if(val == "Bank Transfer"){ $('#bank_fields').show(); $('#cheque_fields').hide(); }
        else{ $('#cheque_fields').hide(); $('#bank_fields').hide(); }
    }
    $('#payment_mode').on('change', togglePaymentFields);
    togglePaymentFields();

    // 5. DV No Check
    $('#dv_no').on('input', function(){
        let dvNo = $(this).val().trim();
        if(dvNo === ''){ $('#dv_msg').html(''); return; }
        $.post('', { action: 'check_dv_no', dv_no: dvNo }, function(res){
            if(res === 'exists') $('#dv_msg').html('<span style="color:red;">❌ Not Available</span>');
            else $('#dv_msg').html('<span style="color:green;">✅ Available</span>');
        });
    });

    // Number to Words function
    function numberToWords(num) {
        if (num == 0) return "Zero Rupees Only";
        var a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen '];
        var b = ['', '', 'Twenty ', 'Thirty ', 'Forty ', 'Fifty ', 'Sixty ', 'Seventy ', 'Eighty ', 'Ninety '];
        function inWords(n) {
            if (n < 20) return a[n];
            if (n < 100) return b[Math.floor(n / 10)] + a[n % 10];
            if (n < 1000) return a[Math.floor(n / 100)] + "Hundred " + (n % 100 != 0 ? inWords(n % 100) : "");
            return "";
        }
        let str = "";
        if (num >= 10000000) { str += inWords(Math.floor(num / 10000000)) + "Crore "; num %= 10000000; }
        if (num >= 100000) { str += inWords(Math.floor(num / 100000)) + "Lakh "; num %= 100000; }
        if (num >= 1000) { str += inWords(Math.floor(num / 1000)) + "Thousand "; num %= 1000; }
        if (num > 0) { str += inWords(num); }
        return str + (str.trim() == "One" ? "Rupee Only" : "Rupees Only");
    }
});
</script>
</body>
</html>