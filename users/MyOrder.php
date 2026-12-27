<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>PaTealawa Milk Tea - My Order</title>

    <link rel="stylesheet"
        href="../asset/image/css/MenuMilk.css">

    <link rel="stylesheet"
        href="../asset/image/css/MyOrder.css">

    <script
        src="../asset/image/js/PatealawaStorage.js"
        defer>
    </script>

    <script
        src="../asset/image/js/PatealawaApi.js"
        defer>
    </script>

    <script
        src="../asset/image/js/MyOrder.js"
        defer>
    </script>

</head>


<body data-page="order">


    <header class="site-header">

        <a
            class="brand"
            href="index.php"
            aria-label="PaTealawa home">

            <img
                class="brand-image"
                src="../asset/image/logo-transparent.png"
                alt="PaTealawa Milk Tea logo">

        </a>


        <nav
            class="main-nav"
            aria-label="Main navigation">

            <a href="index.php">
                Home
            </a>

            <a href="MenuMilk.php">
                Menu
            </a>

            <a href="Cart.php">

                Cart

                <span id="cartCount">
                    0
                </span>

            </a>

            <a href="Profile.php">
                Profile
            </a>

            <a href="Services.php">
                Services
            </a>

            <a
                class="nav-button order-button active"
                href="MyOrder.php"
                aria-current="page">

                My Order

            </a>

        </nav>

    </header>


    <main class="page-content">


        <!-- INTRO -->

        <section class="intro">

            <h1>
                Track Your Order
            </h1>

            <p>
                See the latest progress for your PaTealawa order.
            </p>

        </section>



        <section
            class="content-panel"
            aria-live="polite">


            <div
                id="noOrder"
                class="empty-state">

                <div class="empty-icon">
                    🧋
                </div>

                <h2>
                    No active order
                </h2>

                <p>
                    Your placed order will appear here.
                </p>

                <a
                    class="form-button"
                    href="MenuMilk.php">

                    Browse the Menu

                </a>

            </div>



            <div
                id="orderDetails"
                hidden>



                <div class="order-header">

                    <div>

                        <p class="small-label">
                            Order Number
                        </p>

                        <h2 id="orderId">
                            PT-000000
                        </h2>

                        <p id="orderPlaced">
                        </p>

                    </div>


                    <div
                        id="statusBadge"
                        class="status-badge pending">

                        Pending

                    </div>

                </div>



                <div class="status-box">

                    <span class="status-icon">
                        🧋
                    </span>

                    <div>

                        <h2 id="orderStatus">
                            Order Placed
                        </h2>

                        <p id="statusDescription">
                            Your order has been received.
                        </p>

                    </div>

                </div>



                <ol
                    class="progress-list"
                    aria-label="Order progress">

                    <li data-step="0">

                        <span class="step-number">
                            1
                        </span>

                        <span>
                            Order Placed
                        </span>

                    </li>


                    <li data-step="1">

                        <span class="step-number">
                            2
                        </span>

                        <span>
                            Preparing
                        </span>

                    </li>


                    <li data-step="2">

                        <span class="step-number">
                            3
                        </span>

                        <span>
                            Ready
                        </span>

                    </li>


                    <li data-step="3">

                        <span class="step-number">
                            4
                        </span>

                        <span>
                            Completed
                        </span>

                    </li>

                </ol>



                <div class="section-title">

                    <h2>
                        Your Order
                    </h2>

                </div>


                <div
                    id="orderSummary"
                    class="order-items">

                </div>


                <div class="order-information">


                    <div class="info-card">

                        <span class="info-label">
                            Order Type
                        </span>

                        <strong id="orderMethod">
                            Pickup
                        </strong>

                    </div>


                    <div class="info-card">

                        <span class="info-label">
                            Payment
                        </span>

                        <strong id="orderPayment">
                            Cash
                        </strong>

                    </div>


                </div>



                
                <div class="price-summary">

                    <div class="price-row">

                        <span>
                            Subtotal
                        </span>

                        <span>
                            ₱<span id="orderSubtotal">
                                0.00
                            </span>
                        </span>

                    </div>


                    <div class="price-row">

                        <span>
                            Delivery Fee
                        </span>

                        <span>
                            ₱<span id="orderDelivery">
                                0.00
                            </span>
                        </span>

                    </div>


                    <div class="price-row total-row">

                        <strong>
                            Total
                        </strong>

                        <strong>
                            ₱<span id="orderTotal">
                                0.00
                            </span>
                        </strong>

                    </div>

                </div>



               
                <div class="order-actions">

                    <button
                        type="button"
                        id="refreshOrder"
                        class="refresh-button">

                        ↻ Refresh Order

                    </button>


                    <a
                        href="MenuMilk.php"
                        class="menu-button">

                        + Order More

                    </a>

                </div>


            </div>

        </section>

    </main>



    <footer class="site-footer">

        <div>

            <strong data-store-setting="shopName">
                PaTealawa
            </strong>

            <br>

            Milk Tea Co.

            <br>

            <span>
                Brewed with love ·
                Delivered with care
            </span>

        </div>


        <div>

            <strong>
                Contact Us
            </strong>

            <br>

            <span data-store-setting="phone">0915 753 512</span>

            <br>

            <span data-store-setting="address">Del Carmen, San Jose</span>

            <br>

            <span data-store-setting="hours">9 AM - 10 PM</span>

        </div>


        <div>

            <strong>
                Quick Links
            </strong>

            <br>

            <a href="MenuMilk.php">
                Menu
            </a>

            <br>

            <a href="Services.php">
                Services
            </a>

            <br>

            <a href="Cart.php">
                Check Out
            </a>

        </div>


        <small>
            © 2026 PaTealawa Milk Tea Co.
            All rights reserved.
        </small>

    </footer>



    <!-- TOAST -->

    <div
        id="toast"
        class="toast">

    </div>


    <script src="../asset/image/js/interactions.js" defer></script>
</body>

</html>