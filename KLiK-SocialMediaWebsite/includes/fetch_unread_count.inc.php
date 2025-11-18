<?php
session_start();
// Use the relative path to dbh.inc.php from inside the includes folder
require '../includes/dbh.inc.php'; 

header('Content-Type: application/json');

$response = ['success' => false, 'count' => 0];

if (!isset($_SESSION['userId'])) {
    // Return 0 count if the user is not logged in
    echo json_encode($response);
    exit();
}

$currentUserId = $_SESSION['userId'];

// Query to count all unread messages sent TO the current user
$sql = "SELECT COUNT(id) AS unread_total 
        FROM messages 
        WHERE user_to = ? AND msg_read = 0";

$stmt = mysqli_stmt_init($conn);

if (mysqli_stmt_prepare($stmt, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $currentUserId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $response['success'] = true;
        $response['count'] = (int)$row['unread_total'];
    }
    mysqli_stmt_close($stmt);
} 

echo json_encode($response);
?>