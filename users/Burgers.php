<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PaTealawa Milk Tea — Burgers</title>

    <link rel="stylesheet" href="../asset/image/css/Burgers.css">
    <link rel="stylesheet" href="../asset/image/css/MenuCategoryTheme.css">
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/Burgers.js" defer></script>
    <script src="../asset/image/js/StoreMenu.js" defer></script>
</head>

<body class="menu-category-page">

    <header class="site-header">

        <a class="brand" href="index.php">
            <img
                class="brand-image"
                src="../asset/image/logo-transparent.png"
                alt="PaTealawa Logo"
            >
        </a>

        <nav class="main-nav">

            <a href="index.php">Home</a>

            <a class="active" href="MenuMilk.php">
                Menu
            </a>

            <a href="Cart.php">
                Cart <span id="cartCount"></span>
            </a>

            <a href="Profile.php">
                Profile
            </a>

            <a href="Services.php">
                Services
            </a>

            <a class="nav-button" href="MyOrder.php">
                My Order
            </a>

        </nav>

    </header>


    <main class="page-content">

        <section class="intro">

            <h1>Our Menu</h1>

            <p>
                Pick a meal and make it yours. Enjoy!
            </p>

        </section>


        <nav class="category-tabs">

            <a class="category" href="MenuMilk.php">
                Milk Tea
            </a>

            <a class="category" href="FruitSoda.php">
                Fruit Soda
            </a>

            <a class="category active" href="Burgers.php">
                Burgers
            </a>

            <a class="category" href="ComboMenu.php">
                Combo Snack Menu
            </a>

        </nav>


        <section class="menu-section" data-menu-group="Burgers">

            <h2>Burgers</h2>

            <div class="product-grid">


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Plain Burger.jpg"
                        alt="Plain Burger"
                    >

                    <div class="product-info">

                        <h3>Plain Burger</h3>

                        <p class="description">
                            Beef patty only
                        </p>

                        <p class="price">
                            ₱30
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'burger-plain',
                                'Plain Burger',
                                30,
                                '../asset/image/Plain Burger.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Cheese Burger.jpg"
                        alt="Cheese Burger"
                    >

                    <div class="product-info">

                        <h3>Cheese Burger</h3>

                        <p class="description">
                            Beef patty + cheese
                        </p>

                        <p class="price">
                            ₱35
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'burger-cheese',
                                'Cheese Burger',
                                35,
                                '../asset/image/Cheese Burger.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                 <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Egg Burger.jpg"
                        alt="Egg Burger"
                    >

                    <div class="product-info">

                        <h3>Egg Burger</h3>

                        <p class="description">
                            Beef patty + egg
                        </p>

                        <p class="price">
                            ₱45
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'burger-egg',
                                'Egg Burger',
                                45,
                                '../asset/image/Egg Burger.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Egg & Cheese Burger.jpg"
                        alt="Egg and Cheese Burger"
                    >

                    <div class="product-info">

                        <h3>Egg & Cheese Burger</h3>

                        <p class="description">
                            Beef patty + egg + cheese
                        </p>

                        <p class="price">
                            ₱50
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'burger-egg-cheese',
                                'Egg & Cheese Burger',
                                50,
                                '../asset/image/Egg & Cheese Burger.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>

            </div>

        </section>

    </main>


    <footer class="site-footer">

        <div>

            <strong data-store-setting="shopName">PaTealawa</strong><br>

            Milk Tea Co.<br>

            <span>
                Brewed with love · Delivered with care
            </span>

        </div>


        <div>

            <strong>Contact Us</strong><br>

            <span data-store-setting="phone">0917 553 512</span><br>

            <span data-store-setting="address">Del Carmen, San Jose</span><br>

            <span data-store-setting="hours">9 AM - 10 PM</span>

        </div>


        <div>

            <strong>Quick Links</strong><br>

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


    <div
        id="toast"
        class="toast"
        role="status"
        aria-live="polite"
    ></div>

    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>