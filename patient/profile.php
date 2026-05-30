<?php
/**
 * Patient Profile Settings Page
 * Allows editing user details, uploading profile photo, and changing passwords.
 */

$page_title = "My Profile Settings";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_id = $_SESSION['user_id'];
$errors_info = [];
$errors_pwd = [];
$success_info = "";
$success_pwd = "";

try {
    // Fetch user details
    $user = get_user_by_id($pdo, $patient_id);
    if (!$user) {
        die("User record not found.");
    }
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// 1. Process Profile Info Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_info') {
    // Verify CSRF
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $photo_file = $_FILES['profile_photo'] ?? null;

    if (empty($full_name)) {
        $errors_info[] = "Full Name is required.";
    }

    // Process photo file upload if provided
    $uploaded_filename = $user['profile_photo'];
    if ($photo_file && $photo_file['error'] !== UPLOAD_ERR_NO_FILE) {
        $target_dir = __DIR__ . '/../uploads/profile_photos/';
        $allowed = ['jpg', 'png', 'jpeg'];
        
        $upload_result = handle_file_upload($photo_file, $target_dir, $allowed);
        if ($upload_result['success']) {
            $uploaded_filename = $upload_result['filename'];
            
            // Delete old photo if it exists and isn't a default
            if (!empty($user['profile_photo']) && file_exists($target_dir . $user['profile_photo'])) {
                unlink($target_dir . $user['profile_photo']);
            }
        } else {
            $errors_info[] = $upload_result['error'];
        }
    }

    if (empty($errors_info)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, profile_photo = ? WHERE id = ?");
            $stmt->execute([$full_name, $phone, $uploaded_filename, $patient_id]);

            // Update session cache so header updates immediately
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_photo'] = $uploaded_filename;

            set_flash_message("success", "Profile details updated successfully!");
            header("Location: profile.php");
            exit();
        } catch (PDOException $e) {
            $errors_info[] = "Update failed: " . $e->getMessage();
        }
    }
}

// 2. Process Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    // Verify CSRF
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
        $errors_pwd[] = "New password must be at least 12 characters long.";
    }
    if ($new_password !== $confirm_password) {
        $errors_pwd[] = "New passwords do not match.";
    }

    if (empty($errors_pwd)) {
        try {
            // Verify current password against DB hash
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$patient_id]);
            $hash = $stmt->fetchColumn();

            if (password_verify($current_password, $hash)) {
                // Update password with BCRYPT
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt_up = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt_up->execute([$new_hash, $patient_id]);

                set_flash_message("success", "Password updated successfully!");
                header("Location: profile.php");
                exit();
            } else {
                $errors_pwd[] = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $errors_pwd[] = "Database error: " . $e->getMessage();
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
            <p>Update your personal details, profile picture, and account password.</p>
        </div>
    </div>

    <div class="profile-grid-layout">
        <!-- Profile Info Card -->
        <div class="card card--main">
            <div class="card__header">
                <h3>Personal Information</h3>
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

                <form action="profile.php" method="POST" enctype="multipart/form-data" class="profile-form" id="profileInfoForm">
                    <?php csrf_input(); ?>
                    <input type="hidden" name="action" value="update_info">

                    <!-- Avatar Upload Area -->
                    <div class="profile-avatar-upload">
                        <div class="avatar-preview">
                            <img src="<?php echo $user['profile_photo'] ? '../uploads/profile_photos/' . $user['profile_photo'] : '../assets/images/default-avatar.png'; ?>" id="avatarPreviewImage" alt="Profile Photo">
                        </div>
                        <div class="avatar-inputs">
                            <label for="profile_photo" class="btn btn--outline btn--sm cursor-pointer">Choose Photo</label>
                            <input type="file" name="profile_photo" id="profile_photo" class="display-none" accept=".png,.jpg,.jpeg">
                            <span class="text-xs text-muted block mt-1">Recommended size: 150x150px. JPG or PNG only. Max 5MB.</span>
                        </div>
                    </div>

                    <!-- Email Field (Read Only) -->
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled>
                        <small class="form-text text-muted">Email address cannot be changed. Contact administrator for alterations.</small>
                    </div>

                    <!-- Full Name -->
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        <div class="error-msg" id="full_name-error"></div>
                    </div>

                    <!-- Phone -->
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        <div class="error-msg" id="phone-error"></div>
                    </div>

                    <button type="submit" class="btn btn--primary mt-3">Save Changes</button>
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

                    <!-- Current Password -->
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="form-control" required>
                        <div class="error-msg" id="current_password-error"></div>
                    </div>

                    <!-- New Password -->
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="At least 12 characters" required>
                        <div class="error-msg" id="new_password-error"></div>
                    </div>

                    <!-- Confirm New Password -->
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
