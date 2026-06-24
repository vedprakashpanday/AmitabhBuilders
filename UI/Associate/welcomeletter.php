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
$registdata = $pdo->prepare("SELECT * FROM tbl_regist WHERE mem_sid = :sponsor_id");
$registdata->bindParam(':sponsor_id', $sponsor_id);
$registdata->execute();
$fetchmember = $registdata->fetch(PDO::FETCH_ASSOC);

$memberid = $fetchmember['mem_sid'];
$membername = $fetchmember['m_name'];
$membermobile = $fetchmember['m_num'];
$memberemail = $fetchmember['m_email'];
$memberaddress = $fetchmember['address'];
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
                <div class="container-fluid page-body-wrapper">
                    <?php include "associate-headersidepanel.php"; ?>
                    <div class="main-panel">

                        <div class="" style="padding: 0px;">


                            <div style="background: #fff; padding: 20px; border: 2px solid #fff; box-shadow: 1px 3px 12px 4px #988f8f;">
                                <div class="col-md-12">
    <h2>Welcome Letter</h2>
    <hr>
    
    <p>Dear,
         <!-- <b><?= $membername ?></b></p> -->

    <div class="table-responsive">
        <table class="table table-bordered table-striped" style="width: 100%; table-layout: fixed;">
            <tbody>
                <tr>
                    <th style="width: 10%; background-color: #f2f2f2;">User Id</th>
                    <td style="width: 23.33%;"><?= $memberid ?></td>
                    
                    <th style="width: 10%; background-color: #f2f2f2;">Name</th>
                    <td style="width: 23.33%;"><?= $membername ?></td>
                    
                    <th style="width: 10%; background-color: #f2f2f2;">Designation</th>
                    <td style="width: 23.34%;"><?= $designation ?></td>
                </tr>

                <tr>
                    <th style="background-color: #f2f2f2;">Mobile No.</th>
                    <td><?= $membermobile ?></td>
                    
                    <th style="background-color: #f2f2f2;">Status</th>
                    <td>Active</td>
                    
                    <th style="background-color: #f2f2f2;">Joining Date</th>
                    <td><?= $memberdate; ?></td>
                </tr>

                <tr>
                    <th style="background-color: #f2f2f2;">Address</th>
                    <td colspan="5"><?= $memberaddress ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
                            <div class="col-md-12 pt-3" style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; line-height: 1.6;">
    
    
    
    <p>
        At the outset, I extend my warm greetings and best wishes to all of you. It gives me great pleasure to welcome you to our dynamic and forward-looking marketing team at <b>Amitabh Builders and Developers Pvt. Ltd.</b> In today’s fast-evolving real estate market, success belongs to those who remain proactive, innovative, and customer-focused. Our organization firmly believes in empowering individuals who are willing to take initiative, build meaningful relationships, and achieve growth through their dedication, professionalism, and performance.
    </p>

    <p>
        As members of our marketing team, you play a vital role in connecting people with their dream homes and promising investment opportunities. Your efforts not only contribute to the company’s expansion and reputation but also help many families realize their aspiration of owning land or a home. In this commission-based marketing model, your success is directly linked with your performance, commitment, and ability to build trust with clients.
    </p>

    <p>
        We encourage you to adopt modern marketing practices and make full use of digital tools, data insights, and customer-centric communication. By understanding market trends and maintaining strong relationships with clients, customers, and business partners, you can unlock greater opportunities and maximize your earnings as well as your professional growth.
    </p>

    <div class="mt-4 mb-3 p-4 rounded" style="background-color: #f8f9fa; border-left: 4px solid #0d6efd;">
        <h5 class="fw-bold text-primary mb-3">At our organization, we strongly believe in the following core values:</h5>
        
        <ul style="list-style-type: none; padding-left: 0;">
            <li class="mb-3">
                <b class="text-dark">✔ Transparency & Trust</b><br>
                We strive to maintain clear and honest communication in every transaction so that our clients and marketing partners feel confident, respected, and secure.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Technology & Innovation</b><br>
                With the use of digital platforms, online booking systems, and modern marketing strategies, we aim to simplify processes, enhance transparency, and improve efficiency for both customers and marketing associates.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Affordable Housing for All</b><br>
                Our vision is to make property ownership accessible to the common man by developing affordable, well-planned, and reliable projects that transform aspirations into reality.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Compliance with Government Regulations</b><br>
                We strictly follow all government rules, RERA norms, and statutory requirements to ensure that every project we offer is legally sound, secure, and trustworthy.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Opportunities for Growth</b><br>
                Our commission-based marketing structure allows every associate to grow according to their effort, dedication, and network. There is no limit to what you can achieve with consistent performance, commitment, and determination.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Bright Future for Marketing Associates</b><br>
                At Amitabh Builders and Developers Pvt. Ltd., we believe that the success of our marketing associates defines the success of the company. With dedication, honesty, and strong client relationships, every marketing associate has the opportunity to build a stable, rewarding, and prosperous future in the real estate industry.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Professional Ethics & Integrity</b><br>
                We expect every marketing associate to uphold the highest standards of professionalism, honesty, and ethical conduct while interacting with clients and partners. Our reputation is built on trust, and every team member plays a vital role in protecting and strengthening that trust.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Continuous Learning & Skill Development</b><br>
                Our organization believes in continuous learning and professional development. Marketing associates are encouraged to enhance their knowledge of market trends, customer behavior, and modern sales strategies to achieve higher levels of performance and personal growth.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Teamwork & Collaboration</b><br>
                Although marketing performance is individually rewarding, we strongly believe that teamwork and collaboration create greater success. By supporting one another and sharing insights, we can collectively achieve extraordinary results.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Long-Term Customer Relationships</b><br>
                Our goal is not only to close transactions but also to build long-term relationships with our customers. A satisfied customer becomes our strongest ambassador and contributes to the sustainable growth of our organization.
            </li>
            <li class="mb-3">
                <b class="text-dark">✔ Employee Welfare & Health Support</b><br>
                We also believe that the well-being of our team members is essential for long-term success. Therefore, the company provides Health Insurance Policy benefits to eligible team members so that they and their families feel secure and supported during medical needs.
            </li>
            <li>
                <b class="text-dark">✔ Vision for the Future</b><br>
                With innovation, dedication, and a strong marketing network, we aspire to become a leading and trusted name in the real estate sector, delivering quality developments such as our prestigious Janki Villa Project, and creating opportunities for both our associates and our valued customers.
            </li>
        </ul>
    </div>

    <p>
        We believe that marketing is not just about selling property—it is about building relationships, understanding people’s needs, and helping them make one of the most important decisions of their lives. Through your professionalism, enthusiasm, and commitment, we can strengthen our reputation and continue to grow as a trusted name in the real estate sector.
    </p>

    <p>
        Let us work together with enthusiasm, integrity, and determination to create new opportunities, achieve higher milestones, and contribute to the development of modern and affordable living spaces for our communities.
    </p>

    <p class="fw-bold mt-4 text-primary">
        Once again, I warmly welcome you to the team and wish you great success in your journey with us.
    </p>

    <div class="mt-5">
        <p class="mb-0"><b>With Best Wishes,</b></p>
        <p class="mt-4 mb-0 fw-bold fs-5 text-dark">CMD</p>
        <p class="mb-0 fw-bold text-secondary">Amitabh Builders and Developers Pvt. Ltd.</p>
        <p class="text-muted" style="font-size: 13px;">(Management)</p>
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
                <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
                <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
                <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
                <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>

                <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
                <!-- endinject -->
                <!-- Plugin js for this page -->
                <script src="../resources/vendors/typeahead.js/typeahead.bundle.min.js"></script>
                <script src="../resources/vendors/select2/select2.min.js"></script>
                <!-- End plugin js for this page -->
                <!-- Plugin js for this page -->
                <script src="../resources/vendors/chart.js/Chart.min.js"></script>
                <script src="../resources/vendors/datatables.net/jquery.dataTables.js"></script>
                <script src="../resources/vendors/datatables.net-bs4/dataTables.bootstrap4.js"></script>
                <script src="../resources/js/dataTables.select.min.js"></script>
                <script src="../resources/js/custom.js"></script>
                <!-- End plugin js for this page -->
                <script src="../resources/vendors/moment/moment.min.js"></script>
                <script src="../resources/vendors/fullcalendar/fullcalendar.min.js"></script>

                <!-- inject:js -->
                <script src="../resources/js/off-canvas.js"></script>
                <script src="../resources/js/hoverable-collapse.js"></script>
                <script src="../resources/js/template.js"></script>
                <script src="../resources/js/settings.js"></script>
                <script src="../resources/js/todolist.js"></script>

                <script src="../resources/js/calendar.js"></script>
                <script src="../resources/js/tabs.js"></script>

                <!-- endinject -->
                <!-- Custom js for this page-->
                <script src="../resources/js/dashboard.js"></script>
                <script src="../resources/js/Chart.roundedBarCharts.js"></script>
                <!-- End custom js for this page-->
                <!-- Custom js for this page-->
                <script src="../resources/js/file-upload.js"></script>
                <script src="../resources/js/typeahead.js"></script>
                <script src="../resources/js/select2.js"></script>
                <!-- End custom js for this page-->

                <!-- plugin js for this page -->
                <script src="../resources/vendors/tinymce/tinymce.min.js"></script>
                <script src="../resources/vendors/quill/quill.min.js"></script>
                <script src="../resources/vendors/simplemde/simplemde.min.js"></script>
                <script src="../resources/js/editorDemo.js"></script>

                <!-- Custom js for this page-->
                <script src="../resources/js/data-table.js"></script>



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