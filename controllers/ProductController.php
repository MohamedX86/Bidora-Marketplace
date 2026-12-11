<?php

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';

class ProductController
{
    private $productModel;
    private $categoryModel;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }

    // Display products with search and filters
    public function index()
    {
        $pageTitle = "Shop Products - Bidora";

        $keyword = trim(
            (string) ($_GET['q'] ?? '')
        );

        $categoryId = max(
            0, (int) ($_GET['category'] ?? 0)
        );

        $minPrice = max(
            0, (float) ($_GET['min_price'] ?? 0)
        );

        $maxPrice = max(
            0, (float) ($_GET['max_price'] ?? 0)
        );

        $saleType = (string) ($_GET['sale_type'] ?? '');

        $sort = (string) ($_GET['sort'] ?? 'newest');

        if (!in_array($saleType, ['', 'fixed', 'auction'], true)) {
            $saleType = '';
        }

        if (!in_array(
            $sort,
            ['newest', 'price_low', 'price_high', 'name'],
            true
        )) {
            $sort = 'newest';
        }

        $storeId = max(
            0, (int) ($_GET['store_id'] ?? 0)
        );

        $dealsOnly = (($_GET['page'] ?? '') === 'deals');

        if ($dealsOnly) {
            $pageTitle = "Special Deals - Bidora";
        }

        $categories = $this->categoryModel->getAll();

        $products = $this->productModel->search(
            $keyword,
            $categoryId,
            $minPrice,
            $maxPrice,
            $saleType,
            $sort,
            $storeId,
            $dealsOnly
        );

        $totalResults = count($products);

        require __DIR__ . '/../views/products/index.php';
    }

    // Display individual product details
    public function details()
    {
        $id = (int) ($_GET['id'] ?? 0);

        $product = $id > 0
            ? $this->productModel->getById($id)
            : null;

        if (!$product) {

            http_response_code(404);

            $pageTitle = "Product Not Found - Bidora";

            require __DIR__ . '/../views/layouts/header.php';

            echo '<main class="container section">';
            echo '<div class="empty-state">';
            echo '<h2>Product not found</h2>';
            echo '<p>This product does not exist.</p>';
            echo '<a href="index.php?page=products"
                     class="btn btn-primary">Browse Products</a>';
            echo '</div>';
            echo '</main>';

            require __DIR__ . '/../views/layouts/footer.php';

            return;
        }

        $pageTitle = $product['title'] . " - Bidora";

        $similarProducts = $this->productModel->getSimilar($id, 4);

        $otherOffers = $this->productModel->countOtherOffers($id);

        require __DIR__ . '/../views/products/details.php';
    }
}
