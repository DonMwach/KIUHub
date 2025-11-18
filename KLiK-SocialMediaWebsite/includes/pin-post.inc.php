<?php

    session_start();
    require 'dbh.inc.php'; // Ensure this path is correct relative to the includes folder

    if (!isset($_SESSION['userId'])) {
        // Not logged in
        header("Location: ../login.php");
        exit();
    }

    if (isset($_GET['topic'], $_GET['post'], $_GET['action'])) {
        $topic = $_GET['topic'];
        $postId = $_GET['post'];
        $action = $_GET['action'];
        
        // 1. Basic Validation
        if ($action !== 'pin' && $action !== 'unpin') {
            header("Location: ../posts.php?topic=" . $topic);
            exit();
        }

        // Get post details and user level to ensure authorization
        $sql_auth = "SELECT post_by FROM posts WHERE post_id = ?";
        $stmt_auth = mysqli_stmt_init($conn);
        if (!mysqli_stmt_prepare($stmt_auth, $sql_auth)) {
            die('SQL error during auth check');
        }
        mysqli_stmt_bind_param($stmt_auth, "s", $postId);
        mysqli_stmt_execute($stmt_auth);
        $result_auth = mysqli_stmt_get_result($stmt_auth);
        $post = mysqli_fetch_assoc($result_auth);

        // 2. Authorization Check (Moderator Level 1 OR Original Post Author)
        if ($_SESSION['userLevel'] == 1 || ($_SESSION['userId'] == $post['post_by'])) {
            
            // Set the new value: 1 for pin, 0 for unpin
            $pinValue = ($action === 'pin') ? 1 : 0;
            
            // 3. Enforce Single Pin Rule: If pinning (1), unpin all others in the topic first
            if ($pinValue == 1) {
                // Unpin every post in this topic
                $sql_unpin_all = "UPDATE posts SET post_pinned = 0 WHERE post_topic = ?";
                $stmt_unpin = mysqli_stmt_init($conn);
                if (mysqli_stmt_prepare($stmt_unpin, $sql_unpin_all)) {
                    mysqli_stmt_bind_param($stmt_unpin, "s", $topic);
                    mysqli_stmt_execute($stmt_unpin);
                }
            }
            
            // 4. Pin/Unpin the target post
            $sql_update = "UPDATE posts SET post_pinned = ? WHERE post_id = ?";
            $stmt_update = mysqli_stmt_init($conn);
            
            if (!mysqli_stmt_prepare($stmt_update, $sql_update)) {
                die('SQL error during pin update');
            } else {
                // If action is 'unpin', $pinValue is 0, unpinning the post
                mysqli_stmt_bind_param($stmt_update, "ss", $pinValue, $postId);
                mysqli_stmt_execute($stmt_update);
                
                // Success: Redirect back to the topic page
                header("Location: ../posts.php?topic=" . $topic);
                exit();
            }
        }
    }

    // Fallback if accessed directly or parameters are missing
    header("Location: ../index.php");
    exit();

?>