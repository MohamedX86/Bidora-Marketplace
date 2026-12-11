<?php

require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../core/Auth.php';

class CartController
{
    private $cartModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
    }

    // Display shopping cart
    public function index()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $items = $this->cartModel->getItems($userId);

        $totals = $this->cartModel->getTotals($userId);

        $pageTitle = "Shopping Cart - Bidora";

        $csrfToken = Auth::csrfToken();

        $success = $_SESSION['cart_success'] ?? '';
        $error = $_SESSION['cart_error'] ?? '';

        unset($_SESSION['cart_success']);
        unset($_SESSION['cart_error']);

        require __DIR__ . '/../views/cart/index.php';
    }

    // Add product to cart
    public function add()
    {
        $this->validateRequest();

        try {

            $productId = $this->getProductId();

            $quantity = $this->getQuantity();

            $this->cartModel->addItem(
                Auth::id(),
                $productId,
                $quantity
            );

            $_SESSION['cart_success'] =
                "Product added to your cart successfully.";

            $this->redirectToCart();

        } catch (DomainException $exception) {

            $_SESSION['cart_error'] =
                $exception->getMessage();

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['cart_error'] =
                "Unable to add product to cart.";
        }

        $this->redirectToCart();
    }

    // Buy now - proceed directly to checkout
    public function buyNow()
    {
        $this->validateRequest();

        try {

            $userId = Auth::id();

            $productId = $this->getProductId();

            $quantity = $this->getQuantity();

            // Add the selected product

            $this->cartModel->addItem(
                $userId,
                $productId,
                $quantity
            );

            // Validate the shopping cart

            $totals = $this->cartModel->getTotals(
                $userId
            );

            if (empty($totals['can_checkout'])) {

                $_SESSION['cart_error'] =
                    "Please review your cart before checkout.";

                $this->redirectToCart();
            }

            // Remove outdated cart messages

            unset($_SESSION['cart_success']);
            unset($_SESSION['cart_error']);

            // Redirect directly to checkout

            $this->redirectToCheckout();

        } catch (DomainException $exception) {

            $_SESSION['cart_error'] =
                $exception->getMessage();

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['cart_error'] =
                "Unable to process your purchase.";
        }

        // Return to cart if an error occurs

        $this->redirectToCart();
    }

    // Update product quantity
    public function update()
    {
        $this->validateRequest();

        try {

            $productId = $this->getProductId();

            $quantity = $this->getQuantity();

            $this->cartModel->updateQuantity(
                Auth::id(),
                $productId,
                $quantity
            );

            $_SESSION['cart_success'] =
                "Cart quantity updated successfully.";

        } catch (DomainException $exception) {

            $_SESSION['cart_error'] =
                $exception->getMessage();

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['cart_error'] =
                "Unable to update cart quantity.";
        }

        $this->redirectToCart();
    }

    // Remove product from cart
    public function remove()
    {
        $this->validateRequest();

        try {

            $productId = $this->getProductId();

            $this->cartModel->removeItem(
                Auth::id(),
                $productId
            );

            $_SESSION['cart_success'] =
                "Product removed from your cart.";

        } catch (DomainException $exception) {

            $_SESSION['cart_error'] =
                $exception->getMessage();

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['cart_error'] =
                "Unable to remove product.";
        }

        $this->redirectToCart();
    }

    // Clear shopping cart
    public function clear()
    {
        $this->validateRequest();

        try {

            $this->cartModel->clearCart(
                Auth::id()
            );

            $_SESSION['cart_success'] =
                "Your shopping cart has been cleared.";

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['cart_error'] =
                "Unable to clear shopping cart.";
        }

        $this->redirectToCart();
    }

    // Validate authenticated POST requests
    private function validateRequest()
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);

            header('Allow: POST');

            exit('Method not allowed.');
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token)
            || !Auth::verifyCsrf($token)
        ) {

            $_SESSION['cart_error'] =
                "Invalid request. Please try again.";

            $this->redirectToCart();
        }
    }

    // Validate product ID
    private function getProductId()
    {
        $productId = filter_var(
            $_POST['product_id'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 4294967295
                ]
            ]
        );

        if ($productId === false) {

            throw new DomainException(
                "Invalid product."
            );
        }

        return $productId;
    }

    // Validate requested quantity
    private function getQuantity()
    {
        $quantity = filter_var(
            $_POST['quantity'] ?? 1,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 4294967295
                ]
            ]
        );

        if ($quantity === false) {

            throw new DomainException(
                "Please enter a valid quantity."
            );
        }

        return $quantity;
    }

    // Redirect to shopping cart
    private function redirectToCart()
    {
        header('Location: index.php?page=cart');

        exit;
    }

    // Redirect directly to checkout
    private function redirectToCheckout()
    {
        header('Location: index.php?page=checkout');

        exit;
    }
}
