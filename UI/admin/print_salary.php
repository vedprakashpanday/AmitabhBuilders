<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Salary Sheet</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-size: 12px;
            color: #000;
        }

        /* ================= HEADER BALANCE FIX ================= */
        .header-wrap {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            border-bottom: 2px solid #000;
            padding: 12px 10px;
            margin-bottom: 12px;
            gap: 220px;
        }

        /* 20% - 60% - 20% Perfect Ratio */
        .header-logo {
            width: 15%;
        }

        .header-text {
            width: 45%;
            text-align: center;
        }

        .header-right {
            width: 20%;
            text-align: right;
        }

        /* Logo control */
        .logo-image {
            max-width: 285px;
            height: auto;
        }

        /* Company title balance */
        .company-title {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 4px;
            line-height: 1.2;
        }

        .cin-text {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .small-text {
            font-size: 12px;
            line-height: 1.4;
        }

        .iso {
            font-size: 10px;
        }

        /* ================= TITLE ================= */
        .salary-title {
            border: 1px solid #000;
            padding: 6px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 6px;
        }



        /* ================= TABLE ================= */
        table {
            border-collapse: collapse;
        }

        table th,
        table td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            vertical-align: middle;
        }

        table th {
            background: #f2f2f2;
            font-size: 12px;
        }

        /* ================= FOOTER ================= */
        .footer-box {
            height: 80px;
            border: 1px solid #000;
            text-align: center;
            padding-top: 35px;
            font-weight: bold;
        }

        .sign-title {
            font-weight: normal;
            font-size: 12px;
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

        .watermark img {
            max-width: 420px;
        }

        /* ================= PRINT ================= */
        @media print {

            body {
                margin: 0;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .parent-control {
                border: 1px solid #000;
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
                width: 15%;
                height:5%;
            }

            .header-text {
                width: 85%;
                text-align: center;
            }

            .company-title {
                font-size: 28px;
            }

            .logo-image {
                max-width: 200px;
                height: 80px;
            }

            .small-text {
                font-size: 11px;
            }

            .cin-text {
                font-size: 13px;
            }


            .no-print {
                display: none !important;
            }

            .iso {
                font-size: 5px;
            }

            table {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    <div class="text-end p-2 no-print">
        <button onclick="window.print()" class="btn btn-primary">🖨️ Print Salary Sheet</button>
    </div>

    <div class="container-fluid p-0 position-relative parent-control">
        <div class="watermark">
            <img src="../../image/harihomes1-logo.png">
        </div>


        <!-- ================= Header ================= -->
        <div class="header-wrap">
            <div class="header-logo d-flex flex-column fw-bold ">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="text-danger ms-4 iso">(An ISO 9001:2015 Certified Company)</span>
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

        <!-- ================= TITLE ================= -->
<div class="salary-title"> 
SALARY SHEET FOR THE MONTH OF 

<?php 
$months = isset($_GET['month']) ? (int)$_GET['month'] : 0;
// $months1 = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$year   = isset($_GET['years']) ? (int)$_GET['years'] : 0;

/* ===== 1 Month Less Logic ===== */
$months = $months;

if ($months == 0) {
    $months = 12;
    $year = $year - 1;
}

/* ===== Format Month in 2 Digit ===== */
$months = str_pad($months, 2, "0", STR_PAD_LEFT);

/* ===== Month Name Switch ===== */
switch ($months) {
    case '01': $s_month = 'January'; break;
    case '02': $s_month = 'February'; break;
    case '03': $s_month = 'March'; break;
    case '04': $s_month = 'April'; break;
    case '05': $s_month = 'May'; break;
    case '06': $s_month = 'June'; break;
    case '07': $s_month = 'July'; break;
    case '08': $s_month = 'August'; break;
    case '09': $s_month = 'September'; break;
    case '10': $s_month = 'October'; break;
    case '11': $s_month = 'November'; break;
    case '12': $s_month = 'December'; break;
    default:   $s_month = 'Invalid Month'; break;
}
?>

<strong class="text-uppercase">
<?php echo $s_month . " " . $year; ?>
</strong> 
</div>

        <!-- TABLE -->
        <?php
       $month = (int)$_GET['month'];
$year  = (int)$_GET['years'];

$start_date = "$year-" . str_pad($month,2,'0',STR_PAD_LEFT) . "-01";
$end_date   = date("Y-m-t", strtotime($start_date));

        // /* ===== Previous Month ===== */
        // $prev_month = $month - 1;
        // $prev_year  = $year;

        // if ($prev_month == 0) {
        //     $prev_month = 12;
        //     $prev_year  = $year - 1;
        // }

        /* ================= TOTALS ================= */
        $t_salary = 0;
        $t_earn = 0;
        $t_advance = 0;
        $t_recover = 0;
        $t_net_advance = 0;
        $t_net_pay = 0;
        $t_fine = 0;

        /* ================= MAIN QUERY ================= */
        $stmt = $pdo->prepare("
SELECT
    ar.member_id,
    ar.full_name,
    ar.designation,

    cs.actual_salary,
    cs.absent,
    cs.half_day,
    cs.fine,
    cs.fine_days,
    cs.lwp,
    cs.remarks,
    cs.overtime,
    cs.sal_date,
    cs.ta,
    cs.salary_of,

    /* ADVANCE */
    IFNULL((
        SELECT SUM(ea1.adv_amount)
        FROM emp_advance ea1
        WHERE ea1.emp_id = ar.member_id
          AND ea1.advance_status NOT IN ('DELETED','COMPLETED')
          AND ea1.adv_date BETWEEN :start_date AND :end_date
    ),0) AS advance,

    /* RECOVERY */
    IFNULL((
        SELECT SUM(ea2.cut)
        FROM emp_advance ea2
        WHERE ea2.emp_id = ar.member_id
          AND ea2.advance_status NOT IN ('DELETED','COMPLETED')
          AND ea2.salary_month BETWEEN :start_date AND :end_date
    ),0) AS recovery,

    /* NET ADVANCE */
    IFNULL((
        SELECT SUM(ea3.total_due)
        FROM emp_advance ea3
        WHERE ea3.emp_id = ar.member_id
          AND ea3.advance_status NOT IN ('DELETED','COMPLETED')
          AND ea3.adv_date BETWEEN :start_date AND :end_date
    ),0) AS net_advance,

    /* TOTAL RECOVER */
    IFNULL((
        SELECT SUM(ea4.total_recover)
        FROM emp_advance ea4
        WHERE ea4.emp_id = ar.member_id
          AND ea4.advance_status NOT IN ('DELETED','COMPLETED')
          AND ea4.salary_month BETWEEN :start_date AND :end_date
    ),0) AS total_recover

FROM adm_regist ar

INNER JOIN calc_salary cs
    ON cs.staff_id = ar.member_id
   AND cs.salary_of BETWEEN :start_date AND :end_date

ORDER BY ar.full_name
");

$stmt->execute([
    ':start_date' => $start_date,
    ':end_date'   => $end_date
]);

      
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $i = 1;

     

        ?>

        <table class="table table-bordered w-100">
            <thead>
                <tr>
                    <th>SL.NO.</th>
                    <th>Employee Name</th>
                    <th>Employee Code</th>
                    <th>Designation</th>
                    <th>Salary (₹)</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Earned Salary (₹)</th>
                    <th>Advance (₹)</th>
                    <th>Recovery (₹)</th>
                    <th>Fine (₹)</th>
                    <th>Net Advance (₹)</th>
                    <th>Net Pay (₹)</th>
                    <th>Remark's</th>
                </tr>
            </thead>

            <tbody>


                <?php foreach ($rows as $row):

                 /* ================= DOJ FETCH ================= */
$stmtDoj = $pdo->prepare("
    SELECT doj 
    FROM adm_regist 
    WHERE member_id = ?
");
$stmtDoj->execute([$row['member_id']]);
$emp = $stmtDoj->fetch(PDO::FETCH_ASSOC);

$daysInMonth = 30;

$month = (int)$_GET['month'];
$year  = (int)$_GET['years'];

if (!empty($emp['doj'])) {

    $doj = new DateTime($emp['doj']);
    $salaryOf = new DateTime($row['salary_of']);

    // Check: DOJ same month & year as salary_of
    if (
        $doj->format('Y') == $salaryOf->format('Y') &&
        $doj->format('m') == $salaryOf->format('m')
    ) {
        $dojDay = (int)$doj->format('d');
        $daysInMonth = 30 - $dojDay + 1;
    }
}

                    $half_day = ($row['half_day'] ?? 0) * 0.5;
                    $absent = max(($row['absent'] ?? 0) - 1, 0);
                    $fine = $row['fine'] ?? 0;
                    $ta = $row['ta'] ?? 0;



                    $finecut = $row['fine_days'];
                    $present = $daysInMonth - ($absent + $half_day + $finecut) + $row['overtime'];
                    $present = min(30, max(0, $present));
                    $perDay = $row['actual_salary'] / 30;
                    if($row['overtime'] > 0 && $present == 30) {
                        $earned = round(($perDay * $present)+ ($row['overtime'] * $perDay) - $fine + $ta, 2);
                    }
                    else {
                         $earned = round(($perDay * $present) - $fine + $ta, 2);
                    }
                   
                    $advance = $row['advance'];

                    $recovery = $row['recovery'];
                    $net_advance = $row['net_advance'];
                    $netpay = $earned - $recovery;

                    /* ===== TOTALS ===== */
                    $t_salary += $row['actual_salary'];
                    $t_earn += $earned;
                    $t_advance += $advance;
                    $t_recover += $recovery;
                    $t_fine += $fine;
                    $t_net_advance += $net_advance;
                    $t_net_pay += $netpay;

                    if ($netpay >= 0):
                ?>

                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['member_id']) ?></td>
                            <td><?= htmlspecialchars($row['designation']) ?></td>
                            <td><?= $row['actual_salary'] ?></td>
                            <td><?= $present ?></td>
                            <td><?= ($absent + $half_day) ?></td>
                            <td><?= $earned ?></td>
                            <td><?= $advance ?></td>
                            <td><?= $recovery ?></td>
                            <td><?= $fine ?></td>
                            <td><?= $net_advance ?></td>
                            <td><?= $netpay ?></td>
                            <td><?= htmlspecialchars($row['remarks'] ?? '') ?></td>
                        </tr>
                <?php endif;
                endforeach; ?>
            </tbody>

            <tfoot>
                <tr>
                    <th colspan="4">Total Monthly Salary</th>
                    <th><?= $t_salary ?></th>
                    <th></th>
                    <th></th>
                    <th><?= $t_earn ?></th>
                    <th><?= $t_advance ?></th>
                    <th><?= $t_recover ?></th>
                    <th><?= $t_fine ?></th>
                    <th><?= $t_net_advance ?></th>
                    <th><?= $t_net_pay ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
        <!-- FOOTER SIGNATURE -->
        <div class="row m-0">
            <div class="col-3 footer-box">
                Prepared By
                <div class="sign-title">Accountant</div>
            </div>
            <div class="col-3 footer-box">
                Checked By
                <div class="sign-title">Accounts Officer</div>
            </div>
            <div class="col-3 footer-box">
                Approved By
                <div class="sign-title">Branch Manager</div>
            </div>
            <div class="col-3 footer-box">
                Authorized Sign
                <div class="sign-title">Chairman & Managing Director</div>
            </div>
        </div>

    </div>

</body>

</html>