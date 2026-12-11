<?php

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../core/Auth.php';

class OrderController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new Order();
    }

    // Display purchase history
    public function index()
    {
        Auth::requireLogin();

        $buyerId = Auth::id();

        $orders = $this->orderModel->getBuyerOrders(
            $buyerId
        );

        $paymentMethods =
            $this->orderModel->getPaymentMethods();

        $pageTitle = "My Orders - Bidora";

        require __DIR__
            . '/../views/orders/index.php';
    }

    // Display order details
    public function details()
    {
        Auth::requireLogin();

        $buyerId = Auth::id();

        // Validate order ID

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

            $this->notFound();

            return;
        }

        // Get order owned by current user

        $order = $this->orderModel->getBuyerOrder(
            $buyerId,
            $orderId
        );

        if (!$order) {

            $this->notFound();

            return;
        }

        // Get purchased products

        $items = $this->orderModel->getOrderItems(
            $buyerId,
            $orderId
        );

        // Calculate order summary

        $subtotal = 0;
        $shipping = 0;
        $totalItems = 0;

        foreach ($items as $item) {

            $subtotal += (float) $item['subtotal'];

            $shipping += (float) $item['shipping_total'];

            $totalItems += (int) $item['quantity'];
        }

        $totals = [
            'subtotal' => round($subtotal, 2),
            'shipping' => round($shipping, 2),
            'total' => $order['total'],
            'total_items' => $totalItems
        ];

        // Get readable payment and shipping names

        $paymentMethods =
            $this->orderModel->getPaymentMethods();

        $shippingMethods =
            $this->orderModel->getShippingMethods();

        $pageTitle = "Order #" . $orderId . " - Bidora";

        require __DIR__
            . '/../views/orders/details.php';
    }

    // Handle unavailable or unauthorized orders

    private function notFound()
    {
        http_response_code(404);

        $pageTitle = "Order Not Found - Bidora";

        require __DIR__
            . '/../views/layouts/header.php';

        echo '<main class="section">';

        echo '<div class="container">';

        echo '<div class="card"
                   style="padding: 60px 24px;
                          text-align: center;">';

        echo '<h2>Order not found.</h2>';

        echo '<p class="text-muted"
                 style="margin: 16px 0 24px;">
                 This order does not exist or is unavailable.
              </p>';

        echo '<a href="index.php?page=orders"
                 class="btn btn-primary">
                 Back to My Orders
              </a>';

        echo '</div>';

        echo '</div>';

        echo '</main>';

        require __DIR__
            . '/../views/layouts/footer.php';
    }
}
