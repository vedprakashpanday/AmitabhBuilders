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
    <title>Advance Sheet</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-size: 12px;
            color: #000;
        }

  
/* ================= HEADER BALANCE FIX ================= */
.header-wrap{
    display: flex;
    align-items: center;
    justify-content: flex-start;
    border-bottom: 2px solid #000;
    padding: 12px 10px;
    margin-bottom: 12px;
    gap: 220px;
}

/* 20% - 60% - 20% Perfect Ratio */
.header-logo{
    width: 15%;
}

.header-text{
    width: 45%;
    text-align: center;
}

.header-right{
    width: 20%;
    text-align: right;
}

/* Logo control */
.logo-image{
    max-width: 285px;
    height: auto;
}

/* Company title balance */
.company-title{
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 4px;
    line-height: 1.2;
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

.iso{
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

    .parent-control
    {
        border: 1px solid #000;
    }

   .header-wrap{
    display: flex;
    align-items: center;
    justify-content: flex-start;
    border-bottom: 2px solid #000;
    padding: 12px 10px;
    margin-bottom: 12px;
    gap: 1px;
   
}

    .header-logo{
    width: 15%;
}

.header-text{
    width: 85%;
    text-align: center;
}

    .company-title{
        font-size: 25px;
    }

    .logo-image{
        max-width: 230px;
        height: 80px;
    }

    .small-text{
        font-size: 11px;
    }

    .cin-text {
        font-size: 13px;
    }

   
    .no-print {
        display: none !important;
    }
    .iso{
        font-size: 4px;
    }

    table {
        page-break-inside: avoid;
    }

    .sign-title {
            font-weight: normal;
            font-size: 11px;
        }
}
    </style>
</head>

<body>

    <div class="text-end p-2 no-print">
        <button onclick="window.print()" class="btn btn-primary">🖨️ Print Advance Sheet</button>
    </div>

    <div class="container-fluid p-0 position-relative parent-control">
        <div class="watermark">
            <img src="../../image/harihomes1-logo.png">
        </div>

        <!-- ================= HEADER ================= -->
       <div class="header-wrap">
    <div class="header-logo d-flex flex-column fw-bold ">
        <img src="../../image/harihomes1-logo.png" class="logo-image">
<span class="text-danger ms-4 iso" >(An ISO 9001:2015 Certified Company)</span>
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
        <div class="salary-title"> ADVANCE SHEET OF FROM SALARY FOR THE MONTH OF <?php $months = $_GET['month'] ?? 0;
                                                                    $year = $_GET['years'] ?? 0;
                                                                    switch ($months) {
                                                                        case '01':
                                                                            $s_month = 'january';
                                                                            break;
                                                                        case '02':
                                                                            $s_month = 'february';
                                                                            break;
                                                                        case '03':
                                                                            $s_month = 'march';
                                                                            break;
                                                                        case '04':
                                                                            $s_month = 'april';
                                                                            break;
                                                                        case '05':
                                                                            $s_month = 'may';
                                                                            break;
                                                                        case '06':
                                                                            $s_month = 'june';
                                                                            break;
                                                                        case '07':
                                                                            $s_month = 'july';
                                                                            break;
                                                                        case '08':
                                                                            $s_month = 'august';
                                                                            break;
                                                                        case '09':
                                                                            $s_month = 'september';
                                                                            break;
                                                                        case '10':
                                                                            $s_month = 'october';
                                                                            break;
                                                                        case '11':
                                                                            $s_month = 'november';
                                                                            break;
                                                                        case '12':
                                                                            $s_month = 'december';
                                                                            break;
                                                                        default:
                                                                            $s_month = 'invalid month selection';
                                                                            break;
                                                                    } ?> <strong class="text-uppercase"><?php echo $s_month; ?> <?php echo $year; ?></strong> </div>

        <!-- TABLE -->
        <?php
        $month = $_GET['month'];
        $year  = $_GET['years'];
        $date  = $year . '-' . $month . '-01';

        /* ================= TOTALS ================= */
        $t_salary = 0;

        $t_advance = 0;
        $t_recover = 0;



        /* ================= MAIN QUERY ================= */
        $month = (int)$_GET['month'];
        $year  = (int)$_GET['years'];

        $stmt = $pdo->prepare("
SELECT
    ar.member_id,
    ar.full_name,
    ar.designation,
    ea.loan_id,

    IFNULL(s.salary,0) AS salary,

    /* ===== FS ADVANCE OF SELECTED MONTH ===== */
    IFNULL(SUM(
        CASE
            WHEN MONTH(ea.adv_date) = :month
             AND YEAR(ea.adv_date)  = :year
             AND ea.advance_status != 'COMPLETED'
             AND ea.adv_type = 'FS'
            THEN ea.adv_amount
            ELSE 0
        END
    ),0) AS advance,

    /* ===== FS RECOVERY OF SAME MONTH ===== */
    IFNULL(SUM(
        CASE
            WHEN MONTH(ea.salary_month) = :month
             AND YEAR(ea.salary_month)  = :year
             AND ea.adv_type = 'FS'
            THEN ea.cut
            ELSE 0
        END
    ),0) AS recovery,

    /* ===== FS NET ADVANCE TILL END OF MONTH ===== */
    (
        IFNULL(SUM(
            CASE
                WHEN ea.adv_date <= LAST_DAY(
                        STR_TO_DATE(CONCAT(:year,'-',:month,'-01'),'%Y-%m-%d')
                     )
                 AND ea.advance_status IN ('RUNNING','PENDING')
                 AND ea.adv_type = 'FS'
                THEN ea.adv_amount
                ELSE 0
            END
        ),0)
        -
        IFNULL(SUM(
            CASE
                WHEN ea.salary_month <= LAST_DAY(
                        STR_TO_DATE(CONCAT(:year,'-',:month,'-01'),'%Y-%m-%d')
                     )
                 AND ea.advance_status IN ('RUNNING','PENDING')
                 AND ea.adv_type = 'FS'
                THEN ea.cut
                ELSE 0
            END
        ),0)
    ) AS net_advance

FROM emp_advance ea
INNER JOIN adm_regist ar
    ON ar.member_id = ea.emp_id

LEFT JOIN adm_salary s
    ON s.staff_id = ar.member_id

WHERE
    MONTH(ea.adv_date) = :month
AND YEAR(ea.adv_date)  = :year
AND ea.adv_type = 'FS'

GROUP BY ar.member_id
ORDER BY ar.full_name
");


        $stmt->execute([
            ':month' => $month,
            ':year'  => $year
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
                    <th>Loan Id</th>
                    <th>Advance (₹)</th>

                </tr>
            </thead>

            <tbody>
                <?php foreach ($rows as $row):



                    $advance  = $row['advance'];


                    $net_advance = $row['net_advance'];


                    /* ===== TOTALS ===== */
                    $t_salary      += $row['salary'];

                    $t_advance     += $advance;





                ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['member_id']) ?></td>
                        <td><?= htmlspecialchars($row['designation']) ?></td>
                        <td><?= $row['salary'] ?></td>
                        <td><?= $row['loan_id'] ?></td>
                        <td><?= $advance ?></td>


                    </tr>
                <?php endforeach; ?>
            </tbody>

            <tfoot>
                <tr>
                    <th colspan="4">Total Monthly Salary</th>
                    <th><?= $t_salary ?></th>


                    <th><?= $t_advance ?></th>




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