<?php

require __DIR__ . '/../layouts/header.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2) . ' EGP';
}

$validImages = [];

foreach ($images as $image) {

    $path = $image['image_path'] ?? '';

    if (
        preg_match(
            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
            $path
        )
        && is_file(__DIR__ . '/../../' . $path)
    ) {
        $validImages[] = $path;
    }
}

?>

<main class="section">

    <div class="container">

        <a href="index.php?page=auctions">
            ← Back to Auctions
        </a>

        <?php if ($success): ?>

            <div style="background:var(--ok-soft);color:var(--ok);padding:16px;border-radius:8px;margin:20px 0;">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div style="background:var(--bad-soft);color:var(--bad);padding:16px;border-radius:8px;margin:20px 0;">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:28px;margin-top:24px;">

            <div>

                <div class="card"
                     style="height:380px;background:var(--surface-2);display:flex;align-items:center;justify-content:center;overflow:hidden;">

                    <?php if ($validImages): ?>

                        <img id="mainAuctionImage"
                             src="<?= e($validImages[0]) ?>"
                             alt="<?= e($auction['title']) ?>"
                             style="width:100%;height:100%;object-fit:contain;">

                    <?php else: ?>

                        <span style="font-size:100px;">🔨</span>

                    <?php endif; ?>

                </div>

                <?php if (count($validImages) > 1): ?>

                    <div style="display:flex;gap:12px;margin-top:16px;flex-wrap:wrap;">

                        <?php foreach ($validImages as $path): ?>

                            <button type="button"
                                    class="auction-thumbnail"
                                    data-image="<?= e($path) ?>"
                                    style="padding:4px;border:1px solid var(--line);border-radius:8px;background:white;cursor:pointer;">

                                <img src="<?= e($path) ?>"
                                     alt="Product image"
                                     style="width:70px;height:70px;object-fit: cover;">

                            </button>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

            <div class="card" style="padding:26px;">

                <span id="auctionState"
                      style="display:inline-flex;align-items:center;gap:8px;font-weight:600;color:var(--amber-ink);background:var(--amber-soft);padding:4px 12px 4px 10px;border-radius:999px;font-size:13.5px;">

                    <?= e(ucfirst($auction['status'])) ?> Auction

                </span>

                <h1 style="margin:14px 0;">
                    <?= e($auction['title']) ?>
                </h1>

                <p class="text-muted">
                    Sold by <?= e($auction['store_name']) ?>
                </p>

                <p style="margin:12px 0;">
                    Condition: <?= e($auction['condition_name']) ?>
                </p>

                <hr style="margin:22px 0;border:0;border-top:1px solid var(--line);">

                <div id="auctionCountdown"
                     style="background:var(--amber-soft);color:var(--amber-ink);padding:14px 16px;border-radius:10px;font-weight:600;font-variant-numeric:tabular-nums;margin-bottom:20px;">

                    Calculating time...

                </div>

                <p id="bidPriceLabel" class="text-muted">

                    <?= (int)$auction['bid_count'] > 0
                        ? 'Current Highest Bid'
                        : 'Starting Bid' ?>

                </p>

                <h1 id="currentBid"
                    style="margin:6px 0 10px;font-size:40px;letter-spacing:-0.03em;font-variant-numeric:tabular-nums;">

                    <?= money($auction['current_bid']) ?>

                </h1>

                <p>
                    <span id="bidCount">
                        <?= (int)$auction['bid_count'] ?>
                    </span>
                    bids
                </p>

                <p style="margin:12px 0;">
                    Minimum increment:
                    <strong>
                        <?= money($auction['min_increment']) ?>
                    </strong>
                </p>

                <p class="text-muted">
                    Standard shipping:
                    <?= money($auction['shipping_fee']) ?>
                </p>

                <div id="bidStatusMessage"
                     style="margin:18px 0;">

                    <?php if ($isOwner): ?>

                        <div style="background:var(--violet-soft);padding:16px;border-radius:8px;">
                            This is your auction.
                        </div>

                    <?php elseif ($isWinner): ?>

                        <div style="background:var(--ok-soft);color:var(--ok);padding:16px;border-radius:8px;">
                            Congratulations! You won this auction.
                        </div>

                        <?php if ($orderId): ?>

                            <a href="index.php?page=order&id=<?= (int)$orderId ?>"
                               class="btn btn-primary"
                               style="margin-top:16px;">

                                View Order

                            </a>

                        <?php else: ?>

                            <a href="index.php?page=auction_checkout&id=<?= (int)$auction['id'] ?>"
                               class="btn btn-primary"
                               style="margin-top:16px;">

                                Complete Purchase

                            </a>

                        <?php endif; ?>

                    <?php elseif (!$isActive): ?>

                        <p>This auction is not open for bidding.</p>

                    <?php elseif ($isHighestBidder): ?>

                        <div style="background:var(--ok-soft);color:var(--ok);padding:16px;border-radius:8px;">
                            You are currently the highest bidder.
                        </div>

                    <?php elseif (!Auth::check()): ?>

                        <a href="index.php?page=login"
                           class="btn btn-primary">

                            Sign In to Bid

                        </a>

                    <?php endif; ?>

                </div>

                <?php if (Auth::check() && !$isOwner && $isActive): ?>

                    <form id="bidForm"
                          method="POST"
                          action="index.php?page=place_bid"
                          <?= !$canBid ? 'hidden' : '' ?>>

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrfToken) ?>">

                        <input type="hidden"
                               name="auction_id"
                               value="<?= (int)$auction['id'] ?>">

                        <label for="bidAmount">
                            Your Bid (EGP)
                        </label>

                        <input type="number"
                               id="bidAmount"
                               name="amount"
                               required
                               min="<?= e($auction['minimum_bid']) ?>"
                               max="9999999999.99"
                               step="0.01"
                               value="<?= e($auction['minimum_bid']) ?>"
                               style="width:100%;padding:14px;border:1px solid var(--line);border-radius:8px;margin:10px 0;box-sizing:border-box;">

                        <p class="text-muted">
                            Minimum bid:
                            <strong id="minimumBid">
                                <?= money($auction['minimum_bid']) ?>
                            </strong>
                        </p>

                        <button id="placeBidButton"
                                type="submit"
                                class="btn btn-primary"
                                style="width:100%;margin-top:16px;">

                            Place Bid

                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

        <section class="card" style="padding:24px;margin-top:28px;">

            <h2>Product Description</h2>

            <p style="margin-top:16px;line-height:1.8;white-space:pre-wrap;"><?= e($auction['description']) ?></p>

            <p style="margin-top:16px;">
                Category: <?= e($auction['category_name']) ?>
            </p>

            <p>
                Brand: <?= e($auction['brand'] ?: 'Unspecified') ?>
            </p>

        </section>

        <section class="card" style="padding:24px;margin-top:28px;">

            <h2>Bid History</h2>

            <p class="text-muted" style="margin:12px 0 20px;">
                Latest auction activity
            </p>

            <?php if (empty($bidHistory)): ?>

                <p>No bids have been placed yet.</p>

            <?php else: ?>

                <div style="overflow-x:auto;">

                    <table style="width:100%;border-collapse:collapse;">

                        <thead>
                            <tr style="background:var(--surface-2);text-align:left;">
                                <th style="padding:14px;">Bidder</th>
                                <th style="padding:14px;">Amount</th>
                                <th style="padding:14px;">Date</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($bidHistory as $index => $bid): ?>

                            <tr style="border-bottom:1px solid var(--line);">

                                <td style="padding:14px;">

                                    <?= Auth::check() && (int)Auth::id() === (int)$bid['user_id']
                                        ? 'You'
                                        : e($bid['bidder_name']) ?>

                                    <?= $index === 0 ? ' ★' : '' ?>

                                </td>

                                <td style="padding:14px;">
                                    <?= money($bid['amount']) ?>
                                </td>

                                <td style="padding:14px;">
                                    <?= e($bid['created_at']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

<script>

document.querySelectorAll('.auction-thumbnail').forEach(button => {

    button.addEventListener('click', () => {

        document.getElementById('mainAuctionImage').src =
            button.dataset.image;

    });

});

const auctionId = <?= (int)$auction['id'] ?>;

let auctionEnd = new Date(
    <?= json_encode(date(DATE_ATOM, strtotime($auction['ends_at']))) ?>
).getTime();

let serverOffset =
    <?= time() * 1000 ?> - Date.now();

let auctionActive = <?= $isActive ? 'true' : 'false' ?>;

let previousBidCount = <?= (int)$auction['bid_count'] ?>;

let statusRequestRunning = false;

let bidSubmitting = false;

function formatMoney(amount) {

    return Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }) + ' EGP';

}

function updateCountdown() {

    const timer = document.getElementById('auctionCountdown');

    if (!auctionActive) {

        timer.textContent = 'Bidding is closed';

        return;

    }

    const remaining =
        auctionEnd - (Date.now() + serverOffset);

    if (remaining <= 0) {

        timer.textContent = 'Auction ended';

        const button = document.getElementById('placeBidButton');

        if (button) button.disabled = true;

        refreshAuction();

        return;

    }

    const seconds = Math.floor(remaining / 1000);

    const days = Math.floor(seconds / 86400);

    const hours = Math.floor((seconds % 86400) / 3600);

    const minutes = Math.floor((seconds % 3600) / 60);

    const secs = seconds % 60;

    timer.textContent =
        `${days}d ${hours}h ${minutes}m ${secs}s remaining`;

}

async function refreshAuction() {

    if (statusRequestRunning || bidSubmitting) return;

    statusRequestRunning = true;

    try {

        const response = await fetch(
            'index.php?page=auction_status&id=' + auctionId,
            { cache: 'no-store' }
        );

        if (!response.ok) return;

        const result = await response.json();

        if (!result.success) return;

        const auction = result.auction;

        if (
            auction.is_active !== auctionActive
            || auction.bid_count !== previousBidCount
        ) {

            window.location.reload();

            return;

        }

        serverOffset =
            new Date(auction.server_time).getTime() - Date.now();

        auctionEnd = new Date(auction.ends_at).getTime();

        document.getElementById('currentBid').textContent =
            formatMoney(auction.current_bid);

        document.getElementById('bidCount').textContent =
            auction.bid_count;

        const minimum = document.getElementById('minimumBid');

        const input = document.getElementById('bidAmount');

        if (minimum) {

            minimum.textContent =
                formatMoney(auction.minimum_bid);

        }

        if (input) input.min = auction.minimum_bid;

    } catch (error) {

        console.error('Auction update failed.');

    } finally {

        statusRequestRunning = false;

    }

}

const bidForm = document.getElementById('bidForm');

if (bidForm) {

    bidForm.addEventListener('submit', () => {

        bidSubmitting = true;

        const button = document.getElementById('placeBidButton');

        button.disabled = true;

        button.textContent = 'Submitting Bid...';

    });

}

updateCountdown();

setInterval(updateCountdown, 1000);

if (auctionActive) {
    setInterval(refreshAuction, 5000);
}

</script>

<?php require __DIR__ . '/../engagement/product_actions.php';
require __DIR__ . '/../community/product_reviews.php';
require __DIR__ . '/../layouts/footer.php'; ?>
