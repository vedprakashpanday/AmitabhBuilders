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

// Redirect the user to the login page if they're not logged in
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

// ==========================================
// 1. Save Assignment Logic (MULTIPLE USERS)
// ==========================================
if (isset($_POST['save_menu'])) {
    $parent = trim($_POST['parent']);
    $child = !empty($_POST['child']) ? trim($_POST['child']) : '';
    $subchild = !empty($_POST['subchild']) ? trim($_POST['subchild']) : '';
    $url = trim($_POST['url']);

    $assign_ids = $_POST['assign_ids'] ?? [];

    if (!empty($assign_ids)) {
        try {
            $pdo->beginTransaction();

            $checkStmt = $pdo->prepare("SELECT id FROM dynamic_sidebar WHERE parent = ? AND IFNULL(child, '') = ? AND IFNULL(subchild, '') = ? AND assign_id = ?");
            $insertStmt = $pdo->prepare("INSERT INTO dynamic_sidebar (parent, child, subchild, url, assign_id) VALUES (?, ?, ?, ?, ?)");

            $assigned_count = 0;

            foreach ($assign_ids as $aid) {
                $checkStmt->execute([$parent, $child, $subchild, $aid]);
                if ($checkStmt->rowCount() == 0) {
                    $insertStmt->execute([
                        $parent,
                        $child !== '' ? $child : NULL,
                        $subchild !== '' ? $subchild : NULL,
                        $url,
                        $aid
                    ]);
                    $assigned_count++;
                }
            }

            $pdo->commit();
            echo "<script>alert('Menu successfully assigned to $assigned_count user(s)!'); window.location.href='assign_menu.php';</script>";
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Save Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    } else {
        echo "<script>alert('Please select at least one user!');</script>";
    }
}

// ==========================================
// 2. Delete Assignment Logic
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
// 3. Fetch Users (Associates + Employees) using UNION
// ==========================================
$allUsers = [];
$userDbError = "";
try {
    $userQuery = "
        SELECT 
            mem_sid COLLATE utf8mb4_general_ci AS id, 
            m_name COLLATE utf8mb4_general_ci AS name, 
            'Associate' COLLATE utf8mb4_general_ci AS role 
        FROM tbl_regist
        
        UNION 
        
        SELECT 
            member_id COLLATE utf8mb4_general_ci AS id, 
            full_name COLLATE utf8mb4_general_ci AS name, 
            'Employee' COLLATE utf8mb4_general_ci AS role 
        FROM adm_regist
        
        ORDER BY name ASC
    ";
    $stmtUsers = $pdo->query($userQuery);
    $allUsers = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $allUsers = [];
    $userDbError = $e->getMessage();
}

// ==========================================
// 4. Fetch Master Menus & Assigned Menus 
// ==========================================
$masterMenus = [];
try {
    $stmtMenus = $pdo->query("SELECT parent, child, subchild, url FROM master_menus");
    if ($stmtMenus) {
        $masterMenus = $stmtMenus->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
}

// For JavaScript Dynamic Filtering
$allAssignments = [];
try {
    $stmtAllAssign = $pdo->query("SELECT assign_id, parent, child, subchild FROM dynamic_sidebar");
    $allAssignments = $stmtAllAssign->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
}

// For Employee-wise Grouping in UI
$groupedAssignments = [];
try {
    $stmt = $pdo->query("SELECT * FROM dynamic_sidebar ORDER BY assign_id, parent, child, subchild");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $groupedAssignments[$row['assign_id']][] = $row;
    }
} catch (Exception $e) {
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

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #ffcccc;
            background: none;
        }

        /* Styling for Accordion headers */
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
    </style>
</head>

<body class="bg-light">

    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">

                <?php include 'employeesidepanelheader.php'; ?>

                <div class="main-panel">
                    <div class="content-wrapper">
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <div class="card shadow border-0 rounded-3">
                                    <div class="card-header bg-primary text-white text-center py-3">
                                        <h5 class="mb-0 fw-bold"><i class="mdi mdi-link-variant me-2"></i>Assign Menu</h5>
                                    </div>
                                    <div class="card-body p-4">
                                        <form method="POST" action="assign_menu.php">

                                            <?php if (!empty($userDbError)): ?>
                                                <div class="alert alert-danger p-2 fs-6">
                                                    <strong>DB Error:</strong> <?= htmlspecialchars($userDbError) ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="form-group mb-4">
                                                <label class="form-label fw-bold text-dark">Select Users</label>
                                                <select name="assign_ids[]" id="usersSelect" class="form-control w-100" multiple="multiple" required>
                                                    <?php foreach ($allUsers as $user): ?>
                                                        <option value="<?= htmlspecialchars($user['id']) ?>">
                                                            <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['id']) ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label class="form-label fw-bold text-dark">Parent Menu</label>
                                                <select name="parent" id="parentSelect" class="form-select border-secondary" required>
                                                    <option value="">-- Select Parent --</option>
                                                </select>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label class="form-label fw-bold text-dark">Child Menu (Optional)</label>
                                                <select name="child" id="childSelect" class="form-select border-secondary">
                                                    <option value="">-- Select Child --</option>
                                                </select>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label class="form-label fw-bold text-dark">Sub-Child Menu (Optional)</label>
                                                <select name="subchild" id="subchildSelect" class="form-select border-secondary">
                                                    <option value="">-- Select Sub-Child --</option>
                                                </select>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label class="form-label fw-bold text-dark">Generated URL</label>
                                                <input type="text" name="url" id="urlInput" class="form-control bg-light fw-bold text-primary" placeholder="URL will auto-fill" readonly required>
                                            </div>

                                            <button type="submit" name="save_menu" class="btn btn-success w-100 fw-bold py-2 shadow-sm rounded-pill">
                                                <i class="mdi mdi-check-circle-outline me-1"></i> Assign to Users
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="card shadow border-0 rounded-3">
                                    <div class="card-header bg-dark text-white py-3">
                                        <h5 class="mb-0 fw-bold"><i class="mdi mdi-format-list-bulleted me-2"></i>Active Assignments (Employee Wise)</h5>
                                    </div>
                                    <div class="card-body p-2">

                                        <div class="accordion" id="assignmentAccordion">
                                            <?php if (empty($groupedAssignments)): ?>
                                                <div class="text-center p-3 text-muted">No assignments found.</div>
                                            <?php endif; ?>

                                            <?php
                                            $counter = 0;
                                            foreach ($groupedAssignments as $uid => $assignments):
                                                // Get User Name
                                                $userName = "Unknown User";
                                                foreach ($allUsers as $u) {
                                                    if ($u['id'] == $uid) {
                                                        $userName = $u['name'];
                                                        break;
                                                    }
                                                }
                                                // Ensure valid HTML ID by replacing symbols
                                                $safeUid = preg_replace('/[^a-zA-Z0-9]/', '_', $uid);
                                                $counter++;
                                            ?>
                                                <div class="accordion-item mb-2 border rounded">
                                                    <h2 class="accordion-header" id="heading_<?= $safeUid ?>">
                                                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $safeUid ?>" aria-expanded="false" aria-controls="collapse_<?= $safeUid ?>">
                                                            <i class="mdi mdi-account-circle text-primary fs-4 me-2"></i>
                                                            <?= htmlspecialchars($userName) ?> <span class="text-muted ms-1"> (<?= htmlspecialchars($uid) ?>)</span>
                                                            <span class="badge-count"><?= count($assignments) ?> Assigned</span>
                                                        </button>
                                                    </h2>
                                                    <div id="collapse_<?= $safeUid ?>" class="accordion-collapse collapse" aria-labelledby="heading_<?= $safeUid ?>" data-bs-parent="#assignmentAccordion">
                                                        <div class="accordion-body p-0">
                                                            <div class="table-responsive">
                                                                <table class="table table-hover table-striped m-0">
                                                                    <thead class="table-light">
                                                                        <tr>
                                                                            <th>Parent Menu</th>
                                                                            <th>Child Menu</th>
                                                                            <th>Sub-Child</th>
                                                                            <th>URL</th>
                                                                            <th class="text-center">Action</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <?php foreach ($assignments as $row): ?>
                                                                            <tr>
                                                                                <td class='fw-bold'><?= htmlspecialchars($row['parent']) ?></td>
                                                                                <td><?= htmlspecialchars($row['child'] ?? '-') ?></td>
                                                                                <td><?= htmlspecialchars($row['subchild'] ?? '-') ?></td>
                                                                                <td class='text-muted small'><?= htmlspecialchars($row['url']) ?></td>
                                                                                <td class="text-center">
                                                                                    <a href='?delete=<?= htmlspecialchars($row['id']) ?>' class='btn btn-danger btn-sm shadow-sm' onclick='return confirm("Remove this assignment for <?= $userName ?>?")'>
                                                                                        <i class='mdi mdi-delete m-0'></i>
                                                                                    </a>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('#usersSelect').select2({
                placeholder: "Click to select user(s)...",
                allowClear: true,
                width: '100%'
            });

            // DB se aayi hui lists
            const masterData = <?= json_encode($masterMenus) ?>;
            const allAssignments = <?= json_encode($allAssignments) ?>;

            // Default saare available honge
            let availableMasterData = [...masterData];

            const parentSelect = $('#parentSelect');
            const childSelect = $('#childSelect');
            const subchildSelect = $('#subchildSelect');
            const urlInput = $('#urlInput');

            // ==========================================
            // Core Filter Logic (User badalne par chalega)
            // ==========================================
            $('#usersSelect').on('change', function() {
                let selectedUsers = $(this).val() || [];

                if (selectedUsers.length === 0) {
                    // Agar koi user select nahi hai, to sab dikhao
                    availableMasterData = [...masterData];
                } else {
                    // Filter karke sirf wo menu rakho jo chune hue ALL users ko pehle se assign NAHI hue hain
                    availableMasterData = masterData.filter(masterItem => {
                        let isAssignedToAllSelected = selectedUsers.every(uid => {
                            return allAssignments.some(a =>
                                a.assign_id === uid &&
                                a.parent === masterItem.parent &&
                                (a.child || '') === (masterItem.child || '') &&
                                (a.subchild || '') === (masterItem.subchild || '')
                            );
                        });
                        // Return true agar assign NAHI hai (Matlab available hai)
                        return !isAssignedToAllSelected;
                    });
                }

                populateParents();
            });

            // Pehli baar page load hone par parents ko populate karo
            populateParents();

            function populateParents() {
                parentSelect.html('<option value="">-- Select Parent --</option>');
                childSelect.html('<option value="">-- Select Child --</option>');
                subchildSelect.html('<option value="">-- Select Sub-Child --</option>');
                urlInput.val('');

                // Jo data available hai usme se unique Parents nikalo
                const parents = [...new Set(availableMasterData.map(item => item.parent))];
                parents.forEach(p => {
                    if (p) parentSelect.append(`<option value="${p}">${p}</option>`);
                });
            }

            // ==========================================
            // Dropdown Chain Logic (Parent -> Child -> SubChild)
            // ==========================================
            parentSelect.change(function() {
                let pVal = $(this).val();

                childSelect.html('<option value="">-- Select Child --</option>');
                subchildSelect.html('<option value="">-- Select Sub-Child --</option>');
                urlInput.val('');

                let children = [...new Set(availableMasterData.filter(item => item.parent === pVal && item.child).map(item => item.child))];
                children.forEach(c => {
                    childSelect.append(`<option value="${c}">${c}</option>`);
                });

                let directUrlMatch = availableMasterData.find(item => item.parent === pVal && !item.child && !item.subchild);
                if (directUrlMatch) {
                    urlInput.val(directUrlMatch.url);
                    childSelect.prop('disabled', true);
                    subchildSelect.prop('disabled', true);
                } else {
                    childSelect.prop('disabled', false);
                    subchildSelect.prop('disabled', false);
                }
            });

            childSelect.change(function() {
                let pVal = parentSelect.val();
                let cVal = $(this).val();

                subchildSelect.html('<option value="">-- Select Sub-Child --</option>');
                urlInput.val('');

                let subchildren = [...new Set(availableMasterData.filter(item => item.parent === pVal && item.child === cVal && item.subchild).map(item => item.subchild))];
                subchildren.forEach(s => {
                    subchildSelect.append(`<option value="${s}">${s}</option>`);
                });

                let directUrlMatch = availableMasterData.find(item => item.parent === pVal && item.child === cVal && !item.subchild);
                if (directUrlMatch) {
                    urlInput.val(directUrlMatch.url);
                    subchildSelect.prop('disabled', true);
                } else {
                    subchildSelect.prop('disabled', false);
                }
            });

            subchildSelect.change(function() {
                let pVal = parentSelect.val();
                let cVal = childSelect.val();
                let sVal = $(this).val();

                let directUrlMatch = availableMasterData.find(item => item.parent === pVal && item.child === cVal && item.subchild === sVal);
                if (directUrlMatch) {
                    urlInput.val(directUrlMatch.url);
                } else {
                    urlInput.val('');
                }
            });
        });
    </script>

</body>

</html>