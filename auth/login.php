<?php
/**
 * User Login Page
 * Validates credentials and initializes PHP Session parameters.
 */

$page_title = "Log In";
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

// Handle login error flags from auth_check redirects
if (isset($_SESSION['login_error'])) {
    $errors[] = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

$remembered_email = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!csrf_verify($csrf_token)) {
        die("CSRF validation failed.");
    }

    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);

    if (empty($email)) {
        $errors[] = "Email is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    if (empty($errors)) {
        try {
            // Retrieve user details
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if ((int)$user['is_active'] === 0) {
                    $errors[] = "Your account has been deactivated. Please contact the system administrator.";
                } else {
                    // Regenerate session ID to prevent session fixation attacks
                    session_regenerate_id(true);

                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_photo'] = $user['profile_photo'];
                    $_SESSION['last_activity'] = time();

                    if ($remember_me) {
                        setcookie('remember_email', $user['email'], time() + (86400 * 30), "/"); // 30 days
                    } else {
                        setcookie('remember_email', "", time() - 3600, "/");
                    }

                    set_flash_message("success", "Welcome back, " . $user['full_name'] . "!");

                    // Role-based redirect
                    if ($user['role'] === 'patient') {
                        header("Location: ../patient/dashboard.php");
                    } elseif ($user['role'] === 'doctor') {
                        header("Location: ../doctor/dashboard.php");
                    } elseif ($user['role'] === 'admin') {
                        header("Location: ../admin/dashboard.php");
                    } else {
                        header("Location: ../index.php");
                    }
                    exit();
                }
            } else {
                $errors[] = "Invalid email or password combination.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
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
        <h3 class="auth-card__title">Welcome Back</h3>
        <p class="auth-card__subtitle">Please log in to manage appointments & health files</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert--danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" id="loginForm" class="auth-form">
            <?php csrf_input(); ?>

            <!-- Email Address -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="johndoe@health.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($remembered_email); ?>" required>
                <div class="error-msg" id="email-error"></div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                <div class="error-msg" id="password-error"></div>
            </div>

            <!-- Remember Me -->
            <div class="form-group" style="display: flex; align-items: center; gap: 8px; margin-bottom: 24px;">
                <input type="checkbox" name="remember_me" id="remember_me" style="width: auto;" <?php echo $remembered_email ? 'checked' : ''; ?>>
                <label for="remember_me" style="margin-bottom: 0; font-weight: 500; font-size: 14px; cursor: pointer;">Remember my email</label>
            </div>

            <button type="submit" class="btn btn--primary btn--block">Log In</button>
        </form>

        <div class="auth-card__footer">
            <p>Don't have an account? <a href="register.php">Create Account here</a></p>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
