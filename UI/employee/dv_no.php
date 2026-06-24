<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";   // Make sure $pdo connection is here

if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../employee.php');
    exit();
}


// Session se logged-in employee ID lo
$logged_emp = $_SESSION['sponsor_id']; // ya jo bhi aapka session key hai
$today = date('Y-m-d');

// is page ke liye permissions DB se nikalo
$perm_stmt = $pdo->prepare("
    SELECT act_edit, act_delete, act_cancel, act_print, act_request, act_allot,
           start_date, end_date
    FROM dynamic_sidebar 
    WHERE assign_id = ? 
    AND parent = 'Debit Voucher'   -- apna actual parent name daalo
    LIMIT 1
");
$perm_stmt->execute([$logged_emp]);
$perm = $perm_stmt->fetch(PDO::FETCH_ASSOC);

// Date range check: agar date range set hai aur aaj us range mein nahi hai
$in_date_range = true;
if ($perm && !empty($perm['start_date']) && !empty($perm['end_date'])) {
    $in_date_range = ($today >= $perm['start_date'] && $today <= $perm['end_date']);
}

// Final permissions
$can_edit    = $perm && $perm['act_edit']    && $in_date_range;
$can_delete  = $perm && $perm['act_delete']  && $in_date_range;
$can_cancel  = $perm && $perm['act_cancel']  && $in_date_range;
$can_print   = $perm && $perm['act_print']   && $in_date_range;
$can_request = $perm && $perm['act_request'] && $in_date_range;
$can_insert  = $perm && $in_date_range; // insert ki alag permission nahi, date range hi kaafi hai








/* ===================================
   BANKING 30/360 STRICT DAYS CALCULATION FUNCTION (FEB FIX)
=================================== */
function getDays360($start, $end)
{
    $ts1 = strtotime($start);
    $ts2 = strtotime($end);
    $y1 = (int)date('Y', $ts1);
    $m1 = (int)date('m', $ts1);
    $d1 = (int)date('d', $ts1);
    $y2 = (int)date('Y', $ts2);
    $m2 = (int)date('m', $ts2);
    $d2 = (int)date('d', $ts2);

    // Mahine ka aakhiri din check karna
    $lastDayOfM1 = (int)date('t', $ts1);
    $lastDayOfM2 = (int)date('t', $ts2);

    // Agar start ya end date Feb ka aakhiri din (28/29) ya 31 hai, to use 30 maan lo
    if ($d1 == 31 || ($m1 == 2 && $d1 == $lastDayOfM1)) $d1 = 30;
    if ($d2 == 31 || ($m2 == 2 && $d2 == $lastDayOfM2)) $d2 = 30;

    return (($y2 - $y1) * 360) + (($m2 - $m1) * 30) + ($d2 - $d1);
}

/* ===================================
   FETCH LOAN INTEREST CALCULATIONS (PREV & CURR SPLIT)
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_loan_engine') {
    $person_id = trim($_POST['paid_to']);
    $voucher_date = !empty($_POST['v_date']) ? $_POST['v_date'] : date('Y-m-d');

    try {
        $stmt = $pdo->prepare("SELECT * FROM tbl_interest WHERE person_id = ? AND interest_status = 'active' ORDER BY id ASC");
        $stmt->execute([$person_id]);
        $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $html = '';
        $total_payable_interest = 0;
        $total_prev_interest = 0;
        $total_curr_interest = 0;
        $total_principal_left = 0;

        foreach ($loans as $loan) {
            $start_date_val = !empty($loan['last_settled_date']) ? $loan['last_settled_date'] : $loan['interest_date'];

            $db_prev = (float)$loan['prev_month_due'];
            $db_curr = (float)$loan['curr_month_due'];
            $daily_interest = ($loan['principal_amount'] * ($loan['interest_rate'] / 100)) / 30;

            $start_ym = date('Y-m', strtotime($start_date_val));
            $end_ym = date('Y-m', strtotime($voucher_date));

            // 🔥 MONTH BOUNDARY LOGIC
            if ($start_ym !== $end_ym) {
                // Mahina badal gaya! Pichla hisaab Prev me dalo, naya Curr me.
                $first_of_end_month = $end_ym . '-01';
                $days_to_prev = getDays360($start_date_val, $first_of_end_month);
                $generated_prev = round($days_to_prev * $daily_interest, 2);

                $final_prev = $db_prev + $db_curr + $generated_prev;

                $curr_days = getDays360($first_of_end_month, $voucher_date) + 1;
                $final_curr = round($curr_days * $daily_interest, 2);
            } else {
                // Same mahina chal raha hai
                $curr_days = getDays360($start_date_val, $voucher_date) + 1;
                $final_prev = $db_prev;
                $final_curr = $db_curr + round($curr_days * $daily_interest, 2);
            }

            $total_prev_interest += $final_prev;
            $total_curr_interest += $final_curr;
            $total_payable_interest += ($final_prev + $final_curr);
            $total_principal_left += $loan['principal_amount'];

            $html .= "
                <tr class='separate-loan-row d-none'>
                    <td>{$loan['loan_id']}</td>
                    <td>₹{$loan['principal_amount']}</td>
                    <td>{$loan['interest_rate']}%</td>
                    <td class='text-warning fw-bold'>₹" . number_format($final_prev, 2) . "</td>
                    <td class='text-info fw-bold'>₹" . number_format($final_curr, 2) . "</td>
                </tr>
            ";
        }

        echo json_encode([
            'total_principal' => $total_principal_left,
            'total_prev_interest' => round($total_prev_interest, 2),
            'total_curr_interest' => round($total_curr_interest, 2),
            'total_interest' => round($total_payable_interest, 2),
            'separate_html' => $html
        ]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

/* ===================================
   FETCH COMPANY LOAN ENGINE (TBL_LOAN) - 30/360 LOGIC
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_company_loan_engine') {
    $person_id = trim($_POST['paid_to']);
    $ledger_code = trim($_POST['ledger_code']);
    $voucher_date = !empty($_POST['v_date']) ? $_POST['v_date'] : date('Y-m-d');

    try {
        // Check if this ledger & person combination exists in tbl_loan
        $stmt = $pdo->prepare("SELECT * FROM tbl_loan WHERE person_id = ? AND head_of_account = ? AND loan_status = 'active' ORDER BY id ASC");
        $stmt->execute([$person_id, $ledger_code]);
        $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($loans) > 0) {
            $total_principal_left = 0;
            $total_prev_interest = 0;
            $total_curr_interest = 0;
            $loan_id_string = '';

            foreach ($loans as $loan) {
                $loan_id_string = $loan['loan_id']; // For reference
                $start_date_val = !empty($loan['last_settled_date']) ? $loan['last_settled_date'] : $loan['interest_date'];

                $db_prev = (float)$loan['prev_month_due'];
                $db_curr = (float)$loan['curr_month_due'];

                // Daily Interest = (Principal * (Rate/100)) / 30
                $daily_interest = ($loan['principal_amount'] * ($loan['interest_rate'] / 100)) / 30;

                $start_ym = date('Y-m', strtotime($start_date_val));
                $end_ym = date('Y-m', strtotime($voucher_date));

                if ($start_ym !== $end_ym) {
                    $first_of_end_month = $end_ym . '-01';
                    $days_to_prev = getDays360($start_date_val, $first_of_end_month);
                    $generated_prev = round($days_to_prev * $daily_interest, 2);
                    $final_prev = $db_prev + $db_curr + $generated_prev;

                    $curr_days = getDays360($first_of_end_month, $voucher_date);
                    $final_curr = round($curr_days * $daily_interest, 2);
                } else {
                    $curr_days = getDays360($start_date_val, $voucher_date);
                    $final_prev = $db_prev;
                    $final_curr = $db_curr + round($curr_days * $daily_interest, 2);
                }

                $total_prev_interest += $final_prev;
                $total_curr_interest += $final_curr;
                $total_principal_left += $loan['principal_amount'];
            }

            echo json_encode([
                'status' => 'success',
                'loan_id' => $loan_id_string,
                'total_principal' => $total_principal_left,
                'total_prev_interest' => round($total_prev_interest, 2),
                'total_curr_interest' => round($total_curr_interest, 2),
                'total_interest' => round($total_prev_interest + $total_curr_interest, 2)
            ]);
        } else {
            echo json_encode(['status' => 'not_found']);
        }
        exit;
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}





/* ===============================
   CHECK DV NO AVAILABILITY
================================ */
if (isset($_POST['action']) && $_POST['action'] === 'check_dv_no') {

    $dv_no = trim($_POST['dv_no']);

    try {

        $stmt = $pdo->prepare("
            SELECT id 
            FROM debit_vouchers
            WHERE dv_no = ?
            LIMIT 1
        ");

        $stmt->execute([$dv_no]);

        if ($stmt->rowCount() > 0) {
            echo 'exists';
        } else {
            echo 'available';
        }

        exit;
    } catch (PDOException $e) {
        echo 'error';
        exit;
    }
}

/* ===============================
   CHECK LEDGER FOR PASSBOOK NO
================================ */
if (isset($_POST['action']) && $_POST['action'] === 'check_ledger_type') {
    $ledger_code = trim($_POST['ledger_code']);

    try {
        // 1. Code ke jariye tbl_ledger se name fetch karo
        $stmt = $pdo->prepare("SELECT ledger_name FROM tbl_ledger WHERE ledger_code = ? LIMIT 1");
        $stmt->execute([$ledger_code]);
        $ledger_name = $stmt->fetchColumn();

        if ($ledger_name) {
            $ledger_name = strtolower(trim($ledger_name)); // Sabko lowercase kar lo taaki match aasan ho

            // 2. Check karo ki name me ye keywords hain ya nahi
            if (
                strpos($ledger_name, 'site visit') !== false ||
                strpos($ledger_name, 'cash prize') !== false ||
                strpos($ledger_name, 'commission a/c') !== false ||
                strpos($ledger_name, 'cash back') !== false
            ) {
                echo 'show';
                exit;
            }
        }

        // Agar match nahi hua ya code galat hai to hide karo
        echo 'hide';
        exit;
    } catch (PDOException $e) {
        echo 'hide';
        exit;
    }
}

/* ===================================
   FETCH UNPAID SALARY
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_unpaid_salary') {

    $member_id = $_POST['paid_to'];

    try {

        $stmt = $pdo->prepare("
            SELECT paid_salary
            FROM calc_salary
            WHERE staff_id = ?
            AND salary_status = 'UNPAID'
            LIMIT 1
        ");

        $stmt->execute([$member_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'paid_salary' => $data ? $data['paid_salary'] : ''
        ]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

/* ===================================
   FETCH BANK DETAILS
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_bank') {

    $member_id = $_POST['member_id'];

    try {

        // ✅ Check karega member_id me JV/LO hai ya nahi
        if (strpos($member_id, 'JV/LO') !== false) {

            // 🔹 Landowner table se data uthayega
            $stmt = $pdo->prepare("
                SELECT bank_name, account_no, ifsc_code
                FROM tbl_landowner 
                WHERE member_id = ?
                LIMIT 1
            ");
        } else {

            // 🔹 Bank details table se data uthayega
            $stmt = $pdo->prepare("
                SELECT bank_name, account_no, ifsc_code
                FROM tbl_bank_details 
                WHERE member_id = ?
                LIMIT 1
            ");
        }

        $stmt->execute([$member_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'bank_name' => $data['bank_name'] ?? '',
            'account_no' => $data['account_no'] ?? '',
            'ifsc_code' => $data['ifsc_code'] ?? ''
        ]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

/* ===================================
   FETCH UNPAID ADVANCE (EDIT SAFE)
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_unpaid_advance') {
    // 🔥 FIX 1: Frontend se jo bhi aaye, use UPPERCASE me badal kar hi DB me dhundho!
    $member_id = ucfirst(strtolower(trim($_POST['paid_to'])));
    $current_dv_id = $_POST['dv_id'] ?? '';

    try {
        $stmt_tot = $pdo->prepare("SELECT SUM(amount) FROM debit_vouchers WHERE paid_to = ? and dv_adv = ?");
        $stmt_tot->execute([$member_id, '1']);
        $total_adv = (float)$stmt_tot->fetchColumn();

        $stmt_rec = $pdo->prepare("SELECT SUM(deducted_adv) FROM debit_vouchers WHERE paid_to = ?");
        $stmt_rec->execute([$member_id]);
        $total_recovered = (float)$stmt_rec->fetchColumn();

        if (!empty($current_dv_id)) {
            $stmt_curr = $pdo->prepare("SELECT deducted_adv FROM debit_vouchers WHERE id = ?");
            $stmt_curr->execute([$current_dv_id]);
            $current_deducted = (float)$stmt_curr->fetchColumn();
            $total_recovered -= $current_deducted;
        }

        $left_adv = $total_adv - $total_recovered;

        echo json_encode([
            'total_advance' => number_format($total_adv, 2, '.', ''),
            'paid_advance'  => number_format($total_recovered, 2, '.', ''),
            'left_advance'  => number_format(max(0, $left_adv), 2, '.', ''),
            'member_id'  => $member_id,
            'total_advance' => $total_adv
        ]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}


/* ===================================
   SERVER-SIDE DATATABLE LOAD (10 BY 10)
=================================== */
if (isset($_POST['action']) && $_POST['action'] === 'fetch_dv_list') {
    $draw = intval($_POST['draw']);
    $start = intval($_POST['start']);
    $length = intval($_POST['length']);
    $searchValue = trim($_POST['search']['value'] ?? '');

    $searchQuery = " ";
    $searchParams = [];
    if ($searchValue != '') {
        $searchQuery = " AND (dv.dv_no LIKE ? OR tl.ledger_name LIKE ? OR dv.voucher_date LIKE ? OR dv.paid_to LIKE ? OR dv.amount LIKE ? OR dv.payment_mode LIKE ?) ";
        $searchParams = array_fill(0, 6, "%$searchValue%");
    }

    // Total records without filtering
    $stmtTotal = $pdo->query("SELECT COUNT(id) FROM debit_vouchers");
    $totalRecords = $stmtTotal->fetchColumn();

    // Total records with filtering
    $sqlFiltered = "SELECT COUNT(dv.id) FROM debit_vouchers dv LEFT JOIN tbl_ledger tl ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci WHERE 1=1 " . $searchQuery;
    $stmtFiltered = $pdo->prepare($sqlFiltered);
    $stmtFiltered->execute($searchParams);
    $totalRecordwithFilter = $stmtFiltered->fetchColumn();

    // Fetch records
    $sql = "SELECT 
        dv.*,
        tl.ledger_name AS head_of_account_name,
        CASE
            WHEN dv.paid_to LIKE 'JV/LO%' THEN (SELECT land_owner_name FROM tbl_landowner WHERE land_owner_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci LIMIT 1)
            WHEN dv.paid_to LIKE 'JV/AG%' THEN (SELECT full_name FROM agent_regist WHERE agent_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci LIMIT 1)
            WHEN dv.paid_to LIKE 'ABM/%' THEN (SELECT m_name FROM tbl_regist WHERE mem_sid COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci LIMIT 1)
            WHEN dv.paid_to LIKE 'ABA/%' THEN (SELECT full_name FROM adm_regist WHERE member_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci LIMIT 1)
            WHEN dv.paid_to LIKE 'JV/VD/%' THEN (SELECT full_name FROM vendor_regist WHERE vendor_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci LIMIT 1)
            WHEN dv.paid_to LIKE 'CUST%' THEN (SELECT customer_name FROM customer_details WHERE customer_id COLLATE utf8mb4_general_ci = dv.paid_to COLLATE utf8mb4_general_ci LIMIT 1)
            ELSE dv.paid_to
        END AS receiver_name
    FROM debit_vouchers dv
    LEFT JOIN tbl_ledger tl ON dv.head_of_account COLLATE utf8mb4_general_ci = tl.ledger_code COLLATE utf8mb4_general_ci 
    WHERE 1=1 " . $searchQuery . " 
    ORDER BY CAST(dv.dv_no AS UNSIGNED) DESC";

    if ($length != -1) {
        $sql .= " LIMIT ?, ?";
    }

    $stmt = $pdo->prepare($sql);

    $paramIndex = 1;
    foreach ($searchParams as $param) {
        $stmt->bindValue($paramIndex++, $param, PDO::PARAM_STR);
    }
    if ($length != -1) {
        $stmt->bindValue($paramIndex++, $start, PDO::PARAM_INT);
        $stmt->bindValue($paramIndex, $length, PDO::PARAM_INT);
    }

    $stmt->execute();
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    $i = $start + 1;
    foreach ($records as $row) {
        $dv_status = $row['dv_status'] ?? 'active';
       // PHP variables $can_edit, $can_delete etc. ko JSON mein bhi bhejo
$perms_json = json_encode([
    'edit'    => $can_edit,
    'delete'  => $can_delete,
    'cancel'  => $can_cancel,
    'print'   => $can_print,
    'request' => $can_request,
]);

$btnAction = '<button type="button" class="btn btn-info btn-sm text-white" 
    onclick="openActionModal(' . $row['id'] . ', \'' . $dv_status . '\', ' . $perms_json . ')">Action</button>';
        if ($dv_status === 'cancel') {
            $btnAction .= '<br><span class="badge bg-danger mt-1">Cancelled</span>';
        }

        $btnToggle = '<div class="form-check form-switch"><input class="form-check-input available-toggle" type="checkbox" data-row-id="' . $row['id'] . '" checked style="cursor: pointer;"></div>';

        $data[] = [
            "sr_no" => $i++,
            "action" => $btnAction,
            "available" => $btnToggle,
            "dv_no" => $row['dv_no'],
            "head_of_account_name" => $row['head_of_account_name'],
            "voucher_date" => date('d-m-Y', strtotime($row['voucher_date'])),
            "receiver_name" => $row['receiver_name'],
            "amount" => $row['amount'],
            "deducted_adv" => $row['deducted_adv'],
            "payment_mode" => $row['payment_mode']
        ];
    }

    echo json_encode([
        "draw" => $draw,
        "iTotalRecords" => $totalRecords,
        "iTotalDisplayRecords" => $totalRecordwithFilter,
        "aaData" => $data
    ]);
    exit;
}


$id = "";
$editData = [];
# ---------------- SAVE / UPDATE ----------------
if (isset($_POST['save'])) {
if (!$can_insert) {
        echo "<script>alert('Aapke paas is date range mein entry karne ka permission nahi hai!'); history.back();</script>";
        exit;
    }



    $id = $_POST['id'] ?? '';
    $project = "Janki Villa";

    // 🟢 Input Variables
    $dv_no = $_POST['dv_no'] ?? '';
    $voucher_date = !empty($_POST['voucher_date']) ? $_POST['voucher_date'] : null;
    $head_of_account = $_POST['head_of_account'] ?? '';
    $paid_to = strtoupper(trim($_POST['paid_to'] ?? ''));

    // 🔥 ADVANCE ADJUSTMENT LOGIC
    $amount = (float)($_POST['amount'] ?? 0); // User dwara dala gaya Pura Commission (e.g. 9000)
    $pay_advance = (float)($_POST['pay_advance'] ?? 0); // Jo advance cut karna hai (e.g. 5000)
    $dv_adv_val = isset($_POST['dv_adv']) ? 1 : 0;

    if (($head_of_account === 'JV/014/26' || $head_of_account === 'JV/COM/07') && $dv_adv_val == 0) {
        $actual_dv_amount = $amount - $pay_advance; // Bank se jo jayega (e.g. 4000)
        $deducted_adv = $pay_advance; // Jo advance me kata (e.g. 5000)
        $commission_to_calculate = $amount; // Commission table me pura 9000 jayega
    } else {
        $actual_dv_amount = $amount;
        $deducted_adv = 0;
        $commission_to_calculate = $amount;
    }

    $amount_words = $_POST['amount_words'] ?? '';
    $payment_mode = strtolower(trim($_POST['payment_mode'] ?? ''));
    $cheque_no = $_POST['cheque_no'] ?? "-";
    $cheque_date = !empty($_POST['cheque_date']) ? $_POST['cheque_date'] : null;
    $bank_name = $_POST['bank_name'] ?? "-";
    $bank_account = $_POST['bank_account'] ?? "-";
    $ifsc = $_POST['ifsc'] ?? "-";
    $transaction_type = $_POST['transaction_type'] ?? "debit";
    $transaction_no = $_POST['transaction_no'] ?? "-";
    $sender_bank = $_POST['sender_bank'] ?? "-";
    $remarks = $_POST['remarks'] ?? "-";
    $land_id = $_POST['land_id'] ?? "-";
    $payment_type = $_POST['payment_type'] ?? "-";
    $cashier_signature = $_POST['cashier_signature'] ?? "-";
    $passbook_no = trim($_POST['passbook_no'] ?? '');

    // 🔥 NEW LOAN ID VARIABLE
    $loan_id = trim($_POST['loan_id'] ?? '');

    // Naye Split Variables (Prev aur Curr ko jodd kar total interest nikalenge)
    $calc_paid_prev = (float)($_POST['calc_paid_prev'] ?? 0);
    $calc_paid_curr = (float)($_POST['calc_paid_curr'] ?? 0);
    $calc_paid_principal = (float)($_POST['calc_paid_principal'] ?? 0);

    $calc_paid_interest = $calc_paid_prev + $calc_paid_curr;

    // DV amount ko override NAHI karenge, taaki Cash Book me Principal + Interest dono ka total amount dikhe
    $loanLedgers = ["JV/097/26", "JV/102/26", "JV/066/26", "JV/067/26", "JV/083/26", "JV/112/26", "JV/093/26"];




    try {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        // ==========================================
        // 🔥 1. PRE-FETCH PASSBOOK FROM JSON
        // ==========================================
        if (empty($passbook_no) && ($head_of_account === 'JV/014/26' || $head_of_account === 'JV/COM/07')) {
            $search_pattern = '%' . str_replace('/', '%', $paid_to) . '%';
            $stmt_pb_fetch = $pdo->prepare("SELECT json_data FROM tbl_comission_amount WHERE json_data LIKE ?");
            $stmt_pb_fetch->execute([$search_pattern]);
            $pb_rows = $stmt_pb_fetch->fetchAll(PDO::FETCH_ASSOC);

            $found_pbs = [];
            foreach ($pb_rows as $row) {
                $arr = json_decode($row['json_data'], true);
                $items = [];
                if (is_array($arr)) {
                    if (isset($arr['member_id'])) $items[] = $arr;
                    else $items = $arr;
                }
                foreach ($items as $item) {
                    if (strtoupper(trim($item['member_id'] ?? '')) === $paid_to) {
                        $pb = trim($item['pb_no'] ?? $item['passbook_no'] ?? '');
                        if (!empty($pb) && !in_array($pb, $found_pbs)) {
                            $found_pbs[] = $pb;
                        }
                    }
                }
            }
            if (!empty($found_pbs)) {
                $passbook_no = implode(', ', $found_pbs);
                if (strlen($passbook_no) > 95) {
                    $passbook_no = substr($passbook_no, 0, 95) . '...';
                }
            }
        }

        // ==========================================
        // 2. INSERT OR UPDATE DEBIT VOUCHER
        // ==========================================
        if ($id == "") {
            $sql = "INSERT INTO debit_vouchers 
            (dv_no,voucher_date,head_of_account,paid_to,project_name,amount,amount_words,
            payment_mode,cheque_no,cheque_date,bank_name,bank_account,ifsc,
            transaction_type,transaction_no,sender_bank,remarks,land_id,payment_type,cashier_signature, passbook_no, dv_adv, deducted_adv,dv_status,authorized_signature,loan_id,paid_interest)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $data = [
                $dv_no,
                $voucher_date,
                $head_of_account,
                $paid_to,
                $project,
                $actual_dv_amount,
                $amount_words,
                $payment_mode,
                $cheque_no,
                $cheque_date,
                $bank_name,
                $bank_account,
                $ifsc,
                $transaction_type,
                $transaction_no,
                $sender_bank,
                $remarks,
                $land_id,
                $payment_type,
                $cashier_signature,
                $passbook_no,
                $dv_adv_val,
                $deducted_adv,
                'active',
                $_POST['authorized_signature'],
                $loan_id,
                $calc_paid_interest
            ];
            $pdo->prepare($sql)->execute($data);
        } else {
            $sql = "UPDATE debit_vouchers SET
            dv_no=?, voucher_date=?, head_of_account=?, paid_to=?, amount=?, amount_words=?, payment_mode=?,
            cheque_no=?, cheque_date=?, bank_name=?, bank_account=?, ifsc=?, transaction_type=?, transaction_no=?, sender_bank=?, remarks=?,land_id=?, payment_type=?, cashier_signature=?, passbook_no=?, dv_adv=?, deducted_adv=?, dv_status=?,authorized_signature=?, loan_id=?,paid_interest=?
            WHERE id=?";
            $data = [
                $dv_no,
                $voucher_date,
                $head_of_account,
                $paid_to,
                $actual_dv_amount,
                $amount_words,
                $payment_mode,
                $cheque_no,
                $cheque_date,
                $bank_name,
                $bank_account,
                $ifsc,
                $transaction_type,
                $transaction_no,
                $sender_bank,
                $remarks,
                $land_id,
                $payment_type,
                $cashier_signature,
                $passbook_no,
                $dv_adv_val,
                $deducted_adv,
                'active',
                $_POST['authorized_signature'],
                $loan_id,
                $calc_paid_interest,
                $id
            ];
            $pdo->prepare($sql)->execute($data);
        }

        // ==========================================
        // 🔥 3. AUTO-RECALCULATE ALL ADVANCES FOR THIS MEMBER (Self-Healing Queue)
        // ==========================================
        $stmt_tot_rec = $pdo->prepare("SELECT SUM(deducted_adv) FROM debit_vouchers WHERE paid_to = ?");
        $stmt_tot_rec->execute([$paid_to]);
        $total_recovery = (float)$stmt_tot_rec->fetchColumn(); // Is member ka aaj tak ka total advance cut

        $stmt_adv_rows = $pdo->prepare("SELECT id, amount FROM debit_vouchers WHERE paid_to = ? AND dv_adv = 1 ORDER BY id ASC");
        $stmt_adv_rows->execute([$paid_to]);
        $adv_rows = $stmt_adv_rows->fetchAll(PDO::FETCH_ASSOC);

        foreach ($adv_rows as $arow) {
            $adv_id = $arow['id'];
            $adv_amt = (float)$arow['amount'];
            if ($total_recovery >= $adv_amt) {
                $status = 'paid';
                $paid_adv_val = $adv_amt;
                $total_recovery -= $adv_amt;
            } else {
                $status = 'unpaid';
                $paid_adv_val = $total_recovery;
                $total_recovery = 0;
            }
            $pdo->prepare("UPDATE debit_vouchers SET paid_adv = ?, adv_status = ? WHERE id = ?")->execute([$paid_adv_val, $status, $adv_id]);
        }

        // ==========================================
        // 🔥 4. FULL REAL COMMISSION CALCULATION ENGINE
        // ==========================================
        if (($head_of_account === 'JV/014/26' || $head_of_account === 'JV/COM/07') && $commission_to_calculate > 0 && $dv_adv_val == 0) {

            $search_pattern = '%' . str_replace('/', '%', $paid_to) . '%';
            $stmt_json = $pdo->prepare("SELECT json_data FROM tbl_comission_amount WHERE json_data LIKE ?");
            $stmt_json->execute([$search_pattern]);
            $json_rows = $stmt_json->fetchAll(PDO::FETCH_ASSOC);

            $total_real_comm = 0;
            $member_pb_configs = [];

            foreach ($json_rows as $row) {
                $json = json_decode($row['json_data'], true);
                $items = [];
                if (is_array($json)) {
                    if (isset($json['member_id'])) $items[] = $json;
                    else $items = $json;
                }

                foreach ($items as $j) {
                    if (strtoupper(trim($j['member_id'] ?? '')) === $paid_to) {
                        $pb = trim($j['pb_no'] ?? $j['passbook_no'] ?? '');
                        if (!empty($pb)) {
                            if (!isset($member_pb_configs[$pb])) $member_pb_configs[$pb] = 0;
                            $member_pb_configs[$pb] += (float)($j['commission'] ?? $j['amount'] ?? 0);
                        }
                    }
                }
            }

            foreach ($member_pb_configs as $pb => $percent) {
                $deposit = 0;
                $stmt_rv = $pdo->prepare("
                    SELECT (SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(actual_paid AS DECIMAL(12,2)) ELSE 0 END) 
                            + SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(cashback_amount AS DECIMAL(12,2)) ELSE 0 END) 
                            - SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(total_penalty AS DECIMAL(12,2)) ELSE 0 END)) as deposit
                    FROM receipt_vouchers 
                    WHERE TRIM(passbook_no) = ?
                ");
                $stmt_rv->execute([$pb]);
                $deposit = (float)($stmt_rv->fetchColumn());

                $stmt_txn = $pdo->prepare("SELECT MAX(transaction_id) FROM receipt_vouchers WHERE TRIM(passbook_no) = ?");
                $stmt_txn->execute([$pb]);
                $txn_id = $stmt_txn->fetchColumn();

                if ($txn_id) {
                    $stmt_s_stat = $pdo->prepare("SELECT status FROM tbl_sales WHERE transaction_id = ?");
                    $stmt_s_stat->execute([$txn_id]);
                    $sales_status = strtolower(trim($stmt_s_stat->fetchColumn() ?? ''));

                    if ($sales_status === 'cancel' || $sales_status === 'cancelled') {
                        $stmt_refund = $pdo->prepare("SELECT left_amount FROM tbl_refund WHERE transaction_id = ? OR pb_no = ? ORDER BY id DESC LIMIT 1");
                        $stmt_refund->execute([$txn_id, $pb]);
                        $refund_data = $stmt_refund->fetch(PDO::FETCH_ASSOC);
                        if ($refund_data) {
                            $deposit = (float)($refund_data['left_amount']);
                        }
                    }
                }

                $deposit_amt = $deposit - 15000;
                if ($deposit_amt > 0) {
                    $total_real_comm += ($deposit_amt * $percent) / 100;
                }
            }

            $stmt_prev_paid = $pdo->prepare("SELECT SUM(paid_with_tds) FROM tbl_paid_comission WHERE member_id = ? AND comm_dv_no != ?");
            $stmt_prev_paid->execute([$paid_to, $dv_no]);
            $prev_gross_paid = (float)$stmt_prev_paid->fetchColumn();

            $stmt_prev_adv = $pdo->prepare("SELECT (SUM(amount) - SUM(paid_adv)) FROM debit_vouchers WHERE paid_to = ? AND dv_adv = 1 AND (head_of_account = 'JV/014/26' OR head_of_account = 'JV/COM/07') AND dv_no != ?");
            $stmt_prev_adv->execute([$paid_to, $dv_no]);
            $prev_advance_left = (float)$stmt_prev_adv->fetchColumn();

            $net_comission = max(0, $total_real_comm - $prev_gross_paid - $prev_advance_left);

            // 🔥 FIX: Paid Commission me Pura Amount Jayega (TDS pure par katega)
            $paid_cash = $commission_to_calculate;
            $paid_with_tds = round(($paid_cash * 100) / 95, 2);
            $tds_on_paid = round($paid_with_tds - $paid_cash, 2);

            $tds_on_net = round($net_comission * 0.05, 2);
            $payable_comission = round($net_comission - $tds_on_net, 2);

            $left_comission = round($net_comission - $paid_with_tds, 2);
            if ($left_comission < 0.01) $left_comission = 0;

            $tds_on_left = round($left_comission * 0.05, 2);
            $payable_left_comission = round($left_comission - $tds_on_left, 2);

            $is_cash = ($payment_mode === 'cash');
            $actual_paid_tds = $is_cash ? $tds_on_paid : 0.00;
            $actual_left_tds = $is_cash ? 0.00 : $tds_on_paid;
            $tds_status = $is_cash ? 'Paid' : 'Unpaid';

            $stmt_check_comm = $pdo->prepare("SELECT id FROM tbl_paid_comission WHERE comm_dv_no = ? LIMIT 1");
            $stmt_check_comm->execute([$dv_no]);
            $comm_exists = $stmt_check_comm->fetchColumn();

            if ($comm_exists) {
                $pdo->prepare("UPDATE tbl_paid_comission SET 
                    member_id=?, voucher_date=?, passbook_no=?, real_comission=?, net_comission=?, tds_on_net=?, payable_comission=?, 
                    paid_comission=?, paid_with_tds=?, tds_on_paid=?, left_comission=?, tds_on_left=?, payable_left_comission=?, 
                    paid_tds=?, left_tds=?, tds_status=? WHERE id=?")
                    ->execute([
                        $paid_to,
                        $voucher_date,
                        $passbook_no,
                        $total_real_comm,
                        $net_comission,
                        $tds_on_net,
                        $payable_comission,
                        $paid_cash,
                        $paid_with_tds,
                        $tds_on_paid,
                        $left_comission,
                        $tds_on_left,
                        $payable_left_comission,
                        $actual_paid_tds,
                        $actual_left_tds,
                        $tds_status,
                        $comm_exists
                    ]);
            } else {
                $pdo->prepare("INSERT INTO tbl_paid_comission 
                    (comm_dv_no, member_id, voucher_date, passbook_no, real_comission, net_comission, tds_on_net, payable_comission, 
                    paid_comission, paid_with_tds, tds_on_paid, left_comission, tds_on_left, payable_left_comission, paid_tds, left_tds, tds_status) 
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([
                        $dv_no,
                        $paid_to,
                        $voucher_date,
                        $passbook_no,
                        $total_real_comm,
                        $net_comission,
                        $tds_on_net,
                        $payable_comission,
                        $paid_cash,
                        $paid_with_tds,
                        $tds_on_paid,
                        $left_comission,
                        $tds_on_left,
                        $payable_left_comission,
                        $actual_paid_tds,
                        $actual_left_tds,
                        $tds_status
                    ]);
            }
        }

        // ==========================================
        // 🔥 5. TDS PAYMENT FIFO SYNC
        // ==========================================
        elseif (($head_of_account === 'JV/090/26' || $head_of_account === 'JV/TDS/08') && $amount > 0) {
            $stmt_tds_chk = $pdo->prepare("SELECT COUNT(*) FROM tbl_paid_comission WHERE tds_dv_no = ?");
            $stmt_tds_chk->execute([$dv_no]);
            if ($stmt_tds_chk->fetchColumn() == 0) {
                $paying_amt = $amount;
                $stmt_unpaid = $pdo->prepare("SELECT id, paid_tds, left_tds FROM tbl_paid_comission WHERE member_id = ? AND tds_status = 'Unpaid' AND left_tds > 0 ORDER BY id ASC");
                $stmt_unpaid->execute([$paid_to]);
                $unpaid_rows = $stmt_unpaid->fetchAll(PDO::FETCH_ASSOC);

                foreach ($unpaid_rows as $row) {
                    if ($paying_amt <= 0.01) break;

                    $row_id = $row['id'];
                    $current_left = (float)$row['left_tds'];
                    $current_paid = (float)$row['paid_tds'];

                    if ($paying_amt >= $current_left) {
                        $paying_amt -= $current_left;
                        $new_paid = $current_paid + $current_left;
                        $new_left = 0;
                        $new_status = 'Paid';
                    } else {
                        $new_paid = $current_paid + $paying_amt;
                        $new_left = $current_left - $paying_amt;
                        $new_status = 'Unpaid';
                        $paying_amt = 0;
                    }

                    $pdo->prepare("UPDATE tbl_paid_comission SET paid_tds = ?, left_tds = ?, tds_status = ?, tds_dv_no = ? WHERE id = ?")
                        ->execute([$new_paid, $new_left, $new_status, $dv_no, $row_id]);
                }
            }
        }

        // ==========================================
        // 🔥 6. CLEANUP LOGIC
        // ==========================================
        if (($head_of_account !== 'JV/014/26' && $head_of_account !== 'JV/COM/07') || $dv_adv_val == 1) {
            $pdo->prepare("DELETE FROM tbl_paid_comission WHERE comm_dv_no = ?")->execute([$dv_no]);
        }



        // ==========================================
        // 🔥 FIFO LOAN INTEREST & PRINCIPAL SETTLEMENT ENGINE (PREV/CURR SPLIT)
        // ==========================================
        if (in_array($head_of_account, $loanLedgers)) {
            $paying_principal = (float)($_POST['calc_paid_principal'] ?? 0);
            $paying_prev = (float)($_POST['calc_paid_prev'] ?? 0);
            $paying_curr = (float)($_POST['calc_paid_curr'] ?? 0);

            if ($id != "") {
                $pdo->prepare("DELETE FROM tbl_loan_payments WHERE dv_no = ?")->execute([$dv_no]);
            }

            $stmt_loans = $pdo->prepare("SELECT * FROM tbl_interest WHERE person_id = ? AND interest_status = 'active' ORDER BY id ASC");
            $stmt_loans->execute([$paid_to]);
            $active_loans = $stmt_loans->fetchAll(PDO::FETCH_ASSOC);
            $v_date_obj = new DateTime($voucher_date);

            foreach ($active_loans as $al) {
                if ($paying_principal <= 0.01 && $paying_prev <= 0.01 && $paying_curr <= 0.01 && empty($_POST['id'])) break;

                $loan_id_pk = $al['id'];
                $actual_loan_id_string = $al['loan_id'];
                $current_principal = (float)$al['principal_amount'];

                $db_prev = (float)$al['prev_month_due'];
                $db_curr = (float)$al['curr_month_due'];
                $start_date_val = !empty($al['last_settled_date']) ? $al['last_settled_date'] : $al['interest_date'];

                $daily_int = ($current_principal * ($al['interest_rate'] / 100)) / 30;
                $start_ym = date('Y-m', strtotime($start_date_val));
                $end_ym = date('Y-m', strtotime($voucher_date));

                // Same boundary logic for saving
                if ($start_ym !== $end_ym) {
                    $first_of_end_month = $end_ym . '-01';
                    $days_to_prev = getDays360($start_date_val, $first_of_end_month);
                    $total_prev_due = $db_prev + $db_curr + round($days_to_prev * $daily_int, 2);

                    $curr_days = getDays360($first_of_end_month, $voucher_date);
                    $total_curr_due = round($curr_days * $daily_int, 2);
                } else {
                    $curr_days = getDays360($start_date_val, $voucher_date);
                    $total_prev_due = $db_prev;
                    $total_curr_due = $db_curr + round($curr_days * $daily_int, 2);
                }

                $deducted_int = 0;
                $deducted_prin = 0;

                // 1. Deduct Prev
                if ($paying_prev > 0) {
                    if ($paying_prev >= $total_prev_due) {
                        $deducted_int += $total_prev_due;
                        $paying_prev -= $total_prev_due;
                        $total_prev_due = 0;
                    } else {
                        $deducted_int += $paying_prev;
                        $total_prev_due -= $paying_prev;
                        $paying_prev = 0;
                    }
                }

                // 2. Deduct Curr
                if ($paying_curr > 0) {
                    if ($paying_curr >= $total_curr_due) {
                        $deducted_int += $total_curr_due;
                        $paying_curr -= $total_curr_due;
                        $total_curr_due = 0;
                    } else {
                        $deducted_int += $paying_curr;
                        $total_curr_due -= $paying_curr;
                        $paying_curr = 0;
                    }
                }

                // 3. Deduct Principal
                if ($paying_principal > 0) {
                    if ($paying_principal >= $current_principal) {
                        $deducted_prin = $current_principal;
                        $paying_principal -= $current_principal;
                        $current_principal = 0;
                    } else {
                        $deducted_prin = $paying_principal;
                        $current_principal -= $paying_principal;
                        $paying_principal = 0;
                    }
                }

                if ($deducted_int > 0 || $deducted_prin > 0) {
                    $pdo->prepare("INSERT INTO tbl_loan_payments (dv_no, loan_id, principal_paid, interest_paid, payment_date) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$dv_no, $actual_loan_id_string, $deducted_prin, $deducted_int, $voucher_date]);
                }

                $new_status = ($current_principal <= 0 && $total_prev_due <= 0 && $total_curr_due <= 0) ? 'paid' : 'active';
                $new_settled_date = (strtotime($voucher_date) >= strtotime($start_date_val)) ? date('Y-m-d', strtotime($voucher_date . ' +1 day')) : $start_date_val;

                $pdo->prepare("UPDATE tbl_interest SET 
                    principal_amount = ?, 
                    prev_month_due = ?, 
                    curr_month_due = ?,
                    last_settled_date = ?,
                    interest_status = ? 
                    WHERE id = ?")->execute([
                    $current_principal,
                    $total_prev_due,
                    $total_curr_due,
                    $new_settled_date,
                    $new_status,
                    $loan_id_pk
                ]);
            }
        }


        // ==========================================
        // 🔥 COMPANY LOAN (TBL_LOAN) SETTLEMENT ENGINE (FIFO FIXED)
        // ==========================================
        $cl_pay_prin = (float)($_POST['cl_pay_principal'] ?? 0);
        $cl_pay_int = (float)($_POST['cl_pay_interest'] ?? 0);
        $cl_disc_amt = (float)($_POST['cl_discount_amt'] ?? 0);

        if ($cl_pay_prin > 0 || $cl_pay_int > 0 || $cl_disc_amt > 0) {

            // Delete old tracking if editing
            if ($id != "") {
                $pdo->prepare("DELETE FROM tbl_loan_payments WHERE dv_no = ?")->execute([$dv_no]);
            }

            // Total Interest Cleared is actual paid interest + discount
            $total_int_cleared = $cl_pay_int + $cl_disc_amt;
            $total_prin_to_clear = $cl_pay_prin;

            // 🔥 FIX: Fetch ALL active company loans for this person in FIFO order (oldest first)
            $stmt_cl = $pdo->prepare("SELECT * FROM tbl_loan WHERE person_id = ? AND head_of_account = ? AND loan_status = 'active' ORDER BY id ASC");
            $stmt_cl->execute([$paid_to, $head_of_account]);
            $active_c_loans = $stmt_cl->fetchAll(PDO::FETCH_ASSOC);

            foreach ($active_c_loans as $cl_row) {
                // Agar pay karne ke liye paise khatam ho gaye, toh loop yahi rok do
                if ($total_prin_to_clear <= 0.01 && $total_int_cleared <= 0.01) break;

                $this_loan_id = $cl_row['loan_id'];
                $db_prin = (float)$cl_row['principal_amount'];
                $db_prev = (float)$cl_row['prev_month_due'];
                $db_curr = (float)$cl_row['curr_month_due'];
                $start_date_val = !empty($cl_row['last_settled_date']) ? $cl_row['last_settled_date'] : $cl_row['interest_date'];

                // 30/360 Interest Calc for this specific loan
                $daily_int = ($db_prin * ($cl_row['interest_rate'] / 100)) / 30;
                $start_ym = date('Y-m', strtotime($start_date_val));
                $end_ym = date('Y-m', strtotime($voucher_date));

                if ($start_ym !== $end_ym) {
                    $first_of_end_month = $end_ym . '-01';
                    $days_to_prev = getDays360($start_date_val, $first_of_end_month);
                    $total_prev_due = $db_prev + $db_curr + round($days_to_prev * $daily_int, 2);
                    $curr_days = getDays360($first_of_end_month, $voucher_date) + 1;
                    $total_curr_due = round($curr_days * $daily_int, 2);
                } else {
                    $curr_days = getDays360($start_date_val, $voucher_date) + 1;
                    $total_prev_due = $db_prev;
                    $total_curr_due = $db_curr + round($curr_days * $daily_int, 2);
                }

                $deducted_int_this_loan = 0;
                $deducted_prin_this_loan = 0;

                // 1. Adjust Interest (FIFO - Pehle is loan ka clear karega, bacha toh aage bhejega)
                if ($total_int_cleared > 0) {
                    if ($total_int_cleared >= $total_prev_due) {
                        $deducted_int_this_loan += $total_prev_due;
                        $total_int_cleared -= $total_prev_due;
                        $total_prev_due = 0;
                    } else {
                        $deducted_int_this_loan += $total_int_cleared;
                        $total_prev_due -= $total_int_cleared;
                        $total_int_cleared = 0;
                    }
                    if ($total_int_cleared > 0) {
                        if ($total_int_cleared >= $total_curr_due) {
                            $deducted_int_this_loan += $total_curr_due;
                            $total_int_cleared -= $total_curr_due;
                            $total_curr_due = 0;
                        } else {
                            $deducted_int_this_loan += $total_int_cleared;
                            $total_curr_due -= $total_int_cleared;
                            $total_int_cleared = 0;
                        }
                    }
                }

                // 2. Adjust Principal (FIFO - Pehle is loan ka Principal zero karega)
                if ($total_prin_to_clear > 0) {
                    if ($total_prin_to_clear >= $db_prin) {
                        $deducted_prin_this_loan += $db_prin;
                        $total_prin_to_clear -= $db_prin;
                        $db_prin = 0;
                    } else {
                        $deducted_prin_this_loan += $total_prin_to_clear;
                        $db_prin -= $total_prin_to_clear;
                        $total_prin_to_clear = 0;
                    }
                }

                // 3. Agar is specific loan se kuch bhi kata hai, toh DV History me uski entry banegi
                if ($deducted_int_this_loan > 0 || $deducted_prin_this_loan > 0) {

                    // Discount proportionally kis loan me jayega uska math
                    $this_disc = 0;
                    $this_int_paid = $deducted_int_this_loan;

                    if ($cl_disc_amt > 0 && ($cl_pay_int + $cl_disc_amt) > 0) {
                        $ratio = $deducted_int_this_loan / ($cl_pay_int + $cl_disc_amt);
                        $this_disc = round($cl_disc_amt * $ratio, 2);
                        $this_int_paid = $deducted_int_this_loan - $this_disc;
                    }

                    // Save to Tracking Table
                    $pdo->prepare("INSERT INTO tbl_loan_payments (dv_no, loan_id, principal_paid, interest_paid, discount_amount, payment_date) VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute([$dv_no, $this_loan_id, $deducted_prin_this_loan, $this_int_paid, $this_disc, $voucher_date]);
                }

                // 4. Update This Individual Loan
              $new_status = ($current_principal <= 0.00) ? 'paid' : 'active';
                $new_settled_date = (strtotime($voucher_date) >= strtotime($start_date_val)) ? date('Y-m-d', strtotime($voucher_date . ' +1 day')) : $start_date_val;

                $pdo->prepare("UPDATE tbl_loan SET principal_amount = ?, prev_month_due = ?, curr_month_due = ?, last_settled_date = ?, loan_status = ? WHERE loan_id = ?")
                    ->execute([$db_prin, $total_prev_due, $total_curr_due, $new_settled_date, $new_status, $this_loan_id]);
            }

            // Aakhiri me Voucher Table Update karo
            $pdo->prepare("UPDATE debit_vouchers SET discount_amt = ?, discount_perc = ?, paid_interest = ? WHERE dv_no = ?")
                ->execute([$cl_disc_amt, $_POST['cl_discount_perc'] ?? 0, $cl_pay_int, $dv_no]);
        }

        $pdo->commit();
        header('Location: dv_no.php');
        exit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); history.back();</script>";
        exit;
    }
}

# ---------------- DELETE ----------------
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    try {
        // Debit Voucher ki details nikalna
        $stmt1 = $pdo->prepare("SELECT dv_no, paid_to, voucher_date, amount FROM debit_vouchers WHERE id = ?");
        $stmt1->execute([$delete_id]);
        $dv_row = $stmt1->fetch(PDO::FETCH_ASSOC);

        if ($dv_row) {
            $dv = $dv_row['dv_no'];
            $paid_to = strtoupper(trim($dv_row['paid_to']));
            $voucher_date = $dv_row['voucher_date'];
            $amount = (float)$dv_row['amount'];

            $pdo->beginTransaction();

            // 🔥 1. LOAN REVERT LOGIC (Delete hone par loan wapas badhayega)
            $stmt_lp = $pdo->prepare("SELECT * FROM tbl_loan_payments WHERE dv_no = ?");
            $stmt_lp->execute([$dv]);
            $loan_payments = $stmt_lp->fetchAll(PDO::FETCH_ASSOC);

            foreach ($loan_payments as $lp) {
                // Jo interest/principal is voucher se kata tha, usko wapas add kar do
                $pdo->prepare("UPDATE tbl_interest SET 
                    principal_amount = principal_amount + ?, 
                    prev_month_due = prev_month_due + ?, 
                    interest_status = 'active' 
                    WHERE loan_id = ?")->execute([$lp['principal_paid'], $lp['interest_paid'], $lp['loan_id']]);
            }
            // Tracking table se delete kar do
            $pdo->prepare("DELETE FROM tbl_loan_payments WHERE dv_no = ?")->execute([$dv]);

            // Child table se delete (Ye aapka pehle se likha code hai...)
            $pdo->prepare("DELETE FROM tbl_paid_comission WHERE comm_dv_no = ? OR tds_dv_no = ?")->execute([$dv, $dv]);

            // Child table se delete
            $pdo->prepare("DELETE FROM tbl_paid_comission WHERE comm_dv_no = ? OR tds_dv_no = ?")->execute([$dv, $dv]);

            // 🔥 STEP 1: Pehle row dhoondh kar uska passbook_no nikalo
            $stmt_get_cb = $pdo->prepare("SELECT passbook_no, transaction_id FROM receipt_vouchers WHERE customer_id = ? AND voucher_date = ? AND cashback_amount = ? LIMIT 1");
            $stmt_get_cb->execute([$paid_to, $voucher_date, $amount]);
            $cb_row = $stmt_get_cb->fetch(PDO::FETCH_ASSOC);

            if ($cb_row) {
                $pb_no = $cb_row['passbook_no'];
                $tx_id = $cb_row['transaction_id'];

                // 🔥 STEP 2: Us passbook me jiska remark match ho, use blank aur status 0 karo
                if (!empty($pb_no)) {
                    $pdo->prepare("UPDATE receipt_vouchers SET cb_settled_status = 0, remarks = '' WHERE passbook_no = ? AND transaction_id = ? AND remarks = ''")->execute([$pb_no, $tx_id]);

                    // Safety ke liye baaki judi hui purani unsettled receipts ka status bhi 0 kar do
                    $pdo->prepare("UPDATE receipt_vouchers SET cb_settled_status = 0 WHERE passbook_no = ? AND transaction_id = ? AND cb_settled_status = 1")->execute([$pb_no, $tx_id]);
                }

                // 🔥 STEP 3: DELETE WALI LINE WAPAS LAGA DI (Receipt Voucher se delete karne ke liye)
                $pdo->prepare("DELETE FROM receipt_vouchers WHERE customer_id = ? AND voucher_date = ? AND cashback_amount = ? LIMIT 1")->execute([$paid_to, $voucher_date, $amount]);
            }

            // Main table se voucher delete
            $pdo->prepare("DELETE FROM debit_vouchers WHERE id = ?")->execute([$delete_id]);

            // AUTO-RECALCULATE ADVANCES AFTER DELETE (Self-Healing Queue)
            $stmt_tot_rec = $pdo->prepare("SELECT SUM(deducted_adv) FROM debit_vouchers WHERE paid_to = ?");
            $stmt_tot_rec->execute([$paid_to]);
            $total_recovery = (float)$stmt_tot_rec->fetchColumn();

            $stmt_adv_rows = $pdo->prepare("SELECT id, amount FROM debit_vouchers WHERE paid_to = ? AND dv_adv = 1 ORDER BY id ASC");
            $stmt_adv_rows->execute([$paid_to]);
            $adv_rows = $stmt_adv_rows->fetchAll(PDO::FETCH_ASSOC);

            foreach ($adv_rows as $arow) {
                $adv_id = $arow['id'];
                $adv_amt = (float)$arow['amount'];
                if ($total_recovery >= $adv_amt) {
                    $status = 'paid';
                    $paid_adv_val = $adv_amt;
                    $total_recovery -= $adv_amt;
                } else {
                    $status = 'unpaid';
                    $paid_adv_val = $total_recovery;
                    $total_recovery = 0;
                }
                $pdo->prepare("UPDATE debit_vouchers SET paid_adv = ?, adv_status = ? WHERE id = ?")->execute([$paid_adv_val, $status, $adv_id]);
            }

            $pdo->commit();
            echo "<script>alert('Voucher deleted, remarks blanked, and status reverted successfully!'); window.location.href=window.location.pathname;</script>";
            exit;
        } else {
            echo "<script>alert('Error: Voucher not found!');</script>";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<script>alert('Error in Deleting: " . addslashes($e->getMessage()) . "');</script>";
    }
}

# ---------------- CANCEL ----------------
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int)$_GET['cancel_id'];
    try {
        // 1. Pehle Voucher ki details nikalenge
        $stmt1 = $pdo->prepare("SELECT dv_no, paid_to, voucher_date, amount FROM debit_vouchers WHERE id = ?");
        $stmt1->execute([$cancel_id]);
        $dv_row = $stmt1->fetch(PDO::FETCH_ASSOC);

        if ($dv_row) {
            $dv = $dv_row['dv_no'];
            $paid_to = strtoupper(trim($dv_row['paid_to']));
            $voucher_date = $dv_row['voucher_date'];
            $amount = (float)$dv_row['amount'];

            $pdo->beginTransaction();

            // 2. Voucher ka status 'cancel' karna
            $pdo->prepare("UPDATE debit_vouchers SET dv_status = 'cancel' WHERE id = ?")->execute([$cancel_id]);

            // 3. tbl_paid_comission se data hatana (comm_dv_no aur tds_dv_no dono ke basis par)
            $pdo->prepare("DELETE FROM tbl_paid_comission WHERE comm_dv_no = ? OR tds_dv_no = ?")->execute([$dv, $dv]);

            // 🔥 REVERT LOAN PAYMENTS (tbl_interest & tbl_loan_payments)
            $stmt_lp = $pdo->prepare("SELECT loan_id, principal_paid, interest_paid FROM tbl_loan_payments WHERE dv_no = ?");
            $stmt_lp->execute([$dv]);
            $loan_payments = $stmt_lp->fetchAll(PDO::FETCH_ASSOC);

            foreach ($loan_payments as $lp) {
                $pdo->prepare("UPDATE tbl_interest SET 
                    principal_amount = principal_amount + ?, 
                    prev_month_due = prev_month_due + ?, 
                    interest_status = 'active' 
                    WHERE loan_id = ?")->execute([
                    (float)$lp['principal_paid'],
                    (float)$lp['interest_paid'],
                    $lp['loan_id']
                ]);
            }
            // Cancel me bhi tracking row hat jayegi, lekin dv_no table me status 'cancel' rahega
            $pdo->prepare("DELETE FROM tbl_loan_payments WHERE dv_no = ?")->execute([$dv]);

            // 4. Receipt Vouchers me agar entry hui thi (Cashback/Settlement), to usko hatana/blank karna
            $stmt_get_cb = $pdo->prepare("SELECT passbook_no, transaction_id FROM receipt_vouchers WHERE customer_id = ? AND voucher_date = ? AND cashback_amount = ? LIMIT 1");
            $stmt_get_cb->execute([$paid_to, $voucher_date, $amount]);
            $cb_row = $stmt_get_cb->fetch(PDO::FETCH_ASSOC);

            if ($cb_row) {
                $pb_no = $cb_row['passbook_no'];
                $tx_id = $cb_row['transaction_id'];

                if (!empty($pb_no)) {
                    $pdo->prepare("UPDATE receipt_vouchers SET cb_settled_status = 0, remarks = '' WHERE passbook_no = ? AND transaction_id = ? AND remarks = ''")->execute([$pb_no, $tx_id]);
                    $pdo->prepare("UPDATE receipt_vouchers SET cb_settled_status = 0 WHERE passbook_no = ? AND transaction_id = ? AND cb_settled_status = 1")->execute([$pb_no, $tx_id]);
                }
                $pdo->prepare("DELETE FROM receipt_vouchers WHERE customer_id = ? AND voucher_date = ? AND cashback_amount = ? LIMIT 1")->execute([$paid_to, $voucher_date, $amount]);
            }

            // 5. AUTO-RECALCULATE ADVANCES AFTER CANCEL
            // Cancelled voucher ke amounts ko total me count na karne ke liye "dv_status != 'cancel'" lagana zaruri hai
            $stmt_tot_rec = $pdo->prepare("SELECT SUM(deducted_adv) FROM debit_vouchers WHERE paid_to = ? AND dv_status != 'cancel'");
            $stmt_tot_rec->execute([$paid_to]);
            $total_recovery = (float)$stmt_tot_rec->fetchColumn();

            $stmt_adv_rows = $pdo->prepare("SELECT id, amount FROM debit_vouchers WHERE paid_to = ? AND dv_adv = 1 AND dv_status != 'cancel' ORDER BY id ASC");
            $stmt_adv_rows->execute([$paid_to]);
            $adv_rows = $stmt_adv_rows->fetchAll(PDO::FETCH_ASSOC);

            foreach ($adv_rows as $arow) {
                $adv_id = $arow['id'];
                $adv_amt = (float)$arow['amount'];
                if ($total_recovery >= $adv_amt) {
                    $status = 'paid';
                    $paid_adv_val = $adv_amt;
                    $total_recovery -= $adv_amt;
                } else {
                    $status = 'unpaid';
                    $paid_adv_val = $total_recovery;
                    $total_recovery = 0;
                }
                $pdo->prepare("UPDATE debit_vouchers SET paid_adv = ?, adv_status = ? WHERE id = ?")->execute([$paid_adv_val, $status, $adv_id]);
            }

            $pdo->commit();
            echo "<script>alert('Voucher cancelled successfully! All related records have been removed.'); window.location.href=window.location.pathname;</script>";
            exit;
        } else {
            echo "<script>alert('Error: Voucher not found!');</script>";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<script>alert('Error in Cancelling: " . addslashes($e->getMessage()) . "');</script>";
    }
}

# ---------------- RESTORE ----------------
# ---------------- RESTORE ----------------
if (isset($_GET['restore_id'])) {
    $restore_id = (int)$_GET['restore_id'];
    try {
        // 1. Voucher ki details DB se nikalenge
        $stmt1 = $pdo->prepare("SELECT * FROM debit_vouchers WHERE id = ?");
        $stmt1->execute([$restore_id]);
        $dv_row = $stmt1->fetch(PDO::FETCH_ASSOC);

        if ($dv_row) {
            $pdo->beginTransaction();

            // 2. Status wapas 'active' karenge
            $pdo->prepare("UPDATE debit_vouchers SET dv_status = 'active' WHERE id = ?")->execute([$restore_id]);

            // Variables setup (Save wale logic ke liye)
            $dv_no = $dv_row['dv_no'];
            $voucher_date = $dv_row['voucher_date'];
            $head_of_account = $dv_row['head_of_account'];
            $paid_to = strtoupper(trim($dv_row['paid_to']));

            $actual_dv_amount = (float)$dv_row['amount'];
            $deducted_adv = (float)$dv_row['deducted_adv'];
            $dv_adv_val = (int)$dv_row['dv_adv'];
            $payment_mode = strtolower(trim($dv_row['payment_mode']));
            $passbook_no = trim($dv_row['passbook_no']);

            // Commission re-calculation ke liye Pura Amount
            if (($head_of_account === 'JV/014/26' || $head_of_account === 'JV/COM/07') && $dv_adv_val == 0) {
                $commission_to_calculate = $actual_dv_amount + $deducted_adv;
            } else {
                $commission_to_calculate = $actual_dv_amount;
            }
            $amount = $actual_dv_amount; // For TDS loop

            // 3. AUTO-RECALCULATE ALL ADVANCES
            $stmt_tot_rec = $pdo->prepare("SELECT SUM(deducted_adv) FROM debit_vouchers WHERE paid_to = ? AND dv_status != 'cancel'");
            $stmt_tot_rec->execute([$paid_to]);
            $total_recovery = (float)$stmt_tot_rec->fetchColumn();

            $stmt_adv_rows = $pdo->prepare("SELECT id, amount FROM debit_vouchers WHERE paid_to = ? AND dv_adv = 1 AND dv_status != 'cancel' ORDER BY id ASC");
            $stmt_adv_rows->execute([$paid_to]);
            $adv_rows = $stmt_adv_rows->fetchAll(PDO::FETCH_ASSOC);

            foreach ($adv_rows as $arow) {
                $adv_id = $arow['id'];
                $adv_amt = (float)$arow['amount'];
                if ($total_recovery >= $adv_amt) {
                    $status = 'paid';
                    $paid_adv_val = $adv_amt;
                    $total_recovery -= $adv_amt;
                } else {
                    $status = 'unpaid';
                    $paid_adv_val = $total_recovery;
                    $total_recovery = 0;
                }
                $pdo->prepare("UPDATE debit_vouchers SET paid_adv = ?, adv_status = ? WHERE id = ?")->execute([$paid_adv_val, $status, $adv_id]);
            }

            // 4. FULL REAL COMMISSION CALCULATION ENGINE (Re-Insert in tbl_paid_comission)
            if (($head_of_account === 'JV/014/26' || $head_of_account === 'JV/COM/07') && $commission_to_calculate > 0 && $dv_adv_val == 0) {

                $search_pattern = '%' . str_replace('/', '%', $paid_to) . '%';
                $stmt_json = $pdo->prepare("SELECT json_data FROM tbl_comission_amount WHERE json_data LIKE ?");
                $stmt_json->execute([$search_pattern]);
                $json_rows = $stmt_json->fetchAll(PDO::FETCH_ASSOC);

                $total_real_comm = 0;
                $member_pb_configs = [];

                foreach ($json_rows as $row) {
                    $json = json_decode($row['json_data'], true);
                    $items = [];
                    if (is_array($json)) {
                        if (isset($json['member_id'])) $items[] = $json;
                        else $items = $json;
                    }

                    foreach ($items as $j) {
                        if (strtoupper(trim($j['member_id'] ?? '')) === $paid_to) {
                            $pb = trim($j['pb_no'] ?? $j['passbook_no'] ?? '');
                            if (!empty($pb)) {
                                if (!isset($member_pb_configs[$pb])) $member_pb_configs[$pb] = 0;
                                $member_pb_configs[$pb] += (float)($j['commission'] ?? $j['amount'] ?? 0);
                            }
                        }
                    }
                }

                foreach ($member_pb_configs as $pb => $percent) {
                    $deposit = 0;
                    $stmt_rv = $pdo->prepare("
                        SELECT (SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(actual_paid AS DECIMAL(12,2)) ELSE 0 END) 
                                + SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(cashback_amount AS DECIMAL(12,2)) ELSE 0 END) 
                                - SUM(CASE WHEN LOWER(fees_type) != 'admission' THEN CAST(total_penalty AS DECIMAL(12,2)) ELSE 0 END)) as deposit
                        FROM receipt_vouchers 
                        WHERE TRIM(passbook_no) = ?
                    ");
                    $stmt_rv->execute([$pb]);
                    $deposit = (float)($stmt_rv->fetchColumn());

                    $stmt_txn = $pdo->prepare("SELECT MAX(transaction_id) FROM receipt_vouchers WHERE TRIM(passbook_no) = ?");
                    $stmt_txn->execute([$pb]);
                    $txn_id = $stmt_txn->fetchColumn();

                    if ($txn_id) {
                        $stmt_s_stat = $pdo->prepare("SELECT status FROM tbl_sales WHERE transaction_id = ?");
                        $stmt_s_stat->execute([$txn_id]);
                        $sales_status = strtolower(trim($stmt_s_stat->fetchColumn() ?? ''));

                        if ($sales_status === 'cancel' || $sales_status === 'cancelled') {
                            $stmt_refund = $pdo->prepare("SELECT left_amount FROM tbl_refund WHERE transaction_id = ? OR pb_no = ? ORDER BY id DESC LIMIT 1");
                            $stmt_refund->execute([$txn_id, $pb]);
                            $refund_data = $stmt_refund->fetch(PDO::FETCH_ASSOC);
                            if ($refund_data) {
                                $deposit = (float)($refund_data['left_amount']);
                            }
                        }
                    }

                    $deposit_amt = $deposit - 15000;
                    if ($deposit_amt > 0) {
                        $total_real_comm += ($deposit_amt * $percent) / 100;
                    }
                }

                $stmt_prev_paid = $pdo->prepare("SELECT SUM(paid_with_tds) FROM tbl_paid_comission WHERE member_id = ? AND comm_dv_no != ?");
                $stmt_prev_paid->execute([$paid_to, $dv_no]);
                $prev_gross_paid = (float)$stmt_prev_paid->fetchColumn();

                $stmt_prev_adv = $pdo->prepare("SELECT (SUM(amount) - SUM(paid_adv)) FROM debit_vouchers WHERE paid_to = ? AND dv_adv = 1 AND (head_of_account = 'JV/014/26' OR head_of_account = 'JV/COM/07') AND dv_no != ? AND dv_status != 'cancel'");
                $stmt_prev_adv->execute([$paid_to, $dv_no]);
                $prev_advance_left = (float)$stmt_prev_adv->fetchColumn();

                $net_comission = max(0, $total_real_comm - $prev_gross_paid - $prev_advance_left);

                $paid_cash = $commission_to_calculate;
                $paid_with_tds = round(($paid_cash * 100) / 95, 2);
                $tds_on_paid = round($paid_with_tds - $paid_cash, 2);

                $tds_on_net = round($net_comission * 0.05, 2);
                $payable_comission = round($net_comission - $tds_on_net, 2);

                $left_comission = round($net_comission - $paid_with_tds, 2);
                if ($left_comission < 0.01) $left_comission = 0;

                $tds_on_left = round($left_comission * 0.05, 2);
                $payable_left_comission = round($left_comission - $tds_on_left, 2);

                $is_cash = ($payment_mode === 'cash');
                $actual_paid_tds = $is_cash ? $tds_on_paid : 0.00;
                $actual_left_tds = $is_cash ? 0.00 : $tds_on_paid;
                $tds_status = $is_cash ? 'Paid' : 'Unpaid';

                $stmt_check_comm = $pdo->prepare("SELECT id FROM tbl_paid_comission WHERE comm_dv_no = ? LIMIT 1");
                $stmt_check_comm->execute([$dv_no]);
                $comm_exists = $stmt_check_comm->fetchColumn();

                if ($comm_exists) {
                    $pdo->prepare("UPDATE tbl_paid_comission SET 
                        member_id=?, voucher_date=?, passbook_no=?, real_comission=?, net_comission=?, tds_on_net=?, payable_comission=?, 
                        paid_comission=?, paid_with_tds=?, tds_on_paid=?, left_comission=?, tds_on_left=?, payable_left_comission=?, 
                        paid_tds=?, left_tds=?, tds_status=? WHERE id=?")
                        ->execute([
                            $paid_to,
                            $voucher_date,
                            $passbook_no,
                            $total_real_comm,
                            $net_comission,
                            $tds_on_net,
                            $payable_comission,
                            $paid_cash,
                            $paid_with_tds,
                            $tds_on_paid,
                            $left_comission,
                            $tds_on_left,
                            $payable_left_comission,
                            $actual_paid_tds,
                            $actual_left_tds,
                            $tds_status,
                            $comm_exists
                        ]);
                } else {
                    $pdo->prepare("INSERT INTO tbl_paid_comission 
                        (comm_dv_no, member_id, voucher_date, passbook_no, real_comission, net_comission, tds_on_net, payable_comission, 
                        paid_comission, paid_with_tds, tds_on_paid, left_comission, tds_on_left, payable_left_comission, paid_tds, left_tds, tds_status) 
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                        ->execute([
                            $dv_no,
                            $paid_to,
                            $voucher_date,
                            $passbook_no,
                            $total_real_comm,
                            $net_comission,
                            $tds_on_net,
                            $payable_comission,
                            $paid_cash,
                            $paid_with_tds,
                            $tds_on_paid,
                            $left_comission,
                            $tds_on_left,
                            $payable_left_comission,
                            $actual_paid_tds,
                            $actual_left_tds,
                            $tds_status
                        ]);
                }
            }

            // 5. TDS PAYMENT FIFO SYNC (Re-Insert Sync)
            elseif (($head_of_account === 'JV/090/26' || $head_of_account === 'JV/TDS/08') && $amount > 0) {
                $stmt_tds_chk = $pdo->prepare("SELECT COUNT(*) FROM tbl_paid_comission WHERE tds_dv_no = ?");
                $stmt_tds_chk->execute([$dv_no]);
                if ($stmt_tds_chk->fetchColumn() == 0) {
                    $paying_amt = $amount;
                    $stmt_unpaid = $pdo->prepare("SELECT id, paid_tds, left_tds FROM tbl_paid_comission WHERE member_id = ? AND tds_status = 'Unpaid' AND left_tds > 0 ORDER BY id ASC");
                    $stmt_unpaid->execute([$paid_to]);
                    $unpaid_rows = $stmt_unpaid->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($unpaid_rows as $row) {
                        if ($paying_amt <= 0.01) break;

                        $row_id = $row['id'];
                        $current_left = (float)$row['left_tds'];
                        $current_paid = (float)$row['paid_tds'];

                        if ($paying_amt >= $current_left) {
                            $paying_amt -= $current_left;
                            $new_paid = $current_paid + $current_left;
                            $new_left = 0;
                            $new_status = 'Paid';
                        } else {
                            $new_paid = $current_paid + $paying_amt;
                            $new_left = $current_left - $paying_amt;
                            $new_status = 'Unpaid';
                            $paying_amt = 0;
                        }

                        $pdo->prepare("UPDATE tbl_paid_comission SET paid_tds = ?, left_tds = ?, tds_status = ?, tds_dv_no = ? WHERE id = ?")
                            ->execute([$new_paid, $new_left, $new_status, $dv_no, $row_id]);
                    }
                }
            }


            // ==========================================
            // 🔥 RE-APPLY LOAN PAYMENTS FIFO (RESTORE ENGINE)
            // ==========================================
            $loanLedgers = ["JV/097/26", "JV/102/26", "JV/066/26", "JV/067/26", "JV/083/26", "JV/112/26", "JV/093/26"];
            if (in_array($head_of_account, $loanLedgers)) {

                // Voucher se pata karenge ki kitna interest aur principal pay hua tha
                $paying_interest = (float)$dv_row['paid_interest'];
                $paying_principal = (float)$dv_row['amount'] - $paying_interest;

                $stmt_loans = $pdo->prepare("SELECT * FROM tbl_interest WHERE person_id = ? AND interest_status = 'active' ORDER BY id ASC");
                $stmt_loans->execute([$paid_to]);
                $active_loans = $stmt_loans->fetchAll(PDO::FETCH_ASSOC);
                $v_date_obj = new DateTime($voucher_date);

                foreach ($active_loans as $al) {
                    if ($paying_principal <= 0.01 && $paying_interest <= 0.01) break;

                    $loan_id_pk = $al['id'];
                    $actual_loan_id_string = $al['loan_id'];
                    $current_principal = (float)$al['principal_amount'];

                    $db_prev = (float)$al['prev_month_due'];
                    $db_curr = (float)$al['curr_month_due'];
                    $start_date_val = !empty($al['last_settled_date']) ? $al['last_settled_date'] : $al['interest_date'];

                    $daily_int = ($current_principal * ($al['interest_rate'] / 100)) / 30;
                    $start_ym = date('Y-m', strtotime($start_date_val));
                    $end_ym = date('Y-m', strtotime($voucher_date));

                    if ($start_ym !== $end_ym) {
                        $first_of_end_month = $end_ym . '-01';
                        $days_to_prev = getDays360($start_date_val, $first_of_end_month);
                        $total_prev_due = $db_prev + $db_curr + round($days_to_prev * $daily_int, 2);

                        $curr_days = getDays360($first_of_end_month, $voucher_date);
                        $total_curr_due = round($curr_days * $daily_int, 2);
                    } else {
                        $curr_days = getDays360($start_date_val, $voucher_date);
                        $total_prev_due = $db_prev;
                        $total_curr_due = $db_curr + round($curr_days * $daily_int, 2);
                    }

                    $deducted_int = 0;
                    $deducted_prin = 0;

                    // Restore: Pehle Interest Adjust karo (Prev then Curr)
                    if ($paying_interest > 0) {
                        // Adjust Prev
                        if ($paying_interest >= $total_prev_due) {
                            $deducted_int += $total_prev_due;
                            $paying_interest -= $total_prev_due;
                            $total_prev_due = 0;
                        } else {
                            $deducted_int += $paying_interest;
                            $total_prev_due -= $paying_interest;
                            $paying_interest = 0;
                        }
                        // Adjust Curr
                        if ($paying_interest > 0) {
                            if ($paying_interest >= $total_curr_due) {
                                $deducted_int += $total_curr_due;
                                $paying_interest -= $total_curr_due;
                                $total_curr_due = 0;
                            } else {
                                $deducted_int += $paying_interest;
                                $total_curr_due -= $paying_interest;
                                $paying_interest = 0;
                            }
                        }
                    }

                    // Restore: Principal Adjust karo
                    if ($paying_principal > 0) {
                        if ($paying_principal >= $current_principal) {
                            $deducted_prin = $current_principal;
                            $paying_principal -= $current_principal;
                            $current_principal = 0;
                        } else {
                            $deducted_prin = $paying_principal;
                            $current_principal -= $paying_principal;
                            $paying_principal = 0;
                        }
                    }

                    if ($deducted_int > 0 || $deducted_prin > 0) {
                        $pdo->prepare("INSERT INTO tbl_loan_payments (dv_no, loan_id, principal_paid, interest_paid, payment_date) VALUES (?, ?, ?, ?, ?)")
                            ->execute([$dv_no, $actual_loan_id_string, $deducted_prin, $deducted_int, $voucher_date]);
                    }

                  $new_status = ($current_principal <= 0 && $total_prev_due <= 0 && $total_curr_due <= 0) ? 'paid' : 'active';
                    $new_settled_date = (strtotime($voucher_date) >= strtotime($start_date_val)) ? date('Y-m-d', strtotime($voucher_date . ' +1 day')) : $start_date_val;

                    $pdo->prepare("UPDATE tbl_interest SET 
                        principal_amount = ?, prev_month_due = ?, curr_month_due = ?, last_settled_date = ?, interest_status = ? 
                        WHERE id = ?")->execute([
                        $current_principal,
                        $total_prev_due,
                        $total_curr_due,
                        $new_settled_date,
                        $new_status,
                        $loan_id_pk
                    ]);
                }
            }

            $pdo->commit();
            echo "<script>alert('Voucher restored successfully, and all related effects applied!'); window.location.href=window.location.pathname;</script>";
            exit;
        } else {
            echo "<script>alert('Error: Voucher not found!');</script>";
        }
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<script>alert('Error in Restoring: " . addslashes($e->getMessage()) . "');</script>";
    }
}


# ---------------- EDIT ----------------
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM debit_vouchers WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html>

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers|Ledger Management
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

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">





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
        .page-title {
            font-size: 24px;
            font-weight: 700;
            text-align: center;
        }

        textarea {
            min-height: 120px;
        }
    </style>

    <link href="../css/jquery-ui.css" rel="stylesheet" type="text/css">
    <script src="../js/jquery-1.8.2.js" type="text/javascript"></script>
    <script src="../js/jquery-ui.js" type="text/javascript"></script>
    <script type="text/javascript">
        jQuery(function() {
            var date = new Date();
            var currentMonth = date.getMonth();
            var currentDate = date.getDate();
            var currentYear = date.getFullYear();

            jQuery("#").datepicker({
                dateFormat: 'dd/mm/yy',
                maxDate: new Date(currentYear - 18, currentMonth, currentDate),
                changeMonth: true,
                changeYear: true
            });
        });
    </script>

</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="container-fluid page-body-wrapper">


                <?php include 'employeesidepanelheader.php'; ?>
                <div class="container mt-5">

                    <div class="card shadow p-4 mb-4 col-11">

                        <div class="page-title">Debit Voucher Entry</div>
                        <hr>

                        <form method="post" id="dv_entry_form">
                            <input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">

                            <div class="row">

                                <div class="col-md-3">
                                    <label><b>Debit Voucher No.</b></label>
                                    <input type="text"
                                        name="dv_no"
                                        id="dv_no"
                                        value="<?= $editData['dv_no'] ?? '' ?>"
                                        class="form-control"
                                        placeholder="Enter DV. No.">
                                    <span id="dv_msg"></span>
                                </div>


                                <div class="col-md-3">
                                    <label><b>Date</b></label>
                                    <input type="date" name="voucher_date" value="<?= $editData['voucher_date'] ?? '' ?>" class="form-control">
                                </div>
                                <!-- Ledger name-->

                                <?php
                                // Ledger List (Only those not full)
                                $ledgerStmt = $pdo->prepare("SELECT ledger_code,ledger_name FROM tbl_ledger WHERE ledger_status != 'full' ORDER BY ledger_name ASC");
                                $ledgerStmt->execute();
                                $ledgerList = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);
                                ?>
                                <div class="col-md-3">
                                    <label><b>Head of Account</b></label>
                                    <input type="text"
                                        id="ledger_input"
                                        name="head_of_account"
                                        list="ledgerList"
                                        class="form-control"
                                        autocomplete="off"
                                        placeholder="Select Ledger Name"
                                        value="<?= htmlspecialchars($editData['head_of_account'] ?? '') ?>"
                                        required>


                                    <datalist id="ledgerList">
                                        <?php foreach ($ledgerList as $ledger) { ?>
                                            <option
                                                value="<?= htmlspecialchars($ledger['ledger_code']) ?>"
                                                data-code="<?= htmlspecialchars($ledger['ledger_code']) ?>">
                                                <?= htmlspecialchars($ledger['ledger_name']) ?> (<?= htmlspecialchars($ledger['ledger_code']) ?>)
                                            </option>
                                        <?php } ?>
                                    </datalist>
                                    <input type="hidden" id="ledger_code" name="ledger_code">
                                </div>

                                <?php
                                // Database connection assumed $pdo already created

                                try {

                                    $stmt = $pdo->prepare("
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM adm_regist
        WHERE emp_status = 'active'

        UNION ALL

        SELECT 
            mem_sid COLLATE utf8mb4_general_ci AS id,
            m_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_regist
        WHERE status = 'active'

        UNION ALL

        SELECT
            customer_id COLLATE utf8mb4_general_ci AS id,
            customer_name COLLATE utf8mb4_general_ci AS name
        FROM customer_details

        UNION ALL

        SELECT
            agent_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM agent_regist
        WHERE agent_status = 'active'

        UNION ALL

        SELECT
            vendor_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM vendor_regist
        WHERE vendor_status = 'active'

        UNION ALL

        SELECT
            land_owner_id COLLATE utf8mb4_general_ci AS id,
            land_owner_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_landowner

        UNION ALL

        SELECT
            person_id COLLATE utf8mb4_general_ci AS id,
            person_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_interest
        WHERE interest_status = 'active' AND person_id LIKE 'ABD/JV/LP/%'

         UNION ALL

        SELECT
            person_id COLLATE utf8mb4_general_ci AS id,
            person_name COLLATE utf8mb4_general_ci AS name
        FROM tbl_loan
        WHERE loan_status = 'active' AND person_id LIKE 'ABD/JV/LP/%'

        ORDER BY name ASC
    ");

                                    $stmt->execute();
                                    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    echo "Error: " . $e->getMessage();
                                    exit;
                                }
                                ?>

                                <div class="col-12 col-md-3">
                                    <label><b>Paid To</b></label>

                                    <input
                                        type="text"
                                        name="paid_to"
                                        id="paid_to_input"
                                        value="<?= htmlspecialchars($editData['paid_to'] ?? '') ?>"
                                        class="form-control"
                                        list="designationList"
                                        placeholder="-- Select / Type  --"
                                        required>

                                    <datalist id="designationList">
                                        <?php foreach ($employees as $row): ?>
                                            <option value="<?= htmlspecialchars($row['id']) ?>">
                                                <?= htmlspecialchars($row['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>

                                <!-- Ledger name-->

                                <?php
                                // Ledger List (Only those not full)
                                $ledgerStmt = $pdo->prepare("SELECT land_id,land_owner_name FROM tbl_landowner  ORDER BY land_owner_name ASC");
                                $ledgerStmt->execute();
                                $ledgerList = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);
                                ?>
                                <div class="col-md-3 mt-3 d-none" id="land_id_div">
                                    <label><b>Land Id</b></label>
                                    <input type="text"
                                        id="land_id_input"
                                        name="land_id"
                                        list="landList"
                                        class="form-control"
                                        autocomplete="off"
                                        placeholder="Select Land Id"
                                        value="<?= htmlspecialchars($editData['land_id'] ?? '') ?>">


                                    <datalist id="landList">
                                        <?php foreach ($ledgerList as $ledger) { ?>
                                            <option
                                                value="<?= htmlspecialchars($ledger['land_id']) ?>">
                                                <?= htmlspecialchars($ledger['land_owner_name']) ?>
                                            </option>
                                        <?php } ?>
                                    </datalist>

                                </div>

                                <div class="col-md-3 mt-3 d-none" id="passbook_no_div">
                                    <label><b>Passbook No.</b></label>
                                    <input type="text"
                                        name="passbook_no"
                                        id="passbook_no_input"
                                        value="<?= htmlspecialchars($editData['passbook_no'] ?? '') ?>"
                                        class="form-control border-primary"
                                        placeholder="Enter Passbook No.">
                                </div>

                                <!-- 🔥 NAYA LOAN ID BLOCK 🔥 -->
                                <?php
                                // Fetch Active Loans for Datalist
                                $loanStmt = $pdo->prepare("SELECT loan_tx_id FROM tbl_company_loans ORDER BY id DESC");
                                $loanStmt->execute();
                                $companyLoansList = $loanStmt->fetchAll(PDO::FETCH_ASSOC);
                                $totalCompanyLoans = count($companyLoansList); // Count check karne ke liye
                                ?>
                                <div class="col-md-3 mt-3 d-none" id="loan_id_div">
                                    <label><b>Loan TX ID</b></label>
                                    <input type="text" name="loan_id" id="loan_id_input" value="<?= htmlspecialchars($editData['loan_id'] ?? '') ?>" class="form-control border-info fw-bold" list="loanList" placeholder="Select Loan ID">
                                    <datalist id="loanList">
                                        <?php foreach ($companyLoansList as $cl): ?>
                                            <option value="<?= htmlspecialchars($cl['loan_tx_id']) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>

                                <div class="col-md-3 mt-3 d-none" id="advance_toggle_div">
                                    <label><b>Is it Advance?</b></label><br>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input border-primary" type="checkbox" id="dv_adv_input" name="dv_adv" value="1"
                                            <?= (isset($editData['dv_adv']) && $editData['dv_adv'] == 1) ? 'checked' : '' ?>
                                            style="width: 2.5em; height: 1.25em; cursor: pointer;">
                                        <label class="form-check-label fw-bold text-primary" for="dv_adv_input" style="margin-left: 10px; cursor: pointer;">Advance</label>
                                    </div>
                                </div>

                                <div class="col-md-3 mt-3">
                                    <label><b>Product Name</b></label>
                                    <input type="text" class="form-control" value="JANKI VILLA" name="pro_name" readonly>
                                </div>

                                <div class="col-12 mt-3 d-none p-3 border border-warning rounded bg-light" id="advance_adjustment_section">
                                    <h6 class="text-warning fw-bold border-bottom pb-2">Advance Adjustment Panel</h6>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <label class="text-muted small fw-bold">Total Advance</label>
                                            <input type="text" id="ui_total_adv" class="form-control fw-bold text-danger" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-muted small fw-bold">Paid Advance</label>
                                            <input type="text" id="ui_paid_adv" class="form-control fw-bold text-success" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-muted small fw-bold">Left Advance</label>
                                            <input type="text" id="ui_left_adv" class="form-control fw-bold text-primary" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-dark small fw-bold">Cut Advance Amount</label>
                                            <input type="number" id="pay_advance" name="pay_advance" class="form-control border-warning fw-bold"
                                                value="<?= $editData['deducted_adv'] ?? '0' ?>" step="0.01">
                                        </div>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <div class="alert alert-info py-2 mb-0">
                                                <b>Amount:</b> ₹<span id="display_comm_amt">0.00</span> <br>
                                                <b>Advance Cut:</b> -₹<span id="display_cut_adv">0.00</span> <br>
                                                <hr class="my-1">
                                                <b class="text-dark">Final Payable (DV Amount): ₹<span id="display_final_dv_amt" class="fs-5">0.00</span></b>
                                            </div>
                                            <input type="hidden" id="final_dv_amount_hidden" name="final_dv_amount_hidden" value="0">
                                        </div>
                                        <div class="col-md-6">
                                            <div class="alert alert-warning py-2 mb-0">
                                                <b>New Left Advance Balance:</b> <br>
                                                ₹<span id="display_new_left_adv" class="fs-5 fw-bold text-danger">0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- loan interest section starts here -->


                                <div class="col-12 mt-3 d-none p-3 border border-success rounded bg-light shadow-sm" id="loan_interest_section">
                                    <h6 class="text-success fw-bold border-bottom pb-2">Loan & Interest Control Panel</h6>
                                    <div class="row align-items-center">
                                        <div class="col-md-3">
                                            <label class="text-muted small fw-bold">Active Principal</label>
                                            <input type="text" id="ui_loan_principal" class="form-control fw-bold border-success text-success" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-muted small fw-bold">Previous Month Due</label>
                                            <input type="text" id="ui_prev_interest" class="form-control fw-bold border-warning text-warning" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-muted small fw-bold">Current Month Due</label>
                                            <input type="text" id="ui_curr_interest" class="form-control fw-bold border-info text-info" readonly>
                                        </div>

                                        <div class="col-12 d-flex justify-content-between mt-3 bg-white p-2 border rounded">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input border-warning" type="checkbox" id="pay_prev_toggle" checked style="width: 2.5em; height: 1.25em;">
                                                <label class="form-check-label fw-bold ms-2 text-warning">Pay Prev Int.</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input border-info" type="checkbox" id="pay_curr_toggle" style="width: 2.5em; height: 1.25em;">
                                                <label class="form-check-label fw-bold ms-2 text-info">Pay Curr Int.</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input border-success" type="checkbox" id="pay_principal_toggle" style="width: 2.5em; height: 1.25em;">
                                                <label class="form-check-label fw-bold ms-2 text-success">Pay Principal</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input border-dark" type="checkbox" id="separate_loans_toggle" style="width: 2.5em; height: 1.25em;">
                                                <label class="form-check-label fw-bold ms-2">Separate View</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-12">
                                            <div class="alert alert-secondary py-2 mb-0 d-flex justify-content-around">
                                                <span><b>Going to Prev Int: <span id="display_split_prev" class="text-warning">₹0.00</span></b></span>
                                                <span><b>Going to Curr Int: <span id="display_split_curr" class="text-info">₹0.00</span></b></span>
                                                <span><b>Going to Principal: <span id="display_split_principal" class="text-success">₹0.00</span></b></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mt-2">
                                        <div class="col-12">
                                            <table class="table table-sm table-bordered mb-0">
                                                <thead>
                                                    <tr class='separate-loan-row d-none bg-dark text-white'>
                                                        <th>Loan ID</th>
                                                        <th>Principal</th>
                                                        <th>Rate/Mo</th>
                                                        <th>Prev Due</th>
                                                        <th>Curr Due</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="separate_loans_body"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" name="calc_paid_prev" id="calc_paid_prev" value="0">
                                <input type="hidden" name="calc_paid_curr" id="calc_paid_curr" value="0">
                                <input type="hidden" name="calc_paid_principal" id="calc_paid_principal" value="0">




                                <!-- loan interest section ends here -->

                                <!-- loan settlement section starts here -->

                              <div class="col-12 mt-3 d-none p-3 border border-primary rounded bg-light shadow-sm" id="company_loan_section">
    <h6 class="text-primary fw-bold border-bottom pb-2">Company Loan Repayment Panel</h6>
    <div class="row align-items-center g-3">

        <div class="col-md-4">
            <label class="text-muted small fw-bold">Active Principal Due</label>
            <input type="text" id="cl_total_principal" class="form-control fw-bold border-danger text-danger" readonly>
            <input type="hidden" id="cl_loan_id_hidden" name="comp_loan_id">
            <!-- Hidden fields — PHP ko chahiye, display nahi -->
            <input type="hidden" id="cl_total_interest">
            <input type="hidden" id="cl_prev_int_hidden">
            <input type="hidden" id="cl_curr_int_hidden">
            <input type="hidden" id="cl_pay_interest" name="cl_pay_interest" value="0">
            <input type="hidden" id="cl_discount_perc" name="cl_discount_perc" value="0">
            <input type="hidden" id="cl_discount_amt" name="cl_discount_amt" value="0">
        </div>

        <div class="col-md-4">
            <label class="small fw-bold text-success">Pay Principal (₹)</label>
            <input type="number" step="0.01" id="cl_pay_principal" name="cl_pay_principal" 
                   class="form-control border-success fs-5 fw-bold" value="0" placeholder="0.00">
            <small class="text-muted">Remainning Active Principal: <span id="cl_principal_live" class="text-danger fw-bold">₹0.00</span></small>
        </div>

    </div>
</div>

                                <!-- loan settlement section ends here -->




                                <div class="col-md-3 mt-3">
                                    <label><b>Amount</b></label>
                                    <input type="number" id="amount" name="amount"
                                        value="<?= isset($editData['amount']) ? ($editData['amount'] + ($editData['deducted_adv'] ?? 0)) : '' ?>"
                                        class="form-control">
                                </div>


                                <!-- <div class="col-md-3 mt-3">
<label><b>Amount</b></label>
<input type="number" id="amount" name="amount" value="<?= $editData['amount'] ?? '' ?>" class="form-control">
</div> -->

                                <div class="col-md-3 mt-3">
                                    <label><b>Amount in Words</b></label>
                                    <input type="text" id="amount_words" name="amount_words" value="<?= $editData['amount_words'] ?? '' ?>" class="form-control" readonly>
                                </div>

                                <?php
                                // Database connection assumed $pdo already created

                                try {

                                    $stmt = $pdo->prepare("
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id,
            full_name COLLATE utf8mb4_general_ci AS name
        FROM adm_regist
Where emp_status='active'
       

        ORDER BY name ASC
    ");

                                    $stmt->execute();
                                    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    echo "Error: " . $e->getMessage();
                                    exit;
                                }
                                ?>

                                <div class="col-12 col-md-3 mt-3">
                                    <label><b>Approved By Signature</b></label>

                                    <input
                                        type="text"
                                        name="cashier_signature"
                                        id="cashier_signature_input"
                                        value="<?= htmlspecialchars($editData['cashier_signature'] ?? '') ?>"
                                        class="form-control"
                                        list="signatureList"
                                        placeholder="-- Select / Type Employee --"
                                        required>


                                    <datalist id="signatureList">
                                        <?php foreach ($employees as $row): ?>
                                            <option value="<?= htmlspecialchars($row['id']) ?>">
                                                <?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>


                                <?php
                                // Database connection assumed $pdo already created

                                try {

                                    $stmt = $pdo->prepare("
    SELECT 
        member_id COLLATE utf8mb4_general_ci AS id,
        full_name COLLATE utf8mb4_general_ci AS name
    FROM adm_regist
    WHERE emp_status = 'active' 
   AND (
        designation = 'ACCOUNTANT' 
        OR TRIM(REPLACE(designation, ',', '')) = 'ACCOUNT OFFICER'
    )
    ORDER BY name ASC
");
                                    $stmt->execute();
                                    $employees1 = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    echo "Error: " . $e->getMessage();
                                    exit;
                                }
                                ?>

                                <div class="col-12 col-md-3 mt-3">
                                    <label><b>Authorized Signatory</b></label>

                                    <input
                                        type="text"
                                        name="authorized_signature"
                                        id="authorized_signature_input"
                                        value="<?= htmlspecialchars($editData['authorized_signature'] ?? '') ?>"
                                        class="form-control"
                                        list="signatureList1"
                                        placeholder="-- Select / Type Employee --"
                                        required>


                                    <datalist id="signatureList1">
                                        <?php foreach ($employees1 as $row): ?>
                                            <option value="<?= htmlspecialchars($row['id']) ?>">
                                                <?= htmlspecialchars($row['id']) ?> - <?= htmlspecialchars($row['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>


                                <div class="col-md-3 mt-3">
                                    <label><b>Payment Mode</b></label>
                                    <select name="payment_mode" id="payment_mode" class="form-select">
                                        <option value="">Select</option>
                                        <option value="Cash" <?= (isset($editData['payment_mode']) && $editData['payment_mode'] == 'Cash') ? 'selected' : '' ?>>Cash</option>
                                        <option value="Cheque" <?= (isset($editData['payment_mode']) && $editData['payment_mode'] == 'Cheque') ? 'selected' : '' ?>>Cheque</option>
                                        <option value="Bank Transfer" <?= (isset($editData['payment_mode']) && $editData['payment_mode'] == 'Bank Transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                                    </select>
                                </div>


                                <?php if (!empty($editData)): ?>
                                    <div class="col-md-3 mt-3">
                                        <label><b>Transaction Type</b></label>
                                        <select name="transaction_type" class="form-select">
                                            <option value="debit" <?= (isset($editData['transaction_type']) && $editData['transaction_type'] == 'debit') ? 'selected' : '' ?>>Debit</option>
                                            <option value="credit" <?= (isset($editData['transaction_type']) && $editData['transaction_type'] == 'credit') ? 'selected' : '' ?>>Credit</option>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- CHEQUE -->
                            <div id="cheque_fields" class="row mt-3" style="display:none;">
                                <div class="col-md-3">
                                    <label><b>Cheque No.</b></label>
                                    <input type="text" name="cheque_no" value="<?= $editData['cheque_no'] ?? '' ?>" class="form-control">
                                </div>
                                <div class="col-md-3">
                                    <label><b>Cheque Date</b></label>
                                    <input type="date" name="cheque_date" value="<?= $editData['cheque_date'] ?? '' ?>" class="form-control">
                                </div>

                                <div class="form-group col-md-3">
                                    <label>Select Sender's Bank:</label>
                                    <select name="s_bank" id="s_bank" class="form-control bank-transfer-field">
                                        <option>Select Bank</option>
                                        <?php
                                        $customers = $pdo->query(
                                            "SELECT Distinct bank_name FROM tbl_bank_details where member_id='JV000001' ORDER BY id DESC"
                                        )->fetchAll(PDO::FETCH_ASSOC);

                                        foreach ($customers as $row):
                                        ?>
                                            <option value="<?= $row['bank_name'] ?>"><?= $row['bank_name'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- BANK -->
                            <div id="bank_fields" class="row mt-3" style="display:none;">

                                <div class="col-md-3">
                                    <label><b>Bank Name</b></label>
                                    <input type="text" name="bank_name" id="bank_name_input" value="<?= $editData['bank_name'] ?? '' ?>" class="form-control">
                                </div>

                                <div class="col-md-3">
                                    <label><b>Account No.</b></label>
                                    <input type="text" name="bank_account" id="bank_account_input" value="<?= $editData['bank_account'] ?? '' ?>" class="form-control">
                                </div>

                                <div class="col-md-3">
                                    <label><b>IFSC</b></label>
                                    <input type="text" name="ifsc" id="ifsc_input" value="<?= $editData['ifsc'] ?? '' ?>" class="form-control">
                                </div>

                                <div class="col-md-3">
                                    <label><b>Payment Type</b></label>
                                    <select name="payment_type" class="form-select">
                                        <option value="NEFT" <?= (isset($editData['payment_type']) && $editData['payment_type'] == 'NEFT') ? 'selected' : '' ?>>NEFT</option>
                                        <option value="RTGS" <?= (isset($editData['payment_type']) && $editData['payment_type'] == 'RTGS') ? 'selected' : '' ?>>RTGS</option>
                                        <option value="IMPS" <?= (isset($editData['payment_type']) && $editData['payment_type'] == 'IMPS') ? 'selected' : '' ?>>IMPS</option>
                                        <option value="UPI" <?= (isset($editData['payment_type']) && $editData['payment_type'] == 'UPI') ? 'selected' : '' ?>>UPI</option>
                                    </select>
                                </div>

                                <div class="col-md-3 mt-3">
                                    <label><b>Transaction No.</b></label>
                                    <input type="text" name="transaction_no" value="<?= $editData['transaction_no'] ?? '' ?>" class="form-control">
                                </div>

                                <div class="form-group col-md-3 mt-3">
                                    <label><b>Select Sender's Bank:</b></label>

                                    <select name="sender_bank" id="s_bank" class="form-control bank-transfer-field">
                                        <option value="">Select Bank</option>

                                        <?php
                                        $member_id = 'JV000001'; // 🔥 yaha apna dynamic member id daalo

                                        $stmt = $pdo->prepare("
            SELECT DISTINCT bank_name 
            FROM tbl_bank_details 
            WHERE member_id = ? 
            ORDER BY id DESC
        ");
                                        $stmt->execute([$member_id]);
                                        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        foreach ($customers as $row):
                                            $bankName = htmlspecialchars($row['bank_name']);
                                        ?>
                                            <option value="<?= $bankName ?>"
                                                <?= (isset($editData['sender_bank']) && $editData['sender_bank'] == $row['bank_name']) ? 'selected' : '' ?>>
                                                <?= $bankName ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>



                            </div>




                            <div class="mt-3">
                                <label><b>Remarks<span class="text-danger">*</span></b></label>
                                <textarea id="remarks_input" name="remarks" class="form-control" required><?= $editData['remarks'] ?? '' ?></textarea>
                                <small id="word_count_msg" class="text-danger fw-bold">Words: 0 / 300</small>
                            </div>

                            <button name="save" class="btn btn-primary mt-3">Save</button>
                        </form>
                    </div>
                    <hr>

                    <div class="card shadow p-4 col-11 overflow-auto">
                        <div class="page-title">Debit Voucher List</div>

                        <table id="example" class="table table-bordered ">
                            <thead>
                                <tr>
                                    <th>Sr No.</th>
                                    <th>Action</th>
                                    <th>Available</th> <!-- Naya Column Add Kiya -->
                                    <th>DV No</th>
                                    <th>Head Of Account</th>
                                    <th>Date</th>
                                    <th>Paid To</th>
                                    <th>Amount</th>
                                    <th>Advance Cut</th>
                                    <th>Payment Mode</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- 🔥 SSP will populate this tbody 🔥 -->
                            </tbody>
                        </table>


                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1" aria-labelledby="actionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalLabel">Choose Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center d-grid gap-2">
                    <!-- JS ke through buttons yahan aayenge -->
                    <div id="modal-action-buttons"></div>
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





    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

    <!-- JavaScript for Toggle Action -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Event delegation use kiya hai taaki DataTables ke next page pe bhi ye properly work kare
            document.addEventListener('change', function(e) {
                if (e.target && e.target.classList.contains('available-toggle')) {
                    const rowId = e.target.getAttribute('data-row-id');
                    const printLink = document.getElementById('print-link-' + rowId);

                    // Check karega agar ON hai toh 1, OFF hai toh 0
                    const isAvailable = e.target.checked ? 1 : 0;

                    // Print URL update karega dynamically
                    const baseUrl = "print_dv.php?id=" + rowId;
                    if (printLink) {
                        printLink.href = baseUrl + "&available=" + isAvailable;
                    }
                }
            });
        });
    </script>





    <script>
        $(document).ready(function() {

            // ==========================================
            // 1. SERVER-SIDE DATA-TABLE INITIALIZATION
            // ==========================================
            var table = $('#example').DataTable({
                "processing": true,
                "serverSide": true,
                "ajax": {
                    "url": "",
                    "type": "POST",
                    "data": function(d) {
                        d.action = "fetch_dv_list";
                    }
                },
                "columns": [{
                        "data": "sr_no"
                    },
                    {
                        "data": "action",
                        "orderable": false,
                        "searchable": false
                    },
                    {
                        "data": "available",
                        "orderable": false,
                        "searchable": false
                    },
                    {
                        "data": "dv_no"
                    },
                    {
                        "data": "head_of_account_name"
                    },
                    {
                        "data": "voucher_date"
                    },
                    {
                        "data": "receiver_name"
                    },
                    {
                        "data": "amount"
                    },
                    {
                        "data": "deducted_adv"
                    },
                    {
                        "data": "payment_mode"
                    }
                ],
                "dom": '<"row"<"col-md-6"B><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>',
                "pageLength": 10,
                "buttons": [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    className: 'btn btn-success btn-sm',
                    filename: function() {
                        return "DV's_Details_" + new Date().toLocaleString('default', {
                            month: 'long'
                        }).toLowerCase();
                    },
                    action: function(e, dt, button, config) {
                        // EXCEL EXPORT HACK FOR SERVER-SIDE: Download all pages
                        var self = this;
                        var oldStart = dt.settings()[0]._iDisplayStart;
                        dt.one('preXhr', function(e, s, data) {
                            data.start = 0;
                            data.length = -1; // Request all rows
                            dt.one('preDraw', function(e, settings) {
                                if (button[0].className.indexOf('buttons-excel') >= 0) {
                                    $.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e, dt, button, config);
                                }
                                dt.one('preXhr', function(e, s, data) {
                                    data.start = oldStart;
                                    data.length = 10;
                                });
                                setTimeout(function() {
                                    dt.ajax.reload(null, false);
                                }, 10);
                                return false;
                            });
                        });
                        dt.ajax.reload();
                    }
                }]
            });

            // ==========================================
            // 2. NUMBER TO WORDS FUNCTION
            // ==========================================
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
                if (num >= 10000000) {
                    str += inWords(Math.floor(num / 10000000)) + "Crore ";
                    num %= 10000000;
                }
                if (num >= 100000) {
                    str += inWords(Math.floor(num / 100000)) + "Lakh ";
                    num %= 100000;
                }
                if (num >= 1000) {
                    str += inWords(Math.floor(num / 1000)) + "Thousand ";
                    num %= 1000;
                }
                if (num > 0) {
                    str += inWords(num);
                }
                return str + (str.trim() == "One" ? "Rupee Only" : "Rupees Only");
            }

            // ==========================================
            // 3. UI TOGGLES (LAND DIV, PASSBOOK, ADVANCE SWITCH)
            // ==========================================
            function toggleLandDiv() {
                var paidTo = $('#paid_to_input').val().trim().toUpperCase();
                if (paidTo.startsWith('JV/LO') || paidTo.startsWith('JV/AG')) {
                    $('#land_id_div').removeClass('d-none');
                } else {
                    $('#land_id_div').addClass('d-none');
                    $('#land_id_input').val('');
                }
            }

            // ==========================================
            // 🔥 1. MAIN AJAX & AUTO-TOGGLE LOGIC
            // ==========================================
            function checkLedgerDependencies() {
                let ledgerCode = $('#ledger_input').val().trim();
                let paidTo = $('#paid_to_input').val().trim();
                let vDate = $('input[name="voucher_date"]').val();
                let loanLedgers = ["JV/052/26"];

                if (loanLedgers.includes(ledgerCode) && paidTo !== '') {
                    $('#loan_interest_section').removeClass('d-none');
                    $.ajax({
                        url: '',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'fetch_loan_engine',
                            paid_to: paidTo,
                            v_date: vDate
                        },
                        success: function(res) {
                            if (!res.error) {
                                $('#ui_loan_principal').val(res.total_principal);
                                $('#ui_prev_interest').val(res.total_prev_interest);
                                $('#ui_curr_interest').val(res.total_curr_interest);
                                $('#separate_loans_body').html(res.separate_html);

                                // 🔥 SMART AUTO-TOGGLE: Prev 0 hai to khud Prev OFF, Curr ON karega!
                                if (parseFloat(res.total_prev_interest) === 0) {
                                    $('#pay_prev_toggle').prop('checked', false);
                                    if (parseFloat(res.total_curr_interest) > 0) {
                                        $('#pay_curr_toggle').prop('checked', true);
                                    }
                                } else {
                                    $('#pay_prev_toggle').prop('checked', true);
                                }

                                calculateLoanSplit();
                            }
                        }
                    });
                } else {
                    $('#loan_interest_section').addClass('d-none');
                }
            }

            // ==========================================
            // 🔥 2. SMART TOGGLE BUTTON VALIDATORS
            // ==========================================
            $('#pay_prev_toggle').on('change', function() {
                let prevDue = parseFloat($('#ui_prev_interest').val()) || 0;
                let isCurrOn = $('#pay_curr_toggle').is(':checked');

                if ($(this).is(':checked')) {
                    // Agar Prev 0 hai, aur ON karne ki koshish ki
                    if (prevDue === 0) {
                        alert("⚠️ Previous Interest ₹0.00 hai! Kripya 'Pay Curr Int.' ON karein.");
                        $(this).prop('checked', false);
                    }
                } else {
                    // Agar OFF karne ki koshish ki, lekin Curr ON hai
                    if (isCurrOn && prevDue > 0) {
                        alert("⚠️ Aap Current Interest bina Previous clear kiye nahi pay kar sakte. Pehle Current OFF karein.");
                        $(this).prop('checked', true); // Wapas ON kar do
                    }
                }
                calculateLoanSplit();
            });

            $('#pay_curr_toggle').on('change', function() {
                let prevDue = parseFloat($('#ui_prev_interest').val()) || 0;
                let isPrevOn = $('#pay_prev_toggle').is(':checked');

                if ($(this).is(':checked')) {
                    // Agar Prev Baki hai aur Curr ON kar raha hai
                    if (prevDue > 0 && !isPrevOn) {
                        alert("⚠️ Please turn ON 'Pay Prev Int.' first to clear previous dues!");
                        $(this).prop('checked', false); // Wapas OFF kar do
                    }
                }
                calculateLoanSplit();
            });

            $('#pay_principal_toggle, #amount').on('input change', function() {
                calculateLoanSplit();
            });

            // ==========================================
            // 🔥 3. LIVE CALCULATION SPLIT
            // ==========================================
            function calculateLoanSplit() {
                if ($('#loan_interest_section').hasClass('d-none')) return;

                let totalPaid = parseFloat($('#amount').val()) || 0;
                let prevDue = parseFloat($('#ui_prev_interest').val()) || 0;
                let currDue = parseFloat($('#ui_curr_interest').val()) || 0;

                let isPrevOn = $('#pay_prev_toggle').is(':checked');
                let isCurrOn = $('#pay_curr_toggle').is(':checked');
                let isPrinOn = $('#pay_principal_toggle').is(':checked');

                let paidPrev = 0,
                    paidCurr = 0,
                    paidPrin = 0;
                let remaining = totalPaid;

                if (isPrevOn && prevDue > 0) {
                    paidPrev = Math.min(remaining, prevDue);
                    remaining -= paidPrev;
                }
                if (isCurrOn && currDue > 0) {
                    paidCurr = Math.min(remaining, currDue);
                    remaining -= paidCurr;
                }
                if (isPrinOn) {
                    paidPrin = remaining;
                    remaining = 0; // Baaki sab principal me chala jayega
                }

                $('#display_split_prev').text("₹" + paidPrev.toFixed(2));
                $('#display_split_curr').text("₹" + paidCurr.toFixed(2));
                $('#display_split_principal').text("₹" + paidPrin.toFixed(2));

                $('#calc_paid_prev').val(paidPrev.toFixed(2));
                $('#calc_paid_curr').val(paidCurr.toFixed(2));
                $('#calc_paid_principal').val(paidPrin.toFixed(2));
            }

            // ==========================================
            // 🔥 4. STRICT FORM SUBMIT GUARD
            // ==========================================
            $('form').on('submit', function(e) {
                let ledgerCode = $('#ledger_input').val().trim();
                let loanLedgers = ["JV/097/26", "JV/102/26", "JV/066/26", "JV/067/26", "JV/083/26", "JV/112/26", "JV/093/26"];

                if (loanLedgers.includes(ledgerCode) && !$('#loan_interest_section').hasClass('d-none')) {

                    let totalPaid = parseFloat($('#amount').val()) || 0;
                    let allocated = (parseFloat($('#calc_paid_prev').val()) || 0) +
                        (parseFloat($('#calc_paid_curr').val()) || 0) +
                        (parseFloat($('#calc_paid_principal').val()) || 0);

                    // Margin of 0.05 for floating point inaccuracies
                    if (Math.abs(totalPaid - allocated) > 0.05) {
                        let unallocated = (totalPaid - allocated).toFixed(2);
                        alert("⚠️ AMOUNT MISMATCH: Aapne ₹" + totalPaid + " dale hain, lekin toggles ke hisaab se sirf ₹" + allocated.toFixed(2) + " allocate ho raha hai. \n\nBacha hua amount (₹" + unallocated + ") add karne ke liye kripya sahi toggle ('Pay Curr Int.' ya 'Pay Principal') ON karein!");
                        e.preventDefault(); // Save block kar dega
                        return false;
                    }
                }
            });
            // ==========================================
            // TOGGLE SEPARATE LOAN VIEW
            // ==========================================
            $('#separate_loans_toggle').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.separate-loan-row').removeClass('d-none');
                } else {
                    $('.separate-loan-row').addClass('d-none');
                }
            });
            // ==========================================
            // 4. PAYMENT MODE & BANK DETAILS
            // ==========================================
            function handlePaymentModeChange(isManualChange = false) {
                let mode = $('#payment_mode').val();
                let memberId = $('#paid_to_input').val().trim();

                if (mode === 'Cheque') {
                    $('#cheque_fields').show();
                    $('#bank_fields').hide();
                } else if (mode === 'Bank Transfer') {
                    $('#bank_fields').show();
                    $('#cheque_fields').hide();

                    if (isManualChange) {
                        $('#bank_name_input').val('');
                        $('#bank_account_input').val('');
                        $('#ifsc_input').val('');
                    }

                    if (memberId !== '') {
                        $.ajax({
                            url: '',
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                action: 'fetch_bank',
                                member_id: memberId
                            },
                            success: function(response) {
                                if (response && response.bank_name) {
                                    if ($('#bank_name_input').val() === '') {
                                        $('#bank_name_input').val(response.bank_name);
                                        $('#bank_account_input').val(response.account_no);
                                        $('#ifsc_input').val(response.ifsc_code);
                                    }
                                }
                            }
                        });
                    }
                } else {
                    $('#cheque_fields').hide();
                    $('#bank_fields').hide();
                }
            }

            // ==========================================
            // 5. ADVANCE CALCULATION ENGINE
            // ==========================================
            function fetchAdvanceDetails() {
                let paidTo = $('#paid_to_input').val().trim();
                let ledger = $('#ledger_input').val().trim();
                let current_dv_id = $('input[name="id"]').val();

                if (paidTo !== '' && (ledger === 'JV/014/26' || ledger === 'JV/COM/07')) {

                    $.ajax({
                        url: '',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'fetch_unpaid_advance',
                            paid_to: paidTo,
                            dv_id: current_dv_id
                        },
                        success: function(response) {
                            let leftAdv = parseFloat(response.left_advance) || 0;
                            let existingCut = parseFloat($('#pay_advance').val()) || 0;

                            if (!response.error && (leftAdv > 0 || existingCut > 0)) {
                                $('#advance_adjustment_section').removeClass('d-none');

                                $('#ui_total_adv').val(response.total_advance);
                                $('#ui_paid_adv').val(response.paid_advance);
                                $('#ui_left_adv').val(response.left_advance);
                                calculateFinalAmounts();
                            } else {
                                $('#advance_adjustment_section').addClass('d-none');
                                if (!current_dv_id) {
                                    $('#pay_advance').val(0);
                                }
                                calculateFinalAmounts();
                            }
                        }
                    });
                } else {
                    $('#advance_adjustment_section').addClass('d-none');
                    if (!current_dv_id) {
                        $('#pay_advance').val(0);
                    }
                    calculateFinalAmounts();
                }
            }

            function calculateFinalAmounts() {
                let baseCommAmount = parseFloat($('#amount').val()) || 0;
                let cutAdvAmount = parseFloat($('#pay_advance').val()) || 0;
                let originalLeftAdv = parseFloat($('#ui_left_adv').val()) || 0;
                let current_dv_id = $('input[name="id"]').val();

                let maxAllowedAdvCut = originalLeftAdv;

                if (cutAdvAmount > maxAllowedAdvCut && !current_dv_id) {
                    alert("Advance Cut cannot be greater than Left Advance Balance!");
                    cutAdvAmount = maxAllowedAdvCut;
                    $('#pay_advance').val(maxAllowedAdvCut.toFixed(2));
                }
                if (cutAdvAmount > baseCommAmount && baseCommAmount > 0) {
                    alert("Advance Cut cannot be greater than Commission Amount!");
                    cutAdvAmount = baseCommAmount;
                    $('#pay_advance').val(baseCommAmount.toFixed(2));
                }

                let finalDvAmount = baseCommAmount - cutAdvAmount;
                let total_adv = parseFloat($('#ui_total_adv').val()) || 0;
                let paid_adv_db = parseFloat($('#ui_paid_adv').val()) || 0;
                let newLeftAdv = total_adv - paid_adv_db - cutAdvAmount;

                $('#display_comm_amt').text(baseCommAmount.toFixed(2));
                $('#display_cut_adv').text(cutAdvAmount.toFixed(2));
                $('#display_final_dv_amt').text(finalDvAmount.toFixed(2));
                $('#final_dv_amount_hidden').val(finalDvAmount);
                $('#display_new_left_adv').text(Math.max(0, newLeftAdv).toFixed(2));

                if (finalDvAmount > 0) {
                    $('#amount_words').val(numberToWords(finalDvAmount));
                } else if (baseCommAmount > 0) {
                    $('#amount_words').val(numberToWords(baseCommAmount));
                } else {
                    $('#amount_words').val('');
                }
            }

            // ==========================================
            // 6. OTHER UTILITIES (Salary & DV Check)
            // ==========================================
            function fetchUnpaidSalary() {
                let paid_to = $('#paid_to_input').val();
                let ledger = $('#ledger_input').val();
                if (paid_to !== '' && ledger !== '') {
                    $.ajax({
                        url: '',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'fetch_unpaid_salary',
                            paid_to: paid_to,
                            ledger: ledger
                        },
                        success: function(response) {
                            if (response.paid_salary) $('#amount').val(response.paid_salary).trigger('input');
                        }
                    });
                }
            }

            $('#dv_no').on('input', function() {
                let dvNo = $(this).val().trim();
                if (dvNo === '') {
                    $('#dv_msg').html('');
                    return;
                }
                $.ajax({
                    url: '',
                    type: 'POST',
                    data: {
                        action: 'check_dv_no',
                        dv_no: dvNo
                    },
                    success: function(res) {
                        if (res === 'exists') $('#dv_msg').html('<span style="color:red;">❌ Not Available</span>');
                        else $('#dv_msg').html('<span style="color:green;">✅ Available</span>');
                    }
                });
            });

            // ==========================================
            // 7. MASTER EVENT LISTENERS
            // ==========================================

            // Jab Ledger Change ho
            $('#ledger_input').on('input change', function() {
                let input = this.value;
                let found = false;
                $('#ledgerList option').each(function() {
                    if (this.value === input) {
                        $('#ledger_code').val(this.dataset.code);
                        found = true;
                    }
                });
                if (!found) $('#ledger_code').val("");

                checkLedgerDependencies();
                fetchUnpaidSalary();
                fetchAdvanceDetails();
            });

            // Jab Member Change ho
            $('#paid_to_input').on('input change', function() {
                toggleLandDiv();
                fetchUnpaidSalary();
                fetchAdvanceDetails();
                // 🔥 NAYI LINE: Person select hone par bhi Loan Box check karega 🔥
                checkLedgerDependencies();
                if ($('#payment_mode').val() === 'Bank Transfer') {
                    handlePaymentModeChange(true); // Purana bank details clear karke naya layega
                }
            });

            // Payment Mode Change
            $('#payment_mode').on('change', function() {
                handlePaymentModeChange(true);
            });

            // Amount & Advance Cut Input
            $('#amount, #pay_advance').on('input keyup', calculateFinalAmounts);


            // ==========================================
            // 8. ON PAGE LOAD (Specially for EDIT MODE)
            // ==========================================
            toggleLandDiv();
            checkLedgerDependencies();
            handlePaymentModeChange(false); // False means purana Edit kiya hua data clear mat karo
            fetchAdvanceDetails();


            // ==========================================
            // 🔥 COMPANY LOAN (TBL_LOAN) AJAX & CALCULATION
            // ==========================================
            function checkCompanyLoan() {
                let ledgerCode = $('#ledger_input').val().trim();
                let paidTo = $('#paid_to_input').val().trim();
                let vDate = $('input[name="voucher_date"]').val();

                if (ledgerCode !== '' && paidTo !== '') {
                    $.ajax({
                        url: '',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'fetch_company_loan_engine',
                            paid_to: paidTo,
                            ledger_code: ledgerCode,
                            v_date: vDate
                        },
                        success: function(res) {
                         if (res.status === 'success') {
    $('#company_loan_section').removeClass('d-none');
    $('#cl_total_principal').val(res.total_principal);
    $('#cl_total_interest').val(res.total_interest);
    $('#cl_prev_int_hidden').val(res.total_prev_interest);
    $('#cl_curr_int_hidden').val(res.total_curr_interest);
    $('#cl_loan_id_hidden').val(res.loan_id);
    // Live display reset karo naye person/ledger par
    $('#cl_principal_live').text('₹' + parseFloat(res.total_principal).toFixed(2));
    $('#cl_pay_principal').val(0);
} else {
    $('#company_loan_section').addClass('d-none');
    $('#cl_pay_principal').val(0);
    $('#cl_principal_live').text('₹0.00');
}
                        }
                    });
                } else {
                    $('#company_loan_section').addClass('d-none');
                }
            }

         // Amount field type karne par → Pay Principal autofill + live principal ghata ke dikhao
$('#amount').on('input', function() {
    if ($('#company_loan_section').hasClass('d-none')) return;

    let amtTyped    = parseFloat($(this).val()) || 0;
    let activePrin  = parseFloat($('#cl_total_principal').val()) || 0;

    // Pay Principal = jo bhi amount daala (max tak active principal tak)
    let payPrin = Math.min(amtTyped, activePrin);
    $('#cl_pay_principal').val(payPrin.toFixed(2));

    // Live: Active Principal ghata ke dikhao
    let remaining = activePrin - payPrin;
    $('#cl_principal_live').text('₹' + remaining.toFixed(2));

    // Amount words update
    if (amtTyped > 0) {
        $('#amount_words').val(numberToWords(amtTyped));
    }
});

// Pay Principal manually change karne par bhi live update
$('#cl_pay_principal').on('input', function() {
    let activePrin = parseFloat($('#cl_total_principal').val()) || 0;
    let payPrin    = parseFloat($(this).val()) || 0;

    // Max check
    if (payPrin > activePrin) {
        payPrin = activePrin;
        $(this).val(payPrin.toFixed(2));
    }

    let remaining = activePrin - payPrin;
    $('#cl_principal_live').text('₹' + remaining.toFixed(2));
});

            // Update trigger in existing listeners
            $('#ledger_input, #paid_to_input').on('input change', function() {
                checkCompanyLoan(); // Isko add karein jahan ledger ya member change hota hai
            });






            // ==========================================
            // 🔥 REMARKS 300 CHARACTERS (ALPHABETS) VALIDATION
            // ==========================================
            $('#remarks_input').on('input', function() {
                let text = $(this).val();
                let charCount = text.length; // Ab hum words nahi, direct alphabets/characters gin rahe hain

                // Live count dikhana
                $('#word_count_msg').text('Characters: ' + charCount + ' / 300');

                // 300 poore hone par color green karna
                if (charCount >= 300) {
                    $('#word_count_msg').removeClass('text-danger').addClass('text-success');
                } else {
                    $('#word_count_msg').removeClass('text-success').addClass('text-danger');
                }
            });

            // Form Submit rokne ka logic
            $('#dv_entry_form').on('submit', function(e) {
                let text = $('#remarks_input').val();
                let charCount = text.length;

                if (charCount < 300) {
                    alert('⚠️ ALERT: Narration (Remarks) mein kam se kam 300 alphabets/characters likhna mandatory hai!\n\nAbhi aapne sirf ' + charCount + ' characters likhe hain.');
                    $('#remarks_input').focus();
                    e.preventDefault(); // Ye form ko save hone se rok dega
                    return false;
                }
            });

            // Edit ke time par pehle se likhe characters count karne ke liye trigger
            $('#remarks_input').trigger('input');

        });
    </script>

    <script>
       function openActionModal(id, status, perms) {
    let actionHtml = '';
    if (status === 'cancel') {
        if (perms.print)  actionHtml += `<a href="print_dv.php?id=${id}&available=1" target="_blank" class="btn btn-success w-100 mb-2">Print</a>`;
        actionHtml += `<a href="?restore_id=${id}" class="btn btn-primary w-100" onclick="return confirm('Restore?')">Restore</a>`;
    } else {
        if (perms.edit)    actionHtml += `<a href="?edit=${id}" class="btn btn-warning w-100 mb-2">Edit</a>`;
        if (perms.delete)  actionHtml += `<a href="?delete=${id}" class="btn btn-danger w-100 mb-2" onclick="return confirm('Delete?')">Delete</a>`;
        if (perms.cancel)  actionHtml += `<a href="?cancel_id=${id}" class="btn btn-secondary w-100 mb-2" onclick="return confirm('Cancel?')">Cancel</a>`;
        if (perms.print)   actionHtml += `<a href="print_dv.php?id=${id}&available=1" target="_blank" class="btn btn-success w-100">Print</a>`;
        if (perms.request) actionHtml += `<a href="request_dv.php?id=${id}" class="btn btn-info w-100 mt-2">Request</a>`;
        
        // Agar koi bhi permission nahi
        if (actionHtml === '') actionHtml = '<p class="text-danger">Koi action allowed nahi hai.</p>';
    }
    $('#modal-action-buttons').html(actionHtml);
    $('#actionModal').modal('show');
}
    </script>
</body>

</html>