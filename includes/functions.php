<?php
/**
 * Global Helper Functions & Utilities
 * Includes input sanitation, CSRF protection, file upload validation, notifications, and DB selectors.
 */

// Include DB connection if not already included
require_once __DIR__ . '/db.php';

/**
 * Sanitize user input to prevent XSS
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token for forms
 */
function csrf_token_gen() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from forms
 */
function csrf_verify($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Echo hidden input for CSRF
 */
function csrf_input() {
    echo '<input type="hidden" name="csrf_token" value="' . csrf_token_gen() . '">';
}

/**
 * Insert a notification for a specific user
 */
function insert_notification($pdo, $user_id, $message, $type) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        return $stmt->execute([$user_id, $message, $type]);
    } catch (PDOException $e) {
        error_log("Failed to insert notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Fetch user by ID
 */
function get_user_by_id($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT id, full_name, email, role, phone, profile_photo, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Failed to fetch user by ID: " . $e->getMessage());
        return false;
    }
}

/**
 * Fetch doctor profile by user_id
 */
function get_doctor_profile($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT dp.*, u.full_name, u.email, u.phone, u.profile_photo, u.created_at 
            FROM doctor_profiles dp 
            JOIN users u ON dp.user_id = u.id 
            WHERE dp.user_id = ?
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Failed to fetch doctor profile: " . $e->getMessage());
        return false;
    }
}

/**
 * Set a session flash message for toast notifications
 */
function set_flash_message($type, $text) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success' or 'error'
        'text' => $text
    ];
}

/**
 * Get and clear flash message
 */
function get_flash_message() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

/**
 * Format Date (e.g. 2026-06-01 -> Jun 1, 2026)
 */
function format_date($date) {
    if (!$date) return 'N/A';
    return date('M j, Y', strtotime($date));
}

/**
 * Format Time (e.g. 10:00:00 -> 10:00 AM)
 */
function format_time($time) {
    if (!$time) return 'N/A';
    return date('g:i A', strtotime($time));
}

/**
 * Format Currency (e.g. 150.00 -> $150.00)
 */
function format_currency($amount) {
    return '$' . number_format((float)$amount, 2);
}

/**
 * Secure file upload utility
 */
function handle_file_upload($file, $target_dir, $allowed_types = ['pdf', 'jpg', 'png', 'jpeg']) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        // Return details depending on the specific error code
        $err_msg = 'No file was uploaded.';
        if (isset($file['error'])) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $err_msg = 'File size exceeds maximum allowed upload size.';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $err_msg = 'File was only partially uploaded.';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $err_msg = 'No file was uploaded.';
                    break;
                default:
                    $err_msg = 'Unknown file upload error.';
            }
        }
        return ['success' => false, 'error' => $err_msg];
    }

    $file_name = $file['name'];
    $file_size = $file['size'];
    $file_tmp = $file['tmp_name'];

    // 1. Enforce 5MB limit
    $max_size = 5 * 1024 * 1024;
    if ($file_size > $max_size) {
        return ['success' => false, 'error' => 'File size exceeds the 5MB limit.'];
    }

    // 2. Validate Extension
    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type extension. Allowed: ' . implode(', ', $allowed_types)];
    }

    // 3. Validate MIME type server-side
    if (!class_exists('finfo')) {
        return ['success' => false, 'error' => 'Server Configuration Error: fileinfo extension not enabled.'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file_tmp);
    finfo_close($finfo);

    $allowed_mimes = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png'
    ];

    $mime_match = false;
    foreach ($allowed_types as $type) {
        if (isset($allowed_mimes[$type]) && $mime === $allowed_mimes[$type]) {
            $mime_match = true;
            break;
        }
    }

    if (!$mime_match) {
        return ['success' => false, 'error' => 'MIME type verification failed. The file content does not match its extension.'];
    }

    // 4. Create target directory
    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0755, true)) {
            return ['success' => false, 'error' => 'Failed to create upload destination directory.'];
        }
    }

    // 5. Generate secure randomized filename to prevent overwrites and directory traversal attacks
    $new_filename = md5(uniqid(rand(), true)) . '.' . $ext;
    $dest_path = rtrim($target_dir, '/\\') . DIRECTORY_SEPARATOR . $new_filename;

    if (move_uploaded_file($file_tmp, $dest_path)) {
        return ['success' => true, 'filename' => $new_filename];
    } else {
        return ['success' => false, 'error' => 'Failed to save uploaded file on the server.'];
    }
}
?>
