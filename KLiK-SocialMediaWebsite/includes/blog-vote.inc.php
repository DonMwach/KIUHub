<?php

session_start();

if (isset($_GET['blog']) && isset($_SESSION['userId']))
{
        require 'dbh.inc.php';
        require_once 'notification_helper.php';
    
        $blog = $_GET['blog'];
    
        $sql = "select * from blogvotes  
                where voteBlog = ? 
                and voteBy = ?";
        $stmt = mysqli_stmt_init($conn);
        if (!mysqli_stmt_prepare($stmt, $sql))
        {
            header("Location: ../blog-page.php?id=".$blog."&error=sqlerror1");
            exit();
        }
        else
        {
            mysqli_stmt_bind_param($stmt, "ss", $blog, $_SESSION['userId']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            
            $resultCheck = mysqli_stmt_num_rows($stmt);
            
            if ($resultCheck > 0)
            {
                $sql = "delete from blogvotes
                        where voteBlog = ?
                        and voteBy = ?";
                $stmt = mysqli_stmt_init($conn);
                if (!mysqli_stmt_prepare($stmt, $sql))
                {
                    header("Location: ../blog-page.php?id=".$blog."&error=sqlerror");
                    exit();
                }
                else
                {
                    mysqli_stmt_bind_param($stmt, "ss", $blog, $_SESSION['userId']);
                    mysqli_stmt_execute($stmt);
                    
                    header("Location: ../blog-page.php?id=".$blog);
                    exit();
                }
            }
            else
            {
                $sql = "insert into blogvotes (voteBlog, voteBy, voteDate, vote)
                        values (?,?,now(),1)";
                $stmt = mysqli_stmt_init($conn);
                if (!mysqli_stmt_prepare($stmt, $sql))
                {
                    header("Location: ../blog-page.php?id=".$blog."&error=sqlerror");
                    exit();
                }
                else
                {
                    mysqli_stmt_bind_param($stmt, "ss", $blog, $_SESSION['userId']);
                    mysqli_stmt_execute($stmt);

                    // Create a reaction notification for the blog owner
                    $sql_owner = "SELECT blog_by FROM blogs WHERE blog_id = ?";
                    $stmt_owner = mysqli_stmt_init($conn);
                    if (mysqli_stmt_prepare($stmt_owner, $sql_owner)) {
                        mysqli_stmt_bind_param($stmt_owner, "s", $blog);
                        mysqli_stmt_execute($stmt_owner);
                        $ownerResult = mysqli_stmt_get_result($stmt_owner);
                        if ($ownerRow = mysqli_fetch_assoc($ownerResult)) {
                            if ($ownerRow['blog_by'] != $_SESSION['userId']) {
                                logNotification(
                                    $conn,
                                    $ownerRow['blog_by'],
                                    $_SESSION['userId'],
                                    'reaction',
                                    'blog',
                                    $blog,
                                    'Someone liked your blog.',
                                    'blog-page.php?id=' . $blog
                                );
                            }
                        }
                    }
                    
                    header("Location: ../blog-page.php?id=".$blog);
                    exit();
                }
            }
        }
}

else
{
    header("Location: ../blog-page.php?id=".$blog."&error");
    exit();
}