<?php
session_start();
include "connectdb.php";

$current_user_type='member'; // 🔥 Default to employee for testing, change as needed
try {
    // 🔥 SQL: सिर्फ सबसे लेटेस्ट रूल उठाना (ORDER BY id DESC LIMIT 1)
    $sql = "SELECT rules, created_at FROM rules_regulations 
            WHERE type = ? 
            ORDER BY id DESC LIMIT 1";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$current_user_type]);
    $latest_rule = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Rules & Regulations | Portal</title>
    
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    
    <style>
        .rules-container {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-top: 20px;
            border-top: 5px solid #242b47;
        }
        .last-updated {
            font-size: 12px;
            color: #888;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .rules-content {
            font-size: 15px;
            line-height: 1.8;
            color: #333;
        }
        /* Summernote content table fix */
        .rules-content table {
            width: 100% !important;
            border-collapse: collapse;
        }
        .rules-content table td, .rules-content table th {
            border: 1px solid #ddd;
            padding: 8px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                
                <?php include 'associate-headersidepanel.php'; ?>

                <div class="main-panel w-100 mx-3 my-3">
                <div class="content-wrapper">
                    
                    <div class="row">
                        <div class="col-md-10 mx-auto">
                            <div class="rules-container">
                                <h3 class="font-weight-bold text-dark mb-2">
                                    <i class="mdi mdi-book-open-page-variant text-primary"></i> 
                                    Rules & Regulations
                                </h3>
                                
                                <?php if($latest_rule): ?>
                                    <div class="last-updated">
                                        <i class="mdi mdi-clock-outline"></i> 
                                        Last Updated On: <?= date('d M Y, h:i A', strtotime($latest_rule['created_at'])) ?>
                                    </div>

                                    <div class="rules-content">
                                        <?= $latest_rule['rules'] ?>
                                    </div>
                                    
                                    

                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="mdi mdi-information-outline display-3 text-muted"></i>
                                        <p class="mt-3 text-muted">Abhi tak koi rules publish nahi kiye gaye hain.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    </div>

 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="../resources/js/off-canvas.js"></script>
    <script src="../resources/js/template.js"></script>
</body>
</html>