<?php

require __DIR__ . '/layouts/header.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($value)
{
    return number_format((float) $value, 2) . ' EGP';
}

// Return a product image path only when it is a valid uploaded file
function getProductImage($product)
{
    $path = $product['image_path'] ?? ($product['cover_image'] ?? '');

    if (
        is_string($path)
        && preg_match('~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~', $path)
        && is_file(__DIR__ . '/../' . $path)
    ) {
        return $path;
    }

    return null;
}

function productThumb($product)
{
    $path = getProductImage($product);

    if ($path === null) {
        return '<div class="product-placeholder">' . bidora_icon('box') . '</div>';
    }

    return '<img src="' . e($path) . '" alt="' . e($product['title'] ?? '') . '" loading="lazy">';
}

function auctionEnd($product)
{
    return e(date(DATE_ATOM, strtotime($product['ends_at'])));
}

function auctionLink($product)
{
    return 'index.php?page=auction_product&amp;id=' . (int) $product['id'];
}

$spotlight = $liveAuctions[0] ?? null;
$nextUp = array_slice($liveAuctions, 1, 3);
$popularCategories = array_slice(
    array_values(array_filter($categories, fn($c) => (int) $c['product_count'] > 0)),
    0,
    5
);

?>

<main>

    <!-- Hero: search on the left, the auction closing soonest on the right -->
    <section class="home-hero">
        <div class="container">

            <div>
                <h1 class="hero-title">Buy it now, bid on it, or find it cheaper.</h1>

                <p class="hero-lede">
                    One marketplace for fixed-price shopping, live auctions and
                    barcode price checks across every Bidora store.
                </p>

                <form class="hero-search" action="index.php" method="GET" role="search">
                    <input type="hidden" name="page" value="products">
                    <?= bidora_icon('search') ?>
                    <input type="search" name="q" placeholder="What are you looking for?" aria-label="Search products">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>

                <div class="hero-chips" aria-label="Popular categories">
                    <?php foreach ($popularCategories as $category): ?>
                        <a class="chip" href="index.php?page=products&amp;category=<?= (int) $category['id'] ?>"><?= e($category['name']) ?></a>
                    <?php endforeach; ?>
                    <a class="chip" href="index.php?page=barcode"><?= bidora_icon('scan') ?> Scan a barcode</a>
                </div>

                <div class="hero-facts">
                    <div><strong><?= number_format((int) $totalProducts) ?></strong> active listings</div>
                    <div><strong><?= (int) ($liveAuctionCount ?? count($liveAuctions)) ?></strong> auctions running now</div>
                    <div><strong><?= count($categories) ?></strong> categories</div>
                </div>
            </div>

            <?php if ($spotlight): ?>
                <article class="spotlight" aria-label="Auction ending soonest">

                    <a class="spotlight-media" href="<?= auctionLink($spotlight) ?>">
                        <?= productThumb($spotlight) ?>
                        <span class="spotlight-tag"><span class="live-dot"></span> Ending soonest</span>
                    </a>

                    <div class="spotlight-body">
                        <h2><?= e($spotlight['title']) ?></h2>
                        <p class="spotlight-meta">
                            <?= e($spotlight['store_name']) ?>, <?= (int) $spotlight['bid_count'] ?> <?= (int) $spotlight['bid_count'] === 1 ? 'bid' : 'bids' ?>
                        </p>

                        <div class="spotlight-row">
                            <div class="spotlight-bid">
                                <small><?= (int) $spotlight['bid_count'] > 0 ? 'Current bid' : 'Starting bid' ?></small>
                                <strong><?= money($spotlight['current_bid'] ?? $spotlight['starting_price']) ?></strong>
                            </div>
                            <div class="auction-countdown" data-end="<?= auctionEnd($spotlight) ?>">Loading time left</div>
                        </div>

                        <a class="btn btn-amber btn-lg" href="<?= auctionLink($spotlight) ?>">Place a bid</a>
                    </div>

                    <?php if ($nextUp): ?>
                        <div class="spotlight-next">
                            <?php foreach ($nextUp as $item): ?>
                                <a href="<?= auctionLink($item) ?>">
                                    <?php $img = getProductImage($item); ?>
                                    <?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php endif; ?>
                                    <div style="min-width:0;">
                                        <span><?= e($item['title']) ?></span>
                                        <small><?= money($item['current_bid'] ?? $item['starting_price']) ?></small>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </article>
            <?php endif; ?>

        </div>
    </section>

    <!-- Categories -->
    <section class="section">
        <div class="container">
            <div class="section-heading">
                <div>
                    <h2>Shop by category</h2>
                    <p>Twelve departments, from electronics to groceries.</p>
                </div>
                <a href="index.php?page=categories">All categories</a>
            </div>

            <div class="category-grid">
                <?php foreach ($categories as $category): ?>
                    <a class="category-card" href="index.php?page=products&amp;category=<?= (int) $category['id'] ?>">
                        <?php $cover = getProductImage(['cover_image' => $category['cover_image'] ?? '']); ?>
                        <?php if ($cover): ?><img src="<?= e($cover) ?>" alt="" loading="lazy"><?php endif; ?>
                        <h3><?= e($category['name']) ?></h3>
                        <span><?= (int) $category['product_count'] ?> listings</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Live auctions -->
    <section class="section" style="padding-top:0;">
        <div class="container">
            <div class="section-heading">
                <div>
                    <h2><span class="live-dot"></span>Live auctions</h2>
                    <p>Sorted by time left. Bids update the moment they are placed.</p>
                </div>
                <a href="index.php?page=auctions">All auctions</a>
            </div>

            <?php if ($liveAuctions): ?>
                <div class="product-grid">
                    <?php foreach ($liveAuctions as $product): ?>
                        <article class="product-card">
                            <a class="product-image" href="<?= auctionLink($product) ?>">
                                <span class="product-badge auction-badge"><?= bidora_icon('gavel') ?> Auction</span>
                                <?= productThumb($product) ?>
                            </a>
                            <div class="product-info">
                                <span class="product-category"><?= e($product['category_name']) ?></span>
                                <h3><?= e($product['title']) ?></h3>
                                <p class="store-name"><?= e($product['store_name']) ?></p>
                                <span class="price-label"><?= (int) $product['bid_count'] > 0 ? 'Current bid' : 'Starting bid' ?></span>
                                <strong class="product-price"><?= money($product['current_bid'] ?? $product['starting_price']) ?></strong>
                                <div class="auction-countdown" data-end="<?= auctionEnd($product) ?>">Loading time left</div>
                                <a class="btn btn-primary product-button" href="<?= auctionLink($product) ?>">Place a bid</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">No auctions are running right now. New ones appear here as soon as sellers list them.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Deals -->
    <section class="section" style="padding-top:0;">
        <div class="container">
            <div class="section-heading">
                <div>
                    <h2>Today's deals</h2>
                    <p>The biggest price drops from Bidora stores.</p>
                </div>
                <a href="index.php?page=deals">All deals</a>
            </div>

            <?php if ($specialDeals): ?>
                <div class="product-grid">
                    <?php foreach ($specialDeals as $product): ?>
                        <article class="product-card">
                            <a class="product-image" href="index.php?page=product&amp;id=<?= (int) $product['id'] ?>">
                                <span class="product-badge deal-badge">Save <?= (int) $product['discount_percentage'] ?>%</span>
                                <?= productThumb($product) ?>
                            </a>
                            <div class="product-info">
                                <span class="product-category"><?= e($product['category_name']) ?></span>
                                <h3><?= e($product['title']) ?></h3>
                                <p class="store-name"><?= e($product['store_name']) ?></p>
                                <div class="price-row">
                                    <strong class="product-price"><?= money($product['price']) ?></strong>
                                    <del class="old-price"><?= money($product['original_price']) ?></del>
                                </div>
                                <a class="btn btn-outline product-button" href="index.php?page=product&amp;id=<?= (int) $product['id'] ?>">View deal</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">No deals at the moment.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Latest products -->
    <section class="section" style="padding-top:0;">
        <div class="container">
            <div class="section-heading">
                <div>
                    <h2>New on Bidora</h2>
                    <p>Each product is shown once, at its lowest price across stores.</p>
                </div>
                <a href="index.php?page=products">All products</a>
            </div>

            <?php if ($latestProducts): ?>
                <div class="product-grid">
                    <?php foreach ($latestProducts as $product): ?>
                        <?php $offers = (int) ($product['offer_count'] ?? 1); ?>
                        <article class="product-card">
                            <a class="product-image" href="index.php?page=product&amp;id=<?= (int) $product['id'] ?>">
                                <?= productThumb($product) ?>
                            </a>
                            <div class="product-info">
                                <span class="product-category"><?= e($product['category_name']) ?></span>
                                <h3><?= e($product['title']) ?></h3>
                                <p class="store-name">
                                    <?= $offers > 1 ? 'Sold by ' . $offers . ' stores' : e($product['store_name']) ?>
                                </p>
                                <span class="price-label"><?= $offers > 1 ? 'Lowest price' : 'Price' ?></span>
                                <strong class="product-price"><?= money($product['price']) ?></strong>
                                <a class="btn btn-outline product-button" href="index.php?page=product&amp;id=<?= (int) $product['id'] ?>">View product</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">No products yet.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Selling -->
    <section class="section" style="padding-top:0;">
        <div class="container">
            <div class="sell-band">
                <div>
                    <h2>Have something to sell? List it in two minutes.</h2>
                    <p>Scan the barcode and the product details fill in for you. Set a fixed price or start an auction, then manage orders and shipping from your seller dashboard.</p>
                </div>
                <div class="actions">
                    <a href="index.php?page=sell" class="btn btn-ink btn-lg"><?= bidora_icon('plus') ?> Sell an item</a>
                    <a href="index.php?page=help" class="btn btn-outline btn-lg">How selling works</a>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require __DIR__ . '/layouts/footer.php'; ?>
