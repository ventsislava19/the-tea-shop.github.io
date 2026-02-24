<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kick user out if not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}