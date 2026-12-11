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

$statusColors = [
    'pending' => 'var(--amber-ink)',
    'confirmed' => 'var(--violet)',
    'completed' => 'var(--ok)',
    'paid' => 'var(--ok)',
    'packed' => 'var(--violet)',
    'shipped' => 'var(--violet-deep)',
    'delivered' => 'var(--ok)',
    'cancelled' => 'var(--bad)',
    'failed' => 'var(--bad)',
    'refunded' => 'var(--muted)'
];

$statCards = [
    [
        'icon' => '📦',
        'label' => 'Total Sales',
        'value' => $statistics['total_sales']
    ],
    [
        'icon' => '🛍️',
        'label' => 'Units Sold',
        'value' => $statistics['units_sold']
    ],
    [
        'icon' => '💰',
        'label' => 'Sales Revenue',
        'value' => money($statistics['revenue'])
    ],
    [
        'icon' => '💳',
        'label' => 'Paid Revenue',
        'value' => money($statistics['paid_revenue'])
    ],
    [
        'icon' => '🚚',
        'label' => 'Pending Shipments',
        'value' => $statistics['pending_shipments']
    ],
    [
        'icon' => '✓',
        'label' => 'Delivered Shipments',
        'value' => $statistics['delivered_shipments']
    ]
];

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    SELLER CENTER
                </span>

                <h2>My Sales</h2>

                <p>
                    Track your sales, payments,
                    revenue and shipments.
                </p>

            </div>

            <a href="index.php?page=listings"
               class="btn btn-outline">

                Manage Listings

            </a>

        </div>

        <!-- Store Overview -->

        <section class="card"
                 style="padding: 24px;
                        margin-bottom: 24px;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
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
                        Seller Store
                    </p>

                    <h2><?= e($store['name']) ?></h2>

                </div>

            </div>

            <div style="display: flex;
                        flex-wrap: wrap;
                        gap: 12px;">

                <a href="index.php?page=sell"
                   class="btn btn-primary">

                    + Sell an Item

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

        <!-- Sales Statistics -->

        <div style="display: grid;
                    grid-template-columns:
                        repeat(auto-fit, minmax(min(200px, 100%), 1fr));
                    gap: 16px;
                    margin-bottom: 24px;">

            <?php foreach ($statCards as $stat): ?>

                <article class="card"
                         style="padding: 24px;">

                    <div style="font-size: 32px;
                                margin-bottom: 16px;">

                        <?= e($stat['icon']) ?>

                    </div>

                    <p class="text-muted">

                        <?= e($stat['label']) ?>

                    </p>

                    <h2 style="font-size: 25px;
                               margin-top: 12px;
                               overflow-wrap: anywhere;">

                        <?= e($stat['value']) ?>

                    </h2>

                </article>

            <?php endforeach; ?>

        </div>

        <!-- Revenue Information -->

        <div style="background: var(--violet-soft);
                    color: var(--violet);
                    padding: 18px;
                    border-radius: 10px;
                    margin-bottom: 24px;">

            <strong>Revenue Information</strong>

            <p style="margin-top: 8px;">

                Revenue represents product sales,
                excluding shipping charges.
                Paid revenue represents sales associated
                with completed simulated payments.

                Cancelled sales are excluded.

            </p>

        </div>

        <!-- Empty Sales State -->

        <?php if (empty($sales)): ?>

            <section class="card"
                     style="padding: 70px 24px;
                            text-align: center;">

                <div style="font-size: 72px;
                            margin-bottom: 20px;">

                    📊

                </div>

                <h2>No sales yet</h2>

                <p class="text-muted"
                   style="margin: 16px 0 24px;">

                    Your sales will appear here when
                    buyers purchase products from your store.

                </p>

                <a href="index.php?page=sell"
                   class="btn btn-primary">

                    Create a Listing

                </a>

                <a href="index.php?page=listings"
                   class="btn btn-outline"
                   style="margin-top: 12px;">

                    Manage Listings

                </a>

            </section>

        <?php else: ?>

            <!-- Sales Filters -->

            <section class="card"
                     style="padding: 24px;
                            margin-bottom: 24px;">

                <h3 style="margin-bottom: 20px;">

                    Sales History

                </h3>

                <div style="display: grid;
                            grid-template-columns:
                                repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                            gap: 16px;">

                    <!-- Search -->

                    <div>

                        <label for="salesSearch">
                            Search Sales
                        </label>

                        <input type="search"
                               id="salesSearch"
                               class="form-control"
                               placeholder="Order, product or buyer..."
                               style="width: 100%;
                                      margin-top: 8px;">

                    </div>

                    <!-- Order Status -->

                    <div>

                        <label for="orderFilter">
                            Order Status
                        </label>

                        <select id="orderFilter"
                                class="form-control"
                                style="width: 100%;
                                       margin-top: 8px;">

                            <option value="all">
                                All Orders
                            </option>

                            <option value="pending">
                                Pending
                            </option>

                            <option value="confirmed">
                                Confirmed
                            </option>

                            <option value="completed">
                                Completed
                            </option>

                            <option value="cancelled">
                                Cancelled
                            </option>

                        </select>

                    </div>

                    <!-- Payment Status -->

                    <div>

                        <label for="paymentFilter">
                            Payment Status
                        </label>

                        <select id="paymentFilter"
                                class="form-control"
                                style="width: 100%;
                                       margin-top: 8px;">

                            <option value="all">
                                All Payments
                            </option>

                            <option value="pending">
                                Pending
                            </option>

                            <option value="paid">
                                Paid
                            </option>

                            <option value="failed">
                                Failed
                            </option>

                            <option value="refunded">
                                Refunded
                            </option>

                        </select>

                    </div>

                    <!-- Shipment Status -->

                    <div>

                        <label for="shippingFilter">
                            Shipment Status
                        </label>

                        <select id="shippingFilter"
                                class="form-control"
                                style="width: 100%;
                                       margin-top: 8px;">

                            <option value="all">
                                All Shipments
                            </option>

                            <option value="pending">
                                Pending
                            </option>

                            <option value="packed">
                                Packed
                            </option>

                            <option value="shipped">
                                Shipped / Ready for Pickup
                            </option>

                            <option value="delivered">
                                Delivered / Collected
                            </option>

                            <option value="cancelled">
                                Cancelled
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

                    <p id="salesCount"
                       class="text-muted"
                       aria-live="polite">

                        <?= count($sales) ?> sales

                    </p>

                    <button type="button"
                            id="resetSalesFilters"
                            class="btn btn-outline">

                        Reset Filters

                    </button>

                </div>

            </section>

            <!-- Sales List -->

            <div id="salesList">

                <?php foreach ($sales as $sale): ?>

                    <?php

                    $orderNumber = 'BDR-' . str_pad(
                        (string) $sale['order_id'],
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                    $orderStatus =
                        $sale['order_status'] ?? 'unknown';

                    $paymentStatus =
                        $sale['payment_status'] ?? 'unknown';

                    $shippingStatus =
                        $sale['shipping_status'] ?? 'unknown';

                    $shippingLabel =
                        ucfirst($shippingStatus);

                    if ($sale['shipping_method'] === 'pickup') {

                        if ($shippingStatus === 'shipped') {

                            $shippingLabel =
                                'Ready for Pickup';

                        } elseif (
                            $shippingStatus === 'delivered'
                        ) {

                            $shippingLabel = 'Collected';
                        }
                    }

                    ?>

                    <article class="card sale-card"
                             data-order="<?= e($orderNumber) ?>"
                             data-order-id="<?= (int) $sale['order_id'] ?>"
                             data-title="<?= e($sale['title']) ?>"
                             data-buyer="<?= e($sale['buyer_name']) ?>"
                             data-order-status="<?= e($orderStatus) ?>"
                             data-payment-status="<?= e($paymentStatus) ?>"
                             data-shipping-status="<?= e($shippingStatus) ?>"
                             style="padding: 28px;
                                    margin-bottom: 20px;">

                        <!-- Sale Header -->

                        <div style="display: flex;
                                    justify-content: space-between;
                                    align-items: center;
                                    flex-wrap: wrap;
                                    gap: 16px;
                                    padding-bottom: 20px;
                                    margin-bottom: 24px;
                                    border-bottom: 1px solid var(--line);">

                            <div>

                                <p class="text-muted">
                                    Order Number
                                </p>

                                <h2 class="text-primary">

                                    <?= e($orderNumber) ?>

                                </h2>

                                <p class="text-muted"
                                   style="font-size: 13px;">

                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime($sale['created_at'])
                                    )) ?>

                                </p>

                            </div>

                            <span style="padding: 8px 14px;
                                         border: 1px solid currentColor;
                                         border-radius: 24px;
                                         font-weight: 600;
                                         font-size: 13px;
                                         color: <?= e(
                                             $statusColors[$orderStatus]
                                             ?? 'var(--muted)'
                                         ) ?>;">

                                <?= e(ucfirst($orderStatus)) ?>

                            </span>

                        </div>

                        <!-- Product and Buyer -->

                        <div style="display: flex;
                                    align-items: flex-start;
                                    flex-wrap: wrap;
                                    gap: 20px;
                                    margin-bottom: 24px;">

                            <a href="index.php?page=product&id=<?= (int) $sale['product_id'] ?>"
                               style="width: 100px;
                                      height: 100px;
                                      border-radius: 12px;
                                      background: var(--surface-2);
                                      display: flex;
                                      justify-content: center;
                                      align-items: center;
                                      font-size: 42px;
 overflow: hidden;">

                                <?= bidora_product_thumb($sale['product_id'], $sale['title']) ?>

                            </a>

                            <div style="flex: 1;
                                        min-width: 180px;">

                                <a href="index.php?page=product&id=<?= (int) $sale['product_id'] ?>">

                                    <h3>

                                        <?= e($sale['title']) ?>

                                    </h3>

                                </a>

                                <p class="text-muted">

                                    Buyer:
                                    <?= e($sale['buyer_name']) ?>

                                </p>

                                <p>

                                    Quantity:
                                    <?= (int) $sale['quantity'] ?>

                                </p>

                                <p>

                                    Unit Price:
                                    <?= money($sale['unit_price']) ?>

                                </p>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Product Revenue
                                </p>

                                <h2 class="text-primary">

                                    <?= money($sale['subtotal']) ?>

                                </h2>

                                <p class="text-muted">

                                    Shipping:
                                    <?= money($sale['shipping_total']) ?>

                                </p>

                            </div>

                        </div>

                        <!-- Payment and Shipping Information -->

                        <div style="display: grid;
                                    grid-template-columns:
                                        repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                                    gap: 24px;
                                    padding: 20px;
                                    background: var(--background);
                                    border-radius: 12px;">

                            <div>

                                <p class="text-muted">
                                    Payment Method
                                </p>

                                <strong>

                                    <?= e(
                                        $paymentMethods[
                                            $sale['payment_method']
                                        ] ?? 'Not available'
                                    ) ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Payment Status
                                </p>

                                <strong style="color: <?= e(
                                    $statusColors[$paymentStatus]
                                    ?? 'var(--muted)'
                                ) ?>;">

                                    <?= e(ucfirst($paymentStatus)) ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Shipping Method
                                </p>

                                <strong>

                                    <?= e(
                                        $shippingMethods[
                                            $sale['shipping_method']
                                        ] ?? 'Not available'
                                    ) ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Shipment Status
                                </p>

                                <strong style="color: <?= e(
                                    $statusColors[$shippingStatus]
                                    ?? 'var(--muted)'
                                ) ?>;">

                                    <?= e($shippingLabel) ?>

                                </strong>

                            </div>

                        </div>

                        <!-- Tracking Code -->

                        <div style="margin-top: 24px;">

                            <p class="text-muted">

                                Tracking Code

                            </p>

                            <strong style="overflow-wrap: anywhere;">

                                <?= e(
                                    $sale['tracking_code']
                                    ?? 'Not assigned'
                                ) ?>

                            </strong>

                        </div>

                        <!-- Sale Actions -->

                        <div style="display: flex;
                                    justify-content: space-between;
                                    align-items: center;
                                    flex-wrap: wrap;
                                    gap: 16px;
                                    padding-top: 24px;
                                    margin-top: 24px;
                                    border-top: 1px solid var(--line);">

                            <div>

                                <p class="text-muted">

                                    Sale Total
                                    (including shipping)

                                </p>

                                <h2 class="text-primary">

                                    <?= money($sale['sale_total']) ?>

                                </h2>

                            </div>

                            <a href="index.php?page=sale&id=<?= (int) $sale['order_item_id'] ?>"
                               class="btn btn-primary">

                                View Sale Details

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- No Matching Sales -->

            <section id="noMatchingSales"
                     class="card"
                     style="display: none;
                            text-align: center;
                            padding: 60px 24px;">

                <div style="font-size: 48px;
                            margin-bottom: 16px;">

                    🔍

                </div>

                <h2>No matching sales</h2>

                <p class="text-muted"
                   style="margin-top: 12px;">

                    Try a different search
                    or change the selected filters.

                </p>

            </section>

        <?php endif; ?>

        <!-- Simulation Notice -->

        <p class="text-muted"
           style="text-align: center;
                  margin: 30px 0;
                  font-size: 13px;">

            All payments, revenue and shipping activities
            are simulated within Bidora Marketplace.

        </p>

    </div>

</main>

<script>

(function () {

    'use strict';

    const search =
        document.getElementById('salesSearch');

    const orderFilter =
        document.getElementById('orderFilter');

    const paymentFilter =
        document.getElementById('paymentFilter');

    const shippingFilter =
        document.getElementById('shippingFilter');

    const resetButton =
        document.getElementById('resetSalesFilters');

    const salesCount =
        document.getElementById('salesCount');

    const noMatchingSales =
        document.getElementById('noMatchingSales');

    const sales =
        document.querySelectorAll('.sale-card');

    function filterSales() {

        if (
            !search
            || !orderFilter
            || !paymentFilter
            || !shippingFilter
        ) {
            return;
        }

        const keyword =
            search.value.trim().toLowerCase();

        let visibleCount = 0;

        sales.forEach(function (sale) {

            const order =
                (sale.dataset.order || '')
                .toLowerCase();

            const orderId =
                sale.dataset.orderId || '';

            const title =
                (sale.dataset.title || '')
                .toLowerCase();

            const buyer =
                (sale.dataset.buyer || '')
                .toLowerCase();

            const matchesSearch =
                keyword === ''
                || order.includes(keyword)
                || orderId.includes(keyword)
                || title.includes(keyword)
                || buyer.includes(keyword);

            const matchesOrder =
                orderFilter.value === 'all'
                || sale.dataset.orderStatus
                    === orderFilter.value;

            const matchesPayment =
                paymentFilter.value === 'all'
                || sale.dataset.paymentStatus
                    === paymentFilter.value;

            const matchesShipping =
                shippingFilter.value === 'all'
                || sale.dataset.shippingStatus
                    === shippingFilter.value;

            const visible =
                matchesSearch
                && matchesOrder
                && matchesPayment
                && matchesShipping;

            sale.style.display =
                visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }
        });

        if (salesCount) {

            salesCount.textContent =
                visibleCount
                + (visibleCount === 1
                    ? ' sale'
                    : ' sales');
        }

        if (noMatchingSales) {

            noMatchingSales.style.display =
                visibleCount === 0
                    ? 'block'
                    : 'none';
        }
    }

    if (search) {

        search.addEventListener(
            'input',
            filterSales
        );
    }

    [
        orderFilter,
        paymentFilter,
        shippingFilter

    ].forEach(function (filter) {

        if (filter) {

            filter.addEventListener(
                'change',
                filterSales
            );
        }
    });

    if (resetButton) {

        resetButton.addEventListener(
            'click',
            function () {

                search.value = '';

                orderFilter.value = 'all';

                paymentFilter.value = 'all';

                shippingFilter.value = 'all';

                filterSales();
            }
        );
    }

    filterSales();

})();

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
