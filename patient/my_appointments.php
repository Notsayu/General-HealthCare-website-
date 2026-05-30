<?php
/**
 * Patient Appointment Management
 * Displays all patient appointments with options to reschedule or cancel using custom modals.
 */

$page_title = "My Appointments";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];

try {
    // Retrieve all appointments for this patient
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name AS doctor_name, dp.specialization 
        FROM appointments a 
        JOIN users u ON a.doctor_id = u.id 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE a.patient_id = ? 
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");
    $stmt->execute([$patient_id]);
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
            <h2>My Appointments</h2>
            <p>View, cancel, or reschedule your clinic reservations.</p>
        </div>
        <div class="page-header__cta">
            <a href="book_appointment.php" class="btn btn--primary">Book New Appointment</a>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card card--main">
        <div class="card__body p-0">
            <?php if (empty($appointments)): ?>
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <p>You have no appointments booked yet.</p>
                    <a href="book_appointment.php" class="btn btn--primary btn--sm mt-3">Book Your First Visit</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Specialty</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $app): ?>
                                <tr>
                                    <td>
                                        <span class="font-medium text-dark"><?php echo htmlspecialchars($app['doctor_name']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($app['specialization']); ?></td>
                                    <td><?php echo format_date($app['appointment_date']); ?></td>
                                    <td><?php echo format_time($app['appointment_time']); ?></td>
                                    <td class="text-muted max-width-200 truncate" title="<?php echo htmlspecialchars($app['reason']); ?>">
                                        <?php echo htmlspecialchars($app['reason']); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge--<?php echo $app['status']; ?>">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-right actions-cell">
                                        <?php if ($app['status'] === 'pending' || $app['status'] === 'confirmed'): ?>
                                            <a href="reschedule.php?id=<?php echo $app['id']; ?>" class="btn btn--outline btn--sm">Reschedule</a>
                                        <?php endif; ?>
                                        
                                        <?php if ($app['status'] === 'pending'): ?>
                                            <button type="button" class="btn btn--outline btn--danger btn--sm cancel-btn" data-id="<?php echo $app['id']; ?>">Cancel</button>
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

<!-- Load Custom Modal Confirmation Scripts -->
<?php
$extra_js = ["appointments.js"];
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Find cancel buttons
        const cancelButtons = document.querySelectorAll('.cancel-btn');

        cancelButtons.forEach(button => {
            button.addEventListener('click', () => {
                const appointmentId = button.dataset.id;
                
                // Invoke global helper confirmModal (defined in main.js)
                openConfirmModal(
                    "Cancel Appointment", 
                    "Are you sure you want to cancel this appointment? This action cannot be undone.",
                    () => {
                        // Show global loader spinner
                        $('#loading-spinner').show();

                        $.ajax({
                            url: '../api/update_status.php',
                            type: 'POST',
                            data: JSON.stringify({
                                appointment_id: appointmentId,
                                status: 'cancelled'
                            }),
                            contentType: 'application/json',
                            dataType: 'json',
                            success: function(response) {
                                $('#loading-spinner').hide();
                                if (response.success) {
                                    showToast(response.message, "success");
                                    // Reload page to reflect cancellation status
                                    setTimeout(() => {
                                        window.location.reload();
                                    }, 1500);
                                } else {
                                    showToast(response.error, "error");
                                }
                            },
                            error: function(xhr, status, error) {
                                $('#loading-spinner').hide();
                                const err = xhr.responseJSON ? xhr.responseJSON.error : "Failed to cancel appointment.";
                                showToast(err, "error");
                            }
                        });
                    }
                );
            });
        });
    });
</script>
