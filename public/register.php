<?php

// Start a session if one isn’t already active.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DB.
require_once '../config/db.php';

$error = ''; // Holds error messages displayed to the user.
$success = ''; // Unused as of rn.
// Used to repopulate form fields if registration fails.
$name = '';
$email = '';

// Handle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read and clean up user input.
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';

    } else {
        // Check for duplicate email.
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        $exists = $check->fetch(PDO::FETCH_ASSOC);

        if ($exists) {
            $error = 'This email is already registered.';

        } else {
            // Hashes password before storing it.
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert the new user into the database.
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$name, $email, $hash])) {
                header("Location: login.php");
                exit;

            } else {
                $error = 'Registration failed. Please try again.';
            }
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
        <h1 class="auth-title">REGISTER</h1>

        <!-- Display error message if registration fails. -->
        <?php if (!empty($error)) : ?>
            <p class="auth-message auth-message--error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <!-- Registration form -->
        <form method="POST" class="auth-form" novalidate>
            <!-- Values (both email and name) are preserved if validation fails. -->
            <input type="text" name="name" placeholder="NAME: ENTER NAME" value="<?= htmlspecialchars($name) ?>" required>
            <input type="email" name="email" placeholder="E-MAIL: ENTER EMAIL" value="<?= htmlspecialchars($email) ?>" required>
            <input type="password" name="password" placeholder="PASSWORD: ENTER PASSWORD" required>

            <button type="submit" class="auth-submit">REGISTER</button>
        </form>

        <p class="auth-alt">ALREADY HAVE AN ACCOUNT? <a href="login.php">LOGIN HERE.</a></p>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>