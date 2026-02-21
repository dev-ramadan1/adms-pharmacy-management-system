<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Point of Sale';

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="pos-header">
    <h1><i class="fas fa-cash-register"></i> Point of Sale</h1>
    <div class="pos-actions">
        <button class="btn btn-outline" id="clearCart">
            <i class="fas fa-trash"></i> Clear Cart
        </button>
        <button class="btn btn-primary" id="holdSale">
            <i class="fas fa-pause"></i> Hold Sale
        </button>
    </div>
</div>

<div class="pos-container">
    <!-- Left Column: Product Search and Selection -->
    <div class="pos-products">
        <div class="product-search">
            <i class="fas fa-search"></i>
            <input type="text" id="productSearch" placeholder="Search medicine by name or barcode..." autocomplete="off">
        </div>
        
        <div id="searchResults" class="product-grid">
            <!-- Search results will appear here -->
        </div>
        
        <div class="selected-product-form card" style="display: none;" id="productForm">
            <div class="card-header">
                <h3><i class="fas fa-edit"></i> Add to Cart</h3>
            </div>
            <div class="form-group">
                <label for="productName">Medicine Name</label>
                <input type="text" id="productName" class="form-control" readonly>
                <input type="hidden" id="productId">
                <input type="hidden" id="productStock">
                <input type="hidden" id="productSellingPrice">
            </div>
            
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" class="form-control" value="1" min="1" max="100">
                <small id="stockMessage" class="text-muted"></small>
            </div>
            
            <div class="form-group">
                <label for="price">Unit Price (₵)</label>
                <input type="number" id="price" class="form-control" step="0.01" min="0">
            </div>
            
            <div class="form-group">
                <label for="itemTotal">Item Total (₵)</label>
                <input type="text" id="itemTotal" class="form-control" readonly>
            </div>
            
            <button class="btn btn-success btn-block" id="addToCart">
                <i class="fas fa-cart-plus"></i> Add to Cart
            </button>
        </div>
    </div>
    
    <!-- Right Column: Cart and Checkout -->
    <div class="pos-cart">
        <div class="cart-container">
            <div class="cart-header">
                <h3><i class="fas fa-shopping-cart"></i> Shopping Cart</h3>
                <span id="cartCount">0 items</span>
            </div>
            
            <div class="cart-items" id="cartItems">
                <!-- Cart items will appear here -->
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart fa-3x"></i>
                    <p>Your cart is empty</p>
                    <small>Search and add medicines to get started</small>
                </div>
            </div>
            
            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span id="subtotal">₵0.00</span>
                </div>
                <div class="summary-row">
                    <span>Discount</span>
                    <span id="discount">₵0.00</span>
                </div>
                <div class="summary-row total">
                    <span>Total Amount</span>
                    <span id="totalAmount">₵0.00</span>
                </div>
                
                <div class="payment-methods">
                    <h4>Payment Method</h4>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="paymentMethod" value="cash" checked>
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Cash</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="paymentMethod" value="momo">
                            <i class="fas fa-mobile-alt"></i>
                            <span>MoMo</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="paymentMethod" value="pos">
                            <i class="fas fa-credit-card"></i>
                            <span>POS</span>
                        </label>
                    </div>
                </div>
                
                <div class="customer-info">
                    <input type="text" id="customerName" class="form-control" placeholder="Customer name (optional)">
                </div>
                
                <div class="checkout-actions">
                    <button class="btn btn-outline" id="calculateChange">
                        <i class="fas fa-calculator"></i> Calculate Change
                    </button>
                    <button class="btn btn-success btn-lg" id="checkoutBtn">
                        <i class="fas fa-print"></i> Checkout & Print
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Calculator Modal -->
<div class="modal" id="changeModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-calculator"></i> Calculate Change</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Total Amount: <span id="modalTotal">₵0.00</span></label>
            </div>
            <div class="form-group">
                <label for="amountTendered">Amount Tendered (₵)</label>
                <input type="number" id="amountTendered" class="form-control" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label>Change Due: <span id="changeDue" class="text-success">₵0.00</span></label>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" id="confirmChange">Confirm</button>
        </div>
    </div>
</div>

<script src="../js/autocomplete.js"></script>
<script>
let cart = [];
let currentProduct = null;

// Search products
document.getElementById('productSearch').addEventListener('input', function(e) {
    const query = e.target.value;
    
    if (query.length < 2) {
        document.getElementById('searchResults').innerHTML = '';
        return;
    }
    
    fetch(SITE_URL + `api/get_medicines.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            const resultsDiv = document.getElementById('searchResults');
            resultsDiv.innerHTML = '';
            
            if (data.length === 0) {
                resultsDiv.innerHTML = '<p class="no-results">No medicines found</p>';
                return;
            }
            
            data.forEach(product => {
                const productCard = document.createElement('div');
                productCard.className = 'product-card';
                productCard.innerHTML = `
                    <h4>${product.name}</h4>
                    <p class="text-muted">Stock: ${product.quantity}</p>
                    <p class="price">₵${parseFloat(product.selling_price).toFixed(2)}</p>
                `;
                
                productCard.addEventListener('click', () => selectProduct(product));
                resultsDiv.appendChild(productCard);
            });
        })
        .catch(error => console.error('Error:', error));
});

function selectProduct(product) {
    currentProduct = product;
    document.getElementById('productForm').style.display = 'block';
    document.getElementById('productId').value = product.id;
    document.getElementById('productName').value = product.name;
    document.getElementById('productStock').value = product.quantity;
    document.getElementById('productSellingPrice').value = product.selling_price;
    document.getElementById('price').value = product.selling_price;
    document.getElementById('quantity').value = 1;
    document.getElementById('quantity').max = product.quantity;
    
    updateStockMessage();
    calculateItemTotal();
}

function updateStockMessage() {
    const stock = parseInt(document.getElementById('productStock').value);
    const quantity = parseInt(document.getElementById('quantity').value);
    const message = document.getElementById('stockMessage');
    
    if (stock < 10) {
        message.innerHTML = `<span class="text-danger">Low stock: ${stock} units available</span>`;
    } else {
        message.innerHTML = `${stock} units available`;
    }
    
    if (quantity > stock) {
        message.innerHTML += `<br><span class="text-danger">Cannot exceed available stock!</span>`;
    }
}

function calculateItemTotal() {
    const quantity = parseInt(document.getElementById('quantity').value) || 0;
    const price = parseFloat(document.getElementById('price').value) || 0;
    const total = quantity * price;
    document.getElementById('itemTotal').value = total.toFixed(2);
}

// Event listeners for quantity and price changes
document.getElementById('quantity').addEventListener('input', function() {
    updateStockMessage();
    calculateItemTotal();
});

document.getElementById('price').addEventListener('input', calculateItemTotal);

// Add to cart
document.getElementById('addToCart').addEventListener('click', function() {
    const productId = parseInt(document.getElementById('productId').value);
    const quantity = parseInt(document.getElementById('quantity').value);
    const price = parseFloat(document.getElementById('price').value);
    const stock = parseInt(document.getElementById('productStock').value);
    
    if (quantity < 1) {
        alert('Quantity must be at least 1');
        return;
    }
    
    if (quantity > stock) {
        alert('Cannot add more than available stock!');
        return;
    }
    
    const existingItem = cart.find(item => item.id === productId);
    
    if (existingItem) {
        existingItem.quantity += quantity;
        existingItem.total = existingItem.quantity * existingItem.price;
    } else {
        cart.push({
            id: productId,
            name: document.getElementById('productName').value,
            quantity: quantity,
            price: price,
            total: quantity * price
        });
    }
    
    updateCartDisplay();
    resetProductForm();
});

function resetProductForm() {
    document.getElementById('productForm').style.display = 'none';
    document.getElementById('productSearch').value = '';
    document.getElementById('searchResults').innerHTML = '';
    currentProduct = null;
}

function updateCartDisplay() {
    const cartItemsDiv = document.getElementById('cartItems');
    const cartCount = document.getElementById('cartCount');
    const subtotalEl = document.getElementById('subtotal');
    const totalAmountEl = document.getElementById('totalAmount');
    
    if (cart.length === 0) {
        cartItemsDiv.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-shopping-cart fa-3x"></i>
                <p>Your cart is empty</p>
                <small>Search and add medicines to get started</small>
            </div>
        `;
        cartCount.textContent = '0 items';
        subtotalEl.textContent = '₵0.00';
        totalAmountEl.textContent = '₵0.00';
        return;
    }
    
    let itemsHTML = '';
    let subtotal = 0;
    
    cart.forEach((item, index) => {
        subtotal += item.total;
        itemsHTML += `
            <div class="cart-item">
                <div class="item-info">
                    <h4>${item.name}</h4>
                    <p>₵${item.price.toFixed(2)} × ${item.quantity}</p>
                </div>
                <div class="item-actions">
                    <span class="item-total">₵${item.total.toFixed(2)}</span>
                    <button class="btn btn-sm btn-danger remove-item" data-index="${index}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    cartItemsDiv.innerHTML = itemsHTML;
    cartCount.textContent = `${cart.length} ${cart.length === 1 ? 'item' : 'items'}`;
    subtotalEl.textContent = `₵${subtotal.toFixed(2)}`;
    totalAmountEl.textContent = `₵${subtotal.toFixed(2)}`;
    
    // Add event listeners to remove buttons
    document.querySelectorAll('.remove-item').forEach(button => {
        button.addEventListener('click', function() {
            const index = parseInt(this.getAttribute('data-index'));
            cart.splice(index, 1);
            updateCartDisplay();
        });
    });
}

// Clear cart
document.getElementById('clearCart').addEventListener('click', function() {
    if (cart.length === 0) return;
    
    if (confirm('Are you sure you want to clear the cart?')) {
        cart = [];
        updateCartDisplay();
    }
});

// Calculate change
document.getElementById('calculateChange').addEventListener('click', function() {
    const total = parseFloat(document.getElementById('totalAmount').textContent.replace('₵', ''));
    document.getElementById('modalTotal').textContent = `₵${total.toFixed(2)}`;
    document.getElementById('amountTendered').value = '';
    document.getElementById('changeDue').textContent = '₵0.00';
    
    document.getElementById('changeModal').style.display = 'flex';
});

document.getElementById('amountTendered').addEventListener('input', function() {
    const total = parseFloat(document.getElementById('modalTotal').textContent.replace('₵', ''));
    const tendered = parseFloat(this.value) || 0;
    const change = tendered - total;
    
    document.getElementById('changeDue').textContent = `₵${Math.max(0, change).toFixed(2)}`;
    document.getElementById('changeDue').className = change >= 0 ? 'text-success' : 'text-danger';
});

document.querySelector('.close-modal').addEventListener('click', function() {
    document.getElementById('changeModal').style.display = 'none';
});

document.getElementById('confirmChange').addEventListener('click', function() {
    document.getElementById('changeModal').style.display = 'none';
});

// Checkout
document.getElementById('checkoutBtn').addEventListener('click', function() {
    if (cart.length === 0) {
        alert('Cart is empty!');
        return;
    }
    
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    const customerName = document.getElementById('customerName').value || 'Walk-in Customer';
    const totalAmount = parseFloat(document.getElementById('totalAmount').textContent.replace('₵', ''));
    
    const saleData = {
        customer_name: customerName,
        total_amount: totalAmount,
        payment_method: paymentMethod,
        items: cart
    };
    
    fetch(SITE_URL + 'api/process_sale.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(saleData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Open print window
            const printWindow = window.open(SITE_URL + `print/receipt.php?id=${data.receipt_id}`, '_blank');
            
            // Clear cart and reset
            cart = [];
            updateCartDisplay();
            document.getElementById('customerName').value = '';
            
            // Show success message
            alert('Sale completed successfully!');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while processing the sale');
    });
});
</script>

<style>
.pos-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.product-grid {
    max-height: 400px;
    overflow-y: auto;
    margin-top: 20px;
    padding: 10px;
    background: var(--bg-white);
    border-radius: var(--border-radius);
}

.product-card {
    background: var(--bg-white);
    border: 2px solid rgba(0, 0, 0, 0.05);
    border-radius: 10px;
    padding: 15px;
    cursor: pointer;
    transition: var(--transition);
}

.product-card:hover {
    border-color: var(--primary-light);
    transform: translateY(-2px);
    box-shadow: var(--box-shadow);
}

.product-card h4 {
    margin: 0 0 10px 0;
    color: var(--primary-color);
}

.product-card .price {
    font-weight: 600;
    color: var(--primary-light);
    font-size: 18px;
}

.empty-cart {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-light);
}

.empty-cart i {
    margin-bottom: 20px;
    color: rgba(0, 0, 0, 0.1);
}

.cart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid rgba(0, 0, 0, 0.05);
}

.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: rgba(0, 0, 0, 0.02);
    border-radius: 8px;
    margin-bottom: 10px;
}

.item-total {
    font-weight: 600;
    color: var(--primary-color);
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.summary-row.total {
    font-size: 18px;
    font-weight: 600;
    color: var(--primary-color);
    border-bottom: none;
    padding-top: 10px;
    border-top: 2px solid rgba(0, 0, 0, 0.1);
}

.payment-options {
    display: flex;
    gap: 10px;
    margin: 15px 0;
}

.payment-option {
    flex: 1;
    text-align: center;
    padding: 10px;
    border: 2px solid rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    cursor: pointer;
    transition: var(--transition);
}

.payment-option:hover {
    border-color: var(--primary-light);
}

.payment-option input {
    display: none;
}

.payment-option input:checked + i + span {
    color: var(--primary-color);
}

.payment-option input:checked + i {
    color: var(--primary-color);
}

.payment-option i {
    display: block;
    font-size: 24px;
    margin-bottom: 5px;
    color: var(--text-light);
}

.checkout-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.checkout-actions .btn {
    flex: 1;
}

.modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2000;
}

.modal-content {
    background: var(--bg-white);
    border-radius: var(--border-radius);
    padding: 30px;
    width: 90%;
    max-width: 400px;
    box-shadow: var(--box-shadow-hover);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid rgba(0, 0, 0, 0.1);
}

.close-modal {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: var(--text-light);
}

.modal-footer {
    margin-top: 20px;
    text-align: right;
}
</style>

<?php include '../includes/footer.php'; ?>