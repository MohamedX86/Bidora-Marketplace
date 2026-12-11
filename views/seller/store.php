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

        <div style="max-width: 760px; margin: 0 auto;">

            <!-- Page Heading -->

            <div style="text-align: center;
                        margin-bottom: 32px;">

                <span class="section-eyebrow">

                    START SELLING ON BIDORA

                </span>

                <h1 style="font-size: 36px;
                           margin: 12px 0;">

                    Create Your Store

                </h1>

                <p class="text-muted">

                    Turn your products into opportunities.
                    Create your store and start selling
                    on Bidora Marketplace.

                </p>

            </div>

            <!-- Store Features -->

            <div style="display: grid;
                        grid-template-columns: repeat(auto-fit, minmax(min(180px, 100%), 1fr));
                        gap: 16px;
                        margin-bottom: 24px;">

                <div class="card"
                     style="padding: 24px;
                            text-align: center;">

                    <div style="font-size: 36px;">

                        📦

                    </div>

                    <h3 style="margin: 12px 0;">

                        Sell Products

                    </h3>

                    <p class="text-muted">

                        List your products
                        at fixed prices.

                    </p>

                </div>

                <div class="card"
                     style="padding: 24px;
                            text-align: center;">

                    <div style="font-size: 36px;">

                        🔨

                    </div>

                    <h3 style="margin: 12px 0;">

                        Live Auctions

                    </h3>

                    <p class="text-muted">

                        Let buyers compete
                        for your products.

                    </p>

                </div>

                <div class="card"
                     style="padding: 24px;
                            text-align: center;">

                    <div style="font-size: 36px;">

                        📊

                    </div>

                    <h3 style="margin: 12px 0;">

                        Manage Sales

                    </h3>

                    <p class="text-muted">

                        Track orders, payments
                        and shipments.

                    </p>

                </div>

            </div>

            <!-- Create Store Form -->

            <section class="card"
                     style="padding: 32px;
                            margin-bottom: 24px;">

                <div style="width: 72px;
                            height: 72px;
                            background: var(--violet-soft);
                            border-radius: 16px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 36px;
                            margin-bottom: 24px;">

                    🏪

                </div>

                <h2 style="margin-bottom: 12px;">

                    Store Information

                </h2>

                <p class="text-muted"
                   style="margin-bottom: 24px;">

                    Choose a name for your store.
                    Buyers will see this name
                    on your product listings.

                </p>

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

                        <ul style="margin: 12px 0 0;
                                   padding-left: 24px;">

                            <?php foreach ($errors as $error): ?>

                                <li>

                                    <?= e($error) ?>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                <?php endif; ?>

                <!-- Store Form -->

                <form action="index.php?page=create_store"
                      method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($csrfToken) ?>">

                    <!-- Account Owner -->

                    <div style="margin-bottom: 24px;">

                        <label>

                            Account Owner

                        </label>

                        <input type="text"
                               class="form-control"
                               value="<?= e(Auth::name()) ?>"
                               style="width: 100%;
                                      margin-top: 8px;
                                      background: var(--surface-2);"
                               readonly>

                        <p class="text-muted"
                           style="font-size: 13px;
                                  margin-top: 8px;">

                            Your store will be linked
                            to your current Bidora account.

                        </p>

                    </div>

                    <!-- Store Name -->

                    <div style="margin-bottom: 24px;">

                        <label for="store_name">

                            Store Name *

                        </label>

                        <input type="text"
                               id="store_name"
                               name="store_name"
                               class="form-control"
                               placeholder="e.g. Tech World"
                               value="<?= e($storeName) ?>"
                               minlength="3"
                               maxlength="120"
                               style="width: 100%;
                                      margin-top: 8px;"
                               required>

                        <div style="display: flex;
                                    justify-content: space-between;
                                    flex-wrap: wrap;
                                    gap: 8px;
                                    margin-top: 8px;">

                            <span class="text-muted"
                                  style="font-size: 13px;">

                                Enter 3 to 120 characters.

                            </span>

                            <span id="nameCounter"
                                  class="text-muted"
                                  style="font-size: 13px;">

                                0 / 120

                            </span>

                        </div>

                    </div>

                    <!-- Store Information Notice -->

                    <div style="background: var(--violet-soft);
                                color: var(--violet);
                                padding: 18px;
                                border-radius: 10px;
                                margin-bottom: 24px;">

                        <strong>

                            Good to know

                        </strong>

                        <p style="margin-top: 8px;">

                            You can buy and sell products
                            using the same account.
                            Each Bidora account can have
                            one store.

                        </p>

                    </div>

                    <!-- Form Actions -->

                    <button type="submit"
                            class="btn btn-primary"
                            style="width: 100%;
                                   min-height: 48px;">

                        Create Store & Start Selling

                    </button>

                    <a href="index.php?page=account"
                       class="btn btn-outline"
                       style="width: 100%;
                              margin-top: 12px;
                              display: flex;
                              justify-content: center;">

                        Back to My Account

                    </a>

                </form>

            </section>

            <!-- Simulation Notice -->

            <p class="text-muted"
               style="text-align: center;
                      font-size: 13px;">

                Bidora is a demonstration marketplace.
                Payments and shipping are simulated.

            </p>

        </div>

    </div>

</main>

<script>

    const storeNameInput =
        document.getElementById('store_name');

    const nameCounter =
        document.getElementById('nameCounter');

    function updateNameCounter() {

        if (storeNameInput && nameCounter) {

            nameCounter.textContent =
                storeNameInput.value.length + ' / 120';
        }
    }

    if (storeNameInput) {

        storeNameInput.addEventListener(
            'input',
            updateNameCounter
        );

        updateNameCounter();
    }

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
