<?php

require __DIR__ . '/../layouts/header.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<main class="section">

    <div class="container">

        <div class="section-heading">
            <div>
                <span class="section-eyebrow">YOUR ACCOUNT</span>
                <h2>My Account</h2>
                <p>Manage your profile and marketplace activity.</p>
            </div>
        </div>

        <?php if (!empty($success)): ?>

            <div role="status"
                 style="background: var(--ok-soft);
                        color: var(--ok);
                        padding: 16px;
                        border-radius: 10px;
                        margin-bottom: 24px;">

                <?= e($success) ?>

            </div>

        <?php endif; ?>

        <!-- Profile Information -->

        <section class="card"
                 style="padding: 28px; margin-bottom: 30px;">

            <div style="display: flex;
                        align-items: center;
                        flex-wrap: wrap;
                        gap: 24px;">

                <div style="width: 85px;
                            height: 85px;
                            border-radius: 50%;
                            background: var(--primary-light);
                            color: var(--primary);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 32px;
                            font-weight: 700;">

                    <?= e(mb_strtoupper(
                        mb_substr($user['name'], 0, 1)
                    )) ?>

                </div>

                <div style="flex: 1;">

                    <h2 style="margin-bottom: 8px;">
                        <?= e($user['name']) ?>
                    </h2>

                    <p class="text-muted">
                        <?= e($user['email']) ?>
                    </p>

                    <p class="text-muted">
                        Member since
                        <?= e(date(
                            'F Y',
                            strtotime($user['created_at'])
                        )) ?>
                    </p>

                </div>

                <div style="display: flex;
                            flex-wrap: wrap;
                            gap: 12px;">

                    <a href="index.php?page=edit_profile"
                       class="btn btn-primary">
                        Edit Profile
                    </a>

                    <a href="index.php?page=change_password"
                       class="btn btn-outline">
                        Change Password
                    </a>

                </div>

            </div>

        </section>

        <!-- Account Dashboard -->

        <?php

        $accountItems = [

            [
                'title' => 'Purchase History',
                'description' => 'View your purchases and order history.',
                'icon' => '📦',
                'page' => 'orders'
            ],

            [
                'title' => 'My Sales',
                'description' => 'Track your sales and sold products.',
                'icon' => '💰',
                'page' => 'sales'
            ],

            [
                'title' => 'Manage Listings',
                'description' => 'Manage your listed products and auctions.',
                'icon' => '🏪',
                'page' => 'listings'
            ],

            [
                'title' => 'My Watchlist',
                'description' => 'View products you have saved.',
                'icon' => '♡',
                'page' => 'watchlist'
            ],

            [
                'title' => 'My Bids',
                'description' => 'Track your auction participation.',
                'icon' => '🔨',
                'page' => 'my_bids'
            ],

            [
                'title' => 'Notifications',
                'description' => 'View your marketplace updates.',
                'icon' => '🔔',
                'page' => 'notifications'
            ],

            [
                'title' => 'Followed Sellers',
                'description' => 'Discover updates from your favorite sellers.',
                'icon' => '👥',
                'page' => 'followed_sellers'
            ],

            [
                'title' => 'Saved Searches',
                'description' => 'Access your favorite searches.',
                'icon' => '🔍',
                'page' => 'saved_searches'
            ],

            [
                'title' => 'My Feed',
                'description' => 'Explore personalized product recommendations.',
                'icon' => '⭐',
                'page' => 'feed'
            ],

            [
                'title' => 'Shopping Cart',
                'description' => 'Review items before checkout.',
                'icon' => '🛒',
                'page' => 'cart'
            ],

            [
                'title' => 'Sell an Item',
                'description' => 'Create a new listing or auction.',
                'icon' => '🏷️',
                'page' => 'sell'
            ],

            [
                'title' => 'My Reviews',
                'description' => 'View your product reviews and feedback.',
                'icon' => '💬',
                'page' => 'my_reviews'
            ]

        ];

        ?>

        <div style="display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr));
                    gap: 20px;">

            <?php foreach ($accountItems as $item): ?>

                <a href="index.php?page=<?= e($item['page']) ?>"
                   class="card"
                   style="padding: 24px;
                          display: flex;
                          flex-direction: column;
                          color: var(--text);">

                    <div style="font-size: 32px;
                                margin-bottom: 16px;">

                        <?= e($item['icon']) ?>

                    </div>

                    <h3 style="margin-bottom: 8px;">
                        <?= e($item['title']) ?>
                    </h3>

                    <p class="text-muted"
                       style="flex: 1;">

                        <?= e($item['description']) ?>

                    </p>

                    <strong class="text-primary">
                        View Details →
                    </strong>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- Logout -->

        <section class="card"
                 style="padding: 24px; margin-top: 30px;">

            <h3>Account Session</h3>

            <p class="text-muted">
                Sign out of your Bidora account.
            </p>

            <form action="index.php?page=logout"
                  method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(Auth::csrfToken()) ?>">

                <button type="submit"
                        class="btn btn-outline">

                    Logout

                </button>

            </form>

        </section>

    </div>

</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
