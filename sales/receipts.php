<?php
require_once '../config/database.php';
redirectIfNotSales();

$page_title = 'Recent Receipts';

$user_id = $_SESSION['user_id'];

// Get user's recent sales
$sales = $conn->query("
    SELECT * FROM sales 
    WHERE served_by = $user_id 
    ORDER BY sale_date DESC 
    LIMIT 50
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/sales_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-receipt"></i> Recent Receipts</h1>
    <div class="receipt-summary">
        <span class="badge badge-primary"><?php echo count($sales); ?> receipts</span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Your Sales History</h3>
        <div class="search-box">
            <input type="text" id="searchReceipts" placeholder="Search receipts..." class="form-control">
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="data-table" id="receiptsTable">
            <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Date & Time</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total Amount</th>
                    <th>Payment Method</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $sale): 
                    // Get item count
                    $item_count = $conn->query("SELECT COUNT(*) as count FROM sale_items WHERE sale_id = {$sale['id']}")->fetch_assoc()['count'];
                ?>
                <tr>
                    <td><strong><?php echo $sale['receipt_no']; ?></strong></td>
                    <td><?php echo formatDateTimeGH($sale['sale_date']); ?></td>
                    <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                    <td><?php echo $item_count; ?> items</td>
                    <td><strong>₵<?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                    <td>
                        <span class="badge badge-<?php 
                            echo $sale['payment_method'] == 'cash' ? 'success' : 
                                 ($sale['payment_method'] == 'momo' ? 'warning' : 'info'); 
                        ?>">
                            <?php echo strtoupper($sale['payment_method']); ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <a href="../print/receipt.php?id=<?php echo $sale['id']; ?>" target="_blank" class="btn btn-sm btn-primary">
                                <i class="fas fa-print"></i> Reprint
                            </a>
                            <button class="btn btn-sm btn-outline view-receipt" data-id="<?php echo $sale['id']; ?>">
                                <i class="fas fa-eye"></i> View
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($sales)): ?>
    <div class="empty-state">
        <i class="fas fa-receipt fa-3x"></i>
        <h3>No Receipts Found</h3>
        <p>You haven't made any sales yet.</p>
        <a href="pos.php" class="btn btn-primary">
            <i class="fas fa-cash-register"></i> Make Your First Sale
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Receipt Details Modal -->
<div class="modal" id="receiptModal" style="display: none;">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> Receipt Details</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div id="receiptDetails">
                <!-- Details will be loaded here -->
            </div>
        </div>
        <div class="modal-footer">
            <a href="#" id="modalPrintLink" target="_blank" class="btn btn-primary">
                <i class="fas fa-print"></i> Print Receipt
            </a>
            <button type="button" class="btn btn-outline close-modal">Close</button>
        </div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchReceipts').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#receiptsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// View receipt details
document.querySelectorAll('.view-receipt').forEach(button => {
    button.addEventListener('click', function() {
        const saleId = this.getAttribute('data-id');
        
        fetch(SITE_URL + `api/get_sale_details.php?id=${saleId}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('modalPrintLink').href = SITE_URL + `print/receipt.php?id=${saleId}`;
                
                let html = `
                    <div class="receipt-preview">
                        <div class="receipt-header">
                            <h4>ADMS Pharmacy</h4>
                            <p>Receipt: ${data.receipt_no}</p>
                        </div>
                        
                        <div class="receipt-info">
                            <div class="row">
                                <div class="col-6">
                                    <p><strong>Date:</strong> ${data.sale_date}</p>
                                    <p><strong>Customer:</strong> ${data.customer_name}</p>
                                </div>
                                <div class="col-6">
                                    <p><strong>Payment:</strong> <span class="badge badge-primary">${data.payment_method.toUpperCase()}</span></p>
                                    <p><strong>Status:</strong> <span class="badge badge-success">${data.payment_status.toUpperCase()}</span></p>
                                </div>
                            </div>
                        </div>
                        
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Qty</th>
                                    <th>Price</th>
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
                    </div>
                `;
                
                document.getElementById('receiptDetails').innerHTML = html;
                document.getElementById('receiptModal').style.display = 'flex';
            })
            .catch(error => console.error('Error:', error));
    });
});

// Close modal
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
.receipt-summary {
    display: flex;
    align-items: center;
    gap: 10px;
}

.search-box {
    width: 300px;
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

.receipt-preview {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.receipt-preview .receipt-header {
    text-align: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px dashed #ddd;
}

.receipt-preview .receipt-header h4 {
    margin: 0;
    color: var(--primary-color);
}
</style>

<?php include '../includes/footer.php'; ?>