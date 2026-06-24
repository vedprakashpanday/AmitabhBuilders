<?php
session_start();
include_once 'connectdb.php';

if (isset($_COOKIE['sponsor_login'])) {
    $login_data = json_decode($_COOKIE['sponsor_login'], true);
    $sponsorid = $login_data['sponsorid'];
    $sponsorpass = $login_data['sponsorpass'];

    $select = $pdo->prepare("select * from tbl_hire where sponsor_id='$sponsorid' AND  sponsor_pass='$sponsorpass'");
    $select->execute();
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row['sponsor_id'] === $sponsorid and $row['sponsor_pass'] === $sponsorpass) {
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


$sponsor_id = $_SESSION['sponsor_id']; // change this to session variable
$registdata = $pdo->prepare("SELECT * FROM adm_regist WHERE member_id = :sponsor_id");
$registdata->bindParam(':sponsor_id', $sponsor_id);
$registdata->execute();
$fetchmember = $registdata->fetch(PDO::FETCH_ASSOC);

$memberid = $fetchmember['member_id'];
$membername = $fetchmember['full_name'];
$membermobile = $fetchmember['contact_no'];
$memberemail = $fetchmember['email'];
$memberaddress = $fetchmember['communication_address'];
$designation = $fetchmember['designation'];
$memberdate = $fetchmember['date_time'];
?>


<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0">
    <title>
        Amitabh Builders & Developers
    </title>
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">

    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="../resources/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" type="text/css" href="../resources/js/select.dataTables.min.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/vendors/fullcalendar/fullcalendar.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link href="assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link href="../assets/css/vendor.bundle.base.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themify-icons.css">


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

            var x1 = dt + "-" + month + "-" + x.getFullYear();
            x1 = x1 + " " + hours + ":" + minutes + ":" + seconds + " " + ampm;
            document.getElementById('ct7').innerHTML = x1;
        }

        function startTime() {
            display_ct7();
            setInterval(display_ct7, 1000);
        }

        window.onload = startTime;
    </script>



</head>

<body>
    <form method="post" action="./welcomeletter.php" id="form1">

        <div class="wrapper p-0">
            <div class="container-scroller">


                <!-- partial -->
                <div class="page-body-wrapper">
                    <?php include "employeesidepanelheader.php"; ?>
                    <div class="main-panel">

                        <div class="" style="padding: 0px;">


                            <div style="background: #fff; padding: 20px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                <div class="col-md-12">
                                    <h2>Welcome Letter</h2>
                                    <hr>


                                    <p>Dear, <b><?= $membername ?></b></p>
                                    <div class="row">
                                        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-top: 10px">
                                            <p>
                                                <b><span>User Id: </span>
                                                    <span id=""><?= $memberid ?></span></b>
                                            </p>


                                        </div>
                                    </div>
                                    <!-- <div class="row">
                                        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-top: 15px">
                                            <p>
                                                <b>
                                                    <span>Name : </span>
                                                    <span id=""><?= $membername ?></span>
                                                </b>
                                            </p>
                                        </div>
                                    </div> -->

                                    <div class="row">
                                        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-top: 10px">
                                            <p>
                                                <b>
                                                    <span>Designation : </span>
                                                    <span id=""><?= $designation ?></span>
                                                </b>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-top: 10px">

                                            <p>
                                                <b>
                                                    <span>Mobile No. :</span>
                                                    <span id=""><?= "+91".$membermobile ?></span>
                                                </b>
                                            </p>


                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4 col-sm-6 col-xs-6" style="margin-top: 10px">

                                            <p>
                                                <b>
                                                    <span>Address :</span>

                                                    <span id=""><?= $memberaddress ?></span>


                                                </b>
                                            </p>

                                        </div>
                                    </div>
                                    <!-- <div class="row">
                                        <div class="col-md-12 col-sm-12 col-xs-12" style="margin-top: 15px">

                                            <p>
                                                <b>
                                                    <span>Status :</span>
                                                    <span id=""></span>
                                                </b>
                                            </p>

                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4 col-sm-6 col-xs-6" style="margin-top: 15px">

                                            <p>
                                                <b>
                                                    <span>Date of Joining : </span>
                                                    <span id=""><?= $memberdate; ?></span>
                                                </b>
                                            </p>

                                        </div>
                                    </div> -->
                                    <br>
                                </div>
                             <div class="col-md-12" style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; line-height: 1.6;">
    
    <h4 class="fw-bold text-center text-uppercase mb-4" style="letter-spacing: 1px;">Staff Welcome Letter</h4>

    <p class="mb-4"><b>Dear Team Member,</b></p>
    
    <p>
        At the outset, I extend my warm greetings and heartfelt congratulations to you on joining our organization. It gives me immense pleasure to welcome you to <b>Amitabh Builders and Developers Pvt. Ltd.</b>
    </p>

    <p>
        Our organization believes that the true strength of any company lies in its people. Every staff member plays an important role in shaping the growth, reputation, and success of the organization. Your skills, dedication, and commitment will contribute significantly to our collective progress and help us deliver quality services to our customers.
    </p>

    <p>
        At Amitabh Builders and Developers Pvt. Ltd., we are committed to building not only successful projects but also a positive and professional work environment where every employee is respected, supported, and encouraged to grow. We believe in teamwork, transparency, and continuous improvement, and we encourage every team member to share ideas, develop their skills, and work with confidence and integrity.
    </p>

    <p>
        Our goal is to create modern, reliable, and affordable real estate developments that improve the quality of life for our communities. One of our proud developments is the <b>Janki Villa Project</b>, which reflects our commitment to quality, trust, and customer satisfaction.
    </p>

    <p>
        As a member of our team, you are expected to uphold the values of professionalism, honesty, discipline, and responsibility in your work. Together, we will strive to maintain high standards of service and build long-term relationships with our customers and partners.
    </p>

    <p>
        At the same time, I would like to assure you that your professional growth and career development are also our responsibility. We believe that when our employees grow, the organization grows stronger. Therefore, we strive to provide a supportive environment where every team member can develop their skills, achieve their goals, and build a secure future.
    </p>

    <p>
        In addition, the company also believes in the well-being of its employees. Amitabh Builders and Developers Pvt. Ltd. provides Health Insurance Policy benefits to its eligible staff members, ensuring support and security for them and their families during medical needs.
    </p>

    <div class="mt-4 mb-4 p-4 rounded" style="background-color: #f8f9fa; border-left: 4px solid #0d6efd;">
        <h5 class="fw-bold text-primary mb-3">To maintain a professional and organized workplace, all staff members are expected to follow the basic office rules and guidelines:</h5>
        
        <ul style="list-style-type: none; padding-left: 0;">
            <li class="mb-3">
                <b class="text-dark">✔ Discipline & Professional Conduct</b><br>
                Every employee must maintain punctuality, sincerity, and professional behavior while performing their duties. Respectful communication with colleagues, seniors, and clients is essential for maintaining a healthy work culture.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Office Dress Code</b><br>
                All staff members are expected to follow a proper and decent dress code while attending office or meeting clients. Professional attire reflects the image and credibility of the organization.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Office Timings & Attendance</b><br>
                Employees are expected to report to work on time and maintain regular attendance. Timely completion of assigned tasks and responsibilities is essential for smooth operations.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Work Ethics & Responsibility</b><br>
                Each team member must perform their assigned responsibilities with honesty, dedication, and accountability. Maintaining confidentiality of company information and client details is also very important.
            </li>
            <li>
                <b class="text-dark">✔ Team Cooperation</b><br>
                A positive work environment is built through teamwork and mutual respect. Employees are encouraged to cooperate with colleagues and support each other to achieve organizational goals.
            </li>
        </ul>
    </div>

    <p>
        We believe that when employees grow, the organization grows with them. Therefore, we encourage you to perform your duties with enthusiasm, dedication, and a positive attitude so that together we can achieve new milestones of success.
    </p>

    <p class="fw-bold mt-4 text-primary">
        Once again, welcome to the organization. We look forward to your valuable contribution and wish you a successful and rewarding career with us.
    </p>

    <div class="mt-5">
        <p class="mb-0"><b>With Best Wishes,</b></p>
        <p class="mt-4 mb-0 fw-bold fs-5 text-dark">CMD</p>
        <p class="mb-0 fw-bold text-secondary">Amitabh Builders and Developers Pvt. Ltd.</p>
        <p class="text-muted" style="font-size: 13px;">(Developer of Janki Villa Project)</p>
    </div>

    <div class="clearfix"></div>
</div>
                            </div>
                        </div>

                        <?php include "associate-footer.php"; ?>
                    </div>




                </div>

                <a href="#" target="_blank">
                    <!-- partial -->
                </a>
                <!-- search box for options-->
              
                <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
                <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
                <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

             



            </div>
        </div>
        <style>
            i {
                color: yellow;
            }
        </style>
    </form>


</body><grammarly-desktop-integration data-grammarly-shadow-root="true"></grammarly-desktop-integration>

</html>