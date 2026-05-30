<?php
/**
 * Admin User Directory
 * Handles user account listings, role filters, and activation/deactivation triggers.
 */

$page_title = "Manage Users";
$extra_css = ["dashboard.css", "admin.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];

// Process Account Activation/Deactivation Toggles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die("CSRF validation failed.");
    }

    $toggle_id = filter_input(INPUT_POST, 'toggle_id', FILTER_VALIDATE_INT);

    if ($toggle_id === $admin_id) {
        set_flash_message("error", "Security Guard: You cannot deactivate your own administrative account.");
    } else {
        try {
            // Retrieve current status
            $stmt = $pdo->prepare("SELECT is_active, full_name FROM users WHERE id = ?");
            $stmt->execute([$toggle_id]);
            $user = $stmt->fetch();

            if ($user) {
                $new_status = $user['is_active'] ? 0 : 1;
                $stmt_up = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                $stmt_up->execute([$new_status, $toggle_id]);

                $status_msg = $new_status ? "activated" : "deactivated";
                set_flash_message("success", "Account for " . htmlspecialchars($user['full_name']) . " has been successfully " . $status_msg . ".");

                // If deactivating a user, insert a system audit log/notification
                insert_notification($pdo, $toggle_id, "Your account has been {$status_msg} by the administrator.", 'account_audit');
            } else {
                set_flash_message("error", "User account not found.");
            }
        } catch (PDOException $e) {
            set_flash_message("error", "Operation failed: " . $e->getMessage());
        }
    }
    header("Location: manage_users.php");
    exit();
}

// Fetch filter options
$search_query = sanitize_input($_GET['search'] ?? '');
$role_filter = sanitize_input($_GET['role'] ?? '');

try {
    // Dynamic Query building
    $sql = "SELECT id, full_name, email, role, phone, is_active, created_at FROM users WHERE 1=1";
    $params = [];

    if ($search_query !== '') {
        $sql .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $params[] = "%" . $search_query . "%";
        $params[] = "%" . $search_query . "%";
        $params[] = "%" . $search_query . "%";
    }

    if ($role_filter !== '' && in_array($role_filter, ['patient', 'doctor', 'admin'])) {
        $sql .= " AND role = ?";
        $params[] = $role_filter;
    }

    $sql .= " ORDER BY role ASC, full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>User Account Directory</h2>
            <p>Administer client accounts, manage physician profiles, and toggle account access privileges.</p>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filters-card mb-4">
        <form action="manage_users.php" method="GET" class="filters-card__form">
            <div class="form-group mb-0 flex-grow-1">
                <label for="search">Search Users</label>
                <div class="search-input-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by name, email, phone..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="role">Filter by Role</label>
                <select name="role" id="role" class="form-control">
                    <option value="">All Roles</option>
                    <option value="patient" <?php echo $role_filter === 'patient' ? 'selected' : ''; ?>>Patients</option>
                    <option value="doctor" <?php echo $role_filter === 'doctor' ? 'selected' : ''; ?>>Doctors</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Administrators</option>
                </select>
            </div>

            <div class="form-actions-inline">
                <button type="submit" class="btn btn--primary">Filter Directory</button>
                <?php if ($search_query !== '' || $role_filter !== ''): ?>
                    <a href="manage_users.php" class="btn btn--outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Users Listings Grid -->
    <div class="card card--main">
        <div class="card__body p-0">
            <?php if (empty($users)): ?>
                <div class="empty-state py-5">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                    <p>No user accounts matched your search queries.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email Address</th>
                                <th>Phone</th>
                                <th>Account Role</th>
                                <th>Status</th>
                                <th>Registered Date</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><span class="font-medium text-dark"><?php echo htmlspecialchars($u['full_name']); ?></span></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['phone'] ?: 'N/A'); ?></td>
                                    <td>
                                        <span class="badge badge--outline uppercase text-xs">
                                            <?php echo htmlspecialchars($u['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['is_active']): ?>
                                            <span class="badge badge--confirmed">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge--rejected">Deactivated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo format_date($u['created_at']); ?></td>
                                    <td class="text-right">
                                        <?php if ($u['id'] !== $admin_id): ?>
                                            <form action="manage_users.php" method="POST" class="display-inline-block toggle-user-form">
                                                <?php csrf_input(); ?>
                                                <input type="hidden" name="toggle_id" value="<?php echo $u['id']; ?>">
                                                <?php if ($u['is_active']): ?>
                                                    <button type="submit" class="btn btn--outline btn--danger btn--sm">Deactivate</button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn--outline btn--sm">Activate</button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted text-xs font-semibold">Active Session Admin</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
