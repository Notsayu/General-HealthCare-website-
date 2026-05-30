<?php
/**
 * Patient Dashboard
 * Displays upcoming appointments, unread notifications, medical file counts, and actions.
 */

$page_title = "Patient Dashboard";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];

try {
    // Ensure database column exists
    try {
        $pdo->exec("ALTER TABLE appointments ADD COLUMN reminder_sent TINYINT(1) DEFAULT 0;");
    } catch (PDOException $e) {
        // Ignore if column already exists
    }

    // --- 24-Hour Reminder Logic ---
    $stmt_reminders = $pdo->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.reminder_sent, u.full_name AS doctor_name 
        FROM appointments a
        JOIN users u ON a.doctor_id = u.id
        WHERE a.patient_id = ? 
          AND a.status IN ('pending', 'confirmed') 
          AND a.appointment_date = CURDATE() + INTERVAL 1 DAY
    ");
    $stmt_reminders->execute([$patient_id]);
    $tomorrow_appointments = $stmt_reminders->fetchAll();

    $stmt_update_sent = $pdo->prepare("UPDATE appointments SET reminder_sent = 1 WHERE id = ?");
    foreach ($tomorrow_appointments as $app) {
        if ($app['reminder_sent'] == 0) {
            $time_formatted = format_time($app['appointment_time']);
            $msg = "Appointment Reminder: You have an appointment scheduled with Dr. " . $app['doctor_name'] . " tomorrow at " . $time_formatted . ". Please arrive on time.";
            insert_notification($pdo, $patient_id, $msg, 'appointment_reminder');
            $stmt_update_sent->execute([$app['id']]);
        }
    }
    // --- End Reminder Logic ---

    // 1. Fetch Stats
    // Upcoming Appointments
    $stmt_up = $pdo->prepare("
        SELECT COUNT(*) 
        FROM appointments 
        WHERE patient_id = ? 
          AND status IN ('pending', 'confirmed') 
          AND (appointment_date > CURDATE() OR (appointment_date = CURDATE() AND appointment_time >= CURTIME()))
    ");
    $stmt_up->execute([$patient_id]);
    $upcoming_count = $stmt_up->fetchColumn();

    // Total Medical Records (both doctor added and self uploaded)
    $stmt_rec = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE patient_id = ?");
    $stmt_rec->execute([$patient_id]);
    $records_count = $stmt_rec->fetchColumn();

    // Unread Notifications
    $stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt_notif->execute([$patient_id]);
    $unread_notifs = $stmt_notif->fetchColumn();

    // 2. Fetch Next 3 Upcoming Appointments
    $stmt_list = $pdo->prepare("
        SELECT a.*, u.full_name AS doctor_name, dp.specialization, u.profile_photo 
        FROM appointments a 
        JOIN users u ON a.doctor_id = u.id 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE a.patient_id = ? 
          AND a.status IN ('pending', 'confirmed') 
          AND (a.appointment_date > CURDATE() OR (a.appointment_date = CURDATE() AND a.appointment_time >= CURTIME()))
        ORDER BY a.appointment_date ASC, a.appointment_time ASC 
        LIMIT 3
    ");
    $stmt_list->execute([$patient_id]);
    $appointments = $stmt_list->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <!-- 24-Hour Appointment Reminders -->
    <?php if (!empty($tomorrow_appointments)): ?>
        <?php foreach ($tomorrow_appointments as $app): ?>
            <div class="alert alert--danger" style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                <div>
                    <strong>Appointment Reminder</strong><br>
                    You have an appointment scheduled with Dr. <?php echo htmlspecialchars($app['doctor_name']); ?> tomorrow at <?php echo format_time($app['appointment_time']); ?>. Please arrive on time.
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Welcome Panel -->
    <div class="welcome-banner">
        <div class="welcome-banner__text">
            <h2>Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <p>Welcome to your personal health portal. Check your schedule, access health archives, or book new clinic sessions below.</p>
        </div>
        <div class="welcome-banner__cta">
            <a href="book_appointment.php" class="btn btn--primary">Book Appointment Now</a>
        </div>
    </div>

    <!-- Quick Statistics Grid -->
    <div class="stats-grid">
        <div class="card card--stat">
            <div class="card--stat__icon icon-blue">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $upcoming_count; ?></span>
                <span class="label">Upcoming Bookings</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-green">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $records_count; ?></span>
                <span class="label">Medical Records</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-amber">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $unread_notifs; ?></span>
                <span class="label">Unread Alerts</span>
            </div>
        </div>
    </div>

    <!-- Quick Action Grid -->
    <div class="quick-actions">
        <h3>Quick Operations</h3>
        <div class="quick-actions__grid">
            <a href="browse_doctors.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                Find a Doctor
            </a>
            <a href="my_appointments.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Manage Schedule
            </a>
            <a href="upload_record.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                Upload Medical File
            </a>
            <a href="profile.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Modify Settings
            </a>
        </div>
    </div>

    <!-- Main Content Section -->
    <div class="dashboard-split">
        <!-- Upcoming Appointments Section -->
        <div class="card card--main">
            <div class="card__header">
                <h3>Upcoming Appointments</h3>
                <a href="my_appointments.php" class="btn btn--text">View All</a>
            </div>
            <div class="card__body">
                <?php if (empty($appointments)): ?>
                    <div class="empty-state">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <p>You have no upcoming appointments scheduled.</p>
                        <a href="book_appointment.php" class="btn btn--outline btn--sm">Book One Now</a>
                    </div>
                <?php else: ?>
                    <div class="dashboard-list">
                        <?php foreach ($appointments as $app): ?>
                            <div class="dashboard-item">
                                <div class="dashboard-item__avatar">
                                    <img src="<?php echo $app['profile_photo'] ? '../uploads/profile_photos/' . $app['profile_photo'] : '../assets/images/default-avatar.png'; ?>" alt="Doctor Photo">
                                </div>
                                <div class="dashboard-item__details">
                                    <h4><?php echo htmlspecialchars($app['doctor_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($app['specialization']); ?></p>
                                    <div class="schedule-meta">
                                        <span>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                            <?php echo format_date($app['appointment_date']); ?>
                                        </span>
                                        <span>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                            <?php echo format_time($app['appointment_time']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="dashboard-item__action">
                                    <span class="badge badge--<?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span>
                                    <a href="my_appointments.php" class="btn btn--outline btn--sm">Manage</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Records & Timeline Promo Card -->
        <div class="card card--side">
            <div class="card__header">
                <h3>Health Timeline</h3>
            </div>
            <div class="card__body">
                <p>View your full clinical history including consultation details, diagnostic notes, medications, and file archives grouped by date.</p>
                <div class="promo-box">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>Keep track of your symptoms and diagnosis timelines.</span>
                </div>
                <a href="health_history.php" class="btn btn--outline btn--block">Open Health History</a>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
