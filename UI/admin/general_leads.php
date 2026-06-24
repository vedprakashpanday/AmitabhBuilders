<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in and has admin status
if (!isset($_SESSION['sponsor_id'])) {
    header('Location: ../../adminlogin.php');
    exit();
}

require '../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Common fields
    $cust_name           = $_POST['cus_name'] ?? '';
    $mobile              = $_POST['mobile'] ?? '';
    $alternate_no        = $_POST['alternate_no'] ?? '';
    $address             = $_POST['address'] ?? '';
    $date                = !empty($_POST['date']) ? $_POST['date'] : null;
    $interested_for      = $_POST['interested_for'] ?? null;
    $status              = 'General'; // 🔥 Fixed to General
    $followup_date       = !empty($_POST['followup_date']) ? $_POST['followup_date'] : null;
    $remark              = $_POST['remark'] ?? '';
    $assigned_telecaller = $_POST['telecaller'] ?? ''; // 🔥 Brought back Telecaller assignment
    $email               = $_POST['email'] ?? '';
    $followup_month      = $_POST['followup_month'] ?? '';
    $reference           = $_POST['reference'] ?? '-';
    $required_for        = $_POST['required_for'] ?? "-";
    $refer_by            = strtoupper(trim($_POST['refer_by'] ?? "-"));
    $budget              = $_POST['budget'] ?? "-";
    $created_at          = date('Y-m-d H:i:s');

    /* =======================
       INSERT NEW RECORD
    ======================== */
    if (isset($_POST['submit'])) {

        $stmt = $pdo->prepare("
            INSERT INTO interested_customer
            (assigned_telecaller, cust_name, mobile, alternate_no, address, date, interested_for, status, followup_date, followup_month, remark, email, required_for, reference, refer_by, budget, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
                    <p>Regards,<br>Amitabh Builders & Developers<br>📞 9472467007</p>
                ";
                $mail->send();
            } catch (Exception $e) {
            }
        }

        echo "<script>
                alert('General Lead Added Successfully');
                window.location.href='general_leads.php';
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
                assigned_telecaller = ?, cust_name = ?, mobile = ?, alternate_no = ?, address = ?, date = ?, interested_for = ?, status = ?, followup_date = ?, followup_month = ?, remark = ?, email = ?, reference = ?, required_for = ?, refer_by =?, budget = ?, created_at = ?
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
            $id
        ]);

        echo "<script>
                alert('General Lead Updated Successfully');
                window.location.href='general_leads.php';
              </script>";
        exit;
    }
}

// Fetch single record for edit
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM interested_customer WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $edit_id = $_GET['id'];
}

// Delete record
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM interested_customer WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    echo "<script>alert('Customer Deleted'); window.location.href='general_leads.php';</script>";
}
?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>General Leads | Amitabh Builders</title>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <style>
        .franchiseSidebar:hover {
            background: #ff9027 !important;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper rounded">
                <div class="franchise_nav_menu">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>

                <div class="content-wrapper ">
                    <div class="card col-11">
                        <div class="p-3 mb-5 container rounded" style="background: #fff; box-shadow: 1px 3px 12px 4px #988f8f;">

                            <h2>Add General Leads Data</h2>
                            <hr>
                            <div class="card shadow rounded-4">
                                <div class="card-header bg-primary text-white rounded-top-4">
                                    <h4 class="mb-0"><?php echo isset($edit_id) ? 'Edit General Lead' : 'Add New General Lead'; ?></h4>
                                </div>
                                <div class="card-body p-4">
                                    <form method="post">
                                        <input type="hidden" name="edit_id" value="<?php echo $edit_id ?? ''; ?>">
                                        <div class="row">
                                            <div class="mb-3 col-md-6">
                                                <label class="form-label fw-semibold">Lead's Name</label>
                                                <input type="text" class="form-control" name="cus_name" required placeholder="Enter Lead's Name" value="<?php echo $edit_data['cust_name'] ?? ''; ?>">
                                            </div>
                                            <div class="mb-3 col-md-6">
                                                <label class="form-label fw-semibold">Assigned Tele-Caller</label>
                                                <select name="telecaller" class="form-control">
                                                    <option value="">Select Telecaller</option>
                                                    <?php
                                                    $stmt = $pdo->prepare("SELECT ta.emp_code,ar.full_name AS emp_name FROM tbl_access ta JOIN adm_regist ar ON ta.emp_code = ar.member_id");
                                                    $stmt->execute();
                                                    $accessList = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    $selectedTelecaller = $edit_data['assigned_telecaller'] ?? '';
                                                    if (!empty($accessList)):
                                                        foreach ($accessList as $row):
                                                            $selected = ($row['emp_code'] == $selectedTelecaller) ? 'selected' : '';
                                                    ?>
                                                            <option value="<?= htmlspecialchars($row['emp_code']) ?>" <?= $selected ?>>
                                                                <?= htmlspecialchars($row['emp_code']) ?> - <?= htmlspecialchars($row['emp_name']) ?>
                                                            </option>
                                                        <?php endforeach;
                                                    else: ?>
                                                        <option value="">No Telecallers Available</option>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Mobile Number</label>
                                                <input type="text" class="form-control" name="mobile" placeholder="Enter Mobile Number" value="<?php echo $edit_data['mobile'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Alternate Number</label>
                                                <input type="text" class="form-control" name="alternate_no" placeholder="Alternate Number" value="<?php echo $edit_data['alternate_no'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Email Id</label>
                                                <input type="email" class="form-control" name="email" placeholder="Enter Email" value="<?php echo $edit_data['email'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Date of Calling</label>
                                                <input type="date" class="form-control" name="date" value="<?php echo $edit_data['date'] ?? ''; ?>">
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-semibold">Address</label>
                                                <input type="text" class="form-control" name="address" placeholder="Customer Address" value="<?php echo $edit_data['address'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Reference</label>
                                                <select name="reference" class="form-control">
                                                    <option value="">-- Select --</option>
                                                    <option value="ADMIN" <?php if (($edit_data['reference'] ?? '') == 'ADMIN') echo 'selected'; ?>>Admin</option>
                                                    <option value="MARKETING" <?php if (($edit_data['reference'] ?? '') == 'MARKETING') echo 'selected'; ?>>Marketing</option>
                                                    <option value="OTHER" <?php if (($edit_data['reference'] ?? '') == 'OTHER') echo 'selected'; ?>>Others</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Refer By</label>
                                                <input type="text" class="form-control" name="refer_by" placeholder="Refer By Name" value="<?php echo $edit_data['refer_by'] ?? ''; ?>">
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Interested For</label>
                                                <select name="interested_for" class="form-control">
                                                    <option value="">-- Select --</option>
                                                    <option value="villa" <?php if (($edit_data['interested_for'] ?? '') == 'villa') echo 'selected'; ?>>Villa</option>
                                                    <option value="plot" <?php if (($edit_data['interested_for'] ?? '') == 'plot') echo 'selected'; ?>>Plot</option>
                                                    <option value="villa&plot" <?php if (($edit_data['interested_for'] ?? '') == 'villa&plot') echo 'selected'; ?>>Villa & Plot</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Required For</label>
                                                <select name="required_for" class="form-control">
                                                    <option value="">-- Select Phase --</option>
                                                    <?php
                                                    $stmt = $pdo->prepare("SELECT phase_name FROM tbl_phase");
                                                    $stmt->execute();
                                                    $phases = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($phases as $phase):
                                                        $phaseName = $phase['phase_name'];
                                                        $selected = (($edit_data['required_for'] ?? '') === $phaseName) ? 'selected' : '';
                                                    ?>
                                                        <option value="<?= htmlspecialchars($phaseName) ?>" <?= $selected ?>><?= htmlspecialchars($phaseName) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Budget</label>
                                                <input type="text" class="form-control" name="budget" placeholder="Budget" value="<?php echo $edit_data['budget'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label fw-semibold">Status</label>
                                                <select name="status" class="form-control" readonly style="pointer-events: none; background-color: #f1f1f1;">
                                                    <option value="General" selected>General</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Follow-up Date</label>
                                                <input type="date" class="form-control" name="followup_date" value="<?php echo $edit_data['followup_date'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Follow-up Month</label>
                                                <select name="followup_month" class="form-control">
                                                    <option value="">-- Select Month --</option>
                                                    <?php
                                                    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                                                    foreach ($months as $m) {
                                                        $sel = ($edit_data['followup_month'] ?? '') == $m ? 'selected' : '';
                                                        echo "<option value='$m' $sel>$m</option>";
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Remarks</label>
                                                <input type="text" class="form-control" name="remark" placeholder="Enter Remark Here" value="<?php echo $edit_data['remark'] ?? ''; ?>">
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <button type="submit" name="<?php echo isset($edit_id) ? 'update' : 'submit'; ?>" class="btn btn-success px-4 rounded-pill">
                                                <?php echo isset($edit_id) ? 'Update' : 'Add'; ?> General Lead
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <hr>
                            <h4 class="my-3 py-3">Download General Leads List</h4>
                            <hr>
                            <div class="container my-4">
                                <div class="card shadow-sm py-4">
                                    <div class="card-body">
                                        <div class="row align-items-end">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">From Date</label>
                                                <input type="date" id="fromDate" class="form-control">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">To Date</label>
                                                <input type="date" id="toDate" class="form-control">
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel()"><i class="mdi mdi-download"></i> Download Excel</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-primary w-100" onclick="printTable()"><i class="mdi mdi-printer"></i> Print</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel()">📥 Today Excel</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-primary w-100" onclick="printTable()">🖨 Today Print</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <h4 class="my-3 py-3">Download General Leads List MonthWise</h4>
                            <hr>
                            <div class="container my-4">
                                <div class="card shadow-sm py-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-semibold">Follow-up Month</label>
                                                <select name="followup_month" id="followup_month" class="form-control">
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
                                            <div class="col-md-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel1()">📥 Download Excel</button>
                                            </div>
                                            <div class="col-md-3">
                                                <button class="btn btn-primary w-100" onclick="printTable1()">🖨 Print</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <h4 class="my-3 py-3">Search By Refer</h4>
                            <hr>
                            <div class="container my-4">
                                <div class="card shadow-sm py-4">
                                    <div class="card-body">
                                        <div class="row align-items-end">
                                            <?php
                                            $stmt = $pdo->prepare("SELECT DISTINCT refer_by FROM interested_customer WHERE refer_by IS NOT NULL AND refer_by != '' ORDER BY refer_by ASC");
                                            $stmt->execute();
                                            $referList = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                            ?>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Refer By</label>
                                                <input type="text" id="referBy" name="refer_by" class="form-control" list="referByList" placeholder="Enter ReferBy">
                                                <datalist id="referByList">
                                                    <?php foreach ($referList as $refer): ?>
                                                        <option value="<?= htmlspecialchars($refer) ?>">
                                                        <?php endforeach; ?>
                                                </datalist>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">From Date</label>
                                                <input type="date" id="fromDate1" class="form-control">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">To Date</label>
                                                <input type="date" id="toDate1" class="form-control">
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel2()">📥 Download Excel</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-primary w-100" onclick="printTable2()">🖨 Print</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel2()">📥 Today Excel</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-primary w-100" onclick="printTable2()">🖨 Today Print</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <h4 class="my-3 py-3">Search By Budget</h4>
                            <hr>
                            <div class="container my-4">
                                <div class="card shadow-sm py-4">
                                    <div class="card-body">
                                        <div class="row align-items-end">
                                            <div class="col-md-2">
                                                <label class="form-label fw-bold">Refer By</label>
                                                <input type="text" id="referBy1" name="refer_by1" class="form-control" list="referByList" placeholder="Enter ReferBy">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold">Budget FROM</label>
                                                <input type="text" class="form-control" name="budget_from" id="budget_from" placeholder="Budget From">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold">Budget To</label>
                                                <input type="text" class="form-control" name="budget_to" id="budget_to" placeholder="Budget To">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-bold">From Date</label>
                                                <input type="date" id="fromDate2" class="form-control">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-bold">To Date</label>
                                                <input type="date" id="toDate2" class="form-control">
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel3()">📥 Download Excel</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-primary w-100" onclick="printTable3()">🖨 Print</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-success w-100" onclick="downloadExcel3()">📥 Today Excel</button>
                                            </div>
                                            <div class="col-md-3 mt-3">
                                                <button class="btn btn-primary w-100" onclick="printTable2()">🖨 Today Print</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <h4 class="my-3 py-3">General Leads List</h4>
                            <hr>
                            <div class="table-responsive mt-3" style="overflow-x:auto;">
                                <table class="table table-bordered table-striped" style="min-width: 1600px;" id="genemployeeTable">
                                    <thead class="table-dark text-dark">
                                        <tr>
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
                                    <tbody></tbody>
                                </table>

                                <div id="printArea" style="display:none" class="text-center">
                                    <div class="header-text ">
                                        <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                                        <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                                        <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                                        <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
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
                                        <tbody id="tableBody"></tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                        <?php include "adminfooter.php"; ?>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
        <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
        <script src="../resources/js/off-canvas.js"></script>
        <script src="../resources/js/hoverable-collapse.js"></script>
        <script src="../resources/js/template.js"></script>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

        <?php
        // PHP ARRAY PREPARATION FOR GENERAL STATUS ONLY
        $genCustomers = $pdo->query("SELECT * FROM interested_customer WHERE status = 'General' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $genData = [];
        $j = 1;
        foreach ($genCustomers as $row) {
            $action = '<a href="?id=' . $row['id'] . '" class="btn btn-sm btn-success">Update</a> ' .
                '<form method="post" class="d-inline" onsubmit="return confirm(\'Delete this record?\');">' .
                '<input type="hidden" name="delete_id" value="' . $row['id'] . '">' .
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
            var generalData = <?= json_encode($genData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

            $(document).ready(function() {
                var table = $('#genemployeeTable').DataTable({
                    data: generalData,
                    dom: 'Bfrtip',
                    pageLength: 10,
                    buttons: [{
                        extend: 'excelHtml5',
                        text: 'Export Excel',
                        className: 'btn btn-success fw-bold mb-3',
                        filename: function() {
                            return "General_Leads_" + new Date().toLocaleString('default', {
                                month: 'long'
                            }).toLowerCase();
                        },
                        exportOptions: {
                            columns: function(idx, data, node) {
                                var header = $('#genemployeeTable thead th').eq(idx).text().trim().toLowerCase();
                                return header !== "action";
                            },
                            modifier: {
                                page: 'all'
                            },
                            format: {
                                body: function(data, row, column, node) {
                                    let cellData = (data !== null && data !== undefined) ? data.toString() : "";
                                    if (cellData.includes("<img") || cellData.includes("<a")) {
                                        return "Available on Website";
                                    }
                                    let cleanText = cellData.replace(/<\/?[^>]+(>|$)/g, "").trim();
                                    if (cleanText === "") {
                                        return "-";
                                    }
                                    return cleanText;
                                }
                            }
                        }
                    }]
                });
            });

            // Helper functions for Download / Print
            function formatDateForFile(dateStr) {
                let d = new Date(dateStr);
                let day = String(d.getDate()).padStart(2, '0');
                let month = String(d.getMonth() + 1).padStart(2, '0');
                return `${day}-${month}`;
            }

            function getMonthName(monthValue) {
                const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                if (monthValue.includes('-')) {
                    let [year, month] = monthValue.split('-');
                    return `${monthNames[parseInt(month, 10) - 1]} ${year}`;
                }
                if (!isNaN(monthValue)) {
                    let year = new Date().getFullYear();
                    return `${monthNames[parseInt(monthValue, 10) - 1]} ${year}`;
                }
                let year = new Date().getFullYear();
                return `${monthValue} ${year}`;
            }

            // 1. Fetch Followup Data (Date Wise)
            function loadFollowupData(callback = null) {
                var today = new Date().toISOString().split('T')[0];
                let fromDate = document.getElementById('fromDate').value;
                let toDate = document.getElementById('toDate').value;

                if (!fromDate && !toDate) {
                    fromDate = today;
                    toDate = today;
                } else if (!fromDate || !toDate) {
                    alert('Please select From Date and To Date');
                    return;
                }

                let formData = new FormData();
                formData.append('from_date', fromDate);
                formData.append('to_date', toDate);

                fetch('fetch_followup_customers.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        renderTable(data, callback);
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Server error');
                    });
            }

            // 2. Fetch Followup Data (Month Wise)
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
                        let rows = Array.isArray(data) ? data : (data.data ?? []);
                        renderTable(rows, callback);
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Server error');
                    });
            }

            // 3. Fetch Followup Data (Refer Wise)
            function loadFollowupData2(callback = null) {
                var today = new Date().toISOString().split('T')[0];
                let referBy = document.getElementById('referBy').value;
                let fromDate = document.getElementById('fromDate1').value;
                let toDate = document.getElementById('toDate1').value;

                if (!fromDate && !toDate) {
                    fromDate = today;
                    toDate = today;
                } else if (!fromDate || !toDate) {
                    alert('Please select From Date and To Date');
                    return;
                }

                let formData = new FormData();
                formData.append('from_date', fromDate);
                formData.append('to_date', toDate);
                formData.append('refer_by', referBy);

                fetch('fetch_refer_customers.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        renderTable(data, callback);
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Server error');
                    });
            }

            // 4. Fetch Followup Data (Budget Wise)
            function loadFollowupData3(callback = null) {
                var today = new Date().toISOString().split('T')[0];
                let referBy = document.getElementById('referBy1').value;
                let budgetFrom = document.getElementById('budget_from').value;
                let budgetTo = document.getElementById('budget_to').value;
                let fromDate = document.getElementById('fromDate2').value;
                let toDate = document.getElementById('toDate2').value;

                if (!fromDate && !toDate) {
                    fromDate = today;
                    toDate = today;
                } else if (!fromDate || !toDate) {
                    alert('Please select From Date and To Date');
                    return;
                }

                let formData = new FormData();
                formData.append('from_date', fromDate);
                formData.append('to_date', toDate);
                formData.append('refer_by', referBy);
                formData.append('budget_from', budgetFrom);
                formData.append('budget_to', budgetTo);

                fetch('fetch_budget_customers.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        renderTable(data, callback);
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Server error');
                    });
            }

            // 🔥 COMMON RENDER FUNCTION (Filters for 'General' Status Only) 🔥
            function renderTable(data, callback) {
                let tbody = document.getElementById('tableBody');
                tbody.innerHTML = '';
                if (data.length === 0) {
                    alert('No record found');
                    return;
                }

                let i = 1;
                let hasGeneralRecords = false;

                data.forEach(row => {
                    if (row.status === 'General') {
                        hasGeneralRecords = true;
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
                    }
                });

                if (!hasGeneralRecords) {
                    alert('No "General" status records found in this range.');
                    return;
                }

                if (callback) callback();
            }

            // ================= EXCEL EXPORT FUNCTIONS =================
            function downloadExcel() {
                loadFollowupData(() => {
                    let from = formatDateForFile(document.getElementById('fromDate').value || new Date());
                    let to = formatDateForFile(document.getElementById('toDate').value || new Date());
                    let table = document.getElementById("excelTable");
                    let workbook = XLSX.utils.table_to_book(table, {
                        sheet: "General Leads"
                    });
                    XLSX.writeFile(workbook, `general_leads_${from}_to_${to}.xlsx`);
                });
            }

            function downloadExcel1() {
                loadFollowupData1(() => {
                    let monthValue = document.getElementById('followup_month').value;
                    let monthName = monthValue ? getMonthName(monthValue) : 'Month';
                    let table = document.getElementById("excelTable");
                    let workbook = XLSX.utils.table_to_book(table, {
                        sheet: "General Leads"
                    });
                    XLSX.writeFile(workbook, `general_leads_${monthName}.xlsx`);
                });
            }

            function downloadExcel2() {
                loadFollowupData2(() => {
                    let from = formatDateForFile(document.getElementById('fromDate1').value || new Date());
                    let to = formatDateForFile(document.getElementById('toDate1').value || new Date());
                    let table = document.getElementById("excelTable");
                    let workbook = XLSX.utils.table_to_book(table, {
                        sheet: "General Leads"
                    });
                    XLSX.writeFile(workbook, `general_leads_refer_${from}_to_${to}.xlsx`);
                });
            }

            function downloadExcel3() {
                loadFollowupData3(() => {
                    let from = formatDateForFile(document.getElementById('fromDate2').value || new Date());
                    let to = formatDateForFile(document.getElementById('toDate2').value || new Date());
                    let table = document.getElementById("excelTable");
                    let workbook = XLSX.utils.table_to_book(table, {
                        sheet: "General Leads"
                    });
                    XLSX.writeFile(workbook, `general_leads_budget_${from}_to_${to}.xlsx`);
                });
            }

            // ================= PRINT FUNCTIONS =================
            function doPrint() {
                let content = document.getElementById('printArea').innerHTML;
                let win = window.open('', '', 'width=1200,height=800');
                win.document.write(`
        <html>
        <head>
            <title>Print General Leads</title>
            <style>
                @page { size: A4 landscape; margin: 8mm; }
                body { font-family: Arial, sans-serif; font-size: 10px; }
                .print-wrapper { border: 1px solid #000; padding: 8px; }
                table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 15px; }
                thead { background: #f2f2f2; }
                th, td { border: 1px solid #000; padding: 4px; vertical-align: top; word-wrap: break-word; text-align: center; }
                .header-text { width: 100%; text-align: center; margin-bottom: 12px; }
                .company-title { font-size: 22px; font-weight: 700; margin: 0; }
                .cin-text { font-size: 13px; font-weight: 600; margin-bottom: 4px; }
                .small-text { font-size: 12px; line-height: 1.4; }
                tr { page-break-inside: avoid; }
            </style>
        </head>
        <body>
            <div class="print-wrapper">${content}</div>
        </body>
        </html>
        `);
                win.document.close();
                win.focus();
                setTimeout(() => {
                    win.print();
                }, 500);
            }

            function printTable() {
                loadFollowupData(doPrint);
            }

            function printTable1() {
                loadFollowupData1(doPrint);
            }

            function printTable2() {
                loadFollowupData2(doPrint);
            }

            function printTable3() {
                loadFollowupData3(doPrint);
            }
        </script>
</body>

</html>