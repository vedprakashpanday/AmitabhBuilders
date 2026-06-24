<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";   // Make sure $pdo connection is here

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


if(isset($_POST['member_id'])){

    $member_id = $_POST['member_id'];

    $sql = "
        SELECT total_due
        FROM emp_advance
        WHERE emp_id = :staff_id
          AND adv_type = 'FS'
          AND advance_status NOT IN ('DELETED','COMPLETED')
        ORDER BY adv_date ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':staff_id' => $member_id
    ]);

    $hasDue = 0;

    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        if((float)$row['total_due'] > 0){
            $hasDue = 1;
            break; // FIFO me pehla pending milte hi stop
        }
    }

    echo json_encode([
        'has_due' => $hasDue,
        'emp_id'  => $member_id
    ]);
}
?>