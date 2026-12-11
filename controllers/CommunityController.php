<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Auth.php';

class CommunityController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    private function query($sql, $types = '', $params = [])
    {
        $stmt = $this->db->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();

        return $stmt;
    }

    private function rows($sql, $types = '', $params = [])
    {
        return $this->query($sql, $types, $params)
                    ->get_result()
                    ->fetch_all(MYSQLI_ASSOC);
    }

    private function validatePost()
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token)
            || !Auth::verifyCsrf($token)
        ) {
            http_response_code(403);
            exit('Invalid request.');
        }
    }

    private function redirect($page)
    {
        header(
            'Location: index.php?page=' . $page,
            true,
            303
        );

        exit;
    }

    private function getMessages()
    {
        $messages = [
            $_SESSION['community_success'] ?? '',
            $_SESSION['community_error'] ?? ''
        ];

        unset(
            $_SESSION['community_success'],
            $_SESSION['community_error']
        );

        return $messages;
    }

    // Products and users eligible for reviews
    public function reviews()
    {
        Auth::requireLogin();

        $userId = (int)Auth::id();

        $purchases = $this->rows(
            "SELECT
                oi.id AS order_item_id,
                oi.product_id,
                p.title,
                s.name AS store_name,
                s.user_id AS seller_id,
                o.id AS order_id,
                o.created_at,
                r.rating AS product_rating,
                r.comment AS product_comment,
                f.rating AS seller_rating,
                f.comment AS seller_comment

             FROM order_items oi

             JOIN orders o ON oi.order_id = o.id
             JOIN products p ON oi.product_id = p.id
             JOIN stores s ON p.store_id = s.id
             JOIN shipments sh ON sh.order_item_id = oi.id

             LEFT JOIN reviews r
                ON r.order_item_id = oi.id

             LEFT JOIN user_feedback f
                ON f.order_item_id = oi.id
                AND f.author_id = o.buyer_id
                AND f.recipient_id = s.user_id

             WHERE o.buyer_id = ?
             AND o.status <> 'cancelled'
             AND sh.status = 'delivered'

             ORDER BY o.created_at DESC",
            'i',
            [$userId]
        );

        $sales = $this->rows(
            "SELECT
                oi.id AS order_item_id,
                p.title,
                o.id AS order_id,
                o.buyer_id,
                u.name AS buyer_name,
                f.rating AS buyer_rating,
                f.comment AS buyer_comment

             FROM order_items oi

             JOIN orders o ON oi.order_id = o.id
             JOIN products p ON oi.product_id = p.id
             JOIN stores s ON p.store_id = s.id
             JOIN users u ON o.buyer_id = u.id
             JOIN shipments sh ON sh.order_item_id = oi.id

             LEFT JOIN user_feedback f
                ON f.order_item_id = oi.id
                AND f.author_id = s.user_id
                AND f.recipient_id = o.buyer_id

             WHERE s.user_id = ?
             AND o.status <> 'cancelled'
             AND sh.status = 'delivered'

             ORDER BY o.created_at DESC",
            'i',
            [$userId]
        );

        $received = $this->rows(
            "SELECT
                f.*,
                u.name AS author_name,
                p.title

             FROM user_feedback f

             JOIN users u ON f.author_id = u.id
             JOIN order_items oi ON f.order_item_id = oi.id
             JOIN products p ON oi.product_id = p.id

             WHERE f.recipient_id = ?

             ORDER BY f.created_at DESC",
            'i',
            [$userId]
        );

        $averageRating = count($received)
            ? array_sum(array_column($received, 'rating'))
                / count($received)
            : 0;

        [$success, $error] = $this->getMessages();

        $csrfToken = Auth::csrfToken();

        $pageTitle = 'Reviews & Feedback - Bidora';

        require __DIR__ . '/../views/community/reviews.php';
    }

    // Submit product review or user feedback
    public function submitReview()
    {
        $this->validatePost();

        $userId = (int)Auth::id();

        try {

            $itemId = filter_var(
                $_POST['order_item_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $rating = filter_var(
                $_POST['rating'] ?? null,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 5
                    ]
                ]
            );

            $type = $_POST['review_type'] ?? '';

            $comment = $_POST['comment'] ?? '';

            $comment = is_string($comment)
                ? trim($comment)
                : '';

            if (!$itemId || !$rating) {
                throw new DomainException(
                    'Please select a valid rating.'
                );
            }

            if (mb_strlen($comment) > 1000) {
                throw new DomainException(
                    'Comment must not exceed 1000 characters.'
                );
            }

            $this->db->begin_transaction();

            try {

                $items = $this->rows(
                    "SELECT
                        oi.id,
                        o.buyer_id,
                        o.status AS order_status,
                        s.user_id AS seller_id,
                        sh.status AS shipping_status,
                        p.title

                     FROM order_items oi

                     JOIN orders o
                        ON oi.order_id = o.id

                     JOIN products p
                        ON oi.product_id = p.id

                     JOIN stores s
                        ON p.store_id = s.id

                     JOIN shipments sh
                        ON sh.order_item_id = oi.id

                     WHERE oi.id = ?

                     FOR UPDATE",
                    'i',
                    [$itemId]
                );

                $item = $items[0] ?? null;

                if (
                    !$item
                    || $item['order_status'] === 'cancelled'
                    || $item['shipping_status'] !== 'delivered'
                ) {
                    throw new DomainException(
                        'Only delivered purchases can be reviewed.'
                    );
                }

                $buyerId = (int)$item['buyer_id'];
                $sellerId = (int)$item['seller_id'];

                $recipientId = null;

                if ($type === 'product') {

                    if ($userId !== $buyerId) {
                        throw new DomainException(
                            'Only the buyer can review this product.'
                        );
                    }

                    $this->query(
                        "INSERT INTO reviews
                            (order_item_id, rating, comment)
                         VALUES (?, ?, ?)",
                        'iis',
                        [$itemId, $rating, $comment]
                    );

                    $recipientId = $sellerId;

                } elseif ($type === 'seller') {

                    if ($userId !== $buyerId) {
                        throw new DomainException(
                            'Unauthorized seller review.'
                        );
                    }

                    $recipientId = $sellerId;

                } elseif ($type === 'buyer') {

                    if ($userId !== $sellerId) {
                        throw new DomainException(
                            'Unauthorized buyer review.'
                        );
                    }

                    $recipientId = $buyerId;

                } else {

                    throw new DomainException(
                        'Invalid review type.'
                    );
                }

                if ($type !== 'product') {

                    if ($recipientId === $userId) {
                        throw new DomainException(
                            'You cannot review yourself.'
                        );
                    }

                    $this->query(
                        "INSERT INTO user_feedback
                            (order_item_id, author_id,
                             recipient_id, rating, comment)
                         VALUES (?, ?, ?, ?, ?)",
                        'iiiis',
                        [
                            $itemId,
                            $userId,
                            $recipientId,
                            $rating,
                            $comment
                        ]
                    );
                }

                $message = 'You received a new '
                         . $rating
                         . '-star review for '
                         . $item['title']
                         . '.';

                $link = 'index.php?page=reviews';

                $this->query(
                    "INSERT INTO notifications
                        (user_id, message, link)
                     VALUES (?, ?, ?)",
                    'iss',
                    [$recipientId, $message, $link]
                );

                $this->db->commit();

                $_SESSION['community_success'] =
                    'Your review has been submitted.';

            } catch (Throwable $exception) {

                $this->db->rollback();

                throw $exception;
            }

        } catch (DomainException $exception) {

            $_SESSION['community_error'] =
                $exception->getMessage();

        } catch (mysqli_sql_exception $exception) {

            if ((int)$exception->getCode() === 1062) {

                $_SESSION['community_error'] =
                    'You have already submitted this review.';

            } else {

                error_log($exception->getMessage());

                $_SESSION['community_error'] =
                    'Unable to save review.';
            }

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['community_error'] =
                'Unable to save review.';
        }

        $this->redirect('reviews');
    }

    // Personalized product recommendations
    public function feed()
    {
        Auth::requireLogin();

        $userId = (int)Auth::id();

        $categories = $this->rows(
            "SELECT
                c.id,
                c.name,
                CASE WHEN ui.user_id IS NULL
                    THEN 0 ELSE 1 END AS selected

             FROM categories c

             LEFT JOIN user_interests ui
                ON ui.category_id = c.id
                AND ui.user_id = ?

             ORDER BY c.name",
            'i',
            [$userId]
        );

        $products = $this->rows(
            "SELECT
                p.*,
                s.name AS store_name,
                cat.name AS category_name,

                (SELECT image_path
                 FROM product_images
                 WHERE product_id = p.id
                 ORDER BY id
                 LIMIT 1) AS image_path,

                (
                    CASE WHEN EXISTS (
                        SELECT 1 FROM user_interests ui
                        WHERE ui.user_id = ?
                        AND ui.category_id = c.category_id
                    ) THEN 3 ELSE 0 END

                    +

                    CASE WHEN EXISTS (
                        SELECT 1 FROM followed_sellers fs
                        WHERE fs.user_id = ?
                        AND fs.store_id = p.store_id
                    ) THEN 5 ELSE 0 END

                    +

                    CASE WHEN EXISTS (
                        SELECT 1 FROM saved_searches ss
                        WHERE ss.user_id = ?
                        AND (
                            ss.category_id IS NULL
                            OR ss.category_id = c.category_id
                        )
                        AND (
                            ss.query_text = ''
                            OR LOCATE(ss.query_text, p.title) > 0
                            OR LOCATE(ss.query_text, p.description) > 0
                        )
                    ) THEN 4 ELSE 0 END

                ) AS recommendation_score

             FROM products p

             JOIN stores s ON p.store_id = s.id
             JOIN catalog c ON p.catalog_id = c.id
             JOIN categories cat ON c.category_id = cat.id

             LEFT JOIN auctions a ON a.product_id = p.id

             WHERE p.status = 'active'
             AND p.stock > 0
             AND s.user_id <> ?

             AND (
                p.sale_type = 'fixed'
                OR (
                    p.sale_type = 'auction'
                    AND a.status = 'active'
                    AND a.starts_at <= NOW()
                    AND a.ends_at > NOW()
                )
             )

             ORDER BY
                recommendation_score DESC,
                p.created_at DESC,
                p.id DESC

             LIMIT 24",
            'iiii',
            [$userId, $userId, $userId, $userId]
        );

        [$success, $error] = $this->getMessages();

        $csrfToken = Auth::csrfToken();

        $pageTitle = 'My Feed - Bidora';

        require __DIR__ . '/../views/community/feed.php';
    }

    // Save user's preferred categories
    public function saveInterests()
    {
        $this->validatePost();

        $userId = (int)Auth::id();

        $selected = $_POST['categories'] ?? [];

        if (!is_array($selected) || count($selected) > 100) {

            $_SESSION['community_error'] =
                'Invalid category selection.';

            $this->redirect('feed');
        }

        $this->db->begin_transaction();

        try {

            $this->query(
                "SELECT id FROM users
                 WHERE id = ?
                 FOR UPDATE",
                'i',
                [$userId]
            );

            $this->query(
                "DELETE FROM user_interests
                 WHERE user_id = ?",
                'i',
                [$userId]
            );

            foreach (array_unique($selected, SORT_REGULAR) as $value) {

                $categoryId = filter_var(
                    $value,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if (!$categoryId) {
                    throw new DomainException(
                        'Invalid category.'
                    );
                }

                $this->query(
                    "INSERT INTO user_interests
                        (user_id, category_id)

                     SELECT ?, id
                     FROM categories
                     WHERE id = ?

                     ON DUPLICATE KEY UPDATE
                        category_id = VALUES(category_id)",
                    'ii',
                    [$userId, $categoryId]
                );
            }

            $this->db->commit();

            $_SESSION['community_success'] =
                'Your interests have been updated.';

        } catch (Throwable $exception) {

            $this->db->rollback();

            error_log($exception->getMessage());

            $_SESSION['community_error'] =
                'Unable to save your interests.';
        }

        $this->redirect('feed');
    }
}
