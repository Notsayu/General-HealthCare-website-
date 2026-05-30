<?php
/**
 * Doctor Appointment Details Chart
 * Renders patient demographic profiles, booking notes, and historical completed visits.
 */

$page_title = "Appointment Details";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];
$appointment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$appointment_id) {
    set_flash_message("error", "Invalid appointment details.");
    header("Location: my_appointments.php");
    exit();
}

try {
    // 1. Fetch appointment details and verify doctor assignment
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name AS patient_name, p.email AS patient_email, p.phone AS patient_phone, p.profile_photo AS patient_photo, p.created_at AS patient_registered
        FROM appointments a 
        JOIN users p ON a.patient_id = p.id 
        WHERE a.id = ? AND a.doctor_id = ?
    ");
    $stmt->execute([$appointment_id, $doctor_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        set_flash_message("error", "Appointment chart not found or access denied.");
        header("Location: my_appointments.php");
        exit();
    }

    $patient_id = $appointment['patient_id'];

    // 2. Fetch past completed appointments for the patient (System wide clinical history)
    $stmt_history = $pdo->prepare("
        SELECT a.*, d.full_name AS doctor_name, mr.diagnosis, mr.prescription, mr.file_path, mr.file_type 
        FROM appointments a 
        JOIN users d ON a.doctor_id = d.id 
        LEFT JOIN medical_records mr ON a.id = mr.appointment_id 
        WHERE a.patient_id = ? AND a.status = 'completed' AND a.id != ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");
    $stmt_history->execute([$patient_id, $appointment_id]);
    $past_visits = $stmt_history->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Patient Appointment Chart</h2>
            <p>Review patient history and details before recording diagnosis notes.</p>
        </div>
        <div class="page-header__cta">
            <a href="my_appointments.php" class="btn btn--outline">Back to Registry</a>
        </div>
    </div>

    <div class="profile-grid-layout">
        <!-- Main Appointment Details -->
        <div class="card card--main">
            <div class="card__header card__header--split">
                <h3>Appointment #<?php echo $appointment_id; ?></h3>
                <span class="badge badge--<?php echo $appointment['status']; ?>" id="mainBadge">
                    <?php echo ucfirst($appointment['status']); ?>
                </span>
            </div>
            
            <div class="card__body">
                <!-- Appointment Info Grid -->
                <div class="detail-display-grid">
                    <div class="detail-item">
                        <span class="label">Appointment Date</span>
                        <span class="value font-medium"><?php echo format_date($appointment['appointment_date']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Appointment Time</span>
                        <span class="value font-medium"><?php echo format_time($appointment['appointment_time']); ?></span>
                    </div>
                    <div class="detail-item full-width mt-3">
                        <span class="label">Reason for Consultation Request</span>
                        <div class="notes-display-box">
                            <?php echo nl2br(htmlspecialchars($appointment['reason'])); ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($appointment['notes'])): ?>
                        <div class="detail-item full-width mt-3">
                            <span class="label">Admin / Doctor Consultation Notes</span>
                            <div class="notes-display-box bg-light">
                                <?php echo nl2br(htmlspecialchars($appointment['notes'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Action Bar depending on current status -->
                <div class="action-footer-bar mt-4 pt-3 border-top-light" id="actionFooter">
                    <?php if ($appointment['status'] === 'pending'): ?>
                        <button class="btn btn--outline btn--danger reject-detail-btn">Decline Request</button>
                        <button class="btn btn--primary accept-detail-btn">Accept Appointment</button>
                    <?php elseif ($appointment['status'] === 'confirmed'): ?>
                        <button class="btn btn--outline btn--danger reject-detail-btn">Cancel Appointment</button>
                        <a href="add_diagnosis.php?id=<?php echo $appointment_id; ?>" class="btn btn--primary">Proceed to Complete (Diagnosis)</a>
                    <?php elseif ($appointment['status'] === 'completed'): ?>
                        <!-- Check if medical record exists -->
                        <?php
                        $stmt_mr = $pdo->prepare("SELECT id FROM medical_records WHERE appointment_id = ?");
                        $stmt_mr->execute([$appointment_id]);
                        $mr_id = $stmt_mr->fetchColumn();
                        if ($mr_id):
                        ?>
                            <a href="patient_records.php" class="btn btn--outline">View Medical Records Log</a>
                        <?php else: ?>
                            <a href="add_diagnosis.php?id=<?php echo $appointment_id; ?>" class="btn btn--primary">Log Diagnosis & Prescription</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Patient Demographics Side Card -->
        <div class="card card--side">
            <div class="card__header">
                <h3>Patient Demographics</h3>
            </div>
            <div class="card__body text-center">
                <div class="demographic-profile mb-3">
                    <img src="<?php echo $appointment['patient_photo'] ? '../uploads/profile_photos/' . $appointment['patient_photo'] : '../assets/images/default-avatar.png'; ?>" alt="Patient Avatar" class="profile-photo-lg">
                    <h4 class="mt-2 text-lg"><?php echo htmlspecialchars($appointment['patient_name']); ?></h4>
                    <span class="text-xs text-muted">Registered: <?php echo date('M Y', strtotime($appointment['patient_registered'])); ?></span>
                </div>
                
                <div class="demographic-details text-left">
                    <div class="demographic-detail-item">
                        <span class="label">Email Address</span>
                        <span class="value"><?php echo htmlspecialchars($appointment['patient_email']); ?></span>
                    </div>
                    <div class="demographic-detail-item mt-2">
                        <span class="label">Contact Number</span>
                        <span class="value"><?php echo htmlspecialchars($appointment['patient_phone'] ?: 'N/A'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Patient History Timeline Section -->
    <div class="card card--main mt-4">
        <div class="card__header">
            <h3>Past Clinical History</h3>
            <span class="badge badge--sm badge--outline"><?php echo count($past_visits); ?> Completed Visits</span>
        </div>
        <div class="card__body">
            <?php if (empty($past_visits)): ?>
                <p class="empty-state py-4 text-sm text-center">No past completed consultations found in system history.</p>
            <?php else: ?>
                <div class="past-history-timeline">
                    <?php foreach ($past_visits as $visit): ?>
                        <div class="history-item">
                            <div class="history-item__header">
                                <span class="date font-semibold"><?php echo format_date($visit['appointment_date']); ?></span>
                                <span class="doctor text-muted">Consulted by: <strong><?php echo htmlspecialchars($visit['doctor_name']); ?></strong></span>
                            </div>
                            <div class="history-item__body mt-2">
                                <div class="mb-2">
                                    <span class="text-xs text-muted uppercase">Diagnosis:</span>
                                    <p class="font-medium text-dark"><?php echo htmlspecialchars($visit['diagnosis']); ?></p>
                                </div>
                                <div class="mb-2">
                                    <span class="text-xs text-muted uppercase">Prescription:</span>
                                    <p class="record-bubble record-bubble--prescription text-sm py-1 mt-1"><?php echo nl2br(htmlspecialchars($visit['prescription'])); ?></p>
                                </div>
                                <?php if (!empty($visit['notes'])): ?>
                                    <div>
                                        <span class="text-xs text-muted uppercase">Notes:</span>
                                        <p class="text-xs text-muted"><?php echo htmlspecialchars($visit['notes']); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($visit['file_path'])): ?>
                                    <div class="mt-2">
                                        <a href="../uploads/medical_records/<?php echo urlencode($visit['file_path']); ?>" download class="btn btn--outline btn--sm">
                                            Download attachment (<?php echo strtoupper($visit['file_type']); ?>)
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
        const appointmentId = "<?php echo $appointment_id; ?>";

        $('.accept-detail-btn').click(function() {
            updateStatus('confirmed');
        });

        $('.reject-detail-btn').click(function() {
            openConfirmModal(
                "Update Appointment", 
                "Are you sure you want to decline/cancel this appointment request?", 
                () => {
                    updateStatus('rejected');
                }
            );
        });

        function updateStatus(newStatus) {
            $('#loading-spinner').show();

            $.ajax({
                url: '../api/update_status.php',
                type: 'POST',
                data: JSON.stringify({
                    appointment_id: appointmentId,
                    status: newStatus
                }),
                contentType: 'application/json',
                dataType: 'json',
                success: function(response) {
                    $('#loading-spinner').hide();
                    if (response.success) {
                        showToast(response.message, "success");
                        // Refresh main status badge
                        $(`#mainBadge`).removeClass().addClass(`badge badge--${newStatus}`).text(newStatus.charAt(0).toUpperCase() + newStatus.slice(1));
                        
                        // Set status updates action items
                        let footerHtml = '';
                        if (newStatus === 'confirmed') {
                            footerHtml = `
                                <button class="btn btn--outline btn--danger reject-detail-btn">Cancel Appointment</button>
                                <a href="add_diagnosis.php?id=${appointmentId}" class="btn btn--primary">Proceed to Complete (Diagnosis)</a>
                            `;
                        } else {
                            footerHtml = '<p class="text-muted text-sm font-medium">This appointment status has been updated.</p>';
                        }
                        $('#actionFooter').html(footerHtml);

                        // Rebind triggers
                        $('#actionFooter .reject-detail-btn').click(function() {
                            openConfirmModal(
                                "Cancel Appointment", 
                                "Are you sure you want to cancel this appointment?", 
                                () => { updateStatus('rejected'); }
                            );
                        });
                    } else {
                        showToast(response.error, "error");
                    }
                },
                error: function(xhr, status, error) {
                    $('#loading-spinner').hide();
                    const err = xhr.responseJSON ? xhr.responseJSON.error : "Failed to update appointment status.";
                    showToast(err, "error");
                }
            });
        }
    });
</script>
