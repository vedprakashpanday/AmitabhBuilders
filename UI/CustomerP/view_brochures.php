<?php
session_start();
include "connectdb.php";

// Customer Login Check
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../../Customer_Login.php");
    exit;
}

// AJAX Handler
if (isset($_POST['action']) && $_POST['action'] == 'fetch_brochures') {
    $phase_id = $_POST['phase_id'];
    $stmt = $pdo->prepare("SELECT * FROM tbl_brochures WHERE phase_id = ? ORDER BY id DESC");
    $stmt->execute([$phase_id]);
    $brochures = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($brochures) > 0) {
        foreach ($brochures as $b) {
            $ext = strtolower(pathinfo($b['file_name'], PATHINFO_EXTENSION));
            $icon = ($ext == 'pdf') ? 'mdi-file-pdf text-danger' : 'mdi-file-document text-primary';
            echo '
            <div class="col-md-4 mb-4 fade-in">
                <div class="card h-100 shadow-sm border-0 brochure-card">
                    <div class="card-body text-center">
                        <i class="mdi ' . $icon . '" style="font-size: 50px;"></i>
                        <h6 class="mt-3 fw-bold text-dark">' . htmlspecialchars($b['file_name']) . '</h6>
                        <p class="text-muted small">Uploaded on: ' . date('d M Y', strtotime($b['upload_date'])) . '</p>
                        <div class="d-grid gap-2">
                            <a href="/UI/admin/' . htmlspecialchars($b['file_path']) . '" target="_blank" class="btn btn-outline-primary  fw-bold">
                                <i class="mdi mdi-eye"></i> View Brochure
                            </a>
                            <a href="/UI/admin/' . htmlspecialchars($b['file_path']) . '" download class="btn btn-primary  fw-bold">
                                <i class="mdi mdi-download"></i> Download
                            </a>
                        </div>
                    </div>
                </div>
            </div>';
        }
    } else {
        echo '<div class="col-12 text-center py-5">
                <i class="mdi mdi-folder-open-outline text-muted" style="font-size: 60px;"></i>
                <h5 class="text-muted mt-3">Is Phase ke liye koi brochure nahi mila.</h5>
              </div>';
    }
    exit;
}

// Fetch Phases for dropdown
$phases = $pdo->query("SELECT * FROM tbl_phase ORDER BY phase_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>JankiVilla | View Brochures</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .hero-section { background: linear-gradient(135deg, #5472d4 0%, #3a539b 100%); color: white; padding: 40px 0; border-bottom-left-radius: 50px; border-bottom-right-radius: 50px; margin-bottom: 30px; }
        .brochure-card { transition: all 0.3s ease; border-radius: 15px; }
        .brochure-card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important; }
        .fade-in { animation: fadeIn 0.5s ease-in; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .select-box { border-radius: 10px; border: 2px solid #5472d4; font-weight: bold; }
    </style>
</head>
<body>

<div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include 'customerheadersidepanel.php'; ?>

                <div class="main-panel w-100 mx-3 my-3">

    <div class="hero-section text-center shadow">
        <h2 class="fw-bold"><i class="mdi mdi-file-document-multiple"></i> Digital Brochures</h2>
        <p>Apne pasandida phase ka brochure dekhein aur download karein.</p>
    </div>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-md-6 mb-5">
                <div class="card shadow-sm border-0 p-3" style="border-radius: 15px;">
                    <label class="form-label fw-bold text-primary"><i class="mdi mdi-filter-variant"></i> Select Project Phase</label>
                    <select id="phase_select" class="form-select form-select-lg select-box">
                        <option value="">-- Click here to select Phase --</option>
                        <?php foreach($phases as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['phase_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div id="loader" class="text-center" style="display:none;">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 fw-bold">Fetching Brochures...</p>
        </div>

        <div class="row" id="brochure_results">
            <div class="col-12 text-center py-5">
                <i class="mdi mdi-arrow-up-bold-circle-outline text-muted" style="font-size: 50px; opacity: 0.5;"></i>
                <h5 class="text-muted mt-2">Shuru karne ke liye upar se Phase select karein.</h5>
            </div>
        </div>
    </div>
</div>
            </div>

                        </div>
                            </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
    <script>
        $('#phase_select').on('change', function() {
            let phaseId = $(this).val();
            if(phaseId === "") {
                $('#brochure_results').html('<div class="col-12 text-center py-5"><h5 class="text-muted">Kripya ek phase select karein.</h5></div>');
                return;
            }

            $('#loader').show();
            $('#brochure_results').hide();

            $.post('', { action: 'fetch_brochures', phase_id: phaseId }, function(res) {
                $('#loader').hide();
                $('#brochure_results').html(res).fadeIn();
            });
        });
    </script>
</body>
</html>