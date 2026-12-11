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

$shippingSteps = [
    'pending' => 'Order Received',
    'packed' => 'Packed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered'
];

$orderStatus = $order['status'] ?? 'unknown';

$paymentStatus = $order['payment_status'] ?? 'unknown';

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    PURCHASE DETAILS
                </span>

                <h2>Order <?= e($orderNumber) ?></h2>

                <p>
                    Review your order information,
                    payment and shipment status.
                </p>

            </div>

            <a href="index.php?page=orders"
               class="btn btn-outline">

                Back to My Orders

            </a>

        </div>

        <!-- Order Overview -->

        <section class="card"
                 style="padding: 28px;
                        margin-bottom: 24px;">

            <h2 style="margin-bottom: 24px;">

                Order Overview

            </h2>

            <div style="display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                        gap: 24px;">

                <div>

                    <p class="text-muted">
                        Order Number
                    </p>

                    <strong class="text-primary">

                        <?= e($orderNumber) ?>

                    </strong>

                </div>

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

                    <strong style="color: <?= e(
                        $orderColors[$orderStatus]
                        ?? 'var(--muted)'
                    ) ?>;">

                        <?= e(ucfirst($orderStatus)) ?>

                    </strong>

                </div>

                <div>

                    <p class="text-muted">
                        Total Items
                    </p>

                    <strong>

                        <?= (int) $totals['total_items'] ?>

                    </strong>

                </div>

                <div>

                    <p class="text-muted">
                        Order Total
                    </p>

                    <h3 class="text-primary">

                        <?= money($order['total']) ?>

                    </h3>

                </div>

            </div>

        </section>

        <!-- Main Order Layout -->

        <div style="display: flex;
                    flex-wrap: wrap;
                    align-items: flex-start;
                    gap: 24px;">

            <!-- Order Products -->

            <div style="flex: 1 1 600px;
                        min-width: 0;">

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Purchased Products

                    </h2>

                    <?php foreach ($items as $item): ?>

                        <article style="display: flex;
                                        align-items: flex-start;
                                        flex-wrap: wrap;
                                        gap: 20px;
                                        padding-bottom: 24px;
                                        margin-bottom: 24px;
                                        border-bottom: 1px solid var(--line);">

                            <a href="index.php?page=product&id=<?= (int) $item['product_id'] ?>"
                               style="width: 100px;
                                      height: 100px;
                                      background: var(--surface-2);
                                      border-radius: 12px;
                                      display: flex;
                                      align-items: center;
                                      justify-content: center;
                                      font-size: 42px;
 overflow: hidden;">

                                <?= bidora_product_thumb($item['product_id'], $item['title']) ?>

                            </a>

                            <div style="flex: 1;
                                        min-width: 160px;">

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

                                    Condition:
                                    <?= e($item['condition_name']) ?>

                                </p>

                                <p>

                                    Quantity:
                                    <?= (int) $item['quantity'] ?>

                                </p>

                                <p>

                                    Unit Price:
                                    <?= money($item['unit_price']) ?>

                                </p>

                                <?php if (!empty($item['auction_id'])): ?>

                                    <p class="text-primary">

                                        Auction Purchase

                                    </p>

                                <?php endif; ?>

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

                </section>

                <!-- Shipment Tracking -->

                <section class="card"
                         id="shipment-tracking"
                         style="padding: 28px;
                                margin-bottom: 24px;
                                scroll-margin-top: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Shipment Tracking

                    </h2>

                    <p class="text-muted"
                       style="margin-bottom: 24px;">

                        Track the delivery progress
                        of each purchased product.

                    </p>

                    <?php foreach ($items as $item): ?>

                        <?php

                        $shippingStatus =
                            $item['shipping_status']
                            ?? 'unknown';

                        $steps = $shippingSteps;

                        if ($item['shipping_method'] === 'pickup') {

                            $steps['shipped'] =
                                'Ready for Pickup';

                            $steps['delivered'] =
                                'Collected';
                        }

                        $stepKeys = array_keys($steps);

                        $currentStep = array_search(
                            $shippingStatus,
                            $stepKeys,
                            true
                        );

                        ?>

                        <article style="border: 1px solid var(--line);
                                        border-radius: 12px;
                                        padding: 24px;
                                        margin-bottom: 20px;">

                            <h3 style="margin-bottom: 8px;">

                                <?= e($item['title']) ?>

                            </h3>

                            <p class="text-muted">

                                Seller:
                                <?= e($item['store_name']) ?>

                            </p>

                            <div style="display: grid;
                                        grid-template-columns: repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                                        gap: 20px;
                                        margin: 24px 0;">

                                <div>

                                    <p class="text-muted">
                                        Shipping Method
                                    </p>

                                    <strong>

                                        <?= e(
                                            $shippingMethods[
                                                $item['shipping_method']
                                            ] ?? 'Not available'
                                        ) ?>

                                    </strong>

                                </div>

                                <div>

                                    <p class="text-muted">
                                        Tracking Code
                                    </p>

                                    <strong style="overflow-wrap: anywhere;">

                                        <?= e(
                                            $item['tracking_code']
                                            ?? 'Not assigned'
                                        ) ?>

                                    </strong>

                                </div>

                                <div>

                                    <p class="text-muted">
                                        Current Status
                                    </p>

                                    <strong class="text-primary">

                                        <?= e(
                                            $steps[$shippingStatus]
                                            ?? ucfirst($shippingStatus)
                                        ) ?>

                                    </strong>

                                </div>

                            </div>

                            <?php if ($shippingStatus === 'cancelled'): ?>

                                <div style="background: var(--bad-soft);
                                            color: var(--bad);
                                            padding: 16px;
                                            border-radius: 10px;">

                                    This shipment has been cancelled.

                                </div>

                            <?php elseif ($currentStep !== false): ?>

                                <!-- Shipment Progress -->

                                <div style="margin: 28px 0;">

                                    <?php foreach ($steps as $key => $label): ?>

                                        <?php

                                        $stepIndex = array_search(
                                            $key,
                                            $stepKeys,
                                            true
                                        );

                                        $completed =
                                            $stepIndex < $currentStep;

                                        $current =
                                            $stepIndex === $currentStep;

                                        $active =
                                            $completed || $current;

                                        ?>

                                        <div style="display: flex;
                                                    align-items: center;
                                                    gap: 16px;
                                                    margin-bottom: 20px;">

                                            <div style="width: 38px;
                                                        height: 38px;
                                                        flex-shrink: 0;
                                                        border-radius: 50%;
                                                        display: flex;
                                                        align-items: center;
                                                        justify-content: center;
                                                        font-weight: 700;
                                                        background: <?= $active
                                                            ? 'var(--ok-soft)'
                                                            : 'var(--surface-2)' ?>;
                                                        color: <?= $active
                                                            ? 'var(--ok)'
                                                            : 'var(--muted)' ?>;">

                                                <?= $completed
                                                    ? '✓'
                                                    : $stepIndex + 1 ?>

                                            </div>

                                            <div>

                                                <strong style="color: <?= $active
                                                    ? 'var(--ok)'
                                                    : 'var(--muted)' ?>;">

                                                    <?= e($label) ?>

                                                </strong>

                                                <?php if ($current): ?>

                                                    <p class="text-muted"
                                                       style="font-size: 13px;">

                                                        Current status

                                                    </p>

                                                <?php elseif ($completed): ?>

                                                    <p class="text-muted"
                                                       style="font-size: 13px;">

                                                        Completed

                                                    </p>

                                                <?php else: ?>

                                                    <p class="text-muted"
                                                       style="font-size: 13px;">

                                                        Upcoming

                                                    </p>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <p class="text-muted">

                                    Shipment tracking is not yet available.

                                </p>

                            <?php endif; ?>

                            <?php if (!empty(
                                $item['shipping_updated_at']
                            )): ?>

                                <p class="text-muted"
                                   style="font-size: 13px;">

                                    Last updated:

                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime(
                                            $item['shipping_updated_at']
                                        )
                                    )) ?>

                                </p>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                    <div style="background: var(--violet-soft);
                                color: var(--violet);
                                padding: 16px;
                                border-radius: 10px;">

                        Shipment tracking is simulated
                        within Bidora Marketplace.

                    </div>

                </section>

                <!-- Delivery Information -->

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

            </div>

            <!-- Sidebar -->

            <aside style="flex: 1 1 300px;
                          min-width: 0;">

                <!-- Payment Information -->

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Payment Information

                    </h2>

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

                    <div style="margin-top: 20px;">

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

                    <div style="margin-top: 20px;">

                        <p class="text-muted">
                            Payment Amount
                        </p>

                        <h3>

                            <?= isset($order['payment_amount'])
                                ? money($order['payment_amount'])
                                : 'Not available' ?>

                        </h3>

                    </div>

                    <div style="background: var(--surface-2);
                                padding: 16px;
                                border-radius: 10px;
                                margin-top: 24px;">

                        <?php if ($paymentStatus === 'paid'): ?>

                            The simulated payment
                            has been completed.

                        <?php elseif ($paymentStatus === 'failed'): ?>

                            The simulated payment failed.

                        <?php elseif ($paymentStatus === 'refunded'): ?>

                            The payment has been refunded
                            in the simulation.

                        <?php elseif (
                            $paymentStatus === 'pending'
                            && $order['payment_method'] === 'cash_on_delivery'
                        ): ?>

                            Payment is pending
                            until order collection.

                        <?php else: ?>

                            Payment status is shown above.

                        <?php endif; ?>

                    </div>

                </section>

                <!-- Order Summary -->

                <section class="card"
                         style="padding: 28px;">

                    <h2 style="margin-bottom: 24px;">

                        Order Summary

                    </h2>

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                margin-bottom: 16px;">

                        <span class="text-muted">

                            Subtotal

                        </span>

                        <strong>

                            <?= money($totals['subtotal']) ?>

                        </strong>

                    </div>

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                margin-bottom: 24px;">

                        <span class="text-muted">

                            Shipping

                        </span>

                        <strong>

                            <?= money($totals['shipping']) ?>

                        </strong>

                    </div>

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                border-top: 1px solid var(--line);
                                padding-top: 20px;">

                        <h3>Total</h3>

                        <h3 class="text-primary">

                            <?= money($totals['total']) ?>

                        </h3>

                    </div>

                    <a href="index.php?page=orders"
                       class="btn btn-outline"
                       style="width: 100%;
                              margin-top: 24px;">

                        Back to My Orders

                    </a>

                    <a href="index.php?page=products"
                       class="btn btn-primary"
                       style="width: 100%;
                              margin-top: 12px;">

                        Continue Shopping

                    </a>

                </section>

            </aside>

        </div>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
