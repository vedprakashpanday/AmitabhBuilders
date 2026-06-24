<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once "connectdb.php";

// Fetch Head of Account (Ledgers containing "interest") - Case Insensitive
$stmtLedger = $pdo->query("SELECT ledger_code, ledger_name FROM tbl_ledger WHERE LOWER(ledger_name) LIKE '%interest%' ORDER BY ledger_name ASC");
$interestLedgers = $stmtLedger->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 1. AJAX: Fetch Person Details for Auto-fill
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_person_details') {
    $person_id = trim($_POST['person_id']);
    $data = [];
    try {
        if (strpos($person_id, 'CUST') === 0) {
            $stmt = $pdo->prepare("SELECT customer_name as name, so_do_wo as so_do, customer_mobile as mobile, dob, aadhar_number, pan_number, nominee_name, nominee_so_do_wo as nom_so_do, nominee_dob, nominee_aadhar, nominee_pan, nominee_mobile, nominee_address, nominee_relation, address, district, pincode, state, nominee_district, nominee_pincode, gender, marital_status FROM customer_details WHERE customer_id = ? LIMIT 1");
        } elseif (strpos($person_id, 'ABM') === 0) {
            $stmt = $pdo->prepare("SELECT m_name as name, so_do_name as so_do, m_num as mobile, date_of_birth as dob, aadhar_number, pan_number, nominee_fullname as nominee_name, nominee_father_name as nom_so_do, nominee_date_of_birth as nominee_dob, nominee_aadhar_no as nominee_aadhar, nominee_pan_no as nominee_pan, nominee_contact as nominee_mobile, nominee_communication as nominee_address, nominee_relationship as nominee_relation, address, district_name as district, pincode, state_name as state, nominee_district, nominee_pincode, gender, marital_status FROM tbl_regist WHERE mem_sid = ? LIMIT 1");
        } elseif (strpos($person_id, 'ABD/JV/IP') === 0) {
            $stmt = $pdo->prepare("SELECT person_name as name, so_do_wo as so_do, person_num as mobile, dob, aadhar_number, pan_number, nominee_name, nominee_so_do_wo as nom_so_do, nominee_dob, nominee_aadhar, nominee_pan, nominee_mobile, nominee_address, nominee_relation, address, district, pincode, state, nominee_district, nominee_pincode, gender, marital_status FROM tbl_interest WHERE person_id = ? LIMIT 1");
        }
        if (isset($stmt)) {
            $stmt->execute([$person_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        echo json_encode($data ?: ['error' => 'Not found']);
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 1.5 AJAX: Fetch Bank Details for Payment Mode
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'fetch_bank_details') {
    $person_id = trim($_POST['person_id']);
    try {
        $stmt = $pdo->prepare("SELECT bank_name, account_no FROM tbl_bank_details WHERE member_id = ? LIMIT 1");
        $stmt->execute([$person_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'bank_name' => $data['bank_name'] ?? '',
            'account_no' => $data['account_no'] ?? ''
        ]);
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 2. AJAX: Load Custom Summary Table (10 items per page)
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'load_summary_table') {
    $page = (int)$_POST['page'] > 0 ? (int)$_POST['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    $search = trim($_POST['search'] ?? '');

    $where = "1=1";
    $params = [];
    if (!empty($search)) {
        $where .= " AND (person_id LIKE ? OR person_name LIKE ? OR person_num LIKE ?)";
        $params = ["%$search%", "%$search%", "%$search%"];
    }

    try {
        // Count total distinct persons for pagination
        $countStmt = $pdo->prepare("SELECT COUNT(DISTINCT person_id) FROM tbl_interest WHERE $where");
        $countStmt->execute($params);
        $totalRecords = $countStmt->fetchColumn();
        $totalPages = ceil($totalRecords / $limit);

        // Fetch grouped data
        $sql = "SELECT person_id, MAX(person_name) as person_name, MAX(person_num) as person_num, 
                COUNT(id) as total_loans, 
                SUM(net_principal_amount) as total_sanctioned, 
                SUM(principal_amount) as total_left 
                FROM tbl_interest 
                WHERE $where 
                GROUP BY person_id 
                ORDER BY MAX(id) DESC 
                LIMIT $offset, $limit";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $html = "";
        if (count($rows) > 0) {
            foreach ($rows as $row) {
                $html .= "<tr class='parent-row' data-person='{$row['person_id']}'>";
                $html .= "<td class='text-center'><button class='btn btn-sm btn-primary expand-btn fw-bold'>+</button></td>";
                $html .= "<td class='fw-bold text-primary'>{$row['person_id']}</td>";
                $html .= "<td>{$row['person_name']}</td>";
                $html .= "<td>{$row['person_num']}</td>";
                $html .= "<td class='text-center'><span class='badge bg-info text-dark'>{$row['total_loans']} Loans</span></td>";
                $html .= "<td class='text-success fw-bold'>₹" . number_format($row['total_sanctioned'], 2) . "</td>";
                $html .= "<td class='text-danger fw-bold'>₹" . number_format($row['total_left'], 2) . "</td>";
                $printBtn = "
                <div class='btn-group'>
                    <button type='button' class='btn btn-sm btn-dark dropdown-toggle text-white py-1 px-2' data-bs-toggle='dropdown' aria-expanded='false'>Print</button>
                    <ul class='dropdown-menu shadow'>
                        <li><a class='dropdown-item' href='print_loan.php?person_id={$row['person_id']}&mobile={$row['person_num']}&type=both' target='_blank'>BOTH</a></li>
                        <li><a class='dropdown-item' href='print_loan.php?person_id={$row['person_id']}&mobile={$row['person_num']}&type=loan' target='_blank'>LOAN</a></li>
                        <li><a class='dropdown-item' href='print_loan.php?person_id={$row['person_id']}&mobile={$row['person_num']}&type=interest' target='_blank'>INTEREST</a></li>
                    </ul>
                </div>";
                $html .= "<td>{$printBtn}</td>";
                $html .= "</tr>";
            }
        } else {
            $html .= "<tr><td colspan='8' class='text-center text-muted'>No records found</td></tr>";
        }

        echo json_encode([
            'html' => $html,
            'totalPages' => $totalPages,
            'currentPage' => $page
        ]);
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 3. AJAX: Load Child Details (Loan + Payment History)
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'load_child_details') {
    $person_id = $_POST['person_id'];

    try {
        // Fetch all loans for this person
        $stmtLoans = $pdo->prepare("SELECT * FROM tbl_interest WHERE person_id = ? ORDER BY id ASC");
        $stmtLoans->execute([$person_id]);
        $loans = $stmtLoans->fetchAll(PDO::FETCH_ASSOC);

        $html = "<div class='p-3 bg-white border border-info rounded shadow-sm m-2'>";
        $html .= "<h6 class='fw-bold text-primary mb-3'>Detailed Loan & Payment History</h6>";

        if (count($loans) > 0) {
            foreach ($loans as $loan) {
                $statusBadge = $loan['interest_status'] == 'active' ? "<span class='badge bg-warning text-dark'>Active</span>" : "<span class='badge bg-success'>Paid</span>";

                $html .= "<div class='card mb-3 border-secondary'>";
                $html .= "<div class='card-header bg-light d-flex justify-content-between align-items-center py-2'>";
                $html .= "<span><b>Loan ID:</b> <span class='text-danger'>{$loan['loan_id']}</span> | <b>Sanctioned:</b> ₹" . number_format($loan['net_principal_amount'], 2) . " | <b>Start Date:</b> " . date('d-m-Y', strtotime($loan['interest_date'])) . " | <b>Rate:</b> {$loan['interest_rate']}%</span>";
                $html .= "<span>Status: $statusBadge</span>";
                $html .= "</div>";

                // Fetch Payment History from tracking table joined with debit_vouchers
                $stmtPayments = $pdo->prepare("
                    SELECT p.dv_no, p.payment_date as voucher_date, p.principal_paid as amount, p.interest_paid as paid_interest, dv.payment_mode 
                    FROM tbl_loan_payments p
                    JOIN debit_vouchers dv ON p.dv_no = dv.dv_no
                    WHERE p.loan_id = ? AND dv.dv_status != 'cancel' 
                    ORDER BY p.payment_date ASC
                ");
                $stmtPayments->execute([$loan['loan_id']]);
                $payments = $stmtPayments->fetchAll(PDO::FETCH_ASSOC);

                $html .= "<div class='card-body p-0'>";
                if (count($payments) > 0) {
                    $html .= "<table class='table table-sm table-bordered mb-0' style='font-size:13px;'>";
                    $html .= "<thead class='table-secondary'><tr><th>DV No</th><th>Payment Date</th><th>Mode</th><th>Principal Deducted</th><th>Interest Paid</th><th>Total Paid</th></tr></thead><tbody>";
                    foreach ($payments as $pay) {
                        $prin_paid = (float)$pay['amount'];
                        $int_paid = (float)$pay['paid_interest'];
                        $total = $prin_paid + $int_paid;

                        $html .= "<tr>";
                        $html .= "<td>{$pay['dv_no']}</td>";
                        $html .= "<td>" . date('d-m-Y', strtotime($pay['voucher_date'])) . "</td>";
                        $html .= "<td>{$pay['payment_mode']}</td>";
                        $html .= "<td class='text-success'>₹" . number_format($prin_paid, 2) . "</td>";
                        $html .= "<td class='text-danger'>₹" . number_format($int_paid, 2) . "</td>";
                        $html .= "<td class='fw-bold'>₹" . number_format($total, 2) . "</td>";
                        $html .= "</tr>";
                    }
                    $html .= "</tbody></table>";
                } else {
                    $html .= "<div class='p-2 text-muted text-center small'>No payment history found for this loan.</div>";
                }
                $html .= "</div></div>";
            }
        } else {
            $html .= "<div class='alert alert-warning'>No loan records found.</div>";
        }
        $html .= "</div>";

        echo $html;
    } catch (PDOException $e) {
        echo "<div class='text-danger'>Error loading details: " . $e->getMessage() . "</div>";
    }
    exit;
}

// ==========================================
// 4. SAVE NEW LOAN LOGIC (Remains exactly same)
// ==========================================
if (isset($_POST['save_loan'])) {
    try {
        $pdo->beginTransaction();

        $person_id = strtoupper(trim($_POST['person_id']));
        if (empty($person_id) || $_POST['is_new_person'] == '1') {
            $stmt = $pdo->query("SELECT person_id FROM tbl_interest WHERE person_id LIKE 'ABD/JV/LP/%' ORDER BY id DESC LIMIT 1");
            $last_lp = $stmt->fetchColumn();
            if ($last_lp) {
                $num = (int)str_replace('ABD/JV/LP/', '', $last_lp);
                $person_id = 'ABD/JV/LP/' . str_pad($num + 1, 2, '0', STR_PAD_LEFT);
            } else {
                $person_id = 'ABD/JV/LP/01';
            }
        }

        $stmt2 = $pdo->query("SELECT loan_id FROM tbl_interest ORDER BY id DESC LIMIT 1");
        $last_lid = $stmt2->fetchColumn();
        if ($last_lid) {
            $num = (int)str_replace('ABD/JV/LID/', '', $last_lid);
            $loan_id = 'ABD/JV/LID/' . str_pad($num + 1, 2, '0', STR_PAD_LEFT);
        } else {
            $loan_id = 'ABD/JV/LID/01';
        }

        $upload_dir = "uploads/loans/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $files = ['aadharcard', 'pancard', 'bankpassbook', 'passport_photo', 'otherdoc', 'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_passport_photo', 'nom_other_doc'];
        $uploaded_paths = [];
        foreach ($files as $file) {
            if (isset($_FILES[$file]) && $_FILES[$file]['error'] == 0) {
                $ext = pathinfo($_FILES[$file]['name'], PATHINFO_EXTENSION);
                $new_name = $loan_id . "_" . $file . "_" . time() . "." . $ext;
                $new_name = str_replace('/', '-', $new_name);
                move_uploaded_file($_FILES[$file]['tmp_name'], $upload_dir . $new_name);
                $uploaded_paths[$file] = $upload_dir . $new_name;
            } else {
                $uploaded_paths[$file] = null;
            }
        }

       $sql = "INSERT INTO tbl_interest (
            loan_id, person_id, person_name, so_do_wo, person_num, dob, aadhar_number, pan_number, 
            address, district, pincode, state, gender, marital_status,
            nominee_name, nominee_so_do_wo, nominee_dob, nominee_aadhar, nominee_pan, nominee_mobile, nominee_address, nominee_relation, nominee_district, nominee_pincode,
            net_principal_amount, principal_amount, interest_rate, interest_date, cut_from, payment_mode, cheque_no, receiver_bank, bank_name, account_no, utr_no, transaction_type, aadharcard, pancard, bankpassbook, passport_photo, otherdoc, 
            nom_aadharcard, nom_pancard, nom_bankpassbook, nom_passport_photo, nom_other_doc
        ) VALUES (
            ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?
        )";

        $stmt3 = $pdo->prepare($sql);
        $stmt3->execute([
            $loan_id,
            $person_id,
            $_POST['person_name'],
            $_POST['so_do_wo'],
            $_POST['person_num'],
            $_POST['dob'] ?: null,
            $_POST['aadhar_number'],
            $_POST['pan_number'],
            $_POST['address'],
            $_POST['district'],
            $_POST['pincode'],
            $_POST['state'],
            $_POST['gender'],
            $_POST['marital_status'],
            $_POST['nominee_name'],
            $_POST['nominee_so_do_wo'],
            $_POST['nominee_dob'] ?: null,
            $_POST['nominee_aadhar'],
            $_POST['nominee_pan'],
            $_POST['nominee_mobile'],
            $_POST['nominee_address'],
            $_POST['nominee_relation'],
            $_POST['nominee_district'],
            $_POST['nominee_pincode'],
            $_POST['principal_amount'],
            $_POST['principal_amount'],
            $_POST['interest_rate'],
            $_POST['interest_date'],
            $_POST['cut_from'],
            $_POST['payment_mode'],
            $_POST['cheque_no'] ?? null,
            $_POST['receiver_bank'] ?? null,
            $_POST['bank_name'] ?? null,
            $_POST['account_no'] ?? null,
            $_POST['utr_no'] ?? null,
            $_POST['transaction_type'] ?? null,
            $uploaded_paths['aadharcard'],
            $uploaded_paths['pancard'],
            $uploaded_paths['bankpassbook'],
            $uploaded_paths['passport_photo'],
            $uploaded_paths['otherdoc'],
            $uploaded_paths['nom_aadharcard'],
            $uploaded_paths['nom_pancard'],
            $uploaded_paths['nom_bankpassbook'],
            $uploaded_paths['nom_passport_photo'],
            $uploaded_paths['nom_other_doc']
        ]);


        // =====================================
// tbl_bank_details INSERT/UPDATE LOGIC
// =====================================
$pb_name   = $_POST['p_bank_name'] ?? '';
$p_acc     = $_POST['p_account_no'] ?? '';
$p_ifsc    = $_POST['p_ifsc_code'] ?? '';
$p_branch  = $_POST['p_branch_name'] ?? '';

if (!empty($person_id) && (!empty($pb_name) || !empty($p_acc))) {
    $chkBank = $pdo->prepare("SELECT id FROM tbl_bank_details WHERE member_id = ?");
    $chkBank->execute([$person_id]);
    
    if ($chkBank->rowCount() > 0) {
        $updBank = $pdo->prepare("UPDATE tbl_bank_details SET bank_name=?, account_no=?, ifsc_code=?, branch=? WHERE member_id=?");
        $updBank->execute([$pb_name, $p_acc, $p_ifsc, $p_branch, $person_id]);
    } else {
        $insBank = $pdo->prepare("INSERT INTO tbl_bank_details (member_id, bank_name, account_no, ifsc_code, branch) VALUES (?, ?, ?, ?, ?)");
        $insBank->execute([$person_id, $pb_name, $p_acc, $p_ifsc, $p_branch]);
    }
}

        $pdo->commit();
        echo "<script>alert('Loan Record Created Successfully!'); window.location.href='loan_interest.php';</script>";
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}


// ==========================================
// 5. FETCH DATA FOR EDIT
// ==========================================
$editData = [];
if (isset($_GET['edit_loan'])) {
    $stmtEdit = $pdo->prepare("SELECT * FROM tbl_interest WHERE id = ?");
    $stmtEdit->execute([$_GET['edit_loan']]);
    $editData = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}

// ==========================================
// 6. UPDATE LOAN LOGIC (WITH FILES)
// ==========================================
if (isset($_POST['update_loan'])) {
    try {
        $update_id = $_POST['edit_id'];
        $loan_id_for_file = $_POST['existing_loan_id'];

        // Purana data fetch karo taaki jo file nayi upload na ho, wo purani wali hi save rahe
        $stmtOld = $pdo->prepare("SELECT * FROM tbl_interest WHERE id = ?");
        $stmtOld->execute([$update_id]);
        $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

        $upload_dir = "uploads/loans/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $files = ['aadharcard', 'pancard', 'bankpassbook', 'passport_photo', 'otherdoc', 'nom_aadharcard', 'nom_pancard', 'nom_bankpassbook', 'nom_passport_photo', 'nom_other_doc'];
        $uploaded_paths = [];

        foreach ($files as $file) {
            // Agar user ne nayi file select ki hai
            if (isset($_FILES[$file]) && $_FILES[$file]['error'] == 0) {
                $ext = pathinfo($_FILES[$file]['name'], PATHINFO_EXTENSION);
                $new_name = str_replace('/', '-', $loan_id_for_file) . "_" . $file . "_" . time() . "." . $ext;
                move_uploaded_file($_FILES[$file]['tmp_name'], $upload_dir . $new_name);
                $uploaded_paths[$file] = $upload_dir . $new_name;
            } else {
                // Nayi file nahi aayi, toh purani file ka path hi wapas daal do
                $uploaded_paths[$file] = $oldData[$file];
            }
        }

        $sql = "UPDATE tbl_interest SET 
            person_name=?, so_do_wo=?, person_num=?, dob=?, aadhar_number=?, pan_number=?, 
            address=?, district=?, pincode=?, state=?, gender=?, marital_status=?,
            nominee_name=?, nominee_so_do_wo=?, nominee_dob=?, nominee_aadhar=?, nominee_pan=?, nominee_mobile=?, nominee_address=?, nominee_relation=?, nominee_district=?, nominee_pincode=?,
            net_principal_amount=?, interest_rate=?, interest_date=?, cut_from=?, payment_mode=?, cheque_no=?, receiver_bank=?, bank_name=?, account_no=?, utr_no=?, transaction_type=?, aadharcard=?, pancard=?, bankpassbook=?, passport_photo=?, otherdoc=?, 
            nom_aadharcard=?, nom_pancard=?, nom_bankpassbook=?, nom_passport_photo=?, nom_other_doc=?
            WHERE id=?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['person_name'],
            $_POST['so_do_wo'],
            $_POST['person_num'],
            $_POST['dob'] ?: null,
            $_POST['aadhar_number'],
            $_POST['pan_number'],
            $_POST['address'],
            $_POST['district'],
            $_POST['pincode'],
            $_POST['state'],
            $_POST['gender'],
            $_POST['marital_status'],
            $_POST['nominee_name'],
            $_POST['nominee_so_do_wo'],
            $_POST['nominee_dob'] ?: null,
            $_POST['nominee_aadhar'],
            $_POST['nominee_pan'],
            $_POST['nominee_mobile'],
            $_POST['nominee_address'],
            $_POST['nominee_relation'],
            $_POST['nominee_district'],
            $_POST['nominee_pincode'],
            $_POST['principal_amount'],
            $_POST['interest_rate'],
            $_POST['interest_date'],
            $_POST['cut_from'],
            $_POST['payment_mode'],
            $_POST['cheque_no'] ?? null,
            $_POST['receiver_bank'] ?? null,
            $_POST['bank_name'] ?? null,
            $_POST['account_no'] ?? null,
            $_POST['utr_no'] ?? null,
            $_POST['transaction_type'] ?? null,
            $uploaded_paths['aadharcard'],
            $uploaded_paths['pancard'],
            $uploaded_paths['bankpassbook'],
            $uploaded_paths['passport_photo'],
            $uploaded_paths['otherdoc'],
            $uploaded_paths['nom_aadharcard'],
            $uploaded_paths['nom_pancard'],
            $uploaded_paths['nom_bankpassbook'],
            $uploaded_paths['nom_passport_photo'],
            $uploaded_paths['nom_other_doc'],
            $update_id
        ]);

        // =====================================
// tbl_bank_details INSERT/UPDATE LOGIC
// =====================================
$pb_name   = $_POST['p_bank_name'] ?? '';
$p_acc     = $_POST['p_account_no'] ?? '';
$p_ifsc    = $_POST['p_ifsc_code'] ?? '';
$p_branch  = $_POST['p_branch_name'] ?? '';

if (!empty($person_id) && (!empty($pb_name) || !empty($p_acc))) {
    $chkBank = $pdo->prepare("SELECT id FROM tbl_bank_details WHERE member_id = ?");
    $chkBank->execute([$person_id]);
    
    if ($chkBank->rowCount() > 0) {
        $updBank = $pdo->prepare("UPDATE tbl_bank_details SET bank_name=?, account_no=?, ifsc_code=?, branch=? WHERE member_id=?");
        $updBank->execute([$pb_name, $p_acc, $p_ifsc, $p_branch, $person_id]);
    } else {
        $insBank = $pdo->prepare("INSERT INTO tbl_bank_details (member_id, bank_name, account_no, ifsc_code, branch) VALUES (?, ?, ?, ?, ?)");
        $insBank->execute([$person_id, $pb_name, $p_acc, $p_ifsc, $p_branch]);
    }
}

        echo "<script>alert('Loan Updated Successfully!'); window.location.href='loan_interest.php';</script>";
        exit;
    } catch (Exception $e) {
        echo "<script>alert('Error Updating: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// ==========================================
// 7. DELETE LOAN LOGIC
// ==========================================
if (isset($_GET['delete_loan'])) {
    try {
        $del_id = $_GET['delete_loan'];

        $stmtChk = $pdo->prepare("SELECT loan_id FROM tbl_interest WHERE id = ?");
        $stmtChk->execute([$del_id]);
        $loan_id_to_del = $stmtChk->fetchColumn();

        $stmtChkPay = $pdo->prepare("SELECT COUNT(*) FROM tbl_loan_payments WHERE loan_id = ?");
        $stmtChkPay->execute([$loan_id_to_del]);

        if ($stmtChkPay->fetchColumn() > 0) {
            echo "<script>alert('Error: You cannot delete this loan because it has payment history in Debit Vouchers. Please cancel those vouchers first.'); window.location.href='loan_interest.php';</script>";
        } else {
            $pdo->prepare("DELETE FROM tbl_interest WHERE id = ?")->execute([$del_id]);
            echo "<script>alert('Loan Deleted Successfully!'); window.location.href='loan_interest.php';</script>";
        }
        exit;
    } catch (Exception $e) {
        echo "<script>alert('Error Deleting: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// ==========================================
// 8. BULK DELETE LOANS & RELATED DATA
// ==========================================
if (isset($_POST['bulk_delete_loans']) && !empty($_POST['selected_loans'])) {
    try {
        $pdo->beginTransaction();

        foreach ($_POST['selected_loans'] as $del_id) {
            // 1. Loan ID pata karein
            $stmtChk = $pdo->prepare("SELECT loan_id FROM tbl_interest WHERE id = ?");
            $stmtChk->execute([$del_id]);
            $loan_id_to_del = $stmtChk->fetchColumn();

            if ($loan_id_to_del) {
                // 2. Is loan ke saare Debit Vouchers dhundhein
                $stmtDv = $pdo->prepare("SELECT DISTINCT dv_no FROM tbl_loan_payments WHERE loan_id = ?");
                $stmtDv->execute([$loan_id_to_del]);
                $related_dvs = $stmtDv->fetchAll(PDO::FETCH_COLUMN);

                foreach ($related_dvs as $dv) {
                    // 3. Main debit_vouchers table se delete
                    $pdo->prepare("DELETE FROM debit_vouchers WHERE dv_no = ?")->execute([$dv]);
                    // 4. Tracking table (tbl_loan_payments) se delete
                    $pdo->prepare("DELETE FROM tbl_loan_payments WHERE dv_no = ?")->execute([$dv]);
                }

                // 5. Aakhri me main Loan Data delete karo
                $pdo->prepare("DELETE FROM tbl_interest WHERE id = ?")->execute([$del_id]);
            }
        }

        $pdo->commit();
        echo "<script>alert('Selected Loans aur unki saari payment history (DVs) successfully delete ho gayi!'); window.location.href='loan_interest.php';</script>";
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<script>alert('Error in Bulk Deletion: " . addslashes($e->getMessage()) . "');</script>";
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Loan & Interest Management</title>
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
        .page-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            background: #f8f9fa;
            padding: 10px;
            border-left: 4px solid #0d6efd;
            margin-top: 20px;
            margin-bottom: 15px;
        }

        .modal-xl {
            max-width: 90%;
        }

        /* Custom Pagination Styles */
        .pagination {
            justify-content: center;
            margin-top: 20px;
        }

        .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .child-row {
            background-color: #fcfcfc;
        }
    </style>
</head>

<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel">
                    <div class="container-fluid mt-4 mb-5">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white py-3">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="page-title">Company Loan & Interest Records</div>
                                    <button type="button" class="btn btn-primary fw-bold" id="openModalBtn">+ Add New Loan</button>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <input type="text" id="searchLoanInput" class="form-control border-info" placeholder="Search by Person ID, Name or Mobile...">
                                    </div>
                                </div>
                            </div>

                            <div class="card-body overflow-auto border-bottom mb-4">
                                <form action="" method="POST" id="bulkDeleteForm">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h3 class="text-primary fw-bold mb-0">All Individual Loans(Loan ID Wise Printing)</h3>
                                        <button type="submit" name="bulk_delete_loans" class="btn btn-danger fw-bold d-none" id="bulkDeleteBtn" onclick="return confirm('WARNING: This action will permanently delete this loan along with all its Debit Vouchers and Payment History. Are you sure you want to continue?')">
                                            Delete Selected
                                        </button>
                                    </div>
                                    <table class="table table-bordered table-striped w-100" id="masterLoansTable">
                                        <thead class="table-info">
                                            <tr>
                                                <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll" style="cursor: pointer;"></th>
                                                <th>Sl. No.</th>
                                                <th>Loan ID</th>
                                                <th>Person</th>
                                                <th>Mobile</th>
                                                <th>Net Principal</th>
                                                <th>Rate</th>
                                                <th>Start Date</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmtAll = $pdo->query("SELECT * FROM tbl_interest ORDER BY id DESC");
                                            $allLoans = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($allLoans as $l) {
                                                $badge = $l['interest_status'] == 'active' ? "<span class='badge bg-warning text-dark'>Active</span>" : "<span class='badge bg-success'>Paid</span>";
                                                echo "<tr>
                                                        <td style='text-align: center;'>
                                                            <input type='checkbox' name='selected_loans[]' value='{$l['id']}' class='row-checkbox' style='cursor: pointer;'>
                                                        </td>
                                                        <td class='sl-no'></td> <td class='fw-bold text-danger'>{$l['loan_id']}</td>
                                                        <td>{$l['person_name']}</td>
                                                        <td>{$l['person_num']}</td>
                                                        <td class='text-success fw-bold'>₹" . number_format($l['net_principal_amount'], 2) . "</td>
                                                        <td>{$l['interest_rate']}%</td>
                                                        <td>" . date('d-m-Y', strtotime($l['interest_date'])) . "</td>
                                                        <td>{$badge}</td>
                                                        <td>
                                                            <a href='?edit_loan={$l['id']}' class='btn btn-sm btn-primary py-1 px-2'>Edit</a>
                                                          <div class='btn-group'>
                                                            <button type='button' class='btn btn-sm btn-dark dropdown-toggle py-1 px-2' data-bs-toggle='dropdown' aria-expanded='false'>Print</button>
                                                            <ul class='dropdown-menu shadow'>
                                                                <li><a class='dropdown-item' href='print_loan.php?person_id={$l['person_id']}&mobile={$l['person_num']}&loan_id={$l['loan_id']}&type=both' target='_blank'>BOTH</a></li>
                                                                <li><a class='dropdown-item' href='print_loan.php?person_id={$l['person_id']}&mobile={$l['person_num']}&loan_id={$l['loan_id']}&type=loan' target='_blank'>LOAN</a></li>
                                                                <li><a class='dropdown-item' href='print_loan.php?person_id={$l['person_id']}&mobile={$l['person_num']}&loan_id={$l['loan_id']}&type=interest' target='_blank'>INTEREST</a></li>
                                                            </ul>
                                                        </div>
                                                        </td>
                                                      </tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </form>
                            </div>



                            <div class="card-body overflow-auto">
                                <h3 class="text-primary fw-bold mb-0">All Persons Loans(Per Person Wise Printing)</h3>
                                <table class="table table-bordered table-hover w-100" id="customLoanTable">
                                    <thead class="table-dark">
                                        <tr>
                                            <th style="width: 50px;"></th>
                                            <th>Person ID</th>
                                            <th>Name</th>
                                            <th>Mobile</th>
                                            <th>Total Loans</th>
                                            <th>Total Sanctioned</th>
                                            <th>Outstanding Balance</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="loanTableBody">
                                    </tbody>
                                </table>

                                <nav aria-label="Page navigation">
                                    <ul class="pagination" id="paginationControls">
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addLoanModal" tabindex="-1" aria-labelledby="addLoanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold text-white" id="addLoanModalLabel">Register New Loan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <form action="" method="POST" enctype="multipart/form-data" id="loanForm">
                        <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
                        <input type="hidden" name="existing_loan_id" value="<?= $editData['loan_id'] ?? '' ?>">

                        <?php
                        $unionQuery = $pdo->query("SELECT customer_id COLLATE utf8mb4_general_ci AS id, customer_name COLLATE utf8mb4_general_ci AS name FROM customer_details UNION ALL SELECT mem_sid COLLATE utf8mb4_general_ci AS id, m_name COLLATE utf8mb4_general_ci AS name FROM tbl_regist UNION ALL SELECT DISTINCT person_id COLLATE utf8mb4_general_ci AS id, person_name COLLATE utf8mb4_general_ci AS name FROM tbl_interest");
                        $persons = $unionQuery->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        <datalist id="personList">
                            <?php foreach ($persons as $p): ?>
                                <option value="<?= htmlspecialchars($p['id']) ?>"><?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach; ?>
                        </datalist>

                        <div class="section-title">1. Loan & Interest Configuration</div>
                        <div class="row g-3 bg-white p-3 border rounded shadow-sm">

                                <div class="col-md-3">
    <label><b>Head of Account <span class="text-danger">*</span></b></label>
    <select name="head_of_account" class="form-select border-primary" required>
        <option value="">-- Select Ledger --</option>
        <?php foreach ($interestLedgers as $ldg): ?>
            <option value="<?= htmlspecialchars($ldg['ledger_code']) ?>"
                <?= (isset($editData['head_of_account']) && $editData['head_of_account'] == $ldg['ledger_code']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($ldg['ledger_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

                            <div class="col-md-3">
                                <label><b>Select Person / Member ID</b></label>
                                <input type="text" id="person_id_input" name="person_id" list="personList" class="form-control border-primary" placeholder="Select or Type New ID" autocomplete="off" value="<?= $editData['person_id'] ?? '' ?>">
                                <small class="text-muted">Leave empty to auto-generate new LP ID</small>
                                <input type="hidden" id="is_new_person" name="is_new_person" value="<?= isset($editData['id']) ? '0' : '1' ?>">
                            </div>
                            <div class="col-md-3">
                                <label><b>Principal Amount (₹) <span class="text-danger">*</span></b></label>
                                <input type="number" step="0.01" name="principal_amount" class="form-control" value="<?= $editData['net_principal_amount'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label><b>Interest Rate (%) <span class="text-danger">*</span></b></label>
                                <input type="number" step="0.01" name="interest_rate" class="form-control" value="<?= $editData['interest_rate'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label><b>Start Date <span class="text-danger">*</span></b></label>
                                <input type="date" name="interest_date" class="form-control" value="<?= $editData['interest_date'] ?? '' ?>" required>
                            </div>
                        </div>

                        <?php
    // Fetch Company's Receiver Banks
    $stmtRb = $pdo->prepare("SELECT DISTINCT bank_name FROM tbl_bank_details WHERE member_id = 'JV000001' ORDER BY id DESC");
    $stmtRb->execute();
    $receiverBanks = $stmtRb->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <datalist id="companyBankList">
        <?php foreach ($receiverBanks as $rb): ?>
            <option value="<?= htmlspecialchars($rb['bank_name']) ?>"></option>
        <?php endforeach; ?>
    </datalist>

   <div class="section-title">1.5 Payment Dispatch Details</div>
<div class="row g-3 bg-white p-3 border rounded shadow-sm">
    <div class="col-md-3">
        <label><b>Payment Mode <span class="text-danger">*</span></b></label>
        <select name="payment_mode" id="payment_mode" class="form-select" required>
            <option value="">-- Select --</option>
            <option value="Cash" <?= (isset($editData['payment_mode']) && $editData['payment_mode'] == 'Cash') ? 'selected' : '' ?>>Cash</option>
            <option value="Cheque" <?= (isset($editData['payment_mode']) && $editData['payment_mode'] == 'Cheque') ? 'selected' : '' ?>>Cheque</option>
            <option value="Bank" <?= (isset($editData['payment_mode']) && $editData['payment_mode'] == 'Bank') ? 'selected' : '' ?>>Bank Transfer</option>
        </select>
    </div>

    <div class="col-md-9 row g-3 d-none" id="cheque_section">
        <div class="col-md-4">
            <label><b>Cheque Number</b></label>
            <input type="text" name="cheque_no" id="cheque_no" class="form-control border-warning" value="<?= $editData['cheque_no'] ?? '' ?>">
        </div>
        <div class="col-md-8">
            <label><b>Company Receiver Bank</b></label>
            <input type="text" name="receiver_bank" id="receiver_bank_cheque" list="companyBankList" class="form-control border-warning" value="<?= $editData['receiver_bank'] ?? '' ?>" placeholder="Select/Type Company Bank">
        </div>
    </div>

    <div class="col-md-9 row g-3 d-none" id="bank_section">
        <div class="col-md-4">
            <label><b>TXN Type</b></label>
            <select name="transaction_type" class="form-select border-info">
                <option value="">Select</option>
                <option value="NEFT" <?= (isset($editData['transaction_type']) && $editData['transaction_type'] == 'NEFT') ? 'selected' : '' ?>>NEFT</option>
                <option value="RTGS" <?= (isset($editData['transaction_type']) && $editData['transaction_type'] == 'RTGS') ? 'selected' : '' ?>>RTGS</option>
                <option value="IMPS" <?= (isset($editData['transaction_type']) && $editData['transaction_type'] == 'IMPS') ? 'selected' : '' ?>>IMPS</option>
                <option value="UPI" <?= (isset($editData['transaction_type']) && $editData['transaction_type'] == 'UPI') ? 'selected' : '' ?>>UPI</option>
            </select>
        </div>
        <div class="col-md-4">
            <label><b>UTR / Txn Number</b></label>
            <input type="text" name="utr_no" class="form-control border-info" value="<?= $editData['utr_no'] ?? '' ?>">
        </div>
        <div class="col-md-4">
            <label><b>Company Receiver Bank</b></label>
            <input type="text" name="receiver_bank" id="receiver_bank_transfer" list="companyBankList" class="form-control border-info" value="<?= $editData['receiver_bank'] ?? '' ?>" placeholder="Select/Type Company Bank">
        </div>
    </div>
</div>

<div class="section-title" id="section_1_7_title" style="display:none;">1.7 Person Bank Details</div>
<div class="row g-3 bg-white p-3 border rounded shadow-sm mb-4 d-none" id="person_bank_section">
    <div class="col-md-3">
        <label><b>Bank Name</b></label>
        <input type="text" name="p_bank_name" id="p_bank_name" class="form-control border-secondary" placeholder="Enter Bank Name">
    </div>
    <div class="col-md-3">
        <label><b>Account Number</b></label>
        <input type="text" name="p_account_no" id="p_account_no" class="form-control border-secondary" placeholder="Enter Account No">
    </div>
    <div class="col-md-3">
        <label><b>IFSC Code</b></label>
        <input type="text" name="p_ifsc_code" id="p_ifsc_code" class="form-control border-secondary" placeholder="Enter IFSC Code">
    </div>
    <div class="col-md-3">
        <label><b>Branch Name</b></label>
        <input type="text" name="p_branch_name" id="p_branch_name" class="form-control border-secondary" placeholder="Enter Branch Name">
    </div>
</div>

                        <div class="section-title">2. Personal Details</div>
                        <div class="row g-3 bg-white p-3 border rounded shadow-sm">
                            <div class="col-md-4">
                                <label><b>Full Name <span class="text-danger">*</span></b></label>
                                <input type="text" id="person_name" name="person_name" class="form-control" value="<?= $editData['person_name'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label><b>S/o, D/o, W/o</b></label>
                                <input type="text" id="so_do_wo" name="so_do_wo" class="form-control" value="<?= $editData['so_do_wo'] ?? '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label><b>Mobile Number <span class="text-danger">*</span></b></label>
                                <input type="text" id="person_num" name="person_num" class="form-control" value="<?= $editData['person_num'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label><b>Date of Birth</b></label>
                                <input type="date" id="dob" name="dob" class="form-control" value="<?= $editData['dob'] ?? '' ?>">
                            </div>
                            <div class="col-md-3">
                                <label><b>Aadhar Number</b></label>
                                <input type="text" id="aadhar_number" name="aadhar_number" class="form-control" value="<?= $editData['aadhar_number'] ?? '' ?>">
                            </div>
                            <div class="col-md-3">
                                <label><b>PAN Number</b></label>
                                <input type="text" id="pan_number" name="pan_number" class="form-control" value="<?= $editData['pan_number'] ?? '' ?>">
                            </div>
                            <div class="col-md-3">
                                <label><b>Gender</b></label>
                                <select id="gender" name="gender" class="form-select">
                                    <option value="">Select</option>
                                    <option value="Male" <?= (isset($editData['gender']) && $editData['gender'] == 'Male') ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= (isset($editData['gender']) && $editData['gender'] == 'Female') ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= (isset($editData['gender']) && $editData['gender'] == 'Other') ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-2">
    <label><b>Marital Status</b></label>
    <select id="marital_status" name="marital_status" class="form-select" onchange="toggleAnniversary(this.value)">
        <option value="">Select</option>
        <option value="Single" <?= (isset($editData['marital_status']) && $editData['marital_status'] == 'Single') ? 'selected' : '' ?>>Single</option>
        <option value="Married" <?= (isset($editData['marital_status']) && $editData['marital_status'] == 'Married') ? 'selected' : '' ?>>Married</option>
    </select>
</div>
<div class="col-md-2 d-none" id="anniversary_div">
    <label><b>Date of Anniversary</b></label>
    <input type="date" id="date_of_anniversary" name="date_of_anniversary" class="form-control" value="<?= $editData['date_of_anniversary'] ?? '' ?>">
</div>
                            <div class="col-md-9">
                                <label><b>Address</b></label>
                                <input type="text" id="address" name="address" class="form-control" value="<?= $editData['address'] ?? '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label><b>District</b></label>
                                <input type="text" id="district" name="district" class="form-control" value="<?= $editData['district'] ?? '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label><b>State</b></label>
                                <input type="text" id="state" name="state" class="form-control" value="<?= $editData['state'] ?? '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label><b>Pincode</b></label>
                                <input type="text" id="pincode" name="pincode" class="form-control" value="<?= $editData['pincode'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="section-title">3. Nominee Details</div>
                        <div class="row g-3 bg-white p-3 border rounded shadow-sm">
                            <div class="col-md-4"><label><b>Nominee Name</b></label><input type="text" id="nominee_name" name="nominee_name" class="form-control" value="<?= $editData['nominee_name'] ?? '' ?>"></div>
                            <div class="col-md-4"><label><b>Nominee S/o, D/o, W/o</b></label><input type="text" id="nominee_so_do_wo" name="nominee_so_do_wo" class="form-control" value="<?= $editData['nominee_so_do_wo'] ?? '' ?>"></div>
                            <div class="col-md-4"><label><b>Relation</b></label><input type="text" id="nominee_relation" name="nominee_relation" class="form-control" value="<?= $editData['nominee_relation'] ?? '' ?>"></div>
                            <div class="col-md-3"><label><b>Nominee DOB</b></label><input type="date" id="nominee_dob" name="nominee_dob" class="form-control" value="<?= $editData['nominee_dob'] ?? '' ?>"></div>
                            <div class="col-md-3"><label><b>Nominee Aadhar</b></label><input type="text" id="nominee_aadhar" name="nominee_aadhar" class="form-control" value="<?= $editData['nominee_aadhar'] ?? '' ?>"></div>
                            <div class="col-md-3"><label><b>Nominee PAN</b></label><input type="text" id="nominee_pan" name="nominee_pan" class="form-control" value="<?= $editData['nominee_pan'] ?? '' ?>"></div>
                            <div class="col-md-3"><label><b>Nominee Mobile</b></label><input type="text" id="nominee_mobile" name="nominee_mobile" class="form-control" value="<?= $editData['nominee_mobile'] ?? '' ?>"></div>
                            <div class="col-md-6"><label><b>Nominee Address</b></label><input type="text" id="nominee_address" name="nominee_address" class="form-control" value="<?= $editData['nominee_address'] ?? '' ?>"></div>
                            <div class="col-md-3"><label><b>Nominee District</b></label><input type="text" id="nominee_district" name="nominee_district" class="form-control" value="<?= $editData['nominee_district'] ?? '' ?>"></div>
                            <div class="col-md-3"><label><b>Nominee Pincode</b></label><input type="text" id="nominee_pincode" name="nominee_pincode" class="form-control" value="<?= $editData['nominee_pincode'] ?? '' ?>"></div>
                        </div>

                        <div class="section-title">4. Documents Upload</div>
                        <div class="row g-3 bg-white p-3 border rounded shadow-sm">
                            <div class="col-md-4">
                                <label><b>Aadhar Card</b></label>
                                <input type="file" name="aadharcard" class="form-control form-control-sm">
                                <?php if (!empty($editData['aadharcard'])): ?> <a href="<?= $editData['aadharcard'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Aadhar</a> <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label><b>PAN Card</b></label>
                                <input type="file" name="pancard" class="form-control form-control-sm">
                                <?php if (!empty($editData['pancard'])): ?> <a href="<?= $editData['pancard'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View PAN</a> <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label><b>Bank Passbook</b></label>
                                <input type="file" name="bankpassbook" class="form-control form-control-sm">
                                <?php if (!empty($editData['bankpassbook'])): ?> <a href="<?= $editData['bankpassbook'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Passbook</a> <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label><b>Passport Photo</b></label>
                                <input type="file" name="passport_photo" class="form-control form-control-sm">
                                <?php if (!empty($editData['passport_photo'])): ?> <a href="<?= $editData['passport_photo'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Photo</a> <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <label><b>Other Document</b></label>
                                <input type="file" name="otherdoc" class="form-control form-control-sm">
                                <?php if (!empty($editData['otherdoc'])): ?> <a href="<?= $editData['otherdoc'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Doc</a> <?php endif; ?>
                            </div>

                            <div class="col-md-12 mt-4">
                                <h6 class="fw-bold text-primary">Nominee Documents</h6>
                            </div>

                            <div class="col-md-4">
                                <label><b>Nominee Aadhar Card</b></label>
                                <input type="file" name="nom_aadharcard" class="form-control form-control-sm">
                                <?php if (!empty($editData['nom_aadharcard'])): ?> <a href="<?= $editData['nom_aadharcard'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Nominee Aadhar</a> <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label><b>Nominee PAN Card</b></label>
                                <input type="file" name="nom_pancard" class="form-control form-control-sm">
                                <?php if (!empty($editData['nom_pancard'])): ?> <a href="<?= $editData['nom_pancard'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Nominee PAN</a> <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label><b>Nominee Bank Passbook</b></label>
                                <input type="file" name="nom_bankpassbook" class="form-control form-control-sm">
                                <?php if (!empty($editData['nom_bankpassbook'])): ?> <a href="<?= $editData['nom_bankpassbook'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Nominee Passbook</a> <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label><b>Nominee Passport Photo</b></label>
                                <input type="file" name="nom_passport_photo" class="form-control form-control-sm">
                                <?php if (!empty($editData['nom_passport_photo'])): ?> <a href="<?= $editData['nom_passport_photo'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Nominee Photo</a> <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <label><b>Nominee Other Document</b></label>
                                <input type="file" name="nom_other_doc" class="form-control form-control-sm">
                                <?php if (!empty($editData['nom_other_doc'])): ?> <a href="<?= $editData['nom_other_doc'] ?>" target="_blank" class="badge bg-info mt-1 text-decoration-none">View Nominee Doc</a> <?php endif; ?>
                            </div>
                        </div>

                        <div class="modal-footer px-0 pb-0 mt-4 border-0">
                            <button type="button" class="btn btn-secondary close-modal-btn" data-bs-dismiss="modal">Close</button>
                            <?php if (!empty($editData)): ?>
                                <button type="submit" name="update_loan" class="btn btn-warning fw-bold px-5">Update Loan Record</button>
                            <?php else: ?>
                                <button type="submit" name="save_loan" class="btn btn-primary fw-bold px-5">Save Loan Record</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <a href="#" target="_blank">
        <!-- partial -->
    </a>
    <!-- search box for options-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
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
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script>
        var $jq = jQuery.noConflict(true);

function toggleAnniversary(val) {
    if (val === 'Married') {
        $jq('#anniversary_div').removeClass('d-none');
    } else {
        $jq('#anniversary_div').addClass('d-none');
        $jq('#date_of_anniversary').val('');
    }
}

$jq(document).ready(function() {
    let currentStatus = $jq('#marital_status').val();
    toggleAnniversary(currentStatus);

    function fetchBankDetails() {
        let personId = $jq('#person_id_input').val().trim();
        if (personId !== '') {
            $jq.ajax({
                url: '',
                type: 'POST',
                dataType: 'json',
                data: { action: 'fetch_bank_details', person_id: personId },
                success: function(res) {
                    if (res && !res.error) {
                        $jq('#p_bank_name').val(res.bank_name || '');
                        $jq('#p_account_no').val(res.account_no || '');
                        $jq('#p_ifsc_code').val(res.ifsc_code || '');
                        $jq('#p_branch_name').val(res.branch || '');
                    }
                }
            });
        }
    }

    function handlePaymentMode() {
        let mode = $jq('#payment_mode').val();
        if (mode === 'Cheque') {
            $jq('#cheque_section').removeClass('d-none');
            $jq('#bank_section').addClass('d-none');
            $jq('#receiver_bank_cheque').attr('name', 'receiver_bank');
            $jq('#receiver_bank_transfer').removeAttr('name');
            $jq('#person_bank_section').addClass('d-none');
            $jq('#section_1_7_title').hide();
        } else if (mode === 'Bank') {
            $jq('#bank_section').removeClass('d-none');
            $jq('#cheque_section').addClass('d-none');
            $jq('#receiver_bank_transfer').attr('name', 'receiver_bank');
            $jq('#receiver_bank_cheque').removeAttr('name');
            $jq('#person_bank_section').removeClass('d-none');
            $jq('#section_1_7_title').show();
            fetchBankDetails();
        } else {
            $jq('#cheque_section').addClass('d-none');
            $jq('#bank_section').addClass('d-none');
            $jq('#person_bank_section').addClass('d-none');
            $jq('#section_1_7_title').hide();
        }
    }

    $jq('#payment_mode').on('change', handlePaymentMode);
    handlePaymentMode();

            // ==========================================
            // 1. MASTER DATATABLE (Excel, Checkbox, Sl. No.)
            // ==========================================
            var masterTable = $jq('#masterLoansTable').DataTable({
                "pageLength": 10,
                // "dom" layout: Show entries hide kar diya, Excel button lagaya, Search rakha
                "dom": '<"row"<"col-md-6"B><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>',
                "buttons": [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    className: 'btn btn-success fw-bold',
                    title: 'Loan Master Data Export'
                }],
                "order": [
                    [2, "desc"]
                ], // Loan ID ke hisaab se default sort hoga
                "columnDefs": [{
                        "orderable": false,
                        "targets": [0, 1, 9]
                    } // Checkbox, Sl.No., Actions me sorting disable
                ]
            });

            // 🔥 AUTO SL. NO. GENERATOR (Hamesha 1, 2, 3... dikhayega)
            masterTable.on('order.dt search.dt', function() {
                let i = 1;
                masterTable.cells(null, 1, {
                    search: 'applied',
                    order: 'applied'
                }).every(function(cell) {
                    this.data(i++);
                });
            }).draw();

            // 🔥 CHECKBOX & BULK DELETE BUTTON LOGIC
            // Select All Checkbox
            $jq('#selectAll').on('click', function() {
                var rows = masterTable.rows({
                    'search': 'applied'
                }).nodes();
                $jq('input[type="checkbox"].row-checkbox', rows).prop('checked', this.checked);
                toggleBulkDeleteBtn();
            });

            // Individual Checkbox Click
            $jq('#masterLoansTable tbody').on('change', 'input[type="checkbox"].row-checkbox', function() {
                if (!this.checked) {
                    var el = $jq('#selectAll').get(0);
                    if (el && el.checked && ('indeterminate' in el)) {
                        el.indeterminate = true;
                    }
                }
                toggleBulkDeleteBtn();
            });

            // Delete Button Show/Hide
            function toggleBulkDeleteBtn() {
                if ($jq('.row-checkbox:checked').length > 0) {
                    $jq('#bulkDeleteBtn').removeClass('d-none');
                } else {
                    $jq('#bulkDeleteBtn').addClass('d-none');
                }
            }

            // 2. Force Fix for Modal Close Button (Cross and Close button)
            $jq(document).on('click', '.btn-close, .close-modal-btn', function(e) {
                e.preventDefault();
                $jq('#addLoanModal').modal('hide');
            });

            // 3. Auto-Open Modal on Edit Mode
            <?php if (isset($_GET['edit_loan'])): ?>
                $jq('#addLoanModal').modal('show');
                $jq('#is_new_person').val('0');
                // Set person ID input to read-only during edit so they don't break relations
                $jq('#person_id_input').val('<?= $editData['person_id'] ?>').attr('readonly', true);
            <?php endif; ?>


            // Modal Trigger
            $jq(document).on('click', '#openModalBtn', function(e) {
                e.preventDefault();
                $jq('#addLoanModal').modal('show');
            });

            // Autofill logic for form
            $jq('#person_id_input').on('change', function() {
                let val = $jq(this).val().trim();
                let options = $jq('#personList option').map(function() {
                    return this.value;
                }).get();
                if (val !== '' && options.includes(val)) {
                    $jq('#is_new_person').val('0');
                    $jq.ajax({
                        url: '',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'fetch_person_details',
                            person_id: val
                        },
                        success: function(res) {
                            if (!res.error) {
                                $jq('#person_name').val(res.name);
                                $jq('#so_do_wo').val(res.so_do);
                                $jq('#person_num').val(res.mobile);
                                $jq('#dob').val(res.dob);
                                $jq('#aadhar_number').val(res.aadhar_number);
                                $jq('#pan_number').val(res.pan_number);
                                $jq('#gender').val(res.gender);
                                $jq('#marital_status').val(res.marital_status);
                                $jq('#address').val(res.address);
                                $jq('#district').val(res.district);
                                $jq('#state').val(res.state);
                                $jq('#pincode').val(res.pincode);
                                $jq('#nominee_name').val(res.nominee_name);
                                $jq('#nominee_so_do_wo').val(res.nom_so_do);
                                $jq('#nominee_relation').val(res.nominee_relation);
                                $jq('#nominee_dob').val(res.nominee_dob);
                                $jq('#nominee_aadhar').val(res.nominee_aadhar);
                                $jq('#nominee_pan').val(res.nominee_pan);
                                $jq('#nominee_mobile').val(res.nominee_mobile);
                                $jq('#nominee_address').val(res.nominee_address);
                                $jq('#nominee_district').val(res.nominee_district);
                                $jq('#nominee_pincode').val(res.nominee_pincode);
                            }
                        }
                    });
                } else {
                    $jq('#is_new_person').val('1');
                    $jq('#loanForm').find('input[type="text"], input[type="date"], select').not('#person_id_input, [name="principal_amount"], [name="interest_rate"], [name="interest_date"]').val('');
                }
            });

            // ===============================================
            // CUSTOM TABLE PAGINATION & MASTER-DETAIL LOGIC
            // ===============================================
            let currentPage = 1;

            function loadTable(page = 1) {
                let searchVal = $jq('#searchLoanInput').val();
                $jq.ajax({
                    url: '',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'load_summary_table',
                        page: page,
                        search: searchVal
                    },
                    success: function(res) {
                        if (res.error) {
                            alert("Error: " + res.error);
                            return;
                        }
                        $jq('#loanTableBody').html(res.html);
                        renderPagination(res.currentPage, res.totalPages);
                    }
                });
            }

            function renderPagination(current, total) {
                let html = "";
                if (total > 0) {
                    let prevDisabled = current === 1 ? "disabled" : "";
                    html += `<li class="page-item ${prevDisabled}"><a class="page-link" href="#" data-page="${current - 1}">Previous</a></li>`;

                    for (let i = 1; i <= total; i++) {
                        let active = i === current ? "active" : "";
                        html += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                    }

                    let nextDisabled = current === total ? "disabled" : "";
                    html += `<li class="page-item ${nextDisabled}"><a class="page-link" href="#" data-page="${current + 1}">Next</a></li>`;
                }
                $jq('#paginationControls').html(html);
            }

            // Trigger load on Page Change
            $jq(document).on('click', '.page-link', function(e) {
                e.preventDefault();
                let page = $jq(this).data('page');
                if (page) {
                    currentPage = page;
                    loadTable(currentPage);
                }
            });

            // Trigger load on Search Typing (with slight delay)
            let typingTimer;
            $jq('#searchLoanInput').on('keyup', function() {
                clearTimeout(typingTimer);
                typingTimer = setTimeout(function() {
                    currentPage = 1; // Reset to page 1 on new search
                    loadTable(currentPage);
                }, 400);
            });

            // Expand / Collapse Child Row
            $jq(document).on('click', '.expand-btn', function() {
                let btn = $jq(this);
                let tr = btn.closest('tr.parent-row');
                let personId = tr.data('person');

                if (tr.hasClass('expanded')) {
                    // If already expanded, collapse it
                    tr.removeClass('expanded');
                    tr.next('.child-row').remove();
                    btn.text('+');
                    btn.removeClass('btn-danger').addClass('btn-primary');
                } else {
                    // Fetch Details and expand
                    btn.text('...');
                    $jq.ajax({
                        url: '',
                        type: 'POST',
                        data: {
                            action: 'load_child_details',
                            person_id: personId
                        },
                        success: function(htmlResponse) {
                            tr.addClass('expanded');
                            btn.text('-');
                            btn.removeClass('btn-primary').addClass('btn-danger');
                            tr.after(`<tr class='child-row'><td colspan='8'>${htmlResponse}</td></tr>`);
                        }
                    });
                }
            });

            // Initial Load
            loadTable(1);


// ===============================================
        // PAYMENT MODE TOGGLE & BANK AUTO-FILL LOGIC
        // ===============================================
        function handlePaymentMode() {
            let mode = $jq('#payment_mode').val();
            if (mode === 'Cheque') {
                $jq('#cheque_section').removeClass('d-none');
                $jq('#bank_section').addClass('d-none');
                // Ensure only visible receiver_bank gets submitted
                $jq('#receiver_bank_cheque').attr('name', 'receiver_bank');
                $jq('#receiver_bank_transfer').removeAttr('name');
            } else if (mode === 'Bank') {
                $jq('#bank_section').removeClass('d-none');
                $jq('#cheque_section').addClass('d-none');
                // Ensure only visible receiver_bank gets submitted
                $jq('#receiver_bank_transfer').attr('name', 'receiver_bank');
                $jq('#receiver_bank_cheque').removeAttr('name');
                fetchBankDetails();
            } else {
                $jq('#cheque_section').addClass('d-none');
                $jq('#bank_section').addClass('d-none');
            }
        }

        function fetchBankDetails() {
            let personId = $jq('#person_id_input').val().trim();
            if (personId !== '') {
                $jq.ajax({
                    url: '',
                    type: 'POST',
                    dataType: 'json',
                    data: { action: 'fetch_bank_details', person_id: personId },
                    success: function(res) {
                        if (res && !res.error) {
                            if ($jq('#bank_name').val() === '') $jq('#bank_name').val(res.bank_name);
                            if ($jq('#account_no').val() === '') $jq('#account_no').val(res.account_no);
                        }
                    }
                });
            }
        }

        // Event Listeners
        $jq('#payment_mode').on('change', handlePaymentMode);
        
        // Trigger if person changes and Bank is already selected
        $jq('#person_id_input').on('change', function() {
            if ($jq('#payment_mode').val() === 'Bank') {
                $jq('#bank_name').val('');
                $jq('#account_no').val('');
                fetchBankDetails();
            }
        });

        // Initialize on page load (for edit mode)
        handlePaymentMode();

        });
    </script>
</body>

</html>