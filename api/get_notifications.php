<?php
/**
 * API Endpoint: Get User Notifications
 * Method: GET
 * Returns: JSON object containing unread count and latest 10 notifications.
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

try {
    // 1. Fetch latest 10 notifications
    $stmt = $pdo->prepare("
        SELECT id, message, is_read, type, created_at 
        FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();

    // 2. Fetch unread count
    $stmt_count = $pdo->prepare("
        SELECT COUNT(*) 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt_count->execute([$user_id]);
    $unread_count = $stmt_count->fetchColumn();

    echo json_encode([
        'unread_count' => (int)$unread_count,
        'notifications' => $notifications
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load notifications: ' . $e->getMessage()]);
}
?>
