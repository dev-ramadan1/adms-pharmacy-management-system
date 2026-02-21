<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Profit Analysis';

// Get all medicines with their profit calculations
$medicines = $conn->query("
    SELECT 
        m.*,
        (m.selling_price - m.cost_price) as unit_profit,
        (m.selling_price * m.quantity) as potential_revenue,
        (m.cost_price * m.quantity) as total_cost,
        ((m.selling_price - m.cost_price) * m.quantity) as potential_profit,
        COALESCE(s.total_sold, 0) as total_sold,
        COALESCE(s.total_sales_amount, 0) as total_sales_amount,
        COALESCE(s.total_profit_made, 0) as total_profit_made
    FROM medicines m
    LEFT JOIN (
        SELECT 
            si.medicine_id,
            SUM(si.quantity) as total_sold,
            SUM(si.total_price) as total_sales_amount,
            SUM((si.unit_price - m.cost_price) * si.quantity) as total_profit_made
        FROM sale_items si
        JOIN medicines m ON si.medicine_id = m.id
        JOIN sales s ON si.sale_id = s.id
        GROUP BY si.medicine_id
    ) s ON m.id = s.medicine_id
    ORDER BY m.quantity * (m.selling_price - m.cost_price) DESC
")->fetch_all(MYSQLI_ASSOC);

// Calculate totals
$totals = [
    'total_cost' => 0,
    'potential_revenue' => 0,
    'potential_profit' => 0,
    'total_sold' => 0,
    'total_sales_amount' => 0,
    'total_profit_made' => 0
];

foreach ($medicines as $medicine) {
    $totals['total_cost'] += $medicine['total_cost'];
    $totals['potential_revenue'] += $medicine['potential_revenue'];
    $totals['potential_profit'] += $medicine['potential_profit'];
    $totals['total_sold'] += $medicine['total_sold'];
    $totals['total_sales_amount'] += $medicine['total_sales_amount'];
    $totals['total_profit_made'] += $medicine['total_profit_made'];
}

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<style>
/* Profit Analysis Styles using Root Colors */
:root {
    --profit-color: #4caf50;
    --revenue-color: #2196f3;
    --stock-color: #ff9800;
    --sales-color: #9c27b0;
}

/* Page Header */
.profit-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
    color: var(--accent-color);
    padding: 2.5rem 2rem;
    border-radius: var(--border-radius);
    margin-bottom: 2rem;
    box-shadow: var(--box-shadow);
    position: relative;
    overflow: hidden;
}

.profit-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    border-radius: 50%;
}

.profit-header h1 {
    font-size: 2.25rem;
    font-weight: 700;
    margin-bottom: 0.75rem;
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 1rem;
    color: white;
}

.profit-header h1 i {
    font-size: 2rem;
    background: rgba(255, 255, 255, 0.2);
    padding: 0.75rem;
    border-radius: 10px;
    backdrop-filter: blur(10px);
}

.profit-header p {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.1rem;
    max-width: 600px;
    position: relative;
    z-index: 1;
    margin: 0;
    line-height: 1.6;
}

/* Summary Cards */
.summary-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2.5rem;
}

.summary-card {
    background: var(--bg-white);
    border-radius: var(--border-radius);
    padding: 1.75rem;
    box-shadow: var(--box-shadow);
    transition: var(--transition);
    border: 2px solid transparent;
    position: relative;
    overflow: hidden;
    min-height: 180px;
    display: flex;
    flex-direction: column;
}

.summary-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--box-shadow-hover);
    border-color: var(--primary-light);
}

.summary-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 6px;
    height: 100%;
    background: linear-gradient(to bottom, var(--primary-color), var(--primary-light));
}

.profit-card::before { background: linear-gradient(to bottom, var(--success), #2e7d32); }
.sales-card::before { background: linear-gradient(to bottom, var(--info), #0d47a1); }
.revenue-card::before { background: linear-gradient(to bottom, #9c27b0, #6a1b9a); }
.stock-card::before { background: linear-gradient(to bottom, var(--warning), #ef6c00); }

.card-icon {
    width: 60px;
    height: 60px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.25rem;
    font-size: 1.75rem;
    color: white;
}

.profit-card .card-icon {
    background: linear-gradient(135deg, var(--success), #2e7d32);
    box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
}

.sales-card .card-icon {
    background: linear-gradient(135deg, var(--info), #0d47a1);
    box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
}

.revenue-card .card-icon {
    background: linear-gradient(135deg, #9c27b0, #6a1b9a);
    box-shadow: 0 4px 15px rgba(156, 39, 176, 0.3);
}

.stock-card .card-icon {
    background: linear-gradient(135deg, var(--warning), #ef6c00);
    box-shadow: 0 4px 15px rgba(255, 152, 0, 0.3);
}

.card-value {
    font-size: 2.5rem;
    font-weight: 800;
    margin: 0.5rem 0;
    line-height: 1;
    color: var(--text-dark);
    text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
}

.profit-card .card-value { color: var(--success); }
.sales-card .card-value { color: var(--info); }
.revenue-card .card-value { color: #6a1b9a; }
.stock-card .card-value { color: var(--warning); }

.card-label {
    color: var(--text-light);
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.card-description {
    color: var(--text-light);
    font-size: 0.875rem;
    margin: 0;
    margin-top: auto;
    padding-top: 0.75rem;
    border-top: 1px solid #e0e0e0;
}

/* Filters */
.profit-filters {
    background: var(--bg-white);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: var(--box-shadow);
    border: 1px solid #e0e0e0;
}

.filter-group {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-btn {
    padding: 0.75rem 1.5rem;
    background: var(--bg-light);
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    color: var(--text-light);
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.95rem;
}

.filter-btn:hover {
    background: white;
    border-color: var(--primary-light);
    color: var(--primary-color);
    transform: translateY(-2px);
}

.filter-btn.active {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
    border-color: transparent;
    box-shadow: var(--box-shadow);
}

.filter-btn.active:hover {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
    transform: translateY(-2px);
}

/* Profit Table */
.profit-table-container {
    background: var(--bg-white);
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--box-shadow);
    margin-bottom: 2rem;
    border: 1px solid #e0e0e0;
}

.table-header {
    padding: 1.5rem;
    background: linear-gradient(135deg, rgba(45, 106, 79, 0.05), rgba(45, 106, 79, 0.1));
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.table-header h3 {
    margin: 0;
    color: var(--primary-color);
    font-size: 1.5rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.table-tools {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.search-box {
    position: relative;
}

.search-box input {
    padding: 0.75rem 1rem 0.75rem 3rem;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    width: 280px;
    font-size: 0.95rem;
    transition: var(--transition);
    background: var(--bg-light);
    color: var(--text-dark);
}

.search-box input:focus {
    outline: none;
    border-color: var(--primary-light);
    background: white;
    box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
}

.search-box i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-light);
}

/* Table Styling */
.profit-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.profit-table thead {
    background: linear-gradient(135deg, rgba(45, 106, 79, 0.1), rgba(45, 106, 79, 0.05));
}

.profit-table th {
    padding: 1.25rem 1.5rem;
    text-align: left;
    font-weight: 700;
    color: var(--primary-color);
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--primary-light);
    white-space: nowrap;
    cursor: pointer;
    transition: var(--transition);
}

.profit-table th:hover {
    background: rgba(45, 106, 79, 0.1);
}

.profit-table th i {
    margin-left: 0.5rem;
    opacity: 0.6;
}

.profit-table tbody tr {
    transition: var(--transition);
    border-bottom: 1px solid #e0e0e0;
}

.profit-table tbody tr:last-child {
    border-bottom: none;
}

.profit-table tbody tr:hover {
    background: rgba(45, 106, 79, 0.05);
}

.profit-table td {
    padding: 1.25rem 1.5rem;
    color: var(--text-dark);
    font-weight: 500;
    border-bottom: 1px solid #e0e0e0;
}

.profit-table td:first-child {
    font-weight: 600;
    color: var(--primary-color);
}

/* Progress Bars */
.progress-container {
    width: 100px;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
    margin-top: 0.25rem;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-light), var(--secondary-color));
    border-radius: 4px;
    transition: width 0.3s ease;
}

/* Profit Indicators */
.profit-indicator {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 700;
    white-space: nowrap;
}

.profit-positive {
    background: rgba(76, 175, 80, 0.15);
    color: #2e7d32;
    border: 1px solid rgba(76, 175, 80, 0.3);
}

.profit-negative {
    background: rgba(244, 67, 54, 0.15);
    color: #c62828;
    border: 1px solid rgba(244, 67, 54, 0.3);
}

.profit-neutral {
    background: rgba(158, 158, 158, 0.15);
    color: #616161;
    border: 1px solid rgba(158, 158, 158, 0.3);
}

/* Text colors */
.text-success { color: var(--success) !important; }
.text-danger { color: var(--danger) !important; }
.text-warning { color: var(--warning) !important; }
.text-info { color: var(--info) !important; }
.text-primary { color: var(--primary-color) !important; }
.text-light { color: var(--text-light) !important; }

/* Export Options */
.export-options {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    justify-content: flex-end;
}

.export-btn {
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
    transition: var(--transition);
    border: none;
    cursor: pointer;
    font-size: 1rem;
    min-width: 180px;
    justify-content: center;
}

.export-btn.pdf {
    background: linear-gradient(135deg, var(--danger), #d32f2f);
    color: white;
    border: 2px solid transparent;
}

.export-btn.excel {
    background: linear-gradient(135deg, var(--success), #2e7d32);
    color: white;
    border: 2px solid transparent;
}

.export-btn.print {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
    border: 2px solid transparent;
}

.export-btn:hover {
    transform: translateY(-3px);
    box-shadow: var(--box-shadow-hover);
}

.export-btn:active {
    transform: translateY(-1px);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-light);
}

.empty-state i {
    font-size: 4rem;
    color: #e0e0e0;
    margin-bottom: 1.5rem;
    opacity: 0.5;
}

.empty-state h3 {
    color: var(--text-dark);
    margin-bottom: 0.75rem;
    font-size: 1.5rem;
}

.empty-state p {
    max-width: 400px;
    margin: 0 auto 2rem;
    color: var(--text-light);
    line-height: 1.6;
}

/* Loading Animation */
.loading-spinner {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 3rem;
}

.spinner {
    width: 50px;
    height: 50px;
    border: 4px solid #e0e0e0;
    border-top-color: var(--primary-color);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Print Styles */
@media print {
    .profit-header,
    .summary-cards,
    .profit-filters,
    .export-options {
        display: none;
    }
    
    .profit-table-container {
        box-shadow: none;
        border: 1px solid #000;
    }
    
    .profit-table th {
        background: #f0f0f0 !important;
        -webkit-print-color-adjust: exact;
        color-adjust: exact;
        color: #000 !important;
    }
    
    .profit-table td {
        color: #000 !important;
    }
}

/* Responsive Design */
@media (max-width: 1200px) {
    .summary-cards {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .profit-table {
        display: block;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .profit-table th,
    .profit-table td {
        min-width: 150px;
    }
}

@media (max-width: 992px) {
    .profit-header {
        padding: 2rem 1.5rem;
    }
    
    .profit-header h1 {
        font-size: 2rem;
    }
    
    .table-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .table-tools {
        width: 100%;
    }
    
    .search-box input {
        width: 100%;
    }
}

@media (max-width: 768px) {
    .summary-cards {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .summary-card {
        padding: 1.5rem;
        min-height: 160px;
    }
    
    .card-value {
        font-size: 2rem;
    }
    
    .filter-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-btn {
        width: 100%;
        justify-content: center;
    }
    
    .profit-table th,
    .profit-table td {
        padding: 1rem;
        font-size: 0.875rem;
    }
    
    .export-options {
        flex-direction: column;
    }
    
    .export-btn {
        width: 100%;
        min-width: auto;
    }
}

@media (max-width: 576px) {
    .profit-header {
        padding: 1.5rem 1rem;
    }
    
    .profit-header h1 {
        font-size: 1.75rem;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .profit-header h1 i {
        font-size: 1.5rem;
        padding: 0.5rem;
    }
    
    .profit-table th,
    .profit-table td {
        padding: 0.75rem;
        font-size: 0.8125rem;
        min-width: 120px;
    }
    
    .profit-indicator {
        padding: 0.375rem 0.75rem;
        font-size: 0.8125rem;
    }
}
</style>

<div class="profit-header">
    <h1><i class="fas fa-chart-line"></i> Profit Analysis Dashboard</h1>
    <p>Track potential profits, actual sales performance, and inventory profitability</p>
</div>

<!-- Summary Cards -->
<div class="summary-cards">
    <div class="summary-card profit-card">
        <div class="card-icon">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <h3 class="card-label"><i class="fas fa-bullseye"></i> Total Potential Profit</h3>
        <div class="card-value">₵<?php echo number_format($totals['potential_profit'], 2); ?></div>
        <p class="card-description">If all current stock is sold at current prices</p>
    </div>
    
    <div class="summary-card sales-card">
        <div class="card-icon">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <h3 class="card-label"><i class="fas fa-chart-pie"></i> Actual Profit Made</h3>
        <div class="card-value">₵<?php echo number_format($totals['total_profit_made'], 2); ?></div>
        <p class="card-description">Profit earned from completed sales</p>
    </div>
    
    <div class="summary-card revenue-card">
        <div class="card-icon">
            <i class="fas fa-chart-bar"></i>
        </div>
        <h3 class="card-label"><i class="fas fa-cash-register"></i> Sales Revenue</h3>
        <div class="card-value">₵<?php echo number_format($totals['total_sales_amount'], 2); ?></div>
        <p class="card-description">Total revenue from all sales</p>
    </div>
    
    <div class="summary-card stock-card">
        <div class="card-icon">
            <i class="fas fa-boxes"></i>
        </div>
        <h3 class="card-label"><i class="fas fa-warehouse"></i> Inventory Value</h3>
        <div class="card-value">₵<?php echo number_format($totals['total_cost'], 2); ?></div>
        <p class="card-description">Total cost of current stock</p>
    </div>
</div>

<!-- Filters -->
<div class="profit-filters">
    <div class="filter-group">
        <button class="filter-btn active" data-filter="all">
            <i class="fas fa-layer-group"></i> All Medicines
        </button>
        <button class="filter-btn" data-filter="profitable">
            <i class="fas fa-arrow-up"></i> Most Profitable
        </button>
        <button class="filter-btn" data-filter="low-profit">
            <i class="fas fa-arrow-down"></i> Low Profit Margin
        </button>
        <button class="filter-btn" data-filter="sold">
            <i class="fas fa-fire"></i> Best Selling
        </button>
        <button class="filter-btn" data-filter="low-stock">
            <i class="fas fa-exclamation-triangle"></i> Low Stock
        </button>
    </div>
</div>

<!-- Profit Analysis Table -->
<div class="profit-table-container">
    <div class="table-header">
        <h3><i class="fas fa-table"></i> Medicine Profit Analysis</h3>
        <div class="table-tools">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchMedicines" placeholder="Search medicines by name...">
            </div>
            <button class="btn btn-outline" id="refreshTable">
                <i class="fas fa-sync-alt"></i> Refresh Data
            </button>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="profit-table">
            <thead>
                <tr>
                    <th data-sort="name">Medicine Name <i class="fas fa-sort"></i></th>
                    <th data-sort="stock">Stock <i class="fas fa-sort"></i></th>
                    <th data-sort="cost">Unit Cost <i class="fas fa-sort"></i></th>
                    <th data-sort="price">Unit Price <i class="fas fa-sort"></i></th>
                    <th data-sort="unit-profit">Unit Profit <i class="fas fa-sort"></i></th>
                    <th data-sort="total-cost">Total Cost <i class="fas fa-sort"></i></th>
                    <th data-sort="potential-revenue">Potential Revenue <i class="fas fa-sort"></i></th>
                    <th data-sort="potential-profit">Potential Profit <i class="fas fa-sort"></i></th>
                    <th data-sort="sold">Sold Units <i class="fas fa-sort"></i></th>
                    <th data-sort="sales-revenue">Sales Revenue <i class="fas fa-sort"></i></th>
                    <th data-sort="profit-made">Profit Made <i class="fas fa-sort"></i></th>
                    <th data-sort="margin">Profit Margin <i class="fas fa-sort"></i></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($medicines)): ?>
                <tr>
                    <td colspan="12" class="empty-state">
                        <i class="fas fa-chart-pie"></i>
                        <h3>No Profit Data Available</h3>
                        <p>Start adding medicines and making sales to see profit analysis</p>
                        <a href="manage_medicines.php" class="btn btn-primary mt-3">
                            <i class="fas fa-plus-circle"></i> Add Medicines
                        </a>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($medicines as $medicine): 
                        $profit_margin = $medicine['selling_price'] > 0 ? 
                            (($medicine['selling_price'] - $medicine['cost_price']) / $medicine['selling_price'] * 100) : 0;
                        $progress_width = min(100, $medicine['total_sold'] / max(1, $medicine['quantity']) * 100);
                    ?>
                    <tr class="medicine-row" 
                        data-name="<?php echo strtolower($medicine['name']); ?>"
                        data-profit="<?php echo $medicine['potential_profit']; ?>"
                        data-margin="<?php echo $profit_margin; ?>"
                        data-sold="<?php echo $medicine['total_sold']; ?>"
                        data-stock="<?php echo $medicine['quantity']; ?>"
                        data-cost="<?php echo $medicine['cost_price']; ?>"
                        data-price="<?php echo $medicine['selling_price']; ?>">
                        <td>
                            <strong><?php echo htmlspecialchars($medicine['name']); ?></strong>
                            <?php if ($medicine['quantity'] <= $medicine['reorder_level']): ?>
                            <span class="profit-indicator profit-negative" title="Low Stock">
                                <i class="fas fa-exclamation-triangle"></i> Low Stock
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="<?php echo $medicine['quantity'] <= $medicine['reorder_level'] ? 'text-danger' : 'text-success'; ?>">
                                <?php echo $medicine['quantity']; ?>
                            </span>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: <?php echo min(100, ($medicine['quantity'] / max(1, $medicine['quantity'] + $medicine['total_sold'])) * 100); ?>%"></div>
                            </div>
                        </td>
                        <td><strong>₵<?php echo number_format($medicine['cost_price'], 2); ?></strong></td>
                        <td><strong>₵<?php echo number_format($medicine['selling_price'], 2); ?></strong></td>
                        <td>
                            <span class="profit-indicator <?php echo $medicine['unit_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                <i class="fas fa-<?php echo $medicine['unit_profit'] > 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                ₵<?php echo number_format($medicine['unit_profit'], 2); ?>
                            </span>
                        </td>
                        <td><strong>₵<?php echo number_format($medicine['total_cost'], 2); ?></strong></td>
                        <td><strong>₵<?php echo number_format($medicine['potential_revenue'], 2); ?></strong></td>
                        <td>
                            <span class="profit-indicator <?php echo $medicine['potential_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                <i class="fas fa-<?php echo $medicine['potential_profit'] > 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                ₵<?php echo number_format($medicine['potential_profit'], 2); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <span class="<?php echo $medicine['total_sold'] > 0 ? 'text-success' : 'text-light'; ?>">
                                    <?php echo $medicine['total_sold']; ?>
                                </span>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $progress_width; ?>%"></div>
                                </div>
                            </div>
                        </td>
                        <td><strong>₵<?php echo number_format($medicine['total_sales_amount'], 2); ?></strong></td>
                        <td>
                            <span class="profit-indicator <?php echo $medicine['total_profit_made'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                <i class="fas fa-<?php echo $medicine['total_profit_made'] > 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                ₵<?php echo number_format($medicine['total_profit_made'], 2); ?>
                            </span>
                        </td>
                        <td>
                            <span class="profit-indicator <?php echo $profit_margin > 30 ? 'profit-positive' : ($profit_margin > 15 ? 'profit-neutral' : 'profit-negative'); ?>">
                                <i class="fas fa-percentage"></i>
                                <?php echo number_format($profit_margin, 1); ?>%
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Export Options -->
<div class="export-options">
    <button class="export-btn pdf" id="exportPDF">
        <i class="fas fa-file-pdf"></i> Export as PDF
    </button>
    <a href="../api/export_report.php?type=profit&download=true" class="export-btn excel">
        <i class="fas fa-file-excel"></i> Export as Excel
    </a>
    <button class="export-btn print" onclick="window.print()">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>

<script>
// Filter functionality
document.querySelectorAll('.filter-btn').forEach(button => {
    button.addEventListener('click', function() {
        // Remove active class from all buttons
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Add active class to clicked button
        this.classList.add('active');
        
        const filter = this.getAttribute('data-filter');
        filterMedicines(filter);
    });
});

function filterMedicines(filter) {
    const rows = document.querySelectorAll('.medicine-row');
    
    rows.forEach(row => {
        const name = row.getAttribute('data-name');
        const profit = parseFloat(row.getAttribute('data-profit'));
        const margin = parseFloat(row.getAttribute('data-margin'));
        const sold = parseInt(row.getAttribute('data-sold'));
        const stock = parseInt(row.getAttribute('data-stock'));
        
        let show = true;
        
        switch(filter) {
            case 'profitable':
                show = profit > 1000 && margin > 30;
                break;
            case 'low-profit':
                show = margin <= 15 && margin > 0;
                break;
            case 'sold':
                show = sold > 50;
                break;
            case 'low-stock':
                show = stock <= 10;
                break;
            case 'all':
            default:
                show = true;
        }
        
        row.style.display = show ? '' : 'none';
    });
}

// Search functionality
document.getElementById('searchMedicines').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase().trim();
    const rows = document.querySelectorAll('.medicine-row');
    
    rows.forEach(row => {
        const name = row.getAttribute('data-name');
        row.style.display = name.includes(searchTerm) ? '' : 'none';
    });
});

// Refresh table
document.getElementById('refreshTable').addEventListener('click', function() {
    const btn = this;
    const icon = btn.querySelector('i');
    
    // Show loading state
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
    
    // Reload page after 1 second
    setTimeout(() => {
        location.reload();
    }, 1000);
});

// Sort table functionality
let currentSort = { column: null, direction: 'asc' };

document.querySelectorAll('.profit-table th[data-sort]').forEach(th => {
    th.addEventListener('click', function() {
        const column = this.getAttribute('data-sort');
        sortTable(column);
    });
});

function sortTable(column) {
    const rows = Array.from(document.querySelectorAll('.medicine-row'));
    const direction = currentSort.column === column && currentSort.direction === 'asc' ? 'desc' : 'asc';
    currentSort = { column, direction };
    
    // Remove sort icons from all headers
    document.querySelectorAll('.profit-table th i').forEach(icon => {
        icon.className = 'fas fa-sort';
    });
    
    // Add sort icon to current header
    const currentTh = document.querySelector(`.profit-table th[data-sort="${column}"]`);
    const icon = currentTh.querySelector('i');
    icon.className = direction === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
    
    rows.sort((a, b) => {
        let aValue, bValue;
        
        switch(column) {
            case 'name':
                aValue = a.getAttribute('data-name');
                bValue = b.getAttribute('data-name');
                break;
            case 'stock':
                aValue = parseInt(a.getAttribute('data-stock'));
                bValue = parseInt(b.getAttribute('data-stock'));
                break;
            case 'cost':
                aValue = parseFloat(a.getAttribute('data-cost'));
                bValue = parseFloat(b.getAttribute('data-cost'));
                break;
            case 'price':
                aValue = parseFloat(a.getAttribute('data-price'));
                bValue = parseFloat(b.getAttribute('data-price'));
                break;
            case 'profit':
                aValue = parseFloat(a.getAttribute('data-profit'));
                bValue = parseFloat(b.getAttribute('data-profit'));
                break;
            case 'margin':
                aValue = parseFloat(a.getAttribute('data-margin'));
                bValue = parseFloat(b.getAttribute('data-margin'));
                break;
            case 'sold':
                aValue = parseInt(a.getAttribute('data-sold'));
                bValue = parseInt(b.getAttribute('data-sold'));
                break;
            default:
                return 0;
        }
        
        if (direction === 'asc') {
            return aValue > bValue ? 1 : -1;
        } else {
            return aValue < bValue ? 1 : -1;
        }
    });
    
    // Reorder rows in DOM
    const tbody = document.querySelector('.profit-table tbody');
    rows.forEach(row => tbody.appendChild(row));
}

// Export to PDF functionality
document.getElementById('exportPDF').addEventListener('click', function() {
    const btn = this;
    const originalHTML = btn.innerHTML;
    
    // Show loading state
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
    btn.disabled = true;
    
    // Simulate PDF generation
    setTimeout(() => {
        // Detect mobile device
        const isMobile = /Mobi|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || (window.innerWidth && window.innerWidth < 768);
        
        // Create a print-friendly version
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Profit Analysis Report - ADMS Pharmacy</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 40px; color: #000; }
                    h1 { color: #1a472a; border-bottom: 3px solid #1a472a; padding-bottom: 15px; margin-bottom: 30px; }
                    .report-header { margin-bottom: 30px; }
                    .report-date { color: #666; font-size: 14px; margin-bottom: 20px; }
                    .summary-box { background: #f5f5f5; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 5px solid #1a472a; }
                    .summary-box h3 { margin-top: 0; color: #1a472a; }
                    .summary-item { display: flex; justify-content: space-between; margin: 10px 0; }
                    table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 12px; }
                    th { background: #1a472a; color: white; padding: 12px 8px; text-align: left; border: 1px solid #ddd; }
                    td { padding: 10px 8px; border: 1px solid #ddd; }
                    .profit-positive { color: #2e7d32; font-weight: bold; }
                    .profit-negative { color: #c62828; font-weight: bold; }
                    .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666; font-size: 12px; }
                    .mobile-instructions { 
                        position: fixed; 
                        top: 20px; 
                        right: 20px; 
                        background: #fff3cd; 
                        border: 2px solid #ffc107; 
                        border-radius: 8px; 
                        padding: 15px; 
                        max-width: 300px; 
                        box-shadow: 0 4px 12px rgba(0,0,0,0.15); 
                        z-index: 1000; 
                        font-size: 14px; 
                        display: none; 
                    }
                    .mobile-instructions.show { display: block; }
                    .mobile-instructions h4 { margin: 0 0 10px 0; color: #856404; }
                    .mobile-instructions ol { margin: 0 0 15px 0; padding-left: 20px; }
                    .mobile-instructions li { margin-bottom: 5px; }
                    .print-btn { 
                        background: #28a745; 
                        color: white; 
                        border: none; 
                        padding: 10px 20px; 
                        border-radius: 5px; 
                        cursor: pointer; 
                        font-weight: bold; 
                        width: 100%; 
                    }
                    .print-btn:hover { background: #218838; }
                    @media print { .mobile-instructions { display: none !important; } }
                </style>
            </head>
            <body>
                <div class="mobile-instructions ${isMobile ? 'show' : ''}" id="mobileInstructions">
                    <h4><i class="fas fa-info-circle"></i> Mobile PDF Export</h4>
                    <ol>
                        <li>Tap the "Print to PDF" button below</li>
                        <li>Select "Print" from your browser menu</li>
                        <li>Choose "Save as PDF" option</li>
                        <li>Save the file to your device</li>
                    </ol>
                    <button class="print-btn" onclick="window.print()">
                        <i class="fas fa-print"></i> Print to PDF
                    </button>
                </div>
                
                <div class="report-header">
                    <h1><i class="fas fa-chart-line"></i> ADMS Pharmacy - Profit Analysis Report</h1>
                    <div class="report-date">Generated on: ${new Date().toLocaleDateString('en-GB', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</div>
                </div>
                
                <div class="summary-box">
                    <h3>Summary</h3>
                    <div class="summary-item">
                        <span>Total Potential Profit:</span>
                        <strong>₵<?php echo number_format($totals['potential_profit'], 2); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Profit Made So Far:</span>
                        <strong>₵<?php echo number_format($totals['total_profit_made'], 2); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Total Sales Revenue:</span>
                        <strong>₵<?php echo number_format($totals['total_sales_amount'], 2); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Inventory Value:</span>
                        <strong>₵<?php echo number_format($totals['total_cost'], 2); ?></strong>
                    </div>
                </div>
                
                <h3>Detailed Profit Analysis</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Medicine</th>
                            <th>Stock</th>
                            <th>Unit Cost</th>
                            <th>Unit Price</th>
                            <th>Unit Profit</th>
                            <th>Total Cost</th>
                            <th>Potential Revenue</th>
                            <th>Potential Profit</th>
                            <th>Sold Units</th>
                            <th>Sales Revenue</th>
                            <th>Profit Made</th>
                            <th>Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($medicines as $medicine): 
                            $profit_margin = $medicine['selling_price'] > 0 ? 
                                (($medicine['selling_price'] - $medicine['cost_price']) / $medicine['selling_price'] * 100) : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($medicine['name']); ?></td>
                            <td><?php echo $medicine['quantity']; ?></td>
                            <td>₵<?php echo number_format($medicine['cost_price'], 2); ?></td>
                            <td>₵<?php echo number_format($medicine['selling_price'], 2); ?></td>
                            <td class="<?php echo $medicine['unit_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                ₵<?php echo number_format($medicine['unit_profit'], 2); ?>
                            </td>
                            <td>₵<?php echo number_format($medicine['total_cost'], 2); ?></td>
                            <td>₵<?php echo number_format($medicine['potential_revenue'], 2); ?></td>
                            <td class="<?php echo $medicine['potential_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                ₵<?php echo number_format($medicine['potential_profit'], 2); ?>
                            </td>
                            <td><?php echo $medicine['total_sold']; ?></td>
                            <td>₵<?php echo number_format($medicine['total_sales_amount'], 2); ?></td>
                            <td class="<?php echo $medicine['total_profit_made'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                ₵<?php echo number_format($medicine['total_profit_made'], 2); ?>
                            </td>
                            <td class="<?php echo $profit_margin > 20 ? 'profit-positive' : ($profit_margin > 0 ? '' : 'profit-negative'); ?>">
                                <?php echo number_format($profit_margin, 1); ?>%
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="footer">
                    <p>Generated by ADMS Pharmacy Sales Management System</p>
                    <p>© <?php echo date('Y'); ?> ADMS Pharmacy. All rights reserved.</p>
                    <p>This report is confidential and intended for authorized personnel only.</p>
                </div>
                
                <script>
                    window.onload = function() {
                        if (!${isMobile}) {
                            window.print();
                            setTimeout(() => window.close(), 1000);
                        }
                    }
                <\/script>
            </body>
            </html>
        `);
        
        printWindow.document.close();
        
        // Restore button state
        setTimeout(() => {
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }, 2000);
    }, 1500);
});

// Add animation on page load
document.addEventListener('DOMContentLoaded', function() {
    // Animate summary cards
    document.querySelectorAll('.summary-card').forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 150);
    });
    
    // Animate table rows
    setTimeout(() => {
        document.querySelectorAll('.medicine-row').forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateX(-20px)';
            
            setTimeout(() => {
                row.style.transition = 'all 0.4s ease';
                row.style.opacity = '1';
                row.style.transform = 'translateX(0)';
            }, index * 50);
        });
    }, 800);
});

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + F to focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        document.getElementById('searchMedicines').focus();
    }
    
    // Ctrl/Cmd + R to refresh
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        document.getElementById('refreshTable').click();
    }
    
    // Escape to clear search
    if (e.key === 'Escape') {
        const searchInput = document.getElementById('searchMedicines');
        searchInput.value = '';
        const rows = document.querySelectorAll('.medicine-row');
        rows.forEach(row => row.style.display = '');
        searchInput.blur();
    }
});

// Add tooltips for profit indicators
document.querySelectorAll('.profit-indicator').forEach(indicator => {
    indicator.setAttribute('title', indicator.textContent.trim());
});
</script>

<?php include '../includes/footer.php'; ?>