<?php
/**
 * Doctor Appointments Registry
 * Master schedule list displaying bookings. Supports status filtering and AJAX actions.
 */

$page_title = "Manage Appointments";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];
$status_filter = sanitize_input($_GET['status'] ?? '');

try {
    // Build filter queries
    $sql = "
        SELECT a.*, u.full_name AS patient_name, u.phone AS patient_phone, u.profile_photo
        FROM appointments a 
        JOIN users u ON a.patient_id = u.id 
        WHERE a.doctor_id = ?
    ";
    $params = [$doctor_id];

    if ($status_filter !== '' && in_array($status_filter, ['pending', 'confirmed', 'completed', 'cancelled', 'rejected'])) {
        $sql .= " AND a.status = ?";
        $params[] = $status_filter;
    }

    $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Appointments Schedule</h2>
            <p>Manage pending booking requests, view schedules, and log patient diagnoses.</p>
        </div>
    </div>

    <!-- Status Navigation Tabs -->
    <div class="filter-tabs mb-4">
        <a href="my_appointments.php" class="tab-link <?php echo $status_filter === '' ? 'active' : ''; ?>">All Bookings</a>
        <a href="my_appointments.php?status=pending" class="tab-link <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">Pending</a>
        <a href="my_appointments.php?status=confirmed" class="tab-link <?php echo $status_filter === 'confirmed' ? 'active' : ''; ?>">Confirmed</a>
        <a href="my_appointments.php?status=completed" class="tab-link <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">Completed</a>
        <a href="my_appointments.php?status=cancelled" class="tab-link <?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
        <a href="my_appointments.php?status=rejected" class="tab-link <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>">Declined</a>
    </div>

    <!-- Appointments Registry -->
    <div class="card card--main">
        <div class="card__body p-0">
            <?php if (empty($appointments)): ?>
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line></svg>
                    <p>No appointments found matching that status filter.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Patient Name</th>
                                <th>Contact No</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $app): ?>
                                <tr id="appointment-row-<?php echo $app['id']; ?>">
                                    <td>
                                        <div class="table-user-cell">
                                            <img src="<?php echo $app['profile_photo'] ? '../uploads/profile_photos/' . $app['profile_photo'] : '../assets/images/default-avatar.png'; ?>" alt="Avatar" class="avatar-sm">
                                            <span class="font-medium text-dark"><?php echo htmlspecialchars($app['patient_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($app['patient_phone'] ?: 'N/A'); ?></td>
                                    <td><?php echo format_date($app['appointment_date']); ?></td>
                                    <td><?php echo format_time($app['appointment_time']); ?></td>
                                    <td class="text-muted max-width-200 truncate" title="<?php echo htmlspecialchars($app['reason']); ?>">
                                        <?php echo htmlspecialchars($app['reason']); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge--<?php echo $app['status']; ?>" id="badge-<?php echo $app['id']; ?>">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-right actions-cell" id="actions-<?php echo $app['id']; ?>">
                                        <a href="appointment_detail.php?id=<?php echo $app['id']; ?>" class="btn btn--outline btn--sm">View details</a>

                                        <?php if ($app['status'] === 'pending'): ?>
                                            <button type="button" class="btn btn--outline btn--danger btn--sm reject-btn" data-id="<?php echo $app['id']; ?>">Decline</button>
                                            <button type="button" class="btn btn--primary btn--sm accept-btn" data-id="<?php echo $app['id']; ?>">Accept</button>
                                        <?php elseif ($app['status'] === 'confirmed'): ?>
                                            <button type="button" class="btn btn--outline btn--danger btn--sm reject-btn" data-id="<?php echo $app['id']; ?>">Cancel</button>
                                            <a href="add_diagnosis.php?id=<?php echo $app['id']; ?>" class="btn btn--primary btn--sm">Complete</a>
                                        <?php endif; ?>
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

<script>
    $(document).ready(function() {
        // Accept Action
        $('.accept-btn').click(function() {
            const id = $(this).data('id');
            updateStatus(id, 'confirmed');
        });

        // Decline/Cancel Action
        $('.reject-btn').click(function() {
            const id = $(this).data('id');
            openConfirmModal(
                "Change Appointment Status", 
                "Are you sure you want to decline or cancel this appointment booking?", 
                () => {
                    updateStatus(id, 'rejected');
                }
            );
        });

        function updateStatus(id, newStatus) {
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
                        
                        // Dynamically update status badge in the table row
                        $(`#badge-${id}`).removeClass().addClass(`badge badge--${newStatus}`).text(newStatus.charAt(0).toUpperCase() + newStatus.slice(1));
                        
                        // Dynamically adjust actions cell content
                        let actionsHtml = `<a href="appointment_detail.php?id=${id}" class="btn btn--outline btn--sm">View details</a> `;
                        if (newStatus === 'confirmed') {
                            actionsHtml += `
                                <button type="button" class="btn btn--outline btn--danger btn--sm reject-btn" data-id="${id}">Cancel</button>
                                <a href="add_diagnosis.php?id=${id}" class="btn btn--primary btn--sm">Complete</a>
                            `;
                        }
                        $(`#actions-${id}`).html(actionsHtml);

                        // Rebind click events for newly generated HTML buttons
                        $(`#actions-${id} .reject-btn`).click(function() {
                            openConfirmModal(
                                "Cancel Appointment", 
                                "Are you sure you want to decline/cancel this appointment?", 
                                () => { updateStatus(id, 'rejected'); }
                            );
                        });
                        
                        // If we are filtering by status, reload page in a few seconds to let rows filter out
                        if ("<?php echo $status_filter; ?>" !== '') {
                            setTimeout(() => {
                                window.location.reload();
                            }, 1200);
                        }
                    } else {
                        showToast(response.error, "error");
                    }
                },
                error: function(xhr, status, error) {
                    $('#loading-spinner').hide();
                    const err = xhr.responseJSON ? xhr.responseJSON.error : "Failed to update appointment.";
                    showToast(err, "error");
                }
            });
        }
    });
</script>
