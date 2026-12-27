const keys = {
  order: "patealawaOrder",
  profile: "patealawaProfile",
  customers: "patealawaCustomers",
  products: "patealawaProducts",
  inventory: "patealawaInventory"
};

const defaultProducts = [
  { id: "small", name: "Milk Tea / Small", price: 35, type: "regular", image: "milk teas.jpg" },
  { id: "medium", name: "Milk Tea / Medium", price: 45, type: "regular", image: "milk teas.jpg" },
  { id: "large", name: "Milk Tea / Large", price: 50, type: "regular", image: "milk teas.jpg" },
  { id: "small-special-1", name: "Small Special / 1", price: 100, type: "special", size: "Small", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "small-special-2", name: "Small Special / 2", price: 100, type: "special", size: "Small", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "small-special-3", name: "Small Special / 3", price: 100, type: "special", size: "Small", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "medium-special-1", name: "Medium Special / 1", price: 120, type: "special", size: "Medium", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "medium-special-2", name: "Medium Special / 2", price: 120, type: "special", size: "Medium", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "medium-special-3", name: "Medium Special / 3", price: 120, type: "special", size: "Medium", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "large-special-1", name: "Large Special / 1", price: 140, type: "special", size: "Large", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "large-special-2", name: "Large Special / 2", price: 140, type: "special", size: "Large", image: "Milk Tea with Burger, Fries.jpg" },
  { id: "large-special-3", name: "Large Special / 3", price: 140, type: "special", size: "Large", image: "Milk Tea with Burger, Fries.jpg" }
];

const defaultInventory = [
  { id: "brown-sugar", name: "Brown Sugar Syrup", quantity: 8, unit: "bottles", threshold: 8 },
  { id: "cups-lids", name: "Cups & Lids (Large/Small/Medium)", quantity: 200, unit: "pcs", threshold: 200 },
  { id: "fresh-milk", name: "Fresh Milk", quantity: 12, unit: "L", threshold: 12 },
  { id: "creamer", name: "Non-dairy Creamer", quantity: 10, unit: "kg", threshold: 10 },
  { id: "straws", name: "Straws", quantity: 100, unit: "pcs", threshold: 100 },
  { id: "tapioca", name: "Tapioca Pearls (Black)", quantity: 10, unit: "kg", threshold: 10 }
];

const statuses = ["Pending", "Preparing", "Ready", "Completed"];
let serverOrders = [];
let serverCustomers = [];
let customerLoadVersion = 0;
let serverProducts = [];
let serverInventory = [];
let serverTrash = [];
let serverBackups = [];
let serverSettings = {
  shopName: "PaTealawa",
  phone: "0912324123",
  address: "Del Carmen, San Jose Purok 5",
  hours: "8:00 AM - 10:00 PM daily",
  announcement: ""
};
const read = (key, fallback) => {
  try {
    const value = JSON.parse(localStorage.getItem(key));
    return value ?? fallback;
  } catch {
    return fallback;
  }
};
const write = (key, value) => localStorage.setItem(key, JSON.stringify(value));

async function requestSqlBackup(action, method = "GET", body) {
  let response;
  try {
    response = await fetch(`../api/sql_backup.php?action=${encodeURIComponent(action)}`, {
      method,
      credentials: "same-origin",
      body
    });
  } catch (error) {
    throw new Error("The SQL backup API could not be reached.");
  }

  let result;
  try {
    result = await response.json();
  } catch (error) {
    throw new Error("The SQL backup API returned an invalid response.");
  }
  if (!response.ok) throw new Error(result.error || `The SQL backup request failed (${response.status}).`);
  return result;
}
const money = amount => `PHP ${Number(amount || 0).toLocaleString("en-PH")}`;
const escapeHtml = value => String(value ?? "").replace(/[&<>"']/g, char => ({
  "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
})[char]);

function getProducts() {
  return serverProducts;
}

function generateProductCode(products) {
  const usedCodes = new Set(products.map(product => product.sku));
  let number = 1;
  while (usedCodes.has(`PT-${String(number).padStart(4, "0")}`)) number += 1;
  return `PT-${String(number).padStart(4, "0")}`;
}

function productImageFilename(productName, extension) {
  const baseName = String(productName || "Product")
    .trim()
    .replace(/[<>:"\/\\|?*\u0000-\u001f]/g, "")
    .replace(/\s+/g, " ")
    .replace(/[. ]+$/g, "") || "Product";
  return `${baseName}.${extension}`;
}

function imageFileExtension(file) {
  const extensions = {
    "image/jpeg": "jpg",
    "image/png": "png",
    "image/webp": "webp",
    "image/gif": "gif"
  };
  return extensions[file.type] || "jpg";
}

function getInventory() {
  return serverInventory;
}

const getOrder = () => serverOrders[0] || null;
const getOrders = () => serverOrders;
const getCompletedOrders = () => getOrders().filter(order =>
  String(order.status || "Pending").trim().toLowerCase() === "completed"
);
const getOrderName = order => order?.customerName || read(keys.profile, {})?.name || "Guest customer";
const orderItems = order => Array.isArray(order?.items) ? order.items : [];
const orderTotal = order => Number(order?.total ?? orderItems(order).reduce((sum, item) => sum + (Number(item.product?.price ?? item.price) || 0) * (Number(item.quantity) || 0), 0));
let activeFilter = "All";
let toastTimer;

function notify(message) {
  const toast = document.querySelector("#toast");
  toast.textContent = message;
  toast.classList.add("show");
  window.clearTimeout(toastTimer);
  toastTimer = window.setTimeout(() => toast.classList.remove("show"), 2200);
}

function renderOrderRecord(order, showControls = false) {
  const status = statuses.includes(order.status) ? order.status : "Pending";
  const itemsText = orderItems(order).map(item => `${item.product?.name || item.name || item.product?.size || "Menu item"} x ${item.quantity || 1}`).join(", ") || "No item details saved";
  const date = order.createdAt ? new Date(order.createdAt).toLocaleString() : "Date not recorded";
  const statusMarkup = showControls
    ? `<select class="status-select" data-order-status aria-label="Update order status">${statuses.map(value => `<option${value === status ? " selected" : ""}>${value}</option>`).join("")}</select><button class="icon-button" data-delete-order="${escapeHtml(order.id || "current-order")}" aria-label="Delete order ${escapeHtml(order.id || "")}" title="Delete order">Delete</button>`
    : `<span class="status-pill ${status.toLowerCase()}">${status}</span>`;
  return `<article class="record" data-order-id="${escapeHtml(order.id || "current-order")}"><div class="record-main"><strong>${escapeHtml(order.id || "Order")}</strong><span>${escapeHtml(getOrderName(order))} | ${escapeHtml(date)} | ${escapeHtml(itemsText)}</span></div><div class="record-end"><span class="record-price">${money(orderTotal(order))}</span>${statusMarkup}</div></article>`;
}

function renderOrderList(orderList, showControls = false) {
  return orderList.map(order => renderOrderRecord(order, showControls)).join("")
    || '<div class="empty-state"><strong>No orders yet</strong>Orders placed by customers will appear here.</div>';
}

function renderDashboard() {
  const orders = getOrders();
  const greeting = document.querySelector("#dashboardGreeting");
  if (greeting) greeting.textContent = document.body.dataset.adminName?.trim() || "there";
  const order = orders[0];
  const products = getProducts();
  const revenue = orders.reduce((sum, item) => sum + orderTotal(item), 0);
  const pending = orders.filter(item => (item.status || "Pending") !== "Completed").length;
  document.querySelector("#todayRevenue").textContent = money(revenue);
  document.querySelector("#pendingOrders").textContent = pending;
  document.querySelector("#orderCount").textContent = orders.length;
  document.querySelector("#menuCount").textContent = products.length;
  const days = Array.from({ length: 7 }, (_, index) => {
    const date = new Date();
    date.setDate(date.getDate() - (6 - index));
    return { date, value: 0 };
  });
  orders.forEach(item => {
    if (!item.createdAt) return;
    const day = new Date(item.createdAt).toDateString();
    const slot = days.find(entry => entry.date.toDateString() === day);
    if (slot) slot.value += orderTotal(item);
  });
  document.querySelector("#weekRevenue").textContent = money(days.reduce((sum, day) => sum + day.value, 0));
  const max = Math.max(...days.map(day => day.value), 1);
  document.querySelector("#revenueChart").setAttribute("role", "img");
  document.querySelector("#revenueChart").setAttribute("aria-label", `Revenue for the last 7 days: ${money(days.reduce((sum, day) => sum + day.value, 0))}`);
  document.querySelector("#revenueChart").innerHTML = days.map(({ date, value }) => `<div class="chart-day" title="${escapeHtml(date.toLocaleDateString("en-PH"))}: ${escapeHtml(money(value))}"><span class="chart-value">${value ? escapeHtml(money(value)) : ""}</span><div class="chart-bar" style="height:${value ? Math.max(8, value / max * 105) : 3}px"></div><span>${date.toLocaleDateString("en", { weekday: "short" })}</span></div>`).join("");
  document.querySelector("#recentOrder").innerHTML = order ? renderOrderRecord(order) : '<div class="empty-state"><strong>No orders yet</strong>New customer orders will show up here.</div>';
}

function renderOrders() {
  const orders = getOrders();
  const counts = Object.fromEntries(statuses.map(status => [status, orders.filter(order => (order.status || "Pending") === status).length]));
  document.querySelector("#countAll").textContent = orders.length;
  statuses.forEach(status => { document.querySelector(`#count${status}`).textContent = counts[status]; });
  const filteredOrders = activeFilter === "All" ? orders : orders.filter(order => (order.status || "Pending") === activeFilter);
  document.querySelector("#ordersList").innerHTML = filteredOrders.length
    ? renderOrderList(filteredOrders, true)
    : '<div class="empty-state"><strong>No orders in this view</strong>Orders placed by customers will appear here.</div>';
}

function renderProducts() {
  document.querySelector("#productsList").innerHTML = getProducts().map(product => {
    const imageSource = product.imageData || `../asset/image/${encodeURIComponent(product.image || "milk teas.jpg")}`;
    const extension = (product.image || "jpg").split(".").pop();
    return `<article class="record" data-product-id="${escapeHtml(product.id)}"><img src="${escapeHtml(imageSource)}" alt="" /><div class="record-main"><strong>${escapeHtml(product.name)}</strong><span>${escapeHtml(product.group)} | ${product.type === "special" ? "Special offer" : "Regular offer"} | ${Number(product.quantity)} in stock</span><span class="product-code">${escapeHtml(product.sku)}</span></div><div class="record-end"><span class="record-price">${money(product.price)}</span><a class="image-download" href="${escapeHtml(imageSource)}" download="${escapeHtml(product.sku)}.${escapeHtml(extension)}" aria-label="Download image for ${escapeHtml(product.name)}" title="Download product image">Download</a><button class="icon-button" data-edit-product="${escapeHtml(product.id)}" aria-label="Edit ${escapeHtml(product.name)}">Edit</button><button class="icon-button" data-delete-product="${escapeHtml(product.id)}" aria-label="Delete ${escapeHtml(product.name)}">Delete</button></div></article>`;
  }).join("") || '<div class="empty-state"><strong>No menu products</strong>Add a product to show it on the storefront menu.</div>';
}

function renderInventory() {
  document.querySelector("#inventoryList").innerHTML = getInventory().map(item => {
    const low = Number(item.quantity) <= Number(item.threshold);
    return `<article class="record" data-stock-id="${escapeHtml(item.id)}"><div class="record-main"><strong>${escapeHtml(item.name)}</strong><span>${low ? "Low stock" : "In stock"} | Alert at ${escapeHtml(item.threshold)} ${escapeHtml(item.unit)}</span></div><div class="record-end"><span class="record-price">${escapeHtml(item.quantity)} ${escapeHtml(item.unit)}</span><button class="icon-button" data-edit-stock="${escapeHtml(item.id)}" aria-label="Edit ${escapeHtml(item.name)}">Edit</button><button class="icon-button" data-delete-stock="${escapeHtml(item.id)}" aria-label="Delete ${escapeHtml(item.name)}">Delete</button></div></article>`;
  }).join("") || '<div class="empty-state"><strong>No stock items</strong>Add an ingredient or supply to get started.</div>';
}

function renderCustomers() {
  const customerList = serverCustomers;
  document.querySelector("#accountEmail").textContent = document.body.dataset.adminName;
  document.querySelector("#customersList").innerHTML = customerList.length
    ? customerList.map(customer => {
      const createdAt = customer.createdAt
        ? new Date(customer.createdAt).toLocaleString()
        : "Creation time unavailable";
      const providers = Array.isArray(customer.providers) && customer.providers.length
        ? customer.providers.map(provider => provider === "google" ? "Google" : provider === "facebook" ? "Facebook" : provider).join(", ")
        : "Email / phone";
      const contact = customer.email || customer.phone ||
        (customer.providers?.length ? "No email or phone shared" : customer.identifier || "No contact saved");
      const lastLogin = customer.lastLoginAt
        ? `Last social sign-in ${new Date(customer.lastLoginAt).toLocaleString()}`
        : "";
      const details = [contact, `Sign-in: ${providers}`, lastLogin, `Account created ${createdAt}`]
        .filter(Boolean)
        .join(" | ");
      return `<article class="record" data-customer-id="${escapeHtml(customer.id)}"><div class="record-main"><strong>${escapeHtml(customer.name || "Customer")}</strong><span>${escapeHtml(details)}</span></div><div class="record-end"><span class="status-pill">Customer</span><button class="icon-button" data-edit-customer="${escapeHtml(customer.id)}" aria-label="Edit ${escapeHtml(customer.name || "customer")}" title="Edit customer">Edit</button><button class="icon-button" data-delete-customer="${escapeHtml(customer.id)}" aria-label="Delete ${escapeHtml(customer.name || "customer")}" title="Delete customer">Delete</button></div></article>`;
    }).join("")
    : '<div class="empty-state"><strong>No customer accounts yet</strong>Registered customer accounts will appear here.</div>';
}

function renderTrash() {
  const typeNames = { product: "Product", inventory: "Inventory item", customer: "Customer", order: "Order" };
  document.querySelector("#trashList").innerHTML = serverTrash.map(record => {
    const deletedAt = record.deletedAt
      ? new Date(record.deletedAt.replace(" ", "T")).toLocaleString()
      : "Deletion time unavailable";
    return `<article class="record"><div class="record-main"><strong>${escapeHtml(record.name)}</strong><span>${escapeHtml(typeNames[record.type] || "Record")} | ID ${escapeHtml(record.recordId)} | Deleted ${escapeHtml(deletedAt)}</span></div><div class="record-end"><button class="secondary-button" type="button" data-restore-trash="${escapeHtml(record.id)}" title="Restore this record">Restore</button></div></article>`;
  }).join("") || '<div class="empty-state"><strong>Recycle Bin is empty</strong>Deleted admin records will appear here.</div>';
}

function renderDatabaseBackups() {
  const list = document.querySelector("#databaseBackupList");
  list.innerHTML = serverBackups.map(backup => {
    const createdAt = backup.createdAt
      ? new Date(backup.createdAt.replace(" ", "T")).toLocaleString()
      : "Date unavailable";
    const size = backup.size >= 1024 * 1024
      ? `${(backup.size / (1024 * 1024)).toFixed(1)} MB`
      : `${Math.max(1, Math.ceil(backup.size / 1024))} KB`;
    return `<article class="record"><div class="record-main"><strong>${escapeHtml(backup.name)}</strong><span>${escapeHtml(createdAt)} | ${escapeHtml(backup.createdBy)} | ${size}</span></div><div class="record-end"><button class="secondary-button" type="button" data-restore-database-backup="${escapeHtml(backup.id)}">Restore</button><button class="icon-button" type="button" data-delete-database-backup="${escapeHtml(backup.id)}" aria-label="Delete ${escapeHtml(backup.name)}" title="Delete saved backup">Delete</button></div></article>`;
  }).join("") || '<div class="empty-state"><strong>No database backups yet</strong>Save a snapshot to keep a restore point in MySQL.</div>';
}

async function loadTrash() {
  const result = await window.PatealawaApi.request("admin-trash", "GET");
  serverTrash = Array.isArray(result.records) ? result.records : [];
  renderTrash();
}

async function loadDatabaseBackups() {
  const result = await window.PatealawaApi.request("admin-backups", "GET");
  serverBackups = Array.isArray(result.backups) ? result.backups : [];
  renderDatabaseBackups();
}

function renderSqlBackupHistory(backups, directory) {
  document.querySelector("#sqlBackupDirectory").textContent = directory || "Unavailable";
  const rows = backups.map(backup => {
    const date = backup.createdAt ? new Date(backup.createdAt).toLocaleString() : "Unknown";
    const size = backup.size >= 1024 * 1024
      ? `${(backup.size / (1024 * 1024)).toFixed(2)} MB`
      : `${Math.max(1, Math.ceil(backup.size / 1024))} KB`;
    const statusClass = backup.status === "Available" ? "completed" : "preparing";
    return `<tr><td class="backup-filename">${escapeHtml(backup.filename)}</td><td>${escapeHtml(date)}</td><td>${escapeHtml(size)}</td><td><span class="status-pill ${statusClass}">${escapeHtml(backup.status)}</span></td><td class="backup-location" title="${escapeHtml(backup.location)}">${escapeHtml(backup.location)}</td><td><div class="backup-row-actions"><a class="secondary-button" href="../api/sql_backup.php?action=download&amp;filename=${encodeURIComponent(backup.filename)}">Download</a><button class="secondary-button" type="button" data-restore-sql-backup="${escapeHtml(backup.filename)}" ${backup.status !== "Available" ? "disabled" : ""}>Restore</button></div></td></tr>`;
  }).join("");
  document.querySelector("#sqlBackupHistoryBody").innerHTML = rows || '<tr><td class="backup-empty" colspan="6">No SQL backups yet. Create one to start the history.</td></tr>';
}

async function loadSqlBackupHistory() {
  const result = await requestSqlBackup("history");
  renderSqlBackupHistory(Array.isArray(result.backups) ? result.backups : [], result.directory);
}

function loadCustomers() {
  const loadVersion = ++customerLoadVersion;
  return window.PatealawaApi.request("admin-customers", "GET").then(result => {
    if (loadVersion !== customerLoadVersion) return;
    serverCustomers = Array.isArray(result.customers) ? result.customers : [];
    renderCustomers();
  });
}

function renderSales() {
  const orders = getCompletedOrders();
  const revenue = orders.reduce((sum, order) => sum + orderTotal(order), 0);
  const printDate = document.querySelector("#printReportDate");
  if (printDate) printDate.textContent = `Printed ${new Date().toLocaleString("en-PH")}`;
  document.querySelector("#salesRevenue").textContent = money(revenue);
  document.querySelector("#salesOrders").textContent = orders.length;
  document.querySelector("#averageOrder").textContent = money(orders.length ? revenue / orders.length : 0);
  document.querySelector("#completedOrders").textContent = orders.length;
  const orderDetails = document.querySelector("#salesOrderDetails");
  if (orderDetails) {
    orderDetails.innerHTML = orders.length ? orders.map(order => {
      const items = orderItems(order).map(item => {
        const name = item.product?.name || item.name || item.product?.size || "Menu item";
        const quantity = Number(item.quantity) || 1;
        const price = Number(item.product?.price ?? item.price) || 0;
        return `<li><span class="sales-item-name">${escapeHtml(name)}</span><span class="sales-item-quantity">x ${quantity}</span><strong>${escapeHtml(money(price * quantity))}</strong></li>`;
      }).join("") || '<li><span>No item details saved</span><strong>-</strong></li>';
      const date = order.createdAt ? new Date(order.createdAt).toLocaleString("en-PH") : "Date not recorded";
      return `<article class="sales-order"><header><div class="sales-order-customer"><span>Customer</span><strong>${escapeHtml(getOrderName(order))}</strong></div><div class="sales-order-meta"><span>${escapeHtml(order.id || "Order")}</span><span>${escapeHtml(date)}</span></div><div class="sales-order-total"><span>Total</span><strong>${escapeHtml(money(orderTotal(order)))}</strong></div></header><ul>${items}</ul><footer><span>Subtotal ${escapeHtml(money(order.subtotal ?? orderTotal(order)))}</span><span>Delivery ${escapeHtml(money(order.deliveryFee || 0))}</span><strong>Total ${escapeHtml(money(orderTotal(order)))}</strong></footer></article>`;
    }).join("") : '<div class="empty-state">No sales data yet.</div>';
  }
  const quantities = new Map();
  orders.forEach(order => orderItems(order).forEach(item => {
    const name = item.product?.name || item.name || item.product?.size || "Menu item";
    quantities.set(name, (quantities.get(name) || 0) + (Number(item.quantity) || 1));
  }));
  const sellers = [...quantities.entries()].sort((a, b) => b[1] - a[1]);
  document.querySelector("#bestSellers").innerHTML = sellers.length
    ? sellers.map(([name, quantity]) => `<div class="seller-row"><span>${escapeHtml(name)}</span><strong>${quantity} sold</strong></div>`).join("")
    : '<div class="empty-state">No sales data yet.</div>';
}

async function downloadSalesReportPdf() {
  const escapePdfText = value => String(value ?? "")
    .normalize("NFKD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/[\r\n\t]+/g, " ")
    .replace(/[^\x20-\x7e]/g, "?")
    .replace(/\\/g, "\\\\")
    .replace(/\(/g, "\\(")
    .replace(/\)/g, "\\)");
  const completedOrders = getCompletedOrders();
  const completedRevenue = completedOrders.reduce((sum, order) => sum + orderTotal(order), 0);
  const orders = completedOrders.map(order => {
    const items = orderItems(order).map(item => `${item.product?.name || item.name || item.product?.size || "Menu item"} x${Number(item.quantity) || 1}`).join(", ") || "No item details saved";
    return { customer: getOrderName(order), code: order.id || "Order", items, total: money(orderTotal(order)) };
  });
  const metrics = [
    ["TOTAL REVENUE", money(completedRevenue)],
    ["ORDERS RECORDED", String(completedOrders.length)],
    ["AVERAGE ORDER", money(completedOrders.length ? completedRevenue / completedOrders.length : 0)],
    ["COMPLETED ORDERS", String(completedOrders.length)]
  ];
  const rows = orders.length ? orders : [{ customer: "", code: "", items: "No sales data yet.", total: "" }];
  const pages = [rows.slice(0, 16)];
  for (let index = 16; index < rows.length; index += 25) pages.push(rows.slice(index, index + 25));
  const generated = new Date().toLocaleString("en-PH");

  let logoImage = null;
  try {
    const logo = new Image();
    logo.src = "../asset/image/logo-transparent.png";
    await logo.decode();
    const canvas = document.createElement("canvas");
    canvas.width = 96;
    canvas.height = 96;
    const context = canvas.getContext("2d");
    context.fillStyle = "#70482f";
    context.fillRect(0, 0, 96, 96);
    context.drawImage(logo, 0, 0, 96, 96);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", 0.92));
    if (blob) {
      const bytes = new Uint8Array(await blob.arrayBuffer());
      logoImage = {
        width: 96,
        height: 96,
        hex: Array.from(bytes, byte => byte.toString(16).padStart(2, "0")).join("")
      };
    }
  } catch (error) {
    logoImage = null;
  }

  const pageContents = pages.map((pageRows, pageIndex) => {
    const commands = [
      "0.44 0.28 0.18 rg",
      "0 700 612 92 re f",
      "0.95 0.84 0.56 rg",
      logoImage
        ? "q 54 0 0 54 48 724 cm /Im1 Do Q"
        : "70 762 m 81.05 762 90 753.05 90 742 c 90 730.95 81.05 722 70 722 c 58.95 722 50 730.95 50 742 c 50 753.05 58.95 762 70 762 c f",
      "BT",
      "/F2 25 Tf",
      "1 1 1 rg",
      "1 0 0 1 108 756 Tm",
      "(PaTealawa) Tj",
      "/F1 11 Tf",
      "1 1 1 rg",
      "1 0 0 1 110 738 Tm",
      "(SALES AND REPORT) Tj",
      "ET",
      "BT",
      "/F1 9 Tf",
      "1 1 1 rg",
      `1 0 0 1 410 755 Tm (${escapePdfText(generated)}) Tj`,
      "/F1 10 Tf",
      `1 0 0 1 410 738 Tm (${pageIndex ? "Report continued" : "Period: Completed orders only"}) Tj`,
      "ET"
    ];
    if (pageIndex === 0) {
      commands.push(
        "0.16 0.13 0.11 rg",
        "BT /F2 11 Tf 1 0 0 1 50 620 Tm (STORE SUMMARY) Tj ET"
      );
      metrics.forEach(([label, value], index) => {
        const x = 50 + index * 130;
        commands.push(
          "0.98 0.96 0.92 rg",
          `${x} 500 120 78 re f`,
          "0.84 0.75 0.66 RG",
          "0.8 w",
          `${x} 500 120 78 re S`,
          "0.44 0.28 0.18 rg",
          "BT",
          "/F1 8 Tf",
          `1 0 0 1 ${x + 10} 557 Tm (${escapePdfText(label)}) Tj`,
          "/F2 13 Tf",
          `1 0 0 1 ${x + 10} 528 Tm (${escapePdfText(value)}) Tj`,
          "ET"
        );
      });
    }
    const tableTop = pageIndex === 0 ? 422 : 652;
    commands.push(
      "0.16 0.13 0.11 rg",
      "BT",
      "/F2 13 Tf",
      `1 0 0 1 50 ${tableTop + 34} Tm (PURCHASED ITEMS AND ORDER TOTALS) Tj`,
      "ET",
      "0.44 0.28 0.18 rg",
      `50 ${tableTop} 512 26 re f`,
      "1 1 1 rg",
      "BT",
      "/F2 9 Tf",
      `1 0 0 1 62 ${tableTop + 8} Tm (#) Tj`,
      `1 0 0 1 92 ${tableTop + 8} Tm (BUYER) Tj`,
      `1 0 0 1 238 ${tableTop + 8} Tm (ITEMS PURCHASED) Tj`,
      `1 0 0 1 486 ${tableTop + 8} Tm (TOTAL) Tj`,
      "ET"
    );
    pageRows.forEach((row, rowIndex) => {
      const y = tableTop - 30 - rowIndex * 24;

      if (rowIndex % 2 === 0) {
        commands.push("0.98 0.96 0.92 rg", `50 ${y - 5} 512 24 re f`);
      }
      commands.push(
        "0.25 0.20 0.17 rg",
        "BT",
        "/F1 10 Tf",
        `1 0 0 1 62 ${y + 3} Tm (${String((pageIndex === 0 ? 0 : 16 + (pageIndex - 1) * 25) + rowIndex + 1).padStart(2, "0")}) Tj`,
        `1 0 0 1 92 ${y + 5} Tm (${escapePdfText(row.customer || "Guest customer").slice(0, 28)}) Tj`,
        "/F1 7 Tf",
        `1 0 0 1 92 ${y - 5} Tm (${escapePdfText(row.code).slice(0, 28)}) Tj`,
        "/F2 10 Tf",
        `1 0 0 1 238 ${y + 3} Tm (${escapePdfText(row.items).slice(0, 39)}) Tj`,
        `1 0 0 1 486 ${y + 3} Tm (${escapePdfText(row.total)}) Tj`,
        "ET"
      );
    });
    commands.push(
      "0.44 0.28 0.18 rg",
      "0 0 612 20 re f",
      "1 1 1 rg",
      "BT",
      "/F1 8 Tf",
      "1 0 0 1 50 7 Tm (PaTealawa - Sales Report) Tj",
      `1 0 0 1 470 7 Tm (Page ${pageIndex + 1} of ${pages.length}) Tj`,
      "ET"
    );
    return commands.join("\n");
  });
  const regularFontId = 3;
  const boldFontId = 4;
  const logoImageId = 5;
  const firstPageId = 6;
  const objects = [];
  objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
  objects[regularFontId] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
  objects[boldFontId] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
  if (logoImage) {
    objects[logoImageId] = `<< /Type /XObject /Subtype /Image /Width ${logoImage.width} /Height ${logoImage.height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter [/ASCIIHexDecode /DCTDecode] /Length ${logoImage.hex.length + 1} >>\nstream\n${logoImage.hex}>\nendstream`;
  }
  const pageObjectIds = pageContents.map((_, index) => firstPageId + index * 2);
  const contentObjectIds = pageObjectIds.map(id => id + 1);
  objects[2] = `<< /Type /Pages /Kids [${pageObjectIds.map(id => `${id} 0 R`).join(" ")}] /Count ${pageContents.length} >>`;
  pageContents.forEach((content, index) => {
    const pageObjectId = pageObjectIds[index];
    const contentObjectId = contentObjectIds[index];
    const xObjects = logoImage ? ` /XObject << /Im1 ${logoImageId} 0 R >>` : "";
    objects[pageObjectId] = `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 ${regularFontId} 0 R /F2 ${boldFontId} 0 R >>${xObjects} >> /Contents ${contentObjectId} 0 R >>`;
    objects[contentObjectId] = `<< /Length ${content.length} >>\nstream\n${content}\nendstream`;
  });

  let pdf = "%PDF-1.4\n";
  const finalObjectId = contentObjectIds[contentObjectIds.length - 1];
  const offsets = Array(finalObjectId + 1).fill(0);
  for (let id = 1; id <= finalObjectId; id += 1) {
    if (!objects[id]) continue;
    offsets[id] = pdf.length;
    pdf += `${id} 0 obj\n${objects[id]}\nendobj\n`;
  }
  const xrefOffset = pdf.length;
  pdf += `xref\n0 ${finalObjectId + 1}\n0000000000 65535 f \n`;
  for (let id = 1; id <= finalObjectId; id += 1) {
    pdf += `${String(offsets[id] || 0).padStart(10, "0")} 00000 n \n`;
  }
  pdf += `trailer\n<< /Size ${finalObjectId + 1} /Root 1 0 R >>\nstartxref\n${xrefOffset}\n%%EOF`;

  const url = URL.createObjectURL(new Blob([pdf], { type: "application/pdf" }));
  const link = document.createElement("a");
  link.href = url;
  link.download = `patealawa-sales-report-${new Date().toISOString().slice(0, 10)}.pdf`;
  document.body.append(link);
  link.click();
  link.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function renderSettings() {
  const form = document.querySelector("#settingsForm");
  Object.entries(serverSettings).forEach(([name, value]) => {
    if (form.elements[name]) form.elements[name].value = value;
  });
}

function renderAll() {
  renderDashboard();
  renderOrders();
  renderProducts();
  renderInventory();
  renderCustomers();
  renderSales();
  renderSettings();
  renderTrash();
  renderDatabaseBackups();
}

function showView(name) {
  document.querySelectorAll(".view").forEach(view => view.classList.toggle("active", view.id === `view-${name}`));
  document.querySelectorAll(".nav-item").forEach(button => button.classList.toggle("active", button.dataset.view === name));
  if (name === "customers") loadCustomers().catch(error => notify(error.message));
  if (name === "trash") loadTrash().catch(error => notify(error.message));
  if (name === "settings") loadDatabaseBackups().catch(error => notify(error.message));
}

function openProduct(product) {
  const form = document.querySelector("#productForm");
  form.elements.image.querySelector("[data-uploaded-image]")?.remove();
  form.reset();
  const products = getProducts();
  form.elements.id.value = product?.id || "";
  form.elements.sku.value = product?.sku || generateProductCode(products);
  form.elements.name.value = product?.name || "";
  form.elements.price.value = product?.price ?? "";
  form.elements.type.value = product?.type || "regular";
  form.elements.group.value = product?.group || "Milk Tea";
  form.elements.quantity.value = product?.quantity ?? 0;
  if (product?.image && ![...form.elements.image.options].some(option => option.value === product.image)) {
    const uploadedOption = new Option(`${product.imageData ? "Uploaded" : "Saved"} image: ${product.image}`, product.image);
    uploadedOption.dataset.uploadedImage = "true";
    form.elements.image.add(uploadedOption);
  }
  form.elements.image.value = product?.image || "milk teas.jpg";
  document.querySelector("#productImagePreview").src = product?.imageData || `../asset/image/${encodeURIComponent(product?.image || "milk teas.jpg")}`;
  document.querySelector("#productImageMessage").textContent = product?.imageData
    ? "This product has its own uploaded image. Choose another file to replace it."
    : "Choose an image file to give this product its own photo.";
  document.querySelector("#productDialogTitle").textContent = product ? "Edit product" : "Add product";
  document.querySelector("#productDialog").showModal();
}

function openStock(item) {
  const form = document.querySelector("#stockForm");
  form.reset();
  form.elements.id.value = item?.id || "";
  form.elements.name.value = item?.name || "";
  form.elements.quantity.value = item?.quantity ?? "";
  form.elements.unit.value = item?.unit || "";
  form.elements.threshold.value = item?.threshold ?? "";
  document.querySelector("#stockDialogTitle").textContent = item ? "Edit stock item" : "Add stock item";
  document.querySelector("#stockDialog").showModal();
}

function openCustomer(customer) {
  const form = document.querySelector("#customerForm");
  form.reset();
  form.elements.id.value = customer?.id || "";
  form.elements.name.value = customer?.name || "";
  form.elements.email.value = customer?.email || "";
  form.elements.phone.value = customer?.phone || "";
  form.elements.password.required = !customer;
  form.elements.password.value = "";
  document.querySelector("#customerDialogTitle").textContent = customer ? "Edit customer" : "Add customer";
  document.querySelector("#customerPasswordHint").textContent = customer
    ? "Leave blank to keep the current password. Enter at least 8 characters to change it."
    : "At least 8 characters. The password is stored securely as a hash.";
  document.querySelector("#customerDialog").showModal();
}

document.querySelectorAll(".nav-item").forEach(button => button.addEventListener("click", () => showView(button.dataset.view)));
document.querySelectorAll("[data-open-view]").forEach(button => button.addEventListener("click", () => showView(button.dataset.openView)));
document.querySelectorAll("[data-close-dialog]").forEach(button => button.addEventListener("click", () => button.closest("dialog").close()));
document.querySelectorAll("[data-order-filter]").forEach(button => button.addEventListener("click", () => {
  activeFilter = button.dataset.orderFilter;
  document.querySelectorAll("[data-order-filter]").forEach(chip => chip.classList.toggle("active", chip === button));
  renderOrders();
}));
document.querySelector("#addProductButton").addEventListener("click", () => openProduct(null));
document.querySelector("#addStockButton").addEventListener("click", () => openStock(null));
document.querySelector("#addCustomerButton").addEventListener("click", () => openCustomer(null));
document.querySelector("#printSalesReportButton").addEventListener("click", () => {
  downloadSalesReportPdf().catch(error => notify(`Could not export the report: ${error.message}`));
});
window.addEventListener("beforeprint", () => {
  const printDate = document.querySelector("#printReportDate");
  if (printDate) printDate.textContent = `Printed ${new Date().toLocaleString("en-PH")}`;
});
document.querySelector("#productForm").elements.uploadImage.addEventListener("change", event => {
  const file = event.currentTarget.files[0];
  const message = document.querySelector("#productImageMessage");
  if (!file) return;
  if (file.size > 1024 * 1024) {
    event.currentTarget.value = "";
    message.textContent = "Choose an image smaller than 1 MB.";
    return;
  }
  const reader = new FileReader();
  reader.addEventListener("load", () => {
    document.querySelector("#productImagePreview").src = reader.result;
    message.textContent = `${file.name} selected. It will be saved under the product name and shown for this menu item.`;
  });
  reader.readAsDataURL(file);
});
document.querySelector("#productForm").elements.image.addEventListener("change", event => {
  if (document.querySelector("#productForm").elements.uploadImage.files.length) return;
  document.querySelector("#productImagePreview").src = `../asset/image/${encodeURIComponent(event.currentTarget.value)}`;
  document.querySelector("#productImageMessage").textContent = "Using an image file from the project image folder.";
});

document.querySelector("#productForm").addEventListener("submit", async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const previous = getProducts().find(item => String(item.id) === form.elements.id.value);
  const uploadedImage = form.elements.uploadImage.files[0];
  const product = {
    id: form.elements.id.value || "",
    sku: previous?.sku || form.elements.sku.value,
    name: form.elements.name.value.trim(),
    price: Number(form.elements.price.value),
    type: form.elements.type.value,
    group: form.elements.group.value,
    quantity: Number(form.elements.quantity.value),
    image: form.elements.image.value,
    imageData: previous?.imageData || ""
  };
  if (!uploadedImage && previous?.imageData && form.elements.image.value === previous.image) {
    const previousExtension = String(previous.image || "").split(".").pop().toLowerCase();
    product.image = productImageFilename(
      product.name,
      ["jpg", "jpeg", "png", "webp", "gif"].includes(previousExtension) ? previousExtension : "jpg"
    );
  }
  const saveProduct = async () => {
    try {
      const result = await window.PatealawaApi.request(
        product.id ? "admin-products" : "admin-products",
        product.id ? "PATCH" : "POST",
        product
      );
      if (product.id) {
        serverProducts = serverProducts.map(item => String(item.id) === product.id ? result.product : item);
      } else {
        serverProducts.push(result.product);
      }
    } catch (error) {
      notify(error.message);
      return;
    }
    document.querySelector("#productDialog").close();
    renderAll();
    notify("Menu product saved.");
  };
  if (uploadedImage) {
    const reader = new FileReader();
    reader.addEventListener("load", () => {
      product.imageData = String(reader.result);
      product.image = productImageFilename(product.name, imageFileExtension(uploadedImage));
      void saveProduct();
    });
    reader.readAsDataURL(uploadedImage);
    return;
  }
  if (!previous || form.elements.image.value !== previous.image) product.imageData = "";
  void saveProduct();
});

document.querySelector("#stockForm").addEventListener("submit", async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const item = { id: form.elements.id.value, name: form.elements.name.value.trim(), quantity: Number(form.elements.quantity.value), unit: form.elements.unit.value.trim(), threshold: Number(form.elements.threshold.value) };
  try {
    await window.PatealawaApi.request("admin-inventory", item.id ? "PATCH" : "POST", item);
    await loadInventory();
  } catch (error) {
    notify(error.message);
    return;
  }
  document.querySelector("#stockDialog").close();
  renderInventory();
  notify("Stock item saved.");
});

document.querySelector("#customerForm").addEventListener("submit", async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const customer = {
    id: form.elements.id.value,
    name: form.elements.name.value.trim(),
    email: form.elements.email.value.trim(),
    phone: form.elements.phone.value.trim(),
    password: form.elements.password.value
  };
  try {
    await window.PatealawaApi.request("admin-customers", customer.id ? "PATCH" : "POST", customer);
    await loadCustomers();
  } catch (error) {
    notify(error.message);
    return;
  }
  document.querySelector("#customerDialog").close();
  notify(customer.id ? "Customer updated." : "Customer added.");
});

document.addEventListener("click", event => {
  const editProduct = event.target.closest("[data-edit-product]");
  const deleteProduct = event.target.closest("[data-delete-product]");
  const editStock = event.target.closest("[data-edit-stock]");
  const deleteStock = event.target.closest("[data-delete-stock]");
  const editCustomer = event.target.closest("[data-edit-customer]");
  const deleteCustomer = event.target.closest("[data-delete-customer]");
  const deleteOrder = event.target.closest("[data-delete-order]");
  const restoreTrash = event.target.closest("[data-restore-trash]");
  if (editProduct) openProduct(getProducts().find(item => String(item.id) === editProduct.dataset.editProduct));
  if (deleteProduct && window.confirm("Move this product to the Recycle Bin? You can restore it later.")) {
    window.PatealawaApi.request("admin-products", "DELETE", { id: deleteProduct.dataset.deleteProduct }).then(() => {
      serverProducts = getProducts().filter(item => String(item.id) !== deleteProduct.dataset.deleteProduct);
      renderAll();
      notify("Menu product removed.");
    }).catch(error => notify(error.message));
  }
  if (editStock) openStock(getInventory().find(item => String(item.id) === editStock.dataset.editStock));
  if (deleteStock && window.confirm("Move this stock item to the Recycle Bin? You can restore it later.")) {
    window.PatealawaApi.request("admin-inventory", "DELETE", { id: deleteStock.dataset.deleteStock }).then(() => {
      serverInventory = getInventory().filter(item => String(item.id) !== deleteStock.dataset.deleteStock);
      renderInventory();
      notify("Stock item removed.");
    }).catch(error => notify(error.message));
  }
  if (editCustomer) openCustomer(serverCustomers.find(item => String(item.id) === editCustomer.dataset.editCustomer));
  if (deleteCustomer && window.confirm("Move this customer to the Recycle Bin? Customers with order history cannot be deleted.")) {
    window.PatealawaApi.request("admin-customers", "DELETE", { id: deleteCustomer.dataset.deleteCustomer }).then(() => {
      serverCustomers = serverCustomers.filter(item => String(item.id) !== deleteCustomer.dataset.deleteCustomer);
      renderCustomers();
      notify("Customer deleted.");
    }).catch(error => notify(error.message));
  }
  if (deleteOrder && window.confirm("Move this order to the Recycle Bin and return its sold items to product stock? Restoring it will deduct those items from stock again.")) {
    window.PatealawaApi.request("admin-orders", "DELETE", { id: deleteOrder.dataset.deleteOrder }).then(() => {
      serverOrders = getOrders().filter(item => item.id !== deleteOrder.dataset.deleteOrder);
      renderAll();
      notify("Order deleted and product stock restored.");
    }).catch(error => notify(error.message));
  }
  if (restoreTrash && window.confirm("Restore this record to the admin data?")) {
    window.PatealawaApi.request("admin-trash", "POST", { id: restoreTrash.dataset.restoreTrash }).then(async () => {
      const [ordersResult, productsResult, inventoryResult] = await Promise.all([
        window.PatealawaApi.request("admin-orders", "GET"),
        window.PatealawaApi.request("admin-products", "GET"),
        window.PatealawaApi.request("admin-inventory", "GET")
      ]);
      serverOrders = Array.isArray(ordersResult.orders) ? ordersResult.orders : [];
      serverProducts = Array.isArray(productsResult.products) ? productsResult.products : [];
      serverInventory = Array.isArray(inventoryResult.inventory) ? inventoryResult.inventory : [];
      await Promise.all([loadCustomers(), loadTrash()]);
      renderAll();
      notify("Record restored.");
    }).catch(error => notify(error.message));
  }
});

document.querySelector("#ordersList").addEventListener("change", event => {
  if (!event.target.matches("[data-order-status]")) return;
  const record = event.target.closest("[data-order-id]");
  const orders = getOrders();
  const order = orders.find(item => item.id === record?.dataset.orderId);
  if (!order) return;
  const nextStatus = event.target.value;
  window.PatealawaApi.request("admin-orders", "PATCH", {
    id: order.id,
    status: nextStatus
  }).then(() => {
    serverOrders = serverOrders.map(item => item.id === order.id
      ? { ...item, status: nextStatus }
      : item);
    renderAll();
    notify(`Order status updated to ${nextStatus}.`);
  }).catch(error => {
    event.target.value = order.status;
    notify(error.message);
  });
});

document.querySelector("#settingsForm").addEventListener("submit", async event => {
  event.preventDefault();
  const values = Object.fromEntries(new FormData(event.currentTarget));
  const message = document.querySelector("#settingsMessage");
  message.textContent = "Saving...";
  try {
    const result = await window.PatealawaApi.request("admin-settings", "PATCH", values);
    serverSettings = result.settings;
    message.textContent = "Settings saved to the database.";
  } catch (error) {
    message.textContent = error.message;
  }
});

const MAX_VIDEO_SIZE = 1024 * 1024 * 1024;
const VIDEO_CHUNK_SIZE = 5 * 1024 * 1024;

function formatFileSize(bytes) {
  if (bytes < 1024 * 1024) return `${Math.ceil(bytes / 1024)} KB`;
  if (bytes < 1024 * 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  return `${(bytes / (1024 * 1024 * 1024)).toFixed(2)} GB`;
}

async function loadAdminVideos() {
  const list = document.querySelector("#videoUploadList");
  try {
    const result = await window.PatealawaApi.request("admin-videos", "GET");
    const videos = Array.isArray(result.videos) ? result.videos : [];
    list.innerHTML = videos.length ? videos.map(video => `
      <article class="stack-item">
        <div><strong>${escapeHtml(video.name)}</strong><small>${formatFileSize(video.size)}</small></div>
        <div class="item-actions"><a class="secondary-button" href="http://localhost:8000${video.url}" target="_blank" rel="noopener">Open</a><button class="danger-button" type="button" data-delete-video="${video.id}">Delete</button></div>
      </article>
    `).join("") : '<p class="backup-empty">No videos uploaded yet.</p>';
  } catch (error) {
    list.innerHTML = `<p class="backup-empty">${escapeHtml(error.message)}</p>`;
  }
}

document.querySelector("#videoUploadButton").addEventListener("click", async () => {
  const input = document.querySelector("#videoUploadInput");
  const button = document.querySelector("#videoUploadButton");
  const progress = document.querySelector("#videoUploadProgress");
  const message = document.querySelector("#videoUploadMessage");
  const file = input.files && input.files[0];

  if (!file) {
    message.textContent = "Choose a video file first.";
    return;
  }
  if (!file.type.startsWith("video/")) {
    message.textContent = "Only video files are allowed.";
    return;
  }
  if (file.size > MAX_VIDEO_SIZE) {
    message.textContent = "Video exceeds the 1 GB upload limit.";
    return;
  }

  const uploadId = crypto.randomUUID();
  const totalChunks = Math.ceil(file.size / VIDEO_CHUNK_SIZE);
  button.disabled = true;
  progress.style.display = "block";
  progress.value = 0;
  message.textContent = "Uploading video...";

  try {
    for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex += 1) {
      const start = chunkIndex * VIDEO_CHUNK_SIZE;
      const chunk = file.slice(start, Math.min(start + VIDEO_CHUNK_SIZE, file.size));
      const form = new FormData();
      form.append("chunk", chunk, file.name);
      form.append("upload_id", uploadId);
      form.append("chunk_index", String(chunkIndex));
      form.append("total_chunks", String(totalChunks));
      form.append("total_size", String(file.size));
      form.append("filename", file.name);
      form.append("mime_type", file.type);

      const response = await fetch("http://localhost:8000/api/v1/admin/videos/upload", {
        method: "POST",
        credentials: "include",
        body: form
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.detail || "Video upload failed.");
      progress.value = Math.round(((chunkIndex + 1) / totalChunks) * 100);
    }

    message.textContent = "Video uploaded successfully.";
    input.value = "";
    await loadAdminVideos();
  } catch (error) {
    message.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

document.querySelector("#videoUploadList").addEventListener("click", async event => {
  const button = event.target.closest("[data-delete-video]");
  if (!button) return;
  if (!window.confirm("Delete this video?")) return;
  button.disabled = true;
  try {
    await window.PatealawaApi.request("admin-videos", "DELETE", { id: Number(button.dataset.deleteVideo) });
    await loadAdminVideos();
  } catch (error) {
    document.querySelector("#videoUploadMessage").textContent = error.message;
  }
});

loadAdminVideos().catch(() => {});

document.querySelector("#backupSqlDatabaseButton").addEventListener("click", async event => {
  const button = event.currentTarget;
  const message = document.querySelector("#sqlBackupMessage");
  button.disabled = true;
  message.textContent = "Creating a full SQL backup...";
  try {
    const result = await requestSqlBackup("create", "POST");
    await loadSqlBackupHistory();
    message.textContent = `Backup created: ${result.backup.filename}`;
  } catch (error) {
    message.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

async function submitSqlRestore(formData, button) {
  const message = document.querySelector("#sqlBackupMessage");
  if (!window.confirm("Restoring this SQL backup will replace the current database information. A safety backup will be created first. Continue?")) return;

  formData.append("confirmed", "1");
  button.disabled = true;
  message.textContent = "Creating a safety backup, then restoring...";
  try {
    const result = await requestSqlBackup("restore", "POST", formData);
    message.textContent = `Database restored. Safety backup: ${result.safetyBackup}. Reloading...`;
    await loadSqlBackupHistory();
    window.setTimeout(() => window.location.reload(), 1600);
  } catch (error) {
    message.textContent = error.message;
    button.disabled = false;
    await loadSqlBackupHistory().catch(() => {});
  }
}

document.querySelector("#restoreSqlBackupForm").addEventListener("submit", async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const file = document.querySelector("#restoreSqlBackupFile").files[0];
  const button = form.querySelector("button[type=submit]");
  if (!file) return;
  if (file.size > 39 * 1024 * 1024) {
    document.querySelector("#sqlBackupMessage").textContent = "This upload exceeds the current PHP upload limit. Increase upload_max_filesize and post_max_size for larger files.";
    return;
  }
  await submitSqlRestore(new FormData(form), button);
});

document.querySelector("#sqlBackupHistoryBody").addEventListener("click", async event => {
  const button = event.target.closest("[data-restore-sql-backup]");
  if (!button) return;
  const formData = new FormData();
  formData.append("filename", button.dataset.restoreSqlBackup);
  await submitSqlRestore(formData, button);
});

document.querySelector("#downloadBackupButton").addEventListener("click", async event => {
  const button = event.currentTarget;
  const message = document.querySelector("#backupMessage");
  button.disabled = true;
  message.textContent = "Preparing your backup...";
  try {
    const result = await window.PatealawaApi.request("admin-backup", "GET");
    const blob = new Blob([JSON.stringify(result.backup, null, 2)], { type: "application/json" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = `patealawa-backup-${new Date().toISOString().slice(0, 10)}.json`;
    document.body.append(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
    message.textContent = "Backup downloaded. Keep the file in a secure location.";
  } catch (error) {
    message.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

document.querySelector("#saveDatabaseBackupButton").addEventListener("click", async event => {
  const button = event.currentTarget;
  const message = document.querySelector("#backupMessage");
  button.disabled = true;
  message.textContent = "Saving a snapshot in MySQL...";
  try {
    const result = await window.PatealawaApi.request("admin-backups", "POST", {});
    await loadDatabaseBackups();
    message.textContent = `${result.name} saved in the database.`;
  } catch (error) {
    message.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

document.querySelector("#databaseBackupList").addEventListener("click", async event => {
  const restoreButton = event.target.closest("[data-restore-database-backup]");
  const deleteButton = event.target.closest("[data-delete-database-backup]");
  const message = document.querySelector("#backupMessage");

  if (restoreButton && window.confirm("Restoring this saved backup replaces the current store data. Download a current backup first. Continue?")) {
    restoreButton.disabled = true;
    message.textContent = "Restoring saved database backup...";
    try {
      await window.PatealawaApi.request("admin-backups", "PATCH", { id: restoreButton.dataset.restoreDatabaseBackup });
      message.textContent = "Saved backup restored. Reloading the admin dashboard...";
      window.setTimeout(() => window.location.reload(), 900);
    } catch (error) {
      message.textContent = error.message;
      restoreButton.disabled = false;
    }
  }

  if (deleteButton && window.confirm("Delete this saved database backup permanently?")) {
    deleteButton.disabled = true;
    message.textContent = "Deleting saved database backup...";
    try {
      await window.PatealawaApi.request("admin-backups", "DELETE", { id: deleteButton.dataset.deleteDatabaseBackup });
      await loadDatabaseBackups();
      message.textContent = "Saved database backup deleted.";
    } catch (error) {
      message.textContent = error.message;
      deleteButton.disabled = false;
    }
  }
});

document.querySelector("#restoreBackupForm").addEventListener("submit", async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const file = document.querySelector("#restoreBackupFile").files[0];
  const button = form.querySelector("button[type=submit]");
  const message = document.querySelector("#backupMessage");
  if (!file) return;
  if (file.size > 80 * 1024 * 1024) {
    message.textContent = "This backup is too large to restore (maximum 80 MB).";
    return;
  }

  let backup;
  try {
    backup = JSON.parse(await file.text());
  } catch (error) {
    message.textContent = "The selected file is not valid JSON.";
    return;
  }
  if (backup?.format !== "patealawa-backup" || backup?.version !== 1) {
    message.textContent = "Choose a supported PaTealawa backup file.";
    return;
  }
  if (!window.confirm("Restoring this backup will replace the current store data. Make sure you have downloaded a backup of the current data first. Continue?")) return;

  button.disabled = true;
  message.textContent = "Restoring backup...";
  try {
    await window.PatealawaApi.request("admin-backup", "POST", { backup });
    message.textContent = "Backup restored. Reloading the admin dashboard...";
    window.setTimeout(() => window.location.reload(), 900);
  } catch (error) {
    message.textContent = error.message;
    button.disabled = false;
  }
});

window.addEventListener("storage", event => {
  if (Object.values(keys).includes(event.key)) renderAll();
});

document.querySelector("#adminLogout").addEventListener("click", async () => {
  try {
    await window.PatealawaApi.request("admin-logout", "POST", {});
    window.location.href = "admin-login.php";
  } catch (error) {
    notify(error.message);
  }
});

async function loadInventory() {
  const result = await window.PatealawaApi.request("admin-inventory", "GET");
  serverInventory = Array.isArray(result.inventory) ? result.inventory : [];
}

async function loadSettings() {
  const result = await window.PatealawaApi.request("admin-settings", "GET");
  serverSettings = result.settings;
  renderSettings();
}

renderAll();
loadSettings().catch(error => notify(error.message));
loadDatabaseBackups().catch(error => notify(error.message));
loadSqlBackupHistory().catch(error => {
  document.querySelector("#sqlBackupDirectory").textContent = "Unavailable";
  document.querySelector("#sqlBackupHistoryBody").innerHTML = `<tr><td class="backup-empty" colspan="6">${escapeHtml(error.message)}</td></tr>`;
});

Promise.all([
  window.PatealawaApi.request("admin-orders", "GET"),
  loadCustomers(),
  window.PatealawaApi.request("admin-products", "GET"),
  window.PatealawaApi.request("admin-inventory", "GET")
]).then(([ordersResult, , productsResult, inventoryResult]) => {
  serverOrders = Array.isArray(ordersResult.orders) ? ordersResult.orders : [];
  serverProducts = Array.isArray(productsResult.products) ? productsResult.products : [];
  serverInventory = Array.isArray(inventoryResult.inventory) ? inventoryResult.inventory : [];
  renderAll();
}).catch(error => {
  notify(error.message);
});
