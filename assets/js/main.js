/**
 * Global Javascript Controller
 * Configures mobile sidebars, custom confirm dialog overlays, and toast alerts.
 */

$(document).ready(function() {
    // 1. Mobile Sidebar Navigation Toggler
    const sidebar = $('#appSidebar');
    const toggleBtn = $('#sidebarToggle');

    if (toggleBtn.length && sidebar.length) {
        toggleBtn.on('click', function(e) {
            e.stopPropagation();
            sidebar.toggleClass('active');
        });

        // Close sidebar when clicking outside of it on mobile
        $(document).on('click', function(e) {
            if ($(window).width() <= 992) {
                if (!sidebar.is(e.target) && sidebar.has(e.target).length === 0 && !toggleBtn.is(e.target) && toggleBtn.has(e.target).length === 0) {
                    sidebar.removeClass('active');
                }
            }
        });
    }

    // 1b. Public Nav Mobile Menu Toggler
    const publicNavToggle = $('#publicNavToggle');
    const publicNav = $('#publicNav');

    if (publicNavToggle.length && publicNav.length) {
        publicNavToggle.on('click', function(e) {
            e.stopPropagation();
            publicNav.toggleClass('active');
        });

        // Close public nav when clicking outside
        $(document).on('click', function(e) {
            if ($(window).width() <= 992) {
                if (!publicNav.is(e.target) && publicNav.has(e.target).length === 0 && !publicNavToggle.is(e.target) && publicNavToggle.has(e.target).length === 0) {
                    publicNav.removeClass('active');
                }
            }
        });
    }
});

// 2. Global Toast Alerts Stack
function showToast(message, type = 'success') {
    const container = $('#toastContainer');
    if (!container.length) return;

    // Build Toast DOM
    const toastId = 'toast-' + Math.random().toString(36).substr(2, 9);
    const typeClass = type === 'error' ? 'toast--error' : 'toast--success';
    
    const toastHtml = `
        <div class="toast ${typeClass}" id="${toastId}" role="alert">
            <span>${message}</span>
            <button type="button" class="toast__close" aria-label="Close alert">&times;</button>
        </div>
    `;

    container.append(toastHtml);
    const toastElement = $(`#${toastId}`);

    // Auto dismiss after 3 seconds
    const dismissTimer = setTimeout(() => {
        dismissToast(toastElement);
    }, 3000);

    // Manual dismiss on click
    toastElement.find('.toast__close').on('click', function() {
        clearTimeout(dismissTimer);
        dismissToast(toastElement);
    });
}

function dismissToast(element) {
    element.css('animation', 'fadeOut 0.3s ease forwards');
    setTimeout(() => {
        element.remove();
    }, 300);
}

// 3. Reusable System Confirmation Modal (Custom overlays, no alert/confirm)
let confirmCallbackActive = null;

function openConfirmModal(title, message, confirmCallback) {
    const modal = $('#confirmModal');
    if (!modal.length) return;

    // Set text contents
    $('#confirmModalTitle').text(title);
    $('#confirmModalMessage').text(message);

    // Save active callback reference
    confirmCallbackActive = confirmCallback;

    // Show modal
    modal.addClass('active').attr('aria-hidden', 'false');

    // Focus on cancel button for accessibility
    setTimeout(() => {
        $('#confirmModalCancelBtn').focus();
    }, 100);
}

function closeConfirmModal() {
    const modal = $('#confirmModal');
    if (!modal.length) return;

    modal.removeClass('active').attr('aria-hidden', 'true');
    confirmCallbackActive = null;
}

// Attach event listeners for Modal Buttons
$(document).ready(function() {
    const modal = $('#confirmModal');
    if (!modal.length) return;

    // Close on Cancel click
    $('#confirmModalCancelBtn, #closeConfirmModal').on('click', function() {
        closeConfirmModal();
    });

    // Close when clicking outside card overlay
    modal.on('click', function(e) {
        if ($(e.target).is(modal)) {
            closeConfirmModal();
        }
    });

    // Handle Confirm click
    $('#confirmModalConfirmBtn').on('click', function() {
        if (typeof confirmCallbackActive === 'function') {
            confirmCallbackActive();
        }
        closeConfirmModal();
    });

    // Close on Escape key press
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && modal.hasClass('active')) {
            closeConfirmModal();
        }
    });
});
