<?php 
require_once __DIR__ . '/auth.php'; 
requireLogin(); 

// Detect if we're in pages folder or root
$isInPages = strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false;
$basePath = $isInPages ? '../' : '';
$pagesPath = $isInPages ? '' : 'pages/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RentPro - Professional Equipment Management System</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>public/assets/css/styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="<?php echo $basePath; ?>public/assets/js/main.js" defer></script>
</head>
<body>
<div class="main-container">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <a href="<?php echo $basePath; ?>index.php" class="brand-logo">
            <i class="fas fa-cogs"></i>
            RentPro
        </a>
        
        <nav>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="<?php echo $basePath; ?>index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo $pagesPath; ?>equipment.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'equipment.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cogs"></i> Equipment
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo $pagesPath; ?>customers.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Customers
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo $pagesPath; ?>equipment_rentals.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'equipment_rentals.php' ? 'active' : ''; ?>">
                        <i class="fas fa-handshake"></i> Equipment Rentals
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Copyright Section -->
        <div class="sidebar-footer">
            <div class="copyright-info">
                <div class="copyright-text">    
                    &copy;
                    <span><?php echo date('Y'); ?> RentPro</span>
                </div>
                <div class="powered-by">
                    <small>Developed by Dushmin Maleesha</small>
                </div>
            </div>
        </div>
    </aside>
    
    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Main Header -->
        <header class="main-header">
            <h2 class="header-title">Equipment Rental System</h2>
            <div class="header-actions">
                <!-- Dark Mode Toggle -->
                <div class="theme-toggle" id="themeToggle">
                    <div class="theme-toggle-slider">🌙</div>
                </div>
                
                <a href="<?php echo $pagesPath; ?>logout.php" class="user-profile">
                    <i class="fas fa-user-circle"></i>
                    <span>System Admin</span>
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="main-content">