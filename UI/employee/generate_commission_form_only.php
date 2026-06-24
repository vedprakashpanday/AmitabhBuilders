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


// 1. DATA FETCHING FOR DROPDOWNS
$designations = $pdo->query("SELECT id, designation, commission FROM tbl_commision ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$members = $pdo->query("SELECT mem_sid, m_name, designation FROM tbl_regist WHERE status = 'active' ORDER BY m_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// URL se passbook no pakdo (Jo parent iframe se bheja jayega)
$auto_pb = isset($_GET['auto_pb']) ? trim($_GET['auto_pb']) : '';

// 2. SAVE COMMISSION LOGIC 
if (isset($_POST['save_commission'])) {
    // Readonly element se value nahi aati hamesha, isliye fallback me $auto_pb bhi rakha hai
    $pb_no = trim($_POST['passbook_no'] ?? $auto_pb);

    $desig_from_arr = $_POST['desig_from'] ?? [];
    $desig_to_arr = $_POST['desig_to'] ?? [];
    $member_arr = $_POST['member_id'] ?? [];
    $json_array = [];

    for ($i = 0; $i < count($desig_from_arr); $i++) {
        $from_id = (int)$desig_from_arr[$i];
        $to_id = (int)$desig_to_arr[$i];
        $member = $member_arr[$i];

        if ($from_id > 0 && !empty($member)) {
            if ($to_id <= 0) $to_id = $from_id;
            $min_id = min($from_id, $to_id);
            $max_id = max($from_id, $to_id);

            $stmt_desig = $pdo->prepare("SELECT id, designation, commission FROM tbl_commision WHERE id BETWEEN ? AND ? ORDER BY id ASC");
            $stmt_desig->execute([$min_id, $max_id]);
            $desig_data_list = $stmt_desig->fetchAll(PDO::FETCH_ASSOC);

            foreach ($desig_data_list as $row) {
                $json_array[] = [
                    "pb_no" => $pb_no,
                    "designation" => $row['designation'],
                    "commission" => $row['commission'],
                    "member_id" => $member
                ];
            }
        }
    }

    if (!empty($json_array)) {
        $json_string = json_encode($json_array, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $stmt_insert = $pdo->prepare("INSERT INTO tbl_comission_amount (json_data) VALUES (?)");

        if ($stmt_insert->execute([$json_string])) {
            // 🔥 NAYA: Save hone ke baad Parent window ko signal bhejo taaki wo modal band kare!
            echo "<script>
                    alert('Commission Structure Saved Successfully!'); 
                    window.parent.postMessage('structure_saved', '*');
                  </script>";
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Assign Commission</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">

    <style>
        body {
            background-color: #f4f7f6;
            padding: 20px;
        }

        .readonly-field {
            background-color: #e9ecef !important;
            cursor: not-allowed;
            font-weight: bold;
        }

        /* 🔥 SELECT2 HIDE DISABLED OPTIONS MAGIC 🔥 */
        .select2-container--default .select2-results__option[aria-disabled=true] {
            display: none !important;
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <div class="card shadow p-4 border-0 rounded-3">
            <form method="post" id="commissionForm">
                <div class="row g-3 mb-4 border-bottom pb-4">
                    <div class="col-md-4">
                        <label class="fw-bold small text-secondary">Choose Date</label>
                        <input type="date" name="comm_date" value="<?= date('Y-m-d') ?>" class="form-control border-secondary" required>
                    </div>
                    <div class="col-md-5">
                        <label class="fw-bold small text-danger">Target Passbook Number</label>
                        <input type="text" name="passbook_no" class="form-control border-danger readonly-field text-danger fs-5" value="<?= htmlspecialchars($auto_pb) ?>" readonly required>
                    </div>
                </div>

                <div id="dynamic_rows_container">
                    <div class="row g-3 align-items-end commission-row mb-3 pb-3 border-bottom border-light">
                        <div class="col-md-3">
                            <label class="small fw-bold">Designation From</label>
                            <select name="desig_from[]" class="form-select select2" required>
                                <option value="">Select...</option>
                                <?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['designation']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold">Designation To</label>
                            <select name="desig_to[]" class="form-select select2">
                                <option value="">Select...</option>
                                <?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['designation']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold">Select Member</label>
                            <select name="member_id[]" class="form-select select2" required>
                                <option value="">Search Member...</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= $m['mem_sid'] ?>"><?= htmlspecialchars($m['m_name']) ?> (<?= $m['mem_sid'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2 btn-action-container">
                            <button type="button" class="btn btn-success add-row fw-bold px-3"><i class="mdi mdi-plus fs-5"></i></button>
                        </div>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-12"><button type="submit" name="save_commission" class="btn btn-danger btn-lg w-100 shadow fw-bold">ASSIGN COMMISSION & CLOSE</button></div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });

            // 🔥 MASTER HIERARCHY LOGIC (Designation Dropdowns Ke Liye)
            function enforceHierarchy() {
                let globalMinIndexForFrom = 1;

                $('.commission-row').each(function() {
                    let $row = $(this);
                    let $fromSelect = $row.find('select[name="desig_from[]"]');
                    let $toSelect = $row.find('select[name="desig_to[]"]');

                    // --- 1. Process 'From' Dropdown ---
                    $fromSelect.find('option').each(function(optIndex) {
                        if (optIndex === 0) return;
                        if (optIndex < globalMinIndexForFrom) {
                            $(this).prop('disabled', true);
                        } else {
                            $(this).prop('disabled', false);
                        }
                    });

                    if ($fromSelect.find('option:selected').prop('disabled')) {
                        $fromSelect.val('');
                    }

                    let fromIndex = $fromSelect.find('option:selected').index();

                    // --- 2. Process 'To' Dropdown ---
                    let minForTo = (fromIndex > 0) ? (fromIndex + 1) : globalMinIndexForFrom;

                    $toSelect.find('option').each(function(optIndex) {
                        if (optIndex === 0) return;
                        if (optIndex < minForTo) {
                            $(this).prop('disabled', true);
                        } else {
                            $(this).prop('disabled', false);
                        }
                    });

                    if ($toSelect.find('option:selected').prop('disabled')) {
                        $toSelect.val('');
                    }

                    // --- 3. Setup index for the NEXT ROW ---
                    let toIndex = $toSelect.find('option:selected').index();
                    if (toIndex > 0) {
                        globalMinIndexForFrom = toIndex + 1;
                    } else if (fromIndex > 0) {
                        globalMinIndexForFrom = fromIndex + 1;
                    }

                    // Refresh Select2 UI 
                    if ($fromSelect.hasClass('select2-hidden-accessible')) {
                        $fromSelect.select2('destroy').select2({
                            width: '100%'
                        });
                    }
                    if ($toSelect.hasClass('select2-hidden-accessible')) {
                        $toSelect.select2('destroy').select2({
                            width: '100%'
                        });
                    }
                });
            }

            $(document).on('change', 'select[name="desig_from[]"], select[name="desig_to[]"]', function() {
                enforceHierarchy();
            });

            // INITIAL LOAD CALLS
            enforceHierarchy();

            // 🔥 ADD ROW (+) LOGIC
            $(document).on('click', '.add-row', function() {
                let $lastRow = $('.commission-row').last();
                let lastFrom = $lastRow.find('select[name="desig_from[]"]').val();
                let lastTo = $lastRow.find('select[name="desig_to[]"]').val();

                let effectiveLastVal = lastTo ? lastTo : lastFrom;

                if (!effectiveLastVal) {
                    alert("Please select a Designation in the current row before adding a new one!");
                    return;
                }

                let $masterSelect = $('.commission-row:first').find('select[name="desig_from[]"]');
                let $effectiveOption = $masterSelect.find('option[value="' + effectiveLastVal + '"]');
                let $nextOption = $effectiveOption.next('option[value!=""]');

                let nextFromVal = $nextOption.length ? $nextOption.val() : "";

                if (!nextFromVal) {
                    alert("Top Hierarchy Reached! No more designations available above this.");
                    return;
                }

                let $firstRow = $('.commission-row:first');
                $firstRow.find('.select2').each(function() {
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).select2('destroy');
                    }
                });

                // Clone first row and re-initialize its select2
                let newRow = $firstRow.clone();
                $firstRow.find('.select2').select2({
                    width: '100%'
                });

                // Clear values in cloned row
                newRow.find('select').val('');
                newRow.find('.select2-container').remove();
                newRow.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
                newRow.find('select option').removeAttr('data-select2-id disabled');

                let btnContainer = newRow.find('.btn-action-container');
                btnContainer.html(`<button type="button" class="btn btn-success add-row fw-bold px-3"><i class="mdi mdi-plus fs-5"></i></button>
                               <button type="button" class="btn btn-danger remove-row fw-bold px-3"><i class="mdi mdi-minus fs-5"></i></button>`);

                newRow.find('select[name="desig_from[]"]').val(nextFromVal);

                newRow.hide().appendTo('#dynamic_rows_container').slideDown(200, function() {
                    // Initialize select2 for the newly added row
                    $(this).find('.select2').select2({
                        width: '100%'
                    });
                    enforceHierarchy();
                });
            });

            // 🔥 REMOVE ROW (-) LOGIC
            $(document).on('click', '.remove-row', function() {
                if ($('.commission-row').length > 1) {
                    $(this).closest('.commission-row').slideUp(200, function() {
                        $(this).remove();
                        enforceHierarchy();
                    });
                } else {
                    alert("You must keep at least one row!");
                }
            });
        });
    </script>
</body>

</html>