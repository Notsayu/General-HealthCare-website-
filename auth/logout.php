<?php
/**
 * Logout Page Handler
 * Terminates user sessions securely and redirects to login interface.
 */

require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start a brief new session to pass flash message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

set_flash_message("success", "You have been logged out successfully.");
header("Location: login.php");
exit();
?>
