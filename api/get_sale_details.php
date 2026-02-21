<?php
require_once '../config/database.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$sale_id) {
    echo json_encode(['error' => 'Invalid sale ID']);
    exit();
}

$stmt = $conn->prepare("SELECT * FROM sales WHERE id = ?");
$stmt->bind_param('i', $sale_id);
$stmt->execute();
$result = $stmt->get_result();
$sale = $result->fetch_assoc();
$stmt->close();

if (!$sale) {
    echo json_encode(['error' => 'Sale not found']);
    exit();
}

$stmt = $conn->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
$stmt->bind_param('i', $sale_id);
$stmt->execute();
$result = $stmt->get_result();
$items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
    'receipt_no' => $sale['receipt_no'],
    'customer_name' => $sale['customer_name'],
    'total_amount' => $sale['total_amount'],
    'payment_method' => $sale['payment_method'],
    'payment_status' => $sale['payment_status'],
    'served_by_name' => $sale['served_by_name'],
    'sale_date' => date('M d, Y \a\t g:i A', strtotime($sale['sale_date'])),
    'items' => $items
]);
?>