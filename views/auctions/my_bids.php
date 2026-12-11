<?php

require __DIR__ . '/../layouts/header.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2) . ' EGP';
}

$statusColors = [
    'winning' => 'var(--ok)',
    'outbid' => 'var(--bad)',
    'won' => 'var(--ok)',
    'lost' => 'var(--muted)',
    'cancelled' => 'var(--muted)'
];

?>

<main class="section">

    <div class="container">

        <h1>My Bids</h1>

        <p class="text-muted">
            Track your auction activity.
        </p>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:16px;margin:26px 0;">

            <?php foreach ([
                'total' => 'Total Auctions',
                'winning' => 'Winning',
                'outbid' => 'Outbid',
                'won' => 'Won',
                'lost' => 'Lost'
            ] as $key => $label): ?>

                <div class="card" style="padding:20px;">
                    <p class="text-muted"><?= e($label) ?></p>
                    <h2><?= (int)$statistics[$key] ?></h2>
                </div>

            <?php endforeach; ?>

        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">

            <a href="index.php?page=auctions"
               class="btn btn-primary">

                Browse Auctions

            </a>

            <a href="index.php?page=won_auctions"
               class="btn btn-outline">

                Won Auctions

            </a>

        </div>

        <?php if (empty($bids)): ?>

            <div class="card" style="padding:50px;text-align:center;">

                <h2>No bids yet</h2>

                <p class="text-muted">
                    Your auction activity will appear here.
                </p>

            </div>

        <?php endif; ?>

        <?php foreach ($bids as $bid): ?>

            <div class="card"
                 style="padding:22px;margin-bottom:16px;">

                <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">

                    <?php

                    $image = $bid['image_path'] ?? '';

                    $validImage =
                        preg_match(
                            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                            $image
                        )
                        && is_file(__DIR__ . '/../../' . $image);

                    ?>

                    <div style="width:100px;height:100px;background:var(--surface-2);border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;">

                        <?php if ($validImage): ?>

                            <img src="<?= e($image) ?>"
                                 alt="<?= e($bid['title']) ?>"
                                 style="width:100%;height:100%;object-fit: cover;">

                        <?php else: ?>

                            <span style="font-size:40px;">🔨</span>

                        <?php endif; ?>

                    </div>

                    <div style="flex:1;min-width:180px;">

                        <span style="font-weight:bold;color:<?= e($statusColors[$bid['my_status']] ?? 'var(--muted)') ?>;">

                            <?= e(strtoupper($bid['my_status'])) ?>

                        </span>

                        <h3 style="margin:8px 0;">
                            <?= e($bid['title']) ?>
                        </h3>

                        <p class="text-muted">
                            <?= e($bid['store_name']) ?>
                        </p>

                        <p>
                            Your highest bid:
                            <strong><?= money($bid['my_highest_bid']) ?></strong>
                        </p>

                        <p>
                            Highest bid:
                            <strong><?= money($bid['highest_bid']) ?></strong>
                        </p>

                        <p class="text-muted">
                            Ends: <?= e($bid['ends_at']) ?>
                        </p>

                    </div>

                    <a href="index.php?page=auction&id=<?= (int)$bid['auction_id'] ?>"
                       class="btn btn-primary">

                        View Auction

                    </a>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
