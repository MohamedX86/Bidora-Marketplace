<?php

require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Auth.php';

require_once __DIR__ . '/../models/Auction.php';
require_once __DIR__ . '/../models/AuctionOrder.php';

class CheckoutController
{
    private $cartModel;
    private $orderModel;
    private $userModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
        $this->orderModel = new Order();
        $this->userModel = new User();
    }

    // Display checkout page
    public function index()
    {
        Auth::requireLogin();

        $buyerId = Auth::id();

        $user = $this->userModel->findById($buyerId);

        if (!$user) {

            Auth::logout();

            header('Location: index.php?page=login');

            exit;
        }

        $auctionId = null;
        $auction = null;

        if (isset($_GET['auction_id'])) {

            $auctionId = filter_var(
                $_GET['auction_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
            );

            $auction = $auctionId
                ? (new Auction())->getWonAuction($buyerId, $auctionId)
                : null;

            if (!$auction) {
                http_response_code(403);
                exit('Auction purchase is not authorized.');
            }

            if ($auction['order_id'] !== null) {
                header('Location: index.php?page=order&id=' . (int)$auction['order_id']);
                exit;
            }

            $items = [
                array_merge($auction, [
                    'product_id' => (int)$auction['product_id'],
                    'quantity' => 1,
                    'price' => $auction['winning_bid'],
                    'subtotal' => $auction['winning_bid'],
                    'shipping_total' => $auction['shipping_fee']
                ])
            ];

            $cartTotals = ['can_checkout' => true];

        } else {

            $items = $this->cartModel->getItems($buyerId);

            $cartTotals = $this->cartModel->getTotals($buyerId);
        }

        // Check whether the cart is ready

        if (
            empty($items)
            || !$cartTotals['can_checkout']
        ) {

            $_SESSION['cart_error'] =
                "Please review your cart before checkout.";

            header('Location: index.php?page=cart');

            exit;
        }

        $pageTitle = "Checkout - Bidora";

        $paymentMethods =
            $this->orderModel->getPaymentMethods();

        $shippingMethods =
            $this->orderModel->getShippingMethods();

        $errors = [];

        // Default checkout values

        $fullName = $user['name'];
        $phone = '';
        $city = '';
        $address = '';
        $notes = '';

        $paymentMethod = 'cash_on_delivery';
        $shippingMethod = 'standard';

        // Process checkout form

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $fullName = $this->getPostString('full_name');

            $phone = $this->getPostString('phone');

            $city = $this->getPostString('city');

            $address = $this->getPostString('address');

            $notes = $this->getPostString('notes');

            $paymentMethod =
                $this->getPostString('payment_method');

            $shippingMethod =
                $this->getPostString('shipping_method');

            $token = $_POST['csrf_token'] ?? '';

            // CSRF protection

            if (
                !is_string($token)
                || !Auth::verifyCsrf($token)
            ) {

                $errors[] =
                    "Invalid request. Please try again.";
            }

            // Validate full name

            if (
                mb_strlen($fullName) < 3
                || mb_strlen($fullName) > 120
            ) {

                $errors[] =
                    "Please enter a valid full name.";
            }

            // Validate phone number

            if (!preg_match(
                '/^[0-9+\s()-]{8,20}$/',
                $phone
            ) || strlen(preg_replace('/\D/', '', $phone)) < 8) {

                $errors[] =
                    "Please enter a valid phone number.";
            }

            // Validate city

            if (
                mb_strlen($city) < 2
                || mb_strlen($city) > 100
            ) {

                $errors[] =
                    "Please enter a valid city.";
            }

            // Validate shipping method

            if (!isset(
                $shippingMethods[$shippingMethod]
            )) {

                $errors[] =
                    "Please select a valid shipping method.";
            }

            // Validate shipping address

            if ($shippingMethod !== 'pickup') {

                if (
                    mb_strlen($address) < 10
                    || mb_strlen($address) > 500
                ) {

                    $errors[] =
                        "Please enter a complete shipping address.";
                }
            }

            if (mb_strlen($address) > 500) {

                $errors[] =
                    "Shipping address is too long.";
            }

            // Validate payment method

            if (!isset(
                $paymentMethods[$paymentMethod]
            )) {

                $errors[] =
                    "Please select a valid payment method.";
            }

            // Validate delivery notes

            if (mb_strlen($notes) > 500) {

                $errors[] =
                    "Delivery notes must not exceed 500 characters.";
            }

            // Create order if validation passes

            if (empty($errors)) {

                $shippingAddress =
                    "Full Name: " . $fullName . "\n"
                    . "Phone: " . $phone . "\n"
                    . "City: " . $city . "\n";

                if ($shippingMethod === 'pickup') {

                    $shippingAddress .=
                        "Delivery: Store Pickup\n";

                } else {

                    $shippingAddress .=
                        "Address: " . $address . "\n";
                }

                if ($notes !== '') {

                    $shippingAddress .=
                        "Notes: " . $notes;
                }

                try {

                    $orderId =
                        ($auctionId !== null
                            ? (new AuctionOrder())->createAuctionOrder(
                                $buyerId,
                                $auctionId,
                                $shippingAddress,
                                $paymentMethod,
                                $shippingMethod
                            )
                            : $this->orderModel->createOrder(
                                $buyerId,
                                $shippingAddress,
                                $paymentMethod,
                                $shippingMethod
                            ));

                    // Store latest successful order

                    $_SESSION['last_order_id'] =
                        $orderId;

                    // Redirect to order confirmation

                    header(
                        'Location: index.php?page=checkout_success&id='
                        . $orderId
                    );

                    exit;

                } catch (DomainException $exception) {

                    $errors[] =
                        $exception->getMessage();

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $errors[] =
                        "Unable to complete your order. Please try again.";
                }
            }
        }

        // Calculate totals for all shipping options

        $shippingOptions = [];

        foreach ($shippingMethods as $key => $label) {

            $shippingOptions[$key] =
                $this->orderModel->calculateTotals(
                    $items,
                    $key
                );
        }

        // Use standard shipping if an invalid option
        // was submitted

        $selectedShipping =
            isset($shippingMethods[$shippingMethod])
                ? $shippingMethod
                : 'standard';

        $totals =
            $shippingOptions[$selectedShipping];

        $csrfToken = Auth::csrfToken();

        require __DIR__
            . '/../views/checkout/index.php';
    }

    // Display successful order confirmation

    public function success()
    {
        Auth::requireLogin();

        $orderId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 4294967295
                ]
            ]
        );

        if ($orderId === false) {

            header('Location: index.php?page=orders');

            exit;
        }

        $buyerId = Auth::id();

        $order = $this->orderModel->getBuyerOrder(
            $buyerId,
            $orderId
        );

        // Prevent access to another user's order

        if (!$order) {

            http_response_code(404);

            $pageTitle = "Order Not Found - Bidora";

            require __DIR__
                . '/../views/layouts/header.php';

            echo '<main class="container section">';
            echo '<div class="empty-state">';
            echo '<h2>Order not found.</h2>';
            echo '<p>This order is not available.</p>';
            echo '<a href="index.php?page=orders"
                     class="btn btn-primary">
                     My Orders
                  </a>';
            echo '</div>';
            echo '</main>';

            require __DIR__
                . '/../views/layouts/footer.php';

            return;
        }

        $items = $this->orderModel->getOrderItems(
            $buyerId,
            $orderId
        );

        $paymentMethods =
            $this->orderModel->getPaymentMethods();

        $shippingMethods =
            $this->orderModel->getShippingMethods();

        $pageTitle = "Order Confirmation - Bidora";

        require __DIR__
            . '/../views/checkout/success.php';
    }

    // Safely read submitted text values

    private function getPostString($key)
    {
        $value = $_POST[$key] ?? '';

        return is_string($value)
            ? trim($value)
            : '';
    }
}
