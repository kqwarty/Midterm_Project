/* =================================
   PATEALAWA CART SYSTEM
================================= */

const CART_KEY = window.PatealawaStorage.key("patealawaCart");
const ORDER_KEY = window.PatealawaStorage.key("patealawaOrder");
const ORDERS_KEY = window.PatealawaStorage.key("patealawaOrders");
const ACCOUNTS_KEY = "patealawa_accounts";
const CURRENT_ACCOUNT_KEY = "patealawaCurrentAccount";

const DELIVERY_FEE = 30;

function getOrderCustomer() {
    const identifier = localStorage.getItem(CURRENT_ACCOUNT_KEY);
    if (!identifier) return {};

    let accounts = [];
    try {
        const savedAccounts = JSON.parse(localStorage.getItem(ACCOUNTS_KEY) || "[]");
        accounts = Array.isArray(savedAccounts) ? savedAccounts : [];
    } catch (error) {
        accounts = [];
    }

    const normalize = value => {
        const contact = String(value || "").trim();
        return contact.includes("@")
            ? contact.toLowerCase()
            : contact.replace(/[^\d+]/g, "");
    };
    const account = accounts.find(entry => normalize(
        entry.identifier || entry.email || entry.phone
    ) === normalize(identifier));
    if (!account) return { customerIdentifier: normalize(identifier) };

    return {
        customerIdentifier: normalize(identifier),
        customerName: account.username || "Customer",
        customerEmail: account.email || "",
        customerPhone: account.phone || ""
    };
}


/* =================================
   GET CART
================================= */

function cartImagePath(item) {
    const image = String(item.image || "../asset/image/MILKTEA.jpg");
    if (/^(?:data:|https?:|\/)/i.test(image) || image.includes("/") || image.includes("\\")) {
        return image;
    }
    return `../asset/image/${encodeURIComponent(image)}`;
}

function getCart() {

    try {

        const cart =
            JSON.parse(
                localStorage.getItem(CART_KEY)
            );

        if (!Array.isArray(cart)) {
            return [];
        }

        return cart.map(item => ({

            name: item.name || "Milk Tea",

            price: Number(item.price) || 0,

            quantity:
                Math.max(
                    1,
                    Number(item.quantity) || 1
                ),

            image:
                cartImagePath(item),

            productId:
                Number(item.productId) || null,

            imageData:
                item.imageData || "",

            size:
                item.size || "",

            sugar:
                item.sugar || "",

            ice:
                item.ice || ""

        }));

    } catch (error) {

        console.error(
            "Error reading cart:",
            error
        );

        return [];

    }

}


/* =================================
   SAVE CART
================================= */

function saveCart(cart) {

    localStorage.setItem(
        CART_KEY,
        JSON.stringify(cart)
    );
    window.PatealawaApi.cartRequest("sync", "POST", {
        items: cart
            .filter(item => Number(item.productId) > 0)
            .map(item => ({ productId: Number(item.productId), quantity: Number(item.quantity) || 1 }))
    }).catch(error => showMessage("Cart saved on this device, but server sync failed: " + error.message));

}


/* =================================
   CART COUNT
================================= */

function updateCartCount() {

    const cart = getCart();

    let totalQuantity = 0;

    cart.forEach(item => {

        totalQuantity +=
            Number(item.quantity);

    });


    const cartCount =
        document.getElementById(
            "cartCount"
        );


    if (cartCount) {

        cartCount.textContent =
            totalQuantity;

    }

}


/* =================================
   DISPLAY CART
================================= */

function displayCart() {

    const cart = getCart();


    const cartItems =
        document.getElementById(
            "cartItems"
        );

    const emptyCart =
        document.getElementById(
            "emptyCart"
        );

    const cartSummary =
        document.getElementById(
            "cartSummary"
        );

    const checkoutForm =
        document.getElementById(
            "checkoutForm"
        );


    if (!cartItems) return;


    /* EMPTY CART */

    if (cart.length === 0) {

        cartItems.innerHTML = "";

        if (emptyCart) {
            emptyCart.style.display =
                "block";
        }

        if (cartSummary) {
            cartSummary.style.display =
                "none";
        }

        if (checkoutForm) {
            checkoutForm.style.display =
                "none";
        }

        updateTotals();

        return;

    }


    /* CART HAS ITEMS */

    if (emptyCart) {
        emptyCart.style.display =
            "none";
    }

    if (cartSummary) {
        cartSummary.style.display =
            "block";
    }

    if (checkoutForm) {
        checkoutForm.style.display =
            "block";
    }


    cartItems.innerHTML = "";


    cart.forEach((item, index) => {

        const price =
            Number(item.price);

        const quantity =
            Number(item.quantity);

        const itemTotal =
            price * quantity;
        const customization = [item.size, item.sugar, item.ice]
            .filter(Boolean)
            .map(escapeHTML)
            .join(" · ");


        const cartItem =
            document.createElement(
                "div"
            );


        cartItem.className =
            "cart-item";


        cartItem.innerHTML = `

            <img
                class="cart-image"
                src="${escapeHTML(item.imageData || item.image)}"
                alt="${escapeHTML(item.name)}"
                onerror="this.src='../asset/image/MILKTEA.jpg'"
            >

            <div class="cart-info">

                <h3>
                    ${escapeHTML(item.name)}
                </h3>

                ${customization ? `<p class="cart-customization">${customization}</p>` : ""}

                <p class="cart-price">
                    ₱${price.toFixed(2)}
                </p>

                <div class="quantity-control">

                    <button
                        class="quantity-button"
                        type="button"
                        data-action="decrease"
                        data-index="${index}"
                        aria-label="Decrease quantity"
                    >
                        −
                    </button>

                    <span class="quantity-number">
                        ${quantity}
                    </span>

                    <button
                        class="quantity-button"
                        type="button"
                        data-action="increase"
                        data-index="${index}"
                        aria-label="Increase quantity"
                    >
                        +
                    </button>

                </div>

            </div>

            <div class="item-right">

                <div>

                    <p class="item-total">
                        ₱${itemTotal.toFixed(2)}
                    </p>

                    <button
                        class="remove-button"
                        type="button"
                        data-action="remove"
                        data-index="${index}"
                    >
                        Remove
                    </button>

                </div>

            </div>
        `;


        cartItems.appendChild(cartItem);

    });


    updateTotals();

}


/* =================================
   INCREASE QUANTITY
================================= */

function increaseQuantity(index) {

    const cart = getCart();

    if (!cart[index]) return;
    if (Number(cart[index].quantity) >= 99) {
        showMessage("The maximum quantity per item is 99.");
        return;
    }


    cart[index].quantity =
        Number(cart[index].quantity) + 1;


    saveCart(cart);

    displayCart();

    updateCartCount();

}


/* =================================
   DECREASE QUANTITY
================================= */

function decreaseQuantity(index) {

    const cart = getCart();

    if (!cart[index]) return;


    const quantity =
        Number(cart[index].quantity);


    if (quantity > 1) {

        cart[index].quantity =
            quantity - 1;

    } else {

        const removed =
            cart[index];

        cart.splice(index, 1);

        showToast(
            removed.name +
            " removed from cart."
        );

    }


    saveCart(cart);

    displayCart();

    updateCartCount();

}


/* =================================
   REMOVE ITEM
================================= */

function removeItem(index) {

    const cart = getCart();

    if (!cart[index]) return;


    const removedItem =
        cart[index];


    cart.splice(index, 1);


    saveCart(cart);

    displayCart();

    updateCartCount();


    showToast(
        removedItem.name +
        " removed from cart."
    );

}


/* =================================
   GET SUBTOTAL
================================= */

function getSubtotal() {

    const cart = getCart();

    let subtotal = 0;


    cart.forEach(item => {

        subtotal +=
            Number(item.price) *
            Number(item.quantity);

    });


    return subtotal;

}


/* =================================
   UPDATE TOTALS
================================= */

function updateTotals() {

    const subtotal =
        getSubtotal();


    const fulfillment =
        document.getElementById(
            "fulfillment"
        );


    const subtotalElement =
        document.getElementById(
            "cartSubtotal"
        );


    const deliveryElement =
        document.getElementById(
            "deliveryFee"
        );


    const totalElement =
        document.getElementById(
            "cartTotal"
        );


    let deliveryFee = 0;


    if (
        subtotal > 0 &&
        fulfillment &&
        fulfillment.value === "Delivery"
    ) {

        deliveryFee =
            DELIVERY_FEE;

    }


    if (subtotalElement) {

        subtotalElement.textContent =
            subtotal.toFixed(2);

    }


    if (deliveryElement) {

        deliveryElement.textContent =
            deliveryFee.toFixed(2);

    }


    if (totalElement) {

        totalElement.textContent =
            (
                subtotal +
                deliveryFee
            ).toFixed(2);

    }


    updateDeliveryNote(
        subtotal,
        deliveryFee
    );

}


/* =================================
   DELIVERY NOTE
================================= */

function updateDeliveryNote(
    subtotal,
    deliveryFee
) {

    const note =
        document.getElementById(
            "deliveryFeeNote"
        );


    if (!note) return;


    if (subtotal === 0) {

        note.textContent =
            "Add a menu item to see your total.";

    }

    else if (deliveryFee > 0) {

        note.textContent =
            "Includes a ₱30 local delivery fee.";

    }

    else {

        note.textContent =
            "Pickup has no delivery fee.";

    }

}


/* =================================
   PLACE ORDER
================================= */

async function placeOrder(event) {

    event.preventDefault();


    const cart =
        getCart();


    if (cart.length === 0) {

        showMessage(
            "Your cart is empty. Please add an item first."
        );

        return;

    }


    const fulfillment =
        document.getElementById(
            "fulfillment"
        ).value;


    const payment =
        document.getElementById(
            "payment"
        ).value;


    const subtotal =
        getSubtotal();


    const deliveryFee =
        fulfillment === "Delivery"
            ? DELIVERY_FEE
            : 0;


    const total =
        subtotal +
        deliveryFee;

    let order;
    try {
        const result = await window.PatealawaApi.request("orders", "POST", {
            items: cart,
            fulfillment,
            payment,
            ...getOrderCustomer()
        });
        order = result.order;
    } catch (error) {
        showMessage(error.message);
        return;
    }

    /* SAVE CURRENT ORDER */

    localStorage.setItem(
        ORDER_KEY,
        JSON.stringify(order)
    );


    /* SAVE ORDER HISTORY */

    let orders = [];


    try {

        orders =
            JSON.parse(
                localStorage.getItem(
                    ORDERS_KEY
                )
            ) || [];

    } catch (error) {

        orders = [];

    }


    if (!Array.isArray(orders)) {
        orders = [];
    }


    orders.unshift(order);


    localStorage.setItem(
        ORDERS_KEY,
        JSON.stringify(orders)
    );


    /* CLEAR CART */

    localStorage.removeItem(
        CART_KEY
    );


    updateCartCount();


    showMessage("Order placed successfully!");
    showToast("Order placed successfully!");


    /* GO TO MY ORDER */

    setTimeout(() => {

        window.location.href =
            "MyOrder.php";

    }, 1200);

}


/* =================================
   MESSAGE
================================= */

function showMessage(message) {

    const messageElement =
        document.getElementById(
            "cartMessage"
        );


    if (messageElement) {

        messageElement.textContent =
            message;

    }

}


/* =================================
   TOAST
================================= */

function showToast(message) {

    const toast =
        document.getElementById(
            "toast"
        );


    if (!toast) return;


    toast.textContent =
        message;


    toast.classList.add(
        "show"
    );


    setTimeout(() => {

        toast.classList.remove(
            "show"
        );

    }, 2000);

}


/* =================================
   HTML SAFETY
================================= */

function escapeHTML(value) {

    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


/* =================================
   BUTTON EVENTS
================================= */

document.addEventListener(
    "click",
    function(event) {

        const button =
            event.target.closest(
                "[data-action]"
            );


        if (!button) return;


        const action =
            button.dataset.action;


        const index =
            Number(
                button.dataset.index
            );


        if (action === "increase") {

            increaseQuantity(index);

        }


        if (action === "decrease") {

            decreaseQuantity(index);

        }


        if (action === "remove") {

            removeItem(index);

        }

    }
);


/* =================================
   PAGE LOAD
================================= */

document.addEventListener(
    "DOMContentLoaded",
    function() {

        displayCart();

        updateCartCount();
        window.PatealawaApi.cartRequest("sync", "POST", {
            items: getCart()
                .filter(item => Number(item.productId) > 0)
                .map(item => ({ productId: Number(item.productId), quantity: Number(item.quantity) || 1 }))
        }).catch(error => showMessage("Cart is available on this device, but server sync failed: " + error.message));


        /* DELIVERY CHANGE */

        const fulfillment =
            document.getElementById(
                "fulfillment"
            );


        if (fulfillment) {

            fulfillment.addEventListener(
                "change",
                updateTotals
            );

        }


        /* CHECKOUT */

        const checkoutForm =
            document.getElementById(
                "checkoutForm"
            );


        if (checkoutForm) {

            checkoutForm.addEventListener(
                "submit",
                placeOrder
            );

        }

    }
);