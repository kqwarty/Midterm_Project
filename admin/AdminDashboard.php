<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#95603f" />
  <title>PaTealawa Admin Panel</title>
  <link rel="stylesheet" href="../asset/image/css/AdminDashboard.css" />
  <script src="../asset/image/js/PatealawaApi.js" defer></script>
  <script src="../asset/image/js/AdminDashboard.js" defer></script>
</head>
<body data-admin-name="<?= $adminName ?>">
  <aside class="sidebar">
    <a class="brand" href="../users/index.php"><img src="../asset/image/logo-transparent.png" alt="PaTealawa logo" /><span>PaTealawa<strong>ADMIN PANEL</strong></span></a>
    <nav class="side-nav" aria-label="Admin sections">
      <button class="nav-item active" data-view="dashboard"><span>▦</span>Dashboard</button>
      <button class="nav-item" data-view="orders"><span>▤</span>Orders</button>
      <button class="nav-item" data-view="products"><span>▣</span>Products</button>
      <button class="nav-item" data-view="inventory"><span>▧</span>Inventory</button>
      <button class="nav-item" data-view="customers"><span>♙</span>Customers</button>
      <button class="nav-item" data-view="sales"><span>▥</span>Sales</button>
      <button class="nav-item" data-view="trash"><span>↶</span>Recycle Bin</button>
      <button class="nav-item" data-view="settings"><span>⚙</span>Settings</button>
    </nav>
    <div class="sidebar-bottom"><div class="account-email" id="accountEmail"><?= $adminName ?></div><a href="../users/index.php"><span>⌂</span>View Store</a><button type="button" id="adminLogout"><span>↪</span>Log out</button></div>
  </aside>
  <main class="main-area">
    <div class="top-strip"></div>
    <div class="content">
      <section class="view active" id="view-dashboard" aria-labelledby="dashboardTitle">
        <header class="dashboard-hero"><div class="dashboard-hero-copy"><p class="eyebrow">STORE OVERVIEW</p><h1 id="dashboardTitle">Welcome back, <span id="dashboardGreeting">there</span></h1><p>Here is how your store is doing across all recorded orders.</p></div></header>
        <div class="metric-grid dashboard-metrics">
          <article class="metric dashboard-metric revenue-metric"><strong id="todayRevenue">PHP 0</strong><span>Total revenue</span></article>
          <article class="metric dashboard-metric"><strong id="pendingOrders">0</strong><span>Orders needing attention</span></article>
          <article class="metric dashboard-metric"><strong id="orderCount">0</strong><span>Orders recorded</span></article>
          <article class="metric dashboard-metric"><strong id="menuCount">0</strong><span>Menu products</span></article>
        </div>
        <section class="panel revenue-panel dashboard-revenue-panel"><div class="panel-heading"><div><p class="eyebrow">SALES ACTIVITY</p><h2>Revenue trend</h2><p>Daily totals from the last 7 days</p></div><span class="panel-total" id="weekRevenue">PHP 0</span></div><div class="chart" id="revenueChart" aria-label="Revenue for the last seven days"></div></section>
        <section class="panel dashboard-recent-panel"><div class="panel-heading"><div><p class="eyebrow">LATEST ACTIVITY</p><h2>Recent order</h2><p>The newest order in your store</p></div><button class="text-button" data-open-view="orders">All orders</button></div><div id="recentOrder" class="recent-order"></div></section>
      </section>
      <section class="view" id="view-orders" aria-labelledby="ordersTitle">
        <div class="page-heading"><div><p class="eyebrow">FULFILLMENT</p><h1 id="ordersTitle">Ordering Management</h1><p>Track and update customer orders.</p></div></div>
        <div class="filter-row" role="group" aria-label="Filter orders"><button class="filter-chip active" data-order-filter="All">All <span id="countAll">0</span></button><button class="filter-chip" data-order-filter="Pending">Pending <span id="countPending">0</span></button><button class="filter-chip" data-order-filter="Preparing">Preparing <span id="countPreparing">0</span></button><button class="filter-chip" data-order-filter="Ready">Ready <span id="countReady">0</span></button><button class="filter-chip" data-order-filter="Completed">Completed <span id="countCompleted">0</span></button></div>
        <div id="ordersList" class="stack-list"></div>
      </section>
      <section class="view" id="view-products" aria-labelledby="productsTitle">
        <div class="page-heading"><div><p class="eyebrow">STORE CATALOG</p><h1 id="productsTitle">Product Management</h1><p>Update the items shown on your milk tea menu.</p></div><button class="primary-button" id="addProductButton"><span>+</span>Add product</button></div><div id="productsList" class="stack-list"></div>
      </section>
      <section class="view" id="view-inventory" aria-labelledby="inventoryTitle">
        <div class="page-heading"><div><p class="eyebrow">STOCK CONTROL</p><h1 id="inventoryTitle">Inventory</h1><p>Keep an eye on ingredients and supplies.</p></div><button class="primary-button" id="addStockButton"><span>+</span>Add stock item</button></div><div id="inventoryList" class="stack-list"></div>
      </section>
      <section class="view" id="view-customers" aria-labelledby="customersTitle">
        <div class="page-heading"><div><p class="eyebrow">CUSTOMER ACCOUNTS</p><h1 id="customersTitle">Customer Management</h1><p>Customer accounts registered in MySQL.</p></div><button class="primary-button" id="addCustomerButton" type="button"><span>+</span>Add customer</button></div><div id="customersList" class="stack-list"></div>
      </section>
      <section class="view" id="view-sales" aria-labelledby="salesTitle">
        <div class="print-report-header">
          <img src="../asset/image/logo-transparent.png" alt="PaTealawa logo" />
          <div><strong>PaTealawa</strong><span>Sales &amp; Report</span></div>
          <p id="printReportDate"></p>
        </div>
        <div class="page-heading"><div><p class="eyebrow">STORE PERFORMANCE</p><h1 id="salesTitle">Sales &amp; Reports</h1><p>Revenue and best-seller insights.</p></div><div class="report-actions"><button type="button" class="primary-button" id="printSalesReportButton">Print report</button></div></div>
        <div class="report-scope"><span>REPORT PERIOD</span><strong>Completed orders only</strong><small>Totals include completed orders only.</small></div>
        <div class="metric-grid sales-metrics"><article class="metric"><strong id="salesRevenue">₱ 0</strong><span>Total revenue</span></article><article class="metric"><strong id="salesOrders">0</strong><span>Orders recorded</span></article><article class="metric"><strong id="averageOrder">₱ 0</strong><span>Average order value</span></article><article class="metric"><strong id="completedOrders">0</strong><span>Completed orders</span></article></div>
        <section class="panel report-panel"><div class="panel-heading"><div><h2>Best sellers</h2><p>Ranked by total units ordered</p></div></div><div class="seller-columns" aria-hidden="true"><span>Product</span><span>Units sold</span></div><div id="bestSellers" class="seller-list"></div></section>
        <section class="panel report-panel purchase-report"><div class="panel-heading"><div><h2>Order details</h2><p>Items purchased and total for each completed order</p></div></div><div id="salesOrderDetails" class="sales-order-details"></div></section>
      </section>
      <section class="view" id="view-trash" aria-labelledby="trashTitle">
        <div class="page-heading"><div><p class="eyebrow">RECOVERY</p><h1 id="trashTitle">Recycle Bin</h1><p>Restore records removed from the admin panel.</p></div></div>
        <div id="trashList" class="stack-list"></div>
      </section>
      <section class="view" id="view-settings" aria-labelledby="settingsTitle">
        <div class="page-heading"><div><p class="eyebrow">STORE PROFILE</p><h1 id="settingsTitle">Settings</h1><p>Your shop information.</p></div></div>
        <form id="settingsForm" class="panel settings-form"><label>Shop name<input name="shopName" value="PaTealawa" required /></label><label>Phone number<input name="phone" value="0912324123" /></label><label>Address<input name="address" value="Del Carmen, San Jose Purok 5" /></label><label>Operating hours<input name="hours" value="8:00 AM - 10:00 PM daily" /></label><label>Announcement shown to customers<textarea name="announcement" rows="3"></textarea></label><button class="primary-button" type="submit">Save settings</button><p id="settingsMessage" class="form-message" role="status"></p></form>
        <section class="panel video-upload-panel" aria-labelledby="videoUploadTitle"><div class="panel-heading"><div><p class="eyebrow">MEDIA STORAGE</p><h2 id="videoUploadTitle">Video uploads</h2><p>Upload videos up to 1 GB.</p></div></div><div class="backup-actions"><input id="videoUploadInput" type="file" accept="video/mp4,video/webm,video/quicktime,video/x-m4v,video/x-matroska,video/x-msvideo" /><button class="primary-button" id="videoUploadButton" type="button">Upload video</button></div><progress id="videoUploadProgress" max="100" value="0" style="width:100%;display:none"></progress><p id="videoUploadMessage" class="form-message" role="status"></p><div id="videoUploadList" class="stack-list"></div></section>
        <section class="panel backup-panel" aria-labelledby="backupTitle"><div class="panel-heading"><div><p class="eyebrow">DATA SAFETY</p><h2 id="backupTitle">Backup and restore</h2><p>Create a portable SQL backup or restore a PaTealawa backup file.</p></div></div><p class="backup-note">Restoring replaces the current database. The system first saves a safety backup and attempts recovery if the import fails. Backups contain customer and administrator data.</p><div class="sql-backup-tools"><button class="primary-button" id="backupSqlDatabaseButton" type="button">Backup Database</button><form id="restoreSqlBackupForm"><label>Select a PaTealawa SQL backup<input id="restoreSqlBackupFile" name="backupFile" type="file" accept=".sql,application/sql" required /></label><button class="secondary-button" type="submit">Restore Database</button></form></div><div class="sql-backup-folder"><strong>Server backup folder</strong><code id="sqlBackupDirectory">Loading...</code><a href="#sqlBackupHistory">Browse backup folder</a></div><div class="backup-history" id="sqlBackupHistory"><h3>Backup History</h3><div class="backup-table-scroll"><table class="backup-table"><thead><tr><th>Filename</th><th>Date and time</th><th>File size</th><th>Status</th><th>Location</th><th>Actions</th></tr></thead><tbody id="sqlBackupHistoryBody"><tr><td colspan="6">Loading backup history...</td></tr></tbody></table></div></div><p id="sqlBackupMessage" class="form-message" role="status" aria-live="polite"></p><details class="backup-json-options"><summary>JSON backup and restore options</summary><p class="backup-note">JSON snapshots are stored in MySQL. Keep SQL downloads or JSON copies outside this database as well.</p><div class="backup-actions"><div class="backup-action-buttons"><button class="primary-button" id="saveDatabaseBackupButton" type="button">Save JSON snapshot to database</button><button class="secondary-button" id="downloadBackupButton" type="button">Download JSON backup</button></div><form id="restoreBackupForm"><label>Choose a JSON backup<input id="restoreBackupFile" name="backup" type="file" accept=".json,application/json" required /></label><button class="secondary-button" type="submit">Restore JSON backup</button></form></div><div class="backup-history"><h3>JSON snapshots saved in database</h3><div id="databaseBackupList" class="stack-list"></div></div><p id="backupMessage" class="form-message" role="status" aria-live="polite"></p></details></section>
      </section>
    </div>
  </main>
  <dialog id="productDialog" class="edit-dialog">
    <form id="productForm">
      <div class="dialog-heading"><div><p class="eyebrow">STORE CATALOG</p><h2 id="productDialogTitle">Add product</h2></div><button class="icon-button" type="button" data-close-dialog aria-label="Close">×</button></div>
      <input type="hidden" name="id" />
      <label>Product code<input name="sku" readonly aria-label="Automatically generated product code" /></label>
      <label>Product name<input name="name" required maxlength="100" /></label>
      <div class="form-columns"><label>Price (₱)<input name="price" type="number" min="0.01" step="0.01" required /></label><label>Menu group<select name="group"><option>Milk Tea</option><option>Fruit Soda</option><option>Burgers</option><option>Combo Snack Menu</option></select></label></div>
      <div class="form-columns"><label>Offer type<select name="type"><option value="regular">Regular offer</option><option value="special">Special offer</option></select></label><label>Menu stock<input name="quantity" type="number" min="0" step="1" required /></label></div>
      <label>Choose an image from the project<select name="image"><option value="milk teas.jpg">Milk tea</option><option value="Milk Tea with Burger, Fries.jpg">Milk tea with burger and fries</option><option value="Blue Lemonade.jpg">Blue lemonade</option><option value="Strawberry.jpg">Strawberry</option><option value="Four Season.jpg">Four season</option><option value="Green Apple.jpg">Green apple</option><option value="Lychee.jpg">Lychee</option><option value="siomai.jpg">Siomai</option><option value="Plain Burger.jpg">Burger</option></select></label>
      <label>Or upload a separate product image<input name="uploadImage" type="file" accept="image/*" /></label>
      <img id="productImagePreview" class="product-image-preview" src="../asset/image/milk%20teas.jpg" alt="Selected product image preview" />
      <p id="productImageMessage" class="form-message" role="status">Upload a product photo; it will be saved with this product and named after the menu item.</p>
      <div class="dialog-actions"><button class="secondary-button" type="button" data-close-dialog>Cancel</button><button class="primary-button" type="submit">Save product</button></div>
    </form>
  </dialog>
  <dialog id="stockDialog" class="edit-dialog"><form id="stockForm"><div class="dialog-heading"><div><p class="eyebrow">STOCK CONTROL</p><h2 id="stockDialogTitle">Add stock item</h2></div><button class="icon-button" type="button" data-close-dialog aria-label="Close">×</button></div><input type="hidden" name="id" /><label>Ingredient or supply<input name="name" required maxlength="100" /></label><div class="form-columns"><label>Quantity<input name="quantity" type="number" min="0" step="0.001" required /></label><label>Unit<input name="unit" placeholder="L, kg, pcs" required maxlength="20" /></label></div><label>Low-stock threshold<input name="threshold" type="number" min="0" step="0.001" required /></label><div class="dialog-actions"><button class="secondary-button" type="button" data-close-dialog>Cancel</button><button class="primary-button" type="submit">Save stock</button></div></form></dialog>
  <dialog id="customerDialog" class="edit-dialog"><form id="customerForm"><div class="dialog-heading"><div><p class="eyebrow">CUSTOMER ACCOUNTS</p><h2 id="customerDialogTitle">Add customer</h2></div><button class="icon-button" type="button" data-close-dialog aria-label="Close">×</button></div><input type="hidden" name="id" /><label>Customer name<input name="name" required maxlength="100" autocomplete="name" /></label><label>Email address<input name="email" type="email" maxlength="255" autocomplete="email" /></label><label>Phone number<input name="phone" type="tel" maxlength="20" autocomplete="tel" /></label><label>Password<input name="password" type="password" minlength="8" autocomplete="new-password" /><small id="customerPasswordHint">At least 8 characters. The password is stored securely as a hash.</small></label><div class="dialog-actions"><button class="secondary-button" type="button" data-close-dialog>Cancel</button><button class="primary-button" type="submit">Save customer</button></div></form></dialog>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
    <script src="../asset/image/js/interactions.js" defer></script>
</body>
</html>
