<?php
require_once '../config/database.php';
redirectIfNotSales();

$page_title = 'Sales Dashboard';

$user_id = $_SESSION['user_id'];

// Get today's sales for this salesperson
$today_sales = $conn->query("
    SELECT COUNT(*) as sales_count, 
           SUM(total_amount) as total_revenue,
           AVG(total_amount) as avg_sale
    FROM sales 
    WHERE served_by = $user_id 
    AND DATE(sale_date) = CURDATE()
")->fetch_assoc();

// Get this month's sales
$monthly_sales = $conn->query("
    SELECT COUNT(*) as sales_count, 
           SUM(total_amount) as total_revenue
    FROM sales 
    WHERE served_by = $user_id 
    AND MONTH(sale_date) = MONTH(CURDATE())
    AND YEAR(sale_date) = YEAR(CURDATE())
")->fetch_assoc();

// Get recent sales
$recent_sales = $conn->query("
    SELECT * FROM sales 
    WHERE served_by = $user_id 
    ORDER BY sale_date DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Get performance compared to yesterday
$yesterday_sales = $conn->query("
    SELECT COUNT(*) as sales_count, 
           SUM(total_amount) as total_revenue
    FROM sales 
    WHERE served_by = $user_id 
    AND DATE(sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
")->fetch_assoc();

include '../includes/header.php';
include '../includes/sales_sidebar.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-chart-line"></i> Welcome, <?php echo $_SESSION['full_name']; ?>!</h1>
    <div class="date-display">
        <i class="fas fa-calendar-alt"></i>
        <?php echo date('F d, Y'); ?>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon sales">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-info">
            <h3>Today's Sales</h3>
            <div class="stat-value"><?php echo $today_sales['sales_count'] ?? 0; ?></div>
            <div class="stat-change <?php echo ($today_sales['sales_count'] ?? 0) >= ($yesterday_sales['sales_count'] ?? 0) ? 'positive' : 'negative'; ?>">
                <?php if ($yesterday_sales['sales_count'] > 0): ?>
                <i class="fas fa-arrow-<?php echo ($today_sales['sales_count'] ?? 0) >= ($yesterday_sales['sales_count'] ?? 0) ? 'up' : 'down'; ?>"></i>
                <?php echo number_format((($today_sales['sales_count'] ?? 0) - ($yesterday_sales['sales_count'] ?? 0)) / ($yesterday_sales['sales_count'] ?? 1) * 100, 1); ?>% from yesterday
                <?php else: ?>
                <i class="fas fa-chart-line"></i>
                New day
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon revenue">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-info">
            <h3>Today's Revenue</h3>
            <div class="stat-value">₵<?php echo number_format($today_sales['total_revenue'] ?? 0, 2); ?></div>
            <div class="stat-change <?php echo ($today_sales['total_revenue'] ?? 0) >= ($yesterday_sales['total_revenue'] ?? 0) ? 'positive' : 'negative'; ?>">
                <?php if ($yesterday_sales['total_revenue'] > 0): ?>
                <i class="fas fa-arrow-<?php echo ($today_sales['total_revenue'] ?? 0) >= ($yesterday_sales['total_revenue'] ?? 0) ? 'up' : 'down'; ?>"></i>
                <?php echo number_format((($today_sales['total_revenue'] ?? 0) - ($yesterday_sales['total_revenue'] ?? 0)) / ($yesterday_sales['total_revenue'] ?? 1) * 100, 1); ?>% from yesterday
                <?php else: ?>
                <i class="fas fa-chart-line"></i>
                New day
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon profit">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div class="stat-info">
            <h3>This Month's Sales</h3>
            <div class="stat-value"><?php echo $monthly_sales['sales_count'] ?? 0; ?></div>
            <div class="stat-change positive">
                <i class="fas fa-calendar-check"></i>
                Total this month
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon products">
            <i class="fas fa-money-bill-alt"></i>
        </div>
        <div class="stat-info">
            <h3>Monthly Revenue</h3>
            <div class="stat-value">₵<?php echo number_format($monthly_sales['total_revenue'] ?? 0, 2); ?></div>
            <div class="stat-change positive">
                <i class="fas fa-chart-line"></i>
                Total this month
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-8">
        <!-- Recent Sales -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Recent Sales</h3>
                <a href="receipts.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Receipt No</th>
                            <th>Time</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_sales as $sale): ?>
                        <tr>
                            <td data-label="Receipt No"><?php echo $sale['receipt_no']; ?></td>
                            <td data-label="Time"><?php echo formatTimeGH($sale['sale_date']); ?></td>
                            <td data-label="Customer"><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                            <td data-label="Amount">₵<?php echo number_format($sale['total_amount'], 2); ?></td>
                            <td data-label="Payment"><span class="badge badge-primary"><?php echo strtoupper($sale['payment_method']); ?></span></td>
                            <td data-label="Action">
                                <a href="../print/receipt.php?id=<?php echo $sale['id']; ?>" target="_blank" class="btn btn-sm btn-outline">
                                    <i class="fas fa-print"></i> Reprint
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-4">
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            <div class="quick-actions">
                <a href="pos.php" class="quick-action-btn">
                    <i class="fas fa-cash-register"></i>
                    <span>New Sale</span>
                </a>
                <a href="receipts.php" class="quick-action-btn">
                    <i class="fas fa-receipt"></i>
                    <span>View Receipts</span>
                </a>
                <a href="profile.php" class="quick-action-btn">
                    <i class="fas fa-user-cog"></i>
                    <span>Profile Settings</span>
                </a>
            </div>
        </div>
        
        <!-- Performance Tips -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-lightbulb"></i> Performance Tips</h3>
            </div>
            <div class="tips-list">
                <div class="tip-item">
                    <i class="fas fa-check-circle text-success"></i>
                    <p>Your average sale today: <strong>₵<?php echo number_format($today_sales['avg_sale'] ?? 0, 2); ?></strong></p>
                </div>
                <div class="tip-item">
                    <i class="fas fa-bullseye"></i>
                    <p>Aim for 20+ sales per day</p>
                </div>
                <div class="tip-item">
                    <i class="fas fa-comment-dollar"></i>
                    <p>Suggest related products to increase basket size</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Responsive Table Styles */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 8px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.data-table thead th {
    background: linear-gradient(135deg, rgba(45, 106, 79, 0.1), rgba(45, 106, 79, 0.05));
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: var(--primary-color);
    border-bottom: 2px solid var(--primary-light);
    white-space: nowrap;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-table tbody td {
    padding: 15px;
    border-bottom: 1px solid #e5e7eb;
    color: var(--text-dark);
}

.data-table tbody tr {
    transition: background-color 0.2s;
}

.data-table tbody tr:hover {
    background-color: rgba(45, 106, 79, 0.05);
}

.data-table tbody tr:last-child td {
    border-bottom: none;
}

/* Mobile Responsive */
@media (max-width: 1024px) {
    .row {
        flex-direction: column;
    }
    
    .col-8,
    .col-4 {
        width: 100%;
        margin-bottom: 20px;
    }
}

@media (max-width: 768px) {
    .data-table thead th {
        padding: 12px 8px;
        font-size: 12px;
    }
    
    .data-table tbody td {
        padding: 12px 8px;
        font-size: 13px;
    }
    
    /* Hide certain columns on tablets */
    .data-table thead th:nth-child(5),
    .data-table tbody td:nth-child(5) {
        display: none;
    }
}

@media (max-width: 640px) {
    /* Card stack on small screens */
    .card {
        margin-bottom: 20px;
    }
    
    /* Horizontal scroll for table on mobile */
    .table-responsive {
        margin: -15px -15px 0 -15px;
        border-radius: 0;
    }
    
    .data-table {
        min-width: 500px;
    }
    
    .data-table thead th {
        padding: 10px 6px;
        font-size: 11px;
    }
    
    .data-table tbody td {
        padding: 10px 6px;
        font-size: 12px;
    }
    
    /* Hide actions column on mobile, show scroll indicator instead */
    .data-table thead th:nth-child(6),
    .data-table tbody td:nth-child(6) {
        display: none;
    }
    
    /* Show receipt number more prominently */
    .data-table tbody td:first-child {
        font-weight: 600;
        color: var(--primary-color);
    }
    
    /* Inline action for mobile */
    .data-table tbody tr {
        cursor: pointer;
        position: relative;
    }
    
    .data-table tbody tr::after {
        content: '↗';
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--primary-light);
        font-weight: bold;
        opacity: 0;
        transition: opacity 0.2s;
    }
    
    .data-table tbody tr:hover::after {
        opacity: 1;
    }
    
    /* Add reprint link as click-through */
    .data-table tbody tr {
        display: block;
        padding: 12px 6px;
        margin-bottom: 10px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: white;
    }
    
    .data-table tbody tr:hover {
        background-color: rgba(45, 106, 79, 0.08);
        border-color: var(--primary-light);
        box-shadow: 0 2px 8px rgba(45, 106, 79, 0.1);
    }
    
    .data-table tbody tr:last-child {
        margin-bottom: 0;
    }
    
    .data-table tbody tr:last-child td {
        border-bottom: none;
    }
    
    /* Restructure table cells for mobile card view */
    .data-table tbody td {
        display: block;
        text-align: right;
        padding: 8px 6px;
        border: none;
        position: relative;
        padding-left: 45%;
    }
    
    .data-table tbody td::before {
        content: attr(data-label);
        position: absolute;
        left: 6px;
        font-weight: 600;
        color: var(--primary-color);
        text-align: left;
        width: 40%;
        text-transform: uppercase;
        font-size: 10px;
        letter-spacing: 0.5px;
    }
    
    .data-table thead th {
        display: none;
    }
    
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .card-header h3 {
        margin: 0;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-header .btn {
        padding: 6px 12px;
        font-size: 12px;
    }
    
    /* Scroll indicator for mobile */
    .table-responsive::after {
        content: '← Scroll for more →';
        display: block;
        text-align: center;
        padding: 10px;
        font-size: 11px;
        color: var(--text-light);
        background: rgba(45, 106, 79, 0.05);
        border-top: 1px solid #e5e7eb;
        margin-top: 10px;
        border-radius: 0 0 8px 8px;
    }
}

@media (max-width: 480px) {
    .data-table tbody td {
        padding: 8px 4px;
        font-size: 11px;
        padding-left: 50%;
    }
    
    .data-table tbody td::before {
        font-size: 9px;
        width: 48%;
    }
    
    .card-header {
        padding: 12px;
    }
    
    .card-header h3 {
        font-size: 14px;
        gap: 6px;
    }
    
    .card-header h3 i {
        font-size: 16px;
    }
    
    .data-table {
        min-width: 450px;
    }
}

.quick-actions {
    display: grid;
    gap: 15px;
    padding: 20px;
}

.quick-action-btn {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: rgba(45, 106, 79, 0.05);
    border-radius: 10px;
    color: var(--primary-color);
    text-decoration: none;
    transition: var(--transition);
    border: 2px solid transparent;
}

.quick-action-btn:hover {
    background: rgba(45, 106, 79, 0.1);
    border-color: var(--primary-light);
    transform: translateY(-2px);
}

.quick-action-btn i {
    font-size: 24px;
    width: 40px;
    text-align: center;
}

.quick-action-btn span {
    font-weight: 600;
    font-size: 16px;
}

.tips-list {
    padding: 15px;
}

.tip-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.tip-item:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.tip-item i {
    margin-top: 3px;
}

.tip-item p {
    margin: 0;
    color: var(--text-light);
}
</style>

<?php include '../includes/footer.php'; ?>