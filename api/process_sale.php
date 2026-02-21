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
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

$conn->begin_transaction();

try {
    // Generate receipt number
    $receipt_no = 'RCPT' . date('Ymd') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    
    // Insert sale
    $saleData = [
        'receipt_no' => $receipt_no,
        'customer_name' => $data['customer_name'],
        'total_amount' => $data['total_amount'],
        'payment_method' => $data['payment_method'],
        'served_by' => $_SESSION['user_id'],
        'served_by_name' => $_SESSION['full_name']
    ];
    
    $saleId = $db->insert('sales', $saleData);
    
    // Insert sale items and update stock
    foreach ($data['items'] as $item) {
        $itemData = [
            'sale_id' => $saleId,
            'medicine_id' => $item['id'],
            'medicine_name' => $item['name'],
            'quantity' => $item['quantity'],
            'unit_price' => $item['price'],
            'total_price' => $item['total']
        ];
        
        $db->insert('sale_items', $itemData);
        
        // Update medicine stock using raw SQL
        $updateSql = "UPDATE medicines SET quantity = quantity - ? WHERE id = ?";
        $stmt = $conn->prepare($updateSql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $qty = (int)$item['quantity'];
        $id = (int)$item['id'];
        $stmt->bind_param('ii', $qty, $id);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        $stmt->close();
    }
    
    // Log activity
    logActivity('Sale', "Processed sale #{$saleId} for ₵{$data['total_amount']}");
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'receipt_id' => $saleId,
        'message' => 'Sale processed successfully'
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>