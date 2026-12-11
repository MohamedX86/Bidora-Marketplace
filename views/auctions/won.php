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

        <h1>Won Auctions</h1>

        <p class="text-muted">
            Complete your purchases and manage your winning auctions.
        </p>

        <?php if ($success): ?>

            <div style="background:var(--ok-soft);color:var(--ok);padding:16px;margin-top:20px;border-radius:8px;">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div style="background:var(--bad-soft);color:var(--bad);padding:16px;margin-top:20px;border-radius:8px;">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin:26px 0;">

            <div class="card" style="padding:20px;">
                <p>Total Won</p>
                <h2><?= (int)$statistics['total'] ?></h2>
            </div>

            <div class="card" style="padding:20px;">
                <p>Awaiting Checkout</p>
                <h2><?= (int)$statistics['awaiting_checkout'] ?></h2>
            </div>

            <div class="card" style="padding:20px;">
                <p>Ordered</p>
                <h2><?= (int)$statistics['ordered'] ?></h2>
            </div>

            <div class="card" style="padding:20px;">
                <p>Total Winning Value</p>
                <h2><?= money($statistics['total_value']) ?></h2>
            </div>

        </div>

        <a href="index.php?page=auctions"
           class="btn btn-primary"
           style="margin-bottom:24px;">

            Browse More Auctions

        </a>

        <?php if (empty($auctions)): ?>

            <div class="card" style="padding:50px;text-align:center;">

                <h2>No won auctions yet</h2>

                <p class="text-muted">
                    Your winning auctions will appear here.
                </p>

            </div>

        <?php endif; ?>

        <?php foreach ($auctions as $auction): ?>

            <div class="card"
                 style="padding:22px;margin-bottom:18px;">

                <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">

                    <?php

                    $image = $auction['image_path'] ?? '';

                    $validImage =
                        preg_match(
                            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                            $image
                        )
                        && is_file(__DIR__ . '/../../' . $image);

                    ?>

                    <div style="width:110px;height:110px;background:var(--surface-2);border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;">

                        <?php if ($validImage): ?>

                            <img src="<?= e($image) ?>"
                                 alt="<?= e($auction['title']) ?>"
                                 style="width:100%;height:100%;object-fit: cover;">

                        <?php else: ?>

                            <span style="font-size:45px;">🏆</span>

                        <?php endif; ?>

                    </div>

                    <div style="flex:1;min-width:200px;">

                        <span style="color:var(--ok);font-weight:bold;">
                            AUCTION WON
                        </span>

                        <h3 style="margin:8px 0;">
                            <?= e($auction['title']) ?>
                        </h3>

                        <p class="text-muted">
                            <?= e($auction['store_name']) ?>
                        </p>

                        <p style="margin-top:12px;">
                            Winning Bid
                        </p>

                        <h2 style="color:var(--violet);">
                            <?= money($auction['winning_bid']) ?>
                        </h2>

                        <p class="text-muted">
                            Standard shipping:
                            <?= money($auction['shipping_fee']) ?>
                        </p>

                    </div>

                    <div>

                        <?php if ($auction['order_id'] !== null): ?>

                            <p style="color:var(--ok);margin-bottom:12px;">
                                Order created
                            </p>

                            <a href="index.php?page=order&id=<?= (int)$auction['order_id'] ?>"
                               class="btn btn-outline">

                                View Order

                            </a>

                        <?php else: ?>

                            <p style="color:var(--amber-ink);margin-bottom:12px;">
                                Awaiting checkout
                            </p>

                            <a href="index.php?page=auction_checkout&id=<?= (int)$auction['auction_id'] ?>"
                               class="btn btn-primary">

                                Complete Purchase

                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
