<?php
session_start();
include_once "connectdb.php";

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