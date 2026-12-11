<?php

$pageTitle = 'Help Center - Bidora';

require __DIR__ . '/../layouts/header.php';

$topics = [

    [
        'How do I buy a product?',
        'Browse products, choose your preferred item, add it to your cart and complete checkout.',
        'products'
    ],

    [
        'How do auctions work?',
        'Place a valid bid before the auction ends. The highest eligible bidder wins and can complete the purchase.',
        'auctions'
    ],

    [
        'How do I sell an item?',
        'Create your store and list a product at a fixed price or as an auction.',
        'sell'
    ],

    [
        'How do I track my order?',
        'Open your purchase history and select an order to view payment and shipment information.',
        'orders'
    ],

    [
        'How do I compare prices?',
        'Scan or enter a barcode to compare available offers from stores registered on Bidora.',
        'barcode'
    ],

    [
        'How do payments work?',
        'Bidora is an educational marketplace. Card, wallet and shipping services are simulated. No real online payment is processed.',
        'products'
    ],

    [
        'How can I review a purchase?',
        'After your order is completed and delivered, open Reviews & Feedback.',
        'reviews'
    ],

    [
        'How do I personalize my feed?',
        'Choose your preferred categories, follow sellers and save searches to improve your recommendations.',
        'feed'
    ]
];

?>

<main class="section">
    <div class="container">

        <h1>Help Center</h1>

        <p class="text-muted" style="margin-bottom:28px;">
            Everything you need to know about shopping, selling and bidding.
        </p>

        <?php foreach ($topics as $topic): ?>

            <section class="card"
                     style="padding:24px;margin-bottom:16px;">

                <h2 style="font-size:20px;">
                    <?= htmlspecialchars($topic[0], ENT_QUOTES, 'UTF-8') ?>
                </h2>

                <p class="text-muted">
                    <?= htmlspecialchars($topic[1], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <a class="btn btn-outline"
                   href="index.php?page=<?= htmlspecialchars($topic[2], ENT_QUOTES, 'UTF-8') ?>">

                    Get Started

                </a>

            </section>

        <?php endforeach; ?>

    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>