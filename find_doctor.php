<?php
/**
 * Find Doctor Page
 * Fetches and displays available doctors from the database.
 */
$page_title = "Find a Doctor";
include_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';

// Fetch doctors
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.profile_photo, dp.specialization, dp.years_experience, dp.consultation_fee, dp.available_days, dp.bio 
    FROM users u 
    JOIN doctor_profiles dp ON u.id = dp.user_id 
    WHERE u.role = 'doctor' AND u.is_active = 1
");
$stmt->execute();
$doctors = $stmt->fetchAll();
?>

<style>
.doctors-header {
    text-align: center;
    margin-bottom: 40px;
}
.doctors-header h1 {
    font-family: 'Outfit', sans-serif;
    font-size: 36px;
    color: var(--text-dark);
    margin-bottom: 12px;
}
.doctors-header p {
    color: var(--text-muted);
    font-size: 16px;
    max-width: 600px;
    margin: 0 auto;
}

.doctors-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 30px;
}

.doctor-card {
    background: #fff;
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    transition: transform 0.3s, box-shadow 0.3s;
}

.doctor-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.08);
}

.doctor-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    margin-bottom: 16px;
    border: 3px solid #EBF3FA;
}

.doctor-name {
    font-family: 'Outfit', sans-serif;
    font-size: 20px;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 4px;
}

.doctor-spec {
    color: var(--primary-color);
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 16px;
}

.doctor-stats {
    display: flex;
    width: 100%;
    justify-content: space-between;
    padding: 16px 0;
    border-top: 1px solid var(--border-color);
    border-bottom: 1px solid var(--border-color);
    margin-bottom: 16px;
}

.doctor-stat {
    display: flex;
    flex-direction: column;
}

.doctor-stat-value {
    font-weight: 700;
    color: var(--text-dark);
    font-size: 16px;
}

.doctor-stat-label {
    font-size: 12px;
    color: var(--text-muted);
}

.doctor-days {
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 24px;
    line-height: 1.5;
}

.doctor-card .btn {
    width: 100%;
}
</style>

<div class="app-main-content" style="max-width: 1200px; margin: 0 auto; padding: 120px 24px 60px;">
    
    <div class="doctors-header">
        <h1>Meet Our Specialists</h1>
        <p>Find the right doctor for your needs. We have a diverse team of experienced medical professionals ready to help you.</p>
    </div>

    <div class="doctors-grid">
        <?php if (count($doctors) > 0): ?>
            <?php foreach ($doctors as $doc): ?>
                <div class="doctor-card">
                    <img src="<?php echo $doc['profile_photo'] ? $base_path . 'uploads/profile_photos/' . htmlspecialchars($doc['profile_photo']) : $base_path . 'assets/images/default-avatar.png'; ?>" alt="<?php echo htmlspecialchars($doc['full_name']); ?>" class="doctor-avatar">
                    <h3 class="doctor-name"><?php echo htmlspecialchars($doc['full_name']); ?></h3>
                    <div class="doctor-spec"><?php echo htmlspecialchars($doc['specialization']); ?></div>
                    
                    <div class="doctor-stats">
                        <div class="doctor-stat">
                            <span class="doctor-stat-value"><?php echo (int)$doc['years_experience']; ?>+</span>
                            <span class="doctor-stat-label">Years Exp.</span>
                        </div>
                        <div class="doctor-stat">
                            <span class="doctor-stat-value">$<?php echo number_format($doc['consultation_fee'], 2); ?></span>
                            <span class="doctor-stat-label">Consult Fee</span>
                        </div>
                    </div>
                    
                    <div class="doctor-days">
                        <strong>Available Days:</strong><br>
                        <?php echo htmlspecialchars(str_replace(',', ', ', $doc['available_days'])); ?>
                    </div>
                    
                    <a href="auth/login.php" class="btn btn--primary">Book Appointment</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; width: 100%; color: var(--text-muted);">No doctors found in the system.</p>
        <?php endif; ?>
    </div>

</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
