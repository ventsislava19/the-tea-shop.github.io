<?php

// Start a session if none exists yet.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DB.
require_once '../config/db.php';

$error = ''; // Holds error messages shown to the user.
$email = ''; // Used to repopulate the email field if login fails.

// For form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read and fix user input.
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'All fields are required.';

    } else {
        // Look up user by email - it's unique, so we expect at most one record.
        $stmt = $pdo->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
        $stmt->execute([$email]);

        // Fetch user data if a matching email exists.
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify password against the hashed password stored in the database.
        if ($user && password_verify($password, $user['password'])) {
            // Store user identity in the session and marks user as logged.
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];

            // Redirect to account page after successful login.
            header("Location: account.php");
            exit;

        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>

<?php
    $activePage = 'account';
    $bodyClass = 'background';
    require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-layout">
    <section class="auth-section">
        <h1 class="auth-title">LOGIN</h1>

        <!-- Display error message if login fails. -->
        <?php if (!empty($error)) : ?>
            <p class="auth-message auth-message--error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="auth-form" novalidate>
            <!-- Value is preserved so the user doesn’t have to retype it. -->
            <input type="email" name="email" placeholder="E-MAIL: ENTER EMAIL" value="<?= htmlspecialchars($email) ?>" required>

            <input type="password" name="password" placeholder="PASSWORD: ENTER PASSWORD" required>

            <button type="submit" class="auth-submit">LOGIN</button>
        </form>

        <p class="auth-alt">DON'T HAVE AN ACCOUNT? <a href="register.php">REGISTER HERE.</a></p>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>