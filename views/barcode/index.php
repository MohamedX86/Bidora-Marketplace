<?php

require __DIR__ . '/../layouts/header.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value) {
    return number_format((float)$value, 2) . ' EGP';
}

?>

<main class="section">

<div class="container">

    <h1>Scan & Compare</h1>

    <p class="text-muted" style="margin:12px 0 26px;">
        Scan a product barcode and compare prices across Bidora stores.
    </p>

    <div class="card" style="padding:26px;margin-bottom:26px;">

        <h2>Find a Product</h2>

        <form method="GET"
              id="barcodeForm"
              style="display:flex;gap:12px;flex-wrap:wrap;margin:20px 0;">

            <input type="hidden" name="page" value="barcode">

            <input type="text"
                   name="barcode"
                   id="barcodeInput"
                   value="<?= e($barcode) ?>"
                   required
                   maxlength="64"
                   placeholder="Enter product barcode"
                   style="flex:1;min-width:180px;padding:14px;border:1px solid var(--line);border-radius:8px;">

            <button type="submit" class="btn btn-primary">
                Find Product
            </button>

        </form>

        <div style="display:flex;gap:12px;flex-wrap:wrap;">

            <button type="button"
                    id="startCamera"
                    class="btn btn-primary">
                Open Camera
            </button>

            <button type="button"
                    id="stopCamera"
                    class="btn btn-outline"
                    disabled>
                Close Camera
            </button>

        </div>

        <p id="scannerStatus"
           class="text-muted"
           style="margin:16px 0;"
           role="status">
            Enter a barcode manually or use your camera.
        </p>

        <video id="scannerVideo"
               playsinline
               muted
               hidden
               style="width:100%;max-width:500px;background:var(--ink);border-radius:12px;">
        </video>

        <div style="margin-top:18px;">

            <label for="barcodeImage">
                Or upload a barcode image:
            </label>

            <input type="file"
                   id="barcodeImage"
                   accept="image/*"
                   style="display:block;margin-top:10px;">

        </div>

    </div>

    <?php if ($error): ?>

        <div class="card"
             style="padding:24px;color:var(--bad);margin-bottom:24px;">

            <?= e($error) ?>

        </div>

    <?php endif; ?>

    <?php if ($product): ?>

        <div class="card" style="padding:26px;margin-bottom:26px;">

            <span style="color:var(--ok);font-weight:600;">
                Product Identified
            </span>

            <h2 style="margin:14px 0;">
                <?= e($product['name']) ?>
            </h2>

            <p>Barcode: <?= e($product['barcode']) ?></p>

            <p>Brand: <?= e($product['brand'] ?: 'Unspecified') ?></p>

            <p>Category: <?= e($product['category_name']) ?></p>

            <p style="margin-top:14px;line-height:1.7;">
                <?= e($product['description']) ?>
            </p>

        </div>

        <h2 style="margin-bottom:20px;">
            Compare Store Prices
        </h2>

        <?php if (!$offers): ?>

            <div class="card" style="padding:28px;">
                No available offers for this product.
            </div>

        <?php else: ?>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px;">

                <div class="card" style="padding:20px;">
                    <p class="text-muted">Available Offers</p>
                    <h2><?= count($offers) ?></h2>
                </div>

                <div class="card" style="padding:20px;">
                    <p class="text-muted">Lowest Total Price</p>
                    <h2 style="color:var(--ok);">
                        <?= money($offers[0]['total_price']) ?>
                    </h2>
                </div>

                <div class="card" style="padding:20px;">
                    <p class="text-muted">Potential Savings</p>
                    <h2 style="color:var(--violet);">
                        <?= money(
                            (float)$offers[count($offers)-1]['total_price']
                            - (float)$offers[0]['total_price']
                        ) ?>
                    </h2>
                </div>

            </div>

            <?php foreach ($offers as $index => $offer): ?>

                <article class="card"
                         style="padding:24px;margin-bottom:16px;<?= $index === 0 ? 'border:2px solid var(--ok);' : '' ?>">

                    <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;">

                        <?php
                        $image = $offer['image_path'] ?? '';

                        $validImage = preg_match(
                            '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                            $image
                        ) && is_file(__DIR__ . '/../../' . $image);
                        ?>

                        <?php if ($validImage): ?>

                            <img src="<?= e($image) ?>"
                                 alt="<?= e($offer['title']) ?>"
                                 style="width:100px;height:100px;object-fit: cover;border-radius:8px;">

                        <?php endif; ?>

                        <div style="flex:1;min-width:200px;">

                            <?php if ($index === 0): ?>

                                <span style="color:var(--ok);font-weight:bold;">
                                    BEST TOTAL PRICE
                                </span>

                            <?php endif; ?>

                            <h3 style="margin:8px 0;">
                                <?= e($offer['title']) ?>
                            </h3>

                            <p>Store: <?= e($offer['store_name']) ?></p>

                            <p class="text-muted">
                                <?= e($offer['condition_name']) ?>
                                |
                                <?= (int)$offer['stock'] ?> available
                            </p>

                        </div>

                        <div style="min-width:180px;">

                            <p>Product: <?= money($offer['price']) ?></p>

                            <p>Shipping: <?= money($offer['shipping_fee']) ?></p>

                            <h2 style="color:var(--violet);margin:8px 0;">
                                <?= money($offer['total_price']) ?>
                            </h2>

                        </div>

                        <a href="index.php?page=product&id=<?= (int)$offer['id'] ?>"
                           class="btn btn-primary">
                            View Product
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

            <p class="text-muted">
                Prices include standard shipping for one item.
                Offers are retrieved from Bidora's internal catalog.
            </p>

        <?php endif; ?>

    <?php endif; ?>

</div>

</main>

<script src="assets/vendor/zxing-browser.min.js"></script>

<script>

const input = document.getElementById('barcodeInput');
const video = document.getElementById('scannerVideo');
const status = document.getElementById('scannerStatus');
const startButton = document.getElementById('startCamera');
const stopButton = document.getElementById('stopCamera');
const imageInput = document.getElementById('barcodeImage');

let controls = null;
let completed = false;

function stopScanner() {

    if (controls) {
        controls.stop();
        controls = null;
    }

    if (video.srcObject) {

        video.srcObject.getTracks().forEach(track => {
            track.stop();
        });

        video.srcObject = null;
    }

    video.hidden = true;

    startButton.disabled = false;
    stopButton.disabled = true;
}

function submitBarcode(value) {

    if (completed) return;

    completed = true;

    input.value = String(value).trim();

    stopScanner();

    document.getElementById('barcodeForm').requestSubmit();
}

startButton.addEventListener('click', async () => {

    completed = false;

    if (!window.ZXingBrowser) {

        status.textContent =
            'Scanner library is unavailable. Enter the barcode manually.';

        return;
    }

    if (!navigator.mediaDevices?.getUserMedia) {

        status.textContent =
            'Camera access requires localhost or HTTPS.';

        return;
    }

    startButton.disabled = true;

    status.textContent = 'Opening camera...';

    try {

        const reader =
            new ZXingBrowser.BrowserMultiFormatReader();

        video.hidden = false;

        controls = await reader.decodeFromConstraints(

            {
                audio: false,
                video: {
                    facingMode: { ideal: 'environment' }
                }
            },

            video,

            (result, error, scannerControls) => {

                if (result && !completed) {

                    scannerControls.stop();

                    submitBarcode(result.getText());
                }
            }
        );

        if (completed) {
            stopScanner();
            return;
        }

        stopButton.disabled = false;

        status.textContent =
            'Point your camera at the product barcode.';

    } catch (error) {

        stopScanner();

        status.textContent =
            'Unable to access camera. Check browser permissions or enter the barcode manually.';
    }
});

stopButton.addEventListener('click', () => {

    stopScanner();

    status.textContent = 'Camera stopped.';
});

imageInput.addEventListener('change', async () => {

    const file = imageInput.files[0];

    if (!file) return;

    if (!window.ZXingBrowser) {

        status.textContent = 'Scanner library is unavailable.';
        return;
    }

    stopScanner();

    completed = false;

    if (file.size > 10 * 1024 * 1024) {

        status.textContent = 'Please select an image under 10 MB.';
        return;
    }

    const url = URL.createObjectURL(file);

    try {

        const reader =
            new ZXingBrowser.BrowserMultiFormatReader();

        const result = await reader.decodeFromImageUrl(url);

        submitBarcode(result.getText());

    } catch (error) {

        status.textContent =
            'No readable barcode found. Try a clearer image.';

    } finally {

        URL.revokeObjectURL(url);
    }
});

window.addEventListener('pagehide', stopScanner);

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
