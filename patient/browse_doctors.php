<?php
/**
 * Browse Doctors Page
 * Lists all active medical practitioners. Supports dynamic searches via AJAX.
 */

$page_title = "Browse Healthcare Doctors";
$extra_css = ["dashboard.css"];

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    // Fetch unique specializations to build dropdown filter
    $stmt_spec = $pdo->query("SELECT DISTINCT specialization FROM doctor_profiles ORDER BY specialization ASC");
    $specializations = $stmt_spec->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    die("Database query error: " . htmlspecialchars($e->getMessage()));
}

// Include Header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-header__text">
            <h2>Find a Healthcare Professional</h2>
            <p>Search doctors by name or filter by medical specialties to find the right care.</p>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filters-card">
        <div class="filters-card__form">
            <div class="form-group mb-0">
                <label for="searchName">Search by Doctor Name</label>
                <div class="search-input-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" id="searchName" class="form-control" placeholder="Type doctor's name...">
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="filterSpecialization">Medical Specialty</label>
                <select id="filterSpecialization" class="form-control">
                    <option value="">All Specializations</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?php echo htmlspecialchars($spec); ?>"><?php echo htmlspecialchars($spec); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Loading Indicators -->
    <div id="doctorListSpinner" class="spinner-container" style="display: none;">
        <div class="spinner"></div>
    </div>

    <!-- Doctors Listing Grid -->
    <div class="doctors-grid" id="doctorsContainer">
        <!-- Rendered via AJAX -->
    </div>
</div>

<!-- Load Custom JS File after footer references to execute jQuery searches -->
<?php
// Register the specific JS files for booking and browsing
$extra_js = ["appointments.js"];
include_once __DIR__ . '/../includes/footer.php';
?>

<script>
    $(document).ready(function() {
        const searchInput = $('#searchName');
        const specSelect = $('#filterSpecialization');
        const container = $('#doctorsContainer');
        const spinner = $('#doctorListSpinner');

        // Function to perform AJAX search
        function fetchDoctors() {
            const query = searchInput.val();
            const specialization = specSelect.val();
            
            // Show Spinner
            spinner.show();
            container.hide();

            $.ajax({
                url: '../api/search_doctors.php',
                type: 'GET',
                data: {
                    q: query,
                    specialization: specialization
                },
                dataType: 'json',
                success: function(data) {
                    spinner.hide();
                    container.show();
                    container.empty();

                    if (data.length === 0) {
                        container.html(`
                            <div class="empty-state w-100">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <p>No doctors match your search filters.</p>
                            </div>
                        `);
                        return;
                    }

                    // Loop through doctor profiles and render cards
                    data.forEach(function(doc) {
                        const avatar = doc.profile_photo ? `../uploads/profile_photos/${doc.profile_photo}` : '../assets/images/default-avatar.png';
                        const experience = doc.years_experience + (doc.years_experience === 1 ? ' Year' : ' Years') + ' Exp';
                        const fee = '$' + parseFloat(doc.consultation_fee).toFixed(2);
                        
                        const cardHtml = `
                            <div class="card card--doctor">
                                <div class="card--doctor__badge">${experience}</div>
                                <div class="card--doctor__photo">
                                    <img src="${avatar}" alt="${doc.full_name}">
                                </div>
                                <div class="card--doctor__body">
                                    <h3 class="name">${doc.full_name}</h3>
                                    <p class="specialty">${doc.specialization}</p>
                                    <p class="bio">${doc.bio ? doc.bio : 'No profile description available.'}</p>
                                    <div class="meta">
                                        <div class="fee">
                                            <span class="label">Consultation Fee</span>
                                            <span class="value">${fee}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card--doctor__footer">
                                    <a href="book_appointment.php?doctor_id=${doc.id}" class="btn btn--primary btn--block">Book Appointment</a>
                                </div>
                            </div>
                        `;
                        container.append(cardHtml);
                    });
                },
                error: function(xhr, status, error) {
                    spinner.hide();
                    container.show();
                    container.html(`
                        <div class="alert alert--danger">
                            An error occurred while loading doctor profiles. Please try again later.
                        </div>
                    `);
                }
            });
        }

        // Event Listeners
        searchInput.on('keyup', debounce(fetchDoctors, 300));
        specSelect.on('change', fetchDoctors);

        // Initial Load
        fetchDoctors();

        // Simple debounce function to prevent rapid API hitting
        function debounce(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }
    });
</script>
