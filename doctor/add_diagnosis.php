<?php
/**
 * Doctor Log Diagnosis Page
 * Complete consultations by recording diagnoses, prescriptions, notes, and attachments.
 */

$page_title = "Log Diagnosis & Prescription";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];
$appointment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$appointment_id) {
    set_flash_message("error", "Invalid appointment selected.");
    header("Location: my_appointments.php");
    exit();
}

try {
    // Retrieve appointment info and verify doctor ownership
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name AS patient_name 
        FROM appointments a 
        JOIN users p ON a.patient_id = p.id 
        WHERE a.id = ? AND a.doctor_id = ? AND a.status IN ('confirmed', 'completed')
    ");
    $stmt->execute([$appointment_id, $doctor_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        set_flash_message("error", "Appointment not found or not eligible for diagnosis logs.");
        header("Location: my_appointments.php");
        exit();
    }

    // Check if a record already exists for this appointment
    $stmt_check = $pdo->prepare("SELECT id FROM medical_records WHERE appointment_id = ?");
    $stmt_check->execute([$appointment_id]);
    $existing_record = $stmt_check->fetch();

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

    $diagnosis = sanitize_input($_POST['diagnosis'] ?? '');
    $prescription = sanitize_input($_POST['prescription'] ?? '');
    $notes = sanitize_input($_POST['notes'] ?? '');
    $file = $_FILES['medical_file'] ?? null;

    if (empty($diagnosis)) {
        $errors[] = "Please provide a diagnosis.";
    }
    if (empty($prescription)) {
        $errors[] = "Please provide prescription details.";
    }

    if (empty($errors)) {
        $uploaded_filename = null;
        $file_type = null;
        $target_dir = __DIR__ . '/../uploads/medical_records/';

        // Handle file upload if present
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $allowed = ['pdf', 'jpg', 'png', 'jpeg'];
            $upload_result = handle_file_upload($file, $target_dir, $allowed);
            if ($upload_result['success']) {
                $uploaded_filename = $upload_result['filename'];
                $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            } else {
                $errors[] = $upload_result['error'];
            }
        }

        // Execute transactions if no errors
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                if ($existing_record) {
                    // Update existing record
                    $stmt_mr = $pdo->prepare("
                        UPDATE medical_records 
                        SET diagnosis = ?, prescription = ?, notes = ?, file_path = COALESCE(?, file_path), file_type = COALESCE(?, file_type) 
                        WHERE appointment_id = ?
                    ");
                    $stmt_mr->execute([$diagnosis, $prescription, $notes, $uploaded_filename, $file_type, $appointment_id]);
                } else {
                    // Insert new medical record
                    $stmt_mr = $pdo->prepare("
                        INSERT INTO medical_records (patient_id, doctor_id, appointment_id, diagnosis, prescription, notes, file_path, file_type) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt_mr->execute([
                        $appointment['patient_id'],
                        $doctor_id,
                        $appointment_id,
                        $diagnosis,
                        $prescription,
                        $notes,
                        $uploaded_filename,
                        $file_type
                    ]);
                }

                // Update appointment status to 'completed'
                $stmt_app = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
                $stmt_app->execute([$appointment_id]);

                // Create Notification for the Patient
                $doctor_name = $_SESSION['user_name'];
                $formatted_dt = format_date($appointment['appointment_date']);
                $message = "Dr. " . htmlspecialchars($doctor_name) . " logged a diagnosis and prescription chart for your consultation on " . htmlspecialchars($formatted_dt) . ".";
                insert_notification($pdo, $appointment['patient_id'], $message, 'diagnosis_logged');

                $pdo->commit();
                set_flash_message("success", "Medical record and prescription logged successfully. Appointment closed.");
                header("Location: my_appointments.php");
                exit();

            } catch (Exception $e) {
                $pdo->rollBack();
                // Clean up file if uploaded but DB crashed
                if ($uploaded_filename && file_exists($target_dir . $uploaded_filename)) {
                    unlink($target_dir . $uploaded_filename);
                }
                $errors[] = "Operation failed: " . $e->getMessage();
            }
        }
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Add Medical Record Chart</h2>
            <p>Log clinical outcomes, write prescriptions, and append scan attachments for <strong><?php echo htmlspecialchars($appointment['patient_name']); ?></strong>.</p>
        </div>
        <div class="page-header__cta">
            <a href="appointment_detail.php?id=<?php echo $appointment_id; ?>" class="btn btn--outline">View Patient Details</a>
        </div>
    </div>

    <div class="card card--main max-width-700">
        <div class="card__body">
            <!-- Appointment context box -->
            <div class="current-appointment-box mb-4">
                <span class="text-xs uppercase tracking-wider text-muted">Consultation Details:</span>
                <div class="schedule-meta mt-1">
                    <span><strong>Patient:</strong> <?php echo htmlspecialchars($appointment['patient_name']); ?></span>
                    <span><strong>Date:</strong> <?php echo format_date($appointment['appointment_date']); ?></span>
                    <span><strong>Time:</strong> <?php echo format_time($appointment['appointment_time']); ?></span>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert--danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="add_diagnosis.php?id=<?php echo $appointment_id; ?>" method="POST" enctype="multipart/form-data" class="diagnosis-form" id="diagnosisForm">
                <?php csrf_input(); ?>

                <!-- Diagnosis Field -->
                <div class="form-group">
                    <label for="diagnosis">Medical Diagnosis / Finding</label>
                    <textarea name="diagnosis" id="diagnosis" rows="4" class="form-control" placeholder="Provide clinical diagnosis finding summary..." required><?php echo isset($_POST['diagnosis']) ? htmlspecialchars($_POST['diagnosis']) : ''; ?></textarea>
                    <div class="error-msg" id="diagnosis-error"></div>
                </div>

                <!-- Prescription Field -->
                <div class="form-group">
                    <label for="prescription">Prescription / Medication Instructions</label>
                    <textarea name="prescription" id="prescription" rows="5" class="form-control" placeholder="e.g. Paracetamol 500mg - 3 times daily for 5 days.&#10;Amoxicillin 250mg - 2 times daily for 7 days." required><?php echo isset($_POST['prescription']) ? htmlspecialchars($_POST['prescription']) : ''; ?></textarea>
                    <small class="form-text text-muted">Include drug name, dosage, frequency, and duration line-by-line.</small>
                    <div class="error-msg" id="prescription-error"></div>
                </div>

                <!-- Notes Field -->
                <div class="form-group">
                    <label for="notes">Clinical Notes / Recommendations (Optional)</label>
                    <textarea name="notes" id="notes" rows="3" class="form-control" placeholder="Dietary restrictions, referral checkups, exercise stress tests..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                </div>

                <!-- Document Attachment (Optional) -->
                <div class="form-group">
                    <label for="medical_file">Add Scan / Laboratory Report Attachment (Optional)</label>
                    <div class="file-drop-area">
                        <input type="file" name="medical_file" id="medical_file" class="file-input" accept=".pdf,.png,.jpg,.jpeg">
                        <div class="file-dummy">
                            <span class="file-dummy__icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            </span>
                            <span class="file-dummy__message">Click here to attach a file</span>
                            <span class="file-dummy__name" id="fileNameDisplay" style="display: none;"></span>
                        </div>
                    </div>
                    <small class="form-text text-muted">Supported formats: PDF, PNG, JPG, JPEG. Max size: 5MB.</small>
                </div>

                <div class="form-actions mt-4">
                    <a href="my_appointments.php" class="btn btn--outline">Cancel</a>
                    <button type="submit" class="btn btn--primary">Log Record & Complete Visit</button>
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
