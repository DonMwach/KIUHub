<?php
session_start();
require 'includes/dbh.inc.php';
require 'includes/notification_helper.php';
require 'includes/poll.class.php';

define('TITLE', "Poll | KLiK");

// Redirect if user is not logged in
if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

// Redirect if poll ID is missing
if (!isset($_GET['poll'])) {
    header("Location: index.php");
    exit();
}

$pollid = $_GET['poll'];
$poll = new Poll;
$pollData = $poll->getPolls($pollid);

// Handle vote submission BEFORE any HTML output
if (isset($_POST['voteSubmit'])) {
    // Check if user has already voted and poll is not locked
    $stmt = $conn->prepare('SELECT poll_option_id FROM poll_votes WHERE poll_id = ? AND vote_by = ?');
    $stmt->bind_param("ss", $_POST['pollID'], $_SESSION['userId']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $voted = $row['poll_option_id'] ?? null;

    $canVote = empty($voted) && ($pollData['poll']['locked'] == 0);

    if ($canVote) {
        $voteData = [
            'poll_id' => $_POST['pollID'],
            'poll_option_id' => $_POST['voteOpt'],
            'poll_vote_by' => $_SESSION['userId']
        ];
        $poll->vote($voteData);

        if (!empty($pollData['poll']['created_by']) && $pollData['poll']['created_by'] != $_SESSION['userId']) {
            logNotification(
                $conn,
                $pollData['poll']['created_by'],
                $_SESSION['userId'],
                'reaction',
                'poll',
                $_POST['pollID'],
                'Someone voted in your poll.',
                'poll.php?poll=' . $_POST['pollID']
            );
        }
    }

    // Redirect immediately to avoid header issues
    header("Location: poll.php?poll=" . $_POST['pollID']);
    exit();
}

include 'includes/HTML-head.php';
?>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="row">
        <div class="col-sm-3">
            <?php include 'includes/profile-card.php'; ?>
        </div>

        <div class="col-sm-9" id="user-section">
            <img class="event-cover" src="img/pollpage-cover.png">
            <div class="px-5 my-5">
                <div class="px-5">
                    <?php if (empty($pollData) || empty($pollData['poll'])): ?>
                        <h3 class="text-danger">Poll not found or unavailable.</h3>
                        <?php include 'includes/footer.php'; exit(); ?>
                    <?php endif; ?>

                    <form action="" method="post" name="pollFrm">
                        <h1><?= htmlspecialchars($pollData['poll']['subject']); ?></h1>
                        <p class="text-muted"><?= htmlspecialchars($pollData['poll']['poll_desc']); ?></p>
                        <br>

                        <?php
                        // Determine if poll is locked
                        $isLocked = ($pollData['poll']['locked'] == 1);

                        // Check if the user has already voted
                        $stmt = $conn->prepare('SELECT poll_option_id FROM poll_votes WHERE poll_id = ? AND vote_by = ?');
                        $stmt->bind_param("ss", $pollid, $_SESSION['userId']);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $row = $result->fetch_assoc();
                        $voted = $row['poll_option_id'] ?? null;

                        // Determine whether user can vote
                        $canVote = !$isLocked && empty($voted);
                        ?>

                        <div class="funkyradio">
                            <?php foreach ($pollData['options'] as $opt): ?>
                                <div class="funkyradio-info">
                                    <input type="radio" 
                                           name="voteOpt" 
                                           id="option<?= $opt['id']; ?>" 
                                           value="<?= $opt['id']; ?>"
                                           <?= ($opt['id'] == $voted) ? 'checked' : ''; ?>
                                           <?= (!$canVote) ? 'disabled' : ''; ?>>
                                    <label for="option<?= $opt['id']; ?>"><?= htmlspecialchars($opt['name']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <br><br>

                        <?php if ($canVote): ?>
                            <input type="submit" name="voteSubmit" class="btn btn-lg btn-primary" value="Submit Vote">
                            <hr>
                        <?php endif; ?>

                        <?php
                        // Show results if user voted OR poll is locked
                        if (!empty($voted) || $isLocked):
                            $pollResult = $poll->getResult($pollid);
                        ?>
                            <h1>Results</h1>
                            <b class="text-muted">Total Votes: </b><?= $pollResult['total_votes']; ?><br><br>

                            <div class="col-md-12 col-lg-8">
                                <?php
                                $barColorArr = ['azure','emerald','violet','yellow','red'];
                                $i = 0;
                                foreach ($pollResult['options'] as $opt => $vote):
                                    $votePercent = ($pollResult['total_votes'] > 0)
                                        ? round(($vote / $pollResult['total_votes']) * 100)
                                        : 0;
                                    $barColor = $barColorArr[$i % count($barColorArr)];
                                ?>
                                    <div class="line-progress margin-b-20" data-prog-percent="<?= $votePercent / 100; ?>">
                                        <div></div>
                                        <p class="progress-title"><?= htmlspecialchars($opt) . " - <b>$vote user(s)</b> ($votePercent%)"; ?></p>
                                    </div>
                                <?php $i++; endforeach; ?>
                            </div>

                            <br><br>
                            <a href="./poll-voters.php?poll=<?= $pollid; ?>" class="btn btn-secondary">View All Votes</a>
                            <a href="./poll-view.php" class="btn btn-secondary">View All Polls</a>
                        <?php endif; ?>

                        <input type="hidden" name="pollID" value="<?= $pollData['poll']['id']; ?>">
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.waypoints.min.js"></script>
<script src="js/progressbar.min.js"></script>
<script src="js/scripts.js"></script>
</body>
</html>
