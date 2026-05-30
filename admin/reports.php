<?php
/**
 * Admin System Reports
 * Renders statistical tables and a custom HTML/CSS bar chart illustrating appointments per month.
 */

$page_title = "System Analytics Reports";
$extra_css = ["dashboard.css", "admin.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    // 1. Fetch appointments count grouped by year-month
    // SQL aggregates appointments count by month name
    $stmt_monthly = $pdo->query("
        SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS month_key, 
               DATE_FORMAT(appointment_date, '%b %Y') AS month_label, 
               COUNT(*) AS appointment_count 
        FROM appointments 
        GROUP BY month_key, month_label
        ORDER BY month_key ASC 
        LIMIT 12
    ");
    $monthly_stats = $stmt_monthly->fetchAll();

    // Calculate maximum value for chart scaling
    $max_count = 1; // Prevent division by zero
    foreach ($monthly_stats as $stat) {
        if ($stat['appointment_count'] > $max_count) {
            $max_count = $stat['appointment_count'];
        }
    }

    // 2. Additional analytics metrics
    // Appointment status breakdown
    $status_breakdown = $pdo->query("
        SELECT status, COUNT(*) AS count_val 
        FROM appointments 
        GROUP BY status 
        ORDER BY count_val DESC
    ")->fetchAll();

    // Specialty demand breakdown
    $specialty_demand = $pdo->query("
        SELECT dp.specialization, COUNT(*) AS booking_count 
        FROM appointments a
        JOIN users d ON a.doctor_id = d.id
        JOIN doctor_profiles dp ON d.id = dp.user_id
        GROUP BY dp.specialization
        ORDER BY booking_count DESC
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>System Analytics & Reports</h2>
            <p>Review booking trends, specialty demand distributions, and status summaries.</p>
        </div>
    </div>

    <!-- Chart Card -->
    <div class="card card--main mb-4">
        <div class="card__header">
            <h3>Monthly Appointment Trends</h3>
            <span class="text-muted text-sm">Last 12 Active Months</span>
        </div>
        <div class="card__body">
            <?php if (empty($monthly_stats)): ?>
                <p class="empty-state py-4">No appointment statistics available to chart.</p>
            <?php else: ?>
                <!-- CSS-only Bar Chart Container -->
                <div class="chart-wrapper-custom">
                    <div class="chart-y-axis">
                        <span><?php echo $max_count; ?></span>
                        <span><?php echo round($max_count / 2); ?></span>
                        <span>0</span>
                    </div>
                    <div class="chart-container-custom">
                        <?php foreach ($monthly_stats as $stat): ?>
                            <?php 
                            $height_percentage = ($stat['appointment_count'] / $max_count) * 100; 
                            ?>
                            <div class="chart-bar-column">
                                <div class="chart-bar-tooltip"><?php echo $stat['appointment_count']; ?></div>
                                <div class="chart-bar-element" style="height: <?php echo $height_percentage; ?>%;">
                                    <div class="chart-bar-fill"></div>
                                </div>
                                <span class="chart-bar-label"><?php echo htmlspecialchars($stat['month_label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dashboard-split">
        <!-- Monthly Stats Table -->
        <div class="card card--main">
            <div class="card__header">
                <h3>Monthly Statistics Table</h3>
            </div>
            <div class="card__body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-right">Total Appointments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthly_stats as $stat): ?>
                                <tr>
                                    <td><span class="font-medium text-dark"><?php echo htmlspecialchars($stat['month_label']); ?></span></td>
                                    <td class="text-right font-semibold text-blue"><?php echo $stat['appointment_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Breakdown Statistics Sidebar -->
        <div class="card card--side gap-4">
            <!-- Status Breakdown -->
            <div class="report-section-block">
                <h3 class="mb-3 text-md">Booking Status Breakdown</h3>
                <div class="report-list-items">
                    <?php foreach ($status_breakdown as $row): ?>
                        <div class="report-list-item">
                            <span class="badge badge--<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span>
                            <span class="count font-semibold"><?php echo $row['count_val']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr class="divider-light">

            <!-- Specialty Breakdown -->
            <div class="report-section-block">
                <h3 class="mb-3 text-md">Specialty Distributions</h3>
                <div class="report-list-items">
                    <?php foreach ($specialty_demand as $row): ?>
                        <div class="report-list-item">
                            <span class="text-sm font-medium text-dark"><?php echo htmlspecialchars($row['specialization']); ?></span>
                            <span class="count font-semibold text-blue"><?php echo $row['booking_count']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
