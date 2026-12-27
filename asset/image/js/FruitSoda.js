const cartKey = window.PatealawaStorage.key("patealawaCart");

let selectedProduct = null;
let selectedQuantity = 1;


/* ================================
   GET CART
================================ */

function getCart() {
    try {
        return JSON.parse(localStorage.getItem(cartKey)) || [];
    } catch (error) {
        return [];
    }
}


/* ================================
   SAVE CART
================================ */

function saveCart(cart) {
    localStorage.setItem(cartKey, JSON.stringify(cart));
}


/* ================================
   OPEN CUSTOMIZE
================================ */

function openCustomize(id, name, price, image) {

    selectedProduct = {
        id: id,
        name: name,
        price: price,
        image: image
    };

    selectedQuantity = 1;

    const selectedName =
        document.getElementById("selectedName");

    const quantity =
        document.getElementById("quantity");

    const flavor =
        document.getElementById("flavor");

    const modal =
        document.getElementById("customizeModal");


    if (selectedName) {
        selectedName.textContent = name;
    }

    if (quantity) {
        quantity.textContent = selectedQuantity;
    }

    if (flavor) {
        flavor.value = name;
    }

    updateModalTotal();

    if (modal) {
        modal.classList.add("show");
    }
}


/* ================================
   CLOSE CUSTOMIZE
================================ */

function closeCustomize() {

    const modal =
        document.getElementById("customizeModal");

    if (modal) {
        modal.classList.remove("show");
    }
}


/* ================================
   CHANGE QUANTITY
================================ */

function changeQuantity(amount) {

    selectedQuantity += amount;

    if (selectedQuantity < 1) {
        selectedQuantity = 1;
    }

    if (selectedQuantity > 20) {
        selectedQuantity = 20;
    }

    const quantity =
        document.getElementById("quantity");

    if (quantity) {
        quantity.textContent = selectedQuantity;
    }

    updateModalTotal();
}


/* ================================
   GET SIZE PRICE
================================ */

function getSizePrice() {

    const size =
        document.getElementById("size");

    if (!size) {
        return 0;
    }

    const selected =
        size.options[size.selectedIndex];

    return Number(selected.dataset.add) || 0;
}


/* ================================
   UPDATE TOTAL
================================ */

function updateModalTotal() {

    if (!selectedProduct) {
        return;
    }

    const sizePrice =
        getSizePrice();

    const total =
        (selectedProduct.price + sizePrice)
        * selectedQuantity;

    const modalTotal =
        document.getElementById("modalTotal");

    if (modalTotal) {
        modalTotal.textContent = total;
    }
}


/* ================================
   ADD TO CART
================================ */

function confirmAddToCart() {

    if (!selectedProduct) {
        return;
    }

    const flavor =
        document.getElementById("flavor").value;

    const size =
        document.getElementById("size").value;

    const sugar =
        document.getElementById("sugar").value;

    const ice =
        document.getElementById("ice").value;

    const sizePrice =
        getSizePrice();

    const finalPrice =
        selectedProduct.price + sizePrice;


    let cart = getCart();


    const customizationId =
        selectedProduct.id +
        "-" + flavor +
        "-" + size +
        "-" + sugar +
        "-" + ice;


    const existingProduct =
        cart.find(function(item) {

            return item.customizationId ===
                customizationId;

        });


    if (existingProduct) {

        existingProduct.quantity +=
            selectedQuantity;

    } else {

        cart.push({

            id: selectedProduct.id,

            customizationId:
                customizationId,

            name:
                selectedProduct.name,

            flavor:
                flavor,

            size:
                size,

            sugar:
                sugar,

            ice:
                ice,

            price:
                finalPrice,

            quantity:
                selectedQuantity,

            image:
                selectedProduct.image

        });

    }


    saveCart(cart);

    updateCartCount();

    showToast(
        selectedProduct.name +
        " added to cart!"
    );

    closeCustomize();
}


/* ================================
   UPDATE CART COUNT
================================ */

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


/* ================================
   TOAST MESSAGE
================================ */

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


/* ================================
   PAGE LOAD
================================ */

document.addEventListener(
    "DOMContentLoaded",
    function() {

        updateCartCount();


        const size =
            document.getElementById("size");


        if (size) {

            size.addEventListener(
                "change",
                updateModalTotal
            );

        }

    }
);


/* ================================
   CLOSE MODAL WHEN CLICKING OUTSIDE
================================ */

document.addEventListener(
    "click",
    function(event) {

        const modal =
            document.getElementById("customizeModal");

        if (
            modal &&
            event.target === modal
        ) {
            closeCustomize();
        }

    }
);


/* ================================
   ESCAPE KEY
================================ */

document.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Escape") {
            closeCustomize();
        }

    }
);