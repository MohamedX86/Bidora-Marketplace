<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Order.php';

class AuctionOrder extends Order
{
    private $connection;

    public function __construct()
    {
        parent::__construct();

        $this->connection =
            Database::getInstance()->getConnection();
    }

    // Create an order for the auction winner
    public function createAuctionOrder(
        $buyerId,
        $auctionId,
        $shippingAddress,
        $paymentMethod,
        $shippingMethod
    ) {
        $db = $this->connection;

        $paymentMethods = $this->getPaymentMethods();
        $shippingMethods = $this->getShippingMethods();

        if (!isset($paymentMethods[$paymentMethod])) {
            throw new DomainException(
                "Invalid payment method."
            );
        }

        if (!isset($shippingMethods[$shippingMethod])) {
            throw new DomainException(
                "Invalid shipping method."
            );
        }

        if (trim($shippingAddress) === '') {
            throw new DomainException(
                "Shipping information is required."
            );
        }

        $db->begin_transaction();

        try {

            // Lock the buyer account
            $stmt = $db->prepare(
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

            // Lock auction and product
            $sql = "SELECT
                        a.id,
                        a.product_id,
                        a.winner_id,
                        a.status AS auction_status,
                        a.ends_at,
                        p.title,
                        p.stock,
                        p.status AS product_status,
                        p.sale_type,
                        p.shipping_fee,
                        s.user_id AS seller_id

                    FROM auctions a

                    JOIN products p
                        ON a.product_id = p.id

                    JOIN stores s
                        ON p.store_id = s.id

                    WHERE a.id = ?

                    FOR UPDATE";

            $stmt = $db->prepare($sql);

            $stmt->bind_param("i", $auctionId);
            $stmt->execute();

            $auction = $stmt->get_result()
                            ->fetch_assoc();

            // Validate winner authorization
            if (
                !$auction
                || $auction['auction_status'] !== 'ended'
                || $auction['winner_id'] === null
                || (int)$auction['winner_id'] !== (int)$buyerId
                || $auction['sale_type'] !== 'auction'
            ) {
                throw new DomainException(
                    "You are not authorized to purchase this auction."
                );
            }

            if (
                (int)$auction['seller_id']
                === (int)$buyerId
            ) {
                throw new DomainException(
                    "You cannot purchase your own auction."
                );
            }

            // Prevent duplicate auction orders
            $stmt = $db->prepare(
                "SELECT oi.order_id, o.buyer_id
                 FROM order_items oi
                 JOIN orders o
                    ON oi.order_id = o.id
                 WHERE oi.auction_id = ?
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $auctionId);
            $stmt->execute();

            $existingOrder = $stmt->get_result()
                                  ->fetch_assoc();

            if ($existingOrder) {

                if (
                    (int)$existingOrder['buyer_id']
                    !== (int)$buyerId
                ) {
                    throw new DomainException(
                        "This auction has already been purchased."
                    );
                }

                $db->commit();

                return (int)$existingOrder['order_id'];
            }

            // Verify reserved stock
            if (
                (int)$auction['stock'] !== 1
                || $auction['product_status'] !== 'inactive'
            ) {
                throw new DomainException(
                    "This auction product is unavailable."
                );
            }

            // Retrieve actual highest bid from database
            $stmt = $db->prepare(
                "SELECT user_id, amount
                 FROM bids
                 WHERE auction_id = ?
                 ORDER BY amount DESC, id ASC
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $auctionId);
            $stmt->execute();

            $winningBid = $stmt->get_result()
                               ->fetch_assoc();

            if (
                !$winningBid
                || (int)$winningBid['user_id']
                    !== (int)$buyerId
                || (float)$winningBid['amount'] <= 0
            ) {
                throw new DomainException(
                    "Winning bid could not be verified."
                );
            }

            $productId = (int)$auction['product_id'];

            $unitPrice = $winningBid['amount'];

            // Reuse existing order calculation
            $items = [
                [
                    'quantity' => 1,
                    'price' => $unitPrice,
                    'shipping_fee' =>
                        $auction['shipping_fee']
                ]
            ];

            $totals = $this->calculateTotals(
                $items,
                $shippingMethod
            );

            $total = $totals['total'];

            $shippingFee = $totals['shipping'];

            if (
                (float)$total <= 0
                || (float)$total > 9999999999.99
            ) {
                throw new DomainException(
                    "Invalid order total."
                );
            }

            // Create order
            $stmt = $db->prepare(
                "INSERT INTO orders
                    (buyer_id, total,
                     shipping_address, status)
                 VALUES (?, ?, ?, 'confirmed')"
            );

            $stmt->bind_param(
                "iss",
                $buyerId,
                $total,
                $shippingAddress
            );

            $stmt->execute();

            $orderId = (int)$db->insert_id;

            // Connect the order to the auction
            $stmt = $db->prepare(
                "INSERT INTO order_items
                    (order_id, product_id, auction_id,
                     quantity, unit_price, shipping_fee)
                 VALUES (?, ?, ?, 1, ?, ?)"
            );

            $stmt->bind_param(
                "iiiss",
                $orderId,
                $productId,
                $auctionId,
                $unitPrice,
                $shippingFee
            );

            $stmt->execute();

            $orderItemId = (int)$db->insert_id;

            // Mark the auction product as sold
            $stmt = $db->prepare(
                "UPDATE products
                 SET stock = 0,
                     status = 'sold'
                 WHERE id = ?
                 AND stock = 1
                 AND status = 'inactive'
                 AND sale_type = 'auction'"
            );

            $stmt->bind_param(
                "i",
                $productId
            );

            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new DomainException(
                    "Unable to reserve auction product."
                );
            }

            // Create simulated payment
            $paymentStatus =
                $paymentMethod === 'cash_on_delivery'
                    ? 'pending'
                    : 'paid';

            $stmt = $db->prepare(
                "INSERT INTO payments
                    (order_id, method, amount, status)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isss",
                $orderId,
                $paymentMethod,
                $total,
                $paymentStatus
            );

            $stmt->execute();

            // Generate shipment tracking code
            $trackingCode =
                'BDR-' . $orderId . '-'
                . strtoupper(
                    bin2hex(random_bytes(8))
                );

            // Create shipment
            $stmt = $db->prepare(
                "INSERT INTO shipments
                    (order_item_id, method,
                     tracking_code, status)
                 VALUES (?, ?, ?, 'pending')"
            );

            $stmt->bind_param(
                "iss",
                $orderItemId,
                $shippingMethod,
                $trackingCode
            );

            $stmt->execute();

            // Notify seller
            $sellerId = (int)$auction['seller_id'];

            $message =
                'The winner has completed the purchase of '
                . $auction['title']
                . '. You can now prepare the shipment.';

            $link =
                'index.php?page=sale&id='
                . $orderItemId;

            $stmt = $db->prepare(
                "INSERT INTO notifications
                    (user_id, message, link)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "iss",
                $sellerId,
                $message,
                $link
            );

            $stmt->execute();

            // Notify buyer
            $message =
                'Your auction order has been confirmed for '
                . $auction['title'] . '.';

            $link =
                'index.php?page=order&id='
                . $orderId;

            $stmt->bind_param(
                "iss",
                $buyerId,
                $message,
                $link
            );

            $stmt->execute();

            // Save transaction
            $db->commit();

            return $orderId;

        } catch (Throwable $exception) {

            $db->rollback();

            throw $exception;
        }
    }
}
