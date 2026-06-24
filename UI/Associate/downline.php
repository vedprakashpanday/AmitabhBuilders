<?php
session_start();
include_once 'connectdb.php';

// Check if user is logged in
if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT * FROM tbl_hire WHERE sponsor_id=? AND sponsor_pass=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$logged_in_sponsor_id = $_SESSION['sponsor_id'];

// =========================================================
// 🔥 RECURSIVE FUNCTION TO FETCH FLATTENED DOWNLINE
// =========================================================
function getFlatDownline($pdo, $sponsor_id, $level = 1, &$list = []) {
    $stmt = $pdo->prepare("SELECT mem_sid, m_name, sponsor_id, date_time, m_num, address FROM tbl_regist WHERE sponsor_id = ? ORDER BY id ASC");
    $stmt->execute([$sponsor_id]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($members as $member) {
        $member['level'] = $level;
        $list[] = $member;
        // Recursively find downline of this member
        getFlatDownline($pdo, $member['mem_sid'], $level + 1, $list);
    }
    return $list;
}

$downline_network = [];
getFlatDownline($pdo, $logged_in_sponsor_id, 1, $downline_network);
$total_members = count($downline_network);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Downline Network | Associate Panel</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .main-panel { background: #fdfdfd; }
        .card-custom { background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        
        /* Table Styling */
        .table-network { border-collapse: collapse; width: 100%; }
        .table-network thead th { 
            background: #f4f5f8 !important; 
            color: #6c757d !important; 
            font-size: 11px; 
            font-weight: 700; 
            text-transform: uppercase; 
            border-bottom: none;
            padding: 15px 20px;
        }
        .table-network tbody td { 
            vertical-align: middle; 
            padding: 15px 20px; 
            border-bottom: 1px solid #f0f0f0; 
            border-top: none;
        }
        .table-network tbody tr:hover { background-color: #fbfcff !important; }

        /* Avatar Styling */
        .avatar-circle {
            width: 38px; height: 38px;
            background-color: #3b5998;
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            border-radius: 50%;
            font-weight: bold; font-size: 16px;
            flex-shrink: 0;
        }

        /* Typography */
        .info-title { font-size: 13px; font-weight: 700; color: #111; margin-bottom: 2px; text-transform: uppercase; }
        .info-subtitle { font-size: 11px; color: #777; }
        .contact-text { font-size: 12px; font-weight: 600; color: #333; }
        
        /* Badges (Connection Type) */
        .badge-direct { background-color: #e6f4ea; color: #1e7e34; padding: 6px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; }
        .badge-indirect { background-color: #fef4e4; color: #b47a26; padding: 6px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; }
        .badge-count { background-color: #f1f3f5; color: #555; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }

        /* Custom Search Bar & Excel Button Alignment */
        div.dataTables_wrapper div.dataTables_filter { text-align: right; margin-bottom: 0; }
        div.dataTables_wrapper div.dataTables_filter label { font-weight: normal; white-space: nowrap; text-align: left; position: relative; margin-bottom: 0; }
        div.dataTables_wrapper div.dataTables_filter input { 
            width: 300px;
            border: 1px solid #dce0e4; 
            border-radius: 30px; 
            padding: 8px 15px 8px 35px; 
            font-size: 13px;
            outline: none;
            display: inline-block;
        }
        div.dataTables_wrapper div.dataTables_filter label::before {
            content: "\F0349"; /* MDI Magnify Icon */
            font-family: "Material Design Icons";
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 16px;
        }
        .dataTables_filter label { font-size: 0; }
        .dataTables_filter input { font-size: 13px !important; }
        div.dataTables_wrapper div.dataTables_length { display: none; }
    </style>
</head>

<body>
    <div class="container-scroller">
        <div class="container-fluid page-body-wrapper">
            <?php include "associate-headersidepanel.php"; ?>

            <div class="main-panel">
                <div class="content-wrapper bg-white">
                    
                    <div class="mx-2 mt-2 card-custom">
                        
                        <div class="d-flex justify-content-between align-items-center mb-2 px-3 pt-3">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-crosshairs-gps text-primary fs-4 me-2"></i>
                                <h4 class="m-0 fw-bold text-dark me-3" style="font-size:18px;">My Downline Network</h4>
                                <span class="badge-count"><?= $total_members ?> Members</span>
                            </div>
                        </div>

                        <div class="table-responsive px-3 pb-4 mt-2">
                            <table id="networkTable" class="table-network w-100">
                                <thead>
                                    <tr>
                                        <th>Sl No.</th>
                                        <th>ASSOCIATE INFO</th>
                                        <th class="text-center">CONNECTION TYPE</th>
                                        <!-- <th>CONTACT DETAILS</th> -->
                                        <th>LOCATION</th>
                                        <th>JOINING DATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    
                                    <?php $i=1; foreach ($downline_network as $member): 
                                        $initial = strtoupper(substr($member['m_name'], 0, 1));
                                        
                                        $level = $member['level'];
                                        if ($level == 1) {
                                            $connHtml = '<span class="badge-direct">DIRECT (L1)</span>';
                                        } else {
                                            $connHtml = '<span class="badge-indirect">INDIRECT (L'.$level.')</span>';
                                        }

                                        $phone = !empty($member['m_num']) ? $member['m_num'] : 'NULL';
                                        $email = !empty($member['email']) ? $member['email'] : 'NULL'; 
                                        
                                        $address = !empty($member['address']) ? $member['address'] : 'NULL';
                                        $city = "BIHAR"; // Update if your DB has a city column
                                        
                                        $doj = date('d M, Y', strtotime($member['date_time']));
                                    ?>
                                        <tr>
                                            <td><?= $i++ ?> </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-circle"><?= $initial ?></div>
                                                    <div class="ms-3">
                                                        <div class="info-title"><?= htmlspecialchars($member['m_name']) ?></div>
                                                        <div class="info-subtitle"><?= htmlspecialchars($member['mem_sid']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <td class="text-center">
                                                <?= $connHtml ?>
                                            </td>

                                            <!-- <td>
                                                <div class="contact-text mb-1"><i class="mdi mdi-cellphone text-muted me-1"></i> <?= htmlspecialchars($phone) ?></div>
                                                <div class="info-subtitle text-uppercase"><?= htmlspecialchars($email) ?></div>
                                            </td> -->

                                            <td>
                                                <div class="info-title"><?= htmlspecialchars($city) ?></div>
                                                <div class="info-subtitle text-uppercase mt-1" style="line-height: 1.5;"><?= htmlspecialchars($address) ?></div>
                                            </td>

                                            <td class="contact-text">
                                                <?= $doj ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
                <?php include "associate-footer.php"; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            setTimeout(function() {
                $('#networkTable').DataTable({
                    "pageLength": 15,
                    "ordering": true,
                    "language": {
                        "search": "",
                        "searchPlaceholder": "Search by Name, ID, or Contact...",
                        "emptyTable": "No downline network found."
                    },
                    // 🔥 Custom DOM to place Excel Button on left and Search on right 🔥
                    "dom": '<"d-flex justify-content-between align-items-center mb-3"<"export-btn"B><"search-box"f>>rt<"bottom"p><"clear">',
                    "buttons": [
                        {
                            extend: 'excelHtml5',
                            text: '<i class="mdi mdi-file-excel me-1"></i> Download Excel',
                            className: 'btn btn-success btn-sm fw-bold shadow-sm rounded-pill px-4',
                            title: 'Downline_Network_Report',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4] // Export all visible columns
                            }
                        }
                    ]
                });
            }, 300);
        });
    </script>
</body>
</html>