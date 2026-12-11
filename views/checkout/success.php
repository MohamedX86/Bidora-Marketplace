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

$orderNumber = 'BDR-' . str_pad(
    (string) $order['id'],
    6,
    '0',
    STR_PAD_LEFT
);

$subtotal = 0;
$shipping = 0;
$totalItems = 0;

foreach ($items as $item) {

    $subtotal += (float) $item['subtotal'];

    $shipping += (float) $item['shipping_total'];

    $totalItems += (int) $item['quantity'];
}

$isCancelled = $order['status'] === 'cancelled';

?>

<main class="section">

    <div class="container">

        <div style="max-width: 900px; margin: 0 auto;">

            <!-- Checkout Progress -->

            <div class="card"
                 style="padding: 20px;
                        margin-bottom: 24px;
                        display: flex;
                        justify-content: space-around;
                        flex-wrap: wrap;
                        gap: 16px;">

                <strong style="color: var(--ok);">
                    ✓ Shopping Cart
                </strong>

                <strong style="color: var(--ok);">
                    ✓ Checkout
                </strong>

                <strong class="text-primary">
                    Order Confirmation
                </strong>

            </div>

            <!-- Confirmation Message -->

            <section class="card"
                     style="padding: 48px 24px;
                            text-align: center;
                            margin-bottom: 24px;">

                <div style="width: 90px;
                            height: 90px;
                            margin: 0 auto 24px;
                            border-radius: 50%;
                            background: <?= $isCancelled
                                ? 'var(--bad-soft)'
                                : 'var(--ok-soft)' ?>;
                            color: <?= $isCancelled
                                ? 'var(--bad)'
                                : 'var(--ok)' ?>;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 46px;">

                    <?= $isCancelled ? '×' : '✓' ?>

                </div>

                <span class="section-eyebrow">

                    <?= $isCancelled
                        ? 'ORDER UPDATE'
                        : 'THANK YOU FOR SHOPPING' ?>

                </span>

                <h1 style="font-size: 36px;
                           margin: 12px 0;">

                    <?= $isCancelled
                        ? 'Order Cancelled'
                        : 'Order Placed Successfully!' ?>

                </h1>

                <p class="text-muted">

                    <?php if ($isCancelled): ?>

                        This order has been cancelled.

                    <?php else: ?>

                        Your order has been received
                        and saved successfully.

                    <?php endif; ?>

                </p>

                <div style="background: var(--surface-2);
                            padding: 20px;
                            border-radius: 12px;
                            max-width: 360px;
                            margin: 24px auto 0;">

                    <p class="text-muted">
                        Order Number
                    </p>

                    <h2 class="text-primary">

                        <?= e($orderNumber) ?>

                    </h2>

                </div>

            </section>

            <!-- Order Information -->

            <section class="card"
                     style="padding: 28px;
                            margin-bottom: 24px;">

                <h2 style="margin-bottom: 24px;">

                    Order Information

                </h2>

                <div style="display: grid;
                            grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
                            gap: 24px;">

                    <div>

                        <p class="text-muted">
                            Order Date
                        </p>

                        <strong>

                            <?= e(date(
                                'd M Y, h:i A',
                                strtotime($order['created_at'])
                            )) ?>

                        </strong>

                    </div>

                    <div>

                        <p class="text-muted">
                            Order Status
                        </p>

                        <strong class="text-primary">

                            <?= e(ucfirst($order['status'])) ?>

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

                        <strong style="color: <?= 
                            $order['payment_status'] === 'paid'
                                ? 'var(--ok)'
                                : 'var(--muted)' ?>;">

                            <?= e(ucfirst(
                                $order['payment_status']
                                ?? 'unknown'
                            )) ?>

                        </strong>

                    </div>

                </div>

            </section>

            <!-- Purchased Items -->

            <section class="card"
                     style="padding: 28px;
                            margin-bottom: 24px;">

                <h2 style="margin-bottom: 24px;">

                    Purchased Items

                </h2>

                <?php foreach ($items as $item): ?>

                    <article style="display: flex;
                                    align-items: flex-start;
                                    flex-wrap: wrap;
                                    gap: 20px;
                                    padding-bottom: 24px;
                                    margin-bottom: 24px;
                                    border-bottom: 1px solid var(--line);">

                        <div style="width: 80px;
                                    height: 80px;
                                    background: var(--surface-2);
                                    border-radius: 12px;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    font-size: 34px;
 overflow: hidden;">

                            <?= bidora_product_thumb($item['product_id'], $item['title']) ?>

                        </div>

                        <div style="flex: 1;
                                    min-width: 180px;">

                            <a href="index.php?page=product&id=<?= (int) $item['product_id'] ?>">

                                <h3>

                                    <?= e($item['title']) ?>

                                </h3>

                            </a>

                            <p class="text-muted">

                                Sold by
                                <?= e($item['store_name']) ?>

                            </p>

                            <p class="text-muted">

                                Quantity:
                                <?= (int) $item['quantity'] ?>

                            </p>

                            <p class="text-muted">

                                Unit Price:
                                <?= money($item['unit_price']) ?>

                            </p>

                            <p class="text-muted">

                                Shipping Method:

                                <?= e(
                                    $shippingMethods[
                                        $item['shipping_method']
                                    ] ?? 'Not available'
                                ) ?>

                            </p>

                            <p>

                                <strong>
                                    Tracking Code:
                                </strong>

                                <?= e(
                                    $item['tracking_code']
                                    ?? 'Not assigned'
                                ) ?>

                            </p>

                            <p>

                                <strong>
                                    Shipping Status:
                                </strong>

                                <?= e(ucfirst(
                                    $item['shipping_status']
                                    ?? 'unknown'
                                )) ?>

                            </p>

                        </div>

                        <div>

                            <h3 class="text-primary">

                                <?= money($item['subtotal']) ?>

                            </h3>

                            <p class="text-muted">

                                Shipping:
                                <?= money($item['shipping_total']) ?>

                            </p>

                        </div>

                    </article>

                <?php endforeach; ?>

                <!-- Order Totals -->

                <div style="display: flex;
                            justify-content: space-between;
                            gap: 12px;
                            margin-bottom: 16px;">

                    <span class="text-muted">

                        Subtotal
                        (<?= $totalItems ?> items)

                    </span>

                    <strong>

                        <?= money($subtotal) ?>

                    </strong>

                </div>

                <div style="display: flex;
                            justify-content: space-between;
                            gap: 12px;
                            margin-bottom: 20px;">

                    <span class="text-muted">
                        Shipping
                    </span>

                    <strong>

                        <?= money($shipping) ?>

                    </strong>

                </div>

                <div style="display: flex;
                            justify-content: space-between;
                            gap: 12px;
                            padding-top: 20px;
                            border-top: 1px solid var(--line);">

                    <h2>Total</h2>

                    <h2 class="text-primary">

                        <?= money($order['total']) ?>

                    </h2>

                </div>

            </section>

            <!-- Shipping Information -->

            <section class="card"
                     style="padding: 28px;
                            margin-bottom: 24px;">

                <h2 style="margin-bottom: 20px;">

                    Delivery Information

                </h2>

                <p style="white-space: pre-wrap;
                          overflow-wrap: anywhere;"><?= e(
                    $order['shipping_address']
                ) ?></p>

            </section>

            <!-- Simulation Notice -->

            <div style="background: var(--violet-soft);
                        color: var(--violet);
                        padding: 18px;
                        border-radius: 12px;
                        margin-bottom: 24px;">

                This order is part of a demonstration
                marketplace. Payment and shipping
                are simulated.

            </div>

            <!-- Order Actions -->

            <div style="display: flex;
                        justify-content: center;
                        flex-wrap: wrap;
                        gap: 12px;
                        margin-bottom: 30px;">

                <a href="index.php?page=order&id=<?= (int) $order['id'] ?>"
                   class="btn btn-primary">

                    View Order Details

                </a>

                <a href="index.php?page=orders"
                   class="btn btn-outline">

                    My Orders

                </a>

                <a href="index.php?page=products"
                   class="btn btn-outline">

                    Continue Shopping

                </a>

            </div>

        </div>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
