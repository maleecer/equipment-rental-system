<?php
require_once '../config/db_connection.php';
require_once '../includes/functions.php';

$errors = [];
$success = '';

// Handle Create Customer form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_customer'])) {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');

    // Validate inputs
    if (!$first_name) $errors[] = "First name is required.";
    if (!$last_name) $errors[] = "Last name is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (first_name, last_name, phone, address) VALUES (:first_name, :last_name, :phone, :address)");
            $stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'phone' => $phone,
                'address' => $address
            ]);
            $success = "Customer added successfully.";
        } catch (PDOException $e) {
            $errors[] = "Error adding customer: " . $e->getMessage();
        }
    }
}

// Handle Update Customer form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_customer'])) {
    $id = (int)($_POST['customer_id'] ?? 0);
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');

    // Validate inputs
    if (!$id) $errors[] = "Invalid customer ID.";
    if (!$first_name) $errors[] = "First name is required.";
    if (!$last_name) $errors[] = "Last name is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE customers SET first_name = :first_name, last_name = :last_name, phone = :phone, address = :address WHERE id = :id");
            $stmt->execute([
                'id' => $id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'phone' => $phone,
                'address' => $address
            ]);
            $success = "Customer updated successfully.";
        } catch (PDOException $e) {
            $errors[] = "Error updating customer: " . $e->getMessage();
        }
    }
}

// Handle Delete Customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    $id = (int)($_POST['customer_id'] ?? 0);
    
    try {
        $pdo->beginTransaction();
        
        // First delete all rental records for this customer (no conditions)
        $deleteRentalsStmt = $pdo->prepare("DELETE FROM rentals WHERE customer_id = :id");
        $deleteRentalsStmt->execute(['id' => $id]);
        
        // Then delete the customer
        $deleteCustomerStmt = $pdo->prepare("DELETE FROM customers WHERE id = :id");
        $deleteCustomerStmt->execute(['id' => $id]);
        
        $pdo->commit();
        $success = "Customer and all associated rental records deleted successfully.";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $errors[] = "Error deleting customer: " . $e->getMessage();
    }
}

// Fetch customers list with rental stats
$stmt = $pdo->query("
    SELECT c.*, 
           COUNT(r.id) as total_rentals,
           COUNT(CASE WHEN r.status IN ('Active', 'Overdue') THEN 1 END) as active_rentals,
           MAX(r.rental_date) as last_rental_date
    FROM customers c 
    LEFT JOIN rentals r ON c.id = r.customer_id 
    GROUP BY c.id 
    ORDER BY c.last_name, c.first_name
");
$customersList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customer statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_customers,
        COUNT(CASE WHEN EXISTS(SELECT 1 FROM rentals WHERE customer_id = customers.id AND status IN ('Active', 'Overdue')) THEN 1 END) as customers_with_active_rentals
    FROM customers
");
$customerStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<style>
/* Force 4-column layout - highest priority */
#customers-grid {
    display: grid !important;
    grid-template-columns: 1fr 1fr 1fr 1fr !important;
    gap: 20px !important;
    width: 100% !important;
}

.customers-grid.items-grid.force-four-columns {
    display: grid !important;
    grid-template-columns: 1fr 1fr 1fr 1fr !important;
    gap: 20px !important;
    width: 100% !important;
}

/* Enhanced Success Popup Styles */
.success-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 20px 25px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
    z-index: 9999;
    min-width: 350px;
    max-width: 500px;
    transform: translateX(120%);
    transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    animation: slideInRight 0.6s ease-out forwards;
}

.success-popup.show {
    transform: translateX(0);
}

.success-popup.hide {
    transform: translateX(120%);
    opacity: 0;
}

@keyframes slideInRight {
    from {
        transform: translateX(120%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.success-popup .success-icon {
    font-size: 24px;
    margin-right: 15px;
    animation: pulse 1s ease-in-out;
}

.success-popup .success-content {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
}

.success-popup .success-title {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
}

.success-popup .success-message {
    font-size: 14px;
    opacity: 0.95;
    margin: 5px 0 0 0;
}

.success-popup .success-close {
    position: absolute;
    top: 8px;
    right: 12px;
    background: none;
    border: none;
    color: white;
    font-size: 20px;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.2s;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.success-popup .success-close:hover {
    opacity: 1;
    background: rgba(255, 255, 255, 0.1);
}

.success-popup .success-progress {
    position: absolute;
    bottom: 0;
    left: 0;
    height: 4px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 0 0 12px 12px;
    width: 100%;
    overflow: hidden;
}

.success-popup .success-progress-bar {
    height: 100%;
    background: rgba(255, 255, 255, 0.8);
    width: 100%;
    border-radius: 0 0 12px 12px;
    animation: shrinkProgress 4s linear;
}

@keyframes shrinkProgress {
    from { width: 100%; }
    to { width: 0%; }
}

/* Mobile responsive */
@media (max-width: 768px) {
    .success-popup {
        top: 10px;
        right: 10px;
        left: 10px;
        min-width: auto;
        max-width: none;
        transform: translateY(-120%);
    }
    
    .success-popup.show {
        transform: translateY(0);
    }
    
    .success-popup.hide {
        transform: translateY(-120%);
    }
    
    @keyframes slideInRight {
        from {
            transform: translateY(-120%);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
}
</style>

<div class="page-header">
    <div class="page-header-content">
        <div class="page-title-section">
            <h1 class="page-title"><i class="fas fa-users"></i> Customer Management</h1>
            <p class="page-description">Manage your customer database and rental history</p>
        </div>
        <div class="page-actions">
            <button class="btn-primary" onclick="toggleAddForm()">
                <i class="fas fa-user-plus"></i> Add New Customer
            </button>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $customerStats['total_customers']; ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon">
            <i class="fas fa-user-check"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $customerStats['total_customers']; ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon">
            <i class="fas fa-user-clock"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $customerStats['customers_with_active_rentals']; ?></div>
            <div class="stat-label">With Active Rentals</div>
        </div>
    </div>
    <div class="stat-card primary">
        <div class="stat-icon">
            <i class="fas fa-tools"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $customerStats['total_customers'] - $customerStats['customers_with_active_rentals']; ?></div>
            <div class="stat-label">Available for Rental</div>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
            <strong>Error!</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div id="success-popup" class="success-popup show">
        <button class="success-close" onclick="closeSuccessPopup()">
            <i class="fas fa-times"></i>
        </button>
        <div class="success-content">
            <i class="fas fa-check-circle success-icon"></i>
            <div>
                <div class="success-title">Success!</div>
                <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
            </div>
        </div>
        <div class="success-progress">
            <div class="success-progress-bar"></div>
        </div>
    </div>
<?php endif; ?>

<!-- Add Customer Form -->
<div id="add-customer-form" class="form-container" style="display: none;">
    <div class="form-header">
        <h3 class="form-title"><i class="fas fa-user-plus"></i> Add New Customer</h3>
        <button type="button" class="btn-close" onclick="toggleAddForm()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <form method="POST" class="business-form">
        <div class="form-row">
            <div class="form-group">
                <label for="first_name" class="form-label"><i class="fas fa-user"></i> First Name *</label>
                <input type="text" id="first_name" name="first_name" class="form-input" required placeholder="Enter first name">
            </div>
            <div class="form-group">
                <label for="last_name" class="form-label"><i class="fas fa-user"></i> Last Name *</label>
                <input type="text" id="last_name" name="last_name" class="form-input" required placeholder="Enter last name">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="phone" class="form-label"><i class="fas fa-phone"></i> Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-input" placeholder="Enter phone number">
            </div>
            <div class="form-group">
                <label for="address" class="form-label"><i class="fas fa-map-marker-alt"></i> Address</label>
                <textarea id="address" name="address" class="form-textarea" rows="2" placeholder="Enter address"></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" name="create_customer" class="btn-primary">
                <i class="fas fa-save"></i> Add Customer
            </button>
            <button type="button" class="btn-secondary" onclick="toggleAddForm()">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- Customer List -->
<div class="content-section">
    <div class="section-header">
        <h2 class="section-title"><i class="fas fa-list"></i> Customer Directory</h2>
        <div class="section-actions">
            <div class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" id="customer-search" class="search-input" placeholder="Search customers..." onkeyup="filterCustomers()">
            </div>
        </div>
    </div>
    
    <div class="customers-container">
        <div class="customers-table-wrapper">
            <table class="customers-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Total Rentals</th>
                        <th>Last Rental</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customersList as $customer): ?>
                        <tr class="customer-row" data-name="<?php echo strtolower($customer['first_name'] . ' ' . $customer['last_name']); ?>">
                            <td class="customer-id">#<?php echo $customer['id']; ?></td>
                            <td class="customer-name">
                                <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                            </td>
                            <td class="customer-phone">
                                <?php if ($customer['phone']): ?>
                                    <i class="fas fa-phone"></i>
                                    <?php echo htmlspecialchars($customer['phone']); ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="customer-address">
                                <?php if ($customer['address']): ?>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($customer['address']); ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="customer-rentals">
                                <span class="rental-count"><?php echo $customer['total_rentals']; ?></span>
                            </td>
                            <td class="customer-last-rental">
                                <?php if ($customer['last_rental_date']): ?>
                                    <?php echo date('M j, Y', strtotime($customer['last_rental_date'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">No rentals</span>
                                <?php endif; ?>
                            </td>
                            <td class="customer-actions">
                                <button class="btn-secondary btn-small" onclick="editCustomer(<?php echo $customer['id']; ?>, '<?php echo addslashes($customer['first_name']); ?>', '<?php echo addslashes($customer['last_name']); ?>', '<?php echo addslashes($customer['phone']); ?>', '<?php echo addslashes($customer['address']); ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn-danger btn-small" onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo addslashes($customer['first_name'] . ' ' . $customer['last_name']); ?>')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Customer Modal -->
<div id="edit-customer-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-user-edit"></i> Edit Customer</h3>
            <button type="button" class="modal-close" onclick="closeEditModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" class="business-form">
            <input type="hidden" id="edit-customer-id" name="customer_id">
            <div class="form-row">
                <div class="form-group">
                    <label for="edit-first-name" class="form-label"><i class="fas fa-user"></i> First Name *</label>
                    <input type="text" id="edit-first-name" name="first_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit-last-name" class="form-label"><i class="fas fa-user"></i> Last Name *</label>
                    <input type="text" id="edit-last-name" name="last_name" class="form-input" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="edit-phone" class="form-label"><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="tel" id="edit-phone" name="phone" class="form-input">
                </div>
                <div class="form-group">
                    <label for="edit-address" class="form-label"><i class="fas fa-map-marker-alt"></i> Address</label>
                    <textarea id="edit-address" name="address" class="form-textarea" rows="2"></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="update_customer" class="btn-primary">
                    <i class="fas fa-save"></i> Update Customer
                </button>
                <button type="button" class="btn-secondary" onclick="closeEditModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-customer-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this customer?</p>
            <p><strong id="delete-customer-name"></strong></p>
            <div class="warning-box">
                <p><i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong></p>
                <p>This will permanently delete the customer and ALL associated rental records.</p>
                <p>This action cannot be undone.</p>
            </div>
        </div>
        <form method="POST" class="modal-footer">
            <input type="hidden" id="delete-customer-id" name="customer_id">
            <button type="submit" name="delete_customer" class="btn-danger">
                <i class="fas fa-trash"></i> Delete Customer & All Records
            </button>
            <button type="button" class="btn-secondary" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
        </form>
    </div>
</div>

<script>
// Success popup management
function closeSuccessPopup() {
    const popup = document.getElementById('success-popup');
    if (popup) {
        popup.classList.add('hide');
        setTimeout(() => {
            popup.remove();
        }, 400);
    }
}

// Auto-close success popup after 4 seconds
document.addEventListener('DOMContentLoaded', function() {
    const successPopup = document.getElementById('success-popup');
    if (successPopup) {
        setTimeout(() => {
            closeSuccessPopup();
        }, 4000);
    }
});

// Toggle add form
function toggleAddForm() {
    const form = document.getElementById('add-customer-form');
    const isVisible = form.style.display !== 'none';
    form.style.display = isVisible ? 'none' : 'block';
    
    if (!isVisible) {
        document.getElementById('first_name').focus();
    }
}

// Filter customers
function filterCustomers() {
    const searchTerm = document.getElementById('customer-search').value.toLowerCase();
    const rows = document.querySelectorAll('.customer-row');
    
    rows.forEach(row => {
        const name = row.dataset.name;
        const phone = row.querySelector('.customer-phone').textContent.toLowerCase();
        const address = row.querySelector('.customer-address').textContent.toLowerCase();
        
        const matches = name.includes(searchTerm) || 
                       phone.includes(searchTerm) || 
                       address.includes(searchTerm);
        
        row.style.display = matches ? 'table-row' : 'none';
    });
}

// Edit customer
function editCustomer(id, firstName, lastName, phone, address) {
    try {
        console.log('Edit customer called with:', {id, firstName, lastName, phone, address});
        
        document.getElementById('edit-customer-id').value = id;
        document.getElementById('edit-first-name').value = firstName;
        document.getElementById('edit-last-name').value = lastName;
        document.getElementById('edit-phone').value = phone;
        document.getElementById('edit-address').value = address;
        
        const modal = document.getElementById('edit-customer-modal');
        if (modal) {
            modal.classList.add('active');
            console.log('Edit modal opened successfully');
        } else {
            console.error('Edit modal not found!');
        }
    } catch (error) {
        console.error('Error in editCustomer:', error);
    }
}

// Close edit modal
function closeEditModal() {
    document.getElementById('edit-customer-modal').classList.remove('active');
}

// Delete customer
function deleteCustomer(id, name) {
    try {
        console.log('Delete customer called with:', {id, name});
        
        document.getElementById('delete-customer-id').value = id;
        document.getElementById('delete-customer-name').textContent = name;
        
        const modal = document.getElementById('delete-customer-modal');
        if (modal) {
            modal.classList.add('active');
            console.log('Delete modal opened successfully');
        } else {
            console.error('Delete modal not found!');
        }
    } catch (error) {
        console.error('Error in deleteCustomer:', error);
    }
}

// Close delete modal
function closeDeleteModal() {
    document.getElementById('delete-customer-modal').classList.remove('active');
}

// Close modals when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
    }
});

// Initialize table functionality
document.addEventListener('DOMContentLoaded', function() {
    // Ensure all action buttons are properly initialized
    console.log('Customer table initialized');
    
    // Test that buttons are clickable
    const editButtons = document.querySelectorAll('button[onclick*="editCustomer"]');
    const deleteButtons = document.querySelectorAll('button[onclick*="deleteCustomer"]');
    
    console.log(`Found ${editButtons.length} edit buttons and ${deleteButtons.length} delete buttons`);
    
    // Add click event listeners as backup
    editButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            console.log('Edit button clicked!', this);
        });
    });
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            console.log('Delete button clicked!', this);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
