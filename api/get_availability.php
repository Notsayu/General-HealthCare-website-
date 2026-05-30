<?php
/**
 * API Endpoint: Get Doctor Availability Slots
 * Method: GET
 * Parameters: doctor_id (int), date (YYYY-MM-DD)
 * Returns: Array of available 30-minute slots in JSON format.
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

$doctor_id = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
$date = filter_input(INPUT_GET, 'date', FILTER_DEFAULT);

if (!$doctor_id || !$date) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing or invalid parameter fields (doctor_id, date).']);
    exit();
}

// Verify date format YYYY-MM-DD
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid date format parameter. Use YYYY-MM-DD.']);
    exit();
}

try {
    // 1. Get name of the weekday for the given date
    $day_of_week = date('l', strtotime($date));

    // 2. Fetch doctor availability settings for this weekday
    $stmt = $pdo->prepare("
        SELECT start_time, end_time, is_available 
        FROM availability 
        WHERE doctor_id = ? AND day_of_week = ?
    ");
    $stmt->execute([$doctor_id, $day_of_week]);
    $schedule = $stmt->fetch();

    // If doctor has no schedule or has marked the day unavailable, return empty array
    if (!$schedule || !$schedule['is_available']) {
        echo json_encode([]);
        exit();
    }

    $start = new DateTime($schedule['start_time']);
    $end = new DateTime($schedule['end_time']);
    $interval = new DateInterval('PT30M'); // 30 minutes slots

    // 3. Retrieve all non-cancelled/non-rejected appointments for this doctor on this day
    $stmt_app = $pdo->prepare("
        SELECT appointment_time 
        FROM appointments 
        WHERE doctor_id = ? 
          AND appointment_date = ? 
          AND status NOT IN ('rejected', 'cancelled')
    ");
    $stmt_app->execute([$doctor_id, $date]);
    $booked = $stmt_app->fetchAll(PDO::FETCH_COLUMN);

    // Normalize booked times to HH:MM format
    $booked_times = [];
    foreach ($booked as $time) {
        $booked_times[] = date('H:i', strtotime($time));
    }

    $available_slots = [];
    $current_time = new DateTime();
    $is_today = ($date === $current_time->format('Y-m-d'));

    // 4. Fragment the availability timeframe into 30-minute increments
    while ($start < $end) {
        $slot_str = $start->format('H:i');
        
        // If date is today, discard time slots that are in the past
        if ($is_today) {
            $slot_datetime = new DateTime($date . ' ' . $slot_str);
            if ($slot_datetime <= $current_time) {
                $start->add($interval);
                continue;
            }
        }

        // Check slot is not booked
        if (!in_array($slot_str, $booked_times)) {
            $available_slots[] = $slot_str;
        }

        $start->add($interval);
    }

    echo json_encode($available_slots);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to retrieve availability slots: ' . $e->getMessage()]);
}
?>
