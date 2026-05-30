<?php
/**
 * Admin Medical Records Audit Panel
 * Displays all medical records with options to view summaries or administratively delete logs/files.
 */

$page_title = "Manage Medical Records";
$extra_css = ["dashboard.css", "admin.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

// Process Administrative Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $delete_id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);

    try {
        // Fetch file path to delete from disk
        $stmt_file = $pdo->prepare("SELECT file_path, patient_id, diagnosis FROM medical_records WHERE id = ?");
        $stmt_file->execute([$delete_id]);
        $record = $stmt_file->fetch();

        if ($record) {
            // Delete actual file from disk
            if (!empty($record['file_path'])) {
                $target_file = __DIR__ . '/../uploads/medical_records/' . $record['file_path'];
                if (file_exists($target_file)) {
                    unlink($target_file);
                }
            }

            // Delete database record
            $stmt_del = $pdo->prepare("DELETE FROM medical_records WHERE id = ?");
            $stmt_del->execute([$delete_id]);

            // Notify patient of administrative removal
            $msg = "A medical record ('" . htmlspecialchars($record['diagnosis']) . "') has been administratively removed from your profile.";
            insert_notification($pdo, $record['patient_id'], $msg, 'record_admin_deleted');

            set_flash_message("success", "Medical record #{$delete_id} has been permanently deleted.");
        } else {
            set_flash_message("error", "Medical record not found.");
        }
    } catch (PDOException $e) {
        set_flash_message("error", "Failed to delete medical record: " . $e->getMessage());
    }

    header("Location: manage_records.php");
    exit();
}

// Fetch search queries
$search_query = sanitize_input($_GET['search'] ?? '');

try {
    $sql = "
        SELECT mr.*, p.full_name AS patient_name, d.full_name AS doctor_name, dp.specialization 
        FROM medical_records mr 
        JOIN users p ON mr.patient_id = p.id 
        LEFT JOIN users d ON mr.doctor_id = d.id 
        LEFT JOIN doctor_profiles dp ON d.id = dp.user_id 
        WHERE 1=1
    ";
    $params = [];

    if ($search_query !== '') {
        $sql .= " AND (p.full_name LIKE ? OR d.full_name LIKE ? OR mr.diagnosis LIKE ?)";
        $params[] = "%" . $search_query . "%";
        $params[] = "%" . $search_query . "%";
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
            <h2>Medical Records Audit Panel</h2>
            <p>Review diagnosis results, prescription instructions, and delete records or scan attachments if necessary.</p>
        </div>
    </div>

    <!-- Search Filters -->
    <div class="filters-card mb-4">
        <form action="manage_records.php" method="GET" class="filters-card__form">
            <div class="form-group mb-0 flex-grow-1">
                <label for="search">Search Records</label>
                <div class="search-input-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by patient, doctor, diagnosis..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
            </div>
            <div class="form-actions-inline">
                <button type="submit" class="btn btn--primary">Filter Logs</button>
                <?php if ($search_query !== ''): ?>
                    <a href="manage_records.php" class="btn btn--outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Records Listings -->
    <?php if (empty($records)): ?>
        <div class="card card--main">
            <div class="card__body">
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                    <p>No medical records found matching your filters.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="records-grid-layout">
            <?php foreach ($records as $rec): ?>
                <div class="card card--record-item">
                    <div class="card__header card--record-item__header">
                        <div class="practitioner-info">
                            <div>
                                <span class="text-xs text-muted uppercase">Patient:</span>
                                <h4 class="text-md"><?php echo htmlspecialchars($rec['patient_name']); ?></h4>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="record-date font-semibold block text-xs"><?php echo format_date($rec['created_at']); ?></span>
                            <span class="text-xs text-muted">Author: <?php echo $rec['doctor_name'] ? "Dr. " . htmlspecialchars($rec['doctor_name']) : "Self-Uploaded"; ?></span>
                        </div>
                    </div>

                    <div class="card__body card--record-item__body">
                        <!-- Diagnosis Findings -->
                        <div class="record-section">
                            <h5>Diagnosis Findings</h5>
                            <div class="record-bubble record-bubble--diagnosis">
                                <?php echo nl2br(htmlspecialchars($rec['diagnosis'])); ?>
                            </div>
                        </div>

                        <!-- Prescription Findings -->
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
                                        <span class="file-label">Archive File</span>
                                        <span class="file-meta text-xs"><?php echo strtoupper($rec['file_type']); ?> Document</span>
                                    </div>
                                </div>
                                <a href="../uploads/medical_records/<?php echo urlencode($rec['file_path']); ?>" download class="btn btn--outline btn--sm">
                                    Download Attachment
                                </a>
                            </div>
                        <?php endif; ?>

                        <div class="record-audit-footer mt-4 pt-3 border-top-light text-right">
                            <button type="button" class="btn btn--outline btn--danger btn--sm admin-delete-btn" data-id="<?php echo $rec['id']; ?>">Delete Record</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Forms & scripts -->
<form action="manage_records.php" method="POST" id="adminDeleteForm" class="display-none">
    <?php csrf_input(); ?>
    <input type="hidden" name="delete_id" id="adminDeleteId" value="">
</form>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const deleteButtons = document.querySelectorAll('.admin-delete-btn');
        const form = document.getElementById('adminDeleteForm');
        const idInput = document.getElementById('adminDeleteId');

        deleteButtons.forEach(button => {
            button.addEventListener('click', () => {
                const id = button.dataset.id;
                
                openConfirmModal(
                    "Delete Medical Record",
                    `Are you sure you want to permanently delete medical record #${id} and its associated file attachment from the server? This action is IRREVERSIBLE.`,
                    () => {
                        idInput.value = id;
                        form.submit();
                    }
                );
            });
        });
    });
</script>
