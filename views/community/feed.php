<?php

require __DIR__ . '/../layouts/header.php';

function ce($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<main class="section">

<div class="container">

    <h1>My Feed</h1>

    <p class="text-muted" style="margin:12px 0 24px;">
        Discover products selected for your interests.
    </p>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">

        <a class="btn btn-outline"
           href="index.php?page=followed_sellers">

            Followed Sellers

        </a>

        <a class="btn btn-outline"
           href="index.php?page=saved_searches">

            Saved Searches

        </a>

        <a class="btn btn-outline"
           href="index.php?page=reviews">

            Reviews & Feedback

        </a>

    </div>

    <?php if ($success): ?>

        <div style="background:var(--ok-soft);color:var(--ok);padding:16px;border-radius:8px;margin-bottom:20px;">
            <?= ce($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div style="background:var(--bad-soft);color:var(--bad);padding:16px;border-radius:8px;margin-bottom:20px;">
            <?= ce($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST"
          action="index.php?page=save_interests"
          class="card"
          style="padding:26px;margin-bottom:28px;">

        <input type="hidden"
               name="csrf_token"
               value="<?= ce($csrfToken) ?>">

        <h2>Your Interests</h2>

        <p class="text-muted" style="margin:10px 0 20px;">
            Choose categories you are interested in.
        </p>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">

            <?php foreach ($categories as $category): ?>

                <label style="display:flex;align-items:center;gap:10px;padding:14px;border:1px solid var(--line);border-radius:8px;cursor:pointer;">

                    <input type="checkbox"
                           name="categories[]"
                           value="<?= (int)$category['id'] ?>"
                           <?= $category['selected'] ? 'checked' : '' ?>>

                    <?= ce($category['name']) ?>

                </label>

            <?php endforeach; ?>

        </div>

        <button class="btn btn-primary"
                style="margin-top:20px;">

            Save Interests

        </button>

    </form>

    <h2>Recommended For You</h2>

    <p class="text-muted" style="margin:10px 0 24px;">
        Based on your interests, followed sellers and saved searches.
    </p>

    <?php if (!$products): ?>

        <div class="card" style="padding:28px;">
            No available products at the moment.
        </div>

    <?php endif; ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:20px;">

        <?php foreach ($products as $item): ?>

            <?php

            $image = $item['image_path'] ?? '';

            $validImage = preg_match(
                '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                $image
            ) && is_file(__DIR__ . '/../../' . $image);

            $route = $item['sale_type'] === 'auction'
                ? 'auction_product'
                : 'product';

            ?>

            <article class="card" style="overflow:hidden;">

                <div style="height:200px;background:var(--surface-2);display:flex;align-items:center;justify-content:center;">

                    <?php if ($validImage): ?>

                        <img src="<?= ce($image) ?>"
                             alt="<?= ce($item['title']) ?>"
                             style="width:100%;height:100%;object-fit: cover;">

                    <?php else: ?>

                        <span style="font-size:64px;">📦</span>

                    <?php endif; ?>

                </div>

                <div style="padding:20px;">

                    <?php if ((int)$item['recommendation_score'] > 0): ?>

                        <span style="font-size:12px;color:var(--ok);font-weight:bold;">

                            MATCHES YOUR PREFERENCES

                        </span>

                    <?php else: ?>

                        <span class="text-muted">

                            Explore Products

                        </span>

                    <?php endif; ?>

                    <h3 style="margin:12px 0;">
                        <?= ce($item['title']) ?>
                    </h3>

                    <p class="text-muted">
                        <?= ce($item['store_name']) ?>
                    </p>

                    <p class="text-muted">
                        <?= ce($item['category_name']) ?>
                    </p>

                    <p style="margin-top:12px;">

                        <?= $item['sale_type'] === 'auction'
                            ? 'Starting Price'
                            : 'Price' ?>

                    </p>

                    <h2 style="color:var(--violet);margin:8px 0;">

                        <?= number_format((float)$item['price'], 2) ?> EGP

                    </h2>

                    <a class="btn btn-primary"
                       href="index.php?page=<?= ce($route) ?>&id=<?= (int)$item['id'] ?>"
                       style="display:block;text-align:center;margin-top:16px;">

                        <?= $item['sale_type'] === 'auction'
                            ? 'View Auction'
                            : 'View Product' ?>

                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
