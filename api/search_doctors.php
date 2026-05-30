<?php
/**
 * API Endpoint: Search Doctors
 * Method: GET
 * Parameters: q (string, search term), specialization (string, optional specialty filter)
 * Returns: Array of matching doctor records in JSON format.
 */

header("Content-Type: application/json");
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Access Check: Require session login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access. Please log in.']);
    exit();
}

$q = sanitize_input($_GET['q'] ?? '');
$specialization = sanitize_input($_GET['specialization'] ?? '');

try {
    // Base query selecting active doctor profiles
    $sql = "
        SELECT u.id, u.full_name, u.email, u.phone, u.profile_photo, 
               dp.specialization, dp.license_number, dp.bio, dp.years_experience, dp.consultation_fee
        FROM users u
        JOIN doctor_profiles dp ON u.id = dp.user_id
        WHERE u.role = 'doctor'
    ";
    $params = [];

    // Filter by name search query if provided
    if ($q !== '') {
        $sql .= " AND (u.full_name LIKE ? OR dp.specialization LIKE ?)";
        $params[] = "%" . $q . "%";
        $params[] = "%" . $q . "%";
    }

    // Filter by exact specialization matching if provided
    if ($specialization !== '') {
        $sql .= " AND dp.specialization = ?";
        $params[] = $specialization;
    }

    // Order results by experience and name
    $sql .= " ORDER BY dp.years_experience DESC, u.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();

    echo json_encode($doctors);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to search doctor profiles: ' . $e->getMessage()]);
}
?>
