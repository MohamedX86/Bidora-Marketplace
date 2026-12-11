<?php

require __DIR__ . '/../layouts/header.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2) . ' EGP';
}

function actionButton(
    $action,
    $id,
    $label,
    $csrfToken,
    $primary = false
) {
    ?>

    <form method="POST"
          action="index.php?page=engagement_action"
          style="display:inline-block;margin:4px;">

        <input type="hidden"
               name="csrf_token"
               value="<?= e($csrfToken) ?>">

        <input type="hidden"
               name="action"
               value="<?= e($action) ?>">

        <input type="hidden"
               name="id"
               value="<?= (int)$id ?>">

        <button type="submit"
                class="btn <?= $primary ? 'btn-primary' : 'btn-outline' ?>">

            <?= e($label) ?>

        </button>

    </form>

    <?php
}

?>

<main class="section">

<div class="container">

    <h1><?= e($heading) ?></h1>

    <p class="text-muted" style="margin:12px 0 24px;">
        Manage your personal shopping activity.
    </p>

    <nav style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:24px;">

        <?php foreach ([
            'watchlist' => 'Watchlist',
            'notifications' => 'Notifications',
            'followed_sellers' => 'Followed Sellers',
            'saved_searches' => 'Saved Searches',
            'my_bids' => 'My Bids',
            'won_auctions' => 'Won Auctions'
        ] as $route => $label): ?>

            <a href="index.php?page=<?= e($route) ?>"
               class="btn <?= $section === $route ? 'btn-primary' : 'btn-outline' ?>">

                <?= e($label) ?>

            </a>

        <?php endforeach; ?>

    </nav>

    <?php if ($success): ?>

        <div style="background:var(--ok-soft);color:var(--ok);padding:16px;border-radius:8px;margin-bottom:20px;">
            <?= e($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div style="background:var(--bad-soft);color:var(--bad);padding:16px;border-radius:8px;margin-bottom:20px;">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($section === 'saved_searches'): ?>

        <form method="POST"
              action="index.php?page=engagement_action"
              class="card"
              style="padding:24px;margin-bottom:24px;">

            <h2>Save a New Search</h2>

            <input type="hidden"
                   name="action"
                   value="search_save">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px;">

                <input type="search"
                       name="query_text"
                       maxlength="200"
                       placeholder="What are you looking for?"
                       style="flex:1;min-width:180px;padding:12px;border:1px solid var(--line);border-radius:8px;">

                <select name="category_id"
                        style="padding:12px;border:1px solid var(--line);border-radius:8px;">

                    <option value="">
                        All Categories
                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= (int)$category['id'] ?>">
                            <?= e($category['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="btn btn-primary">
                    Save Search
                </button>

            </div>

        </form>

    <?php endif; ?>

    <?php if ($section === 'notifications' && $rows): ?>

        <div style="margin-bottom:20px;">

            <?php actionButton(
                'notifications_read_all',
                0,
                'Mark All as Read',
                $csrfToken
            ); ?>

        </div>

    <?php endif; ?>

    <?php if (!$rows): ?>

        <div class="card"
             style="padding:50px;text-align:center;">

            <h2>Nothing here yet</h2>

            <p class="text-muted" style="margin:16px 0;">
                Your activity will appear here.
            </p>

            <a href="index.php?page=products"
               class="btn btn-primary">
                Explore Products
            </a>

        </div>

    <?php endif; ?>

    <?php foreach ($rows as $item): ?>

        <article class="card"
                 style="padding:22px;margin-bottom:16px;">

            <?php if ($section === 'watchlist'): ?>

                <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">

                    <?php

                    $image = $item['image_path'] ?? '';

                    $validImage = preg_match(
                        '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                        $image
                    ) && is_file(__DIR__ . '/../../' . $image);

                    ?>

                    <?php if ($validImage): ?>

                        <img src="<?= e($image) ?>"
                             alt="<?= e($item['title']) ?>"
                             style="width:100px;height:100px;object-fit: cover;">

                    <?php endif; ?>

                    <div style="flex:1;min-width:180px;">

                        <h2><?= e($item['title']) ?></h2>

                        <p class="text-muted">
                            <?= e($item['store_name']) ?>
                        </p>

                        <p style="color:var(--violet);font-size:22px;font-weight:bold;margin:10px 0;">
                            <?= money($item['price']) ?>
                        </p>

                        <p>
                            Status: <?= e(ucfirst($item['status'])) ?>
                        </p>

                        <p>
                            <?= e(ucfirst($item['sale_type'])) ?>
                        </p>

                    </div>

                    <div>

                        <a class="btn btn-primary"
                           href="index.php?page=<?= $item['sale_type'] === 'auction' ? 'auction_product' : 'product' ?>&id=<?= (int)$item['id'] ?>">

                            View Product

                        </a>

                        <?php actionButton(
                            'watch_remove',
                            $item['id'],
                            'Remove',
                            $csrfToken
                        ); ?>

                    </div>

                </div>

            <?php elseif ($section === 'notifications'): ?>

                <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">

                    <div style="width:12px;height:12px;border-radius:50%;background:<?= $item['is_read'] ? 'var(--line-strong)' : 'var(--violet)' ?>;"></div>

                    <div style="flex:1;min-width:180px;">

                        <p style="font-weight:<?= $item['is_read'] ? '400' : '700' ?>;">

                            <?= e($item['message']) ?>

                        </p>

                        <p class="text-muted" style="margin-top:8px;">

                            <?= e($item['created_at']) ?>

                        </p>

                    </div>

                    <?php
                    $link = $item['link'] ?? '';

                    $safeLink = preg_match(
                        '~^index\.php\?page=[a-z_]+(?:&id=[0-9]+)?$~D',
                        $link
                    );
                    ?>

                    <?php if ($safeLink): ?>

                        <a href="<?= e($link) ?>"
                           class="btn btn-primary">
                            View
                        </a>

                    <?php endif; ?>

                    <?php if (!$item['is_read']): ?>

                        <?php actionButton(
                            'notification_read',
                            $item['id'],
                            'Mark as Read',
                            $csrfToken
                        ); ?>

                    <?php endif; ?>

                </div>

            <?php elseif ($section === 'followed_sellers'): ?>

                <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">

                    <div style="flex:1;">

                        <h2><?= e($item['name']) ?></h2>

                        <p class="text-muted">
                            <?= (int)$item['product_count'] ?>
                            active products
                        </p>

                    </div>

                    <a href="index.php?page=products&amp;store_id=<?= (int)$item['id'] ?>"
                       class="btn btn-primary">
                        View Products
                    </a>

                    <?php actionButton(
                        'follow_remove',
                        $item['id'],
                        'Unfollow',
                        $csrfToken
                    ); ?>

                </div>

            <?php elseif ($section === 'saved_searches'): ?>

                <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">

                    <div style="flex:1;">

                        <h2>
                            <?= e($item['query_text'] ?: 'All Products') ?>
                        </h2>

                        <p class="text-muted">

                            <?= e($item['category_name'] ?? 'All Categories') ?>

                        </p>

                        <p class="text-muted">
                            Saved: <?= e($item['created_at']) ?>
                        </p>

                    </div>

                    <a href="index.php?page=products&amp;q=<?= urlencode($item['query_text']) ?>&amp;category=<?= (int)$item['category_id'] ?>"
                       class="btn btn-primary">
                        Run Search
                    </a>

                    <?php actionButton(
                        'search_remove',
                        $item['id'],
                        'Remove',
                        $csrfToken
                    ); ?>

                </div>

            <?php endif; ?>

        </article>

    <?php endforeach; ?>

</div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
