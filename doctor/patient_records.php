<?php
/**
 * Doctor authored Patient Records Log
 * Lists and filters all medical records, diagnoses, and prescriptions written by the doctor.
 */

$page_title = "Patient Records History";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];
$search_query = sanitize_input($_GET['search'] ?? '');

try {
    // Select records written by this doctor
    $sql = "
        SELECT mr.*, u.full_name AS patient_name, u.profile_photo AS patient_photo, u.phone AS patient_phone
        FROM medical_records mr 
        JOIN users u ON mr.patient_id = u.id 
        WHERE mr.doctor_id = ?
    ";
    $params = [$doctor_id];

    if ($search_query !== '') {
        $sql .= " AND u.full_name LIKE ?";
        $params[] = "%" . $search_query . "%";
    }

    $sql .= " ORDER BY mr.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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
            <h2>Patient Records Archive</h2>
            <p>Review and search medical chart records and prescription files you have created.</p>
        </div>
    </div>

    <!-- Search Form -->
    <div class="filters-card mb-4">
        <form action="patient_records.php" method="GET" class="filters-card__form">
            <div class="form-group mb-0 flex-grow-1">
                <label for="search">Filter by Patient Name</label>
                <div class="search-input-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Type patient's name..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
            </div>
            <div class="form-actions-inline">
                <button type="submit" class="btn btn--primary">Filter Records</button>
                <?php if ($search_query !== ''): ?>
                    <a href="patient_records.php" class="btn btn--outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Records List -->
    <?php if (empty($records)): ?>
        <div class="card card--main">
            <div class="card__body">
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    <p>No logged patient records found.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="records-grid-layout">
            <?php foreach ($records as $rec): ?>
                <div class="card card--record-item">
                    <div class="card__header card--record-item__header">
                        <div class="practitioner-info">
                            <img src="<?php echo $rec['patient_photo'] ? '../uploads/profile_photos/' . $rec['patient_photo'] : '../assets/images/default-avatar.png'; ?>" alt="Patient" class="avatar-sm">
                            <div>
                                <h4><?php echo htmlspecialchars($rec['patient_name']); ?></h4>
                                <span class="specialty">Contact: <?php echo htmlspecialchars($rec['patient_phone'] ?: 'N/A'); ?></span>
                            </div>
                        </div>
                        <span class="record-date"><?php echo format_date($rec['created_at']); ?></span>
                    </div>

                    <div class="card__body card--record-item__body">
                        <!-- Diagnosis -->
                        <div class="record-section">
                            <h5>Diagnosis Findings</h5>
                            <div class="record-bubble record-bubble--diagnosis">
                                <?php echo nl2br(htmlspecialchars($rec['diagnosis'])); ?>
                            </div>
                        </div>

                        <!-- Prescription -->
                        <div class="record-section">
                            <h5>Prescribed Medications</h5>
                            <div class="record-bubble record-bubble--prescription">
                                <?php echo nl2br(htmlspecialchars($rec['prescription'])); ?>
                            </div>
                        </div>

                        <!-- Notes -->
                        <?php if (!empty($rec['notes'])): ?>
                            <div class="record-section">
                                <h5>Follow-up Recommendations</h5>
                                <p class="text-sm text-muted"><?php echo nl2br(htmlspecialchars($rec['notes'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- File Attachments -->
                        <?php if (!empty($rec['file_path'])): ?>
                            <div class="record-attachment mt-3">
                                <div class="attachment-info">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                    <div>
                                        <span class="file-label">Clinic Attachment</span>
                                        <span class="file-meta text-xs"><?php echo strtoupper($rec['file_type']); ?> Document</span>
                                    </div>
                                </div>
                                <a href="../uploads/medical_records/<?php echo urlencode($rec['file_path']); ?>" download class="btn btn--outline btn--sm">
                                    Download File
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
