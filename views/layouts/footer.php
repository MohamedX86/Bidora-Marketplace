<footer class="site-footer">
    <div class="container">

        <div class="footer-grid">

            <div class="footer-brand">
                <a href="index.php" class="brand">bidora<span>.</span></a>
                <p>Buy at a fixed price, bid in live auctions, or scan a barcode to find the best price across Bidora stores.</p>
            </div>

            <div class="footer-column">
                <h4>Shop</h4>
                <a href="index.php?page=products">All products</a>
                <a href="index.php?page=auctions">Live auctions</a>
                <a href="index.php?page=deals">Deals</a>
                <a href="index.php?page=categories">Categories</a>
                <a href="index.php?page=barcode">Compare prices</a>
            </div>

            <div class="footer-column">
                <h4>Your account</h4>
                <a href="index.php?page=account">Profile</a>
                <a href="index.php?page=orders">Orders</a>
                <a href="index.php?page=watchlist">Watchlist</a>
                <a href="index.php?page=my_bids">My bids</a>
                <a href="index.php?page=notifications">Notifications</a>
                <a href="index.php?page=reviews">Reviews and feedback</a>
            </div>

            <div class="footer-column">
                <h4>Sell</h4>
                <a href="index.php?page=sell">Sell an item</a>
                <a href="index.php?page=listings">Your listings</a>
                <a href="index.php?page=sales">Your sales</a>
                <a href="index.php?page=help">Help center</a>
            </div>

        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Bidora. Prices in Egyptian pounds (EGP).</span>
            <span>Web Engineering project</span>
            <a href="assets/IMAGE_CREDITS.txt">Image credits</a>
        </div>

    </div>
</footer>

<script src="assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/main.js') ?>"></script>

</body>
</html>
