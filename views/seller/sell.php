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

?>

<main class="section">

    <div class="container">

        <!-- Page Heading -->

        <div class="section-heading">

            <div>

                <span class="section-eyebrow">
                    SELL ON BIDORA
                </span>

                <h2>Sell an Item</h2>

                <p>
                    Create a product listing and reach
                    buyers across Bidora Marketplace.
                </p>

            </div>

            <a href="index.php?page=listings"
               class="btn btn-outline">

                Manage Listings

            </a>

        </div>

        <!-- Store Information -->

        <div class="card"
             style="padding: 20px;
                    margin-bottom: 24px;
                    display: flex;
                    align-items: center;
                    flex-wrap: wrap;
                    gap: 16px;">

            <div style="width: 60px;
                        height: 60px;
                        background: var(--violet-soft);
                        border-radius: 12px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 30px;">

                🏪

            </div>

            <div>

                <p class="text-muted">
                    Selling as
                </p>

                <h3>

                    <?= e($store['name']) ?>

                </h3>

            </div>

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

        <!-- Validation Errors -->

        <?php if (!empty($errors)): ?>

            <div role="alert"
                 style="background: var(--bad-soft);
                        color: var(--bad);
                        padding: 18px;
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

        <!-- Product Form -->

        <form action="index.php?page=sell"
              method="POST"
              enctype="multipart/form-data"
              id="sellForm">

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

                    <!-- Barcode Lookup -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 12px;">

                            1. Product Barcode

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 20px;">

                            Enter a barcode to automatically
                            retrieve product information
                            from the Bidora catalog.

                        </p>

                        <label for="barcode">
                            Barcode (Optional)
                        </label>

                        <div style="display: flex;
                                    flex-wrap: wrap;
                                    gap: 12px;
                                    margin-top: 8px;">

                            <input type="text"
                                   id="barcode"
                                   name="barcode"
                                   class="form-control"
                                   value="<?= e($data['barcode']) ?>"
                                   placeholder="Enter product barcode"
                                   maxlength="64"
                                   style="flex: 1 1 220px;
                                          min-width: 0;">

                            <button type="button"
                                    id="lookupButton"
                                    class="btn btn-primary">

                                Find Product

                            </button>

                        </div>

                        <div id="barcodeMessage"
                             role="status"
                             aria-live="polite"
                             style="display: none;
                                    padding: 14px;
                                    border-radius: 8px;
                                    margin-top: 16px;">
                        </div>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  margin-top: 12px;">

                            If the barcode is not found,
                            enter the product details manually.

                        </p>

                    </section>

                    <!-- Product Information -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            2. Product Information

                        </h2>

                        <!-- Product Title -->

                        <div style="margin-bottom: 20px;">

                            <label for="title">

                                Product Title *

                            </label>

                            <input type="text"
                                   id="title"
                                   name="title"
                                   class="form-control"
                                   value="<?= e($data['title']) ?>"
                                   placeholder="Enter product title"
                                   minlength="3"
                                   maxlength="200"
                                   style="width: 100%;
                                          margin-top: 8px;"
                                   required>

                        </div>

                        <!-- Brand and Category -->

                        <div style="display: grid;
                                    grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
                                    gap: 20px;
                                    margin-bottom: 20px;">

                            <div>

                                <label for="brand">

                                    Brand

                                </label>

                                <input type="text"
                                       id="brand"
                                       name="brand"
                                       class="form-control"
                                       value="<?= e($data['brand']) ?>"
                                       maxlength="100"
                                       placeholder="Enter brand"
                                       style="width: 100%;
                                              margin-top: 8px;">

                            </div>

                            <div>

                                <label for="category_id">

                                    Category *

                                </label>

                                <select id="category_id"
                                        name="category_id"
                                        class="form-control"
                                        style="width: 100%;
                                               margin-top: 8px;"
                                        required>

                                    <option value="">

                                        Select category

                                    </option>

                                    <?php foreach ($categories as $category): ?>

                                        <option
                                            value="<?= (int) $category['id'] ?>"
                                            <?= (string) $data['category_id']
                                                === (string) $category['id']
                                                ? 'selected'
                                                : '' ?>>

                                            <?= e($category['name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                        </div>

                        <!-- Product Condition -->

                        <div style="margin-bottom: 20px;">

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

                        <!-- Description -->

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
                                      placeholder="Describe your product, features and condition..."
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

                    <!-- Product Images -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 12px;">

                            3. Product Images

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 20px;">

                            Upload up to 5 images.
                            The first image will be
                            used as the main product image.

                        </p>

                        <div style="padding: 32px 20px;
                                    border: 2px dashed var(--line-strong);
                                    border-radius: 14px;
                                    text-align: center;
                                    background: var(--surface-2);">

                            <div style="font-size: 48px;
                                        margin-bottom: 12px;">

                                📷

                            </div>

                            <label for="images"
                                   class="btn btn-outline"
                                   style="cursor: pointer;">

                                Choose Product Images

                            </label>

                            <input type="file"
                                   id="images"
                                   name="images[]"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple
                                   style="width: 100%;
                                          margin-top: 16px;">

                            <p class="text-muted"
                               style="font-size: 13px;
                                      margin-top: 16px;">

                                JPG, PNG or WEBP.
                                Maximum 5 MB per image.

                            </p>

                        </div>

                        <div id="imageError"
                             role="alert"
                             style="color: var(--bad);
                                    margin-top: 12px;">
                        </div>

                        <div id="imagePreview"
                             style="display: grid;
                                    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
                                    gap: 12px;
                                    margin-top: 20px;">
                        </div>

                        <button type="button"
                                id="clearImagesButton"
                                class="btn btn-outline"
                                style="display: none;
                                       margin-top: 16px;">

                            Remove Selected Images

                        </button>

                    </section>

                    <!-- Listing Type -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 12px;">

                            4. Selling Method

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 24px;">

                            Choose how you want to sell
                            this product.

                        </p>

                        <div style="display: grid;
                                    grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
                                    gap: 16px;">

                            <!-- Fixed Price -->

                            <label style="border: 1px solid var(--line-strong);
                                          border-radius: 12px;
                                          padding: 24px;
                                          cursor: pointer;">

                                <input type="radio"
                                       name="sale_type"
                                       value="fixed"
                                       <?= $data['sale_type'] === 'fixed'
                                           ? 'checked'
                                           : '' ?>>

                                <strong>

                                    Fixed Price

                                </strong>

                                <div style="font-size: 36px;
                                            margin: 16px 0;">

                                    🏷️

                                </div>

                                <p class="text-muted">

                                    Buyers purchase your product
                                    at a price you set.

                                </p>

                            </label>

                            <!-- Auction -->

                            <label style="border: 1px solid var(--line-strong);
                                          border-radius: 12px;
                                          padding: 24px;
                                          cursor: pointer;">

                                <input type="radio"
                                       name="sale_type"
                                       value="auction"
                                       <?= $data['sale_type'] === 'auction'
                                           ? 'checked'
                                           : '' ?>>

                                <strong>

                                    Auction

                                </strong>

                                <div style="font-size: 36px;
                                            margin: 16px 0;">

                                    🔨

                                </div>

                                <p class="text-muted">

                                    Buyers compete by placing bids.
                                    The highest valid bid wins.

                                </p>

                            </label>

                        </div>

                    </section>

                    <!-- Pricing and Stock -->

                    <section class="card"
                             style="padding: 28px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 24px;">

                            5. Pricing & Inventory

                        </h2>

                        <!-- Selling Price -->

                        <div style="margin-bottom: 20px;">

                            <label for="price"
                                   id="priceLabel">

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
                                   placeholder="0.00"
                                   style="width: 100%;
                                          margin-top: 8px;"
                                   required>

                        </div>

                        <!-- Fixed Price Fields -->

                        <div id="fixedPriceFields">

                            <div style="display: grid;
                                        grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
                                        gap: 20px;
                                        margin-bottom: 20px;">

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
                                           placeholder="0.00"
                                           style="width: 100%;
                                                  margin-top: 8px;">

                                    <p class="text-muted"
                                       style="font-size: 13px;
                                              margin-top: 8px;">

                                        Enter a higher original price
                                        to display a discount.

                                    </p>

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

                                </div>

                            </div>

                        </div>

                        <!-- Auction Settings -->

                        <div id="auctionFields"
                             style="display: none;
                                    margin-bottom: 20px;">

                            <div style="background: var(--violet-soft);
                                        color: var(--violet-deep);
                                        padding: 16px;
                                        border-radius: 10px;
                                        margin-bottom: 20px;">

                                Auctions start immediately
                                after publishing.
                                Each auction contains one item.

                            </div>

                            <div style="display: grid;
                                        grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
                                        gap: 20px;">

                                <div>

                                    <label for="auction_duration">

                                        Auction Duration (Days) *

                                    </label>

                                    <input type="number"
                                           id="auction_duration"
                                           name="auction_duration"
                                           class="form-control"
                                           value="<?= e($data['auction_duration']) ?>"
                                           min="1"
                                           max="30"
                                           step="1"
                                           style="width: 100%;
                                                  margin-top: 8px;">

                                </div>

                                <div>

                                    <label for="min_increment">

                                        Minimum Bid Increment (EGP) *

                                    </label>

                                    <input type="number"
                                           id="min_increment"
                                           name="min_increment"
                                           class="form-control"
                                           value="<?= e($data['min_increment']) ?>"
                                           min="0.01"
                                           max="9999999999.99"
                                           step="0.01"
                                           style="width: 100%;
                                                  margin-top: 8px;">

                                </div>

                            </div>

                            <p class="text-muted"
                               style="margin-top: 16px;">

                                Estimated auction end:

                                <strong id="auctionEndDate">

                                    -

                                </strong>

                            </p>

                        </div>

                        <!-- Shipping Fee -->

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

                                Enter 0 to offer free shipping.

                                Express shipping costs twice
                                the standard shipping fee.

                            </p>

                        </div>

                    </section>

                </div>

                <!-- Listing Preview Sidebar -->

                <aside style="flex: 1 1 300px;
                              min-width: 0;">

                    <section class="card"
                             style="padding: 24px;
                                    margin-bottom: 24px;">

                        <h2 style="margin-bottom: 20px;">

                            Listing Preview

                        </h2>

                        <!-- Preview Image -->

                        <div style="height: 200px;
                                    border-radius: 12px;
                                    background: var(--surface-2);
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    overflow: hidden;
                                    margin-bottom: 20px;">

                            <span id="previewPlaceholder"
                                  style="font-size: 72px;">

                                📦

                            </span>

                            <img id="previewMainImage"
                                 alt="Product preview"
                                 style="display: none;
                                        width: 100%;
                                        height: 100%;
                                        object-fit: contain;">

                        </div>

                        <span id="previewType"
                              class="section-eyebrow">

                            Fixed Price

                        </span>

                        <h3 id="previewTitle"
                            style="margin: 12px 0;
                                   overflow-wrap: anywhere;">

                            Your Product Title

                        </h3>

                        <p class="text-muted">

                            Sold by <?= e($store['name']) ?>

                        </p>

                        <p id="previewCondition"
                           class="text-muted">

                            Condition: New

                        </p>

                        <div style="margin: 20px 0;">

                            <span id="previewPriceLabel"
                                  class="text-muted">

                                Selling Price

                            </span>

                            <h2 id="previewPrice"
                                class="text-primary">

                                0.00 EGP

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

                                Quantity: 1

                            </p>

                            <p id="previewShipping"
                               class="text-muted">

                                Free Shipping

                            </p>

                        </div>

                    </section>

                    <!-- Publish Listing -->

                    <section class="card"
                             style="padding: 24px;">

                        <h2 style="margin-bottom: 16px;">

                            Publish Listing

                        </h2>

                        <p class="text-muted"
                           style="margin-bottom: 24px;">

                            Review your product information
                            before publishing it to the marketplace.

                        </p>

                        <button type="submit"
                                id="publishButton"
                                class="btn btn-primary"
                                style="width: 100%;
                                       min-height: 48px;">

                            Publish Listing

                        </button>

                        <a href="index.php?page=listings"
                           class="btn btn-outline"
                           style="width: 100%;
                                  margin-top: 12px;
                                  display: flex;
                                  justify-content: center;">

                            Cancel

                        </a>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  margin-top: 16px;
                                  text-align: center;">

                            Your listing will appear in the
                            marketplace after successful publication.

                        </p>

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
        document.getElementById('sellForm');

    const barcode =
        document.getElementById('barcode');

    const lookupButton =
        document.getElementById('lookupButton');

    const barcodeMessage =
        document.getElementById('barcodeMessage');

    const title =
        document.getElementById('title');

    const brand =
        document.getElementById('brand');

    const category =
        document.getElementById('category_id');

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

    const duration =
        document.getElementById('auction_duration');

    const minIncrement =
        document.getElementById('min_increment');

    const fixedPriceFields =
        document.getElementById('fixedPriceFields');

    const auctionFields =
        document.getElementById('auctionFields');

    const imageInput =
        document.getElementById('images');

    const imagePreview =
        document.getElementById('imagePreview');

    const imageError =
        document.getElementById('imageError');

    const clearImagesButton =
        document.getElementById('clearImagesButton');

    const previewMainImage =
        document.getElementById('previewMainImage');

    const previewPlaceholder =
        document.getElementById('previewPlaceholder');

    const publishButton =
        document.getElementById('publishButton');

    const saleTypes =
        document.querySelectorAll(
            'input[name="sale_type"]'
        );

    let previewUrls = [];

    let imageSelectionValid = true;

    // Format money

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

    // Get selected selling method

    function getSaleType() {

        const selected =
            document.querySelector(
                'input[name="sale_type"]:checked'
            );

        return selected
            ? selected.value
            : 'fixed';
    }

    // Description counter

    function updateDescriptionCounter() {

        document.getElementById(
            'descriptionCounter'
        ).textContent =
            description.value.length + ' / 5000';
    }

    // Auction end date preview

    function updateAuctionEndDate() {

        const days = Number(duration.value);

        const output =
            document.getElementById(
                'auctionEndDate'
            );

        if (
            !Number.isInteger(days)
            || days < 1
            || days > 30
        ) {

            output.textContent = '-';

            return;
        }

        const endDate = new Date();

        endDate.setDate(
            endDate.getDate() + days
        );

        output.textContent =
            endDate.toLocaleString('en-GB', {

                day: 'numeric',

                month: 'short',

                year: 'numeric',

                hour: '2-digit',

                minute: '2-digit',

                hour12: true
            });
    }

    // Toggle listing type fields

    function updateSaleType() {

        const isAuction =
            getSaleType() === 'auction';

        fixedPriceFields.style.display =
            isAuction ? 'none' : 'block';

        auctionFields.style.display =
            isAuction ? 'block' : 'none';

        stock.disabled = isAuction;

        stock.required = !isAuction;

        originalPrice.disabled = isAuction;

        duration.disabled = !isAuction;

        duration.required = isAuction;

        minIncrement.disabled = !isAuction;

        minIncrement.required = isAuction;

        document.getElementById(
            'priceLabel'
        ).textContent = isAuction
            ? 'Starting Bid (EGP) *'
            : 'Selling Price (EGP) *';

        document.getElementById(
            'previewType'
        ).textContent = isAuction
            ? 'Auction Listing'
            : 'Fixed Price';

        document.getElementById(
            'previewPriceLabel'
        ).textContent = isAuction
            ? 'Starting Bid'
            : 'Selling Price';

        publishButton.textContent = isAuction
            ? 'Publish Auction'
            : 'Publish Listing';

        updateAuctionEndDate();

        updatePreview();
    }

    // Update listing preview

    function updatePreview() {

        const isAuction =
            getSaleType() === 'auction';

        const sellingPrice =
            Number(price.value) || 0;

        const previousPrice =
            Number(originalPrice.value) || 0;

        const shippingFee =
            Number(shipping.value) || 0;

        document.getElementById(
            'previewTitle'
        ).textContent = title.value.trim()
            || 'Your Product Title';

        document.getElementById(
            'previewCondition'
        ).textContent =
            'Condition: ' + condition.value;

        document.getElementById(
            'previewPrice'
        ).textContent = money(sellingPrice);

        document.getElementById(
            'previewStock'
        ).textContent = isAuction
            ? 'Quantity: 1 (Auction)'
            : 'Quantity: ' + (stock.value || 1);

        document.getElementById(
            'previewShipping'
        ).textContent = shippingFee === 0
            ? 'Free Shipping'
            : 'Shipping: ' + money(shippingFee);

        const previewOriginal =
            document.getElementById(
                'previewOriginalPrice'
            );

        const previewDiscount =
            document.getElementById(
                'previewDiscount'
            );

        if (
            !isAuction
            && sellingPrice > 0
            && previousPrice > sellingPrice
        ) {

            const discount = Math.round(

                (
                    (previousPrice - sellingPrice)
                    / previousPrice
                ) * 100
            );

            previewOriginal.style.display =
                'inline';

            previewOriginal.textContent =
                money(previousPrice);

            previewDiscount.style.display =
                'block';

            previewDiscount.textContent =
                'Save ' + discount + '%';

        } else {

            previewOriginal.style.display =
                'none';

            previewDiscount.style.display =
                'none';
        }
    }

    // Validate original price

    function validateOriginalPrice() {

        originalPrice.setCustomValidity('');

        if (
            getSaleType() === 'fixed'
            && originalPrice.value !== ''
            && Number(originalPrice.value)
                <= Number(price.value)
        ) {

            originalPrice.setCustomValidity(
                'Original price must exceed the selling price.'
            );
        }
    }

    // Display barcode feedback

    function showBarcodeMessage(message, type) {

        barcodeMessage.style.display = 'block';

        barcodeMessage.textContent = message;

        if (type === 'success') {

            barcodeMessage.style.background =
                'var(--ok-soft)';

            barcodeMessage.style.color =
                'var(--ok)';

        } else if (type === 'error') {

            barcodeMessage.style.background =
                'var(--bad-soft)';

            barcodeMessage.style.color =
                'var(--bad)';

        } else {

            barcodeMessage.style.background =
                'var(--violet-soft)';

            barcodeMessage.style.color =
                'var(--violet)';
        }
    }

    // Lookup barcode from local database

    async function lookupBarcode() {

        const value = barcode.value.trim();

        if (!value || value.length > 64) {

            showBarcodeMessage(
                'Please enter a valid barcode.',
                'error'
            );

            return;
        }

        lookupButton.disabled = true;

        lookupButton.textContent = 'Searching...';

        showBarcodeMessage(
            'Searching the Bidora catalog...',
            'info'
        );

        try {

            const response = await fetch(

                'index.php?page=seller_barcode&barcode='
                + encodeURIComponent(value),

                {
                    method: 'GET',

                    credentials: 'same-origin',

                    headers: {
                        'Accept': 'application/json'
                    },

                    cache: 'no-store'
                }
            );

            const result = await response.json();

            // Ignore outdated results
            if (barcode.value.trim() !== value) {

                barcodeMessage.style.display = 'none';

                return;
            }

            if (!response.ok) {

                throw new Error(
                    result.message
                    || 'Unable to retrieve product information.'
                );
            }

            if (
                !result.success
                || !result.found
            ) {

                showBarcodeMessage(

                    result.message
                    || 'Barcode not found. Enter details manually.',

                    'info'
                );

                return;
            }

            const product = result.product;

            title.value = product.title || '';

            brand.value = product.brand || '';

            description.value =
                product.description || '';

            category.value =
                String(product.category_id);

            showBarcodeMessage(

                'Product found: '
                + product.title
                + '. Product information has been filled automatically.',

                'success'
            );

            updateDescriptionCounter();

            updatePreview();

        } catch (error) {

            showBarcodeMessage(

                error.message
                || 'Unable to connect to the catalog.',

                'error'
            );

        } finally {

            lookupButton.disabled = false;

            lookupButton.textContent = 'Find Product';
        }
    }

    // Clear old preview URLs

    function resetImagePreview() {

        previewUrls.forEach(function (url) {

            URL.revokeObjectURL(url);
        });

        previewUrls = [];

        imagePreview.replaceChildren();

        previewMainImage.removeAttribute('src');

        previewMainImage.style.display = 'none';

        previewPlaceholder.style.display = 'block';

        clearImagesButton.style.display = 'none';
    }

    // Validate and preview selected images

    function updateImages() {

        resetImagePreview();

        imageError.textContent = '';

        imageInput.setCustomValidity('');

        imageSelectionValid = true;

        const files = Array.from(
            imageInput.files || []
        );

        const allowedTypes = [

            'image/jpeg',

            'image/png',

            'image/webp'

        ];

        const maxSize =
            5 * 1024 * 1024;

        if (files.length > 5) {

            imageError.textContent =
                'You can upload up to 5 images only.';

            imageSelectionValid = false;
        }

        for (const file of files) {

            if (!imageSelectionValid) {
                break;
            }

            if (!allowedTypes.includes(file.type)) {

                imageError.textContent =
                    'Only JPG, PNG and WEBP images are allowed.';

                imageSelectionValid = false;

                break;
            }

            if (file.size < 1 || file.size > maxSize) {

                imageError.textContent =
                    'Each image must be between 1 byte and 5 MB.';

                imageSelectionValid = false;

                break;
            }
        }

        if (!imageSelectionValid) {

            imageInput.setCustomValidity(
                imageError.textContent
            );

            clearImagesButton.style.display =
                'inline-flex';

            return;
        }

        files.forEach(function (file, index) {

            const url =
                URL.createObjectURL(file);

            previewUrls.push(url);

            const wrapper =
                document.createElement('div');

            wrapper.style.border =
                '1px solid var(--line)';

            wrapper.style.borderRadius = '10px';

            wrapper.style.overflow = 'hidden';

            const image =
                document.createElement('img');

            image.src = url;

            image.alt =
                'Product image ' + (index + 1);

            image.style.width = '100%';

            image.style.height = '110px';

            image.style.objectFit = 'cover';

            wrapper.appendChild(image);

            const caption =
                document.createElement('p');

            caption.textContent = index === 0
                ? 'Main Image'
                : 'Image ' + (index + 1);

            caption.style.fontSize = '12px';

            caption.style.textAlign = 'center';

            caption.style.padding = '6px';

            wrapper.appendChild(caption);

            imagePreview.appendChild(wrapper);

            if (index === 0) {

                previewMainImage.src = url;

                previewMainImage.style.display =
                    'block';

                previewPlaceholder.style.display =
                    'none';
            }
        });

        if (files.length > 0) {

            clearImagesButton.style.display =
                'inline-flex';
        }
    }

    // Event listeners

    lookupButton.addEventListener(
        'click',
        lookupBarcode
    );

    barcode.addEventListener(
        'keydown',
        function (event) {

            if (event.key === 'Enter') {

                event.preventDefault();

                if (!lookupButton.disabled) {

                    lookupBarcode();
                }
            }
        }
    );

    barcode.addEventListener(
        'input',
        function () {

            barcodeMessage.style.display = 'none';
        }
    );

    saleTypes.forEach(function (radio) {

        radio.addEventListener(
            'change',
            function () {

                updateSaleType();

                validateOriginalPrice();
            }
        );
    });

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

                updatePreview();

                validateOriginalPrice();
            }
        );

        field.addEventListener(
            'change',
            updatePreview
        );
    });

    duration.addEventListener(
        'input',
        updateAuctionEndDate
    );

    imageInput.addEventListener(
        'change',
        updateImages
    );

    clearImagesButton.addEventListener(
        'click',
        function () {

            imageInput.value = '';

            updateImages();
        }
    );

    form.addEventListener(
        'submit',
        function (event) {

            validateOriginalPrice();

            if (
                !imageSelectionValid
                || !form.checkValidity()
            ) {

                event.preventDefault();

                form.reportValidity();

                return;
            }

            const confirmed = window.confirm(

                getSaleType() === 'auction'

                    ? 'Publish this auction now?'

                    : 'Publish this product listing?'
            );

            if (!confirmed) {

                event.preventDefault();

                return;
            }

            publishButton.disabled = true;

            publishButton.textContent =
                'Publishing...';
        }
    );

    window.addEventListener(
        'pagehide',
        function () {

            previewUrls.forEach(function (url) {

                URL.revokeObjectURL(url);
            });
        }
    );

    // Initial page state

    updateDescriptionCounter();

    updateSaleType();

    validateOriginalPrice();

    updatePreview();

})();

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
