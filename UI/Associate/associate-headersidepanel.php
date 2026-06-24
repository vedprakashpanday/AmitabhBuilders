<!-- header -->


<style>
    .brand-logo {
        background: #fff !important;
    }
    .brand-logo-mini {
        background: #fff !important;
    }
    .welcome-text {
        font-size: 16px;
        font-weight: bold;
    }
    @media print {
        .page-body-wrapper>*:not(.main-panel) {
            display: none !important;
        }
    }
</style>

<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row ">
    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center ">
        <a class="navbar-brand brand-logo" href="Default.php"><img id="Img" class="mr-2" src="../../image/harihomes1-logo.png"></a>
        <a class="navbar-brand brand-logo-mini" href="Default.php"><img id="Image1" src="../../image/harihomes1-logo.png"></a>
    </div>

    <div class="navbar-menu-wrapper d-flex align-items-center justify-content-between franchise_nav_menu">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="icon-menu"></span>
        </button>

        <div class="mx-auto text-center">
            <span class="welcome-text text-white">Welcome, <?= $_SESSION['sponsor_name'] ?? 'Associate'; ?></span>
        </div>

        <ul class="navbar-nav navbar-nav-right d-flex align-items-center">
            <span id="ct7" class="mr-3"><?= date('d-m-Y h:i:s A') ?></span>
            <li class="nav-item nav-profile dropdown">
                <a class="ti-power-off btn btn-warning" href="associatelogout.php"></a>
            </li>
        </ul>

        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
            <span class="icon-menu"></span>
        </button>
    </div>
</nav>

<!-- Dynamic Sidepanel Logic -->
<?php
// Associate ID get karna
$loggedInUserId = $_SESSION['sponsor_id'] ?? null; 
$menuArray = [];

if ($loggedInUserId) {
    try {
        // Query to fetch assigned menus for this specific associate
        $stmt = $pdo->prepare("SELECT * FROM dynamic_sidebar WHERE assign_id = :assign_id AND status = 1 ORDER BY parent, child, subchild");
        $stmt->execute(['assign_id' => $loggedInUserId]);
        $sidebarData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sidebarData as $row) {
            $p = trim($row['parent']??"");
            $c = trim($row['child']??"");
            $s = trim($row['subchild']??"");
            $u = trim($row['url']??"");

            if (empty($c) && empty($s)) {
                $menuArray[$p] = ['url' => $u, 'children' => []];
            } else {
                if (!isset($menuArray[$p])) {
                    $menuArray[$p] = ['url' => '#', 'children' => []];
                }
                if (empty($s)) {
                    $menuArray[$p]['children'][$c] = ['url' => $u, 'subchildren' => []];
                } else {
                    if (!isset($menuArray[$p]['children'][$c])) {
                        $menuArray[$p]['children'][$c] = ['url' => '#', 'subchildren' => []];
                    }
                    $menuArray[$p]['children'][$c]['subchildren'][$s] = ['url' => $u];
                }
            }
        }
    } catch (Exception $e) {
        // Handle DB error silently for user interface
    }
}
?>

<div class="franchise_nav_menu">
    <nav class="sidebar sidebar-offcanvas p-0" id="sidebar">
        <ul class="nav">
            <!-- Static Dashboard Link -->
            <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="Default.php" style="background-color:#ff9027 ! important;">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Dashboard</span>
                </a>
            </li>

            <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="welcomeletter.php">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Welcome Letter</span>
                </a>
            </li>

             <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="daily_sheet.php">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Daily Sheet</span>
                </a>
            </li>

            <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="work_list.php">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Work Lists</span>
                </a>
            </li>

              <?php
// 🔥 एम्प्लॉई के लिए लीव अपडेट (Approved/Not Approved) काउंट करने का लॉजिक 🔥
$emp_leave_uid = $_SESSION['sponsor_id'] ?? '';
$actedLeaveCount = 0;

if (!empty($emp_leave_uid)) {
    try {
        // यहाँ हम चेक कर रहे हैं कि स्टेटस 'Pending' नहीं होना चाहिए
        $stmtLeave = $pdo->prepare("SELECT COUNT(*) FROM tbl_leave_applications WHERE user_id = ? AND status = 'Pending'");
        $stmtLeave->execute([$emp_leave_uid]);
        $actedLeaveCount = $stmtLeave->fetchColumn();
    } catch (Exception $e) {
        // Error handle quietly
    }
}
?>
       <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2 d-flex justify-content-start align-items-center" href="apply_leave.php" >
                   
                        <i class="icon-grid menu-icon"></i><span class="menu-title">Leave Applications</span>
                   
                    
                    <?php if($actedLeaveCount > 0): ?>
                        <span class="badge badge-success shadow-sm" style="border-radius: 10px; padding: 4px 7px; font-size: 11px;">
                            <?= $actedLeaveCount ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            

             <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#Geneo" aria-expanded="false" aria-controls="Geneo">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Genealogy</span>
                    <i class="menu-arrow"></i>
                </a>

              
                <?php
                // --- 1. Get logged-in member ID ---
                $memberid = $_SESSION['sponsor_id'] ?? null;

                if (!$memberid) {
                    die("Error: Member not logged in.");
                }

                // --- 2. Fetch member's designation using PDO ---
                try {
                    $stmt = $pdo->prepare("SELECT designation FROM tbl_regist WHERE mem_sid = ?");
                    $stmt->execute([$memberid]);
                    $member = $stmt->fetch();
                } catch (Exception $e) {
                    die("DB Error: " . $e->getMessage());
                }

                if (!$member) {
                    die("Member not found.");
                }

                $current_designation = trim($member['designation']??"");

                // --- 3. Map designation → level number ---
                $designation_to_level = [
                     'Associate Member'                  => 0,
                     'Sales Executive (S.E.)'                  => 1,
                    'Sales Executive (S.E.)'                  => 1,
                    'Senior Sales Executive (S.S.E.)'         => 2,
                    'Assistant Marketing Officer (A.M.O.)'    => 3,
                    'Marketing Officer (M.O.)'                => 4,
                    'Assistant Marketing Manager (A.M.M.)'   => 5,
                    'Marketing Manager (M.M.)'               => 6,
                    'Chief Marketing Manager (C.M.M.)'       => 7,
                    'Assistant General Manager (A.G.M.)'     => 8,
                    'Deputy General Manager (D.G.M.)'        => 9,
                    'General Manager (G.M.)'                 => 10,
                    'Marketing Director (M.D.)'              => 11,
                    'Founder Member (F.M.)'                  => 12,
                ];

                $member_level = $designation_to_level[$current_designation] ?? 0;

                // if ($member_level === 0) {
                //     die("Invalid designation.");
                // }

                // --- 4. Define all levels ---
                $levels = [
                     0  => ['file' => 'Level_1.php',   'title' => 'Associate Member'],
                    1  => ['file' => 'Level_1.php',   'title' => 'Sales Executive (S.E.)'],
                    2  => ['file' => 'Level_02.php',  'title' => 'Senior Sales Executive (S.S.E.)'],
                    3  => ['file' => 'Lavel_03.php',  'title' => 'Assistant Marketing Officer (A.M.O.)'],
                    4  => ['file' => 'Lavel_04.php',  'title' => 'Marketing Officer (M.O.)'],
                    5  => ['file' => 'Lavel-5.php',   'title' => 'Assistant Marketing Manager (A.M.M.)'],
                    6  => ['file' => 'Lavel_06.php',  'title' => 'Marketing Manager (M.M.)'],
                    7  => ['file' => 'Lavel_07.php',  'title' => 'Chief Marketing Manager (C.M.M.)'],
                    8  => ['file' => 'Lavel_08.php',  'title' => 'Assistant General Manager (A.G.M.)'],
                    9  => ['file' => 'Lavel_09.php',  'title' => 'Deputy General Manager (D.G.M.)'],
                    10 => ['file' => 'Lavel_10.php',  'title' => 'General Manager (G.M.)'],
                    11 => ['file' => 'Level_11.php',  'title' => 'Marketing Director (M.D.)'],
                    12 => ['file' => 'Level_12.php',  'title' => 'Founder Member (F.M.)'],
                ];
                ?>

                <!-- =============================================== -->
                <!-- Sidebar: Show ONLY LOWER levels (not self) -->
                <!-- =============================================== -->
                <div class="collapse" id="Geneo">
                    <ul class="nav flex-column sub-menu">
                        <!-- Always show Direct Member -->
                        <li class="nav-item franchiseSidebar">
                            <a class="nav-link" href="DirectDistrubuter.php">Direct Member</a>
                        </li>


                        <li class="nav-item franchiseSidebar">
                            <a class="nav-link" href="downline.php">My DownLine</a>
                        </li>

                        <!-- Show levels from 1 to (member_level - 1) -->
                        <!-- <?php for ($lvl = 0; $lvl < $member_level; $lvl++): ?>
                            <?php if (isset($levels[$lvl])): ?>
                                <li class="nav-item franchiseSidebar">
                                    <a class="nav-link" href="<?= htmlspecialchars($levels[$lvl]['file']) ?>">
                                        <?= htmlspecialchars($levels[$lvl]['title']) ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?> -->
                    </ul>
                </div>
            </li>

               <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#memm" aria-expanded="false" aria-controls="memm">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Member Management</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse " id="memm">
                    <ul class="nav flex-column sub-menu ">
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="DistributerJoining.php">New Member Registration</a></li>
                        
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Editprofile.php">List Of Members</a></li>
                        <!-- <li class="nav-item franchiseSidebar"><a class="nav-link" href="FindDistributor.php">Find Member</a></li> -->
                    </ul>
                </div>
            </li>


            <li class="nav-item ">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#incom" aria-expanded="false" aria-controls="incom">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title" style="color:white">Plot Booking</span>
                    <i class="menu-arrow"></i>
                </a>
                <div class="collapse" id="incom">
                    <ul class="nav flex-column sub-menu ">




                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="Self-Booking-plot.php">Self Booking</a> </li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="teampurchaseplot.php">Team Booking</a> </li>
                         <li class="nav-item franchiseSidebar"><a class="nav-link" href="request_sale.php">Booking Request</a> </li>
                          <li class="nav-item franchiseSidebar"><a class="nav-link" href="booking_requests_report.php">Booking Request Report</a> </li>
                    </ul>
                </div>
            </li>

            <!-- Dynamic Sidebar Starts Here -->
            <?php foreach ($menuArray as $parentName => $parentData): 
                $parentSlug = preg_replace('/[^a-zA-Z0-9]/', '', $parentName);
            ?>
                <?php if (empty($parentData['children'])): ?>
                    <li class="nav-item">
                        <a class="nav-link franchiseSidebar franchiseSidebar2" href="<?= htmlspecialchars($parentData['url']) ?>">
                            <i class="icon-grid menu-icon"></i>
                            <span class="menu-title" style="color:white"><?= htmlspecialchars($parentName) ?></span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#collapse_<?= $parentSlug ?>" aria-expanded="false" aria-controls="collapse_<?= $parentSlug ?>">
                            <i class="icon-grid menu-icon"></i>
                            <span class="menu-title" style="color:white"><?= htmlspecialchars($parentName) ?></span>
                            <i class="menu-arrow"></i>
                        </a>
                        <div class="collapse" id="collapse_<?= $parentSlug ?>">
                            <ul class="nav flex-column sub-menu">
                                <?php foreach ($parentData['children'] as $childName => $childData): 
                                    $childSlug = preg_replace('/[^a-zA-Z0-9]/', '', $parentName . $childName);
                                ?>
                                    <?php if (empty($childData['subchildren'])): ?>
                                        <li class="nav-item franchiseSidebar">
                                            <a class="nav-link" href="<?= htmlspecialchars($childData['url']) ?>"><?= htmlspecialchars($childName) ?></a>
                                        </li>
                                    <?php else: ?>
                                        <li class="nav-item w-100">
                                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#collapse_<?= $childSlug ?>" aria-expanded="false" aria-controls="collapse_<?= $childSlug ?>">
                                                <span class="menu-title me-3" style="color:white"><?= htmlspecialchars($childName) ?></span>
                                                <i class="menu-arrow mx-auto"></i>
                                            </a>
                                            <div class="collapse" id="collapse_<?= $childSlug ?>">
                                                <ul class="nav flex-column sub-menu">
                                                    <?php foreach ($childData['subchildren'] as $subchildName => $subchildData): ?>
                                                        <li class="nav-item franchiseSidebar">
                                                            <a class="nav-link" href="<?= htmlspecialchars($subchildData['url']) ?>"><?= htmlspecialchars($subchildName) ?></a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>

<?php
// 1. ऑटोमैटिक 'notice_reads' टेबल बनाना (अगर नहीं है तो)
$pdo->exec("CREATE TABLE IF NOT EXISTS `notice_reads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `notice_id` int(11) NOT NULL,
  `member_id` varchar(100) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_read` (`notice_id`,`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// 2. Unread Notices काउंट करना
$current_member_id = $_SESSION['sponsor_id'];
$countStmt = $pdo->prepare("
    SELECT COUNT(n.id) 
    FROM notices n 
    WHERE (n.notice_for = 'All' OR n.notice_for ='Allm' OR n.notice_for = ?) 
    AND n.id NOT IN (SELECT notice_id FROM notice_reads WHERE member_id = ?)
");

$countStmt->execute([$current_member_id, $current_member_id]);
$unread_count = $countStmt->fetchColumn();
?>

<li class="nav-item active">
    <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_notices.php">
        <i class="icon-grid menu-icon"></i>
        <span class="menu-title">Notices</span>
        
        <?php if ($unread_count > 0): ?>
            <span class="badge badge-danger rounded-pill ms-auto" id="sidebar-notice-badge"><?= $unread_count ?></span>
        <?php endif; ?>
    </a>
</li>


 <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_mou.php">
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">View Mou</span>
                </a>
            </li>

            <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_rules.php" >
                    <i class="icon-grid menu-icon"></i>
                    <span class="menu-title">Rules & Regulations</span>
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
                        
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="BankDetail.php">Bank Details</a></li>
                        <li class="nav-item franchiseSidebar"><a class="nav-link" href="changepassword.php">Change Password</a></li>
                    </ul>
                </div>
            </li>
        </ul>
    </nav>
</div>  