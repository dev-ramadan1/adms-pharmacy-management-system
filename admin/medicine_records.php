<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Medicine Records';

// Get medicine ID from URL parameter
$medicine_id = $_GET['id'] ?? '';

if (!$medicine_id) {
    die('Medicine ID is required');
}

// Get medicine details
$medicine_stmt = $conn->prepare("
    SELECT id, name, description, quantity, cost_price, selling_price, expiry_date, category, barcode, reorder_level
    FROM medicines 
    WHERE id = ?
");
$medicine_stmt->bind_param("i", $medicine_id);
$medicine_stmt->execute();
$medicine = $medicine_stmt->get_result()->fetch_assoc();

if (!$medicine) {
    die('Medicine not found');
}

// Get stock history (sales for this medicine)
$sales_stmt = $conn->prepare("
    SELECT si.*, s.receipt_no, s.sale_date, s.customer_name, u.full_name as sales_person
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    LEFT JOIN users u ON s.served_by = u.id
    WHERE si.medicine_id = ?
    ORDER BY s.sale_date DESC
    LIMIT 50
");
$sales_stmt->bind_param("i", $medicine_id);
$sales_stmt->execute();
$sales = $sales_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get monthly sales summary
$monthly_stmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(s.sale_date, '%Y-%m') as month,
        COUNT(*) as times_sold,
        SUM(si.quantity) as total_quantity_sold,
        SUM(si.total_price) as total_revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    WHERE si.medicine_id = ?
    GROUP BY DATE_FORMAT(s.sale_date, '%Y-%m')
    ORDER BY month DESC
");
$monthly_stmt->bind_param("i", $medicine_id);
$monthly_stmt->execute();
$monthly_sales = $monthly_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-pills"></i> Medicine Records - <?php echo htmlspecialchars($medicine['name']); ?></h1>
</div>

<!-- Medicine Details -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-info-circle"></i> Medicine Details</h3>
    </div>
    <div class="row">
        <div class="col-6">
            <div class="detail-group">
                <label>Medicine Name:</label>
                <p><?php echo htmlspecialchars($medicine['name']); ?></p>
            </div>
            
            <div class="detail-group">
                <label>Current Stock:</label>
                <p class="stock-level <?php echo $medicine['quantity'] > 10 ? 'in-stock' : 'low-stock'; ?>">
                    <?php echo $medicine['quantity']; ?> units
                </p>
            </div>
            
            <div class="detail-group">
                <label>Cost Price:</label>
                <p>₵<?php echo number_format($medicine['cost_price'], 2); ?></p>
            </div>
        </div>
        
        <div class="col-6">
            <div class="detail-group">
                <label>Selling Price:</label>
                <p>₵<?php echo number_format($medicine['selling_price'], 2); ?></p>
            </div>
            
            <div class="detail-group">
                <label>Category:</label>
                <p><?php echo htmlspecialchars($medicine['category'] ?? 'N/A'); ?></p>
            </div>
            
            <div class="detail-group">
                <label>Expiry Date:</label>
                <p><?php echo $medicine['expiry_date'] ? date('M d, Y', strtotime($medicine['expiry_date'])) : 'N/A'; ?></p>
            </div>
        </div>
    </div>
    
    <?php if ($medicine['description']): ?>
    <div class="row">
        <div class="col-12">
            <div class="detail-group">
                <label>Description:</label>
                <p><?php echo htmlspecialchars($medicine['description']); ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon products">
            <i class="fas fa-box"></i>
        </div>
        <div class="stat-info">
            <h3>Times Sold</h3>
            <div class="stat-value"><?php echo count($sales); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon revenue">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-info">
            <h3>Total Revenue</h3>
            <div class="stat-value">₵<?php echo number_format(array_sum(array_column($sales, 'total_price')), 2); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon profit">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-info">
            <h3>Total Quantity Sold</h3>
            <div class="stat-value"><?php echo array_sum(array_column($sales, 'quantity')); ?></div>
        </div>
    </div>
</div>

<!-- Sales History -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Sales History</h3>
        <span><?php echo count($sales); ?> sales records</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Receipt No</th>
                    <th>Customer</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                    <th>Sales Person</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><?php echo formatDateTimeGH($sale['sale_date']); ?></td>
                    <td><?php echo $sale['receipt_no']; ?></td>
                    <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                    <td><?php echo $sale['quantity']; ?></td>
                    <td>₵<?php echo number_format($sale['unit_price'], 2); ?></td>
                    <td>₵<?php echo number_format($sale['total_price'], 2); ?></td>
                    <td><?php echo $sale['sales_person'] ?? 'N/A'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.detail-group {
    margin-bottom: 20px;
}

.detail-group label {
    font-weight: bold;
    color: #666;
    display: block;
    margin-bottom: 5px;
}

.detail-group p {
    font-size: 16px;
    color: #333;
    margin: 0;
}

.stock-level {
    font-weight: bold;
}

.stock-level.in-stock {
    color: #27ae60;
}

.stock-level.low-stock {
    color: #e74c3c;
}

.card {
    margin-bottom: 20px;
    padding: 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 15px;
}

.card-header h3 {
    margin: 0;
    color: #333;
}

.card-header span {
    color: #999;
    font-size: 14px;
}

.row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.col-6 {
    grid-column: span 1;
}

.col-12 {
    grid-column: span 2;
}
</style>

<?php include '../includes/footer.php'; ?>
