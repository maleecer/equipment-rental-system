<?php
require_once '../config/db_connection.php';
require_once '../includes/functions.php';

$errors = [];
$success = '';

// Handle Create Rental form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_rental'])) {
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $equipment_id = (int)($_POST['equipment_id'] ?? 0);
    $rental_date = $_POST['rental_date'] ?? '';
    $return_due_date = $_POST['return_due_date'] ?? '';
    $notes = sanitize($_POST['notes'] ?? '');

    // Validate inputs
    if (!$customer_id) $errors[] = "Customer is required.";
    if (!$equipment_id) $errors[] = "Equipment is required.";
    if (!$rental_date) $errors[] = "Rental date is required.";
    if (!$return_due_date) $errors[] = "Return due date is required.";
    if (!validate_date($rental_date)) $errors[] = "Please enter a valid rental date (YYYY-MM-DD).";
    if (!validate_date($return_due_date)) $errors[] = "Please enter a valid return due date (YYYY-MM-DD).";
    
    // Prevent past dates
    if ($rental_date && isPastDate($rental_date)) {
        $errors[] = "Rental date cannot be in the past.";
    }
    if ($return_due_date && isPastDate($return_due_date)) {
        $errors[] = "Return due date cannot be in the past.";
    }
    
    if (!validate_date_logic($rental_date, $return_due_date)) $errors[] = "Return due date must be after rental date.";

    if (empty($errors)) {
        try {
            // Get equipment daily rate
            $equipStmt = $pdo->prepare("SELECT daily_rate, availability_status FROM equipment WHERE id = :id");
            $equipStmt->execute(['id' => $equipment_id]);
            $equipment = $equipStmt->fetch(PDO::FETCH_ASSOC);

            if (!$equipment) {
                $errors[] = "Equipment not found.";
            } elseif ($equipment['availability_status'] !== 'Available') {
                $errors[] = "Selected equipment is not available for rental.";
            } else {
                // Calculate rental duration and total amount
                $rental_start = new DateTime($rental_date);
                $rental_end = new DateTime($return_due_date);
                $duration = $rental_start->diff($rental_end)->days + 1;
                $total_amount = $equipment['daily_rate'] * $duration;

                $pdo->beginTransaction();
                
                // Insert rental record
                $stmt = $pdo->prepare("INSERT INTO rentals (customer_id, equipment_id, rental_date, return_due_date, total_amount, notes, status) VALUES (:customer_id, :equipment_id, :rental_date, :return_due_date, :total_amount, :notes, 'Active')");
                $stmt->execute([
                    'customer_id' => $customer_id,
                    'equipment_id' => $equipment_id,
                    'rental_date' => $rental_date,
                    'return_due_date' => $return_due_date,
                    'total_amount' => $total_amount,
                    'notes' => $notes
                ]);

                // Update equipment status
                $updateStmt = $pdo->prepare("UPDATE equipment SET availability_status = 'Rented' WHERE id = :id");
                $updateStmt->execute(['id' => $equipment_id]);

                $pdo->commit();
                $success = "Rental created successfully! Total amount: Rs. " . number_format($total_amount, 2);
            }
        } catch (PDOException $e) {
            $pdo->rollback();
            $errors[] = "Error creating rental: " . $e->getMessage();
        }
    }
}

// Handle Update Rental form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rental'])) {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    $return_due_date = $_POST['return_due_date'] ?? '';
    $notes = sanitize($_POST['notes'] ?? '');

    if (!$rental_id) $errors[] = "Invalid rental ID.";
    if (!$return_due_date) $errors[] = "Return due date is required.";
    if (!validate_date($return_due_date)) $errors[] = "Please enter a valid return due date (YYYY-MM-DD).";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE rentals SET return_due_date = :return_due_date, notes = :notes WHERE id = :id AND status = 'Active'");
            $stmt->execute([
                'return_due_date' => $return_due_date,
                'notes' => $notes,
                'id' => $rental_id
            ]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Rental updated successfully.";
            } else {
                $errors[] = "No active rental found with that ID or no changes made.";
            }
        } catch (PDOException $e) {
            $errors[] = "Error updating rental: " . $e->getMessage();
        }
    }
}

// Handle Delete Rental
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rental'])) {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    
    if ($rental_id) {
        try {
            $pdo->beginTransaction();
            
            // Get equipment ID before deleting rental
            $equipStmt = $pdo->prepare("SELECT equipment_id FROM rentals WHERE id = :id");
            $equipStmt->execute(['id' => $rental_id]);
            $rental = $equipStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rental) {
                // Delete the rental
                $deleteStmt = $pdo->prepare("DELETE FROM rentals WHERE id = :id");
                $deleteStmt->execute(['id' => $rental_id]);
                
                // Update equipment availability
                $updateStmt = $pdo->prepare("UPDATE equipment SET availability_status = 'Available' WHERE id = :id");
                $updateStmt->execute(['id' => $rental['equipment_id']]);
                
                $pdo->commit();
                $success = "Rental deleted successfully.";
            } else {
                $errors[] = "Rental not found.";
            }
        } catch (PDOException $e) {
            $pdo->rollback();
            $errors[] = "Error deleting rental: " . $e->getMessage();
        }
    }
}

// Handle Return Rental
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_rental'])) {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    $return_date = $_POST['return_date'] ?? date('Y-m-d');
    $return_notes = sanitize($_POST['return_notes'] ?? '');
    
    if ($rental_id) {
        try {
            $pdo->beginTransaction();
            
            // Get rental details
            $rentalStmt = $pdo->prepare("SELECT * FROM rentals WHERE id = :id AND status IN ('Active', 'Overdue')");
            $rentalStmt->execute(['id' => $rental_id]);
            $rental = $rentalStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rental) {
                // Update rental status
                $updateRentalStmt = $pdo->prepare("
                    UPDATE rentals 
                    SET status = 'Returned', 
                        return_actual_date = :return_actual_date,
                        notes = CONCAT(COALESCE(notes, ''), CASE WHEN notes IS NOT NULL AND notes != '' THEN '\n' ELSE '' END, 'Returned: ', :return_notes)
                    WHERE id = :id
                ");
                $updateRentalStmt->execute([
                    'return_actual_date' => $return_date,
                    'return_notes' => $return_notes,
                    'id' => $rental_id
                ]);
                
                // Update equipment availability
                $updateEquipmentStmt = $pdo->prepare("UPDATE equipment SET availability_status = 'Available' WHERE id = :equipment_id");
                $updateEquipmentStmt->execute(['equipment_id' => $rental['equipment_id']]);
                
                $pdo->commit();
                $success = "Equipment returned successfully.";
            } else {
                $errors[] = "Active rental not found.";
            }
        } catch (PDOException $e) {
            $pdo->rollback();
            $errors[] = "Error processing return: " . $e->getMessage();
        }
    }
}

// Get rental statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_rentals,
        COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_rentals,
        COUNT(CASE WHEN status = 'Overdue' THEN 1 END) as overdue_rentals,
        COUNT(CASE WHEN status = 'Returned' THEN 1 END) as returned_rentals,
        COALESCE(SUM(CASE WHEN status IN ('Active', 'Overdue') THEN total_amount END), 0) as pending_revenue,
        COALESCE(SUM(CASE WHEN status = 'Returned' THEN total_amount END), 0) as completed_revenue
    FROM rentals
");
$rentalStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get customers for dropdown
$customersStmt = $pdo->query("SELECT id, first_name, last_name FROM customers ORDER BY first_name, last_name");
$customers = $customersStmt->fetchAll(PDO::FETCH_ASSOC);

// Get available equipment for dropdown
$equipmentStmt = $pdo->query("SELECT e.id, e.name, e.daily_rate, c.name as category_name FROM equipment e JOIN categories c ON e.category_id = c.id WHERE e.availability_status = 'Available' ORDER BY e.name");
$equipment = $equipmentStmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-content">
        <div class="page-title-section">
            <h1 class="page-title"><i class="fas fa-handshake"></i> Equipment Rentals</h1>
            <p class="page-description">Manage equipment rental transactions and track active rentals</p>
        </div>
        <div class="page-actions">
            <button class="btn-primary" onclick="toggleAddForm()">
                <i class="fas fa-plus"></i> Create New Rental
            </button>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-icon">
            <i class="fas fa-handshake"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number"><?php echo $rentalStats['total_rentals']; ?></div>
            <div class="stat-label">Total Rentals</div>
        </div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number"><?php echo $rentalStats['active_rentals']; ?></div>
            <div class="stat-label">Active Rentals</div>
        </div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number"><?php echo $rentalStats['overdue_rentals']; ?></div>
            <div class="stat-label">Overdue Rentals</div>
        </div>
    </div>
    
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number">Rs. <?php echo number_format($rentalStats['pending_revenue'], 2); ?></div>
            <div class="stat-label">Pending Revenue</div>
        </div>
    </div>
</div>

<!-- Messages -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <div>
            <?php foreach ($errors as $error): ?>
                <div><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="success-popup" id="successPopup">
        <button class="success-close" onclick="hideSuccessPopup()">×</button>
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

<!-- Add Rental Form -->
<div id="addForm" class="form-container" style="display: none;">
    <div class="form-header">
        <h3 class="form-title"><i class="fas fa-plus"></i> Create New Rental</h3>
        <button type="button" class="btn-close" onclick="toggleAddForm()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <form method="POST" class="business-form">
        <div class="form-row">
            <div class="form-group">
                <label for="customer_id" class="form-label"><i class="fas fa-user"></i> Customer *</label>
                <select name="customer_id" id="customer_id" class="form-select" required>
                    <option value="">Select Customer</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>">
                            <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="equipment_id" class="form-label"><i class="fas fa-tools"></i> Equipment *</label>
                <select name="equipment_id" id="equipment_id" class="form-select" required onchange="updateDailyRate()">
                    <option value="">Select Equipment</option>
                    <?php foreach ($equipment as $equip): ?>
                        <option value="<?php echo $equip['id']; ?>" data-rate="<?php echo $equip['daily_rate']; ?>">
                            <?php echo htmlspecialchars($equip['name'] . ' (' . $equip['category_name'] . ') - Rs. ' . number_format($equip['daily_rate'], 2) . '/day'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="form-help">Daily Rate: Rs. <span id="dailyRateDisplay">0.00</span></small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="rental_date" class="form-label"><i class="fas fa-calendar"></i> Rental Date *</label>
                <input type="date" name="rental_date" id="rental_date" class="form-input" required min="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()">
            </div>
            <div class="form-group">
                <label for="return_due_date" class="form-label"><i class="fas fa-calendar-check"></i> Return Due Date *</label>
                <input type="date" name="return_due_date" id="return_due_date" class="form-input" required min="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()">
            </div>
        </div>

        <div class="form-group">
            <label for="notes" class="form-label"><i class="fas fa-sticky-note"></i> Notes</label>
            <textarea name="notes" id="notes" class="form-textarea" rows="3" placeholder="Additional notes or special instructions..."></textarea>
        </div>

        <div class="form-group">
            <div class="rental-summary">
                <div class="summary-item">
                    <span>Duration:</span>
                    <span id="durationDisplay">0 days</span>
                </div>
                <div class="summary-item">
                    <span>Total Amount:</span>
                    <span id="totalAmountDisplay">Rs. 0.00</span>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="create_rental" class="btn-primary">
                <i class="fas fa-save"></i> Create Rental
            </button>
            <button type="button" class="btn-secondary" onclick="toggleAddForm()">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- Rentals List -->
<div class="content-section">
    <div class="section-header">
        <h2 class="section-title"><i class="fas fa-list"></i> Current Rentals</h2>
        <div class="section-actions">
            <div class="search-container">
                <i class="fas fa-search"></i>
                <input type="text" id="rental-search" class="search-input" placeholder="Search rentals..." onkeyup="filterRentals()">
            </div>
        </div>
    </div>
    
    <div class="customers-container">
        <div class="customers-table-wrapper">
            <table class="customers-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Equipment</th>
                        <th>Rental Date</th>
                        <th>Due Date</th>
                        <th>Days</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                        <?php
                        $rentalsStmt = $pdo->query("
                            SELECT r.*, 
                                   CONCAT(c.first_name, ' ', c.last_name) as customer_name,
                                   e.name as equipment_name,
                                   cat.name as category_name,
                                   DATEDIFF(r.return_due_date, r.rental_date) + 1 as rental_days,
                                   CASE 
                                       WHEN r.status = 'Active' AND r.return_due_date < CURDATE() THEN 'Overdue'
                                       ELSE r.status 
                                   END as current_status
                            FROM rentals r
                            JOIN customers c ON r.customer_id = c.id
                            JOIN equipment e ON r.equipment_id = e.id
                            JOIN categories cat ON e.category_id = cat.id
                            WHERE r.status IN ('Active', 'Overdue')
                            ORDER BY r.rental_date DESC
                        ");
                        
                        while ($rental = $rentalsStmt->fetch(PDO::FETCH_ASSOC)):
                            $statusClass = '';
                            switch ($rental['current_status']) {
                                case 'Active':
                                    $statusClass = 'status-success';
                                    break;
                                case 'Overdue':
                                    $statusClass = 'status-danger';
                                    break;
                                case 'Returned':
                                    $statusClass = 'status-info';
                                    break;
                                default:
                                    $statusClass = 'status-secondary';
                            }
                        ?>
                        <tr class="rental-row">
                            <td class="rental-id">#<?php echo $rental['id']; ?></td>
                            <td class="rental-customer">
                                <?php echo htmlspecialchars($rental['customer_name']); ?>
                            </td>
                            <td class="rental-equipment">
                                <div class="equipment-info">
                                    <div class="equipment-name"><?php echo htmlspecialchars($rental['equipment_name']); ?></div>
                                    <small class="equipment-category"><?php echo htmlspecialchars($rental['category_name']); ?></small>
                                </div>
                            </td>
                            <td class="rental-date"><?php echo date('M j, Y', strtotime($rental['rental_date'])); ?></td>
                            <td class="rental-due-date"><?php echo date('M j, Y', strtotime($rental['return_due_date'])); ?></td>
                            <td class="rental-days"><?php echo $rental['rental_days']; ?> days</td>
                            <td class="rental-amount">Rs. <?php echo number_format($rental['total_amount'], 2); ?></td>
                            <td class="rental-status">
                                <span class="rental-count <?php echo $statusClass; ?>"><?php echo $rental['current_status']; ?></span>
                            </td>
                            <td class="rental-actions">
                                <div class="action-buttons">
                                    <?php if ($rental['current_status'] == 'Active' || $rental['current_status'] == 'Overdue'): ?>
                                        <button class="btn-sm btn-success" onclick="processReturn(<?php echo $rental['id']; ?>, '<?php echo htmlspecialchars($rental['customer_name']); ?>', '<?php echo htmlspecialchars($rental['equipment_name']); ?>')" title="Return Equipment">
                                            <i class="fas fa-undo"></i> Return
                                        </button>
                                        <button class="btn-sm btn-warning" onclick="editRental(<?php echo htmlspecialchars(json_encode($rental)); ?>)" title="Edit Rental">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Rental Modal -->
<div class="modal" id="editModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Rental</h3>
            <button class="btn-close" onclick="closeEditModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="editForm">
                <input type="hidden" name="rental_id" id="editRentalId">
                
                <div class="form-group">
                    <label for="editReturnDueDate">Return Due Date *</label>
                    <input type="date" name="return_due_date" id="editReturnDueDate" required min="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label for="editNotes">Notes</label>
                    <textarea name="notes" id="editNotes" rows="3"></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update_rental" class="btn-success">
                        <i class="fas fa-save"></i> Update Rental
                    </button>
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAddForm() {
    const form = document.getElementById('addForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
    if (form.style.display === 'block') {
        document.getElementById('customer_id').focus();
    }
}

function updateDailyRate() {
    const select = document.getElementById('equipment_id');
    const selectedOption = select.options[select.selectedIndex];
    const rate = selectedOption.dataset.rate || 0;
    document.getElementById('dailyRateDisplay').textContent = parseFloat(rate).toFixed(2);
    calculateTotal();
}

function calculateTotal() {
    const rentalDate = document.getElementById('rental_date').value;
    const returnDate = document.getElementById('return_due_date').value;
    const select = document.getElementById('equipment_id');
    const selectedOption = select.options[select.selectedIndex];
    const dailyRate = parseFloat(selectedOption.dataset.rate || 0);

    if (rentalDate && returnDate && dailyRate > 0) {
        const start = new Date(rentalDate);
        const end = new Date(returnDate);
        const timeDiff = end.getTime() - start.getTime();
        const days = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;

        if (days > 0) {
            const total = days * dailyRate;
            document.getElementById('durationDisplay').textContent = days + ' days';
            document.getElementById('totalAmountDisplay').textContent = 'Rs. ' + total.toFixed(2);
        } else {
            document.getElementById('durationDisplay').textContent = '0 days';
            document.getElementById('totalAmountDisplay').textContent = 'Rs. 0.00';
        }
    }
}

function editRental(rental) {
    document.getElementById('editRentalId').value = rental.id;
    document.getElementById('editReturnDueDate').value = rental.return_due_date;
    document.getElementById('editNotes').value = rental.notes || '';
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function processReturn(rentalId, customerName, equipmentName) {
    // Submit the return directly without confirmation
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    const rentalIdInput = document.createElement('input');
    rentalIdInput.type = 'hidden';
    rentalIdInput.name = 'rental_id';
    rentalIdInput.value = rentalId;
    
    const returnDateInput = document.createElement('input');
    returnDateInput.type = 'hidden';
    returnDateInput.name = 'return_date';
    returnDateInput.value = new Date().toISOString().split('T')[0];
    
    const returnNotesInput = document.createElement('input');
    returnNotesInput.type = 'hidden';
    returnNotesInput.name = 'return_notes';
    returnNotesInput.value = 'Equipment returned via return button';
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'return_rental';
    actionInput.value = '1';
    
    form.appendChild(rentalIdInput);
    form.appendChild(returnDateInput);
    form.appendChild(returnNotesInput);
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
}

// Filter rentals
function filterRentals() {
    const searchTerm = document.getElementById('rental-search').value.toLowerCase();
    const rows = document.querySelectorAll('.rental-row');
    
    rows.forEach(row => {
        const customer = row.querySelector('.rental-customer').textContent.toLowerCase();
        const equipment = row.querySelector('.equipment-name').textContent.toLowerCase();
        const category = row.querySelector('.equipment-category').textContent.toLowerCase();
        
        const matches = customer.includes(searchTerm) || 
                       equipment.includes(searchTerm) || 
                       category.includes(searchTerm);
        
        row.style.display = matches ? 'table-row' : 'none';
    });
}

// Set default rental date to today
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('rental_date').value = new Date().toISOString().split('T')[0];
    
    // Search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('focus', function() {
            this.closest('.search-container').classList.add('search-focused');
        });
        
        searchInput.addEventListener('blur', function() {
            this.closest('.search-container').classList.remove('search-focused');
        });
    }
});
</script>

<style>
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

.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: var(--card-background);
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
}

.modal-body {
    padding: 1.5rem;
}

@media (max-width: 768px) {
    .card-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<script>
// Enhanced success popup management
function showSuccessPopup() {
    const popup = document.getElementById('successPopup');
    if (popup) {
        popup.classList.add('show');
        
        // Auto hide after 4 seconds
        setTimeout(() => {
            hideSuccessPopup();
        }, 4000);
    }
}

function hideSuccessPopup() {
    const popup = document.getElementById('successPopup');
    if (popup) {
        popup.classList.add('hide');
        setTimeout(() => {
            popup.remove();
        }, 400);
    }
}

// Show popup on page load if exists
document.addEventListener('DOMContentLoaded', function() {
    const popup = document.getElementById('successPopup');
    if (popup) {
        setTimeout(showSuccessPopup, 100);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
