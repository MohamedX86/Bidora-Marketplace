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
                    COMPLETE YOUR PURCHASE
                </span>

                <h2>Checkout</h2>

                <p>
                    Enter your delivery information and
                    select your payment method.
                </p>

            </div>

            <a href="index.php?page=cart"
               class="btn btn-outline">

                Back to Cart

            </a>

        </div>

        <!-- Checkout Steps -->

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

            <strong class="text-primary">
                2. Checkout
            </strong>

            <span class="text-muted">
                3. Order Confirmation
            </span>

        </div>

        <!-- Validation Errors -->

        <?php if (!empty($errors)): ?>

            <div role="alert"
                 style="background: var(--bad-soft);
                        color: var(--bad);
                        padding: 20px;
                        border-radius: 12px;
                        margin-bottom: 24px;">

                <strong>Please fix the following:</strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li><?= e($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <!-- Checkout Form -->

        <form action="index.php?page=checkout<?= !empty($auctionId) ? '&amp;auction_id=' . (int)$auctionId : '' ?>"
              method="POST"
              id="checkoutForm">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <div style="display: flex;
                        flex-wrap: wrap;
                        align-items: flex-start;
                        gap: 24px;">

                <!-- Checkout Information -->

                <div style="flex: 1 1 600px;
                            min-width: 0;">

                    <!-- Contact Information -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            Contact Information

                        </h2>

                        <div style="display: grid;
                                    grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
                                    gap: 20px;">

                            <div>

                                <label for="full_name">
                                    Full Name
                                </label>

                                <input type="text"
                                       id="full_name"
                                       name="full_name"
                                       class="form-control"
                                       value="<?= e($fullName) ?>"
                                       minlength="3"
                                       maxlength="120"
                                       autocomplete="name"
                                       required>

                            </div>

                            <div>

                                <label for="phone">
                                    Phone Number
                                </label>

                                <input type="tel"
                                       id="phone"
                                       name="phone"
                                       class="form-control"
                                       value="<?= e($phone) ?>"
                                       placeholder="01XXXXXXXXX"
                                       maxlength="20"
                                       autocomplete="tel"
                                       required>

                            </div>

                        </div>

                    </section>

                    <!-- Shipping Method -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            Shipping Method

                        </h2>

                        <?php foreach ($shippingMethods as $key => $label): ?>

                            <label style="display: flex;
                                          align-items: center;
                                          gap: 14px;
                                          border: 1px solid var(--line);
                                          padding: 18px;
                                          border-radius: 10px;
                                          margin-bottom: 12px;
                                          cursor: pointer;">

                                <input type="radio"
                                       name="shipping_method"
                                       value="<?= e($key) ?>"
                                       <?= $selectedShipping === $key
                                           ? 'checked'
                                           : '' ?>
                                       required>

                                <div style="flex: 1;">

                                    <strong>

                                        <?= e($label) ?>

                                    </strong>

                                    <p class="text-muted"
                                       style="font-size: 13px;
                                              margin-top: 6px;">

                                        <?php if ($key === 'standard'): ?>

                                            Regular simulated delivery.

                                        <?php elseif ($key === 'express'): ?>

                                            Priority simulated delivery.

                                        <?php else: ?>

                                            Collect your items from the seller.

                                        <?php endif; ?>

                                    </p>

                                </div>

                                <strong class="text-primary">

                                    <?= (float) $shippingOptions[$key]['shipping'] === 0.0
                                        ? 'Free'
                                        : money($shippingOptions[$key]['shipping']) ?>

                                </strong>

                            </label>

                        <?php endforeach; ?>

                    </section>

                    <!-- Shipping Address -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            Delivery Information

                        </h2>

                        <div style="margin-bottom: 20px;">

                            <label for="city">
                                City
                            </label>

                            <input type="text"
                                   id="city"
                                   name="city"
                                   class="form-control"
                                   value="<?= e($city) ?>"
                                   placeholder="Enter your city"
                                   minlength="2"
                                   maxlength="100"
                                   autocomplete="address-level2"
                                   required>

                        </div>

                        <div id="addressGroup"
                             style="margin-bottom: 20px;">

                            <label for="address">
                                Full Shipping Address
                            </label>

                            <textarea id="address"
                                      name="address"
                                      class="form-control"
                                      rows="4"
                                      minlength="10"
                                      maxlength="500"
                                      autocomplete="street-address"
                                      placeholder="Street, building number, apartment and area"
                                      <?= $selectedShipping !== 'pickup'
                                          ? 'required'
                                          : '' ?>><?= e($address) ?></textarea>

                        </div>

                        <div>

                            <label for="notes">
                                Delivery Notes (Optional)
                            </label>

                            <textarea id="notes"
                                      name="notes"
                                      class="form-control"
                                      rows="3"
                                      maxlength="500"
                                      placeholder="Any additional instructions"><?= e($notes) ?></textarea>

                        </div>

                    </section>

                    <!-- Payment Method -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            Payment Method

                        </h2>

                        <?php foreach ($paymentMethods as $key => $label): ?>

                            <label style="display: flex;
                                          align-items: center;
                                          gap: 14px;
                                          border: 1px solid var(--line);
                                          padding: 18px;
                                          border-radius: 10px;
                                          margin-bottom: 12px;
                                          cursor: pointer;">

                                <input type="radio"
                                       name="payment_method"
                                       value="<?= e($key) ?>"
                                       <?= $paymentMethod === $key
                                           ? 'checked'
                                           : '' ?>
                                       required>

                                <div style="font-size: 28px;">

                                    <?php if ($key === 'cash_on_delivery'): ?>

                                        💵

                                    <?php elseif ($key === 'card_simulation'): ?>

                                        💳

                                    <?php else: ?>

                                        ðŸ“±

                                    <?php endif; ?>

                                </div>

                                <div style="flex: 1;">

                                    <strong>

                                        <?= e($label) ?>

                                    </strong>

                                    <p class="text-muted"
                                       style="font-size: 13px;
                                              margin-top: 6px;">

                                        <?php if ($key === 'cash_on_delivery'): ?>

                                            Payment recorded as pending
                                            until collection.

                                        <?php elseif ($key === 'card_simulation'): ?>

                                            Simulated card payment.
                                            No real card details required.

                                        <?php else: ?>

                                            Simulated digital wallet payment.

                                        <?php endif; ?>

                                    </p>

                                </div>

                            </label>

                        <?php endforeach; ?>

                        <div style="background: var(--violet-soft);
                                    color: var(--violet);
                                    padding: 16px;
                                    border-radius: 10px;
                                    margin-top: 20px;
                                    font-size: 14px;">

                            This is a demonstration marketplace.
                            No real payment will be collected.

                        </div>

                    </section>

                </div>

                <!-- Order Summary -->

                <aside class="card"
                       style="flex: 1 1 320px;
                              min-width: 0;
                              padding: 28px;">

                    <h2 style="margin-bottom: 24px;">

                        Order Summary

                    </h2>

                    <!-- Purchased Products -->

                    <?php foreach ($items as $item): ?>

                        <div style="display: flex;
                                    align-items: center;
                                    gap: 14px;
                                    padding-bottom: 18px;
                                    margin-bottom: 18px;
                                    border-bottom: 1px solid var(--line);">

                            <div style="width: 64px;
                                        height: 64px;
                                        flex-shrink: 0;
                                        border-radius: 10px;
                                        background: var(--surface-2);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        font-size: 28px;
 overflow: hidden;">

                                <?= bidora_product_thumb($item['product_id'], $item['title']) ?>

                            </div>

                            <div style="flex: 1;">

                                <strong>

                                    <?= e($item['title']) ?>

                                </strong>

                                <p class="text-muted"
                                   style="font-size: 13px;">

                                    <?= e($item['store_name']) ?>

                                </p>

                                <p class="text-muted"
                                   style="font-size: 13px;">

                                    Qty: <?= (int) $item['quantity'] ?>

                                </p>

                            </div>

                            <strong>

                                <?= money($item['subtotal']) ?>

                            </strong>

                        </div>

                    <?php endforeach; ?>

                    <!-- Subtotal -->

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                margin-bottom: 16px;">

                        <span class="text-muted">

                            Subtotal
                            (<?= (int) $totals['total_items'] ?> items)

                        </span>

                        <strong id="summarySubtotal">

                            <?= money($totals['subtotal']) ?>

                        </strong>

                    </div>

                    <!-- Shipping Cost -->

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                margin-bottom: 24px;">

                        <span class="text-muted">
                            Shipping
                        </span>

                        <strong id="summaryShipping">

                            <?= money($totals['shipping']) ?>

                        </strong>

                    </div>

                    <!-- Final Total -->

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                border-top: 1px solid var(--line);
                                padding-top: 20px;
                                margin-bottom: 24px;">

                        <h3>Total</h3>

                        <h3 class="text-primary"
                            id="summaryTotal"
                            aria-live="polite">

                            <?= money($totals['total']) ?>

                        </h3>

                    </div>

                    <!-- Place Order -->

                    <button type="submit"
                            id="placeOrderButton"
                            class="btn btn-primary"
                            style="width: 100%;">

                        Place Order

                    </button>

                    <p class="text-muted"
                       style="font-size: 13px;
                              text-align: center;
                              margin-top: 12px;">

                        Your order will be saved securely
                        in the marketplace database.

                    </p>

                    <a href="index.php?page=cart"
                       class="btn btn-outline"
                       style="width: 100%;
                              margin-top: 12px;">

                        Return to Cart

                    </a>

                </aside>

            </div>

        </form>

    </div>

</main>

<!-- Checkout JavaScript -->

<script>

    const shippingOptions = <?= json_encode(
        $shippingOptions,
        JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_THROW_ON_ERROR
    ) ?>;

    const shippingInputs =
        document.querySelectorAll(
            'input[name="shipping_method"]'
        );

    const addressGroup =
        document.getElementById('addressGroup');

    const addressInput =
        document.getElementById('address');

    const checkoutForm =
        document.getElementById('checkoutForm');

    const placeOrderButton =
        document.getElementById('placeOrderButton');

    function formatMoney(value) {

        return Number(value).toLocaleString(
            'en-US',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        ) + ' EGP';
    }

    function updateCheckoutSummary() {

        const selected = document.querySelector(
            'input[name="shipping_method"]:checked'
        );

        if (!selected) {
            return;
        }

        const method = selected.value;

        const totals = shippingOptions[method];

        if (!totals) {
            return;
        }

        document.getElementById(
            'summarySubtotal'
        ).textContent = formatMoney(totals.subtotal);

        document.getElementById(
            'summaryShipping'
        ).textContent = formatMoney(totals.shipping);

        document.getElementById(
            'summaryTotal'
        ).textContent = formatMoney(totals.total);

        if (method === 'pickup') {

            addressGroup.style.display = 'none';

            addressInput.required = false;

            addressInput.disabled = true;

        } else {

            addressGroup.style.display = 'block';

            addressInput.required = true;

            addressInput.disabled = false;
        }
    }

    shippingInputs.forEach(function (input) {

        input.addEventListener(
            'change',
            updateCheckoutSummary
        );
    });

    updateCheckoutSummary();

    checkoutForm.addEventListener(
        'submit',
        function () {

            placeOrderButton.disabled = true;

            placeOrderButton.textContent =
                'Processing Order...';
        }
    );

    window.addEventListener('pageshow', function () {

        placeOrderButton.disabled = false;

        placeOrderButton.textContent = 'Place Order';
    });

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
