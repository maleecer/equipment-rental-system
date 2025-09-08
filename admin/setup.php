<?php
/**
 * Equipment Rental System Setup Script
 * Run this script to initialize the database and test connections
 */

require_once '../config/config.php';

echo "<h1>Equipment Rental System Setup</h1>";

// Test database connection
echo "<h2>Database Connection Test</h2>";

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p style='color: green;'><i class='fas fa-check-circle'></i> Database connection successful!</p>";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '".DB_NAME."'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'><i class='fas fa-check-circle'></i> Database '".DB_NAME."' exists!</p>";
        
        // Connect to the specific database
        $pdo = new PDO(
            "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        // Check tables
        echo "<h3>Database Tables Check</h3>";
        $tables = ['categories', 'equipment', 'customers', 'rentals'];
        foreach ($tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "<p style='color: green;'><i class='fas fa-check-circle'></i> Table '$table' exists!</p>";
                
                // Count records
                $countStmt = $pdo->query("SELECT COUNT(*) FROM $table");
                $count = $countStmt->fetchColumn();
                echo "<p style='color: blue;'>  - Records: $count</p>";
            } else {
                echo "<p style='color: red;'><i class='fas fa-times-circle'></i> Table '$table' missing!</p>";
            }
        }
        
    } else {
        echo "<p style='color: red;'><i class='fas fa-times-circle'></i> Database '".DB_NAME."' does not exist!</p>";
        echo "<p>Please run the database_schema.sql script to create the database and tables.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><i class='fas fa-exclamation-triangle'></i> Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration in includes/config.php</p>";
}

// Test file permissions
echo "<h2>File Permissions Check</h2>";
$directories = ['assets', 'includes'];
foreach ($directories as $dir) {
    if (is_dir($dir) && is_readable($dir)) {
        echo "<p style='color: green;'><i class='fas fa-check-circle'></i> Directory '$dir' is readable</p>";
    } else {
        echo "<p style='color: red;'><i class='fas fa-times-circle'></i> Directory '$dir' is not readable</p>";
    }
}

// Test required files
echo "<h2>Required Files Check</h2>";
$requiredFiles = [
    'index.php',
    'equipment.php',
    'customers.php',
    'rentals.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/db_connection.php',
    'includes/functions.php',
    'assets/css/styles.css'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'><i class='fas fa-check-circle'></i> File '$file' exists</p>";
    } else {
        echo "<p style='color: red;'><i class='fas fa-times-circle'></i> File '$file' missing</p>";
    }
}

echo "<h2>Setup Instructions</h2>";
echo "<ol>";
echo "<li>Make sure XAMPP is running and MySQL service is started</li>";
echo "<li>Import the database_schema.sql file into your MySQL database</li>";
echo "<li>Update the database configuration in includes/config.php if needed</li>";
echo "<li>Access the application through your web browser</li>";
echo "</ol>";

echo "<h2>Quick Links</h2>";
echo "<ul>";
echo "<li><a href='index.php'>Dashboard</a></li>";
echo "<li><a href='equipment.php'>Equipment Management</a></li>";
echo "<li><a href='customers.php'>Customer Management</a></li>";
echo "<li><a href='rentals.php'>Rental Management</a></li>";
echo "</ul>";
?>
