<?php
/**
 * Patient Health History Timeline
 * Merges medical records and clinical appointments into a unified chronological stream.
 */

$page_title = "My Health History";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];

try {
    // 1. Fetch all appointments
    $stmt_app = $pdo->prepare("
        SELECT a.*, u.full_name AS doctor_name, dp.specialization 
        FROM appointments a 
        JOIN users u ON a.doctor_id = u.id 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE a.patient_id = ?
    ");
    $stmt_app->execute([$patient_id]);
    $appointments = $stmt_app->fetchAll();

    // 2. Fetch all medical records
    $stmt_rec = $pdo->prepare("
        SELECT mr.*, u.full_name AS doctor_name, dp.specialization 
        FROM medical_records mr 
        LEFT JOIN users u ON mr.doctor_id = u.id 
        LEFT JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE mr.patient_id = ?
    ");
    $stmt_rec->execute([$patient_id]);
    $records = $stmt_rec->fetchAll();

    // 3. Merge and normalize entries
    $timeline = [];
    
    foreach ($appointments as $app) {
        $timeline[] = [
            'timestamp' => strtotime($app['appointment_date'] . ' ' . $app['appointment_time']),
            'date' => $app['appointment_date'],
            'time' => $app['appointment_time'],
            'type' => 'appointment',
            'title' => 'Consultation Reservation',
            'practitioner' => $app['doctor_name'],
            'specialty' => $app['specialization'],
            'status' => $app['status'],
            'primary_text' => $app['reason'],
            'secondary_text' => $app['notes'],
            'file_path' => null,
            'file_type' => null
        ];
    }

    foreach ($records as $rec) {
        $is_self = empty($rec['doctor_id']);
        $title = $is_self ? "Personal File Upload" : "Medical Record Logged";
        $practitioner = $is_self ? "Self Uploaded" : $rec['doctor_name'];
        $specialty = $is_self ? "External Document" : $rec['specialization'];
        
        $timeline[] = [
            'timestamp' => strtotime($rec['created_at']),
            'date' => date('Y-m-d', strtotime($rec['created_at'])),
            'time' => date('H:i:s', strtotime($rec['created_at'])),
            'type' => 'record',
            'title' => $title,
            'practitioner' => $practitioner,
            'specialty' => $specialty,
            'status' => null,
            'primary_text' => $rec['diagnosis'],
            'secondary_text' => $rec['prescription'],
            'notes' => $rec['notes'],
            'file_path' => $rec['file_path'],
            'file_type' => $rec['file_type']
        ];
    }

    // 4. Sort timeline in descending order (latest event first)
    usort($timeline, function($a, $b) {
        return $b['timestamp'] - $a['timestamp'];
    });

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Health History Timeline</h2>
            <p>A unified chronologically ordered view of your appointments and medical records.</p>
        </div>
    </div>

    <?php if (empty($timeline)): ?>
        <div class="card card--main">
            <div class="card__body">
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <p>No health history entries found in your portal.</p>
                    <a href="book_appointment.php" class="btn btn--primary btn--sm mt-3">Book an Appointment</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Timeline Component -->
        <div class="timeline-wrapper">
            <div class="timeline-line"></div>
            
            <?php foreach ($timeline as $item): ?>
                <div class="timeline-item">
                    <!-- Date Column -->
                    <div class="timeline-item__date">
                        <span class="day"><?php echo date('j', $item['timestamp']); ?></span>
                        <span class="month"><?php echo date('M', $item['timestamp']); ?></span>
                        <span class="year"><?php echo date('Y', $item['timestamp']); ?></span>
                        <span class="time"><?php echo format_time($item['time']); ?></span>
                    </div>

                    <!-- Icon Node -->
                    <div class="timeline-item__icon <?php echo ($item['type'] === 'appointment') ? 'icon-appointment' : 'icon-record'; ?>">
                        <?php if ($item['type'] === 'appointment'): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line></svg>
                        <?php else: ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        <?php endif; ?>
                    </div>

                    <!-- Details Card -->
                    <div class="card timeline-item__card">
                        <div class="card__header pb-2 border-bottom-light">
                            <div>
                                <span class="badge badge--sm badge--type mb-1"><?php echo ucfirst($item['type']); ?></span>
                                <h4 class="timeline-title"><?php echo htmlspecialchars($item['title']); ?></h4>
                            </div>
                            <?php if ($item['type'] === 'appointment'): ?>
                                <span class="badge badge--<?php echo $item['status']; ?>"><?php echo ucfirst($item['status']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card__body pt-3">
                            <div class="practitioner-tag mb-3">
                                <span class="label">Practitioner:</span>
                                <span class="name"><strong><?php echo htmlspecialchars($item['practitioner']); ?></strong> (<?php echo htmlspecialchars($item['specialty']); ?>)</span>
                            </div>

                            <?php if ($item['type'] === 'appointment'): ?>
                                <!-- Appointment Reason / Notes -->
                                <div class="item-detail-block">
                                    <h5 class="text-xs uppercase tracking-wider text-muted">Reason for Appointment</h5>
                                    <p class="mt-1"><?php echo htmlspecialchars($item['primary_text']); ?></p>
                                </div>
                                <?php if (!empty($item['secondary_text'])): ?>
                                    <div class="item-detail-block mt-3">
                                        <h5 class="text-xs uppercase tracking-wider text-muted">Physician Consultation Notes</h5>
                                        <p class="mt-1 text-sm text-dark font-medium"><?php echo htmlspecialchars($item['secondary_text']); ?></p>
                                    </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <!-- Medical Record Details -->
                                <div class="item-detail-block">
                                    <h5 class="text-xs uppercase tracking-wider text-muted">Diagnosis / Description</h5>
                                    <p class="mt-1 font-medium text-dark"><?php echo htmlspecialchars($item['primary_text']); ?></p>
                                </div>
                                <div class="item-detail-block mt-3">
                                    <h5 class="text-xs uppercase tracking-wider text-muted">Prescription Details</h5>
                                    <div class="record-bubble record-bubble--prescription mt-1">
                                        <?php echo nl2br(htmlspecialchars($item['secondary_text'])); ?>
                                    </div>
                                </div>
                                <?php if (!empty($item['notes'])): ?>
                                    <div class="item-detail-block mt-3">
                                        <h5 class="text-xs uppercase tracking-wider text-muted">Notes</h5>
                                        <p class="mt-1 text-sm text-muted"><?php echo htmlspecialchars($item['notes']); ?></p>
                                    </div>
                                <?php endif; ?>

                                <!-- File Attachment Download Link -->
                                <?php if (!empty($item['file_path'])): ?>
                                    <div class="record-attachment mt-3">
                                        <div class="attachment-info">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                            <span class="file-label text-sm"><?php echo strtoupper($item['file_type']); ?> Document</span>
                                        </div>
                                        <a href="../uploads/medical_records/<?php echo urlencode($item['file_path']); ?>" download class="btn btn--outline btn--sm">
                                            Download
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
