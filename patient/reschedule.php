<?php
/**
 * Reschedule Appointment Page
 * Allows patient to select a new date/time for an existing pending/confirmed appointment.
 */

$page_title = "Reschedule Appointment";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];
$appointment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$appointment_id) {
    set_flash_message("error", "Invalid appointment selection.");
    header("Location: my_appointments.php");
    exit();
}

try {
    // Retrieve appointment details and verify ownership
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name AS doctor_name, dp.specialization 
        FROM appointments a 
        JOIN users u ON a.doctor_id = u.id 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE a.id = ? AND a.patient_id = ? AND a.status IN ('pending', 'confirmed')
    ");
    $stmt->execute([$appointment_id, $patient_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        set_flash_message("error", "Appointment not found or cannot be rescheduled at this stage.");
        header("Location: my_appointments.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!csrf_verify($csrf_token)) {
        die("CSRF validation failed.");
    }

    $date = sanitize_input($_POST['appointment_date'] ?? '');
    $time = sanitize_input($_POST['appointment_time'] ?? '');

    if (empty($date)) {
        $errors[] = "Please select a date.";
    }
    if (empty($time)) {
        $errors[] = "Please select a time slot.";
    }

    // Check date is not in the past
    if (!empty($date)) {
        $today = date('Y-m-d');
        if ($date < $today) {
            $errors[] = "Cannot schedule appointments on past dates.";
        }
    }

    if (empty($errors)) {
        try {
            $doctor_id = $appointment['doctor_id'];

            // 1. Verify doctor availability schedule
            $day_of_week = date('l', strtotime($date));
            $stmt_avail = $pdo->prepare("
                SELECT start_time, end_time, is_available 
                FROM availability 
                WHERE doctor_id = ? AND day_of_week = ?
            ");
            $stmt_avail->execute([$doctor_id, $day_of_week]);
            $schedule = $stmt_avail->fetch();

            if (!$schedule || !$schedule['is_available']) {
                $errors[] = "The doctor is not available on " . htmlspecialchars($day_of_week) . "s.";
            } else {
                $start = strtotime($schedule['start_time']);
                $end = strtotime($schedule['end_time']);
                $selected_time = strtotime($time);

                if ($selected_time < $start || $selected_time >= $end) {
                    $errors[] = "Selected time is outside the doctor's available hours.";
                }
            }

            // 2. Verify slot conflict
            if (empty($errors)) {
                $stmt_check = $pdo->prepare("
                    SELECT id 
                    FROM appointments 
                    WHERE doctor_id = ? 
                      AND appointment_date = ? 
                      AND appointment_time = ? 
                      AND id != ? 
                      AND status NOT IN ('rejected', 'cancelled')
                ");
                $stmt_check->execute([$doctor_id, $date, $time, $appointment_id]);
                if ($stmt_check->fetch()) {
                    $errors[] = "This time slot is already booked. Please pick another one.";
                }
            }

            // 3. Update appointment
            if (empty($errors)) {
                $stmt_up = $pdo->prepare("
                    UPDATE appointments 
                    SET appointment_date = ?, appointment_time = ?, status = 'pending' 
                    WHERE id = ?
                ");
                $stmt_up->execute([$date, $time, $appointment_id]);

                // Create Notification for the Doctor
                $patient_name = $_SESSION['user_name'];
                $formatted_dt = format_date($date) . ' at ' . format_time($time);
                $message = "Patient " . htmlspecialchars($patient_name) . " has rescheduled their appointment (ID: #{$appointment_id}) to " . htmlspecialchars($formatted_dt) . ". Awaiting re-approval.";
                insert_notification($pdo, $doctor_id, $message, 'appointment_reschedule');

                set_flash_message("success", "Appointment rescheduled successfully! Awaiting doctor confirmation.");
                header("Location: my_appointments.php");
                exit();
            }

        } catch (PDOException $e) {
            $errors[] = "Rescheduling failed: " . $e->getMessage();
        }
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Reschedule Appointment</h2>
            <p>Select a new date and time slot for your appointment with <strong><?php echo htmlspecialchars($appointment['doctor_name']); ?></strong>.</p>
        </div>
    </div>

    <div class="card card--main max-width-600">
        <div class="card__body">
            <!-- Current Details Box -->
            <div class="current-appointment-box mb-4">
                <h4>Current Scheduled Time:</h4>
                <div class="schedule-meta mt-2">
                    <span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <?php echo format_date($appointment['appointment_date']); ?>
                    </span>
                    <span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <?php echo format_time($appointment['appointment_time']); ?>
                    </span>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert--danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="reschedule.php?id=<?php echo $appointment_id; ?>" method="POST" id="rescheduleForm" class="booking-form">
                <?php csrf_input(); ?>

                <!-- Select Date -->
                <div class="form-group">
                    <label for="appointment_date">Choose New Date</label>
                    <input type="date" name="appointment_date" id="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['appointment_date']) ? htmlspecialchars($_POST['appointment_date']) : $appointment['appointment_date']; ?>" required>
                    <div class="error-msg" id="appointment_date-error"></div>
                </div>

                <!-- Time Slots Loader Spinner -->
                <div id="slotsSpinner" class="spinner-container" style="display: none;">
                    <div class="spinner spinner--small"></div>
                    <span class="text-sm">Fetching doctor hours...</span>
                </div>

                <!-- Available Time Slots -->
                <div class="form-group" id="slotsContainer" style="display: none;">
                    <label>Available Time Slots</label>
                    <div class="slots-grid" id="slotsGrid">
                        <!-- Loaded dynamically via AJAX -->
                    </div>
                    <input type="hidden" name="appointment_time" id="appointment_time" required>
                    <div class="error-msg" id="appointment_time-error"></div>
                </div>

                <div class="form-actions mt-4">
                    <a href="my_appointments.php" class="btn btn--outline">Back to Appointments</a>
                    <button type="submit" class="btn btn--primary">Reschedule Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_js = ["appointments.js"];
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const doctorId = "<?php echo $appointment['doctor_id']; ?>";
        const dateInput = document.getElementById('appointment_date');
        const timeInput = document.getElementById('appointment_time');
        const slotsContainer = document.getElementById('slotsContainer');
        const slotsGrid = document.getElementById('slotsGrid');
        const spinner = document.getElementById('slotsSpinner');

        function checkAvailability() {
            const date = dateInput.value;

            if (!date) {
                slotsContainer.style.display = 'none';
                timeInput.value = '';
                return;
            }

            // Show Spinner
            spinner.style.display = 'flex';
            slotsContainer.style.display = 'none';
            timeInput.value = '';

            $.ajax({
                url: '../api/get_availability.php',
                type: 'GET',
                data: {
                    doctor_id: doctorId,
                    date: date
                },
                dataType: 'json',
                success: function(slots) {
                    spinner.style.display = 'none';
                    slotsContainer.style.display = 'block';
                    slotsGrid.innerHTML = '';

                    if (slots.length === 0) {
                        slotsGrid.innerHTML = '<p class="empty-state w-100">No available slots for this date.</p>';
                        return;
                    }

                    slots.forEach(slot => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'slot-btn';
                        
                        // Format display (e.g. 09:00 -> 9:00 AM)
                        const hour = parseInt(slot.split(':')[0]);
                        const min = slot.split(':')[1];
                        const ampm = hour >= 12 ? 'PM' : 'AM';
                        const displayHour = hour % 12 || 12;
                        button.textContent = `${displayHour}:${min} ${ampm}`;
                        button.dataset.value = slot + ':00'; // Store full time format for SQL

                        button.addEventListener('click', (e) => {
                            e.preventDefault();
                            slotsGrid.querySelectorAll('.slot-btn').forEach(btn => btn.classList.remove('selected'));
                            button.classList.add('selected');
                            timeInput.value = button.dataset.value;
                        });

                        slotsGrid.appendChild(button);
                    });
                },
                error: function(xhr, status, error) {
                    spinner.style.display = 'none';
                    slotsContainer.style.display = 'block';
                    slotsGrid.innerHTML = '<p class="alert alert--danger">Error fetching slot details.</p>';
                }
            });
        }

        dateInput.addEventListener('change', checkAvailability);

        // Run availability checks on initial load
        if (dateInput.value) {
            checkAvailability();
        }
    });
</script>
