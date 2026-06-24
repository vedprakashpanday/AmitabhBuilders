<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in and has admin status
if (!isset($_SESSION['sponsor_id'])) {
    header('Location: ../../adminlogin.php'); // Redirect to admin login
    exit();
}


require '../../vendor/autoload.php'; 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// require 'PHPMailer/src/Exception.php';
// require 'PHPMailer/src/PHPMailer.php';
// require 'PHPMailer/src/SMTP.php';
if (isset($_POST['action']) && $_POST['action'] === 'assign_telecaller') {

    $telecaller = $_POST['telecaller'];
    $dataFrom   = (int)$_POST['data_from'];
    $dataTo     = (int)$_POST['data_to'];
    $status     = $_POST['status'] ?? 'General';

    // 🔥 Decide condition
    if ($status === 'General') {
        $whereCondition = "status = :status";
        $params = [':status' => 'General'];
    } else {
        $whereCondition = "status != :status";
        $params = [':status' => 'General'];
    }

    // ✅ Total Count (SAFE)
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM interested_customer 
        WHERE $whereCondition
    ");
    $countStmt->execute($params);
    $totalRows = $countStmt->fetchColumn();

    if ($dataTo > $totalRows) {
        echo json_encode([
            'status' => false,
            'message' => "Only $totalRows records available."
        ]);
        exit;
    }

    $limit  = $dataTo - $dataFrom + 1;
    $offset = $dataFrom - 1;

    // ✅ Select IDs
    $selectStmt = $pdo->prepare("
        SELECT id
        FROM interested_customer
        WHERE $whereCondition
        ORDER BY id ASC
        LIMIT :offset, :limit
    ");

    foreach ($params as $key => $val) {
        $selectStmt->bindValue($key, $val);
    }

    $selectStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $selectStmt->bindValue(':limit', $limit, PDO::PARAM_INT);

    $selectStmt->execute();
    $ids = $selectStmt->fetchAll(PDO::FETCH_COLUMN);

    if ($ids) {

        $inQuery = implode(',', array_fill(0, count($ids), '?'));

        $updateStmt = $pdo->prepare("
            UPDATE interested_customer
            SET assigned_telecaller = ?
            WHERE id IN ($inQuery)
        ");

        $updateStmt->execute(array_merge([$telecaller], $ids));

        echo json_encode([
            'status' => true,
            'message' => "Telecaller Assigned Successfully!"
        ]);

    } else {

        echo json_encode([
            'status' => false,
            'message' => "No records found."
        ]);
    }

    exit;
}





// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Common fields
    $cust_name           = $_POST['cus_name'] ?? '';
    $mobile              = $_POST['mobile'] ?? '';
    $alternate_no        = $_POST['alternate_no'] ?? '';
    $address             = $_POST['address'] ?? '';
    $date                = !empty($_POST['date']) ? $_POST['date'] : null;
    $interested_for      = $_POST['interested_for'] ?? null;
    $status              = $_POST['status'] ?? null;
    $followup_date       = !empty($_POST['followup_date']) ? $_POST['followup_date'] : null;
    $remark              = $_POST['remark'] ?? '';
    $assigned_telecaller = $_POST['telecaller'] ?? '';
    $email               = $_POST['email'] ?? '';   // ⭐ customer email
    $followup_month      = $_POST['followup_month'] ?? '';
    $reference           = $_POST['reference'] ?? '-';
    $required_for        = $_POST['required_for'] ?? "-";
    $refer_by = strtoupper(trim($_POST['refer_by'] ?? "-"));
    $budget =$_POST['budget']?? "-";
    $created_at = date('Y-m-d H:i:s');
    /* =======================
       INSERT NEW RECORD
    ======================== */
    if (isset($_POST['submit'])) {

        $stmt = $pdo->prepare("
    INSERT INTO interested_customer
    (
        assigned_telecaller,
        cust_name,
        mobile,
        alternate_no,
        address,
        date,
        interested_for,
        status,
        followup_date,
        followup_month,
        remark,
        email,
        required_for,
        reference,
        refer_by,
        budget,
        created_at
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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

        /* =======================
           SEND EMAIL TO CUSTOMER
        ======================== */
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
                    <p>Regards,<br>
                    Amitabh Builders & Developers<br>
                    📞 9472467007</p>
                ";

                $mail->send();
            } catch (Exception $e) {
                // Email failure ignored but record saved
            }
        }

        echo "<script>
                alert('Customer Added Successfully');
                window.location.href='interested_customer.php';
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
                assigned_telecaller = ?,
                cust_name           = ?,
                mobile              = ?,
                alternate_no        = ?,
                address             = ?,
                date                = ?,
                interested_for      = ?,
                status              = ?,
                followup_date       = ?,
                followup_month      = ?,
                remark              = ?,
                email               = ?,
                reference           = ?,
                required_for        = ?,
                refer_by =?,
                budget = ?,
                created_at = ?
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
    $id   // ✅ id LAST me hona chahiye
]);

        echo "<script>
                alert('Customer Updated Successfully');
                window.location.href='interested_customer.php';
              </script>";
        exit;
    }
}

// Fetch single employee for edit
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM interested_customer WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $edit_id = $_GET['id'];
}

// Delete employee
if (isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM interested_customer WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    echo "<script>alert('Customer Deleted'); window.location.href='interested_customer.php';</script>";
}
?>


<html xmlns="http://www.w3.org/1999/xhtml">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers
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

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">


    <style>
        .navbar .navbar-brand-wrapper .navbar-brand img {
            margin-top: 0px;
        }

        #ct7 {
            color: #fff;
            padding: 18px 8px;
            font-size: 16px;
            font-weight: 900;
        }
    </style>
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


    <style type="text/css">
        /* Chart.js */
        @keyframes chartjs-render-animation {
            from {
                opacity: .99
            }

            to {
                opacity: 1
            }
        }

        .chartjs-render-monitor {
            animation: chartjs-render-animation 1ms
        }
       

        .chartjs-size-monitor,
        .chartjs-size-monitor-expand,
        .chartjs-size-monitor-shrink {
            position: absolute;
            direction: ltr;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            pointer-events: none;
            visibility: hidden;
            z-index: -1
        }

        .chartjs-size-monitor-expand>div {
            position: absolute;
            width: 1000000px;
            height: 1000000px;
            left: 0;
            top: 0
        }

        .chartjs-size-monitor-shrink>div {
            position: absolute;
            width: 200%;
            height: 200%;
            left: 0;
            top: 0
        }


        .franchiseSidebar:hover {
            background: #ff9027 !important;
        }



        /* Form Container */
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
            width: 400px;
            max-width: 100%;
        }

        /* Heading Styling */
        .form-container h2 {
            font-size: 24px;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        /* Form Group */
        .form-group {
            margin-bottom: 20px;
        }

        /* Label Styling */
        .form-group label {
            display: block;
            font-size: 16px;
            margin-bottom: 5px;
            color: #333;
        }

        /* Input Fields */
        .form-group input[type="text"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="file"]:focus {
            border-color: #4A90E2;
            outline: none;
        }

        /* Button Styling */
        .submit-btn {
            width: 100%;
            padding: 12px;
            background-color: #4A90E2;
            color: #fff;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .submit-btn:hover {
            background-color: #357ABD;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .form-container {
                width: 90%;
                padding: 20px;
            }

            .form-container h2 {
                font-size: 20px;
            }
        }
    </style>

    <script type="text/ecmascript">
        var loadFile = function(event) {
            var image = document.getElementById('output');
            image.src = URL.createObjectURL(event.target.files[0]);
        };
    </script>



</head>

<body class="hold-transition skin-blue sidebar-mini" data-new-gr-c-s-check-loaded="14.1223.0" data-gr-ext-installed="">
    <div class="wrapper">
        <div class="container-scroller ">
            <!-- partial -->
            <div class="container-fluid page-body-wrapper rounded">
                <div class="franchise_nav_menu">
                    <?php include "adminheadersidepanel.php"; ?>
                </div>



                <div class="content-wrapper ">
                    <div class="card col-11">
                        <div class="p-3 mb-5 container rounded" style="background: #fff; box-shadow: 1px 3px 12px 4px #988f8f;">

                            <!-- Add/Edit Employee Form -->
                            <h2>Add Interested Leads Data</h2>
                            <hr>
                            <div class="">
                                <div class="card shadow rounded-4">
                                    <div class="card-header bg-primary text-white rounded-top-4">
                                        <h4 class="mb-0">
                                            <?php echo isset($edit_id) ? 'Edit Interested Leads' : 'Add New Interested Leads'; ?>
                                        </h4>
                                    </div>
                                    <div class="card-body p-4">
<form method="post">

    <input type="hidden" name="edit_id" value="<?php echo $edit_id ?? ''; ?>">

    <!-- Customer Name -->
     <div class="row">
    <div class="mb-3 col-md-6">
        <label class="form-label fw-semibold">Lead's Name</label>
        <input type="text" class="form-control" name="cus_name" required
               placeholder="Enter Lead's Name"
               value="<?php echo $edit_data['cust_name'] ?? ''; ?>">
    </div>

    <div class="mb-3 col-md-6">
        <label class="form-label fw-semibold">Assigned Tele-Caller</label>
        
        <select name="telecaller" class="form-control" >
    <option value="">Select Telecaller</option>

    <?php
  $stmt = $pdo->prepare("SELECT ta.emp_code,ar.full_name AS emp_name FROM tbl_access ta JOIN adm_regist ar ON ta.emp_code = ar.member_id");
                                                    $stmt->execute();
                                                    $accessList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedTelecaller = $edit_data['assigned_telecaller'] ?? '';
if(!empty($accessList)):
    foreach ($accessList as $row):
        $selected = ($row['emp_code'] == $selectedTelecaller) ? 'selected' : '';
    ?>
        <option value="<?= htmlspecialchars($row['emp_code']) ?>" <?= $selected ?>>
           <?= htmlspecialchars($row['emp_code']) ?> - <?= htmlspecialchars($row['emp_name']) ?>
        </option>
    <?php endforeach; ?>
    <?php else: ?>
        <option value="">No Telecallers Available</option>
    <?php endif; ?>
</select>
        
    </div>
</div>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Mobile Number</label>
            <input type="text" class="form-control" name="mobile" 
                   placeholder="Enter Mobile Number"
                   value="<?php echo $edit_data['mobile'] ?? ''; ?>">
        </div>

        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Alternate Number</label>
            <input type="text" class="form-control" name="alternate_no"
                   placeholder="Alternate Number"
                   value="<?php echo $edit_data['alternate_no'] ?? ''; ?>">
        </div>

             <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Email Id</label>
            <input type="email" class="form-control" name="email"
                   placeholder="Enter Email Number"
                   value="<?php echo $edit_data['email'] ?? ''; ?>">
        </div>

        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Date of Calling</label>
            <input type="date" class="form-control" name="date" 
                   value="<?php echo $edit_data['date'] ?? ''; ?>">
        </div>
    </div>

    <div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Address</label>
        <input type="text" class="form-control" name="address"
               placeholder="Customer Address"
               value="<?php echo $edit_data['address'] ?? ''; ?>">
    </div>

    <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Reference</label>
            <select name="reference" class="form-control" >
                <option value="">-- Select --</option>

                <option value="ADMIN"
                    <?php if(($edit_data['reference'] ?? '')=='ADMIN') echo 'selected'; ?>>
                    Admin
                </option>

                <option value="MARKETING"
                    <?php if(($edit_data['reference'] ?? '')=='MARKETING') echo 'selected'; ?>>
                    Marketing
                </option>

               

                <option value="OTHER"
                    <?php if(($edit_data['reference'] ?? '')=='OTHER') echo 'selected'; ?>>
                    Others
                </option>
            </select>
        </div>

         <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Refer By</label>
            <input type="text" class="form-control" name="refer_by" id="refer_by"
                   placeholder="Refer By Name"
                   value="<?php echo $edit_data['refer_by'] ?? ''; ?>">
        </div>
</div>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Interested For</label>
            <select name="interested_for" class="form-control" >
                <option value="">-- Select --</option>

                <option value="villa"
                    <?php if(($edit_data['interested_for'] ?? '')=='villa') echo 'selected'; ?>>
                    Villa
                </option>

                <option value="plot"
                    <?php if(($edit_data['interested_for'] ?? '')=='plot') echo 'selected'; ?>>
                    Plot
                </option>

               

                <option value="villa&plot"
                    <?php if(($edit_data['interested_for'] ?? '')=='villa&plot') echo 'selected'; ?>>
                    Villa & Plot
                </option>
            </select>
        </div>
<div class="col-md-3 mb-3">
    <label class="form-label fw-semibold">Required For</label>

    <select name="required_for" class="form-control" >
        <option value="">-- Select Phase --</option>

        <?php
        $stmt = $pdo->prepare("SELECT phase_name FROM tbl_phase");
        $stmt->execute();
        $phases = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($phases as $phase):
            $phaseName = $phase['phase_name'];
            $selected = (($edit_data['required_for'] ?? '') === $phaseName) ? 'selected' : '';
        ?>
            <option value="<?= htmlspecialchars($phaseName) ?>" <?= $selected ?>>
                <?= htmlspecialchars($phaseName) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Budget</label>
            <input type="text" class="form-control" name="budget" id="budget"
                   placeholder="Budget"
                   value="<?php echo $edit_data['budget'] ?? ''; ?>">
        </div>

        <div class="col-md-3 mb-3">
            <label class="form-label fw-semibold">Status</label>
            <select name="status" class="form-control" required>
                <option value="">-- Select --</option>
                <option value="General" <?php if(($edit_data['status'] ?? '')=='General') echo 'selected'; ?>>General</option>
                <option value="Connected" <?php if(($edit_data['status'] ?? '')=='Connected') echo 'selected'; ?>>Connected</option>
                <option value="Not Reachable" <?php if(($edit_data['status'] ?? '')=='Not Reachable') echo 'selected'; ?>>Not Reachable</option>
                <option value="Follow Up" <?php if(($edit_data['status'] ?? '')=='Follow Up') echo 'selected'; ?>>Follow Up</option>
                <option value="Site Visit Schedule" <?php if(($edit_data['status'] ?? '')=='Site Visit Schedule') echo 'selected'; ?>>Site Visit Schedule</option>
                <option value="Site Visit Done" <?php if(($edit_data['status'] ?? '')=='Site Visit Done') echo 'selected'; ?>>Site Visit Done</option>
                <option value="Booking Done" <?php if(($edit_data['status'] ?? '')=='Booking Done') echo 'selected'; ?>>Booking Done</option>
                <option value="Lost" <?php if(($edit_data['status'] ?? '')=='Lost') echo 'selected'; ?>>Lost</option>
            </select>
        </div>

        
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Follow-up Date</label>
            <input type="date" class="form-control" name="followup_date"
                   value="<?php echo $edit_data['followup_date'] ?? ''; ?>">
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Follow-up Month</label>
            
                   <select name="followup_month" class="form-control">
                    <option value="">-- Select Month --</option>
                    <option value="January" <?php if(($edit_data['followup_month'] ?? '')=='January') echo 'selected'; ?>>January</option>
                    <option value="February" <?php if(($edit_data['followup_month'] ?? '')=='February') echo 'selected'; ?>>February</option>
                    <option value="March" <?php if(($edit_data['followup_month'] ?? '')=='March') echo 'selected'; ?>>March</option>
                    <option value="April" <?php if(($edit_data['followup_month'] ?? '')=='April') echo 'selected'; ?>>April</option>
                    <option value="May" <?php if(($edit_data['followup_month'] ?? '')=='May') echo 'selected'; ?>>May</option>
                    <option value="June" <?php if(($edit_data['followup_month'] ?? '')=='June') echo 'selected'; ?>>June</option>
                    <option value="July" <?php if(($edit_data['followup_month'] ?? '')=='July') echo 'selected'; ?>>July</option>
                    <option value="August" <?php if(($edit_data['followup_month'] ?? '')=='August') echo 'selected'; ?>>August</option>
                    <option value="September" <?php if(($edit_data['followup_month'] ?? '')=='September') echo 'selected'; ?>>September</option>
                    <option value="October" <?php if(($edit_data['followup_month'] ?? '')=='October') echo 'selected'; ?>>October</option>
                    <option value="November" <?php if(($edit_data['followup_month'] ?? '')=='November') echo 'selected'; ?>>November</option>
                    <option value="December" <?php if(($edit_data['followup_month'] ?? '')=='December') echo 'selected'; ?>>December</option>
                   </select>
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Remarks</label>
            <input type="text" class="form-control" name="remark"
                   placeholder="Enter Remark Here"
                   value="<?php echo $edit_data['remark'] ?? ''; ?>">
        </div>
    </div>

    <div class="text-end">
        <button type="submit"
                name="<?php echo isset($edit_id) ? 'update' : 'submit'; ?>"
                class="btn btn-success px-4 rounded-pill">
            <?php echo isset($edit_id) ? 'Update' : 'Add'; ?> Calling Report
        </button>
    </div>

</form>
</div>
 
                                </div>
                            </div>

 <!-- Assign Telecaller -->
                            <hr >
                            <h4 class="my-3 py-3">Assign Telecaller</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

                <!--Telecalle Name -->
                <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">Assigned Tele-Caller</label>
        
        <select id="telecallerSelect" name="telecaller" class="form-control" >
    <option value="">Select Telecaller</option>

   <?php
  $stmt = $pdo->prepare("SELECT ta.emp_code,ar.full_name AS emp_name FROM tbl_access ta JOIN adm_regist ar ON ta.emp_code = ar.member_id");
                                                    $stmt->execute();
                                                    $accessList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedTelecaller = $edit_data['assigned_telecaller'] ?? '';
if(!empty($accessList)):
    foreach ($accessList as $row):
        $selected = ($row['emp_code'] == $selectedTelecaller) ? 'selected' : '';
    ?>
        <option value="<?= htmlspecialchars($row['emp_code']) ?>" <?= $selected ?>>
           <?= htmlspecialchars($row['emp_code']) ?> - <?= htmlspecialchars($row['emp_name']) ?>
        </option>
    <?php endforeach; ?>
    <?php else: ?>
        <option value="">No Telecallers Available</option>
    <?php endif; ?>
</select>
        
    </div>

                <!-- general DATA -->
                <div class="col-md-4 mb-3">
    <label class="form-label fw-bold">General Data Present</label>

    <?php
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM interested_customer 
        WHERE status = ?
    ");
    $stmt->execute(['General']);
    $generalCount = $stmt->fetchColumn();
    ?>

    <input type="text"
           class="form-control fw-bold text-primary"
           value="<?= $generalCount ?>"
           readonly>
</div>

<!-- interested data -->
  <div class="col-md-4 mb-3">
    <label class="form-label fw-bold">Interested Data Present</label>

    <?php
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM interested_customer 
        WHERE status != ?
    ");
    $stmt->execute(['General']);
    $generalCount = $stmt->fetchColumn();
    ?>

    <input type="text"
           class="form-control fw-bold text-primary"
           value="<?= $generalCount ?>"
           readonly>
</div>

  <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Status</label>
            <select name="status" id="statusSelect" class="form-control" required>
                <option value="">-- Select --</option>
                <option value="General" <?php if(($edit_data['status'] ?? '')=='General') echo 'selected'; ?>>General</option>
                <option value="Interested" <?php if(($edit_data['status'] ?? '')=='Interested') echo 'selected'; ?>>Interested</option>
            </select>
        </div>

               <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Data From</label>
            <input type="text" class="form-control" name="data_from"
                   placeholder="Enter Data From Here"
                   value="<?php echo $edit_data['data_from'] ?? ''; ?>">
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Data To</label>
            <input type="text" class="form-control" name="data_to"
                   placeholder="Enter Data To Here"
                   value="<?php echo $edit_data['data_to'] ?? ''; ?>">
        </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary w-100 mt-3" onclick="assignTelecaller()">
    Assign Telecaller
</button>
                </div>

                 

            </div>
        </div>
    </div>
</div>

                            <!-- Employee Table -->
                            <hr >
                            <h4 class="my-3 py-3">Download Interested Leads List</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

                <!-- From Date -->
                <div class="col-md-6">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" id="fromDate" class="form-control">
                </div>

                <!-- To Date -->
                <div class="col-md-6">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" id="toDate" class="form-control">
                </div>

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable()">
                        🖨 Print
                    </button>
                </div>

                  <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel()">
                        📥 Today Excel
                    </button>
                </div>

                 <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable()">
                        🖨 Today Print
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>


<!-- Employee Table -->
                             <hr >
                            <h4 class="my-3 py-3">Download Interested Leads List MonthWise</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-center">

                <!-- From Date -->
                <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Follow-up Month</label>
            
                   <select name="followup_month" id="followup_month"    class="form-control">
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

                

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel1()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable1()">
                        🖨 Print
                    </button>
                </div>

                  

            </div>
        </div>
    </div>
</div>

   <!-- Employee ReferBY  -->
                            <hr >
                            <h4 class="my-3 py-3">Search By Refer</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

            <!-- Refer BY -->
<?php
$stmt = $pdo->prepare("SELECT DISTINCT refer_by FROM interested_customer WHERE refer_by IS NOT NULL AND refer_by != '' ORDER BY refer_by ASC");
$stmt->execute();
$referList = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
               <div class="col-md-4">
    <label class="form-label fw-bold">Refer By</label>
    <input type="text" 
           id="referBy" 
           name="refer_by"
           class="form-control" 
           list="referByList"
           placeholder="Enter ReferBy">

    <datalist id="referByList">
        <?php foreach ($referList as $refer): ?>
            <option value="<?= htmlspecialchars($refer) ?>">
        <?php endforeach; ?>
    </datalist>
</div>

                <!-- From Date -->
                <div class="col-md-4">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" id="fromDate1" class="form-control">
                </div>

                <!-- To Date -->
                <div class="col-md-4">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" id="toDate1" class="form-control">
                </div>

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel2()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable2()">
                        🖨 Print
                    </button>
                </div>

                  <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel2()">
                        📥 Today Excel
                    </button>
                </div>

                 <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable2()">
                        🖨 Today Print
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>

  <!-- Employee Budget  -->
                            <hr >
                            <h4 class="my-3 py-3">Search By Budget</h4>
                            <hr>
                            <div class="container my-4">
    <div class="card shadow-sm py-4">
        <div class="card-body ">
            <div class="row align-items-end">

             <!-- Refer BY -->
<?php
$stmt = $pdo->prepare("SELECT DISTINCT refer_by FROM interested_customer WHERE refer_by IS NOT NULL AND refer_by != '' ORDER BY refer_by ASC");
$stmt->execute();
$referList = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
               <div class="col-md-2">
    <label class="form-label fw-bold">Refer By</label>
    <input type="text" 
           id="referBy1" 
           name="refer_by1"
           class="form-control" 
           list="referByList"
           placeholder="Enter ReferBy">

    <datalist id="referByList">
        <?php foreach ($referList as $refer): ?>
            <option value="<?= htmlspecialchars($refer) ?>">
        <?php endforeach; ?>
    </datalist>
</div>

        <div class="col-md-3">
            <label class="form-label fw-semibold">Budget FROM</label>
            <input type="text" class="form-control" name="budget_from" id="budget_from"
                   placeholder="Budget From"
                   value="<?php echo $edit_data['budget_from'] ?? ''; ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Budget To</label>
            <input type="text" class="form-control" name="budget_to" id="budget_to"
                   placeholder="Budget To"
                   value="<?php echo $edit_data['budget_to'] ?? ''; ?>">
        </div>


                <!-- From Date -->
                <div class="col-md-2">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" id="fromDate2" class="form-control">
                </div>

                <!-- To Date -->
                <div class="col-md-2">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" id="toDate2" class="form-control">
                </div>

                <!-- Excel Button -->
                <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel3()">
                        📥 Download Excel
                    </button>
                </div>

                <!-- Print Button -->
                <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable3()">
                        🖨 Print
                    </button>
                </div>

                  <div class="col-md-3">
                    <button class="btn btn-success w-100 mt-3" onclick="downloadExcel3()">
                        📥 Today Excel
                    </button>
                </div>

                 <div class="col-md-3">
                    <button class="btn btn-primary w-100 mt-3" onclick="printTable2()">
                        🖨 Today Print
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>



                           <hr>
                            <h4 class="my-3 py-3">Interested Leads List</h4>
                            <hr>
                   <div class="table-responsive mt-3" style="overflow-x:auto;">
<table class="table table-bordered table-striped" style="min-width: 1600px;" id="employeeTable">
    <thead class="table-dark text-dark">
        <tr >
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
    <!-- PHP Loop iski jagah JS me shift kiya gaya hai -->
    <tbody>
    </tbody>
</table>

<div id="printArea" style="display:none"  class="text-center">
 <div class="watermark">
            <img src="../../image/harihomes1-logo.png">
        </div>
     <div class="header-wrap">
            <div class="header-logo d-flex flex-column fw-bold ">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="text-danger iso">(An ISO 9001:2015 Certified Company)</span>
            </div>


            <div class="header-text">
                <div class="company-title">
                    AMITABH BUILDERS AND DEVELOPERS PVT LTD
                </div>

                <div class="cin-text">
                    CIN NO. : U24299BR2024PTC072712
                </div>



                <div class="-smalltext">
                    <b>Head Office :</b>
                    1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk,
                    Bhuskaul, Darbhanga-846007
                </div>

                <div class="small-text">
                    <b>Branch Office :</b>
                    Near Jha Indian Petrol Pump, Mohana Chowk,
                    Jhanjharpur, Madhubani, Pin-847404 (Bihar)
                </div>

                <!-- ❌ Icons hata diye (PDF issue) -->
                <div class="small-text">
                    Phone : <b>9060218 / 222 / 333 / 666</b> |
                    WhatsApp : <b>9472467007</b> |
                    Website : <b>www.jankivilla.com</b>
                </div>
            </div>
        </div>

    <table border="1" width="100%" cellspacing="0" cellpadding="6" id="excelTable">
        <thead>
            <tr>
                <th>SL No</th>
                <th>Lead's Name</th>
                <th>Lead's Email</th>
                <th>Refer By</th>
                <th>Assigned Telecaller</th>
                <th>Reference</th>                
                <th>Budget</th>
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
        <tbody id="tableBody">
           
        </tbody>
    </table>
</div>

</div> <!-- /.table-responsive -->

<!-- General Customer List Start -->
 <hr>
                            <h4 class="my-3 py-3">General Lead's List</h4>
                            <hr>
                   <div class="table-responsive mt-3" style="overflow-x:auto;">
<table class="table table-bordered table-striped" style="min-width: 1600px;" id="genemployeeTable">
    <thead class="table-dark text-dark">
        <tr >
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
    <!-- PHP Loop iski jagah JS me shift kiya gaya hai -->
    <tbody>
    </tbody>
</table>

<div id="printArea" style="display:none"  class="text-center">

    <!-- HEADER (IMAGE जैसा) -->
    <div class="header-text ">
        <div class="company-title">
            AMITABH BUILDERS AND DEVELOPERS PVT LTD
        </div>

        <div class="cin-text">
            CIN NO. : U24299BR2024PTC072712
        </div>

        <div class="small-text">
            <b>Head Office :</b>
            1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk,
            Bhuskaul, Darbhanga-846007
        </div>

        <div class="small-text">
            <b>Branch Office :</b>
            Near Jha Indian Petrol Pump, Mohana Chowk,
            Jhanjharpur, Madhubani, Pin-847404 (Bihar)
        </div>

        <!-- ❌ Icons hata diye (PDF issue) -->
        <div class="small-text">
            Phone : <b>9060218 / 222 / 333 / 666</b> |
            WhatsApp : <b>9472467007</b> |
            Website : <b>www.jankivilla.com</b>
        </div>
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
        <tbody id="tableBody">
           
        </tbody>
    </table>
</div>

</div>
<!-- General Customer List End -->

                        </div>
                         <?php include "adminfooter.php"; ?> 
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


                <!-- excel file -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<!-- assign telecaller -->

<script>
function assignTelecaller() {
    let status = document.querySelector('#statusSelect').value;
    let telecaller = document.querySelector('#telecallerSelect').value;
    let dataFrom   = document.querySelector('[name="data_from"]').value;
    let dataTo     = document.querySelector('[name="data_to"]').value;

    console.log(telecaller);
    console.log(dataFrom);
    console.log(dataTo);
    
    if (!telecaller || !dataFrom || !dataTo) {
        alert("Please fill all fields");
        return;
    }

    fetch("interested_customer.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: new URLSearchParams({
            action: "assign_telecaller",
            telecaller: telecaller,
            data_from: dataFrom,
            data_to: dataTo,
            status: status
        })
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        location.reload();
    })
    .catch(err => {
        alert("Server Error");
        console.log(err);
    });
}
</script>

<?php
// PHP ARRAY PREPARATION FOR DEFER RENDER
$intCustomers = $pdo->query("SELECT * FROM interested_customer WHERE status != 'General' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$intData = [];
$i = 1;
foreach ($intCustomers as $row) {
    $action = '<a href="?id='.$row['id'].'" class="btn btn-sm btn-success">Update</a> ' .
              '<form method="post" class="d-inline" onsubmit="return confirm(\'Delete this record?\');">' .
              '<input type="hidden" name="delete_id" value="'.$row['id'].'">' .
              '<button type="submit" class="btn btn-sm btn-danger">Delete</button></form>';
    $intData[] = [
        $action,
        $i++,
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

$genCustomers = $pdo->query("SELECT * FROM interested_customer WHERE status = 'General' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$genData = [];
$j = 1;
foreach ($genCustomers as $row) {
    $action = '<a href="?id='.$row['id'].'" class="btn btn-sm btn-success">Update</a> ' .
              '<form method="post" class="d-inline" onsubmit="return confirm(\'Delete this record?\');">' .
              '<input type="hidden" name="delete_id" value="'.$row['id'].'">' .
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
    // JS JSON Array assigned from PHP
    var interestedData = <?= json_encode($intData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    var generalData = <?= json_encode($genData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>

<script>
$(document).ready(function () {

var table = $('#employeeTable').DataTable({
    data: interestedData, 
    // deferRender: true, <-- इसे हटा दिया गया है
    dom: 'Bfrtip',
    pageLength: 10,

    buttons: [
        {
            extend: 'excelHtml5',
            text: 'Export Excel',
            filename: function () {
                return "Interested Customer's_Details_" + new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
            },
            exportOptions: {
                columns: function (idx, data, node) {
                    var header = $('#employeeTable thead th').eq(idx).text().trim().toLowerCase();
                    return header !== "action";
                },
                modifier: {
                    page: 'all'   // 🔥 Export all pages
                },
                format: {
                    body: function (data, row, column, node) {
                        // Safe Data Conversion (No DOM node needed)
                        let cellData = (data !== null && data !== undefined) ? data.toString() : "";

                        if (cellData.includes("<img") || cellData.includes("<a")) {
                            return "Available on Website";
                        }

                        let cleanText = cellData.replace(/<\/?[^>]+(>|$)/g, "").trim();

                        if (cleanText === "") { return "-"; }

                        return cleanText;
                    }
                }
            }
        }
    ]
});

});
</script>

<!-- general table -->
 <script>
$(document).ready(function () {


   var table = $('#genemployeeTable').DataTable({
    data: generalData,
    // deferRender: true, <-- इसे हटा दिया गया है
    dom: 'Bfrtip',
    pageLength: 10,

    buttons: [
        {
            extend: 'excelHtml5',
            text: 'Export Excel',
            filename: function () {
                return "General Customer's_Details_" + new Date().toLocaleString('default', { month: 'long' }).toLowerCase();
            },
            exportOptions: {
                columns: function (idx, data, node) {
                    var header = $('#genemployeeTable thead th').eq(idx).text().trim().toLowerCase();
                    return header !== "action";
                },
                modifier: {
                    page: 'all'   // 🔥 Export all pages
                },
                format: {
                    body: function (data, row, column, node) {
                        // Safe Data Conversion (No DOM node needed)
                        let cellData = (data !== null && data !== undefined) ? data.toString() : "";

                        if (cellData.includes("<img") || cellData.includes("<a")) {
                            return "Available on Website";
                        }

                        let cleanText = cellData.replace(/<\/?[^>]+(>|$)/g, "").trim();

                        if (cleanText === "") { return "-"; }

                        return cleanText;
                    }
                }
            }
        }
    ]
});
});

</script>


<script>
function formatDateForFile(dateStr) {
    // input: 2026-02-01 → output: 01-02
    let d = new Date(dateStr);
    let day = String(d.getDate()).padStart(2, '0');
    let month = String(d.getMonth() + 1).padStart(2, '0');
    return `${day}-${month}`;
}


function getMonthName(monthValue) {

    const monthNames = [
        'January','February','March','April','May','June',
        'July','August','September','October','November','December'
    ];

    // Case 1: YYYY-MM
    if (monthValue.includes('-')) {
        let [year, month] = monthValue.split('-');
        return `${monthNames[parseInt(month, 10) - 1]} ${year}`;
    }

    // Case 2: Numeric month (02)
    if (!isNaN(monthValue)) {
        let year = new Date().getFullYear();
        return `${monthNames[parseInt(monthValue, 10) - 1]} ${year}`;
    }

    // Case 3: Month name already (February / Feb)
    let year = new Date().getFullYear();
    return `${monthValue} ${year}`;
}

</script>
  
      <script>

        // followupdata start

function loadFollowupData(callback = null) {

var today = new Date().toISOString().split('T')[0];


    let fromDate = document.getElementById('fromDate').value;
    let toDate   = document.getElementById('toDate').value;
    

    if (!fromDate && !toDate) {
        fromDate = today;
        toDate = today;
    }

    else if (!fromDate || !toDate) {    

    
        alert('Please select From Date and To Date');
        return;
   
    }
    let formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);
    // formData.append('s_id', s_id);

    fetch('fetch_followup_customers.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
console.log(data);

        if (data.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        data.forEach(row => {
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
        });

        // 👉 callback (Excel / Print)
        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}

// followup data ends


// followup data1 starts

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
        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
        //console.log(data);

        // Ensure data is an array
        let rows = Array.isArray(data) ? data : (data.data ?? []);

        if (rows.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        rows.forEach(row => {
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
        });

        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}
// followup data1 ends

// followup data2 starts

function loadFollowupData2(callback = null) {

var today = new Date().toISOString().split('T')[0];

let referBy = document.getElementById('referBy').value;
    let fromDate = document.getElementById('fromDate1').value;
    let toDate   = document.getElementById('toDate1').value;
    

    if (!fromDate && !toDate) {
        fromDate = today;
        toDate = today;
    }

    else if (!fromDate || !toDate) {    

    
        alert('Please select From Date and To Date');
        return;
   
    }
    
    let formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);
    formData.append('refer_by', referBy);
    // formData.append('s_id', s_id);

    console.log('Form Data:', {
        from_date: fromDate,
        to_date: toDate,
        refer_by: referBy
    });
    fetch('fetch_refer_customers.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
console.log(data);

        if (data.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        data.forEach(row => {
            tbody.innerHTML += `
                <tr>
                    <td>${i++}</td>
                    <td>${row.cust_name ?? '-'}</td>
                    <td>${row.email ?? '-'}</td>
                    <td>${row.refer_by ?? '-'}</td>
                    
                    <td>${row.assigned_telecaller ?? '-'}</td>
                    <td>${row.reference ?? '-'}</td>
                    <td>${row.budget ?? '-'}</td>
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
        });

        // 👉 callback (Excel / Print)
        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}


// followup data3 starts

function loadFollowupData3(callback = null) {

var today = new Date().toISOString().split('T')[0];

let referBy = document.getElementById('referBy1').value;
let budgetFrom = document.getElementById('budget_from').value;
let budgetTo = document.getElementById('budget_to').value;
    let fromDate = document.getElementById('fromDate2').value;
    let toDate   = document.getElementById('toDate2').value;
    

    if (!fromDate && !toDate) {
        fromDate = today;
        toDate = today;
    }

    else if (!fromDate || !toDate) {    

    
        alert('Please select From Date and To Date');
        return;
   
    }
    
    let formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);
    formData.append('refer_by', referBy);
    formData.append('budget_from', budgetFrom);
    formData.append('budget_to', budgetTo);
    // formData.append('s_id', s_id);

    // console.log('Form Data:', {
    //     from_date: fromDate,
    //     to_date: toDate,
    //     refer_by: referBy
    // });
    fetch('fetch_budget_customers.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        let tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
console.log(data);

        if (data.length === 0) {
            alert('No record found');
            return;
        }

        let i = 1;
        data.forEach(row => {
            tbody.innerHTML += `
                <tr>
                    <td>${i++}</td>
                    <td>${row.cust_name ?? '-'}</td>
                    <td>${row.email ?? '-'}</td>
                    <td>${row.refer_by ?? '-'}</td>
                    
                    <td>${row.assigned_telecaller ?? '-'}</td>
                    <td>${row.reference ?? '-'}</td>
                    <td>${row.budget ?? '-'}</td>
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
        });

        // 👉 callback (Excel / Print)
        if (callback) callback();
    })
    .catch(err => {
        console.error(err);
        alert('Server error');
    });
}
</script>

<!-- download excel 1 -->

<script>
function downloadExcel() {

    loadFollowupData(() => {

        let fromDate = document.getElementById('fromDate').value;
        let toDate   = document.getElementById('toDate').value;

        let fileName = 'customer_followup.xlsx';

        if (fromDate && toDate) {
            let from = formatDateForFile(fromDate);
            let to   = formatDateForFile(toDate);
            fileName = `customer_followup_${from}_to_${to}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>

<!-- downlaodexcel 2 -->
 <script>
function downloadExcel1() {

    loadFollowupData1(() => {

        let monthValue = document.getElementById('followup_month').value;
        let fileName = 'customer_followup.xlsx';

        if (monthValue) {
            let monthName = getMonthName(monthValue);
            fileName = `customer_followup_${monthName}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>


<!-- downlaodexcel 2 -->
 <script>
function downloadExcel2() {

    loadFollowupData2(() => {

         let fromDate = document.getElementById('fromDate1').value;
        let toDate   = document.getElementById('toDate1').value;

        let fileName = 'customer_followup.xlsx';

        if (fromDate && toDate) {
            let from = formatDateForFile(fromDate);
            let to   = formatDateForFile(toDate);
            fileName = `customer_followup_${from}_to_${to}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>


<!-- downlaodexcel 3 -->
 <script>
function downloadExcel3() {

    loadFollowupData3(() => {

         let fromDate = document.getElementById('fromDate1').value;
        let toDate   = document.getElementById('toDate1').value;

        let fileName = 'customer_followup.xlsx';

        if (fromDate && toDate) {
            let from = formatDateForFile(fromDate);
            let to   = formatDateForFile(toDate);
            fileName = `customer_followup_${from}_to_${to}.xlsx`;
        }

        let table = document.getElementById("excelTable");
        let workbook = XLSX.utils.table_to_book(table, {
            sheet: "Follow-Up Report"
        });

        XLSX.writeFile(workbook, fileName);
    });
}
</script>

<script>
function printTable() {
     let win = window.open('', '', 'width=1200,height=800');
    loadFollowupData(() => {

        let content = document.getElementById('printArea').innerHTML;
        // let win = window.open('', '', 'width=1200,height=800');

        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                      .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}

function printTable1() {

loadFollowupData1(() => {

        let content = document.getElementById('printArea').innerHTML;
        let win = window.open('', '', 'width=1200,height=800');

        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                      .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}


function printTable2() {
    loadFollowupData2(() => {

        let content = document.getElementById('printArea').innerHTML;
        let win = window.open('', '', 'width=1200,height=800');
            
            
        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                     .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}
    


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}


function printTable3() {
    loadFollowupData3(() => {

        let content = document.getElementById('printArea').innerHTML;
        let win = window.open('', '', 'width=1200,height=800');
            
            
        win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 8mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                }

                /* OUTER BORDER */
                .print-wrapper {
                    border: 1px solid #000;
                    padding: 8px;
                }

                h4, h5, p {
                    margin: 3px 0;
                    text-align: center;
                }

                table {
                    width: 100%;                   
                    border-collapse: collapse;
                    table-layout: fixed; /* 🔑 important */
                }

                thead {
                    // border: 2px solid #000;
                    background: #f2f2f2;
                }

                th, td {
                    border: 1px solid #000;
                    padding: 4px;
                    vertical-align: top;
                    word-wrap: break-word;
                    word-break: break-word;
                }
                     .header-wrap {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                border-bottom: 2px solid #000;
                padding: 12px 10px;
                margin-bottom: 12px;
                gap: 1px;

            }

            .header-logo {
                width: 16%;
                height:5%;
            }
                .logo-image {
                max-width: 270px;
                height: 90px;
            }
                 .iso {
    font-size: 8px;
    width: 3rem;
    text-align: center;
    margin-top: 4px;
    margin-left: 2px;
    padding: 2px;
    color: red;
}

 /* ================= WATERMARK ================= */
        .watermark {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
        }
                    
.header-text{
    width: 100%;
    text-align: center;
    margin-bottom: 12px;
}

.company-title{
    font-size: 22px;
    font-weight: 700;
    margin: 0;
}

.cin-text{
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 4px;
}

.small-text{
    font-size: 12px;
    line-height: 1.4;
}
    


                th {
                    font-size: 10px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    font-size: 9.5px;
                }

                /* 🔹 Prevent row breaking across pages */
                tr {
                    page-break-inside: avoid;
                }

                /* Optional: shrink columns */
                th:nth-child(1), td:nth-child(1) { width: 4%; }
                th:nth-child(4), td:nth-child(4) { width: 8%; }
                th:nth-child(5), td:nth-child(5) { width: 8%; }
                th:nth-child(10), td:nth-child(10) { width: 8%; }

            </style>
        </head>
        <body>
            <div class="print-wrapper">
                ${content}
            </div>
        </body>
        </html>
        `);

        win.document.close();
        win.focus();
        win.print();
    });

}
</script>

        <!-- <script>
           // $('#staffTable').DataTable();
            $('#employeeTable').DataTable();
        </script> -->



    
    </div>
    <div style="margin-left:250px">
        <span id="lblMsg"></span>
    </div>
    <style>
        #lblMsg {
            visibility: hidden;
        }
    </style>

</body><grammarly-desktop-integration data-grammarly-shadow-root="true"></grammarly-desktop-integration>

</html>