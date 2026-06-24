<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include_once 'connectdb.php';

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

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

// ==========================================
// 1. EDIT FETCH LOGIC
// ==========================================
$editMode = false;
$editData = null;
if (isset($_GET['edit'])) {
    $editMode = true;
    $editId = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM dynamic_sidebar WHERE id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ==========================================
// 2. EXACT ASSIGN_MENU1.PHP ENTRY LOGIC
// ==========================================
if (isset($_POST['save_menu']) || isset($_POST['update_menu'])) {

    $assign_ids = $_POST['assign_ids'] ?? [];
    $parents = $_POST['parent'] ?? [];
    $children = $_POST['child'] ?? [];
    $subchildren = $_POST['subchild'] ?? [];

    if (!empty($assign_ids) && !empty($parents)) {
        try {
            $pdo->beginTransaction();

            // Agar Update kar rahe hain, to purana record delete karke naya insert karenge
            if (isset($_POST['update_menu']) && !empty($_POST['edit_id'])) {
                $pdo->prepare("DELETE FROM dynamic_sidebar WHERE id=?")->execute([$_POST['edit_id']]);
            }

            // Master Data fetch karke URL nikalenge
            $stmtMenus = $pdo->query("SELECT parent, child, subchild, url FROM master_menus");
            $masterData = $stmtMenus->fetchAll(PDO::FETCH_ASSOC);
            $assigned_count = 0;

            foreach ($assign_ids as $aid) {
                if ($aid == 'ALL') continue;

                foreach ($masterData as $md) {
                    $pMatch = in_array($md['parent'], $parents);
                    $cMatch = empty($children) || in_array($md['child'], $children);
                    $sMatch = empty($subchildren) || in_array($md['subchild'], $subchildren);

                    if ($pMatch && $cMatch && $sMatch) {

                        // Exact assign_menu1.php Duplicate Check
                        $chk = $pdo->prepare("SELECT id FROM dynamic_sidebar WHERE parent=? AND IFNULL(child,'')=? AND IFNULL(subchild,'')=? AND assign_id=?");
                        $chk->execute([$md['parent'], $md['child'] ?? '', $md['subchild'] ?? '', $aid]);

                        if ($chk->rowCount() == 0) {
                            // 🔥 EXACT ASSIGN_MENU1.PHP INSERT QUERY (NO EXTRA COLUMNS) 🔥
                          $ins = $pdo->prepare("INSERT INTO dynamic_sidebar 
    (parent, child, subchild, url, assign_id,
     start_date, end_date,
     act_print, act_edit, act_cancel, act_delete, act_request, act_allot) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$ins->execute([
    $md['parent'],
    $md['child'] !== '' ? $md['child'] : NULL,
    $md['subchild'] !== '' ? $md['subchild'] : NULL,
    $md['url'],
    $aid,
    !empty($_POST['start_date']) ? $_POST['start_date'] : NULL,
    !empty($_POST['end_date'])   ? $_POST['end_date']   : NULL,
    isset($_POST['act_print'])   ? 1 : 0,
    isset($_POST['act_edit'])    ? 1 : 0,
    isset($_POST['act_cancel'])  ? 1 : 0,
    isset($_POST['act_delete'])  ? 1 : 0,
    isset($_POST['act_request']) ? 1 : 0,
    isset($_POST['act_allot'])   ? 1 : 0,
]);
                            $assigned_count++;
                        }
                    }
                }
            }
            $pdo->commit();
            $msg = isset($_POST['update_menu']) ? "Menu updated successfully!" : "Successfully assigned $assigned_count menu combination(s)!";
            echo "<script>alert('$msg'); window.location.href='assign_menu.php';</script>";
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Save Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    } else {
        echo "<script>alert('Please select at least one User and Parent Menu!');</script>";
    }
}

// ==========================================
// 3. BULK DELETE & SINGLE DELETE LOGIC
// ==========================================
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM dynamic_sidebar WHERE id=?")->execute([$id]);
    header("Location: assign_menu.php");
    exit();
}

if (isset($_POST['delete_selected']) && !empty($_POST['del_ids'])) {
    $ids = implode(',', array_map('intval', $_POST['del_ids']));
    $pdo->exec("DELETE FROM dynamic_sidebar WHERE id IN ($ids)");
    echo "<script>alert('Selected menus deleted!'); window.location.href='assign_menu.php';</script>";
}

if (isset($_POST['delete_user_all'])) {
    $uid = $_POST['delete_user_all'];
    $pdo->prepare("DELETE FROM dynamic_sidebar WHERE assign_id=?")->execute([$uid]);
    echo "<script>alert('All menus removed for user!'); window.location.href='assign_menu.php';</script>";
}

// ==========================================
// 4. Fetch Data for UI
// ==========================================
$allUsers = [];
$stmtUsers = $pdo->query("SELECT member_id COLLATE utf8mb4_general_ci AS id, full_name COLLATE utf8mb4_general_ci AS name FROM adm_regist WHERE EMP_STATUS='Active' ORDER BY name ASC");
$allUsers = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

$stmtMenus = $pdo->query("SELECT parent, child, subchild, url FROM master_menus");
$masterMenus = $stmtMenus->fetchAll(PDO::FETCH_ASSOC);

$stmtAllAssign = $pdo->query("SELECT assign_id, parent, child, subchild FROM dynamic_sidebar");
$allAssignments = $stmtAllAssign->fetchAll(PDO::FETCH_ASSOC);

$groupedAssignments = [];
// = ki jagah LIKE ka use kiya gaya hai
$stmt = $pdo->query("SELECT * FROM dynamic_sidebar WHERE assign_id LIKE 'ABA/%' ORDER BY assign_id, parent, child, subchild");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $groupedAssignments[$row['assign_id']][] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers</title>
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

    <style>
        .select2-container .select2-selection--multiple {
            min-height: 40px;
            border: 1px solid #ced4da;
            border-radius: 6px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #0d6efd;
            color: #fff;
            border: none;
            padding: 5px 10px;
            margin-top: 6px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #fff;
            margin-right: 8px;
        }

        .accordion-button {
            background-color: #f8f9fa;
            color: #333;
        }

        .accordion-button:not(.collapsed) {
            background-color: #e2e8f0;
            color: #0d6efd;
            box-shadow: none;
        }

        .badge-count {
            background: #0d6efd;
            color: #fff;
            border-radius: 12px;
            padding: 4px 8px;
            font-size: 0.8rem;
            margin-left: auto;
            margin-right: 15px;
        }

        .permission-switch {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .permission-switch .form-check-input {
            width: 15px;
            height: 15px;
            margin-top: 0;
            cursor: pointer;
        }
    </style>
</head>

<body class="bg-light">

    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">
                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper">

                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="card shadow border-0 rounded-3">
                                    <div class="card-body p-4">
                                        <form method="POST" action="assign_menu.php">
                                            <?php if ($editMode): ?>
                                                <input type="hidden" name="edit_id" value="<?= htmlspecialchars($editId) ?>">
                                                <div class="alert alert-warning text-center fw-bold">Editing Assignment for: <?= htmlspecialchars($editData['assign_id']) ?></div>
                                            <?php endif; ?>

                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-dark">Select Users (Multiple Allowed)</label>
                                                    <select name="assign_ids[]" id="usersSelect" class="form-control" <?= $editMode ? '' : 'multiple="multiple"' ?> required <?= $editMode ? 'readonly' : '' ?>>
                                                        <?php if (!$editMode): ?>
                                                            <option value="ALL" class="fw-bold text-primary">✔️ Select All Users</option>
                                                        <?php endif; ?>
                                                        <?php foreach ($allUsers as $user): ?>
                                                            <option value="<?= htmlspecialchars($user['id']) ?>">
                                                                <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['id']) ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-dark">Select Parent Menu(s)</label>
                                                    <select name="parent[]" id="parentSelect" class="form-control" <?= $editMode ? '' : 'multiple="multiple"' ?> required></select>
                                                </div>
                                            </div>

                                            <div class="row mb-4">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-dark">Select Child Menu(s) <span class="text-muted fw-normal">(Leave blank for ALL)</span></label>
                                                    <select name="child[]" id="childSelect" class="form-control" <?= $editMode ? '' : 'multiple="multiple"' ?>></select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold text-dark">Select Sub-Child Menu(s) <span class="text-muted fw-normal">(Leave blank for ALL)</span></label>
                                                    <select name="subchild[]" id="subchildSelect" class="form-control" <?= $editMode ? '' : 'multiple="multiple"' ?>></select>
                                                </div>
                                            </div>

                                            <div class="row mb-4">
                                                <div class="col-md-6">
                                                    <div class="card border-light shadow-sm h-100">
                                                        <div class="card-body p-3">
                                                            <h6 class="fw-bold mb-3 text-primary"><i class="mdi mdi-calendar-range"></i> Target Date Range</h6>
                                                            <div class="row g-2">
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold text-dark">Start Date</label>
                                                                    <input type="date" name="start_date" class="form-control">
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold text-dark">End Date</label>
                                                                    <input type="date" name="end_date" class="form-control">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="card border-light shadow-sm h-100">
                                                        <div class="card-body p-3">
                                                            <h6 class="fw-bold mb-3 text-success"><i class="mdi mdi-shield-check"></i> Action Permissions</h6>
                                                            <div class="row text-center mt-3">
                                                                <div class="col-4 mb-3 permission-switch">
                                                                    <input class="form-check-input" type="checkbox" name="act_print" value="1">
                                                                    <label class="form-check-label fw-bold small ms-5 ps-3">Print</label>
                                                                </div>
                                                                <div class="col-4 mb-3 permission-switch">
                                                                    <input class="form-check-input" type="checkbox" name="act_edit" value="1">
                                                                    <label class="form-check-label fw-bold small ms-5 ps-3">Edit</label>
                                                                </div>
                                                                <div class="col-4 mb-3 permission-switch">
                                                                    <input class="form-check-input" type="checkbox" name="act_cancel" value="1">
                                                                    <label class="form-check-label fw-bold small ms-5 ps-3">Cancel</label>
                                                                </div>
                                                                <div class="col-4 permission-switch">
                                                                    <input class="form-check-input" type="checkbox" name="act_delete" value="1">
                                                                    <label class="form-check-label fw-bold small ms-5 ps-3">Delete</label>
                                                                </div>
                                                                <div class="col-4 permission-switch">
                                                                    <input class="form-check-input" type="checkbox" name="act_request" value="1">
                                                                    <label class="form-check-label fw-bold small ms-5 ps-3">Request</label>
                                                                </div>
                                                                <div class="col-4 permission-switch">
                                                                    <input class="form-check-input" type="checkbox" name="act_allot" value="1">
                                                                    <label class="form-check-label fw-bold small ms-5 ps-3">Allot</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="text-center mt-2">
                                                <?php if ($editMode): ?>
                                                    <button type="submit" name="update_menu" class="btn btn-warning px-5 fw-bold py-2 shadow-sm rounded-pill me-2">
                                                        <i class="mdi mdi-update me-1"></i> Update Single Assignment
                                                    </button>
                                                    <a href="assign_menu.php" class="btn btn-secondary px-5 fw-bold py-2 shadow-sm rounded-pill">Cancel Edit</a>
                                                <?php else: ?>
                                                    <button type="submit" name="save_menu" class="btn btn-success px-5 fw-bold py-2 shadow-sm rounded-pill">
                                                        <i class="mdi mdi-check-circle-outline me-1"></i> Save Assignments
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="card shadow border-0 rounded-3">
                                    <div class="card-header bg-dark text-white py-3">
                                        <h5 class="mb-0 fw-bold"><i class="mdi mdi-format-list-bulleted me-2"></i>Active Assignments (Employee Wise)</h5>
                                    </div>
                                    <div class="card-body p-3">
                                        <form method="POST" id="bulkDeleteForm">
                                            <div class="mb-3 mt-2">
                                                <button type="submit" name="delete_selected" class="btn btn-danger shadow-sm" onclick="return confirm('Delete selected?')"><i class="mdi mdi-delete-sweep"></i> Delete Selected Checkboxes</button>
                                            </div>
                                            <div class="accordion" id="assignmentAccordion">
                                                <?php foreach ($groupedAssignments as $uid => $assignments):
                                                    $userName = "Unknown User";
                                                    foreach ($allUsers as $u) {
                                                        if ($u['id'] == $uid) {
                                                            $userName = $u['name'];
                                                            break;
                                                        }
                                                    }
                                                    $safeUid = preg_replace('/[^a-zA-Z0-9]/', '_', $uid);
                                                ?>
                                                    <div class="accordion-item mb-2 border rounded">
                                                        <h2 class="accordion-header" id="heading_<?= $safeUid ?>">
                                                            <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $safeUid ?>">
                                                                <i class="mdi mdi-account-circle text-primary fs-4 me-2"></i>
                                                                <?= htmlspecialchars($userName) ?> <span class="text-muted ms-1"> (<?= htmlspecialchars($uid) ?>)</span>
                                                                <span class="badge-count"><?= count($assignments) ?></span>
                                                            </button>
                                                        </h2>
                                                        <div id="collapse_<?= $safeUid ?>" class="accordion-collapse collapse" data-bs-parent="#assignmentAccordion">
                                                            <div class="accordion-body p-0">
                                                                <div class="p-2 bg-light border-bottom text-end">
                                                                    <button type="submit" name="delete_user_all" value="<?= htmlspecialchars($uid) ?>" class="btn btn-outline-danger " onclick="return confirm('Delete ALL menus for this User?')"><i class="mdi mdi-delete-alert"></i> Delete ALL for this user</button>
                                                                </div>
                                                                <div class="table-responsive">
                                                                    <table class="table table-hover table-striped m-0">
                                                                        <thead class="table-light">
                                                                            <tr>
                                                                                <th width="5%"><input type="checkbox" class="selectAllUser" data-target="<?= $safeUid ?>"></th>
                                                                                <th>Parent</th>
                                                                                <th>Child</th>
                                                                                <th>Sub-Child</th>
                                                                                <th class="text-center" width="15%">Action</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            <?php foreach ($assignments as $row): ?>
                                                                                <tr>
                                                                                    <td><input type="checkbox" name="del_ids[]" value="<?= $row['id'] ?>" class="check_<?= $safeUid ?>"></td>
                                                                                    <td class='fw-bold'><?= htmlspecialchars($row['parent']) ?></td>
                                                                                    <td><?= htmlspecialchars($row['child'] ?? '-') ?></td>
                                                                                    <td><?= htmlspecialchars($row['subchild'] ?? '-') ?></td>
                                                                                    <td class="text-center">
                                                                                        <a href='?edit=<?= htmlspecialchars($row['id']) ?>' class='btn btn-primary btn-sm shadow-sm me-1'><i class='mdi mdi-pencil m-0'></i></a>
                                                                                        <a href='?delete=<?= htmlspecialchars($row['id']) ?>' class='btn btn-danger btn-sm shadow-sm' onclick='return confirm("Remove?")'><i class='mdi mdi-delete m-0'></i></a>
                                                                                    </td>
                                                                                </tr>
                                                                            <?php endforeach; ?>
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
    <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
    <script src="../resources/vendors/quill/quill.min.js"></script>
    <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
    <script src="../resources/js/editorDemo.js"></script>
    <script src="../resources/js/data-table.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {

            // PHP variables setup for Edit Autofill
            let isEditMode = <?= $editMode ? 'true' : 'false' ?>;
            let editData = <?= json_encode($editData ?: null) ?>;

            $('#usersSelect, #parentSelect, #childSelect, #subchildSelect').select2({
                placeholder: "Search & Select Options...",
                allowClear: true,
                width: '100%'
            });

            // Select All Logic
            function bindSelectAll(jqElement) {
                jqElement.on('select2:select', function(e) {
                    if (e.params.data.id === 'ALL') {
                        let allValues = [];
                        $(this).find('option').each(function() {
                            if ($(this).val() !== 'ALL' && $(this).val() !== '') {
                                allValues.push($(this).val());
                            }
                        });
                        $(this).val(allValues).trigger('change');
                        $(this).select2('close');
                    }
                });
            }

            if (!isEditMode) {
                bindSelectAll($('#usersSelect'));
                bindSelectAll($('#parentSelect'));
                bindSelectAll($('#childSelect'));
                bindSelectAll($('#subchildSelect'));
            }

            const masterData = <?= json_encode($masterMenus) ?>;
            const allAssignments = <?= json_encode($allAssignments) ?>;
            let availableMasterData = [...masterData];

            const parentSelect = $('#parentSelect');
            const childSelect = $('#childSelect');
            const subchildSelect = $('#subchildSelect');

            $('#usersSelect').on('change', function() {
                let selectedUsers = [].concat($(this).val() || []);
                if (selectedUsers.length === 0) {
                    availableMasterData = [...masterData];
                } else {
                    availableMasterData = masterData.filter(masterItem => {
                        let isAssignedToAllSelected = selectedUsers.every(uid => {
                            if (isEditMode && uid == editData.assign_id && masterItem.parent == editData.parent && (masterItem.child || '') == (editData.child || '') && (masterItem.subchild || '') == (editData.subchild || '')) {
                                return false;
                            }
                            return allAssignments.some(a =>
                                a.assign_id === uid && a.parent === masterItem.parent &&
                                (a.child || '') === (masterItem.child || '') && (a.subchild || '') === (masterItem.subchild || '')
                            );
                        });
                        return !isAssignedToAllSelected;
                    });
                }
                populateParents();
            });

            function populateParents() {
                parentSelect.empty();
                childSelect.empty();
                subchildSelect.empty();
                const parents = [...new Set(availableMasterData.map(item => item.parent))];
                if (!isEditMode && parents.length > 0) parentSelect.append('<option value="ALL" class="fw-bold text-primary">✔️ Select All Parents</option>');
                parents.forEach(p => {
                    if (p) parentSelect.append(`<option value="${p}">${p}</option>`);
                });
            }

            parentSelect.change(function() {
                let pVals = [].concat($(this).val() || []);
                childSelect.empty();
                subchildSelect.empty();
                let children = [...new Set(availableMasterData.filter(item => pVals.includes(item.parent) && item.child).map(item => item.child))];
                if (!isEditMode && children.length > 0) childSelect.append('<option value="ALL" class="fw-bold text-primary">✔️ Select All Children</option>');
                children.forEach(c => {
                    childSelect.append(`<option value="${c}">${c}</option>`);
                });
            });

            childSelect.change(function() {
                let pVals = [].concat(parentSelect.val() || []);
                let cVals = [].concat($(this).val() || []);
                subchildSelect.empty();
                let subchildren = [...new Set(availableMasterData.filter(item => pVals.includes(item.parent) && cVals.includes(item.child) && item.subchild).map(item => item.subchild))];
                if (!isEditMode && subchildren.length > 0) subchildSelect.append('<option value="ALL" class="fw-bold text-primary">✔️ Select All Sub-Children</option>');
                subchildren.forEach(s => {
                    subchildSelect.append(`<option value="${s}">${s}</option>`);
                });
            });

            // Checkbox logic inside accordion
            $('.selectAllUser').change(function() {
                let targetClass = $(this).data('target');
                $('.check_' + targetClass).prop('checked', $(this).prop('checked'));
            });

            // ===============================================
            // 🔥 EDIT AUTOFILL LOGIC WITH DELAY CASCADING 🔥
            // ===============================================
            if (isEditMode && editData) {
                $('#usersSelect').val(editData.assign_id).trigger('change');
                setTimeout(() => {
                    $('#parentSelect').val(editData.parent).trigger('change');
                    setTimeout(() => {
                        if (editData.child) $('#childSelect').val(editData.child).trigger('change');
                        setTimeout(() => {
                            if (editData.subchild) $('#subchildSelect').val(editData.subchild).trigger('change');
                        }, 100);
                    }, 100);
                }, 100);
            } else {
                populateParents();
            }
        });
    </script>
</body>

</html>