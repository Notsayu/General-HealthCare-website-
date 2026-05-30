<?php
/**
 * Patient Document Upload Page
 * Allows patients to upload medical files (PDFs, JPGs, PNGs) and log them in medical_records.
 */

$page_title = "Upload Medical Record";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];

try {
    // Fetch doctors for optional association dropdown
    $stmt_docs = $pdo->query("
        SELECT u.id, u.full_name, dp.specialization 
        FROM users u 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE u.role = 'doctor' 
        ORDER BY u.full_name ASC
    ");
    $doctors = $stmt_docs->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!csrf_verify($csrf_token)) {
        die("CSRF validation failed.");
    }

    $description = sanitize_input($_POST['description'] ?? '');
    $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT) ?: null;
    $notes = sanitize_input($_POST['notes'] ?? '');
    $file = $_FILES['medical_file'] ?? null;

    if (empty($description)) {
        $errors[] = "Please provide a description or title for the document.";
    }

    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Please select a file to upload.";
    }

    if (empty($errors)) {
        // Upload destination directory
        $target_dir = __DIR__ . '/../uploads/medical_records/';
        
        // Allowed file types
        $allowed = ['pdf', 'jpg', 'png', 'jpeg'];
        
        $upload_result = handle_file_upload($file, $target_dir, $allowed);

        if ($upload_result['success']) {
            $filename = $upload_result['filename'];
            $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            try {
                // Record in medical_records
                $stmt = $pdo->prepare("
                    INSERT INTO medical_records (patient_id, doctor_id, appointment_id, diagnosis, prescription, notes, file_path, file_type) 
                    VALUES (?, ?, NULL, ?, ?, ?, ?, ?)
                ");
                
                $diagnosis = "Self-Uploaded: " . $description;
                $prescription = "N/A - Self-uploaded archive file.";
                
                $stmt->execute([
                    $patient_id,
                    $doctor_id, // Nullable
                    $diagnosis,
                    $prescription,
                    $notes,
                    $filename,
                    $file_type
                ]);

                // If linked to a doctor, notify them
                if ($doctor_id) {
                    $patient_name = $_SESSION['user_name'];
                    $message = "Patient " . htmlspecialchars($patient_name) . " uploaded a medical document associated with your care: " . htmlspecialchars($description) . ".";
                    insert_notification($pdo, $doctor_id, $message, 'document_upload');
                }

                set_flash_message("success", "Medical document uploaded and archived successfully!");
                header("Location: medical_records.php");
                exit();

            } catch (PDOException $e) {
                // Remove the uploaded file if database insert failed to keep folder clean
                if (file_exists($target_dir . $filename)) {
                    unlink($target_dir . $filename);
                }
                $errors[] = "Failed to log upload in database: " . $e->getMessage();
            }
        } else {
            $errors[] = $upload_result['error'];
        }
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Upload Medical Document</h2>
            <p>Upload files (laboratory results, scan reports, immunization records) to your history.</p>
        </div>
    </div>

    <div class="card card--main max-width-600">
        <div class="card__body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert--danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="upload_record.php" method="POST" enctype="multipart/form-data" id="uploadForm" class="upload-form">
                <?php csrf_input(); ?>

                <!-- Document Description -->
                <div class="form-group">
                    <label for="description">Document Title / Label</label>
                    <input type="text" name="description" id="description" class="form-control" placeholder="e.g. Blood Test Report, Chest X-Ray" value="<?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?>" required>
                    <small class="form-text text-muted">Provide a short descriptive name for this document.</small>
                    <div class="error-msg" id="description-error"></div>
                </div>

                <!-- Associate Doctor (Optional) -->
                <div class="form-group">
                    <label for="doctor_id">Associate with Doctor (Optional)</label>
                    <select name="doctor_id" id="doctor_id" class="form-control">
                        <option value="">-- No Association --</option>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?php echo $doc['id']; ?>" <?php echo (isset($_POST['doctor_id']) && (int)$_POST['doctor_id'] === $doc['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($doc['full_name']) . " (" . htmlspecialchars($doc['specialization']) . ")"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">If selected, the doctor will be notified and can view this document.</small>
                </div>

                <!-- Notes -->
                <div class="form-group">
                    <label for="notes">Additional Notes</label>
                    <textarea name="notes" id="notes" rows="3" class="form-control" placeholder="Write any specific notes or dates related to this document..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                </div>

                <!-- File Field -->
                <div class="form-group">
                    <label for="medical_file">Select File</label>
                    <div class="file-drop-area">
                        <input type="file" name="medical_file" id="medical_file" class="file-input" accept=".pdf,.png,.jpg,.jpeg" required>
                        <div class="file-dummy">
                            <span class="file-dummy__icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            </span>
                            <span class="file-dummy__message">Click here to choose a file</span>
                            <span class="file-dummy__name" id="fileNameDisplay" style="display: none;"></span>
                        </div>
                    </div>
                    <small class="form-text text-muted">Supported formats: PDF, PNG, JPG, JPEG. Max size: 5MB.</small>
                    <div class="error-msg" id="medical_file-error"></div>
                </div>

                <div class="form-actions mt-4">
                    <a href="medical_records.php" class="btn btn--outline">Cancel</a>
                    <button type="submit" class="btn btn--primary">Upload Document</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fileInput = document.getElementById('medical_file');
        const nameDisplay = document.getElementById('fileNameDisplay');
        const messageDisplay = document.querySelector('.file-dummy__message');
        const iconDisplay = document.querySelector('.file-dummy__icon');

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                nameDisplay.textContent = file.name + " (" + (file.size / (1024 * 1024)).toFixed(2) + " MB)";
                nameDisplay.style.display = 'block';
                messageDisplay.style.display = 'none';
                iconDisplay.style.color = 'var(--success-color)';
            } else {
                nameDisplay.style.display = 'none';
                messageDisplay.style.display = 'block';
                iconDisplay.style.color = '';
            }
        });
    });
</script>
