<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PaTealawa Milk Tea - Cart</title>

    <link rel="stylesheet" href="../asset/image/css/Cart.css">
    <script src="../asset/image/js/PatealawaStorage.js" defer></script>
    <script src="../asset/image/js/PatealawaApi.js" defer></script>
    <script src="../asset/image/js/Cart.js" defer></script>
</head>

<body>

    <header class="site-header">

        <a class="brand" href="index.php">
            <img
                class="brand-image"
                src="../asset/image/logo-transparent.png"
                alt="PaTealawa Milk Tea Logo"
            >
        </a>

        <nav class="main-nav">

            <a href="index.php">Home</a>

            <a href="MenuMilk.php">Menu</a>

            <a class="active" href="Cart.php">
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

        <section class="intro">

            <h1>Your Cart</h1>

            <p>
                Review your items before placing your order.
            </p>

        </section>


        <section class="content-panel">

            <div id="cartItems"></div>


            <div id="emptyCart" class="empty-cart">

                <div class="empty-icon">🛒</div>

                <h2>Your cart is empty</h2>

                <p>
                    Add delicious milk tea from our menu.
                </p>

                <a
                    class="shop-button"
                    href="MenuMilk.php"
                >
                    Browse Menu
                </a>

            </div>


            <div
                id="cartSummary"
                class="cart-summary"
            >

                <div class="summary-row">

                    <span>Subtotal</span>

                    <strong>
                        ₱<span id="cartSubtotal">0.00</span>
                    </strong>

                </div>


                <div class="summary-row">

                    <span>Delivery Fee</span>

                    <strong>
                        ₱<span id="deliveryFee">0.00</span>
                    </strong>

                </div>


                <div class="summary-line"></div>


                <div class="total-row">

                    <span>Total</span>

                    <strong>
                        ₱<span id="cartTotal">0.00</span>
                    </strong>

                </div>

                <p
                    id="deliveryFeeNote"
                    class="delivery-note"
                ></p>

            </div>


            <p
                id="cartMessage"
                class="cart-message"
                aria-live="polite"
            ></p>

        
            <form
                id="checkoutForm"
                class="checkout-form"
            >

                <h2>Checkout</h2>


                <label for="fulfillment">
                    Receive your order
                </label>

                <select
                    id="fulfillment"
                    name="fulfillment"
                    required
                >

                    <option value="Pickup">
                        🏪 In-store Pickup
                    </option>

                    <option value="Delivery">
                        🛵 Local Delivery
                    </option>

                </select>


                <label for="payment">
                    Payment Method
                </label>

                <select
                    id="payment"
                    name="payment"
                    required
                >

                    <option value="Cash">
                        💵 Cash
                    </option>

                    <option value="GCash">
                        📱 GCash
                    </option>

                </select>


                <button
                    id="placeOrderButton"
                    class="form-button"
                    type="submit"
                >
                    Place Order
                </button>

            </form>

        </section>

    </main>


    <footer class="site-footer">

        <div>

            <strong data-store-setting="shopName">PaTealawa</strong>

            <p>Milk Tea Co.</p>

            <span>
                Brewed with love · Delivered with care
            </span>

        </div>


        <div>

            <strong>Contact Us</strong>

            <p data-store-setting="phone">0915 753 512</p>
            <p data-store-setting="address">Del Carmen, San Jose</p>
            <p data-store-setting="hours">9 AM - 10 PM</p>

        </div>


        <div>

            <strong>Quick Links</strong>

            <p>
                <a href="MenuMilk.php">Menu</a>
            </p>

            <p>
                <a href="MyOrder.php">Track Order</a>
            </p>

            <p>
                <a href="Services.php">Services</a>
            </p>

        </div>


        <small>
            © 2026 PaTealawa Milk Tea Co. All rights reserved.
        </small>

    </footer>


    <div
        id="toast"
        class="toast"
        aria-live="polite"
    ></div>

    <script src="../asset/image/js/interactions.js" defer></script>
</body>

</html>