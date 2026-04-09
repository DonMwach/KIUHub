<?php
session_start();
require 'dbh.inc.php';

header('Content-Type: text/plain');

if (!isset($_SESSION['userId'])) {
    echo 'Error';
    exit();
}

$currentUserId = $_SESSION['userId'];

$sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND notification_type IN ('mention','reaction')";
$stmt = mysqli_stmt_init($conn);

if (!mysqli_stmt_prepare($stmt, $sql)) {
    echo 'Error';
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $currentUserId);
if (mysqli_stmt_execute($stmt)) {
    echo 'Success';
} else {
    echo 'Error';
}

mysqli_close($conn);
