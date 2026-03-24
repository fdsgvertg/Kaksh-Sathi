<?php
// location_session.php
// start session if not started, and ensure a default location is present
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// default location value (change 'All' if you want another default)
if (!isset($_SESSION['location'])) {
    $_SESSION['location'] = 'All';
}
?>
