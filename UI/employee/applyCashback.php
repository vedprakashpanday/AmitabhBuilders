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
// 🔥 DELETE CASHBACK LOGIC & AUTO-ADJUST 🔥
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'delete_cashback') {
    $voucher_id = $_POST['voucher_id'];
    $enr_no = $_POST['enr_receipt_no'];

    try {
        $pdo->beginTransaction();

        // 1. Pata karo ki is voucher (enr_receipt_no) ke kis transaction pe apply hua tha
        $stmt_info = $pdo->prepare("SELECT transaction_id FROM receipt_vouchers WHERE enr_receipt_no = ? LIMIT 1");
        $stmt_info->execute([$enr_no]);
        $txn_id = $stmt_info->fetchColumn();

        if (!$txn_id) {
            throw new Exception("Transaction record not found for this voucher.");
        }

        // 2. Jin purani receipts ko isne 'Settle' kiya tha, unhe WAPAS 'Unsettled' (0) karo
        // (Hum man ke chal rahe hain ki jo settlement wala flow tha, usme 'enr_receipt_no' link hua tha settle karte waqt ya fir us din us customer ki specific amount fix hui thi. 
        // Ideal tareeqa ye hai ki Jin rows ka cb_settled_status = 1 hai aur wo is transaction/passbook se linked hain, unhe 0 karna.
        // DHYAN DEIN: Agar aapne settlement relation kisi aur table ya format me save kiya tha, toh query us hisaab se tweak hogi. Main yahan transaction_id use kar raha hu)
        $stmt_revert = $pdo->prepare("UPDATE receipt_vouchers SET cb_settled_status = 0 WHERE transaction_id = ? AND cb_settled_status = 1 AND fees_type != 'Cashback'");
        $stmt_revert->execute([$txn_id]);

        // 3. Asli Cashback voucher waali rows ko DELETE karo
        $stmt_del = $pdo->prepare("DELETE FROM receipt_vouchers WHERE enr_receipt_no = ? AND payment_mode = 'Cashback'");
        $stmt_del->execute([$enr_no]);

        // 4. Auto-Adjustment: Check karo ki kya ab Plot/Sale WAPAS 'Pending' ya 'Active' hona chahiye?
        $stmt1 = $pdo->prepare("SELECT net_amount FROM tbl_sales WHERE transaction_id = ? LIMIT 1");
        $stmt1->execute([$txn_id]);
        
        if (($sale_net = (float)$stmt1->fetchColumn()) > 0) {
            $stmt2 = $pdo->prepare("SELECT SUM(actual_paid + cashback_amount) as tp, SUM(total_penalty) as pen FROM receipt_vouchers WHERE transaction_id = ?");
            $stmt2->execute([$txn_id]);
            $rv_data = $stmt2->fetch(PDO::FETCH_ASSOC);
            
            $total_paid = (float)$rv_data['tp'];
            $total_pen = (float)$rv_data['pen'];

            // Agar total paisa ab Net Amount se kam ho gaya (kyunki cashback udd gaya), toh 'Sold' se hata kar status wapas theek karo
            if (($sale_net + $total_pen) - $total_paid > 0.01) {
                // Status wapas 'Active' ya 'Pending' kar do (Jo bhi aapka system use karta ho)
                $pdo->prepare("UPDATE tbl_sales SET status = 'Active' WHERE transaction_id = ? AND status = 'Sold'")->execute([$txn_id]);
                $pdo->prepare("UPDATE tbl_plots SET status = 'Booked' WHERE transaction_id = ? AND status = 'Sold'")->execute([$txn_id]);
            }
        }

        $pdo->commit();
        echo json_encode(['status' => 'success', 'msg' => 'Cashback voucher deleted and adjustments reverted successfully.']);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        exit;
    }
}
?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head id="Head1">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>Amitabh Builders & Developers | Cashback Report</title>
    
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
        function startTime() { display_ct7(); setInterval(display_ct7, 1000); }
        window.onload = startTime;
    </script>
</head>

<body class="hold-transition skin-blue sidebar-mini">

    <div class="aspNetHidden">
        <div class="wrapper">
            <div class="container-scroller">
                <div class="page-body-wrapper">
                    <?php include 'employeesidepanelheader.php'; ?>

                    <div class="main-panel">
                        <div class="content-wrapper">
                            <div class="col-md-12">
                                <div class="card">                                    
                                    <div class="row pt-5">
                                        <div class="col-md-11 mx-auto" style="background: #fff; padding: 10px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                            
                                            <div class="d-flex justify-content-between align-items-center mb-4">
                                                <h3 class="text-primary fw-bold mb-0">Cashback & Vouchers Report</h3>
                                            </div>

                                            <div class="table-responsive overflow-auto ">
                                                <table id="cashbackTable" class="table table-bordered table-striped table-hover">
                                                    <thead class="table-dark">
                                                        <tr>
                                                            <th class="text-white">#</th>
                                                            <th class="text-white text-center">Action</th>
                                                            <th class="text-white">RV No</th>
                                                            <th class="text-white">PB No</th>
                                                            <th class="text-white">Txn ID</th>
                                                            <th class="text-white">Customer Name</th>
                                                            <th class="text-white">Voucher Date</th>
                                                            <!-- <th class="text-white">Amount Paid</th> -->
                                                            <th class="text-white">Cashback %</th>
                                                            <th class="text-white">Cashback Amount</th>
                                                            
                                                        </tr>
                                                    </thead>
                                                  <tbody>
    <?php
    // 🔥 NAYI SMART QUERY: Sirf cashback wali rows aur unka naya ENR Receipt No
    $cashbacks = $pdo->query("
        SELECT 
            MAX(dv.id) AS id,
            dv.rv_no,
            MAX(dv.enr_receipt_no) AS enr_receipt_no, -- 🔥 Naya column fetch kiya
            dv.transaction_id,
            dv.passbook_no,
            dv.voucher_date,
            SUM(dv.actual_paid) AS actual_paid,
            MAX(dv.cashback_percent) AS cashback_percent,
            SUM(dv.cashback_amount) AS cashback_amount,
            CASE
                WHEN dv.customer_id LIKE 'JV/LO%' THEN (SELECT land_owner_name FROM tbl_landowner WHERE land_owner_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'JV/AG%' THEN (SELECT full_name FROM agent_regist WHERE agent_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'ABM/%' THEN (SELECT m_name FROM tbl_regist WHERE mem_sid COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'ABA/%' THEN (SELECT full_name FROM adm_regist WHERE member_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'JV/VD/%' THEN (SELECT full_name FROM vendor_regist WHERE vendor_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                WHEN dv.customer_id LIKE 'CUST%' THEN (SELECT customer_name FROM customer_details WHERE customer_id COLLATE utf8mb4_general_ci = dv.customer_id COLLATE utf8mb4_general_ci LIMIT 1)
                ELSE dv.customer_id
            END AS receiver_name
        FROM receipt_vouchers dv
        WHERE dv.cashback_amount > 0
        GROUP BY 
            dv.rv_no, 
            dv.transaction_id, 
            dv.voucher_date, 
            dv.customer_id
        ORDER BY MAX(dv.id) DESC
    ");
    
    $sn = 1;
    while ($row = $cashbacks->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>{$sn}</td>";
       echo "<td class='text-center'>
                <a href='print_cashback.php?id={$row['id']}' target='_blank' class='btn btn-sm btn-dark fw-bold shadow-sm mb-1'>
                    <i class='mdi mdi-printer'></i> Print
                </a>
                <button type='button' class='btn btn-sm btn-danger fw-bold shadow-sm delete-cb-btn' data-id='{$row['id']}' data-enr='{$row['enr_receipt_no']}'>
                    <i class='mdi mdi-delete'></i> Delete
                </button>
              </td>";
              
        // 🔥 Yahan RV No ki jagah ab ENR Receipt No dikhega
        echo "<td><span class='badge bg-secondary'>{$row['enr_receipt_no']}</span></td>";
        
        echo "<td>{$row['passbook_no']}</td>";
        echo "<td>{$row['transaction_id']}</td>";
        echo "<td class='fw-bold'>{$row['receiver_name']}</td>";
        echo "<td>" . date('d-m-Y', strtotime($row['voucher_date'])) . "</td>";
        echo "<td><span class='badge bg-warning text-dark'>{$row['cashback_percent']}%</span></td>";
        echo "<td class='text-primary fw-bold fs-6'>₹ " . number_format($row['cashback_amount'], 2) . "</td>";
        
        echo "</tr>";
        $sn++;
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
                        <?php include 'employee-footer.php'; ?>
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
                

                <script>
                    $(document).ready(function() {
                        
                        // Initialize DataTables
                        if ($.fn.DataTable) {
                            $('#cashbackTable').DataTable({
                                "pageLength": 10,
                                "ordering": true,
                                "info": true
                            });
                        } else {
                            alert("Bhai, DataTable load nahi hua. Ek baar check karo ki <head> me koi purani jQuery toh nahi padi?");
                        }

                        // 🔥 DELETE BUTTON LOGIC 🔥
                        $(document).on('click', '.delete-cb-btn', function(e) {
                            e.preventDefault();
                            let btn = $(this);
                            let voucher_id = btn.data('id');
                            let enr_receipt_no = btn.data('enr');

                            if (confirm("Are you sure you want to DELETE this Cashback Voucher? This will revert the settled amounts and may change the plot status.")) {
                                
                                btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Processing...');

                                $.ajax({
                                    url: '', // Current file
                                    type: 'POST',
                                    data: {
                                        action: 'delete_cashback',
                                        voucher_id: voucher_id,
                                        enr_receipt_no: enr_receipt_no
                                    },
                                    success: function(response) {
                                        try {
                                            let res = JSON.parse(response);
                                            if (res.status === 'success') {
                                                alert("✅ Success: " + res.msg);
                                                location.reload(); 
                                            } else {
                                                alert("❌ Error: " + res.msg);
                                                btn.prop('disabled', false).html('<i class="mdi mdi-delete"></i> Delete');
                                            }
                                        } catch (e) {
                                            alert("❌ Server returned invalid response.");
                                            console.error(response);
                                            btn.prop('disabled', false).html('<i class="mdi mdi-delete"></i> Delete');
                                        }
                                    },
                                    error: function() {
                                        alert("❌ Critical Error: Could not reach the server.");
                                        btn.prop('disabled', false).html('<i class="mdi mdi-delete"></i> Delete');
                                    }
                                });
                            }
                        });
                    });
                </script>
            </div>
        </div>
    </div>
</body>
</html>