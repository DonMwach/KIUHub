<?php
function logNotification($conn, $recipientUserId, $triggerUserId, $notificationType, $sourceType, $sourceId, $notificationText, $notificationLink) {
    $sql = "INSERT INTO notifications (user_id, triggered_by, notification_type, source_type, source_id, notification_text, notification_link) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_stmt_init($conn);

    if (!mysqli_stmt_prepare($stmt, $sql)) {
        error_log('Notification helper prepare failed: ' . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param($stmt, "iississ",
        $recipientUserId,
        $triggerUserId,
        $notificationType,
        $sourceType,
        $sourceId,
        $notificationText,
        $notificationLink
    );

    return mysqli_stmt_execute($stmt);
}
