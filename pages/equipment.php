<?php
require_once '../config/db_connection.php';
require_once '../includes/functions.php';

$errors = [];
$success = '';

// Handle Create Equipment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_equipment'])) {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $daily_rate = filter_var($_POST['daily_rate'] ?? '', FILTER_VALIDATE_FLOAT);
    $availability_status = $_POST['availability_status'] ?? 'Available';

    // Validate inputs
    if (!$name) $errors[] = "Name is required.";
    if ($category_id <= 0) $errors[] = "Valid category is required.";
    if ($daily_rate === false || $daily_rate < 0) $errors[] = "Daily rate must be a positive number.";
    if (!in_array($availability_status, ['Available', 'Rented', 'Maintenance', 'Discontinued'])) $errors[] = "Invalid availability status.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO equipment (name, description, category_id, daily_rate, availability_status) VALUES (:name, :description, :category_id, :daily_rate, :availability_status)");
        $stmt->execute([
            'name' => $name,
            'description' => $description,
            'category_id' => $category_id,
            'daily_rate' => $daily_rate,
            'availability_status' => $availability_status
        ]);
        $success = "Equipment added successfully.";
    }
}

// Handle Update Equipment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_equipment'])) {
    $id = (int)($_POST['equipment_id'] ?? 0);
    
    // Check if this is a status-only update (for discontinue action)
    if (isset($_POST['availability_status']) && count($_POST) == 3) { // Only equipment_id, update_equipment, and availability_status
        $availability_status = $_POST['availability_status'];
        
        if (in_array($availability_status, ['Available', 'Rented', 'Maintenance', 'Discontinued'])) {
            $stmt = $pdo->prepare("UPDATE equipment SET availability_status = :availability_status WHERE id = :id");
            $stmt->execute([
                'availability_status' => $availability_status,
                'id' => $id
            ]);
            $success = "Equipment status updated to '{$availability_status}' successfully.";
        } else {
            $errors[] = "Invalid status.";
        }
    } else {
        // Full equipment update
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $daily_rate = filter_var($_POST['daily_rate'] ?? '', FILTER_VALIDATE_FLOAT);
        $availability_status = $_POST['availability_status'] ?? 'Available';

        if (!$name) $errors[] = "Name is required.";
        if ($category_id <= 0) $errors[] = "Valid category is required.";
        if ($daily_rate === false || $daily_rate < 0) $errors[] = "Daily rate must be a positive number.";

        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE equipment SET name = :name, description = :description, category_id = :category_id, daily_rate = :daily_rate, availability_status = :availability_status WHERE id = :id");
            $stmt->execute([
                'name' => $name,
                'description' => $description,
                'category_id' => $category_id,
                'daily_rate' => $daily_rate,
                'availability_status' => $availability_status,
                'id' => $id
            ]);
            $success = "Equipment updated successfully.";
        }
    }
}

// Handle Delete Equipment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_equipment'])) {
    $id = (int)($_POST['equipment_id'] ?? 0);
    
    try {
        // Check if equipment has active rentals
        $checkActiveStmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE equipment_id = :id AND status IN ('Active', 'Overdue')");
        $checkActiveStmt->execute(['id' => $id]);
        $activeRentals = $checkActiveStmt->fetchColumn();
        
        if ($activeRentals > 0) {
            $errors[] = "Cannot delete equipment with active rentals. Please return the equipment first.";
        } else {
            // Check total rentals (including historical)
            $checkAllStmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE equipment_id = :id");
            $checkAllStmt->execute(['id' => $id]);
            $totalRentals = $checkAllStmt->fetchColumn();
            
            // Delete directly - remove rental history if needed
            $pdo->beginTransaction();
            
            if ($totalRentals > 0) {
                // Delete rental records first
                $deleteRentalsStmt = $pdo->prepare("DELETE FROM rentals WHERE equipment_id = :id");
                $deleteRentalsStmt->execute(['id' => $id]);
            }
            
            // Delete equipment
            $deleteEquipmentStmt = $pdo->prepare("DELETE FROM equipment WHERE id = :id");
            $deleteEquipmentStmt->execute(['id' => $id]);
            
            $pdo->commit();
            
            if ($totalRentals > 0) {
                $success = "Equipment and its rental history ({$totalRentals} records) deleted successfully.";
            } else {
                $success = "Equipment deleted successfully.";
            }
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Error deleting equipment: " . $e->getMessage();
    }
}



// Fetch equipment list with category names
$stmt = $pdo->query("SELECT e.id, e.name, e.description, e.category_id, c.name AS category_name, e.daily_rate, e.availability_status, e.created_at FROM equipment e JOIN categories c ON e.category_id = c.id ORDER BY e.id DESC");
$equipmentList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch categories for form dropdown - Fixed common categories
$categories = [
    ['id' => 1, 'name' => 'Construction Equipment'],
    ['id' => 2, 'name' => 'Electronics'],
    ['id' => 3, 'name' => 'Tools & Hardware'],
    ['id' => 4, 'name' => 'Vehicles'],
    ['id' => 5, 'name' => 'Event Equipment'],
    ['id' => 6, 'name' => 'Furniture'],
    ['id' => 7, 'name' => 'Audio Visual'],
    ['id' => 8, 'name' => 'Cleaning Equipment'],
    ['id' => 9, 'name' => 'Safety Equipment'],
    ['id' => 10, 'name' => 'Other']
];

// Ensure categories exist in database
try {
    foreach ($categories as $category) {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = :id");
        $checkStmt->execute(['id' => $category['id']]);
        
        if ($checkStmt->fetchColumn() == 0) {
            // Category doesn't exist, insert it
            $insertStmt = $pdo->prepare("INSERT INTO categories (id, name, description) VALUES (:id, :name, :description) ON DUPLICATE KEY UPDATE name = :name");
            $insertStmt->execute([
                'id' => $category['id'],
                'name' => $category['name'],
                'description' => 'System predefined category'
            ]);
        }
    }
} catch (Exception $e) {
    // If categories table doesn't exist, we'll handle this gracefully
    error_log("Categories table issue: " . $e->getMessage());
}

// Get equipment statistics
$statsStmt = $pdo->query("SELECT availability_status, COUNT(*) as count FROM equipment GROUP BY availability_status");
$equipmentStats = $statsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

include '../includes/header.php';
?>

<style>
/* Modal centering and sizing */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    align-items: center;
    justify-content: center;
}

.modal.active {
    display: flex !important;
}

.modal-content {
    background-color: #fff;
    padding: 0;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    margin: auto;
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: #1f2937;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #6b7280;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.2s;
}

.modal-close:hover {
    background-color: #f3f4f6;
    color: #1f2937;
}

.business-form {
    padding: 24px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}

.form-group {
    margin-bottom: 16px;
}

.form-label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    color: #374151;
}

.form-input, .form-select, .form-textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 14px;
    transition: border-color 0.2s;
}

.form-input:focus, .form-select:focus, .form-textarea:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.form-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    padding-top: 16px;
    border-top: 1px solid #e5e7eb;
    margin-top: 24px;
}

/* Force 4-column layout - highest priority */
#equipment-grid {
    display: grid !important;
    grid-template-columns: 1fr 1fr 1fr 1fr !important;
    gap: 20px !important;
    width: 100% !important;
}

.equipment-grid.items-grid.force-four-columns {
    display: grid !important;
    grid-template-columns: 1fr 1fr 1fr 1fr !important;
    gap: 20px !important;
    width: 100% !important;
}
.summary-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    font-weight: 500;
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

.summary-item:last-child {
    margin-bottom: 0;
    padding-top: 0.5rem;
    border-top: 1px solid var(--border-color);
    font-size: 1.1em;
    color: var(--primary-color);
}

.equipment-info {
    display: flex;
    flex-direction: column;
}

.equipment-name {
    font-weight: 500;
}

.equipment-category {
    color: var(--text-muted);
    font-size: 0.85em;
}

@media (max-width: 768px) {
    .card-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<div class="page-header">
    <div class="page-header-content">
        <div class="page-title-section">
            <h1 class="page-title"><i class="fas fa-cogs"></i> Equipment Management</h1>
            <p class="page-description">Manage your rental equipment inventory with professional tools and real-time tracking.</p>
        </div>
        <div class="page-actions">
            <button class="btn-primary" onclick="toggleAddForm()">
                <i class="fas fa-plus"></i> Add New Equipment
            </button>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card success">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $equipmentStats['Available'] ?? 0; ?></div>
            <div class="stat-label">Available</div>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon">
            <i class="fas fa-handshake"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $equipmentStats['Rented'] ?? 0; ?></div>
            <div class="stat-label">Rented</div>
        </div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon">
            <i class="fas fa-tools"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $equipmentStats['Maintenance'] ?? 0; ?></div>
            <div class="stat-label">Maintenance</div>
        </div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-layer-group"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo array_sum($equipmentStats); ?></div>
            <div class="stat-label">Total Equipment</div>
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

<!-- Add Equipment Form Modal -->
<div id="add-equipment-form" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Equipment</h3>
            <button type="button" class="modal-close" onclick="toggleAddForm()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" class="business-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="name" class="form-label"><i class="fas fa-tag"></i> Equipment Name *</label>
                    <input type="text" id="name" name="name" class="form-input" required placeholder="Enter equipment name">
                </div>
                <div class="form-group">
                    <label for="category_id" class="form-label"><i class="fas fa-folder"></i> Category *</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="daily_rate" class="form-label"><i class="fas fa-money-bill-wave"></i> Daily Rate (LKR) *</label>
                    <input type="number" id="daily_rate" name="daily_rate" class="form-input" step="0.01" min="0" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label for="availability_status" class="form-label"><i class="fas fa-info-circle"></i> Status</label>
                    <select id="availability_status" name="availability_status" class="form-select">
                        <option value="Available">Available</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="Discontinued">Discontinued</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="description" class="form-label"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="description" name="description" class="form-textarea" rows="3" placeholder="Enter equipment description (optional)"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" name="create_equipment" class="btn-primary">
                    <i class="fas fa-save"></i> Add Equipment
                </button>
                <button type="button" class="btn-secondary" onclick="toggleAddForm()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Equipment List -->
<div class="content-section">
    <div class="section-header">
        <h2 class="section-title"><i class="fas fa-list"></i> Equipment Inventory</h2>
        <div class="section-actions">
            <div class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" id="equipment-search" class="search-input" placeholder="Search equipment..." onkeyup="filterEquipment()">
            </div>
            <div class="filter-box">
                <select id="status-filter" onchange="filterEquipment()">
                    <option value="">All Status</option>
                    <option value="Available">Available</option>
                    <option value="Rented">Rented</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Discontinued">Discontinued</option>
                </select>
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
                        <th>Daily Rate</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipmentList as $equipment): ?>
                        <tr class="equipment-row" data-name="<?php echo strtolower($equipment['name']); ?>" data-status="<?php echo $equipment['availability_status']; ?>">
                            <td class="equipment-id">#<?php echo $equipment['id']; ?></td>
                            <td class="equipment-name">
                                <?php echo htmlspecialchars($equipment['name']); ?>
                            </td>
                            <td class="equipment-rate">
                                LKR <?php echo number_format($equipment['daily_rate'], 2); ?>/day
                            </td>
                            <td class="equipment-status">
                                <span class="status-badge status-<?php echo strtolower($equipment['availability_status']); ?>">
                                    <?php echo $equipment['availability_status']; ?>
                                </span>
                            </td>
                            <td class="equipment-description">
                                <?php if ($equipment['description']): ?>
                                    <?php echo htmlspecialchars($equipment['description']); ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="equipment-actions">
                                <button class="btn-secondary btn-small" onclick="editEquipment(<?php echo $equipment['id']; ?>, '<?php echo addslashes($equipment['name']); ?>', '<?php echo addslashes($equipment['description']); ?>', <?php echo $equipment['category_id']; ?>, <?php echo $equipment['daily_rate']; ?>, '<?php echo $equipment['availability_status']; ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn-danger btn-small" onclick="deleteEquipment(<?php echo $equipment['id']; ?>, '<?php echo addslashes($equipment['name']); ?>')">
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

<!-- Edit Equipment Modal -->
<div id="edit-equipment-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-edit"></i> Edit Equipment</h3>
            <button type="button" class="modal-close" onclick="closeEditModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" class="business-form">
            <input type="hidden" id="edit-equipment-id" name="equipment_id">
            <div class="form-row">
                <div class="form-group">
                    <label for="edit-name" class="form-label"><i class="fas fa-tag"></i> Equipment Name *</label>
                    <input type="text" id="edit-name" name="name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit-category" class="form-label"><i class="fas fa-folder"></i> Category *</label>
                    <select id="edit-category" name="category_id" class="form-select" required>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="edit-rate" class="form-label"><i class="fas fa-money-bill-wave"></i> Daily Rate (LKR) *</label>
                    <input type="number" id="edit-rate" name="daily_rate" class="form-input" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit-status" class="form-label"><i class="fas fa-info-circle"></i> Status</label>
                    <select id="edit-status" name="availability_status" class="form-select">
                        <option value="Available">Available</option>
                        <option value="Rented">Rented</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="edit-description" class="form-label"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="edit-description" name="description" class="form-textarea" rows="3"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" name="update_equipment" class="btn-primary">
                    <i class="fas fa-save"></i> Update Equipment
                </button>
                <button type="button" class="btn-secondary" onclick="closeEditModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-equipment-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this equipment?</p>
            <p><strong id="delete-equipment-name"></strong></p>
            <p class="warning-text">This action cannot be undone.</p>
        </div>
        <form method="POST" class="modal-footer">
            <input type="hidden" id="delete-equipment-id" name="equipment_id">
            <button type="submit" name="delete_equipment" class="btn-danger">
                <i class="fas fa-trash"></i> Delete
            </button>
            <button type="button" class="btn-secondary" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
        </form>
    </div>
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

// Toggle add form modal
function toggleAddForm() {
    const modal = document.getElementById('add-equipment-form');
    const isActive = modal.classList.contains('active');
    
    if (isActive) {
        modal.classList.remove('active');
    } else {
        modal.classList.add('active');
        // Focus on the first input field
        setTimeout(() => {
            document.getElementById('name').focus();
        }, 100);
    }
}

// Filter equipment
function filterEquipment() {
    const searchTerm = document.getElementById('equipment-search').value.toLowerCase();
    const statusFilter = document.getElementById('status-filter').value;
    const rows = document.querySelectorAll('.equipment-row');
    
    rows.forEach(row => {
        const name = row.dataset.name;
        const status = row.dataset.status;
        const description = row.querySelector('.equipment-description').textContent.toLowerCase();
        
        const matchesSearch = name.includes(searchTerm) || 
                             description.includes(searchTerm);
        const matchesStatus = !statusFilter || status === statusFilter;
        
        row.style.display = (matchesSearch && matchesStatus) ? 'table-row' : 'none';
    });
}

// Edit equipment
function editEquipment(id, name, description, categoryId, dailyRate, status) {
    document.getElementById('edit-equipment-id').value = id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-description').value = description;
    document.getElementById('edit-category').value = categoryId;
    document.getElementById('edit-rate').value = dailyRate;
    document.getElementById('edit-status').value = status;
    
    document.getElementById('edit-equipment-modal').classList.add('active');
}

// Close edit modal
function closeEditModal() {
    document.getElementById('edit-equipment-modal').classList.remove('active');
}

// Delete equipment
function deleteEquipment(id, name) {
    document.getElementById('delete-equipment-id').value = id;
    document.getElementById('delete-equipment-name').textContent = name;
    
    document.getElementById('delete-equipment-modal').classList.add('active');
}

// Close delete modal
function closeDeleteModal() {
    document.getElementById('delete-equipment-modal').classList.remove('active');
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
    console.log('Equipment table initialized');
    
    // Test that buttons are clickable
    const editButtons = document.querySelectorAll('button[onclick*="editEquipment"]');
    const deleteButtons = document.querySelectorAll('button[onclick*="deleteEquipment"]');
    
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
    
    // Reset form when modal is closed
    const addModal = document.getElementById('add-equipment-form');
    if (addModal) {
        addModal.addEventListener('click', function(e) {
            if (e.target === addModal) {
                addModal.classList.remove('active');
                // Reset form
                const form = addModal.querySelector('form');
                if (form) form.reset();
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>
