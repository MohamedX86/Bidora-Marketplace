<?php

require_once __DIR__ . '/../../models/Category.php';

$categories = (new Category())->getWithProductCount();

$pageTitle = 'Categories - Bidora';

require __DIR__ . '/../layouts/header.php';

$validCover = function ($path) {
    return is_string($path)
        && preg_match('~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~', $path)
        && is_file(__DIR__ . '/../../' . $path);
};

?>

<main class="section">
    <div class="container">

        <div class="section-heading">
            <div>
                <h1>Categories</h1>
                <p>Pick a department to see every product and auction in it.</p>
            </div>
        </div>

        <div class="category-grid" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="index.php?page=products&amp;category=<?= (int) $category['id'] ?>">
                    <?php if ($validCover($category['cover_image'] ?? null)): ?>
                        <img src="<?= htmlspecialchars($category['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <span><?= (int) $category['product_count'] ?> listings</span>
                </a>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
