<?php

require_once __DIR__ . '/../config/Database.php';

class Product
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Get latest products (one card per product: the lowest-priced store offer)
    public function getLatest($limit = 12)
    {
        $sql = "SELECT x.*
                FROM (
                    SELECT p.*, c.brand, c.barcode,
                           cat.name AS category_name,
                           s.name AS store_name,
                           (
                               SELECT pi.image_path
                               FROM product_images pi
                               WHERE pi.product_id = p.id
                               ORDER BY pi.id ASC
                               LIMIT 1
                           ) AS image_path,
                           ROW_NUMBER() OVER (
                               PARTITION BY p.catalog_id
                               ORDER BY (p.price + p.shipping_fee) ASC, p.id ASC
                           ) AS offer_rank,
                           COUNT(*) OVER (
                               PARTITION BY p.catalog_id
                           ) AS offer_count,
                           MAX(p.id) OVER (
                               PARTITION BY p.catalog_id
                           ) AS latest_id
                    FROM products p
                    JOIN catalog c ON p.catalog_id = c.id
                    JOIN categories cat ON c.category_id = cat.id
                    JOIN stores s ON p.store_id = s.id
                    WHERE p.status = 'active'
                    AND p.sale_type = 'fixed'
                    AND p.stock > 0
                ) x
                WHERE x.offer_rank = 1
                ORDER BY x.latest_id DESC
                LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Count auctions that are running right now
    public function countLiveAuctions()
    {
        $sql = "SELECT COUNT(*) AS total
                FROM auctions a
                JOIN products p ON p.id = a.product_id
                WHERE a.status = 'active'
                AND p.status = 'active'
                AND a.starts_at <= NOW()
                AND a.ends_at > NOW()";

        return (int) ($this->db->query($sql)->fetch_assoc()['total'] ?? 0);
    }

    // Get similar products from the same category (one per product)
    public function getSimilar($productId, $limit = 4)
    {
        $sql = "SELECT x.*
                FROM (
                    SELECT p.*, c.brand,
                           cat.name AS category_name,
                           s.name AS store_name,
                           (
                               SELECT pi.image_path
                               FROM product_images pi
                               WHERE pi.product_id = p.id
                               ORDER BY pi.id ASC
                               LIMIT 1
                           ) AS image_path,
                           ROW_NUMBER() OVER (
                               PARTITION BY p.catalog_id
                               ORDER BY (p.price + p.shipping_fee) ASC, p.id ASC
                           ) AS offer_rank,
                           COUNT(*) OVER (
                               PARTITION BY p.catalog_id
                           ) AS offer_count
                    FROM products p
                    JOIN catalog c ON p.catalog_id = c.id
                    JOIN categories cat ON c.category_id = cat.id
                    JOIN stores s ON p.store_id = s.id
                    JOIN products cur ON cur.id = ?
                    JOIN catalog cc ON cc.id = cur.catalog_id
                    WHERE p.status = 'active'
                    AND p.sale_type = 'fixed'
                    AND p.stock > 0
                    AND c.category_id = cc.category_id
                    AND p.catalog_id <> cur.catalog_id
                ) x
                WHERE x.offer_rank = 1
                ORDER BY x.offer_count DESC, x.id ASC
                LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $productId, $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Count other stores selling the same product (same barcode)
    public function countOtherOffers($productId)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM products p
                JOIN products cur ON cur.id = ?
                WHERE p.catalog_id = cur.catalog_id
                AND p.id <> cur.id
                AND p.status = 'active'
                AND p.sale_type = 'fixed'
                AND p.stock > 0";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        return (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }

    // Get active auctions
    public function getAuctions($limit = 8)
    {
        $sql = "SELECT p.*, a.id AS auction_id,
                       a.starting_price, a.ends_at,
                       (SELECT MAX(b.amount) FROM bids b
                        WHERE b.auction_id = a.id) AS current_bid,
                       (SELECT COUNT(*) FROM bids b
                        WHERE b.auction_id = a.id) AS bid_count,
                       s.name AS store_name,
                       cat.name AS category_name,
                       c.brand,
                       (
                           SELECT pi.image_path
                           FROM product_images pi
                           WHERE pi.product_id = p.id
                           ORDER BY pi.id ASC
                           LIMIT 1
                       ) AS image_path
                FROM products p
                JOIN auctions a ON a.product_id = p.id
                JOIN stores s ON p.store_id = s.id
                JOIN catalog c ON p.catalog_id = c.id
                JOIN categories cat ON c.category_id = cat.id
                WHERE p.status = 'active'
                AND p.sale_type = 'auction'
                AND a.status = 'active'
                AND a.starts_at <= NOW()
                AND a.ends_at > NOW()
                ORDER BY a.ends_at ASC
                LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get discounted products
    public function getDeals($limit = 8)
    {
        $sql = "SELECT p.*, s.name AS store_name,
                       c.brand,
                       cat.name AS category_name,
                       (
                           SELECT pi.image_path
                           FROM product_images pi
                           WHERE pi.product_id = p.id
                           ORDER BY pi.id ASC
                           LIMIT 1
                       ) AS image_path,
                       ROUND(
                           (p.original_price - p.price)
                           / NULLIF(p.original_price, 0) * 100
                       ) AS discount_percentage
                FROM products p
                JOIN stores s ON p.store_id = s.id
                JOIN catalog c ON p.catalog_id = c.id
                JOIN categories cat ON c.category_id = cat.id
                WHERE p.status = 'active'
                AND p.sale_type = 'fixed'
                AND p.stock > 0
                AND p.original_price > p.price
                ORDER BY discount_percentage DESC
                LIMIT ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get product details
    public function getById($id)
    {
        $sql = "SELECT p.*, c.barcode, c.brand,
                       cat.name AS category_name,
                       s.name AS store_name,
                       s.user_id AS seller_id,
                       (
                           SELECT pi.image_path
                           FROM product_images pi
                           WHERE pi.product_id = p.id
                           ORDER BY pi.id ASC
                           LIMIT 1
                       ) AS image_path
                FROM products p
                JOIN catalog c ON p.catalog_id = c.id
                JOIN categories cat ON c.category_id = cat.id
                JOIN stores s ON p.store_id = s.id
                WHERE p.id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $product = $stmt->get_result()->fetch_assoc();

        if (!$product) {
            return null;
        }

        // Retrieve all product images
        $product['images'] = $this->getImages($id);

        return $product;
    }

    // Get all images for a product
    public function getImages($productId)
    {
        $sql = "SELECT id, product_id, image_path
                FROM product_images
                WHERE product_id = ?
                ORDER BY id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Count active listings
    public function countAll()
    {
        $result = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM products
             WHERE status = 'active'"
        );

        return (int) $result->fetch_assoc()['total'];
    }

    // Search and filter products
    public function search(
        $keyword = '',
        $categoryId = 0,
        $minPrice = 0,
        $maxPrice = 0,
        $saleType = '',
        $sort = 'newest',
        $storeId = 0,
        $dealsOnly = false
    ) {
        $sql = "SELECT p.*, c.brand, c.barcode,
                       cat.name AS category_name,
                       s.name AS store_name,
                       (
                           SELECT pi.image_path
                           FROM product_images pi
                           WHERE pi.product_id = p.id
                           ORDER BY pi.id ASC
                           LIMIT 1
                       ) AS image_path
                FROM products p
                JOIN catalog c ON p.catalog_id = c.id
                JOIN categories cat ON c.category_id = cat.id
                JOIN stores s ON p.store_id = s.id
                LEFT JOIN auctions a ON a.product_id = p.id
                WHERE p.status = 'active'
                AND p.stock > 0
                AND (
                    p.sale_type = 'fixed'
                    OR (
                        p.sale_type = 'auction'
                        AND a.status = 'active'
                        AND a.starts_at <= NOW()
                        AND a.ends_at > NOW()
                    )
                )";

        $params = [];
        $types = "";

        // Search by title, brand or description
        if ($keyword !== '') {
            $sql .= " AND (
                p.title LIKE ?
                OR c.brand LIKE ?
                OR p.description LIKE ?
            )";

            $search = "%" . $keyword . "%";

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= "sss";
        }

        // Filter by category
        if ($categoryId > 0) {
            $sql .= " AND c.category_id = ?";
            $params[] = $categoryId;
            $types .= "i";
        }

        // Minimum price
        if ($minPrice > 0) {
            $sql .= " AND p.price >= ?";
            $params[] = $minPrice;
            $types .= "d";
        }

        // Maximum price
        if ($maxPrice > 0) {
            $sql .= " AND p.price <= ?";
            $params[] = $maxPrice;
            $types .= "d";
        }

        // Filter by sale type
        if (in_array($saleType, ['fixed', 'auction'], true)) {
            $sql .= " AND p.sale_type = ?";
            $params[] = $saleType;
            $types .= "s";
        }

        if ($storeId > 0) {
            $sql .= " AND p.store_id = ?";
            $params[] = $storeId;
            $types .= "i";
        }

        if ($dealsOnly) {
            $sql .= " AND p.sale_type = 'fixed'
                      AND p.original_price > p.price";
        }

        // Sort products
        switch ($sort) {
            case 'price_low':
                $sql .= " ORDER BY p.price ASC";
                break;

            case 'price_high':
                $sql .= " ORDER BY p.price DESC";
                break;

            case 'name':
                $sql .= " ORDER BY p.title ASC";
                break;

            default:
                // Newest first, showing each product once before repeating other stores' offers
                $sql .= " ORDER BY DATE(p.created_at) DESC,
                          (SELECT COUNT(*) FROM products p3
                           WHERE p3.catalog_id = p.catalog_id
                           AND p3.id > p.id) ASC,
                          p.id DESC";
                break;
        }

        $stmt = $this->db->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
