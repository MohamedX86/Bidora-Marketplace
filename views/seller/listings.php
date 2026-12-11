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

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    SELLER CENTER
                </span>

                <h2>Manage Listings</h2>

                <p>
                    Manage your products, inventory
                    and auction listings.
                </p>

            </div>

            <a href="index.php?page=sell"
               class="btn btn-primary">

                + Add New Listing

            </a>

        </div>

        <!-- Store Information -->

        <section class="card"
                 style="padding: 24px;
                        margin-bottom: 24px;
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        flex-wrap: wrap;
                        gap: 20px;">

            <div style="display: flex;
                        align-items: center;
                        gap: 16px;">

                <div style="width: 64px;
                            height: 64px;
                            background: var(--violet-soft);
                            border-radius: 12px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 32px;">

                    🏪

                </div>

                <div>

                    <p class="text-muted">
                        Your Store
                    </p>

                    <h2><?= e($store['name']) ?></h2>

                </div>

            </div>

            <div style="display: flex;
                        flex-wrap: wrap;
                        gap: 12px;">

                <a href="index.php?page=sales"
                   class="btn btn-outline">

                    My Sales

                </a>

                <a href="index.php?page=account"
                   class="btn btn-outline">

                    My Account

                </a>

            </div>

        </section>

        <!-- Success Message -->

        <?php if (!empty($success)): ?>

            <div role="status"
                 style="background: var(--ok-soft);
                        color: var(--ok);
                        padding: 18px;
                        border-radius: 10px;
                        margin-bottom: 24px;">

                <?= e($success) ?>

            </div>

        <?php endif; ?>

        <!-- Error Message -->

        <?php if (!empty($error)): ?>

            <div role="alert"
                 style="background: var(--bad-soft);
                        color: var(--bad);
                        padding: 18px;
                        border-radius: 10px;
                        margin-bottom: 24px;">

                <?= e($error) ?>

            </div>

        <?php endif; ?>

        <!-- Calculate Listing Statistics -->

        <?php

        $auctionCount = 0;
        $inactiveCount = 0;

        foreach ($listings as $listing) {

            if ($listing['sale_type'] === 'auction') {
                $auctionCount++;
            }

            if ($listing['status'] === 'inactive') {
                $inactiveCount++;
            }
        }

        $statCards = [

            [
                'icon' => '📦',
                'label' => 'Total Listings',
                'value' => $statistics['total_listings']
            ],

            [
                'icon' => '✓',
                'label' => 'Active Listings',
                'value' => $statistics['active_listings']
            ],

            [
                'icon' => '🔨',
                'label' => 'Auction Listings',
                'value' => $auctionCount
            ],

            [
                'icon' => '💰',
                'label' => 'Sold Listings',
                'value' => $statistics['sold_listings']
            ],

            [
                'icon' => '⏸',
                'label' => 'Inactive Listings',
                'value' => $inactiveCount
            ]

        ];

        ?>

        <!-- Statistics Cards -->

        <div style="display: grid;
                    grid-template-columns:
                        repeat(auto-fit, minmax(min(170px, 100%), 1fr));
                    gap: 16px;
                    margin-bottom: 24px;">

            <?php foreach ($statCards as $stat): ?>

                <article class="card"
                         style="padding: 24px;">

                    <div style="font-size: 28px;
                                margin-bottom: 16px;">

                        <?= e($stat['icon']) ?>

                    </div>

                    <p class="text-muted">

                        <?= e($stat['label']) ?>

                    </p>

                    <h2 style="font-size: 30px;
                               margin-top: 12px;">

                        <?= (int) $stat['value'] ?>

                    </h2>

                </article>

            <?php endforeach; ?>

        </div>

        <!-- Empty State -->

        <?php if (empty($listings)): ?>

            <section class="card"
                     style="padding: 70px 24px;
                            text-align: center;">

                <div style="font-size: 72px;
                            margin-bottom: 20px;">

                    📦

                </div>

                <h2>No listings yet</h2>

                <p class="text-muted"
                   style="margin: 16px 0 24px;">

                    Create your first product listing
                    and start selling on Bidora.

                </p>

                <a href="index.php?page=sell"
                   class="btn btn-primary">

                    Create Your First Listing

                </a>

            </section>

        <?php else: ?>

            <!-- Listing Filters -->

            <section class="card"
                     style="padding: 24px;
                            margin-bottom: 24px;">

                <h3 style="margin-bottom: 20px;">

                    Your Listings

                </h3>

                <div style="display: grid;
                            grid-template-columns:
                                repeat(auto-fit, minmax(min(200px, 100%), 1fr));
                            gap: 16px;">

                    <div>

                        <label for="listingSearch">

                            Search Listings

                        </label>

                        <input type="search"
                               id="listingSearch"
                               class="form-control"
                               placeholder="Search by title or barcode..."
                               style="width: 100%;
                                      margin-top: 8px;">

                    </div>

                    <div>

                        <label for="typeFilter">

                            Listing Type

                        </label>

                        <select id="typeFilter"
                                class="form-control"
                                style="width: 100%;
                                       margin-top: 8px;">

                            <option value="all">
                                All Types
                            </option>

                            <option value="fixed">
                                Fixed Price
                            </option>

                            <option value="auction">
                                Auction
                            </option>

                        </select>

                    </div>

                    <div>

                        <label for="statusFilter">

                            Status

                        </label>

                        <select id="statusFilter"
                                class="form-control"
                                style="width: 100%;
                                       margin-top: 8px;">

                            <option value="all">
                                All Statuses
                            </option>

                            <option value="active">
                                Active
                            </option>

                            <option value="inactive">
                                Inactive
                            </option>

                            <option value="sold">
                                Sold
                            </option>

                        </select>

                    </div>

                </div>

                <div style="display: flex;
                            justify-content: space-between;
                            align-items: center;
                            flex-wrap: wrap;
                            gap: 12px;
                            margin-top: 20px;">

                    <p id="resultCount"
                       class="text-muted"
                       aria-live="polite">

                        <?= count($listings) ?> listings

                    </p>

                    <button type="button"
                            id="resetFilters"
                            class="btn btn-outline">

                        Reset Filters

                    </button>

                </div>

            </section>

            <!-- Listings -->

            <div id="listingsContainer">

                <?php foreach ($listings as $listing): ?>

                    <?php

                    $isAuction =
                        $listing['sale_type'] === 'auction';

                    $status = $listing['status'];

                    $statusColor = 'var(--muted)';
                    $statusBackground = 'var(--surface-2)';

                    if ($status === 'active') {

                        $statusColor = 'var(--ok)';
                        $statusBackground = 'var(--ok-soft)';

                    } elseif ($status === 'sold') {

                        $statusColor = 'var(--violet)';
                        $statusBackground = 'var(--violet-soft)';
                    }

                    $imagePath =
                        $listing['image_path'] ?? '';

                    $hasImage = is_string($imagePath)
                        && preg_match(
                            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                            $imagePath
                        )
                        && is_file(
                            __DIR__ . '/../../' . $imagePath
                        );

                    ?>

                    <article class="card seller-listing"
                             data-title="<?= e($listing['title']) ?>"
                             data-barcode="<?= e($listing['barcode'] ?? '') ?>"
                             data-type="<?= e($listing['sale_type']) ?>"
                             data-status="<?= e($status) ?>"
                             style="padding: 24px;
                                    margin-bottom: 16px;">

                        <div style="display: flex;
                                    flex-wrap: wrap;
                                    align-items: flex-start;
                                    gap: 24px;">

                            <!-- Product Image -->

                            <a href="index.php?page=product&id=<?= (int) $listing['id'] ?>"
                               style="width: 145px;
                                      height: 145px;
                                      background: var(--surface-2);
                                      border-radius: 12px;
                                      display: flex;
                                      align-items: center;
                                      justify-content: center;
                                      overflow: hidden;">

                                <?php if ($hasImage): ?>

                                    <img src="<?= e($imagePath) ?>"
                                         alt="<?= e($listing['title']) ?>"
                                         loading="lazy"
                                         style="width: 100%;
                                                height: 100%;
                                                object-fit: cover;">

                                <?php else: ?>

                                    <span style="font-size: 54px;">

                                        <?= $isAuction ? '🔨' : '📦' ?>

                                    </span>

                                <?php endif; ?>

                            </a>

                            <!-- Product Information -->

                            <div style="flex: 1 1 240px;
                                        min-width: 0;">

                                <div style="display: flex;
                                            flex-wrap: wrap;
                                            align-items: center;
                                            gap: 8px;
                                            margin-bottom: 12px;">

                                    <span style="background: <?= e($statusBackground) ?>;
                                                 color: <?= e($statusColor) ?>;
                                                 padding: 5px 12px;
                                                 border-radius: 20px;
                                                 font-size: 12px;
                                                 font-weight: 600;">

                                        <?= e(ucfirst($status)) ?>

                                    </span>

                                    <span style="background: var(--violet-soft);
                                                 color: var(--violet-deep);
                                                 padding: 5px 12px;
                                                 border-radius: 20px;
                                                 font-size: 12px;
                                                 font-weight: 600;">

                                        <?= $isAuction
                                            ? 'Auction'
                                            : 'Fixed Price' ?>

                                    </span>

                                </div>

                                <a href="index.php?page=product&id=<?= (int) $listing['id'] ?>">

                                    <h3 style="overflow-wrap: anywhere;">

                                        <?= e($listing['title']) ?>

                                    </h3>

                                </a>

                                <p class="text-muted">

                                    Category:
                                    <?= e($listing['category_name']) ?>

                                </p>

                                <p class="text-muted">

                                    Condition:
                                    <?= e($listing['condition_name']) ?>

                                </p>

                                <p class="text-muted"
                                   style="overflow-wrap: anywhere;">

                                    Barcode:
                                    <?= e($listing['barcode'] ?: 'Not available') ?>

                                </p>

                                <p class="text-muted"
                                   style="font-size: 13px;">

                                    Listed:
                                    <?= e(date(
                                        'd M Y',
                                        strtotime($listing['created_at'])
                                    )) ?>

                                </p>

                            </div>

                            <!-- Price and Stock -->

                            <div style="flex: 1 1 180px;
                                        min-width: 0;">

                                <p class="text-muted">

                                    <?= $isAuction
                                        ? 'Listed Starting Price'
                                        : 'Selling Price' ?>

                                </p>

                                <h2 class="text-primary"
                                    style="margin: 8px 0;">

                                    <?= money($listing['price']) ?>

                                </h2>

                                <?php if (
                                    !$isAuction
                                    && $listing['original_price']
                                        > $listing['price']
                                ): ?>

                                    <del class="text-muted">

                                        <?= money($listing['original_price']) ?>

                                    </del>

                                <?php endif; ?>

                                <p style="margin-top: 12px;">

                                    <strong>Stock:</strong>
                                    <?= (int) $listing['stock'] ?>

                                </p>

                                <p class="text-muted">

                                    Shipping:
                                    <?= $listing['shipping_fee'] == 0
                                        ? 'Free'
                                        : money($listing['shipping_fee']) ?>

                                </p>

                            </div>

                            <!-- Listing Actions -->

                            <div style="flex: 0 1 180px;
                                        display: flex;
                                        flex-direction: column;
                                        gap: 10px;">

                                <a href="index.php?page=product&id=<?= (int) $listing['id'] ?>"
                                   class="btn btn-outline"
                                   style="display: flex;
                                          justify-content: center;">

                                    View Product

                                </a>

                                <?php if (!$isAuction): ?>

                                    <a href="index.php?page=edit_listing&id=<?= (int) $listing['id'] ?>"
                                       class="btn btn-primary"
                                       style="display: flex;
                                              justify-content: center;">

                                        Edit Listing

                                    </a>

                                    <?php if ($status === 'active'): ?>

                                        <form action="index.php?page=listing_status"
                                              method="POST"
                                              onsubmit="return confirm('Deactivate this listing?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($csrfToken) ?>">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?= (int) $listing['id'] ?>">

                                            <input type="hidden"
                                                   name="status"
                                                   value="inactive">

                                            <button type="submit"
                                                    class="btn btn-outline"
                                                    style="width: 100%;
                                                           color: var(--bad);">

                                                Deactivate

                                            </button>

                                        </form>

                                    <?php elseif (
                                        $status === 'inactive'
                                        && (int) $listing['stock'] > 0
                                    ): ?>

                                        <form action="index.php?page=listing_status"
                                              method="POST"
                                              onsubmit="return confirm('Activate this listing?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($csrfToken) ?>">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?= (int) $listing['id'] ?>">

                                            <input type="hidden"
                                                   name="status"
                                                   value="active">

                                            <button type="submit"
                                                    class="btn btn-outline"
                                                    style="width: 100%;
                                                           color: var(--ok);">

                                                Activate

                                            </button>

                                        </form>

                                    <?php elseif ($status === 'sold'): ?>

                                        <p class="text-muted"
                                           style="font-size: 13px;">

                                            Update stock using Edit Listing
                                            before reactivating.

                                        </p>

                                    <?php endif; ?>

                                <?php else: ?>

                                    <p class="text-muted"
                                       style="font-size: 13px;">

                                        Auction listings are managed
                                        separately.

                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                        <!-- Auction Information -->

                        <?php if ($isAuction): ?>

                            <?php

                            $auctionStatus =
                                $listing['auction_status']
                                ?? 'unavailable';

                            if (
                                $auctionStatus === 'active'
                                && !empty($listing['ends_at'])
                                && strtotime($listing['ends_at']) <= time()
                            ) {
                                $auctionStatus = 'expired';
                            }

                            ?>

                            <div style="margin-top: 20px;
                                        border-top: 1px solid var(--line);
                                        padding-top: 20px;">

                                <h4 style="margin-bottom: 16px;">

                                    Auction Information

                                </h4>

                                <div style="display: grid;
                                            grid-template-columns:
                                                repeat(auto-fit, minmax(min(160px, 100%), 1fr));
                                            gap: 16px;">

                                    <div>

                                        <p class="text-muted">
                                            Auction Status
                                        </p>

                                        <strong>

                                            <?= e(ucfirst($auctionStatus)) ?>

                                        </strong>

                                    </div>

                                    <div>

                                        <p class="text-muted">
                                            Starts At
                                        </p>

                                        <strong>

                                            <?= !empty($listing['starts_at'])
                                                ? e(date(
                                                    'd M Y, h:i A',
                                                    strtotime($listing['starts_at'])
                                                ))
                                                : '-' ?>

                                        </strong>

                                    </div>

                                    <div>

                                        <p class="text-muted">
                                            Ends At
                                        </p>

                                        <strong>

                                            <?= !empty($listing['ends_at'])
                                                ? e(date(
                                                    'd M Y, h:i A',
                                                    strtotime($listing['ends_at'])
                                                ))
                                                : '-' ?>

                                        </strong>

                                    </div>

                                    <div>

                                        <p class="text-muted">

                                            Time Remaining

                                        </p>

                                        <?php if (
                                            $auctionStatus === 'active'
                                            && !empty($listing['ends_at'])
                                        ): ?>

                                            <strong class="seller-auction-timer"
                                                    data-end="<?= (int) strtotime(
                                                        $listing['ends_at']
                                                    ) ?>"
                                                    style="color: var(--violet);">

                                                Calculating...

                                            </strong>

                                        <?php else: ?>

                                            <strong>

                                                <?= e(ucfirst($auctionStatus)) ?>

                                            </strong>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- No Filter Results -->

            <section id="noResults"
                     class="card"
                     style="display: none;
                            text-align: center;
                            padding: 60px 24px;">

                <div style="font-size: 48px;
                            margin-bottom: 16px;">

                    🔍

                </div>

                <h2>No matching listings</h2>

                <p class="text-muted"
                   style="margin-top: 12px;">

                    Try a different search or filter.

                </p>

            </section>

        <?php endif; ?>

    </div>

</main>

<script>

(function () {

    'use strict';

    const search =
        document.getElementById('listingSearch');

    const typeFilter =
        document.getElementById('typeFilter');

    const statusFilter =
        document.getElementById('statusFilter');

    const resetButton =
        document.getElementById('resetFilters');

    const resultCount =
        document.getElementById('resultCount');

    const noResults =
        document.getElementById('noResults');

    const listings =
        document.querySelectorAll('.seller-listing');

    // Filter seller listings

    function applyFilters() {

        if (!search || !typeFilter || !statusFilter) {
            return;
        }

        const keyword =
            search.value.trim().toLowerCase();

        const type = typeFilter.value;

        const status = statusFilter.value;

        let visibleCount = 0;

        listings.forEach(function (listing) {

            const title =
                (listing.dataset.title || '')
                .toLowerCase();

            const barcode =
                (listing.dataset.barcode || '')
                .toLowerCase();

            const matchesSearch =
                keyword === ''
                || title.includes(keyword)
                || barcode.includes(keyword);

            const matchesType =
                type === 'all'
                || listing.dataset.type === type;

            const matchesStatus =
                status === 'all'
                || listing.dataset.status === status;

            const visible =
                matchesSearch
                && matchesType
                && matchesStatus;

            listing.style.display =
                visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }
        });

        if (resultCount) {

            resultCount.textContent =
                visibleCount
                + (visibleCount === 1
                    ? ' listing'
                    : ' listings');
        }

        if (noResults) {

            noResults.style.display =
                visibleCount === 0
                    ? 'block'
                    : 'none';
        }
    }

    if (search) {

        search.addEventListener(
            'input',
            applyFilters
        );
    }

    if (typeFilter) {

        typeFilter.addEventListener(
            'change',
            applyFilters
        );
    }

    if (statusFilter) {

        statusFilter.addEventListener(
            'change',
            applyFilters
        );
    }

    if (resetButton) {

        resetButton.addEventListener(
            'click',
            function () {

                search.value = '';

                typeFilter.value = 'all';

                statusFilter.value = 'all';

                applyFilters();
            }
        );
    }

    // Auction countdown

    const timers =
        document.querySelectorAll(
            '.seller-auction-timer'
        );

    function updateAuctionTimers() {

        const now = Date.now();

        timers.forEach(function (timer) {

            const endTime =
                Number(timer.dataset.end) * 1000;

            const remaining = endTime - now;

            if (
                !Number.isFinite(remaining)
                || remaining <= 0
            ) {

                timer.textContent = 'Auction Ended';

                return;
            }

            const seconds =
                Math.floor(remaining / 1000);

            const days =
                Math.floor(seconds / 86400);

            const hours =
                Math.floor((seconds % 86400) / 3600);

            const minutes =
                Math.floor((seconds % 3600) / 60);

            const secs = seconds % 60;

            timer.textContent =
                days + 'd '
                + hours + 'h '
                + minutes + 'm '
                + secs + 's';
        });
    }

    applyFilters();

    if (timers.length > 0) {

        updateAuctionTimers();

        setInterval(
            updateAuctionTimers,
            1000
        );
    }

})();

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
