<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Update Profile';

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Get current user data
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($full_name)) {
        $message = 'Full name is required!';
        $message_type = 'error';
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Valid email is required!';
        $message_type = 'error';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $message = 'Passwords do not match!';
        $message_type = 'error';
    } elseif (!empty($password) && strlen($password) < 6) {
        $message = 'Password must be at least 6 characters long!';
        $message_type = 'error';
    } else {
        // Prepare update data
        $update_data = [
            'full_name' => $full_name,
            'email' => $email
        ];
        
        // Only update password if provided
        if (!empty($password)) {
            $update_data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        
        try {
            $db->update('users', $update_data, 'id = ?', [$user_id]);
            
            // Update session data
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            
            logActivity('Profile Update', 'Admin updated their profile');
            
            $message = 'Profile updated successfully!';
            $message_type = 'success';
            
            // Refresh user data
            $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
        } catch (Exception $e) {
            $message = 'Error updating profile: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-edit"></i> Update Profile</h1>
</div>

<?php if (!empty($message)): ?>
<div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?>">
    <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
    <?php echo $message; ?>
</div>
<?php endif; ?>

<div class="card" style="max-width: 500px;">
    <div class="card-header">
        <h3>Update Your Information</h3>
    </div>
    <div class="card-body">
        <form method="POST" class="form-group">
            <div class="form-group">
                <label for="username">Username (Cannot be changed)</label>
                <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                <small class="text-muted">Username is permanent and cannot be changed</small>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="role">Role (Cannot be changed)</label>
                <input type="text" id="role" class="form-control" value="<?php echo ucfirst($user['role']); ?>" disabled>
            </div>
            
            <hr style="margin: 30px 0;">
            
            <h4 style="margin-bottom: 20px;">Change Password (Optional)</h4>
            
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                <small class="text-muted">Minimum 6 characters</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm your new password">
            </div>
            
            <div class="form-group" style="margin-top: 30px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                <a href="dashboard.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
            
            <div class="alert alert-info" style="margin-top: 20px;">
                <i class="fas fa-info-circle"></i>
                <strong>Account Information:</strong><br>
                Created: <?php echo formatDateGH($user['created_at']); ?><br>
                Last Login: <?php echo $user['last_login'] ? formatDateTimeGH($user['last_login']) : 'Never'; ?>
            </div>
        </form>
    </div>
</div>

<style>
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--text-dark);
}

.form-control {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid var(--border-color);
    border-radius: 6px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
}

.form-control:disabled {
    background-color: var(--bg-light);
    color: var(--text-muted);
    cursor: not-allowed;
}

.text-muted {
    color: var(--text-muted);
    font-size: 12px;
}

.card {
    margin: 20px auto;
}

.card-header {
    background-color: var(--primary-color);
    color: white;
    padding: 20px;
    border-radius: 8px 8px 0 0;
}

.card-header h3 {
    margin: 0;
    font-size: 18px;
}

.card-body {
    padding: 30px;
}

.alert {
    padding: 15px 20px;
    border-radius: 6px;
    margin-bottom: 20px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-info {
    background-color: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.btn {
    display: inline-block;
    padding: 10px 20px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    border: none;
    transition: all 0.3s;
    text-decoration: none;
    margin-right: 10px;
}

.btn-primary {
    background-color: var(--primary-color);
    color: white;
}

.btn-primary:hover {
    background-color: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
}

.btn-outline {
    background-color: transparent;
    color: var(--primary-color);
    border: 2px solid var(--primary-color);
}

.btn-outline:hover {
    background-color: var(--primary-color);
    color: white;
}

hr {
    border: none;
    border-top: 1px solid var(--border-color);
}

h4 {
    color: var(--text-dark);
    font-size: 16px;
    margin-bottom: 15px;
}
</style>

<?php include '../includes/footer.php'; ?>
