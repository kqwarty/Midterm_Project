<?php
require_once __DIR__ . '/../api/session.php';
if (!isset($_SESSION['account_id'])) {
    header('Location: login.php', true, 303);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PaTealawa - Profile</title>

    <link rel="stylesheet" href="../asset/image/css/Profile.css">
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/Profile.js" defer></script>
</head>

<body>

   <header class="site-header">

        <a href="index.php" class="brand">
            <img src="../asset/image/logo-transparent.png" alt="PaTealawa Logo">
        </a>

        <nav class="main-nav">

            <a href="index.php">Home</a>

            <a href="MenuMilk.php">Menu</a>

            <a href="Cart.php">
                Cart
                <span id="cartCount">0</span>
            </a>

            <a href="Profile.php" class="active">
                Profile
            </a>

            <a href="Services.php">
                Services
            </a>

            <a href="MyOrder.php" class="order-button">
                My Order
            </a>

        </nav>

    </header>


    <main class="page-content">

        <section class="intro">

            <button type="button" class="profile-icon" id="profileIcon" aria-label="Change profile photo">
                <span id="profileIconPlaceholder">👤</span>
                <img id="profileIconImage" alt="" hidden>
            </button>

            <h1>Your Profile</h1>

            <p>
                Manage your personal information for faster and easier orders.
            </p>

        </section>


        <section class="content-panel">

            <div class="profile-header">

                <label class="photo-picker" for="profilePhoto">
                    <span class="avatar">
                        <span id="avatarPlaceholder">👤</span>
                        <img id="profileAvatar" alt="Profile photo" hidden>
                    </span>
                    <span class="photo-picker-label">Change photo</span>
                    <input type="file" id="profilePhoto" accept="image/*">
                </label>

                <div>
                    <h2>Personal Information</h2>
                    <p>Update your details below.</p>
                </div>

            </div>


            <form id="profileForm" class="form-stack">

                <div class="form-group">

                    <label for="profileName">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="profileName"
                        name="name"
                        placeholder="Enter your full name"
                        autocomplete="name"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="profileEmail">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="profileEmail"
                        name="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="profilePhone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="profilePhone"
                        name="phone"
                        placeholder="Enter your phone number"
                        autocomplete="tel"
                    >

                </div>


                <div class="form-group">

                    <label for="profileAddress">
                        Address
                    </label>

                    <textarea
                        id="profileAddress"
                        name="address"
                        placeholder="Enter your delivery address"
                        rows="4"
                    ></textarea>

                </div>


                <button
                    type="submit"
                    class="form-button"
                >
                    💾 Save Profile
                </button>


                <p
                    id="profileMessage"
                    role="status"
                    aria-live="polite"
                ></p>

            </form>

        </section>


        <section class="info-card">

            <h2>📋 Account Information</h2>

            <div class="info-row">
                <span>Account Status</span>
                <strong class="status-active">
                    Active
                </strong>
            </div>

            <div class="info-row">
                <span>Order History</span>
                <a href="MyOrder.php">
                    View Orders
                </a>
            </div>

            <div class="info-row">
                <span>Shopping Cart</span>
                <a href="Cart.php">
                    View Cart
                </a>
            </div>

            <div class="profile-logout">
                <button type="button" class="logout-button" id="logoutButton">
                    Log Out
                </button>
                <p id="logoutMessage" role="status" aria-live="polite"></p>
            </div>

        </section>

    </main>


    <footer class="site-footer">

        <div class="footer-column">

            <strong data-store-setting="shopName">PaTealawa</strong>

            <br>

            Milk Tea Co.

            <br>

            <span>
                Brewed with love · Delivered with care
            </span>

        </div>


        <div class="footer-column">

            <strong>Contact Us</strong>

            <br>

            <span data-store-setting="phone">0915 753 512</span>

            <br>

            <span data-store-setting="address">Del Carmen, San Jose</span>

            <br>

            <span data-store-setting="hours">9 AM - 10 PM</span>

        </div>


        <div class="footer-column">

            <strong>Quick Links</strong>

            <br>

            <a href="MenuMilk.php">
                Menu
            </a>

            <br>

            <a href="MyOrder.php">
                Track Order
            </a>

            <br>

            <a href="Cart.php">
                Check Out
            </a>

        </div>


        <small>
            © 2026 PaTealawa Milk Tea Co. All rights reserved.
        </small>

    </footer>


    <div id="toast" class="toast">
        Profile saved successfully!
    </div>

    <script src="../asset/image/js/interactions.js" defer></script>
</body>

</html>