<!-- header -->
<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row ">

    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center ">
        <a class="navbar-brand brand-logo bg-white rounded" href="index.php"><img id="Img" class="mr-2" src="../../image/harihomes1-logo.png"></a>
        <a class="navbar-brand brand-logo-mini bg-white rounded" href="index.php"><img id="Image1" src="../../image/harihomes1-logo.png"></a>
    </div>

    <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end franchise_nav_menu timeslab2">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="icon-menu"></span>
        </button>

        <ul class="navbar-nav navbar-nav-right timeslab">
            <span id="ct7">18-02-2025 11:40:38 AM</span>



            <li class="nav-item nav-profile dropdown">
                <a class="ti-power-off btn btn-warning" href="logout.php" id="dropdownbtn">

                </a>

            </li>


        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
            <span class="icon-menu"></span>
        </button>
    </div>
</nav>


<!-- sidepanel -->

<div class="franchise_nav_menu">
    <nav class="sidebar sidebar-offcanvas p-0">
        <ul class="nav">
            <li class="nav-item active">
                <a class="nav-link franchiseSidebar" href="index.php" style="background-color:#ff9027;">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Dashboard</span>
                </a>
            </li>
             <li class="nav-item active">
                <a class="nav-link franchiseSidebar" href="welcome_letter.php" >
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Welcome Letter</span>
                </a>
            </li>
                 <li class="nav-item active">
                <a class="nav-link franchiseSidebar" href="cashback_offer.php" >
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">CashBack Offers</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#exam" aria-expanded="false">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title text-white">Sale Management</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse" id="exam">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item"><a class="nav-link text-white" href="CheckInvoice.php">Sale Invoice</a></li>
                    </ul>
                </div>
            </li>

              <li class="nav-item active">
                <a class="nav-link franchiseSidebar" href="view_brochures.php" >
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">View Broucher</span>
                </a>
            </li>

              <li class="nav-item active">
                <a class="nav-link franchiseSidebar" href="view_layouts.php" >
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">View Layout</span>
                </a>
            </li>
              <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_qr.php" >
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Company Bank Detail with QR</span>
                </a>
            </li>

               <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#profile" aria-expanded="false" aria-controls="profile">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">My Profile</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="profile">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="personaldetails.php">Profile Setting</a></li>
                        
                        <!-- <li class="nav-item franchiseSidebar"><a class="nav-link" href="BankDetail.php">Bank Details</a></li> -->
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="changepassword.php">Change Password</a></li>
                    </ul>
                </div>
            </li>
            
        </ul>
    </nav>
</div>