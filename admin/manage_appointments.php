<?php
/**
 * Admin Appointment Management Console
 * Allows auditing and administrative cancellations of system bookings.
 */

$page_title = "Manage Appointments";
$extra_css = ["dashboard.css", "admin.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

// Process Administrative Cancellation Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $cancel_id = filter_input(INPUT_POST, 'cancel_id', FILTER_VALIDATE_INT);

    try {
        // Fetch details to construct notifications
        $stmt_app = $pdo->prepare("
            SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name 
            FROM appointments a 
            JOIN users p ON a.patient_id = p.id 
            JOIN users d ON a.doctor_id = d.id 
            WHERE a.id = ?
        ");
        $stmt_app->execute([$cancel_id]);
        $app = $stmt_app->fetch();

        if ($app) {
            // Update to cancelled status
            $stmt_up = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
            $stmt_up->execute([$cancel_id]);

            $formatted_dt = format_date($app['appointment_date']) . ' at ' . format_time($app['appointment_time']);
            
            // Send Alert to Patient
            $msg_pat = "Your appointment with Dr. " . htmlspecialchars($app['doctor_name']) . " for " . htmlspecialchars($formatted_dt) . " has been cancelled by the administrator.";
            insert_notification($pdo, $app['patient_id'], $msg_pat, 'appointment_admin_cancelled');

            // Send Alert to Doctor
            $msg_doc = "The appointment with patient " . htmlspecialchars($app['patient_name']) . " for " . htmlspecialchars($formatted_dt) . " has been cancelled by the administrator.";
            insert_notification($pdo, $app['doctor_id'], $msg_doc, 'appointment_admin_cancelled');

            set_flash_message("success", "Appointment booking #{$cancel_id} has been administratively cancelled.");
        } else {
            set_flash_message("error", "Appointment booking details not found.");
        }
    } catch (PDOException $e) {
        set_flash_message("error", "Failed to cancel appointment: " . $e->getMessage());
    }

    header("Location: manage_appointments.php");
    exit();
}

// Fetch search and filter values
$search_query = sanitize_input($_GET['search'] ?? '');
$status_filter = sanitize_input($_GET['status'] ?? '');

try {
    $sql = "
        SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name, dp.specialization 
        FROM appointments a 
        JOIN users p ON a.patient_id = p.id 
        JOIN users d ON a.doctor_id = d.id 
        JOIN doctor_profiles dp ON d.id = dp.user_id 
        WHERE 1=1
    ";
    $params = [];

    if ($search_query !== '') {
        $sql .= " AND (p.full_name LIKE ? OR d.full_name LIKE ?)";
        $params[] = "%" . $search_query . "%";
        $params[] = "%" . $search_query . "%";
    }

    if ($status_filter !== '' && in_array($status_filter, ['pending', 'confirmed', 'rejected', 'cancelled', 'completed'])) {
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
            <h2>Appointments Administration</h2>
            <p>Monitor system bookings, review clinic loads, and cancel active schedules.</p>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filters-card mb-4">
        <form action="manage_appointments.php" method="GET" class="filters-card__form">
            <div class="form-group mb-0 flex-grow-1">
                <label for="search">Search Bookings</label>
                <div class="search-input-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by patient or doctor name..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="status">Filter by Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Declined</option>
                </select>
            </div>

            <div class="form-actions-inline">
                <button type="submit" class="btn btn--primary">Filter Bookings</button>
                <?php if ($search_query !== '' || $status_filter !== ''): ?>
                    <a href="manage_appointments.php" class="btn btn--outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Appointments Listings -->
    <div class="card card--main">
        <div class="card__body p-0">
            <?php if (empty($appointments)): ?>
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line></svg>
                    <p>No appointments match your search filters.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Patient Name</th>
                                <th>Assigned Doctor</th>
                                <th>Specialty</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $app): ?>
                                <tr>
                                    <td><span class="font-semibold text-muted">#<?php echo $app['id']; ?></span></td>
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
                                        <?php if ($app['status'] === 'pending' || $app['status'] === 'confirmed'): ?>
                                            <button type="button" class="btn btn--outline btn--danger btn--sm admin-cancel-btn" data-id="<?php echo $app['id']; ?>">Cancel</button>
                                        <?php else: ?>
                                            <span class="text-muted text-xs">Locked</span>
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

<!-- Forms and Modals triggers -->
<form action="manage_appointments.php" method="POST" id="adminCancelForm" class="display-none">
    <?php csrf_input(); ?>
    <input type="hidden" name="cancel_id" id="adminCancelId" value="">
</form>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const cancelButtons = document.querySelectorAll('.admin-cancel-btn');
        const form = document.getElementById('adminCancelForm');
        const idInput = document.getElementById('adminCancelId');

        cancelButtons.forEach(button => {
            button.addEventListener('click', () => {
                const id = button.dataset.id;
                
                openConfirmModal(
                    "Cancel Appointment Booking",
                    `Are you sure you want to administratively cancel appointment booking #${id}? This will notify both the doctor and patient.`,
                    () => {
                        idInput.value = id;
                        form.submit();
                    }
                );
            });
        });
    });
</script>
