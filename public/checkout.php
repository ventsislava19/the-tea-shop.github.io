<?php

// Start session if not started yet.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require user to be logd in.
require_once '../includes/auth.php';

// DB connection ($pdo).
require_once '../config/db.php';

// Email helper.
require_once '../includes/mailer.php';

// Order status progression helper (PAID, PROCESSING, SHIPPED).
require_once '../includes/order_status.php';

// Advance statuses whenever this page is visited (keeps DB and UI synced).
advanceOrderStatuses($pdo);

// Get the currently logged-in user ID.
$userId = $_SESSION['user_id'] ?? null;

// Retrieve cart contents from the session.
$cart = $_SESSION['cart'] ?? [];

// If cart is empty, go back to cart page (no checkout without items).
if (!$cart || !is_array($cart) || count($cart) === 0) {
    header('Location: cart.php');
    exit;
}

$activePage = 'cart';

$bodyClass = 'background';

// Flag to determine which checkout UI to show.
$orderPlaced = false;

// Will store the newly created order ID.
$orderId = null;

// Handle checkout form submssion.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Read the chosen payment option.
    $choice = $_POST['payment_choice'] ?? '';

    if ($choice !== 'pay_now' && $choice !== 'pay_later') {
        die('Invalid payment choice.');
    }

    // Get produt IDs from the cart.
    $ids = array_keys($cart);

    // Build placeholders for SQL IN (...) query.
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    // Load product prices from the database.
    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate total.
    $total = 0.0;
    foreach ($products as $p) {
        $pid = (int)$p['id'];
        $qty = (int)($cart[$pid] ?? 0);
        $total += ((float)$p['price']) * $qty;
    }

    // Decide initial status based on choice.
    $initialStatus = ($choice === 'pay_now') ? 'PAID' : 'PROCESSING';

    // Begin transaction so order and items are saved atomically.
    $pdo->beginTransaction();

    try {
        // Insert order.
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $total, $initialStatus]);

        // New order ID.
        $orderId = (int)$pdo->lastInsertId();

        // Prepare statement for inserting order items.
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, price, quantity) VALUES (?, ?, ?, ?)");

        // Insert each cart item into order_items.
        foreach ($products as $p) {
            $pid = (int)$p['id'];
            $qty = (int)($cart[$pid] ?? 0);

            // Skip invalid or zero-quantity items.
            if ($qty <= 0) continue;

            $itemStmt->execute([$orderId, $pid, (float)$p['price'], $qty]);
        }

        // Commit DB changes.
        $pdo->commit();

        // Clear cart.
        unset($_SESSION['cart']);

        // Send confirmation email.
        sendOrderConfirmation($userId, $orderId, $total);

        // Mark order as placed to wsitch UI state.
        $orderPlaced = true;

    } catch (Exception $ex) {
        // Roll back all changes if anything fails.
        $pdo->rollBack();
        die("Checkout failed: " . $ex->getMessage());
    }
}
?>

<?php
    $activePage = 'cart';
    $bodyClass = 'background';
    require_once __DIR__ . '/../includes/header.php';
?>

<main class="checkout-layout">
    <h1 class="page-title-checkout uppercase ff-serif">Checkout</h1>

    <?php if (!$orderPlaced): ?>
        <div class="checkout-actions">
            <form method="POST" style="display:inline;">
                <input type="hidden" name="payment_choice" value="pay_now">
                <button type="submit" class="cart-link checkout-btn">PAY NOW</button>
            </form>

            <form method="POST" style="display:inline;">
                <input type="hidden" name="payment_choice" value="pay_later">
                <button type="submit" class="cart-link checkout-btn">PAY LATER</button>
            </form>
        </div>

    <?php else: ?>
        <p class="ff-serif uppercase checkout-success"><i>Order placed successfully!</i></p>

        <p class="ff-serif checkout-order-placed">Thank you for placing this order with us!</p>

        <p class="ff-serif checkout-order-placed-email">A confirmation email has been sent to your inbox with the order number.</p>

        <div class="checkout-actions">
            <a class="ff-serif uppercase cart-link" href="index.php">Return to shop...</a>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>