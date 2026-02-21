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
    echo json_encode(['low_stock_count' => 0]);
    exit();
}

// Get low stock medicines count
$result = $conn->query("
    SELECT COUNT(*) as low_stock_count 
    FROM medicines 
    WHERE quantity <= reorder_level
")->fetch_assoc();

// Get expiring medicines
$expiring = $conn->query("
    SELECT COUNT(*) as expiring_count 
    FROM medicines 
    WHERE expiry_date IS NOT NULL 
    AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    AND expiry_date > CURDATE()
")->fetch_assoc();

// Get notifications for user
$user_notifications = [];
if (isAdmin()) {
    // Admin notifications
    $user_notifications = [
        'low_stock' => $result['low_stock_count'],
        'expiring' => $expiring['expiring_count'],
        'pending_orders' => 0,
        'today_sales' => $conn->query("SELECT COUNT(*) as count FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['count']
    ];
} else {
    // Sales person notifications
    $user_id = $_SESSION['user_id'];
    $user_notifications = [
        'today_sales' => $conn->query("SELECT COUNT(*) as count FROM sales WHERE served_by = $user_id AND DATE(sale_date) = CURDATE()")->fetch_assoc()['count'],
        'today_revenue' => $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE served_by = $user_id AND DATE(sale_date) = CURDATE()")->fetch_assoc()['total']
    ];
}

echo json_encode(array_merge($result, $expiring, $user_notifications));
?>