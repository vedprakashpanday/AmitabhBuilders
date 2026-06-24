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

// Redirect the user to the login page if they're not logged in
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$sponsor_id = (string)$_SESSION['sponsor_id'];
$current_password = $_SESSION['sponsor_pass'];

// 1. Fetch Current Password to display
try {
    $sql_hire = "SELECT sponsor_pass FROM tbl_hire WHERE sponsor_id = :sponsor_id AND status = 'active'";
    $stmt_hire = $pdo->prepare($sql_hire);
    $stmt_hire->bindParam(':sponsor_id', $sponsor_id);
    
    if ($stmt_hire->execute()) {
        $pass = $stmt_hire->fetch(PDO::FETCH_ASSOC);
        if($pass) {
            $current_password = $pass['sponsor_pass'];
        }
    }
} catch (Exception $e) {
    // Ignore fetch error silently or log it
}

// 2. Handle Password Update Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btnUpdatePassword'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if the passwords match
    if ($new_password !== $confirm_password) {
        echo "<script>alert('Error: New Password and Confirm Password do not match!');</script>";
    } else {
        try {
            // Prepare and execute the SQL query to update the password in tbl_hire
            $sql_update = "UPDATE tbl_hire SET sponsor_pass = :new_password WHERE sponsor_id = :sponsor_id AND status = 'active'";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->bindParam(':new_password', $new_password);
            $stmt_update->bindParam(':sponsor_id', $sponsor_id);

            if ($stmt_update->execute()) {
                // Update session password as well so user doesn't get logged out
                $_SESSION['sponsor_pass'] = $new_password; 
                $current_password = $new_password; // Update variable for immediate UI reflection
                
                echo "<script>alert('Success: Password changed successfully!'); window.location.href=window.location.href;</script>";
            } else {
                throw new Exception("Error updating password. Please try again.");
            }
        } catch (Exception $e) {
            echo "<script>alert('" . addslashes($e->getMessage()) . "');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Change Password</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        .security-card {
            background: #fff;
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            max-width: 600px;
            margin: 0 auto;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e3e3e3;
            border-right: none;
        }
        .form-control:focus {
            border-color: #4B49AC;
            box-shadow: none;
        }
        .input-group-text.eye-icon {
            background: transparent;
            border: 1px solid #e3e3e3;
            border-left: none;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
            color: #6c757d;
        }
        .input-group:focus-within .form-control,
        .input-group:focus-within .eye-icon {
            border-color: #4B49AC;
        }
        label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }
        .current-pwd-box {
            background: #f8f9fa;
            border: 1px dashed #ced4da;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            margin-bottom: 25px;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class=" page-body-wrapper">
                
                <?php include "associate-headersidepanel.php"; ?>

                <div class="main-panel" style="padding: 15px">
                    <div class="security-card p-4 mt-4 col-6">
                        
                        <div class="text-center border-bottom pb-3 mb-4">
                            <h3 class="m-0" style="color: #333; font-weight: 700;">Account Security</h3>
                            <p class="text-muted mt-1">Update your login password securely</p>
                        </div>

                        <div class="current-pwd-box">
                            <p class="text-muted small mb-1">Your Current Password</p>
                            <h5 class="fw-bold text-primary m-0" style="letter-spacing: 2px;">
                                <?= htmlspecialchars($current_password) ?>
                            </h5>
                        </div>

                        <form method="POST" action="">
                            
                            <div class="mb-4">
                                <label>New Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-end-0">
                                        <i class="mdi mdi-lock-outline"></i>
                                    </span>
                                    <input type="password" id="new_password" name="new_password" class="form-control border-start-0" placeholder="Enter new password" required>
                                    <span class="input-group-text eye-icon" onclick="togglePassword('new_password', 'eyeIcon1')">
                                        <i class="mdi mdi-eye" id="eyeIcon1"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label>Confirm New Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-end-0">
                                        <i class="mdi mdi-lock-check"></i>
                                    </span>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control border-start-0" placeholder="Re-enter new password" required>
                                    <span class="input-group-text eye-icon" onclick="togglePassword('confirm_password', 'eyeIcon2')">
                                        <i class="mdi mdi-eye" id="eyeIcon2"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="text-center mt-4 pt-2">
                                <button type="submit" name="btnUpdatePassword" class="btn btn-primary btn-lg px-5 rounded-pill shadow-sm w-100 fw-bold">
                                    <i class="mdi mdi-content-save"></i> Update Password
                                </button>
                            </div>
                        </form>

                    </div>
                    <?php include "associate-footer.php"; ?>
                </div>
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
        function togglePassword(inputId, iconId) {
            var input = document.getElementById(inputId);
            var icon = document.getElementById(iconId);
            
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("mdi-eye");
                icon.classList.add("mdi-eye-off"); // Changed icon to crossed eye
            } else {
                input.type = "password";
                icon.classList.remove("mdi-eye-off");
                icon.classList.add("mdi-eye");
            }
        }
    </script>
</body>
</html>