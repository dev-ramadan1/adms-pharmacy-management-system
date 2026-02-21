<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Admin Dashboard';

// Get statistics
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM sales WHERE DATE(sale_date) = CURDATE()) as today_sales,
        (SELECT SUM(total_amount) FROM sales WHERE DATE(sale_date) = CURDATE()) as today_revenue,
        (SELECT COUNT(DISTINCT medicine_id) FROM sale_items WHERE sale_id IN 
            (SELECT id FROM sales WHERE DATE(sale_date) = CURDATE())) as today_products_sold,
        (SELECT COUNT(*) FROM users WHERE role = 'sales' AND status = 'active') as active_staff,
        (SELECT COUNT(*) FROM medicines WHERE quantity <= reorder_level) as low_stock_count,
        (SELECT SUM(total_amount) FROM sales WHERE MONTH(sale_date) = MONTH(CURDATE())) as monthly_revenue,
        (SELECT SUM((selling_price - cost_price) * quantity) FROM medicines) as potential_profit
")->fetch_assoc();

// Get recent sales
$recent_sales = $conn->query("
    SELECT s.*, u.full_name as sales_person 
    FROM sales s 
    LEFT JOIN users u ON s.served_by = u.id 
    ORDER BY s.sale_date DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Get top selling medicines
$top_medicines = $conn->query("
    SELECT m.name, SUM(si.quantity) as total_sold, m.selling_price
    FROM sale_items si
    JOIN medicines m ON si.medicine_id = m.id
    JOIN sales s ON si.sale_id = s.id
    WHERE MONTH(s.sale_date) = MONTH(CURDATE())
    GROUP BY m.id
    ORDER BY total_sold DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get low stock medicines
$low_stock = $conn->query("
    SELECT name, quantity, reorder_level, selling_price
    FROM medicines 
    WHERE quantity <= reorder_level 
    ORDER BY quantity ASC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Get sales by payment method
$payment_methods = $conn->query("
    SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total
    FROM sales 
    WHERE MONTH(sale_date) = MONTH(CURDATE())
    GROUP BY payment_method
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-chart-line"></i> Dashboard</h1>
    <div class="date-display">
        <i class="fas fa-calendar-alt"></i>
        <?php echo date('F d, Y'); ?>
    </div>
</div>

<?php if ($stats['low_stock_count'] > 0): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Low Stock Alert:</strong> <?php echo $stats['low_stock_count']; ?> medicines are running low on stock.
</div>
<?php endif; ?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon sales">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-info">
            <h3>Today's Sales</h3>
            <div class="stat-value"><?php echo $stats['today_sales']; ?></div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up"></i>
                12% from yesterday
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon revenue">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-info">
            <h3>Today's Revenue</h3>
            <div class="stat-value">₵<?php echo number_format($stats['today_revenue'] ?? 0, 2); ?></div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up"></i>
                8% from yesterday
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon products">
            <i class="fas fa-pills"></i>
        </div>
        <div class="stat-info">
            <h3>Products Sold</h3>
            <div class="stat-value"><?php echo $stats['today_products_sold']; ?></div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up"></i>
                5% from yesterday
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon profit">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-info">
            <h3>Potential Profit</h3>
            <div class="stat-value">₵<?php echo number_format($stats['potential_profit'] ?? 0, 2); ?></div>
            <div class="stat-change positive">
                <i class="fas fa-arrow-up"></i>
                Based on current stock
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-6">
        <!-- Recent Sales -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Recent Sales</h3>
                <a href="sales_history.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Receipt No</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Staff</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_sales as $sale): ?>
                        <tr>
                            <td><?php echo $sale['receipt_no']; ?></td>
                            <td><?php echo formatTimeGH($sale['sale_date']); ?></td>
                            <td>₵<?php echo number_format($sale['total_amount'], 2); ?></td>
                            <td><span class="badge badge-primary"><?php echo strtoupper($sale['payment_method']); ?></span></td>
                            <td><?php echo $sale['sales_person']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Low Stock Medicines -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Low Stock Medicines</h3>
                <a href="manage_medicines.php?filter=low_stock" class="btn btn-sm btn-warning">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Medicine Name</th>
                            <th>Current Stock</th>
                            <th>Reorder Level</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($low_stock as $medicine): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($medicine['name']); ?></td>
                            <td><span class="badge badge-danger"><?php echo $medicine['quantity']; ?></span></td>
                            <td><?php echo $medicine['reorder_level']; ?></td>
                            <td>₵<?php echo number_format($medicine['selling_price'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-6">
        <!-- Top Selling Medicines -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-star"></i> Top Selling Medicines (This Month)</h3>
            </div>
            <div class="chart-container">
                <canvas id="topMedicinesChart"></canvas>
            </div>
        </div>
        
        <!-- Payment Methods -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-credit-card"></i> Payment Methods (This Month)</h3>
            </div>
            <div class="chart-container">
                <canvas id="paymentMethodsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
// Top Medicines Chart
const topMedicinesCtx = document.getElementById('topMedicinesChart').getContext('2d');
const topMedicinesChart = new Chart(topMedicinesCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($top_medicines, 'name')); ?>,
        datasets: [{
            label: 'Quantity Sold',
            data: <?php echo json_encode(array_column($top_medicines, 'total_sold')); ?>,
            backgroundColor: 'rgba(45, 106, 79, 0.7)',
            borderColor: 'rgba(45, 106, 79, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Payment Methods Chart
const paymentMethodsCtx = document.getElementById('paymentMethodsChart').getContext('2d');
const paymentMethodsChart = new Chart(paymentMethodsCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($payment_methods, 'payment_method')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($payment_methods, 'total')); ?>,
            backgroundColor: [
                'rgba(76, 175, 80, 0.7)',
                'rgba(255, 152, 0, 0.7)',
                'rgba(33, 150, 243, 0.7)'
            ],
            borderColor: [
                'rgba(76, 175, 80, 1)',
                'rgba(255, 152, 0, 1)',
                'rgba(33, 150, 243, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>