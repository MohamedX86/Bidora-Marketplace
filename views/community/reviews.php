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

function reviewForm($id, $type, $token)
{
    ?>

    <form method="POST"
          action="index.php?page=submit_review"
          style="margin-top:16px;">

        <input type="hidden"
               name="csrf_token"
               value="<?= ce($token) ?>">

        <input type="hidden"
               name="order_item_id"
               value="<?= (int)$id ?>">

        <input type="hidden"
               name="review_type"
               value="<?= ce($type) ?>">

        <label>Rating</label>

        <select name="rating"
                required
                style="width:100%;padding:12px;border:1px solid var(--line);border-radius:8px;margin:8px 0;">

            <option value="">Select rating</option>

            <?php for ($i = 5; $i >= 1; $i--): ?>

                <option value="<?= $i ?>">

                    <?= str_repeat('★', $i) ?>
                    (<?= $i ?>/5)

                </option>

            <?php endfor; ?>

        </select>

        <textarea name="comment"
                  maxlength="1000"
                  rows="3"
                  placeholder="Share your experience..."
                  style="width:100%;padding:12px;border:1px solid var(--line);border-radius:8px;box-sizing:border-box;"></textarea>

        <button type="submit"
                class="btn btn-primary"
                style="margin-top:12px;">

            Submit Review

        </button>

    </form>

    <?php
}

?>

<main class="section">

<div class="container">

    <h1>Reviews & Feedback</h1>

    <p class="text-muted" style="margin:10px 0 24px;">
        Share your experience and build a trusted marketplace.
    </p>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">

        <a href="index.php?page=orders"
           class="btn btn-outline">My Orders</a>

        <a href="index.php?page=sales"
           class="btn btn-outline">My Sales</a>

        <a href="index.php?page=feed"
           class="btn btn-outline">My Feed</a>

    </div>

    <?php if ($success): ?>

        <div style="padding:16px;background:var(--ok-soft);color:var(--ok);border-radius:8px;margin-bottom:20px;">
            <?= ce($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div style="padding:16px;background:var(--bad-soft);color:var(--bad);border-radius:8px;margin-bottom:20px;">
            <?= ce($error) ?>
        </div>

    <?php endif; ?>

    <div class="card" style="padding:24px;margin-bottom:32px;">

        <p class="text-muted">Your Reputation</p>

        <h1 style="color:var(--violet);">

            <?= count($received)
                ? number_format($averageRating, 1) . ' / 5'
                : 'Not rated yet' ?>

        </h1>

        <p><?= count($received) ?> received ratings</p>

    </div>

    <h2 style="margin-bottom:20px;">
        Review Your Purchases
    </h2>

    <?php if (!$purchases): ?>

        <div class="card" style="padding:24px;margin-bottom:24px;">
            You can review products after your order is completed.
        </div>

    <?php endif; ?>

    <?php foreach ($purchases as $item): ?>

        <article class="card"
                 style="padding:24px;margin-bottom:20px;">

            <h3><?= ce($item['title']) ?></h3>

            <p class="text-muted">

                <?= ce($item['store_name']) ?>
                | Order #<?= (int)$item['order_id'] ?>

            </p>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:28px;margin-top:24px;">

                <section>

                    <h3>Product Review</h3>

                    <?php if ($item['product_rating'] !== null): ?>

                        <p style="color:var(--amber-ink);margin-top:12px;">
                            <?= str_repeat('★', (int)$item['product_rating']) ?>
                        </p>

                        <p><?= ce($item['product_comment']) ?></p>

                    <?php else: ?>

                        <?php reviewForm(
                            $item['order_item_id'],
                            'product',
                            $csrfToken
                        ); ?>

                    <?php endif; ?>

                </section>

                <section>

                    <h3>Seller Feedback</h3>

                    <?php if ($item['seller_rating'] !== null): ?>

                        <p style="color:var(--amber-ink);margin-top:12px;">
                            <?= str_repeat('★', (int)$item['seller_rating']) ?>
                        </p>

                        <p><?= ce($item['seller_comment']) ?></p>

                    <?php else: ?>

                        <?php reviewForm(
                            $item['order_item_id'],
                            'seller',
                            $csrfToken
                        ); ?>

                    <?php endif; ?>

                </section>

            </div>

        </article>

    <?php endforeach; ?>

    <h2 style="margin:32px 0 20px;">
        Review Your Buyers
    </h2>

    <?php if (!$sales): ?>

        <div class="card" style="padding:24px;">
            No completed sales available for feedback.
        </div>

    <?php endif; ?>

    <?php foreach ($sales as $item): ?>

        <article class="card"
                 style="padding:24px;margin-bottom:20px;">

            <h3><?= ce($item['title']) ?></h3>

            <p>Buyer: <?= ce($item['buyer_name']) ?></p>

            <p>Order #<?= (int)$item['order_id'] ?></p>

            <?php if ($item['buyer_rating'] !== null): ?>

                <p style="color:var(--amber-ink);margin-top:12px;">
                    <?= str_repeat('★', (int)$item['buyer_rating']) ?>
                </p>

                <p><?= ce($item['buyer_comment']) ?></p>

            <?php else: ?>

                <?php reviewForm(
                    $item['order_item_id'],
                    'buyer',
                    $csrfToken
                ); ?>

            <?php endif; ?>

        </article>

    <?php endforeach; ?>

    <h2 style="margin:32px 0 20px;">
        Received Feedback
    </h2>

    <?php if (!$received): ?>

        <div class="card" style="padding:24px;">
            No feedback received yet.
        </div>

    <?php endif; ?>

    <?php foreach ($received as $item): ?>

        <article class="card"
                 style="padding:20px;margin-bottom:14px;">

            <h3><?= ce($item['author_name']) ?></h3>

            <p style="color:var(--amber-ink);">

                <?= str_repeat('★', (int)$item['rating']) ?>

            </p>

            <p style="margin:12px 0;">
                <?= ce($item['comment']) ?>
            </p>

            <p class="text-muted">

                <?= ce($item['title']) ?>
                | <?= ce($item['created_at']) ?>

            </p>

        </article>

    <?php endforeach; ?>

</div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
