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
    (string) $sale['order_id'],
    6,
    '0',
    STR_PAD_LEFT
);

$isPickup =
    $sale['shipping_method'] === 'pickup';

$orderStatus =
    $sale['order_status'] ?? 'unknown';

$paymentStatus =
    $sale['payment_status'] ?? 'unknown';

$shippingStatus =
    $sale['shipping_status'] ?? 'unknown';

$statusColors = [
    'pending' => 'var(--amber-ink)',
    'confirmed' => 'var(--violet)',
    'completed' => 'var(--ok)',
    'packed' => 'var(--violet)',
    'shipped' => 'var(--violet-deep)',
    'delivered' => 'var(--ok)',
    'paid' => 'var(--ok)',
    'cancelled' => 'var(--bad)',
    'failed' => 'var(--bad)',
    'refunded' => 'var(--muted)'
];

$shippingLabels = [
    'pending' => 'Order Received',
    'packed' => 'Packed',
    'shipped' => $isPickup
        ? 'Ready for Pickup'
        : 'Shipped',
    'delivered' => $isPickup
        ? 'Collected'
        : 'Delivered',
    'cancelled' => 'Cancelled'
];

$actionLabels = [
    'packed' => 'Mark as Packed',
    'shipped' => $isPickup
        ? 'Mark as Ready for Pickup'
        : 'Mark as Shipped',
    'delivered' => $isPickup
        ? 'Confirm Collection'
        : 'Confirm Delivery'
];

$actionDescriptions = [
    'packed' =>
        'Confirm that the product has been prepared and packed.',
    'shipped' => $isPickup
        ? 'Confirm that the product is ready for customer pickup.'
        : 'Confirm that the product has been dispatched.',
    'delivered' => $isPickup
        ? 'Confirm that the customer has collected the product.'
        : 'Confirm that the product has been delivered to the buyer.'
];

$shippingSteps = [
    'pending',
    'packed',
    'shipped',
    'delivered'
];

$currentStep = array_search(
    $shippingStatus,
    $shippingSteps,
    true
);

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    SELLER CENTER
                </span>

                <h2>Sale Details</h2>

                <p>
                    View order information and manage
                    shipment progress.
                </p>

            </div>

            <a href="index.php?page=sales"
               class="btn btn-outline">

                Back to My Sales

            </a>

        </div>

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

        <!-- Order Overview -->

        <section class="card"
                 style="padding: 28px;
                        margin-bottom: 24px;">

            <div style="display: flex;
                        justify-content: space-between;
                        align-items: center;
                        flex-wrap: wrap;
                        gap: 20px;">

                <div>

                    <p class="text-muted">

                        Order Number

                    </p>

                    <h1 class="text-primary"
                        style="margin: 8px 0;">

                        <?= e($orderNumber) ?>

                    </h1>

                    <p class="text-muted">

                        Placed on

                        <?= e(date(
                            'd M Y, h:i A',
                            strtotime($sale['created_at'])
                        )) ?>

                    </p>

                </div>

                <div>

                    <p class="text-muted">

                        Order Status

                    </p>

                    <strong style="display: inline-block;
                                   padding: 8px 16px;
                                   border: 1px solid currentColor;
                                   border-radius: 24px;
                                   margin-top: 8px;
                                   color: <?= e(
                                       $statusColors[$orderStatus]
                                       ?? 'var(--muted)'
                                   ) ?>;">

                        <?= e(ucfirst($orderStatus)) ?>

                    </strong>

                </div>

            </div>

        </section>

        <!-- Main Layout -->

        <div style="display: flex;
                    flex-wrap: wrap;
                    align-items: flex-start;
                    gap: 24px;">

            <!-- Main Content -->

            <div style="flex: 1 1 650px;
                        min-width: 0;">

                <!-- Product Information -->

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Product Information

                    </h2>

                    <div style="display: flex;
                                flex-wrap: wrap;
                                align-items: center;
                                gap: 24px;">

                        <a href="index.php?page=product&id=<?= (int) $sale['product_id'] ?>"
                           style="width: 120px;
                                  height: 120px;
                                  background: var(--surface-2);
                                  border-radius: 12px;
                                  display: flex;
                                  align-items: center;
                                  justify-content: center;
                                  font-size: 54px;
 overflow: hidden;">

                            <?= bidora_product_thumb($sale['product_id'], $sale['title']) ?>

                        </a>

                        <div style="flex: 1 1 200px;
                                    min-width: 0;">

                            <h3 style="margin-bottom: 12px;
                                       overflow-wrap: anywhere;">

                                <?= e($sale['title']) ?>

                            </h3>

                            <p class="text-muted">

                                Store:
                                <?= e($store['name']) ?>

                            </p>

                            <p>

                                Current Condition:
                                <?= e($sale['condition_name']) ?>

                            </p>

                            <p>

                                Quantity:
                                <?= (int) $sale['quantity'] ?>

                            </p>

                            <p>

                                Unit Price:
                                <?= money($sale['unit_price']) ?>

                            </p>

                            <p>

                                Listing Type:

                                <?= !empty($sale['auction_id'])
                                    ? 'Auction'
                                    : 'Fixed Price' ?>

                            </p>

                        </div>

                    </div>

                </section>

                <!-- Buyer Information -->

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Buyer Information

                    </h2>

                    <div style="display: flex;
                                align-items: center;
                                gap: 16px;
                                margin-bottom: 24px;">

                        <div style="width: 60px;
                                    height: 60px;
                                    background: var(--violet-soft);
                                    border-radius: 50%;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    font-size: 28px;">

                            👤

                        </div>

                        <div>

                            <p class="text-muted">

                                Buyer Name

                            </p>

                            <h3>

                                <?= e($sale['buyer_name']) ?>

                            </h3>

                        </div>

                    </div>

                    <h3 style="margin-bottom: 12px;">

                        <?= $isPickup
                            ? 'Pickup & Contact Information'
                            : 'Delivery & Contact Information' ?>

                    </h3>

                    <div style="background: var(--surface-2);
                                border: 1px solid var(--line);
                                border-radius: 10px;
                                padding: 20px;
                                white-space: pre-wrap;
                                overflow-wrap: anywhere;"><?= e(
                        $sale['shipping_address']
                        ?? 'Not available'
                    ) ?></div>

                    <p class="text-muted"
                       style="font-size: 13px;
                              margin-top: 16px;">

                        Use this information only to
                        fulfill the customer's order.

                    </p>

                </section>

                <!-- Shipment Information -->

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Shipment Information

                    </h2>

                    <div style="display: grid;
                                grid-template-columns:
                                    repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                                gap: 24px;">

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

                                <?= e(
                                    $shippingLabels[$shippingStatus]
                                    ?? ucfirst($shippingStatus)
                                ) ?>

                            </strong>

                        </div>

                        <div>

                            <p class="text-muted">

                                Last Updated

                            </p>

                            <strong>

                                <?= !empty($sale['updated_at'])
                                    ? e(date(
                                        'd M Y, h:i A',
                                        strtotime($sale['updated_at'])
                                    ))
                                    : 'Not available' ?>

                            </strong>

                        </div>

                    </div>

                    <!-- Tracking Code -->

                    <div style="background: var(--surface-2);
                                padding: 20px;
                                border-radius: 12px;
                                margin-top: 24px;">

                        <p class="text-muted">

                            Tracking Code

                        </p>

                        <div style="display: flex;
                                    justify-content: space-between;
                                    align-items: center;
                                    flex-wrap: wrap;
                                    gap: 12px;
                                    margin-top: 12px;">

                            <strong id="trackingCode"
                                    style="overflow-wrap: anywhere;">

                                <?= e(
                                    $sale['tracking_code']
                                    ?? 'Not assigned'
                                ) ?>

                            </strong>

                            <?php if (!empty($sale['tracking_code'])): ?>

                                <button type="button"
                                        id="copyTracking"
                                        class="btn btn-outline">

                                    Copy

                                </button>

                            <?php endif; ?>

                        </div>

                        <p id="copyMessage"
                           role="status"
                           aria-live="polite"
                           style="margin-top: 8px;
                                  color: var(--ok);
                                  font-size: 13px;">
                        </p>

                    </div>

                </section>

                <!-- Shipment Timeline -->

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Shipment Progress

                    </h2>

                    <?php if (
                        $shippingStatus === 'cancelled'
                        || $orderStatus === 'cancelled'
                    ): ?>

                        <div style="background: var(--bad-soft);
                                    color: var(--bad);
                                    padding: 20px;
                                    border-radius: 10px;">

                            This order or shipment
                            has been cancelled.

                        </div>

                    <?php elseif ($currentStep === false): ?>

                        <p class="text-muted">

                            Shipment tracking is not available.

                        </p>

                    <?php else: ?>

                        <div style="display: grid;
                                    grid-template-columns:
                                        repeat(auto-fit, minmax(min(130px, 100%), 1fr));
                                    gap: 16px;">

                            <?php foreach (
                                $shippingSteps as $index => $step
                            ): ?>

                                <?php

                                $completed =
                                    $index < $currentStep
                                    || (
                                        $shippingStatus === 'delivered'
                                        && $index === $currentStep
                                    );

                                $current =
                                    $index === $currentStep
                                    && !$completed;

                                $circleBackground =
                                    $completed
                                        ? 'var(--ok)'
                                        : (
                                            $current
                                                ? 'var(--violet)'
                                                : 'var(--line)'
                                        );

                                $circleColor =
                                    ($completed || $current)
                                        ? '#FFFFFF'
                                        : 'var(--muted)';

                                ?>

                                <div style="text-align: center;
                                            padding: 16px 8px;">

                                    <div style="width: 48px;
                                                height: 48px;
                                                border-radius: 50%;
                                                margin: 0 auto 12px;
                                                display: flex;
                                                align-items: center;
                                                justify-content: center;
                                                font-size: 18px;
                                                font-weight: 700;
                                                background: <?= e($circleBackground) ?>;
                                                color: <?= e($circleColor) ?>;">

                                        <?= $completed
                                            ? '✓'
                                            : $index + 1 ?>

                                    </div>

                                    <strong>

                                        <?= e(
                                            $shippingLabels[$step]
                                        ) ?>

                                    </strong>

                                    <p class="text-muted"
                                       style="font-size: 12px;
                                              margin-top: 8px;">

                                        <?= $completed
                                            ? 'Completed'
                                            : (
                                                $current
                                                    ? 'Current Status'
                                                    : 'Waiting'
                                            ) ?>

                                    </p>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- Manage Shipment -->

                <section class="card"
                         style="padding: 28px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 12px;">

                        Manage Shipment

                    </h2>

                    <?php if (
                        !empty($nextStatus)
                        && !empty($sale['shipment_id'])
                        && isset($actionLabels[$nextStatus])
                    ): ?>

                        <p class="text-muted"
                           style="margin-bottom: 24px;">

                            Update the shipment status
                            as you fulfill the order.

                        </p>

                        <div style="background: var(--violet-soft);
                                    color: var(--violet-deep);
                                    padding: 20px;
                                    border-radius: 12px;
                                    margin-bottom: 24px;">

                            <p>Next Step</p>

                            <h3 style="margin: 10px 0;">

                                <?= e(
                                    $shippingLabels[$nextStatus]
                                ) ?>

                            </h3>

                            <p>

                                <?= e(
                                    $actionDescriptions[$nextStatus]
                                ) ?>

                            </p>

                        </div>

                        <?php if (
                            $nextStatus === 'delivered'
                            && $sale['payment_method']
                                === 'cash_on_delivery'
                        ): ?>

                            <div style="background: var(--amber-soft);
                                        color: var(--amber-ink);
                                        padding: 18px;
                                        border-radius: 10px;
                                        margin-bottom: 24px;">

                                <strong>

                                    Cash on Delivery

                                </strong>

                                <p style="margin-top: 8px;">

                                    Confirm this delivery only after
                                    the product has been delivered
                                    or collected and its required
                                    simulated cash payment has
                                    been received.

                                    The order payment will be marked
                                    as paid once all order items
                                    have been delivered.

                                </p>

                            </div>

                        <?php endif; ?>

                        <form action="index.php?page=update_shipment"
                              method="POST"
                              id="shipmentForm"
                              data-action="<?= e(
                                  $actionLabels[$nextStatus]
                              ) ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <input type="hidden"
                                   name="order_item_id"
                                   value="<?= (int) $sale['id'] ?>">

                            <input type="hidden"
                                   name="status"
                                   value="<?= e($nextStatus) ?>">

                            <button type="submit"
                                    id="shipmentButton"
                                    class="btn btn-primary"
                                    style="width: 100%;
                                           min-height: 48px;">

                                <?= e(
                                    $actionLabels[$nextStatus]
                                ) ?>

                            </button>

                        </form>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  margin-top: 16px;">

                            Shipment progress can only be updated
                            in the correct sequence.

                        </p>

                    <?php elseif (
                        $shippingStatus === 'delivered'
                    ): ?>

                        <div style="background: var(--ok-soft);
                                    color: var(--ok);
                                    border-radius: 12px;
                                    padding: 24px;
                                    text-align: center;">

                            <div style="font-size: 40px;
                                        margin-bottom: 12px;">

                                ✓

                            </div>

                            <h3>

                                <?= $isPickup
                                    ? 'Collection Completed'
                                    : 'Shipment Delivered' ?>

                            </h3>

                            <p style="margin-top: 12px;">

                                This shipment has been completed.
                                No further shipment updates
                                are required.

                            </p>

                        </div>

                    <?php else: ?>

                        <div style="background: var(--surface-2);
                                    color: var(--muted);
                                    padding: 20px;
                                    border-radius: 10px;">

                            No shipment actions are currently
                            available for this sale.

                        </div>

                    <?php endif; ?>

                </section>

            </div>

            <!-- Sidebar -->

            <aside style="flex: 1 1 300px;
                          min-width: 0;">

                <!-- Payment Information -->

                <section class="card"
                         style="padding: 24px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Payment Information

                    </h2>

                    <div style="margin-bottom: 20px;">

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

                    <div style="margin-bottom: 24px;">

                        <p class="text-muted">

                            Order Payment Status

                        </p>

                        <strong style="color: <?= e(
                            $statusColors[$paymentStatus]
                            ?? 'var(--muted)'
                        ) ?>;">

                            <?= e(ucfirst($paymentStatus)) ?>

                        </strong>

                    </div>

                    <?php if ($paymentStatus === 'paid'): ?>

                        <div style="background: var(--ok-soft);
                                    color: var(--ok);
                                    padding: 16px;
                                    border-radius: 10px;">

                            The order payment has been
                            marked as paid.

                        </div>

                    <?php elseif (
                        $paymentStatus === 'pending'
                        && $sale['payment_method']
                            === 'cash_on_delivery'
                    ): ?>

                        <div style="background: var(--amber-soft);
                                    color: var(--amber-ink);
                                    padding: 16px;
                                    border-radius: 10px;">

                            Cash payment is pending until
                            all order items are delivered.

                        </div>

                    <?php endif; ?>

                </section>

                <!-- Sale Summary -->

                <section class="card"
                         style="padding: 24px;
                                margin-bottom: 24px;">

                    <h2 style="margin-bottom: 24px;">

                        Sale Summary

                    </h2>

                    <div style="display: flex;
                                justify-content: space-between;
                                flex-wrap: wrap;
                                gap: 12px;
                                margin-bottom: 16px;">

                        <span class="text-muted">

                            Unit Price

                        </span>

                        <strong>

                            <?= money($sale['unit_price']) ?>

                        </strong>

                    </div>

                    <div style="display: flex;
                                justify-content: space-between;
                                margin-bottom: 16px;">

                        <span class="text-muted">

                            Quantity

                        </span>

                        <strong>

                            <?= (int) $sale['quantity'] ?>

                        </strong>

                    </div>

                    <div style="display: flex;
                                justify-content: space-between;
                                flex-wrap: wrap;
                                gap: 12px;
                                margin-bottom: 16px;">

                        <span class="text-muted">

                            Product Subtotal

                        </span>

                        <strong>

                            <?= money($sale['subtotal']) ?>

                        </strong>

                    </div>

                    <div style="display: flex;
                                justify-content: space-between;
                                flex-wrap: wrap;
                                gap: 12px;
                                margin-bottom: 20px;">

                        <span class="text-muted">

                            Shipping Total

                        </span>

                        <strong>

                            <?= money($sale['shipping_total']) ?>

                        </strong>

                    </div>

                    <div style="border-top: 1px solid var(--line);
                                padding-top: 20px;">

                        <p class="text-muted">

                            Sale Total

                        </p>

                        <h2 class="text-primary"
                            style="font-size: 30px;
                                   margin-top: 8px;">

                            <?= money($sale['sale_total']) ?>

                        </h2>

                    </div>

                    <div style="background: var(--surface-2);
                                padding: 16px;
                                border-radius: 10px;
                                margin-top: 20px;">

                        <p class="text-muted">

                            Product Revenue

                        </p>

                        <h3>

                            <?= money($sale['subtotal']) ?>

                        </h3>

                        <p class="text-muted"
                           style="font-size: 12px;
                                  margin-top: 8px;">

                            Excluding shipping costs.
                            This is not net profit.

                        </p>

                    </div>

                </section>

                <!-- Quick Actions -->

                <section class="card"
                         style="padding: 24px;">

                    <h3 style="margin-bottom: 20px;">

                        Quick Actions

                    </h3>

                    <a href="index.php?page=sales"
                       class="btn btn-primary"
                       style="width: 100%;
                              display: flex;
                              justify-content: center;">

                        My Sales

                    </a>

                    <a href="index.php?page=listings"
                       class="btn btn-outline"
                       style="width: 100%;
                              display: flex;
                              justify-content: center;
                              margin-top: 12px;">

                        Manage Listings

                    </a>

                    <a href="index.php?page=product&id=<?= (int) $sale['product_id'] ?>"
                       class="btn btn-outline"
                       style="width: 100%;
                              display: flex;
                              justify-content: center;
                              margin-top: 12px;">

                        View Product

                    </a>

                </section>

            </aside>

        </div>

        <p class="text-muted"
           style="text-align: center;
                  font-size: 13px;
                  margin: 30px 0;">

            Bidora is a demonstration marketplace.
            All payment and shipping operations are simulated.

        </p>

    </div>

</main>

<script>

(function () {

    'use strict';

    const copyButton =
        document.getElementById('copyTracking');

    const trackingCode =
        document.getElementById('trackingCode');

    const copyMessage =
        document.getElementById('copyMessage');

    const shipmentForm =
        document.getElementById('shipmentForm');

    const shipmentButton =
        document.getElementById('shipmentButton');

    // Copy tracking code

    if (copyButton && trackingCode) {

        copyButton.addEventListener(
            'click',
            async function () {

                const text =
                    trackingCode.textContent.trim();

                try {

                    await navigator.clipboard.writeText(
                        text
                    );

                    copyMessage.textContent =
                        'Tracking code copied.';

                    copyButton.textContent =
                        'Copied!';

                    setTimeout(function () {

                        copyButton.textContent =
                            'Copy';

                        copyMessage.textContent =
                            '';

                    }, 2000);

                } catch (error) {

                    copyMessage.textContent =
                        'Unable to copy automatically. Please select and copy the tracking code.';
                }
            }
        );
    }

    // Confirm shipment update

    if (shipmentForm && shipmentButton) {

        shipmentForm.addEventListener(
            'submit',
            function (event) {

                const action =
                    shipmentForm.dataset.action;

                const confirmed = window.confirm(

                    action
                    + '?\n\n'
                    + 'Please confirm that the shipment '
                    + 'has reached this stage.'
                );

                if (!confirmed) {

                    event.preventDefault();

                    return;
                }

                shipmentButton.disabled = true;

                shipmentButton.textContent =
                    'Updating Shipment...';
            }
        );
    }

})();

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
