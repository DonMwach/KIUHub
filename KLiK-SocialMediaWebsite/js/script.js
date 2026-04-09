$(document).ready(function(){
    
    // Function to refresh the message history and scroll to the bottom
    function refreshMessageHistory(forceScrollToBottom) {
        var c_id = $("#conversation_id").val();
        if (c_id) {
            // Store current scroll position
            var msgHistory = $(".msg_history");
            var wasAtBottom = msgHistory.scrollTop() + msgHistory.innerHeight() >= msgHistory[0].scrollHeight - 10;

            // Loads the current chat content
            msgHistory.load("includes/get_message_ajax.php?c_id="+c_id, function() {
                // Scroll to bottom if user was already at the bottom, or if forced (like after sending a message)
                if (wasAtBottom || forceScrollToBottom) {
                    msgHistory.scrollTop(msgHistory[0].scrollHeight);
                }
            });
        }
    }
    
    // NEW FUNCTION: Refreshes the chat list (left panel) to update unread counts and bolding
    function refreshChatList() {
        // Only refresh the chat list container if it exists on the page
        if ($('#chatListContainer').length) {
            // We use .get() to fetch the list content
            $.get("includes/get_chat_list_ajax.php", function(data) {
                $('#chatListContainer').html(data);
                
                // After refresh, attempt to scroll the active chat back into view
                var activeChat = $('.chat_list.active_chat');
                if (activeChat.length) {
                    var container = $('#chatListContainer');
                    container.scrollTop(
                        activeChat.offset().top - container.offset().top + container.scrollTop() - (container.height() / 2)
                    );
                }
            });
        }
    }

    // Function to update the dedicated message badge (Envelope Icon)
    function updateMessageBadge() {
        $.get("includes/get_unread_count_ajax.php", function(count) {
            var badge = $("#message-badge"); 
            if (count > 0) {
                // Update message badge: Count of individual unread messages
                badge.text(count).removeClass('d-none'); 
            } else {
                badge.text('').addClass('d-none'); 
            }
        });
    }

    // Function to update the general alert/mention badge (Bell Icon)
    function updateAlertBadge() {
        $.get("includes/get_alert_count_ajax.php", function(count) {
            var badge = $("#alert-badge"); 
            if (count > 0) {
                // Update alert badge: Count of unread alerts/mentions
                badge.text(count).removeClass('d-none'); 
            } else {
                badge.text('').addClass('d-none'); 
            }
        });
    }

    // NEW FUNCTION (re-added): Loads the list of notifications into a container
    function loadNotifications(containerId) {
        $.get("includes/get_notifications_ajax.php", function(data) {
            $(containerId).html(data);
        });
    }

    // NEW HANDLER (re-added): Mark a single site notification as read when clicked
    $(document).on('click', '.notification-unread[data-type="notification"]', function() {
        var notificationId = $(this).data('id');
        var $el = $(this);
        
        // Mark as read in DB and visually update
        $.post("includes/mark_single_read_ajax.php", { id: notificationId }, function(response) {
            if (response.trim() === 'Success') {
                $el.removeClass('notification-unread');
                // Immediately refresh badge counts
                updateAlertBadge();
                updateMessageBadge();
            } else {
                 console.error("Failed to mark notification as read:", response);
            }
        });
    });

    // NEW HANDLER (re-added): Mark ALL notifications as read (used on the dedicated page)
    $(document).on('click', '#mark-all-read-btn', function(e) {
        e.preventDefault();
        
        $.post("includes/mark_all_read_ajax.php", function(response) {
            if (response.trim() === 'Success') {
                // Clear badges and reload the list instantly
                updateMessageBadge();
                updateAlertBadge();
                loadNotifications('#notifications-list-page'); // Reload list on the page
                $('#notifications-list').find('.notifications-container').find('.notification-unread').removeClass('notification-unread'); // Visual update on the dropdown if open
            } else {
                 alert("Failed to mark all as read.");
            }
        });
    });
    
    // =========================================================================
    // 1. Initial Load: Scroll the active chat into view in the chat list (Left Panel)
    var activeChat = $('.chat_list.active_chat');
    if (activeChat.length) {
        var container = $('#chatListContainer');
        // Scroll the container so the active chat is visible (and roughly centered)
        container.scrollTop(
            activeChat.offset().top - container.offset().top + container.scrollTop() - (container.height() / 2)
        );
    }
    // =========================================================================
    
    /* Post message via AJAX */
    $("#reply").on("click", function()
    {
        var message = $.trim($("#message").val()),
            conversation_id = $.trim($("#conversation_id").val()),
            user_form = $.trim($("#user_form").val()),
            user_to = $.trim($("#user_to").val());
    
        if((message != "") && (user_form != "") && (user_to != ""))
        {
            
            $.post("includes/post_message_ajax.php",{message:message,conversation_id:conversation_id,user_form:user_form,user_to:user_to}, function(data){
                if (data.indexOf("Posted::") === 0) {
                    var newCid = data.replace("Posted::", "").trim();
                    if (newCid !== "") {
                        $("#conversation_id").val(newCid);
                    }
                }

                $("#message").val(""); // Clear the message box

                // Force an immediate refresh after sending the message and scroll to bottom
                refreshMessageHistory(true);
                // *** NEW: Refresh the chat list immediately ***
                refreshChatList();
                // Also update badges immediately
                updateMessageBadge();
            });
        }
    });


    // Initial scroll of message history to the bottom (only on first load)
    if ($(".msg_history").length) {
        $(".msg_history").scrollTop($(".msg_history")[0].scrollHeight);
    }

    // Initial load for the notifications page if we are on it (re-added)
    if ($('#notifications-list-page').length) {
        loadNotifications('#notifications-list-page');
    }

    // Get new data and update all counts every 500ms
    setInterval(function()
    {
        // 1. Update the current chat history window (receiving new messages)
        refreshMessageHistory();

        // 2. *** NEW: Update the CHAT LIST (left panel) to show unread counts/bolding ***
        refreshChatList(); 

        // 3. Update the dedicated MESSAGE badge (navbar envelope)
        updateMessageBadge();
        
        // 4. Update the general ALERT/MENTION badge (navbar bell)
        updateAlertBadge();
        
        // 5. Update the notifications list if the dropdown is open OR we are on the page (re-added)
        if ($('#notificationDropdown').parent().hasClass('show')) {
            loadNotifications('#notifications-list .notifications-container');
        } else if ($('#notifications-list-page').length) {
             loadNotifications('#notifications-list-page');
        }
        
    }, 500);

    // Load notifications only when the dropdown is shown (better performance) (re-added)
    $('#notificationDropdown').parent().on('show.bs.dropdown', function () {
        loadNotifications('#notifications-list .notifications-container');
    });

});

/* Event Like/Unlike via AJAX */
$(document).on('click', '.event-like-link', function(e) {
    e.preventDefault(); // Stop the link from navigating and refreshing the page

    var $link = $(this);
    var url = $link.attr('href'); // Get the full URL (e.g., includes/event-vote.inc.php?id=X&vote=Y&page=forum)
    var $icon = $link.find('i');
    var $text = $link; // Using $link itself as it contains the text content
    
    // Perform the AJAX request
    $.get(url, function(response) {
        // Assuming your PHP script returns 'Success' or a new like count 
        // A simple GET request often returns the entire page, so let's rely on success status and client-side update
        
        // 1. Get current count from the text (e.g., "5 Likes")
        var currentLikesText = $text.text().trim();
        var currentCount = parseInt(currentLikesText.split(' ')[0]) || 0;
        
        var eventId = new URLSearchParams(url).get('id');
        var nextVoteAction = new URLSearchParams(url).get('vote');

        if (nextVoteAction === '1') { // Was UNLIKED, now LIKING
            // Update icon and color to LIKED (filled heart, orange)
            $icon.removeClass('fa-heart-o').addClass('fa-heart');
            $link.removeClass('text-muted').addClass('text-orange');
            
            // Increment the count
            currentCount++;
            
            // Update the link's href to the UNLIKE action (vote=0)
            $link.attr('href', 'includes/event-vote.inc.php?id=' + eventId + '&vote=0&page=forum');

        } else if (nextVoteAction === '0') { // Was LIKED, now UNLIKING
            // Update icon and color to UNLIKED (outline heart, muted)
            $icon.removeClass('fa-heart').addClass('fa-heart-o');
            $link.removeClass('text-orange').addClass('text-muted');
            
            // Decrement the count (ensure it doesn't go below zero)
            currentCount = Math.max(0, currentCount - 1);

            // Update the link's href to the LIKE action (vote=1)
            $link.attr('href', 'includes/event-vote.inc.php?id=' + eventId + '&vote=1&page=forum');
        }

        // Update the display text with the new count
        $text.html('<i class="fa ' + $icon.attr('class').match(/fa-\w+/)[0] + ' mr-1"></i> ' + currentCount + ' Likes');
        
        // You might want to remove the 'page=forum' parameter if it's only for the redirect in PHP
        // For this client-side example, we'll keep the logic simple.
        
    }).fail(function() {
        // Handle error if the AJAX call fails
        console.error("Failed to process like/unlike action.");
    });
});