<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../models/Cart.php';
require_once __DIR__ . '/../../core/helpers.php';

// Render every page through one output filter (consistent icons, no emoji)
if (!defined('BIDORA_OUTPUT_FILTER')) {
    define('BIDORA_OUTPUT_FILTER', true);
    ob_start('bidora_polish_output');
}

// Shopping cart count for the logged-in user
$cartCount = 0;

if (Auth::check()) {
    $headerCartModel = new Cart();
    $cartCount = (int) $headerCartModel->getCount(Auth::id());
}

$currentPage = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';

$navActive = function (array $pages) use ($currentPage) {
    return in_array($currentPage, $pages, true) ? ' aria-current="page"' : '';
};

$searchValue = htmlspecialchars(
    is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
    ENT_QUOTES,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#5B3DF5">
    <title><?= htmlspecialchars($pageTitle ?? 'Bidora', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preload" href="assets/fonts/bricolage-grotesque-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/instrument-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%235B3DF5'/%3E%3Ctext x='16' y='23' font-family='Arial' font-weight='700' font-size='20' fill='white' text-anchor='middle'%3Eb%3C/text%3E%3Ccircle cx='25' cy='22' r='2.6' fill='%23FFB224'/%3E%3C/svg%3E">
</head>
<body>

<header class="site-header">

    <div class="container header-row">

        <a href="index.php" class="brand" aria-label="Bidora home">bidora<span>.</span></a>

        <form action="index.php" method="GET" class="header-search" role="search">
            <input type="hidden" name="page" value="products">
            <?= bidora_icon('search') ?>
            <input type="search" name="q" placeholder="Search products, brands and stores" aria-label="Search products" value="<?= $searchValue ?>">
            <button type="submit">Search</button>
        </form>

        <nav class="header-icons" aria-label="Your shortcuts">

            <a href="index.php?page=barcode" class="icon-link"<?= $navActive(['barcode', 'scan_barcode']) ?>>
                <?= bidora_icon('scan') ?>
                <span class="label">Scan</span>
            </a>

            <a href="index.php?page=watchlist" class="icon-link"<?= $navActive(['watchlist']) ?>>
                <?= bidora_icon('heart') ?>
                <span class="label">Watchlist</span>
            </a>

            <a href="index.php?page=cart" class="icon-link"<?= $navActive(['cart', 'checkout']) ?>
               aria-label="Cart, <?= $cartCount ?> items">
                <?= bidora_icon('cart') ?>
                <span class="label">Cart</span>
                <?php if ($cartCount > 0): ?>
                    <span class="count-badge"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                <?php endif; ?>
            </a>

            <?php if (Auth::check()): ?>

                <a href="index.php?page=notifications" class="icon-link"<?= $navActive(['notifications']) ?>>
                    <?= bidora_icon('bell') ?>
                    <span class="label">Alerts</span>
                    <span id="notificationBadge" class="count-badge" hidden aria-live="polite"></span>
                </a>

                <a href="index.php?page=account" class="icon-link"<?= $navActive(['account', 'edit_profile', 'change_password', 'orders', 'order']) ?>>
                    <?= bidora_icon('user') ?>
                    <span class="label">Account</span>
                </a>

                <form action="index.php?page=logout" method="POST" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="icon-link" title="Sign out">
                        <?= bidora_icon('logout') ?>
                        <span class="label">Sign out</span>
                    </button>
                </form>

            <?php else: ?>

                <a href="index.php?page=login" class="icon-link"<?= $navActive(['login', 'register']) ?>>
                    <?= bidora_icon('user') ?>
                    <span class="label">Sign in</span>
                </a>

            <?php endif; ?>

            <a href="index.php?page=sell" class="btn btn-primary header-sell">
                <?= bidora_icon('plus') ?>
                <span class="label-long">Sell an item</span>
            </a>

        </nav>

    </div>

    <nav class="site-nav" aria-label="Main navigation">
        <div class="container">
            <a href="index.php"<?= $navActive(['home']) ?>>Home</a>
            <a href="index.php?page=products"<?= $navActive(['products', 'product']) ?>>Shop</a>
            <a href="index.php?page=auctions"<?= $navActive(['auctions', 'auction', 'my_bids', 'won_auctions']) ?>><span class="live-dot" aria-hidden="true"></span>Live auctions</a>
            <a href="index.php?page=deals"<?= $navActive(['deals']) ?>>Deals</a>
            <a href="index.php?page=categories"<?= $navActive(['categories']) ?>>Categories</a>
            <a href="index.php?page=barcode"<?= $navActive(['barcode', 'scan_barcode']) ?>>Compare prices</a>
            <a href="index.php?page=feed"<?= $navActive(['feed', 'my_feed']) ?>>My feed</a>
            <?php if (Auth::check()): ?>
                <span class="nav-greeting">Signed in as <?= htmlspecialchars(Auth::name(), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
    </nav>

</header>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const badge = document.getElementById('notificationBadge');
    if (!badge) return;
    let loading = false;
    async function updateNotificationCount() {
        if (loading) return;
        loading = true;
        try {
            const response = await fetch('index.php?page=notification_count', { cache: 'no-store' });
            if (!response.ok) return;
            const result = await response.json();
            const count = Number(result.count || 0);
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count === 0;
        } catch (error) {
            console.error('Notification update failed.');
        } finally {
            loading = false;
        }
    }
    updateNotificationCount();
    setInterval(updateNotificationCount, 5000);
});
</script>
