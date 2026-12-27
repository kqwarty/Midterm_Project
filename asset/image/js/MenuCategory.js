const category = window.menuCategoryData;
const productGrid = document.querySelector("#categoryProducts");
const cartStorageKey = window.PatealawaStorage.key("patealawaCart");
const cartCount = document.querySelector("#cartCount");
const toast = document.querySelector("#toast");
let cart = new Map();

try {
  cart = new Map(JSON.parse(localStorage.getItem(cartStorageKey) || "[]"));
} catch {
  cart = new Map();
}

document.querySelector("#categoryTitle").textContent = category.title;
productGrid.innerHTML = category.products.map((product, index) => `
  <article class="product-card" style="animation-delay:${index * 70}ms">
    <img class="product-image" src="${product.image}" alt="${product.name}" />
    <div class="product-name">${product.name}</div>
    ${product.description ? `<small>${product.description}</small>` : ""}
    <div class="product-bottom">
      <strong>₱ ${product.price}</strong>
      <button class="add-button" data-id="${product.id}" aria-label="Add ${product.name} to cart">+</button>
    </div>
  </article>
`).join("");

function updateCartCount() {
  const quantity = [...cart.values()].reduce((sum, item) => sum + item.quantity, 0);
  cartCount.textContent = quantity;
  cartCount.style.display = quantity ? "inline-block" : "none";
  localStorage.setItem(cartStorageKey, JSON.stringify([...cart]));
}

function showToast(message) {
  toast.textContent = message;
  toast.classList.add("show");
  window.setTimeout(() => toast.classList.remove("show"), 1800);
}

document.addEventListener("click", event => {
  const addButton = event.target.closest(".add-button");
  if (!addButton) return;

  const product = category.products.find(item => item.id === addButton.dataset.id);
  const current = cart.get(product.id);
  cart.set(product.id, { product, quantity: current ? current.quantity + 1 : 1 });
  updateCartCount();
  showToast(`${product.name} added to cart`);
});

updateCartCount();
