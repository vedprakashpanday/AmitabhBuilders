<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0" />

  <title>Phase II Layout & Connectivity | Amitabh Builders & Developers</title>

  <meta name="description" content="Explore the detailed architectural layout and connectivity of Janki Villa Phase II. Premium affordable plots near Darbhanga Airport and NH-27.">
  <link rel="shortcut icon" type="image/x-icon" href="icon/harihomes1-fevicon.png" />

  <!-- Dependencies -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
  <link rel="stylesheet" href="css/animate.css" />
  <link rel="stylesheet" href="css/main.css" />

  <style>
    :root {
      --brand-orange: #ff6600;
      --brand-navy: #0A1D37;
      --light-cream: #FCFBF7;
    }

    body {
      background-color: var(--light-cream);
      font-family: 'Segoe UI', sans-serif;
      color: #333;
    }

    /* 1. FIXED HERO BANNER (Overcomes Sticky Header Issue) */
    .phase-hero-banner {
      background: linear-gradient(135deg, var(--brand-navy) 0%, #030812 100%);
      /* Safe padding for sticky header */
      padding-top: 180px;
      padding-bottom: 80px;
      text-align: center;
      border-bottom: 6px solid var(--brand-orange);
      position: relative;
      z-index: 1;
    }

    .custom-page-title {
      color: #ffffff !important;
      font-weight: 900 !important;
      font-size: 3.2rem !important;
      text-transform: uppercase !important;
      letter-spacing: 2px !important;
      margin-bottom: 20px !important;
      line-height: 1.2 !important;
      text-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
    }

    .premium-breadcrumb {
      display: inline-flex;
      flex-wrap: wrap;
      justify-content: center;
      align-items: center;
      background: rgba(255, 255, 255, 0.08);
      padding: 10px 25px;
      border-radius: 50px;
      border: 1px solid rgba(255, 255, 255, 0.15);
      font-size: 1rem;
      font-weight: 600;
      backdrop-filter: blur(8px);
    }

    .premium-breadcrumb a {
      color: var(--brand-orange);
      text-decoration: none;
      transition: color 0.3s;
    }

    .premium-breadcrumb a:hover {
      color: #fff;
    }

    .premium-breadcrumb .divider {
      color: rgba(255, 255, 255, 0.4);
      margin: 0 10px;
    }

    .premium-breadcrumb .current {
      color: #ffffff;
    }

    /* 2. MAP PRESENTATION CARDS */
    .map-presentation-card {
      background: #fff;
      padding: 30px;
      border-radius: 16px;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.08);
      border: 1px solid #eaeaea;
      transition: transform 0.3s ease;
      margin-top: -40px;
      /* Pulls card up to overlap the banner cleanly */
      position: relative;
      z-index: 10;
    }

    .map-title {
      color: var(--brand-navy);
      font-weight: 800;
      font-size: 1.5rem;
      text-transform: uppercase;
      margin-bottom: 25px;
      border-left: 5px solid var(--brand-orange);
      padding-left: 15px;
    }

    .map-presentation-card img {
      width: 100%;
      height: auto;
      border-radius: 10px;
      border: 1px solid #f0f0f0;
    }

    /* 3. LANDMARK GRID */
    .landmark-tile {
      position: relative;
      border-radius: 12px;
      overflow: hidden;
      height: 260px;
      margin-bottom: 15px;
      transition: transform 0.4s ease;
      background: #000;
    }

    .landmark-tile img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: 0.85;
      transition: all 0.5s ease;
    }

    .landmark-overlay-dark {
      position: absolute;
      inset: 0;
      background: linear-gradient(to top, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.1) 80%);
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
      padding: 20px;
      color: #fff;
    }

    .dist-pill {
      background: var(--brand-orange);
      color: #fff;
      padding: 4px 12px;
      border-radius: 50px;
      font-size: 12px;
      font-weight: 700;
      width: fit-content;
      margin-bottom: 8px;
      box-shadow: 0 4px 10px rgba(255, 102, 0, 0.3);
    }

    .landmark-name {
      font-weight: 700;
      font-size: 1.15rem;
      margin: 0;
    }

    .landmark-tile:hover img {
      transform: scale(1.1);
      opacity: 1;
    }

    .landmark-tile:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
    }

    /* MOBILE RESPONSIVE FIXES */
    @media (max-width: 768px) {
      .phase-hero-banner {
        padding-top: 140px;
        padding-bottom: 60px;
      }

      .custom-page-title {
        font-size: 2rem !important;
        margin-bottom: 15px !important;
      }

      .premium-breadcrumb {
        font-size: 0.9rem;
        padding: 8px 20px;
      }

      .map-presentation-card {
        margin-top: -20px;
        padding: 15px;
      }

      .map-title {
        font-size: 1.2rem;
      }

      .landmark-tile {
        height: 180px;
      }

      .landmark-name {
        font-size: 1rem;
      }
    }
  </style>
</head>

<body>

  <!-- Header Include -->
  <?php include 'header.php'; ?>

  <main>
    <!-- Safe & Highly Visible Hero Section -->
    <section class="phase-hero-banner">
      <div class="container">
        <h1 class="custom-page-title">Phase II Project Layout</h1>
        <div class="premium-breadcrumb">
          <a href="index.php">Home</a>
          <span class="divider">/</span>
          <span class="text-white-50">Media</span>
          <span class="divider">/</span>
          <span class="current">Phase II Maps</span>
        </div>
      </div>
    </section>

    <!-- Map Section -->
    <section class="container pb-5">
      <div class="row justify-content-center">
        <div class="col-lg-10">
          <div class="map-presentation-card">
            <h4 class="map-title">Proposed Phase II Extension</h4>
            <!-- Ternary Check Applied[cite: 17] -->
            <img src="<?= file_exists('image/newphase2.jpeg') ? 'image/newphase2.jpeg' : 'https://placehold.co/1000x700/f8f9fa/333?text=Phase+2+Layout+Map' ?>" alt="Phase 2 Map">

            <div class="text-center mt-4">
              <a href="https://www.google.com/maps/dir//Vastu+Vihar+Darbhanga+Phase+01,+Darbhanga,+Chakka,+Bihar+846005/@26.184014,85.842103,13241m/data=!3m1!1e3!4m8!4m7!1m0!1m5!1m1!1s0x39edb0afc33b3337:0x2b0cb7a53703e75b!2m2!1d85.8421029!2d26.1840138?hl=en&entry=ttu"
                target="_blank"
                class="btn btn-primary fw-bold px-4 py-2 shadow-sm rounded-pill"
                style="background-color: var(--brand-navy); border: none;">
                <i class="bi bi-geo-alt-fill text-warning me-2"></i> View Location on Google Maps
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Landmark Grid Section -->
    <section class="py-5 bg-white">
      <div class="container">
        <div class="text-center mb-5">
          <span class="fw-bold text-uppercase small" style="color: var(--brand-orange); letter-spacing: 1px;">Phase II Connectivity</span>
          <h2 class="fw-bold text-dark mt-2 display-6">Strategic Local Infrastructure</h2>
        </div>

        <div class="row g-3">
          <?php
          // Landmarks Data (Updated distances for Phase 2)[cite: 17]
          $hubs = [
            ['name' => 'NH 27 Expressway', 'dist' => '0.2 KM', 'img' => 'image/nh-27.webp'],
            ['name' => 'Darbhanga Airport', 'dist' => '3.0 KM', 'img' => 'image/Dharbhanga Airpoart.png'],
            ['name' => 'Kakarghatti Station', 'dist' => '0.8 KM', 'img' => 'image/Dharbhanga Railway station.png'],
            ['name' => 'Darbhanga Junction', 'dist' => '9.0 KM', 'img' => 'image/darbhanga jn.jpg'],
            ['name' => 'Amas-Darbhanga Expressway', 'dist' => '0.5 KM', 'img' => 'image/Amas-Darbhanga-Expressway.jpg'],
            ['name' => 'Delhi More Bus Stand', 'dist' => '5.0 KM', 'img' => 'image/Dharbhanga Bus Stand.png'],
            ['name' => 'LNMU University', 'dist' => '8.0 KM', 'img' => 'image/LNMU.webp'],
            ['name' => 'Laheriasarai Tower', 'dist' => '11.0 KM', 'img' => 'image/civilcourt.webp'],
            ['name' => 'Darbhanga AIIMS', 'dist' => '9.0 KM', 'img' => 'image/Darbhanga AIIMS.png']
          ];

          foreach ($hubs as $item):
            // Ternary Check for Images[cite: 17]
            $final_hub_img = (file_exists($item['img'])) ? $item['img'] : 'https://placehold.co/600x600/0a1d37/ffffff?text=' . $item['name'];
          ?>
            <!-- 2 columns on mobile, 3 columns on desktop -->
            <div class="col-6 col-md-4">
              <div class="landmark-tile shadow-sm">
                <img src="<?= $final_hub_img ?>" alt="<?= $item['name'] ?>">
                <div class="landmark-overlay-dark">
                  <span class="dist-pill"><?= $item['dist'] ?></span>
                  <h5 class="landmark-name"><?= $item['name'] ?></h5>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- Global Footer Include (WhatsApp handles here) -->
  <?php include 'footer.php'; ?>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>