<?php

require_once __DIR__ . '/../config/Database.php';

class Auction
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Convert monetary values to integer cents
    private function toCents($amount)
    {
        return (int) round((float) $amount * 100);
    }

    private function fromCents($amount)
    {
        return number_format($amount / 100, 2, '.', '');
    }

    // Common auction information
    private function baseQuery()
    {
        return "SELECT
                    a.*,
                    p.title,
                    p.description,
                    p.price,
                    p.stock,
                    p.condition_name,
                    p.shipping_fee,
                    p.status AS product_status,
                    p.store_id,
                    s.name AS store_name,
                    s.user_id AS seller_id,
                    c.brand,
                    c.barcode,
                    cat.name AS category_name,

                    (SELECT pi.image_path
                     FROM product_images pi
                     WHERE pi.product_id = p.id
                     ORDER BY pi.id ASC
                     LIMIT 1) AS image_path,

                    (SELECT COUNT(*)
                     FROM bids b
                     WHERE b.auction_id = a.id) AS bid_count,

                    (SELECT b.amount
                     FROM bids b
                     WHERE b.auction_id = a.id
                     ORDER BY b.amount DESC, b.id ASC
                     LIMIT 1) AS highest_bid,

                    (SELECT b.user_id
                     FROM bids b
                     WHERE b.auction_id = a.id
                     ORDER BY b.amount DESC, b.id ASC
                     LIMIT 1) AS highest_bidder_id

                FROM auctions a

                JOIN products p
                    ON a.product_id = p.id

                JOIN stores s
                    ON p.store_id = s.id

                JOIN catalog c
                    ON p.catalog_id = c.id

                JOIN categories cat
                    ON c.category_id = cat.id";
    }

    // Calculate displayed bid and minimum next bid
    private function prepareAuction($auction)
    {
        if (!$auction) {
            return null;
        }

        $startingPrice = $this->toCents(
            $auction['starting_price']
        );

        $increment = $this->toCents(
            $auction['min_increment']
        );

        $highestBid = $auction['highest_bid'] !== null
            ? $this->toCents($auction['highest_bid'])
            : null;

        $auction['current_bid'] = $this->fromCents(
            $highestBid === null
                ? $startingPrice
                : $highestBid
        );

        $auction['minimum_bid'] = $this->fromCents(
            $highestBid === null
                ? $startingPrice
                : max($startingPrice, $highestBid + $increment)
        );

        return $auction;
    }

    // Retrieve live auctions
    public function getActiveAuctions(
        $keyword = '',
        $sort = 'ending_soon'
    ) {
        $this->closeExpiredAuctions();

        $sql = $this->baseQuery() . "
                WHERE a.status = 'active'
                AND p.status = 'active'
                AND p.sale_type = 'auction'
                AND p.stock > 0
                AND a.starts_at <= NOW()
                AND a.ends_at > NOW()";

        $params = [];
        $types = '';

        if ($keyword !== '') {

            $sql .= " AND (
                        p.title LIKE ?
                        OR c.brand LIKE ?
                        OR p.description LIKE ?
                    )";

            $search = '%' . $keyword . '%';

            $params = [
                $search,
                $search,
                $search
            ];

            $types = 'sss';
        }

        switch ($sort) {

            case 'newest':
                $sql .= " ORDER BY a.starts_at DESC";
                break;

            case 'price_low':
                $sql .= " ORDER BY
                    COALESCE(highest_bid, a.starting_price) ASC";
                break;

            case 'price_high':
                $sql .= " ORDER BY
                    COALESCE(highest_bid, a.starting_price) DESC";
                break;

            case 'popular':
                $sql .= " ORDER BY bid_count DESC";
                break;

            default:
                $sql .= " ORDER BY a.ends_at ASC";
                break;
        }

        $stmt = $this->db->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();

        $auctions = $stmt->get_result()
                         ->fetch_all(MYSQLI_ASSOC);

        return array_map(
            [$this, 'prepareAuction'],
            $auctions
        );
    }

    // Retrieve one auction
    public function getById($auctionId)
    {
        $this->closeAuction($auctionId);

        $sql = $this->baseQuery() . "
                WHERE a.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $auctionId);
        $stmt->execute();

        return $this->prepareAuction(
            $stmt->get_result()->fetch_assoc()
        );
    }

    // Retrieve auction by product ID
    public function getByProductId($productId)
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM auctions
             WHERE product_id = ?
             LIMIT 1"
        );

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();

        if (!$result) {
            return null;
        }

        return $this->getById(
            (int) $result['id']
        );
    }

    // Retrieve product images
    public function getImages($productId)
    {
        $stmt = $this->db->prepare(
            "SELECT image_path
             FROM product_images
             WHERE product_id = ?
             ORDER BY id ASC"
        );

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Retrieve public bid history
    public function getBidHistory($auctionId)
    {
        $sql = "SELECT
                    b.id,
                    b.user_id,
                    b.amount,
                    b.created_at

                FROM bids b

                WHERE b.auction_id = ?

                ORDER BY b.amount DESC, b.id ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $auctionId);
        $stmt->execute();

        $bids = $stmt->get_result()
                     ->fetch_all(MYSQLI_ASSOC);

        foreach ($bids as &$bid) {

            $bid['bidder_name'] =
                'Bidder #' . $bid['user_id'];
        }

        unset($bid);

        return $bids;
    }

    // Get the highest bid
    private function getHighestBid($auctionId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, amount
             FROM bids
             WHERE auction_id = ?
             ORDER BY amount DESC, id ASC
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->bind_param("i", $auctionId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Save an internal notification
    private function notify($userId, $message, $link)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO notifications
                (user_id, message, link)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "iss",
            $userId,
            $message,
            $link
        );

        $stmt->execute();
    }

    // Place a bid securely
    public function placeBid(
        $auctionId,
        $userId,
        $amount
    ) {
        if (!is_scalar($amount)) {
            throw new DomainException(
                "Invalid bid amount."
            );
        }

        $amount = trim((string) $amount);

        if (!preg_match(
            '/^\d{1,10}(\.\d{1,2})?$/',
            $amount
        )) {
            throw new DomainException(
                "Enter a valid bid amount."
            );
        }

        $bidCents = $this->toCents($amount);

        if (
            $bidCents <= 0
            || $bidCents > 999999999999
        ) {
            throw new DomainException(
                "Invalid bid amount."
            );
        }

        $this->closeAuction($auctionId);

        $this->db->begin_transaction();

        try {

            // Lock the auction to prevent simultaneous bid conflicts
            $sql = "SELECT
                        a.*,
                        p.title,
                        p.status AS product_status,
                        p.sale_type,
                        p.stock,
                        s.user_id AS seller_id,
                        NOW() AS database_time

                    FROM auctions a

                    JOIN products p
                        ON a.product_id = p.id

                    JOIN stores s
                        ON p.store_id = s.id

                    WHERE a.id = ?

                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param("i", $auctionId);
            $stmt->execute();

            $auction = $stmt->get_result()
                            ->fetch_assoc();

            if (!$auction) {
                throw new DomainException(
                    "Auction not found."
                );
            }

            if (
                $auction['status'] !== 'active'
                || $auction['product_status'] !== 'active'
                || $auction['sale_type'] !== 'auction'
                || (int) $auction['stock'] < 1
                || $auction['starts_at'] >
                    $auction['database_time']
                || $auction['ends_at'] <=
                    $auction['database_time']
            ) {
                throw new DomainException(
                    "This auction is not available for bidding."
                );
            }

            if (
                (int) $auction['seller_id']
                === (int) $userId
            ) {
                throw new DomainException(
                    "You cannot bid on your own auction."
                );
            }

            $highestBid = $this->getHighestBid(
                $auctionId
            );

            $startingPrice = $this->toCents(
                $auction['starting_price']
            );

            $increment = $this->toCents(
                $auction['min_increment']
            );

            $minimumBid = $highestBid
                ? max(
                    $startingPrice,
                    $this->toCents(
                        $highestBid['amount']
                    ) + $increment
                )
                : $startingPrice;

            if (
                $highestBid
                && (int) $highestBid['user_id']
                    === (int) $userId
            ) {
                throw new DomainException(
                    "You are already the highest bidder."
                );
            }

            if ($bidCents < $minimumBid) {

                throw new DomainException(
                    "Your bid must be at least "
                    . $this->fromCents($minimumBid)
                    . " EGP."
                );
            }

            // Recheck auction deadline before inserting
            $sql = "INSERT INTO bids
                        (auction_id, user_id, amount)

                    SELECT id, ?, ?
                    FROM auctions

                    WHERE id = ?
                    AND status = 'active'
                    AND starts_at <= NOW()
                    AND ends_at > NOW()";

            $stmt = $this->db->prepare($sql);

            $bidAmount = $this->fromCents(
                $bidCents
            );

            $stmt->bind_param(
                "isi",
                $userId,
                $bidAmount,
                $auctionId
            );

            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new DomainException(
                    "This auction has ended."
                );
            }

            $bidId = (int) $this->db->insert_id;

            $link = 'index.php?page=auction&id='
                    . $auctionId;

            // Notify previous highest bidder
            if ($highestBid) {

                $this->notify(
                    (int) $highestBid['user_id'],
                    'You have been outbid on '
                    . $auction['title'] . '.',
                    $link
                );
            }

            // Notify seller
            $this->notify(
                (int) $auction['seller_id'],
                'New bid of ' . $bidAmount
                . ' EGP on ' . $auction['title'] . '.',
                $link
            );

            $this->db->commit();

            return $bidId;

        } catch (Throwable $exception) {

            $this->db->rollback();

            throw $exception;
        }
    }

    // Activate scheduled auctions and close expired auctions
    public function closeExpiredAuctions()
    {
        $this->db->query(
            "UPDATE auctions a
             JOIN products p
                ON a.product_id = p.id
             SET a.status = 'active'
             WHERE a.status = 'scheduled'
             AND a.starts_at <= NOW()
             AND a.ends_at > NOW()
             AND p.status = 'active'
             AND p.stock > 0"
        );

        $result = $this->db->query(
            "SELECT id FROM auctions
             WHERE status IN ('active', 'scheduled')
             AND ends_at <= NOW()
             ORDER BY id ASC"
        );

        $auctions = $result->fetch_all(
            MYSQLI_ASSOC
        );

        foreach ($auctions as $auction) {

            $this->closeAuction(
                (int) $auction['id']
            );
        }
    }

    // Close an expired auction and determine its winner
    public function closeAuction($auctionId)
    {
        $this->db->begin_transaction();

        try {

            $sql = "SELECT
                        a.*,
                        p.title,
                        p.status AS product_status,
                        p.stock,
                        s.user_id AS seller_id,
                        NOW() AS database_time

                    FROM auctions a

                    JOIN products p
                        ON a.product_id = p.id

                    JOIN stores s
                        ON p.store_id = s.id

                    WHERE a.id = ?

                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->bind_param("i", $auctionId);
            $stmt->execute();

            $auction = $stmt->get_result()
                            ->fetch_assoc();

            if (
                !$auction
                || !in_array(
                    $auction['status'],
                    ['active', 'scheduled'],
                    true
                )
                || $auction['ends_at'] >
                    $auction['database_time']
            ) {

                $this->db->commit();

                return false;
            }

            $highestBid = $this->getHighestBid(
                $auctionId
            );

            $winnerId = null;

            if (
                $highestBid
                && $auction['product_status'] === 'active'
                && (int) $auction['stock'] > 0
            ) {

                $winnerId = (int)
                    $highestBid['user_id'];
            }

            $stmt = $this->db->prepare(
                "UPDATE auctions
                 SET status = 'ended',
                     winner_id = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "ii",
                $winnerId,
                $auctionId
            );

            $stmt->execute();

            $productId = (int)
                $auction['product_id'];

            // Reserve the product for the auction winner
            // Prevent other customers from purchasing it
            $stmt = $this->db->prepare(
                "UPDATE products
                 SET status = 'inactive'
                 WHERE id = ?
                 AND status = 'active'"
            );

            $stmt->bind_param("i", $productId);
            $stmt->execute();

            $link = 'index.php?page=auction&id='
                    . $auctionId;

            if ($winnerId !== null) {

                $this->notify(
                    $winnerId,
                    'Congratulations! You won the auction for '
                    . $auction['title'] . '.',
                    $link
                );

                $this->notify(
                    (int) $auction['seller_id'],
                    'Your auction for '
                    . $auction['title']
                    . ' has ended with a winning bid of '
                    . $highestBid['amount'] . ' EGP.',
                    $link
                );

            } else {

                $this->notify(
                    (int) $auction['seller_id'],
                    'Your auction for '
                    . $auction['title']
                    . ' ended without a winner.',
                    $link
                );
            }

            $this->db->commit();

            return true;

        } catch (Throwable $exception) {

            $this->db->rollback();

            throw $exception;
        }
    }

    // Retrieve auctions in which the user participated
    public function getMyBids($userId)
    {
        $this->closeExpiredAuctions();

        $sql = "SELECT
                    a.id AS auction_id,
                    a.product_id,
                    a.status,
                    a.starts_at,
                    a.ends_at,
                    a.starting_price,
                    a.min_increment,
                    a.winner_id,
                    p.title,
                    s.name AS store_name,

                    MAX(b.amount) AS my_highest_bid,

                    COUNT(b.id) AS my_bid_count,

                    (SELECT MAX(b2.amount)
                     FROM bids b2
                     WHERE b2.auction_id = a.id)
                     AS highest_bid,

                    (SELECT b3.user_id
                     FROM bids b3
                     WHERE b3.auction_id = a.id
                     ORDER BY b3.amount DESC, b3.id ASC
                     LIMIT 1)
                     AS highest_bidder_id,

                    (SELECT pi.image_path
                     FROM product_images pi
                     WHERE pi.product_id = p.id
                     ORDER BY pi.id ASC
                     LIMIT 1)
                     AS image_path

                FROM bids b

                JOIN auctions a
                    ON b.auction_id = a.id

                JOIN products p
                    ON a.product_id = p.id

                JOIN stores s
                    ON p.store_id = s.id

                WHERE b.user_id = ?

                GROUP BY
                    a.id,
                    a.product_id,
                    a.status,
                    a.starts_at,
                    a.ends_at,
                    a.starting_price,
                    a.min_increment,
                    a.winner_id,
                    p.id,
                    p.title,
                    s.name

                ORDER BY MAX(b.id) DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Retrieve auctions won by the user
    public function getWonAuctions($userId)
    {
        $this->closeExpiredAuctions();

        $sql = "SELECT
                    a.id AS auction_id,
                    a.product_id,
                    a.winner_id,
                    a.ends_at,
                    p.title,
                    p.shipping_fee,
                    p.condition_name,
                    p.stock,
                    p.status AS product_status,
                    s.name AS store_name,

                    (SELECT MAX(b.amount)
                     FROM bids b
                     WHERE b.auction_id = a.id
                     AND b.user_id = a.winner_id)
                     AS winning_bid,

                    (SELECT pi.image_path
                     FROM product_images pi
                     WHERE pi.product_id = p.id
                     ORDER BY pi.id ASC
                     LIMIT 1)
                     AS image_path,

                    oi.order_id,
                    o.status AS order_status

                FROM auctions a

                JOIN products p
                    ON a.product_id = p.id

                JOIN stores s
                    ON p.store_id = s.id

                LEFT JOIN order_items oi
                    ON oi.auction_id = a.id

                LEFT JOIN orders o
                    ON oi.order_id = o.id

                WHERE a.winner_id = ?
                AND a.status = 'ended'

                ORDER BY a.ends_at DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    // Retrieve a won auction for checkout
    public function getWonAuction(
        $userId,
        $auctionId
    ) {
        $auction = $this->getById($auctionId);

        if (
            !$auction
            || $auction['status'] !== 'ended'
            || $auction['winner_id'] === null
            || (int) $auction['winner_id']
                !== (int) $userId
        ) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT order_id
             FROM order_items
             WHERE auction_id = ?
             LIMIT 1"
        );

        $stmt->bind_param("i", $auctionId);
        $stmt->execute();

        $order = $stmt->get_result()->fetch_assoc();

        $auction['order_id'] = $order
            ? (int) $order['order_id']
            : null;

        $auction['winning_bid'] =
            $auction['highest_bid'];

        return $auction;
    }
}
