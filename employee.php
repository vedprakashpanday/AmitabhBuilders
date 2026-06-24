<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'connectdb.php';

// error_reporting(0);        // this type of predefined function use to avoid some notices like warning type //
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Backend Logic Untouched[cite: 7]
if (isset($_POST['btn_login'])) {
    $sponsorid = $_POST['sponsor_id'];
    $sponsorpass = $_POST['sponsor_pass'];

    // Check if "Remember Me" checkbox is checked
    if (isset($_POST['remember_me']) && $_POST['remember_me'] == 'on') {
        setcookie('sponsor_login', json_encode(['sponsorid' => $sponsorid, 'sponsorpass' => $sponsorpass]), time() + 2592000, "/");
    } else {
        setcookie('sponsor_login', '', time() - 3600, "/");
    }

    // Verify login credentials
    $select = $pdo->prepare("SELECT * FROM adm_regist WHERE member_id = ? AND password = ?");
    $select->execute([$sponsorid, $sponsorpass]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // Check Aadhaar number in adm_regist using member_id
        $aadhar_check = $pdo->prepare("SELECT aadhar_no,designation FROM adm_regist WHERE member_id = ?");
        $aadhar_check->execute([$sponsorid]);
        $aadhar_row = $aadhar_check->fetch(PDO::FETCH_ASSOC);

        if ($aadhar_row && !empty($aadhar_row['aadhar_no'])) {
            // Aadhaar exists, proceed with login
            $_SESSION['sponsor_id'] = $row['member_id'];
            $_SESSION['sponsor_pass'] = $row['password'];
            $_SESSION['sponsor_name'] = $row['full_name'];
            $_SESSION['status'] = $row['emp_status'];
            $_SESSION['designation'] = $aadhar_row['designation'];

            header("Refresh:1; url=UI/employee/index.php");
        } else {
            // Aadhaar missing, set session variable to trigger modal
            $_SESSION['kyc_required'] = $sponsorid;
            $errormsg = 'kyc_required';
        }
    } else {
        $errormsg = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Employee Login | Amitabh Builders & Developers</title>

    <!-- Place favicon.ico in the root directory -->
    <link rel="shortcut icon" type="image/x-icon" href="icon/harihomes1-fevicon.png">

    <!-- Dependencies -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/animate.css">
    <link rel="stylesheet" href="css/main.css">

    <style>
        :root {
            --brand-orange: #ff6600;
            --brand-navy: #0A1D37;
            --light-bg: #FCFBF7;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', sans-serif;
            color: #333;
            font-size: 1.05rem;
        }

        /* PREMIUM AUTHENTICATION LAYOUT */
        .auth-section {
            /* Huge padding to completely clear sticky header without any breadcrumbs */
            padding: 160px 15px 100px 15px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top left, rgba(255, 102, 0, 0.05), transparent 40%),
                radial-gradient(circle at bottom right, rgba(10, 29, 55, 0.05), transparent 40%);
        }

        .auth-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            padding: 50px 40px;
            border-top: 5px solid var(--brand-navy);
            /* Differentiated color for Employee */
            width: 100%;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .auth-title {
            color: var(--brand-navy);
            font-weight: 800;
            font-size: 2.2rem;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .auth-subtitle {
            color: #666;
            font-size: 1.1rem;
        }

        /* FORM INPUTS */
        .form-label {
            font-weight: 600;
            color: var(--brand-navy);
            margin-bottom: 8px;
            font-size: 1rem;
        }

        .modern-input {
            background: #f9f9fc;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px 20px;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .modern-input:focus {
            outline: none;
            border-color: var(--brand-navy);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(10, 29, 55, 0.1);
        }

        /* REMEMBER ME CHECKBOX */
        .custom-checkbox .form-check-input {
            width: 20px;
            height: 20px;
            margin-top: 3px;
            cursor: pointer;
        }

        .custom-checkbox .form-check-input:checked {
            background-color: var(--brand-navy);
            border-color: var(--brand-navy);
        }

        .custom-checkbox .form-check-label {
            margin-left: 10px;
            font-size: 1rem;
            cursor: pointer;
            color: #555;
        }

        /* SUBMIT BUTTON */
        .btn-auth {
            background: var(--brand-orange);
            color: #fff;
            border: none;
            padding: 15px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1.15rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .btn-auth:hover {
            background: var(--brand-navy);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(10, 29, 55, 0.2);
        }

        /* ERROR ALERT */
        .alert-custom {
            border-radius: 10px;
            font-weight: 600;
            text-align: center;
            margin-top: 20px;
            padding: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .auth-section {
                padding-top: 140px;
            }

            .auth-card {
                padding: 40px 25px;
            }

            .auth-title {
                font-size: 1.8rem;
            }
        }
    </style>
</head>

<body>

    <!-- Include Header Cleanly -->
    <?php include 'header.php'; ?>

    <main>
        <!-- Centered Login Section (No Breadcrumbs) -->
        <section class="auth-section">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-5 col-md-7 col-sm-10">
                        <div class="auth-card">
                            <div class="auth-header">
                                <h2 class="auth-title">Employee Portal</h2>
                                <p class="auth-subtitle">Sign in to access your dashboard</p>
                            </div>

                            <!-- Backend variables match exactly with source -->
                            <form action="" method="post">
                                <div>
                                    <label class="form-label">Employee ID</label>
                                    <input type="text" class="modern-input" placeholder="Enter your Employee ID" name="sponsor_id" required>
                                </div>

                                <div>
                                    <label class="form-label">Password</label>
                                    <input type="password" class="modern-input" placeholder="Enter password" name="sponsor_pass" required>
                                </div>

                                <div class="form-check custom-checkbox mb-3">
                                    <input type="checkbox" class="form-check-input" name="remember_me" id="remember_me">
                                    <label class="form-check-label" for="remember_me">Keep me logged in</label>
                                </div>

                                <button type="submit" class="btn-auth" name="btn_login">Secure Login <i class="bi bi-box-arrow-in-right ms-2"></i></button>

                                <?php if (isset($errormsg) && $errormsg == 'error') { ?>
                                    <div class="alert alert-danger alert-custom">
                                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Invalid Employee ID or Password
                                    </div>
                                <?php } ?>

                                <?php if (isset($errormsg) && $errormsg == 'kyc_required') { ?>
                                    <script>
                                        document.addEventListener('DOMContentLoaded', function() {
                                            var kycModal = new bootstrap.Modal(document.getElementById('kycModal'));
                                            kycModal.show();
                                        });
                                    </script>
                                <?php } ?>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- KYC Modal (Styled beautifully via bootstrap 5) -->
    <div class="modal fade" id="kycModal" tabindex="-1" aria-labelledby="kycModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <div class="modal-header bg-warning text-dark border-0" style="border-top-left-radius: 15px; border-top-right-radius: 15px;">
                    <h5 class="modal-title fw-bold" id="kycModalLabel"><i class="bi bi-shield-lock-fill me-2"></i> KYC Verification Required</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-4">Please complete your Aadhaar KYC to proceed securely with your login.</p>
                    <form action="kyc_submit.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="sponsor_id" value="<?php echo isset($_SESSION['kyc_required']) ? htmlspecialchars($_SESSION['kyc_required']) : ''; ?>">

                        <div class="mb-4">
                            <label for="aadhar_number" class="form-label fw-bold">Aadhaar Number</label>
                            <input type="text" class="modern-input mb-0" name="aadhar_number" placeholder="Enter 12-digit Aadhaar" required pattern="[0-9]{12}" title="Aadhaar number must be exactly 12 digits">
                        </div>

                        <div class="mb-4">
                            <label for="address_proof_file" class="form-label fw-bold">Address Proof (Select images/PDF)</label>
                            <input type="file" class="form-control" style="padding: 12px;" name="address_proof_file[]" accept=".pdf,.jpg,.jpeg,.png" multiple required>
                        </div>

                        <button type="submit" class="btn-auth mt-2" name="btn_kyc_submit">Submit KYC Documents</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Include Footer Cleanly -->
    <?php include 'footer.php'; ?>

    <!-- JS Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- LEGACY ASP.NET & VALIDATION SCRIPTS (KEPT UNTOUCHED FOR SAFETY) -->
    <div class="aspNetHidden" style="display:none;">
        <input type="hidden" name="__EVENTTARGET" id="__EVENTTARGET" value="">
        <input type="hidden" name="__EVENTARGUMENT" id="__EVENTARGUMENT" value="">
        <input type="hidden" name="__VIEWSTATE" id="__VIEWSTATE" value="/wEPDwULLTE4OTIxOTg5NjIPZBYCZg9kFgICAw9kFgICAQ9kFgICAQ8PFgIeB1Zpc2libGVoZGRkQ079n1uVoJFXqMZpc32D1rLuVZbZwGZr1A54h7v7iWI=">
        <input type="hidden" name="__VIEWSTATEGENERATOR" id="__VIEWSTATEGENERATOR" value="B8B84CAE">
        <input type="hidden" name="__EVENTVALIDATION" id="__EVENTVALIDATION" value="/wEdAATsDte+vC+3Vry32dWlORwN9nsvgpcFVLgi4qzbwR9V0Hjjswiyhm+g6KodwobC/fPWEk3uQd90Y7TvVghyoMnc24S4mVSOlfvnTuxILBPzGl2qiSajGs4xVOndv/9xqEc=">
    </div>

    <script type="text/javascript">
        //<![CDATA[
        var theForm = document.forms['form1'];
        if (!theForm) {
            theForm = document.form1;
        }

        function __doPostBack(eventTarget, eventArgument) {
            if (!theForm.onsubmit || (theForm.onsubmit() != false)) {
                theForm.__EVENTTARGET.value = eventTarget;
                theForm.__EVENTARGUMENT.value = eventArgument;
                theForm.submit();
            }
        }

        function WebForm_OnSubmit() {
            if (typeof(ValidatorOnSubmit) == "function" && ValidatorOnSubmit() == false) return false;
            return true;
        }
        var Page_Validators = new Array(document.getElementById("ContentPlaceHolder1_RequiredFieldValidator1"), document.getElementById("ContentPlaceHolder1_RequiredFieldValidator2"));
        var ContentPlaceHolder1_RequiredFieldValidator1 = document.all ? document.all["ContentPlaceHolder1_RequiredFieldValidator1"] : document.getElementById("ContentPlaceHolder1_RequiredFieldValidator1");
        if (ContentPlaceHolder1_RequiredFieldValidator1) {
            ContentPlaceHolder1_RequiredFieldValidator1.controltovalidate = "ContentPlaceHolder1_txtUserName";
            ContentPlaceHolder1_RequiredFieldValidator1.focusOnError = "t";
            ContentPlaceHolder1_RequiredFieldValidator1.errormessage = "Required";
            ContentPlaceHolder1_RequiredFieldValidator1.display = "None";
            ContentPlaceHolder1_RequiredFieldValidator1.validationGroup = "login";
            ContentPlaceHolder1_RequiredFieldValidator1.evaluationfunction = "RequiredFieldValidatorEvaluateIsValid";
            ContentPlaceHolder1_RequiredFieldValidator1.initialvalue = "";
        }
        var ContentPlaceHolder1_RequiredFieldValidator2 = document.all ? document.all["ContentPlaceHolder1_RequiredFieldValidator2"] : document.getElementById("ContentPlaceHolder1_RequiredFieldValidator2");
        if (ContentPlaceHolder1_RequiredFieldValidator2) {
            ContentPlaceHolder1_RequiredFieldValidator2.controltovalidate = "ContentPlaceHolder1_txtPassword";
            ContentPlaceHolder1_RequiredFieldValidator2.focusOnError = "t";
            ContentPlaceHolder1_RequiredFieldValidator2.errormessage = "Required";
            ContentPlaceHolder1_RequiredFieldValidator2.display = "None";
            ContentPlaceHolder1_RequiredFieldValidator2.validationGroup = "login";
            ContentPlaceHolder1_RequiredFieldValidator2.evaluationfunction = "RequiredFieldValidatorEvaluateIsValid";
            ContentPlaceHolder1_RequiredFieldValidator2.initialvalue = "";
        }
        var Page_ValidationActive = false;
        if (typeof(ValidatorOnLoad) == "function") {
            ValidatorOnLoad();
        }

        function ValidatorOnSubmit() {
            if (Page_ValidationActive) {
                return ValidatorCommonOnSubmit();
            } else {
                return true;
            }
        }
        //]]>
    </script>
</body>

</html>