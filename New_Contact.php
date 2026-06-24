<?php
include_once 'connectdb.php';

// Process form submission (Backend completely untouched)[cite: 7]
if (isset($_POST['btnsubmit'])) {
   $full_name = $_POST['full_name'];
   $email = $_POST['email'];
   $phone = $_POST['phone'] ?? null;
   $subject = $_POST['subject'] ?? null;
   $message = $_POST['message'];

   // Prepare and execute query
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

   <title>Contact Us | Amitabh Builders & Developers</title>

   <meta name="description" content="Get in touch with Amitabh Builders & Developers. Buy RERA-approved plots near AIIMS, DMCH, Airport, Bus Stand & Railway Station in Darbhanga.">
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
         background-color: var(--light-bg);
         font-family: 'Segoe UI', sans-serif;
         color: #333;
         /* Base font size increased for better overall readability */
         font-size: 1.05rem;
      }

      /* 1. HERO BANNER */
      .contact-hero {
         background: linear-gradient(135deg, var(--brand-navy) 0%, #030812 100%);
         padding: 180px 0 80px 0;
         text-align: center;
         border-bottom: 6px solid var(--brand-orange);
         position: relative;
      }

      .custom-page-title {
         color: #ffffff;
         font-weight: 900;
         font-size: 3.2rem;
         text-transform: uppercase;
         letter-spacing: 2px;
         margin-bottom: 20px;
      }

      .premium-breadcrumb {
         display: inline-flex;
         background: rgba(255, 255, 255, 0.08);
         padding: 12px 30px;
         border-radius: 50px;
         border: 1px solid rgba(255, 255, 255, 0.15);
         font-weight: 600;
         font-size: 1.1rem;
         /* Increased Breadcrumb font */
         backdrop-filter: blur(8px);
      }

      .premium-breadcrumb a {
         color: var(--brand-orange);
         text-decoration: none;
         transition: 0.3s;
      }

      .premium-breadcrumb a:hover {
         color: #fff;
      }

      .premium-breadcrumb .divider {
         color: rgba(255, 255, 255, 0.4);
         margin: 0 10px;
      }

      /* 2. INFO CARDS */
      .info-card-wrapper {
         margin-top: -40px;
         position: relative;
         z-index: 10;
      }

      .contact-info-card {
         background: #fff;
         padding: 35px 20px;
         /* Increased padding */
         border-radius: 16px;
         box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
         height: 100%;
         text-align: center;
         border: 1px solid #eee;
         transition: transform 0.3s ease, box-shadow 0.3s ease;
      }

      .contact-info-card:hover {
         transform: translateY(-8px);
         box-shadow: 0 20px 40px rgba(255, 102, 0, 0.1);
         border-color: var(--brand-orange);
      }

      .info-icon {
         width: 65px;
         /* Slightly larger icon container */
         height: 65px;
         background: rgba(255, 102, 0, 0.1);
         color: var(--brand-orange);
         font-size: 28px;
         /* Increased icon size */
         border-radius: 50%;
         display: inline-flex;
         align-items: center;
         justify-content: center;
         margin-bottom: 20px;
         transition: all 0.3s;
      }

      .contact-info-card:hover .info-icon {
         background: var(--brand-orange);
         color: #fff;
      }

      .info-title {
         font-size: 2rem;
         /* Increased Title Font */
         font-weight: 800;
         color: var(--brand-navy);
         margin-bottom: 12px;
         text-transform: uppercase;
      }

      .info-text {
         color: #555;
         font-size: 1.8rem;
         /* Increased Text Font for Readability */
         line-height: 1.6;
         text-decoration: none;
         display: block;
         font-weight: 500;
      }

      .info-text:hover {
         color: var(--brand-orange);
      }

      /* 3. FORM & MAP SECTION */
      .form-map-container {
         background: #fff;
         border-radius: 20px;
         box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
         overflow: hidden;
         border: 1px solid #f0f0f0;
      }

      .map-box iframe {
         width: 100%;
         height: 100%;
         min-height: 500px;
         /* Slightly taller map */
         border: 0;
         display: block;
      }

      .form-box {
         padding: 50px 45px;
      }

      .form-heading {
         font-size: 2rem;
         font-weight: 800;
         color: var(--brand-navy);
      }

      .form-subtitle {
         font-size: 1.15rem;
         /* Increased Subtitle Font */
         color: #666;
         line-height: 1.6;
         margin-bottom: 30px;
      }

      .modern-input {
         background: var(--light-bg);
         border: 1px solid #eee;
         border-radius: 10px;
         padding: 16px 20px;
         font-size: 1.1rem;
         /* Increased Input Font */
         width: 100%;
         transition: all 0.3s;
         color: #333;
      }

      .modern-input::placeholder {
         color: #999;
      }

      .modern-input:focus {
         outline: none;
         border-color: var(--brand-orange);
         background: #fff;
         box-shadow: 0 0 0 4px rgba(255, 102, 0, 0.1);
      }

      .btn-submit-premium {
         background: var(--brand-navy);
         color: #fff;
         border: none;
         padding: 16px 30px;
         border-radius: 10px;
         font-weight: 700;
         font-size: 1.15rem;
         /* Increased Button Font */
         text-transform: uppercase;
         letter-spacing: 1px;
         width: 100%;
         transition: all 0.3s ease;
      }

      .btn-submit-premium:hover {
         background: var(--brand-orange);
         transform: translateY(-2px);
         box-shadow: 0 10px 20px rgba(255, 102, 0, 0.2);
      }

      /* MOBILE RESPONSIVE ADJUSTMENTS */
      @media (max-width: 768px) {
         .contact-hero {
            padding: 140px 15px 60px;
         }

         .custom-page-title {
            font-size: 2.2rem;
         }

         .premium-breadcrumb {
            font-size: 1rem;
         }

         .info-card-wrapper {
            margin-top: 20px;
         }

         .form-box {
            padding: 40px 25px;
         }

         .map-box iframe {
            min-height: 350px;
         }
      }
   </style>
</head>

<body>

   <!-- Global Header Include -->
   <?php include 'header.php'; ?>

   <main>
      <!-- Hero Section -->
      <section class="contact-hero">
         <div class="container">
            <h1 class="custom-page-title">Get in Touch</h1>
            <div class="premium-breadcrumb">
               <a href="index.php">Home</a>
               <span class="divider">/</span>
               <span class="text-white">Contact Us</span>
            </div>
         </div>
      </section>

      <!-- Quick Info Cards -->
      <section class="container info-card-wrapper mb-5">
         <div class="row g-4">
            <div class="col-xl-3 col-md-6">
               <div class="contact-info-card">
                  <div class="info-icon"><i class="bi bi-geo-alt-fill"></i></div>
                  <h4 class="info-title">Head Office</h4>
                  <span class="info-text">1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</span>
               </div>
            </div>
            <div class="col-xl-3 col-md-6">
               <div class="contact-info-card">
                  <div class="info-icon"><i class="bi bi-pin-map-fill"></i></div>
                  <h4 class="info-title">Branch Office</h4>
                  <span class="info-text">Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</span>
               </div>
            </div>
            <div class="col-xl-3 col-md-6">
               <div class="contact-info-card">
                  <div class="info-icon"><i class="bi bi-envelope-paper-fill"></i></div>
                  <h4 class="info-title">Email Us</h4>
                  <a href="mailto:abdeveloperspl@gmail.com" class="info-text">abdeveloperspl@gmail.com</a>
               </div>
            </div>
            <div class="col-xl-3 col-md-6">
               <div class="contact-info-card">
                  <div class="info-icon"><i class="bi bi-telephone-fill"></i></div>
                  <h4 class="info-title">Call Us</h4>
                  <a href="tel:+919472467007" class="info-text fw-bold text-dark">+91 9472467007</a>
                  <span class="info-text">9060218 - 222 / 333 / 666</span>
               </div>
            </div>
         </div>
      </section>

      <!-- Form & Map Section -->
      <section class="container py-5 mb-5">
         <div class="form-map-container">
            <div class="row g-0">
               <!-- Left: Google Map (Exact Link Kept Intact)[cite: 7] -->
               <div class="col-lg-6">
                  <div class="map-box h-100">
                     <iframe
                        src="https://www.google.com/maps?q=26.1886487,85.9534917&hl=en&z=17&output=embed"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                     </iframe>
                  </div>
               </div>

               <!-- Right: Contact Form -->
               <div class="col-lg-6">
                  <div class="form-box">
                     <h3 class="form-heading mb-2">Send a Message</h3>
                     <p class="form-subtitle">Fill out the form below and our real estate experts will get back to you shortly.</p>

                     <form method="post">
                        <div class="row g-4">
                           <div class="col-md-6">
                              <input type="text" name="full_name" class="modern-input" placeholder="Full Name*" required>
                           </div>
                           <div class="col-md-6">
                              <input type="email" name="email" class="modern-input" placeholder="Email Address*" required>
                           </div>
                           <div class="col-md-6">
                              <input type="text" name="phone" class="modern-input" placeholder="Phone Number">
                           </div>
                           <div class="col-md-6">
                              <input type="text" name="subject" class="modern-input" placeholder="Subject">
                           </div>
                           <div class="col-12">
                              <textarea name="message" rows="5" class="modern-input" placeholder="Your Message*" required></textarea>
                           </div>
                           <div class="col-12 mt-3">
                              <button type="submit" name="btnsubmit" class="btn-submit-premium">
                                 Send Message <i class="bi bi-send ms-2"></i>
                              </button>
                           </div>
                        </div>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      </section>
   </main>

   <!-- Global Footer -->
   <?php include 'footer.php'; ?>

   <!-- Scripts -->
   <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>