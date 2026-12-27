

const cartKey = window.PatealawaStorage.key("patealawaCart");


// Get cart
function getCart() {

    return JSON.parse(
        localStorage.getItem(cartKey)
    ) || [];

}


// Save cart
function saveCart(cart) {

    localStorage.setItem(
        cartKey,
        JSON.stringify(cart)
    );

}


// Add product to cart
function addToCart(id, name, price, image) {

    let cart = getCart();


    const existingProduct = cart.find(
        item => item.id === id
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

    showToast(name + " added to cart!");

}


// Update cart count
function updateCartCount() {

    const cart = getCart();

    let totalQuantity = 0;


    cart.forEach(item => {

        totalQuantity += item.quantity;

    });


    const cartCount =
        document.getElementById("cartCount");


    if (cartCount) {

        cartCount.textContent =
            totalQuantity;

    }

}


// Show notification
function showToast(message) {

    const toast =
        document.getElementById("toast");


    if (!toast) return;


    toast.textContent = message;

    toast.classList.add("show");


    setTimeout(() => {

        toast.classList.remove("show");

    }, 2000);

}


// Run when page loads
document.addEventListener(
    "DOMContentLoaded",
    () => {

        updateCartCount();

    }
);