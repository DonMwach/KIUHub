$(document).ready(function(){
    // Ensure dropdown works - click to toggle
    $('#navbarDropdown').on('click', function(e) {
        e.preventDefault();
        $(this).parent().toggleClass('show');
        $(this).siblings('.dropdown-menu').toggleClass('show');
    });

    // Close dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.nav-item.dropdown').length) {
            $('.nav-item.dropdown').removeClass('show');
            $('.dropdown-menu').removeClass('show');
        }
    });

    // Global badge update functions
    window.updateMessageBadge = function() {
        $.get("includes/get_unread_count_ajax.php", function(count) {
            var badge = $("#message-badge");
            if (count > 0) {
                badge.text(count).removeClass('d-none');
            } else {
                badge.text('').addClass('d-none');
            }
        });
    };

    window.updateAlertBadge = function() {
        $.get("includes/get_alert_count_ajax.php", function(count) {
            var badge = $("#alert-badge");
            if (count > 0) {
                badge.text(count).removeClass('d-none');
            } else {
                badge.text('').addClass('d-none');
            }
        });
    };

    // Function to load notifications if on notifications page
    window.loadNotifications = function(containerId) {
        $.get("includes/get_notifications_ajax.php", function(data) {
            $(containerId).html(data);
        });
    };

    // Update badges every 10 seconds on all pages for real-time visibility
    setInterval(function() {
        updateMessageBadge();
        updateAlertBadge();
        
        // Also reload notifications if on the notifications page
        if ($('#notifications-list-page').length) {
            loadNotifications('#notifications-list-page');
        }
    }, 10000);

    // Initial badge update when page loads
    updateMessageBadge();
    updateAlertBadge();
    
    // Load notifications if on notifications page
    if ($('#notifications-list-page').length) {
        loadNotifications('#notifications-list-page');
    }
});