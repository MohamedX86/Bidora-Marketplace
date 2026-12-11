<?php

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';

class HomeController
{
    private $productModel;
    private $categoryModel;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }

    public function index()
    {
        $pageTitle = "Bidora - Shop. Sell. Bid.";

        $categories = $this->categoryModel->getWithProductCount();

        $latestProducts = $this->productModel->getLatest(12);

        $liveAuctions = $this->productModel->getAuctions(8);

        $specialDeals = $this->productModel->getDeals(8);

        $totalProducts = $this->productModel->countAll();

        $liveAuctionCount = $this->productModel->countLiveAuctions();

        require __DIR__ . '/../views/home.php';
    }
}
