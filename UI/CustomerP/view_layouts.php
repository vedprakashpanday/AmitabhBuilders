<?php
session_start();
include "connectdb.php";

// Customer Login Check
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../../Customer_Login.php");
    exit;
}

// AJAX Handler
if (isset($_POST['action']) && $_POST['action'] == 'fetch_layouts') {
    $phase_id = $_POST['phase_id'];
    $stmt = $pdo->prepare("SELECT * FROM tbl_layout WHERE phase_id = ? ORDER BY id DESC");
    $stmt->execute([$phase_id]);
    $layouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($layouts) > 0) {
        foreach ($layouts as $l) {
            $ext = strtolower(pathinfo($l['file_name'], PATHINFO_EXTENSION));
            $is_image = in_array($ext, ['jpg', 'jpeg', 'png']);
            $thumb = $is_image ? $l['file_path'] : 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
            
            echo '
            <div class="col-md-6 mb-4 fade-in">
                <div class="card shadow-sm border-0 layout-card overflow-hidden">
                    <div class="row g-0">
                        <div class="col-4 bg-light d-flex align-items-center justify-content-center p-2">
                            <img src="' . $thumb . '" class="img-fluid rounded shadow-sm" style="max-height: 120px; object-fit: contain;">
                        </div>
                        <div class="col-8">
                            <div class="card-body">
                                <h6 class="fw-bold text-dark mb-1">' . htmlspecialchars($l['file_name']) . '</h6>
                                <p class="text-muted extra-small mb-3">Format: ' . strtoupper($ext) . ' | ' . date('d M Y', strtotime($l['upload_date'])) . '</p>
                                <div class="d-flex gap-2">
                                    <a href="/UI/admin/' . htmlspecialchars($l['file_path']) . '" target="_blank" class="btn btn-dark ">
                                        <i class="mdi mdi-fullscreen"></i> View Full
                                    </a>
                                    <a href="/UI/admin/' . htmlspecialchars($l['file_path']) . '" download class="btn btn-outline-dark ">
                                        <i class="mdi mdi-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>';
        }
    } else {
        echo '<div class="col-12 text-center py-5">
                <h5 class="text-muted">Is Phase ke liye koi layout map available nahi hai.</h5>
              </div>';
    }
    exit;
}

$phases = $pdo->query("SELECT * FROM tbl_phase ORDER BY phase_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>JankiVilla | View Phase Layouts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
        .hero-layout { background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%); color: white; padding: 50px 0; border-bottom: 5px solid #ff4757; margin-bottom: 40px; }
        .layout-card { border-radius: 12px; transition: 0.3s; background: white; }
        .layout-card:hover { transform: scale(1.02); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        .extra-small { font-size: 11px; }
        .fade-in { animation: fadeIn 0.4s ease-in; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>
<body>

<div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include 'customerheadersidepanel.php'; ?>

                <div class="main-panel w-100 mx-3 my-3">

    <div class="hero-layout text-center">
        <h2 class="fw-bold"><i class="mdi mdi-map-search"></i> Phase Layout Maps</h2>
        <p>Apne plot ki exact location aur project layout yahan dekhein.</p>
    </div>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-md-5 mb-5">
                <div class="card shadow-sm border-0 p-4 text-center" style="border-radius: 20px;">
                    <h6 class="fw-bold mb-3 text-secondary">Quick Search</h6>
                    <select id="layout_select" class="form-select form-select-lg" style="border: 2px solid #4ca1af; border-radius: 12px;">
                        <option value="">-- Choose Phase --</option>
                        <?php foreach($phases as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['phase_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div id="layout_results" class="row">
            <div class="col-12 text-center text-muted py-5">
                <h5>Map load karne ke liye Phase chunein...</h5>
            </div>
        </div>
    </div>

    </div>

            </div>]</div>
</div>
     <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
    <script>
        $('#layout_select').on('change', function() {
            let phaseId = $(this).val();
            if(phaseId === "") return;

            $('#layout_results').html('<div class="col-12 text-center"><div class="spinner-grow text-danger"></div></div>');

            $.post('', { action: 'fetch_layouts', phase_id: phaseId }, function(res) {
                $('#layout_results').hide().html(res).fadeIn();
            });
        });
    </script>
</body>
</html>