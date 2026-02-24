<?php
// Start a session if it hasn’t been started yet.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // DB connection.
    require_once __DIR__ . '/../config/db.php';
    // Detect whether the request is coming via AJAX (fetch()).
    $isAjax = isset($_POST['ajax']) && $_POST['ajax'] === '1';

    // Ensure the cart session variable exists and is an array.
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    // Handle cart actons (add/+/-) via POST for the AJAX from the index.php.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Re-check AJAX flag inside the POST handler.
        $isAjax = isset($_POST['ajax']) && $_POST['ajax'] === '1';

        // Identify what cart action to perform.
        $action = $_POST['action'] ?? 'add';
        // Read and validate product ID from the reqest.
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

        // Only modify cart if product ID is valid.
        if ($productId > 0) {
            // Read current quantity from cart (0 if not present).
            $currentQty = (int)($_SESSION['cart'][$productId] ?? 0);

            // Up quantity by 1.
            if ($action === 'add' || $action === 'inc') {
                $_SESSION['cart'][$productId] = $currentQty + 1;
            } elseif ($action === 'dec') { // Up quantity by 1.
                $newQty = $currentQty - 1;

                // Remove item completely when quantity becomes 0.
                if ($newQty <= 0) {
                    unset($_SESSION['cart'][$productId]);

                } else {
                    $_SESSION['cart'][$productId] = $newQty;

                }
            } elseif ($action === 'remove') {
                unset($_SESSION['cart'][$productId]);

            } elseif ($action === 'set') {
                $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 0;

                if ($qty <= 0) {
                    unset($_SESSION['cart'][$productId]);

                } else {
                    $_SESSION['cart'][$productId] = $qty;
                }
            }
        }

        // If request is AJAX, return JSON response instead of redirecting.
        if ($isAjax) {
            // Calculate total quamtity of items (sum up all quantities).
            $totalItems = 0;

            foreach ($_SESSION['cart'] as $qty) {
                $totalItems += (int)$qty;
            }

            header('Content-Type: application/json');
            echo json_encode(['success' => true,'totalItems' => $totalItems]);
            exit;
        }

        $redirectTo = $_POST['redirect_to'] ?? 'cart.php';

        // Optional redirect destination from POST (fallback to cart.php).
        $redirectToRaw = $_POST['redirect_to'] ?? 'cart.php';

        // Parse the redirect URL to prevent unsafe redirects.
        $u = parse_url($redirectToRaw);

        // Extract path and only keep the filename.
        $path = $u['path'] ?? 'cart.php';
        $page = basename($path);

        // Allow redirects only to known local pages.
        $allowed = ['index.php', 'cart.php', 'checkout.php', 'account.php'];
        if (!in_array($page, $allowed, true)) {
            $page = 'cart.php';
        }

        // Preserve query string if it exists (e.g., filters in index.php?origin=...).
        $query = isset($u['query']) && $u['query'] !== '' ? ('?' . $u['query']) : '';

        // Redirect to final safe URL.
        header("Location: " . $page . $query);
        exit;
    }

    // Read cart from session.
    $cart = $_SESSION['cart'];
    // Will contain items for rendering in the cart table.
    $items = [];
    $grandTotal = 0.0;

    // If cart is not empty, load product details from the database.
    if (!empty($cart)) {
        // Product IDs in cart.
        $ids = array_keys($cart);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // Create placeholders (?, ?, ?) for IN.
        $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");

        // Load product name + price for all products in the cart.
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Index products by id for fast lookup.
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int)$r['id']] = $r;
        }

        // Build the cart render list (in the same order as session cart IDs).
        foreach ($ids as $id) {
            $id = (int)$id;

            // If product is missing from DB, remove it from cart to avoid errors.
            if (!isset($byId[$id])) {
                unset($_SESSION['cart'][$id]);
                continue;
            }

            // Quantity user has for this product.
            $qty = (int)$cart[$id];
            // Price from DB.
            $price = (float)$byId[$id]['price'];
            // Total for this line item.
            $lineTotal = $qty * $price;
            // Add line item to grand total.
            $grandTotal += $lineTotal;

            // Add structured item for rendering in HTML.
            $items[] = ['id' => $id, 'name' => $byId[$id]['name'], 'qty' => $qty, 'line_total' => $lineTotal];
        }
    }
?>

<?php
    $activePage = 'cart';
    $bodyClass = 'background';
    require_once __DIR__ . '/../includes/header.php';
?>

<main class="cart-layout">
    <h1 class="page-title uppercase ff-serif">Cart</h1>

    <?php if (empty($items)): ?>
        <p class="cart-empty ff-serif">Your cart is empty.</p>
        <div class="cart-actions">
            <a class="ff-serif uppercase cart-link" href="index.php">Continue shopping...</a>
        </div>

    <?php else: ?>
        <!-- Cart table (items and totls). -->
        <div class="cart-table-wrap">
            <table class="cart-table">
                <tbody>
                    <!-- Render each cart item row -->
                    <?php foreach ($items as $it): ?>
                        <tr class="cart-row">
                            <td class="cart-product uppercase ff-serif">
                                <?php echo htmlspecialchars($it['name']); ?>
                            </td>

                            <td class="cart-qty ff-serif">
                                <!-- Quantity controls -->
                                <div class="qty-controls">
                                    <form method="POST" class="qty-form">
                                        <input type="hidden" name="action" value="dec">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$it['id']; ?>">
                                        <button class="qty-btn" type="submit" aria-label="Decrease quantity">-</button>
                                    </form>

                                    <span class="qty-text"><?php echo (int)$it['qty']; ?>x</span>

                                    <form method="POST" class="qty-form">
                                        <input type="hidden" name="action" value="inc">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$it['id']; ?>">
                                        <button class="qty-btn" type="submit" aria-label="Increase quantity">+</button>
                                    </form>
                                </div>
                            </td>

                            <!-- Line total for this item. -->
                            <td class="cart-price ff-serif">
                                €<?php echo number_format((float)$it['line_total'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- Grand total row -->
                    <tr class="cart-total-row">
                        <td class="cart-total-label uppercase ff-serif" colspan="2">Total:</td>
                        <td class="cart-total ff-serif">€<?php echo number_format($grandTotal, 2); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="cart-actions">
                <a class="ff-serif uppercase cart-link" href="index.php">Continue shopping...</a>
                <a class="ff-serif uppercase cart-link" href="checkout.php">Checkout</a>
            </div>
        </div>

    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>