<?php
/**
 * Session Guard & Role Authorization
 * Enforces login state, role permissions, and session timeouts.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_uri = $_SERVER['REQUEST_URI'];
$is_api = (strpos($current_uri, '/api/') !== false);

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if ($is_api) {
        header('Content-Type: application/json', true, 401);
        echo json_encode(['error' => 'Unauthorized access. Please log in.']);
        exit();
    } else {
        $redirect_path = '../auth/login.php';
        // Adjust if we are in the root directory
        if (strpos($current_uri, '/patient/') === false && 
            strpos($current_uri, '/doctor/') === false && 
            strpos($current_uri, '/admin/') === false) {
            $redirect_path = 'auth/login.php';
        }
        $_SESSION['login_error'] = "You must be logged in to access this page.";
        header("Location: " . $redirect_path);
        exit();
    }
}

// 2. Check session inactivity timeout (30 minutes = 1800 seconds)
$timeout = 1800; 
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
    // Session expired; destroy it
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if ($is_api) {
        header('Content-Type: application/json', true, 401);
        echo json_encode(['error' => 'Session expired. Please log in again.']);
        exit();
    } else {
        $redirect_path = '../auth/login.php';
        if (strpos($current_uri, '/patient/') === false && 
            strpos($current_uri, '/doctor/') === false && 
            strpos($current_uri, '/admin/') === false) {
            $redirect_path = 'auth/login.php';
        }
        $_SESSION['login_error'] = "Session expired due to inactivity. Please log in again.";
        header("Location: " . $redirect_path);
        exit();
    }
}
$_SESSION['last_activity'] = time();

// 3. Role-Based Access Control (RBAC)
$user_role = $_SESSION['user_role'] ?? '';

if (strpos($current_uri, '/patient/') !== false && $user_role !== 'patient') {
    auth_forbidden_redirect($user_role);
}

if (strpos($current_uri, '/doctor/') !== false && $user_role !== 'doctor') {
    auth_forbidden_redirect($user_role);
}

if (strpos($current_uri, '/admin/') !== false && $user_role !== 'admin') {
    auth_forbidden_redirect($user_role);
}

/**
 * Handle unauthorized directory access
 */
function auth_forbidden_redirect($role) {
    $redirect_path = '../auth/login.php';
    if ($role === 'patient') {
        $redirect_path = '../patient/dashboard.php';
    } elseif ($role === 'doctor') {
        $redirect_path = '../doctor/dashboard.php';
    } elseif ($role === 'admin') {
        $redirect_path = '../admin/dashboard.php';
    }
    
    $_SESSION['flash_message'] = [
        'type' => 'error',
        'text' => 'Access Denied: You do not have permission to view that resource.'
    ];
    header("Location: " . $redirect_path);
    exit();
}
?>
