<?php
/**
 * Application Layout Footer Include
 * Closes structural tags, renders custom confirm modals, and imports JS libraries/modules.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? null;
$current_uri = $_SERVER['REQUEST_URI'];
$is_subfolder = (strpos($current_uri, '/patient/') !== false || 
                 strpos($current_uri, '/doctor/') !== false || 
                 strpos($current_uri, '/admin/') !== false ||
                 strpos($current_uri, '/auth/') !== false);

$base_path = $is_subfolder ? '../' : './';
?>
    <?php if ($user_id): ?>
        </main> <!-- /.app-main-content -->
    </div> <!-- /.app-layout -->
    <?php endif; ?>

    <!-- Custom System Confirmation Modal (Sleek Vanilla JS, accessibility compliant) -->
    <div id="confirmModal" class="modal-overlay" aria-hidden="true" role="dialog" aria-labelledby="confirmModalTitle" aria-describedby="confirmModalMessage">
        <div class="modal-card">
            <div class="modal-card__header">
                <h3 id="confirmModalTitle">Confirm Action</h3>
                <button class="modal-card__close" id="closeConfirmModal" aria-label="Close dialog">&times;</button>
            </div>
            <div class="modal-card__body">
                <p id="confirmModalMessage">Are you sure you want to proceed with this action?</p>
            </div>
            <div class="modal-card__footer">
                <button type="button" class="btn btn--outline" id="confirmModalCancelBtn">Cancel</button>
                <button type="button" class="btn btn--danger" id="confirmModalConfirmBtn">Confirm</button>
            </div>
        </div>
    </div>

    <!-- System-wide Toast Alerts Container -->
    <div id="toastContainer" class="toast-container" aria-live="polite"></div>

    <!-- Core Scripting Dependencies -->
    <!-- jQuery CDN (Allowed for AJAX and DOM helpers) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    
    <!-- Custom Application Javascript Files -->
    <script src="<?php echo $base_path; ?>assets/js/main.js"></script>
    <script src="<?php echo $base_path; ?>assets/js/validation.js"></script>
    
    <?php if ($user_id): ?>
        <script src="<?php echo $base_path; ?>assets/js/notifications.js"></script>
    <?php endif; ?>

    <!-- Load Page Specific Scripts -->
    <?php if (isset($extra_js)): ?>
        <?php foreach ($extra_js as $js_file): ?>
            <script src="<?php echo $base_path; ?>assets/js/<?php echo $js_file; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
