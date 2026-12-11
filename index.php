<?php

session_start();

date_default_timezone_set('Africa/Cairo');

require_once __DIR__ . '/core/Auth.php';

require_once __DIR__ . '/controllers/HomeController.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AccountController.php';
require_once __DIR__ . '/controllers/CartController.php';
require_once __DIR__ . '/controllers/CheckoutController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/SellerController.php';
require_once __DIR__ . '/controllers/AuctionController.php';

$page = $_GET['page'] ?? 'home';

require_once __DIR__ . '/controllers/BarcodeController.php';

switch ($page) {

    case 'barcode':
    case 'scan_barcode':
        (new BarcodeController())->index();
        break;


    // Home
    case 'home':
        (new HomeController())->index();
        break;

    // Products
    case 'deals':
    case 'products':
        (new ProductController())->index();
        break;

    case 'product':
        (new ProductController())->details();
        break;

    // Authentication
    case 'register':
        (new AuthController())->register();
        break;

    case 'login':
        (new AuthController())->login();
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    // Account
    case 'account':
        (new AccountController())->index();
        break;

    case 'edit_profile':
        (new AccountController())->edit();
        break;

    case 'change_password':
        (new AccountController())->password();
        break;

    // Shopping Cart
    case 'cart':
        (new CartController())->index();
        break;

    case 'cart_add':
        (new CartController())->add();
        break;

    case 'buy_now':
        (new CartController())->buyNow();
        break;

    case 'cart_update':
        (new CartController())->update();
        break;

    case 'cart_remove':
        (new CartController())->remove();
        break;

    case 'cart_clear':
        (new CartController())->clear();
        break;

    // Checkout
    case 'checkout':
        (new CheckoutController())->index();
        break;

    case 'checkout_success':
        (new CheckoutController())->success();
        break;

    // Orders
    case 'orders':
        (new OrderController())->index();
        break;

    case 'order':
        (new OrderController())->details();
        break;

    // Seller System
    case 'create_store':
        (new SellerController())->store();
        break;

    case 'sell':
        (new SellerController())->sell();
        break;

    case 'seller_barcode':
        (new SellerController())->barcode();
        break;

    case 'listings':
        (new SellerController())->listings();
        break;

    case 'edit_listing':
        (new SellerController())->edit();
        break;

    case 'listing_status':
        (new SellerController())->changeStatus();
        break;

    case 'sales':
        (new SellerController())->sales();
        break;

    case 'sale':
        (new SellerController())->saleDetails();
        break;

    case 'update_shipment':
        (new SellerController())->updateShipment();
        break;

    // Auctions
    case 'auctions':
        (new AuctionController())->index();
        break;

    case 'auction':
        (new AuctionController())->details();
        break;

    case 'auction_product':
        (new AuctionController())->fromProduct();
        break;

    case 'place_bid':
        (new AuctionController())->bid();
        break;

    case 'auction_status':
        (new AuctionController())->status();
        break;

    case 'my_bids':
        (new AuctionController())->myBids();
        break;

    case 'won_auctions':
        (new AuctionController())->won();
        break;

    case 'auction_checkout':
        (new AuctionController())->checkout();
        break;

    // Page Not Found


    case 'watchlist':
    case 'notifications':
    case 'followed_sellers':
    case 'saved_searches':
        require_once __DIR__ . '/controllers/EngagementController.php';
        (new EngagementController())->index($page);
        break;

    case 'engagement_action':
        require_once __DIR__ . '/controllers/EngagementController.php';
        (new EngagementController())->action();
        break;

    case 'notification_count':
        require_once __DIR__ . '/controllers/EngagementController.php';
        (new EngagementController())->notificationCount();
        break;


    case 'reviews':
    case 'feedback':
        require_once __DIR__ . '/controllers/CommunityController.php';
        (new CommunityController())->reviews();
        break;

    case 'submit_review':
        require_once __DIR__ . '/controllers/CommunityController.php';
        (new CommunityController())->submitReview();
        break;

    case 'feed':
    case 'my_feed':
        require_once __DIR__ . '/controllers/CommunityController.php';
        (new CommunityController())->feed();
        break;

    case 'save_interests':
        require_once __DIR__ . '/controllers/CommunityController.php';
        (new CommunityController())->saveInterests();
        break;


    case 'categories':
        require __DIR__ . '/views/categories/index.php';
        break;


    case 'help':
        require __DIR__ . '/views/help/index.php';
        break;




    default:

        http_response_code(404);

        $pageTitle = "Page Not Found - Bidora";

        require __DIR__ . '/views/layouts/header.php';

        echo '<main class="section">';
        echo '<div class="container">';

        echo '<div class="card"
                   style="padding:60px 24px;text-align:center;">';

        echo '<h1>404</h1>';

        echo '<h2>Page Not Found</h2>';

        echo '<p class="text-muted"
                 style="margin:16px 0 24px;">
                 The page you are looking for does not exist.
              </p>';

        echo '<a href="index.php?page=home"
                 class="btn btn-primary">
                 Back to Home
              </a>';

        echo '</div>';
        echo '</div>';
        echo '</main>';

        require __DIR__ . '/views/layouts/footer.php';

        break;
}
