<?php

require_once __DIR__ . '/../models/Seller.php';
require_once __DIR__ . '/../core/Auth.php';

class SellerController
{
    private $sellerModel;

    public function __construct()
    {
        $this->sellerModel = new Seller();
    }

    // Create seller store
    public function store()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $store = $this->sellerModel->getStore($userId);

        if ($store) {
            $this->redirect('sell');
        }

        $errors = [];
        $storeName = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $storeName = $this->postString('store_name');

            try {

                $this->validatePost();

                $this->sellerModel->createStore(
                    $userId,
                    $storeName
                );

                $_SESSION['seller_success'] =
                    "Your store has been created successfully.";

                $this->redirect('sell');

            } catch (Throwable $exception) {

                $errors[] = $this->errorMessage(
                    $exception
                );
            }
        }

        $csrfToken = Auth::csrfToken();

        $pageTitle = "Create Store - Bidora";

        require __DIR__ . '/../views/seller/store.php';
    }

    // Create product listing
    public function sell()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $store = $this->requireStore();

        $categories =
            $this->sellerModel->getCategories();

        $errors = [];

        $success = $_SESSION['seller_success'] ?? '';

        unset($_SESSION['seller_success']);

        $data = [
            'barcode' => '',
            'title' => '',
            'description' => '',
            'brand' => '',
            'category_id' => '',
            'sale_type' => 'fixed',
            'condition_name' => 'New',
            'price' => '',
            'original_price' => '',
            'stock' => '1',
            'shipping_fee' => '0',
            'auction_duration' => '7',
            'min_increment' => '10'
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $imagePaths = [];

            foreach ($data as $key => $value) {

                $data[$key] =
                    $this->postString($key, $value);
            }

            try {

                $this->validatePost();

                $imagePaths =
                    $this->uploadImages();

                $productId =
                    $this->sellerModel->createListing(
                        $userId,
                        $data,
                        $imagePaths
                    );

            } catch (Throwable $exception) {

                $this->deleteUploadedImages(
                    $imagePaths
                );

                $errors[] = $this->errorMessage(
                    $exception
                );
            }

            if (empty($errors)) {

                $_SESSION['seller_success'] =
                    "Your product has been published successfully.";

                $this->redirect('listings');
            }
        }

        $csrfToken = Auth::csrfToken();

        $pageTitle = "Sell an Item - Bidora";

        require __DIR__ . '/../views/seller/sell.php';
    }

    // Retrieve catalog data using barcode
    public function barcode()
    {
        header('Content-Type: application/json; charset=UTF-8');

        header('Cache-Control: no-store');

        if (!Auth::check()) {

            http_response_code(401);

            echo json_encode([
                'success' => false,
                'message' => 'Please sign in first.'
            ]);

            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

            http_response_code(405);

            header('Allow: GET');

            echo json_encode([
                'success' => false,
                'message' => 'Method not allowed.'
            ]);

            return;
        }

        if (!$this->sellerModel->getStore(Auth::id())) {

            http_response_code(403);

            echo json_encode([
                'success' => false,
                'message' => 'Please create a store first.'
            ]);

            return;
        }

        $barcode = $_GET['barcode'] ?? '';

        if (!is_string($barcode)) {
            $barcode = '';
        }

        $barcode = trim($barcode);

        if (
            $barcode === ''
            || mb_strlen($barcode) > 64
        ) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Please enter a valid barcode.'
            ]);

            return;
        }

        try {

            $product =
                $this->sellerModel->findByBarcode(
                    $barcode
                );

            if (!$product) {

                echo json_encode([
                    'success' => false,
                    'found' => false,
                    'message' =>
                        'Barcode not found. Enter the product details manually.'
                ]);

                return;
            }

            echo json_encode([
                'success' => true,
                'found' => true,
                'product' => [
                    'barcode' => $product['barcode'],
                    'title' => $product['name'],
                    'brand' => $product['brand'],
                    'description' => $product['description'],
                    'category_id' =>
                        (int) $product['category_id'],
                    'category_name' =>
                        $product['category_name']
                ]
            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'Unable to retrieve product information.'
            ]);
        }
    }

    // Display seller listings
    public function listings()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $store = $this->requireStore();

        $listings =
            $this->sellerModel->getListings($userId);

        $statistics =
            $this->sellerModel->getStatistics($userId);

        $success = $_SESSION['seller_success'] ?? '';
        $error = $_SESSION['seller_error'] ?? '';

        unset($_SESSION['seller_success']);
        unset($_SESSION['seller_error']);

        $csrfToken = Auth::csrfToken();

        $pageTitle = "Manage Listings - Bidora";

        require __DIR__ . '/../views/seller/listings.php';
    }

    // Edit seller listing
    public function edit()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $store = $this->requireStore();

        $productId = $this->validateId(
            $_GET['id'] ?? null
        );

        if ($productId === false) {

            $this->notFound();

            return;
        }

        $listing =
            $this->sellerModel->getListing(
                $userId,
                $productId
            );

        if (!$listing) {

            $this->notFound();

            return;
        }

        if ($listing['sale_type'] === 'auction') {

            $_SESSION['seller_error'] =
                "Auction listings cannot be edited here.";

            $this->redirect('listings');
        }

        $images =
            $this->sellerModel->getListingImages(
                $userId,
                $productId
            );

        $errors = [];

        $data = [
            'title' => $listing['title'],
            'description' => $listing['description'] ?? '',
            'price' => $listing['price'],
            'original_price' => $listing['original_price'] ?? '',
            'stock' => $listing['stock'],
            'condition_name' => $listing['condition_name'],
            'shipping_fee' => $listing['shipping_fee']
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            foreach ($data as $key => $value) {

                $data[$key] = $this->postString(
                    $key,
                    (string) $value
                );
            }

            try {

                $this->validatePost();

                $this->sellerModel->updateListing(
                    $userId,
                    $productId,
                    $data
                );

                $_SESSION['seller_success'] =
                    "Product updated successfully.";

                $this->redirect('listings');

            } catch (Throwable $exception) {

                $errors[] = $this->errorMessage(
                    $exception
                );
            }
        }

        $csrfToken = Auth::csrfToken();

        $pageTitle = "Edit Product - Bidora";

        require __DIR__ . '/../views/seller/edit.php';
    }

    // Activate or deactivate a listing
    public function changeStatus()
    {
        Auth::requireLogin();

        $this->requireStore();

        try {

            $this->validatePost();

            $productId = $this->validateId(
                $_POST['product_id'] ?? null
            );

            if ($productId === false) {

                throw new DomainException(
                    "Invalid product."
                );
            }

            $status = $this->postString('status');

            $this->sellerModel->changeListingStatus(
                Auth::id(),
                $productId,
                $status
            );

            $_SESSION['seller_success'] =
                "Product status updated successfully.";

        } catch (Throwable $exception) {

            $_SESSION['seller_error'] =
                $this->errorMessage($exception);
        }

        $this->redirect('listings');
    }

    // Display seller sales dashboard
    public function sales()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $store = $this->requireStore();

        $sales =
            $this->sellerModel->getSales($userId);

        $statistics =
            $this->sellerModel->getStatistics($userId);

        $paymentMethods =
            $this->getPaymentMethods();

        $shippingMethods =
            $this->getShippingMethods();

        $success = $_SESSION['seller_success'] ?? '';
        $error = $_SESSION['seller_error'] ?? '';

        unset($_SESSION['seller_success']);
        unset($_SESSION['seller_error']);

        $csrfToken = Auth::csrfToken();

        $pageTitle = "My Sales - Bidora";

        require __DIR__ . '/../views/seller/sales.php';
    }

    // Display details of an individual sale
    public function saleDetails()
    {
        Auth::requireLogin();

        $userId = Auth::id();

        $store = $this->requireStore();

        $orderItemId = $this->validateId(
            $_GET['id'] ?? null
        );

        if ($orderItemId === false) {

            $this->notFound();

            return;
        }

        $sale =
            $this->sellerModel->getSaleDetails(
                $userId,
                $orderItemId
            );

        if (!$sale) {

            $this->notFound();

            return;
        }

        $paymentMethods =
            $this->getPaymentMethods();

        $shippingMethods =
            $this->getShippingMethods();

        $transitions = [
            'pending' => 'packed',
            'packed' => 'shipped',
            'shipped' => 'delivered'
        ];

        $nextStatus = null;

        if ($sale['order_status'] === 'confirmed') {

            $nextStatus =
                $transitions[$sale['shipping_status']]
                ?? null;
        }

        $success = $_SESSION['seller_success'] ?? '';
        $error = $_SESSION['seller_error'] ?? '';

        unset($_SESSION['seller_success']);
        unset($_SESSION['seller_error']);

        $csrfToken = Auth::csrfToken();

        $pageTitle = "Sale Details - Bidora";

        require __DIR__ . '/../views/seller/sale_details.php';
    }

    // Update shipment progress
    public function updateShipment()
    {
        Auth::requireLogin();

        $this->requireStore();

        $orderItemId = $this->validateId(
            $_POST['order_item_id'] ?? null
        );

        if ($orderItemId === false) {

            $_SESSION['seller_error'] =
                "Invalid sale.";

            $this->redirect('sales');
        }

        try {

            $this->validatePost();

            $newStatus =
                $this->postString('status');

            $this->sellerModel->updateShipmentStatus(
                Auth::id(),
                $orderItemId,
                $newStatus
            );

            $_SESSION['seller_success'] =
                "Shipment status updated successfully.";

        } catch (Throwable $exception) {

            $_SESSION['seller_error'] =
                $this->errorMessage($exception);
        }

        $this->redirect(
            'sale&id=' . $orderItemId
        );
    }

    // Require an existing seller store
    private function requireStore()
    {
        Auth::requireLogin();

        $store = $this->sellerModel->getStore(
            Auth::id()
        );

        if (!$store) {

            $this->redirect('create_store');
        }

        return $store;
    }

    // Validate POST and CSRF token
    private function validatePost()
    {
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

            throw new DomainException(
                "Invalid request. Please try again."
            );
        }
    }

    // Validate numeric ID
    private function validateId($value)
    {
        return filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 4294967295
                ]
            ]
        );
    }

    // Safely retrieve a submitted value
    private function postString(
        $key,
        $default = ''
    ) {
        $value = $_POST[$key] ?? $default;

        return is_string($value)
            ? trim($value)
            : '';
    }

    // Upload product images
    private function uploadImages()
    {
        if (!isset($_FILES['images'])) {
            return [];
        }

        $files = $_FILES['images'];

        if (
            !isset(
                $files['name'],
                $files['tmp_name'],
                $files['size'],
                $files['error']
            )
            || !is_array($files['name'])
            || !is_array($files['tmp_name'])
            || !is_array($files['size'])
            || !is_array($files['error'])
        ) {

            throw new DomainException(
                "Invalid image upload."
            );
        }

        $count = count($files['name']);

        if ($count > 5) {

            throw new DomainException(
                "You can upload up to 5 images."
            );
        }

        $uploadDirectory =
            __DIR__ . '/../uploads/products/';

        if (!is_dir($uploadDirectory)) {

            if (
                !mkdir($uploadDirectory, 0755, true)
                && !is_dir($uploadDirectory)
            ) {

                throw new RuntimeException(
                    "Unable to create upload directory."
                );
            }
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $maximumSize = 5 * 1024 * 1024;

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $paths = [];

        try {

            for ($i = 0; $i < $count; $i++) {

                $error = $files['error'][$i] ?? null;

                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($error !== UPLOAD_ERR_OK) {

                    throw new DomainException(
                        "An image could not be uploaded."
                    );
                }

                $tmpName = $files['tmp_name'][$i] ?? '';

                if (
                    !is_string($tmpName)
                    || !is_uploaded_file($tmpName)
                ) {

                    throw new DomainException(
                        "Invalid uploaded file."
                    );
                }

                $size = filesize($tmpName);

                if (
                    $size === false
                    || $size < 1
                    || $size > $maximumSize
                ) {

                    throw new DomainException(
                        "Each image must be smaller than or equal to 5 MB."
                    );
                }

                $mime = $finfo->file($tmpName);

                if (!isset($allowedTypes[$mime])) {

                    throw new DomainException(
                        "Only JPG, PNG and WEBP images are allowed."
                    );
                }

                $imageInfo = @getimagesize($tmpName);

                if (
                    $imageInfo === false
                    || $imageInfo['mime'] !== $mime
                    || $imageInfo[0] < 1
                    || $imageInfo[1] < 1
                    || $imageInfo[0] > 8000
                    || $imageInfo[1] > 8000
                    || ($imageInfo[0] * $imageInfo[1]) > 25000000
                ) {

                    throw new DomainException(
                        "The uploaded file is not a supported image."
                    );
                }

                $extension = $allowedTypes[$mime];

                $filename =
                    bin2hex(random_bytes(16))
                    . '.'
                    . $extension;

                $destination =
                    $uploadDirectory . $filename;

                if (!move_uploaded_file(
                    $tmpName,
                    $destination
                )) {

                    throw new RuntimeException(
                        "Unable to save uploaded image."
                    );
                }

                $paths[] =
                    'uploads/products/' . $filename;
            }

            return $paths;

        } catch (Throwable $exception) {

            $this->deleteUploadedImages($paths);

            throw $exception;
        }
    }

    // Clean up uploaded files if listing creation fails
    private function deleteUploadedImages($paths)
    {
        foreach ($paths as $path) {

            if (
                !is_string($path)
                || !preg_match(
                    '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                    $path
                )
            ) {
                continue;
            }

            $absolutePath =
                __DIR__ . '/../' . $path;

            if (is_file($absolutePath)) {

                if (!@unlink($absolutePath)) {

                    error_log(
                        "Unable to remove uploaded image: "
                        . $absolutePath
                    );
                }
            }
        }
    }

    // Payment method labels
    private function getPaymentMethods()
    {
        return [
            'cash_on_delivery' =>
                'Cash on Delivery',

            'card_simulation' =>
                'Credit / Debit Card (Simulation)',

            'wallet_simulation' =>
                'Digital Wallet (Simulation)'
        ];
    }

    // Shipping method labels
    private function getShippingMethods()
    {
        return [
            'standard' => 'Standard Shipping',
            'express' => 'Express Shipping',
            'pickup' => 'Store Pickup'
        ];
    }

    // Safe error message
    private function errorMessage($exception)
    {
        if ($exception instanceof DomainException) {

            return $exception->getMessage();
        }

        error_log($exception->getMessage());

        return "Something went wrong. Please try again.";
    }

    // Redirect to seller page
    private function redirect($page)
    {
        header(
            'Location: index.php?page=' . $page,
            true,
            303
        );

        exit;
    }

    // Handle missing or unauthorized records
    private function notFound()
    {
        http_response_code(404);

        $pageTitle = "Not Found - Bidora";

        require __DIR__ . '/../views/layouts/header.php';

        echo '<main class="section">';
        echo '<div class="container">';

        echo '<div class="card"
                   style="padding:60px 24px;
                          text-align:center;">';

        echo '<h2>Record not found.</h2>';

        echo '<p class="text-muted"
                 style="margin:16px 0 24px;">
                 This record does not exist or is unavailable.
              </p>';

        echo '<a href="index.php?page=listings"
                 class="btn btn-primary">
                 Manage Listings
              </a>';

        echo '</div>';
        echo '</div>';
        echo '</main>';

        require __DIR__ . '/../views/layouts/footer.php';
    }
}
