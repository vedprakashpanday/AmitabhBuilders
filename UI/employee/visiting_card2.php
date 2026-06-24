<?php
include_once "connectdb.php";

if (!isset($_GET['member_id']) || $_GET['member_id'] == '') {
  die('Member ID missing');
}
$member_id = $_GET['member_id'] ?? '';
$stmt = $pdo->prepare("
    SELECT 
        full_name COLLATE utf8mb4_general_ci AS full_name,
        designation COLLATE utf8mb4_general_ci AS designation,
        email COLLATE utf8mb4_general_ci AS email,
        member_id COLLATE utf8mb4_general_ci AS member_id,
        contact_no COLLATE utf8mb4_general_ci AS contact_no
    FROM adm_regist
    WHERE member_id = ?

    UNION ALL

    SELECT 
        m_name COLLATE utf8mb4_general_ci AS full_name,
        designation COLLATE utf8mb4_general_ci AS designation,
        m_email COLLATE utf8mb4_general_ci AS email,
        mem_sid COLLATE utf8mb4_general_ci AS member_id,
        m_num COLLATE utf8mb4_general_ci AS contact_no
    FROM tbl_regist
    WHERE mem_sid = ?

    LIMIT 1
");

$stmt->execute([$member_id, $member_id]);
$emp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emp) {
  die('Member not found');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Visiting Card - <?= htmlspecialchars($emp['full_name']) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    :root {
      --gold: #d4af37;
      --accent: #000;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Montserrat', sans-serif;
      background-color: #e9ecef;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 30px 20px;
    }

    .print-btn-container {
      margin-bottom: 20px;
    }

    .btn-print {
      padding: 12px 25px;
      background: #000;
      color: #fff;
      border: 2px solid var(--gold);
      border-radius: 8px;
      font-size: 16px;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
      transition: 0.3s;
    }

    .btn-print:hover {
      background: var(--gold);
      color: #000;
    }

    .cards-container {
      display: flex;
      flex-direction: column;
      gap: 15mm;
    }

    .card {
      width: 90mm;
      height: 52mm;
      position: relative;
      background: #fff;
      border-radius: 2mm;
      overflow: hidden;
      box-shadow: 0 5mm 10mm rgba(0, 0, 0, 0.15);
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }

    /* FRONT SIDE */
    .card-front {
      background: #fff !important;
    }

    .front-bg-pattern {
      position: absolute;
      top: 0;
      right: 0;
      bottom: 0;
      left: 0;
      background-image: radial-gradient(circle at 100% 0%, rgba(212, 175, 55, 0.05) 0%, transparent 40%);
      z-index: 1;
    }

    .front-border {
      position: absolute;
      top: 2mm;
      left: 2mm;
      right: 2mm;
      bottom: 2mm;
      border: 0.5px solid rgba(212, 175, 55, 0.3);
      border-radius: 1mm;
      z-index: 2;
    }

    .logo-container {
      position: absolute;
      top: 6mm;
      left: 6mm;
      z-index: 3;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
    }

    .logo-container img {
      height: 11mm;
      margin-bottom: 1mm;
    }

    .iso-badge {
      font-size: 5pt;
      font-weight: 700;
      color: #ff0000 !important; /* Changed to red as requested */
      border: 0.5px solid #ccc;
      padding: 0.5mm 1.5mm;
      border-radius: 0.5mm;
    }

    .person-info {
      position: absolute;
      bottom: 10mm;
      left: 6mm;
      z-index: 3;
    }

    .person-name {
      font-size: 13.5pt;
      font-weight: 800;
      color: #000 !important;
      text-transform: uppercase;
    }

    .person-designation {
      font-size: 7pt;
      font-weight: 600;
      color: var(--gold) !important;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    
.member-id-badge {
    position: absolute;
    top: 10mm;
    right: 6mm;
    background: #000 !important;
    color: #fff !important;
    padding: 1.5mm 3mm;
    border-radius: 3mm;
    font-size: 5.5pt;
    font-weight: 600;
    border: 0.5px solid var(--gold);
    z-index: 3;
}
    .front-gold-bar {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 1.5mm;
      background: var(--gold) !important;
      z-index: 3;
    }

    /* BACK SIDE */
    .card-back {
      background: #ffffff !important;
      color: #000000 !important;
    }

    .back-gold-accent {
      position: absolute;
      top: 0;
      left: 0;
      bottom: 0;
      width: 1.5mm;
      background: var(--gold) !important;
      z-index: 3;
    }

    .company-name-back {
      position: absolute;
      bottom: 12.5mm; /* Positioned just above the bottom row */
      left: 5mm;
      right: 5mm;
      text-align: left;
      font-size: 8.5pt;
      font-weight: 800;
      color: #000000 !important;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      z-index: 3;
    }

    .company-name-back span {
      color: var(--gold) !important;
    }

    .qr-placeholder {
      position: absolute;
      top: 35%;
      left: 22%;
      transform: translate(-50%, -50%);
      width: 18mm;
      height: 18mm;
      background: #fff !important;
      padding: 1mm;
      border-radius: 1.5mm;
      z-index: 2;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    .qr-placeholder img {
      width: 100%;
      height: 100%;
    }

    .scan-text {
      color: #000 !important;
      font-size: 4pt;
      font-weight: 800;
      margin-top: 0.5mm;
      text-transform: uppercase;
    }

    .contact-details {
      position: absolute;
      top: 38%;
      left: 42%;
      transform: translateY(-50%);
      display: flex;
      flex-direction: column;
      gap: 2.5mm;
      z-index: 2;
    }

    .contact-item {
      display: flex;
      align-items: center;
      gap: 2.5mm;
    }

    .contact-icon {
      width: 5mm;
      height: 5mm;
      background: rgba(212, 175, 55, 0.15) !important;
      border: 0.5px solid var(--gold);
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      color: var(--gold) !important;
      font-size: 2.5mm;
    }

    .ci-label {
      display: block;
      font-size: 4pt;
      color: var(--gold) !important;
      text-transform: uppercase;
      font-weight: 700;
    }

    .ci-value {
      display: block;
      font-size: 6pt;
      font-weight: 700;
      color: #000 !important; /* Changed to black */
      white-space: nowrap;
    }

    .bottom-row {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 12mm;
      background: rgba(0,0,0,0.03) !important;
      border-top: 0.5px solid rgba(0,0,0,0.1);
      display: flex;
      align-items: center;
      padding: 0 5mm;
      z-index: 2;
    }

    .address-block {
      flex: 1;
    }

    .address-label {
      color: var(--gold) !important;
      font-size: 4.5pt;
      font-weight: 700;
      text-transform: uppercase;
    }

    .address-text {
      color: #000000 !important;
      font-size: 4.2pt;
      line-height: 1.3;
    }

    .right-col {
      text-align: right;
      display: flex;
      gap: 4mm;
      align-items: center;
    }

    .cin-text {
      font-size: 4pt;
      color: #000000 !important;
    }

    .cin-text span {
      color: #fa0000 !important;
      font-weight: 600;
    }

    .office-phones {
      border-left: 0.8px solid rgba(212, 175, 55, 0.3);
      padding-left: 3mm;
      text-align: right;
    }

    .op-label {
      display: block;
      color: var(--gold) !important;
      font-size: 4pt;
      font-weight: 700;
      text-transform: uppercase;
    }

    .op-nums {
      display: block;
      color: #000 !important; /* Changed to black */
      font-size: 4.8pt;
      font-weight: 700;
      line-height: 1.4;
    }

    @media print {
      @page { size: A4 portrait; margin: 10mm; }
      body { background: #fff !important; padding: 0; }
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
      .print-btn-container { display: none !important; }
      .card { box-shadow: none !important; border: 0.1px solid #eee; page-break-inside: avoid; margin-bottom: 10mm; }
    }
  </style>
</head>

<body>

  <div class="print-btn-container">
    <button class="btn-print" onclick="window.print()">
      <i class="fas fa-print"></i> Print Visiting Card
    </button>
  </div>

  <div class="cards-container">
    <!-- FRONT SIDE -->
    <div class="card card-front">
      <div class="front-bg-pattern"></div>
      <div class="front-border"></div>
      <div class="logo-container">
        <img src="../../image/harihomes1-logo.png" alt="Logo">
        <div class="iso-badge">ISO 9001:2015</div>
      </div>
      <div class="person-info">
        <div class="person-name"><?= htmlspecialchars($emp['full_name']) ?></div>
        <div class="person-designation"><?= htmlspecialchars($emp['designation']) ?></div>
      </div>
      <div class="member-id-badge">ID: <?= htmlspecialchars($emp['member_id']) ?></div>
      <div class="front-gold-bar"></div>
    </div>

    <!-- BACK SIDE -->
    <div class="card card-back">
      <div class="back-gold-accent"></div>

      <div class="qr-placeholder">
        <?php
        $website_url = "https://www.jankivilla.com";
        $qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($website_url);
        ?>
        <img src="<?= $qr_api_url ?>" alt="QR Code">
        <div class="scan-text">Visit Website</div>
      </div>

      <div class="contact-details">
        <div class="contact-item">
          <div class="contact-icon"><i class="fas fa-phone-alt"></i></div>
          <div><span class="ci-label">Phone</span><span class="ci-value">+91 <?= htmlspecialchars($emp['contact_no']) ?></span></div>
        </div>
        <?php if (!empty($emp['email'])): ?>
          <div class="contact-item">
            <div class="contact-icon"><i class="fas fa-envelope"></i></div>
            <div><span class="ci-label">Email</span><span class="ci-value"><?= htmlspecialchars($emp['email']) ?></span></div>
          </div>
        <?php endif; ?>
        <div class="contact-item">
          <div class="contact-icon"><i class="fas fa-globe"></i></div>
          <div><span class="ci-label">Website</span><span class="ci-value">www.jankivilla.com</span></div>
        </div>
      </div>

       <!-- Company Name positioned above address -->
      <div class="company-name-back">AMITABH BUILDERS <span>&</span> DEVELOPERS PVT. LTD.</div>

      <div class="bottom-row">
        <div class="address-block">
          <div class="address-label">Registered Office</div>
          <div class="address-text">1st Floor, Pappu Yadav Building, South of NH-27,<br>Kakarghati Chowk, Bhuskaul, Darbhanga — 846007</div>
        </div>
        <div class="right-col">
          <div class="cin-text ">CIN: <span>U43299BR2024PTC072712</span></div>
          <div class="office-phones">
            <span class="op-label">Office Contacts</span>
            <span class="op-nums">9060218-222 / 333 / 666</span>
            <span class="op-nums" style="color:var(--gold) !important;"><i class="fab fa-whatsapp"></i> 9472467007</span>
          </div>
        </div>
      </div>
    </div>
  </div>

</body>
</html>