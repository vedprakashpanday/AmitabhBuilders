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
        <div class="salary-title">SHEET OF LOAN ID <strong><?= $_GET['loan_id'] ?></strong></div>

        <!-- TABLE -->
       
<?php

$loan_id = $_GET['loan_id'] ?? '';

if (!$loan_id) {
    die('Loan ID missing');
}
        
$stmt = $pdo->prepare("
    SELECT
        ar.member_id,
        ar.full_name,
        ar.designation,

        ea.loan_id,
        ea.adv_amount,
        ea.cut,
        ea.total_recover,
        ea.total_due,
        ea.loan_due,
        ea.advance_status,ea.debit_voucher_number

    FROM emp_advance ea
    INNER JOIN adm_regist ar
        ON ar.member_id = ea.emp_id

    WHERE ea.loan_id = :loan_id
      AND ea.advance_status != 'DELETED'

    ORDER BY ea.id ASC
");
$stmt->execute(['loan_id' => $loan_id]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$i = 1;
$t_advance = 0;
$t_recover = 0;
$t_total_recover = 0;
$t_due = 0;


        ?>

        <table class="table table-bordered w-100">
            <thead>
                <tr>
                    <th>SL.NO.</th>
                    <th>Employee Name</th>
                    <th>Employee Code</th>
                    <th>Designation</th>                   
                    <th>Loan Id</th>
                    <th>DV NO.</th>
                    <th>Advance (₹)</th>
                    <th>Recover</th>
                    <th>Total Recover</th>
                    <th>Total Due</th>
                    <th>Loan Status</th>

                </tr>
            </thead>

            <tbody>
                <?php foreach ($rows as $row):

    $t_advance += $row['adv_amount'];
    $t_recover += $row['cut'];
    $t_total_recover += $row['total_recover'];
    $t_due += $row['total_due'];

                ?>
              <tr>
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($row['full_name']) ?></td>
    <td><?= htmlspecialchars($row['member_id']) ?></td>
    <td><?= htmlspecialchars($row['designation']) ?></td>
    <td><?= htmlspecialchars($row['loan_id']) ?></td>
    <td><?= htmlspecialchars($row['debit_voucher_number']??"-") ?></td>
    <td><?= number_format($row['adv_amount'], 2) ?></td>
    <td><?= number_format($row['cut'], 2) ?></td>
    <td><?= number_format($row['total_recover'], 2) ?></td>
    <td><?= number_format($row['loan_due'], 2) ?></td>
    <td>
        <span class="badge bg-<?= $row['advance_status']=='RUNNING'?'warning':'success' ?>">
            <?= $row['advance_status'] ?>
        </span>
    </td>
</tr>
<?php endforeach; ?>
            </tbody>

            <tfoot>
<tr>
    <th colspan="6">TOTAL</th>
    <th><?= number_format($t_advance,2) ?></th>
    <th><?= number_format($t_recover,2) ?></th>
    <th></th>
    <th></th>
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