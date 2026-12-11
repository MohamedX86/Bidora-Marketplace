# Bidora — Online Shopping & Auction Platform

> **Bidora — Shop. Sell. Bid.**

Bidora is an eBay-inspired marketplace where users can buy products at a fixed price, bid in live auctions,
open their own store and sell, and scan product barcodes to compare prices between stores.

Built with **PHP + MySQL (MariaDB)**, **HTML, CSS and JavaScript**, running locally on **XAMPP**.

---

## Features

| Area | What is implemented |
|---|---|
| Accounts | Register, login, logout, edit profile, change password (bcrypt hashing, CSRF protection) |
| Browsing | Home page, shop with search, category / price / sale-type filters and sorting, categories page, product details, store pages |
| Recommendations | Similar Products on every product page, My Feed based on the user's favourite categories, "also sold by other stores" shortcut to price comparison |
| Cart & checkout | Add to cart, buy now, update quantity, remove, clear, checkout with stock validation |
| Payment (simulation) | Cash on Delivery, Card (simulation), Wallet (simulation) — saved in the `payments` table |
| Shipping (simulation) | Standard, Express, Store Pickup — saved in the `shipments` table with a tracking code |
| Orders | Purchase history, order details, order status, payment status, shipment tracking |
| Auctions | Live auctions with countdown, bidding with minimum increment, outbid alerts, auto-closing, winner checkout, My Bids, Won Auctions |
| Selling | Create a store, sell an item (fixed price or auction), upload images, manage listings, edit, activate/deactivate |
| Seller center | My Sales, sale details, update shipment (Packed → Shipped → Delivered) |
| Barcode scanner | Scan with the camera, upload a barcode image, or type it — finds the product in the catalog |
| Price comparison | Compares the same product (same barcode) across all stores, sorted by total price (price + shipping) |
| Barcode listing | Scanning a barcode on the Sell page fills the listing fields automatically |
| Notifications | Real-time notification counter: orders, sales, bids, outbid, auction won/ended, shipment updates, reviews, new listings from followed sellers, new matches for saved searches |
| Engagement | Watchlist, follow sellers, saved searches, My Feed (based on chosen categories), Special Deals |
| Reviews & feedback | Product reviews, buyer → seller feedback and seller → buyer feedback after delivery, reputation score |

---

## Requirements

- XAMPP (Apache + MySQL/MariaDB) with PHP 8.0 or newer
- A modern browser (Chrome / Edge). The camera scanner works on `http://localhost`.

## Installation

1. Copy the `bidora` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **http://localhost/phpmyadmin** → **Import** → choose `database/bidora.sql` → **Import**.
   (The file creates the `bidora` database with all tables and demo data.)
4. Open **http://localhost/bidora/**

Database settings are in `config/Database.php` (default XAMPP: user `root`, empty password, database `bidora`).

---

## Demo accounts

All demo accounts use the password: **`Bidora@2026`**

| Role | Email | Store |
|---|---|---|
| Seller | seller1@bidora.test | Tech Avenue |
| Seller | seller2@bidora.test | Urban Market |
| Seller | seller3@bidora.test | Everyday Hub |
| Seller | seller4@bidora.test | Collective Shop |
| Seller | seller5@bidora.test | Prime Outlet |
| Seller | seller6@bidora.test | Bright Finds |
| Buyer | buyer1@bidora.test | — |
| Buyer | buyer2@bidora.test | — |
| Buyer | buyer3@bidora.test | — |
| Buyer | buyer4@bidora.test | — |

You can also register a new account from the Register page.

## Suggested demo walkthrough

1. **Buyer:** log in as `buyer2@bidora.test` → search a product → add to cart → checkout
   (choose shipping + payment) → see the order in **My Orders** and the alert in **Notifications**.
2. **Auction:** open **Live Auctions** → place a bid → log in as another buyer and outbid → the first buyer gets an "outbid" notification.
3. **Barcode & compare:** open **Scan Barcode** → use the camera on `docs/demo_barcodes.png`
   (or type `2000000000022`) → see the price comparison between stores.
4. **Seller:** log in as the seller of the product you bought (the store name is shown on the product page)
   → **My Sales** → open the new order → update the shipment to Packed / Shipped / Delivered → the buyer is notified.
5. **Sell an item:** **Sell an Item** → scan or type a barcode (e.g. `2000000000190`) → the form is filled
   automatically → set price, auction duration and shipping → publish.
6. **Reviews:** after delivery, the buyer reviews the product and rates the seller, and the seller rates the buyer,
   from **Reviews & Feedback**.
7. **Follow & saved searches:** follow a store or save a search (e.g. "camera"); when a matching item is listed,
   a notification appears automatically.

---

## Project structure

```
bidora/
├── index.php            Front controller / router (?page=...)
├── config/              Database connection
├── core/                Auth, CSRF and helper functions
├── controllers/         Request handling for each module
├── models/              Database logic (prepared statements)
├── views/               Pages (layouts, products, cart, checkout, auctions, seller, ...)
├── assets/              CSS, JavaScript, fonts, barcode scanner library (ZXing, bundled locally)
├── uploads/products/    Product images (protected by .htaccess)
├── database/bidora.sql  Full database: structure + demo data
└── docs/                Demo barcodes for the scanner
```

## Database (main tables)

`users`, `stores`, `categories`, `catalog` (products by barcode), `products` (store listings),
`product_images`, `auctions`, `bids`, `cart_items`, `orders`, `order_items`, `payments`, `shipments`,
`notifications`, `watchlist`, `followed_sellers`, `saved_searches`, `user_interests`, `reviews`,
`user_feedback`, `deals`.

## Security

- Passwords hashed with `password_hash()` (bcrypt)
- All queries with user input use prepared statements (SQL injection safe)
- Output escaped with `htmlspecialchars()` (XSS safe)
- CSRF tokens on every form, session ID regenerated on login
- Upload validation by real MIME type; the uploads folder cannot execute scripts
- Users can only see their own orders and edit their own listings; sellers cannot buy or bid on their own items

## Notes

- Payments and shipping companies are **simulated** as requested — no real payment gateway or external API is used.
- When the database is imported, active demo auctions are set to end 5–9 days after the import time,
  so the Live Auctions page always has running auctions.
- Product photos are from Unsplash (see `assets/IMAGE_CREDITS.txt`).
- Fonts (Bricolage Grotesque and Instrument Sans, SIL Open Font License) are bundled in `assets/fonts`,
  so the design looks the same without an internet connection.
