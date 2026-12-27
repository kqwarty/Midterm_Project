/* ========================================
   PATEALAWA MENU MILK TEA
======================================== */


/* ========================================
   CART
======================================== */

let cart = [];

try {

    cart =
        JSON.parse(
            localStorage.getItem(window.PatealawaStorage.key("patealawaCart"))
        ) || [];

    if (!Array.isArray(cart)) {
        cart = [];
    }

} catch (error) {

    cart = [];

}


/* ========================================
   DOM ELEMENTS
======================================== */

const cartCount =
    document.getElementById("cartCount");

const toast =
    document.getElementById("toast");

const drinkModal =
    document.getElementById("drinkModal");

const flavorSelect =
    document.getElementById("flavorSelect");

const selectedFlavor =
    document.getElementById("selectedFlavor");

const drinkQuantity =
    document.getElementById("drinkQuantity");

const drinkTotal =
    document.getElementById("drinkTotal");

const drinkMinus =
    document.getElementById("drinkMinus");

const drinkPlus =
    document.getElementById("drinkPlus");


/* ========================================
   MILK TEA SETTINGS
======================================== */

let currentDrink = "Wintermelon";

let selectedSize = "Medium";

let selectedPrice = 45;
let selectedProductId = null;
let selectedProductName = "Wintermelon Milk Tea";
let selectedImage = "../asset/image/MILKTEA.jpg";
let basePrice = 45;
let availableMilkTea = [];

let selectedSugar = "50%";

let selectedIce = "Less Ice";

let quantity = 1;

function findMilkTeaProduct(flavor) {
    const normalizedFlavor = String(flavor).trim().replace(/\s+Milk Tea$/i, "").toLowerCase();
    return availableMilkTea.find(product =>
        product.group === "Milk Tea" &&
        product.type === "regular" &&
        String(product.name).trim().replace(/\s+Milk Tea$/i, "").toLowerCase() === normalizedFlavor
    ) || null;
}

function setDrinkProduct(product) {
    selectedProductId = Number(product.id);
    selectedProductName = String(product.name || "Milk Tea");
    currentDrink = selectedProductName.replace(/\s+Milk Tea$/i, "");
    basePrice = Number(product.price) || 0;
    selectedImage = product.imageData ||
        `../asset/image/${encodeURIComponent(product.image || "MILKTEA.jpg")}`;
}

function updateSizePrices() {
    document.querySelectorAll(".size-choice").forEach(button => {
        const adjustment = button.dataset.size === "Small" ? -5 : (button.dataset.size === "Large" ? 10 : 0);
        const sizePrice = Math.max(0.01, basePrice + adjustment);
        button.dataset.price = String(sizePrice);
        const priceLabel = button.querySelector("span");
        if (priceLabel) priceLabel.textContent = "₱" + sizePrice.toFixed(2);
        button.classList.toggle("active", button.dataset.size === selectedSize);
        if (button.dataset.size === selectedSize) selectedPrice = sizePrice;
    });
}

window.PatealawaApi.request("menu-products", "GET").then(result => {
    availableMilkTea = Array.isArray(result.products) ? result.products : [];
}).catch(error => {
    console.error("Could not load live milk tea products:", error);
});


/* ========================================
   OPEN DRINK MODAL
======================================== */

function openDrinkModal(
    productOrFlavor = "Wintermelon",
    price = 45
) {
    const usesLiveProduct = Boolean(productOrFlavor && typeof productOrFlavor === "object");
    const flavor = usesLiveProduct
        ? String(productOrFlavor.name || "Milk Tea").replace(/\s+Milk Tea$/i, "")
        : String(productOrFlavor);
    const liveProduct = usesLiveProduct
        ? productOrFlavor
        : findMilkTeaProduct(flavor);

    if (liveProduct) {
        setDrinkProduct(liveProduct);
    } else {
        selectedProductId = null;
        currentDrink = flavor;
        selectedProductName = currentDrink + " Milk Tea";
        basePrice = Number(price) || 0;
        selectedImage = "../asset/image/MILKTEA.jpg";
    }

    selectedSize = "Medium";
    selectedSugar = "50%";
    selectedIce = "Less Ice";
    quantity = 1;

    if (flavorSelect) {
        flavorSelect.value = currentDrink;
        flavorSelect.disabled = usesLiveProduct;
    }
    if (selectedFlavor) {
        selectedFlavor.textContent = currentDrink;
    }

    updateSizePrices();


    /* Reset sugar */

    document
        .querySelectorAll(".sugar-choice")
        .forEach(button => {

            button.classList.remove("active");

            if (
                button.dataset.sugar === "50%"
            ) {

                button.classList.add("active");
            }

        });


    /* Reset ice */

    document
        .querySelectorAll(".ice-choice")
        .forEach(button => {

            button.classList.remove("active");

            if (
                button.dataset.ice === "Less Ice"
            ) {

                button.classList.add("active");
            }

        });


    updateQuantityDisplay();

    updateDrinkTotal();


    if (drinkModal) {

        drinkModal.classList.add("show");

    }

}


/* ========================================
   CLOSE DRINK MODAL
======================================== */

function closeDrinkModal() {

    if (drinkModal) {

        drinkModal.classList.remove("show");

    }

}


/* ========================================
   FLAVOR CHANGE
======================================== */

if (flavorSelect) {

    flavorSelect.addEventListener(
        "change",
        function () {

            currentDrink =
                this.value;

            const product = findMilkTeaProduct(currentDrink);
            if (product) {
                setDrinkProduct(product);
                updateSizePrices();
            } else {
                selectedProductId = null;
            }

            if (selectedFlavor) {

                selectedFlavor.textContent =
                    currentDrink;

            }

        }
    );

}


/* ========================================
   SIZE BUTTONS
======================================== */

document
    .querySelectorAll(".size-choice")
    .forEach(button => {

        button.addEventListener(
            "click",
            function () {

                document
                    .querySelectorAll(
                        ".size-choice"
                    )
                    .forEach(item => {

                        item.classList.remove(
                            "active"
                        );

                    });


                this.classList.add("active");


                selectedSize =
                    this.dataset.size;


                selectedPrice =
                    Number(
                        this.dataset.price
                    );


                updateDrinkTotal();

            }
        );

    });


/* ========================================
   SUGAR BUTTONS
======================================== */

document
    .querySelectorAll(".sugar-choice")
    .forEach(button => {

        button.addEventListener(
            "click",
            function () {

                document
                    .querySelectorAll(
                        ".sugar-choice"
                    )
                    .forEach(item => {

                        item.classList.remove(
                            "active"
                        );

                    });


                this.classList.add("active");


                selectedSugar =
                    this.dataset.sugar;

            }
        );

    });


/* ========================================
   ICE BUTTONS
======================================== */

document
    .querySelectorAll(".ice-choice")
    .forEach(button => {

        button.addEventListener(
            "click",
            function () {

                document
                    .querySelectorAll(
                        ".ice-choice"
                    )
                    .forEach(item => {

                        item.classList.remove(
                            "active"
                        );

                    });


                this.classList.add("active");


                selectedIce =
                    this.dataset.ice;

            }
        );

    });


/* ========================================
   QUANTITY PLUS
======================================== */

if (drinkPlus) {

    drinkPlus.addEventListener(
        "click",
        function () {

            if (quantity >= 99) {
                showToast("The maximum quantity per item is 99.");
                return;
            }
            quantity++;

            updateQuantityDisplay();

            updateDrinkTotal();

        }
    );

}


/* ========================================
   QUANTITY MINUS
======================================== */

if (drinkMinus) {

    drinkMinus.addEventListener(
        "click",
        function () {

            if (quantity > 1) {

                quantity--;

            }

            updateQuantityDisplay();

            updateDrinkTotal();

        }
    );

}


/* ========================================
   UPDATE QUANTITY
======================================== */

function updateQuantityDisplay() {

    if (drinkQuantity) {

        drinkQuantity.textContent =
            quantity;

    }

}


/* ========================================
   UPDATE TOTAL
======================================== */

function updateDrinkTotal() {

    const total =
        selectedPrice * quantity;

    if (drinkTotal) {

        drinkTotal.textContent =
            "₱" + total;

    }

}


/* ========================================
   ADD CUSTOMIZED MILK TEA
======================================== */

function addCustomizedDrink() {

    if (!selectedProductId) {
        showToast("This drink is not linked to the live menu. Refresh and try again.");
        return;
    }
    if (quantity > 99) {
        showToast("The maximum quantity per item is 99.");
        return;
    }

    const item = {
        id: `${selectedProductId}-${selectedSize}-${selectedSugar}-${selectedIce}`,
        productId: selectedProductId,
        name: selectedProductName,
        image: selectedImage,
        imageData: selectedImage.startsWith("data:") ? selectedImage : "",

        flavor:
            currentDrink,

        size:
            selectedSize,

        sugar:
            selectedSugar,

        ice:
            selectedIce,

        price:
            Number(selectedPrice),

        quantity:
            quantity

    };


    /*
       Customized drinks are kept
       as separate items because
       different options can be used.
    */

    cart.push(item);


    saveCart();


    closeDrinkModal();


    showToast(
        currentDrink +
        " Milk Tea added to cart!"
    );

}


/* ========================================
   ADD SPECIAL ITEM
======================================== */

function addSpecialCombo(
    name,
    price
) {

    const existingItem =
        cart.find(
            item =>
                item.id ===
                "special-" + name
        );


    if (existingItem) {

        existingItem.quantity =
            (Number(
                existingItem.quantity
            ) || 1) + 1;

    } else {

        cart.push({

            id:
                "special-" + name,

            name:
                name,

            price:
                Number(price),

            quantity:
                1

        });

    }


    saveCart();


    showToast(
        name +
        " added to cart!"
    );

}


/* ========================================
   SAVE CART
======================================== */

function saveCart() {

    localStorage.setItem(
        window.PatealawaStorage.key("patealawaCart"),
        JSON.stringify(cart)
    );

    updateCartCount();
    window.PatealawaApi.cartRequest("sync", "POST", {
        items: cart
            .filter(item => Number(item.productId) > 0)
            .map(item => ({ productId: Number(item.productId), quantity: Number(item.quantity) || 1 }))
    }).catch(error => showToast(error.message));

}


/* ========================================
   UPDATE CART COUNT
======================================== */

function updateCartCount() {

    if (!cartCount) {
        return;
    }


    let totalItems = 0;


    cart.forEach(item => {

        totalItems +=
            Number(item.quantity) || 1;

    });


    if (totalItems > 0) {

        cartCount.textContent =
            totalItems;

        cartCount.style.display =
            "inline-block";

    } else {

        cartCount.textContent =
            "0";

        cartCount.style.display =
            "none";

    }

}


/* ========================================
   TOAST
======================================== */

function showToast(message) {

    if (!toast) {
        return;
    }


    toast.textContent =
        message;

    toast.classList.add("show");


    setTimeout(
        function () {

            toast.classList.remove(
                "show"
            );

        },
        2000
    );

}


/* ========================================
   CLOSE MODAL WHEN CLICKING OUTSIDE
======================================== */

if (drinkModal) {

    drinkModal.addEventListener(
        "click",
        function (event) {

            if (
                event.target ===
                drinkModal
            ) {

                closeDrinkModal();

            }

        }
    );

}


/* ========================================
   ESCAPE KEY
======================================== */

document.addEventListener(
    "keydown",
    function (event) {

        if (
            event.key === "Escape"
        ) {

            closeDrinkModal();

        }

    }
);


/* ========================================
   INITIAL LOAD
======================================== */

updateCartCount();
updateQuantityDisplay();
updateDrinkTotal();