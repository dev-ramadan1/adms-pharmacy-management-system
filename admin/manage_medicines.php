<?php
require_once '../config/database.php';
redirectIfNotAdmin();

$page_title = 'Manage Medicines';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'name' => $_POST['name'],
            'description' => $_POST['description'],
            'cost_price' => $_POST['cost_price'],
            'selling_price' => $_POST['selling_price'],
            'quantity' => $_POST['quantity'],
            'expiry_date' => !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null,
            'barcode' => !empty($_POST['barcode']) ? $_POST['barcode'] : null,
            'category' => $_POST['category'],
            'supplier' => $_POST['supplier'],
            'reorder_level' => $_POST['reorder_level']
        ];
        
        if ($action === 'add') {
            $db->insert('medicines', $data);
            logActivity('Add Medicine', "Added new medicine: {$_POST['name']}");
            $message = 'Medicine added successfully!';
            $message_type = 'success';
        } else {
            $id = $_POST['id'];
            $db->update('medicines', $data, 'id = ?', [$id]);
            logActivity('Edit Medicine', "Updated medicine ID: $id");
            $message = 'Medicine updated successfully!';
            $message_type = 'success';
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $conn->query("DELETE FROM medicines WHERE id = $id");
        logActivity('Delete Medicine', "Deleted medicine ID: $id");
        $message = 'Medicine deleted successfully!';
        $message_type = 'success';
    }
}

// Get medicines with optional filter
$filter = $_GET['filter'] ?? '';
$where = '';
if ($filter === 'low_stock') {
    $where = 'WHERE quantity <= reorder_level';
} elseif ($filter === 'expiring') {
    $where = 'WHERE expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
}

$medicines = $conn->query("SELECT * FROM medicines $where ORDER BY name")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/admin_sidebar.php';
?>

<div class="page-header">
    <h1><i class="fas fa-pills"></i> Manage Medicines</h1>
    <div class="page-actions">
        <button class="btn btn-primary" id="addMedicineBtn">
            <i class="fas fa-plus"></i> Add New Medicine
        </button>
    </div>
</div>

<?php if (isset($message)): ?>
<div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?>">
    <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
    <?php echo $message; ?>
</div>
<?php endif; ?>

<!-- Filter Tabs -->
<div class="filter-tabs">
    <a href="?filter=" class="filter-tab <?php echo empty($filter) ? 'active' : ''; ?>">
        All Medicines
    </a>
    <a href="?filter=low_stock" class="filter-tab <?php echo $filter === 'low_stock' ? 'active' : ''; ?>">
        Low Stock
    </a>
    <a href="?filter=expiring" class="filter-tab <?php echo $filter === 'expiring' ? 'active' : ''; ?>">
        Expiring Soon
    </a>
</div>

<!-- Medicines Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Stock</th>
                    <th>Cost Price</th>
                    <th>Selling Price</th>
                    <th>Expiry Date</th>
                    <th>Category</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($medicines as $medicine): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($medicine['name']); ?></strong>
                        <?php if ($medicine['quantity'] <= $medicine['reorder_level']): ?>
                        <span class="badge badge-warning">Low Stock</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="<?php echo $medicine['quantity'] <= $medicine['reorder_level'] ? 'text-danger' : ''; ?>">
                            <?php echo $medicine['quantity']; ?>
                        </span>
                        / <?php echo $medicine['reorder_level']; ?>
                    </td>
                    <td>₵<?php echo number_format($medicine['cost_price'], 2); ?></td>
                    <td>₵<?php echo number_format($medicine['selling_price'], 2); ?></td>
                    <td>
                        <?php 
                        if ($medicine['expiry_date']) {
                            $expiry = strtotime($medicine['expiry_date']);
                            $today = time();
                            $diff = floor(($expiry - $today) / (60 * 60 * 24));
                            
                            if ($diff < 0) {
                                echo '<span class="badge badge-danger">Expired</span>';
                            } elseif ($diff <= 30) {
                                echo '<span class="badge badge-warning">' . date('Y-m-d', $expiry) . '</span>';
                            } else {
                                echo date('Y-m-d', $expiry);
                            }
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </td>
                    <td><?php echo $medicine['category'] ?: 'N/A'; ?></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-outline edit-medicine" data-id="<?php echo $medicine['id']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-medicine" data-id="<?php echo $medicine['id']; ?>" data-name="<?php echo htmlspecialchars($medicine['name']); ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Medicine Modal -->
<div class="modal" id="medicineModal" style="display: none;">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-pills"></i> <span id="modalTitle">Add New Medicine</span></h3>
            <button class="close-modal">&times;</button>
        </div>
        <form method="POST" id="medicineForm">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="medicineId">
            
            <div class="modal-body">
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="name">Medicine Name *</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="barcode">Barcode</label>
                            <input type="text" id="barcode" name="barcode" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="form-control">
                                <option value="">Select Category</option>
                                <option value="Tablet">Tablet</option>
                                <option value="Capsule">Capsule</option>
                                <option value="Syrup">Syrup</option>
                                <option value="Injection">Injection</option>
                                <option value="Ointment">Ointment</option>
                                <option value="Drops">Drops</option>
                                <option value="Inhaler">Inhaler</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantity">Quantity in Stock *</label>
                            <input type="number" id="quantity" name="quantity" class="form-control" required min="0">
                        </div>
                    </div>
                    
                    <div class="col-6">
                        <div class="form-group">
                            <label for="cost_price">Cost Price (₵) *</label>
                            <input type="number" id="cost_price" name="cost_price" class="form-control" required step="0.01" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="selling_price">Selling Price (₵) *</label>
                            <input type="number" id="selling_price" name="selling_price" class="form-control" required step="0.01" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date</label>
                            <input type="date" id="expiry_date" name="expiry_date" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="reorder_level">Reorder Level *</label>
                            <input type="number" id="reorder_level" name="reorder_level" class="form-control" required min="1" value="10">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="supplier">Supplier</label>
                    <input type="text" id="supplier" name="supplier" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Medicine
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal" style="display: none;">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteId">
            
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteName"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Show add medicine modal
document.getElementById('addMedicineBtn').addEventListener('click', function() {
    document.getElementById('modalTitle').textContent = 'Add New Medicine';
    document.getElementById('formAction').value = 'add';
    document.getElementById('medicineForm').reset();
    document.getElementById('medicineId').value = '';
    document.getElementById('medicineModal').style.display = 'flex';
});

// Show edit medicine modal
document.querySelectorAll('.edit-medicine').forEach(button => {
    button.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        
        fetch(SITE_URL + `api/get_medicine.php?id=${id}`)
            .then(response => response.json())
            .then(medicine => {
                document.getElementById('modalTitle').textContent = 'Edit Medicine';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('medicineId').value = medicine.id;
                document.getElementById('name').value = medicine.name;
                document.getElementById('description').value = medicine.description || '';
                document.getElementById('cost_price').value = medicine.cost_price;
                document.getElementById('selling_price').value = medicine.selling_price;
                document.getElementById('quantity').value = medicine.quantity;
                document.getElementById('expiry_date').value = medicine.expiry_date || '';
                document.getElementById('barcode').value = medicine.barcode || '';
                document.getElementById('category').value = medicine.category || '';
                document.getElementById('supplier').value = medicine.supplier || '';
                document.getElementById('reorder_level').value = medicine.reorder_level;
                
                document.getElementById('medicineModal').style.display = 'flex';
            })
            .catch(error => console.error('Error:', error));
    });
});

// Show delete confirmation modal
document.querySelectorAll('.delete-medicine').forEach(button => {
    button.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        const name = this.getAttribute('data-name');
        
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteName').textContent = name;
        document.getElementById('deleteModal').style.display = 'flex';
    });
});

// Close modal
document.querySelectorAll('.close-modal').forEach(button => {
    button.addEventListener('click', function() {
        this.closest('.modal').style.display = 'none';
    });
});

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
});
</script>

<style>
.filter-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    border-bottom: 2px solid rgba(0, 0, 0, 0.05);
}

.filter-tab {
    padding: 10px 20px;
    color: var(--text-light);
    text-decoration: none;
    border-bottom: 3px solid transparent;
    transition: var(--transition);
}

.filter-tab:hover {
    color: var(--primary-color);
}

.filter-tab.active {
    color: var(--primary-color);
    border-bottom-color: var(--primary-color);
    font-weight: 600;
}

.action-buttons {
    display: flex;
    gap: 5px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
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
    max-width: 500px;
    box-shadow: var(--box-shadow-hover);
    max-height: 90vh;
    overflow-y: auto;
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
    padding-top: 20px;
    border-top: 2px solid rgba(0, 0, 0, 0.1);
}
</style>

<?php include '../includes/footer.php'; ?>