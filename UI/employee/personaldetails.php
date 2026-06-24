<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';


// Check if user is logged in
if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("SELECT password,member_id,full_name FROM adm_regist WHERE member_id=? AND password=?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['member_id'] === $sponsorid and $row['password'] === $sponsorpass) {
        $_SESSION['sponsor_id'] = $row['member_id'];
        $_SESSION['sponsor_pass'] = $row['password'];
        $_SESSION['sponsor_name'] = $row['full_name'];
    }
}

// Redirect the user to the login page if they're not logged in
if (!isset($_SESSION['sponsor_id'])) {
    header('location:../../login.php');
    exit();
}

$sponsor_id = $_SESSION['sponsor_id'];
$registdata = $pdo->prepare("SELECT * FROM adm_regist WHERE member_id = :sponsor_id");
$registdata->bindParam(':sponsor_id', $sponsor_id);
$registdata->execute();
$fetchmember = $registdata->fetch(PDO::FETCH_ASSOC);

$memberid = $fetchmember['member_id'];
$membername = $fetchmember['full_name'];
$membermobile = $fetchmember['contact_no'];
$memberemail = $fetchmember['email'];
$memberaddress = $fetchmember['communication_address'];
$memberdate = $fetchmember['doj'];
$passport_photo = $fetchmember['passport_photo']; // Fetched photo from DB

if (isset($_POST['update'])) {
    $new_email = $_POST['m_email'];
    $new_address = $_POST['address'];
    $new_district = $_POST['district_name'];
    $new_state = $_POST['state_name'];

    // Base Update Query
    $query_str = "UPDATE adm_regist SET email = :email, communication_address = :address, city = :district, native_place = :state";

   // Handle Image Upload
    $image_updated = false;
    $new_file_name = "";

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        
        // __DIR__ se current file (personaldetails.php) ka path milega
        // Wahan se ek step peeche (../) jaakar admin/member_document me jayenge
        $target_dir = __DIR__ . "/../admin/member_document/";
        
        // Check karte hain ki folder hai ya nahi, nahi toh banayega
        if (!file_exists($target_dir)) {
            if (!mkdir($target_dir, 0777, true)) {
                echo "<script>alert('Error: Directory create nahi ho pa rahi. Path: ". addslashes($target_dir) ."');</script>";
            }
        }

        // Folder writable hai ya nahi, uski cross-checking
        if (!is_writable($target_dir)) {
            echo "<script>alert('Strict Permission Error: Is path par write permission nahi hai -> ". addslashes($target_dir) ."');</script>";
        } else {
            $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
           // Member ID ke andar se '/' ko hata kar '-' bana denge
$safe_memberid = str_replace('/', '-', $memberid);
$new_file_name = "profile_" . $safe_memberid . "_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_file_name;

            $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
            if ($check !== false) {
                if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                    $query_str .= ", passport_photo = :passport_photo";
                    $image_updated = true;
                } else {
                    $error = error_get_last();
                    $error_msg = isset($error['message']) ? $error['message'] : 'Unknown Upload Error';
                    echo "<script>alert('Move Failed: " . addslashes($error_msg) . "');</script>";
                }
            } else {
                echo "<script>alert('Error: Jo file dali hai wo image nahi hai.');</script>";
            }
        }
    }
    $query_str .= " WHERE member_id = :memberid";
    $updateQuery = $pdo->prepare($query_str);

    // Bind parameters
    $updateQuery->bindParam(':email', $new_email);
    $updateQuery->bindParam(':address', $new_address);
    $updateQuery->bindParam(':district', $new_district);
    $updateQuery->bindParam(':state', $new_state);
    $updateQuery->bindParam(':memberid', $memberid);

    if ($image_updated) {
        // Saving only filename in DB. We will construct path while displaying.
        $updateQuery->bindParam(':passport_photo', $new_file_name);
    }

    if ($updateQuery->execute()) {
        echo "<script>alert('Your details have been updated successfully!'); window.location.href=window.location.href;</script>";
    } else {
        echo "<script>alert('Error updating details. Please try again!');</script>";
    }
}
?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Amitabh Builders & Developers | Personal Details</title>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">

    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">

    <style>
        /* Modern Profile Picture Styles */
        .profile-container {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-pic-wrapper {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4B49AC, #98BDFF);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 55px;
            font-weight: 600;
            margin: 0 auto 15px auto;
            border: 5px solid #ffffff;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            position: relative;
        }

        .profile-pic-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-btn-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .upload-btn-wrapper:hover .btn {
            background-color: #4B49AC;
            color: white;
            transition: background-color 0.3s ease;
            cursor: pointer;
        }

        .upload-btn-wrapper input[type=file] {
            font-size: 100px;
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
        }

        .modern-card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: none;
        }

        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e3e3e3;
        }

        .form-control:focus {
            border-color: #4B49AC;
            box-shadow: 0 0 0 0.2rem rgba(75, 73, 172, 0.25);
        }

        label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }

        i {
            color: yellow;
        }
    </style>

    <script>
        function display_ct7() {
            var x = new Date();
            var ampm = x.getHours() >= 12 ? ' PM' : ' AM';
            var hours = x.getHours() % 12;
            hours = hours ? hours : 12;
            hours = hours.toString().length == 1 ? '0' + hours.toString() : hours;
            var minutes = x.getMinutes().toString();
            minutes = minutes.length == 1 ? '0' + minutes : minutes;
            var seconds = x.getSeconds().toString();
            seconds = seconds.length == 1 ? '0' + seconds : seconds;
            var month = (x.getMonth() + 1).toString();
            month = month.length == 1 ? '0' + month : month;
            var dt = x.getDate().toString();
            dt = dt.length == 1 ? '0' + dt : dt;
            var x1 = dt + "-" + month + "-" + x.getFullYear() + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            document.getElementById('ct7').innerHTML = x1;
        }
        window.onload = function() {
            display_ct7();
            setInterval(display_ct7, 1000);
        };
    </script>
</head>

<body>
    <div class="wrapper">
        <div class="container-scroller">
            <div class="page-body-wrapper">

                <?php include "employeesidepanelheader.php"; ?>

                <div class="main-panel" style="padding: 15px;">
                    <div class="modern-card">
                        <div class="page-title text-center mb-4">
                            <h3 style="color: #333; font-weight: 700;">Personal Details</h3>
                            <p class="text-muted">Manage your profile information and picture</p>
                            <hr>
                        </div>

                        <form method="post" enctype="multipart/form-data">

                            <div class="row">
                                <div class="col-12 profile-container">
                                    <div class="profile-pic-wrapper">
                                        <?php if (!empty($passport_photo)): ?>
                                            <img src="/UI/admin/member_document/<?php echo htmlspecialchars($passport_photo); ?>" alt="Profile">
                                        <?php else: ?>
                                            <span><?php echo strtoupper(substr($membername, 0, 1)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="upload-btn-wrapper">
                                        <button class="btn btn-outline-primary rounded-pill px-3 shadow-sm">
                                            <i class="mdi mdi-camera"></i> Change Photo
                                        </button>
                                        <input type="file" name="profile_image" id="profile_image" accept="image/*" />
                                    </div>
                                    <small class="d-block text-muted mt-2" id="file-name-display">No new file chosen</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Full Name</label>
                                    <input name="m_name" type="text" value="<?php echo htmlspecialchars($membername); ?>" readonly="readonly" class="form-control bg-light">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Mobile Number</label>
                                    <input name="m_num" type="text" value="<?php echo htmlspecialchars($membermobile); ?>" readonly="readonly" class="form-control bg-light">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Email ID</label>
                                    <input name="m_email" type="email" value="<?php echo htmlspecialchars($memberemail); ?>" class="form-control">
                                </div>
                                <!-- <div class="col-md-6 mb-3">
                                    <label>District</label>
                                    <input name="district_name" type="text" value="<?php echo htmlspecialchars($fetchmember['city']); ?>" class="form-control">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>State</label>
                                    <input name="state_name" type="text" value="<?php echo htmlspecialchars($fetchmember['native_place']); ?>" class="form-control">
                                </div> -->
                                <div class="col-md-12 mb-4">
                                    <label>Address</label>
                                    <textarea name="address" rows="3" class="form-control"><?php echo htmlspecialchars($memberaddress); ?></textarea>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 text-center">
                                    <button type="submit" name="update" class="btn btn-primary btn-lg px-5 rounded-pill shadow-sm">
                                        Save Changes
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php include "employee-footer.php"; ?>
                </div>
            </div>

            <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
            <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
            <script src="../resources/js/off-canvas.js"></script>
            <script src="../resources/js/hoverable-collapse.js"></script>
            <script src="../resources/js/template.js"></script>

            <script>
                // Script to show selected file name dynamically
                document.getElementById('profile_image').addEventListener('change', function() {
                    var fileName = this.files[0] ? this.files[0].name : "No new file chosen";
                    document.getElementById('file-name-display').innerText = fileName;
                });
            </script>
        </div>
    </div>
</body>

</html>