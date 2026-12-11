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

$orderColors = [
    'pending' => 'var(--amber-ink)',
    'confirmed' => 'var(--violet)',
    'completed' => 'var(--ok)',
    'cancelled' => 'var(--bad)'
];

$paymentColors = [
    'pending' => 'var(--amber-ink)',
    'paid' => 'var(--ok)',
    'failed' => 'var(--bad)',
    'refunded' => 'var(--muted)'
];

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    YOUR PURCHASES
                </span>

                <h2>My Orders</h2>

                <p>
                    View your purchase history and
                    track your orders.
                </p>

            </div>

            <a href="index.php?page=account"
               class="btn btn-outline">

                Back to My Account

            </a>

        </div>

        <!-- Empty Purchase History -->

        <?php if (empty($orders)): ?>

            <div class="card"
                 style="padding: 70px 24px;
                        text-align: center;">

                <div style="font-size: 72px;
                            margin-bottom: 20px;">

                    📦

                </div>

                <h2>No orders yet</h2>

                <p class="text-muted"
                   style="margin: 16px 0 24px;">

                    Your purchases will appear here
                    after you place your first order.

                </p>

                <a href="index.php?page=products"
                   class="btn btn-primary">

                    Start Shopping

                </a>

            </div>

        <?php else: ?>

            <!-- Order Statistics -->

            <?php

            $totalOrders = count($orders);

            $activeOrders = 0;

            $completedOrders = 0;

            $cancelledOrders = 0;

            foreach ($orders as $order) {

                if (in_array(
                    $order['status'],
                    ['pending', 'confirmed'],
                    true
                )) {

                    $activeOrders++;

                } elseif ($order['status'] === 'completed') {

                    $completedOrders++;

                } elseif ($order['status'] === 'cancelled') {

                    $cancelledOrders++;
                }
            }

            $statistics = [

                [
                    'label' => 'Total Orders',
                    'value' => $totalOrders,
                    'icon' => '📦'
                ],

                [
                    'label' => 'Active Orders',
                    'value' => $activeOrders,
                    'icon' => '🚚'
                ],

                [
                    'label' => 'Completed Orders',
                    'value' => $completedOrders,
                    'icon' => '✓'
                ],

                [
                    'label' => 'Cancelled Orders',
                    'value' => $cancelledOrders,
                    'icon' => '×'
                ]

            ];

            ?>

            <div style="display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
                        gap: 20px;
                        margin-bottom: 30px;">

                <?php foreach ($statistics as $stat): ?>

                    <div class="card"
                         style="padding: 24px;">

                        <div style="font-size: 30px;
                                    margin-bottom: 12px;">

                            <?= e($stat['icon']) ?>

                        </div>

                        <p class="text-muted">

                            <?= e($stat['label']) ?>

                        </p>

                        <h2 style="font-size: 30px;">

                            <?= (int) $stat['value'] ?>

                        </h2>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- Order Filters -->

            <div class="card"
                 style="padding: 20px;
                        margin-bottom: 24px;">

                <div style="display: flex;
                            flex-wrap: wrap;
                            align-items: center;
                            justify-content: space-between;
                            gap: 16px;">

                    <h3>Purchase History</h3>

                    <div style="display: flex;
                                flex-wrap: wrap;
                                align-items: center;
                                gap: 12px;">

                        <label for="orderStatusFilter">

                            Filter by status:

                        </label>

                        <select id="orderStatusFilter"
                                class="form-control"
                                style="min-width: 180px;">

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

                </div>

            </div>

            <!-- Orders List -->

            <div id="ordersList">

                <?php foreach ($orders as $order): ?>

                    <?php

                    $orderNumber = 'BDR-' . str_pad(
                        (string) $order['id'],
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                    $orderStatus = $order['status']
                        ?? 'unknown';

                    $paymentStatus = $order['payment_status']
                        ?? 'unknown';

                    ?>

                    <article class="card order-card"
                             data-status="<?= e($orderStatus) ?>"
                             style="padding: 28px;
                                    margin-bottom: 20px;">

                        <!-- Order Header -->

                        <div style="display: flex;
                                    justify-content: space-between;
                                    align-items: center;
                                    flex-wrap: wrap;
                                    gap: 16px;
                                    border-bottom: 1px solid var(--line);
                                    padding-bottom: 20px;
                                    margin-bottom: 24px;">

                            <div>

                                <p class="text-muted">

                                    Order Number

                                </p>

                                <h2 class="text-primary">

                                    <?= e($orderNumber) ?>

                                </h2>

                            </div>

                            <span style="padding: 8px 14px;
                                         border: 1px solid currentColor;
                                         border-radius: 30px;
                                         font-size: 13px;
                                         font-weight: 600;
                                         color: <?= e(
                                             $orderColors[$orderStatus]
                                             ?? 'var(--muted)'
                                         ) ?>;">

                                <?= e(ucfirst($orderStatus)) ?>

                            </span>

                        </div>

                        <!-- Order Information -->

                        <div style="display: grid;
                                    grid-template-columns: repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                                    gap: 24px;">

                            <div>

                                <p class="text-muted">

                                    Order Date

                                </p>

                                <strong>

                                    <?= e(date(
                                        'd M Y',
                                        strtotime($order['created_at'])
                                    )) ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">

                                    Total Items

                                </p>

                                <strong>

                                    <?= (int) $order['total_items'] ?>

                                    item(s)

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">

                                    Payment Method

                                </p>

                                <strong>

                                    <?= e(
                                        $paymentMethods[
                                            $order['payment_method']
                                        ] ?? 'Not available'
                                    ) ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">

                                    Payment Status

                                </p>

                                <strong style="color: <?= e(
                                    $paymentColors[$paymentStatus]
                                    ?? 'var(--muted)'
                                ) ?>;">

                                    <?= e(ucfirst($paymentStatus)) ?>

                                </strong>

                            </div>

                        </div>

                        <!-- Order Total -->

                        <div style="display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                    flex-wrap: wrap;
                                    gap: 20px;
                                    border-top: 1px solid var(--line);
                                    margin-top: 24px;
                                    padding-top: 24px;">

                            <div>

                                <p class="text-muted">

                                    Order Total

                                </p>

                                <h2 class="text-primary">

                                    <?= money($order['total']) ?>

                                </h2>

                            </div>

                            <div style="display: flex;
                                        flex-wrap: wrap;
                                        gap: 12px;">

                                <a href="index.php?page=order&id=<?= (int) $order['id'] ?>"
                                   class="btn btn-primary">

                                    View Order Details

                                </a>

                                <a href="index.php?page=order&id=<?= (int) $order['id'] ?>#shipment-tracking"
                                   class="btn btn-outline">

                                    Track Order

                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- No Matching Orders -->

            <div id="noMatchingOrders"
                 class="card"
                 style="display: none;
                        padding: 50px 24px;
                        text-align: center;">

                <h2>No matching orders</h2>

                <p class="text-muted">

                    There are no orders with
                    the selected status.

                </p>

            </div>

        <?php endif; ?>

    </div>

</main>

<!-- Order Filtering -->

<script>

    const statusFilter =
        document.getElementById('orderStatusFilter');

    if (statusFilter) {

        const orderCards =
            document.querySelectorAll('.order-card');

        const noMatchingOrders =
            document.getElementById('noMatchingOrders');

        function filterOrders() {

            const selectedStatus = statusFilter.value;

            let visibleOrders = 0;

            orderCards.forEach(function (card) {

                const matches =
                    selectedStatus === 'all'
                    || card.dataset.status === selectedStatus;

                card.style.display =
                    matches ? '' : 'none';

                if (matches) {

                    visibleOrders++;
                }
            });

            noMatchingOrders.style.display =
                visibleOrders === 0
                    ? 'block'
                    : 'none';
        }

        statusFilter.addEventListener(
            'change',
            filterOrders
        );

        filterOrders();
    }

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
