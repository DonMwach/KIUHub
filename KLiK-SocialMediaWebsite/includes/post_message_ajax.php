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
        
        // If no conversation ID was provided, look up an existing conversation or create one.
        if (empty($conversation_id) || !is_numeric($conversation_id)) {
            $sql_conv = "SELECT id FROM conversation 
                         WHERE (user_one = ? AND user_two = ?) 
                         OR (user_one = ? AND user_two = ?)";
            $stmt_conv = mysqli_stmt_init($conn);

            if (!mysqli_stmt_prepare($stmt_conv, $sql_conv)) {
                echo "Error preparing conversation lookup.";
                exit;
            }

            mysqli_stmt_bind_param($stmt_conv, "ssss", $user_form, $user_to, $user_to, $user_form);
            mysqli_stmt_execute($stmt_conv);
            $conv_result = mysqli_stmt_get_result($stmt_conv);

            if (mysqli_num_rows($conv_result) > 0) {
                $conv_row = mysqli_fetch_assoc($conv_result);
                $conversation_id = $conv_row['id'];
            } else {
                $sql_create_convo = "INSERT INTO conversation (user_one, user_two) VALUES (?, ?)";
                $stmt_create_convo = mysqli_stmt_init($conn);

                if (!mysqli_stmt_prepare($stmt_create_convo, $sql_create_convo)) {
                    echo "Error creating conversation.";
                    exit;
                }

                mysqli_stmt_bind_param($stmt_create_convo, "ss", $user_form, $user_to);
                if (!mysqli_stmt_execute($stmt_create_convo)) {
                    echo "Error creating conversation.";
                    exit;
                }

                $conversation_id = mysqli_insert_id($conn);
            }
        }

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
                
                // --- 2. MARK UNREAD MESSAGES AS READ ---
                $sql_update_read = "UPDATE messages 
                                    SET msg_read = 1 
                                    WHERE conversation_id = ? 
                                    AND user_to = ? 
                                    AND msg_read = 0";
                $stmt_update_read = mysqli_stmt_init($conn);

                if (mysqli_stmt_prepare($stmt_update_read, $sql_update_read)) {
                    mysqli_stmt_bind_param($stmt_update_read, "ii", $conversation_id, $user_form);
                    mysqli_stmt_execute($stmt_update_read);
                } else {
                    error_log("Error preparing read status update: " . mysqli_error($conn));
                }

                echo "Posted::" . base64_encode($conversation_id);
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