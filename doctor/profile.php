<?php
/**
 * Doctor Profile Settings Page
 * Manages personal photo, bio, consultation fee, years of experience, and passwords.
 */

$page_title = "Doctor Profile Settings";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$doctor_id = $_SESSION['user_id'];
$errors_info = [];
$errors_pwd = [];

try {
    // Retrieve integrated user and doctor profile details
    $stmt = $pdo->prepare("
        SELECT u.*, dp.specialization, dp.license_number, dp.bio, dp.years_experience, dp.consultation_fee 
        FROM users u 
        JOIN doctor_profiles dp ON u.id = dp.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch();

    if (!$doctor) {
        die("Doctor profile record not found.");
    }
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// 1. Process Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_info') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $years_experience = filter_input(INPUT_POST, 'years_experience', FILTER_VALIDATE_INT);
    $consultation_fee = filter_input(INPUT_POST, 'consultation_fee', FILTER_VALIDATE_FLOAT);
    $bio = sanitize_input($_POST['bio'] ?? '');
    $photo_file = $_FILES['profile_photo'] ?? null;

    if (empty($full_name)) {
        $errors_info[] = "Full Name is required.";
    }
    if ($years_experience === false || $years_experience < 0) {
        $errors_info[] = "Please enter valid years of experience.";
    }
    if ($consultation_fee === false || $consultation_fee < 0) {
        $errors_info[] = "Please enter a valid consultation fee.";
    }

    // File upload
    $uploaded_filename = $doctor['profile_photo'];
    if ($photo_file && $photo_file['error'] !== UPLOAD_ERR_NO_FILE) {
        $target_dir = __DIR__ . '/../uploads/profile_photos/';
        $allowed = ['jpg', 'png', 'jpeg'];

        $upload_result = handle_file_upload($photo_file, $target_dir, $allowed);
        if ($upload_result['success']) {
            $uploaded_filename = $upload_result['filename'];

            // Delete old photo if it exists
            if (!empty($doctor['profile_photo']) && file_exists($target_dir . $doctor['profile_photo'])) {
                unlink($target_dir . $doctor['profile_photo']);
            }
        } else {
            $errors_info[] = $upload_result['error'];
        }
    }

    if (empty($errors_info)) {
        try {
            $pdo->beginTransaction();

            // Update users table
            $stmt_u = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, profile_photo = ? WHERE id = ?");
            $stmt_u->execute([$full_name, $phone, $uploaded_filename, $doctor_id]);

            // Update doctor_profiles table
            $stmt_dp = $pdo->prepare("UPDATE doctor_profiles SET bio = ?, years_experience = ?, consultation_fee = ? WHERE user_id = ?");
            $stmt_dp->execute([$bio, $years_experience, $consultation_fee, $doctor_id]);

            // Update session params
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_photo'] = $uploaded_filename;

            $pdo->commit();
            set_flash_message("success", "Profile settings saved successfully!");
            header("Location: profile.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors_info[] = "Profile update failed: " . $e->getMessage();
        }
    }
}

// 2. Process Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password)) {
        $errors_pwd[] = "Current password is required.";
    }
    if (strlen($new_password) < 12) {
        $errors_pwd[] = "New password must be at least 12 characters.";
    }
    if ($new_password !== $confirm_password) {
        $errors_pwd[] = "Passwords do not match.";
    }

    if (empty($errors_pwd)) {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$doctor_id]);
            $hash = $stmt->fetchColumn();

            if (password_verify($current_password, $hash)) {
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt_up = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt_up->execute([$new_hash, $doctor_id]);

                set_flash_message("success", "Password updated successfully!");
                header("Location: profile.php");
                exit();
            } else {
                $errors_pwd[] = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $errors_pwd[] = "Password update failed: " . $e->getMessage();
        }
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Profile Settings</h2>
            <p>Manage your professional biography, practice details, fee structure, and security credentials.</p>
        </div>
    </div>

    <div class="profile-grid-layout">
        <!-- Professional & Personal Info Card -->
        <div class="card card--main">
            <div class="card__header">
                <h3>Practice Profile Information</h3>
            </div>
            <div class="card__body">
                <?php if (!empty($errors_info)): ?>
                    <div class="alert alert--danger">
                        <ul>
                            <?php foreach ($errors_info as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="profile.php" method="POST" enctype="multipart/form-data" class="profile-form" id="doctorProfileForm">
                    <?php csrf_input(); ?>
                    <input type="hidden" name="action" value="update_info">

                    <!-- Avatar upload -->
                    <div class="profile-avatar-upload">
                        <div class="avatar-preview">
                            <img src="<?php echo $doctor['profile_photo'] ? '../uploads/profile_photos/' . $doctor['profile_photo'] : '../assets/images/default-avatar.png'; ?>" id="avatarPreviewImage" alt="Doctor Photo">
                        </div>
                        <div class="avatar-inputs">
                            <label for="profile_photo" class="btn btn--outline btn--sm cursor-pointer">Choose Photo</label>
                            <input type="file" name="profile_photo" id="profile_photo" class="display-none" accept=".png,.jpg,.jpeg">
                            <span class="text-xs text-muted block mt-1">Recommended size: 150x150px. JPG or PNG only. Max 5MB.</span>
                        </div>
                    </div>

                    <!-- Read Only Professional Fields -->
                    <div class="form-row">
                        <div class="form-group flex-grow-1">
                            <label>Email Address (Account ID)</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($doctor['email']); ?>" readonly disabled>
                        </div>
                        <div class="form-group flex-grow-1">
                            <label>Medical Specialization</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($doctor['specialization']); ?>" readonly disabled>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group flex-grow-1">
                            <label>Medical License Number</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($doctor['license_number']); ?>" readonly disabled>
                        </div>
                        <div class="form-group flex-grow-1">
                            <label for="full_name">Full Name</label>
                            <input type="text" name="full_name" id="full_name" class="form-control" value="<?php echo htmlspecialchars($doctor['full_name']); ?>" required>
                            <div class="error-msg" id="full_name-error"></div>
                        </div>
                    </div>

                    <!-- Contact & Experience -->
                    <div class="form-row">
                        <div class="form-group flex-grow-1">
                            <label for="phone">Phone Number</label>
                            <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($doctor['phone'] ?? ''); ?>">
                            <div class="error-msg" id="phone-error"></div>
                        </div>
                        <div class="form-group flex-grow-1">
                            <label for="years_experience">Years of Experience</label>
                            <input type="number" name="years_experience" id="years_experience" class="form-control" min="0" value="<?php echo (int)$doctor['years_experience']; ?>" required>
                            <div class="error-msg" id="years_experience-error"></div>
                        </div>
                    </div>

                    <!-- Fee -->
                    <div class="form-group">
                        <label for="consultation_fee">Consultation Fee ($)</label>
                        <input type="number" name="consultation_fee" id="consultation_fee" step="0.01" min="0" class="form-control" value="<?php echo (float)$doctor['consultation_fee']; ?>" required>
                        <div class="error-msg" id="consultation_fee-error"></div>
                    </div>

                    <!-- Bio -->
                    <div class="form-group">
                        <label for="bio">Doctor Biography</label>
                        <textarea name="bio" id="bio" rows="4" class="form-control" required><?php echo htmlspecialchars($doctor['bio'] ?? ''); ?></textarea>
                        <div class="error-msg" id="bio-error"></div>
                    </div>

                    <button type="submit" class="btn btn--primary mt-3">Save Profile Details</button>
                </form>
            </div>
        </div>

        <!-- Password Change Card -->
        <div class="card card--side">
            <div class="card__header">
                <h3>Change Password</h3>
            </div>
            <div class="card__body">
                <?php if (!empty($errors_pwd)): ?>
                    <div class="alert alert--danger">
                        <ul>
                            <?php foreach ($errors_pwd as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="profile.php" method="POST" class="profile-form" id="profilePasswordForm">
                    <?php csrf_input(); ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="form-control" required>
                        <div class="error-msg" id="current_password-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="At least 12 characters" required>
                        <div class="error-msg" id="new_password-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                        <div class="error-msg" id="confirm_password-error"></div>
                    </div>

                    <button type="submit" class="btn btn--primary mt-3">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fileInput = document.getElementById('profile_photo');
        const previewImg = document.getElementById('avatarPreviewImage');

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewImg.src = e.target.result;
                };
                reader.readAsDataURL(fileInput.files[0]);
            }
        });
    });
</script>
