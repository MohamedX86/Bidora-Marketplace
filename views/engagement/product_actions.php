<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../core/Auth.php';

if (isset($product['id'])) {

    $engProductId = (int)$product['id'];

} elseif (isset($auction['product_id'])) {

    $engProductId = (int)$auction['product_id'];

} else {

    return;
}

$engDb = Database::getInstance()->getConnection();

$engStmt = $engDb->prepare(
    "SELECT p.store_id, s.user_id AS seller_id
     FROM products p
     JOIN stores s ON p.store_id = s.id
     WHERE p.id = ?"
);

$engStmt->bind_param("i", $engProductId);
$engStmt->execute();

$engProduct = $engStmt->get_result()->fetch_assoc();

if (!$engProduct) {
    return;
}

$engStoreId = (int)$engProduct['store_id'];

$engWatched = false;

$engFollowing = false;

if (Auth::check()) {

    $engUserId = (int)Auth::id();

    $engStmt = $engDb->prepare(
        "SELECT product_id
         FROM watchlist
         WHERE user_id = ?
         AND product_id = ?"
    );

    $engStmt->bind_param(
        "ii",
        $engUserId,
        $engProductId
    );

    $engStmt->execute();

    $engWatched = (bool)$engStmt
        ->get_result()
        ->fetch_assoc();

    $engStmt = $engDb->prepare(
        "SELECT store_id
         FROM followed_sellers
         WHERE user_id = ?
         AND store_id = ?"
    );

    $engStmt->bind_param(
        "ii",
        $engUserId,
        $engStoreId
    );

    $engStmt->execute();

    $engFollowing = (bool)$engStmt
        ->get_result()
        ->fetch_assoc();
}

?>

<div class="container" style="margin:24px auto;">

    <section class="card" style="padding:24px;">

        <h2>Save & Follow</h2>

        <p class="text-muted" style="margin:10px 0 18px;">
            Keep track of your favorite products and sellers.
        </p>

        <div style="display:flex;gap:12px;flex-wrap:wrap;">

            <?php if (!Auth::check()): ?>

                <a href="index.php?page=login"
                   class="btn btn-primary">
                    Sign In to Save Products
                </a>

            <?php else: ?>

                <form method="POST"
                      action="index.php?page=engagement_action">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden"
                           name="action"
                           value="<?= $engWatched ? 'watch_remove' : 'watch_add' ?>">

                    <input type="hidden"
                           name="id"
                           value="<?= $engProductId ?>">

                    <button class="btn btn-outline">

                        <?= $engWatched
                            ? 'Remove from Watchlist'
                            : 'Add to Watchlist' ?>

                    </button>

                </form>

                <?php if (
                    $engUserId !== (int)$engProduct['seller_id']
                ): ?>

                    <form method="POST"
                          action="index.php?page=engagement_action">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden"
                               name="action"
                               value="<?= $engFollowing ? 'follow_remove' : 'follow_add' ?>">

                        <input type="hidden"
                               name="id"
                               value="<?= $engStoreId ?>">

                        <button class="btn btn-primary">

                            <?= $engFollowing
                                ? 'Unfollow Seller'
                                : 'Follow Seller' ?>

                        </button>

                    </form>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    </section>

</div>
