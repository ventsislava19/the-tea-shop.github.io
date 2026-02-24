<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Connect to DB.
require_once '../config/db.php';

// Load PHPMailer classes manually.
require_once __DIR__ . '/PHPMailer-7.0.2/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer-7.0.2/src/SMTP.php';
require_once __DIR__ . '/PHPMailer-7.0.2/src/Exception.php';

// Import PHPMailer classes into the current namespace.
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Sends an order confirmation email to the user who placed the order.
function sendOrderConfirmation($userId, $orderId, $totalAmount) {
    // Use the global PDO connection created in db.php.
    global $pdo;

    $mailConfig = require __DIR__ . '/../config/mail.php';

    // Fetch user's email & name from the database so we know where to send the email.
    $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    // If user record doesn't exist (or query failed), don't attempt to send.
    if (!$user) return;
    // Create a new PHPMailer instance and true exceptions inside PHPMailer.
    $mail = new PHPMailer(true);

    try {
        // SMTP setup for Mailtrap.
        $mail->isSMTP();
        $mail->Host     = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth = true;
        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];
        $mail->Port     = $mailConfig['port'];

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($user['email'], $user['name']);

        // Send email as HTML.
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        $mail->Subject = 'Your Tea Shop Order Confirmation';
        $mail->Body = "<h2>Thank you for your order, {$user['name']}!</h2>
                       <p>Your order #<strong>{$orderId}</strong> has been received.</p> <p><strong>Total:</strong> €" . number_format ($totalAmount, 2) . "!</p>";

        $mail->send();
    } catch (Exception $ex) {
        // Log the error instead of breaking the checkout flow, keeping the order creation successful even if email fails.
        error_log("Email error: " . $mail->ErrorInfo);
    }

}