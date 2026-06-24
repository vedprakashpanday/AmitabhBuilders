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


require __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

include_once "connectdb.php";

$id = $_GET['id'] ?? null;
if (!$id) die("Invalid Land ID");

$stmt = $pdo->prepare("SELECT * FROM tbl_landowner WHERE land_id = ?");
$stmt->execute([$id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) die("Record not found");

/* PDF MODE CHECK */
$isPdf = isset($_GET['pdf']) && $_GET['pdf'] == 1;

/* START BUFFER */
ob_start();
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Land Owner Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
       @page {
    size: A4;
    margin: 10mm;
}

body {
    background: #ffffff;   /* PURE WHITE */
    font-family: "Times New Roman", serif;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.container-page {
    max-width: 210mm;
    margin: auto;
    background: #ffffff;  /* PURE WHITE */
    padding: 10px 15px;
    position: relative;
    z-index: 2;
}

/* ================= HEADER PROFESSIONAL ALIGNMENT ================= */

.header-wrap {
    display: flex;
    align-items: center;
    border-bottom: 2px solid #000;
    padding-bottom: 10px;
    margin-bottom: 10px;
}

/* LEFT LOGO AREA */
.header-logo {
    width: 22%;
    text-align: left;
}

.logo-image {
    max-width: 170px;
    height: auto;
}

.iso {
    font-size: 9px;
    margin-top: 4px;
    display: block;
}

/* CENTER TEXT AREA */
.header-text {
    width: 78%;
    text-align: center;
}

.company-title {
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 3px;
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

/* ================= WATERMARK FIX ================= */

.watermark {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    opacity: 0.05;
    z-index: 0;
}

.watermark img {
    width: 450px;
}

/* ================= TABLE DESIGN SAME ================= */

.form-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.form-table td {
    padding: 8px 4px;
    vertical-align: bottom;
}

.label {
    white-space: nowrap;
    width: 110px;
}

.line {
    display: inline-block;
    width: 100%;
    border-bottom: 1px solid #000;
    height: 20px;
}

.land-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 8px;
}

.land-table th,
.land-table td {
    border: 1px solid #000;
    height: 32px;
    text-align: center;
    font-size: 14px;
}

/* ================= PRINT FIX ================= */

@media print {

    body {
        background: #ffffff !important;
        margin: 0;
    }

    .action-buttons {
        display: none !important;
    }

    .watermark {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        opacity: 0.05;
    }

    table {
        page-break-inside: avoid;
    }

    .company-title {
    font-size: 22px;
    font-weight: 800;
    margin-bottom: 3px;
    line-height: 1.2;
}

.small-text {
    font-size: 10px;
    line-height: 1.4;
}
.iso {
    font-size: 7px;
    margin-top: 4px;
    display: block;
}
}

    </style>
</head>

<body>

    <div class="action-buttons col-12 py-1">
    <button class="btn btn-dark print-btn my-2 ms-5" onclick="window.print()">Print</button>

    <!-- <a href="?id=<?= $id ?>&pdf=1"
       class="btn btn-dark print-btn"
       style="top:50px">
       Download PDF
    </a> -->
</div>

    <div class="container-page border rounded">

        <!-- HEADER -->
        <div class="watermark">
            <img src="../../image/harihomes1-logo.png">
        </div>


        <!-- ================= Header ================= -->
        <div class="header-wrap">
            <div class="header-logo d-flex flex-column fw-bold ">
                <img src="../../image/harihomes1-logo.png" class="logo-image">
                <span class="text-danger mx-auto iso">(An ISO 9001:2015 Certified Company)</span>
            </div>


            <div class="header-text">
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
        </div>
        <div class="text-center">
            <div class="section-title fw-bold">LAND OWNER DETAILS</div>
        </div>

        <!-- EXACT FORM STRUCTURE -->
        <table class="form-table">
            <?php
            $id = $_GET['id'];

            $stmt = $pdo->prepare("SELECT tl.*, ta.full_name AS agent_name,ta.contact_no AS agent_contact,ta.communication_address AS agent_communication_address FROM tbl_landowner tl LEFT JOIN agent_regist ta ON tl.agent_id = ta.agent_id WHERE tl.land_id = ? ORDER BY tl.id DESC ");
            $stmt->execute([$id]);

            $record = $stmt->fetch(PDO::FETCH_ASSOC);


            function jsonToText1($json, $type = 'old')
            {
                if (!empty($json)) {
                    $data = json_decode($json, true);
                    if (!is_array($data)) return '';

                    if ($type === 'old' && !empty($data['old_khesra_no'])) {
                        return htmlspecialchars($data['old_khesra_no']);
                    }

                    if ($type === 'new' && !empty($data['new_khesra_no'])) {
                        return htmlspecialchars($data['new_khesra_no']);
                    }

                    if ($type === 'new' && !empty($data['new_khata'])) {
                        return htmlspecialchars($data['new_khata']);
                    }

                    if ($type === 'old' && !empty($data['old_khata'])) {
                        return htmlspecialchars($data['old_khata']);
                    }
                }
                return '';
            }

            function jsonToText2($json, $type = '')
{
    if (empty($json) || empty($type)) {
        return '';
    }

    $data = json_decode($json, true);

    if (!is_array($data)) {
        return '';
    }

    // direct key access
    if (isset($data[$type]) && $data[$type] !== '') {
        return htmlspecialchars($data[$type]);
    }

    return '';
}

            ?>



            <tr>
                <td class="label">State</td>
                <td><span class="line"><?= $record['lo_state'] ?></span></td>
                <td class="label">District</td>
                <td><span class="line"><?= $record['lo_district'] ?></span></td>
                <td class="label">Thana No.</td>
                <td><span class="line"><?= $record['thana_no'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Block</td>
                <td><span class="line"><?= $record['lo_block'] ?></span></td>
                <td class="label">Panchayat</td>
                <td><span class="line"><?= $record['lo_panchayat'] ?></span></td>
                <td class="label">Village</td>
                <td><span class="line"><?= $record['lo_village'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Mauje Name</td>
                <td colspan="5"><span class="line"><?= $record['mauze_name'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Land Owner Name</td>
                <td colspan="5"><span class="line"><?= $record['land_owner_name'] ?></span></td>
            </tr>
            <tr>
                <td class="label">S/o, W/o, D/o</td>
                <td colspan="2"><span class="line"><?= $record['relation_name'] ?></span></td>
                <td class="label">Date of Birth</td>
                <td colspan="2"><span class="line"><?= $record['lo_dob'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Communication Address</td>
                <td colspan="5"><span class="line"><?= $record['address'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Aadhar No.</td>
                <td colspan="2"><span class="line"><?= $record['lo_aadhar'] ?></span></td>
                <td class="label">PAN No.</td>
                <td colspan="2"><span class="line"><?= $record['lo_pan'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Mobile No. (1)</td>
                <td colspan="2"><span class="line"><?= $record['mobile1'] ?></span></td>
                <td class="label">Mobile No. (2)</td>
                <td colspan="2"><span class="line"><?= $record['mobile2'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Agent Name</td>
                <td colspan="2"><span class="line"><?= $record['agent_name'] ?></span></td>
                <td class="label">Agent Mobile</td>
                <td colspan="2"><span class="line"><?= $record['agent_contact'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Agent Address</td>
                <td colspan="5"><span class="line"><?= $record['agent_communication_address'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Agent Commission / Katha</td>
                <td colspan="2"><span class="line"><?= $record['agent_rate_per_katha'] ?></span></td>
                <td class="label">Total Commission</td>
                <td colspan="2"><span class="line"><?= $record['agent_total_land_value'] ?></span></td>
            </tr>
            <tr>
                <td class="label">Rate / Katha</td>
                <td colspan="2"><span class="line"><?= $record['rate_per_katha'] ?></span></td>
                <td class="label">Total Land Value</td>
                <td colspan="2"><span class="line"><?= $record['total_land_value'] ?></span></td>
            </tr>

            <!-- ONLY ADDITION -->
            <tr>
                <td class="label">Jamabandi No.</td>
                <td colspan="5"><span class="line"><?= $record['jamabandi'] ?></span></td>
            </tr>
        </table>

        <!-- LOWER TABLE (UNCHANGED STRUCTURE) -->
        <table class="land-table">
            <tr>
                <th colspan="2">Khata No.</th>
                <th colspan="2">Khesra No.</th>
                <th colspan="5">Rakwa</th>
                <th rowspan="2">Decimal</th>
            </tr>
            <tr>
                <th>Old</th>
                <th>New</th>
                <th>Old</th>
                <th>New</th>
                <th>B</th>
                <th>K</th>
                <th>D</th>
                <th>K</th>
                <th>sq</th>
            </tr>
            <tr>
                <td><?= jsonToText1($record['khata'], 'old') ?? 'null' ?></td>
                <td><?= jsonToText1($record['khata'], 'new') ?? 'null' ?></td>
                <td><?= jsonToText1($record['khesra_no'], 'old') ?? 'null' ?></td>
                <td><?= jsonToText1($record['khesra_no'], 'new') ?? 'null' ?></td>
                <td><?= jsonToText2($record['rakuwa'], 'bigha') ?? 'null' ?></td>
                <td><?= jsonToText2($record['rakuwa'], 'kattha') ?? 'null' ?></td>
                <td><?= jsonToText2($record['rakuwa'], 'dhoor') ?? 'null' ?></td>
                <td><?= jsonToText2($record['rakuwa'], 'kanma') ?? 'null' ?></td>
                <td><?= jsonToText2($record['rakuwa'], 'squarefeet') ?? 'null' ?></td>
                <td><?= jsonToText2($record['rakuwa'], 'dismil') ?? 'null' ?></td>
                
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>               
                <td></td><td></td>
                
                <td></td>
            </tr>
        </table>

    </div>
</body>

</html>

<?php
$html = ob_get_clean();

if ($isPdf) {
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'Times-Roman');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $dompdf->stream(
        "Land_Owner_Details_$id.pdf",
        ["Attachment" => true] // force download
    );
    exit;
}

echo $html;
?>