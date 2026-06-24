<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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
if (isset($_POST['invoice_id'])) {
    $member_id = $_POST['member_id'];
    $invoice_id = $_POST['invoice_id'];
    $from_date = $_POST['from_date'] ?? '2000-01-01';
    $to_date = $_POST['to_date'] ?? '2099-12-31';

    // Query to fetch payment details for the selected member
    $query = "
        SELECT
            invoice_id,
            customer_name,
            productname,
            net_amount,
            payment_mode,
            payamount,
            cheque_number,
            bank_name,
            cheque_date,
            utr_number,
            due_amount,
            created_date
        FROM receiveallpayment
        WHERE invoice_id = :invoice_id
        AND (created_date BETWEEN :from_date AND :to_date OR created_date IS NULL)
        ORDER BY created_date DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([
        'invoice_id' => $invoice_id,
        'from_date' => $from_date,
        'to_date' => $to_date
    ]);
    $payment_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build the payment details table
    $output = "<h4>Payment Details for Member ID: $invoice_id</h4>";
    $output .= "<div class='table-responsive' style='overflow-x: scroll;'>";
    $output .= "<table class='table table-bordered'>";
    $output .= "<thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Customer Name</th>
                        <th>Product Name</th>
                        <th>Net Amount</th>
                        <th>Payment Mode</th>
                        <th>Pay Amount</th>
                        <th>Cheque Number</th>
                        <th>Bank Name</th>
                        <th>Cheque Date</th>
                        <th>UTR Number</th>
                        <th>Due Amount</th>
                        <th>Created Date</th>
                    </tr>
                </thead>
                <tbody>";

    if (!empty($payment_data)) {
        foreach ($payment_data as $row) {
            $output .= "<tr>";
            $output .= "<td>" . ($row['invoice_id'] ?: 'N/A') . "</td>";
            $output .= "<td>" . ($row['customer_name'] ?: 'N/A') . "</td>";
            $output .= "<td>" . ($row['productname'] ?: 'N/A') . "</td>";
            $output .= "<td>₹" . number_format(floatval($row['net_amount']) ?: 0, 2) . "</td>";
            $output .= "<td>" . ($row['payment_mode'] ?: 'N/A') . "</td>";
            $output .= "<td>₹" . number_format(floatval($row['payamount']) ?: 0, 2) . "</td>";
            $output .= "<td>" . ($row['cheque_number'] ?: 'N/A') . "</td>";
            $output .= "<td>" . ($row['bank_name'] ?: 'N/A') . "</td>";
            $output .= "<td>" . ($row['cheque_date'] ?: 'N/A') . "</td>";
            $output .= "<td>" . ($row['utr_number'] ?: 'N/A') . "</td>";
            $output .= "<td>₹" . number_format(floatval($row['due_amount']) ?: 0, 2) . "</td>";
            $output .= "<td>" . ($row['created_date'] ? date('d-m-Y', strtotime($row['created_date'])) : 'N/A') . "</td>";
            $output .= "</tr>";
        }
    } else {
        $output .= "<tr><td colspan='12'>No payment records found for this member.</td></tr>";
    }

    $output .= "</tbody></table></div>";
    echo $output;
}
