<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Sales History';

// Filters
$date_filter = $_GET['date'] ?? '';
$staff_filter = $_GET['staff'] ?? '';
$payment_filter = $_GET['payment'] ?? '';

// Build query
$where = [];
$params = [];

if ($date_filter === 'today') {
    $where[] = "DATE(s.sale_date) = CURDATE()";
} elseif ($date_filter === 'yesterday') {
    $where[] = "DATE(s.sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($date_filter === 'week') {
    $where[] = "s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $where[] = "MONTH(s.sale_date) = MONTH(CURDATE()) AND YEAR(s.sale_date) = YEAR(CURDATE())";
} elseif ($date_filter === 'custom' && isset($_GET['from']) && isset($_GET['to'])) {
    $where[] = "DATE(s.sale_date) BETWEEN ? AND ?";
    $params[] = $_GET['from'];
    $params[] = $_GET['to'];
}

if ($staff_filter) {
    $where[] = "s.served_by = ?";
    $params[] = $staff_filter;
}

if ($payment_filter) {
    $where[] = "s.payment_method = ?";
    $params[] = $payment_filter;
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get sales history
$query = "
    SELECT s.*, u.full_name as sales_person, 
           COUNT(si.id) as items_count
    FROM sales s 
    LEFT JOIN users u ON s.served_by = u.id 
    LEFT JOIN sale_items si ON s.id = si.sale_id
    $where_clause
    GROUP BY s.id
    ORDER BY s.sale_date DESC
";

$stmt = $conn->prepare($query);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$sales = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get staff for filter dropdown
$staff = $conn->query("SELECT id, full_name FROM users WHERE role = 'sales' AND status = 'active'")->fetch_all(MYSQLI_ASSOC);

// Summary statistics
$summary_query = "
    SELECT 
        COUNT(*) as total_sales,
        SUM(s.total_amount) as total_revenue,
        AVG(s.total_amount) as avg_sale,
        MIN(s.total_amount) as min_sale,
        MAX(s.total_amount) as max_sale
    FROM sales s
    $where_clause
";

if ($params) {
    $summary_stmt = $conn->prepare($summary_query);
    $types = str_repeat('s', count($params));
    $summary_stmt->bind_param($types, ...$params);
    $summary_stmt->execute();
    $summary = $summary_stmt->get_result()->fetch_assoc();
    $summary_stmt->close();
} else {
    $summary = $conn->query($summary_query)->fetch_assoc();
}

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-history"></i> Sales History</h1>
</div>

<!-- Medicine Search -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-search"></i> Quick Medicine Search</h3>
    </div>
    <div style="padding: 20px;">
        <div class="form-group">
            <label>Search Medicine</label>
            <input type="text" id="medicineSearch" class="form-control" placeholder="Type medicine name...">
            <div id="medicineResults" class="autocomplete-results" style="display: none;"></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter"></i> Filters</h3>
    </div>
    <form method="GET" class="filter-form">
        <div class="row">
            <div class="col-3">
                <div class="form-group">
                    <label>Date Range</label>
                    <select name="date" class="form-control" onchange="this.form.submit()">
                        <option value="">All Time</option>
                        <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="yesterday" <?php echo $date_filter === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                        <option value="week" <?php echo $date_filter === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                        <option value="month" <?php echo $date_filter === 'month' ? 'selected' : ''; ?>>This Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
            </div>
            
            <div class="col-3">
                <div class="form-group">
                    <label>Staff Member</label>
                    <select name="staff" class="form-control" onchange="this.form.submit()">
                        <option value="">All Staff</option>
                        <?php foreach ($staff as $member): ?>
                        <option value="<?php echo $member['id']; ?>" <?php echo $staff_filter == $member['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($member['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="col-3">
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment" class="form-control" onchange="this.form.submit()">
                        <option value="">All Methods</option>
                        <option value="cash" <?php echo $payment_filter === 'cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="momo" <?php echo $payment_filter === 'momo' ? 'selected' : ''; ?>>MoMo</option>
                        <option value="pos" <?php echo $payment_filter === 'pos' ? 'selected' : ''; ?>>POS</option>
                    </select>
                </div>
            </div>
            
            <div class="col-3">
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="button" class="btn btn-outline btn-block" onclick="window.location.href='sales_history.php'">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
            </div>
        </div>
        
        <?php if ($date_filter === 'custom'): ?>
        <div class="row">
            <div class="col-6">
                <div class="form-group">
                    <label>From Date</label>
                    <input type="date" name="from" class="form-control" value="<?php echo $_GET['from'] ?? ''; ?>">
                </div>
            </div>
            <div class="col-6">
                <div class="form-group">
                    <label>To Date</label>
                    <input type="date" name="to" class="form-control" value="<?php echo $_GET['to'] ?? ''; ?>">
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Apply Custom Range
        </button>
        <?php endif; ?>
    </form>
</div>

<!-- Summary Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon sales">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-info">
            <h3>Total Sales</h3>
            <div class="stat-value"><?php echo $summary['total_sales'] ?? 0; ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon revenue">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-info">
            <h3>Total Revenue</h3>
            <div class="stat-value">₵<?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon profit">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-info">
            <h3>Average Sale</h3>
            <div class="stat-value">₵<?php echo number_format($summary['avg_sale'] ?? 0, 2); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon products">
            <i class="fas fa-chart-bar"></i>
        </div>
        <div class="stat-info">
            <h3>Sales Range</h3>
            <div class="stat-value">₵<?php echo number_format($summary['min_sale'] ?? 0, 2); ?> - ₵<?php echo number_format($summary['max_sale'] ?? 0, 2); ?></div>
        </div>
    </div>
</div>

<!-- Sales Table -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list"></i> Sales Records</h3>
        <span><?php echo count($sales); ?> records found</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Date & Time</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total Amount</th>
                    <th>Payment Method</th>
                    <th>Staff</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><?php echo $sale['receipt_no']; ?></td>
                    <td><?php echo formatDateTimeGH($sale['sale_date']); ?></td>
                    <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                    <td><?php echo $sale['items_count']; ?></td>
                    <td>₵<?php echo number_format($sale['total_amount'], 2); ?></td>
                    <td><span class="badge badge-primary"><?php echo strtoupper($sale['payment_method']); ?></span></td>
                    <td><?php echo $sale['sales_person']; ?></td>
                    <td>
                        <div class="action-buttons">
                            <a href="../print/receipt.php?id=<?php echo $sale['id']; ?>" target="_blank" class="btn btn-sm btn-outline">
                                <i class="fas fa-print"></i> Reprint
                            </a>
                            <button class="btn btn-sm btn-primary view-details" data-id="<?php echo $sale['id']; ?>">
                                <i class="fas fa-eye"></i> Details
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Sale Details Modal -->
<div class="modal" id="detailsModal" style="display: none;">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> Sale Details - <span id="receiptNo"></span></h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div id="saleDetails">
                <!-- Details will be loaded here -->
            </div>
        </div>
        <div class="modal-footer">
            <a href="#" id="printReceiptLink" target="_blank" class="btn btn-primary">
                <i class="fas fa-print"></i> Print Receipt
            </a>
            <button type="button" class="btn btn-outline close-modal">Close</button>
        </div>
    </div>
</div>

<script>
// Medicine search autocomplete
const medicineSearchInput = document.getElementById('medicineSearch');
const medicineResults = document.getElementById('medicineResults');

medicineSearchInput.addEventListener('input', function() {
    const query = this.value.trim();
    
    if (query.length < 2) {
        medicineResults.style.display = 'none';
        return;
    }
    
    // Fetch medicines matching the search query
    fetch(SITE_URL + `api/get_medicines.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.length === 0) {
                medicineResults.innerHTML = '<div class="no-results">No medicines found</div>';
            } else {
                let html = '';
                data.forEach(medicine => {
                    html += `
                        <div class="autocomplete-item" onclick="goToMedicineRecord(${medicine.id})">
                            <div class="medicine-name">${medicine.name}</div>
                            <div class="medicine-info">
                                Stock: ${medicine.quantity} | Price: ₵${parseFloat(medicine.selling_price).toFixed(2)}
                            </div>
                        </div>
                    `;
                });
                medicineResults.innerHTML = html;
            }
            medicineResults.style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            medicineResults.innerHTML = '<div class="no-results">Error loading medicines</div>';
            medicineResults.style.display = 'block';
        });
});

// Navigate to medicine records page
function goToMedicineRecord(medicineId) {
    window.location.href = SITE_URL + `admin/medicine_records.php?id=${medicineId}`;
}

// Close autocomplete when clicking outside
document.addEventListener('click', function(event) {
    if (event.target !== medicineSearchInput) {
        medicineResults.style.display = 'none';
    }
});

// View sale details
document.querySelectorAll('.view-details').forEach(button => {
    button.addEventListener('click', function() {
        const saleId = this.getAttribute('data-id');
        
        fetch(SITE_URL + `api/get_sale_details.php?id=${saleId}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('receiptNo').textContent = data.receipt_no;
                document.getElementById('printReceiptLink').href = SITE_URL + `print/receipt.php?id=${saleId}`;
                
                let html = `
                    <div class="row">
                        <div class="col-6">
                            <p><strong>Date:</strong> ${data.sale_date}</p>
                            <p><strong>Customer:</strong> ${data.customer_name}</p>
                            <p><strong>Staff:</strong> ${data.served_by_name}</p>
                        </div>
                        <div class="col-6">
                            <p><strong>Payment Method:</strong> <span class="badge badge-primary">${data.payment_method.toUpperCase()}</span></p>
                            <p><strong>Status:</strong> <span class="badge badge-success">${data.payment_status.toUpperCase()}</span></p>
                        </div>
                    </div>
                    
                    <h4>Items Sold:</h4>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                data.items.forEach(item => {
                    html += `
                        <tr>
                            <td>${item.medicine_name}</td>
                            <td>${item.quantity}</td>
                            <td>₵${parseFloat(item.unit_price).toFixed(2)}</td>
                            <td>₵${parseFloat(item.total_price).toFixed(2)}</td>
                        </tr>
                    `;
                });
                
                html += `
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" align="right"><strong>Total Amount:</strong></td>
                                <td><strong>₵${parseFloat(data.total_amount).toFixed(2)}</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                `;
                
                document.getElementById('saleDetails').innerHTML = html;
                document.getElementById('detailsModal').style.display = 'flex';
            })
            .catch(error => console.error('Error:', error));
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

<style>
.filter-form {
    padding: 20px;
}

.filter-form .row {
    margin-bottom: 15px;
}

.filter-form .col-3 {
    padding: 0 10px;
}

/* Medicine Search Autocomplete Styles */
.autocomplete-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ddd;
    border-top: none;
    border-radius: 0 0 4px 4px;
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.autocomplete-item {
    padding: 12px 15px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background-color 0.2s;
}

.autocomplete-item:hover {
    background-color: #f9f9f9;
}

.autocomplete-item .medicine-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 4px;
}

.autocomplete-item .medicine-info {
    font-size: 12px;
    color: #999;
}

.no-results {
    padding: 20px;
    text-align: center;
    color: #999;
}

#medicineSearch {
    position: relative;
}

.form-group {
    position: relative;
}
</style>

<?php include '../includes/footer.php'; ?>