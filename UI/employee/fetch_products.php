<?php
include_once 'connectdb.php';

header('Content-Type: application/json');

if (isset($_GET['product_type_id']) && isset($_GET['phase_id'])) {
    $product_type_id = $_GET['product_type_id'];
    $phase_id = $_GET['phase_id'];

    $sql = "SELECT * FROM products WHERE product_type_id = ? and phase = ? and status = 'available'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_type_id, $phase_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($products);
} else {
    echo json_encode([]);
}
