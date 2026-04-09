<?php
    session_start();
    require("dbh.inc.php");

    if (isset($_GET['c_id']) && isset($_SESSION['userId'])) {
        $conversation_id = base64_decode($_GET['c_id']);
        $currentUserId = $_SESSION['userId'];

        // 1. *** NEW LOGIC: MARK MESSAGES AS READ ***
        // Only mark messages sent TO the current user as read.
        $sql_mark_read = "UPDATE messages 
                          SET msg_read = 1 
                          WHERE conversation_id = ? 
                          AND user_to = ?";
        
        $stmt_mark = mysqli_stmt_init($conn);
        if (mysqli_stmt_prepare($stmt_mark, $sql_mark_read)) {
            // Bind the conversation ID and the current user's ID
            mysqli_stmt_bind_param($stmt_mark, "is", $conversation_id, $currentUserId);
            mysqli_stmt_execute($stmt_mark);
            // After successful update, the unread count badge will automatically drop on the next AJAX poll.
        } else {
            // Error handling for marking messages as read
            error_log("SQL error while marking messages as read: " . mysqli_error($conn));
        }
        // ------------------------------------------
        
        
        // 2. FETCH MESSAGES FOR DISPLAY
        // Note: Using prepared statements is safer, even for SELECT queries with simple conditions.
        $sql_fetch = "SELECT * FROM messages WHERE conversation_id = ? ORDER BY msg_time ASC";
        $stmt_fetch = mysqli_stmt_init($conn);

        if (!mysqli_stmt_prepare($stmt_fetch, $sql_fetch)) {
            die("SQL error fetching messages.");
        }
        
        mysqli_stmt_bind_param($stmt_fetch, "i", $conversation_id);
        mysqli_stmt_execute($stmt_fetch);
        $q = mysqli_stmt_get_result($stmt_fetch);
        
        if (mysqli_num_rows($q) > 0) {
            while ($m = mysqli_fetch_assoc($q)) {
                
                $user_form = $m['user_from'];
                $message = $m['message'];

                // Get name and image of $user_form from `users` table
                $user = mysqli_query($conn, "SELECT uidUsers, userImg FROM users WHERE idUsers = '$user_form'");
                $user_fetch = mysqli_fetch_assoc($user);
                $user_form_username = $user_fetch['uidUsers'];
                $user_form_img = $user_fetch['userImg'];

                // Display the message
                // Compare session user UID to sender's username (less error-prone than comparing IDs here)
                if ($user_form_username === $_SESSION['userUid']) 
                {
                    // Outgoing (Sent by current user)
                    echo '<div class="outgoing_msg">
                            <div class="sent_msg">
                              <p>'.htmlspecialchars($message).'</p>
                              <span class="time_date">'.date('h:i A | M d', strtotime($m['msg_time'])).'</span>
                            </div>
                          </div>';
                }
                else 
                {
                    // Incoming (Received by current user)
                    echo '<div class="incoming_msg">
                            <div class="incoming_msg_img"> 
                                <img class="chat_people_inbox_img" src="uploads/'.htmlspecialchars($user_form_img).'" alt="Sender Image"> 
                            </div>
                            <div class="received_msg">
                                <div class="received_withd_msg">
                                    <p>'.htmlspecialchars($message).'</p>
                                    <span class="time_date">'.date('h:i A | M d', strtotime($m['msg_time'])).'</span>
                                </div>
                            </div>
                          </div>';
                }
            }
        } else {
            // Conversation is empty
            echo "<div class='text-center'>
                    <br>
                    <img src='img/empty.png' style='max-width:100%; height:auto; width:500px;' class='img-fluid'>
                  </div>";
        }
    } else {
        // Handle case where c_id is not set or user not logged in
        // (You might want a silent error or a specific message here)
        // For now, it will just output nothing.
    }

?>