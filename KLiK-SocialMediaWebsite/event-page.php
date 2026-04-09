<?php
session_start();
require 'includes/dbh.inc.php';
define('TITLE', "Event | KIUHub");

if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$eventId = $_GET['id'];
include 'includes/HTML-head.php';
?>

<link href="css/flipclock.css" rel="stylesheet">

<style>
    /* --- NEW CINEMA SHOWCASE STYLES --- */
    .event-hero-container {
        position: relative;
        width: 100%;
        height: 500px; /* Fixed height for the banner area */
        overflow: hidden;
        border-radius: 10px;
        background-color: #000; /* Dark background for premium feel */
        margin-bottom: 30px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    }

    /* The Blurred Background */
    .event-bg-blur {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background-position: center;
        background-size: cover;
        filter: blur(20px) brightness(0.7); /* Blurs and darkens slightly */
        z-index: 1;
    }

    /* The Main Sharp Image */
    .event-main-img {
        position: relative;
        width: 100%;
        height: 100%;
        object-fit: contain; /* CRITICAL: Ensures the whole flyer is visible */
        z-index: 2;
        display: block;
    }

    /* Adjust Author Image Position */
    .event-author-img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid white;
        margin-top: -50px; /* Pulls it up to overlap the banner slightly */
        position: relative;
        z-index: 3;
        box-shadow: 0 4px 6px rgba(0,0,0,0.2);
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .event-hero-container {
            height: 350px; /* Smaller height on phones */
        }
    }
</style>

</head>

<body>

<?php include 'includes/navbar.php'; ?>    

<div class="container">
    <div class="row">
        <div class="col-sm-3">
            <?php include 'includes/profile-card.php'; ?>
        </div>

        <div class="col-sm-9" id="user-section">
            <?php
            // Fetch event details
            $sql = "SELECT e.event_date, e.event_id, e.event_by, e.title, e.event_image, i.description,
                        u.uidUsers, u.userImg, i.headline AS e_headline
                    FROM events e
                    JOIN event_info i ON e.event_id = i.event
                    JOIN users u ON e.event_by = u.idUsers
                    WHERE e.event_id = ?";

            $stmt = mysqli_stmt_init($conn);
            if (!mysqli_stmt_prepare($stmt, $sql)) {
                die('SQL error');
            }

            mysqli_stmt_bind_param($stmt, "s", $eventId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);

            // Handle missing event
            if (!$row) {
                echo "<h3 class='text-danger text-center'>Event not found.</h3>";
                exit();
            }

            $date1 = date_create(date("Y-m-d"));
            $date2 = date_create($row['event_date']);
            $diff = date_diff($date1, $date2, true);

            $diff_sec = $diff->format('%r') . (
                ($diff->s) +
                (60 * ($diff->i)) +
                (60 * 60 * ($diff->h)) +
                (24 * 60 * 60 * ($diff->d)) +
                (30 * 24 * 60 * 60 * ($diff->m)) +
                (365 * 24 * 60 * 60 * ($diff->y))
            );

            // Handle attendance submission
            if (isset($_POST['attend'])) {
                $check = $conn->prepare("SELECT * FROM event_attendance WHERE event_id = ? AND user_id = ?");
                $check->bind_param("ii", $eventId, $_SESSION['userId']);
                $check->execute();
                $exists = $check->get_result();

                if ($exists->num_rows === 0) {
                    $insert = $conn->prepare("INSERT INTO event_attendance (event_id, user_id) VALUES (?, ?)");
                    $insert->bind_param("ii", $eventId, $_SESSION['userId']);
                    $insert->execute();

                    // Create notification for event organizer
                    include 'includes/notification_helper.php';
                    $notificationText = ucwords($_SESSION['userUid']) . " is attending your event: " . ucwords($row['title']);
                    $notificationLink = "event-page.php?id=" . $eventId;
                    logNotification($conn, $row['event_by'], $_SESSION['userId'], 'reaction', 'event', $eventId, $notificationText, $notificationLink);
                }
            }

            // Fetch attendees
            $attendees = [];
            $attendee_sql = "SELECT u.uidUsers, u.userImg FROM event_attendance ea JOIN users u ON ea.user_id = u.idUsers WHERE ea.event_id = ? LIMIT 5";
            $attendee_stmt = $conn->prepare($attendee_sql);
            $attendee_stmt->bind_param("i", $eventId);
            $attendee_stmt->execute();
            $attendee_result = $attendee_stmt->get_result();

            while ($a = $attendee_result->fetch_assoc()) {
                $attendees[] = $a;
            }

            // Check if current user already attended
            $attended = false;
            $check_stmt = $conn->prepare("SELECT * FROM event_attendance WHERE event_id = ? AND user_id = ?");
            $check_stmt->bind_param("ii", $eventId, $_SESSION['userId']);
            $check_stmt->execute();
            $check_res = $check_stmt->get_result();
            if ($check_res->num_rows > 0) {
                $attended = true;
            }
            ?>

            <div class="event-hero-container">
                <div class="event-bg-blur" style="background-image: url('uploads/<?php echo $row['event_image']; ?>');"></div>
                
                <img class="event-main-img" src="uploads/<?php echo $row['event_image']; ?>" alt="Event Flyer">
            </div>
            <div class="d-flex justify-content-between px-3">
                <div class="text-center">
                    <img class="event-author-img" src="uploads/<?php echo $row['userImg']; ?>">
                    <p class="small text-muted mt-2">Organizer: <br><strong><?php echo ucwords($row['uidUsers']); ?></strong></p>
                </div>
                
                <div class="w-100 pl-5 pt-3">
                     <div class="clock"></div>
                     <div class="message"></div>
                </div>
            </div>

            <div class="px-3 pt-3">
                <div class="text-center px-2">
                    <h1 class="display-4" style="font-size: 2.5rem; font-weight: bold;"><?php echo ucwords($row['title']) ?></h1>
                    <h5 class="text-muted text-uppercase"><?php echo ucwords($row['e_headline']) ?></h5>
                    <hr>
                    
                    <p class="text-justify lead" style="font-size: 1rem;"><?php echo nl2br($row['description']) ?></p>
                    
                    <br><br>
                    <form method="POST">
                        <?php if ($attended): ?>
                            <button type="button" class="btn btn-success btn-lg shadow" disabled>
                                <i class="fa fa-check"></i> You’re Attending
                            </button>
                        <?php else: ?>
                            <button type="submit" name="attend" class="btn btn-primary btn-lg shadow">
                                Attend Event
                            </button>
                        <?php endif; ?>
                    </form>

                    <br><br>
                    <h5>Who else is going?</h5>
                    <div class="d-flex justify-content-center mt-3">
                        <?php
                        if (count($attendees) > 0) {
                            foreach ($attendees as $a) {
                                echo '<img src="uploads/' . htmlspecialchars($a['userImg']) . '" title="' . htmlspecialchars($a['uidUsers']) . '" class="rounded-circle mx-1 border" width="50" height="50" style="object-fit:cover;">';
                            }
                        } else {
                            echo "<p class='text-muted'>No one has joined yet. Be the first!</p>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/flipclock.js"></script> 

<script type="text/javascript">
var clock;
$(document).ready(function() {
    var clock;
    clock = $('.clock').FlipClock({
        clockFace: 'DailyCounter',
        autoStart: false,
        callbacks: {
            stop: function() {
                $('.message').html('<br><h1 class="text-success">The Event is Happening!</h1>')
            }
        }
    });
    clock.setTime(<?php echo $diff_sec ?>);
    clock.setCountdown(true);
    clock.start();
});
</script>

</body>
</html>