<?php
session_start();
require 'dbh.inc.php'; 

header('Content-Type: text/plain');

if (!isset($_SESSION['userId'])) {
    echo 0;
    exit();
}

$currentUserId = $_SESSION['userId'];

// ONLY count unread DIRECT MESSAGES (from 'messages' table)
// DO NOT include notifications here - they have their own badge on the bell icon
$sql_msg = "SELECT COUNT(id) AS unread_messages_count
            FROM messages m
            WHERE m.user_to = ? AND m.msg_read = 0";

$stmt_msg = mysqli_stmt_init($conn);
if (mysqli_stmt_prepare($stmt_msg, $sql_msg)) {
    mysqli_stmt_bind_param($stmt_msg, "s", $currentUserId);
    mysqli_stmt_execute($stmt_msg);
    $result_msg = mysqli_stmt_get_result($stmt_msg);
    $row_msg = mysqli_fetch_assoc($result_msg);
    echo $row_msg['unread_messages_count'];
} else {
    echo 0;
}

mysqli_close($conn);
?>