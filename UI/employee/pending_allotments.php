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


// 🔥 NAYA LOGIC: Sirf wo sales nikalo jinka plot_id NULL hai aur status 'Booked' hai
$query = "SELECT 
            s.id AS sale_id, 
            s.transaction_id, 
            s.booking_date, 
            s.actual_sqft AS tentative_sqft, 
            s.net_amount, 
            c.customer_id,
            c.customer_name,
            c.customer_mobile
          FROM tbl_sales s
          LEFT JOIN customer_details c ON s.customer_name COLLATE utf8mb4_general_ci = c.customer_id COLLATE utf8mb4_general_ci
          WHERE s.plot_id IS NULL AND s.status = 'Booked'
          ORDER BY s.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute();
$pending_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>JankiVilla | Sales Smart Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
    <style>
        .plot-box {
            width: 75px;
            height: 75px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-size: 13px;
        }

        .plot-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .plot-sold {
            background-color: #ffebee;
            color: #c62828;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .plot-booked {
            background-color: #fff3cd;
            color: #856404;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .selected-plot {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 2px solid #0043a4 !important;
            box-shadow: 0 0 10px #0d6efd;
        }

        .xsmall {
            font-size: 11px;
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
    <style>
        .readonly-gray {
            background-color: #f8f9fa !important;
            border: 1px solid #ddd;
        }

        #plot_grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(75px, 1fr));
            gap: 12px;
            padding: 25px;
            background: #fff;
        }

        .plot-box {
            width: 75px;
            height: 75px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
            border-radius: 8px;
            border: 1px solid #ddd;
            transition: 0.2s;
            position: relative;
            font-size: 13px;
        }

        .plot-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .plot-sold {
            background-color: #ffebee;
            color: #c62828;
            cursor: not-allowed;
        }

        .plot-booked {
            background-color: #fff3cd;
            color: #856404;
            cursor: not-allowed;
        }

        .selected-plot {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 2px solid #0043a4 !important;
        }

        .plot-coupled {
            background-color: #f3e5f5 !important;
            color: #6a1b9a !important;
            border: 2px solid #9c27b0 !important;
        }

        .plan-card {
            cursor: pointer;
            border: 2px solid #eee;
            border-radius: 10px;
            transition: 0.3s;
        }

        .selected-plan-border {
            border-color: #198754 !important;
            background-color: #f0fff4 !important;
        }

        .xsmall {
            font-size: 11px;
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini" data-new-gr-c-s-check-loaded="14.1223.0" data-gr-ext-installed="">
    <div class="wrapper">
        <div class="container-scroller">
            <!-- partial -->
            <div class="page-body-wrapper">
                <div class="franchise_nav_menu">
                    <?php include "employeesidepanelheader.php"; ?>
                </div>
                <div class="container mt-4">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Pending Allotments (Open Bookings)</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered table-hover mt-3" id="pendingTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="text-dark">Tx ID</th>
                                        <th class="text-dark">Date</th>
                                        <th class="text-dark">Customer Details</th>
                                        <th class="text-dark">Tentative SqFt</th>
                                        <th class="text-dark">Net Amount</th>
                                        <th class="text-dark">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($pending_list) > 0): ?>
                                        <?php foreach ($pending_list as $row): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($row['transaction_id']) ?></strong></td>
                                                <td><?= date('d M Y', strtotime($row['booking_date'])) ?></td>
                                                <td>
                                                    <?= htmlspecialchars($row['customer_name']) ?><br>
                                                    <small class="text-muted">Ph: <?= htmlspecialchars($row['mobile_no'] ?? 'N/A') ?></small>
                                                    <br>
                                                     <small class="text-muted">Id: <?= htmlspecialchars($row['customer_id'] ?? 'N/A') ?></small>
                                                </td>
                                                <td><?= htmlspecialchars($row['tentative_sqft']) ?> SqFt</td>
                                                <td class="text-success fw-bold">₹<?= number_format($row['net_amount'], 2) ?></td>
                                                <td>

                                                    <a href="unitsale.php?allot_tx=<?= urlencode($row['transaction_id']) ?>" class="btn btn btn-success fw-bold shadow-sm">
                                                        <i class="ti-map-alt"></i> Allot
                                                    </a>


                                                    <a href="cancel_sale.php?allot_tx=<?= urlencode($row['transaction_id']) ?>&sale_id=<?= urlencode($row['sale_id']) ?>" class="btn btn btn-danger fw-bold shadow-sm">
                                                        <i class="ti-map-alt"></i> Cancel
                                                    </a>

                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No pending allotments found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>






        </div>


        <div class="modal fade" id="allotmentModal" tabindex="-1" aria-labelledby="allotmentModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="allotmentModalLabel">Allot Plot for Tx: <span id="modal_tx_display"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <form id="allotmentForm" action="process_allotment.php" method="POST">
                            <input type="hidden" name="tx_id" id="modal_tx_id">
                            <input type="hidden" name="selected_plot_id" id="modal_selected_plot_id">

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="fw-bold">Select Phase</label>
                                    <?php
                                    $stmt_ph = $pdo->query("SELECT phase_name FROM tbl_phase ORDER BY phase_name");
                                    $phases = $stmt_ph->fetchAll(PDO::FETCH_COLUMN);
                                    ?>
                                    <select id="modal_phase_select" class="form-select border-primary">
                                        <option value="">-- Choose Phase --</option>
                                        <?php foreach ($phases as $ph): ?>
                                            <option value="<?= htmlspecialchars($ph) ?>"><?= htmlspecialchars($ph) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold">Required Area (Tentative)</label>
                                    <input type="text" id="modal_req_sqft" class="form-control text-danger fw-bold" readonly>
                                </div>
                            </div>

                            <div id="modal_map_container" class="card shadow-sm" style="display:none;">
                                <div class="card-header bg-secondary text-white fw-bold">Select a Plot</div>
                                <div id="modal_plot_grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(75px, 1fr)); gap: 12px; padding: 20px; background: #fff;">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" id="confirm_allotment_btn" class="btn btn-success fw-bold" disabled>Confirm Allotment</button>
                    </div>
                </div>
            </div>
        </div>



        <?php include "employee-footer.php"; ?>
        <a href="#" target="_blank">
            <!-- partial -->
        </a>
        <!-- search box for options-->



        <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
        <!-- endinject -->
        <!-- Plugin js for this page -->
        <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
        <script src="../resources/vendors/select2/select2.min.js"></script>

        <!-- End custom js for this page-->

        <!-- plugin js for this page -->
        <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
        <script src="../resources/vendors/quill/quill.min.js"></script>
        <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
        <script src="../resources/js/editorDemo.js"></script>

        <!-- Custom js for this page-->
        <script src="../resources/js/data-table.js"></script>
        <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
        <script>
            $(document).ready(function() {

                var table = $('#pendingTable').DataTable({
                    dom: 'Bfrtip',
                    pageLength: 10,

                    buttons: [{
                        extend: 'excelHtml5',
                        text: 'Export Excel',

                        // 👇 Yahan file name set karo
                        filename: function() {
                            return "PendingAllotment's_Details_" +
                                new Date().toLocaleString('default', {
                                    month: 'long'
                                }).toLowerCase();
                        },

                        exportOptions: {

                            // 👇 Action column remove (last column)
                            columns: function(idx, data, node) {
                                var header = $('#pendingTable thead th').eq(idx).text().trim().toLowerCase();
                                return header !== "action";
                            },

                            modifier: {
                                page: 'all' // 🔥 IMPORTANT → export all pages
                            },

                            format: {

                                body: function(data, row, column, node) {

                                    // If image present
                                    if ($(node).find("img").length > 0) {
                                        return "Available on Website";
                                    }

                                    // If link present
                                    if ($(node).find("a").length > 0) {
                                        return "Available on Website";
                                    }

                                    // If empty
                                    if ($(node).text().trim() === "") {
                                        return "No Files";
                                    }

                                    return $(node).text().trim();
                                }
                            }
                        }
                    }]
                });

            });
        </script>

        <div class="modal fade" id="allotmentModal" tabindex="-1" aria-labelledby="allotmentModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="allotmentModalLabel">Allot Plot for Tx: <span id="modal_tx_display"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <form id="allotmentForm" action="process_allotment.php" method="POST">
                            <input type="hidden" name="tx_id" id="modal_tx_id">
                            <input type="hidden" name="selected_plot_id" id="modal_selected_plot_id">

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="fw-bold">Select Phase</label>
                                    <?php
                                    $stmt_ph = $pdo->query("SELECT phase_name FROM tbl_phase ORDER BY phase_name");
                                    $phases = $stmt_ph->fetchAll(PDO::FETCH_COLUMN);
                                    ?>
                                    <select id="modal_phase_select" class="form-select border-primary">
                                        <option value="">-- Choose Phase --</option>
                                        <?php foreach ($phases as $ph): ?>
                                            <option value="<?= htmlspecialchars($ph) ?>"><?= htmlspecialchars($ph) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold">Required Area (Tentative)</label>
                                    <input type="text" id="modal_req_sqft" class="form-control text-danger fw-bold" readonly>
                                </div>
                            </div>

                            <div id="modal_map_container" class="card shadow-sm" style="display:none;">
                                <div class="card-header bg-secondary text-white fw-bold">Select a Plot</div>
                                <div id="modal_plot_grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(75px, 1fr)); gap: 12px; padding: 20px; background: #fff;">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" id="confirm_allotment_btn" class="btn btn-success fw-bold" disabled>Confirm Allotment</button>
                    </div>
                </div>
            </div>
        </div>
        <style>
            .plot-box {
                width: 75px;
                height: 75px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                font-weight: bold;
                cursor: pointer;
                border-radius: 8px;
                border: 1px solid #ddd;
                font-size: 13px;
            }

            .plot-active {
                background-color: #e8f5e9;
                color: #2e7d32;
            }

            .plot-sold {
                background-color: #ffebee;
                color: #c62828;
                cursor: not-allowed;
                opacity: 0.6;
            }

            .plot-booked {
                background-color: #fff3cd;
                color: #856404;
                cursor: not-allowed;
                opacity: 0.6;
            }

            .selected-plot {
                background-color: #0d6efd !important;
                color: #fff !important;
                border: 2px solid #0043a4 !important;
                box-shadow: 0 0 10px #0d6efd;
            }

            .xsmall {
                font-size: 11px;
            }
        </style>

        <script>
            $(document).ready(function() {
                // 1. Open Modal when "Allot Plot" is clicked
                $('.allot-btn').on('click', function() {
                    let tx = $(this).data('tx');
                    let sqft = $(this).data('sqft');

                    $('#modal_tx_display').text(tx);
                    $('#modal_tx_id').val(tx);
                    $('#modal_req_sqft').val(sqft + ' SqFt');

                    $('#modal_selected_plot_id').val('');
                    $('#confirm_allotment_btn').prop('disabled', true);
                    $('#modal_map_container').hide();
                    $('#modal_phase_select').val('');

                    // Modal open karo
                    let myModal = new bootstrap.Modal(document.getElementById('allotmentModal'));
                    myModal.show();
                });

                // 2. Load Map when Phase is selected
                $('#modal_phase_select').on('change', function() {
                    let phase = $(this).val();
                    if (!phase) {
                        $('#modal_map_container').hide();
                        return;
                    }

                    $('#modal_plot_grid').html('<p class="text-center text-muted">Loading map...</p>');
                    $('#modal_map_container').show();

                    // Reuse aapka purana get_phase_map.php !
                    $.post('get_phase_map.php', {
                        phase_name: phase
                    }, function(res) {
                        let plots = (typeof res === 'object') ? res : JSON.parse(res);
                        let html = '';

                        plots.forEach(p => {
                            if (p.status === 'Inactive' || p.status === 'Old') return;

                            html += `<div class="plot-box ${p.status_class}" 
                              data-id="${p.id}" 
                              data-sqft="${p.sqft}" 
                              data-status="${p.status}">
                              ${p.unit_number}<br><small class="xsmall">${p.sqft}</small>
                         </div>`;
                        });
                        $('#modal_plot_grid').html(html);
                    });
                });

                // 3. Select a Plot from the map
                $(document).on('click', '#modal_plot_grid .plot-box', function() {
                    let status = $(this).data('status');

                    // Sirf Active plots select hone do
                    if (status === 'Sold' || status === 'Booked') {
                        alert('❌ This plot is not available!');
                        return;
                    }

                    // Highlight change karo
                    $('#modal_plot_grid .plot-box').removeClass('selected-plot');
                    $(this).addClass('selected-plot');

                    // Hidden input me ID daalo aur Confirm button enable karo
                    let plot_id = $(this).data('id');
                    $('#modal_selected_plot_id').val(plot_id);
                    $('#confirm_allotment_btn').prop('disabled', false);
                });

                // 4. Submit Form
                $('#confirm_allotment_btn').on('click', function() {
                    if (confirm("Are you sure you want to allot this plot to the customer?")) {
                        $('#allotmentForm').submit();
                    }
                });

                // 5. Cancel Booking Logic (Optional, agar is page se cancel karna ho)
                $('.cancel-btn').on('click', function() {
                    if (confirm('Are you sure you want to cancel this Open Booking?')) {
                        let id = $(this).data('id');
                        $.post('cancel_sale.php', {
                            action: 'cancel_sale',
                            sale_id: id
                        }, function(res) {
                            let data = JSON.parse(res);
                            alert(data.message);
                            if (data.status === 'success') location.reload();
                        });
                    }
                });
            });
        </script>

    </div>