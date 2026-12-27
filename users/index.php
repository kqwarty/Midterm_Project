<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

$accountName = trim((string)($_SESSION['account_name'] ?? ''));
$accountNameAttribute = htmlspecialchars($accountName, ENT_QUOTES, 'UTF-8');
$accountLink = $accountName !== '' ? 'Profile.php' : 'register.php';
$accountLinkLabel = $accountName !== '' ? 'My Account →' : 'Sign Up →';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PaTealawa Milk Tea</title>
    <link rel="stylesheet" href="../asset/image/css/index.css">
    <script src="../asset/image/js/index.js" defer></script>
</head>
<body data-account-name="<?= $accountNameAttribute ?>">

    <header class="topbar">
        <a href="index.php" class="logo">
            <img src="../asset/image/logo-transparent.png" alt="PaTealawa Logo">
        </a>

        <div class="fresh">🧋 Freshly brewed, always</div>

        <a href="<?= $accountLink ?>" class="btn signup-btn"><?= $accountLinkLabel ?></a>
    </header>

    <main>
        <section class="hero">
            <div class="hero-left">
                <h1 class="animate">
                    Life's better with our<br>snacks.
                </h1>

                <p class="description animate">
                    Milk tea, fruit tea, and coffee —
                    customized your way and delivered to your door.
                </p>

                <a href="login.php" class="btn order-btn animate">
                    Order Now →
                </a>

                <p class="small-text">
                    Free signup · Track your order ·
                    Pay by cash, GCash, or card
                </p>

                <div class="images">
                    <img src="../asset/image/milk teas.jpg"
                         alt="Fresh milk tea" class="drink">

                    <img src="../asset/image/MILKTEA.jpg"
                         alt="Iced milk tea" class="drink">
                </div>
            </div>

            <div class="divider"></div>

            <div class="features">
                <article class="feature">
                    <div class="icon">🎚️</div>
                    <h2>Made Your Way</h2>
                    <p>Choose your size, sugar level, ice and toppings.</p>
                </article>

                <article class="feature">
                    <div class="icon">🚚</div>
                    <h2>Delivered to You</h2>
                    <p>Order for delivery or pickup. Fresh drinks from our shop.</p>
                </article>

                <article class="feature">
                    <div class="icon">📍</div>
                    <h2>Track Your Order</h2>
                    <p>Follow your order from pending to ready.</p>
                </article>
            </div>
        </section>

        <section class="cta">
            <h2>Thirsty yet?</h2>
            <p>Your perfect cup is a few taps away.</p>
            <a href="login.php" class="btn">Order Now →</a>
        </section>
    </main>

    <footer class="footer">
        <div>
            <h3 data-store-setting="shopName">PaTealawa</h3>
            <p>Milk Tea Co.</p>
            <p>Brewed with love · Delivered with care</p>
        </div>

        <div>
            <h3>Contact Us</h3>
            <p data-store-setting="phone">0915 753 512</p>
            <p data-store-setting="address">Del Carmen, San Jose</p>
            <p data-store-setting="hours">9 AM – 10 PM</p>
        </div>

        <div>
            <h3>Quick Links</h3>
            <a href="MenuMilk.php">Menu</a>
            <a href="MyOrder.php">Track Your Order</a>
            <a href="Cart.php">Check Out</a>
            <a href="../admin/admin-login.php">Admin Panel</a>
        </div>

        <div class="copyright">
            © 2026 PaTealawa Milk Tea Co.
        </div>
    </footer>

    <div class="toast" id="toast" role="status"></div>

    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
