<?php
session_start();
require 'includes/dbh.inc.php';

define('TITLE', "Inbox | KIUHub");

if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

// --- NEW LOGIC TO HANDLE INCOMING PARAMETER ---
// This handles both the 'chat' parameter (from profile/external links) and 'id' (from chat list)
$targetUserId = null;
if (isset($_GET['chat'])) {
    $targetUserId = trim(mysqli_real_escape_string($conn, $_GET['chat']));
} elseif (isset($_GET['id'])) {
    $targetUserId = trim(mysqli_real_escape_string($conn, $_GET['id']));
}
// ---------------------------------------------

include 'includes/HTML-head.php';
?>

<link href="css/inbox.css" rel="stylesheet">
</head>

<body>
<?php include 'includes/navbar.php'; ?>

<div class="cover">
    <div class="messaging">
        <div class="inbox_msg<?php echo $targetUserId ? ' chat-view' : ''; ?>">

            <div class="inbox_people">
                <div class="headind_srch">
                    <div class="recent_heading">
                        <h2>Inbox</h2>
                    </div>
                </div>
                <div class="inbox_chat" id="chatListContainer">

                    <?php
                    $currentUserId = $_SESSION['userId'];

                    // SQL Query updated to:
                    // 1. Find the latest message (m).
                    // 2. Calculate UNREAD COUNT (uc) for messages sent TO the current user that are NOT read (msg_read=0).
                    $sql = "
                    SELECT 
                        u.idUsers, 
                        u.uidUsers, 
                        u.userImg,
                        m.message,
                        m.msg_time,
                        m.user_from,
                        (
                            SELECT COUNT(m2.id)
                            FROM messages m2
                            JOIN conversation c2 ON m2.conversation_id = c2.id
                            WHERE (c2.user_one = u.idUsers OR c2.user_two = u.idUsers)
                            AND (c2.user_one = ? OR c2.user_two = ?)
                            AND m2.user_to = ?
                            AND m2.msg_read = 0
                        ) as unread_count,
                        c.id as conversation_found /* Added to ensure conversation filter works */
                    FROM 
                        users u
                    LEFT JOIN 
                        conversation c 
                        ON (c.user_one = u.idUsers AND c.user_two = ?) 
                        OR (c.user_two = u.idUsers AND c.user_one = ?)
                    LEFT JOIN 
                        messages m 
                        ON m.id = (
                            SELECT MAX(id) 
                            FROM messages 
                            WHERE conversation_id = c.id
                        )
                    WHERE 
                        u.idUsers != ?
                        AND c.id IS NOT NULL /* <<<--- THE CRITICAL FIX: Only show users where a conversation exists */
                    ORDER BY 
                        m.msg_time DESC, u.idUsers DESC;
                    ";
                    
                    $stmt = mysqli_stmt_init($conn);

                    if (!mysqli_stmt_prepare($stmt, $sql)) {
                        die('SQL error');
                    } else {
                        // Bind parameters: 3 for unread_count subquery, 2 for conversation join, 1 for user exclusion. Total 6.
                        mysqli_stmt_bind_param($stmt, "ssssss", 
                            $currentUserId, $currentUserId, $currentUserId, 
                            $currentUserId, $currentUserId, $currentUserId
                        );
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);

                        // Check if any results were returned
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                // Format the message time
                                $timeDisplay = 'No messages';
                                if ($row['msg_time']) {
                                    $timeDisplay = date('H:i', strtotime($row['msg_time']));
                                }

                                // Get the message snippet. Truncate it if too long.
                                $messageSnippet = $row['message'] 
                                    ? htmlspecialchars(substr($row['message'], 0, 30)) . (strlen($row['message']) > 30 ? '...' : '')
                                    : "Click to start chatting";
                                
                                // Prepend "You: " if the last message was sent by the logged-in user
                                if ($row['message'] && $row['user_from'] == $currentUserId) {
                                    $messageSnippet = "You: " . $messageSnippet;
                                }
                                
                                // --- ACTIVE/UNREAD CLASS LOGIC ---
                                $active_class = ($targetUserId == $row['idUsers']) ? 'active_chat' : '';
                                
                                // If the chat is not active but has unread messages, add 'unread_chat' class
                                if (empty($active_class) && $row['unread_count'] > 0) {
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
                            // Only appears if the user has no conversations at all
                            echo "<p style='text-align: center; padding: 20px;'>You have no active chats.</p>";
                        }
                    }
                    ?>
                </div>
            </div>

            <div class="mesgs" id="mesgs">
                <div class="msg_history">

                    <?php
                    // --- Message display logic (Right side, using $targetUserId) ---
                    if ($targetUserId) {
                        $user_two = $targetUserId; 

                        // Validate that the user exists and isn’t the same as current user
                        $sql = "SELECT idUsers FROM users WHERE idUsers = ? AND idUsers != ?";
                        $stmt = mysqli_stmt_init($conn);

                        if (!mysqli_stmt_prepare($stmt, $sql)) {
                            die("SQL error");
                        }

                        mysqli_stmt_bind_param($stmt, "ss", $user_two, $_SESSION['userId']);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_store_result($stmt);

                        $resultCheck = mysqli_stmt_num_rows($stmt);

                        if ($resultCheck === 0) {
                            die("Invalid user ID.");
                        }

                        // Check if a conversation already exists between both users
                        $sql = "SELECT * FROM conversation 
                                    WHERE (user_one = ? AND user_two = ?) 
                                    OR (user_one = ? AND user_two = ?)";
                        $stmt = mysqli_stmt_init($conn);

                        if (!mysqli_stmt_prepare($stmt, $sql)) {
                            die("SQL error");
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssss",
                            $user_two,
                            $_SESSION['userId'],
                            $_SESSION['userId'],
                            $user_two
                        );
                        mysqli_stmt_execute($stmt);
                        $conver = mysqli_stmt_get_result($stmt);

                        if (mysqli_num_rows($conver) > 0) {
                            $fetch = mysqli_fetch_assoc($conver);
                            $conversation_id = $fetch['id'];

                            // Only mark read if there is an existing conversation and messages may exist
                            $sql_read = "UPDATE messages 
                                        SET msg_read = 1 
                                        WHERE conversation_id = ? 
                                        AND user_to = ?";
                            $stmt_read = mysqli_stmt_init($conn);

                            if (mysqli_stmt_prepare($stmt_read, $sql_read)) {
                                mysqli_stmt_bind_param($stmt_read, "is", 
                                    $conversation_id, 
                                    $_SESSION['userId']
                                );
                                mysqli_stmt_execute($stmt_read);
                            }
                        } else {
                            $conversation_id = null;
                        }

                        if (!$conversation_id) {
                            echo "<div class='text-center'>
                                    <br><br><br>
                                    <h1 class='text-white'>This conversation has no messages yet.</h1>
                                    <p class='text-white-50'>Type a message to start chatting.</p>
                                  </div>";
                        }
                        
                    } else {
                        // Default view when no chat is selected
                        die("
                                <div class='text-center'>
                                    <br><br><br>
                                    <h1 class='text-white'>Click on a person to start chatting</h1>
                                </div>
                        ");
                    }
                    ?>
                </div>

                <div class="type_msg">
                    <div class="input_msg_write">
                        <input type="hidden" id="conversation_id" value="<?php echo isset($conversation_id) ? base64_encode($conversation_id) : ''; ?>">
                        <input type="hidden" id="user_form" value="<?php echo base64_encode($_SESSION['userId']); ?>">
                        <input type="hidden" id="user_to" value="<?php echo base64_encode($user_two); ?>">

                        <textarea id="message" class="write_msg" placeholder="Type a message"></textarea>

                        <button id="reply" class="msg_send_btn" type="button">
                            <i class="fa fa-paper-plane-o" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/script.js"></script>

<!-- WhatsApp-style Mobile Messaging Toggle -->
<script>
$(document).ready(function() {
    // Show chat view if on mobile (576px or less) and a conversation is selected
    function initializeChatView() {
        var isMobile = $(window).width() <= 576;
        var userToValue = $('#user_to').val();
        var hasConversation = userToValue && userToValue.trim() !== '';
        
        if (isMobile && hasConversation) {
            $('.inbox_msg').addClass('chat-view');
        } else {
            $('.inbox_msg').removeClass('chat-view');
        }
    }

    // Chat list item click handler (to add chat-view class on mobile)
    $(document).on('click', '.chat_list', function() {
        var isMobile = $(window).width() <= 576;
        if (isMobile) {
            setTimeout(function() {
                initializeChatView();
            }, 100); // Wait for page to load with new chat
        }
    });

    // Handle window resize
    $(window).on('resize', function() {
        initializeChatView();
    });

    // Initialize on page load
    initializeChatView();
});
</script>

</body>
</html>