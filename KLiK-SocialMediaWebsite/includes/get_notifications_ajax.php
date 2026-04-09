<?php
session_start();
require 'dbh.inc.php';

header('Content-Type: text/html; charset=UTF-8');

if (!isset($_SESSION['userId'])) {
    echo '<div class="p-4 text-center text-secondary">You must be logged in to view notifications.</div>';
    exit();
}

$currentUserId = $_SESSION['userId'];

$sql = "SELECT id, notification_type, notification_text, notification_link, is_read, created_at 
        FROM notifications 
        WHERE user_id = ? 
          AND notification_type IN ('mention','reaction') 
        ORDER BY is_read ASC, created_at DESC ";

$stmt = mysqli_stmt_init($conn);
if (!mysqli_stmt_prepare($stmt, $sql)) {
    error_log("SQL Prepare Error in get_notifications_ajax.php: " . mysqli_error($conn));
    echo '<div class="p-4 text-center text-secondary">Unable to load notifications.</div>';
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $currentUserId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    echo '<div class="p-4 text-center text-secondary">No mentions or reactions yet.</div>';
    exit();
}

while ($row = mysqli_fetch_assoc($result)) {
    $isUnread = $row['is_read'] == 0;
    $itemClass = $isUnread ? 'list-group-item-action notification-item notification-unread' : 'list-group-item-action notification-item';
    $itemClass .= ' d-flex justify-content-between align-items-start';
    $badge = $isUnread ? '<span class="badge badge-warning badge-pill ml-2">New</span>' : '';
    $time = date('M d H:i', strtotime($row['created_at']));

    echo '<a href="' . htmlspecialchars($row['notification_link']) . '" '
        . 'class="list-group-item list-group-item-light ' . $itemClass . '" '
        . 'data-id="' . htmlspecialchars($row['id']) . '" '
        . 'data-type="notification">';
    echo '<div class="notification-body">';
    echo '<div class="notification-text">' . htmlspecialchars($row['notification_text']) . '</div>';
    echo '<small class="text-muted">' . htmlspecialchars($time) . '</small>';
    echo '</div>';
    echo $badge;
    echo '</a>';
}

mysqli_close($conn);
