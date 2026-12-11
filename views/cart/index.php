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

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    YOUR SHOPPING BAG
                </span>

                <h2>Shopping Cart</h2>

                <p>
                    Review your items before checkout.
                </p>

            </div>

            <a href="index.php?page=products"
               class="btn btn-outline">

                Continue Shopping

            </a>

        </div>

        <!-- Success Message -->

        <?php if (!empty($success)): ?>

            <div role="status"
                 style="background: var(--ok-soft);
                        color: var(--ok);
                        padding: 16px;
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
                        padding: 16px;
                        border-radius: 10px;
                        margin-bottom: 24px;">

                <?= e($error) ?>

            </div>

        <?php endif; ?>

        <!-- Empty Cart -->

        <?php if (empty($items)): ?>

            <div class="card"
                 style="padding: 70px 24px;
                        text-align: center;">

                <div style="font-size: 72px;
                            margin-bottom: 20px;">

                    🛒

                </div>

                <h2>Your cart is empty</h2>

                <p class="text-muted"
                   style="margin: 16px 0 24px;">

                    Discover products and add your favorites
                    to your shopping cart.

                </p>

                <a href="index.php?page=products"
                   class="btn btn-primary">

                    Explore Marketplace

                </a>

            </div>

        <?php else: ?>

            <!-- Cart Layout -->

            <div style="display: flex;
                        flex-wrap: wrap;
                        align-items: flex-start;
                        gap: 24px;">

                <!-- Cart Products -->

                <div style="flex: 1 1 600px;
                            min-width: 0;">

                    <div style="display: flex;
                                justify-content: space-between;
                                align-items: center;
                                flex-wrap: wrap;
                                gap: 12px;
                                margin-bottom: 20px;">

                        <h3>

                            Cart Items
                            (<?= (int) $totals['total_items'] ?>)

                        </h3>

                        <form action="index.php?page=cart_clear"
                              method="POST"
                              onsubmit="return confirm('Clear your shopping cart?');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <button type="submit"
                                    class="btn btn-outline">

                                Clear Cart

                            </button>

                        </form>

                    </div>

                    <?php foreach ($items as $item): ?>

                        <?php

                        $available =
                            $item['status'] === 'active'
                            && $item['sale_type'] === 'fixed'
                            && (int) $item['stock'] > 0
                            && (int) $item['seller_id']
                                !== (int) Auth::id();

                        $validQuantity =
                            (int) $item['quantity']
                            <= (int) $item['stock'];

                        ?>

                        <article class="card"
                                 style="padding: 24px;
                                        margin-bottom: 16px;">

                            <div style="display: flex;
                                        flex-wrap: wrap;
                                        align-items: flex-start;
                                        gap: 20px;">

                                <!-- Product Placeholder -->

                                <a href="index.php?page=product&id=<?= (int) $item['product_id'] ?>"
                                   style="width: 120px;
                                          height: 120px;
                                          background: var(--surface-2);
                                          border-radius: 12px;
                                          display: flex;
                                          align-items: center;
                                          justify-content: center;
                                          font-size: 48px;
 overflow: hidden;">

                                    <?= bidora_product_thumb($item['product_id'], $item['title']) ?>

                                </a>

                                <!-- Product Information -->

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

                                        Condition:
                                        <?= e($item['condition_name']) ?>

                                    </p>

                                    <h3 class="text-primary"
                                        style="margin-top: 12px;">

                                        <?= money($item['price']) ?>

                                    </h3>

                                    <p class="text-muted">

                                        Shipping:
                                        <?= money($item['shipping_fee']) ?>
                                        per item

                                    </p>

                                    <?php if (!$available): ?>

                                        <p style="color: var(--bad);
                                                  margin-top: 12px;">

                                            This product is no longer available
                                            for purchase.

                                        </p>

                                    <?php elseif (!$validQuantity): ?>

                                        <p style="color: var(--bad);
                                                  margin-top: 12px;">

                                            Only <?= (int) $item['stock'] ?>
                                            items available.
                                            Please update the quantity.

                                        </p>

                                    <?php else: ?>

                                        <p style="color: var(--ok);
                                                  margin-top: 12px;">

                                            In Stock

                                        </p>

                                    <?php endif; ?>

                                </div>

                                <!-- Quantity and Item Total -->

                                <div style="min-width: 160px;">

                                    <p class="text-muted">

                                        Item Subtotal

                                    </p>

                                    <h3>

                                        <?= money($item['subtotal']) ?>

                                    </h3>

                                    <?php if ($available): ?>

                                        <form action="index.php?page=cart_update"
                                              method="POST"
                                              style="margin-top: 16px;">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($csrfToken) ?>">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?= (int) $item['product_id'] ?>">

                                            <label for="quantity-<?= (int) $item['product_id'] ?>">

                                                Quantity

                                            </label>

                                            <input type="number"
                                                   id="quantity-<?= (int) $item['product_id'] ?>"
                                                   name="quantity"
                                                   class="form-control"
                                                   min="1"
                                                   max="<?= (int) $item['stock'] ?>"
                                                   value="<?= (int) $item['quantity'] ?>"
                                                   style="width: 100px;
                                                          margin: 8px 0;"
                                                   required>

                                            <button type="submit"
                                                    class="btn btn-outline">

                                                Update

                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <!-- Remove Product -->

                                    <form action="index.php?page=cart_remove"
                                          method="POST"
                                          style="margin-top: 12px;">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e($csrfToken) ?>">

                                        <input type="hidden"
                                               name="product_id"
                                               value="<?= (int) $item['product_id'] ?>">

                                        <button type="submit"
                                                style="background: transparent;
                                                       color: var(--bad);
                                                       border: 0;
                                                       cursor: pointer;
                                                       font-weight: 600;
                                                       padding: 8px 0;">

                                            Remove

                                        </button>

                                    </form>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <!-- Order Summary -->

                <aside class="card"
                       style="flex: 1 1 300px;
                              padding: 28px;
                              min-width: 0;">

                    <h2 style="margin-bottom: 24px;">

                        Order Summary

                    </h2>

                    <!-- Subtotal -->

                    <div style="display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                margin-bottom: 16px;">

                        <span class="text-muted">

                            Subtotal
                            (<?= (int) $totals['total_items'] ?> items)

                        </span>

                        <strong>

                            <?= money($totals['subtotal']) ?>

                        </strong>

                    </div>

                    <!-- Shipping -->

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

                    <!-- Total -->

                    <div style="border-top: 1px solid var(--line);
                                padding-top: 20px;
                                margin-bottom: 24px;
                                display: flex;
                                justify-content: space-between;
                                gap: 12px;">

                        <h3>Total</h3>

                        <h3 class="text-primary">

                            <?= money($totals['total']) ?>

                        </h3>

                    </div>

                    <!-- Proceed to Checkout -->

                    <?php if ($totals['can_checkout']): ?>

                        <a href="index.php?page=checkout"
                           class="btn btn-primary"
                           style="width: 100%;
                                  display: flex;
                                  align-items: center;
                                  justify-content: center;">

                            Proceed to Checkout

                        </a>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  text-align: center;
                                  margin-top: 12px;">

                            Review your delivery information
                            and select your payment method
                            in the next step.

                        </p>

                    <?php else: ?>

                        <button type="button"
                                class="btn btn-primary"
                                style="width: 100%;"
                                disabled>

                            Proceed to Checkout

                        </button>

                        <p style="color: var(--bad);
                                  font-size: 13px;
                                  margin-top: 12px;">

                            Please resolve unavailable products
                            or invalid quantities before checkout.

                        </p>

                    <?php endif; ?>

                    <!-- Continue Shopping -->

                    <a href="index.php?page=products"
                       class="btn btn-outline"
                       style="width: 100%;
                              margin-top: 12px;">

                        Continue Shopping

                    </a>

                </aside>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
