<?php
/**
 * Administrator Dashboard
 * Consolidates system metrics, registrations, and logs recent appointments.
 */

$page_title = "Admin Dashboard";
$extra_css = ["dashboard.css", "admin.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    // 1. Fetch system metrics
    // Patients
    $patients_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();

    // Doctors
    $doctors_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn();

    // Appointments
    $appointments_count = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();

    // Records
    $records_count = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();

    // Pending Appointments
    $pending_count = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();

    // 2. Fetch Latest 5 Appointments
    $stmt_recent = $pdo->query("
        SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name, dp.specialization 
        FROM appointments a 
        JOIN users p ON a.patient_id = p.id 
        JOIN users d ON a.doctor_id = d.id 
        JOIN doctor_profiles dp ON d.id = dp.user_id 
        ORDER BY a.created_at DESC 
        LIMIT 5
    ");
    $recent_appointments = $stmt_recent->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>System Control Panel</h2>
            <p>Monitor system activity, audit medical records, and oversee clinic operations.</p>
        </div>
    </div>

    <!-- Administrative Stats Grid -->
    <div class="admin-stats-grid">
        <div class="card card--stat">
            <div class="card--stat__icon icon-blue">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $patients_count; ?></span>
                <span class="label">Total Patients</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-green">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $doctors_count; ?></span>
                <span class="label">Active Doctors</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-blue">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $appointments_count; ?></span>
                <span class="label">Total Bookings</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-green">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $records_count; ?></span>
                <span class="label">Medical Records</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-amber">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $pending_count; ?></span>
                <span class="label">Pending Review</span>
            </div>
        </div>
    </div>

    <!-- Quick Operations Menu -->
    <div class="quick-actions">
        <h3>Administrative Operations</h3>
        <div class="quick-actions__grid">
            <a href="manage_users.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                Manage Users
            </a>
            <a href="manage_appointments.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line></svg>
                Manage Bookings
            </a>
            <a href="manage_records.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                Audit Records
            </a>
            <a href="reports.php" class="action-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                View Analytics Reports
            </a>
        </div>
    </div>

    <!-- Recent System Bookings -->
    <div class="card card--main mt-4">
        <div class="card__header">
            <h3>Recent Appointments Reserved</h3>
            <a href="manage_appointments.php" class="btn btn--text">View All</a>
        </div>
        <div class="card__body p-0">
            <?php if (empty($recent_appointments)): ?>
                <p class="empty-state py-4">No appointments scheduled on the system.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Assigned Doctor</th>
                                <th>Specialty</th>
                                <th>Reserved Date</th>
                                <th>Reserved Time</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_appointments as $app): ?>
                                <tr>
                                    <td><span class="font-medium text-dark"><?php echo htmlspecialchars($app['patient_name']); ?></span></td>
                                    <td>Dr. <?php echo htmlspecialchars($app['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($app['specialization']); ?></td>
                                    <td><?php echo format_date($app['appointment_date']); ?></td>
                                    <td><?php echo format_time($app['appointment_time']); ?></td>
                                    <td>
                                        <span class="badge badge--<?php echo $app['status']; ?>">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <a href="manage_appointments.php" class="btn btn--outline btn--sm">Manage</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
