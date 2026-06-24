<style>
    .brand-logo { background: #fff !important; }
    .brand-logo-mini { background: #fff !important; }
    .container, .container-fluid, .container-lg, .container-md, .container-sm, .container-xl, .container-xxl {
        --bs-gutter-x: 0rem;
        --bs-gutter-y: 0;
        width: 100%;
        padding-right: calc(var(--bs-gutter-x) * .5);
        padding-left: calc(var(--bs-gutter-x) * .5);
        margin-right: auto;
        margin-left: auto;
    }
</style>

<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row ">
    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center ">
        <a class="navbar-brand brand-logo h-auto" href="dashboard.php"><img id="Img" src="../../image/harihomes1-logo.png" class="mr-2" /></a>
        <a class="navbar-brand brand-logo-mini h-auto" href="dashboard.php"><img id="Img" src="../../image/harihomes1-logo.png" class="mr-2" /></a>
    </div>

    <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end franchise_nav_menu">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="icon-menu"></span>
        </button>
        <ul class="navbar-nav navbar-nav-right">
            <span id="ct7">22-03-2024 10:38:36 AM</span>
            <li class="nav-item nav-profile dropdown">
                <a class="ti-power-off btn btn-warning" href="adminlogout.php" onclick="return confirm('Are you sure you want to logout?')"></a>
            </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
            <span class="icon-menu"></span>
        </button>
    </div>
</nav>

<div class="franchise_nav_menu">
    <nav class="sidebar sidebar-offcanvas p-0" id="sidebar">
        <ul class="nav">
            
            <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="dashboard.php" style="background-color:#ff9027 ! important;">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Dashboard</span>
                </a>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#closing" aria-expanded="false" aria-controls="closing">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Closing</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="closing">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Dailyclosing.php">Calculate Closing</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="monthlyclosing.php">Closing Report</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#comsl" aria-expanded="false" aria-controls="comsl">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Deal Benefits Slab</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="comsl">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="ComissionSlab.php">Set Position-Wise Comission</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="generate_commission.php">Set All Member Comission</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#genelo" aria-expanded="false" aria-controls="genelo">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Genealogy</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="genelo">
                    <ul class="nav flex-column sub-menu">
                         <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_0admin.php" title="Sales Executive">Associate Member(A.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_1admin.php" title="Sales Executive">Sales Executive (S.E.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_02admin.php" title="Senior Sales Executive">Senior Sales Executive (S.S.E.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_03admin.php" title="Assistant Marketing Officer">Assistant Marketing Officer (A.M.O.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_04admin.php" title="Marketing Officer">Marketing Officer (M.O.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_05admin.php" title="Assistant Marketing Manager">Assistant Marketing Manager (A.M.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_06admin.php" title="Marketing Manager">Marketing Manager (M.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_07admin.php" title="Chief Marketing Manager">Chief Marketing Manager (C.M.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_08admin.php" title="Assistant General Manager">Assistant General Manager (A.G.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_09admin.php" title="Deputy General Manager">Deputy General Manager (D.G.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_10admin.php" title="General Manager">General Manager (G.M.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_11admin.php" title="Marketing Director">Marketing Director (M.D.)</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Label_12admin.php" title="Founder Member">Founder Member (F.M.)</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#IC" aria-expanded="false" aria-controls="IC">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Hot Leads</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="IC">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="general_leads.php">General Leads</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="interested_leads.php">Interested Leads</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="telecaller_report.php">Telecaller Report </a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="give_access.php">Give Access </a></li>
                    </ul>
                </div>
            </li>
          

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#LH" aria-expanded="false" aria-controls="LH">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Letter Head</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="LH">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="create_letterhead.php">Create Letter Head</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="update_letterhead.php">Edit Letter Head</a></li>
                    </ul>
                </div>
            </li>

              <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#LI" aria-expanded="false" aria-controls="LI">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Loan/Interest</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="LI">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="loan.php">Loan</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="loan_interest.php">Interest</a></li>
                    </ul>
                </div>
            </li>

            <!-- <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="loan_interest.php" style="color:#fff ! important;">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Loan/Interest</span>
                </a>
            </li> -->

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#Mg" aria-expanded="false" aria-controls="Mg">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">MANAGEMENT</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="Mg">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item w-100">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#ledger" aria-expanded="false" aria-controls="ledger">
                                <span class="menu-title me-3" style="color:white">Ledger Manage</span>
                                <i class="menu-arrow mx-auto"></i>
                            </a>
                            <div class="collapse " id="ledger">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="ledger.php">Create Ledger Register</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="AE_ledger.php">All Expense Ledger</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="voucher_entry.php">cashback/prize/sitevisits Ledger</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="lo_ledger.php">Land Owner Ledger</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="comission_ledger.php">Commission Ledger</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="tds_ledger.php">TDS Ledger</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="comission_sheet.php">Commission Sheet</a></li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#memadm" aria-expanded="false" aria-controls="memadm">
                                <span class="menu-title" style="color:white">Employee Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="memadm">
                                <ul class="nav flex-column sub-menu ">  
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="add_emp_desig.php">Add Employee Designations</a></li>                     
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="admjoining.php">New Employee Registration</a></li>                       
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="updateadm.php">List Of Employees</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="adm_salary.php"> Add Employee Salary</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="add_advance.php"> Add Employee Advance</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="calc_salary.php"> Calculate Employee Salary</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="repayment_emp.php"> Employee Loan Repayment</a></li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#cheque" aria-expanded="false" aria-controls="cheque">
                                <span class="menu-title" style="color:white">Cheque Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="cheque">
                                <ul class="nav flex-column sub-menu ">  
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="view_cheque_deposit.php">Cheque Deposit</a></li>                     
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="view_bounced_cheque.php">Cheque Bounce</a></li>                       
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#cusman" aria-expanded="false" aria-controls="cusman">
                                <span class="menu-title" style="color:white">Customer Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="cusman">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="CustomerREgistration.php">New Customer Registration</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="RptCustomerDetails.php">List of Customers </a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="customer_report_filter.php">Customers Reports</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="view_customer_receipts.php">Customers Receipts</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="customer_agreement.php">Customers Agreements</a></li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#memm" aria-expanded="false" aria-controls="memm">
                                <span class="menu-title" style="color:white">Member Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="memm">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="DistributerJoining.php">New Member Registration</a></li>                        
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="Editprofile.php"> List Of Members</a></li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#ag" aria-expanded="false" aria-controls="web">
                                <span class="menu-title" style="color:white">Agent Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="ag">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="agent_details.php">Add Agent Details</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="update_agent.php">List Of Agents</a></li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#lo" aria-expanded="false" aria-controls="web">
                                <span class="menu-title" style="color:white">Land Owner Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="lo">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="landowner.php">Add Land Owner Details</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="update_landowner.php">List Of Land Owners</a></li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#vd" aria-expanded="false" aria-controls="web">
                                <span class="menu-title" style="color:white">Vendor Manage</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="vd">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="vendor_details.php">Add Vendor Details</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="update_vendor.php">List Of Vendors</a></li>
                                </ul>
                            </div>
                        </li>
                    </ul>
                </div>
            </li>

           <?php
    // 🔥 डेटाबेस कनेक्शन (Safe Check) 🔥
    if (!isset($pdo)) {
        include_once "connectdb.php"; 
    }

    // पेंडिंग लीव काउंट्स निकालने का लॉजिक
    $countABA = 0;
    $countABM = 0;
    $totalPending = 0;

    try {
        if (isset($pdo)) {
            $stmtABA = $pdo->query("SELECT COUNT(*) FROM tbl_leave_applications WHERE user_id LIKE 'ABA%' AND status = 'Pending'");
            $countABA = $stmtABA->fetchColumn() ?: 0;

            $stmtABM = $pdo->query("SELECT COUNT(*) FROM tbl_leave_applications WHERE user_id LIKE 'ABM%' AND status = 'Pending'");
            $countABM = $stmtABM->fetchColumn() ?: 0;

            $totalPending = $countABA + $countABM;
        }
    } catch (Exception $e) {
        // Error handle (Quietly)
    }
    ?>

    <li class="nav-item">
        <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#MA" aria-expanded="false" aria-controls="MA" style="display: flex; align-items: center; width: 100%;">
            <i class="icon-grid menu-icon" style="margin-right: 10px;"></i>
            
            <span class="menu-title" style="color:white; flex-grow: 1;">Manage Applications</span>
            
            <?php if($totalPending > 0): ?>
                <span style="background-color: #ff0000; color: #fff; border-radius: 50%; min-width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; margin-right: 8px; box-shadow: 0 0 5px rgba(0,0,0,0.3); line-height: 1;">
                    <?= $totalPending ?>
                </span>
            <?php endif; ?>
            
            <i class="menu-arrow"></i>
        </a>
        
        <div class="collapse" id="MA">
            <ul class="nav flex-column sub-menu">

                <li class="nav-item franchiseSidebar">
                    <a class="nav-link" href="admin_manage_leaves_aba.php" style="display: flex; justify-content: space-between; align-items: center; width: 100%; padding-right: 20px;">
                        <span>Employee Applications</span>
                        <?php if($countABA > 0): ?>
                            <span style="background-color: #ffc107; color: #000; border-radius: 10px; padding: 2px 7px; font-size: 11px; font-weight: bold; line-height: 1;">
                                <?= $countABA ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item franchiseSidebar">
                    <a class="nav-link" href="admin_manage_leaves_abm.php" style="display: flex; justify-content: space-between; align-items: center; width: 100%; padding-right: 20px;">
                        <span>Member Applications</span>
                        <?php if($countABM > 0): ?>
                            <span style="background-color: #ffc107; color: #000; border-radius: 10px; padding: 2px 7px; font-size: 11px; font-weight: bold; line-height: 1;">
                                <?= $countABM ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

            </ul>
        </div>
    </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#appointment" aria-expanded="false" aria-controls="appointment">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Appointment & MoU</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="appointment">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="employee_appointment.php">Employee Appointment Letter</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="member_mou.php">Member MoU Letter</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#notices" aria-expanded="false" aria-controls="notices">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Manage Notices</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="notices">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="manage_notices.php">Employee Notices</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="manage_notices_mem.php">Member Notices</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#cash" aria-expanded="false" aria-controls="web">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Manage Payments</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="cash">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="cashreceived.php">Manage Payments Records</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#mypro" aria-expanded="false" aria-controls="mypro">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">My Profile</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="mypro">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="personaldetails.php">Personal Profile</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="BankDetail.php">Bank Details</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="changepassword.php">Change Password</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#VC" aria-expanded="false" aria-controls="VC">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Print Cards</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="VC">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="create_id.php">Id Cards</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="visiting_cards.php">Visiting Cards</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#report" aria-expanded="false" aria-controls="report">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Report</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="report">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="rptbookedplot.php">Booking Status</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="OneTimeRegisteryDues.php">One Time Registry Dues </a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="EmiRegisteryDues.php">EMI Dues </a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#AS" aria-expanded="false" aria-controls="AS">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Role Based Assign</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="AS">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="manage_master_menu.php">Manage Assignment</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="assign_menu.php">Assign Employee Role </a></li>
                         <li class="nav-item franchiseSidebar"><a class="nav-link" href="assign_member_menu.php">Assign Member Role </a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#rules" aria-expanded="false" aria-controls="rules">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Rules & Regulations</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="rules">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="employee_rules.php">Employee Rules</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="member_rules.php">Member Rules</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#Task" aria-expanded="false" aria-controls="Task">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Tasks</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="Task">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="assign_task.php">Assign Employees Task</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="assign_members_task.php">Assign Members Task</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="view_employee_work.php">View Employee Task </a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="view_members_work.php">View Members Task </a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#salem" aria-expanded="false" aria-controls="salem">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Unit Management</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="salem">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="unitsale.php"><span class="title">Unit Registration</span></a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="manage_sale.php"><span class="title">List Of Units</span></a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="pending_allotments.php"><span class="title">Pending Allotments</span></a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="addproduct.php">Add Unit</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="addphase.php">Add Unit Phase</a></li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#VCs" aria-expanded="false" aria-controls="VCs">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Vouchers</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="VCs">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="dv_no.php">Debit Vouchers</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="recp_voucher.php">Receipt Voucher</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="refund_list.php">Refund</a></li>
                        <li class="nav-item ">
                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#cb" aria-expanded="false" aria-controls="web">
                                <span class="menu-title" style="color:white">CashBack</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="collapse " id="cb">
                                <ul class="nav flex-column sub-menu ">
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="addCashback.php">Add CashBack</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="applyCashback.php">CashBack List</a></li>
                                    <li class="nav-item franchiseSidebar"><a class="nav-link" href="cashback_settlement.php">CashBack Settlement</a></li>
                                </ul>
                            </div>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#web" aria-expanded="false" aria-controls="web">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Website</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="web">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="manage_qr.php">Update Company Bank Detail with QR</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="updategallery.php">Update Gallery</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="uploadsignature.php">Upload Signature</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="upload_brochure.php">Upload Brochure</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="upload_layout.php">Upload Layout</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="noc_generator.php">Upload NOC</a></li>
                    </ul>
                </div>
            </li>

        </ul>
    </nav>
</div>

<script>
    function confirmLogout() {
        if (confirm('Are you sure you want to logout?')) {
            window.location.href = 'logout.php';
        }
    }

    let protectionEnabled = true;
    let hasUnsavedChanges = false;

    function beforeUnloadHandler(e) {
        if (protectionEnabled) {
            e.preventDefault();
            e.returnValue = '';
            return '';
        }
    }

    window.addEventListener('beforeunload', beforeUnloadHandler);

    function enableProtection() { protectionEnabled = true; }
    function disableProtection() { protectionEnabled = false; }
</script>