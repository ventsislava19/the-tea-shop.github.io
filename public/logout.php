<?php

// Start the session so we can destroy it.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destroy all session data.
// session_unset(); // Unset all session variables.
// session_destroy(); // Destroy the session itself.

// Doesn't destroy the whole session, just the user info - cart is kept.
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);

header('Location: login.php');
exit;