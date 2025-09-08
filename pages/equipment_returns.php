<?php
require_once '../config/db_connection.php';
require_once '../includes/functions.php';

$errors = [];
$success = '';

// Handle return equipment action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_rental'])) {
    $rental_id = (int)($_POST['rental_id'] ?? 0);
    $return_date = $_POST['return_date'] ?? date('Y-m-d');
    $condition_notes = sanitize($_POST['condition_notes'] ?? '');
    
    if ($rental_id && validate_date($return_date)) {
        try {
            $pdo->beginTransaction();
            
            // Get rental details
            $checkStmt = $pdo->prepare("SELECT r.*, e.name as equipment_name, CONCAT(c.first_name, ' ', c.last_name) as customer_name FROM rentals r JOIN equipment e ON r.equipment_id = e.id JOIN customers c ON r.customer_id = c.id WHERE r.id = :id");
            $checkStmt->execute(['id' => $rental_id]);
            $currentRental = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$currentRental) {
                throw new Exception("Rental record not found");
            }
            
            if (!in_array($currentRental['status'], ['Active', 'Overdue'])) {
                throw new Exception("This rental has already been returned or is not active");
            }
            
            // Update rental status
            $stmt = $pdo->prepare("UPDATE rentals SET return_actual_date = :return_date, status = 'Returned', condition_notes = :condition_notes WHERE id = :id");
            $result = $stmt->execute([
                'return_date' => $return_date,
                'condition_notes' => $condition_notes,
                'id' => $rental_id
            ]);
            
            $rowsAffected = $stmt->rowCount();
            
            if ($rowsAffected === 0) {
                throw new Exception("Failed to update rental record");
            }
            
            // Update equipment availability
            $updateEquipStmt = $pdo->prepare("UPDATE equipment SET availability_status = 'Available' WHERE id = :id");
            $updateEquipStmt->execute(['id' => $currentRental['equipment_id']]);
            
            $pdo->commit();
            $success = "Equipment returned successfully!";
            
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = "Error returning equipment: " . $e->getMessage();
        }
    } else {
        $errors[] = "Invalid rental ID or return date.";
    }
}

// Get return statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN status = 'Returned' THEN 1 END) as total_returns,
        COUNT(CASE WHEN status = 'Returned' AND return_actual_date > return_due_date THEN 1 END) as late_returns,
        COALESCE(SUM(CASE WHEN status = 'Returned' THEN total_amount END), 0) as total_revenue,
        COUNT(CASE WHEN status IN ('Active', 'Overdue') THEN 1 END) as pending_returns
    FROM rentals
");
$returnStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-content">
        <div class="page-title-section">
            <h1 class="page-title"><i class="fas fa-undo"></i> Equipment Returns</h1>
            <p class="page-description">Process equipment returns and manage return history</p>
        </div>
        <div class="page-actions">
            <button class="btn-primary" onclick="toggleReturnForm()">
                <i class="fas fa-plus"></i> Process Return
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
            <div class="stat-number"><?php echo $returnStats['total_returns']; ?></div>
            <div class="stat-label">Total Returns</div>
        </div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number"><?php echo $returnStats['pending_returns']; ?></div>
            <div class="stat-label">Pending Returns</div>
        </div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number"><?php echo $returnStats['late_returns']; ?></div>
            <div class="stat-label">Late Returns</div>
        </div>
    </div>
    
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <div class="stat-number">Rs. <?php echo number_format($returnStats['total_revenue'], 2); ?></div>
            <div class="stat-label">Total Revenue</div>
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
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <div><?php echo htmlspecialchars($success); ?></div>
    </div>
<?php endif; ?>

<!-- Process Return Form -->
<div class="form-section" id="returnForm" style="display: none;">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-undo"></i> Process Equipment Return</h3>
            <button class="btn-close" onclick="toggleReturnForm()">&times;</button>
        </div>
        <div class="card-body">
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label for="rental_id">Active Rental *</label>
                    <select name="rental_id" id="rental_id" required onchange="updateRentalInfo()">
                        <option value="">Select Active Rental</option>
                        <?php
                        $activeRentalsStmt = $pdo->query("
                            SELECT r.id, r.rental_date, r.return_due_date, r.total_amount,
                                   CONCAT(c.first_name, ' ', c.last_name) as customer_name,
                                   e.name as equipment_name,
                                   cat.name as category_name,
                                   CASE 
                                       WHEN r.return_due_date < CURDATE() THEN 'Overdue'
                                       ELSE 'Active'
                                   END as status
                            FROM rentals r
                            JOIN customers c ON r.customer_id = c.id
                            JOIN equipment e ON r.equipment_id = e.id
                            JOIN categories cat ON e.category_id = cat.id
                            WHERE r.status IN ('Active', 'Overdue')
                            ORDER BY r.return_due_date ASC
                        ");
                        
                        while ($rental = $activeRentalsStmt->fetch(PDO::FETCH_ASSOC)):
                            $overdue = $rental['status'] == 'Overdue' ? ' (OVERDUE)' : '';
                        ?>
                            <option value="<?php echo $rental['id']; ?>" 
                                    data-customer="<?php echo htmlspecialchars($rental['customer_name']); ?>"
                                    data-equipment="<?php echo htmlspecialchars($rental['equipment_name']); ?>"
                                    data-category="<?php echo htmlspecialchars($rental['category_name']); ?>"
                                    data-rental-date="<?php echo $rental['rental_date']; ?>"
                                    data-due-date="<?php echo $rental['return_due_date']; ?>"
                                    data-amount="<?php echo $rental['total_amount']; ?>"
                                    data-status="<?php echo $rental['status']; ?>">
                                <?php echo htmlspecialchars($rental['customer_name'] . ' - ' . $rental['equipment_name'] . $overdue); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="return_date">Return Date *</label>
                    <input type="date" name="return_date" id="return_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group full-width">
                    <label for="condition_notes">Equipment Condition Notes</label>
                    <textarea name="condition_notes" id="condition_notes" rows="3" placeholder="Note any damage, wear, or condition of the equipment..."></textarea>
                </div>

                <div class="form-group full-width">
                    <div class="rental-info" id="rentalInfo" style="display: none;">
                        <h4>Rental Information</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Customer:</span>
                                <span id="infoCustomer">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Equipment:</span>
                                <span id="infoEquipment">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Rental Date:</span>
                                <span id="infoRentalDate">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Due Date:</span>
                                <span id="infoDueDate">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Original Amount:</span>
                                <span id="infoAmount">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Status:</span>
                                <span id="infoStatus">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions full-width">
                    <button type="submit" name="return_rental" class="btn-success">
                        <i class="fas fa-check"></i> Process Return
                    </button>
                    <button type="button" class="btn-secondary" onclick="toggleReturnForm()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Returns History -->
<div class="content-section">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-history"></i> Returns History</h3>
            <div class="card-actions">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search returns..." onkeyup="filterReturns()">
                    <i class="fas fa-search"></i>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table" id="returnsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Equipment</th>
                            <th>Rental Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Days Late</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $returnsStmt = $pdo->query("
                            SELECT r.*, 
                                   CONCAT(c.first_name, ' ', c.last_name) as customer_name,
                                   e.name as equipment_name,
                                   cat.name as category_name,
                                   CASE 
                                       WHEN r.return_actual_date > r.return_due_date 
                                       THEN DATEDIFF(r.return_actual_date, r.return_due_date)
                                       ELSE 0 
                                   END as days_late
                            FROM rentals r
                            JOIN customers c ON r.customer_id = c.id
                            JOIN equipment e ON r.equipment_id = e.id
                            JOIN categories cat ON e.category_id = cat.id
                            WHERE r.status = 'Returned'
                            ORDER BY r.return_actual_date DESC
                        ");
                        
                        while ($return = $returnsStmt->fetch(PDO::FETCH_ASSOC)):
                            $isLate = $return['days_late'] > 0;
                        ?>
                        <tr>
                            <td><?php echo $return['id']; ?></td>
                            <td><?php echo htmlspecialchars($return['customer_name']); ?></td>
                            <td>
                                <div class="equipment-info">
                                    <div class="equipment-name"><?php echo htmlspecialchars($return['equipment_name']); ?></div>
                                    <small class="equipment-category"><?php echo htmlspecialchars($return['category_name']); ?></small>
                                </div>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($return['rental_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($return['return_due_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($return['return_actual_date'])); ?></td>
                            <td>
                                <?php if ($isLate): ?>
                                    <span class="status-badge status-danger"><?php echo $return['days_late']; ?> days</span>
                                <?php else: ?>
                                    <span class="status-badge status-success">On time</span>
                                <?php endif; ?>
                            </td>
                            <td>Rs. <?php echo number_format($return['total_amount'], 2); ?></td>
                            <td><span class="status-badge status-info">Returned</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Pending Returns Section -->
<div class="content-section">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Pending Returns</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Equipment</th>
                            <th>Rental Date</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $pendingStmt = $pdo->query("
                            SELECT r.*, 
                                   CONCAT(c.first_name, ' ', c.last_name) as customer_name,
                                   e.name as equipment_name,
                                   cat.name as category_name,
                                   CASE 
                                       WHEN r.return_due_date < CURDATE() 
                                       THEN DATEDIFF(CURDATE(), r.return_due_date)
                                       ELSE 0 
                                   END as days_overdue,
                                   CASE 
                                       WHEN r.return_due_date < CURDATE() THEN 'Overdue'
                                       ELSE 'Active'
                                   END as current_status
                            FROM rentals r
                            JOIN customers c ON r.customer_id = c.id
                            JOIN equipment e ON r.equipment_id = e.id
                            JOIN categories cat ON e.category_id = cat.id
                            WHERE r.status IN ('Active', 'Overdue')
                            ORDER BY r.return_due_date ASC
                        ");
                        
                        while ($pending = $pendingStmt->fetch(PDO::FETCH_ASSOC)):
                            $statusClass = $pending['current_status'] == 'Overdue' ? 'status-danger' : 'status-success';
                        ?>
                        <tr>
                            <td><?php echo $pending['id']; ?></td>
                            <td><?php echo htmlspecialchars($pending['customer_name']); ?></td>
                            <td>
                                <div class="equipment-info">
                                    <div class="equipment-name"><?php echo htmlspecialchars($pending['equipment_name']); ?></div>
                                    <small class="equipment-category"><?php echo htmlspecialchars($pending['category_name']); ?></small>
                                </div>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($pending['rental_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($pending['return_due_date'])); ?></td>
                            <td>
                                <?php if ($pending['days_overdue'] > 0): ?>
                                    <span class="status-badge status-danger"><?php echo $pending['days_overdue']; ?> days</span>
                                <?php else: ?>
                                    <span class="status-badge status-success">Due in <?php echo ceil((strtotime($pending['return_due_date']) - time()) / (60*60*24)); ?> days</span>
                                <?php endif; ?>
                            </td>
                            <td>Rs. <?php echo number_format($pending['total_amount'], 2); ?></td>
                            <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $pending['current_status']; ?></span></td>
                            <td>
                                <button class="btn-sm btn-primary" onclick="quickReturn(<?php echo $pending['id']; ?>)">
                                    <i class="fas fa-undo"></i> Return
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleReturnForm() {
    const form = document.getElementById('returnForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
    if (form.style.display === 'block') {
        document.getElementById('rental_id').focus();
    }
}

function updateRentalInfo() {
    const select = document.getElementById('rental_id');
    const selectedOption = select.options[select.selectedIndex];
    const rentalInfo = document.getElementById('rentalInfo');
    
    if (selectedOption.value) {
        document.getElementById('infoCustomer').textContent = selectedOption.dataset.customer;
        document.getElementById('infoEquipment').textContent = selectedOption.dataset.equipment + ' (' + selectedOption.dataset.category + ')';
        document.getElementById('infoRentalDate').textContent = formatDate(selectedOption.dataset.rentalDate);
        document.getElementById('infoDueDate').textContent = formatDate(selectedOption.dataset.dueDate);
        document.getElementById('infoAmount').textContent = '$' + parseFloat(selectedOption.dataset.amount).toFixed(2);
        document.getElementById('infoStatus').textContent = selectedOption.dataset.status;
        
        rentalInfo.style.display = 'block';
    } else {
        rentalInfo.style.display = 'none';
    }
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}

function quickReturn(rentalId) {
    document.getElementById('rental_id').value = rentalId;
    updateRentalInfo();
    toggleReturnForm();
}

function filterReturns() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('returnsTable');
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const cells = rows[i].getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < cells.length - 1; j++) {
            if (cells[j].textContent.toLowerCase().includes(filter)) {
                found = true;
                break;
            }
        }
        
        rows[i].style.display = found ? '' : 'none';
    }
}

// Update late fee calculation when return date changes
document.addEventListener('DOMContentLoaded', function() {
    // No additional functionality needed
});
</script>

<style>
.rental-info {
    background: var(--surface-color);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    padding: 1.5rem;
    margin-top: 1rem;
}

.rental-info h4 {
    margin: 0 0 1rem 0;
    color: var(--primary-color);
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem;
    background: var(--card-background);
    border-radius: 6px;
}

.info-label {
    font-weight: 500;
    color: var(--text-muted);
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

.text-danger {
    color: var(--danger-color);
}

.text-muted {
    color: var(--text-muted);
}

@media (max-width: 768px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
