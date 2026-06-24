<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Admin check
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

// ==========================================
// 1. AJAX BULK DELETE LOGIC
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'bulk_delete') {
    $ids = $_POST['ids'] ?? [];
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM dynamic_sidebar WHERE id IN ($placeholders)");
        if ($stmt->execute($ids)) {
            echo 'success';
        } else {
            echo 'error';
        }
    } else {
        echo 'empty';
    }
    exit();
}

// ==========================================
// 2. Fetch Master Menus
// ==========================================
$masterMenus = [];
try {
    $stmtMenus = $pdo->query("SELECT parent, child, subchild, url FROM master_menus");
    if ($stmtMenus) {
        $masterMenus = $stmtMenus->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
}

// Fetch Already Assigned Parents for JS filtering
$userAssignedParents = [];
try {
    $stmtAssigned = $pdo->query("SELECT assign_id, parent FROM dynamic_sidebar");
    while ($row = $stmtAssigned->fetch(PDO::FETCH_ASSOC)) {
        $userAssignedParents[$row['assign_id']][] = $row['parent'];
    }
} catch (Exception $e) {
}

// ==========================================
// 3. Save & Update Assignment Logic (SMART UPSERT)
// ==========================================
if (isset($_POST['save_menu'])) {

    $assign_ids = $_POST['assign_ids'] ?? [];
    $parents = $_POST['parents'] ?? [];
    $children = $_POST['children'] ?? [];
    $subchildren = $_POST['subchildren'] ?? [];

    $start_date = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
    $end_date = isset($_POST['end_date']) ? trim($_POST['end_date']) : '';
    $actions = $_POST['actions'] ?? [];
    $edit_id = $_POST['edit_id'] ?? '';

    if (!empty($assign_ids) && !empty($parents)) {
        try {
            $pdo->beginTransaction();

            $pathsToAssign = [];
            foreach ($masterMenus as $master) {
                $p = trim($master['parent']);
                $c = trim($master['child']);
                $s = trim($master['subchild']);
                $u = trim($master['url']);

                // Ignore if parent not matched
                if (!in_array($p, $parents)) continue;
                // Ignore if child array has items but this row's child is not in it
                if (!empty($children) && !empty($c) && !in_array($c, $children)) continue;
                // Ignore if subchild array has items but this row's subchild is not in it
                if (!empty($subchildren) && !empty($s) && !in_array($s, $subchildren)) continue;

                // Build Final URL
                $final_url = $u;
                if ($final_url !== '#' && $final_url !== '') {
                    $queryParams = [];
                    if (!empty($start_date)) $queryParams[] = "start_date=" . urlencode($start_date);
                    if (!empty($end_date)) $queryParams[] = "end_date=" . urlencode($end_date);
                    if (!empty($actions)) {
                        foreach ($actions as $actionKey => $actionValue) {
                            if ($actionValue == '1') $queryParams[] = urlencode($actionKey) . "=1";
                        }
                    }
                    if (!empty($queryParams)) {
                        $char = (strpos($final_url, '?') !== false) ? '&' : '?';
                        $final_url .= $char . implode('&', $queryParams);
                    }
                }

                $pathsToAssign[] = [
                    'parent' => $p,
                    'child' => empty($c) ? NULL : $c,
                    'subchild' => empty($s) ? NULL : $s,
                    'url' => $final_url
                ];
            }

            if (!empty($edit_id)) {
                // 🔥 EDIT MODE LOGIC 🔥
                $path = $pathsToAssign[0]; // Update takes only the first matching path
                $aid = $assign_ids[0];

                $updateStmt = $pdo->prepare("UPDATE dynamic_sidebar SET assign_id=?, parent=?, child=?, subchild=?, url=? WHERE id=?");
                $updateStmt->execute([$aid, $path['parent'], $path['child'], $path['subchild'], $path['url'], $edit_id]);

                $pdo->commit();
                echo "<script>alert('Assignment Updated Successfully!'); window.location.href='assign_menu.php';</script>";
                exit();
            } else {
                // 🔥 BULK INSERT / UPSERT MODE 🔥
                $checkStmt = $pdo->prepare("SELECT id FROM dynamic_sidebar WHERE parent = ? AND IFNULL(child, '') = ? AND IFNULL(subchild, '') = ? AND assign_id = ?");
                $insertStmt = $pdo->prepare("INSERT INTO dynamic_sidebar (parent, child, subchild, url, assign_id) VALUES (?, ?, ?, ?, ?)");
                $updateStmt = $pdo->prepare("UPDATE dynamic_sidebar SET url = ? WHERE id = ?");

                $assigned_count = 0;
                $updated_count = 0;

                foreach ($assign_ids as $aid) {
                    foreach ($pathsToAssign as $path) {
                        $c_check = $path['child'] ?? '';
                        $s_check = $path['subchild'] ?? '';

                        $checkStmt->execute([$path['parent'], $c_check, $s_check, $aid]);
                        $existingRow = $checkStmt->fetch(PDO::FETCH_ASSOC);

                        if (!$existingRow) {
                            $insertStmt->execute([$path['parent'], $path['child'], $path['subchild'], $path['url'], $aid]);
                            $assigned_count++;
                        } else {
                            $updateStmt->execute([$path['url'], $existingRow['id']]);
                            $updated_count++;
                        }
                    }
                }

                $pdo->commit();
                echo "<script>alert('Success! $assigned_count new menus added and $updated_count existing menus updated.'); window.location.href='assign_menu.php';</script>";
                exit();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Save Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    } else {
        echo "<script>alert('Please select at least one User and one Parent Menu!');</script>";
    }
}

// ==========================================
// 4. Delete Single Assignment Logic
// ==========================================
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM dynamic_sidebar WHERE id=?")->execute([$id]);
        header("Location: assign_menu.php");
        exit();
    } catch (Exception $e) {
    }
}

// ==========================================
// 5. Fetch Users (Associates + Employees)
// ==========================================
$allUsers = [];
try {
    $userQuery = "
        SELECT mem_sid COLLATE utf8mb4_general_ci AS id, m_name COLLATE utf8mb4_general_ci AS name, 'Associate' COLLATE utf8mb4_general_ci AS role FROM tbl_regist
        where status = 'active'
        ORDER BY name ASC
    ";
    $allUsers = $pdo->query($userQuery)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Assign Menus</title>

    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

    <style>
        .select2-container .select2-selection--multiple {
            min-height: 45px;
            border: 1px solid #ced4da;
            border-radius: 6px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #5472d4;
            color: #fff;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            margin-top: 6px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #fff;
            margin-right: 8px;
        }

        .checkItem,
        #checkAll {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .form-switch .form-check-input {
            width: 2.5em;
            height: 1.25em;
            cursor: pointer;
            top: 0.4rem;
        }

        .form-check .form-check-label {
            min-height: 18px;
            display: block;
            margin-left: 6.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
        }
    </style>
</head>

<body class="bg-light">

    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">

                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel w-100">
                    <div class="content-wrapper">

                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card shadow border-0 rounded-3">
                                    <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                                        <h4 class="mb-0 fw-bold" id="formTitle"><i class="mdi mdi-link-variant me-2"></i>Smart Menu Assign</h4>
                                        <button type="button" class="btn btn-danger fw-bold" id="cancelEditBtn" style="display:none;"><i class="mdi mdi-close"></i> Cancel Edit</button>
                                    </div>
                                    <div class="card-body p-4">
                                        <form method="POST" action="assign_menu.php" id="taskForm">

                                            <input type="hidden" name="edit_id" id="edit_id">

                                            <div class="row">
                                                <div class="col-md-6 form-group mb-4">
                                                    <label class="form-label fw-bold text-dark">Select Users (Multiple Allowed)</label>
                                                    <select name="assign_ids[]" id="usersSelect" class="form-control" multiple="multiple" required>
                                                        <?php foreach ($allUsers as $user): ?>
                                                            <option value="<?= htmlspecialchars($user['id']) ?>">
                                                                <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['id']) ?>) - <?= htmlspecialchars($user['role']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-6 form-group mb-3">
                                                    <label class="form-label fw-bold text-dark">Select Parent Menu(s)</label>
                                                    <select name="parents[]" id="parentSelect" class="form-control" multiple="multiple" required></select>
                                                </div>

                                                <div class="col-md-6 form-group mb-3">
                                                    <label class="form-label fw-bold text-dark">Select Child Menu(s) <small class="fw-normal text-muted">(Leave blank for ALL)</small></label>
                                                    <select name="children[]" id="childSelect" class="form-control" multiple="multiple"></select>
                                                </div>

                                                <div class="col-md-6 form-group mb-4">
                                                    <label class="form-label fw-bold text-dark">Select Sub-Child Menu(s) <small class="fw-normal text-muted">(Leave blank for ALL)</small></label>
                                                    <select name="subchildren[]" id="subchildSelect" class="form-control" multiple="multiple"></select>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 form-group border rounded p-3 bg-light mb-3">
                                                    <label class="form-label fw-bold text-dark w-100 border-bottom pb-2 mb-3">
                                                        <i class="mdi mdi-calendar-clock text-primary"></i> Target Date Range
                                                    </label>
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <label class="small fw-bold">Start Date</label>
                                                            <input type="date" name="start_date" id="start_date" class="form-control border-secondary">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="small fw-bold">End Date</label>
                                                            <input type="date" name="end_date" id="end_date" class="form-control border-secondary">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-6 form-group border rounded p-3 bg-light mb-4 shadow-sm">
                                                    <label class="form-label fw-bold text-dark w-100 border-bottom pb-2 mb-3">
                                                        <i class="mdi mdi-toggle-switch text-success fs-5"></i> Action Permissions
                                                    </label>
                                                    <div class="row px-2">
                                                        <?php
                                                        $actionList = ['print', 'edit', 'cancel', 'delete', 'request', 'allot'];
                                                        foreach ($actionList as $action) {
                                                            $actionLabel = ucfirst($action);
                                                            echo "
                                                            <div class='col-4 mb-3'>
                                                                <div class='form-check form-switch p-0 d-flex flex-column align-items-center'>
                                                                    <input class='form-check-input m-0 border-secondary shadow-sm action-toggles' type='checkbox' name='actions[{$action}]' value='1' id='toggle_{$action}'>
                                                                    <label class='form-check-label small fw-bold mt-1 text-dark' for='toggle_{$action}'>{$actionLabel}</label>
                                                                </div>
                                                            </div>";
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="text-center">
                                                <button type="submit" name="save_menu" id="submitBtn" class="btn btn-success px-5 fw-bold py-2 shadow-sm rounded-pill">
                                                    <i class="mdi mdi-check-circle-outline me-1"></i> Assign Menus
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="card shadow border-0 rounded-3">
                                    <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0 fw-bold"><i class="mdi mdi-format-list-bulleted me-2"></i>Active Assignments</h5>
                                        <div>
                                            <button id="selectAllBtn" class="btn btn-info fw-bold me-2 shadow-sm">Select All</button>
                                            <button id="bulkDeleteBtn" class="btn btn-danger fw-bold shadow-sm" style="display: none;">
                                                <i class="mdi mdi-delete-sweep me-1"></i> Delete Selected
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table id="menuTable" class="table table-hover w-100 border">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th style="width: 50px;">S.No</th>
                                                        <th style="width: 250px;">Employee Details</th>
                                                        <th>Assigned Menus (Parent ➔ Child ➔ Subchild)</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    try {
                                                        $sql = "SELECT ds.*, 
                                                               COALESCE(tr.m_name, 'Unknown User') AS user_name,
                                                               COALESCE(tr.mem_sid, ds.assign_id) AS user_id
                                                        FROM dynamic_sidebar ds
                                                        LEFT JOIN tbl_regist tr ON ds.assign_id COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci
                                                      where status='active'
                                                        ORDER BY user_name ASC, ds.parent ASC";

                                                        $stmt = $pdo->query($sql);

                                                        // Grouping by User ID
                                                        $groupedData = [];
                                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                            $uid = $row['user_id'];
                                                            if (!isset($groupedData[$uid])) {
                                                                $groupedData[$uid] = ['name' => $row['user_name'], 'id' => $uid, 'assignments' => []];
                                                            }
                                                            $groupedData[$uid]['assignments'][] = $row;
                                                        }

                                                        $i = 1;
                                                        foreach ($groupedData as $uid => $user) {
                                                            echo "<tr>
                                                                <td>{$i}</td>
                                                                <td class='fw-bold text-primary'>
                                                                    " . htmlspecialchars($user['name']) . "<br>
                                                                    <small class='text-muted'>" . htmlspecialchars($user['id']) . "</small>
                                                                </td>
                                                                <td class='p-0'>
                                                                    <ul class='list-group list-group-flush'>";

                                                            foreach ($user['assignments'] as $a) {
                                                                $url_display = htmlspecialchars(str_replace('&', ' | ', $a['url']));
                                                                $childText = !empty($a['child']) ? " <i class='mdi mdi-chevron-right text-muted mx-1'></i> " . htmlspecialchars($a['child']) : "";
                                                                $subchildText = !empty($a['subchild']) ? " <i class='mdi mdi-chevron-right text-muted mx-1'></i> " . htmlspecialchars($a['subchild']) : "";

                                                                echo "<li class='list-group-item d-flex justify-content-between align-items-center border-bottom'>
                                                                        <div>
                                                                            <input type='checkbox' class='checkItem form-check-input me-2 border-secondary shadow-sm' value='{$a['id']}'>
                                                                            <i class='mdi mdi-arrow-right-bold text-success me-1'></i>
                                                                            <b class='text-dark'>" . htmlspecialchars($a['parent']) . "</b>
                                                                            {$childText} {$subchildText}
                                                                            <br><small class='text-muted ms-4' style='font-size: 11px;'>URL Filters: {$url_display}</small>
                                                                        </div>
                                                                        <div>
                                                                        <button type='button' class='btn btn-outline-warning edit-btn' 
                                                                            data-id='{$a['id']}' data-uid='{$a['assign_id']}' data-parent='{$a['parent']}' 
                                                                            data-child='{$a['child']}' data-subchild='{$a['subchild']}' data-url='{$a['url']}' title='Edit'>
                                                                            <i class='mdi mdi-pencil'></i>
                                                                        </button>
                                                                            <a href='?delete={$a['id']}' class='btn  btn-outline-danger  ms-1' onclick='return confirm(\"Delete this assignment?\")' title='Delete'>
                                                                                <i class='mdi mdi-delete'></i>
                                                                            </a>
                                                                        </div>
                                                                    </li>";
                                                            }

                                                            echo "  </ul>
                                                                </td>
                                                            </tr>";
                                                            $i++;
                                                        }
                                                    } catch (Exception $e) {
                                                    }
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            var table = $('#menuTable').DataTable({
                "pageLength": 10
            });

            $('#usersSelect').select2({
                placeholder: "Search Users...",
                allowClear: true,
                width: '100%'
            });
            $('#parentSelect').select2({
                placeholder: "Select Parent(s)...",
                allowClear: true,
                width: '100%'
            });
            $('#childSelect').select2({
                placeholder: "Select Child(ren)... (Leave blank for ALL)",
                allowClear: true,
                width: '100%'
            });
            $('#subchildSelect').select2({
                placeholder: "Select Subchild(ren)... (Leave blank for ALL)",
                allowClear: true,
                width: '100%'
            });

            // 🔥 BULK DELETE LOGIC 🔥
            function toggleBulkDeleteBtn() {
                if ($('.checkItem:checked').length > 0) {
                    $('#bulkDeleteBtn').fadeIn(200);
                } else {
                    $('#bulkDeleteBtn').fadeOut(200);
                }
            }

            $('#selectAllBtn').on('click', function() {
                let allChecked = $('.checkItem:checked').length === $('.checkItem').length;
                $('.checkItem').prop('checked', !allChecked);
                $(this).text(!allChecked ? 'Deselect All' : 'Select All').toggleClass('btn-info btn-secondary');
                toggleBulkDeleteBtn();
            });

            $('#menuTable tbody').on('change', '.checkItem', function() {
                toggleBulkDeleteBtn();
            });

            $('#bulkDeleteBtn').on('click', function() {
                var selectedIds = [];
                $('.checkItem:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length > 0 && confirm("Delete " + selectedIds.length + " selected assignment(s)?")) {
                    $.ajax({
                        url: 'assign_menu.php',
                        type: 'POST',
                        data: {
                            action: 'bulk_delete',
                            ids: selectedIds
                        },
                        success: function(response) {
                            if (response.trim() === 'success') window.location.reload();
                            else alert("Something went wrong!");
                        }
                    });
                }
            });

            // 🔥 SMART DROPDOWN FILTER LOGIC 🔥
            const masterData = <?= json_encode($masterMenus) ?>;
            const userAssignedParents = <?= json_encode($userAssignedParents) ?>;

            const parentSelect = $('#parentSelect');
            const childSelect = $('#childSelect');
            const subchildSelect = $('#subchildSelect');
            const allParents = [...new Set(masterData.map(item => item.parent))];

            function populateParents(availableParents) {
                let currentVals = parentSelect.val() || [];
                parentSelect.empty();
                availableParents.forEach(p => {
                    if (p) parentSelect.append(new Option(p, p, false, false));
                });
                parentSelect.val(currentVals.filter(v => availableParents.includes(v))).trigger('change');
            }

            // Init load
            populateParents(allParents);

            $('#usersSelect').change(function() {
                let isEditMode = $('#edit_id').val() !== '';
                let selectedUsers = $(this).val() || [];

                // FEATURE 1: Filter parents if ONLY 1 user is selected & not in edit mode
                if (selectedUsers.length === 1 && !isEditMode) {
                    let uid = selectedUsers[0];
                    let assigned = userAssignedParents[uid] || [];
                    let filteredParents = allParents.filter(p => !assigned.includes(p));
                    populateParents(filteredParents);
                } else {
                    populateParents(allParents); // Show all
                }
            });

            parentSelect.change(function() {
                let pVals = $(this).val() || [];
                childSelect.empty();
                subchildSelect.empty();
                let children = [...new Set(masterData.filter(item => pVals.includes(item.parent) && item.child).map(item => item.child))];
                children.forEach(c => {
                    childSelect.append(new Option(c, c, false, false));
                });
            });

            childSelect.change(function() {
                let pVals = parentSelect.val() || [];
                let cVals = $(this).val() || [];
                subchildSelect.empty();
                let subchildren = [...new Set(masterData.filter(item => pVals.includes(item.parent) && cVals.includes(item.child) && item.subchild).map(item => item.subchild))];
                subchildren.forEach(s => {
                    subchildSelect.append(new Option(s, s, false, false));
                });
            });

           // 🔥 EDIT BUTTON LOGIC 🔥
            $(document).on('click', '.edit-btn', function() {
                let id = $(this).data('id');
                let uid = $(this).data('uid');
                let parent = $(this).data('parent');
                let child = $(this).data('child');
                let subchild = $(this).data('subchild');
                let fullUrl = $(this).data('url'); // URL को उठाया

                // UI Changes
                $('#edit_id').val(id);
                $('#formTitle').html('<i class="mdi mdi-pencil me-2"></i>Edit Assignment');
                $('#submitBtn').html('<i class="mdi mdi-content-save me-1"></i> Update Menu').removeClass('btn-success').addClass('btn-warning');
                $('#cancelEditBtn').fadeIn();

                // Reset forms
                $('#taskForm')[0].reset();
                $('.action-toggles').prop('checked', false);
                $('#start_date').val('');
                $('#end_date').val('');

                // 🔥 URL से Date और Actions निकालकर ऑटोफिल करना 🔥
                if (fullUrl && fullUrl.includes('?')) {
                    let queryString = fullUrl.split('?')[1];
                    let urlParams = new URLSearchParams(queryString);

                    // Dates भरें
                    if (urlParams.has('start_date')) $('#start_date').val(urlParams.get('start_date'));
                    if (urlParams.has('end_date')) $('#end_date').val(urlParams.get('end_date'));

                    // Action Permissions (Toggles) ऑन करें
                    let actionsList = ['print', 'edit', 'cancel', 'delete', 'request', 'allot'];
                    actionsList.forEach(action => {
                        if (urlParams.has(action) && urlParams.get(action) == '1') {
                            $('#toggle_' + action).prop('checked', true);
                        }
                    });
                }

                // Populate Dropdowns (Force adding parent if it was hidden)
                $('#usersSelect').val([uid]).trigger('change');
                if ($("#parentSelect option[value='" + parent + "']").length === 0) {
                    parentSelect.append(new Option(parent, parent, true, true));
                }
                parentSelect.val([parent]).trigger('change');

                if (child) childSelect.val([child]).trigger('change');
                if (subchild) subchildSelect.val([subchild]).trigger('change');

                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
            // CANCEL EDIT
            $('#cancelEditBtn').click(function() {
                $('#edit_id').val('');
                $('#formTitle').html('<i class="mdi mdi-link-variant me-2"></i>Smart Menu Assign');
                $('#submitBtn').html('<i class="mdi mdi-check-circle-outline me-1"></i> Assign Menus').removeClass('btn-warning').addClass('btn-success');
                $(this).fadeOut();
                $('#taskForm')[0].reset();
                $('#usersSelect, #parentSelect, #childSelect, #subchildSelect').val(null).trigger('change');
            });
        });
    </script>
</body>

</html>