<?php
session_start();
include_once 'connectdb.php';

// Check if user is logged in
if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT * FROM tbl_hire WHERE sponsor_id=? AND sponsor_pass=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['sponsor_id'];
        $_SESSION['sponsor_pass'] = $row['sponsor_pass'];
        $_SESSION['sponsor_name'] = $row['s_name'];
    }
}

if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$logged_in_sponsor_id = $_SESSION['sponsor_id'];
$logged_in_sponsor_name = $_SESSION['sponsor_name'];

// =========================================================
// 🔥 RECURSIVE FUNCTION TO BUILD NESTED TREE DATA
// =========================================================
function buildTree($pdo, $sponsor_id) {
    $stmt = $pdo->prepare("SELECT mem_sid, m_name, sponsor_id, date_time, status FROM tbl_regist WHERE sponsor_id = ? ORDER BY id ASC");
    $stmt->execute([$sponsor_id]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $branch = [];
    foreach ($members as $member) {
        // recursively find children of this member
        $children = buildTree($pdo, $member['mem_sid']);
        if ($children) {
            $member['children'] = $children;
        }
        $branch[] = $member;
    }
    return $branch;
}

// Get the entire tree array
$genealogyTree = buildTree($pdo, $logged_in_sponsor_id);

// =========================================================
// 🔥 RECURSIVE FUNCTION TO RENDER HTML TREE
// =========================================================
function renderTreeHTML($tree, $isRoot = false) {
    if (empty($tree)) return '';
    
    // Hide children by default (unless it's the root level)
    $ulStyle = $isRoot ? '' : 'style="display: none;"';
    $html = '<ul ' . $ulStyle . '>';
    
    foreach ($tree as $node) {
        $hasChildren = isset($node['children']) && count($node['children']) > 0;
        
        $html .= '<li>';
        $html .= '<div class="member-card">';
        
        // Toggle Button (+/-) or Spacer
        if ($hasChildren) {
            $html .= '<button class="btn-toggle"><i class="mdi mdi-plus"></i></button>';
        } else {
            $html .= '<span class="spacer-dot"></span>';
        }
        
        // Member Details
        $statusColor = (strtolower($node['status']) == 'active') ? 'text-success' : 'text-danger';
        $html .= '<div class="member-info">';
        $html .= '<span class="member-name">' . htmlspecialchars($node['m_name']) . '</span>';
        $html .= '<span class="member-id ms-2 border rounded px-2 py-1">' . htmlspecialchars($node['mem_sid']) . '</span>';
        $html .= '<i class="mdi mdi-circle ms-2 ' . $statusColor . '" style="font-size:10px;" title="'.htmlspecialchars($node['status']).'"></i>';
        $html .= '</div>';
        $html .= '</div>';

        // Render Children if any
        if ($hasChildren) {
            $html .= renderTreeHTML($node['children'], false);
        }
        
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Genealogy Tree | Associate Panel</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        /* 🔥 PROFESSIONAL TREE UI STYLING 🔥 */
        .card-custom { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #efefef; }
        
        /* Premium Action Buttons */
        .btn-action-group { display: flex; gap: 10px; }
        .btn-dark-custom { background-color: #1a1a1a; color: #fff; border: 1px solid #1a1a1a; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 600; transition: all 0.2s; }
        .btn-dark-custom:hover { background-color: #000; color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .btn-light-custom { background-color: #fff; color: #1a1a1a; border: 1px solid #d1d5df; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 600; transition: all 0.2s; }
        .btn-light-custom:hover { background-color: #f1f3f9; }

        /* Tree Layout Setup */
        .genealogy-container { padding: 20px; overflow-x: auto; background: #fafbfe; border-radius: 8px; border: 1px solid #e1e5ee; }
        .genealogy-tree ul { padding-left: 30px; list-style: none; position: relative; }
        
        /* Vertical connecting lines */
        .genealogy-tree ul::before { content: ''; position: absolute; top: 0; bottom: 0; left: 10px; border-left: 2px dashed #b9bce2; }
        .genealogy-tree > ul { padding-left: 0; }
        .genealogy-tree > ul::before { display: none; }
        .genealogy-tree li { margin: 10px 0; position: relative; }

        /* Horizontal connecting lines */
        .genealogy-tree li::before { content: ''; position: absolute; top: 18px; left: -20px; width: 20px; border-top: 2px dashed #b9bce2; }
        .genealogy-tree > ul > li::before { display: none; }
        .genealogy-tree ul li:last-child::after { content: ''; position: absolute; top: 18px; bottom: 0; left: -22px; width: 4px; background: #fafbfe; }

        /* Member Card Styling */
        .member-card {
            display: inline-flex; align-items: center; background: #fff; border: 1px solid #d1d5df;
            border-radius: 8px; padding: 6px 15px 6px 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            transition: all 0.2s ease; position: relative; z-index: 2;
        }
        .member-card:hover { box-shadow: 0 4px 10px rgba(75,73,172,0.15); border-color: #4b49ac; transform: translateY(-1px); }

        /* Root User Special Card */
        .root-member { background: #1a1a1a; color: #fff; border-color: #1a1a1a; }
        .root-member:hover { box-shadow: 0 4px 10px rgba(0,0,0,0.2); border-color: #000; }
        .root-member .member-name { color: #fff !important; }
        .root-member .member-id { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2) !important; color: #fff;}

        /* Toggle Buttons (+/-) */
        .btn-toggle, .btn-toggle-root {
            width: 26px; height: 26px; border-radius: 5px; background: #f1f3f9; border: 1px solid #d1d5df;
            display: flex; align-items: center; justify-content: center; cursor: pointer; margin-right: 12px;
            color: #4b49ac; transition: 0.2s; padding: 0; outline: none;
        }
        .btn-toggle:hover { background: #4b49ac; color: #fff; border-color: #4b49ac; }
        .btn-toggle.open { background: #4b49ac; color: #fff; border-color: #4b49ac; }

        .btn-toggle-root { background: rgba(255,255,255,0.2); color: #fff; border: none; }
        .btn-toggle-root:hover { background: rgba(255,255,255,0.4); }

        .spacer-dot { width: 26px; height: 26px; margin-right: 12px; display: flex; align-items: center; justify-content: center; }
        .spacer-dot::after { content: ''; width: 6px; height: 6px; background: #ccc; border-radius: 50%; }

        .member-info { display: flex; align-items: center; }
        .member-name { font-weight: 600; color: #333; font-size: 14px; }
        .member-id { font-size: 12px; background: #f8f9fa; color: #555; }
    </style>
</head>

<body>
    <div class="container-scroller">
        <div class="container-fluid page-body-wrapper">
            <?php include "associate-headersidepanel.php"; ?>

            <div class="main-panel">
                <div class="content-wrapper">
                    
                    <div class="mx-3 p-4 card-custom mb-5">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4 flex-wrap gap-3">
                            <div>
                                <h3 class="text-dark fw-bold mb-1">Network Genealogy</h3>
                                <p class="text-muted small mb-0">View and manage your entire downline structure</p>
                            </div>
                            
                            <div class="btn-action-group">
                                <button id="btnExpandAll" class="btn-dark-custom">
                                    <i class="mdi mdi-unfold-more-horizontal me-1"></i> Expand All
                                </button>
                                <button id="btnCollapseAll" class="btn-light-custom">
                                    <i class="mdi mdi-unfold-less-horizontal me-1"></i> Collapse All
                                </button>
                            </div>
                        </div>

                        <div class="genealogy-container">
                            <div class="genealogy-tree">
                                <ul>
                                    <li>
                                        <div class="member-card root-member px-3 py-2">
                                            <?php if(!empty($genealogyTree)): ?>
                                                <button class="btn-toggle-root btn-toggle open"><i class="mdi mdi-minus"></i></button>
                                            <?php else: ?>
                                                <span class="spacer-dot"></span>
                                            <?php endif; ?>
                                            
                                            <div class="member-info">
                                                <i class="mdi mdi-account-circle fs-4 me-2"></i>
                                                <span class="member-name fs-5"><?= htmlspecialchars($logged_in_sponsor_name) ?></span>
                                                <span class="member-id ms-3 border rounded px-2 py-1"><?= htmlspecialchars($logged_in_sponsor_id) ?></span>
                                                <span class="badge bg-warning text-dark ms-3">You (Root)</span>
                                            </div>
                                        </div>
                                        
                                        <?php echo renderTreeHTML($genealogyTree, true); ?>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <?php if(empty($genealogyTree)): ?>
                            <div class="text-center mt-4 p-4 bg-light rounded border border-dashed">
                                <i class="mdi mdi-account-off text-muted mb-2" style="font-size: 40px;"></i>
                                <h5 class="text-muted">No Members Found</h5>
                                <p class="small text-secondary mb-0">You currently do not have any members in your downline.</p>
                            </div>
                        <?php endif; ?>

                    </div>

                </div>
                <?php include "associate-footer.php"; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/hoverable-collapse.js"></script>
    <script src="../resources/js/template.js"></script>

    <script>
        $(document).ready(function() {
            
            // Individual Toggle Button Click
            $('.btn-toggle').on('click', function(e) {
                e.preventDefault();
                
                var $btn = $(this);
                var $icon = $btn.find('i');
                // Find the direct UL child of the LI that contains this button
                var $childUl = $btn.closest('li').children('ul'); 

                if ($childUl.is(':visible')) {
                    // Collapse
                    $childUl.slideUp(250);
                    $btn.removeClass('open');
                    $icon.removeClass('mdi-minus').addClass('mdi-plus');
                } else {
                    // Expand
                    $childUl.slideDown(250);
                    $btn.addClass('open');
                    $icon.removeClass('mdi-plus').addClass('mdi-minus');
                }
            });

            // Expand All Logic
            $('#btnExpandAll').on('click', function() {
                // Slide down all ULs inside the tree
                $('.genealogy-tree ul').slideDown(250);
                
                // Change all buttons to Minus (-)
                $('.btn-toggle').addClass('open');
                $('.btn-toggle i').removeClass('mdi-plus').addClass('mdi-minus');
            });

            // Collapse All Logic
            $('#btnCollapseAll').on('click', function() {
                // Find the root UL (the one directly under the logged-in user)
                var $rootUl = $('.genealogy-tree > ul > li > ul');
                
                // Hide all ULs EXCEPT the root one
                $('.genealogy-tree ul ul').slideUp(250);
                
                // Change all buttons to Plus (+) EXCEPT the root button
                $('.btn-toggle').removeClass('open');
                $('.btn-toggle i').removeClass('mdi-minus').addClass('mdi-plus');
                
                // Ensure Root Button remains open if tree exists
                var $rootBtn = $('.root-member .btn-toggle');
                if($rootBtn.length) {
                    $rootBtn.removeClass('open').addClass('open');
                    $rootBtn.find('i').removeClass('mdi-plus').addClass('mdi-plus'); 
                    // Actually, if we collapse all, even the root user should close. 
                    // If you want root to close too:
                }
            });

        });
    </script>
</body>
</html>