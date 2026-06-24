<?php
include_once "connectdb.php";

$id = $_GET['customer_id'] ?? '';

/* ================= FETCH DATA ================= */
$stmt = $pdo->prepare("
SELECT 
cd.*,
bd.bank_name,
bd.branch,
bd.ifsc_code,
bd.account_no,
bd.account_name,
bd.account_type
FROM customer_details cd
LEFT JOIN tbl_bank_details bd ON cd.customer_id COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci
WHERE cd.customer_id= :id
ORDER BY cd.id DESC
");

$stmt->execute([':id'=>$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$data){
    die("Invalid Customer");
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?= $data['customer_name'] ?>/<?= $data['customer_id'] ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{ font-size:13px; }

.header-wrap{
    display:flex;
    align-items:center;
    border-bottom:2px solid #000;
    padding-bottom:8px;
    margin-bottom:10px;
}

.header-logo{ width:15%; }
.header-text{ width:85%; text-align:center; }

.company-title{
    font-size:22px;
    font-weight:700;
}

.small-text{ font-size:12px; }

.logo-image{ width:285px; }

table{
    width:100%;
    border-collapse:collapse;
}

th, td{
    border:1px solid #000;
    padding:6px;
    vertical-align:top;
}

.section-title th{
    background:#f3f3f3;
    text-align:center;
    font-size:14px;
}

.photo-box{
    width:130px;
    height:150px;
    object-fit:cover;
}
/* ===== SCREEN ===== */
.print-wrapper{
    width: 80%;
    max-width: 100%;
    margin: auto;
}
.iso
{
    width: 250px;
    margin-left: 20px;
}

/* ===== PRINT ===== */
@media print{

    @page{
        size: A4 portrait;
        margin: 10mm;
    }
.company-title{
    font-size:26px;
    font-weight:700;
}
    html, body{
        width: 210mm;
        height: auto;
    }
.small-text{ font-size:12px; }
    body{
        margin: 0;
        padding: 0;
        font-size: 13px;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .no-print{
        display: none !important;
    }
.logo-image{ width:100px; height: 80px; }
    .print-wrapper{
        width: 100%;
        max-width: 100%;
    }

    table{
        width: 100%;
    }
    .iso
    {
        width: 120px;
        font-size: 6px;
       margin-left: 0;
    }

}

.watermark{
    position:absolute;
    inset: 0;
    display:flex;
    align-items:center;
    justify-content:center;
    opacity:0.08;
    pointer-events:none;
    z-index:0;
}
</style>
</head>

<body>

<div class="print-wrapper my-3">

<div class="text-end mb-2 no-print">
    <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
</div>

<div class="border p-3">
<div class="watermark"><img id="Img" src="../../image/harihomes1-logo.png" class="mr-2" /></div>
<!-- ================= HEADER ================= -->

<div class="header-wrap d-flex justify-content-between">
    <div class="header-logo d-flex flex-column fw-bold ">
        <img src="../../image/harihomes1-logo.png" class="logo-image">
<span class="text-danger iso" id="iso">(An ISO 9001:2015 Certified Company)</span>
    </div>
    

    <div class="header-text">
        <div class="company-title">
            AMITABH BUILDERS AND DEVELOPERS PVT LTD
        </div>

        <div class="cin-text">
            CIN NO. : U24299BR2024PTC072712
        </div>

       

        <div class="smalltext">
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

<!-- ================= CUSTOMER PERSONAL DETAILS ================= -->

<table class="mb-3">
<tr class="section-title"><th colspan="5">CUSTOMER DETAILS</th></tr>

<tr>
<th>Customer's ID</th>
<td><?= $data['customer_id'] ?></td>

<th rowspan="6" style="vertical-align: middle;">Customer Photo</th>
<td rowspan="6" style="text-align:center;">
<?php if(!empty($data['passport_photo'])){ ?>
    <img src="<?= $data['passport_photo'] ?>" class="photo-box">
<?php } ?>
</td>
</tr>

<tr><th>Customer's Name</th><td><?= $data['customer_name'] ?></td></tr>
<tr><th>SO/DO/WO</th><td><?= $data['so_do_wo'] ?></td></tr>
<tr><th>Mother's Name</th><td><?= $data['mothers_name'] ?></td></tr>
<tr><th>Occupation</th><td><?= $data['occupation'] ?></td></tr>
<tr><th>DOB</th><td><?= $data['dob'] ?></td></tr>

<tr><th>Gender</th><td><?= $data['gender'] ?></td>
<th>Marital Status</th><td><?= $data['marital_status'] ?></td></tr>

<tr><th>Nationality</th><td><?= $data['nationality'] ?></td>
<th>Mobile</th><td><?= $data['customer_mobile'] ?></td></tr>

<tr><th>Email</th><td><?= $data['customer_email'] ?></td>
<th>Aadhar</th><td><?= $data['aadhar_number'] ?></td></tr>

<tr><th>PAN</th><td><?= $data['pan_number'] ?></td>
<th>Address</th><td><?= $data['address'] ?></td></tr>

</table>

<!-- ================= BANK DETAILS ================= -->

<table class="mb-3">
<tr class="section-title"><th colspan="4">BANK DETAILS</th></tr>

<tr><th>Account Holder</th><td><?= $data['account_name'] ?></td>
<th>Account Number</th><td><?= $data['account_no'] ?></td></tr>

<tr><th>Account Type</th><td><?= $data['account_type'] ?></td>
<th>Bank Name</th><td><?= $data['bank_name'] ?></td></tr>

<tr><th>Branch Name</th><td><?= $data['branch'] ?></td>
<th>IFSC Code</th><td><?= $data['ifsc_code'] ?></td></tr>

</table>

<!-- ================= NOMINEE DETAILS ================= -->

<table>
<tr class="section-title"><th colspan="5">NOMINEE DETAILS</th></tr>

<tr>
<th>Nominee's Name</th>
<td><?= $data['nominee_name'] ?></td>

<th rowspan="5" style="vertical-align: middle;">Nominee Photo</th>
<td rowspan="5" style="text-align:center;">
<?php if(!empty($data['nominee_passport_photo'])){ ?>
    <img src="<?= $data['nominee_passport_photo'] ?>" class="photo-box">
<?php } ?>
</td>
</tr>

<tr><th>SO/DO/WO</th><td><?= $data['nominee_so_do_wo'] ?></td></tr>
<tr><th>Relation</th><td><?= $data['nominee_relation'] ?></td></tr>
<tr><th>DOB</th><td><?= $data['nominee_dob'] ?></td></tr>
<tr><th>Mobile</th><td><?= $data['nominee_mobile'] ?></td></tr>

<tr><th>Email</th><td><?= $data['nominee_email'] ?></td>
<th>Aadhar</th><td><?= $data['nominee_aadhar'] ?></td></tr>

<tr><th>PAN</th><td><?= $data['nominee_pan'] ?></td>
<th>Address</th><td><?= $data['nominee_address'] ?></td></tr>

</table>

<br>

<div class="text-end mt-4">
<strong>Authorized Sign</strong><br>
Chairman & Managing Director
</div>

</div>
</div>

</body>
</html>
