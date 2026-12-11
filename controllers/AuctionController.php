<?php

require_once __DIR__ . '/../models/Auction.php';
require_once __DIR__ . '/../core/Auth.php';

class AuctionController
{
    private $auctionModel;

    public function __construct()
    {
        $this->auctionModel = new Auction();
    }

    // Display live auctions
    public function index()
    {
        $keyword = $_GET['q'] ?? '';
        $sort = $_GET['sort'] ?? 'ending_soon';

        $keyword = is_string($keyword)
            ? mb_substr(trim($keyword), 0, 200)
            : '';

        $allowedSorts = [
            'ending_soon',
            'newest',
            'price_low',
            'price_high',
            'popular'
        ];

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'ending_soon';
        }

        $auctions = $this->auctionModel
                         ->getActiveAuctions($keyword, $sort);

        $pageTitle = "Live Auctions - Bidora";

        require __DIR__ . '/../views/auctions/index.php';
    }

    // Display auction details
    public function details()
    {
        $auctionId = $this->validateId(
            $_GET['id'] ?? null
        );

        if ($auctionId === false) {
            $this->notFound();
            return;
        }

        $auction = $this->auctionModel
                        ->getById($auctionId);

        if (!$auction) {
            $this->notFound();
            return;
        }

        $this->renderDetails($auction);
    }

    // Open auction from a product listing
    public function fromProduct()
    {
        $productId = $this->validateId(
            $_GET['id'] ?? null
        );

        if ($productId === false) {
            $this->notFound();
            return;
        }

        $auction = $this->auctionModel
                        ->getByProductId($productId);

        if (!$auction) {
            $this->notFound();
            return;
        }

        $this->redirect(
            'auction&id=' . (int) $auction['id']
        );
    }

    // Prepare auction details page
    private function renderDetails($auction)
    {
        $auctionId = (int) $auction['id'];

        $images = $this->auctionModel->getImages(
            (int) $auction['product_id']
        );

        $bidHistory = $this->auctionModel
                           ->getBidHistory($auctionId);

        $userId = Auth::check()
            ? (int) Auth::id()
            : null;

        $isOwner = $userId !== null
            && $userId === (int) $auction['seller_id'];

        $isHighestBidder = $userId !== null
            && $auction['highest_bidder_id'] !== null
            && $userId ===
                (int) $auction['highest_bidder_id'];

        $isWinner = $userId !== null
            && $auction['status'] === 'ended'
            && $auction['winner_id'] !== null
            && $userId === (int) $auction['winner_id'];

        $now = date('Y-m-d H:i:s');

        $isActive =
            $auction['status'] === 'active'
            && $auction['product_status'] === 'active'
            && (int) $auction['stock'] > 0
            && $auction['starts_at'] <= $now
            && $auction['ends_at'] > $now;

        $canBid =
            Auth::check()
            && $isActive
            && !$isOwner
            && !$isHighestBidder;

        $orderId = null;

        if ($isWinner) {

            $wonAuction = $this->auctionModel
                               ->getWonAuction(
                                   $userId,
                                   $auctionId
                               );

            $orderId = $wonAuction['order_id'] ?? null;
        }

        $success = $_SESSION['auction_success'] ?? '';
        $error = $_SESSION['auction_error'] ?? '';

        unset($_SESSION['auction_success']);
        unset($_SESSION['auction_error']);

        $csrfToken = Auth::csrfToken();

        $pageTitle = $auction['title'] . " - Bidora";

        require __DIR__ . '/../views/auctions/details.php';
    }

    // Place a new bid
    public function bid()
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            http_response_code(405);
            header('Allow: POST');

            exit('Method not allowed.');
        }

        $auctionId = $this->validateId(
            $_POST['auction_id'] ?? null
        );

        if ($auctionId === false) {

            $_SESSION['auction_error'] =
                "Invalid auction.";

            $this->redirect('auctions');
        }

        try {

            $this->validatePost();

            $amount = $this->postString('amount');

            $this->auctionModel->placeBid(
                $auctionId,
                Auth::id(),
                $amount
            );

            $_SESSION['auction_success'] =
                "Your bid has been placed successfully.";

        } catch (Throwable $exception) {

            $_SESSION['auction_error'] =
                $this->errorMessage($exception);
        }

        $this->redirect(
            'auction&id=' . $auctionId
        );
    }

    // Display current auction information as JSON
    public function status()
    {
        header(
            'Content-Type: application/json; charset=UTF-8'
        );

        header('Cache-Control: no-store');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

            http_response_code(405);
            header('Allow: GET');

            echo json_encode([
                'success' => false,
                'message' => 'Method not allowed.'
            ]);

            return;
        }

        $auctionId = $this->validateId(
            $_GET['id'] ?? null
        );

        if ($auctionId === false) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Invalid auction.'
            ]);

            return;
        }

        try {

            $auction = $this->auctionModel
                            ->getById($auctionId);

            if (!$auction) {

                http_response_code(404);

                echo json_encode([
                    'success' => false,
                    'message' => 'Auction not found.'
                ]);

                return;
            }

            $userId = Auth::check()
                ? (int) Auth::id()
                : null;

            $isOwner = $userId !== null
                && $userId ===
                    (int) $auction['seller_id'];

            $isHighestBidder =
                $userId !== null
                && $auction['highest_bidder_id'] !== null
                && $userId ===
                    (int) $auction['highest_bidder_id'];

            $isWinner =
                $userId !== null
                && $auction['status'] === 'ended'
                && $auction['winner_id'] !== null
                && $userId ===
                    (int) $auction['winner_id'];

            $now = date('Y-m-d H:i:s');

            $isActive =
                $auction['status'] === 'active'
                && $auction['product_status'] === 'active'
                && (int) $auction['stock'] > 0
                && $auction['starts_at'] <= $now
                && $auction['ends_at'] > $now;

            echo json_encode([

                'success' => true,

                'auction' => [

                    'id' => (int) $auction['id'],

                    'status' => $auction['status'],

                    'current_bid' =>
                        $auction['current_bid'],

                    'minimum_bid' =>
                        $auction['minimum_bid'],

                    'bid_count' =>
                        (int) $auction['bid_count'],

                    'ends_at' =>
                        date(
                            DATE_ATOM,
                            strtotime($auction['ends_at'])
                        ),

                    'server_time' =>
                        date(DATE_ATOM),

                    'is_active' => $isActive,

                    'is_owner' => $isOwner,

                    'is_highest_bidder' =>
                        $isHighestBidder,

                    'is_winner' => $isWinner,

                    'can_bid' =>
                        Auth::check()
                        && $isActive
                        && !$isOwner
                        && !$isHighestBidder
                ]

            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' =>
                    'Unable to retrieve auction information.'
            ]);
        }
    }

    // Display user's auction activity
    public function myBids()
    {
        Auth::requireLogin();

        $userId = (int) Auth::id();

        $bids = $this->auctionModel
                     ->getMyBids($userId);

        $statistics = [
            'total' => count($bids),
            'winning' => 0,
            'outbid' => 0,
            'won' => 0,
            'lost' => 0
        ];

        foreach ($bids as &$bid) {

            if ($bid['status'] === 'cancelled') {

                $bid['my_status'] = 'cancelled';

            } elseif ($bid['status'] === 'ended') {

                if (
                    $bid['winner_id'] !== null
                    && (int) $bid['winner_id'] === $userId
                ) {

                    $bid['my_status'] = 'won';

                    $statistics['won']++;

                } else {

                    $bid['my_status'] = 'lost';

                    $statistics['lost']++;
                }

            } elseif (
                (int) $bid['highest_bidder_id'] === $userId
            ) {

                $bid['my_status'] = 'winning';

                $statistics['winning']++;

            } else {

                $bid['my_status'] = 'outbid';

                $statistics['outbid']++;
            }
        }

        unset($bid);

        $pageTitle = "My Bids - Bidora";

        require __DIR__ . '/../views/auctions/my_bids.php';
    }

    // Display auctions won by the current user
    public function won()
    {
        Auth::requireLogin();

        $auctions = $this->auctionModel
                         ->getWonAuctions(Auth::id());

        $statistics = [
            'total' => count($auctions),
            'awaiting_checkout' => 0,
            'ordered' => 0,
            'total_value' => 0
        ];

        foreach ($auctions as $auction) {

            if ($auction['order_id'] === null) {

                $statistics['awaiting_checkout']++;

            } else {

                $statistics['ordered']++;
            }

            $statistics['total_value'] +=
                (float) $auction['winning_bid'];
        }

        $statistics['total_value'] = round(
            $statistics['total_value'],
            2
        );

        $success = $_SESSION['auction_success'] ?? '';
        $error = $_SESSION['auction_error'] ?? '';

        unset($_SESSION['auction_success']);
        unset($_SESSION['auction_error']);

        $pageTitle = "Won Auctions - Bidora";

        require __DIR__ . '/../views/auctions/won.php';
    }

    // Winner-only checkout entry
    public function checkout()
    {
        Auth::requireLogin();

        $auctionId = $this->validateId(
            $_GET['id'] ?? null
        );

        if ($auctionId === false) {
            $this->notFound();
            return;
        }

        $auction = $this->auctionModel
                        ->getWonAuction(
                            Auth::id(),
                            $auctionId
                        );

        if (!$auction) {
            $this->notFound();
            return;
        }

        if ($auction['order_id'] !== null) {

            $this->redirect(
                'order&id='
                . (int) $auction['order_id']
            );
        }

        // Checkout transaction will be connected
        // in the auction order integration step.

        $csrfToken = Auth::csrfToken();

        $pageTitle = "Auction Checkout - Bidora";

        require __DIR__ . '/../views/auctions/checkout.php';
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

    // Validate unsigned integer ID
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

    // Retrieve safe POST value
    private function postString(
        $key,
        $default = ''
    ) {
        $value = $_POST[$key] ?? $default;

        return is_string($value)
            ? trim($value)
            : '';
    }

    // Return safe error messages
    private function errorMessage($exception)
    {
        if ($exception instanceof DomainException) {

            return $exception->getMessage();
        }

        error_log($exception->getMessage());

        return "Something went wrong. Please try again.";
    }

    // Redirect to application page
    private function redirect($page)
    {
        header(
            'Location: index.php?page=' . $page,
            true,
            303
        );

        exit;
    }

    // Display missing or unauthorized auction
    private function notFound()
    {
        http_response_code(404);

        $pageTitle = "Auction Not Found - Bidora";

        require __DIR__ . '/../views/layouts/header.php';

        echo '<main class="section">';

        echo '<div class="container">';

        echo '<div class="card"
                   style="padding:60px 24px;
                          text-align:center;">';

        echo '<h2>Auction not found.</h2>';

        echo '<p class="text-muted"
                 style="margin:16px 0 24px;">
                 This auction does not exist or is unavailable.
              </p>';

        echo '<a href="index.php?page=auctions"
                 class="btn btn-primary">
                 Browse Auctions
              </a>';

        echo '</div>';
        echo '</div>';
        echo '</main>';

        require __DIR__ . '/../views/layouts/footer.php';
    }
}
