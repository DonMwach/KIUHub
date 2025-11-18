<?php
session_start();
require 'dbh.inc.php'; 

header('Content-Type: text/plain');

if (!isset($_SESSION['userId'])) {
    echo 0;
    exit();
}

$currentUserId = $_SESSION['userId'];
$total_unread_count = 0;

// 1. Get Unread Messages (from 'messages' table) 
// *** MODIFIED: Now counts ALL individual unread messages, not just unique conversations ***
$sql_msg = "SELECT COUNT(id) AS unread_messages_count
            FROM messages m
            WHERE m.user_to = ? AND m.msg_read = 0";

$stmt_msg = mysqli_stmt_init($conn);
if (mysqli_stmt_prepare($stmt_msg, $sql_msg)) {
    mysqli_stmt_bind_param($stmt_msg, "s", $currentUserId);
    mysqli_stmt_execute($stmt_msg);
    $result_msg = mysqli_stmt_get_result($stmt_msg);
    $row_msg = mysqli_fetch_assoc($result_msg);
    // Messages are now summed as individual messages for the badge
    $total_unread_count += $row_msg['unread_messages_count']; 
}

// Echo the final total count
echo $total_unread_count;

mysqli_close($conn);
?>