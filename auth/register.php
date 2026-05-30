<?php
/**
 * User Registration Page
 * Single interface for registering Patients and Doctors.
 */

$page_title = "Create an Account";
$extra_css = ["auth.css"];

require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'];
    header("Location: ../$role/dashboard.php");
    exit();
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!csrf_verify($csrf_token)) {
        die("CSRF validation failed.");
    }

    // Sanitize input
    $role = sanitize_input($_POST['role'] ?? '');
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone_input = sanitize_input($_POST['phone'] ?? '');
    if (strpos($phone_input, '0') === 0) {
        $phone_input = substr($phone_input, 1);
    }
    $phone = '+251' . $phone_input;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate fields
    if (empty($role) || !in_array($role, ['patient', 'doctor'])) {
        $errors[] = "Please select a valid account type.";
    }
    if (empty($full_name)) {
        $errors[] = "Full Name is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match("/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/", $email)) {
        $errors[] = "A valid email address is required.";
    }
    if (!preg_match("/^\+2519\d{8}$/", $phone)) {
        $errors[] = "Phone number must be a valid Ethiopian number (9 digits following +251).";
    }
    if (strlen($password) < 12 || !preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{12,}$/", $password)) {
        $errors[] = "Password must be at least 12 characters, with uppercase, lowercase, and special characters.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Doctor specific validation
    $specialization = "";
    $license_number = "";
    $bio = "";
    if ($role === 'doctor') {
        $specialization = sanitize_input($_POST['specialization'] ?? '');
        $license_number = sanitize_input($_POST['license_number'] ?? '');
        $bio = sanitize_input($_POST['bio'] ?? '');

        if (empty($specialization)) {
            $errors[] = "Medical specialization is required for Doctors.";
        }
        if (empty($license_number)) {
            $errors[] = "Professional license number is required for Doctors.";
        }
    }

    // Check if email already exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "This email is already registered.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // Register user using SQL Transactions
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert User
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password_hash, role, phone, profile_photo) 
                VALUES (?, ?, ?, ?, ?, NULL)
            ");
            $stmt->execute([$full_name, $email, $password_hash, $role, $phone]);
            $new_user_id = $pdo->lastInsertId();

            // Insert Doctor Profile if role is doctor
            if ($role === 'doctor') {
                $stmt = $pdo->prepare("
                    INSERT INTO doctor_profiles (user_id, specialization, license_number, bio, years_experience, consultation_fee, available_days) 
                    VALUES (?, ?, ?, ?, 0, 0.00, '')
                ");
                $stmt->execute([$new_user_id, $specialization, $license_number, $bio]);

                // Create default availability entries for the doctor (disabled by default)
                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                $avail_stmt = $pdo->prepare("
                    INSERT INTO availability (doctor_id, day_of_week, start_time, end_time, is_available) 
                    VALUES (?, ?, '09:00:00', '17:00:00', 0)
                ");
                foreach ($days as $day) {
                    $avail_stmt->execute([$new_user_id, $day]);
                }
            }

            $pdo->commit();
            set_flash_message("success", "Registration successful! You can now log in.");
            header("Location: login.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-card__logo">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="logo-icon">
                <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
            </svg>
            <h2>HealthSync</h2>
        </div>
        <h3 class="auth-card__title">Create your Account</h3>
        <p class="auth-card__subtitle">Join us to manage your health scheduling efficiently</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert--danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" id="registerForm" class="auth-form">
            <?php csrf_input(); ?>

            <!-- Role Selection -->
            <div class="form-group">
                <label for="role">Select Account Type</label>
                <select name="role" id="role" class="form-control" required>
                    <option value="patient" <?php echo (isset($_POST['role']) && $_POST['role'] === 'patient') ? 'selected' : ''; ?>>Patient</option>
                    <option value="doctor" <?php echo (isset($_POST['role']) && $_POST['role'] === 'doctor') ? 'selected' : ''; ?>>Healthcare Doctor</option>
                </select>
                <div class="error-msg" id="role-error"></div>
            </div>

            <!-- Full Name -->
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" name="full_name" id="full_name" class="form-control" placeholder="John Doe" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required>
                <div class="error-msg" id="full_name-error"></div>
            </div>

            <!-- Email Address -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="johndoe@health.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                <div class="error-msg" id="email-error"></div>
            </div>

            <!-- Phone Number -->
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <div class="input-group" style="display: flex;">
                    <span class="input-group-text" style="display: flex; align-items: center; padding: 10px 14px; background-color: var(--border-light); color: var(--text-dark); border: 1px solid var(--border-color); border-right: none; border-radius: 8px 0 0 8px; font-weight: 500;">+251</span>
                    <input type="tel" name="phone" id="phone" class="form-control" style="border-radius: 0 8px 8px 0;" placeholder="Enter your phone number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
                </div>
                <div class="error-msg" id="phone-error"></div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Min 12 chars, upper, lower, special" required>
                <div class="error-msg" id="password-error"></div>
            </div>

            <!-- Confirm Password -->
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat your password" required>
                <div class="error-msg" id="confirm_password-error"></div>
            </div>

            <!-- Doctor Specific Details (Exposed via JS conditionally) -->
            <div id="doctorFields" style="display: none;">
                <div class="divider"><span>Professional Details</span></div>

                <div class="form-group">
                    <label for="specialization">Medical Specialization</label>
                    <input type="text" name="specialization" id="specialization" class="form-control" placeholder="e.g. Cardiology, Pediatrics" value="<?php echo isset($_POST['specialization']) ? htmlspecialchars($_POST['specialization']) : ''; ?>">
                    <div class="error-msg" id="specialization-error"></div>
                </div>

                <div class="form-group">
                    <label for="license_number">License Number</label>
                    <input type="text" name="license_number" id="license_number" class="form-control" placeholder="e.g. LIC-123456" value="<?php echo isset($_POST['license_number']) ? htmlspecialchars($_POST['license_number']) : ''; ?>">
                    <div class="error-msg" id="license_number-error"></div>
                </div>

                <div class="form-group">
                    <label for="bio">Doctor Biography</label>
                    <textarea name="bio" id="bio" rows="3" class="form-control" placeholder="Describe your experience and specialties..."><?php echo isset($_POST['bio']) ? htmlspecialchars($_POST['bio']) : ''; ?></textarea>
                    <div class="error-msg" id="bio-error"></div>
                </div>
            </div>

            <button type="submit" class="btn btn--primary btn--block">Register Account</button>
        </form>

        <div class="auth-card__footer">
            <p>Already have an account? <a href="login.php">Log In here</a></p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const roleSelect = document.getElementById('role');
        const doctorFields = document.getElementById('doctorFields');
        const docInputs = doctorFields.querySelectorAll('input, textarea');

        function toggleDoctorFields() {
            if (roleSelect.value === 'doctor') {
                doctorFields.style.display = 'block';
                docInputs.forEach(input => input.setAttribute('required', 'required'));
            } else {
                doctorFields.style.display = 'none';
                docInputs.forEach(input => input.removeAttribute('required'));
            }
        }

        roleSelect.addEventListener('change', toggleDoctorFields);
        toggleDoctorFields(); // Check initial state (e.g. on validation reload)
    });
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
