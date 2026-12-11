<?php

require __DIR__ . '/../layouts/header.php';

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function money($value)
{
    return number_format((float) $value, 2) . ' EGP';
}

$isAuction = $product['sale_type'] === 'auction';

$isAvailable = $product['status'] === 'active'
    && (int) $product['stock'] > 0;

$isLoggedIn = Auth::check();

$isOwner = $isLoggedIn
    && isset($product['seller_id'])
    && (int) Auth::id() === (int) $product['seller_id'];

// Retrieve valid product images

$productImages = [];

foreach (($product['images'] ?? []) as $image) {

    $path = $image['image_path'] ?? '';

    if (
        is_string($path)
        && preg_match(
            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
            $path
        )
        && is_file(__DIR__ . '/../../' . $path)
    ) {

        $productImages[] = $path;
    }
}

// Fallback to the main image

if (empty($productImages)) {

    $path = $product['image_path'] ?? '';

    if (
        is_string($path)
        && preg_match(
            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
            $path
        )
        && is_file(__DIR__ . '/../../' . $path)
    ) {

        $productImages[] = $path;
    }
}

$hasImages = !empty($productImages);

$imageCount = count($productImages);

?>

<main class="section">

    <div class="container">

        <!-- Breadcrumb -->

        <div style="margin-bottom: 24px;">

            <a href="index.php">Home</a>

            /

            <a href="index.php?page=products">Shop</a>

            /

            <span><?= e($product['title']) ?></span>

        </div>

        <!-- Main Product Information -->

        <div class="card" style="padding: 28px;">

            <div style="display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
                        gap: 36px;">

                <!-- Product Image Gallery -->

                <div style="min-width: 0;">

                    <div class="product-image"
                         style="height: 380px;
                                border-radius: 16px;
                                position: relative;
                                overflow: hidden;">

                        <?php if ($isAuction): ?>

                            <span class="product-badge auction-badge"
                                  style="z-index: 2;">

                                Auction Listing

                            </span>

                        <?php else: ?>

                            <span class="product-badge new-badge"
                                  style="z-index: 2;">

                                Fixed Price

                            </span>

                        <?php endif; ?>

                        <?php if ($hasImages): ?>

                            <img id="mainProductImage"
                                 src="<?= e($productImages[0]) ?>"
                                 alt="<?= e($product['title']) ?>"
                                 style="width: 100%;
                                        height: 100%;
                                        object-fit: contain;
                                        display: block;">

                            <?php if ($imageCount > 1): ?>

                                <button type="button"
                                        id="previousImage"
                                        aria-label="Previous product image"
                                        style="position: absolute;
                                               left: 12px;
                                               top: 50%;
                                               transform: translateY(-50%);
                                               width: 40px;
                                               height: 40px;
                                               border: 1px solid var(--line);
                                               background: #FFFFFF;
                                               border-radius: 50%;
                                               cursor: pointer;
                                               font-size: 24px;
                                               z-index: 2;">

                                    &#8249;

                                </button>

                                <button type="button"
                                        id="nextImage"
                                        aria-label="Next product image"
                                        style="position: absolute;
                                               right: 12px;
                                               top: 50%;
                                               transform: translateY(-50%);
                                               width: 40px;
                                               height: 40px;
                                               border: 1px solid var(--line);
                                               background: #FFFFFF;
                                               border-radius: 50%;
                                               cursor: pointer;
                                               font-size: 24px;
                                               z-index: 2;">

                                    &#8250;

                                </button>

                                <span id="imageCounter"
                                      style="position: absolute;
                                             bottom: 12px;
                                             right: 12px;
                                             background: rgba(15, 23, 42, .8);
                                             color: #FFFFFF;
                                             padding: 6px 12px;
                                             border-radius: 20px;
                                             font-size: 12px;">

                                    1 / <?= $imageCount ?>

                                </span>

                            <?php endif; ?>

                        <?php endif; ?>

                        <!-- Fallback Image -->

                        <div id="productImageFallback"
                             class="product-placeholder"
                             style="font-size: 110px;
                                    display: <?= $hasImages
                                        ? 'none'
                                        : 'flex' ?>;
                                    align-items: center;
                                    justify-content: center;
                                    width: 100%;
                                    height: 100%;">

                            <?= $isAuction ? '🔨' : '📦' ?>

                        </div>

                    </div>

                    <!-- Product Thumbnails -->

                    <?php if ($imageCount > 1): ?>

                        <div id="productThumbnails"
                             style="display: flex;
                                    flex-wrap: wrap;
                                    gap: 12px;
                                    margin-top: 16px;">

                            <?php foreach (
                                $productImages as $index => $imagePath
                            ): ?>

                                <button type="button"
                                        class="product-thumbnail"
                                        data-index="<?= (int) $index ?>"
                                        data-image="<?= e($imagePath) ?>"
                                        aria-label="Show image <?= $index + 1 ?>"
                                        aria-pressed="<?= $index === 0
                                            ? 'true'
                                            : 'false' ?>"
                                        style="width: 80px;
                                               height: 80px;
                                               padding: 4px;
                                               background: var(--surface-2);
                                               border: 2px solid <?= $index === 0
                                                   ? 'var(--violet)'
                                                   : 'var(--line)' ?>;
                                               border-radius: 10px;
                                               cursor: pointer;
                                               overflow: hidden;">

                                    <img src="<?= e($imagePath) ?>"
                                         alt="<?= e($product['title']) ?> image <?= $index + 1 ?>"
                                         loading="lazy"
                                         style="width: 100%;
                                                height: 100%;
                                                object-fit: cover;">

                                </button>

                            <?php endforeach; ?>

                        </div>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  margin-top: 12px;">

                            Select an image to view it.

                        </p>

                    <?php endif; ?>

                </div>

                <!-- Product Details -->

                <div>

                    <span class="section-eyebrow">

                        <?= e($product['category_name']) ?>

                    </span>

                    <h1 style="font-size: 32px;
                               margin-bottom: 12px;
                               overflow-wrap: anywhere;">

                        <?= e($product['title']) ?>

                    </h1>

                    <p class="text-muted">

                        Brand:
                        <?= e($product['brand'] ?: 'Unspecified') ?>

                    </p>

                    <!-- Availability -->

                    <?php if ($isAvailable): ?>

                        <p class="text-success">

                            In Stock

                        </p>

                    <?php else: ?>

                        <p class="text-danger">

                            Currently Unavailable

                        </p>

                    <?php endif; ?>

                    <!-- Price -->

                    <div style="padding: 20px;
                                background: var(--background);
                                border-radius: 12px;
                                margin: 20px 0;">

                        <span class="price-label">

                            <?= $isAuction
                                ? 'Listed Price'
                                : 'Product Price' ?>

                        </span>

                        <div class="price-row">

                            <strong class="product-price"
                                    style="font-size: 32px;">

                                <?= money($product['price']) ?>

                            </strong>

                            <?php if (
                                !$isAuction
                                && $product['original_price']
                                    > $product['price']
                            ): ?>

                                <del class="old-price">

                                    <?= money(
                                        $product['original_price']
                                    ) ?>

                                </del>

                            <?php endif; ?>

                        </div>

                        <?php if (
                            !$isAuction
                            && $product['original_price']
                                > $product['price']
                        ): ?>

                            <p class="text-success">

                                You save

                                <?= money(
                                    $product['original_price']
                                    - $product['price']
                                ) ?>

                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- Product Information -->

                    <div style="line-height: 2.2;">

                        <div>

                            <strong>Condition:</strong>

                            <?= e($product['condition_name']) ?>

                        </div>

                        <div>

                            <strong>Sold by:</strong>

                            <?= e($product['store_name']) ?>

                        </div>

                        <div>

                            <strong>Category:</strong>

                            <?= e($product['category_name']) ?>

                        </div>

                        <div>

                            <strong>Available Quantity:</strong>

                            <?= (int) $product['stock'] ?>

                        </div>

                        <div>

                            <strong>Shipping:</strong>

                            <?= $product['shipping_fee'] == 0
                                ? 'Free Shipping'
                                : money($product['shipping_fee'])
                                    . ' per item' ?>

                        </div>

                        <div style="overflow-wrap: anywhere;">

                            <strong>Barcode:</strong>

                            <?= e(
                                $product['barcode']
                                ?: 'Not available'
                            ) ?>

                        </div>

                    </div>

                    <!-- Owner Actions -->

                    <?php if ($isOwner): ?>

                        <div style="margin-top: 24px;
                                    background: var(--violet-soft);
                                    color: var(--violet-deep);
                                    padding: 20px;
                                    border-radius: 12px;">

                            <strong>

                                This is your listing.

                            </strong>

                            <p style="margin: 10px 0 16px;">

                                You are viewing a product
                                listed by your own store.

                            </p>

                            <div style="display: flex;
                                        flex-wrap: wrap;
                                        gap: 12px;">

                                <a href="index.php?page=listings"
                                   class="btn btn-primary">

                                    Manage Listings

                                </a>

                                <?php if (!$isAuction): ?>

                                    <a href="index.php?page=edit_listing&id=<?= (int) $product['id'] ?>"
                                       class="btn btn-outline">

                                        Edit Listing

                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php elseif ($isAvailable): ?>

                        <!-- Purchase Actions -->

                        <div style="margin-top: 24px;
                                    display: flex;
                                    flex-direction: column;
                                    gap: 12px;">

                            <?php if ($isAuction): ?>

                                <!-- Auction Action -->

                                <a href="index.php?page=auction_product&amp;id=<?= (int)$product['id'] ?>"
   class="btn btn-primary">
    View Auction
</a>

                            <?php else: ?>

                                <?php if ($isLoggedIn): ?>

                                    <!-- Purchase Form -->

                                    <form action="index.php?page=cart_add"
                                          method="POST"
                                          style="display: flex;
                                                 flex-direction: column;
                                                 gap: 12px;">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(
                                                   Auth::csrfToken()
                                               ) ?>">

                                        <input type="hidden"
                                               name="product_id"
                                               value="<?= (int) $product['id'] ?>">

                                        <!-- Product Quantity -->

                                        <div style="margin-bottom: 8px;">

                                            <label for="quantity">

                                                <strong>

                                                    Quantity

                                                </strong>

                                            </label>

                                            <input type="number"
                                                   id="quantity"
                                                   name="quantity"
                                                   class="form-control"
                                                   min="1"
                                                   max="<?= (int) $product['stock'] ?>"
                                                   value="1"
                                                   style="width: 120px;
                                                          margin-top: 8px;"
                                                   required>

                                            <p class="text-muted"
                                               style="font-size: 13px;
                                                      margin-top: 6px;">

                                                <?= (int) $product['stock'] ?>
                                                items available

                                            </p>

                                        </div>

                                        <!-- Buy Now -->

                                        <button type="submit"
                                                formaction="index.php?page=buy_now"
                                                class="btn btn-primary"
                                                style="width: 100%;">

                                            Buy Now

                                        </button>

                                        <!-- Add to Cart -->

                                        <button type="submit"
                                                formaction="index.php?page=cart_add"
                                                class="btn btn-outline"
                                                style="width: 100%;">

                                            Add to Cart

                                        </button>

                                    </form>

                                <?php else: ?>

                                    <!-- Guest Purchase Actions -->

                                    <a href="index.php?page=login"
                                       class="btn btn-primary">

                                        Buy Now

                                    </a>

                                    <a href="index.php?page=login"
                                       class="btn btn-outline">

                                        Add to Cart

                                    </a>

                                    <p class="text-muted"
                                       style="font-size: 13px;
                                              text-align: center;">

                                        Please sign in to purchase
                                        this product.

                                    </p>

                                <?php endif; ?>

                            <?php endif; ?>

                            

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Product Description -->

        <section class="card"
                 style="padding: 28px; margin-top: 24px;">

            <h2>Product Description</h2>

            <p style="white-space: pre-wrap;
                      overflow-wrap: anywhere;"><?= e(
                $product['description']
                ?: 'No description available for this product.'
            ) ?></p>

        </section>

        <!-- Seller Information -->

        <section class="card"
                 style="padding: 28px; margin-top: 24px;">

            <h2>About the Seller</h2>

            <h3><?= e($product['store_name']) ?></h3>

            <p class="text-muted">

                Marketplace Seller

            </p>

            <?php if (!$isOwner): ?>

                

            <?php endif; ?>

        </section>

        

    </div>

</main>

<script>

(function () {

    'use strict';

    const mainImage =
        document.getElementById('mainProductImage');

    const fallback =
        document.getElementById('productImageFallback');

    const thumbnails =
        Array.from(
            document.querySelectorAll('.product-thumbnail')
        );

    const previousButton =
        document.getElementById('previousImage');

    const nextButton =
        document.getElementById('nextImage');

    const counter =
        document.getElementById('imageCounter');

    let activeIndex = 0;

    if (!mainImage) {
        return;
    }

    // Show fallback if an image fails to load

    function showFallback() {

        mainImage.style.display = 'none';

        if (fallback) {

            fallback.style.display = 'flex';
        }
    }

    function showLoadedImage() {

        mainImage.style.display = 'block';

        if (fallback) {

            fallback.style.display = 'none';
        }
    }

    mainImage.addEventListener(
        'error',
        showFallback
    );

    mainImage.addEventListener(
        'load',
        showLoadedImage
    );

    if (
        mainImage.complete
        && mainImage.naturalWidth === 0
    ) {

        showFallback();
    }

    // Change displayed product image

    function selectImage(index) {

        if (thumbnails.length === 0) {
            return;
        }

        activeIndex = (
            index + thumbnails.length
        ) % thumbnails.length;

        const thumbnail =
            thumbnails[activeIndex];

        const imagePath =
            thumbnail.dataset.image;

        if (!imagePath) {
            return;
        }

        mainImage.src = imagePath;

        thumbnails.forEach(function (item, i) {

            const selected =
                i === activeIndex;

            item.style.borderColor =
                selected
                    ? 'var(--violet)'
                    : 'var(--line)';

            item.setAttribute(
                'aria-pressed',
                selected
                    ? 'true'
                    : 'false'
            );
        });

        if (counter) {

            counter.textContent =
                (activeIndex + 1)
                + ' / '
                + thumbnails.length;
        }
    }

    // Thumbnail navigation

    thumbnails.forEach(function (thumbnail, index) {

        thumbnail.addEventListener(
            'click',
            function () {

                selectImage(index);
            }
        );
    });

    // Previous image

    if (previousButton) {

        previousButton.addEventListener(
            'click',
            function () {

                selectImage(activeIndex - 1);
            }
        );
    }

    // Next image

    if (nextButton) {

        nextButton.addEventListener(
            'click',
            function () {

                selectImage(activeIndex + 1);
            }
        );
    }

})();

</script>

<?php require __DIR__ . '/../engagement/product_actions.php';
require __DIR__ . '/../community/product_reviews.php';
require __DIR__ . '/similar.php';
require __DIR__ . '/../layouts/footer.php'; ?>
