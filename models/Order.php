<?php

require_once __DIR__ . '/../config/Database.php';

class Order
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Available payment methods
    public function getPaymentMethods()
    {
        return [
            'cash_on_delivery' => 'Cash on Delivery',
            'card_simulation' => 'Credit / Debit Card (Simulation)',
            'wallet_simulation' => 'Digital Wallet (Simulation)'
        ];
    }

    // Available shipping methods
    public function getShippingMethods()
    {
        return [
            'standard' => 'Standard Shipping',
            'express' => 'Express Shipping',
            'pickup' => 'Store Pickup'
        ];
    }

    // Calculate shipping multiplier
    private function shippingMultiplier($method)
    {
        switch ($method) {

            case 'standard':
                return 1;

            case 'express':
                return 2;

            case 'pickup':
                return 0;

            default:
                throw new DomainException(
                    "Invalid shipping method."
                );
        }
    }

    // Convert money to integer cents
    private function toCents($amount)
    {
        return (int) round((float) $amount * 100);
    }

    // Convert cents to decimal string
    private function fromCents($amount)
    {
        return number_format($amount / 100, 2, '.', '');
    }

    // Generate order summary
    public function calculateTotals(
        $items,
        $shippingMethod = 'standard'
    ) {
        $multiplier = $this->shippingMultiplier(
            $shippingMethod
        );

        $subtotal = 0;
        $shipping = 0;
        $totalItems = 0;

        foreach ($items as $item) {

            $quantity = (int) $item['quantity'];

            $subtotal +=
                $this->toCents($item['price'])
                * $quantity;

            $shipping +=
                $this->toCents($item['shipping_fee'])
                * $quantity
                * $multiplier;

            $totalItems += $quantity;
        }

        return [
            'subtotal' => $this->fromCents($subtotal),
            'shipping' => $this->fromCents($shipping),
            'total' => $this->fromCents($subtotal + $shipping),
            'total_items' => $totalItems
        ];
    }

    // Create an order from the shopping cart
    public function createOrder(
        $buyerId,
        $shippingAddress,
        $paymentMethod,
        $shippingMethod
    ) {
        $paymentMethods = $this->getPaymentMethods();

        if (!isset($paymentMethods[$paymentMethod])) {

            throw new DomainException(
                "Invalid payment method."
            );
        }

        $multiplier = $this->shippingMultiplier(
            $shippingMethod
        );

        if (trim($shippingAddress) === '') {

            throw new DomainException(
                "Shipping or contact information is required."
            );
        }

        $this->db->begin_transaction();

        try {

            // Lock buyer account during checkout

            $stmt = $this->db->prepare(
                "SELECT id FROM users
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $buyerId);
            $stmt->execute();

            if (!$stmt->get_result()->fetch_assoc()) {

                throw new DomainException(
                    "Buyer account not found."
                );
            }

            // Lock cart items and current product data

            $sql = "SELECT
                        ci.product_id,
                        ci.quantity,
                        p.title,
                        p.price,
                        p.shipping_fee,
                        p.stock,
                        p.status,
                        p.sale_type,
                        s.user_id AS seller_id
                    FROM cart_items ci
                    JOIN products p
                        ON ci.product_id = p.id
                    JOIN stores s
                        ON p.store_id = s.id
                    WHERE ci.user_id = ?
                    ORDER BY ci.product_id
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param("i", $buyerId);
            $stmt->execute();

            $items = $stmt->get_result()
                          ->fetch_all(MYSQLI_ASSOC);

            if (empty($items)) {

                throw new DomainException(
                    "Your shopping cart is empty."
                );
            }

            // Validate all products before checkout

            foreach ($items as $item) {

                if ($item['status'] !== 'active') {

                    throw new DomainException(
                        $item['title']
                        . " is no longer available."
                    );
                }

                if ($item['sale_type'] !== 'fixed') {

                    throw new DomainException(
                        "Auction products require a separate purchase process."
                    );
                }

                if (
                    (int) $item['quantity'] < 1
                    || (int) $item['quantity']
                        > (int) $item['stock']
                ) {

                    throw new DomainException(
                        "Insufficient stock for "
                        . $item['title']
                        . "."
                    );
                }

                if (
                    (int) $item['seller_id']
                    === (int) $buyerId
                ) {

                    throw new DomainException(
                        "You cannot purchase your own products."
                    );
                }
            }

            // Calculate final totals on the server

            $totals = $this->calculateTotals(
                $items,
                $shippingMethod
            );

            $total = $totals['total'];

            // DECIMAL(12,2) database limit

            if ((float) $total > 9999999999.99) {

                throw new DomainException(
                    "Order total exceeds the allowed limit."
                );
            }

            // Create main order

            $sql = "INSERT INTO orders
                        (buyer_id, total,
                         shipping_address, status)
                    VALUES (?, ?, ?, 'confirmed')";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param(
                "iss",
                $buyerId,
                $total,
                $shippingAddress
            );

            $stmt->execute();

            $orderId = (int) $this->db->insert_id;

            // Prepare order item statement

            $itemStmt = $this->db->prepare(
                "INSERT INTO order_items
                    (order_id, product_id, auction_id,
                     quantity, unit_price, shipping_fee)
                 VALUES (?, ?, NULL, ?, ?, ?)"
            );

            // Prepare stock update statement

            $stockStmt = $this->db->prepare(
                "UPDATE products
                 SET stock = stock - ?
                 WHERE id = ?
                 AND stock >= ?
                 AND status = 'active'
                 AND sale_type = 'fixed'"
            );

            // Prepare sold status statement

            $soldStmt = $this->db->prepare(
                "UPDATE products
                 SET status = 'sold'
                 WHERE id = ?
                 AND stock = 0"
            );

            // Prepare shipment statement

            $shipmentStmt = $this->db->prepare(
                "INSERT INTO shipments
                    (order_item_id, method,
                     tracking_code, status)
                 VALUES (?, ?, ?, 'pending')"
            );

            foreach ($items as $item) {

                $productId = (int) $item['product_id'];

                $quantity = (int) $item['quantity'];

                $unitPrice = $item['price'];

                // Shipping fee per unit

                $shippingFee = $this->fromCents(
                    $this->toCents($item['shipping_fee'])
                    * $multiplier
                );

                // Save purchased item

                $itemStmt->bind_param(
                    "iiiss",
                    $orderId,
                    $productId,
                    $quantity,
                    $unitPrice,
                    $shippingFee
                );

                $itemStmt->execute();

                $orderItemId =
                    (int) $this->db->insert_id;

                // Reduce available stock

                $stockStmt->bind_param(
                    "iii",
                    $quantity,
                    $productId,
                    $quantity
                );

                $stockStmt->execute();

                if ($stockStmt->affected_rows !== 1) {

                    throw new DomainException(
                        "Unable to reserve stock for "
                        . $item['title']
                        . "."
                    );
                }

                // Mark sold-out product

                $soldStmt->bind_param(
                    "i",
                    $productId
                );

                $soldStmt->execute();

                // Generate shipment tracking code

                $trackingCode = 'BDR-'
                    . $orderId
                    . '-'
                    . strtoupper(bin2hex(random_bytes(8)));

                // Create shipment record

                $shipmentStmt->bind_param(
                    "iss",
                    $orderItemId,
                    $shippingMethod,
                    $trackingCode
                );

                $shipmentStmt->execute();
            }

            // Simulated payment

            $paymentStatus =
                $paymentMethod === 'cash_on_delivery'
                    ? 'pending'
                    : 'paid';

            $sql = "INSERT INTO payments
                        (order_id, method, amount, status)
                    VALUES (?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param(
                "isss",
                $orderId,
                $paymentMethod,
                $total,
                $paymentStatus
            );

            $stmt->execute();

            // Notify the buyer and every seller in this order

            $orderNumber = 'BDR-' . str_pad(
                (string) $orderId,
                6,
                '0',
                STR_PAD_LEFT
            );

            $buyerMessage = 'Your order ' . $orderNumber
                          . ' has been placed successfully.';

            $buyerLink = 'index.php?page=order&id=' . $orderId;

            $stmt = $this->db->prepare(
                "INSERT INTO notifications
                    (user_id, message, link)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "iss",
                $buyerId,
                $buyerMessage,
                $buyerLink
            );

            $stmt->execute();

            $stmt = $this->db->prepare(
                "INSERT INTO notifications
                    (user_id, message, link)
                 SELECT
                    s.user_id,
                    CONCAT('New order ', ?, ': ',
                           oi.quantity, ' x ', p.title, '.'),
                    CONCAT('index.php?page=sale&id=', oi.id)
                 FROM order_items oi
                 JOIN products p
                    ON oi.product_id = p.id
                 JOIN stores s
                    ON p.store_id = s.id
                 WHERE oi.order_id = ?"
            );

            $stmt->bind_param(
                "si",
                $orderNumber,
                $orderId
            );

            $stmt->execute();

            // Clear shopping cart

            $stmt = $this->db->prepare(
                "DELETE FROM cart_items
                 WHERE user_id = ?"
            );

            $stmt->bind_param("i", $buyerId);
            $stmt->execute();

            // Save all changes

            $this->db->commit();

            return $orderId;

        } catch (Throwable $exception) {

            $this->db->rollback();

            throw $exception;
        }
    }

    // Get buyer purchase history

    public function getBuyerOrders($buyerId)
    {
        $sql = "SELECT
                    o.*,
                    pay.method AS payment_method,
                    pay.status AS payment_status,
                    (
                        SELECT COALESCE(SUM(oi.quantity), 0)
                        FROM order_items oi
                        WHERE oi.order_id = o.id
                    ) AS total_items
                FROM orders o
                LEFT JOIN payments pay
                    ON pay.order_id = o.id
                WHERE o.buyer_id = ?
                ORDER BY o.created_at DESC, o.id DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $buyerId);
        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Get a specific order owned by the buyer

    public function getBuyerOrder($buyerId, $orderId)
    {
        $sql = "SELECT
                    o.*,
                    pay.method AS payment_method,
                    pay.status AS payment_status,
                    pay.amount AS payment_amount
                FROM orders o
                LEFT JOIN payments pay
                    ON pay.order_id = o.id
                WHERE o.buyer_id = ?
                AND o.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ii",
            $buyerId,
            $orderId
        );

        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Get purchased products and shipment details

    public function getOrderItems($buyerId, $orderId)
    {
        $sql = "SELECT
                    oi.*,
                    p.title,
                    p.condition_name,
                    s.name AS store_name,
                    sh.method AS shipping_method,
                    sh.status AS shipping_status,
                    sh.tracking_code,
                    sh.updated_at AS shipping_updated_at,
                    (oi.quantity * oi.unit_price)
                        AS subtotal,
                    (oi.quantity * oi.shipping_fee)
                        AS shipping_total
                FROM order_items oi
                JOIN orders o
                    ON oi.order_id = o.id
                JOIN products p
                    ON oi.product_id = p.id
                JOIN stores s
                    ON p.store_id = s.id
                LEFT JOIN shipments sh
                    ON sh.order_item_id = oi.id
                WHERE o.buyer_id = ?
                AND oi.order_id = ?
                ORDER BY oi.id";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            "ii",
            $buyerId,
            $orderId
        );

        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }
}

