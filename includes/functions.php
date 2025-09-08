<?php
// Sanitize string input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate date format (YYYY-MM-DD)
function validate_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Validate that return_due_date > rental_date
function validate_date_logic($rental_date, $return_due_date) {
    return strtotime($return_due_date) > strtotime($rental_date);
}

// Get current admin name
function getCurrentAdmin() {
    return isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin';
}

// Get time since login
function getTimeSinceLogin() {
    if (isset($_SESSION['login_time'])) {
        $login_time = $_SESSION['login_time'];
        $current_time = time();
        $diff = $current_time - $login_time;
        
        if ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . ' minute' . ($minutes != 1 ? 's' : '') . ' ago';
        } else {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours != 1 ? 's' : '') . ' ago';
        }
    }
    return '1 hour ago';
}

// Standardized date functions to ensure consistency
function getCurrentDate() {
    return date('Y-m-d');
}

function getCurrentDateTime() {
    return date('Y-m-d H:i:s');
}

function getCurrentTimestamp() {
    return time();
}

// Get today's date for JavaScript (ensures timezone consistency)
function getTodayForJS() {
    return date('Y-m-d');
}

// Format date for display
function formatDisplayDate($date) {
    if ($date) {
        return date('M d, Y', strtotime($date));
    }
    return '';
}

// Check if date is today
function isToday($date) {
    return date('Y-m-d', strtotime($date)) === date('Y-m-d');
}

// Check if date is in the past
function isPastDate($date) {
    return strtotime($date) < strtotime(date('Y-m-d'));
}

// Check if date is in the future
function isFutureDate($date) {
    return strtotime($date) > strtotime(date('Y-m-d'));
}
?>