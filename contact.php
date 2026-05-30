<?php
/**
 * Contact Us Page
 */
$page_title = "Contact Us";
include_once __DIR__ . '/includes/header.php';
?>

<style>
.contact-hero {
    background-color: var(--primary-color);
    padding: 140px 24px 80px;
    text-align: center;
    color: white;
}

.contact-hero h1 {
    font-family: 'Outfit', sans-serif;
    font-size: 48px;
    margin-bottom: 16px;
}

.contact-hero p {
    font-size: 18px;
    opacity: 0.9;
    max-width: 600px;
    margin: 0 auto;
}

.contact-container {
    max-width: 1200px;
    margin: -40px auto 80px;
    padding: 0 24px;
    position: relative;
    z-index: 10;
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 40px;
}

.contact-info-card {
    background: white;
    border-radius: 16px;
    padding: 40px 30px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.08);
}

.contact-info-item {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 30px;
}

.contact-info-item:last-child {
    margin-bottom: 0;
}

.contact-icon {
    width: 48px;
    height: 48px;
    background: #EBF3FA;
    color: var(--primary-color);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.contact-text h4 {
    font-size: 18px;
    color: var(--text-dark);
    margin-bottom: 4px;
}

.contact-text p, .contact-text a {
    color: var(--text-muted);
    font-size: 15px;
    line-height: 1.6;
    text-decoration: none;
}

.contact-form-card {
    background: white;
    border-radius: 16px;
    padding: 40px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.08);
}

.contact-form-card h2 {
    font-family: 'Outfit', sans-serif;
    font-size: 28px;
    margin-bottom: 24px;
    color: var(--text-dark);
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group.full-width {
    grid-column: span 2;
}

@media (max-width: 768px) {
    .contact-container {
        grid-template-columns: 1fr;
    }
    .form-grid {
        grid-template-columns: 1fr;
    }
    .form-group.full-width {
        grid-column: span 1;
    }
}
</style>

<div class="contact-hero">
    <h1>Get In Touch</h1>
    <p>We are here to help and answer any question you might have. We look forward to hearing from you.</p>
</div>

<div class="contact-container">
    <div class="contact-info-card">
        <div class="contact-info-item">
            <div class="contact-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
            </div>
            <div class="contact-text">
                <h4>Phone</h4>
                <a href="tel:+251911123456">+251 911 123 456</a><br>
                <a href="tel:+251116677889">+251 116 677 889</a>
            </div>
        </div>
        
        <div class="contact-info-item">
            <div class="contact-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
            </div>
            <div class="contact-text">
                <h4>Email</h4>
                <a href="mailto:info@healthsync.et">info@healthsync.et</a><br>
                <a href="mailto:support@healthsync.et">support@healthsync.et</a>
            </div>
        </div>
        
        <div class="contact-info-item">
            <div class="contact-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
            </div>
            <div class="contact-text">
                <h4>Location</h4>
                <p>Bole Sub City, Woreda 03<br>Addis Ababa, Ethiopia</p>
            </div>
        </div>
    </div>
    
    <div class="contact-form-card">
        <h2>Send us a Message</h2>
        <form action="#" method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" class="form-control" required placeholder="John">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" class="form-control" required placeholder="Doe">
                </div>
                <div class="form-group full-width">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="john@example.com">
                </div>
                <div class="form-group full-width">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" class="form-control" required placeholder="How can we help you?">
                </div>
                <div class="form-group full-width">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" class="form-control" rows="5" required placeholder="Type your message here..."></textarea>
                </div>
                <div class="form-group full-width">
                    <button type="button" class="btn btn--primary" onclick="alert('Thank you for contacting us! This is a placeholder action.')">Send Message</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
