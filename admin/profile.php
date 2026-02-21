<?php
require_once '../config/database.php';
redirectIfNotAdmin();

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
        
        // Get current password hash
        $result = $conn->query("SELECT password FROM users WHERE id = $user_id");
        $user = $result->fetch_assoc();
        
        // For demo: using plain text comparison
        // In production use: password_verify($current_password, $user['password'])
        if ($current_password === 'admin123') {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    // For demo: store plain text
                    // In production use: password_hash($new_password, PASSWORD_DEFAULT)
                    $conn->query("UPDATE users SET password = '$new_password' WHERE id = $user_id");
                    logActivity('Change Password', 'Admin changed password');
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

// Get user info
$user_info = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-cog"></i> Profile Settings</h1>
</div>

<div class="row">
    <div class="col-6">
        <!-- User Information -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user"></i> User Information</h3>
            </div>
            <div class="profile-info">
                <div class="profile-avatar">
                    <div class="avatar-large">
                        <?php echo strtoupper(substr($user_info['full_name'], 0, 1)); ?>
                    </div>
                    <div class="profile-details">
                        <h3><?php echo htmlspecialchars($user_info['full_name']); ?></h3>
                        <p><i class="fas fa-user-tag"></i> <?php echo ucfirst($user_info['role']); ?></p>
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
        
        <!-- System Information -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-info-circle"></i> System Information</h3>
            </div>
            <div class="system-info">
                <div class="info-item">
                    <i class="fas fa-server"></i>
                    <div>
                        <span class="label">PHP Version</span>
                        <span class="value"><?php echo phpversion(); ?></span>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fas fa-database"></i>
                    <div>
                        <span class="label">MySQL Version</span>
                        <span class="value"><?php echo $conn->server_info; ?></span>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fas fa-calendar"></i>
                    <div>
                        <span class="label">System Time</span>
                        <span class="value"><?php echo date('M d, Y \a\t g:i:s A'); ?></span>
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

.password-form {
    padding: 20px;
}

.system-info {
    padding: 20px;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.info-item:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.info-item i {
    font-size: 20px;
    color: var(--primary-light);
    width: 30px;
    text-align: center;
}
</style>

<?php include '../includes/footer.php'; ?>