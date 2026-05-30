<?php
/**
 * Doctor Weekly Availability Schedule Editor
 * Manages daily hours and synchronization with doctor profile details.
 */

$page_title = "Manage Availability Hours";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];
$errors = [];
$success = "";

try {
    // 1. Double check that availability entries exist for this doctor
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM availability WHERE doctor_id = ?");
    $stmt_check->execute([$doctor_id]);
    $count = $stmt_check->fetchColumn();

    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    if ($count < 7) {
        // Seed missing availability slots (in case registration seeding failed)
        $avail_stmt = $pdo->prepare("
            INSERT INTO availability (doctor_id, day_of_week, start_time, end_time, is_available) 
            VALUES (?, ?, '09:00:00', '17:00:00', 0)
            ON DUPLICATE KEY UPDATE doctor_id=doctor_id
        ");
        foreach ($days as $day) {
            $avail_stmt->execute([$doctor_id, $day]);
        }
    }

    // 2. Retrieve current weekly schedule
    $stmt_sched = $pdo->prepare("SELECT * FROM availability WHERE doctor_id = ? ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')");
    $stmt_sched->execute([$doctor_id]);
    $schedule = $stmt_sched->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// 3. Process Schedule Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $posted_schedule = $_POST['schedule'] ?? [];
    $active_days = [];

    // Begin validation and transactional update
    try {
        $pdo->beginTransaction();

        $stmt_up = $pdo->prepare("
            UPDATE availability 
            SET start_time = ?, end_time = ?, is_available = ? 
            WHERE doctor_id = ? AND day_of_week = ?
        ");

        foreach ($days as $day) {
            $day_data = $posted_schedule[$day] ?? [];
            $is_available = isset($day_data['is_available']) ? 1 : 0;
            $start_time = sanitize_input($day_data['start_time'] ?? '09:00:00');
            $end_time = sanitize_input($day_data['end_time'] ?? '17:00:00');

            // Format check
            if ($is_available) {
                if (strtotime($start_time) >= strtotime($end_time)) {
                    $errors[] = "For {$day}, the opening time must precede the closing time.";
                    break;
                }
                $active_days[] = $day;
            }

            // Append seconds if not present
            if (strlen($start_time) === 5) $start_time .= ':00';
            if (strlen($end_time) === 5) $end_time .= ':00';

            $stmt_up->execute([
                $start_time,
                $end_time,
                $is_available,
                $doctor_id,
                $day
            ]);
        }

        if (empty($errors)) {
            // Compile list and update doctor_profiles available_days column
            $available_days_str = implode(',', $active_days);
            $stmt_profile = $pdo->prepare("UPDATE doctor_profiles SET available_days = ? WHERE user_id = ?");
            $stmt_profile->execute([$available_days_str, $doctor_id]);

            $pdo->commit();
            set_flash_message("success", "Weekly availability settings saved successfully!");
            header("Location: availability.php");
            exit();
        } else {
            $pdo->rollBack();
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = "Failed to update schedules: " . $e->getMessage();
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Weekly Practice Hours</h2>
            <p>Define weekly schedules and consulting hours during which patients can schedule sessions.</p>
        </div>
    </div>

    <div class="card card--main">
        <div class="card__header">
            <h3>Set Weekly Availability Schedule</h3>
        </div>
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

            <form action="availability.php" method="POST" class="schedule-form" id="availabilityForm">
                <?php csrf_input(); ?>

                <div class="schedule-rows-wrapper">
                    <?php foreach ($schedule as $row): ?>
                        <?php $day = $row['day_of_week']; ?>
                        <div class="schedule-row" id="row-<?php echo $day; ?>">
                            <!-- Day Column -->
                            <div class="schedule-row__day">
                                <label class="switch">
                                    <input type="checkbox" name="schedule[<?php echo $day; ?>][is_available]" class="day-toggle" <?php echo $row['is_available'] ? 'checked' : ''; ?>>
                                    <span class="slider round"></span>
                                </label>
                                <span class="day-name font-semibold"><?php echo $day; ?></span>
                            </div>

                            <!-- Hours Column -->
                            <div class="schedule-row__hours <?php echo $row['is_available'] ? '' : 'disabled'; ?>">
                                <div class="hour-input">
                                    <label>Start Time</label>
                                    <input type="time" name="schedule[<?php echo $day; ?>][start_time]" class="form-control" value="<?php echo date('H:i', strtotime($row['start_time'])); ?>" <?php echo $row['is_available'] ? 'required' : 'disabled'; ?>>
                                </div>
                                <span class="hour-separator">to</span>
                                <div class="hour-input">
                                    <label>End Time</label>
                                    <input type="time" name="schedule[<?php echo $day; ?>][end_time]" class="form-control" value="<?php echo date('H:i', strtotime($row['end_time'])); ?>" <?php echo $row['is_available'] ? 'required' : 'disabled'; ?>>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-actions mt-4">
                    <a href="dashboard.php" class="btn btn--outline">Cancel</a>
                    <button type="submit" class="btn btn--primary">Save Availability Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Handle schedule row toggle effects
        const toggles = document.querySelectorAll('.day-toggle');

        toggles.forEach(toggle => {
            toggle.addEventListener('change', () => {
                const day = toggle.name.split('[')[1].split(']')[0];
                const hoursContainer = document.querySelector(`#row-${day} .schedule-row__hours`);
                const inputs = hoursContainer.querySelectorAll('input');

                if (toggle.checked) {
                    hoursContainer.classList.remove('disabled');
                    inputs.forEach(input => {
                        input.removeAttribute('disabled');
                        input.setAttribute('required', 'required');
                    });
                } else {
                    hoursContainer.classList.add('disabled');
                    inputs.forEach(input => {
                        input.setAttribute('disabled', 'disabled');
                        input.removeAttribute('required');
                    });
                }
            });
        });
    });
</script>
