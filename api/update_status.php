<?php
/**
 * API Endpoint: Update Appointment Status
 * Method: POST
 * Body (JSON or Form URL Encoded): appointment_id (int), status (string)
 * Action: Updates status and writes notification.
 */

header("Content-Type: application/json");
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Access Check: Require session login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['user_role'] ?? null;

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access. Please log in.']);
    exit();
}

// Capture body variables from application/json or application/x-www-form-urlencoded
$input = json_decode(file_get_contents('php://input'), true);
$appointment_id = $input['appointment_id'] ?? ($_POST['appointment_id'] ?? null);
$status = $input['status'] ?? ($_POST['status'] ?? null);

$appointment_id = filter_var($appointment_id, FILTER_VALIDATE_INT);
$allowed_statuses = ['pending', 'confirmed', 'rejected', 'cancelled', 'completed'];

if (!$appointment_id || !in_array($status, $allowed_statuses)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input parameters. Invalid status or appointment ID.']);
    exit();
}

try {
    // 1. Fetch appointment details to verify permissions
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name 
        FROM appointments a 
        JOIN users p ON a.patient_id = p.id 
        JOIN users d ON a.doctor_id = d.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        http_response_code(404);
        echo json_encode(['error' => 'Appointment not found.']);
        exit();
    }

    // 2. Enforce Role-based Permission Access
    $authorized = false;
    if ($user_role === 'admin') {
        $authorized = true; // Admin has administrative rights
    } elseif ($user_role === 'doctor') {
        // Doctors can only manage their own appointments and change to confirmed, rejected, or completed
        if ($appointment['doctor_id'] === $user_id && in_array($status, ['confirmed', 'rejected', 'completed'])) {
            $authorized = true;
        }
    } elseif ($user_role === 'patient') {
        // Patients can only cancel their own appointments
        if ($appointment['patient_id'] === $user_id && $status === 'cancelled') {
            // Patient can only cancel if it's currently pending or confirmed
            if (in_array($appointment['status'], ['pending', 'confirmed'])) {
                $authorized = true;
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Cannot cancel a completed, rejected, or already cancelled appointment.']);
                exit();
            }
        }
    }

    if (!$authorized) {
        http_response_code(403);
        echo json_encode(['error' => 'Access Denied: You do not have permission to update this appointment.']);
        exit();
    }

    // 3. Execute DB Status Update
    $stmt_up = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt_up->execute([$status, $appointment_id]);

    // 4. Send Notifications based on state transitions
    $formatted_datetime = format_date($appointment['appointment_date']) . ' at ' . format_time($appointment['appointment_time']);
    
    if ($user_role === 'doctor') {
        // Notify patient of doctor decision
        $message = "";
        if ($status === 'confirmed') {
            $message = "Your appointment request with " . htmlspecialchars($appointment['doctor_name']) . " for " . htmlspecialchars($formatted_datetime) . " has been confirmed.";
        } elseif ($status === 'rejected') {
            $message = "Your appointment request with " . htmlspecialchars($appointment['doctor_name']) . " for " . htmlspecialchars($formatted_datetime) . " was declined.";
        } elseif ($status === 'completed') {
            $message = "Your appointment with " . htmlspecialchars($appointment['doctor_name']) . " on " . htmlspecialchars($formatted_datetime) . " is completed. Diagnosis & prescriptions have been logged.";
        }
        
        if ($message) {
            insert_notification($pdo, $appointment['patient_id'], $message, 'appointment_status');
        }
    } elseif ($user_role === 'patient') {
        // Notify doctor of cancellation
        $message = "Patient " . htmlspecialchars($appointment['patient_name']) . " has cancelled their appointment for " . htmlspecialchars($formatted_datetime) . ".";
        insert_notification($pdo, $appointment['doctor_id'], $message, 'appointment_cancelled');
    } elseif ($user_role === 'admin') {
        // Notify both patient and doctor of administrative alteration
        $msg_pat = "Your appointment with Dr. " . htmlspecialchars($appointment['doctor_name']) . " for " . htmlspecialchars($formatted_datetime) . " has been marked as '" . htmlspecialchars($status) . "' by the administrator.";
        $msg_doc = "The appointment with patient " . htmlspecialchars($appointment['patient_name']) . " for " . htmlspecialchars($formatted_datetime) . " has been marked as '" . htmlspecialchars($status) . "' by the administrator.";
        
        insert_notification($pdo, $appointment['patient_id'], $msg_pat, 'appointment_admin');
        insert_notification($pdo, $appointment['doctor_id'], $msg_doc, 'appointment_admin');
    }

    echo json_encode(['success' => true, 'message' => 'Status updated successfully.']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database operation error: ' . $e->getMessage()]);
}
?>
