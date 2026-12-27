const cartStorageKey = "patealawaCart";
const orderStorageKey = "patealawaOrder";
const orderHistoryStorageKey = "patealawaOrders";
const profileStorageKey = "patealawaProfile";

function readStorage(key, fallback) {
  try {
    const value = JSON.parse(localStorage.getItem(key));
    return value ?? fallback;
  } catch {
    return fallback;
  }
}

function readCart() {
  const value = readStorage(cartStorageKey, []);
  return Array.isArray(value) ? value : [];
}

function saveOrder(order) {
  const history = readStorage(orderHistoryStorageKey, []);
  const orders = Array.isArray(history) ? history : [];
  orders.unshift(order);
  localStorage.setItem(orderHistoryStorageKey, JSON.stringify(orders));
  localStorage.setItem(orderStorageKey, JSON.stringify(order));
}

function updateCartCount() {
  const countElement = document.querySelector("#cartCount");
  if (!countElement) return;

  const quantity = readCart().reduce((sum, [, item]) => sum + item.quantity, 0);
  countElement.textContent = quantity;
  countElement.style.display = quantity ? "inline-block" : "none";
}

function renderCart() {
  const list = document.querySelector("#cartItems");
  if (!list) return;

  const entries = readCart();
  const totalElement = document.querySelector("#cartTotal");
  const message = document.querySelector("#cartMessage");
  list.replaceChildren();

  if (entries.length === 0) {
    const empty = document.createElement("p");
    empty.className = "empty-state";
    empty.textContent = "Your cart is empty. Visit the menu to add a drink.";
    list.append(empty);
    totalElement.textContent = "0";
    totalElement.dataset.subtotal = "0";
    totalElement.dispatchEvent(new CustomEvent("cart:updated", {
      detail: { subtotal: 0 }
    }));
    return;
  }

  let total = 0;
  for (const [id, item] of entries) {
    const lineTotal = item.product.price * item.quantity;
    total += lineTotal;

    const row = document.createElement("article");
    row.className = "cart-row";

    const name = document.createElement("h3");
    name.textContent = item.product.name || `${item.product.size} special offer`;

    const price = document.createElement("strong");
    price.textContent = `₱ ${lineTotal}`;

    const controls = document.createElement("div");
    controls.className = "quantity-controls";
    controls.innerHTML = `
      <button class="small-button" type="button" data-cart-action="decrease" data-product-id="${id}" aria-label="Decrease quantity">−</button>
      <span>${item.quantity}</span>
      <button class="small-button" type="button" data-cart-action="increase" data-product-id="${id}" aria-label="Increase quantity">+</button>
      <button class="small-button remove-button" type="button" data-cart-action="remove" data-product-id="${id}">Remove</button>
    `;

    row.append(name, price, controls);
    list.append(row);
  }

  totalElement.textContent = total;
  totalElement.dataset.subtotal = String(total);
  totalElement.dispatchEvent(new CustomEvent("cart:updated", {
    detail: { subtotal: total }
  }));
  if (message) message.textContent = "";
}

function handleCartChange(event) {
  const button = event.target.closest("[data-cart-action]");
  if (!button) return;

  const entries = readCart();
  const index = entries.findIndex(([id]) => id === button.dataset.productId);
  if (index < 0) return;

  const [id, item] = entries[index];
  if (button.dataset.cartAction === "remove" ||
      (button.dataset.cartAction === "decrease" && item.quantity <= 1)) {
    entries.splice(index, 1);
  } else {
    const change = button.dataset.cartAction === "increase" ? 1 : -1;
    entries[index] = [id, { ...item, quantity: item.quantity + change }];
  }

  localStorage.setItem(cartStorageKey, JSON.stringify(entries));
  updateCartCount();
  renderCart();
}

function placeOrder(event) {
  event.preventDefault();
  const entries = readCart();
  const message = document.querySelector("#cartMessage");

  if (entries.length === 0) {
    if (message) message.textContent = "Your cart is empty. Add a drink before placing an order.";
    return;
  }

  const formData = new FormData(event.currentTarget);
  const items = entries.map(([, item]) => item);
  const subtotal = items.reduce((sum, item) => sum + item.product.price * item.quantity, 0);
  const deliveryFee = formData.get("fulfillment") === "Delivery" ? 30 : 0;
  const total = subtotal + deliveryFee;
  saveOrder({
    id: `PT-${Date.now()}`,
    items,
    total,
    status: "Pending",
    customerName: readStorage(profileStorageKey, {}).name || "Guest customer",
    customerEmail: readStorage(profileStorageKey, {}).email || "",
    fulfillment: formData.get("fulfillment"),
    payment: formData.get("payment"),
    createdAt: Date.now()
  });
  localStorage.removeItem(cartStorageKey);
  window.location.href = "MyOrder.php";
}

function setupProfile() {
  const form = document.querySelector("#profileForm");
  if (!form) return;

  const profile = readStorage(profileStorageKey, {});
  form.elements.name.value = profile.name || "";
  form.elements.email.value = profile.email || "";
  form.elements.phone.value = profile.phone || "";

  form.addEventListener("submit", event => {
    event.preventDefault();
    const formData = new FormData(form);
    localStorage.setItem(profileStorageKey, JSON.stringify({
      name: formData.get("name").trim(),
      email: formData.get("email").trim(),
      phone: formData.get("phone").trim()
    }));
    document.querySelector("#profileMessage").textContent = "Profile saved on this device.";
  });
}

function setupOrderTracking() {
  const noOrder = document.querySelector("#noOrder");
  if (!noOrder) return;

  const order = readStorage(orderStorageKey, null);
  if (!order) return;

  noOrder.hidden = true;
  document.querySelector("#orderDetails").hidden = false;
  document.querySelector("#orderId").textContent = order.id;
  document.querySelector("#orderTotal").textContent = order.total;
  document.querySelector("#orderMethod").textContent =
    `${order.fulfillment || "Pickup"} · ${order.payment || "Cash"}`;

  const itemsContainer = document.querySelector("#orderSummary");
  for (const item of order.items) {
    const row = document.createElement("div");
    row.className = "order-summary-row";
    const name = document.createElement("p");
    name.textContent = `${item.product.name || `${item.product.size} special offer`} × ${item.quantity}`;
    const price = document.createElement("strong");
    price.textContent = `₱ ${item.product.price * item.quantity}`;
    row.append(name, price);
    itemsContainer.append(row);
  }

  const stages = ["Pending", "Preparing", "Ready", "Completed"];
  const updateStage = () => {
    const currentOrder = readStorage(orderStorageKey, order);
    const savedStatus = stages.indexOf(currentOrder.status);
    const elapsedStages = Math.floor((Date.now() - order.createdAt) / 20000);
    const currentStage = savedStatus >= 0 ? savedStatus : Math.min(stages.length - 1, elapsedStages);
    document.querySelector("#orderStatus").textContent = currentStage === 0 ? "Order Placed" : stages[currentStage];
    document.querySelectorAll("[data-step]").forEach(step => {
      const complete = Number(step.dataset.step) <= currentStage;
      step.classList.toggle("complete", complete);
      if (Number(step.dataset.step) === currentStage) {
        step.setAttribute("aria-current", "step");
      } else {
        step.removeAttribute("aria-current");
      }
    });
  };

  updateStage();
  window.setInterval(updateStage, 5000);
}

updateCartCount();
renderCart();
document.querySelector("#cartItems")?.addEventListener("click", handleCartChange);
document.querySelector("#checkoutForm")?.addEventListener("submit", placeOrder);
setupProfile();
setupOrderTracking();
