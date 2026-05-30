<?php
/**
 * Root Landing Page
 * Redirects authenticated sessions and provides the public gateway portal.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'];
    header("Location: $role/dashboard.php");
    exit();
}

$page_title = "Welcome to HealthSync";
include_once __DIR__ . '/includes/header.php';
?>

<style>
/* New Landing Page Styling based on Reference */
:root {
    --hero-bg-left: #365C7A;
    --hero-bg-right: #23435C;
    --primary-blue: #3A78C4;
    --text-white: #FFFFFF;
    --text-dark: #1E293B;
    --text-gray: #64748B;
    --bg-light: #F8FAFC;
}

body {
    background-color: var(--bg-light);
}

/* Custom transparent header override for index page */
.main-header {
    background-color: transparent !important;
    border-bottom: none !important;
    position: absolute !important;
}

.main-header__logo span, .main-header__actions .btn--outline, .public-nav-link {
    color: var(--text-white) !important;
    border-color: rgba(255,255,255,0.3) !important;
}

.main-header__logo .logo-icon {
    color: var(--text-white) !important;
}

/* Hero Section */
.hero-section {
    position: relative;
    padding-top: calc(var(--header-height) + 60px);
    padding-bottom: 100px;
    background: linear-gradient(135deg, var(--hero-bg-left) 0%, var(--hero-bg-right) 100%);
    color: var(--text-white);
    display: flex;
    align-items: center;
    min-height: 100vh;
}

.hero-section::after {
    content: '';
    position: absolute;
    right: 0;
    top: 0;
    width: 60%;
    height: 100%;
    background-image: url('assets/images/hero_doctor_patient.png');
    background-size: cover;
    background-position: center top;
    mask-image: linear-gradient(to right, transparent 5%, black 35%);
    -webkit-mask-image: linear-gradient(to right, transparent 5%, black 35%);
}

.hero-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 24px;
    width: 100%;
    position: relative;
    z-index: 10;
    display: flex;
    justify-content: space-between;
}

.hero-content {
    max-width: 600px;
}

.hero-title {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(40px, 5vw, 64px);
    font-weight: 700;
    line-height: 1.1;
    margin-bottom: 24px;
}

.hero-subtitle {
    font-size: 16px;
    color: rgba(255, 255, 255, 0.8);
    margin-bottom: 40px;
    max-width: 480px;
    line-height: 1.6;
}

.hero-play-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    color: var(--text-white);
    font-weight: 500;
    cursor: pointer;
    transition: opacity 0.3s;
}

.hero-play-btn:hover {
    opacity: 0.8;
    color: var(--text-white) !important;
}

.play-icon {
    width: 48px;
    height: 48px;
    background-color: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}

/* Floating Elements */
.patient-badge {
    position: absolute;
    top: 100px;
    right: 5%;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    padding: 10px 20px;
    border-radius: 50px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    color: var(--text-dark);
    z-index: 20;
}

.patient-badge img {
    height: 32px;
    border-radius: 16px;
}

.patient-badge-text {
    display: flex;
    flex-direction: column;
}

.patient-badge-text strong {
    font-size: 14px;
    font-weight: 700;
}

.patient-badge-text span {
    font-size: 11px;
    color: var(--text-gray);
}

.stats-bar {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 65%;
    max-width: 900px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-right: none;
    border-bottom: none;
    border-top-left-radius: 24px;
    display: flex;
    justify-content: space-around;
    padding: 30px 40px;
    z-index: 20;
}

.stat-item {
    text-align: center;
    color: var(--text-white);
}

.stat-item h3 {
    font-size: 36px;
    font-family: 'Outfit', sans-serif;
    font-weight: 700;
    margin-bottom: 4px;
}

.stat-item p {
    font-size: 13px;
    opacity: 0.8;
}

/* About Us Section */
.about-section {
    padding: 60px 24px;
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
}

.about-content .tag {
    color: var(--primary-blue);
    font-weight: 700;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 16px;
    display: block;
}

.about-content h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 36px;
    color: var(--text-dark);
    line-height: 1.2;
    margin-bottom: 24px;
}

.about-content p {
    color: var(--text-gray);
    font-size: 15px;
    line-height: 1.7;
}

.about-image-wrapper {
    position: relative;
}

.about-image-wrapper::before {
    content: '';
    position: absolute;
    top: -20px;
    right: -20px;
    bottom: -20px;
    left: 40px;
    background-color: #EBF3FA;
    border-radius: 24px;
    z-index: -1;
}

.about-image-wrapper img {
    width: 100%;
    border-radius: 24px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.05);
}

/* Departments Section */
.departments-section {
    padding: 40px 24px 80px;
    max-width: 1200px;
    margin: 0 auto;
    text-align: center;
}

.departments-section .tag {
    color: var(--primary-blue);
    font-weight: 700;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
    display: block;
}

.departments-section h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 36px;
    color: var(--text-dark);
    margin-bottom: 48px;
}

.departments-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 24px;
}

.dept-card {
    background-color: #FFFFFF;
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 30px 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: all 0.3s;
    cursor: pointer;
    text-align: left;
}

.dept-card:hover {
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    transform: translateY(-5px);
}

.dept-card.active {
    background-color: var(--primary-blue);
    color: #FFFFFF;
    border-color: var(--primary-blue);
    box-shadow: 0 15px 35px rgba(58, 120, 196, 0.3);
}

.dept-card h4 {
    font-size: 18px;
    font-weight: 600;
    color: var(--text-dark);
}

.dept-card.active h4 {
    color: #FFFFFF;
}

.dept-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-blue);
}

.dept-card.active .dept-icon {
    color: #FFFFFF;
}

/* Tablet */
@media (max-width: 992px) {
    .hero-section {
        min-height: 70vh;
        padding-top: calc(var(--header-height) + 40px);
        padding-bottom: 30px;
    }
    .hero-section::after {
        opacity: 0.25;
        width: 100%;
        mask-image: none;
        -webkit-mask-image: none;
    }
    .hero-title {
        font-size: 36px;
    }
    .hero-subtitle {
        font-size: 14px;
    }
    .patient-badge {
        top: 80px;
        right: 16px;
        padding: 8px 14px;
    }
    .stats-bar {
        position: relative;
        right: auto;
        width: 100%;
        border-top-left-radius: 0;
        border: none;
        border-top: 1px solid rgba(255,255,255,0.2);
        flex-wrap: wrap;
        gap: 16px;
        padding: 24px 20px;
        justify-content: center;
    }
    .stat-item {
        min-width: 120px;
    }
    .stat-item h3 {
        font-size: 28px;
    }
    .about-section {
        grid-template-columns: 1fr;
        padding: 40px 24px;
        gap: 30px;
    }
    .about-image-wrapper::before {
        top: -10px;
        right: -10px;
        bottom: -10px;
        left: 20px;
    }
    .departments-section {
        padding: 30px 24px 60px;
    }
    .departments-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Mobile */
@media (max-width: 576px) {
    .hero-section {
        min-height: auto;
        padding-top: calc(var(--header-height) + 30px);
        padding-bottom: 0;
    }
    .hero-title {
        font-size: 28px;
    }
    .hero-subtitle {
        font-size: 13px;
        margin-bottom: 24px;
    }
    .hero-container {
        padding: 0 16px;
    }
    .patient-badge {
        display: none;
    }
    .stats-bar {
        padding: 20px 16px;
        gap: 12px;
    }
    .stat-item {
        min-width: 100px;
    }
    .stat-item h3 {
        font-size: 22px;
    }
    .stat-item p {
        font-size: 11px;
    }
    .about-section {
        padding: 30px 16px;
        gap: 20px;
    }
    .about-content h2 {
        font-size: 26px;
    }
    .about-content p {
        font-size: 14px;
    }
    .about-image-wrapper::before {
        display: none;
    }
    .departments-section {
        padding: 20px 16px 40px;
    }
    .departments-section h2 {
        font-size: 28px;
        margin-bottom: 24px;
    }
    .departments-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .dept-card {
        padding: 20px 16px;
    }
    .play-icon {
        width: 40px;
        height: 40px;
    }
}
/* Newsletter Section */
.newsletter-section {
    background-color: #365C7A;
    color: #ffffff;
    padding: 80px 24px 40px;
    text-align: center;
}
.newsletter-section .tag {
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 12px;
    display: block;
}
.newsletter-section h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 42px;
    font-weight: 700;
    margin-bottom: 16px;
    color: #ffffff;
}
.newsletter-section p {
    font-size: 18px;
    margin-bottom: 40px;
    opacity: 0.9;
}
.newsletter-form {
    display: flex;
    justify-content: center;
    max-width: 650px;
    margin: 0 auto 80px;
}
.newsletter-form input {
    flex: 1;
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.4);
    padding: 16px 20px;
    color: #ffffff;
    font-size: 16px;
    outline: none;
    border-radius: 4px 0 0 4px;
}
.newsletter-form input::placeholder {
    color: #ffffff;
    font-weight: 500;
}
.newsletter-form button {
    background: #ffffff;
    color: #e59d29;
    border: none;
    padding: 16px 40px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    border-radius: 0 4px 4px 0;
    transition: background 0.3s;
}
.newsletter-form button:hover {
    background: #f8f8f8;
}
.copyright-footer {
    font-size: 16px;
    color: #ffffff;
}

@media (max-width: 576px) {
    .newsletter-form {
        flex-direction: column;
    }
    .newsletter-form input {
        border-radius: 4px 4px 0 0;
    }
    .newsletter-form button {
        border-radius: 0 0 4px 4px;
    }
    .newsletter-section h2 {
        font-size: 32px;
    }
}
</style>

<!-- Hero Section -->
<div class="hero-section">
    <div class="patient-badge">
        <img src="assets/images/patient_avatars.png" alt="Patients">
        <div class="patient-badge-text">
            <strong>25K</strong>
            <span>Patient Recover</span>
        </div>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="#3A78C4"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
    </div>
    
    <div class="hero-container">
        <div class="hero-content">
            <h1 class="hero-title">Compassionate care,<br>exceptional results.</h1>
            <p class="hero-subtitle">Our team of experienced doctors and healthcare professionals are committed to providing quality care and personalized attention to our patients.</p>
            
            <a href="https://www.youtube.com/watch?v=W5Dm2WCk8jg" target="_blank" rel="noopener noreferrer" class="hero-play-btn" style="text-decoration: none;">
                <div class="play-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="white"><path d="M8 5v14l11-7z"/></svg>
                </div>
                <span>See how we work</span>
            </a>
        </div>
    </div>
    
    <div class="stats-bar">
        <div class="stat-item">
            <h3>20+</h3>
            <p>years of experience</p>
        </div>
        <div class="stat-item">
            <h3>95%</h3>
            <p>patient satisfaction rating</p>
        </div>
        <div class="stat-item">
            <h3>5,000+</h3>
            <p>patients served annually</p>
        </div>
        <div class="stat-item">
            <h3>10+</h3>
            <p>healthcare providers on staff</p>
        </div>
    </div>
</div>

<!-- About Us Section -->
<div class="about-section">
    <div class="about-content">
        <span class="tag">ABOUT US</span>
        <h2>HealthSync is a team of experienced medical professionals</h2>
        <p>Dedicated to providing top-quality healthcare services. We believe in a holistic approach to healthcare that focuses on treating the whole person, not just the illness or symptoms.</p>
    </div>
    <div class="about-image-wrapper">
        <img src="assets/images/about_medical_team.png" alt="Medical Team">
    </div>
</div>

<!-- Departments Section -->
<div class="departments-section">
    <span class="tag">OUR DEPARTMENTS</span>
    <h2>For Your Health</h2>
    
    <div class="departments-grid">
        <div class="dept-card">
            <div class="dept-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <h4>Emergency<br>Department</h4>
        </div>
        
        <div class="dept-card active">
            <div class="dept-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="5"/><path d="M3 21v-2a7 7 0 0 1 14 0v2"/></svg>
            </div>
            <h4>Pediatric<br>Department</h4>
        </div>
        
        <div class="dept-card">
            <div class="dept-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
            </div>
            <h4>Obstetrics and<br>Gynecology<br>Department</h4>
        </div>
        
        <div class="dept-card">
            <div class="dept-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            </div>
            <h4>Cardiology<br>Department</h4>
        </div>
        
        <div class="dept-card">
            <div class="dept-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            </div>
            <h4>Neurology<br>Department</h4>
        </div>
        
        <div class="dept-card">
            <div class="dept-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
            </div>
            <h4>Psychiatry<br>Department</h4>
        </div>
    </div>
</div>

<!-- Newsletter & Footer Section -->
<div class="newsletter-section">
    <span class="tag">STAY UP-TO-DATE</span>
    <h2>Get Our Blogs Delivered to You</h2>
    <p>Enter your email to get our health tips, blogs and clinic updates. <strong>Once a Week.</strong></p>
    
    <div class="newsletter-form">
        <input type="email" placeholder="Email" aria-label="Email Address">
        <button type="button">Subscribe</button>
    </div>
    
    <div class="copyright-footer">
        &copy; 2018 - <?php echo date('Y'); ?> HealthSync | All Rights Reserved
    </div>
</div>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
