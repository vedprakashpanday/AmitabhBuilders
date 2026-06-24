<?php
// Ensure this file uses the DB connection.
if (!isset($pdo)) {
   @include_once "connectdb.php";
}

// Fetch available brochures
$brochures = [];
if (isset($pdo)) {
   try {
      $brochure_stmt = $pdo->query("
            SELECT b.id, b.file_path, p.phase_name 
            FROM tbl_brochures b 
            JOIN tbl_phase p ON b.phase_id = p.id 
            ORDER BY p.phase_name ASC
        ");
      $brochures = $brochure_stmt->fetchAll(PDO::FETCH_ASSOC);
   } catch (PDOException $e) {
      // Silently handle error so footer doesn't break
   }
}
?>

<style>
   /* ==========================================
      PREMIUM FOOTER STYLES
      ========================================== */
   .premium-footer {
      background-color: #1A1A1A;
      color: #F3F0E6;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      position: relative;
      overflow: hidden;
   }

   .footer-marquee-bar {
      background: rgba(255, 102, 0, 0.08);
      border-bottom: 1px solid rgba(255, 102, 0, 0.2);
      padding: 12px 0;
   }

   .marquee-text {
      color: #ff6600;
      font-weight: 700;
      font-size: 15px;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      margin: 0;
   }

   .footer-middle {
      padding: 70px 0 50px;
   }

   .footer-widget-title {
      color: #ffffff;
      font-size: 22px;
      font-weight: 700;
      margin-bottom: 25px;
      position: relative;
      padding-bottom: 12px;
      letter-spacing: 0.5px;
   }

   .footer-widget-title::after {
      content: '';
      position: absolute;
      left: 0;
      bottom: 0;
      width: 60px;
      height: 3px;
      background: linear-gradient(90deg, #D4AF37 0%, #ff6600 100%);
      border-radius: 2px;
   }

   .premium-footer ul {
      list-style: none;
      padding: 0;
      margin: 0;
   }

   .premium-footer ul li {
      margin-bottom: 18px;
      font-size: 15px;
      line-height: 1.6;
      display: flex;
      align-items: flex-start;
      gap: 12px;
   }

   .premium-footer a {
      color: #d1d1d1;
      text-decoration: none;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
   }

   .premium-footer a:hover {
      color: #ff6600;
      transform: translateX(5px);
   }

   .footer-icon {
      color: #ff6600;
      font-size: 18px;
      margin-top: 3px;
   }

   .footer-menu-links a i {
      font-size: 14px;
      margin-right: 8px;
      color: #D4AF37;
      transition: all 0.3s ease;
   }

   .footer-menu-links a:hover i {
      color: #ff6600;
   }

   .footer-social-icons {
      display: flex;
      gap: 15px;
      margin-top: 30px;
   }

   .footer-social-icons a {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 42px;
      height: 42px;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      color: #ffffff;
      font-size: 18px;
      transition: all 0.3s ease;
   }

   .footer-social-icons a:hover {
      background: #ff6600;
      border-color: #ff6600;
      color: #ffffff;
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(255, 102, 0, 0.4);
   }

   .footer-bottom {
      background-color: #111111;
      padding: 20px 0;
      text-align: center;
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      font-size: 14px;
      color: #888888;
   }

   .footer-bottom a {
      color: #D4AF37;
      font-weight: 600;
   }

   .footer-bottom a:hover {
      color: #ff6600;
      transform: none;
   }

   @media (max-width: 991px) {
      .footer-middle {
         padding: 50px 0 30px;
      }

      .footer-widget-title {
         font-size: 20px;
      }
   }

   @media (max-width: 767px) {
      .footer-widget-2 {
         margin-top: 30px;
      }

      .footer-widget-title::after {
         width: 40px;
      }
   }
</style>

<!-- ==========================================
     FLOATING BUTTONS & POPUP MENU
     ========================================== -->
<style>
   /* Container to stack buttons nicely */
   .floating-btn-container {
      position: fixed;
      bottom: 30px;
      left: 30px;
      z-index: 1000;
      display: flex;
      flex-direction: column;
      gap: 15px;
   }

   /* Common shape and behavior */
   .float-btn {
      color: #FFF;
      border-radius: 50px;
      text-align: center;
      font-size: 28px;
      width: 60px;
      height: 60px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
      transition: all 0.3s ease-in-out;
      display: flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      border: none;
      outline: none;
      cursor: pointer;
      position: relative;
   }

   /* Brochure Button specific colors */
   .brochure-float {
      background-color: #ff6600;
   }

   .brochure-float:hover {
      background-color: #e65c00;
      color: #FFF;
      transform: scale(1.1) translateY(-5px);
      box-shadow: 0 8px 25px rgba(255, 102, 0, 0.4);
   }

   /* WhatsApp Button specific colors */
   .whatsapp-float {
      background-color: #25d366;
   }

   .whatsapp-float:hover {
      background-color: #128c7e;
      color: #FFF;
      transform: scale(1.1) translateY(-5px);
      box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4);
   }

   /* Animation effect for WhatsApp */
   .whatsapp-float::after {
      content: '';
      position: absolute;
      width: 100%;
      height: 100%;
      border-radius: 50%;
      background-color: #25d366;
      opacity: 0.5;
      z-index: -1;
      animation: pulse-float 2s infinite;
   }

   /* Animation effect for Brochure */
   .brochure-float::after {
      content: '';
      position: absolute;
      width: 100%;
      height: 100%;
      border-radius: 50%;
      background-color: #ff6600;
      opacity: 0.5;
      z-index: -1;
      animation: pulse-float 2.5s infinite;
   }

   @keyframes pulse-float {
      0% {
         transform: scale(1);
         opacity: 0.5;
      }

      100% {
         transform: scale(1.6);
         opacity: 0;
      }
   }

   /* ==========================================
      CUSTOM SIDE POPUP MENU (Dropdown style)
      ========================================== */
   .brochure-popup-menu {
      position: absolute;
      bottom: 75px;
      /* Aligns roughly with the top brochure button */
      left: 75px;
      /* Pops out to the right of the buttons */
      background: #fff;
      width: 260px;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      opacity: 0;
      visibility: hidden;
      transform: translateX(-20px);
      transition: all 0.3s ease;
      overflow: hidden;
   }

   /* When active/show class is added */
   .brochure-popup-menu.show {
      opacity: 1;
      visibility: visible;
      transform: translateX(0);
   }

   .brochure-popup-header {
      background: #242b47;
      color: #fff;
      padding: 12px 16px;
      font-size: 16px;
      font-weight: 600;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 3px solid #ff6600;
   }

   .brochure-popup-header .close-btn {
      cursor: pointer;
      font-size: 20px;
      line-height: 1;
      transition: color 0.2s;
   }

   .brochure-popup-header .close-btn:hover {
      color: #ff6600;
   }

   .brochure-popup-list {
      max-height: 250px;
      overflow-y: auto;
      padding: 10px;
   }

   .brochure-popup-list a {
      display: flex;
      align-items: center;
      padding: 10px 12px;
      color: #333;
      text-decoration: none;
      border-radius: 8px;
      transition: all 0.2s;
      font-weight: 600;
      font-size: 15px;
      margin-bottom: 5px;
      border: 1px solid transparent;
   }

   .brochure-popup-list a:hover {
      background: #fff4ed;
      color: #ff6600;
      border-color: #ff6600;
      transform: translateX(3px);
   }

   .brochure-popup-list a i {
      color: #dc3545;
      /* PDF Red icon */
      font-size: 20px;
      margin-right: 12px;
   }

   /* Mobile Responsiveness */
   @media (max-width: 767px) {
      .floating-btn-container {
         bottom: 20px;
         left: 20px;
      }

      .float-btn {
         width: 50px;
         height: 50px;
         font-size: 24px;
      }

      .brochure-popup-menu {
         bottom: 60px;
         left: 65px;
         width: 240px;
      }
   }
</style>

<!-- Floating Buttons Wrapper -->
<div class="floating-btn-container">

   <!-- The Side Popup Menu (Hidden by default) -->
   <div class="brochure-popup-menu" id="customBrochureMenu">
      <div class="brochure-popup-header">
         <span><i class="bi bi-journal-text me-2"></i> Select Phase</span>
         <i class="bi bi-x close-btn" id="closeBrochureMenu"></i>
      </div>
      <div class="brochure-popup-list">
         <?php if (!empty($brochures)): ?>
            <?php foreach ($brochures as $brochure): ?>
               <a href="UI/admin/<?= htmlspecialchars($brochure['file_path']) ?>" target="_blank">
                  <i class="bi bi-file-earmark-pdf-fill"></i>
                  <?= htmlspecialchars($brochure['phase_name']) ?>
               </a>
            <?php endforeach; ?>
         <?php else: ?>
            <div style="padding: 10px; text-align: center; color: #666; font-size: 14px;">
               No brochures available.
            </div>
         <?php endif; ?>
      </div>
   </div>

   <!-- Brochure Floating Button -->
   <button type="button" class="float-btn brochure-float" id="brochureTriggerBtn" title="Download Our Brochures">
      <i class="bi bi-file-earmark-pdf-fill"></i>
   </button>

   <!-- WhatsApp Floating Button -->
   <a href="https://wa.me/919472467007" class="float-btn whatsapp-float" target="_blank" title="Chat with us on WhatsApp">
      <i class="bi bi-whatsapp"></i>
   </a>
</div>

<!-- Footer Content Area -->
<footer class="premium-footer">
   <!-- Top Marquee Section -->
   <div class="footer-marquee-bar">
      <marquee width="100%" class="marquee-text" scrollamount="5">
         Amitabh Builders and Developers Private Limited
      </marquee>
   </div>

   <div class="container custom-container">
      <div class="footer-middle">
         <div class="row g-4">

            <!-- Widget 1: Connect With Us -->
            <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-12">
               <div class="footer-widget-1 pe-lg-5">
                  <h5 class="footer-widget-title">Connect with Us</h5>
                  <ul class="company-info mt-4">
                     <li>
                        <i class="bi bi-telephone-fill footer-icon"></i>
                        <div>
                           <a href="tel:+919472467007" title="Call Us">9472467007</a>,
                           <a href="#" title="Call Us">9060218 - 222 / 333 / 666</a>
                        </div>
                     </li>
                     <li>
                        <i class="bi bi-envelope-fill footer-icon"></i>
                        <div>
                           <a href="mailto:abdeveloperspl@gmail.com" title="Email Id - Amitabh Builders & Developers">abdeveloperspl@gmail.com</a>
                        </div>
                     </li>
                     <li>
                        <i class="bi bi-geo-alt-fill footer-icon"></i>
                        <div>
                           <span class="text-white fw-bold">Head Office:</span> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga, Bihar, India, 846007
                        </div>
                     </li>
                     <li>
                        <i class="bi bi-pin-map-fill footer-icon"></i>
                        <div>
                           <span class="text-white fw-bold">Branch Office:</span> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)
                        </div>
                     </li>
                  </ul>

                  <div class="footer-social-icons">
                     <a href="https://www.facebook.com/share/17Soc8dWP7/" title="Facebook" target="_blank"><i class="bi bi-facebook"></i></a>
                     <a href="https://www.instagram.com/amitabh_builders?utm_source=qr&igsh=MXIzMnZ4aDVkb213MA==" title="Instagram" target="_blank"><i class="bi bi-instagram"></i></a>
                     <a href="#" title="Twitter" target="_blank"><i class="bi bi-twitter-x"></i></a>
                     <a href="#" title="Youtube" target="_blank"><i class="bi bi-youtube"></i></a>
                  </div>
               </div>
            </div>

            <!-- Widget 2: Quick Links -->
            <div class="col-xxl-3 col-xl-3 col-lg-3 col-md-6">
               <div class="footer-widget-2">
                  <h5 class="footer-widget-title">Quick Links</h5>
                  <ul class="footer-menu-links mt-4">
                     <li><a href="about.php" title="About Us Page"><i class="bi bi-chevron-right"></i> About Us</a></li>
                     <li><a href="running_projects.php" title="Projects"><i class="bi bi-chevron-right"></i> Projects</a></li>
                     <li><a href="gallery.php" title="Gallery"><i class="bi bi-chevron-right"></i> Gallery</a></li>
                     <li><a href="New_Contact.php" title="Contact Us"><i class="bi bi-chevron-right"></i> Contact Us</a></li>
                  </ul>
               </div>
            </div>

            <!-- Widget 3: Important Links -->
            <div class="col-xxl-3 col-xl-3 col-lg-3 col-md-6">
               <div class="footer-widget-2">
                  <h5 class="footer-widget-title">Important Links</h5>
                  <ul class="footer-menu-links mt-4">
                     <li>
                        <a href="termcondition.php" title="Terms & Conditions">
                           <i class="bi bi-file-earmark-text-fill"></i> Terms & Conditions
                        </a>
                     </li>
                     <li>
                        <a href="privacypolicy.php" title="Privacy Policy">
                           <i class="bi bi-shield-lock-fill"></i> Privacy Policy
                        </a>
                     </li>
                     <li>
                        <a href="returnpolicy.php" title="Return Policy">
                           <i class="bi bi-arrow-return-left"></i> Return Policy
                        </a>
                     </li>
                  </ul>
               </div>
            </div>

         </div>
      </div>
   </div>

   <!-- Footer Bottom (Copyright) -->
   <div class="footer-bottom">
      <div class="container">
         <p class="m-0">
            © <?php echo date('Y'); ?> Amitabh Builders & Developers, All Rights Reserved. <br class="d-md-none">
            Designed and developed by
            <a href="https://www.infoerasoftware.com/" title="Developed by Info Era Software Services Pvt. Ltd." target="_blank">Info Era Software Services Pvt. Ltd.</a>
         </p>
      </div>
   </div>
</footer>

<!-- Simple JavaScript to toggle the Side Menu -->
<script>
   document.addEventListener('DOMContentLoaded', function() {
      const triggerBtn = document.getElementById('brochureTriggerBtn');
      const customMenu = document.getElementById('customBrochureMenu');
      const closeMenuBtn = document.getElementById('closeBrochureMenu');

      // Toggle menu when button is clicked
      triggerBtn.addEventListener('click', function(e) {
         e.stopPropagation(); // Prevents document click from immediately closing it
         customMenu.classList.toggle('show');
      });

      // Close menu when X is clicked
      closeMenuBtn.addEventListener('click', function() {
         customMenu.classList.remove('show');
      });

      // Close menu if clicked anywhere outside the menu and button
      document.addEventListener('click', function(e) {
         if (!customMenu.contains(e.target) && e.target !== triggerBtn) {
            customMenu.classList.remove('show');
         }
      });
   });
</script>