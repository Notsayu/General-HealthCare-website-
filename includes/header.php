<?php
/**
 * Application Layout Header Include
 * Renders HTML head, CSS linkages, top nav, AJAX notification dropdown, and sidebars.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? '';
$user_role = $_SESSION['user_role'] ?? '';
$profile_photo = $_SESSION['user_photo'] ?? '';

// Determine directory level to resolve root references
$current_uri = $_SERVER['REQUEST_URI'];
$is_subfolder = (strpos($current_uri, '/patient/') !== false || 
                 strpos($current_uri, '/doctor/') !== false || 
                 strpos($current_uri, '/admin/') !== false ||
                 strpos($current_uri, '/auth/') !== false);

$base_path = $is_subfolder ? '../' : './';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . " | HealthSync" : "HealthSync - Health Management & Booking System"; ?></title>
    
    <!-- Premium Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS Dependencies -->
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
    <?php if (isset($extra_css)): ?>
        <?php foreach ($extra_css as $css_file): ?>
            <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/<?php echo $css_file; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <!-- CSS Loading Spinner Overlay (toggled via AJAX processes) -->
    <div id="loading-spinner" class="spinner-overlay" style="display: none;">
        <div class="spinner"></div>
    </div>

    <!-- Navigation Header -->
    <header class="main-header">
        <div class="main-header__container">
            <a href="<?php echo $base_path; ?>index.php" class="main-header__logo">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="logo-icon">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                </svg>
                <span>HealthSync</span>
            </a>
            
            <?php if ($user_id): ?>
                <!-- Toggle sidebar button for mobile responsiveness -->
                <button class="mobile-toggle-btn" id="sidebarToggle" aria-label="Toggle Navigation">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
            <?php endif; ?>

            <?php if (!$user_id): ?>
            <!-- Mobile Menu Toggle -->
            <button class="public-nav-toggle" id="publicNavToggle" aria-label="Toggle Menu">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
            <!-- Public Navigation Links -->
            <nav class="public-nav" id="publicNav">
                <ul class="public-nav-list">
                    <li><a href="<?php echo $base_path; ?>index.php" class="public-nav-link">Home</a></li>
                    <li><a href="<?php echo $base_path; ?>about.php" class="public-nav-link">About</a></li>
                    <li><a href="<?php echo $base_path; ?>find_doctor.php" class="public-nav-link">Find Doctor</a></li>
                    <li><a href="<?php echo $base_path; ?>blog.php" class="public-nav-link">Blog</a></li>
                    <li><a href="<?php echo $base_path; ?>contact.php" class="public-nav-link">Contact</a></li>
                </ul>
            </nav>
            <?php endif; ?>

            <div class="main-header__actions">
                <?php if ($user_id): ?>
                    <!-- Notification Bell and Dropdown Overlay -->
                    <div class="nav-notification">
                        <button class="nav-notification__bell" id="notificationBell" aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            <span class="nav-notification__badge" id="notificationBadge" style="display: none;">0</span>
                        </button>
                        <div class="nav-notification__dropdown" id="notificationDropdown">
                            <div class="nav-notification__dropdown-header">
                                <h4>Notifications</h4>
                                <button id="markAllReadBtn" class="btn-text">Mark all as read</button>
                            </div>
                            <div class="nav-notification__dropdown-body" id="notificationList">
                                <!-- Loaded dynamically via AJAX -->
                                <p class="empty-state">No notifications.</p>
                            </div>
                        </div>
                    </div>

                    <!-- User Settings & Identity Section -->
                    <div class="nav-user">
                        <div class="nav-user__info">
                            <img src="<?php echo $profile_photo ? $base_path . 'uploads/profile_photos/' . $profile_photo : $base_path . 'assets/images/default-avatar.png'; ?>" alt="Avatar" class="nav-user__avatar">
                            <span class="nav-user__name"><?php echo htmlspecialchars($user_name); ?></span>
                        </div>
                        <a href="<?php echo $base_path; ?>auth/logout.php" class="btn btn--outline btn--sm">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $base_path; ?>auth/login.php" class="btn btn--outline btn--sm">Log In</a>
                    <a href="<?php echo $base_path; ?>auth/register.php" class="btn btn--primary btn--sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if ($user_id): ?>
    <!-- Application Dashboard Layout Grid -->
    <div class="app-layout">
        <!-- Sidebar Navigation Panel -->
        <aside class="sidebar" id="appSidebar">
            <nav class="sidebar__nav">
                <ul>
                    <?php if ($user_role === 'patient'): ?>
                        <li>
                            <a href="<?php echo $base_path; ?>patient/dashboard.php" class="<?php echo strpos($current_uri, 'patient/dashboard.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect>
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>patient/browse_doctors.php" class="<?php echo strpos($current_uri, 'browse_doctors.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>Browse Doctors</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>patient/my_appointments.php" class="<?php echo (strpos($current_uri, 'my_appointments.php') !== false || strpos($current_uri, 'book_appointment.php') !== false || strpos($current_uri, 'reschedule.php') !== false) ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                <span>My Appointments</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>patient/medical_records.php" class="<?php echo (strpos($current_uri, 'medical_records.php') !== false || strpos($current_uri, 'upload_record.php') !== false) ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                                <span>Medical Records</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>patient/health_history.php" class="<?php echo strpos($current_uri, 'health_history.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <span>Health History</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>patient/profile.php" class="<?php echo strpos($current_uri, 'patient/profile.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <span>My Profile</span>
                            </a>
                        </li>
                    <?php elseif ($user_role === 'doctor'): ?>
                        <li>
                            <a href="<?php echo $base_path; ?>doctor/dashboard.php" class="<?php echo strpos($current_uri, 'doctor/dashboard.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect>
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>doctor/my_appointments.php" class="<?php echo (strpos($current_uri, 'doctor/my_appointments.php') !== false || strpos($current_uri, 'appointment_detail.php') !== false || strpos($current_uri, 'add_diagnosis.php') !== false) ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                <span>Appointments</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>doctor/patient_records.php" class="<?php echo strpos($current_uri, 'patient_records.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                                <span>Patient Records</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>doctor/availability.php" class="<?php echo strpos($current_uri, 'availability.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <span>My Availability</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>doctor/profile.php" class="<?php echo strpos($current_uri, 'doctor/profile.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <span>My Profile</span>
                            </a>
                        </li>
                    <?php elseif ($user_role === 'admin'): ?>
                        <li>
                            <a href="<?php echo $base_path; ?>admin/dashboard.php" class="<?php echo strpos($current_uri, 'admin/dashboard.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect>
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>admin/manage_users.php" class="<?php echo strpos($current_uri, 'manage_users.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>Manage Users</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>admin/manage_appointments.php" class="<?php echo strpos($current_uri, 'manage_appointments.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                <span>Appointments</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>admin/manage_records.php" class="<?php echo strpos($current_uri, 'manage_records.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                                <span>Medical Records</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base_path; ?>admin/reports.php" class="<?php echo strpos($current_uri, 'reports.php') !== false ? 'active' : ''; ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line>
                                </svg>
                                <span>System Reports</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="app-main-content">
            <!-- Flash Message Toast Container -->
            <?php
            $flash = get_flash_message();
            if ($flash):
            ?>
                <script>
                    window.addEventListener('DOMContentLoaded', () => {
                        showToast(<?php echo json_encode(htmlspecialchars_decode($flash['text'])); ?>, <?php echo json_encode($flash['type']); ?>);
                    });
                </script>
            <?php endif; ?>
    <?php endif; ?>
