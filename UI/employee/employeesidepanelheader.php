<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* === SIDEBAR COLOR SETTINGS === */
    :root {
        --sidebar-bg: #2c3e50;        /* Sidebar Background Color */
        --sidebar-text: #ffffff;      /* Default Text Color */
        --sidebar-hover-bg: #34495e;  /* Background color on Hover */
        --sidebar-active-bg: #ff9027; /* Active Item Background (Orange) */
        --icon-color: #f1c40f;        /* Icon Color */
    }

    .brand-logo, .brand-logo-mini { 
        background: #fff !important; 
    }
    .welcome-text { 
        font-size: 16px; 
        font-weight: bold; 
    }

    /* 1. Main Sidebar Background */
    .franchise_nav_menu #sidebar {
        background-color: var(--sidebar-bg) !important;
    }

    /* 2. Reset ALL background colors for LI to avoid double colors */
    .franchise_nav_menu .sidebar .nav .nav-item {
        background: transparent !important;
    }

    /* 3. Default Nav Link Styles (Ye clickable area hai) */
    .franchise_nav_menu .sidebar .nav .nav-item .nav-link {
        background: transparent !important; 
        color: var(--sidebar-text) !important;
        border-radius: 5px;
        transition: all 0.3s ease;
    }

    /* 4. Sub-Menu Specific Styles (Andar wale dropdown menus) */
    .franchise_nav_menu .sidebar .nav .sub-menu {
        background: transparent !important;
    }
    .franchise_nav_menu .sidebar .nav .sub-menu .nav-item .nav-link {
        background: transparent !important;
        color: #bdc3c7 !important;
    }

    /* 5. HOVER EFFECTS (Mouse le jane par kya color hoga) */
    .franchise_nav_menu .sidebar .nav .nav-item .nav-link:hover,
    .franchise_nav_menu .sidebar .nav .sub-menu .nav-item .nav-link:hover {
        background-color: var(--sidebar-hover-bg) !important;
        color: #ffffff !important;
    }

    /* 6. ACTIVE EFFECTS (Current page ka color) */
    .franchise_nav_menu .sidebar .nav .nav-item.active > .nav-link,
    .franchise_nav_menu .sidebar .nav .sub-menu .nav-item.active > .nav-link {
        background-color: var(--sidebar-active-bg) !important;
        color: #ffffff !important;
    }

    /* 7. Icon Styles */
    .franchise_nav_menu .nav-link i.menu-icon {
        color: var(--icon-color) !important;
        margin-right: 15px;
        font-size: 1.1rem;
        width: 25px;
        text-align: center;
    }
    
    /* 8. MAIN FIX: Text ke piche jo dark block ban raha tha, use force transparent kiya hai */
    .franchise_nav_menu .sidebar .nav .nav-item .nav-link *,
    .franchise_nav_menu .sidebar .nav .nav-item .nav-link .menu-title {
        background: transparent !important; 
    }

    @media print {
        .page-body-wrapper>*:not(.main-panel) { 
            display: none !important; 
        }
    }
</style>

<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row ">
    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center ">
        <a class="navbar-brand brand-logo" href="index.php"><img id="Img" class="mr-2" src="../../image/harihomes1-logo.png"></a>
        <a class="navbar-brand brand-logo-mini" href="index.php"><img id="Image1" src="../../image/harihomes1-logo.png"></a>
    </div>
<div class="navbar-menu-wrapper d-flex align-items-center justify-content-between franchise_nav_menu">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="icon-menu"></span>
        </button>

        <div class="mx-auto text-center">
            <span class="welcome-text text-white">Welcome, <?= $_SESSION['sponsor_name'] ?? 'Employee'; ?></span>
        </div>

        <ul class="navbar-nav navbar-nav-right d-flex align-items-center">
           <span id="ct7" class="mr-3 text-white"></span>
            <li class="nav-item nav-profile dropdown">
                <a class="fas fa-power-off btn btn-warning" href="employeelogout.php" style="padding: 10px;"></a>
            </li>
        </ul>

        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
            <span class="icon-menu"></span>
        </button>
    </div>
</nav>

<?php
// Session check 
$loggedInUserId = $_SESSION['sponsor_id'] ?? $_SESSION['member_id'] ?? $_SESSION['emp_id'] ?? null;
$menuArray = [];

if ($loggedInUserId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM dynamic_sidebar WHERE assign_id = :assign_id ORDER BY parent, child, subchild");
        $stmt->execute(['assign_id' => $loggedInUserId]);
        $sidebarData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sidebarData as $row) {
            $p = trim($row['parent'] ?? '');
            $c = trim($row['child'] ?? '');
            $s = trim($row['subchild'] ?? '');
            $u = trim($row['url'] ?? '');
            // Optional: If you add an 'icon' column to dynamic_sidebar, you can fetch it here.
            $icon = trim($row['icon'] ?? 'fas fa-cube');

            if (empty($c) && empty($s)) {
                $menuArray[$p] = ['url' => $u, 'icon' => $icon, 'children' => []];
            } else {
                if (!isset($menuArray[$p])) {
                    $menuArray[$p] = ['url' => '#', 'icon' => $icon, 'children' => []];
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
        echo "";
    }
}
?>

<div class="franchise_nav_menu">
    <nav class="sidebar sidebar-offcanvas p-0" id="sidebar">
        <ul class="nav">
            <li class="nav-item active">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="index.php">
                    <i class="fas fa-tachometer-alt menu-icon"></i>
                    <span class="menu-title">Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="welcomeletter.php">
                    <i class="fas fa-envelope-open-text menu-icon"></i>
                    <span class="menu-title">Welcome Letter</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="daily_sheet.php">
                    <i class="fas fa-calendar-day menu-icon"></i>
                    <span class="menu-title">Daily Sheet</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="work_list.php">
                    <i class="fas fa-tasks menu-icon"></i>
                    <span class="menu-title">Work List</span>
                </a>
            </li>

            <?php foreach ($menuArray as $parentName => $parentData):
                $parentSlug = preg_replace('/[^a-zA-Z0-9]/', '', $parentName);
                $parentIcon = $parentData['icon'] ?? 'fas fa-folder'; // Fallback icon for dynamic links
            ?>
                <?php if (empty($parentData['children'])): ?>
                    <li class="nav-item">
                        <a class="nav-link franchiseSidebar franchiseSidebar2" href="<?= htmlspecialchars($parentData['url']) ?>">
                            <i class="<?= htmlspecialchars($parentIcon) ?> menu-icon"></i>
                            <span class="menu-title"><?= htmlspecialchars($parentName) ?></span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#collapse_<?= $parentSlug ?>" aria-expanded="false" aria-controls="collapse_<?= $parentSlug ?>">
                            <i class="<?= htmlspecialchars($parentIcon) ?> menu-icon"></i>
                            <span class="menu-title"><?= htmlspecialchars($parentName) ?></span>
                            <i class="menu-arrow fas fa-chevron-down" style="font-size: 0.8rem; margin-left: auto;"></i>
                        </a>
                        <div class="collapse" id="collapse_<?= $parentSlug ?>">
                            <ul class="nav flex-column sub-menu">
                                <?php foreach ($parentData['children'] as $childName => $childData):
                                    $childSlug = preg_replace('/[^a-zA-Z0-9]/', '', $parentName . $childName);
                                ?>
                                    <?php if (empty($childData['subchildren'])): ?>
                                        <li class="nav-item franchiseSidebar">
                                            <a class="nav-link" href="<?= htmlspecialchars($childData['url']) ?>">
                                                <i class="fas fa-caret-right mr-2" style="font-size:0.8rem;"></i> <?= htmlspecialchars($childName) ?>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="nav-item w-100">
                                            <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#collapse_<?= $childSlug ?>" aria-expanded="false" aria-controls="collapse_<?= $childSlug ?>">
                                                <span class="menu-title me-3"><?= htmlspecialchars($childName) ?></span>
                                                <i class="menu-arrow fas fa-chevron-down mx-auto" style="font-size: 0.8rem;"></i>
                                            </a>
                                            <div class="collapse" id="collapse_<?= $childSlug ?>">
                                                <ul class="nav flex-column sub-menu">
                                                    <?php foreach ($childData['subchildren'] as $subchildName => $subchildData): ?>
                                                        <li class="nav-item franchiseSidebar">
                                                            <a class="nav-link" href="<?= htmlspecialchars($subchildData['url']) ?>">
                                                                <i class="fas fa-angle-double-right mr-2" style="font-size:0.8rem;"></i> <?= htmlspecialchars($subchildName) ?>
                                                            </a>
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
            // Notices Logic
            $pdo->exec("CREATE TABLE IF NOT EXISTS `notice_reads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `notice_id` int(11) NOT NULL,
  `member_id` varchar(100) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_read` (`notice_id`,`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $current_member_id = $_SESSION['sponsor_id'];
            $countStmt = $pdo->prepare("
    SELECT COUNT(n.id) 
    FROM notices n 
    WHERE (n.notice_for = 'All' OR n.notice_for ='AllE' OR n.notice_for = ?) 
    AND n.id NOT IN (SELECT notice_id FROM notice_reads WHERE member_id = ?)
");
            $countStmt->execute([$current_member_id, $current_member_id]);
            $unread_count = $countStmt->fetchColumn();
            ?>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_notices.php">
                    <i class="fas fa-bell menu-icon"></i>
                    <span class="menu-title">Notices</span>
                    <?php if ($unread_count > 0): ?>
                        <span class="badge badge-danger rounded-pill ms-auto" id="sidebar-notice-badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_rules.php">
                    <i class="fas fa-gavel menu-icon"></i>
                    <span class="menu-title">Rules & Regulations</span>
                </a>
            </li>

            <?php
            // Leave Application Logic
            $emp_leave_uid = $_SESSION['sponsor_id'] ?? '';
            $actedLeaveCount = 0;

            if (!empty($emp_leave_uid)) {
                try {
                    $stmtLeave = $pdo->prepare("SELECT COUNT(*) FROM tbl_leave_applications WHERE user_id = ? AND status != 'Pending'");
                    $stmtLeave->execute([$emp_leave_uid]);
                    $actedLeaveCount = $stmtLeave->fetchColumn();
                } catch (Exception $e) {
                }
            }
            ?>
            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2 d-flex justify-content-between align-items-center" href="apply_leave.php">
                    <div>
                        <i class="fas fa-user-clock menu-icon"></i>
                        <span class="menu-title">Leave Applications</span>
                    </div>
                    <?php if ($actedLeaveCount > 0): ?>
                        <span class="badge badge-success shadow-sm" style="border-radius: 10px; padding: 4px 7px; font-size: 11px;">
                            <?= $actedLeaveCount ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_my_appointment.php">
                    <i class="fas fa-file-contract menu-icon"></i>
                    <span class="menu-title">Appointment Letter</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar franchiseSidebar2" href="view_qr.php">
                    <i class="fas fa-qrcode menu-icon"></i>
                    <span class="menu-title">Company Bank Detail w/ QR</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link franchiseSidebar" data-toggle="collapse" href="#profile" aria-expanded="false" aria-controls="profile">
                    <i class="fas fa-user-circle menu-icon"></i>
                    <span class="menu-title">My Profile</span>
                    <i class="menu-arrow fas fa-chevron-down" style="font-size: 0.8rem; margin-left: auto;"></i>
                </a>
                <div class="collapse" id="profile">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item franchiseSidebar">
                            <a class="nav-link" href="personaldetails.php">
                                <i class="fas fa-user-cog mr-2" style="font-size: 0.8rem;"></i> Profile Setting
                            </a>
                        </li>
                        <li class="nav-item franchiseSidebar">
                            <a class="nav-link" href="BankDetail.php">
                                <i class="fas fa-university mr-2" style="font-size: 0.8rem;"></i> Bank Details
                            </a>
                        </li>
                        <li class="nav-item franchiseSidebar">
                            <a class="nav-link" href="changepassword.php">
                                <i class="fas fa-key mr-2" style="font-size: 0.8rem;"></i> Change Password
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
        </ul>
    </nav>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
<script>
    $(document).ready(function() {
        // 1. Desktop Toggle ke liye
        $('[data-toggle="minimize"]').on("click", function(e) {
            e.preventDefault();
            $("body").toggleClass("sidebar-icon-only");
        });

        // 2. Mobile Toggle ke liye
        $('[data-toggle="offcanvas"]').on("click", function(e) {
            e.preventDefault();
            $('#sidebar').toggleClass('active'); 
        });

        // 3. FIXED ACCORDION EFFECT
        $('#sidebar .nav-link[data-toggle="collapse"], #sidebar .nav-link[data-bs-toggle="collapse"]').on('click', function() {
            var currentTarget = $(this).attr('href');
            var clickedElement = $(this);
            
            $('#sidebar .collapse.show').not(currentTarget).each(function() {
                var isParent = $(this).has(clickedElement).length > 0;
                if (!isParent) {
                    $(this).collapse('hide');
                }
            });
        });

        // 4. LIVE SYSTEM DATE & TIME SCRIPT
        function displaySystemTime() {
            var now = new Date(); // System ka current time fetch karega
            
            var day = String(now.getDate()).padStart(2, '0');
            var month = String(now.getMonth() + 1).padStart(2, '0'); // January is 0
            var year = now.getFullYear();
            
            var hours = now.getHours();
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var seconds = String(now.getSeconds()).padStart(2, '0');
            
            var ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // 0 baje ko 12 banayega
            hours = String(hours).padStart(2, '0');
            
            var currentTimeString = day + "-" + month + "-" + year + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            
            // #ct7 wale span me time set karega
            document.getElementById("ct7").innerHTML = currentTimeString; 
        }
        
        // Page load hote hi time dikhane ke liye
        displaySystemTime();
        
        // Har 1 second (1000ms) me time update karne ke liye
        setInterval(displaySystemTime, 1000); 
    });
</script>