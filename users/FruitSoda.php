<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PaTealawa Milk Tea — Fruit Soda</title>

    <link rel="stylesheet" href="../asset/image/css/FruitSoda.css">
    <link rel="stylesheet" href="../asset/image/css/MenuCategoryTheme.css">
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/FruitSoda.js" defer></script>
    <script src="../asset/image/js/StoreMenu.js" defer></script>
</head>

<body class="menu-category-page">

<header class="site-header">

    <a class="brand" href="index.php">
        <img class="brand-image" src="../asset/image/logo-transparent.png" alt="PaTealawa Logo">
    </a>

    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a class="active" href="MenuMilk.php">Menu</a>

        <a href="Cart.php">
            Cart <span id="cartCount">0</span>
        </a>

        <a href="Profile.php">Profile</a>
        <a href="Services.php">Services</a>

        <a class="nav-button" href="MyOrder.php">
            My Order
        </a>
    </nav>

</header>


<main class="page-content">

    <!-- INTRO -->
    <section class="intro">
        <h1>Our Menu</h1>
        <p>Pick a drink and customize it your way.</p>
    </section>


    <nav class="category-tabs">

        <a class="category" href="MenuMilk.php">
            Milk Tea
        </a>

        <a class="category active" href="FruitSoda.php">
            Fruit Soda
        </a>

        <a class="category" href="Burgers.php">
            Burgers
        </a>

        <a class="category" href="ComboMenu.php">
            Combo Snack Menu
        </a>

    </nav>


    <section class="menu-section" data-menu-group="Fruit Soda">

        <h2>FRUIT Soda & Float</h2>

        <div class="product-grid">

            <div class="product-card">

                <img
                    class="product-image"
                    src="../asset/image/Lychee.jpg"
                    alt="Lychee Fruit Soda"
                >

                <div class="product-info">

                    <h3>Lychee</h3>

                    <p class="description">
                        Sweet and refreshing lychee soda.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱60</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-lychee',
                                'Lychee',
                                60,
                                '../asset/image/Lychee.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>


            <div class="product-card">

                <img
                    class="product-image"
                    src="../asset/image/Strawberry.jpg"
                    alt="Strawberry Fruit Soda"
                >

                <div class="product-info">

                    <h3>Strawberry</h3>

                    <p class="description">
                        Fruity strawberry soda drink.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱60</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-strawberry',
                                'Strawberry',
                                60,
                                '../asset/image/Strawberry.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>


            <div class="product-card">

                <img
                    class="product-image"
                    src="../asset/image/Four Season.jpg"
                    alt="Four Season Fruit Soda"
                >

                <div class="product-info">

                    <h3>Four Season</h3>

                    <p class="description">
                        A refreshing four-season fruit soda.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱60</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-four-season',
                                'Four Season',
                                60,
                                '../asset/image/Four Season.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>


            <div class="product-card">

                <img
                    class="product-image"
                    src="../asset/image/Green Apple.jpg"
                    alt="Green Apple Fruit Soda"
                >

                <div class="product-info">

                    <h3>Green Apple</h3>

                    <p class="description">
                        Fresh and sweet green apple soda.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱60</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-green-apple',
                                'Green Apple',
                                60,
                                '../asset/image/Green Apple.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>


            <div class="product-card">

                <img
                    class="product-image"
                    src="../asset/image/Blue Lemonade.jpg"
                    alt="Blue Lemonade"
                >

                <div class="product-info">

                    <h3>Blue Lemonade</h3>

                    <p class="description">
                        Cool and refreshing blue lemonade.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱60</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-blue-lemonade',
                                'Blue Lemonade',
                                60,
                                '../asset/image/Blue Lemonade.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>


            <div class="product-card">

                <span class="new-badge">NEW</span>

                <img
                    class="product-image"
                    src="../asset/image/cokefloat.jpg"
                    alt="Coke Float"
                >

                <div class="product-info">

                    <h3>Coke Float</h3>

                    <p class="description">
                        Classic cola topped with creamy vanilla ice cream.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱50</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-coke-float',
                                'Coke Float',
                                50,
                                '../asset/image/cokefloat.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>


            <div class="product-card">

                <span class="new-badge">NEW</span>

                <img
                    class="product-image"
                    src="../asset/image/coffeefloat.jpg"
                    alt="Coffee Float"
                >

                <div class="product-info">

                    <h3>Coffee Float</h3>

                    <p class="description">
                        Iced coffee topped with creamy vanilla ice cream.
                    </p>

                    <div class="product-bottom">

                        <p class="price">₱60</p>

                        <button
                            class="add-button"
                            onclick="openCustomize(
                                'soda-coffee-float',
                                'Coffee Float',
                                60,
                                '../asset/image/coffeefloat.jpg'
                            )"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>

        </div>

    </section>

</main>



<div class="modal" id="customizeModal">

    <div class="modal-box">

        <button
            class="close-button"
            onclick="closeCustomize()"
        >
            ×
        </button>

        <h2>Customize Your Drink</h2>

        <p class="selected-product">
            <strong id="selectedName">Fruit Soda</strong>
        </p>


        <label for="flavor">
            Flavor
        </label>

        <select id="flavor">

            <option value="Lychee">
                Lychee
            </option>

            <option value="Strawberry">
                Strawberry
            </option>

            <option value="Four Season">
                Four Season
            </option>

            <option value="Green Apple">
                Green Apple
            </option>

            <option value="Blue Lemonade">
                Blue Lemonade
            </option>

            <option value="Coke Float">
                Coke Float
            </option>

            <option value="Coffee Float">
                Coffee Float
            </option>

        </select>


        <label for="size">
            Size
        </label>

        <select id="size">

            <option value="Regular" data-add="0">
                Regular — ₱0
            </option>

            <option value="Large" data-add="15">
                Large — +₱15
            </option>

        </select>


        <label for="sugar">
            Sugar Level
        </label>

        <select id="sugar">

            <option value="100% Sugar">
                100% Sugar
            </option>

            <option value="75% Sugar">
                75% Sugar
            </option>

            <option value="50% Sugar">
                50% Sugar
            </option>

            <option value="25% Sugar">
                25% Sugar
            </option>

            <option value="No Sugar">
                No Sugar
            </option>

        </select>


        <label for="ice">
            Ice Level
        </label>

        <select id="ice">

            <option value="Regular Ice">
                Regular Ice
            </option>

            <option value="Less Ice">
                Less Ice
            </option>

            <option value="No Ice">
                No Ice
            </option>

        </select>


        <label>
            Quantity
        </label>

        <div class="quantity-control">

            <button
                type="button"
                onclick="changeQuantity(-1)"
            >
                −
            </button>

            <span id="quantity">
                1
            </span>

            <button
                type="button"
                onclick="changeQuantity(1)"
            >
                +
            </button>

        </div>


        <div class="modal-total">

            Total:
            <strong>
                ₱<span id="modalTotal">60</span>
            </strong>

        </div>


        <button
            class="confirm-button"
            onclick="confirmAddToCart()"
        >
            Add to Cart
        </button>

    </div>

</div>



<footer class="site-footer">

    <div class="footer-column">

        <strong data-store-setting="shopName">PaTealawa</strong><br>

        Milk Tea Co.<br>

        <span>
            Brewed with love · Delivered with care
        </span>

    </div>


    <div class="footer-column">

        <strong>Contact Us</strong><br>

        <span data-store-setting="phone">0917 553 512</span><br>

        <span data-store-setting="address">Del Carmen, San Jose</span><br>

        <span data-store-setting="hours">9 AM - 10 PM</span>

    </div>


    <div class="footer-column">

        <strong>Quick Links</strong><br>

        <a href="MenuMilk.php">
            Menu
        </a><br>

        <a href="MyOrder.php">
            Track Order
        </a><br>

        <a href="Cart.php">
            Check Out
        </a>

    </div>


    <small>
        © 2026 PaTealawa Milk Tea Co. All rights reserved.
    </small>

</footer>


<div id="toast" class="toast"></div>


    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>