<?php
// Example of how to log a notification when a mention occurs
function logNotification($conn, $recipientUserId, $notifierUserId, $link, $text) {
    
    $sql = "INSERT INTO notifications (user_id, notification_type, source_id, notification_text, notification_link) 
            VALUES (?, 'mention', ?, ?, ?)";
            
    $stmt = mysqli_stmt_init($conn);

    if (mysqli_stmt_prepare($stmt, $sql)) {
        // Assume $notifierUserId is the ID of the user who made the mention
        mysqli_stmt_bind_param($stmt, "siss", 
            $recipientUserId, // The user who will see the badge count increase
            $notifierUserId,  // The user who triggered the event
            $text,            // e.g., "UserX mentioned you in a post."
            $link             // e.g., "post.php?id=123"
        );
        mysqli_stmt_execute($stmt);
        return true;
    }
    return false;
}

// Example usage inside your processing script (e.g., after posting a comment):
// $mentionedUserId = 5; 
// $currentPostId = 123;
// $currentUserId = $_SESSION['userId'];
// $mentionText = "You were mentioned in a post by " . $_SESSION['userUid'] . ".";
// $mentionLink = "post.php?id=" . $currentPostId;
// logNotification($conn, $mentionedUserId, $currentUserId, $mentionLink, $mentionText);
?>