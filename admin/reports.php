<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Reports & Analytics';

// Date range for reports
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Daily sales report
$daily_sales = $conn->query("
    SELECT DATE(sale_date) as sale_day, 
           COUNT(*) as sales_count,
           SUM(total_amount) as total_revenue
    FROM sales 
    WHERE sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
    GROUP BY DATE(sale_date)
    ORDER BY sale_day DESC
")->fetch_all(MYSQLI_ASSOC);

// Monthly sales report
$monthly_sales = $conn->query("
    SELECT DATE_FORMAT(sale_date, '%Y-%m') as sale_month,
           COUNT(*) as sales_count,
           SUM(total_amount) as total_revenue,
           AVG(total_amount) as avg_sale
    FROM sales 
    WHERE YEAR(sale_date) = YEAR(CURDATE())
    GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
    ORDER BY sale_month DESC
")->fetch_all(MYSQLI_ASSOC);

// Sales by payment method
$payment_sales = $conn->query("
    SELECT payment_method,
           COUNT(*) as sales_count,
           SUM(total_amount) as total_amount
    FROM sales 
    WHERE sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
    GROUP BY payment_method
")->fetch_all(MYSQLI_ASSOC);

// Top selling medicines
$top_medicines = $conn->query("
    SELECT m.name,
           SUM(si.quantity) as total_quantity,
           SUM(si.total_price) as total_revenue,
           COUNT(DISTINCT si.sale_id) as times_sold
    FROM sale_items si
    JOIN medicines m ON si.medicine_id = m.id
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
    GROUP BY m.id
    ORDER BY total_quantity DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Staff performance
$staff_performance = $conn->query("
    SELECT u.full_name,
           COUNT(s.id) as sales_count,
           SUM(s.total_amount) as total_revenue,
           AVG(s.total_amount) as avg_sale
    FROM sales s
    JOIN users u ON s.served_by = u.id
    WHERE s.sale_date BETWEEN '$start_date' AND '$end_date 23:59:59'
    GROUP BY u.id
    ORDER BY total_revenue DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
</div>

<!-- Date Range Selector -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-calendar-alt"></i> Select Date Range</h3>
    </div>
    <form method="GET" class="date-range-form">
        <div class="row">
            <div class="col-4">
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" 
                           value="<?php echo $start_date; ?>">
                </div>
            </div>
            <div class="col-4">
                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" 
                           value="<?php echo $end_date; ?>">
                </div>
            </div>
            <div class="col-4">
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                </div>
            </div>
        </div>
        <div class="quick-filters">
            <button type="button" onclick="setDateRange('today')" class="btn btn-sm btn-outline">Today</button>
            <button type="button" onclick="setDateRange('yesterday')" class="btn btn-sm btn-outline">Yesterday</button>
            <button type="button" onclick="setDateRange('week')" class="btn btn-sm btn-outline">This Week</button>
            <button type="button" onclick="setDateRange('month')" class="btn btn-sm btn-outline">This Month</button>
            <button type="button" onclick="setDateRange('last_month')" class="btn btn-sm btn-outline">Last Month</button>
        </div>
    </form>
</div>

<div class="row">
    <div class="col-6">
        <!-- Daily Sales Chart -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-line"></i> Daily Sales Report</h3>
            </div>
            <div class="chart-container">
                <canvas id="dailySalesChart"></canvas>
            </div>
        </div>
        
        <!-- Top Selling Medicines -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-star"></i> Top Selling Medicines</h3>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Medicine</th>
                            <th>Quantity Sold</th>
                            <th>Times Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_medicines as $medicine): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($medicine['name']); ?></td>
                            <td><?php echo $medicine['total_quantity']; ?></td>
                            <td><?php echo $medicine['times_sold']; ?></td>
                            <td>₵<?php echo number_format($medicine['total_revenue'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-6">
        <!-- Sales by Payment Method -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-credit-card"></i> Sales by Payment Method</h3>
            </div>
            <div class="chart-container">
                <canvas id="paymentMethodChart"></canvas>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th>Sales Count</th>
                            <th>Total Amount</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_sales_amount = array_sum(array_column($payment_sales, 'total_amount'));
                        foreach ($payment_sales as $payment):
                            $percentage = $total_sales_amount > 0 ? ($payment['total_amount'] / $total_sales_amount * 100) : 0;
                        ?>
                        <tr>
                            <td><span class="badge badge-primary"><?php echo strtoupper($payment['payment_method']); ?></span></td>
                            <td><?php echo $payment['sales_count']; ?></td>
                            <td>₵<?php echo number_format($payment['total_amount'], 2); ?></td>
                            <td><?php echo number_format($percentage, 1); ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Staff Performance -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-users"></i> Staff Performance</h3>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Staff Member</th>
                            <th>Sales Count</th>
                            <th>Total Revenue</th>
                            <th>Avg. Sale</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_performance as $staff): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($staff['full_name']); ?></td>
                            <td><?php echo $staff['sales_count']; ?></td>
                            <td>₵<?php echo number_format($staff['total_revenue'], 2); ?></td>
                            <td>₵<?php echo number_format($staff['avg_sale'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Export Options -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-download"></i> Export Reports</h3>
    </div>
    <div class="export-options">
        <a href="../api/export_report.php?type=daily&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" 
           class="btn btn-outline">
            <i class="fas fa-file-excel"></i> Export Daily Sales
        </a>
        <a href="../api/export_report.php?type=monthly&year=<?php echo date('Y'); ?>" 
           class="btn btn-outline">
            <i class="fas fa-file-excel"></i> Export Monthly Sales
        </a>
        <a href="../api/export_report.php?type=products&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" 
           class="btn btn-outline">
            <i class="fas fa-file-excel"></i> Export Product Sales
        </a>
        <a href="../api/export_report.php?type=staff&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" 
           class="btn btn-outline">
            <i class="fas fa-file-excel"></i> Export Staff Performance
        </a>
    </div>
</div>

<script>
// Quick date range functions
function setDateRange(range) {
    const today = new Date();
    let start = new Date();
    let end = new Date();
    
    switch(range) {
        case 'today':
            start.setHours(0,0,0,0);
            end.setHours(23,59,59,999);
            break;
        case 'yesterday':
            start.setDate(today.getDate() - 1);
            start.setHours(0,0,0,0);
            end.setDate(today.getDate() - 1);
            end.setHours(23,59,59,999);
            break;
        case 'week':
            start.setDate(today.getDate() - 7);
            end.setHours(23,59,59,999);
            break;
        case 'month':
            start = new Date(today.getFullYear(), today.getMonth(), 1);
            end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            end.setHours(23,59,59,999);
            break;
        case 'last_month':
            start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            end = new Date(today.getFullYear(), today.getMonth(), 0);
            end.setHours(23,59,59,999);
            break;
    }
    
    document.getElementById('start_date').value = formatDate(start);
    document.getElementById('end_date').value = formatDate(end);
    
    // Submit form
    document.querySelector('.date-range-form').submit();
}

function formatDate(date) {
    return date.toISOString().split('T')[0];
}

// Charts
const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
const dailySalesChart = new Chart(dailySalesCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($daily_sales, 'sale_day')); ?>,
        datasets: [{
            label: 'Revenue (₵)',
            data: <?php echo json_encode(array_column($daily_sales, 'total_revenue')); ?>,
            borderColor: '#2d6a4f',
            backgroundColor: 'rgba(45, 106, 79, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₵' + value;
                    }
                }
            }
        }
    }
});

const paymentMethodCtx = document.getElementById('paymentMethodChart').getContext('2d');
const paymentMethodChart = new Chart(paymentMethodCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($payment_sales, 'payment_method')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($payment_sales, 'total_amount')); ?>,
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

<style>
.date-range-form {
    padding: 20px;
}

.quick-filters {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.export-options {
    padding: 20px;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.export-options .btn {
    min-width: 200px;
}
</style>

<?php include '../includes/footer.php'; ?>