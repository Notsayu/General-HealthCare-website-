<?php
/**
 * Patient Medical Records Archive
 * Displays diagnoses, prescriptions, and notes compiled by medical practitioners.
 */

$page_title = "My Medical Records";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];

try {
    // Fetch all medical records compiled by doctors for this patient
    $stmt = $pdo->prepare("
        SELECT mr.*, u.full_name AS doctor_name, dp.specialization 
        FROM medical_records mr 
        JOIN users u ON mr.doctor_id = u.id 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE mr.patient_id = ? 
        ORDER BY mr.created_at DESC
    ");
    $stmt->execute([$patient_id]);
    $records = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Medical Records & Prescriptions</h2>
            <p>Access diagnoses, clinical prescriptions, and files uploaded by your doctors.</p>
        </div>
        <div class="page-header__cta">
            <a href="upload_record.php" class="btn btn--outline">Upload Personal Document</a>
        </div>
    </div>

    <?php if (empty($records)): ?>
        <div class="card card--main">
            <div class="card__body">
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    <p>No medical records have been added for you yet.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="records-grid-layout">
            <?php foreach ($records as $rec): ?>
                <div class="card card--record-item">
                    <div class="card__header card--record-item__header">
                        <div class="practitioner-info">
                            <span class="avatar-fallback"><?php echo substr($rec['doctor_name'], 4, 1); ?></span>
                            <div>
                                <h4><?php echo htmlspecialchars($rec['doctor_name']); ?></h4>
                                <span class="specialty"><?php echo htmlspecialchars($rec['specialization']); ?></span>
                            </div>
                        </div>
                        <span class="record-date"><?php echo format_date($rec['created_at']); ?></span>
                    </div>
                    
                    <div class="card__body card--record-item__body">
                        <!-- Diagnosis Section -->
                        <div class="record-section">
                            <h5>Diagnosis</h5>
                            <div class="record-bubble record-bubble--diagnosis">
                                <?php echo nl2br(htmlspecialchars($rec['diagnosis'])); ?>
                            </div>
                        </div>

                        <!-- Prescription Section -->
                        <div class="record-section">
                            <h5>Prescribed Medications</h5>
                            <div class="record-bubble record-bubble--prescription">
                                <?php echo nl2br(htmlspecialchars($rec['prescription'])); ?>
                            </div>
                        </div>

                        <!-- Notes Section -->
                        <?php if (!empty($rec['notes'])): ?>
                            <div class="record-section">
                                <h5>Clinical Notes</h5>
                                <p class="text-sm text-muted"><?php echo nl2br(htmlspecialchars($rec['notes'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- File Attachments -->
                        <?php if (!empty($rec['file_path'])): ?>
                            <div class="record-attachment mt-3">
                                <div class="attachment-info">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                    <div>
                                        <span class="file-label">Medical Attachment</span>
                                        <span class="file-meta text-xs"><?php echo strtoupper($rec['file_type']); ?> Document</span>
                                    </div>
                                </div>
                                <a href="../uploads/medical_records/<?php echo urlencode($rec['file_path']); ?>" download class="btn btn--outline btn--sm" aria-label="Download document">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                    Download
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
