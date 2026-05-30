<?php
/**
 * API Endpoint: Mark Notification as Read
 * Method: POST
 * Body (JSON or Form URL Encoded): notification_id (int) OR all (boolean/string)
 * Action: Sets is_read = 1 for user notifications.
 */

header("Content-Type: application/json");
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Access Check: Require session login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access. Please log in.']);
    exit();
}

// Capture body variables from application/json or application/x-www-form-urlencoded
$input = json_decode(file_get_contents('php://input'), true);
$notification_id = $input['notification_id'] ?? ($_POST['notification_id'] ?? null);
$all = $input['all'] ?? ($_POST['all'] ?? null);

try {
    if ($all || $all === 'true' || $all === 1 || $all === '1') {
        // Mark all notifications for the active user as read
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        echo json_encode(['success' => true, 'message' => 'All notifications marked as read.']);
    } else {
        // Mark single notification as read, validating ownership
        $notification_id = filter_var($notification_id, FILTER_VALIDATE_INT);
        if (!$notification_id) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing or invalid parameter field (notification_id).']);
            exit();
        }

        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Notification marked as read.']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Notification not found or access denied.']);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database operation error: ' . $e->getMessage()]);
}
?>
