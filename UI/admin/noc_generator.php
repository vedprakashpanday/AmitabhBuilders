<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// लॉगिन चेक
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

// ==========================================
// 0. FETCH EMPLOYEE & ASSOCIATE FOR DATALIST (WITH ERROR CHECK & COLLATION)
// ==========================================
$emp_assoc_list = [];
$db_error_msg = ""; // Error save karne ke liye variable

try {
    $query = "
        SELECT 
            full_name COLLATE utf8mb4_general_ci as name, 
            member_id COLLATE utf8mb4_general_ci as id, 
            communication_address COLLATE utf8mb4_general_ci as address, 
            doj COLLATE utf8mb4_general_ci as date_of_joining,
            d_o_l COLLATE utf8mb4_general_ci as date_of_leaving,
            'Employee' COLLATE utf8mb4_general_ci as role
        FROM adm_regist where emp_status='active'
        UNION ALL
        SELECT 
            m_name COLLATE utf8mb4_general_ci as name, 
            mem_sid COLLATE utf8mb4_general_ci as id, 
            address COLLATE utf8mb4_general_ci as address, 
            doj COLLATE utf8mb4_general_ci as date_of_joining,
            d_o_l COLLATE utf8mb4_general_ci as date_of_leaving,
            'Marketing Associate' COLLATE utf8mb4_general_ci as role
        FROM tbl_regist where status='active'
        ORDER BY name ASC
    ";
    $stmt = $pdo->query($query);
    if ($stmt) {
        $emp_assoc_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $db_error_msg = $e->getMessage();
}

// ==========================================
// 1. AUTO CREATE TABLE FOR NOC
// ==========================================
$tableQuery = "CREATE TABLE IF NOT EXISTS `tbl_noc` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_name` varchar(150) DEFAULT NULL,
  `emp_code` varchar(100) DEFAULT NULL,
  `emp_address` text DEFAULT NULL,
  `role_type` varchar(100) DEFAULT 'Marketing Associate / Employee',
  `from_date` date DEFAULT NULL,
  `to_date` date DEFAULT NULL,
  `auth_name` varchar(150) DEFAULT NULL,
  `auth_designation` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
$pdo->exec($tableQuery);

// ==========================================
// 2. HANDLE DELETE
// ==========================================
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    $pdo->prepare("DELETE FROM tbl_noc WHERE id=?")->execute([$del_id]);
    echo "<script>alert('NOC Deleted Successfully!'); window.location.href='noc_generator.php';</script>";
    exit;
}

// ==========================================
// 3. HANDLE FORM SAVE / UPDATE
// ==========================================
if (isset($_POST['save_noc']) || isset($_POST['update_noc'])) {
    $id = $_POST['id'] ?? '';

    $data = [
        $_POST['emp_name'],
        $_POST['emp_code'],
        $_POST['emp_address'],
        $_POST['role_type'],
        $_POST['from_date'],
        $_POST['to_date'],
        $_POST['auth_name'],
        $_POST['auth_designation']
    ];

    if (empty($id)) {
        $sql = "INSERT INTO tbl_noc (
            emp_name, emp_code, emp_address, role_type, from_date, to_date, auth_name, auth_designation
        ) VALUES (?,?,?,?,?,?,?,?)";
        $pdo->prepare($sql)->execute($data);
        $msg = "Saved";
    } else {
        $sql = "UPDATE tbl_noc SET 
            emp_name=?, emp_code=?, emp_address=?, role_type=?, from_date=?, to_date=?, auth_name=?, auth_designation=? 
            WHERE id=?";
        $data[] = $id;
        $pdo->prepare($sql)->execute($data);
        $msg = "Updated";
    }
    echo "<script>alert('NOC $msg Successfully!'); window.location.href='noc_generator.php';</script>";
    exit;
}

// Fetch for Edit
$editData = [];
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_noc WHERE id=?");
    $stmt->execute([$_GET['edit_id']]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ==========================================
// 4. PRINT VIEW HANDLER (Isolated A4 Print)
// ==========================================
if (isset($_GET['print_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_noc WHERE id=?");
    $stmt->execute([$_GET['print_id']]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) die("NOC not found!");
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <title>Print NOC - <?= htmlspecialchars($p['emp_name']) ?></title>
        <style>
            @page {
                size: A4 portrait;
                margin: 5mm !important;
            }

            body {
                font-family: 'Times New Roman', Times, serif;
                color: #000;
                font-size: 15px;
                line-height: 1.5;
                margin: 0;
                padding: 10px;
            }

            .header-wrap {
                display: flex;
                align-items: center;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
                margin-bottom: 20px;
                width: 100%;
                position: relative;
                z-index: 1;
                background: #fff;
            }

            .header-logo {
                width: 22%;
                text-align: left;
            }

            .logo-image {
                width: 140px;
                height: auto;
            }

            .iso {
                font-size: 8px;
                color: #c00000;
                font-weight: bold;
                margin-top: 5px;
                text-align: center;
                width: 140px;
            }

            .header-text {
                width: 78%;
                text-align: center;
            }

            .company-title {
                font-size: 21px;
                font-weight: 900;
                letter-spacing: 0.5px;
                margin-bottom: 3px;
                color: #000;
            }

            .cin-text {
                font-size: 13px;
                font-weight: bold;
                margin-bottom: 5px;
            }

            .small-text {
                font-size: 11px;
                line-height: 1.3;
            }

            .watermark {
                position: fixed;
                top: 45%;
                left: 50%;
                transform: translate(-50%, -50%);
                opacity: 0.08;
                pointer-events: none;
                z-index: -1;
            }

            .watermark img {
                width: 500px;
            }

            .doc-title {
                text-align: center;
                font-size: 20px;
                font-weight: bold;
                text-decoration: underline;
                margin-bottom: 20px;
                margin-top: 10px;
            }

            .content {
                text-align: justify;
                padding: 0 10px;
            }

            .content p {
                margin-bottom: 12px;
            }

            .bold {
                font-weight: bold;
            }

            .emp-details {
                margin-bottom: 20px;
                line-height: 1.8;
            }

            .emp-details span {
                display: inline-block;
                min-width: 130px;
                font-weight: bold;
            }

            .emp-details .val {
                font-weight: bold;
                border-bottom: 1px dashed #000;
                padding: 0 10px;
            }

            .signature-box {
                margin-top: 40px;
                padding: 0 10px;
                page-break-inside: avoid;
            }

            .signature-col {
                font-weight: bold;
                line-height: 1.5;
            }
        </style>
    </head>

    <body onload="window.print()">
        <div class="watermark"><img src="../../image/harihomes1-logo.png" /></div>

        <div class="header-wrap">
            <div class="header-logo">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <div class="iso">(An ISO 9001:2015 Certified Company)</div>
            </div>
            <div class="header-text">
                <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                <div class="small-text">Phone : <b>9060218 - 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
            </div>
        </div>

        <div class="doc-title">NO OBJECTION CERTIFICATE (NOC)</div>

        <div class="content">
            <div class="emp-details">
                This is to certify that Mr./Ms. <span class="val" style="min-width: 300px;"><?= strtoupper($p['emp_name']) ?></span><br>
                <span>Employee Code:</span> <span class="val" style="min-width: 200px;"><?= strtoupper($p['emp_code']) ?></span><br>
                <span>Address:</span> <span class="val" style="min-width: 450px;"><?= strtoupper($p['emp_address']) ?></span>
            </div>

            <p>was associated with our company <b>Amitabh Builders and Developers Pvt. Ltd.</b> as a <b><?= strtoupper($p['role_type']) ?></b>. He/She worked with the company from <b><?= date('d-m-Y', strtotime($p['from_date'])) ?></b> to <b><?= date('d-m-Y', strtotime($p['to_date'])) ?></b>, providing services related to the company’s real estate activities and projects.</p>

            <p>During the tenure with the company, he/she followed all the rules, terms, policies, and professional standards of the organization. The concerned employee/marketing associate has also acknowledged and accepted all the policies and guidelines of the company and has complied with them during the period of engagement.</p>

            <p>It is further certified that all types of financial dealings, documentation procedures, and official formalities between the company and the concerned employee/marketing associate have been duly completed. The employee/associate has returned all items issued by the company, such as ID Card, SIM Card, Mobile Number, Office Instruments, Documents, or any other company property, if any, to the company.</p>

            <p>Therefore, the company has no objection if the concerned person wishes to work with any other organization, pursue business opportunities, or continue their professional career elsewhere.</p>

            <p>The company appreciates the contribution made by the individual during the period of association and wishes them success in their professional journey.</p>

            <p>I wish you a bright and prosperous future in your life and career. May you continue to grow and achieve greater success in the years ahead.</p>

            <p>This certificate is being issued upon the request of the concerned individual for their official and personal use.</p>

            <div class="signature-box">
                <p>For <b>Amitabh Builders and Developers Pvt. Ltd.</b></p>
                <br><br><br>
                <div class="signature-col">
                    Authorized Signatory<br>
                    Name: <span style="font-weight:normal; border-bottom:1px dashed #000; padding:0 5px;"><?= strtoupper($p['auth_name']) ?></span><br>
                    Designation: <span style="font-weight:normal; border-bottom:1px dashed #000; padding:0 5px;"><?= strtoupper($p['auth_designation']) ?></span>
                </div>
            </div>
        </div>
    </body>

    </html>
<?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | NOC Generator</title>
 <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link href="../assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themify-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .section-title {
            background: #5472d4;
            color: white;
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 20px;
            margin-top: 10px;
        }

        .form-label {
            font-weight: bold;
            font-size: 12px;
            color: #444;
        }

        .custom-card {
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            padding: 25px;
            background: #fff;
            margin-bottom: 30px;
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
                            <div class="col-12">
                                <h4 class="text-dark fw-bold mb-4"><i class="mdi mdi-certificate text-primary me-2"></i> NOC Certificate Generator</h4>
                            </div>
                        </div>

                        <div class="custom-card">

                            <?php if (!empty($db_error_msg)): ?>
                                <div class="alert alert-danger fw-bold"><i class="mdi mdi-alert"></i> Datalist Error: <?= htmlspecialchars($db_error_msg) ?></div>
                            <?php endif; ?>
                            <?php if (empty($emp_assoc_list) && empty($db_error_msg)): ?>
                                <div class="alert alert-warning fw-bold"><i class="mdi mdi-information"></i> No Employees/Associates found in database or tables might be empty.</div>
                            <?php endif; ?>

                            <form method="POST">
                                <input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">

                                <div class="section-title"><i class="mdi mdi-account-details"></i> 1. Employee / Associate Details</div>

                                <div class="row mb-4 border-bottom pb-3">
                                    <div class="col-md-12">
                                        <label class="form-label text-primary" style="font-size: 14px;">🔍 Search Employee / Associate (Auto-Fill)</label>
                                        <input type="text" id="search_emp" class="form-control border-primary bg-primary-subtle fw-bold" list="empAssocList" placeholder="Type Name or ID to search...">
                                        <datalist id="empAssocList">
                                            <?php foreach ($emp_assoc_list as $user): ?>
                                                <option value="<?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['id']) ?>)"></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="emp_name" id="emp_name" class="form-control" value="<?= $editData['emp_name'] ?? '' ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Employee Code</label>
                                        <input type="text" name="emp_code" id="emp_code" class="form-control" value="<?= $editData['emp_code'] ?? '' ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Role Type</label>
                                        <select name="role_type" id="role_type" class="form-select" required>
                                            <option value="Marketing Associate / Employee" <?= (isset($editData['role_type']) && $editData['role_type'] == 'Marketing Associate / Employee') ? 'selected' : '' ?>>Both (Marketing Associate / Employee)</option>
                                            <option value="Marketing Associate" <?= (isset($editData['role_type']) && $editData['role_type'] == 'Marketing Associate') ? 'selected' : '' ?>>Marketing Associate</option>
                                            <option value="Employee" <?= (isset($editData['role_type']) && $editData['role_type'] == 'Employee') ? 'selected' : '' ?>>Employee</option>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Full Address</label>
                                        <input type="text" name="emp_address" id="emp_address" class="form-control" value="<?= $editData['emp_address'] ?? '' ?>" required>
                                    </div>
                                </div>

                                <div class="section-title"><i class="mdi mdi-calendar-clock"></i> 2. Tenure Details</div>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">From Date</label>
                                        <input type="date" name="from_date" id="from_date" class="form-control" value="<?= $editData['from_date'] ?? '' ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">To Date</label>
                                        <input type="date" name="to_date" class="form-control" value="<?= $editData['to_date'] ?? '' ?>" required>
                                    </div>
                                </div>

                                <div class="section-title bg-dark"><i class="mdi mdi-fountain-pen"></i> 3. Authorized Signatory Details</div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label class="form-label">Name</label>
                                        <input type="text" name="auth_name" class="form-control border-dark" value="<?= $editData['auth_name'] ?? 'AMITABH KUMAR' ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Designation</label>
                                        <input type="text" name="auth_designation" class="form-control border-dark" value="<?= $editData['auth_designation'] ?? 'Director' ?>" required>
                                    </div>
                                </div>

                                <div class="text-center border-top pt-4">
                                    <button type="submit" name="<?= isset($editData['id']) ? 'update_noc' : 'save_noc' ?>" class="btn <?= isset($editData['id']) ? 'btn-warning' : 'btn-primary' ?> px-5 py-2 fw-bold fs-5 shadow">
                                        <?= isset($editData['id']) ? 'UPDATE NOC' : 'GENERATE NOC' ?>
                                    </button>
                                    <?php if (isset($editData['id'])): ?>
                                        <a href="noc_generator.php" class="btn btn-secondary px-4 py-2 fw-bold fs-5 shadow ms-2">Cancel Edit</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>

                        <div class="custom-card">
                            <h4 class="fw-bold mb-4">Generated NOCs</h4>
                            <div class="table-responsive">
                                <table id="nocTable" class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Emp Code</th>
                                            <th>Role</th>
                                            <th>Tenure</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $nocs = $pdo->query("SELECT * FROM tbl_noc ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($nocs as $row):
                                        ?>
                                            <tr>
                                                <td class="fw-bold"><?= $row['id'] ?></td>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['emp_name']) ?></td>
                                                <td><?= htmlspecialchars($row['emp_code']) ?></td>
                                                <td><span class="badge bg-secondary"><?= htmlspecialchars($row['role_type']) ?></span></td>
                                                <td><?= date('d-M-y', strtotime($row['from_date'])) ?> <br>to<br> <?= date('d-M-y', strtotime($row['to_date'])) ?></td>
                                                <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                                <td>
                                                    <div class="d-flex gap-1 flex-wrap">
                                                        <a href="?print_id=<?= $row['id'] ?>" target="_blank" class="btn btn-success btn-sm text-white fw-bold"><i class="mdi mdi-printer"></i> Print</a>
                                                        <a href="?edit_id=<?= $row['id'] ?>" class="btn btn-warning btn-sm fw-bold"><i class="mdi mdi-pencil"></i> Edit</a>
                                                        <a href="?delete_id=<?= $row['id'] ?>" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('Are you sure you want to delete this NOC?')"><i class="mdi mdi-delete"></i></a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                    <?php include "adminfooter.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        const usersData = <?= json_encode($emp_assoc_list) ?>;

        $(document).ready(function() {
            $('#nocTable').DataTable({
                "order": [
                    [0, "desc"]
                ],
                "pageLength": 10
            });

            // 🔥 AUTO FILL LOGIC 🔥
            $('#search_emp').on('input', function() {
                let val = $(this).val().trim();
                let match = val.match(/\((.*?)\)$/);
                if (match) {
                    let id = match[1];
                    let user = usersData.find(u => u.id === id);
                    if (user) {
                        $('#emp_name').val(user.name);
                        $('#emp_code').val(user.id);
                        $('#role_type').val(user.role);
                        $('#emp_address').val(user.address ? user.address : '');

                        if (user.date_of_joining && user.date_of_joining !== '0000-00-00' && user.date_of_joining !== '0000-00-00 00:00:00') {
                            $('#from_date').val(user.date_of_joining.split(' ')[0]);
                        } else {
                            $('#from_date').val('');
                        }

                        
                        if (user.date_of_leaving && user.date_of_leaving !== '0000-00-00' && user.date_of_leaving !== '0000-00-00 00:00:00') {
                            $('#to_date').val(user.date_of_leaving.split(' ')[0]);
                        } else {
                            $('#to_date').val('');
                        }
                    }
                }
            });
        });
    </script>
</body>

</html>