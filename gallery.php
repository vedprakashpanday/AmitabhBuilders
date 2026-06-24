<?php
include_once 'connectdb.php';
// Backend query logic
$sql = "SELECT * FROM img_gallery";
$stmt = $pdo->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0" />

  <title>Gallery | Amitabh Builders & Developers</title>
  <link rel="shortcut icon" type="image/x-icon" href="icon/harihomes1-fevicon.png">

  <!-- Added Missing CSS dependencies to fix Menu Spacing -->
  <link rel="stylesheet" href="css/bootstrap.min.css" />
  <link rel="stylesheet" href="css/meanmenu.min.css" />
  <link rel="stylesheet" href="css/animate.css" />
  <link rel="stylesheet" href="css/swiper.min.css" />
  <link rel="stylesheet" href="css/slick.css" />
  <link rel="stylesheet" href="css/fontawesome-pro.css" />
  <link rel="stylesheet" href="css/icomoon.css" />
  <link rel="stylesheet" href="css/spacing.css" />
  <link rel="stylesheet" href="css/main.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

  <!-- Popup CSS -->
  <link rel="stylesheet" href="css/magnific-popup.css">

  <style>
    :root {
      --brand-orange: #ff6600;
      --brand-navy: #0A1D37;
      --cream-bg: #FCFBF7;
    }

    body {
      background-color: var(--cream-bg);
      font-family: 'Segoe UI', sans-serif;
    }

    /* 1. Original Gradient Hero Banner */
    .page-title-section {
      background: linear-gradient(135deg, var(--brand-navy) 0%, var(--brand-orange) 100%);
      padding-top: 140px;
      /* 🔥 Sirf ye line add ki hai header chipakna band karne ke liye 🔥 */
      padding-bottom: 40px;
      text-align: center;
      border-bottom: 4px solid rgba(255, 255, 255, 0.1);
    }

    .page-title-section h1 {
      color: #fff;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 5px;
      margin: 0;
    }

    /* 2. Original Gallery Grid */
    .gallery-wrapper {
      padding: 40px 0;
    }

    .gallery-item {
      background: #fff;
      padding: 6px;
      border-radius: 12px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease;
      margin-bottom: 15px;
      overflow: hidden;
      display: block;
      border: 1px solid #eee;
    }

    .gallery-item img {
      width: 100%;
      height: 250px;
      object-fit: cover;
      border-radius: 8px;
    }

    .gallery-item:hover {
      transform: translateY(-8px);
      border-color: var(--brand-orange);
      box-shadow: 0 10px 30px rgba(255, 102, 0, 0.2);
    }

    /* 3. MOBILE GRID */
    @media (max-width: 576px) {
      .gallery-item img {
        height: 160px;
      }

      .page-title-section h1 {
        font-size: 1.4rem;
      }
    }

    @media (min-width: 1200px) {

      .h1,
      h1 {
        font-size: 4.5rem;
      }
    }

    /* 🔥 Double Cross Issue Fixed (Removed Custom Popup Styling) 🔥 */
    /* Only keeping minor visual improvements for the background */
    .mfp-bg {
      background: rgba(10, 29, 55, 0.95) !important;
    }

    .bar-wrapper-container,
    .bar-1,
    .bar-2,
    .bar-3,
    .bar-4 {
      display: none !important;
    }
  </style>
</head>

<body>

  <?php include 'header.php'; ?>

  <main>
    <!-- Original HTML Structure Retained -->
    <section class="page-title-section">
      <div class="container">
        <h1>Our Gallery</h1>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb justify-content-center mb-0 mt-2">
            <li class="breadcrumb-item"><a href="index.php" class="text-white-50 text-decoration-none small">Home</a></li>
            <li class="breadcrumb-item active text-white small">Gallery</li>
          </ol>
        </nav>
      </div>
    </section>

    <section class="gallery-wrapper">
      <div class="container">
        <div class="row g-3">
          <?php
          while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $img_src = 'img_gallery/' . $row['image'];
            $final_img = (file_exists($img_src) && !empty($row['image'])) ? $img_src : 'https://placehold.co/600x600/f0f0f0/ff6600?text=Site+Image';
          ?>
            <div class="col-6 col-md-4">
              <a href="<?= $final_img ?>" class="gallery-item popup-image shadow-hover">
                <img src="<?= $final_img ?>" alt="Amitabh Builders Project Image">
              </a>
            </div>
          <?php } ?>
        </div>
      </div>
    </section>
  </main>

  <?php include 'footer.php'; ?>

  <!-- Scripts -->
  <script src="js/jquery-3.6.0.min.js"></script>
  <!-- Main JS Restored for Menus -->
  <script src="js/bootstrap.bundle.min.js"></script>
  <script src="js/meanmenu.min.js"></script>
  <script src="js/main.js"></script>

  <!-- Popup Script (Reverted to standard Magnific Popup behavior) -->
  <script src="js/magnific-popup.min.js"></script>
  <script>
    $(document).ready(function() {
      $('.popup-image').magnificPopup({
        type: 'image',
        mainClass: 'mfp-with-zoom mfp-fade',
        removalDelay: 300,
        fixedContentPos: true,
        closeBtnInside: false,
        /* 🔥 Removed custom closeMarkup to fix the double 'X' issue 🔥 */
        gallery: {
          enabled: true,
          tCounter: '<span class="mfp-counter">%curr% of %total%</span>'
        },
        zoom: {
          enabled: true,
          duration: 300,
          easing: 'ease-in-out'
        }
      });
    });
  </script>
</body>

</html>