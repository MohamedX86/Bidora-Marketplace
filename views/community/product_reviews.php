<?php

require_once __DIR__ . '/../../config/Database.php';

if (isset($auction['product_id'])) {

    $reviewProductId = (int)$auction['product_id'];

} elseif (isset($product['id'])) {

    $reviewProductId = (int)$product['id'];

} else {

    return;
}

$reviewDb = Database::getInstance()->getConnection();

$reviewStmt = $reviewDb->prepare(
    "SELECT
        r.rating,
        r.comment,
        r.created_at,
        u.name AS buyer_name

     FROM reviews r

     JOIN order_items oi ON r.order_item_id = oi.id
     JOIN orders o ON oi.order_id = o.id
     JOIN users u ON o.buyer_id = u.id

     WHERE oi.product_id = ?

     ORDER BY r.created_at DESC"
);

$reviewStmt->bind_param("i", $reviewProductId);

$reviewStmt->execute();

$productReviews = $reviewStmt->get_result()
                            ->fetch_all(MYSQLI_ASSOC);

$reviewCount = count($productReviews);

$productAverage = $reviewCount
    ? array_sum(array_column($productReviews, 'rating'))
        / $reviewCount
    : 0;

?>

<div class="container" style="margin:24px auto;">

<section class="card" style="padding:26px;">

    <h2>Customer Reviews</h2>

    <?php if (!$reviewCount): ?>

        <p class="text-muted" style="margin:16px 0;">
            No customer reviews yet.
        </p>

    <?php else: ?>

        <h1 style="color:var(--amber-ink);margin:16px 0;">

            ★ <?= number_format($productAverage, 1) ?> / 5

        </h1>

        <p class="text-muted">
            Based on <?= $reviewCount ?> verified reviews.
        </p>

        <?php foreach ($productReviews as $review): ?>

            <div style="border-top:1px solid var(--line);padding:20px 0;">

                <strong>

                    <?= htmlspecialchars(
                        $review['buyer_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

                <span style="color:var(--ok);font-size:12px;margin-left:10px;">
                    Verified Purchase
                </span>

                <p style="color:var(--amber-ink);margin:10px 0;">

                    <?= str_repeat('★', (int)$review['rating']) ?>

                </p>

                <p>

                    <?= nl2br(htmlspecialchars(
                        $review['comment'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    )) ?>

                </p>

                <p class="text-muted" style="margin-top:8px;">

                    <?= htmlspecialchars(
                        $review['created_at'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <a href="index.php?page=reviews"
       class="btn btn-outline"
       style="margin-top:16px;">

        Manage My Reviews

    </a>

</section>

</div>
