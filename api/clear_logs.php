<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    // First, check how many logs exist
    $count_query = "SELECT COUNT(*) as total FROM activity_log";
    $count_result = $conn->query($count_query);
    $count_data = $count_result->fetch_assoc();
    $total_logs = $count_data['total'];
    
    // Check how many are older than 30 days
    $old_query = "SELECT COUNT(*) as old_count FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $old_result = $conn->query($old_query);
    $old_data = $old_result->fetch_assoc();
    $old_count = $old_data['old_count'];
    
    // Delete activity logs older than 30 days
    $query = "DELETE FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    
    $deleted_count = $stmt->affected_rows;
    $stmt->close();
    
    if ($deleted_count > 0) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => "Successfully deleted $deleted_count old activity log entries. (Total logs: $total_logs, Old logs: $old_count)"
        ]);
    } else {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => "No logs older than 30 days found to delete. (Total logs: $total_logs, Old logs: $old_count)"
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
