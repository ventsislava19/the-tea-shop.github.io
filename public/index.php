<?php

// Start the session only if it hasn’t already been started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection.
require_once '../config/db.php';

// Check whether the user is logged in.
$isLoggedIn = isset($_SESSION['user_id']);
// In header if logged Account goes to actual account, if logged out Account goes to login.
$accountHref = $isLoggedIn ? 'account.php' : 'login.php';

// Read filter values from the URL (GET parameters). By default is no filter.
$origin = $_GET['origin'] ?? '';
$caffeine = $_GET['caffeine'] ?? '';

// Whitelists to prevent invalid filter values from the URL.
$allowedOrigins = ['China','Japan','India','Nepal','Bulgaria','Taiwan'];
$allowedCaffeine = ['caffeinated','caffeine_free'];

// Validate origin and caffeine filter.
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) $origin = '';
if ($caffeine !== '' && !in_array($caffeine, $allowedCaffeine, true)) $caffeine = '';

// Dynamic Sql query.
$sql = "SELECT id, name, description, price, image, origin_country, caffeine FROM products WHERE 1=1";
$params = [];

// If origin and/or caffeine filter is active, add it to the query.
if ($origin !== '') { $sql .= " AND origin_country = ?"; $params[] = $origin; }
if ($caffeine !== '') { $sql .= " AND caffeine = ?"; $params[] = $caffeine; }

// Show newest products first.
$sql .= " ORDER BY created_at DESC";

// Prepare and execute the filtered query.
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(); // Fetch all matching products as an array.

// Converts database caffeine values into once with capital letters and no _.
function caffeineLabel(string $v): string {
    return $v === 'caffeine_free' ? 'Caffeine-free' : 'Caffeinated';
}
?>

<?php
    // Values used by header.php to highlight nav items and show hero banner.
    $activePage = 'home';
    $showBanner = true;
    $bodyClass = 'home background';

    require_once __DIR__ . '/../includes/header.php';
?>

<main id="main" class="shop-layout">

    <!-- Filters. -->
    <aside class="filters-panel">
        <p class="filters-title uppercase ff-serif text-brown">Filters</p>

        <!-- Filters form uses GET so filters appear in the URL -->
        <form method="GET" action="index.php" class="filters-form">
            <div class="filters-group">
                <p class="filters-subtitle ff-serif text-brown">Caffeine</p>

                <label class="filter-option">
                    <input type="radio" name="caffeine" value="" <?php echo $caffeine===''?'checked':''; ?>>
                    <span>All</span>
                </label>

                <label class="filter-option">
                    <input type="radio" name="caffeine" value="caffeinated" <?php echo $caffeine==='caffeinated'?'checked':''; ?>>
                    <span>Caffeinated</span>
                </label>

                <label class="filter-option">
                    <input type="radio" name="caffeine" value="caffeine_free" <?php echo $caffeine==='caffeine_free'?'checked':''; ?>>
                    <span>Caffeine-free</span>
                </label>
            </div>

            <hr class="filters-divider">

            <div class="filters-group">
                <p class="filters-subtitle ff-serif text-brown">Country of origin</p>

                <label class="filter-option">
                    <input type="radio" name="origin" value="" <?php echo $origin===''?'checked':''; ?>>
                    <span>All</span>
                </label>

                <?php foreach (['China','Japan','India','Nepal','Bulgaria','Taiwan'] as $c): ?>
                    <label class="filter-option">
                        <input type="radio" name="origin" value="<?php echo $c; ?>" <?php echo $origin===$c?'checked':''; ?>>
                        <span>From <?php echo htmlspecialchars($c); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="filters-actions">
                <button type="submit">Apply</button>
                <a class="reset-link ff-serif" href="index.php">Reset</a>
            </div>
        </form>
    </aside>

    <!-- Products. -->
    <section class="products-section">
        <div class="products-grid">
            <!-- If products array is empty. -->
            <?php if (empty($products)): ?>
                <p class="ff-serif text-brown">No teas found.</p>
            <?php endif; ?>

            <!-- Render each product card. -->
            <?php foreach ($products as $product): ?>
                <?php
                    // Load product image (fallback if missing).
                    $img = !empty($product['image']) ? basename($product['image']) : 'winter_sun.jpg';
                    $imgPath = "assets/teas/" . $img;
                ?>

                <article class="product-card">
                    <div class="product-img-wrap">
                        <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </div>

                    <div class="product-actions">

                        <p class="product-name">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </p>

                        <p class="product-meta">
                            <?php echo htmlspecialchars(caffeineLabel($product['caffeine'])); ?>
                        </p>

                        <p class="product-desc">
                            <?php echo htmlspecialchars($product['description']); ?>
                        </p>

                        <p class="product-meta">
                            <?php echo htmlspecialchars($product['origin_country']); ?>
                        </p>

                        <p class="product-price">
                            €<?php echo number_format((float)$product['price'], 2); ?>
                        </p>

                        <!-- Add-to-cart form (AJAX handled below) interacts with cart.php in the fn bellow. -->
                        <form class="add-to-cart-form">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                            <button type="submit" class="add-btn">Add to cart</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
    // Handles AJAX "Add to cart" form without page reload -  updates the cart counter in the header in real time.
    document.querySelectorAll('.add-to-cart-form').forEach(form => {
        form.addEventListener('submit', async e => {
            e.preventDefault();

            // Disable button to prevent double submits.
            const btn = form.querySelector('button');
            btn.disabled = true;

            // Build form data for AJAX request.
            const formData = new FormData(form);
            formData.append('ajax', '1');

            try {
                // Send request to cart.php.
                const res = await fetch('cart.php', {method: 'POST', body: formData});

                const data = await res.json();

                if (data.success) {
                    // Temporary feedback.
                    btn.textContent = 'Added';

                    setTimeout(() => {
                        btn.textContent = 'Add to cart';
                        btn.disabled = false;
                    }, 900);

                    // Update cart item count in header.
                    const badge = document.querySelector('.cart-count');
                    if (badge) badge.textContent = data.totalItems;

                } else {
                    btn.disabled = false;
                }
            } catch (err) {
                console.error(err);
                btn.disabled = false;
            }
        });
    });
</script>