<?php

require_once __DIR__ . '/../config/Database.php';

class Seller
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Get the user's store
    public function getStore($userId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM stores
             WHERE user_id = ?
             LIMIT 1"
        );

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Create a seller store
    public function createStore($userId, $name)
    {
        $name = trim($name);

        if (
            mb_strlen($name) < 3
            || mb_strlen($name) > 120
        ) {
            throw new DomainException(
                "Store name must contain 3 to 120 characters."
            );
        }

        if ($this->getStore($userId)) {
            throw new DomainException(
                "You already have a store."
            );
        }

        $stmt = $this->db->prepare(
            "INSERT INTO stores (user_id, name)
             VALUES (?, ?)"
        );

        $stmt->bind_param(
            "is",
            $userId,
            $name
        );

        try {

            $stmt->execute();

        } catch (mysqli_sql_exception $exception) {

            if ((int) $exception->getCode() === 1062) {
                throw new DomainException(
                    "You already have a store."
                );
            }

            throw $exception;
        }

        return (int) $this->db->insert_id;
    }

    // Get product categories
    public function getCategories()
    {
        $result = $this->db->query(
            "SELECT id, name FROM categories
             ORDER BY name ASC"
        );

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Search the internal catalog by barcode
    public function findByBarcode($barcode)
    {
        $barcode = trim($barcode);

        if (
            $barcode === ''
            || mb_strlen($barcode) > 64
        ) {
            return null;
        }

        $sql = "SELECT
                    c.*,
                    cat.name AS category_name
                FROM catalog c
                JOIN categories cat
                    ON c.category_id = cat.id
                WHERE c.barcode = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("s", $barcode);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Validate monetary values
    private function validateMoney(
        $value,
        $label,
        $allowZero = false
    ) {
        if (!is_scalar($value)) {
            throw new DomainException(
                "Invalid " . $label . "."
            );
        }

        $value = trim((string) $value);

        if (!preg_match(
            '/^\d{1,10}(\.\d{1,2})?$/',
            $value
        )) {
            throw new DomainException(
                "Invalid " . $label . "."
            );
        }

        $amount = (float) $value;

        if (
            $amount > 9999999999.99
            || (!$allowZero && $amount <= 0)
            || ($allowZero && $amount < 0)
        ) {
            throw new DomainException(
                "Invalid " . $label . "."
            );
        }

        return number_format(
            $amount,
            2,
            '.',
            ''
        );
    }

    // Validate listing data
    private function validateListing($data)
    {
        $title = trim($data['title'] ?? '');

        $description = trim(
            $data['description'] ?? ''
        );

        $brand = trim($data['brand'] ?? '');

        $barcode = trim($data['barcode'] ?? '');

        $saleType = $data['sale_type'] ?? 'fixed';

        $condition = $data['condition_name'] ?? 'New';

        $categoryId = filter_var(
            $data['category_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $stock = filter_var(
            $data['stock'] ?? 1,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 100000
                ]
            ]
        );

        if (
            mb_strlen($title) < 3
            || mb_strlen($title) > 200
        ) {
            throw new DomainException(
                "Product title must contain 3 to 200 characters."
            );
        }

        if (
            mb_strlen($description) < 10
            || mb_strlen($description) > 5000
        ) {
            throw new DomainException(
                "Description must contain 10 to 5000 characters."
            );
        }

        if (mb_strlen($brand) > 100) {
            throw new DomainException(
                "Brand name is too long."
            );
        }

        if (mb_strlen($barcode) > 64) {
            throw new DomainException(
                "Barcode is too long."
            );
        }

        if ($categoryId === false) {
            throw new DomainException(
                "Please select a valid category."
            );
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM categories
             WHERE id = ?"
        );

        $stmt->bind_param("i", $categoryId);
        $stmt->execute();

        if (!$stmt->get_result()->fetch_assoc()) {
            throw new DomainException(
                "Category not found."
            );
        }

        if (!in_array(
            $saleType,
            ['fixed', 'auction'],
            true
        )) {
            throw new DomainException(
                "Invalid listing type."
            );
        }

        if (!in_array(
            $condition,
            [
                'New',
                'Like New',
                'Used',
                'Refurbished'
            ],
            true
        )) {
            throw new DomainException(
                "Invalid product condition."
            );
        }

        if ($stock === false) {
            throw new DomainException(
                "Please enter a valid stock quantity."
            );
        }

        $price = $this->validateMoney(
            $data['price'] ?? '',
            'product price'
        );

        $shippingFee = $this->validateMoney(
            $data['shipping_fee'] ?? '0',
            'shipping fee',
            true
        );

        $originalPrice = null;

        if (
            isset($data['original_price'])
            && trim((string) $data['original_price']) !== ''
        ) {
            $originalPrice = $this->validateMoney(
                $data['original_price'],
                'original price'
            );

            if (
                (float) $originalPrice
                <= (float) $price
            ) {
                throw new DomainException(
                    "Original price must exceed the selling price."
                );
            }
        }

        $duration = null;
        $minIncrement = null;

        if ($saleType === 'auction') {

            $stock = 1;

            $originalPrice = null;

            $duration = filter_var(
                $data['auction_duration'] ?? null,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 30
                    ]
                ]
            );

            if ($duration === false) {
                throw new DomainException(
                    "Auction duration must be 1 to 30 days."
                );
            }

            $minIncrement = $this->validateMoney(
                $data['min_increment'] ?? '1',
                'minimum bid increment'
            );
        }

        return [
            'title' => $title,
            'description' => $description,
            'brand' => $brand,
            'barcode' => $barcode,
            'category_id' => $categoryId,
            'sale_type' => $saleType,
            'condition_name' => $condition,
            'stock' => $stock,
            'price' => $price,
            'original_price' => $originalPrice,
            'shipping_fee' => $shippingFee,
            'auction_duration' => $duration,
            'min_increment' => $minIncrement
        ];
    }

    // Find or create a catalog entry
    private function getCatalogId($data)
    {
        $barcode = $data['barcode'] !== ''
            ? $data['barcode']
            : null;

        if ($barcode !== null) {

            $existing = $this->findByBarcode(
                $barcode
            );

            if ($existing) {

                if (
                    (int) $existing['category_id']
                    !== (int) $data['category_id']
                ) {
                    throw new DomainException(
                        "The barcode belongs to a different category."
                    );
                }

                return (int) $existing['id'];
            }
        }

        $sql = "INSERT INTO catalog
                    (barcode, category_id,
                     name, brand, description)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        $categoryId = $data['category_id'];
        $title = $data['title'];
        $brand = $data['brand'];
        $description = $data['description'];

        $stmt->bind_param(
            "sisss",
            $barcode,
            $categoryId,
            $title,
            $brand,
            $description
        );

        $stmt->execute();

        return (int) $this->db->insert_id;
    }

    // Create a new product listing
    public function createListing(
        $userId,
        $data,
        $imagePaths = []
    ) {
        $store = $this->getStore($userId);

        if (!$store) {
            throw new DomainException(
                "Please create a store first."
            );
        }

        $data = $this->validateListing($data);

        $this->db->begin_transaction();

        try {

            $catalogId = $this->getCatalogId($data);

            $storeId = (int) $store['id'];

            $title = $data['title'];

            $description = $data['description'];

            $price = $data['price'];

            $originalPrice = $data['original_price'];

            $stock = $data['stock'];

            $saleType = $data['sale_type'];

            $condition = $data['condition_name'];

            $shippingFee = $data['shipping_fee'];

            $sql = "INSERT INTO products
                        (store_id, catalog_id, title,
                         description, price, original_price,
                         stock, sale_type, condition_name,
                         shipping_fee, status)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param(
                "iissssisss",
                $storeId,
                $catalogId,
                $title,
                $description,
                $price,
                $originalPrice,
                $stock,
                $saleType,
                $condition,
                $shippingFee
            );

            $stmt->execute();

            $productId = (int) $this->db->insert_id;

            // Create auction record when required
            if ($saleType === 'auction') {

                $duration = $data['auction_duration'];

                $increment = $data['min_increment'];

                $startsAt = date('Y-m-d H:i:s');

                $endsAt = date(
                    'Y-m-d H:i:s',
                    strtotime('+' . $duration . ' days')
                );

                $sql = "INSERT INTO auctions
                            (product_id, starting_price,
                             min_increment, starts_at,
                             ends_at, status)
                        VALUES (?, ?, ?, ?, ?, 'active')";

                $stmt = $this->db->prepare($sql);

                $stmt->bind_param(
                    "issss",
                    $productId,
                    $price,
                    $increment,
                    $startsAt,
                    $endsAt
                );

                $stmt->execute();
            }

            // Save uploaded image paths
            if (!empty($imagePaths)) {

                $this->saveImages(
                    $productId,
                    $imagePaths
                );
            }

            // Alert followers and matching saved searches
            $this->notifyNewListing(
                $productId,
                $storeId,
                $store['name'],
                $title,
                $saleType,
                $userId
            );

            $this->db->commit();

            return $productId;

        } catch (Throwable $exception) {

            $this->db->rollback();

            throw $exception;
        }
    }

    // Notify store followers and users whose saved searches match a new listing
    private function notifyNewListing(
        $productId,
        $storeId,
        $storeName,
        $title,
        $saleType,
        $sellerId
    ) {
        $link = $saleType === 'auction'
            ? 'index.php?page=auction_product&id=' . $productId
            : 'index.php?page=product&id=' . $productId;

        $label = $saleType === 'auction'
            ? ' started a new auction: '
            : ' just listed ';

        // Followers of this store
        $message = $storeName . $label . $title . '.';

        $stmt = $this->db->prepare(
            "INSERT INTO notifications
                (user_id, message, link)
             SELECT fs.user_id, ?, ?
             FROM followed_sellers fs
             WHERE fs.store_id = ?
             AND fs.user_id <> ?"
        );

        $stmt->bind_param(
            "ssii",
            $message,
            $link,
            $storeId,
            $sellerId
        );

        $stmt->execute();

        // Saved searches that match the new listing
        $stmt = $this->db->prepare(
            "INSERT INTO notifications
                (user_id, message, link)
             SELECT
                ss.user_id,
                CONCAT('New match for your saved search \"',
                       MIN(ss.query_text), '\": ', p.title, '.'),
                ?
             FROM saved_searches ss
             JOIN products p
                ON p.id = ?
             JOIN catalog c
                ON c.id = p.catalog_id
             WHERE ss.user_id <> ?
             AND (ss.category_id IS NULL
                  OR ss.category_id = c.category_id)
             AND (TRIM(ss.query_text) = ''
                  OR LOCATE(TRIM(ss.query_text), p.title) > 0
                  OR LOCATE(TRIM(ss.query_text), c.name) > 0
                  OR LOCATE(TRIM(ss.query_text),
                            COALESCE(c.brand, '')) > 0)
             AND ss.user_id NOT IN (
                SELECT fs.user_id
                FROM followed_sellers fs
                WHERE fs.store_id = ?
             )
             GROUP BY ss.user_id, p.title"
        );

        $stmt->bind_param(
            "siii",
            $link,
            $productId,
            $sellerId,
            $storeId
        );

        $stmt->execute();
    }

    // Save product image records
    private function saveImages(
        $productId,
        $imagePaths
    ) {
        if (count($imagePaths) > 5) {

            throw new DomainException(
                "A product can contain up to 5 images."
            );
        }

        $stmt = $this->db->prepare(
            "INSERT INTO product_images
                (product_id, image_path)
             VALUES (?, ?)"
        );

        foreach ($imagePaths as $path) {

            if (
                !is_string($path)
                || !preg_match(
                    '~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$~',
                    $path
                )
            ) {
                throw new DomainException(
                    "Invalid product image path."
                );
            }

            $stmt->bind_param(
                "is",
                $productId,
                $path
            );

            $stmt->execute();
        }
    }

    // Get seller listings
    public function getListings($userId)
    {
        $sql = "SELECT
                    p.*,
                    c.barcode,
                    c.brand,
                    cat.name AS category_name,
                    a.id AS auction_id,
                    a.starts_at,
                    a.ends_at,
                    a.status AS auction_status,
                    (
                        SELECT pi.image_path
                        FROM product_images pi
                        WHERE pi.product_id = p.id
                        ORDER BY pi.id ASC
                        LIMIT 1
                    ) AS image_path
                FROM products p
                JOIN stores s
                    ON p.store_id = s.id
                JOIN catalog c
                    ON p.catalog_id = c.id
                JOIN categories cat
                    ON c.category_id = cat.id
                LEFT JOIN auctions a
                    ON a.product_id = p.id
                WHERE s.user_id = ?
                ORDER BY p.created_at DESC, p.id DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Get one listing owned by the seller
    public function getListing($userId, $productId)
    {
        $sql = "SELECT
                    p.*,
                    c.barcode,
                    c.brand,
                    c.category_id,
                    cat.name AS category_name,
                    a.id AS auction_id,
                    a.starting_price,
                    a.min_increment,
                    a.starts_at,
                    a.ends_at,
                    a.status AS auction_status
                FROM products p
                JOIN stores s
                    ON p.store_id = s.id
                JOIN catalog c
                    ON p.catalog_id = c.id
                JOIN categories cat
                    ON c.category_id = cat.id
                LEFT JOIN auctions a
                    ON p.id = a.product_id
                WHERE s.user_id = ?
                AND p.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ii",
            $userId,
            $productId
        );

        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Get images belonging to an owned listing
    public function getListingImages(
        $userId,
        $productId
    ) {
        $sql = "SELECT pi.*
                FROM product_images pi
                JOIN products p
                    ON pi.product_id = p.id
                JOIN stores s
                    ON p.store_id = s.id
                WHERE s.user_id = ?
                AND p.id = ?
                ORDER BY pi.id";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ii",
            $userId,
            $productId
        );

        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Update a fixed-price listing
    public function updateListing(
        $userId,
        $productId,
        $data
    ) {
        $listing = $this->getListing(
            $userId,
            $productId
        );

        if (!$listing) {
            throw new DomainException(
                "Product not found."
            );
        }

        if ($listing['sale_type'] === 'auction') {
            throw new DomainException(
                "Auction listings cannot be edited here."
            );
        }

        // Keep shared catalog information unchanged
        $data['sale_type'] = 'fixed';

        $data['barcode'] = $listing['barcode'] ?? '';

        $data['brand'] = $listing['brand'] ?? '';

        $data['category_id'] = $listing['category_id'];

        $data = $this->validateListing($data);

        $title = $data['title'];

        $description = $data['description'];

        $price = $data['price'];

        $originalPrice = $data['original_price'];

        $stock = $data['stock'];

        $condition = $data['condition_name'];

        $shippingFee = $data['shipping_fee'];

        $sql = "UPDATE products p
                JOIN stores s
                    ON p.store_id = s.id
                SET p.title = ?,
                    p.description = ?,
                    p.price = ?,
                    p.original_price = ?,
                    p.stock = ?,
                    p.condition_name = ?,
                    p.shipping_fee = ?,
                    p.status = CASE
                        WHEN p.status = 'sold'
                        THEN 'inactive'
                        ELSE p.status
                    END
                WHERE p.id = ?
                AND s.user_id = ?
                AND p.sale_type = 'fixed'";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ssssissii",
            $title,
            $description,
            $price,
            $originalPrice,
            $stock,
            $condition,
            $shippingFee,
            $productId,
            $userId
        );

        return $stmt->execute();
    }

    // Activate or deactivate fixed-price products
    public function changeListingStatus(
        $userId,
        $productId,
        $status
    ) {
        if (!in_array(
            $status,
            ['active', 'inactive'],
            true
        )) {
            throw new DomainException(
                "Invalid listing status."
            );
        }

        $listing = $this->getListing(
            $userId,
            $productId
        );

        if (!$listing) {
            throw new DomainException(
                "Product not found."
            );
        }

        if ($listing['sale_type'] === 'auction') {
            throw new DomainException(
                "Auction status must be managed separately."
            );
        }

        if (
            $status === 'active'
            && (int) $listing['stock'] < 1
        ) {
            throw new DomainException(
                "Add stock before activating this product."
            );
        }

        $sql = "UPDATE products p
                JOIN stores s
                    ON p.store_id = s.id
                SET p.status = ?
                WHERE p.id = ?
                AND s.user_id = ?
                AND p.sale_type = 'fixed'
                AND (? = 'inactive' OR p.stock > 0)";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "siis",
            $status,
            $productId,
            $userId,
            $status
        );

        return $stmt->execute();
    }

    // Get seller sales
    public function getSales($userId)
    {
        $sql = "SELECT
                    oi.id AS order_item_id,
                    oi.order_id,
                    oi.product_id,
                    oi.quantity,
                    oi.unit_price,
                    oi.shipping_fee,
                    p.title,
                    o.status AS order_status,
                    o.created_at,
                    u.name AS buyer_name,
                    pay.method AS payment_method,
                    pay.status AS payment_status,
                    sh.method AS shipping_method,
                    sh.status AS shipping_status,
                    sh.tracking_code,
                    (oi.quantity * oi.unit_price)
                        AS subtotal,
                    (oi.quantity * oi.shipping_fee)
                        AS shipping_total,
                    (oi.quantity *
                        (oi.unit_price + oi.shipping_fee))
                        AS sale_total
                FROM order_items oi
                JOIN products p
                    ON oi.product_id = p.id
                JOIN stores s
                    ON p.store_id = s.id
                JOIN orders o
                    ON oi.order_id = o.id
                JOIN users u
                    ON o.buyer_id = u.id
                LEFT JOIN payments pay
                    ON pay.order_id = o.id
                LEFT JOIN shipments sh
                    ON sh.order_item_id = oi.id
                WHERE s.user_id = ?
                ORDER BY o.created_at DESC, oi.id DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Get a sale owned by the current seller
    public function getSaleDetails(
        $userId,
        $orderItemId
    ) {
        $sql = "SELECT
                    oi.*,
                    p.title,
                    p.condition_name,
                    o.buyer_id,
                    o.shipping_address,
                    o.created_at,
                    o.status AS order_status,
                    u.name AS buyer_name,
                    pay.method AS payment_method,
                    pay.status AS payment_status,
                    sh.id AS shipment_id,
                    sh.method AS shipping_method,
                    sh.status AS shipping_status,
                    sh.tracking_code,
                    sh.updated_at,
                    (oi.quantity * oi.unit_price)
                        AS subtotal,
                    (oi.quantity * oi.shipping_fee)
                        AS shipping_total,
                    (oi.quantity *
                        (oi.unit_price + oi.shipping_fee))
                        AS sale_total
                FROM order_items oi
                JOIN products p
                    ON oi.product_id = p.id
                JOIN stores s
                    ON p.store_id = s.id
                JOIN orders o
                    ON oi.order_id = o.id
                JOIN users u
                    ON o.buyer_id = u.id
                LEFT JOIN payments pay
                    ON pay.order_id = o.id
                LEFT JOIN shipments sh
                    ON sh.order_item_id = oi.id
                WHERE s.user_id = ?
                AND oi.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ii",
            $userId,
            $orderItemId
        );

        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Get seller dashboard statistics
    public function getStatistics($userId)
    {
        $listings = $this->getListings($userId);

        $sales = $this->getSales($userId);

        $statistics = [
            'total_listings' => count($listings),
            'active_listings' => 0,
            'sold_listings' => 0,
            'total_sales' => 0,
            'units_sold' => 0,
            'revenue' => 0,
            'paid_revenue' => 0,
            'pending_shipments' => 0,
            'delivered_shipments' => 0
        ];

        foreach ($listings as $listing) {

            if ($listing['status'] === 'active') {
                $statistics['active_listings']++;
            }

            if ($listing['status'] === 'sold') {
                $statistics['sold_listings']++;
            }
        }

        foreach ($sales as $sale) {

            if (
                $sale['order_status'] === 'cancelled'
                || $sale['shipping_status'] === 'cancelled'
            ) {
                continue;
            }

            $statistics['total_sales']++;

            $statistics['units_sold'] +=
                (int) $sale['quantity'];

            $statistics['revenue'] +=
                (float) $sale['subtotal'];

            if ($sale['payment_status'] === 'paid') {

                $statistics['paid_revenue'] +=
                    (float) $sale['subtotal'];
            }

            if (in_array(
                $sale['shipping_status'],
                ['pending', 'packed', 'shipped'],
                true
            )) {
                $statistics['pending_shipments']++;
            }

            if (
                $sale['shipping_status'] === 'delivered'
            ) {
                $statistics['delivered_shipments']++;
            }
        }

        $statistics['revenue'] = round(
            $statistics['revenue'],
            2
        );

        $statistics['paid_revenue'] = round(
            $statistics['paid_revenue'],
            2
        );

        return $statistics;
    }

    // Update shipment status
    public function updateShipmentStatus(
        $userId,
        $orderItemId,
        $newStatus
    ) {
        $transitions = [
            'pending' => 'packed',
            'packed' => 'shipped',
            'shipped' => 'delivered'
        ];

        $this->db->begin_transaction();

        try {

            $sale = $this->getSaleDetails(
                $userId,
                $orderItemId
            );

            if (!$sale || !$sale['shipment_id']) {
                throw new DomainException(
                    "Shipment not found."
                );
            }

            $orderId = (int) $sale['order_id'];

            // Serialize updates for the same order
            $stmt = $this->db->prepare(
                "SELECT status FROM orders
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $order = $stmt->get_result()->fetch_assoc();

            if (
                !$order
                || $order['status'] !== 'confirmed'
            ) {
                throw new DomainException(
                    "This order cannot be updated."
                );
            }

            $sql = "SELECT sh.id, sh.status
                    FROM shipments sh
                    JOIN order_items oi
                        ON sh.order_item_id = oi.id
                    JOIN products p
                        ON oi.product_id = p.id
                    JOIN stores s
                        ON p.store_id = s.id
                    WHERE oi.id = ?
                    AND s.user_id = ?
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param(
                "ii",
                $orderItemId,
                $userId
            );

            $stmt->execute();

            $shipment = $stmt->get_result()
                             ->fetch_assoc();

            if (!$shipment) {
                throw new DomainException(
                    "Shipment not found."
                );
            }

            $currentStatus = $shipment['status'];

            if (
                !isset($transitions[$currentStatus])
                || $transitions[$currentStatus]
                    !== $newStatus
            ) {
                throw new DomainException(
                    "Invalid shipment status transition."
                );
            }

            $shipmentId = (int) $shipment['id'];

            $stmt = $this->db->prepare(
                "UPDATE shipments
                 SET status = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "si",
                $newStatus,
                $shipmentId
            );

            $stmt->execute();

            // Notify the buyer about the shipment update

            $statusLabels = [
                'packed' => 'has been packed and is ready to ship',
                'shipped' => 'has been shipped',
                'delivered' => 'has been delivered'
            ];

            $buyerId = (int) $sale['buyer_id'];

            $message = 'Your item "' . $sale['title'] . '" '
                     . ($statusLabels[$newStatus] ?? 'was updated')
                     . '. Tracking: ' . $sale['tracking_code'] . '.';

            $link = 'index.php?page=order&id=' . $orderId;

            $stmt = $this->db->prepare(
                "INSERT INTO notifications
                    (user_id, message, link)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "iss",
                $buyerId,
                $message,
                $link
            );

            $stmt->execute();

            // Check whether every order item is delivered
            if ($newStatus === 'delivered') {

                $sql = "SELECT COUNT(*) AS remaining
                        FROM order_items oi
                        LEFT JOIN shipments sh
                            ON sh.order_item_id = oi.id
                        WHERE oi.order_id = ?
                        AND (
                            sh.id IS NULL
                            OR sh.status IS NULL
                            OR sh.status <> 'delivered'
                        )";

                $stmt = $this->db->prepare($sql);

                $stmt->bind_param("i", $orderId);
                $stmt->execute();

                $result = $stmt->get_result()
                               ->fetch_assoc();

                if ((int) $result['remaining'] === 0) {

                    // Complete simulated cash payment
                    $stmt = $this->db->prepare(
                        "UPDATE payments
                         SET status = 'paid'
                         WHERE order_id = ?
                         AND method = 'cash_on_delivery'
                         AND status = 'pending'"
                    );

                    $stmt->bind_param("i", $orderId);
                    $stmt->execute();

                    // Complete order when payment is paid
                    $stmt = $this->db->prepare(
                        "UPDATE orders o
                         JOIN payments pay
                             ON pay.order_id = o.id
                         SET o.status = 'completed'
                         WHERE o.id = ?
                         AND o.status = 'confirmed'
                         AND pay.status = 'paid'"
                    );

                    $stmt->bind_param("i", $orderId);
                    $stmt->execute();
                }
            }

            $this->db->commit();

            return true;

        } catch (Throwable $exception) {

            $this->db->rollback();

            throw $exception;
        }
    }
}
