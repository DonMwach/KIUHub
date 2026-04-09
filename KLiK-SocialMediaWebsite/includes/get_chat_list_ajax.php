<?php
session_start();
// NOTE: Make sure the path to your database handler is correct
require 'dbh.inc.php'; 

// 1. Security Check: Ensure user is logged in
if (!isset($_SESSION['userId'])) {
    // Return empty content if not logged in
    exit(); 
}

$currentUserId = $_SESSION['userId'];

// Since the AJAX request in script.js doesn't pass the currently active chat ID,
// we cannot reliably set the 'active_chat' class here during a background poll.
// We will focus only on setting the 'unread_chat' class.
// The full page load (when clicking a chat) will correctly set the 'active_chat'.
$targetUserId = null; 
if (isset($_GET['id'])) {
    // This part is included in case the developer later modifies the JS 
    // to pass the active ID, but it remains unused in the polling scenario
    $targetUserId = trim(mysqli_real_escape_string($conn, $_GET['id']));
}


// 2. SQL Query to fetch all users, their last message, and the unread count
$sql = "
SELECT 
    u.idUsers, 
    u.uidUsers, 
    u.userImg,
    m.message,
    m.msg_time,
    m.user_from,
    (
        -- Subquery to calculate UNREAD COUNT: messages sent TO the current user (user_to=?) that are NOT read (msg_read=0)
        SELECT COUNT(m2.id)
        FROM messages m2
        JOIN conversation c2 ON m2.conversation_id = c2.id
        WHERE (c2.user_one = u.idUsers OR c2.user_two = u.idUsers) -- Check if the conversation involves the target user (u)
        AND (c2.user_one = ? OR c2.user_two = ?) -- And involves the current logged-in user (?)
        AND m2.user_to = ? -- Where the message recipient is the current logged-in user
        AND m2.msg_read = 0
    ) as unread_count
FROM 
    users u
LEFT JOIN 
    conversation c 
    ON (c.user_one = u.idUsers AND c.user_two = ?) 
    OR (c.user_two = u.idUsers AND c.user_one = ?)
LEFT JOIN 
    messages m 
    ON m.id = (
        -- Subquery to find the MAX (latest) message ID for the current conversation (c)
        SELECT MAX(id) 
        FROM messages 
        WHERE conversation_id = c.id
    )
WHERE 
    u.idUsers != ? -- Exclude the current user from the list
    AND c.id IS NOT NULL -- Only show users where a conversation exists
ORDER BY 
    m.msg_time DESC, u.idUsers DESC; -- Order by latest message time first, then by user ID
";

$stmt = mysqli_stmt_init($conn);

if (!mysqli_stmt_prepare($stmt, $sql)) {
    // Handle SQL preparation error
    die('<p style="text-align: center; padding: 20px;">Database error fetching chat list.</p>');
} else {
    // Bind parameters: 3 for unread_count subquery, 2 for conversation join, 1 for user exclusion. Total 6.
    mysqli_stmt_bind_param($stmt, "ssssss", 
        $currentUserId, $currentUserId, $currentUserId, 
        $currentUserId, $currentUserId, $currentUserId
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // 3. Render HTML output
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            
            // --- Prepare Display Variables ---
            $timeDisplay = 'No messages';
            if ($row['msg_time']) {
                $timeDisplay = date('H:i', strtotime($row['msg_time']));
            }

            // Truncate message snippet
            $messageSnippet = $row['message'] 
                                ? htmlspecialchars(substr($row['message'], 0, 30)) . (strlen($row['message']) > 30 ? '...' : '')
                                : "Click to start chatting";
            
            // Prepend "You: " if the last message was sent by the logged-in user
            if ($row['message'] && $row['user_from'] == $currentUserId) {
                $messageSnippet = "You: " . $messageSnippet;
            }
            
            // --- CSS Class Logic ---
            $active_class = ''; 
            
            // Use 'active_chat' class only if the current chat item matches the targeted user (if available)
            // This is primarily for maintaining the class if the user finds a way to pass the ID to the AJAX.
            if ($targetUserId && $targetUserId == $row['idUsers']) {
                $active_class = 'active_chat';
            }
            
            // If the chat has unread messages and it's NOT the active chat, add 'unread_chat' class
            if ($row['unread_count'] > 0 && $active_class !== 'active_chat') {
                $active_class .= ' unread_chat';
            }
            
            ?>
            <a href="./message.php?id=<?php echo $row['idUsers']; ?>">
                <div class="chat_list <?php echo $active_class; ?>">
                    <div class="chat_people">
                        <div class="chat_img">
                            <img class="chat_people_img" src="uploads/<?php echo $row['userImg']; ?>">
                        </div>
                        <div class="chat_ib">
                            <h5>
                                <?php echo ucwords($row['uidUsers']); ?>
                                <span class="chat_date"><?php echo $timeDisplay; ?></span>
                                
                                <!-- Display UNREAD COUNT badge -->
                                <?php if ($row['unread_count'] > 0): ?>
                                    <span class="badge badge-success float-right"><?php echo $row['unread_count']; ?></span>
                                <?php endif; ?>
                            </h5>
                            <p><?php echo $messageSnippet; ?></p>
                        </div>
                    </div>
                </div>
            </a>
            <?php
        }
    } else {
        echo "<p style='text-align: center; padding: 20px;'>No other users found.</p>";
    }
}
?>