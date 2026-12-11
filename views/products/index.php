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
    return number_format(
        (float) $value,
        2
    ) . ' EGP';
}

// Validate product image path
function getProductImage($product)
{
    $path = $product['image_path'] ?? '';

    if (
        is_string($path)
        && preg_match(
            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
            $path
        )
        && is_file(__DIR__ . '/../../' . $path)
    ) {
        return $path;
    }

    return null;
}

// Display product image or fallback
function renderProductImage($product, $placeholder = '📦')
{
    $imagePath = getProductImage($product);

    if ($imagePath !== null):
        ?>

        <img src="<?= e($imagePath) ?>"
             alt="<?= e($product['title']) ?>"
             loading="lazy"
             class="shop-product-photo"
             style="width: 100%;
                    height: 100%;
                    object-fit: cover;
                    display: block;"
             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

        <div class="product-placeholder"
             style="display: none;
                    align-items: center;
                    justify-content: center;
                    width: 100%;
                    height: 100%;">

            <?= e($placeholder) ?>

        </div>

        <?php

    else:
        ?>

        <div class="product-placeholder">

            <?= e($placeholder) ?>

        </div>

        <?php

    endif;
}

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">

                    MARKETPLACE

                </span>

                <h2><?= !empty($dealsOnly) ? 'Special Deals' : 'Shop Products' ?></h2>

                <p>

                    Discover products from different stores.

                </p>

            </div>

            <a href="index.php">

                Back to Home

            </a>

        </div>

        <!-- Search and Filters -->

        <div class="card"
             style="padding: 24px;
                    margin-bottom: 30px;">

            <form action="index.php" method="GET">

                <input type="hidden"
                       name="page"
                       value="<?= !empty($dealsOnly) ? 'deals' : 'products' ?>">

                <input type="hidden"
                       name="store_id"
                       value="<?= (int)($storeId ?? 0) ?>">

                <div style="display: grid;
                            grid-template-columns:
                                repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                            gap: 16px;">

                    <!-- Search -->

                    <div>

                        <label for="keyword">

                            Search Products

                        </label>

                        <input type="search"
                               id="keyword"
                               name="q"
                               class="form-control"
                               placeholder="Product name..."
                               value="<?= e($keyword) ?>">

                    </div>

                    <!-- Category -->

                    <div>

                        <label for="category">

                            Category

                        </label>

                        <select id="category"
                                name="category"
                                class="form-control">

                            <option value="0">

                                All Categories

                            </option>

                            <?php foreach (
                                $categories as $category
                            ): ?>

                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= $categoryId == $category['id']
                                        ? 'selected'
                                        : '' ?>>

                                    <?= e($category['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Minimum Price -->

                    <div>

                        <label for="min_price">

                            Minimum Price

                        </label>

                        <input type="number"
                               id="min_price"
                               name="min_price"
                               class="form-control"
                               min="0"
                               step="0.01"
                               placeholder="0 EGP"
                               value="<?= $minPrice > 0
                                   ? e($minPrice)
                                   : '' ?>">

                    </div>

                    <!-- Maximum Price -->

                    <div>

                        <label for="max_price">

                            Maximum Price

                        </label>

                        <input type="number"
                               id="max_price"
                               name="max_price"
                               class="form-control"
                               min="0"
                               step="0.01"
                               placeholder="Any Price"
                               value="<?= $maxPrice > 0
                                   ? e($maxPrice)
                                   : '' ?>">

                    </div>

                    <!-- Sale Type -->

                    <div>

                        <label for="sale_type">

                            Sale Type

                        </label>

                        <select id="sale_type"
                                name="sale_type"
                                class="form-control">

                            <option value="">

                                All Types

                            </option>

                            <option value="fixed"
                                <?= $saleType === 'fixed'
                                    ? 'selected'
                                    : '' ?>>

                                Fixed Price

                            </option>

                            <option value="auction"
                                <?= $saleType === 'auction'
                                    ? 'selected'
                                    : '' ?>>

                                Auction

                            </option>

                        </select>

                    </div>

                    <!-- Sorting -->

                    <div>

                        <label for="sort">

                            Sort By

                        </label>

                        <select id="sort"
                                name="sort"
                                class="form-control">

                            <option value="newest"
                                <?= $sort === 'newest'
                                    ? 'selected'
                                    : '' ?>>

                                Newest First

                            </option>

                            <option value="price_low"
                                <?= $sort === 'price_low'
                                    ? 'selected'
                                    : '' ?>>

                                Price: Low to High

                            </option>

                            <option value="price_high"
                                <?= $sort === 'price_high'
                                    ? 'selected'
                                    : '' ?>>

                                Price: High to Low

                            </option>

                            <option value="name"
                                <?= $sort === 'name'
                                    ? 'selected'
                                    : '' ?>>

                                Product Name

                            </option>

                        </select>

                    </div>

                </div>

                <!-- Filter Actions -->

                <div style="display: flex;
                            flex-wrap: wrap;
                            gap: 12px;
                            margin-top: 20px;">

                    <button type="submit"
                            class="btn btn-primary">

                        Apply Filters

                    </button>

                    <a href="index.php?page=products"
                       class="btn btn-outline">

                        Reset Filters

                    </a>

                </div>

            </form>

        </div>

        <?php if (Auth::check() && ($keyword !== '' || $categoryId > 0)): ?>

            <form method="POST"
                  action="index.php?page=engagement_action"
                  style="margin-bottom:24px;">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(Auth::csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="search_save">

                <input type="hidden"
                       name="query_text"
                       value="<?= e($keyword) ?>">

                <input type="hidden"
                       name="category_id"
                       value="<?= (int)$categoryId ?>">

                <button class="btn btn-outline">
                    Save Current Search
                </button>

            </form>

        <?php endif; ?>

        <!-- Results Count -->

        <div class="section-heading">

            <div>

                <h2 style="font-size: 22px;">

                    <?= (int) $totalResults ?> Results

                </h2>

                <?php if ($keyword !== ''): ?>

                    <p>

                        Search results for "<?= e($keyword) ?>"

                    </p>

                <?php endif; ?>

            </div>

        </div>

        <!-- Product Cards -->

        <?php if (!empty($products)): ?>

            <div class="product-grid">

                <?php foreach ($products as $product): ?>

                    <?php

                    $isAuction =
                        $product['sale_type'] === 'auction';

                    ?>

                    <article class="product-card">

                        <!-- Product Image -->

                        <div class="product-image"
                             style="position: relative;
                                    overflow: hidden;">

                            <?php if ($isAuction): ?>

                                <span class="product-badge auction-badge"
                                      style="z-index: 2;">

                                    Live Auction

                                </span>

                            <?php else: ?>

                                <span class="product-badge new-badge"
                                      style="z-index: 2;">

                                    Buy Now

                                </span>

                            <?php endif; ?>

                            <?php renderProductImage(
                                $product,
                                $isAuction ? '🔨' : '📦'
                            ); ?>

                        </div>

                        <!-- Product Information -->

                        <div class="product-info">

                            <span class="product-category">

                                <?= e(
                                    $product['category_name']
                                ) ?>

                            </span>

                            <h3 style="overflow-wrap: anywhere;">

                                <?= e($product['title']) ?>

                            </h3>

                            <p class="store-name">

                                Sold by
                                <?= e($product['store_name']) ?>

                            </p>

                            <p class="text-muted">

                                Condition:
                                <?= e($product['condition_name']) ?>

                            </p>

                            <!-- Price -->

                            <span class="price-label">

                                <?= $isAuction
                                    ? 'Listed Price'
                                    : 'Price' ?>

                            </span>

                            <div class="price-row">

                                <strong class="product-price">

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

                            <!-- Shipping Information -->

                            <p class="text-muted">

                                <?php if (
                                    $product['shipping_fee'] == 0
                                ): ?>

                                    Free Shipping

                                <?php else: ?>

                                    Shipping:
                                    <?= money(
                                        $product['shipping_fee']
                                    ) ?>

                                <?php endif; ?>

                            </p>

                            <!-- Product Action -->

                            <a href="index.php?page=product&amp;id=<?= (int) $product['id'] ?>"
                               class="btn btn-primary product-button">

                                <?= $isAuction
                                    ? 'View Auction'
                                    : 'View Product' ?>

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <!-- Empty Search Results -->

            <div class="empty-state">

                <h2>No products found</h2>

                <p>

                    Try changing your search or filters.

                </p>

                <a href="index.php?page=products"
                   class="btn btn-primary">

                    Browse All Products

                </a>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
