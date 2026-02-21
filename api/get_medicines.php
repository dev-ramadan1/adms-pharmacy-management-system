<?php
require_once '../config/database.php';
header('Content-Type: application/json');

// Allow AJAX requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$search = $_GET['q'] ?? '';
$results = [];

if (!empty($search)) {
    try {
        $stmt = $conn->prepare("
            SELECT id, name, quantity, selling_price, cost_price 
            FROM medicines 
            WHERE name LIKE ? AND quantity > 0 
            ORDER BY name 
            LIMIT 20
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $searchTerm = "%$search%";
        $stmt->bind_param("s", $searchTerm);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $results[] = $row;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

echo json_encode($results);
?>