<?php
/**
 * Blog Page
 */
$page_title = "Health Blog";
include_once __DIR__ . '/includes/header.php';

// Sample blog posts data
$posts = [
    [
        "title" => "10 Tips for a Healthy Heart",
        "excerpt" => "Cardiovascular health is crucial for longevity. Discover simple dietary changes and exercises that can significantly improve your heart health.",
        "date" => "May 15, 2026",
        "author" => "Dr. Alice Gregory",
        "category" => "Cardiology"
    ],
    [
        "title" => "Understanding Child Immunization",
        "excerpt" => "Vaccines are vital for your child's immune system. Read our comprehensive guide on the recommended immunization schedule for toddlers.",
        "date" => "May 10, 2026",
        "author" => "Dr. Bob Williams",
        "category" => "Pediatrics"
    ],
    [
        "title" => "Managing Daily Stress Levels",
        "excerpt" => "Stress can manifest physically and mentally. Learn effective mindfulness techniques and routines to keep your stress in check.",
        "date" => "May 02, 2026",
        "author" => "Dr. Charlie Brown",
        "category" => "Wellness"
    ],
    [
        "title" => "The Importance of Regular Checkups",
        "excerpt" => "Prevention is better than cure. Find out why scheduling an annual physical exam can help detect early warning signs of major illnesses.",
        "date" => "April 28, 2026",
        "author" => "HealthSync Team",
        "category" => "General Medicine"
    ],
    [
        "title" => "Nutrition Myths Debunked",
        "excerpt" => "Are carbs really the enemy? We break down common nutritional myths and provide evidence-based facts for a balanced diet.",
        "date" => "April 15, 2026",
        "author" => "HealthSync Team",
        "category" => "Nutrition"
    ],
    [
        "title" => "Getting Better Sleep Naturally",
        "excerpt" => "Struggling to sleep? From screen time limits to herbal teas, explore natural remedies to help you achieve a restful night's sleep.",
        "date" => "April 05, 2026",
        "author" => "Dr. Charlie Brown",
        "category" => "Wellness"
    ]
];
?>

<style>
.blog-header {
    text-align: center;
    margin-bottom: 50px;
}
.blog-header h1 {
    font-family: 'Outfit', sans-serif;
    font-size: 42px;
    color: var(--text-dark);
    margin-bottom: 16px;
}
.blog-header p {
    color: var(--text-muted);
    font-size: 18px;
    max-width: 600px;
    margin: 0 auto;
}

.blog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 40px;
}

.blog-card {
    background: white;
    border-radius: 16px;
    border: 1px solid var(--border-color);
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
    display: flex;
    flex-direction: column;
}

.blog-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.08);
}

.blog-image-placeholder {
    height: 200px;
    background: linear-gradient(135deg, #EBF3FA, #D0E4F5);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-color);
}

.blog-content {
    padding: 24px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.blog-category {
    color: var(--primary-color);
    font-weight: 700;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
}

.blog-title {
    font-family: 'Outfit', sans-serif;
    font-size: 22px;
    color: var(--text-dark);
    margin-bottom: 12px;
    line-height: 1.3;
}

.blog-excerpt {
    color: var(--text-muted);
    font-size: 15px;
    line-height: 1.6;
    margin-bottom: 24px;
    flex-grow: 1;
}

.blog-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid var(--border-color);
    padding-top: 16px;
    font-size: 13px;
    color: var(--text-light);
}

.blog-author {
    font-weight: 500;
    color: var(--text-dark);
}
</style>

<div class="app-main-content" style="max-width: 1200px; margin: 0 auto; padding: 120px 24px 80px;">
    
    <div class="blog-header">
        <h1>Health Insights & News</h1>
        <p>Stay updated with the latest medical news, healthy lifestyle tips, and updates from our expert practitioners.</p>
    </div>

    <div class="blog-grid">
        <?php foreach ($posts as $index => $post): ?>
            <div class="blog-card">
                <div class="blog-image-placeholder">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                </div>
                <div class="blog-content">
                    <div class="blog-category"><?php echo htmlspecialchars($post['category']); ?></div>
                    <h3 class="blog-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                    <p class="blog-excerpt"><?php echo htmlspecialchars($post['excerpt']); ?></p>
                    <div class="blog-meta">
                        <span class="blog-author"><?php echo htmlspecialchars($post['author']); ?></span>
                        <span class="blog-date"><?php echo htmlspecialchars($post['date']); ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
