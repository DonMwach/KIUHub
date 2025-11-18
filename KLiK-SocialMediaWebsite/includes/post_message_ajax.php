<?php

    require("dbh.inc.php");
    
    // Check if the request is a POST request and contains the necessary data
    if(isset($_POST['message'])){
        
        // Sanitize and prepare inputs
        $message = mysqli_real_escape_string($conn, $_POST['message']);
        $conversation_id_b64 = mysqli_real_escape_string($conn, $_POST['conversation_id']);
        $user_form_b64 = mysqli_real_escape_string($conn, $_POST['user_form']); // Current logged-in user (Sender)
        $user_to_b64 = mysqli_real_escape_string($conn, $_POST['user_to']);     // Recipient (Other user)
        
        // Decrypt the IDs
        $conversation_id = base64_decode($conversation_id_b64);
        $user_form = base64_decode($user_form_b64);
        $user_to = base64_decode($user_to_b64);
        
        // --- 1. INSERT THE NEW MESSAGE ---
        $sql_insert = "INSERT INTO messages (conversation_id, user_from, user_to, message) "
                      . "VALUES (?, ?, ?, ?)";
        $stmt_insert = mysqli_stmt_init($conn);
        
        if (!mysqli_stmt_prepare($stmt_insert, $sql_insert))
        {
            echo "Error inserting message";
        }
        else
        {
            mysqli_stmt_bind_param($stmt_insert, "iiss", $conversation_id, $user_form, $user_to, $message);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                
                // --- 2. MARK UNREAD MESSAGES AS READ (The crucial fix!) ---
                // When the user posts a reply, they are reading all previous messages
                // sent to them in this specific conversation.
                $sql_update_read = "UPDATE messages 
                                    SET msg_read = 1 
                                    WHERE conversation_id = ? 
                                    AND user_to = ? 
                                    AND msg_read = 0";
                $stmt_update_read = mysqli_stmt_init($conn);

                if (mysqli_stmt_prepare($stmt_update_read, $sql_update_read)) {
                    mysqli_stmt_bind_param($stmt_update_read, "ii", $conversation_id, $user_form);
                    mysqli_stmt_execute($stmt_update_read);
                    // We don't need to check for success here, the main message was posted.
                    
                    echo "Posted";
                } else {
                    // Log error but still report "Posted" as the message was successfully inserted
                    error_log("Error preparing read status update: " . mysqli_error($conn));
                    echo "Posted (Read status update failed to prepare)";
                }
                
            } else {
                echo "Error: Failed to execute message insertion.";
            }
        }
    }
    else
    {
        echo "error: Missing message data.";
    }
?>