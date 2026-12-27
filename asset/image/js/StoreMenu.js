(() => {
    const menuSections = [...document.querySelectorAll("[data-menu-group]")];
    if (!menuSections.length) return;

    const cartKey = window.PatealawaStorage.key("patealawaCart");
    const toast = document.querySelector("#toast");
    let products = [];

    const escapeHtml = value => String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
    })[character]);

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add("show");
        window.setTimeout(() => toast.classList.remove("show"), 2000);
    }

    function savedCart() {
        try {
            const value = JSON.parse(localStorage.getItem(cartKey) || "[]");
            return Array.isArray(value) ? value : [];
        } catch (error) {
            return [];
        }
    }

    function syncCart(cart) {
        return window.PatealawaApi.cartRequest("sync", "POST", {
            items: cart
                .filter(item => Number(item.productId) > 0)
                .map(item => ({ productId: Number(item.productId), quantity: Number(item.quantity) || 1 }))
        });
    }

    function renderMenu() {
        menuSections.forEach(section => {
            const grid = section.querySelector(".products, .product-grid");
            if (!grid) return;

            const categoryProducts = products.filter(product =>
                product.group === section.dataset.menuGroup &&
                (!section.dataset.menuType || product.type === section.dataset.menuType)
            );
            const isMilkTeaGrid = grid.classList.contains("products");
            grid.innerHTML = categoryProducts.map(product => {
                const image = product.imageData ||
                    `../asset/image/${encodeURIComponent(product.image || "MILKTEA.jpg")}`;
                const available = product.status === "Available" && Number(product.quantity) > 0;
                const customizable = product.group === "Milk Tea" && product.type === "regular";
                const imageMarkup = `<img class="product-image" src="${escapeHtml(image)}" alt="${escapeHtml(product.name)}">`;
                const buttonMarkup = `<button class="add-button" type="button" data-menu-product="${Number(product.id)}"${customizable ? ' data-menu-customize="true"' : ""}${available ? "" : " disabled"}>${available ? (customizable ? "Customize" : "Add to Cart") : "Sold Out"}</button>`;

                if (isMilkTeaGrid) {
                    return `<article class="product">${imageMarkup}<h3>${escapeHtml(product.name)}</h3><div class="price">₱${Number(product.price).toFixed(2)}</div>${buttonMarkup}</article>`;
                }
                return `<article class="product-card">${imageMarkup}<div class="product-info"><h3>${escapeHtml(product.name)}</h3><div class="product-bottom"><p class="price">₱${Number(product.price).toFixed(2)}</p>${buttonMarkup}</div></div></article>`;
            }).join("") || '<p class="menu-empty">No products in this menu yet.</p>';
        });
    }

    menuSections.forEach(section => {
        const grid = section.querySelector(".products, .product-grid");
        if (grid) grid.innerHTML = "<p>Loading menu…</p>";
    });

    window.PatealawaApi.request("menu-products", "GET").then(result => {
        products = Array.isArray(result.products) ? result.products : [];
        renderMenu();
        syncCart(savedCart()).catch(error => showToast(error.message));
    }).catch(error => {
        menuSections.forEach(section => {
            const grid = section.querySelector(".products, .product-grid");
            if (grid) grid.innerHTML = `<p class="menu-empty">${escapeHtml(error.message)}</p>`;
        });
    });

    document.addEventListener("click", event => {
        if (!(event.target instanceof Element)) return;
        const button = event.target.closest("[data-menu-product]");
        if (!button || button.disabled) return;

        const product = products.find(item => Number(item.id) === Number(button.dataset.menuProduct));
        if (!product) {
            showToast("This menu item is no longer available. Refresh the page.");
            return;
        }

        if (button.dataset.menuCustomize === "true" && typeof window.openDrinkModal === "function") {
            window.openDrinkModal(product);
            return;
        }

        const cart = savedCart();

        const current = cart.find(item => Number(item.productId) === Number(product.id));
        if (current) {
            if (Number(current.quantity) >= 99) {
                showToast("The maximum quantity per item is 99.");
                return;
            }
            current.quantity = (Number(current.quantity) || 0) + 1;
        } else {
            cart.push({
                id: String(product.id),
                productId: Number(product.id),
                name: product.name,
                price: Number(product.price),
                image: product.image,
                imageData: product.imageData,
                quantity: 1
            });
        }
        localStorage.setItem(cartKey, JSON.stringify(cart));
        syncCart(cart).catch(error => showToast(error.message));

        const count = document.querySelector("#cartCount");
        if (count) {
            count.textContent = cart.reduce((total, item) => total + (Number(item.quantity) || 0), 0);
        }
        showToast(`${product.name} added to cart.`);
    });
})();
