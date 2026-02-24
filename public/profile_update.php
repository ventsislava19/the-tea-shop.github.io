<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication helper.
require_once '../includes/auth.php';
require_once '../config/db.php';

// Get the currently logged-in user's ID from the session.
$userId = (int)($_SESSION['user_id'] ?? 0);
// If no valid user ID exists, force login.
if ($userId <= 0) {
    header('Location: login.php');
    exit;
}

// So it only accepts POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: account.php');
    exit;
}

// Validate the action.
$action = $_POST['action'] ?? '';
if ($action !== 'update_all') {
    $_SESSION['profile_error'] = 'Invalid request.';
    header('Location: account.php');
    exit;
}

// Read and clean basic profile fields.
$name  = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

// Read password-related fields (may be empty if password is not being changed).
$currentPassword = $_POST['current_password'] ?? '';
$newPassword     = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Determine whether the user intends to change their password.
$changingPassword = ($currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '');

try {
    // Validations.
    if ($name === '' || mb_strlen($name) < 2) {
        throw new Exception('Name must be at least 2 characters.');
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address.');
    }

    // Ensure email is not already used by another account.
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
    $check->execute([$email, $userId]);
    if ($check->fetch()) {
        throw new Exception('That email is already in use.');
    }

    // Start a transaction so profile and password updates succeed or fail together.
    $pdo->beginTransaction();

    // Update name and email.
    $upd = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
    $upd->execute([$name, $email, $userId]);

    // Keep session data in sync with updated profile info.
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    // New password logic validation.
    if ($changingPassword) {
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            throw new Exception('To change password, fill Old password, New password, and Confirm new password.');
        }

        if (strlen($newPassword) < 8) {
            throw new Exception('New password must be at least 8 characters.');
        }

        if ($newPassword !== $confirmPassword) {
            throw new Exception('New passwords do not match.');
        }

        // Fetch the current password hash from the database.
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        // Safety check (should never happen unless user was deleted mid-request).
        if (!$row) {
            throw new Exception('User not found.');
        }

        // Verify old password aginst the stored hash..
        if (!password_verify($currentPassword, $row['password'])) {
            throw new Exception('Old password is incorrect.');
        }

        // Save new hashed password.
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updPw = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updPw->execute([$newHash, $userId]);
    }

    // Commit all changes if everything succeeded.
    $pdo->commit();

    // Set success messge depending on what was updated.
    $_SESSION['profile_success'] = $changingPassword ? 'Profile updated and password changed.' : 'Profile updated.';

    header('Location: account.php');
    exit;

} catch (Exception $ex) {
    // Roll back any partial changes if an error occurred.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Store error message to display on the account page.
    $_SESSION['profile_error'] = $ex->getMessage();

    header('Location: account.php');
    exit;
}