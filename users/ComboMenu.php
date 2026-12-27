<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PaTealawa Milk Tea — Combo Snack Menu</title>

    <link rel="stylesheet" href="../asset/image/css/ComboMenu.css">
    <link rel="stylesheet" href="../asset/image/css/MenuCategoryTheme.css">
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/ComboMenu.js" defer></script>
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
                Cart <span id="cartCount">0</span>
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
                Pick a snack or combo and enjoy!
            </p>

        </section>


        <nav class="category-tabs">

            <a class="category" href="MenuMilk.php">
                Milk Tea
            </a>

            <a class="category" href="FruitSoda.php">
                Fruit Soda
            </a>

            <a class="category" href="Burgers.php">
                Burgers
            </a>

            <a class="category active" href="ComboMenu.php">
                Combo Snack Menu
            </a>

        </nav>


        <section class="menu-section" data-menu-group="Combo Snack Menu">

            <h2>Combo Snack Menu</h2>

            <div class="product-grid">


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/French Fries.jpg"
                        alt="French Fries"
                    >

                    <div class="product-info">

                        <h3>French Fries</h3>

                        <p class="price">
                            ₱30
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-fries',
                                'French Fries',
                                30,
                                '../asset/image/French Fries.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/siomai.jpg"
                        alt="Siomai"
                    >

                    <div class="product-info">

                        <h3>Siomai</h3>

                        <p class="price">
                            ₱20
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-siomai',
                                'Siomai',
                                20,
                                '../asset/image/siomai.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Hotdog in Bun.jpg"
                        alt="Hotdog in Bun"
                    >

                    <div class="product-info">

                        <h3>Hotdog in Bun</h3>

                        <p class="price">
                            ₱65
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-hotdog',
                                'Hotdog in Bun',
                                65,
                                '../asset/image/Hotdog in Bun.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Footlong Hotdog in Bun.jpg"
                        alt="Footlong Hotdog in Bun"
                    >

                    <div class="product-info">

                        <h3>Footlong Hotdog in Bun</h3>

                        <p class="price">
                            ₱95
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-footlong',
                                'Footlong Hotdog in Bun',
                                95,
                                '../asset/image/Footlong Hotdog in Bun.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Milk Tea with Burger.jpg"
                        alt="Milk Tea with Burger"
                    >

                    <div class="product-info">

                        <h3>Milk Tea w/ Burger</h3>

                        <p class="price">
                            ₱60
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-milk-tea-burger',
                                'Milk Tea w/ Burger',
                                60,
                                '../asset/image/Milk Tea with Burger.jpg'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/Burger with Fries,milktea.png"
                        alt="Milk Tea with Burger and Fries"
                    >

                    <div class="product-info">

                        <h3>Milk Tea w/ Burger, Fries</h3>

                        <p class="price">
                            ₱100
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-burger-fries',
                                'Milk Tea w/ Burger, Fries',
                                100,
                                '../asset/image/Burger with Fries,milktea.png'
                            )"
                        >
                            Add to Cart
                        </button>

                    </div>

                </div>


                <div class="product-card">

                    <img
                        class="product-image"
                        src="../asset/image/siomaifries.png"
                        alt="Milk Tea with Burger Fries and Siomai"
                    >

                    <div class="product-info">

                        <h3>Milk Tea w/ Burger, Fries, Siomai</h3>

                        <p class="price">
                            ₱150
                        </p>

                        <button
                            class="add-button"
                            onclick="addToCart(
                                'combo-full',
                                'Milk Tea w/ Burger, Fries, Siomai',
                                150,
                                '../asset/image/siomaifries.png'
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