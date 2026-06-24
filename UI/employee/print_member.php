<?php
include_once "connectdb.php";

$id = $_GET['member_id'] ?? '';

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
FROM tbl_regist cd
LEFT JOIN tbl_bank_details bd ON cd.mem_sid COLLATE utf8mb4_general_ci = bd.member_id COLLATE utf8mb4_general_ci
WHERE cd.mem_sid= :id
ORDER BY cd.id DESC
");

$stmt->execute([':id'=>$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$data){
    die("Invalid Member");
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?= $data['m_name'] ?>/<?= $data['mem_sid'] ?></title>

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
        margin: 5mm;   /* margin kam kar diya */
    }

    html, body{
        width: 210mm;
        height: 297mm;
        overflow: hidden;   /* extra content cut karega */
    }

    body{
        margin: 0;
        padding: 0;
        font-size: 11px;  /* font thoda kam */
        line-height: 1.2;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .company-title{
        font-size:20px;   /* thoda compact */
        font-weight:700;
    }

    .small-text{
        font-size:10px;
    }

    .logo-image{
        width:80px;
        height:60px;
    }

    .no-print{
        display: none !important;
    }

    .print-wrapper{
        width: 100%;
        max-height: 277mm;   /* A4 usable height */
        overflow: hidden;
    }

    table{
        width: 100%;
        font-size: 11px;
        page-break-inside: avoid;
    }

    tr, td, th{
        padding: 3px !important;  /* padding kam */
    }

    .iso{
        width:100px;
        font-size:6px;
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

<!-- ================= Member PERSONAL DETAILS ================= -->

<table class="mb-3">
<tr class="section-title"><th colspan="5">Member DETAILS</th></tr>

<tr>
<th>Member's ID</th>
<td><?= $data['mem_sid'] ?></td>

<th rowspan="8" style="vertical-align: middle;">Member Photo</th>
<td rowspan="8" style="text-align:center;">
<?php if(!empty($data['passport_photo'])){ ?>
    <img src="<?= $data['passport_photo'] ?>" class="photo-box">
<?php } ?>
</td>
</tr>

<tr><th>Member's Name</th><td><?= $data['m_name'] ?></td></tr>
<tr><th>Sponsor's Name</th><td><?= $data['s_name'] ?></td></tr>
<tr><th>Sponsor's Id</th><td><?= $data['sponsor_id'] ?></td></tr>
<tr><th>SO/DO/WO</th><td><?= $data['so_do_name'] ?></td></tr>
<tr><th>Mother's Name</th><td><?= $data['parents_name'] ?></td></tr>
<tr><th>Designation</th><td><?= $data['designation'] ?></td></tr>
<tr><th>DOB</th><td><?= $data['date_of_birth'] ?></td></tr>

<tr><th>Gender</th><td><?= $data['gender'] ?></td>
<th>Marital Status</th><td><?= $data['marital_status'] ?></td></tr>

<tr><th>Nationality</th><td><?= $data['nationality'] ?></td>
<th>Mobile</th><td><?= $data['m_num'] ?></td></tr>

<tr><th>Email</th><td><?= $data['m_email'] ?></td>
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
<td><?= $data['nominee_fullname'] ?></td>

<th rowspan="5" style="vertical-align: middle;">Nominee Photo</th>
<td rowspan="5" style="text-align:center;">
<?php if(!empty($data['nom_passport_photo'])){ ?>
    <img src="<?= $data['nom_passport_photo'] ?>" class="photo-box">
<?php } ?>
</td>
</tr>

<tr><th>SO/DO/WO</th><td><?= $data['nominee_so_do_wo'] ?></td></tr>
<tr><th>Relation</th><td><?= $data['nominee_relation'] ?></td></tr>
<tr><th>DOB</th><td><?= $data['nominee_date_of_birth'] ?></td></tr>
<tr><th>Mobile</th><td><?= $data['nominee_contact'] ?></td></tr>

<tr><th>Email</th><td><?= $data['nominee_email'] ?></td>
<th>Aadhar</th><td><?= $data['nominee_aadhar_no'] ?></td></tr>

<tr><th>PAN</th><td><?= $data['nominee_pan_no'] ?></td>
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
