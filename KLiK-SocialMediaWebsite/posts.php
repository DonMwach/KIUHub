<?php

    // ADD THIS LINE - FIXES HEADER ERROR
    ob_start(); 

    session_start();
    require 'includes/dbh.inc.php';
    
    define('TITLE',"Forum | KIUHub");
    
    if(!isset($_SESSION['userId']))
    {
        header("Location: login.php");
        exit();
    }
    
    if (isset($_GET['topic']))
    {
        $topic = $_GET['topic'];
    }
    else
    {
        header("Location: index.php");
        exit();
    }
        
    include 'includes/HTML-head.php';
?> 

        <link href="css/forum-styles.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    </head>
    
<body>

<?php

    include 'includes/navbar.php';

    // ==========================================================
    // --- 1. POST REPLY WITH IMAGE UPLOAD HANDLING (MODIFIED) ---
    // ==========================================================
    if (isset($_POST['submit-reply']))
    {
        $content = $_POST['reply-content'];
        $post_img = NULL; 

        // --- Start Image Upload Handling ---
        if (isset($_FILES['post-image']) && $_FILES['post-image']['error'] == 0) {
            $file = $_FILES['post-image'];
            $fileName = $file['name'];
            $fileTmpName = $file['tmp_name'];
            $fileSize = $file['size'];
            $fileError = $file['error'];

            $fileExt = explode('.', $fileName);
            $fileActualExt = strtolower(end($fileExt));

            $allowed = array('jpg', 'jpeg', 'png', 'gif'); 

            if (in_array($fileActualExt, $allowed)) {
                if ($fileError === 0) {
                    if ($fileSize < 5000000) { // 5MB limit
                        $fileNameNew = uniqid('', true) . "." . $fileActualExt; 
                        $fileDestination = 'uploads/' . $fileNameNew; 

                        if (move_uploaded_file($fileTmpName, $fileDestination)) {
                            $post_img = $fileNameNew; 
                        } else {
                            // Redirect with an error code if the file move fails (e.g., permissions)
                            header("Location: posts.php?topic=" . $topic . "&error=uploadfailed");
                            exit();
                        }
                    } else {
                        header("Location: posts.php?topic=" . $topic . "&error=filetoolarge");
                        exit();
                    }
                } else {
                    header("Location: posts.php?topic=" . $topic . "&error=uploaderror");
                    exit();
                }
            } else {
                header("Location: posts.php?topic=" . $topic . "&error=invalidfiletype");
                exit();
            }
        }
        // --- End Image Upload Handling ---

        // Proceed if content is NOT empty OR an image was successfully uploaded
        if (!empty($content) || !empty($post_img))
        {
            $sql = "insert into posts(post_content, post_date, post_topic, post_by, post_img) "
                    . "values (?,now(),?,?,?)";
            $stmt = mysqli_stmt_init($conn);
            
            if (!mysqli_stmt_prepare($stmt, $sql))
            {
                die('sql error: prepare');
            }
            else
            {
                // We use 'ssss' because post_content, post_topic, post_by, and post_img are all strings
                // post_img will be NULL in the DB if $post_img is PHP NULL
                mysqli_stmt_bind_param($stmt, "ssss", $content, $topic, $_SESSION['userId'], $post_img);
                mysqli_stmt_execute($stmt);
                
                // Redirect to refresh the page and see the new post
                header("Location: posts.php?topic=".$topic); 
                exit();
            }
        } else {
             // Handle case where user submits an empty post/no image
             header("Location: posts.php?topic=" . $topic . "&error=empty_post");
             exit();
        }
    }
    
    
    $sql = "select * from topics, categories where topic_id=? "
                . "and topic_cat = cat_id";
    $stmt = mysqli_stmt_init($conn);
    
    if (!mysqli_stmt_prepare($stmt, $sql))
    {
        die('sql error');
    }
    else
    {
        mysqli_stmt_bind_param($stmt, "s", $topic);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (!($forum = mysqli_fetch_assoc($result)))
        {
            die('sql error');
        }
    }

    // New: Get total post count for the "Show X posts" feature
    $sql_count = "SELECT COUNT(*) AS total_posts FROM posts WHERE post_topic = ?";
    $stmt_count = mysqli_stmt_init($conn);
    if (mysqli_stmt_prepare($stmt_count, $sql_count)) {
        mysqli_stmt_bind_param($stmt_count, "s", $topic);
        mysqli_stmt_execute($stmt_count);
        $result_count = mysqli_stmt_get_result($stmt_count);
        $count_row = mysqli_fetch_assoc($result_count);
        $total_posts = $count_row['total_posts'];
    } else {
        $total_posts = 0;
    }

?>
    
    
    <br><Br>
    <div class="container d-flex justify-content-center">
        <div class="main-content-card shadow p-4 mb-4 bg-white rounded"> 
            
            <h2 class="topic-title text-center mb-3"><?php echo ucwords($forum['topic_subject']); ?></h2>

            <div class="mb-4">
                <form method="post" action="" enctype="multipart/form-data">
                    <fieldset>
                        <div class="form-group">
                            <textarea name="reply-content" class="form-control" id="reply-form" rows="3" 
                                placeholder="What's happening?"></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <div>
                                <label for="post-image" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa fa-camera mr-1"></i> Add Image
                                    <input type="file" name="post-image" id="post-image" accept="image/*" style="display: none;">
                                </label>
                                <span id="file-name" class="ml-2 text-muted">No file chosen</span>
                            </div>

                            <div class="text-right">
                                 <input type="submit" value="Post Reply" class="btn btn-sm btn-primary" name="submit-reply">
                            </div>
                        </div>
                        </fieldset>
                </form>
            </div>
            
            <hr>
            
            <div class="text-center mb-3">
                <a href="#" class="show-posts-link">Show <?php echo $total_posts; ?> posts</a>
            </div>

            <?php
            
                // --- CORRECTED SQL QUERY: Pinned posts FIRST (DESC), then newest posts FIRST (DESC) ---
                $sql = "select * from posts p, users u "
                        . "where p.post_topic=? "
                        . "and p.post_by=u.idUsers "
                        . "order by p.post_pinned DESC, p.post_id DESC"; 
                $stmt = mysqli_stmt_init($conn);     

                if (!mysqli_stmt_prepare($stmt, $sql))
                {
                    die('sql error');
                }
                else
                {
                    mysqli_stmt_bind_param($stmt, "s", $topic);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);

                    while ($row = mysqli_fetch_assoc($result))
                    {
                        // Repurposing post_votes for like count, or fetch actual like count
                        $like_count = $row['post_votes'] ?? 0;
                        $comment_count = 0; 
                        $share_count = 0; 
                        
                        // Check if the current user has liked this post
                        $liked = false;
                        $sql_check_like = "select votePost from postvotes where votePost=? and voteBy=? and vote=1";
                        $stmt_like = mysqli_stmt_init($conn);
                        if (mysqli_stmt_prepare($stmt_like, $sql_check_like)) {
                            mysqli_stmt_bind_param($stmt_like, "ss", $row['post_id'], $_SESSION['userId']);
                            mysqli_stmt_execute($stmt_like);
                            mysqli_stmt_store_result($stmt_like);
                            if (mysqli_stmt_num_rows($stmt_like) > 0) {
                                $liked = true;
                            }
                        }

                        // --- PINNING LOGIC AND VARIABLES (ALREADY CORRECT) ---
                        $is_pinned = $row['post_pinned'] == 1; 
                        $pin_action = $is_pinned ? 'unpin' : 'pin';
                        $pin_icon = $is_pinned ? 'fa-thumbtack text-primary' : 'fa-thumb-tack text-muted';
                        $pin_label = $is_pinned ? 'Pinned Post' : '';
                        $pin_class = $is_pinned ? ' post-pinned' : '';
                        
                        // Start of the individual post container (social media style)
                        echo '
                        <div class="post-item'.$pin_class.'"> 
                            <div class="post-header-social">
                                <a href="profile.php?id='.$row['idUsers'].'" class="user-avatar-link">
                                    <img src="uploads/'.$row['userImg'].'" class="user-avatar-sm">
                                </a>
                                <div class="user-info-social">
                                    <a href="profile.php?id='.$row['idUsers'].'" class="user-name-link">
                                        <strong>'.$row['uidUsers'].'</strong>
                                    </a>
                                    <span class="user-handle text-muted">@'.$row['uidUsers'].'</span>
                                    
                                    <span class="time-stamp text-muted"> · '.date("M j \a\\t g:i A", strtotime($row['post_date'])).'</span>
                                    <span class="pin-label text-primary font-weight-bold ml-2">'.$pin_label.'</span>
                                </div>
                            </div>

                            <div class="post-content-social">
                                <p>'.nl2br(htmlspecialchars($row['post_content'])).'</p>';
                                
                                // === FIX FOR DISPLAYING IMAGE IN REPLY ===
                                if (!empty($row['post_img'])) {
                                    echo '<div class="post-image-container">';
                                    // Assumes image is stored in 'uploads/' directory
                                    echo '<img src="uploads/'.$row['post_img'].'" class="post-reply-image">';
                                    echo '</div>';
                                }
                                // =========================================
                                
                            echo '</div>

                            <div class="post-actions-social">
                                
                                <a href="includes/post-vote.inc.php?topic='.$topic.'&post='.$row['post_id'].'&vote=1" 
                                    class="action-btn like-btn '.($liked ? 'liked' : '').'">
                                    <i class="fa fa-heart'.($liked ? '' : '-o').'" aria-hidden="true"></i>
                                    <span>'.$like_count.'</span>
                                </a>

                                '.( ($row['post_by']==$_SESSION['userId'] || $_SESSION['userLevel'] == 1) ? 
                                // --- PIN/UNPIN BUTTON (Corrected logic shows UNPIN when pinned) ---
                                '<a href="includes/pin-post.inc.php?topic='.$topic.'&post='.$row['post_id'].'&action='.$pin_action.'" 
                                class="action-btn pin-btn" title="'.ucfirst($pin_action).' Post">
                                    <i class="fa '.$pin_icon.'" aria-hidden="true"></i>
                                </a>' 
                                : '' ).'

                                <a href="#" class="action-btn share-btn">
                                    <i class="fa fa-share-alt" aria-hidden="true"></i>
                                </a>
                            </div>
                            
                              '.( ($row['post_by']==$_SESSION['userId'] || $_SESSION['userLevel'] == 1) ? 
                                // --- DELETE BUTTON REMAINS FLOATING ---
                                '<a href="includes/delete-post.php?topic='.$topic.'&post='.$row['post_id'].'&by='.$row['post_by'].'" 
                                class="delete-btn text-danger float-right"><i class="fa fa-trash" aria-hidden="true"></i></a>' 
                                : '' ).'
                        </div>';
                    }
                }
            
            ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js" ></script>
        
        <script>
            document.getElementById('post-image').addEventListener('change', function() {
                var fileName = this.files.length > 0 ? this.files[0].name : 'No file chosen';
                document.getElementById('file-name').textContent = fileName;
            });
        </script>
        </body>
</html>