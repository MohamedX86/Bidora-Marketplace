<?php

require __DIR__ . '/../layouts/header.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2) . ' EGP';
}

?>

<main class="section">
    <div class="container">

        <div class="section-heading">
            <div>
                <h1 style="display:flex;align-items:center;gap:14px;"><span class="live-dot"></span>Live auctions</h1>
                <p>Place a bid before the timer runs out. The highest bid when time is up wins.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="index.php?page=my_bids" class="btn btn-outline">My bids</a>
                <a href="index.php?page=won_auctions" class="btn btn-outline">Won auctions</a>
            </div>
        </div>

        <form method="GET" class="card" style="padding:16px;margin-bottom:24px;display:flex;gap:12px;flex-wrap:wrap;">
            <input type="hidden" name="page" value="auctions">
            <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="Search auctions" aria-label="Search auctions" style="flex:2;min-width:200px;">
            <?php
            $sortOptions = [
                'ending_soon' => 'Ending soonest',
                'newest' => 'Newest',
                'price_low' => 'Lowest price',
                'price_high' => 'Highest price',
                'popular' => 'Most bids'
            ];
            ?>
            <select name="sort" aria-label="Sort auctions" style="flex:1;min-width:170px;">
                <?php foreach ($sortOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit">Search</button>
        </form>

        <p class="text-muted" style="margin-bottom:16px;"><?= count($auctions) ?> auctions running</p>

        <?php if (empty($auctions)): ?>

            <div class="empty-state">
                <h2 style="margin-bottom:6px;">No auctions match your search</h2>
                <p>Try a different word, or clear the search to see every running auction.</p>
            </div>

        <?php else: ?>

            <div class="product-grid">

                <?php foreach ($auctions as $auction): ?>

                    <?php
                    $image = $auction['image_path'] ?? '';
                    $validImage = is_string($image)
                        && preg_match('~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~', $image)
                        && is_file(__DIR__ . '/../../' . $image);
                    $link = 'index.php?page=auction&id=' . (int) $auction['id'];
                    ?>

                    <article class="product-card">
                        <a class="product-image" href="<?= e($link) ?>">
                            <span class="product-badge auction-badge"><?= bidora_icon('gavel') ?> Auction</span>
                            <?php if ($validImage): ?>
                                <img src="<?= e($image) ?>" alt="<?= e($auction['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="product-placeholder"><?= bidora_icon('gavel') ?></div>
                            <?php endif; ?>
                        </a>
                        <div class="product-info">
                            <h3><?= e($auction['title']) ?></h3>
                            <p class="store-name"><?= e($auction['store_name']) ?>, <?= (int) $auction['bid_count'] ?> <?= (int) $auction['bid_count'] === 1 ? 'bid' : 'bids' ?></p>
                            <span class="price-label"><?= (int) $auction['bid_count'] > 0 ? 'Current bid' : 'Starting bid' ?></span>
                            <strong class="product-price"><?= money($auction['current_bid']) ?></strong>
                            <div class="auction-countdown" data-end="<?= e(date(DATE_ATOM, strtotime($auction['ends_at']))) ?>">Loading time left</div>
                            <a href="<?= e($link) ?>" class="btn btn-primary product-button">Place a bid</a>
                        </div>
                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>
</main>

<script>

function updateAuctionTimers() {

    document.querySelectorAll('.auction-timer').forEach(timer => {

        const remaining =
            new Date(timer.dataset.end).getTime() - Date.now();

        if (remaining <= 0) {
            timer.textContent = 'Auction ended';
            return;
        }

        const seconds = Math.floor(remaining / 1000);

        const days = Math.floor(seconds / 86400);

        const hours = Math.floor((seconds % 86400) / 3600);

        const minutes = Math.floor((seconds % 3600) / 60);

        const secs = seconds % 60;

        timer.textContent =
            `${days}d ${hours}h ${minutes}m ${secs}s remaining`;

    });

}

updateAuctionTimers();

setInterval(updateAuctionTimers, 1000);

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
