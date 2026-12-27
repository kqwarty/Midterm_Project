/* =========================
   PATEALAWA MY ORDER
========================= */

const ORDER_KEY = window.PatealawaStorage.key("patealawaOrder");
const ORDERS_KEY = window.PatealawaStorage.key("patealawaOrders");
const CART_KEY = window.PatealawaStorage.key("patealawaCart");
const CURRENT_ACCOUNT_KEY = "patealawaCurrentAccount";


/* =========================
   GET ELEMENTS
========================= */

const noOrder =
    document.getElementById("noOrder");

const orderDetails =
    document.getElementById("orderDetails");

const orderId =
    document.getElementById("orderId");

const orderPlaced =
    document.getElementById("orderPlaced");

const orderStatus =
    document.getElementById("orderStatus");

const statusBadge =
    document.getElementById("statusBadge");

const statusDescription =
    document.getElementById("statusDescription");

const orderSummary =
    document.getElementById("orderSummary");

const orderMethod =
    document.getElementById("orderMethod");

const orderPayment =
    document.getElementById("orderPayment");

const orderSubtotal =
    document.getElementById("orderSubtotal");

const orderDelivery =
    document.getElementById("orderDelivery");

const orderTotal =
    document.getElementById("orderTotal");

const cartCount =
    document.getElementById("cartCount");

const refreshOrder =
    document.getElementById("refreshOrder");

const toast =
    document.getElementById("toast");


/* =========================
   GET CURRENT ORDER
========================= */

function getCurrentOrder() {
    const currentIdentifier = localStorage.getItem(CURRENT_ACCOUNT_KEY);
    let currentOrder = null;
    let orders = [];

    try {
        currentOrder = JSON.parse(localStorage.getItem(ORDER_KEY) || "null");
        const savedOrders = JSON.parse(localStorage.getItem(ORDERS_KEY) || "[]");
        orders = Array.isArray(savedOrders) ? savedOrders : [];
    } catch (error) {
        return null;
    }

    if (!currentIdentifier) {
        return currentOrder?.customerIdentifier ? null : currentOrder;
    }

    const normalize = value => {
        const identifier = String(value || "").trim();
        return identifier.includes("@")
            ? identifier.toLowerCase()
            : identifier.replace(/[^\d+]/g, "");
    };
    const matchingOrders = orders.filter(order => normalize(
        order.customerIdentifier || order.customerEmail || order.customerPhone
    ) === normalize(currentIdentifier));

    if (currentOrder && normalize(currentOrder.customerIdentifier) === normalize(currentIdentifier) &&
        !matchingOrders.some(order => order.id === currentOrder.id)) {
        matchingOrders.push(currentOrder);
    }

    return matchingOrders.sort((first, second) => {
        const firstTime = Number(first.createdAt) || Date.parse(first.date) || 0;
        const secondTime = Number(second.createdAt) || Date.parse(second.date) || 0;
        return secondTime - firstTime;
    })[0] || null;

}

async function refreshOrdersFromServer() {
    try {
        const result = await window.PatealawaApi.request("orders", "GET");
        const remoteOrders = Array.isArray(result.orders) ? result.orders : [];
        if (remoteOrders.length) {
            let localOrders = [];
            try {
                const saved = JSON.parse(localStorage.getItem(ORDERS_KEY) || "[]");
                localOrders = Array.isArray(saved) ? saved : [];
            } catch (error) {
                localOrders = [];
            }
            const remoteIds = new Set(remoteOrders.map(order => order.id));
            const combinedOrders = [...remoteOrders, ...localOrders.filter(order => !remoteIds.has(order.id))];
            localStorage.setItem(ORDERS_KEY, JSON.stringify(combinedOrders));
            localStorage.setItem(ORDER_KEY, JSON.stringify(remoteOrders[0]));
        }
    } catch (error) {
        showToast(error.message);
    }
}


/* =========================
   UPDATE CART COUNT
========================= */

function updateCartCount() {

    let cart = [];

    try {

        cart =
            JSON.parse(
                localStorage.getItem(CART_KEY)
            ) || [];

    } catch (error) {

        cart = [];

    }


    let total = 0;

    cart.forEach(function(item) {

        total +=
            Number(item.quantity) || 0;

    });


    if (cartCount) {

        cartCount.textContent = total;

        cartCount.style.display =
            total > 0
                ? "inline-block"
                : "none";

    }

}

function getOrderImage(item) {
    const image = String(item.image || "");
    if (!image) return "../asset/image/MILKTEA.jpg";
    if (/^(?:data:|https?:|\/)/i.test(image) || image.includes("/") || image.includes("\\")) {
        return image;
    }
    return `../asset/image/${encodeURIComponent(image)}`;
}


/* =========================
   GET STATUS STEP
========================= */

function getStatusStep(status) {

    switch (String(status).toLowerCase()) {

        case "preparing":
            return 1;

        case "ready":
            return 2;

        case "completed":
            return 3;

        case "pending":
        default:
            return 0;

    }

}


/* =========================
   STATUS TITLE
========================= */

function getStatusTitle(status) {

    switch (String(status).toLowerCase()) {

        case "preparing":
            return "Your Order Is Being Prepared";

        case "ready":
            return "Your Order Is Ready";

        case "completed":
            return "Order Completed";

        case "pending":
        default:
            return "Order Placed";

    }

}


/* =========================
   STATUS DESCRIPTION
========================= */

function getStatusDescription(status) {

    switch (String(status).toLowerCase()) {

        case "preparing":
            return "Our staff is preparing your milk tea order.";

        case "ready":
            return "Your order is ready for pickup or delivery.";

        case "completed":
            return "Your PaTealawa order has been completed. Thank you!";

        case "pending":
        default:
            return "Your order has been received and is waiting to be prepared.";

    }

}


/* =========================
   UPDATE PROGRESS
========================= */

function updateProgress(status) {

    const currentStep =
        getStatusStep(status);

    const steps =
        document.querySelectorAll(
            ".progress-list li"
        );


    steps.forEach(function(step) {

        const stepNumber =
            Number(
                step.dataset.step
            );


        step.classList.remove(
            "completed"
        );

        step.removeAttribute(
            "aria-current"
        );


        if (stepNumber < currentStep) {

            step.classList.add(
                "completed"
            );

        }


        if (stepNumber === currentStep) {

            step.setAttribute(
                "aria-current",
                "step"
            );

        }

    });

}


/* =========================
   DISPLAY ORDER ITEMS
========================= */

function displayOrderItems(items) {

    orderSummary.innerHTML = "";


    if (!Array.isArray(items) ||
        items.length === 0) {

        orderSummary.innerHTML = `

            <p class="no-items">
                No items found in this order.
            </p>

        `;

        return;

    }


    items.forEach(function(item) {

        const name =
            escapeHTML(
                item.name || "Milk Tea"
            );

        const size =
            escapeHTML(
                item.size || ""
            );

        const quantity =
            Math.max(
                1,
                Number(item.quantity) || 1
            );

        const price =
            Number(item.price) || 0;

        const total =
            price * quantity;
        const customization = [item.size, item.sugar, item.ice]
            .filter(Boolean)
            .map(value => escapeHTML(value))
            .join(" · ");


        const image = item.imageData || getOrderImage(item);


        const itemElement =
            document.createElement("div");

        itemElement.className =
            "order-item";


        itemElement.innerHTML = `

            <img
                class="order-item-image"
                src="${escapeHTML(image)}"
                alt="${name}"
                onerror="this.src='../asset/image/MILKTEA.jpg'">


            <div class="order-item-details">

                <div class="order-item-name">
                    ${name}
                </div>

                <div class="order-item-meta">

                    ${customization ? customization + " · " : ""}

                    ₱${price.toFixed(2)}

                    × ${quantity}

                </div>

            </div>


            <div class="order-item-total">

                ₱${total.toFixed(2)}

            </div>

        `;


        orderSummary.appendChild(
            itemElement
        );

    });

}


/* =========================
   DISPLAY ORDER
========================= */

function displayOrder() {

    const order =
        getCurrentOrder();


    /* NO ORDER */

    if (!order) {

        noOrder.hidden = false;

        orderDetails.hidden = true;

        return;

    }


    /* SHOW ORDER */

    noOrder.hidden = true;

    orderDetails.hidden = false;


    /* ORDER ID */

    orderId.textContent =
        order.id || "PT-000000";


    /* DATE */

    const orderDate =
        order.date ||
        order.createdAt;


    if (orderDate) {

        const parsedDate =
            new Date(orderDate);


        if (!Number.isNaN(
            parsedDate.getTime()
        )) {

            orderPlaced.textContent =
                "Placed " +
                parsedDate.toLocaleString();

        } else {

            orderPlaced.textContent =
                "Order date unavailable";

        }

    } else {

        orderPlaced.textContent =
            "Order date unavailable";

    }


    /* STATUS */

    const status =
        order.status || "Pending";


    orderStatus.textContent =
        getStatusTitle(status);


    statusDescription.textContent =
        getStatusDescription(status);


    /* STATUS BADGE */

    statusBadge.textContent =
        status;


    statusBadge.className =
        "status-badge " +
        String(status).toLowerCase();


    /* PROGRESS */

    updateProgress(status);


    /* ITEMS */

    displayOrderItems(
        order.items || []
    );


    /* SUBTOTAL */

    const subtotal =
        Number(order.subtotal) ||
        calculateSubtotal(
            order.items || []
        );


    orderSubtotal.textContent =
        subtotal.toFixed(2);


    /* DELIVERY */

    const deliveryFee =
        Number(order.deliveryFee) || 0;


    orderDelivery.textContent =
        deliveryFee.toFixed(2);


    /* TOTAL */

    const total =
        Number(order.total) ||
        subtotal + deliveryFee;


    orderTotal.textContent =
        total.toFixed(2);


    /* ORDER TYPE */

    const fulfillment =
        order.fulfillment ||
        "Pickup";


    orderMethod.textContent =
        fulfillment;


    /* PAYMENT */

    const payment =
        order.payment ||
        "Cash";


    orderPayment.textContent =
        payment;


    /* CART COUNT */

    updateCartCount();

}


/* =========================
   CALCULATE SUBTOTAL
========================= */

function calculateSubtotal(items) {

    if (!Array.isArray(items)) {
        return 0;
    }


    return items.reduce(
        function(total, item) {

            const price =
                Number(item.price) || 0;

            const quantity =
                Math.max(
                    1,
                    Number(item.quantity) || 1
                );


            return total +
                price * quantity;

        },
        0
    );

}


/* =========================
   ESCAPE HTML
========================= */

function escapeHTML(value) {

    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


/* =========================
   TOAST
========================= */

function showToast(message) {

    if (!toast) {
        return;
    }


    toast.textContent =
        message;

    toast.classList.add(
        "show"
    );


    setTimeout(function() {

        toast.classList.remove(
            "show"
        );

    }, 2000);

}


/* =========================
   REFRESH BUTTON
========================= */

if (refreshOrder) {

    refreshOrder.addEventListener(
        "click",
        function() {
            refreshOrdersFromServer().then(function() {
                displayOrder();
                showToast("Order information refreshed.");
            });

        }
    );

}


/* =========================
   INITIALIZE
========================= */

document.addEventListener(
    "DOMContentLoaded",
    function() {
        refreshOrdersFromServer().then(function() {
            displayOrder();
            updateCartCount();
        });

    }
);