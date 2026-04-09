<?php
session_start();
require 'dbh.inc.php'; 

header('Content-Type: text/plain');

if (!isset($_SESSION['userId'])) {
    echo 0;
    exit();
}

$currentUserId = $_SESSION['userId'];
$total_alert_count = 0;

// SQL to count ALL unread alerts/mentions from the new 'notifications' table
$sql = "SELECT COUNT(id) AS unread_alert_count
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
          AND notification_type IN ('mention','reaction')";

$stmt = mysqli_stmt_init($conn);

if (mysqli_stmt_prepare($stmt, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $currentUserId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $total_alert_count = $row['unread_alert_count']; 
    }
} else {
    error_log("SQL Prepare Error in get_alert_count_ajax.php: " . mysqli_error($conn));
}

// Echo the final total count for the alert badge
echo $total_alert_count;

mysqli_close($conn);
?>