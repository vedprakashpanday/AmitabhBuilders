<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0" />

    <title>Terms & Conditions | Amitabh Builders & Developers</title>

    <meta name="description" content="Terms and Conditions of Amitabh Builders & Developers Pvt. Ltd. Read our policies regarding property booking, portals, and company rules.">
    <link rel="shortcut icon" type="image/x-icon" href="icon/harihomes1-fevicon.png">

    <!-- Dependencies -->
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

    <style>
        :root {
            --brand-orange: #ff6600;
            --brand-navy: #0A1D37;
            --light-bg: #FCFBF7;
            --text-dark: #222222; /* High contrast text for older readers */
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
        }

        /* 1. FIXED HERO BANNER */
        .page-hero-banner {
            background: linear-gradient(135deg, var(--brand-navy) 0%, #030812 100%);
            padding-top: 180px; /* Safe padding for header */
            padding-bottom: 100px;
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
            text-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }

        .premium-breadcrumb {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            background: rgba(255, 255, 255, 0.08);
            padding: 12px 30px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            font-size: 1.1rem;
            font-weight: 600;
            backdrop-filter: blur(8px);
        }

        .premium-breadcrumb a { color: var(--brand-orange); text-decoration: none; transition: color 0.3s; }
        .premium-breadcrumb a:hover { color: #fff; }
        .premium-breadcrumb .divider { color: rgba(255, 255, 255, 0.4); margin: 0 12px; }
        .premium-breadcrumb .current { color: #ffffff; }

        /* 2. FLOATING CONTENT CARD */
        .main-content-card {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            padding: 60px 80px;
            margin-top: -60px; /* Overlaps banner smoothly */
            position: relative;
            z-index: 10;
            border: 1px solid #f0f0f0;
        }

        /* 🔥 MASSIVE READABILITY SETTINGS 🔥 */
        .policy-content h2 {
            font-size: 2.8rem;
            color: var(--brand-navy);
            margin-bottom: 25px;
        }

        .policy-intro {
            font-size: 1.35rem; /* Large intro text */
            color: var(--text-dark);
            line-height: 1.8;
            font-weight: 500;
        }

        .policy-content h4 {
            color: var(--brand-navy);
            font-weight: 800;
            margin-top: 50px;
            margin-bottom: 20px;
            font-size: 1.7rem; /* Large Headings */
            border-left: 6px solid var(--brand-orange);
            padding-left: 18px;
        }

        .policy-content p {
            color: var(--text-dark); /* High Contrast */
            line-height: 1.9;
            margin-bottom: 25px;
            font-size: 1.25rem; /* BIG Font Size (~20px) for easy reading */
        }

        .policy-content ul {
            color: var(--text-dark);
            line-height: 1.9;
            margin-bottom: 35px;
            padding-left: 30px;
        }

        .policy-content li {
            margin-bottom: 15px;
            font-size: 1.25rem; /* BIG Font Size for list items */
        }

        .last-updated {
            display: inline-block;
            background: rgba(255, 102, 0, 0.1);
            color: var(--brand-orange);
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1.1rem;
            margin-bottom: 35px;
        }

        .contact-box {
            background: rgba(10, 29, 55, 0.04);
            border-radius: 16px;
            border-left: 6px solid var(--brand-navy);
            padding: 30px;
            margin-top: 30px;
        }

        .contact-box li {
            font-size: 1.2rem;
            color: var(--text-dark);
            margin-bottom: 15px;
        }

        /* MOBILE RESPONSIVE FIXES */
        @media (max-width: 991px) {
            .main-content-card { padding: 40px 30px; }
        }

        @media (max-width: 768px) {
            .page-hero-banner { padding-top: 140px; padding-bottom: 80px; }
            .custom-page-title { font-size: 2.2rem !important; margin-bottom: 15px !important; }
            .premium-breadcrumb { font-size: 1rem; padding: 10px 20px; }
            .main-content-card { padding: 30px 20px; margin-top: -30px; border-radius: 16px; }
            .policy-content h2 { font-size: 2rem; }
            .policy-content h4 { font-size: 1.4rem; margin-top: 35px; }
            .policy-content p, .policy-content li, .policy-intro { font-size: 1.15rem; line-height: 1.7; }
        }
    </style>
</head>

<body>

    <!-- Global Header -->
    <?php include 'header.php'; ?>

    <main>
        <!-- Hero Section -->
        <section class="page-hero-banner">
            <div class="container">
                <h1 class="custom-page-title">Terms & Conditions</h1>
                <div class="premium-breadcrumb">
                    <a href="index.php">Home</a>
                    <span class="divider">/</span>
                    <span class="text-white-50">Legal</span>
                    <span class="divider">/</span>
                    <span class="current">Terms of Service</span>
                </div>
            </div>
        </section>

        <!-- Main Content Area -->
        <section class="pb-5 mb-5 container">
            <div class="main-content-card">
                <div class="row justify-content-center">
                    <div class="col-lg-11 policy-content">
                        
                        <div class="text-center">
                            <span class="last-updated"><i class="bi bi-file-earmark-text me-2"></i> Effective Date: May 2026</span>
                            <h2 class="fw-bold text-dark">Agreement & Company Policies</h2>
                            <p class="policy-intro text-start text-md-center mt-4">
                                Welcome to <strong>Amitabh Builders & Developers Pvt. Ltd.</strong> By accessing our website, booking a property, or registering as an associate/employee, you agree to be bound by the following terms and conditions.
                            </p>
                            <hr class="my-5" style="opacity: 0.15; border-top: 2px solid #000;">
                        </div>

                        <h4>1. Property Booking & Allotment</h4>
                        <p>All property bookings made through Amitabh Builders & Developers (including projects like Janki Villa) are subject to availability and final confirmation by the management.</p>
                        <ul>
                            <li>Booking amounts are non-transferable unless explicitly approved by the management in writing.</li>
                            <li>Final allotment of plots or homes is subject to the clearance of all dues as per the agreed payment schedule.</li>
                            <li>The company reserves the right to cancel a booking if the buyer fails to adhere to the payment timelines, subject to cancellation charges.</li>
                        </ul>

                        <h4>2. Portal Usage & KYC Guidelines</h4>
                        <p>We provide secure online portals for our Customers, Associates, and Employees. To maintain the integrity of our systems, the following rules apply:</p>
                        <ul>
                            <li><strong>Mandatory KYC:</strong> As per real estate and government regulations, providing valid Aadhaar and PAN details is mandatory for all portal registrations.</li>
                            <li>Account credentials (User ID and Password) must be kept strictly confidential. The company is not liable for any loss arising from the unauthorized use of your account.</li>
                            <li>Any associate found misrepresenting the company, making false promises to clients, or engaging in fraudulent activities will face immediate termination and legal action.</li>
                        </ul>

                        <h4>3. Cancellation & Refund Policy</h4>
                        <p>We believe in transparent dealings. In the event of a cancellation requested by the customer, the following conditions will apply:</p>
                        <ul>
                            <li>A formal written request must be submitted to the head office or via our official email.</li>
                            <li>Refunds (if applicable) will be processed after deducting administrative, legal, and cancellation charges as mentioned in your original booking agreement.</li>
                            <li>The processing time for approved refunds may take between 30 to 45 working days.</li>
                        </ul>

                        <h4>4. Intellectual Property Rights</h4>
                        <p>All content present on this website—including but not limited to company logos, property maps (Phase 1, Phase 2), site images, text, and graphics—is the exclusive property of Amitabh Builders & Developers Pvt. Ltd. Unauthorized copying, reproduction, or commercial use of these materials is strictly prohibited and punishable by law.</p>

                        <h4>5. Modifications to Terms</h4>
                        <p>The company reserves the right to update, modify, or replace these Terms and Conditions at any time without prior individual notice. Changes will be effective immediately upon posting on this website. Users are advised to review this page periodically.</p>

                        <h4>6. Governing Law & Jurisdiction</h4>
                        <p>These terms and conditions are governed by and construed in accordance with the laws of India. Any disputes arising out of property bookings, associate agreements, or website usage shall be subject to the exclusive jurisdiction of the courts located in <strong>Darbhanga, Bihar</strong>.</p>

                        <h4>7. Contact Information</h4>
                        <p>If you have any questions or require clarifications regarding these terms, please contact our legal or support team at:</p>
                        
                        <div class="contact-box">
                            <ul class="list-unstyled mb-0 fw-medium">
                                <li><i class="bi bi-building me-3 text-orange fs-4 align-middle"></i> <strong>Company:</strong> Amitabh Builders & Developers Pvt. Ltd.</li>
                                <li><i class="bi bi-geo-alt-fill me-3 text-orange fs-4 align-middle"></i> <strong>Head Office:</strong> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga, Bihar 846007</li>
                                <li><i class="bi bi-envelope-fill me-3 text-orange fs-4 align-middle"></i> <strong>Email:</strong> abdeveloperspl@gmail.com</li>
                                <li class="mb-0"><i class="bi bi-telephone-fill me-3 text-orange fs-4 align-middle"></i> <strong>Support:</strong> +91 90310 79721 / 9472467007</li>
                            </ul>
                        </div>

                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Global Footer -->
    <?php include 'footer.php'; ?>

    <!-- JS Scripts -->
    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/meanmenu.min.js"></script>
    <script src="js/main.js"></script>
</body>

</html>