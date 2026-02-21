<?php
require_once '../config/database.php';
redirectIfNotSales();

$page_title = 'Profile Settings';

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // For demo: using plain text comparison
        if ($current_password === 'sales123') {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $conn->query("UPDATE users SET password = '$new_password' WHERE id = $user_id");
                    logActivity('Change Password', 'Sales person changed password');
                    $message = 'Password changed successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'New password must be at least 6 characters!';
                    $message_type = 'danger';
                }
            } else {
                $message = 'New passwords do not match!';
                $message_type = 'danger';
            }
        } else {
            $message = 'Current password is incorrect!';
            $message_type = 'danger';
        }
    }
}

// Get user info and performance stats
$user_info = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Today's performance
$today_stats = $conn->query("
    SELECT COUNT(*) as sales_count, 
           SUM(total_amount) as total_revenue,
           AVG(total_amount) as avg_sale
    FROM sales 
    WHERE served_by = $user_id 
    AND DATE(sale_date) = CURDATE()
")->fetch_assoc();

// This month's performance
$month_stats = $conn->query("
    SELECT COUNT(*) as sales_count, 
           SUM(total_amount) as total_revenue
    FROM sales 
    WHERE served_by = $user_id 
    AND MONTH(sale_date) = MONTH(CURDATE())
    AND YEAR(sale_date) = YEAR(CURDATE())
")->fetch_assoc();

include '../includes/header.php';
include '../includes/sales_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-cog"></i> Profile Settings</h1>
</div>

<div class="row">
    <div class="col-6">
        <!-- Profile Information -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user"></i> Your Profile</h3>
            </div>
            <div class="profile-info">
                <div class="profile-avatar">
                    <div class="avatar-large">
                        <?php echo strtoupper(substr($user_info['full_name'], 0, 1)); ?>
                    </div>
                    <div class="profile-details">
                        <h3><?php echo htmlspecialchars($user_info['full_name']); ?></h3>
                        <p><i class="fas fa-user-tag"></i> Sales Person</p>
                        <p><i class="fas fa-envelope"></i> <?php echo $user_info['email']; ?></p>
                        <p><i class="fas fa-user-circle"></i> <?php echo $user_info['username']; ?></p>
                    </div>
                </div>
                
                <div class="profile-stats">
                    <div class="stat">
                        <i class="fas fa-calendar-alt"></i>
                        <div>
                            <span class="label">Member Since</span>
                            <span class="value"><?php echo formatDateGH($user_info['created_at']); ?></span>
                        </div>
                    </div>
                    <div class="stat">
                        <i class="fas fa-sign-in-alt"></i>
                        <div>
                            <span class="label">Last Login</span>
                            <span class="value">
                                <?php 
                                if ($user_info['last_login']) {
                                    echo formatDateTimeGH($user_info['last_login']);
                                } else {
                                    echo 'Never';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Performance Stats -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-line"></i> Your Performance</h3>
            </div>
            <div class="performance-stats">
                <div class="perf-stat">
                    <div class="perf-icon today">
                        <i class="fas fa-sun"></i>
                    </div>
                    <div class="perf-info">
                        <h4>Today</h4>
                        <div class="perf-value"><?php echo $today_stats['sales_count'] ?? 0; ?> Sales</div>
                        <div class="perf-sub">₵<?php echo number_format($today_stats['total_revenue'] ?? 0, 2); ?></div>
                    </div>
                </div>
                
                <div class="perf-stat">
                    <div class="perf-icon month">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="perf-info">
                        <h4>This Month</h4>
                        <div class="perf-value"><?php echo $month_stats['sales_count'] ?? 0; ?> Sales</div>
                        <div class="perf-sub">₵<?php echo number_format($month_stats['total_revenue'] ?? 0, 2); ?></div>
                    </div>
                </div>
                
                <div class="perf-stat">
                    <div class="perf-icon avg">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="perf-info">
                        <h4>Avg. Sale Today</h4>
                        <div class="perf-value">₵<?php echo number_format($today_stats['avg_sale'] ?? 0, 2); ?></div>
                        <div class="perf-sub">Per transaction</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-6">
        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
            </div>
            
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="password-form">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                    <small class="text-muted">Must be at least 6 characters long</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" name="change_password" class="btn btn-primary">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>
        
        <!-- Quick Tips -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-lightbulb"></i> Sales Tips</h3>
            </div>
            <div class="tips-list">
                <div class="tip-item">
                    <i class="fas fa-comments text-primary"></i>
                    <div>
                        <h5>Engage Customers</h5>
                        <p>Always greet customers and ask if they need assistance.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <i class="fas fa-box text-success"></i>
                    <div>
                        <h5>Suggest Add-ons</h5>
                        <p>Recommend related products to increase basket size.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <i class="fas fa-clock text-warning"></i>
                    <div>
                        <h5>Efficient Service</h5>
                        <p>Process transactions quickly to serve more customers.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-avatar {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    border-bottom: 1px solid rgba(0,0,0,0.1);
}

.avatar-large {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: bold;
}

.profile-details h3 {
    margin: 0 0 10px 0;
    color: var(--primary-color);
}

.profile-details p {
    margin: 5px 0;
    color: var(--text-light);
    display: flex;
    align-items: center;
    gap: 10px;
}

.profile-stats {
    display: flex;
    padding: 20px;
    gap: 20px;
}

.stat {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1;
}

.stat i {
    font-size: 24px;
    color: var(--primary-light);
    width: 40px;
    text-align: center;
}

.stat .label {
    display: block;
    font-size: 12px;
    color: var(--text-light);
    text-transform: uppercase;
}

.stat .value {
    display: block;
    font-weight: 600;
    color: var(--primary-color);
}

.performance-stats {
    padding: 20px;
}

.perf-stat {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.perf-stat:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.perf-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.perf-icon.today {
    background: rgba(255, 193, 7, 0.1);
    color: #ff9800;
}

.perf-icon.month {
    background: rgba(76, 175, 80, 0.1);
    color: #4caf50;
}

.perf-icon.avg {
    background: rgba(33, 150, 243, 0.1);
    color: #2196f3;
}

.perf-info h4 {
    margin: 0 0 5px 0;
    color: var(--text-dark);
    font-size: 14px;
}

.perf-value {
    font-size: 18px;
    font-weight: 600;
    color: var(--primary-color);
}

.perf-sub {
    font-size: 12px;
    color: var(--text-light);
}

.tips-list {
    padding: 15px;
}

.tip-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 20px;
}

.tip-item:last-child {
    margin-bottom: 0;
}

.tip-item i {
    font-size: 20px;
    margin-top: 3px;
}

.tip-item h5 {
    margin: 0 0 5px 0;
    color: var(--primary-color);
}

.tip-item p {
    margin: 0;
    color: var(--text-light);
    font-size: 14px;
}
</style>

<?php include '../includes/footer.php'; ?>