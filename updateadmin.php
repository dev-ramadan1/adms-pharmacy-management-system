<?php
require_once 'config/database.php';

$page_title = 'Update Admin Credentials';

// Get admin user (assuming admin is the first admin user in the system)
$admin = $conn->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch_assoc();

if (!$admin) {
    die('Admin user not found in the system.');
}

$user_id = $admin['id'];
$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($full_name)) {
        $message = 'Full name is required!';
        $message_type = 'error';
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Valid email is required!';
        $message_type = 'error';
    } elseif (!empty($new_password) && $new_password !== $confirm_password) {
        $message = 'Passwords do not match!';
        $message_type = 'error';
    } elseif (!empty($new_password) && strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters long!';
        $message_type = 'error';
    } else {
        // Prepare update data
        $update_data = [
            'full_name' => $full_name,
            'email' => $email
        ];
        
        // Update password if new password is provided
        if (!empty($new_password)) {
            $update_data['password'] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        try {
            $db->update('users', $update_data, 'id = ?', [$user_id]);
            
            $message = 'Credentials updated successfully!';
            $message_type = 'success';
            
            // Refresh admin data
            $admin = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
        } catch (Exception $e) {
            $message = 'Error updating credentials: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - ADMS Pharmacy</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .update-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #1a472a 0%, #2d6a4f 100%);
        }
        
        .update-card {
            background: white;
            border-radius: 15px;
            padding: 0;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .update-header {
            background: linear-gradient(135deg, #1a472a 0%, #2d6a4f 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .update-header h1 {
            margin: 0;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .update-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #2d6a4f;
            box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-size: 12px;
        }
        
        .divider {
            border: none;
            border-top: 2px solid #eee;
            margin: 30px 0;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background-color: #2d6a4f;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #1a472a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
        }
        
        .btn-secondary {
            background-color: #e9ecef;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .btn-secondary:hover {
            background-color: #dee2e6;
        }
        
        .info-box {
            background-color: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 6px;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
            color: #004085;
        }
        
        .info-box strong {
            display: block;
            margin-bottom: 8px;
        }
        
        .info-box div {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="update-container">
        <div class="update-card">
            <div class="update-header">
                <h1><i class="fas fa-user-shield"></i> Update Admin Credentials</h1>
            </div>
            
            <div class="update-body">
                <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <!-- Account Info Section -->
                    <h3 style="color: #333; margin-bottom: 20px; font-size: 16px;">Account Information</h3>
                    
                    <div class="form-group">
                        <label for="username">Username (Cannot be changed)</label>
                        <input type="text" id="username" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled>
                        <small>Your username is permanent</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                    </div>
                    
                    <hr class="divider">
                    
                    <!-- Password Section -->
                    <h3 style="color: #333; margin-bottom: 20px; font-size: 16px;">Change Password (Optional)</h3>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current password">
                        <small>Minimum 6 characters. Leave blank to keep current password</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your new password">
                    </div>
                    
                    <!-- Submit Buttons -->
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                        <a href="admin/dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                    
                    <!-- Info Box -->
                    <div class="info-box">
                        <strong>Account Details:</strong>
                        <div>Role: <strong><?php echo ucfirst($admin['role']); ?></strong></div>
                        <div>Member Since: <strong><?php echo formatDateGH($admin['created_at']); ?></strong></div>
                        <div>Last Login: <strong><?php echo $admin['last_login'] ? formatDateTimeGH($admin['last_login']) : 'Never'; ?></strong></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
