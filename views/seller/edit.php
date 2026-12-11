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

                <h2>Edit Listing</h2>

                <p>
                    Update your product information,
                    pricing and inventory.
                </p>

            </div>

            <a href="index.php?page=listings"
               class="btn btn-outline">

                Back to Manage Listings

            </a>

        </div>

        <!-- Error Messages -->

        <?php if (!empty($errors)): ?>

            <div role="alert"
                 style="background: var(--bad-soft);
                        color: var(--bad);
                        padding: 20px;
                        border-radius: 10px;
                        margin-bottom: 24px;">

                <strong>
                    Please fix the following:
                </strong>

                <ul style="padding-left: 24px;
                           margin-top: 12px;">

                    <?php foreach ($errors as $error): ?>

                        <li><?= e($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <!-- Main Layout -->

        <form action="index.php?page=edit_listing&id=<?= (int) $listing['id'] ?>"
              method="POST"
              id="editListingForm">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <div style="display: flex;
                        flex-wrap: wrap;
                        align-items: flex-start;
                        gap: 24px;">

                <!-- Main Form -->

                <div style="flex: 1 1 650px;
                            min-width: 0;">

                    <!-- Listing Information -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            1. Listing Information

                        </h2>

                        <div style="display: grid;
                                    grid-template-columns:
                                        repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                                    gap: 20px;">

                            <div>

                                <p class="text-muted">
                                    Listing ID
                                </p>

                                <strong>

                                    #<?= (int) $listing['id'] ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Store
                                </p>

                                <strong>

                                    <?= e($store['name']) ?>

                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Listing Type
                                </p>

                                <strong>
                                    Fixed Price
                                </strong>

                            </div>

                            <div>

                                <p class="text-muted">
                                    Status
                                </p>

                                <strong style="color: <?= $listing['status'] === 'active'
                                    ? 'var(--ok)'
                                    : 'var(--muted)' ?>;">

                                    <?= e(ucfirst($listing['status'])) ?>

                                </strong>

                            </div>

                        </div>

                    </section>

                    <!-- Catalog Information -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 12px;">

                            2. Catalog Information

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 24px;">

                            These details belong to the shared
                            product catalog and cannot be changed
                            from this listing.

                        </p>

                        <div style="display: grid;
                                    grid-template-columns:
                                        repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                                    gap: 20px;">

                            <div>

                                <label for="barcode">
                                    Barcode
                                </label>

                                <input type="text"
                                       id="barcode"
                                       class="form-control"
                                       value="<?= e($listing['barcode'] ?: 'Not available') ?>"
                                       style="width: 100%;
                                              margin-top: 8px;
                                              background: var(--surface-2);"
                                       readonly>

                            </div>

                            <div>

                                <label for="brand">
                                    Brand
                                </label>

                                <input type="text"
                                       id="brand"
                                       class="form-control"
                                       value="<?= e($listing['brand'] ?: 'Unspecified') ?>"
                                       style="width: 100%;
                                              margin-top: 8px;
                                              background: var(--surface-2);"
                                       readonly>

                            </div>

                            <div>

                                <label for="category">
                                    Category
                                </label>

                                <input type="text"
                                       id="category"
                                       class="form-control"
                                       value="<?= e($listing['category_name']) ?>"
                                       style="width: 100%;
                                              margin-top: 8px;
                                              background: var(--surface-2);"
                                       readonly>

                            </div>

                        </div>

                    </section>

                    <!-- Editable Product Information -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            3. Product Information

                        </h2>

                        <div style="margin-bottom: 24px;">

                            <label for="title">
                                Product Title *
                            </label>

                            <input type="text"
                                   id="title"
                                   name="title"
                                   class="form-control"
                                   value="<?= e($data['title']) ?>"
                                   minlength="3"
                                   maxlength="200"
                                   style="width: 100%;
                                          margin-top: 8px;"
                                   required>

                        </div>

                        <div style="margin-bottom: 24px;">

                            <label for="condition_name">
                                Product Condition *
                            </label>

                            <select id="condition_name"
                                    name="condition_name"
                                    class="form-control"
                                    style="width: 100%;
                                           margin-top: 8px;"
                                    required>

                                <?php foreach (
                                    ['New', 'Like New', 'Used', 'Refurbished']
                                    as $condition
                                ): ?>

                                    <option
                                        value="<?= e($condition) ?>"
                                        <?= $data['condition_name'] === $condition
                                            ? 'selected'
                                            : '' ?>>

                                        <?= e($condition) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div>

                            <label for="description">
                                Product Description *
                            </label>

                            <textarea id="description"
                                      name="description"
                                      class="form-control"
                                      rows="7"
                                      minlength="10"
                                      maxlength="5000"
                                      style="width: 100%;
                                             margin-top: 8px;
                                             resize: vertical;"
                                      required><?= e($data['description']) ?></textarea>

                            <div style="display: flex;
                                        justify-content: space-between;
                                        flex-wrap: wrap;
                                        gap: 8px;
                                        margin-top: 8px;">

                                <span class="text-muted"
                                      style="font-size: 13px;">

                                    Enter 10 to 5000 characters.

                                </span>

                                <span id="descriptionCounter"
                                      class="text-muted"
                                      style="font-size: 13px;">

                                    0 / 5000

                                </span>

                            </div>

                        </div>

                    </section>

                    <!-- Pricing and Inventory -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            4. Pricing & Inventory

                        </h2>

                        <div style="display: grid;
                                    grid-template-columns:
                                        repeat(auto-fit, minmax(min(220px, 100%), 1fr));
                                    gap: 24px;">

                            <div>

                                <label for="price">

                                    Selling Price (EGP) *

                                </label>

                                <input type="number"
                                       id="price"
                                       name="price"
                                       class="form-control"
                                       value="<?= e($data['price']) ?>"
                                       min="0.01"
                                       max="9999999999.99"
                                       step="0.01"
                                       style="width: 100%;
                                              margin-top: 8px;"
                                       required>

                            </div>

                            <div>

                                <label for="original_price">

                                    Original Price (Optional)

                                </label>

                                <input type="number"
                                       id="original_price"
                                       name="original_price"
                                       class="form-control"
                                       value="<?= e($data['original_price']) ?>"
                                       min="0.01"
                                       max="9999999999.99"
                                       step="0.01"
                                       style="width: 100%;
                                              margin-top: 8px;">

                            </div>

                            <div>

                                <label for="stock">

                                    Available Quantity *

                                </label>

                                <input type="number"
                                       id="stock"
                                       name="stock"
                                       class="form-control"
                                       value="<?= e($data['stock']) ?>"
                                       min="1"
                                       max="100000"
                                       step="1"
                                       style="width: 100%;
                                              margin-top: 8px;"
                                       required>

                                <p class="text-muted"
                                   style="font-size: 13px;
                                          margin-top: 8px;">

                                    Enter the total quantity
                                    currently available for sale.

                                </p>

                            </div>

                            <div>

                                <label for="shipping_fee">

                                    Standard Shipping Fee (EGP) *

                                </label>

                                <input type="number"
                                       id="shipping_fee"
                                       name="shipping_fee"
                                       class="form-control"
                                       value="<?= e($data['shipping_fee']) ?>"
                                       min="0"
                                       max="9999999999.99"
                                       step="0.01"
                                       style="width: 100%;
                                              margin-top: 8px;"
                                       required>

                                <p class="text-muted"
                                   style="font-size: 13px;
                                          margin-top: 8px;">

                                    Enter 0 for free shipping.

                                </p>

                            </div>

                        </div>

                        <div style="background: var(--violet-soft);
                                    color: var(--violet);
                                    padding: 18px;
                                    border-radius: 10px;
                                    margin-top: 24px;">

                            <strong>
                                Pricing Information
                            </strong>

                            <p style="margin-top: 8px;">

                                Price changes apply to future
                                purchases only. Existing orders
                                retain their original purchase prices.

                            </p>

                        </div>

                        <?php if ($listing['status'] === 'sold'): ?>

                            <div style="background: var(--amber-soft);
                                        color: var(--amber-ink);
                                        padding: 18px;
                                        border-radius: 10px;
                                        margin-top: 16px;">

                                Adding stock to a sold listing
                                will change its status to inactive.
                                Activate the listing from
                                Manage Listings when ready.

                            </div>

                        <?php endif; ?>

                    </section>

                    <!-- Existing Images -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 12px;">

                            5. Current Product Images

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 24px;">

                            View the images currently associated
                            with this listing.

                        </p>

                        <?php if (empty($images)): ?>

                            <div style="padding: 40px 20px;
                                        text-align: center;
                                        border: 2px dashed var(--line-strong);
                                        border-radius: 12px;">

                                <div style="font-size: 48px;">

                                    📷

                                </div>

                                <p class="text-muted"
                                   style="margin-top: 12px;">

                                    No product images uploaded.

                                </p>

                            </div>

                        <?php else: ?>

                            <div style="display: grid;
                                        grid-template-columns:
                                            repeat(auto-fit, minmax(120px, 1fr));
                                        gap: 16px;">

                                <?php foreach ($images as $index => $image): ?>

                                    <?php

                                    $imagePath =
                                        $image['image_path'];

                                    $validImage =
                                        is_string($imagePath)
                                        && preg_match(
                                            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                                            $imagePath
                                        )
                                        && is_file(
                                            __DIR__
                                            . '/../../'
                                            . $imagePath
                                        );

                                    ?>

                                    <?php if ($validImage): ?>

                                        <div style="border: 1px solid var(--line);
                                                    border-radius: 12px;
                                                    overflow: hidden;">

                                            <img src="<?= e($imagePath) ?>"
                                                 alt="Product image <?= $index + 1 ?>"
                                                 loading="lazy"
                                                 style="width: 100%;
                                                        height: 140px;
                                                        object-fit: cover;
                                                        background: var(--surface-2);">

                                            <p class="text-muted"
                                               style="text-align: center;
                                                      padding: 10px;
                                                      font-size: 13px;">

                                                <?= $index === 0
                                                    ? 'Main Image'
                                                    : 'Image ' . ($index + 1) ?>

                                            </p>

                                        </div>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  margin-top: 16px;">

                            Images are preserved when you
                            save listing information.

                        </p>

                    </section>

                </div>

                <!-- Sidebar -->

                <aside style="flex: 1 1 300px;
                              min-width: 0;">

                    <!-- Live Preview -->

                    <section class="card"
                             style="padding: 24px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            Updated Listing Preview

                        </h2>

                        <?php

                        $mainImage = null;

                        foreach ($images as $image) {

                            $path = $image['image_path'];

                            if (
                                is_string($path)
                                && preg_match(
                                    '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                                    $path
                                )
                                && is_file(
                                    __DIR__ . '/../../' . $path
                                )
                            ) {

                                $mainImage = $path;

                                break;
                            }
                        }

                        ?>

                        <div style="height: 220px;
                                    background: var(--surface-2);
                                    border-radius: 12px;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    overflow: hidden;
                                    margin-bottom: 20px;">

                            <?php if ($mainImage): ?>

                                <img src="<?= e($mainImage) ?>"
                                     alt="<?= e($listing['title']) ?>"
                                     style="width: 100%;
                                            height: 100%;
                                            object-fit: contain;">

                            <?php else: ?>

                                <span style="font-size: 80px;">

                                    📦

                                </span>

                            <?php endif; ?>

                        </div>

                        <span class="section-eyebrow">

                            FIXED PRICE

                        </span>

                        <h3 id="previewTitle"
                            style="margin: 12px 0;
                                   overflow-wrap: anywhere;">

                            <?= e($data['title']) ?>

                        </h3>

                        <p class="text-muted">

                            Sold by <?= e($store['name']) ?>

                        </p>

                        <p id="previewCondition"
                           class="text-muted">

                            Condition:
                            <?= e($data['condition_name']) ?>

                        </p>

                        <div style="margin: 24px 0;">

                            <p class="text-muted">

                                Selling Price

                            </p>

                            <h2 id="previewPrice"
                                class="text-primary">

                                <?= money($data['price']) ?>

                            </h2>

                            <del id="previewOriginalPrice"
                                 class="text-muted"
                                 style="display: none;">
                            </del>

                            <p id="previewDiscount"
                               style="color: var(--ok);
                                      display: none;">
                            </p>

                        </div>

                        <div style="border-top: 1px solid var(--line);
                                    padding-top: 20px;">

                            <p id="previewStock">

                                Quantity:
                                <?= (int) $data['stock'] ?>

                            </p>

                            <p id="previewShipping"
                               class="text-muted">

                                <?= $data['shipping_fee'] == 0
                                    ? 'Free Shipping'
                                    : 'Shipping: '
                                        . money($data['shipping_fee']) ?>

                            </p>

                        </div>

                    </section>

                    <!-- Save Changes -->

                    <section class="card"
                             style="padding: 24px;">

                        <h2 style="margin-bottom: 12px;">

                            Save Changes

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 24px;">

                            Review your updated information
                            before saving the listing.

                        </p>

                        <button type="submit"
                                id="saveButton"
                                class="btn btn-primary"
                                style="width: 100%;
                                       min-height: 48px;">

                            Save Changes

                        </button>

                        <a href="index.php?page=listings"
                           class="btn btn-outline"
                           style="width: 100%;
                                  display: flex;
                                  justify-content: center;
                                  margin-top: 12px;">

                            Cancel

                        </a>

                    </section>

                </aside>

            </div>

        </form>

    </div>

</main>

<script>

(function () {

    'use strict';

    const form =
        document.getElementById('editListingForm');

    const title =
        document.getElementById('title');

    const description =
        document.getElementById('description');

    const condition =
        document.getElementById('condition_name');

    const price =
        document.getElementById('price');

    const originalPrice =
        document.getElementById('original_price');

    const stock =
        document.getElementById('stock');

    const shipping =
        document.getElementById('shipping_fee');

    const saveButton =
        document.getElementById('saveButton');

    function money(value) {

        const amount = Number(value);

        return (
            Number.isFinite(amount)
                ? amount
                : 0
        ).toLocaleString('en-US', {

            minimumFractionDigits: 2,

            maximumFractionDigits: 2

        }) + ' EGP';
    }

    // Description counter

    function updateDescriptionCounter() {

        document.getElementById(
            'descriptionCounter'
        ).textContent =
            description.value.length
            + ' / 5000';
    }

    // Original price validation

    function validateOriginalPrice() {

        originalPrice.setCustomValidity('');

        if (
            originalPrice.value !== ''
            && Number(originalPrice.value)
                <= Number(price.value)
        ) {

            originalPrice.setCustomValidity(
                'Original price must exceed the selling price.'
            );
        }
    }

    // Update live preview

    function updatePreview() {

        const sellingPrice =
            Number(price.value) || 0;

        const previousPrice =
            Number(originalPrice.value) || 0;

        const shippingFee =
            Number(shipping.value) || 0;

        document.getElementById(
            'previewTitle'
        ).textContent =
            title.value.trim()
            || 'Product Title';

        document.getElementById(
            'previewCondition'
        ).textContent =
            'Condition: ' + condition.value;

        document.getElementById(
            'previewPrice'
        ).textContent =
            money(sellingPrice);

        document.getElementById(
            'previewStock'
        ).textContent =
            'Quantity: ' + (stock.value || 0);

        document.getElementById(
            'previewShipping'
        ).textContent =
            shippingFee === 0
                ? 'Free Shipping'
                : 'Shipping: ' + money(shippingFee);

        const oldPriceElement =
            document.getElementById(
                'previewOriginalPrice'
            );

        const discountElement =
            document.getElementById(
                'previewDiscount'
            );

        if (
            sellingPrice > 0
            && previousPrice > sellingPrice
        ) {

            const discount = Math.round(

                (
                    (previousPrice - sellingPrice)
                    / previousPrice
                ) * 100
            );

            oldPriceElement.style.display =
                'inline';

            oldPriceElement.textContent =
                money(previousPrice);

            discountElement.style.display =
                'block';

            discountElement.textContent =
                'Save ' + discount + '%';

        } else {

            oldPriceElement.style.display =
                'none';

            discountElement.style.display =
                'none';
        }
    }

    description.addEventListener(
        'input',
        updateDescriptionCounter
    );

    [
        title,
        condition,
        price,
        originalPrice,
        stock,
        shipping
    ].forEach(function (field) {

        field.addEventListener(
            'input',
            function () {

                validateOriginalPrice();

                updatePreview();
            }
        );

        field.addEventListener(
            'change',
            function () {

                validateOriginalPrice();

                updatePreview();
            }
        );
    });

    form.addEventListener(
        'submit',
        function (event) {

            validateOriginalPrice();

            if (!form.checkValidity()) {

                event.preventDefault();

                form.reportValidity();

                return;
            }

            if (!window.confirm(
                'Save changes to this product listing?'
            )) {

                event.preventDefault();

                return;
            }

            saveButton.disabled = true;

            saveButton.textContent =
                'Saving Changes...';
        }
    );

    // Initialize page

    updateDescriptionCounter();

    validateOriginalPrice();

    updatePreview();

})();

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
