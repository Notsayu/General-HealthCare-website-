/**
 * Notifications Client-side Controller
 * Fetches notifications on load, controls bell dropdowns, and triggers read status updates.
 */

$(document).ready(function() {
    const bellBtn = $('#notificationBell');
    const dropdown = $('#notificationDropdown');
    const badge = $('#notificationBadge');
    const list = $('#notificationList');
    const markAllBtn = $('#markAllReadBtn');

    // 1. Fetch Notifications and Update navbar badge
    function loadNotifications() {
        // Resolve correct relative API path based on current URL subfolder depth
        const isSubfolder = window.location.pathname.includes('/patient/') || 
                            window.location.pathname.includes('/doctor/') || 
                            window.location.pathname.includes('/admin/') || 
                            window.location.pathname.includes('/auth/');
        const apiBase = isSubfolder ? '../api/' : 'api/';

        $.ajax({
            url: apiBase + 'get_notifications.php',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                // Update badge
                const count = response.unread_count;
                if (count > 0) {
                    badge.text(count).show();
                } else {
                    badge.hide().text('0');
                }

                // Render list items
                list.empty();
                const notifications = response.notifications;
                
                if (notifications.length === 0) {
                    list.html('<p class="empty-state">No new notifications.</p>');
                    markAllBtn.hide();
                    return;
                }

                markAllBtn.show();

                notifications.forEach(function(item) {
                    const unreadClass = item.is_read ? '' : 'notification-item--unread';
                    const timeAgo = formatTimeAgo(item.created_at);
                    
                    const itemHtml = `
                        <div class="notification-item ${unreadClass}" data-id="${item.id}" role="button" tabindex="0">
                            <p class="notification-item__message">${item.message}</p>
                            <span class="notification-item__time">${timeAgo}</span>
                        </div>
                    `;
                    list.append(itemHtml);
                });

                // Attach click listeners to individual items
                $('.notification-item').off('click').on('click', function() {
                    const id = $(this).data('id');
                    const itemElement = $(this);
                    
                    if (itemElement.hasClass('notification-item--unread')) {
                        markAsRead(id, itemElement, apiBase);
                    }
                });
            },
            error: function() {
                console.log("Failed to load user notifications.");
            }
        });
    }

    // 2. Mark Single Notification as Read
    function markAsRead(id, element, apiBase) {
        $.ajax({
            url: apiBase + 'mark_notification.php',
            type: 'POST',
            data: JSON.stringify({ notification_id: id }),
            contentType: 'application/json',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    element.removeClass('notification-item--unread');
                    // Decrease unread count badge
                    let currentCount = parseInt(badge.text()) - 1;
                    if (currentCount > 0) {
                        badge.text(currentCount);
                    } else {
                        badge.hide().text('0');
                    }
                }
            }
        });
    }

    // 3. Mark All Notifications as Read
    markAllBtn.on('click', function(e) {
        e.stopPropagation();
        const isSubfolder = window.location.pathname.includes('/patient/') || 
                            window.location.pathname.includes('/doctor/') || 
                            window.location.pathname.includes('/admin/');
        const apiBase = isSubfolder ? '../api/' : 'api/';

        $.ajax({
            url: apiBase + 'mark_notification.php',
            type: 'POST',
            data: JSON.stringify({ all: true }),
            contentType: 'application/json',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('.notification-item').removeClass('notification-item--unread');
                    badge.hide().text('0');
                    showToast("All notifications marked as read.", "success");
                    loadNotifications();
                }
            }
        });
    });

    // 4. Toggle Dropdown Overlay Display
    if (bellBtn.length && dropdown.length) {
        bellBtn.on('click', function(e) {
            e.stopPropagation();
            const expanded = bellBtn.attr('aria-expanded') === 'true';
            bellBtn.attr('aria-expanded', !expanded);
            dropdown.toggleClass('active');
            
            // Reload notifications list on toggle open
            if (!expanded) {
                loadNotifications();
            }
        });

        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!dropdown.is(e.target) && dropdown.has(e.target).length === 0 && !bellBtn.is(e.target) && bellBtn.has(e.target).length === 0) {
                dropdown.removeClass('active');
                bellBtn.attr('aria-expanded', 'false');
            }
        });
    }

    // Initial Load on Page Open
    if (bellBtn.length) {
        loadNotifications();
        // Poll every 30 seconds for new notifications
        setInterval(loadNotifications, 30000);
    }

    // Helper: Format DB time into relative text
    function formatTimeAgo(dateStr) {
        const date = new Date(dateStr.replace(/-/g, "/")); // Cross browser compatibility
        const seconds = Math.floor((new Date() - date) / 1000);
        
        let interval = Math.floor(seconds / 31536000);
        if (interval >= 1) return interval + (interval === 1 ? " year ago" : " years ago");
        
        interval = Math.floor(seconds / 2592000);
        if (interval >= 1) return interval + (interval === 1 ? " month ago" : " months ago");
        
        interval = Math.floor(seconds / 86400);
        if (interval >= 1) return interval + (interval === 1 ? " day ago" : " days ago");
        
        interval = Math.floor(seconds / 3600);
        if (interval >= 1) return interval + (interval === 1 ? " hour ago" : " hours ago");
        
        interval = Math.floor(seconds / 60);
        if (interval >= 1) return interval + (interval === 1 ? " min ago" : " mins ago");
        
        return seconds < 10 ? "just now" : Math.floor(seconds) + " seconds ago";
    }
});
