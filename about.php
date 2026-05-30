<?php
/**
 * About Us Page
 */
$page_title = "About Us";
include_once __DIR__ . '/includes/header.php';
?>

<style>
.about-hero {
    background-color: var(--bg-color);
    padding: 140px 24px 80px;
    text-align: center;
}

.about-hero h1 {
    font-family: 'Outfit', sans-serif;
    font-size: 48px;
    color: var(--text-dark);
    margin-bottom: 16px;
}

.about-hero p {
    font-size: 18px;
    color: var(--text-muted);
    max-width: 700px;
    margin: 0 auto;
    line-height: 1.6;
}

.about-section-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 80px 24px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
}

.about-section-container.reverse {
    direction: rtl;
}

.about-section-container.reverse > * {
    direction: ltr;
}

.about-content h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 36px;
    color: var(--text-dark);
    margin-bottom: 24px;
}

.about-content p {
    color: var(--text-muted);
    font-size: 16px;
    line-height: 1.8;
    margin-bottom: 20px;
}

.about-image {
    width: 100%;
    border-radius: 24px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
}

.values-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px 100px;
}

.value-card {
    background: white;
    padding: 40px 30px;
    border-radius: 16px;
    text-align: center;
    border: 1px solid var(--border-color);
}

.value-icon {
    width: 64px;
    height: 64px;
    background: #EBF3FA;
    color: var(--primary-color);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.value-card h3 {
    font-family: 'Outfit', sans-serif;
    font-size: 24px;
    color: var(--text-dark);
    margin-bottom: 12px;
}

.value-card p {
    color: var(--text-muted);
    font-size: 15px;
    line-height: 1.6;
}

@media (max-width: 992px) {
    .about-section-container {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    .about-section-container.reverse {
        direction: ltr;
    }
    .values-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="about-hero">
    <h1>About HealthSync</h1>
    <p>We are a forward-thinking healthcare platform dedicated to bridging the gap between exceptional medical professionals and patients needing quality care.</p>
</div>

<div class="about-section-container">
    <div class="about-content">
        <h2>Our Story</h2>
        <p>Founded with the vision of modernizing clinical interactions, HealthSync began as a small project to help local clinics in Addis Ababa manage their appointments digitally.</p>
        <p>Today, we have grown into a comprehensive healthcare management system. Our platform connects thousands of patients with specialized doctors, ensures medical records are securely stored, and provides seamless scheduling to eliminate long waiting room times.</p>
    </div>
    <img src="assets/images/about_medical_team.png" alt="Our Medical Team" class="about-image">
</div>

<div class="about-section-container reverse">
    <div class="about-content">
        <h2>Our Mission</h2>
        <p>Our mission is to democratize access to quality healthcare by providing an intuitive, reliable, and secure platform. We believe that managing your health should be as simple as checking your email.</p>
        <p>We empower doctors with the tools they need to focus on what matters most—patient care—while giving patients complete control over their health journeys.</p>
    </div>
    <img src="assets/images/hero_doctor_patient.png" alt="Doctor and Patient" class="about-image">
</div>

<div style="text-align: center; margin-bottom: 40px;">
    <h2 style="font-family: 'Outfit', sans-serif; font-size: 36px; color: var(--text-dark);">Why Choose Us?</h2>
</div>

<div class="values-grid">
    <div class="value-card">
        <div class="value-icon">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        </div>
        <h3>Secure & Private</h3>
        <p>Your medical records and personal data are encrypted and securely stored, fully compliant with modern health data standards.</p>
    </div>
    <div class="value-card">
        <div class="value-icon">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
        </div>
        <h3>24/7 Availability</h3>
        <p>Book appointments, access lab results, and check doctor availability at any time of the day from the comfort of your home.</p>
    </div>
    <div class="value-card">
        <div class="value-icon">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <h3>Expert Doctors</h3>
        <p>Our network consists of highly vetted and experienced specialists across all major medical fields ready to assist you.</p>
    </div>
</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
