<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include_once 'connectdb.php';

// Process form submission (Backend Completely Untouched)[cite: 9]
if (isset($_POST['btnsubmit'])) {
   $full_name = $_POST['full_name'];
   $email = $_POST['email'];
   $phone = $_POST['phone'] ?? null;
   $subject = $_POST['subject'] ?? null;
   $message = $_POST['message'];

   $sql = "INSERT INTO contact_form (full_name, email, phone, subject, message) 
           VALUES (:full_name, :email, :phone, :subject, :message)";

   $stmt = $pdo->prepare($sql);
   $stmt->execute([
      ':full_name' => $full_name,
      ':email' => $email,
      ':phone' => $phone,
      ':subject' => $subject,
      ':message' => $message
   ]);

   echo "<script>alert('Your message has been sent successfully!');</script>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="utf-8" />
   <meta http-equiv="X-UA-Compatible" content="IE=edge" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0" />
   <title>Premium Plots & Homes | Amitabh Builders & Developers</title>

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
         --light-bg: #FCFBF7;
      }

      body {
         font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
         background-color: var(--light-bg);
         overflow-x: hidden;
         color: #333;
         font-size: 1.05rem;
      }

      /* 1. PREMIUM HERO SECTION (Fixed Header Overlap) */
      .premium-hero {
         position: relative;
         min-height: 90vh;
         display: flex;
         align-items: center;
         background-color: var(--brand-navy);
         padding-top: 180px;
         /* Safe padding to push content below sticky header */
         padding-bottom: 80px;
      }

      .hero-bg-image {
         position: absolute;
         top: 0;
         left: 0;
         width: 100%;
         height: 100%;
         background-size: cover;
         background-position: center;
         background-image: linear-gradient(rgba(10, 29, 55, 0.6), rgba(0, 0, 0, 0.8));
         z-index: 1;
      }

      .hero-content {
         position: relative;
         z-index: 2;
      }

      .hero-badge {
         background: rgba(255, 102, 0, 0.2);
         color: var(--brand-orange);
         padding: 8px 20px;
         border-radius: 50px;
         font-weight: 700;
         letter-spacing: 2px;
         text-transform: uppercase;
         display: inline-block;
         border: 1px solid rgba(255, 102, 0, 0.5);
         margin-bottom: 20px;
         backdrop-filter: blur(5px);
      }

      .hero-title {
         font-size: 4rem;
         font-weight: 900;
         color: #fff;
         line-height: 1.1;
         margin-bottom: 25px;
         text-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
      }

      .btn-premium {
         background: var(--brand-orange);
         color: #fff;
         padding: 16px 35px;
         border-radius: 50px;
         font-weight: 700;
         font-size: 1.1rem;
         text-transform: uppercase;
         letter-spacing: 1px;
         display: inline-block;
         transition: all 0.3s;
         text-decoration: none;
         border: none;
      }

      .btn-premium:hover {
         background: var(--brand-navy);
         color: #fff;
         transform: translateY(-3px);
         box-shadow: 0 10px 25px rgba(10, 29, 55, 0.4);
      }

      /* 2. ABOUT SECTION */
      .experience-box {
         position: absolute;
         bottom: -20px;
         right: -20px;
         background: #fff;
         padding: 25px 35px;
         border-radius: 16px;
         box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
         border-bottom: 5px solid var(--brand-orange);
         text-align: center;
         z-index: 3;
      }

      .experience-box h2 {
         font-size: 2.5rem;
         color: var(--brand-navy);
      }

      /* 3. AMENITIES SECTION */
      .amenity-card {
         position: relative;
         border-radius: 16px;
         height: 220px;
         overflow: hidden;
         display: flex;
         align-items: flex-end;
         padding: 25px;
         border: none;
         transition: all 0.4s ease;
         background-size: cover;
         background-position: center;
         z-index: 1;
      }

      .amenity-card::before {
         content: '';
         position: absolute;
         top: 0;
         left: 0;
         width: 100%;
         height: 100%;
         background: linear-gradient(to top, rgba(10, 29, 55, 0.95) 0%, rgba(0, 0, 0, 0.2) 60%);
         z-index: 2;
         transition: all 0.4s ease;
      }

      .amenity-card:hover {
         transform: translateY(-8px);
         box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
      }

      .amenity-card:hover::before {
         background: linear-gradient(to top, rgba(255, 102, 0, 0.95) 0%, rgba(0, 0, 0, 0.3) 100%);
      }

      .amenity-title {
         position: relative;
         z-index: 3;
         color: #fff;
         font-weight: 800;
         font-size: 1.15rem;
         margin: 0;
         letter-spacing: 0.5px;
         text-transform: uppercase;
      }

      /* 4. CONTACT SECTION (Modernized) */
      .contact-section-premium {
         background: linear-gradient(135deg, var(--brand-navy) 0%, #030812 100%);
         border-radius: 24px;
         overflow: hidden;
         box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1);
      }

      .modern-input {
         background: rgba(255, 255, 255, 0.05);
         border: 1px solid rgba(255, 255, 255, 0.15);
         color: #fff;
         padding: 16px 20px;
         border-radius: 12px;
         font-size: 1.05rem;
         width: 100%;
         transition: all 0.3s;
      }

      input[type="text"], input[type="email"], input[type="tel"], input[type="number"], input[type="password"], textarea {
    outline: none;
    /* background-color: var(--white-color); */
    height: 60px;
    width: 100%;
    line-height: 65px;
    font-size: 16px;
    color: var(--theme-color);
    padding-left: 21px;
    padding-right: 21px;
    border: 1px solid rgba(182, 182, 182, 0.5);
    margin-bottom: 20px;
      }
      
      .modern-input::placeholder {
         color: rgba(255, 255, 255, 0.6);
      }

      .modern-input:focus {
         background: rgba(255, 255, 255, 0.1);
         border-color: var(--brand-orange);
         color: #fff;
         outline: none;
         box-shadow: 0 0 0 4px rgba(255, 102, 0, 0.15);
      }

      /* RESPONSIVE DESIGN */
      @media (max-width: 991px) {
         .experience-box {
            right: 20px;
            bottom: -15px;
            padding: 15px 25px;
         }

         .experience-box h2 {
            font-size: 2rem;
         }
      }

      @media (max-width: 768px) {
         .premium-hero {
            padding-top: 140px;
            min-height: 70vh;
            text-align: center;
         }

         .hero-title {
            font-size: 2.5rem;
         }

         .amenity-card {
            height: 180px;
            padding: 15px;
         }

         .amenity-title {
            font-size: 1rem;
         }
      }
   </style>
</head>

<body>
   <!-- Header Include -->
   <?php include 'header.php'; ?>

   <main>
      <!-- Premium Hero Section -->
      <section class="premium-hero">
         <!-- Dynamic Cover Image -->
         <div class="hero-bg-image" style="background-image: url('<?= file_exists('image/banner.png') ? 'image/banner.png' : 'https://placehold.co/1920x1080/1a1a1a/ff6600?text=Premium+Estates' ?>');"></div>
         <div class="hero-bg-image"></div> <!-- Gradient Overlay -->

         <div class="container hero-content">
            <div class="row justify-content-center justify-content-lg-start">
               <div class="col-lg-9 col-xl-8">
                  <span class="hero-badge"><i class="bi bi-star-fill me-2"></i> Elite Living Redefined</span>
                  <h1 class="hero-title">Discover Your Future Luxury Residence</h1>
                  <p class="lead text-light mb-5 fs-4" style="opacity: 0.9;">Browse through our curated collection of successfully delivered residential and commercial milestones across Darbhanga.</p>
                  <a href="Phase2map.php" class="btn-premium">Explore Projects <i class="bi bi-arrow-right-circle ms-2"></i></a>
               </div>
            </div>
         </div>
      </section>

      <!-- About Section -->
      <section class="py-5 my-5">
         <div class="container py-4">
            <div class="row align-items-center g-5">
               <div class="col-lg-6 position-relative mb-5 mb-lg-0">
                  <img src="<?= file_exists('image/building pic3.jpg') ? 'image/building pic3.jpg' : 'https://placehold.co/600x700/f0f0f0/ff6600?text=Building' ?>" class="img-fluid rounded-4 shadow-lg w-100" style="height: 550px; object-fit: cover;" alt="Amitabh Builders Building">
                  <div class="experience-box">
                     <h2 class="fw-bold mb-0">Many</h2>
                     <span class="fw-bold text-muted text-uppercase small letter-spacing-1">Years of Trust</span>
                  </div>
               </div>
               <div class="col-lg-6 ps-lg-5">
                  <span class="fw-bold text-uppercase" style="color: var(--brand-orange); letter-spacing: 1px;">About Amitabh Builders</span>
                  <h2 class="display-5 fw-bold mt-2 mb-4" style="color: var(--brand-navy);">The Standard of Excellence in Darbhanga</h2>
                  <p class="text-muted fs-5 mb-4">We transform visions into reality. As a leading developer, we pride ourselves on delivering high-quality, sustainable, and innovative building solutions for modern families.</p>
                  <ul class="list-unstyled mt-4 fs-5 text-dark fw-medium">
                     <li class="mb-3"><i class="bi bi-check-circle-fill me-3 fs-4 align-middle" style="color: var(--brand-orange);"></i> Superior Quality Construction</li>
                     <li class="mb-3"><i class="bi bi-check-circle-fill me-3 fs-4 align-middle" style="color: var(--brand-orange);"></i> Strategic & Prime Locations</li>
                     <li class="mb-3"><i class="bi bi-check-circle-fill me-3 fs-4 align-middle" style="color: var(--brand-orange);"></i> 100% Transparent Dealings</li>
                  </ul>
               </div>
            </div>
         </div>
      </section>

      <!-- Amenities Grid Section -->
      <section class="py-5 bg-white">
         <div class="container py-5">
            <div class="text-center mb-5">
               <span class="fw-bold text-uppercase" style="color: var(--brand-orange); letter-spacing: 1px;">World Class Facilities</span>
               <h2 class="display-5 fw-bold mt-2" style="color: var(--brand-navy);">Crafting Better Communities</h2>
            </div>

            <div class="row g-3 g-md-4">
               <?php
               // Amenities Array[cite: 9]
               $amenities = [
                  ['name' => 'Lush Garden', 'img' => 'images/garden.png'],
                  ['name' => 'Kids Park', 'img' => 'image/park.png'],
                  ['name' => 'Waste Management', 'img' => 'images/waste garbage.png'],
                  ['name' => 'Water Supply', 'img' => 'image/Water Supply.png'],
                  ['name' => 'Branch Banking', 'img' => 'image/bank.png'],
                  ['name' => 'Wide Footpaths', 'img' => 'image/Footpath.png'],
                  ['name' => 'Healthcare Center', 'img' => 'image/Healthcare.png'],
                  ['name' => '24/7 Security', 'img' => 'image/Security.png']
               ];

               foreach ($amenities as $item): ?>
                  <div class="col-6 col-md-4 col-lg-3">
                     <!-- Dynamic Image Fallback[cite: 9] -->
                     <div class="amenity-card shadow-sm" style="background-image: url('<?= file_exists($item['img']) ? $item['img'] : 'https://placehold.co/400x300/1a1a1a/ffffff?text=' . urlencode($item['name']) ?>');">
                        <h5 class="amenity-title"><?= $item['name'] ?></h5>
                     </div>
                  </div>
               <?php endforeach; ?>
            </div>
         </div>
      </section>

      <!-- Contact Section -->
      <section class="py-5 my-5">
         <div class="container">
            <div class="contact-section-premium row g-0">
               <div class="col-lg-5 d-none d-lg-block">
                  <img src="<?= file_exists('images/project-form-1.png') ? 'images/project-form-1.png' : 'https://placehold.co/600x800/1a1a1a/ff6600?text=Contact+Us' ?>" class="w-100 h-100 object-fit-cover" alt="Contact Us">
               </div>
               <div class="col-lg-7 p-4 p-md-5 p-xl-5">
                  <h2 class="display-6 fw-bold text-white mb-2">Let's Discuss Your New Home</h2>
                  <p class="text-white-50 mb-4 fs-5">Fill the details below and our property experts will contact you.</p>

                  <!-- Contact Form (Matches exactly with backend fields)[cite: 9] -->
                  <form method="post" action="">
                     <div class="row g-4">
                        <div class="col-md-6">
                           <input name="full_name" type="text" class="modern-input" placeholder="Full Name*" required />
                        </div>
                        <div class="col-md-6">
                           <input name="email" type="email" class="modern-input" placeholder="Email Address*" required />
                        </div>
                        <div class="col-md-6">
                           <input name="phone" type="text" class="modern-input" placeholder="Phone Number" />
                        </div>
                        <div class="col-md-6">
                           <input name="subject" type="text" class="modern-input" placeholder="Subject" />
                        </div>
                        <div class="col-12">
                           <textarea name="message" rows="4" class="modern-input" placeholder="Your Message*" required></textarea>
                        </div>
                        <div class="col-12 mt-4">
                           <button type="submit" name="btnsubmit" class="btn-premium w-100 border-0">
                              Send Message <i class="bi bi-send ms-2"></i>
                           </button>
                        </div>
                     </div>
                  </form>
               </div>
            </div>
         </div>
      </section>
   </main>

   <!-- Footer Include -->
   <?php include 'footer.php'; ?>

   <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>