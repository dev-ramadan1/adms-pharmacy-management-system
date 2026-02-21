<?php
// This is included from header.php when needed
if (isLoggedIn()) {
    $notifications = [];
    
    if (isAdmin()) {
        // Get admin notifications
        $low_stock = $conn->query("SELECT COUNT(*) as count FROM medicines WHERE quantity <= reorder_level")->fetch_assoc()['count'];
        $expiring = $conn->query("SELECT COUNT(*) as count FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['count'];
        
        if ($low_stock > 0) {
            $notifications[] = [
                'type' => 'warning',
                'icon' => 'exclamation-triangle',
                'message' => "$low_stock medicines are low on stock",
                'link' => 'manage_medicines.php?filter=low_stock'
            ];
        }
        
        if ($expiring > 0) {
            $notifications[] = [
                'type' => 'danger',
                'icon' => 'calendar-times',
                'message' => "$expiring medicines expiring soon",
                'link' => 'manage_medicines.php?filter=expiring'
            ];
        }
    }
    
    // Show notifications if any
    if (!empty($notifications)): ?>
    <div class="notifications-dropdown">
        <div class="notifications-header">
            <h4>Notifications</h4>
            <span class="notification-count"><?php echo count($notifications); ?></span>
        </div>
        <div class="notifications-list">
            <?php foreach ($notifications as $notification): ?>
            <a href="<?php echo $notification['link']; ?>" class="notification-item notification-<?php echo $notification['type']; ?>">
                <i class="fas fa-<?php echo $notification['icon']; ?>"></i>
                <div class="notification-content">
                    <p><?php echo $notification['message']; ?></p>
                    <span class="notification-time">Just now</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif;
}
?>