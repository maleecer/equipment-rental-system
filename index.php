<?php
require_once 'config/db_connection.php';
require_once 'includes/functions.php';

// Overdue check on page load
$today = getCurrentDate();
$updateOverdue = $pdo->prepare("UPDATE rentals SET status = 'Overdue' WHERE return_due_date < :today AND return_actual_date IS NULL AND status = 'Active'");
$updateOverdue->execute(['today' => $today]);

// Fetch key metrics
$totalEquipmentStmt = $pdo->query("SELECT availability_status, COUNT(*) as count FROM equipment GROUP BY availability_status");
$equipmentStats = $totalEquipmentStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$activeRentalsStmt = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'Active'");
$totalActiveRentals = $activeRentalsStmt->fetchColumn();

$overdueRentalsStmt = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'Overdue'");
$totalOverdueRentals = $overdueRentalsStmt->fetchColumn();

// Today's revenue (from equipment returned today)
$todayRevenueStmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM rentals WHERE DATE(return_actual_date) = CURDATE() AND status = 'Returned'");
$todayRevenue = $todayRevenueStmt->fetchColumn();

// Yesterday's revenue (for comparison)
$yesterdayRevenueStmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM rentals WHERE DATE(return_actual_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND status = 'Returned'");
$yesterdayRevenue = $yesterdayRevenueStmt->fetchColumn();

// This month's revenue (from equipment returned this month)
$monthRevenueStmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM rentals WHERE YEAR(return_actual_date) = YEAR(CURDATE()) AND MONTH(return_actual_date) = MONTH(CURDATE()) AND status = 'Returned'");
$monthRevenue = $monthRevenueStmt->fetchColumn();

// Total customers
$totalCustomersStmt = $pdo->query("SELECT COUNT(*) FROM customers");
$totalCustomers = $totalCustomersStmt->fetchColumn();

$recentRentalsStmt = $pdo->query("SELECT r.id, e.name AS equipment_name, c.first_name, c.last_name, r.rental_date, r.return_due_date, r.status 
                                  FROM rentals r
                                  JOIN equipment e ON r.equipment_id = e.id
                                  JOIN customers c ON r.customer_id = c.id
                                  ORDER BY r.rental_date DESC LIMIT 5");
$recentRentals = $recentRentalsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get overdue rentals for notifications
$overdueStmt = $pdo->query("
    SELECT 
        r.id,
        r.return_due_date,
        DATEDIFF(CURDATE(), r.return_due_date) as days_overdue,
        e.name as equipment_name,
        c.first_name,
        c.last_name,
        c.phone
    FROM rentals r
    JOIN equipment e ON r.equipment_id = e.id
    JOIN customers c ON r.customer_id = c.id
    WHERE r.status = 'Overdue'
    ORDER BY r.return_due_date ASC
    LIMIT 10
");
$overdueRentals = $overdueStmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming due dates (next 3 days)
$upcomingStmt = $pdo->query("
    SELECT 
        r.id,
        r.return_due_date,
        DATEDIFF(r.return_due_date, CURDATE()) as days_until_due,
        e.name as equipment_name,
        c.first_name,
        c.last_name,
        c.phone
    FROM rentals r
    JOIN equipment e ON r.equipment_id = e.id
    JOIN customers c ON r.customer_id = c.id
    WHERE r.status = 'Active' 
    AND r.return_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    ORDER BY r.return_due_date ASC
    LIMIT 10
");
$upcomingDueRentals = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="page-header">
    <div class="page-header-content">
        <div class="page-title-section">
            <h1 class="page-title"><i class="fas fa-tachometer-alt"></i> Business Dashboard</h1>
            <p class="page-description">Monitor your equipment rental operations and performance metrics.</p>
        </div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card success">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $equipmentStats['Available'] ?? 0; ?></div>
            <div class="stat-label">Available Equipment</div>
        </div>
    </div>
    <div class="stat-card primary">
        <div class="stat-icon">
            <i class="fas fa-handshake"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $totalActiveRentals; ?></div>
            <div class="stat-label">Active Rentals</div>
        </div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $totalOverdueRentals; ?></div>
            <div class="stat-label">Overdue Rentals</div>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value">LKR <?php echo number_format($todayRevenue, 2); ?></div>
            <div class="stat-label">Today's Revenue</div>
            <?php if ($yesterdayRevenue > 0): ?>
                <?php 
                $revenueTrend = $todayRevenue - $yesterdayRevenue;
                $trendPercentage = ($yesterdayRevenue > 0) ? (($revenueTrend / $yesterdayRevenue) * 100) : 0;
                $trendClass = $revenueTrend >= 0 ? 'trend-up' : 'trend-down';
                $trendIcon = $revenueTrend >= 0 ? 'fa-arrow-up' : 'fa-arrow-down';
                ?>
                <div class="stat-trend <?php echo $trendClass; ?>">
                    <i class="fas <?php echo $trendIcon; ?>"></i>
                    <?php echo abs($trendPercentage) > 0 ? number_format(abs($trendPercentage), 1) . '%' : '0%'; ?>
                    vs yesterday
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo array_sum($equipmentStats); ?></div>
            <div class="stat-label">Total Equipment</div>
        </div>
    </div>
    <div class="stat-card secondary">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo $totalCustomers; ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value">LKR <?php echo number_format($monthRevenue, 2); ?></div>
            <div class="stat-label">Monthly Revenue</div>
        </div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-cogs"></i>
        </div>
        <div class="stat-content">
            <div class="stat-breakdown">
                <div>Available: <?php echo $equipmentStats['Available'] ?? 0; ?></div>
                <div>Rented: <?php echo $equipmentStats['Rented'] ?? 0; ?></div>
                <div>Maintenance: <?php echo $equipmentStats['Maintenance'] ?? 0; ?></div>
            </div>
            <div class="stat-label">Equipment Status</div>
        </div>
    </div>
</div>

<!-- Rental Cards Section -->
<div class="rental-cards-grid">
    <!-- Recent Rentals Card -->
    <div class="rental-card recent">
        <div class="rental-card-header">
            <div class="rental-card-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <h3 class="rental-card-title">Recent Rentals</h3>
                <div class="rental-card-count"><?php echo count($recentRentals); ?></div>
            </div>
        </div>
        <div class="rental-card-body">
            <?php if (count($recentRentals) > 0): ?>
                <?php foreach (array_slice($recentRentals, 0, 3) as $rental): ?>
                <div class="rental-item">
                    <div class="rental-item-info">
                        <div class="rental-item-name"><?php echo htmlspecialchars($rental['equipment_name']); ?></div>
                        <div class="rental-item-details">
                            <?php echo htmlspecialchars($rental['first_name'] . ' ' . $rental['last_name']); ?> • 
                            <?php echo date('M j, Y', strtotime($rental['rental_date'])); ?>
                        </div>
                    </div>
                    <div class="rental-item-status status-<?php echo strtolower($rental['status']); ?>">
                        <?php echo htmlspecialchars($rental['status']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
                                <a href="pages/equipment_rentals.php" class="view-all-link">
                    <span>View All Rentals</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            <?php else: ?>
                <div class="empty-rental-message">
                    <i class="fas fa-inbox"></i>
                    <p>No recent rentals found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Overdue Rentals Card -->
    <div class="rental-card overdue">
        <div class="rental-card-header">
            <div class="rental-card-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <h3 class="rental-card-title">Overdue Rentals</h3>
                <div class="rental-card-count"><?php echo count($overdueRentals); ?></div>
            </div>
        </div>
        <div class="rental-card-body">
            <?php if (count($overdueRentals) > 0): ?>
                <?php foreach (array_slice($overdueRentals, 0, 3) as $rental): ?>
                <div class="rental-item">
                    <div class="rental-item-info">
                        <div class="rental-item-name"><?php echo htmlspecialchars($rental['equipment_name']); ?></div>
                        <div class="rental-item-details">
                            <?php echo htmlspecialchars($rental['first_name'] . ' ' . $rental['last_name']); ?> • 
                            <?php echo $rental['days_overdue']; ?> days overdue
                        </div>
                    </div>
                    <div class="rental-item-status">
                        OVERDUE
                    </div>
                </div>
                <?php endforeach; ?>
                <a href="pages/equipment_rentals.php?filter=overdue" class="view-all-link">
                    <span>View All Overdue</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            <?php else: ?>
                <div class="empty-rental-message">
                    <i class="fas fa-check-circle"></i>
                    <p>No overdue rentals!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upcoming Due Rentals Card -->
    <div class="rental-card upcoming">
        <div class="rental-card-header">
            <div class="rental-card-icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div>
                <h3 class="rental-card-title">Upcoming Due</h3>
                <div class="rental-card-count"><?php echo count($upcomingDueRentals); ?></div>
            </div>
        </div>
        <div class="rental-card-body">
            <?php if (count($upcomingDueRentals) > 0): ?>
                <?php foreach (array_slice($upcomingDueRentals, 0, 3) as $rental): ?>
                <div class="rental-item">
                    <div class="rental-item-info">
                        <div class="rental-item-name"><?php echo htmlspecialchars($rental['equipment_name']); ?></div>
                        <div class="rental-item-details">
                            <?php echo htmlspecialchars($rental['first_name'] . ' ' . $rental['last_name']); ?> • 
                            Due in <?php echo $rental['days_until_due']; ?> day<?php echo $rental['days_until_due'] != 1 ? 's' : ''; ?>
                        </div>
                    </div>
                    <div class="rental-item-status">
                        <?php echo $rental['days_until_due'] == 0 ? 'DUE TODAY' : 'DUE SOON'; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <a href="pages/equipment_rentals.php?filter=active" class="view-all-link">
                    <span>View All Active</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            <?php else: ?>
                <div class="empty-rental-message">
                    <i class="fas fa-calendar-check"></i>
                    <p>No upcoming due dates</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>