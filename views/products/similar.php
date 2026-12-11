<?php
// Similar products and price comparison shortcut for the product details page
$similarProducts = $similarProducts ?? [];
$otherOffers = (int) ($otherOffers ?? 0);
?>

<section class="section" style="padding-top: 0;">

    <div class="container">

        <?php if ($otherOffers > 0 && !empty($product['barcode'])): ?>

            <div class="card"
                 style="padding: 20px 24px;
                        margin-bottom: 32px;
                        display: flex;
                        flex-wrap: wrap;
                        align-items: center;
                        justify-content: space-between;
                        gap: 16px;">

                <div>
                    <strong>
                        Also sold by <?= $otherOffers ?> other <?= $otherOffers === 1 ? 'store' : 'stores' ?>
                    </strong>
                    <p class="text-muted" style="margin-top: 4px;">
                        Compare prices and shipping for this product across Bidora stores.
                    </p>
                </div>

                <a class="btn btn-outline"
                   href="index.php?page=barcode&amp;barcode=<?= urlencode((string) $product['barcode']) ?>">
                    Compare Prices
                </a>

            </div>

        <?php endif; ?>

        <?php if (!empty($similarProducts)): ?>

            <div class="section-heading">
                <div>
                    <span class="section-eyebrow">RECOMMENDED FOR YOU</span>
                    <h2>Similar Products</h2>
                    <p>More from <?= htmlspecialchars((string) $product['category_name'], ENT_QUOTES, 'UTF-8') ?> you may like.</p>
                </div>
            </div>

            <div class="product-grid">

                <?php foreach ($similarProducts as $item): ?>

                    <?php $thumb = bidora_product_image($item['id']); ?>

                    <article class="product-card">

                        <a class="product-image"
                           href="index.php?page=product&amp;id=<?= (int) $item['id'] ?>"
                           style="position: relative; overflow: hidden; display: flex;">

                            <?php if ($thumb): ?>
                                <img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy"
                                     style="width:100%;height:100%;object-fit:cover;display:block;">
                            <?php else: ?>
                                <div class="product-placeholder">📦</div>
                            <?php endif; ?>

                        </a>

                        <div class="product-info">

                            <span class="product-category">
                                <?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <h3><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h3>

                            <p class="store-name">
                                <?php if ((int) $item['offer_count'] > 1): ?>
                                    Available from <?= (int) $item['offer_count'] ?> stores
                                <?php else: ?>
                                    <?= htmlspecialchars($item['store_name'], ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </p>

                            <strong class="product-price">
                                <?php if ((int) $item['offer_count'] > 1): ?>
                                    <span style="font-size:0.7em;font-weight:500;color:var(--muted);">From</span>
                                <?php endif; ?>
                                <?= number_format((float) $item['price'], 2) ?> EGP
                            </strong>

                            <a class="btn btn-primary product-button"
                               href="index.php?page=product&amp;id=<?= (int) $item['id'] ?>">
                                View Product
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</section>
