// ============================
// PATEALAWA COMBO MENU
// ============================

const cartKey = window.PatealawaStorage.key("patealawaCart");


// ============================
// GET CART
// ============================

function getCart() {

    try {

        return JSON.parse(
            localStorage.getItem(cartKey)
        ) || [];

    } catch (error) {

        return [];

    }

}


// ============================
// SAVE CART
// ============================

function saveCart(cart) {

    localStorage.setItem(
        cartKey,
        JSON.stringify(cart)
    );

}


// ============================
// ADD TO CART
// ============================

function addToCart(id, name, price, image) {

    let cart = getCart();


    const existingProduct = cart.find(
        function(item) {
            return item.id === id;
        }
    );


    if (existingProduct) {

        existingProduct.quantity++;

    } else {

        cart.push({

            id: id,

            name: name,

            price: price,

            image: image,

            quantity: 1

        });

    }


    saveCart(cart);

    updateCartCount();

    showToast(
        name + " added to cart!"
    );

}


// ============================
// UPDATE CART COUNT
// ============================

function updateCartCount() {

    const cart = getCart();

    let totalQuantity = 0;


    cart.forEach(function(item) {

        totalQuantity +=
            Number(item.quantity) || 0;

    });


    const cartCount =
        document.getElementById("cartCount");


    if (cartCount) {

        cartCount.textContent =
            totalQuantity;

    }

}


// ============================
// TOAST
// ============================

function showToast(message) {

    const toast =
        document.getElementById("toast");


    if (!toast) {
        return;
    }


    toast.textContent = message;

    toast.classList.add("show");


    setTimeout(function() {

        toast.classList.remove("show");

    }, 2000);

}


// ============================
// PAGE LOAD
// ============================

document.addEventListener(
    "DOMContentLoaded",
    function() {

        updateCartCount();

    }
);