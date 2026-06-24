<?php
session_start();
session_destroy();
header("Location: ../../Customer_Login.php");
exit();