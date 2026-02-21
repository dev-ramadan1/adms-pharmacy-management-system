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
    echo json_encode([]);
    exit();
}

$id = $_GET['id'] ?? 0;

$result = $conn->query("SELECT * FROM medicines WHERE id = $id");
$medicine = $result->fetch_assoc();

echo json_encode($medicine ?: []);
?>