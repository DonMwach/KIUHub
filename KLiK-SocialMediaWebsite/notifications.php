<?php
session_start();
require 'includes/dbh.inc.php';

define('TITLE', "Notifications | KIUHub");

if (!isset($_SESSION['userId'])) {
    header("Location: login.php");
    exit();
}

include 'includes/HTML-head.php';
?>

<link href="css/notifications.css" rel="stylesheet">
</head>

<body>
<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0 text-gray-800">Your Notifications</h4>
                        <button id="mark-all-read-btn" class="btn btn-sm btn-outline-primary">Mark All as Read</button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div id="notifications-list-page" class="list-group list-group-flush">
                        <!-- Notifications will be loaded here via AJAX -->
                        <div class="p-4 text-center text-secondary">Loading notifications...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/script.js"></script>

<script>
// Ensure notifications load immediately with a small delay to ensure jQuery is ready
$(document).ready(function() {
    // Load notifications immediately on page load
    function loadNotifications(containerId) {
        $.get("includes/get_notifications_ajax.php", function(data) {
            $(containerId).html(data);
        }).fail(function() {
            $(containerId).html('<div class="p-4 text-center text-secondary">Error loading notifications</div>');
        });
    }
    
    // Load immediately
    loadNotifications('#notifications-list-page');
    
    // Then reload every 5 seconds while on this page
    setInterval(function() {
        loadNotifications('#notifications-list-page');
    }, 5000);
});
</script>

</body>
</html>
</html>