<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = $activePage ?? '';

$isLoggedIn = isset($_SESSION['user_id']);
$accountHref = $isLoggedIn ? 'account.php' : 'login.php';

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) $cartCount += (int)$qty;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/tea_bag.png">

    <title>The Tea Shop</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;700&family=Bellefair&family=Barlow:wght@400;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/styles.css">
</head>

<?php
    $bodyClass = $bodyClass ?? 'background';
?>
<body class="<?php echo htmlspecialchars($bodyClass); ?>">

<header class="primary-header flex">
    <div class="primary-header-1">

        <div>
            <a href="index.php"><img src="assets/tea_bag.png" alt="Tea bag logo" class="logo"></a>
        </div>

        <button class="mobile-nav-toggle" aria-controls="primary-navigation" aria-expanded="false"></button>

        <nav>
            <ul id="primary-navigation" data-visible="false" class="primary-navigation underline-indicators flex">
                <li class="<?php echo $activePage === 'home' ? 'active' : ''; ?>">
                    <a class="uppercase ff-serif" href="index.php">Home</a>
                </li>

                <li class="<?php echo $activePage === 'account' ? 'active' : ''; ?>">
                    <a class="uppercase ff-serif" href="<?php echo htmlspecialchars($accountHref); ?>">Account</a>
                </li>

                <li class="<?php echo $activePage === 'cart' ? 'active' : ''; ?>">
                    <a class="uppercase ff-serif nav-cart-link" href="cart.php">Cart
                        (<span class="cart-count" data-count="<?php echo $cartCount; ?>"><?php echo $cartCount; ?></span>)
                    </a>
                </li>
            </ul>
        </nav>

    </div>

    <?php if (!empty($showBanner)): ?>
        <div class="banner-leading">
            <h1 class="text-green fs-800 ff-serif uppercase letter-spacing-1">The Tea Shop</h1>

            <p class="text-green ff-serif letter-spacing-2">A moment of history in a cup of tea.</p>

            <p class="second-p text-green ff-serif letter-spacing-2">With our wide assortment of tea, we hope at least one <br> sparks your interest.</p>
        </div>
    <?php endif; ?>
</header>