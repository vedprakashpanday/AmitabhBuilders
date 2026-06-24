<?php
session_start();
include_once 'connectdb.php';

// Backend Logic Untouched[cite: 8]
// Check if user is already logged in
if (isset($_SESSION['customer_id'])) {
   header("Location: UI/CustomerP/index.php"); // Redirect to dashboard
   exit;
}

// Handle login request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
   $customer_id = trim($_POST['customer_id']);
   $password = trim($_POST['password']);

   if (!empty($customer_id) && !empty($password)) {
      $stmt = $pdo->prepare("SELECT * FROM customer_details WHERE customer_id = ? AND password = ?");
      $stmt->execute([$customer_id, $password]);
      $customer = $stmt->fetch();

      if ($customer) {
         $_SESSION['customer_id'] = $customer['customer_id']; // Store customer ID in session
         echo "<script>alert('Login Successful!'); window.location.href='UI/CustomerP/index.php';</script>";
      } else {
         $error = "Invalid Customer ID or Password.";
      }
   } else {
      $error = "Please enter both Customer ID and Password.";
   }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="utf-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
   <title>Customer Login | Amitabh Builders & Developers</title>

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
         background: radial-gradient(circle at center, rgba(255, 102, 0, 0.03), transparent 60%);
      }

      .auth-card {
         background: #ffffff;
         border-radius: 20px;
         box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
         padding: 50px 40px;
         /* Green accent to differentiate Customer from Employee/Associate */
         border-top: 5px solid #28a745;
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
         border-color: #28a745;
         /* Matches top border */
         background: #fff;
         box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
      }

      /* SUBMIT BUTTON */
      .btn-auth {
         background: #28a745;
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
         margin-top: 10px;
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
         margin-bottom: 25px;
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
                        <h2 class="auth-title">Customer Portal</h2>
                        <p class="auth-subtitle">Log in to view your property details</p>
                     </div>

                     <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-custom">
                           <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
                        </div>
                     <?php endif; ?>

                     <!-- Backend variables match exactly with source[cite: 8] -->
                     <form method="POST" action="">
                        <div>
                           <label class="form-label">Customer ID</label>
                           <input type="text" class="modern-input" placeholder="Enter your Customer ID" name="customer_id" required>
                        </div>

                        <div>
                           <label class="form-label">Password</label>
                           <input type="password" class="modern-input" placeholder="Enter your password" name="password" required>
                        </div>

                        <button type="submit" class="btn-auth" name="login">Access Dashboard <i class="bi bi-shield-lock ms-2"></i></button>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      </section>
   </main>

   <!-- Include Footer Cleanly -->
   <?php include 'footer.php'; ?>

   <!-- JS Scripts -->
   <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

   <!-- LEGACY ASP.NET & VALIDATION SCRIPTS (KEPT UNTOUCHED FOR SAFETY) -->
   <div class="aspNetHidden" style="display:none;">
      <input type="hidden" name="__EVENTTARGET" id="__EVENTTARGET" value="">
      <input type="hidden" name="__EVENTARGUMENT" id="__EVENTARGUMENT" value="">
      <input type="hidden" name="__VIEWSTATE" id="__VIEWSTATE" value="">
      <input type="hidden" name="__VIEWSTATEGENERATOR" id="__VIEWSTATEGENERATOR" value="">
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