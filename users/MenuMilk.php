<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PaTealawa Milk Tea - Milk Tea</title>

    <link rel="stylesheet" href="../asset/image/css/MenuMilk.css">
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/MenuMilk.js" defer></script>
    <script src="../asset/image/js/StoreMenu.js" defer></script>
</head>

<body>

    <header>

        <a href="index.php">
            <img
                src="../asset/image/logo-transparent.png"
                alt="PaTealawa Logo"
                class="logo"
            >
        </a>

        <nav>

            <a href="index.php">
                Home
            </a>

            <a href="MenuMilk.php" class="active">
                Menu
            </a>

            <a href="Cart.php">
                Cart
                <span id="cartCount">0</span>
            </a>

            <a href="Profile.php">
                Profile
            </a>

            <a href="Services.php">
                Services
            </a>

            <a href="MyOrder.php" class="order-link">
                My Order
            </a>

        </nav>

    </header>


    <main>

        <section class="intro">

            <h1>
                Our Menu
            </h1>

            <p>
                Choose your favorite milk tea and make it yours.
            </p>

        </section>


        <section class="categories">

            <a
                href="MenuMilk.php"
                class="category active"
            >
                Milk Tea
            </a>

            <a
                href="FruitSoda.php"
                class="category"
            >
                Fruit Soda
            </a>

            <a
                href="Burgers.php"
                class="category"
            >
                Burgers
            </a>

            <a
                href="ComboMenu.php"
                class="category"
            >
                Combo Menu
            </a>

        </section>


        <section class="menu-section" data-menu-group="Milk Tea" data-menu-type="regular">

            <h2>
                Regular Offers
            </h2>

            <div class="products">


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Wintermelon Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Wintermelon Milk Tea
                    </h3>

                    <p>
                        Sweet and refreshing wintermelon flavor
                    </p>

                    <div class="price">
                        ₱45
                    </div>

                    <button
                        class="add-button"
                        onclick="openDrinkModal('Wintermelon', 45)"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Chocolate Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Chocolate Milk Tea
                    </h3>

                    <p>
                        Rich and creamy chocolate flavor
                    </p>

                    <div class="price">
                        ₱45
                    </div>

                    <button
                        class="add-button"
                        onclick="openDrinkModal('Chocolate', 45)"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Taro Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Taro Milk Tea
                    </h3>

                    <p>
                        Creamy and delicious taro flavor
                    </p>

                    <div class="price">
                        ₱45
                    </div>

                    <button
                        class="add-button"
                        onclick="openDrinkModal('Taro', 45)"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Cookies and Cream Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Cookies & Cream
                    </h3>

                    <p>
                        Creamy milk tea with cookie flavor
                    </p>

                    <div class="price">
                        ₱50
                    </div>

                    <button
                        class="add-button"
                        onclick="openDrinkModal('Cookies & Cream', 50)"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Matcha Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Matcha Milk Tea
                    </h3>

                    <p>
                        Smooth and refreshing matcha flavor
                    </p>

                    <div class="price">
                        ₱50
                    </div>

                    <button
                        class="add-button"
                        onclick="openDrinkModal('Matcha', 50)"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Strawberry Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Strawberry Milk Tea
                    </h3>

                    <p>
                        Sweet and fruity strawberry flavor
                    </p>

                    <div class="price">
                        ₱50
                    </div>

                    <button
                        class="add-button"
                        onclick="openDrinkModal('Strawberry', 50)"
                    >
                        +
                    </button>

                </div>

            </div>

        </section>


        <section class="menu-section" data-menu-group="Milk Tea" data-menu-type="special">

            <h2>
                Special Offers
            </h2>

            <div class="products">


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Special Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Special Milk Tea
                    </h3>

                    <p>
                        Our special creamy milk tea
                    </p>

                    <div class="price">
                        ₱100
                    </div>

                    <button
                        class="add-button"
                        onclick="addSpecialCombo(
                            'Special Milk Tea',
                            100
                        )"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Premium Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Premium Milk Tea
                    </h3>

                    <p>
                        A larger and richer milk tea
                    </p>

                    <div class="price">
                        ₱120
                    </div>

                    <button
                        class="add-button"
                        onclick="addSpecialCombo(
                            'Premium Milk Tea',
                            120
                        )"
                    >
                        +
                    </button>

                </div>


                <div class="product">

                    <img
                        src="../asset/image/MILKTEA.jpg"
                        alt="Large Special Milk Tea"
                        class="product-image"
                    >

                    <h3>
                        Large Special
                    </h3>

                    <p>
                        Extra-large special milk tea
                    </p>

                    <div class="price">
                        ₱140
                    </div>

                    <button
                        class="add-button"
                        onclick="addSpecialCombo(
                            'Large Special',
                            140
                        )"
                    >
                        +
                    </button>

                </div>

            </div>

        </section>

    </main>


    <footer>

        <div class="footer-column">

            <h3 data-store-setting="shopName">
                PaTealawa
            </h3>

            <p>
                Milk Tea Co.
            </p>

            <p>
                Brewed with love · Delivered with care
            </p>

        </div>


        <div class="footer-column">

            <h3>
                Contact
            </h3>

            <p data-store-setting="phone">
                0915 753 512
            </p>

            <p data-store-setting="address">
                Del Carmen, San Jose
            </p>

            <p data-store-setting="hours">
                9 AM - 10 PM
            </p>

        </div>


        <div class="footer-column">

            <h3>
                Quick Links
            </h3>

            <p>
                <a href="MenuMilk.php">
                    Menu
                </a>
            </p>

            <p>
                <a href="MyOrder.php">
                    Track Order
                </a>
            </p>

            <p>
                <a href="Cart.php">
                    Check Out
                </a>
            </p>

        </div>


        <div class="copyright">
            © 2026 PaTealawa Milk Tea Co.
        </div>

    </footer>


    <div
        id="drinkModal"
        class="modal"
    >

        <div class="modal-box">

            <button
                class="close-button"
                onclick="closeDrinkModal()"
            >
                ×
            </button>


            <h2>
                Customize Your Milk Tea
            </h2>


            <div class="selected-drink">

                <strong id="selectedFlavor">
                    Wintermelon
                </strong>

            </div>


            <div class="option-group">

                <label for="flavorSelect">
                    Flavor
                </label>

                <select id="flavorSelect">

                    <option value="Wintermelon">
                        Wintermelon
                    </option>

                    <option value="Chocolate">
                        Chocolate
                    </option>

                    <option value="Taro">
                        Taro
                    </option>

                    <option value="Cookies & Cream">
                        Cookies & Cream
                    </option>

                    <option value="Matcha">
                        Matcha
                    </option>

                    <option value="Strawberry">
                        Strawberry
                    </option>

                </select>

            </div>


            <div class="option-group">

                <label>
                    Size
                </label>

                <div class="choice-buttons">

                    <button
                        class="size-choice"
                        data-size="Small"
                        data-price="40"
                    >
                        Small
                        <span>
                            ₱40
                        </span>
                    </button>

                    <button
                        class="size-choice active"
                        data-size="Medium"
                        data-price="45"
                    >
                        Medium
                        <span>
                            ₱45
                        </span>
                    </button>

                    <button
                        class="size-choice"
                        data-size="Large"
                        data-price="55"
                    >
                        Large
                        <span>
                            ₱55
                        </span>
                    </button>

                </div>

            </div>


            <div class="option-group">

                <label>
                    Sugar Level
                </label>

                <div class="choice-buttons">

                    <button
                        class="sugar-choice"
                        data-sugar="0%"
                    >
                        0%
                    </button>

                    <button
                        class="sugar-choice"
                        data-sugar="25%"
                    >
                        25%
                    </button>

                    <button
                        class="sugar-choice active"
                        data-sugar="50%"
                    >
                        50%
                    </button>

                    <button
                        class="sugar-choice"
                        data-sugar="75%"
                    >
                        75%
                    </button>

                    <button
                        class="sugar-choice"
                        data-sugar="100%"
                    >
                        100%
                    </button>

                </div>

            </div>


            <div class="option-group">

                <label>
                    Ice Level
                </label>

                <div class="choice-buttons">

                    <button
                        class="ice-choice active"
                        data-ice="Less Ice"
                    >
                        Less Ice
                    </button>

                    <button
                        class="ice-choice"
                        data-ice="Regular Ice"
                    >
                        Regular Ice
                    </button>

                    <button
                        class="ice-choice"
                        data-ice="No Ice"
                    >
                        No Ice
                    </button>

                </div>

            </div>


            <div class="option-group">

                <label>
                    Quantity
                </label>

                <div class="quantity-control">

                    <button
                        id="drinkMinus"
                    >
                        −
                    </button>

                    <span id="drinkQuantity">
                        1
                    </span>

                    <button
                        id="drinkPlus"
                    >
                        +
                    </button>

                </div>

            </div>


            <div class="modal-total">

                <span>
                    Total
                </span>

                <strong id="drinkTotal">
                    ₱45
                </strong>

            </div>


            <button
                class="modal-add-button"
                onclick="addCustomizedDrink()"
            >
                Add to Cart
            </button>

        </div>

    </div>


    <div
        id="toast"
        class="toast"
        role="status"
        aria-live="polite"
    ></div>

    <script src="../asset/image/js/interactions.js" defer></script>
</body>

</html>