/**
 * Form Validation Module
 * Runs real-time and submit-time checks on authentication, booking, and profile forms.
 */

$(document).ready(function() {
    
    // Helper: Show error under element
    function showError(elementId, message) {
        const errorDiv = $(`#${elementId}-error`);
        if (errorDiv.length) {
            errorDiv.text(message).show();
            $(`#${elementId}`).addClass('is-invalid');
        }
    }

    // Helper: Clear error under element
    function clearError(elementId) {
        const errorDiv = $(`#${elementId}-error`);
        if (errorDiv.length) {
            errorDiv.hide().text('');
            $(`#${elementId}`).removeClass('is-invalid');
        }
    }

    // Clear errors dynamically on input change
    $('input, select, textarea').on('input change', function() {
        const id = $(this).attr('id');
        if (id) {
            clearError(id);
        }
    });

    // 1. Validation: registerForm
    $('#registerForm').on('submit', function(e) {
        let hasErrors = false;
        
        // Clean previous errors
        $('.error-msg').hide().text('');
        $('input, select, textarea').removeClass('is-invalid');

        const role = $('#role').val();
        const fullName = $('#full_name').val().trim();
        const email = $('#email').val().trim();
        const phone = $('#phone').val().trim();
        const password = $('#password').val();
        const confirmPassword = $('#confirm_password').val();

        // Check Full Name
        if (fullName === '') {
            showError('full_name', 'Full Name is required.');
            hasErrors = true;
        }

        // Check Email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (email === '') {
            showError('email', 'Email Address is required.');
            hasErrors = true;
        } else if (!emailRegex.test(email)) {
            showError('email', 'Please enter a valid email address.');
            hasErrors = true;
        }

        // Check Phone (Optional but format check if not empty)
        if (phone !== '') {
            const phoneRegex = /^\+?[0-9\s\-()]{7,20}$/;
            if (!phoneRegex.test(phone)) {
                showError('phone', 'Please enter a valid phone number.');
                hasErrors = true;
            }
        }

        // Check Password
        if (password.length < 12) {
            showError('password', 'Password must be at least 12 characters long.');
            hasErrors = true;
        }

        // Check Confirm Password
        if (confirmPassword !== password) {
            showError('confirm_password', 'Passwords do not match.');
            hasErrors = true;
        }

        // Doctor Conditional Check
        if (role === 'doctor') {
            const spec = $('#specialization').val().trim();
            const license = $('#license_number').val().trim();
            const bio = $('#bio').val().trim();

            if (spec === '') {
                showError('specialization', 'Medical specialty is required for Doctors.');
                hasErrors = true;
            }
            if (license === '') {
                showError('license_number', 'Medical license number is required for Doctors.');
                hasErrors = true;
            }
            if (bio === '') {
                showError('bio', 'Biography details are required for Doctors.');
                hasErrors = true;
            }
        }

        if (hasErrors) {
            e.preventDefault();
        }
    });

    // 2. Validation: loginForm
    $('#loginForm').on('submit', function(e) {
        let hasErrors = false;
        $('.error-msg').hide().text('');

        const email = $('#email').val().trim();
        const password = $('#password').val();

        if (email === '') {
            showError('email', 'Email Address is required.');
            hasErrors = true;
        }
        if (password === '') {
            showError('password', 'Password is required.');
            hasErrors = true;
        }

        if (hasErrors) {
            e.preventDefault();
        }
    });

    // 3. Validation: bookingForm
    $('#bookingForm').on('submit', function(e) {
        let hasErrors = false;
        $('.error-msg').hide().text('');

        const doctorId = $('#doctor_id').val();
        const date = $('#appointment_date').val();
        const time = $('#appointment_time').val();
        const reason = $('#reason').val().trim();

        if (!doctorId) {
            showError('doctor_id', 'Please select a practitioner.');
            hasErrors = true;
        }
        if (!date) {
            showError('appointment_date', 'Please select a reservation date.');
            hasErrors = true;
        }
        if (!time) {
            showError('appointment_time', 'Please select one of the available time slots.');
            hasErrors = true;
        }
        if (reason === '') {
            showError('reason', 'Please explain your reason for this consultation.');
            hasErrors = true;
        }

        if (hasErrors) {
            e.preventDefault();
        }
    });

    // 4. Validation: uploadForm (Patient Documents)
    $('#uploadForm').on('submit', function(e) {
        let hasErrors = false;
        $('.error-msg').hide().text('');

        const description = $('#description').val().trim();
        const fileInput = document.getElementById('medical_file');

        if (description === '') {
            showError('description', 'Title / Label is required.');
            hasErrors = true;
        }

        if (fileInput && fileInput.files.length === 0) {
            showError('medical_file', 'Please choose a document to upload.');
            hasErrors = true;
        } else if (fileInput && fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const ext = file.name.split('.').pop().toLowerCase();
            const allowed = ['pdf', 'png', 'jpg', 'jpeg'];
            
            if (!allowed.includes(ext)) {
                showError('medical_file', 'Invalid file type extension. Only PDF, PNG, JPG, JPEG allowed.');
                hasErrors = true;
            }

            if (file.size > 5 * 1024 * 1024) {
                showError('medical_file', 'File size exceeds maximum limit of 5MB.');
                hasErrors = true;
            }
        }

        if (hasErrors) {
            e.preventDefault();
        }
    });

    // 5. Validation: diagnosisForm (Doctor record log)
    $('#diagnosisForm').on('submit', function(e) {
        let hasErrors = false;
        $('.error-msg').hide().text('');

        const diagnosis = $('#diagnosis').val().trim();
        const prescription = $('#prescription').val().trim();

        if (diagnosis === '') {
            showError('diagnosis', 'Diagnosis findings are required.');
            hasErrors = true;
        }
        if (prescription === '') {
            showError('prescription', 'Prescription medication instructions are required.');
            hasErrors = true;
        }

        if (hasErrors) {
            e.preventDefault();
        }
    });
});
