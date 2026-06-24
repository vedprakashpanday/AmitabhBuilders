<?php
session_start();
include_once "connectdb.php";

$month = trim($_POST['followup_month']); // e.g., February
$month = ucfirst(strtolower($month));   // safe capitalization

// Manual month mapping
$months = [
    'January'   => '01',
    'February'  => '02',
    'March'     => '03',
    'April'     => '04',
    'May'       => '05',
    'June'      => '06',
    'July'      => '07',
    'August'    => '08',
    'September' => '09',
    'October'   => '10',
    'November'  => '11',
    'December'  => '12'
];

if (!isset($months[$month])) {
    echo json_encode([
        'error' => "Invalid month name: $month",
        'fromDate' => null,
        'toDate' => null,
        'data' => []
    ]);
    exit;
}

$monthNumber = $months[$month];
$year = date('Y'); // current year, ya fixed 2026

$fromDate = "$year-$monthNumber-01";
$toDate   = date("Y-m-t", strtotime($fromDate));



/**
 * Step 3: SQL
 */
$sql = "
    SELECT 
        cust_name,
        assigned_telecaller,
        mobile,
        alternate_no,
        address,
        date,
        interested_for,
        status,
        followup_date,
        followup_month,
        remark,
        email,
        reference,
        refer_by,
        required_for,
        budget
    FROM interested_customer
    WHERE 
    followup_month = :month OR
        followup_date BETWEEN :from_date AND :to_date
    ORDER BY followup_date ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':month'     => $month,
    ':from_date' => $fromDate,
    ':to_date'   => $toDate
]);

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * Step 4: Final JSON response
 */
echo json_encode([
    'fromDate' => $fromDate,
    'toDate'   => $toDate,
    'total'    => count($data),
    'data'     => $data
]);