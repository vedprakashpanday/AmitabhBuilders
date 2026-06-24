<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amitabh Builders & Developers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* ==========================================
           PREMIUM THEME VARIABLES
           ========================================== */
        :root {
            --color-white: #ffffff;
            --color-cream: #FCFBF7;
            --color-cream-dark: #F3F0E6;
            --color-gold: #D4AF37;
            --color-orange: #ff6600;
            --color-orange-light: #fff0e6;
            --color-dark: #1A1A1A;
            --color-text: #4A4A4A;
            --color-gray-light: #f0f0f0;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 10px 30px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: var(--color-cream);
            line-height: 1.6;
            color: var(--color-text);
        }

        a {
            text-decoration: none !important;
            color: inherit;
            transition: var(--transition);
        }

        /* ==========================================
           TOP HEADER INFO BAR
           ========================================== */
        .header-top {
            background-color: var(--color-dark);
            color: var(--color-white);
            padding: 8px 0;
            font-size: 13px;
            letter-spacing: 0.5px;
        }

        .header-top .container-fluid {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5%;
        }

        .header-top-contact-info {
            display: flex;
            gap: 20px;
        }

        .header-top a {
            color: var(--color-white);
        }

        .header-top a:hover {
            color: var(--color-orange);
        }

        .text-orange {
            color: var(--color-orange) !important;
        }

        /* ==========================================
           MAIN HEADER (STICKY)
           ========================================== */
        .header-area {
            background-color: var(--color-white);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .header-main {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5%;
            height: 80px;
        }

        .header-logo img {
            max-height: 60px;
            width: auto;
            object-fit: contain;
        }

        /* ==========================================
           DESKTOP NAVIGATION MENU
           ========================================== */
        .main-menu nav>ul {
            display: flex;
            list-style: none;
            gap: 25px;
            margin: 0;
            padding: 0;
            align-items: center;
        }

        .main-menu nav>ul>li {
            position: relative;
            height: 80px;
            display: flex;
            align-items: center;
        }

        .main-menu nav>ul>li>a {
            font-weight: 600;
            color: var(--color-dark);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            padding: 5px 0;
            display: flex;
            align-items: center;
        }

        /* 🔥 FIX: Forcefully Remove Old Theme's Broken FontAwesome Icons 🔥 */
        .main-menu nav>ul>li>a::before,
        .main-menu nav>ul>li.has-dropdown>a::before {
            display: none !important;
            content: none !important;
        }

        /* Custom Gold Underline - Overrides broken ::after icons from main.css */
        .main-menu nav>ul>li>a::after,
        .main-menu nav>ul>li.has-dropdown>a::after {
            content: '' !important;
            font-family: inherit !important;
            position: absolute !important;
            bottom: -5px !important;
            left: 0 !important;
            width: 0 !important;
            height: 2px !important;
            background-color: var(--color-orange) !important;
            transition: var(--transition) !important;
            border: none !important;
            transform: none !important;
            margin: 0 !important;
        }

        .main-menu nav>ul>li:hover>a::after,
        .main-menu nav>ul>li.active>a::after {
            width: 100% !important;
        }

        .main-menu nav>ul>li:hover>a {
            color: var(--color-orange);
        }

        /* Submenu Styling */
        .main-menu nav ul .submenu {
            display: flex;
            flex-direction: column;
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--color-white);
            min-width: 220px;
            box-shadow: var(--shadow-lg);
            border-top: 3px solid var(--color-orange);
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s ease;
            border-radius: 0 0 6px 6px;
            padding: 8px 0;
            z-index: 1000;
            list-style: none;
            margin: 0;
        }

        .main-menu nav ul li.has-dropdown:hover .submenu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .submenu li {
            width: 100%;
            display: block;
        }

        .submenu li a {
            display: block;
            padding: 10px 20px !important;
            font-size: 14px !important;
            color: var(--color-text) !important;
            text-transform: capitalize !important;
            border-bottom: 1px solid var(--color-gray-light);
            font-weight: 500;
            transition: all 0.2s ease-in-out;
        }

        .submenu li:last-child a {
            border-bottom: none;
        }

        .submenu li a:hover {
            background-color: var(--color-orange) !important;
            color: var(--color-white) !important;
            padding-left: 26px !important;
        }

        /* ==========================================
           ACTION BUTTONS (Book Now)
           ========================================== */
        .header-action {
            display: flex;
            align-items: center;
        }

        .booking-btn {
            display: inline-block;
            padding: 10px 25px;
            background: var(--color-orange);
            color: var(--color-white);
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 30px;
            box-shadow: 0 4px 15px rgba(255, 102, 0, 0.3);
            transition: var(--transition);
            border: none;
            cursor: pointer;
            text-align: center;
        }

        .booking-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 102, 0, 0.5);
            color: var(--color-white);
        }

        .mobile-menu-toggle {
            display: none;
            background-color: var(--color-cream-dark);
            padding: 8px;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            outline: none;
        }

        .mobile-menu-toggle:hover {
            background-color: var(--color-orange);
        }

        .mobile-menu-toggle:hover svg path {
            stroke: var(--color-white);
        }

        /* ==========================================
           CUSTOM PREMIUM MOBILE SIDEBAR
           ========================================== */
        .mobile-sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(3px);
            z-index: 1040;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease-in-out;
        }

        .mobile-sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .premium-mobile-sidebar {
            position: fixed;
            top: 0;
            right: -320px;
            width: 320px;
            max-width: 100%;
            height: 100vh;
            background-color: var(--color-white);
            z-index: 1050;
            transition: all 0.4s cubic-bezier(0.77, 0.2, 0.05, 1.0);
            box-shadow: -5px 0 25px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .premium-mobile-sidebar.active {
            right: 0;
        }

        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--color-gray-light);
            background-color: var(--color-cream);
        }

        .sidebar-header img {
            max-height: 45px;
        }

        .sidebar-close-btn {
            background: var(--color-white);
            border: 1px solid var(--color-gray-light);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            color: var(--color-dark);
            transition: var(--transition);
        }

        .sidebar-close-btn:hover {
            background-color: #ff4d4d;
            color: var(--color-white);
            border-color: #ff4d4d;
            transform: rotate(90deg);
        }

        .sidebar-about-text {
            padding: 20px;
            font-size: 13px;
            color: var(--color-text);
            border-bottom: 1px solid var(--color-gray-light);
            line-height: 1.6;
        }

        .mobile-nav-menu {
            padding: 10px 0;
            list-style: none;
            flex-grow: 1;
        }

        .mobile-nav-menu li {
            border-bottom: 1px solid var(--color-gray-light);
        }

        .mobile-nav-menu li a {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            font-size: 15px;
            font-weight: 600;
            color: var(--color-dark);
            text-transform: uppercase;
        }

        .mobile-nav-menu li a:hover,
        .mobile-nav-menu li.active>a {
            color: var(--color-orange);
            background-color: var(--color-cream);
        }

        .mobile-nav-menu .bi-plus,
        .mobile-nav-menu .bi-dash {
            font-size: 20px;
            transition: var(--transition);
        }

        .mobile-submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            background-color: var(--color-cream-dark);
            list-style: none;
        }

        .mobile-submenu li {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .mobile-submenu li a {
            padding: 12px 20px 12px 40px;
            font-size: 14px;
            font-weight: 500;
            text-transform: capitalize;
            color: var(--color-text);
        }

        .mobile-submenu li a:hover {
            color: var(--color-orange);
            background-color: var(--color-orange-light);
            padding-left: 45px;
        }

        .sidebar-footer {
            padding: 20px;
            background-color: var(--color-cream);
            border-top: 1px solid var(--color-gray-light);
        }

        .sidebar-footer .booking-btn {
            width: 100%;
            margin-top: 15px;
        }

        /* ==========================================
           PREMIUM BOOKING MODAL
           ========================================== */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(26, 26, 26, 0.7);
            backdrop-filter: blur(5px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1060;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            padding: 20px;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .booking-modal {
            background: var(--color-white);
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
            transform: scale(0.95) translateY(-20px);
            transition: var(--transition);
            position: relative;
            border-top: 5px solid var(--color-orange);
        }

        .modal-overlay.active .booking-modal {
            transform: scale(1) translateY(0);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px 10px;
            position: sticky;
            top: 0;
            background: var(--color-white);
            z-index: 10;
        }

        .modal-title {
            font-size: 22px;
            font-weight: 800;
            color: var(--color-dark);
            margin: 0;
        }

        .close-modal {
            background: var(--color-cream-dark);
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: var(--color-text);
            transition: var(--transition);
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close-modal:hover {
            background-color: #ff4d4d;
            color: var(--color-white);
        }

        .modal-body {
            padding: 10px 30px 30px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: var(--color-dark);
            font-size: 13px;
            text-transform: uppercase;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--color-gray-light);
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
            background-color: var(--color-cream);
        }

        .form-control:focus {
            border-color: var(--color-orange);
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 102, 0, 0.15);
            background-color: var(--color-white);
        }

        textarea.form-control {
            min-height: 90px;
            resize: vertical;
        }

        .submit-btn {
            display: block;
            width: 100%;
            padding: 12px;
            background: var(--color-orange);
            color: var(--color-white);
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 10px;
        }

        .submit-btn:hover {
            box-shadow: 0 6px 15px rgba(255, 102, 0, 0.4);
            transform: translateY(-2px);
        }

        .success-message,
        .error-message {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            margin-top: 10px;
        }

        .success-message {
            background: #f0fff4;
            border: 1px solid #c6f6d5;
        }

        .success-icon {
            font-size: 40px;
            color: #38a169;
            margin-bottom: 5px;
        }

        .success-message h3 {
            color: #276749;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .success-message p {
            color: #2f855a;
            font-size: 14px;
        }

        .error-message {
            background: #fff5f5;
            border: 1px solid #fed7d7;
        }

        .error-icon {
            font-size: 40px;
            color: #e53e3e;
            margin-bottom: 5px;
        }

        .error-message h3 {
            color: #9b2c2c;
            font-size: 18px;
        }

        .error-message ul {
            text-align: left;
            margin-top: 10px;
            padding-left: 20px;
            color: #c53030;
            font-size: 14px;
        }

        /* ==========================================
           RESPONSIVE DESIGN
           ========================================== */
        @media (max-width: 1024px) {
            .main-menu nav>ul {
                gap: 15px;
            }

            .header-main {
                padding: 0 2%;
            }
        }

        @media (max-width: 991px) {
            .menu-with-search-wrapper {
                display: none;
            }

            .mobile-menu-toggle {
                display: block;
            }

            .header-action {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .header-top .container-fluid {
                flex-direction: column;
                gap: 5px;
            }

            .header-top-contact-info {
                justify-content: center;
                flex-wrap: wrap;
                gap: 15px;
            }

            .header-logo img {
                max-height: 45px;
            }

            .header-main {
                height: 70px;
            }
        }

        @media (max-width: 576px) {
            .modal-overlay {
                padding: 10px;
            }

            .modal-header {
                padding: 15px 20px 10px;
            }

            .modal-body {
                padding: 10px 20px 20px;
            }

            .premium-mobile-sidebar {
                width: 280px;
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="header-top">
            <div class="container-fluid">
                <div class="header-top-welcome-text">
                    <span class="welcome fw-bold">Welcome to Amitabh Builders & Developers</span>
                </div>
                <div class="header-top-contact-info">
                    <span class="mail"><i class="bi bi-envelope-fill text-orange me-1"></i> <a href="mailto:abdeveloperspl@gmail.com">abdeveloperspl@gmail.com</a></span>
                    <span class="phone"><i class="bi bi-telephone-fill text-orange me-1"></i> <a href="tel:+919031079721">+91 90310 79721</a></span>
                </div>
            </div>
        </div>

        <div id="header-sticky" class="header-area">
            <div class="container-fluid p-0">
                <div class="header-main">
                    <div class="header-logo">
                        <a href="index.php" title="Home Page">
                            <img src="image/harihomes1-logo.png" alt="Amitabh Builders & Developers Logo">
                        </a>
                    </div>

                    <div class="menu-with-search-wrapper">
                        <div class="main-menu d-none d-lg-block">
                            <nav id="mobile-menu">
                                <ul>
                                    <li class="active"><a href="index.php">Home</a></li>
                                    <li class="has-dropdown">
                                        <a href="#">About</a>
                                        <ul class="submenu">
                                            <li><a href="about.php">About Company</a></li>
                                            <li><a href="about_director.php">About Director</a></li>
                                        </ul>
                                    </li>
                                    <li class="has-dropdown">
                                        <a href="#">Media</a>
                                        <ul class="submenu">
                                            <li><a href="gallery.php">Gallery</a></li>
                                        </ul>
                                    </li>
                                    <li class="has-dropdown">
                                        <a href="#">Map</a>
                                        <ul class="submenu">
                                            <li><a href="2D.php">Phase 1</a></li>
                                            <li><a href="Phase2map.php">Phase 2</a></li>
                                        </ul>
                                    </li>
                                    <li><a href="New_Contact.php">Contact</a></li>
                                    <li class="has-dropdown">
                                        <a href="#">Login</a>
                                        <ul class="submenu">
                                            <li><a href="login.php">Associate</a></li>
                                            <li><a href="employee.php">Employee</a></li>
                                            <li><a href="Customer_Login.php">Customer</a></li>
                                        </ul>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>

                    <div class="header-right d-flex align-items-center">
                        <div class="header-action">
                            <button class="booking-btn" id="openBookingModal">Book Now</button>
                        </div>

                        <!-- Hamburger Button -->
                        <button class="mobile-menu-toggle ms-3" id="openMobileSidebarBtn">
                            <svg width="24" height="24" viewBox="0 0 30 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M3.3125 4.59375C4.1927 4.59375 4.90625 3.8802 4.90625 3C4.90625 2.1198 4.1927 1.40625 3.3125 1.40625C2.4323 1.40625 1.71875 2.1198 1.71875 3C1.71875 3.8802 2.4323 4.59375 3.3125 4.59375Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M15 4.59375C15.8802 4.59375 16.5938 3.8802 16.5938 3C16.5938 2.1198 15.8802 1.40625 15 1.40625C14.1198 1.40625 13.4062 2.1198 13.4062 3C13.4062 3.8802 14.1198 4.59375 15 4.59375Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M26.6875 4.59375C27.5677 4.59375 28.2812 3.8802 28.2812 3C28.2812 2.1198 27.5677 1.40625 26.6875 1.40625C25.8073 1.40625 25.0938 2.1198 25.0938 3C25.0938 3.8802 25.8073 4.59375 26.6875 4.59375Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M3.3125 13.7812C4.1927 13.7812 4.90625 13.0677 4.90625 12.1875C4.90625 11.3073 4.1927 10.5938 3.3125 10.5938C2.4323 10.5938 1.71875 11.3073 1.71875 12.1875C1.71875 13.0677 2.4323 13.7812 3.3125 13.7812Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M15 13.7812C15.8802 13.7812 16.5938 13.0677 16.5938 12.1875C16.5938 11.3073 15.8802 10.5938 15 10.5938C14.1198 10.5938 13.4062 11.3073 13.4062 12.1875C13.4062 13.0677 14.1198 13.7812 15 13.7812Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M26.6875 13.7812C27.5677 13.7812 28.2812 13.0677 28.2812 12.1875C28.2812 11.3073 27.5677 10.5938 26.6875 10.5938C25.8073 10.5938 25.0938 11.3073 25.0938 12.1875C25.0938 13.0677 25.8073 13.7812 26.6875 13.7812Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M3.3125 22.9688C4.1927 22.9688 4.90625 22.2552 4.90625 21.375C4.90625 20.4948 4.1927 19.7812 3.3125 19.7812C2.4323 19.7812 1.71875 20.4948 1.71875 21.375C1.71875 22.2552 2.4323 22.9688 3.3125 22.9688Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M15 22.9688C15.8802 22.9688 16.5938 22.2552 16.5938 21.375C16.5938 20.4948 15.8802 19.7812 15 19.7812C14.1198 19.7812 13.4062 20.4948 13.4062 21.375C13.4062 22.2552 14.1198 22.9688 15 22.9688Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M26.6875 22.9688C27.5677 22.9688 28.2812 22.2552 28.2812 21.375C28.2812 20.4948 27.5677 19.7812 26.6875 19.7812C25.8073 19.7812 25.0938 20.4948 25.0938 21.375C25.0938 22.2552 25.8073 22.9688 26.6875 22.9688Z" stroke="#1A1A1A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Custom Premium Mobile Sidebar -->
    <div class="mobile-sidebar-overlay" id="mobileOverlay"></div>
    <div class="premium-mobile-sidebar" id="mobileSidebar">
        <div class="sidebar-header">
            <img src="image/harihomes1-logo.png" alt="Logo">
            <button class="sidebar-close-btn" id="closeMobileSidebarBtn"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="sidebar-about-text">
            Amitabh Builders & Developers is very humbly endeavoring to generate the sense of belonging and responsibility to propagate and deliver only good in the best possible manner.
        </div>

        <ul class="mobile-nav-menu">
            <li><a href="index.php">Home</a></li>
            <li class="mobile-has-dropdown">
                <a href="#">About <i class="bi bi-plus"></i></a>
                <ul class="mobile-submenu">
                    <li><a href="about.php">About Company</a></li>
                    <li><a href="about_director.php">About Director</a></li>
                </ul>
            </li>
            <li class="mobile-has-dropdown">
                <a href="#">Media <i class="bi bi-plus"></i></a>
                <ul class="mobile-submenu">
                    <li><a href="gallery.php">Gallery</a></li>
                </ul>
            </li>
            <li class="mobile-has-dropdown">
                <a href="#">Map <i class="bi bi-plus"></i></a>
                <ul class="mobile-submenu">
                    <li><a href="2D.php">Phase 1</a></li>
                    <li><a href="Phase2map.php">Phase 2</a></li>
                </ul>
            </li>
            <li><a href="New_Contact.php">Contact</a></li>
            <li class="mobile-has-dropdown">
                <a href="#">Login <i class="bi bi-plus"></i></a>
                <ul class="mobile-submenu">
                    <li><a href="login.php">Associate</a></li>
                    <li><a href="employee.php">Employee</a></li>
                    <li><a href="Customer_Login.php">Customer</a></li>
                </ul>
            </li>
        </ul>

        <div class="sidebar-footer">
            <div class="d-flex flex-column gap-2" style="font-size:14px; font-weight: 500;">
                <a href="mailto:abdeveloperspl@gmail.com" class="text-dark"><i class="bi bi-envelope-fill text-orange me-2"></i> abdeveloperspl@gmail.com</a>
                <a href="tel:+919031079721" class="text-dark"><i class="bi bi-telephone-fill text-orange me-2"></i> +91 90310 79721</a>
            </div>
            <button class="booking-btn" id="mobileBookNowBtn">Book Now</button>
        </div>
    </div>

    <!-- Booking Modal -->
    <div class="modal-overlay" id="bookingModal">
        <div class="booking-modal">
            <div class="modal-header">
                <h2 class="modal-title">Book Your Property</h2>
                <button class="close-modal" id="closeBookingModal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <form id="bookingForm">
                    <div class="form-group">
                        <label class="form-label" for="fullName">Full Name</label>
                        <input type="text" id="fullName" name="full_name" class="form-control" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="mobileNo">Mobile Number</label>
                        <input type="tel" id="mobileNo" name="mobile_no" class="form-control" placeholder="Enter your mobile number" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email address" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" placeholder="Enter your complete address" required></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="message">Message (Optional)</label>
                        <textarea id="message" name="message" class="form-control" placeholder="Any additional information or queries"></textarea>
                    </div>

                    <button type="submit" class="submit-btn">Submit Booking</button>
                </form>

                <div class="success-message" id="successMessage" style="display: none;">
                    <div class="success-icon"><i class="bi bi-check-circle-fill"></i></div>
                    <h3>Booking Submitted Successfully!</h3>
                    <p>Thank you for your interest. Our team will contact you shortly.</p>
                </div>

                <div class="error-message" id="errorMessage" style="display: none;">
                    <div class="error-icon"><i class="bi bi-x-circle-fill"></i></div>
                    <h3 id="errorTitle">Error</h3>
                    <p id="errorText"></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ==========================================
        // Mobile Sidebar Logic (NEW)
        // ==========================================
        const openSidebarBtn = document.getElementById('openMobileSidebarBtn');
        const closeSidebarBtn = document.getElementById('closeMobileSidebarBtn');
        const mobileSidebar = document.getElementById('mobileSidebar');
        const mobileOverlay = document.getElementById('mobileOverlay');

        function toggleSidebar() {
            mobileSidebar.classList.toggle('active');
            mobileOverlay.classList.toggle('active');
            document.body.style.overflow = mobileSidebar.classList.contains('active') ? 'hidden' : 'auto';
        }

        openSidebarBtn.addEventListener('click', toggleSidebar);
        closeSidebarBtn.addEventListener('click', toggleSidebar);
        mobileOverlay.addEventListener('click', toggleSidebar);

        // Accordion logic for mobile submenus
        document.querySelectorAll('.mobile-has-dropdown > a').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                let submenu = this.nextElementSibling;
                let icon = this.querySelector('i');

                if (submenu.style.maxHeight) {
                    submenu.style.maxHeight = null;
                    icon.classList.remove('bi-dash');
                    icon.classList.add('bi-plus');
                } else {
                    // Close other open menus
                    document.querySelectorAll('.mobile-submenu').forEach(sub => {
                        sub.style.maxHeight = null;
                        let prevIcon = sub.previousElementSibling.querySelector('i');
                        if (prevIcon) {
                            prevIcon.classList.remove('bi-dash');
                            prevIcon.classList.add('bi-plus');
                        }
                    });
                    submenu.style.maxHeight = submenu.scrollHeight + "px";
                    icon.classList.remove('bi-plus');
                    icon.classList.add('bi-dash');
                }
            });
        });

        // ==========================================
        // Booking Modal Logic
        // ==========================================
        const openModalBtn = document.getElementById('openBookingModal');
        const mobileBookNowBtn = document.getElementById('mobileBookNowBtn');
        const closeModalBtn = document.getElementById('closeBookingModal');
        const bookingModalOverlay = document.getElementById('bookingModal');
        const bookingForm = document.getElementById('bookingForm');

        function openBookingModal() {
            // Close sidebar if open
            if (mobileSidebar.classList.contains('active')) toggleSidebar();

            bookingModalOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        openModalBtn.addEventListener('click', openBookingModal);
        mobileBookNowBtn.addEventListener('click', openBookingModal);

        closeModalBtn.addEventListener('click', () => {
            bookingModalOverlay.classList.remove('active');
            document.body.style.overflow = 'auto';
            resetForm();
        });

        bookingModalOverlay.addEventListener('click', (e) => {
            if (e.target === bookingModalOverlay) {
                bookingModalOverlay.classList.remove('active');
                document.body.style.overflow = 'auto';
                resetForm();
            }
        });

        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const submitBtn = this.querySelector('.submit-btn');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Submitting...';
            submitBtn.disabled = true;

            document.getElementById('successMessage').style.display = 'none';
            document.getElementById('errorMessage').style.display = 'none';

            fetch('submit_booking.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('bookingForm').style.display = 'none';
                        document.getElementById('successMessage').style.display = 'block';

                        setTimeout(() => {
                            bookingModalOverlay.classList.remove('active');
                            document.body.style.overflow = 'auto';
                            resetForm();
                        }, 3000);

                    } else {
                        let errorHtml = data.message;
                        if (data.errors) {
                            errorHtml += '<ul>';
                            data.errors.forEach(error => {
                                errorHtml += `<li>${error}</li>`;
                            });
                            errorHtml += '</ul>';
                        }
                        document.getElementById('errorText').innerHTML = errorHtml;
                        document.getElementById('errorMessage').style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('errorText').textContent = 'An error occurred. Please try again.';
                    document.getElementById('errorMessage').style.display = 'block';
                })
                .finally(() => {
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                });
        });

        function resetForm() {
            document.getElementById('bookingForm').style.display = 'block';
            document.getElementById('successMessage').style.display = 'none';
            document.getElementById('errorMessage').style.display = 'none';
            document.getElementById('bookingForm').reset();
        }
    </script>
</body>

</html>