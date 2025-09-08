<?php
/**
 * Authentication and Session Management Functions
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require login - redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        // Store the current page URL for redirect after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // Determine if we're in pages folder or root
        $isInPages = strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false;
        $loginPath = $isInPages ? 'login.php' : 'pages/login.php';
        
        header('Location: ' . $loginPath);
        exit();
    }
}

/**
 * Get login time
 */
function getLoginTime() {
    return isset($_SESSION['login_time']) ? $_SESSION['login_time'] : time();
}

/**
 * Logout function
 */
function logout() {
    // Clear all session variables
    $_SESSION = array();
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Delete remember me cookie
    setcookie('admin_remember', '', time() - 3600, '/');
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    $isInPages = strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false;
    $loginPath = $isInPages ? 'login.php?logged_out=1' : 'pages/login.php?logged_out=1';
    header('Location: ' . $loginPath);
    exit();
}

/**
 * Check session timeout (30 minutes of inactivity)
 */
function checkSessionTimeout() {
    $timeout = 30 * 60; // 30 minutes
    
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        logout();
    }
    
    $_SESSION['last_activity'] = time();
}

// Auto-check session timeout on every page load
if (isLoggedIn()) {
    checkSessionTimeout();
}
?>
