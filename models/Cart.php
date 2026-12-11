<?php

require_once __DIR__ . '/../config/Database.php';

class Cart
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Get all cart items for a user
    public function getItems($userId)
    {
        $sql = "SELECT
                    ci.product_id,
                    ci.quantity,
                    p.title,
                    p.price,
                    p.original_price,
                    p.stock,
                    p.shipping_fee,
                    p.status,
                    p.sale_type,
                    p.condition_name,
                    c.brand,
                    c.barcode,
                    s.name AS store_name,
                    s.user_id AS seller_id,
                    (p.price * ci.quantity) AS subtotal,
                    (p.shipping_fee * ci.quantity) AS shipping_total
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                JOIN catalog c ON p.catalog_id = c.id
                JOIN stores s ON p.store_id = s.id
                WHERE ci.user_id = ?
                ORDER BY ci.product_id DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get one cart item
    public function getItem($userId, $productId)
    {
        $sql = "SELECT *
                FROM cart_items
                WHERE user_id = ?
                AND product_id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("ii", $userId, $productId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Add product to cart
    public function addItem($userId, $productId, $quantity = 1)
    {
        return $this->saveQuantity(
            $userId,
            $productId,
            $quantity,
            true
        );
    }

    // Update existing product quantity
    public function updateQuantity($userId, $productId, $quantity)
    {
        return $this->saveQuantity(
            $userId,
            $productId,
            $quantity,
            false
        );
    }

    // Validate product and save quantity
    private function saveQuantity(
        $userId,
        $productId,
        $quantity,
        $increment
    ) {
        $quantity = (int) $quantity;

        if ($quantity < 1) {
            throw new DomainException(
                "Quantity must be at least 1."
            );
        }

        $this->db->begin_transaction();

        try {

            $sql = "SELECT
                        p.id,
                        p.stock,
                        p.status,
                        p.sale_type,
                        s.user_id AS seller_id
                    FROM products p
                    JOIN stores s ON p.store_id = s.id
                    WHERE p.id = ?
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param("i", $productId);
            $stmt->execute();

            $product = $stmt->get_result()->fetch_assoc();

            if (!$product) {
                throw new DomainException(
                    "Product not found."
                );
            }

            if ($product['status'] !== 'active') {
                throw new DomainException(
                    "This product is no longer available."
                );
            }

            if ($product['sale_type'] !== 'fixed') {
                throw new DomainException(
                    "Auction products cannot be added to the cart."
                );
            }

            if ((int) $product['seller_id'] === (int) $userId) {
                throw new DomainException(
                    "You cannot purchase your own product."
                );
            }

            $sql = "SELECT quantity
                    FROM cart_items
                    WHERE user_id = ?
                    AND product_id = ?
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param("ii", $userId, $productId);
            $stmt->execute();

            $existingItem =
                $stmt->get_result()->fetch_assoc();

            if (!$increment && !$existingItem) {
                throw new DomainException(
                    "Cart item not found."
                );
            }

            if ($increment && $existingItem) {

                $quantity += (int) $existingItem['quantity'];

            }

            if ($quantity > (int) $product['stock']) {
                throw new DomainException(
                    "Requested quantity exceeds available stock."
                );
            }

            $sql = "INSERT INTO cart_items
                        (user_id, product_id, quantity)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        quantity = VALUES(quantity)";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param(
                "iii",
                $userId,
                $productId,
                $quantity
            );

            $stmt->execute();

            $this->db->commit();

            return true;

        } catch (Throwable $exception) {

            $this->db->rollback();

            throw $exception;
        }
    }

    // Remove product from cart
    public function removeItem($userId, $productId)
    {
        $sql = "DELETE FROM cart_items
                WHERE user_id = ?
                AND product_id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("ii", $userId, $productId);

        return $stmt->execute();
    }

    // Remove all items from cart
    public function clearCart($userId)
    {
        $sql = "DELETE FROM cart_items
                WHERE user_id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);

        return $stmt->execute();
    }

    // Get total product quantity in cart
    public function getCount($userId)
    {
        $sql = "SELECT COALESCE(SUM(quantity), 0)
                    AS total_items
                FROM cart_items
                WHERE user_id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();

        return (int) $result['total_items'];
    }

    // Calculate cart totals
    public function getTotals($userId)
    {
        $items = $this->getItems($userId);

        $subtotal = 0;
        $shipping = 0;
        $totalItems = 0;
        $canCheckout = !empty($items);

        foreach ($items as $item) {

            $quantity = (int) $item['quantity'];

            $subtotal += (float) $item['subtotal'];

            $shipping += (float) $item['shipping_total'];

            $totalItems += $quantity;

            if (
                $item['status'] !== 'active'
                || $item['sale_type'] !== 'fixed'
                || $quantity > (int) $item['stock']
                || (int) $item['seller_id'] === (int) $userId
            ) {
                $canCheckout = false;
            }
        }

        return [
            'subtotal' => round($subtotal, 2),
            'shipping' => round($shipping, 2),
            'total' => round($subtotal + $shipping, 2),
            'total_items' => $totalItems,
            'can_checkout' => $canCheckout
        ];
    }
}
