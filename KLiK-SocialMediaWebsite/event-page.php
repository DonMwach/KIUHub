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

            <img class="blog-cover" src="uploads/<?php echo $row['event_image']; ?>">
            <img class="blog-author" src="uploads/<?php echo $row['userImg']; ?>">

            <div class="px-5">
                <div class="text-center px-5">
                    <br><br><br>
                    <h1><?php echo ucwords($row['title']) ?></h1>
                    <br>
                    <h6 class="text-muted"><?php echo ucwords($row['e_headline']) ?></h6>
                    <br><br><br>

                    <h3>Event Countdown</h3>
                    <br>
                    <div class="clock" style="margin-left:5%;"></div>
                    <div class="message"></div>
                    <br><br><br>

                    <p class="text-justify"><?php echo $row['description'] ?></p>
                    <br><br>
                    <p class="text-muted text-left">Organized By: <?php echo ucwords($row['uidUsers']); ?></p>

                    <br><br>
                    <!-- Attend Button -->
                    <form method="POST">
                        <?php if ($attended): ?>
                            <button type="button" class="btn btn-success btn-lg" disabled>✅ You’re Attending</button>
                        <?php else: ?>
                            <button type="submit" name="attend" class="btn btn-primary btn-lg">Attend Event</button>
                        <?php endif; ?>
                    </form>

                    <br><br>
                    <h5>People Attending:</h5>
                    <div class="d-flex justify-content-center">
                        <?php
                        if (count($attendees) > 0) {
                            foreach ($attendees as $a) {
                                echo '<img src="uploads/' . htmlspecialchars($a['userImg']) . '" title="' . htmlspecialchars($a['uidUsers']) . '" class="rounded-circle mx-1" width="50" height="50">';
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
