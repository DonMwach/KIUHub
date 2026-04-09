<?php

// 1. Check if the submission button was pressed
if (isset($_POST['add-event-submit'])) {

    // Start session and include database connection
    session_start();
    require 'dbh.inc.php'; 

    // Redirect if not logged in
    if (!isset($_SESSION['userId'])) {
        header("Location: ../login.php");
        exit();
    }

    // --- 2. Gather Data ---
    $eventTitle     = $_POST['etitle'];
    $eventHeadline  = $_POST['ehead'];
    $eventDate      = $_POST['edate'];
    $eventDesc      = $_POST['edescription'];
    $eventOrganizer = $_SESSION['userId'];

    // --- 3. Basic Validation ---
    if (empty($eventTitle) || empty($eventHeadline) || empty($eventDate) || empty($eventDesc)) {
        header("Location: ../create-event.php?error=emptyfields&etitle=" . $eventTitle);
        exit();
    }
    
    // --- 4. Handle File Upload (Event Cover Image) ---
    $fileNewName = 'default-event.png'; // Default image if no upload is provided

    if (isset($_FILES['dp']) && !empty($_FILES['dp']['name'])) {
        $file = $_FILES['dp'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];
        $fileType = $file['type'];

        $fileExt = explode('.', $fileName);
        $fileActualExt = strtolower(end($fileExt));

        $allowed = array('jpg', 'jpeg', 'png');

        if (in_array($fileActualExt, $allowed)) {
            if ($fileError === 0) {
                if ($fileSize < 5000000) {
                    $fileNewName = uniqid('', true) . "." . $fileActualExt;
                    $fileDestination = '../uploads/' . $fileNewName;

                    if (!move_uploaded_file($fileTmpName, $fileDestination)) {
                        header("Location: ../create-event.php?error=uploadfailed");
                        exit();
                    }
                } else {
                    header("Location: ../create-event.php?error=filetoobig");
                    exit();
                }
            } else {
                header("Location: ../create-event.php?error=uploaderror");
                exit();
            }
        } else {
            header("Location: ../create-event.php?error=invalidimagetype");
            exit();
        }
    }

    // --- 5. Insert Data into Database ---

    // a. Insert into 'events' table
    $sql_event = "INSERT INTO events (event_by, event_date, title, event_image) VALUES (?, ?, ?, ?)";
    $stmt_event = mysqli_stmt_init($conn);

    if (!mysqli_stmt_prepare($stmt_event, $sql_event)) {
        header("Location: ../create-event.php?error=sqlerror1");
        exit();
    } else {
        // Execution
        mysqli_stmt_bind_param($stmt_event, "isss", $eventOrganizer, $eventDate, $eventTitle, $fileNewName);
        mysqli_stmt_execute($stmt_event);
        
        // Get the ID of the newly created event (CRITICAL for event_info table)
        $new_event_id = mysqli_insert_id($conn); 
    }
    
    // b. Insert into 'event_info' table (using the new ID)
    if ($new_event_id) {
        $sql_info = "INSERT INTO event_info (event, headline, description) VALUES (?, ?, ?)";
        $stmt_info = mysqli_stmt_init($conn);

        if (!mysqli_stmt_prepare($stmt_info, $sql_info)) {
            // Log this error, as the main event was already created
            header("Location: ../create-event.php?error=sqlerror2"); 
            exit();
        } else {
            // Execution
            mysqli_stmt_bind_param($stmt_info, "iss", $new_event_id, $eventHeadline, $eventDesc);
            mysqli_stmt_execute($stmt_info);
            
            // Success!
            header("Location: ../event-page.php?id=" . $new_event_id . "&creation=success");
            exit();
        }
    } else {
        // Failed to get new event ID
        header("Location: ../create-event.php?error=sqlerror3");
        exit();
    }

    mysqli_stmt_close($stmt_event);
    mysqli_stmt_close($stmt_info);
    mysqli_close($conn);


} else {
    // If user tried to access this file directly, redirect them
    header("Location: ../create-event.php");
    exit();
}