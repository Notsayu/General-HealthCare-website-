<?php
/**
 * Book Appointment Page
 * Allows patient to select a doctor, choose an available slot, and submit booking.
 */

$page_title = "Book an Appointment";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];
$pre_selected_doctor_id = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);

try {
    // Fetch all active doctors for the dropdown
    $stmt_docs = $pdo->query("
        SELECT u.id, u.full_name, dp.specialization 
        FROM users u 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE u.role = 'doctor' 
        ORDER BY u.full_name ASC
    ");
    $doctors = $stmt_docs->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!csrf_verify($csrf_token)) {
        die("CSRF validation failed.");
    }

    $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
    $date = sanitize_input($_POST['appointment_date'] ?? '');
    $time = sanitize_input($_POST['appointment_time'] ?? '');
    $reason = sanitize_input($_POST['reason'] ?? '');

    // Form validation
    if (!$doctor_id) {
        $errors[] = "Please select a doctor.";
    }
    if (empty($date)) {
        $errors[] = "Please select a date.";
    }
    if (empty($time)) {
        $errors[] = "Please select an available time slot.";
    }
    if (empty($reason)) {
        $errors[] = "Please state the reason for this appointment.";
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
            // 1. Verify doctor availability & double-check slot race condition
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
                // Ensure slot is within available time limits
                $start = strtotime($schedule['start_time']);
                $end = strtotime($schedule['end_time']);
                $selected_time = strtotime($time);

                if ($selected_time < $start || $selected_time >= $end) {
                    $errors[] = "The selected time slot is outside the doctor's available hours.";
                }
            }

            // 2. Check if the slot is already booked
            if (empty($errors)) {
                $stmt_check = $pdo->prepare("
                    SELECT id 
                    FROM appointments 
                    WHERE doctor_id = ? 
                      AND appointment_date = ? 
                      AND appointment_time = ? 
                      AND status NOT IN ('rejected', 'cancelled')
                ");
                $stmt_check->execute([$doctor_id, $date, $time]);
                if ($stmt_check->fetch()) {
                    $errors[] = "This specific time slot has already been booked. Please choose another slot.";
                }
            }

            // 3. Complete booking and notify doctor
            if (empty($errors)) {
                $stmt_insert = $pdo->prepare("
                    INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, reason, notes) 
                    VALUES (?, ?, ?, ?, 'pending', ?, NULL)
                ");
                $stmt_insert->execute([$patient_id, $doctor_id, $date, $time, $reason]);

                // Create Notification for the Doctor
                $patient_name = $_SESSION['user_name'];
                $formatted_dt = format_date($date) . ' at ' . format_time($time);
                $message = "New appointment request received from patient " . htmlspecialchars($patient_name) . " for " . htmlspecialchars($formatted_dt) . ".";
                insert_notification($pdo, $doctor_id, $message, 'appointment_request');

                set_flash_message("success", "Appointment booked successfully! Awaiting doctor confirmation.");
                header("Location: my_appointments.php");
                exit();
            }

        } catch (PDOException $e) {
            $errors[] = "Booking failed: " . $e->getMessage();
        }
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Book an Appointment</h2>
            <p>Schedule a visit with one of our specialized medical practitioners.</p>
        </div>
    </div>

    <div class="card card--main max-width-600">
        <div class="card__body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert--danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="book_appointment.php" method="POST" id="bookingForm" class="booking-form">
                <?php csrf_input(); ?>

                <!-- Select Doctor -->
                <div class="form-group">
                    <label for="doctor_id">Select Doctor</label>
                    <select name="doctor_id" id="doctor_id" class="form-control" required>
                        <option value="">-- Choose a Practitioner --</option>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?php echo $doc['id']; ?>" <?php echo ($pre_selected_doctor_id === $doc['id'] || (isset($_POST['doctor_id']) && (int)$_POST['doctor_id'] === $doc['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($doc['full_name']) . " (" . htmlspecialchars($doc['specialization']) . ")"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="error-msg" id="doctor_id-error"></div>
                </div>

                <!-- Select Date -->
                <div class="form-group">
                    <label for="appointment_date">Choose Date</label>
                    <input type="date" name="appointment_date" id="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['appointment_date']) ? htmlspecialchars($_POST['appointment_date']) : ''; ?>" required disabled>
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

                <!-- Reason for Visit -->
                <div class="form-group">
                    <label for="reason">Reason for Visit</label>
                    <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="Describe symptoms or reasons for appointment..." required><?php echo isset($_POST['reason']) ? htmlspecialchars($_POST['reason']) : ''; ?></textarea>
                    <div class="error-msg" id="reason-error"></div>
                </div>

                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn--outline">Cancel</a>
                    <button type="submit" class="btn btn--primary">Confirm Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Inject specific JS file for handling AJAX schedule checks
$extra_js = ["appointments.js"];
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    // Enable date input and configure availability checks
    document.addEventListener('DOMContentLoaded', () => {
        const doctorSelect = document.getElementById('doctor_id');
        const dateInput = document.getElementById('appointment_date');
        const timeInput = document.getElementById('appointment_time');
        const slotsContainer = document.getElementById('slotsContainer');
        const slotsGrid = document.getElementById('slotsGrid');
        const spinner = document.getElementById('slotsSpinner');

        function checkAvailability() {
            const doctorId = doctorSelect.value;
            const date = dateInput.value;

            if (!doctorId || !date) {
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
                        slotsGrid.innerHTML = '<p class="empty-state w-100">No available time slots for this date.</p>';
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
                            // Deselect others
                            slotsGrid.querySelectorAll('.slot-btn').forEach(btn => btn.classList.remove('selected'));
                            // Select this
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

        // Event listeners
        doctorSelect.addEventListener('change', () => {
            if (doctorSelect.value) {
                dateInput.removeAttribute('disabled');
            } else {
                dateInput.setAttribute('disabled', 'disabled');
                dateInput.value = '';
            }
            checkAvailability();
        });

        dateInput.addEventListener('change', checkAvailability);

        // Run initially if pre-selected
        if (doctorSelect.value) {
            dateInput.removeAttribute('disabled');
            if (dateInput.value) {
                checkAvailability();
            }
        }
    });
</script>
