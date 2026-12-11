<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Auth.php';

class EngagementController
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

    public function index($section)
    {
        Auth::requireLogin();

        $userId = (int)Auth::id();

        $rows = [];

        $categories = [];

        switch ($section) {

            case 'watchlist':

                $rows = $this->rows(
                    "SELECT p.*,
                            s.name AS store_name,
                            w.created_at AS saved_at,
                            (SELECT image_path
                             FROM product_images
                             WHERE product_id = p.id
                             ORDER BY id
                             LIMIT 1) AS image_path
                     FROM watchlist w
                     JOIN products p
                        ON w.product_id = p.id
                     JOIN stores s
                        ON p.store_id = s.id
                     WHERE w.user_id = ?
                     ORDER BY w.created_at DESC",
                    'i',
                    [$userId]
                );

                $heading = 'My Watchlist';

                break;

            case 'notifications':

                $rows = $this->rows(
                    "SELECT *
                     FROM notifications
                     WHERE user_id = ?
                     ORDER BY created_at DESC, id DESC",
                    'i',
                    [$userId]
                );

                $heading = 'Notifications';

                break;

            case 'followed_sellers':

                $rows = $this->rows(
                    "SELECT s.*,
                            (SELECT COUNT(*)
                             FROM products p
                             WHERE p.store_id = s.id
                             AND p.status = 'active'
                             AND p.stock > 0) AS product_count
                     FROM followed_sellers f
                     JOIN stores s
                        ON f.store_id = s.id
                     WHERE f.user_id = ?
                     ORDER BY s.name",
                    'i',
                    [$userId]
                );

                $heading = 'Followed Sellers';

                break;

            case 'saved_searches':

                $rows = $this->rows(
                    "SELECT ss.*, c.name AS category_name
                     FROM saved_searches ss
                     LEFT JOIN categories c
                        ON ss.category_id = c.id
                     WHERE ss.user_id = ?
                     ORDER BY ss.created_at DESC",
                    'i',
                    [$userId]
                );

                $categories = $this->rows(
                    "SELECT id, name
                     FROM categories
                     ORDER BY name"
                );

                $heading = 'Saved Searches';

                break;

            default:

                http_response_code(404);
                exit('Page not found.');
        }

        $success = $_SESSION['engagement_success'] ?? '';
        $error = $_SESSION['engagement_error'] ?? '';

        unset(
            $_SESSION['engagement_success'],
            $_SESSION['engagement_error']
        );

        $csrfToken = Auth::csrfToken();

        $pageTitle = $heading . ' - Bidora';

        require __DIR__ . '/../views/engagement/index.php';
    }

    public function action()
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

        $userId = (int)Auth::id();

        $action = $_POST['action'] ?? '';

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $destination = 'watchlist';

        try {

            switch ($action) {

                case 'watch_add':

                    $destination = 'watchlist';

                    $this->requireId($id);

                    $product = $this->rows(
                        "SELECT id FROM products
                         WHERE id = ?",
                        'i',
                        [$id]
                    );

                    if (!$product) {
                        throw new DomainException(
                            'Product not found.'
                        );
                    }

                    $this->query(
                        "INSERT INTO watchlist
                            (user_id, product_id)
                         VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE
                            product_id = VALUES(product_id)",
                        'ii',
                        [$userId, $id]
                    );

                    $message = 'Product added to your watchlist.';

                    break;

                case 'watch_remove':

                    $this->requireId($id);

                    $this->query(
                        "DELETE FROM watchlist
                         WHERE user_id = ?
                         AND product_id = ?",
                        'ii',
                        [$userId, $id]
                    );

                    $message = 'Product removed from watchlist.';

                    break;

                case 'follow_add':

                    $destination = 'followed_sellers';

                    $this->requireId($id);

                    $store = $this->rows(
                        "SELECT id, user_id
                         FROM stores
                         WHERE id = ?",
                        'i',
                        [$id]
                    );

                    if (!$store) {
                        throw new DomainException(
                            'Seller not found.'
                        );
                    }

                    if ((int)$store[0]['user_id'] === $userId) {
                        throw new DomainException(
                            'You cannot follow your own store.'
                        );
                    }

                    $this->query(
                        "INSERT INTO followed_sellers
                            (user_id, store_id)
                         VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE
                            store_id = VALUES(store_id)",
                        'ii',
                        [$userId, $id]
                    );

                    $message = 'You are now following this seller.';

                    break;

                case 'follow_remove':

                    $destination = 'followed_sellers';

                    $this->requireId($id);

                    $this->query(
                        "DELETE FROM followed_sellers
                         WHERE user_id = ?
                         AND store_id = ?",
                        'ii',
                        [$userId, $id]
                    );

                    $message = 'Seller unfollowed.';

                    break;

                case 'notification_read':

                    $destination = 'notifications';

                    $this->requireId($id);

                    $this->query(
                        "UPDATE notifications
                         SET is_read = 1
                         WHERE user_id = ?
                         AND id = ?",
                        'ii',
                        [$userId, $id]
                    );

                    $message = 'Notification marked as read.';

                    break;

                case 'notifications_read_all':

                    $destination = 'notifications';

                    $this->query(
                        "UPDATE notifications
                         SET is_read = 1
                         WHERE user_id = ?",
                        'i',
                        [$userId]
                    );

                    $message = 'All notifications marked as read.';

                    break;

                case 'search_save':

                    $destination = 'saved_searches';

                    $text = $_POST['query_text'] ?? '';

                    $text = is_string($text)
                        ? trim($text)
                        : '';

                    $categoryId = filter_var(
                        $_POST['category_id'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    $categoryId = $categoryId ?: null;

                    if (
                        mb_strlen($text) > 200
                        || ($text === '' && $categoryId === null)
                    ) {
                        throw new DomainException(
                            'Enter a search or choose a category.'
                        );
                    }

                    if ($categoryId !== null) {

                        $category = $this->rows(
                            "SELECT id FROM categories
                             WHERE id = ?",
                            'i',
                            [$categoryId]
                        );

                        if (!$category) {
                            throw new DomainException(
                                'Invalid category.'
                            );
                        }
                    }

                    $existing = $this->rows(
                        "SELECT id FROM saved_searches
                         WHERE user_id = ?
                         AND query_text = ?
                         AND category_id <=> ?",
                        'isi',
                        [$userId, $text, $categoryId]
                    );

                    if (!$existing) {

                        $this->query(
                            "INSERT INTO saved_searches
                                (user_id, query_text, category_id)
                             VALUES (?, ?, ?)",
                            'isi',
                            [$userId, $text, $categoryId]
                        );
                    }

                    $message = 'Search saved successfully.';

                    break;

                case 'search_remove':

                    $destination = 'saved_searches';

                    $this->requireId($id);

                    $this->query(
                        "DELETE FROM saved_searches
                         WHERE user_id = ?
                         AND id = ?",
                        'ii',
                        [$userId, $id]
                    );

                    $message = 'Saved search removed.';

                    break;

                default:

                    throw new DomainException(
                        'Invalid action.'
                    );
            }

            $_SESSION['engagement_success'] = $message;

        } catch (DomainException $exception) {

            $_SESSION['engagement_error'] =
                $exception->getMessage();

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $_SESSION['engagement_error'] =
                'Unable to complete the request.';
        }

        header(
            'Location: index.php?page=' . $destination,
            true,
            303
        );

        exit;
    }

    public function notificationCount()
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');

        if (!Auth::check()) {

            echo json_encode(['count' => 0]);

            return;
        }

        $result = $this->rows(
            "SELECT COUNT(*) AS total
             FROM notifications
             WHERE user_id = ?
             AND is_read = 0",
            'i',
            [(int)Auth::id()]
        );

        echo json_encode([
            'count' => (int)$result[0]['total']
        ]);
    }

    private function requireId($id)
    {
        if (!$id) {
            throw new DomainException('Invalid record.');
        }
    }
}
