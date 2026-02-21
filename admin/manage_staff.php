<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Manage Staff';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $data = [
            'username' => $username,
            'password' => $password,
            'full_name' => $_POST['full_name'],
            'email' => $_POST['email'],
            'role' => $_POST['role'],
            'status' => 'active'
        ];
        
        $db->insert('users', $data);
        logActivity('Add Staff', "Added new staff: {$_POST['full_name']}");
        $message = 'Staff member added successfully!';
        $message_type = 'success';
        
    } elseif ($action === 'edit') {
        $id = $_POST['id'];
        $data = [
            'full_name' => $_POST['full_name'],
            'email' => $_POST['email'],
            'role' => $_POST['role'],
            'status' => $_POST['status']
        ];
        
        if (!empty($_POST['password'])) {
            $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        
        $db->update('users', $data, 'id = ?', [$id]);
        logActivity('Edit Staff', "Updated staff ID: $id");
        $message = 'Staff member updated successfully!';
        $message_type = 'success';
        
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $conn->query("UPDATE users SET status = 'inactive' WHERE id = $id");
        logActivity('Delete Staff', "Deactivated staff ID: $id");
        $message = 'Staff member deactivated!';
        $message_type = 'success';
    }
}

// Get all staff members
$staff = $conn->query("
    SELECT id, username, full_name, email, role, status, created_at, last_login 
    FROM users 
    WHERE role != 'admin' 
    ORDER BY created_at DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-users"></i> Manage Staff</h1>
    <button class="btn btn-primary" id="addStaffBtn">
        <i class="fas fa-user-plus"></i> Add New Staff
    </button>
</div>

<?php if (isset($message)): ?>
<div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?>">
    <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
    <?php echo $message; ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staff as $member): ?>
                <tr>
                    <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($member['username']); ?></td>
                    <td><?php echo htmlspecialchars($member['email']); ?></td>
                    <td><span class="badge badge-primary"><?php echo ucfirst($member['role']); ?></span></td>
                    <td>
                        <?php if ($member['status'] === 'active'): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php 
                        if ($member['last_login']) {
                            echo formatDateTimeGH($member['last_login']);
                        } else {
                            echo 'Never';
                        }
                        ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-outline edit-staff" 
                                    data-id="<?php echo $member['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($member['full_name']); ?>"
                                    data-username="<?php echo htmlspecialchars($member['username']); ?>"
                                    data-email="<?php echo htmlspecialchars($member['email']); ?>"
                                    data-role="<?php echo $member['role']; ?>"
                                    data-status="<?php echo $member['status']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($member['status'] === 'active'): ?>
                            <button class="btn btn-sm btn-danger delete-staff" 
                                    data-id="<?php echo $member['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($member['full_name']); ?>">
                                <i class="fas fa-user-slash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Staff Modal -->
<div class="modal" id="staffModal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-user"></i> <span id="modalTitle">Add New Staff</span></h3>
            <button class="close-modal">&times;</button>
        </div>
        <form method="POST" id="staffForm">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="staffId">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="password" id="passwordLabel">Password *</label>
                    <input type="password" id="password" name="password" class="form-control">
                    <small class="text-muted" id="passwordHelp">Leave blank to keep current password</small>
                </div>
                
                <div class="form-group">
                    <label for="role">Role *</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="sales">Sales Person</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                
                <div class="form-group" id="statusGroup" style="display: none;">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Staff
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteStaffModal" style="display: none;">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Deactivate Staff</h3>
            <button class="close-modal">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteStaffId">
            
            <div class="modal-body">
                <p>Are you sure you want to deactivate <strong id="deleteStaffName"></strong>?</p>
                <p class="text-muted">The staff member will no longer be able to access the system.</p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-user-slash"></i> Deactivate
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Add staff modal
document.getElementById('addStaffBtn').addEventListener('click', function() {
    document.getElementById('modalTitle').textContent = 'Add New Staff';
    document.getElementById('formAction').value = 'add';
    document.getElementById('staffForm').reset();
    document.getElementById('staffId').value = '';
    document.getElementById('passwordLabel').textContent = 'Password *';
    document.getElementById('password').required = true;
    document.getElementById('passwordHelp').style.display = 'none';
    document.getElementById('statusGroup').style.display = 'none';
    document.getElementById('staffModal').style.display = 'flex';
});

// Edit staff modal
document.querySelectorAll('.edit-staff').forEach(button => {
    button.addEventListener('click', function() {
        document.getElementById('modalTitle').textContent = 'Edit Staff';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('staffId').value = this.getAttribute('data-id');
        document.getElementById('full_name').value = this.getAttribute('data-name');
        document.getElementById('username').value = this.getAttribute('data-username');
        document.getElementById('email').value = this.getAttribute('data-email');
        document.getElementById('role').value = this.getAttribute('data-role');
        document.getElementById('status').value = this.getAttribute('data-status');
        
        document.getElementById('passwordLabel').textContent = 'New Password';
        document.getElementById('password').required = false;
        document.getElementById('passwordHelp').style.display = 'block';
        document.getElementById('statusGroup').style.display = 'block';
        
        document.getElementById('staffModal').style.display = 'flex';
    });
});

// Delete staff modal
document.querySelectorAll('.delete-staff').forEach(button => {
    button.addEventListener('click', function() {
        document.getElementById('deleteStaffId').value = this.getAttribute('data-id');
        document.getElementById('deleteStaffName').textContent = this.getAttribute('data-name');
        document.getElementById('deleteStaffModal').style.display = 'flex';
    });
});

// Close modals
document.querySelectorAll('.close-modal').forEach(button => {
    button.addEventListener('click', function() {
        this.closest('.modal').style.display = 'none';
    });
});

window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
});
</script>

<?php include '../includes/footer.php'; ?>