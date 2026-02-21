<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Activity Log';

// Filters
$user_filter = $_GET['user'] ?? '';
$date_filter = $_GET['date'] ?? '';
$action_filter = $_GET['action'] ?? '';

// Build query
$where = [];
$params = [];

if ($user_filter) {
    $where[] = "user_id = ?";
    $params[] = $user_filter;
}

if ($date_filter === 'today') {
    $where[] = "DATE(created_at) = CURDATE()";
} elseif ($date_filter === 'yesterday') {
    $where[] = "DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($date_filter === 'week') {
    $where[] = "created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $where[] = "MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
}

if ($action_filter) {
    $where[] = "action LIKE ?";
    $params[] = "%$action_filter%";
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get activity logs
$query = "
    SELECT al.*, u.full_name, u.role
    FROM activity_log al
    LEFT JOIN users u ON al.user_id = u.id
    $where_clause
    ORDER BY al.created_at DESC
    LIMIT 100
";

$stmt = $conn->prepare($query);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get users for filter dropdown
$users = $conn->query("SELECT id, full_name, role FROM users ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-clipboard-list"></i> Activity Log</h1>
    <button class="btn btn-outline" id="clearLogs">
        <i class="fas fa-trash"></i> Clear Old Logs
    </button>
</div>

<!-- Filters -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter"></i> Filter Activities</h3>
    </div>
    <form method="GET" class="filter-form">
        <div class="row">
            <div class="col-3">
                <div class="form-group">
                    <label>User</label>
                    <select name="user" class="form-control" onchange="this.form.submit()">
                        <option value="">All Users</option>
                        <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo $user['role']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="col-3">
                <div class="form-group">
                    <label>Date Range</label>
                    <select name="date" class="form-control" onchange="this.form.submit()">
                        <option value="">All Time</option>
                        <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="yesterday" <?php echo $date_filter === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                        <option value="week" <?php echo $date_filter === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                        <option value="month" <?php echo $date_filter === 'month' ? 'selected' : ''; ?>>This Month</option>
                    </select>
                </div>
            </div>
            
            <div class="col-3">
                <div class="form-group">
                    <label>Action Type</label>
                    <select name="action" class="form-control" onchange="this.form.submit()">
                        <option value="">All Actions</option>
                        <option value="Login" <?php echo $action_filter === 'Login' ? 'selected' : ''; ?>>Login</option>
                        <option value="Logout" <?php echo $action_filter === 'Logout' ? 'selected' : ''; ?>>Logout</option>
                        <option value="Sale" <?php echo $action_filter === 'Sale' ? 'selected' : ''; ?>>Sales</option>
                        <option value="Add" <?php echo $action_filter === 'Add' ? 'selected' : ''; ?>>Add Items</option>
                        <option value="Edit" <?php echo $action_filter === 'Edit' ? 'selected' : ''; ?>>Edit Items</option>
                        <option value="Delete" <?php echo $action_filter === 'Delete' ? 'selected' : ''; ?>>Delete Items</option>
                    </select>
                </div>
            </div>
            
            <div class="col-3">
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="button" class="btn btn-outline btn-block" onclick="window.location.href='activity_log.php'">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Activity Logs -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> System Activities</h3>
        <span><?php echo count($activities); ?> activities logged</span>
    </div>
    
    <div class="activity-timeline">
        <?php if (empty($activities)): ?>
        <div class="empty-state">
            <i class="fas fa-history fa-3x"></i>
            <h3>No Activities Found</h3>
            <p>No activities match your filter criteria.</p>
        </div>
        <?php else: ?>
            <?php foreach ($activities as $activity): 
                $icon = '';
                $color = '';
                
                switch(true) {
                    case strpos($activity['action'], 'Login') !== false:
                        $icon = 'sign-in-alt';
                        $color = 'success';
                        break;
                    case strpos($activity['action'], 'Logout') !== false:
                        $icon = 'sign-out-alt';
                        $color = 'warning';
                        break;
                    case strpos($activity['action'], 'Sale') !== false:
                        $icon = 'shopping-cart';
                        $color = 'primary';
                        break;
                    case strpos($activity['action'], 'Add') !== false:
                        $icon = 'plus-circle';
                        $color = 'success';
                        break;
                    case strpos($activity['action'], 'Edit') !== false:
                        $icon = 'edit';
                        $color = 'info';
                        break;
                    case strpos($activity['action'], 'Delete') !== false:
                        $icon = 'trash';
                        $color = 'danger';
                        break;
                    default:
                        $icon = 'info-circle';
                        $color = 'secondary';
                }
            ?>
            <div class="activity-item">
                <div class="activity-icon">
                    <i class="fas fa-<?php echo $icon; ?> text-<?php echo $color; ?>"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-header">
                        <h4><?php echo htmlspecialchars($activity['action']); ?></h4>
                        <span class="activity-time"><?php echo formatDateTimeGH($activity['created_at']); ?></span>
                    </div>
                    <div class="activity-body">
                        <p><?php echo htmlspecialchars($activity['details']); ?></p>
                        <div class="activity-meta">
                            <span class="badge badge-<?php echo $activity['role'] === 'admin' ? 'primary' : 'info'; ?>">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($activity['user_name']); ?>
                            </span>
                            <span class="badge badge-secondary">
                                <i class="fas fa-globe"></i> <?php echo $activity['ip_address']; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Clear old logs (older than 30 days)
document.getElementById('clearLogs').addEventListener('click', function() {
    if (confirm('Are you sure you want to clear activity logs older than 30 days?')) {
        fetch(SITE_URL + 'api/clear_logs.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Server error: ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        alert('Old logs cleared successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Unknown error'));
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response text:', text);
                    alert('Error: Invalid response from server');
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('An error occurred: ' + error.message);
            });
    }
});
</script>

<style>
.filter-form {
    padding: 20px;
}

.filter-form .row {
    margin-bottom: 0;
}

.activity-timeline {
    padding: 20px;
    position: relative;
}

.activity-timeline::before {
    content: '';
    position: absolute;
    left: 40px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: rgba(0,0,0,0.1);
}

.activity-item {
    display: flex;
    margin-bottom: 25px;
    position: relative;
}

.activity-item:last-child {
    margin-bottom: 0;
}

.activity-icon {
    width: 80px;
    text-align: center;
    position: relative;
    z-index: 1;
}

.activity-icon i {
    font-size: 20px;
    background: white;
    padding: 10px;
    border-radius: 50%;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.activity-content {
    flex: 1;
    background: white;
    border-radius: 8px;
    padding: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border-left: 3px solid;
}

.activity-item:nth-child(6n+1) .activity-content { border-left-color: #4caf50; }
.activity-item:nth-child(6n+2) .activity-content { border-left-color: #2196f3; }
.activity-item:nth-child(6n+3) .activity-content { border-left-color: #ff9800; }
.activity-item:nth-child(6n+4) .activity-content { border-left-color: #9c27b0; }
.activity-item:nth-child(6n+5) .activity-content { border-left-color: #f44336; }

.activity-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
}

.activity-header h4 {
    margin: 0;
    color: var(--primary-color);
    font-size: 16px;
}

.activity-time {
    font-size: 12px;
    color: var(--text-light);
}

.activity-body p {
    margin: 0 0 10px 0;
    color: var(--text-dark);
}

.activity-meta {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-light);
}

.empty-state i {
    margin-bottom: 20px;
    color: rgba(0, 0, 0, 0.1);
}

.empty-state h3 {
    margin-bottom: 10px;
    color: var(--primary-color);
}
</style>

<?php include '../includes/footer.php'; ?>