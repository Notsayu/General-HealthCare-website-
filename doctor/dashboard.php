<?php
/**
 * Doctor Dashboard
 * Displays clinic schedule, patient statistics, pending booking lists, and clinical records count.
 */

$page_title = "Doctor Dashboard";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];

try {
    // 1. Fetch Stats
    // Today's Confirmed Appointments
    $stmt_today = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status = 'confirmed'");
    $stmt_today->execute([$doctor_id]);
    $today_count = $stmt_today->fetchColumn();

    // Total Patients Seen (Completed)
    $stmt_seen = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ? AND status = 'completed'");
    $stmt_seen->execute([$doctor_id]);
    $patients_seen = $stmt_seen->fetchColumn();

    // Pending Booking Requests
    $stmt_pending = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'pending'");
    $stmt_pending->execute([$doctor_id]);
    $pending_requests = $stmt_pending->fetchColumn();

    // Total Medical Records Logged
    $stmt_recs = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE doctor_id = ?");
    $stmt_recs->execute([$doctor_id]);
    $records_added = $stmt_recs->fetchColumn();

    // 2. Fetch Today's Scheduled Appointments (Confirmed)
    $stmt_schedule = $pdo->prepare("
        SELECT a.*, u.full_name AS patient_name, u.phone AS patient_phone, u.profile_photo
        FROM appointments a 
        JOIN users u ON a.patient_id = u.id 
        WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status = 'confirmed'
        ORDER BY a.appointment_time ASC
    ");
    $stmt_schedule->execute([$doctor_id]);
    $today_schedule = $stmt_schedule->fetchAll();

    // 3. Fetch Recent Pending Appointments (Limit 5)
    $stmt_pend_list = $pdo->prepare("
        SELECT a.*, u.full_name AS patient_name, u.profile_photo 
        FROM appointments a 
        JOIN users u ON a.patient_id = u.id 
        WHERE a.doctor_id = ? AND a.status = 'pending'
        ORDER BY a.appointment_date ASC, a.appointment_time ASC 
        LIMIT 5
    ");
    $stmt_pend_list->execute([$doctor_id]);
    $pending_list = $stmt_pend_list->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <!-- Welcome Panel -->
    <div class="welcome-banner">
        <div class="welcome-banner__text">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
            <p>You have <?php echo $today_count; ?> confirmed appointments scheduled for today. Review pending booking requests or patient charts below.</p>
        </div>
        <div class="welcome-banner__cta">
            <a href="my_appointments.php" class="btn btn--primary">View All Bookings</a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="card card--stat">
            <div class="card--stat__icon icon-blue">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $today_count; ?></span>
                <span class="label">Today's Schedule</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-green">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $patients_seen; ?></span>
                <span class="label">Patients Treated</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-amber">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $pending_requests; ?></span>
                <span class="label">Pending Requests</span>
            </div>
        </div>

        <div class="card card--stat">
            <div class="card--stat__icon icon-blue">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
            </div>
            <div class="card--stat__data">
                <span class="value"><?php echo $records_added; ?></span>
                <span class="label">Prescriptions Written</span>
            </div>
        </div>
    </div>

    <div class="dashboard-split">
        <!-- Today's Schedule -->
        <div class="card card--main">
            <div class="card__header">
                <h3>Today's Schedule</h3>
                <span class="text-muted text-sm"><?php echo date('l, M j, Y'); ?></span>
            </div>
            <div class="card__body">
                <?php if (empty($today_schedule)): ?>
                    <div class="empty-state">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <p>No confirmed appointments on today's schedule.</p>
                    </div>
                <?php else: ?>
                    <div class="dashboard-list">
                        <?php foreach ($today_schedule as $app): ?>
                            <div class="dashboard-item">
                                <div class="dashboard-item__avatar">
                                    <img src="<?php echo $app['profile_photo'] ? '../uploads/profile_photos/' . $app['profile_photo'] : '../assets/images/default-avatar.png'; ?>" alt="Patient Avatar">
                                </div>
                                <div class="dashboard-item__details">
                                    <h4><?php echo htmlspecialchars($app['patient_name']); ?></h4>
                                    <p>Reason: <?php echo htmlspecialchars($app['reason']); ?></p>
                                    <div class="schedule-meta">
                                        <span>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                            <?php echo format_time($app['appointment_time']); ?>
                                        </span>
                                        <span>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                            <?php echo htmlspecialchars($app['patient_phone'] ?: 'N/A'); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="dashboard-item__action">
                                    <a href="appointment_detail.php?id=<?php echo $app['id']; ?>" class="btn btn--outline btn--sm">View Chart</a>
                                    <a href="add_diagnosis.php?id=<?php echo $app['id']; ?>" class="btn btn--primary btn--sm">Complete</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Requests Side Panel -->
        <div class="card card--side">
            <div class="card__header">
                <h3>Pending Requests</h3>
                <span class="badge badge--amber badge--sm"><?php echo count($pending_list); ?> new</span>
            </div>
            <div class="card__body">
                <?php if (empty($pending_list)): ?>
                    <p class="empty-state text-sm py-4">No pending appointment requests.</p>
                <?php else: ?>
                    <div class="pending-requests-list">
                        <?php foreach ($pending_list as $req): ?>
                            <div class="pending-request-item" id="request-item-<?php echo $req['id']; ?>">
                                <div class="pending-request-item__user">
                                    <img src="<?php echo $req['profile_photo'] ? '../uploads/profile_photos/' . $req['profile_photo'] : '../assets/images/default-avatar.png'; ?>" alt="Patient">
                                    <div>
                                        <h5><?php echo htmlspecialchars($req['patient_name']); ?></h5>
                                        <span class="datetime"><?php echo format_date($req['appointment_date']) . ' @ ' . format_time($req['appointment_time']); ?></span>
                                    </div>
                                </div>
                                <p class="reason-text">Reason: <?php echo htmlspecialchars($req['reason']); ?></p>
                                <div class="action-buttons mt-2">
                                    <button class="btn btn--outline btn--danger btn--sm reject-req-btn" data-id="<?php echo $req['id']; ?>">Decline</button>
                                    <button class="btn btn--primary btn--sm accept-req-btn" data-id="<?php echo $req['id']; ?>">Accept</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    $(document).ready(function() {
        // Accept request via AJAX update_status API
        $('.accept-req-btn').click(function() {
            const appointmentId = $(this).data('id');
            updateRequestStatus(appointmentId, 'confirmed');
        });

        // Reject request via AJAX update_status API
        $('.reject-req-btn').click(function() {
            const appointmentId = $(this).data('id');
            openConfirmModal(
                "Decline Appointment", 
                "Are you sure you want to decline this appointment request?", 
                () => {
                    updateRequestStatus(appointmentId, 'rejected');
                }
            );
        });

        function updateRequestStatus(id, newStatus) {
            $('#loading-spinner').show();
            
            $.ajax({
                url: '../api/update_status.php',
                type: 'POST',
                data: JSON.stringify({
                    appointment_id: id,
                    status: newStatus
                }),
                contentType: 'application/json',
                dataType: 'json',
                success: function(response) {
                    $('#loading-spinner').hide();
                    if (response.success) {
                        showToast(response.message, "success");
                        // Slide up and remove item from list
                        $(`#request-item-${id}`).slideUp(400, function() {
                            $(this).remove();
                            // If list is empty now, show empty state message
                            if ($('.pending-request-item').length === 0) {
                                $('.pending-requests-list').html('<p class="empty-state text-sm py-4">No pending appointment requests.</p>');
                            }
                        });
                        // Optional: reload page to update main schedule lists
                        setTimeout(() => {
                            window.location.reload();
                        }, 1200);
                    } else {
                        showToast(response.error, "error");
                    }
                },
                error: function(xhr, status, error) {
                    $('#loading-spinner').hide();
                    const err = xhr.responseJSON ? xhr.responseJSON.error : "Failed to update request.";
                    showToast(err, "error");
                }
            });
        }
    });
</script>
