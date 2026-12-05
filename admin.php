
<?php
session_start();
require_once "functions.php";

if (empty($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

$message = "";
$error = "";

// Save products helper.
function saveProductsData($products) {
    file_put_contents(
        __DIR__ . "/data/products.json",
        json_encode($products, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

// Normalize customer information for matching.
function normalizeCustomerValue($value) {

    $value = (string)$value;

    // Remove invisible Unicode characters.
    $value = preg_replace(
        '/[\x{200B}-\x{200D}\x{FEFF}]/u',
        '',
        $value
    );

    // Convert different Unicode spaces into normal spaces.
    $value = preg_replace('/\s+/u', ' ', $value);
    $value = preg_replace('/\x{00A0}/u', ' ', $value);

    // Remove extra spaces.
    $value = trim($value);

    // Convert to lowercase.
    if (function_exists('mb_strtolower')) {
        $value = mb_strtolower($value, 'UTF-8');
    } else {
        $value = strtolower($value);
    }

    return $value;
}

// Normalize phone number.
function normalizeCustomerPhone($phone) {
    return preg_replace('/\D+/', '', (string)$phone);
}

// Add new product.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {

    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $cost = (float)($_POST['cost'] ?? 0);
    $emoji = trim($_POST['emoji'] ?? '📦');
    $description = trim($_POST['description'] ?? '');

    $categories = array(
        'Electronics',
        'Fashion',
        'Home & Kitchen',
        'Books',
        'Sports'
    );

    if (
        $name === '' ||
        $price <= 0 ||
        $cost <= 0 ||
        !in_array($category, $categories, true)
    ) {
        $error = "Please enter valid product information.";
    } else {

        $products = getProducts();
        $newId = 1;

        foreach ($products as $product) {
            if ((int)$product['id'] >= $newId) {
                $newId = (int)$product['id'] + 1;
            }
        }

        $products[] = array(
            'id' => $newId,
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'cost' => $cost,
            'emoji' => $emoji !== '' ? $emoji : '📦',
            'description' => $description !== ''
                ? $description
                : $name . ' from our ' . $category . ' collection.',
            'stock' => 20
        );

        saveProductsData($products);
        $message = "Product added successfully. Initial stock is 20.";
    }
}

// Edit product details and purchase cost.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $name = trim($_POST['edit_name'] ?? '');
    $category = trim($_POST['edit_category'] ?? '');
    $price = (float)($_POST['edit_price'] ?? 0);
    $cost = (float)($_POST['edit_cost'] ?? 0);
    $emoji = trim($_POST['edit_emoji'] ?? '📦');
    $description = trim($_POST['edit_description'] ?? '');
    $allowedCategories = array('Electronics','Fashion','Home & Kitchen','Books','Sports');
    if ($productId <= 0 || $name === '' || $price <= 0 || $cost <= 0 || !in_array($category, $allowedCategories, true)) {
        $error = 'Please enter valid product details. Cost Price must be greater than zero.';
    } else {
        $products = getProducts();
        foreach ($products as &$product) {
            if ((int)$product['id'] === $productId) {
                $product['name'] = $name;
                $product['category'] = $category;
                $product['price'] = $price;
                $product['cost'] = $cost;
                $product['emoji'] = $emoji !== '' ? $emoji : '📦';
                $product['description'] = $description;
                break;
            }
        }
        unset($product);
        saveProductsData($products);
        $message = 'Product details updated successfully.';
    }
}

// Update stock.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {

    $productId = (int)($_POST['product_id'] ?? 0);
    $newStock = max(0, (int)($_POST['stock'] ?? 0));

    $products = getProducts();

    foreach ($products as &$product) {
        if ((int)$product['id'] === $productId) {
            $product['stock'] = $newStock;
            break;
        }
    }
    unset($product);

    saveProductsData($products);

    $message = "Product stock updated successfully.";
}

// Update payment.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {

    $orderId = $_POST['order_id'] ?? '';
    $paymentStatus = $_POST['payment_status'] ?? 'Pending';

    if (!in_array($paymentStatus, array('Pending', 'Paid'), true)) {
        $paymentStatus = 'Pending';
    }

    $orders = getOrders();

    foreach ($orders as &$order) {
        if ((string)($order['id'] ?? '') === (string)$orderId) {
            $order['payment_status'] = $paymentStatus;
            break;
        }
    }
    unset($order);

    saveOrders($orders);

    $message = "Payment status updated successfully.";
}

// Reload data.
$products = getProducts();
$orders = getOrders();

// Add stock field to old products.
$stockChanged = false;

foreach ($products as &$product) {
    if (!isset($product['stock'])) {
        $product['stock'] = 20;
        $stockChanged = true;
    }
    if (!isset($product['cost'])) {
        $product['cost'] = 0;
        $stockChanged = true;
    }
}
unset($product);

if ($stockChanged) {
    saveProductsData($products);
}

// ==================================================
// CUSTOMER REPORT GROUPING
// Match using NAME + PHONE + ADDRESS.
// All three must match to count as the same customer.
// ==================================================

$customers = array();

foreach ($orders as $order) {

    $customerName = normalizeCustomerValue(
        $order['name'] ?? ''
    );

    $customerPhone = normalizeCustomerPhone(
        $order['phone'] ?? ''
    );

    $customerAddress = normalizeCustomerValue(
        $order['address'] ?? ''
    );

    // All three customer details are used for matching.
    $customerKey = 'customer_' . md5(
        $customerName . '|' .
        $customerPhone . '|' .
        $customerAddress
    );

    if (!isset($customers[$customerKey])) {

        $customers[$customerKey] = array(
            'id' => $order['customer_id'] ?? 'N/A',
            'name' => $order['name'] ?? 'Unknown',
            'phone' => $order['phone'] ?? '',
            'address' => $order['address'] ?? '',
            'orders' => 0,
            'spent' => 0,
            'history' => array()
        );
    }

    $customers[$customerKey]['orders']++;

    // Cancelled orders are not included in total spent.
    if (($order['status'] ?? 'Placed') !== 'Cancelled') {
        $customers[$customerKey]['spent'] +=
            (float)($order['total'] ?? 0);
    }

    $customers[$customerKey]['history'][] = $order;
}

// Dashboard calculations.
$totalProducts = count($products);
$totalOrders = count($orders);

// Dashboard customer count uses the same customer grouping.
$totalCustomerCount = count($customers);

$totalStock = 0;
$stockOut = 0;
$totalSales = 0;
$paidAmount = 0;
$pendingAmount = 0;
$cancelledOrders = 0;
$activeOrders = 0;

foreach ($products as $product) {

    $stock = (int)($product['stock'] ?? 0);
    $totalStock += $stock;

    if ($stock === 0) {
        $stockOut++;
    }
}

foreach ($orders as $order) {

    $status = $order['status'] ?? 'Placed';
    $paymentStatus = $order['payment_status'] ?? 'Pending';
    $amount = (float)($order['total'] ?? 0);

    if ($status === 'Cancelled') {
        $cancelledOrders++;
    } else {
        $activeOrders++;
        $totalSales += $amount;

        if ($paymentStatus === 'Paid') {
            $paidAmount += $amount;
        } else {
            $pendingAmount += $amount;
        }
    }
}

// Product sales.
$productSales = array();

foreach ($products as $product) {
    $productSales[$product['id']] = 0;
}

foreach ($orders as $order) {

    if (($order['status'] ?? 'Placed') === 'Cancelled') {
        continue;
    }

    foreach (($order['items'] ?? array()) as $item) {

        $productId = $item['product_id'] ?? null;

        if ($productId !== null && isset($productSales[$productId])) {
            $productSales[$productId] += (int)($item['qty'] ?? 0);
        }
    }
}

// Last six months analytics.
$monthlySales = array();

for ($i = 5; $i >= 0; $i--) {

    $monthKey = date('Y-m', strtotime("-$i months"));
    $monthLabel = date('M Y', strtotime($monthKey . '-01'));

    $monthlySales[$monthKey] = array(
        'label' => $monthLabel,
        'sales' => 0,
        'orders' => 0
    );
}

foreach ($orders as $order) {

    if (($order['status'] ?? 'Placed') === 'Cancelled') {
        continue;
    }

    $timestamp = strtotime($order['date'] ?? '');

    if (!$timestamp) {
        continue;
    }

    $monthKey = date('Y-m', $timestamp);

    if (isset($monthlySales[$monthKey])) {
        $monthlySales[$monthKey]['sales'] +=
            (float)($order['total'] ?? 0);

        $monthlySales[$monthKey]['orders']++;
    }
}

$maxMonthlySales = 0;

foreach ($monthlySales as $month) {
    if ($month['sales'] > $maxMonthlySales) {
        $maxMonthlySales = $month['sales'];
    }
}

$pageTitle = "Admin Dashboard";
include "header.php";
?>

<style>

/* ADMIN LAYOUT */

.admin-layout {
    display: flex;
    gap: 25px;
    align-items: flex-start;
    margin: 25px auto 50px;
    max-width: 1500px;
}

.admin-sidebar {
    width: 225px;
    min-width: 225px;
    background: #fff;
    border: 1px solid #e8eae5;
    border-radius: 12px;
    padding: 18px 12px;
    position: sticky;
    top: 20px;
}

.admin-sidebar-title {
    padding: 8px 12px 18px;
    font-size: 12px;
    font-weight: 700;
    color: #89918a;
    letter-spacing: 1px;
}

.admin-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.admin-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 13px;
    border-radius: 8px;
    color: #58635b;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: 0.2s;
}

.admin-menu a:hover,
.admin-menu a.active {
    background: #eaf2e9;
    color: #315b45;
}

.admin-menu a.active {
    font-weight: 700;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.admin-main {
    flex: 1;
    min-width: 0;
}

.admin-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.admin-top h2 {
    margin: 4px 0;
}

.admin-panel {
    display: none;
}

.admin-panel.active {
    display: block;
}

.admin-panel-heading {
    margin-bottom: 20px;
}

.admin-panel-heading h3 {
    margin: 5px 0;
}

/* STATS */

.admin-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.admin-stat-card {
    background: #fff;
    border: 1px solid #e8eae5;
    border-radius: 11px;
    padding: 20px;
}

.admin-stat-card span {
    display: block;
    color: #7b847c;
    font-size: 13px;
    margin-bottom: 9px;
}

.admin-stat-card strong {
    display: block;
    color: #315b45;
    font-size: 25px;
}

/* TABLES */

.admin-table-wrap {
    width: 100%;
    overflow-x: auto;
    background: #fff;
    border: 1px solid #e8eae5;
    border-radius: 10px;
    margin: 15px 0 25px;
}

.admin-table {
    width: 100%;
    min-width: 680px;
    border-collapse: collapse;
}

.admin-table th,
.admin-table td {
    padding: 13px 14px;
    text-align: left;
    border-bottom: 1px solid #edf0eb;
    font-size: 13px;
    vertical-align: middle;
}

.admin-table th {
    color: #315b45;
    background: #f5f7f2;
    font-size: 12px;
    white-space: nowrap;
}

.admin-table tr:last-child td {
    border-bottom: 0;
}

.admin-table a {
    color: #315b45;
    font-weight: 600;
}

/* FORMS */

.admin-form-card {
    background: #fff;
    border: 1px solid #e8eae5;
    border-radius: 11px;
    padding: 22px;
    margin-top: 22px;
}

.admin-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.admin-form-card label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 14px;
}

.admin-form-card input,
.admin-form-card select,
.admin-form-card textarea {
    display: block;
    width: 100%;
    margin-top: 7px;
    padding: 11px;
    border: 1px solid #dfe4dc;
    border-radius: 7px;
    font: inherit;
    font-size: 13px;
}

.stock-form,
.payment-form {
    display: flex;
    align-items: center;
    gap: 6px;
}

.stock-form input {
    width: 70px;
    padding: 7px;
    border: 1px solid #dfe4dc;
    border-radius: 5px;
}

.stock-form button,
.payment-form button {
    padding: 7px 10px;
    border: 0;
    border-radius: 5px;
    background: #315b45;
    color: white;
    cursor: pointer;
}

.payment-form select {
    padding: 7px;
    border: 1px solid #dfe4dc;
    border-radius: 5px;
}

/* BADGES */

.admin-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #edf4eb;
    color: #315b45;
    font-size: 11px;
    white-space: nowrap;
}

.admin-badge.red {
    background: #fff0ed;
    color: #b33b2e;
}

.admin-badge.orange {
    background: #fff5e6;
    color: #9a641b;
}

/* ANALYTICS */

.analytics-card {
    background: #fff;
    border: 1px solid #e8eae5;
    border-radius: 11px;
    padding: 22px;
    margin: 18px 0;
}

.analytics-row {
    display: grid;
    grid-template-columns: 75px 1fr 100px;
    gap: 12px;
    align-items: center;
    margin: 17px 0;
    font-size: 12px;
}

.analytics-track {
    height: 13px;
    background: #edf1eb;
    border-radius: 20px;
    overflow: hidden;
}

.analytics-fill {
    height: 100%;
    background: #47785a;
    border-radius: 20px;
    min-width: 2px;
}

.analytics-number {
    text-align: right;
    font-weight: 600;
}

/* CUSTOMER REPORT */

.customer-search-box {
    width: 100%;
    max-width: 450px;
    padding: 12px 15px;
    border: 1px solid #dfe4dc;
    border-radius: 8px;
    font-size: 13px;
    margin: 10px 0 18px;
}

.customer-report-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 15px;
}

.customer-list-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 18px 20px;
    background: #fff;
    border: 1px solid #e5eae2;
    border-radius: 11px;
    transition: 0.2s;
}

.customer-list-card:hover {
    border-color: #9bb9a0;
    box-shadow: 0 4px 14px rgba(30, 50, 35, 0.06);
}

.customer-list-info h4 {
    color: #315b45;
    margin: 0 0 7px;
    font-size: 16px;
}

.customer-list-info p {
    color: #7b847c;
    font-size: 12px;
    margin: 4px 0;
}

.customer-list-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.customer-view-btn {
    border: none;
    background: #315b45;
    color: white;
    padding: 10px 16px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
}

.customer-view-btn:hover {
    background: #244735;
}

.customer-detail {
    display: none;
    background: #fff;
    border: 1px solid #e5eae2;
    border-radius: 12px;
    padding: 22px;
    margin-top: 15px;
}

.customer-detail.active {
    display: block;
}

.customer-back-btn {
    background: #edf4eb;
    color: #315b45;
    border: none;
    padding: 10px 15px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
    margin-bottom: 20px;
}

.customer-print-btn {
    background: #315b45;
    color: #fff;
    border: none;
    padding: 10px 15px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
    margin-bottom: 20px;
}

.customer-detail-header {
    padding-bottom: 15px;
    border-bottom: 1px solid #edf0eb;
}

.customer-detail-header h3 {
    color: #315b45;
    margin: 0 0 7px;
}

.customer-report-info {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin: 18px 0;
}

.customer-info-box {
    background: #f6f8f4;
    padding: 15px;
    border-radius: 8px;
    min-width: 0;
}

.customer-info-box span {
    display: block;
    color: #7b847c;
    font-size: 12px;
    margin-bottom: 7px;
}

.customer-info-box strong {
    color: #315b45;
    font-size: 17px;
    overflow-wrap: anywhere;
}

.customer-history-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 15px;
}

.customer-history-item {
    border: 1px solid #e5eae2;
    border-radius: 8px;
    overflow: hidden;
}

.customer-history-item summary {
    cursor: pointer;
    padding: 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    color: #315b45;
    font-size: 13px;
    font-weight: 600;
}

.customer-history-content {
    padding: 15px;
    border-top: 1px solid #e5eae2;
    font-size: 12px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

.customer-history-products {
    padding-left: 20px;
}

.customer-history-status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #edf4eb;
    color: #315b45;
    font-size: 11px;
}

.customer-history-status.cancelled {
    background: #fff0ed;
    color: #b33b2e;
}

/* MESSAGES */

.admin-message {
    padding: 12px 15px;
    background: #edf6eb;
    color: #315b45;
    border-radius: 7px;
    margin-bottom: 18px;
}

.admin-error {
    padding: 12px 15px;
    background: #fff0ed;
    color: #a83225;
    border-radius: 7px;
    margin-bottom: 18px;
}

/* RESPONSIVE */

@media(max-width: 900px) {

    .admin-layout {
        gap: 14px;
    }

    .admin-sidebar {
        width: 190px;
        min-width: 190px;
    }

    .admin-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 650px) {

    .admin-layout {
        display: block;
    }

    .admin-sidebar {
        width: 100%;
        min-width: 0;
        position: static;
        margin-bottom: 20px;
    }

    .admin-menu {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .admin-menu a {
        padding: 10px;
        font-size: 12px;
    }

    .admin-top {
        align-items: flex-start;
    }

    .admin-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .admin-form-grid {
        grid-template-columns: 1fr;
    }

    .customer-list-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .customer-report-info {
        grid-template-columns: 1fr;
    }

    .customer-detail {
        padding: 15px;
    }

    .customer-list-actions {
        width: 100%;
        justify-content: space-between;
    }
}

@media print {

    body * {
        visibility: hidden;
    }

    .customer-detail.active,
    .customer-detail.active * {
        visibility: visible;
    }

    .customer-detail.active {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        border: none;
        padding: 0;
    }

    .customer-back-btn,
    .customer-print-btn {
        display: none !important;
    }
}

</style>

<main class="container">

<div class="admin-layout">

    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <div class="admin-sidebar-title">
            EASYSHOP ADMIN
        </div>

        <nav class="admin-menu">

            <a href="#dashboard" data-panel="dashboard" class="active">
                <span class="menu-icon">▦</span>
                Dashboard
            </a>

            <a href="#products" data-panel="products">
                <span class="menu-icon">▣</span>
                Products
            </a>

            <a href="#orders" data-panel="orders">
                <span class="menu-icon">▤</span>
                Orders
            </a>

            <a href="#customers" data-panel="customers">
                <span class="menu-icon">♙</span>
                Customers
            </a>

            <a href="admin_analytics.php">
                <span class="menu-icon">▥</span>
                Analytics
            </a>

            <a href="#payments" data-panel="payments">
                <span class="menu-icon">৳</span>
                Payments
            </a>

        </nav>

    </aside>

    <!-- MAIN CONTENT -->

    <div class="admin-main">

        <div class="admin-top">

            <div>
                <span class="eyebrow">STORE MANAGEMENT</span>
                <h2>Admin Panel</h2>
            </div>

            <a class="back no-print" href="admin_logout.php">
                Log out
            </a>

        </div>

        <?php if ($message !== ''): ?>
            <p class="admin-message">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="admin-error">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>


        <!-- DASHBOARD -->

        <section id="dashboard" class="admin-panel active">

            <div class="admin-panel-heading">
                <span class="eyebrow">OVERVIEW</span>
                <h3>Dashboard Overview</h3>
            </div>

            <div class="admin-stats">

                <div class="admin-stat-card">
                    <span>Total Products</span>
                    <strong><?php echo $totalProducts; ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Total Orders</span>
                    <strong><?php echo $totalOrders; ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Total Customers</span>
                    <strong><?php echo $totalCustomerCount; ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Available Stock</span>
                    <strong><?php echo $totalStock; ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Stock Out Products</span>
                    <strong><?php echo $stockOut; ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Total Sales</span>
                    <strong><?php echo money($totalSales); ?></strong>
                </div>

            </div>

            <div class="admin-panel-heading">
                <h3>Recent Orders</h3>
            </div>

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach (array_slice(array_reverse($orders), 0, 5) as $order): ?>

                            <tr>
                                <td><?php echo htmlspecialchars($order['id'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($order['name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($order['date'] ?? ''); ?></td>
                                <td><?php echo money($order['total'] ?? 0); ?></td>
                                <td>
                                    <span class="admin-badge">
                                        <?php echo htmlspecialchars($order['status'] ?? 'Placed'); ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="5">No orders available.</td>
                            </tr>
                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- PRODUCTS -->

        <section id="products" class="admin-panel">

            <div class="admin-panel-heading">
                <span class="eyebrow">INVENTORY MANAGEMENT</span>
                <h3>Products</h3>
                <p class="muted">Manage products, prices and stock.</p>
            </div>

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Selling Price</th>
                            <th>Product Cost</th>
                            <th>Profit / Loss per Unit</th>
                            <th>Sold</th>
                            <th>Stock</th>
                            <th>Update</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <?php $stock = (int)($product['stock'] ?? 0); ?>

                            <tr>

                                <td><?php echo (int)$product['id']; ?></td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        ($product['emoji'] ?? '📦') . ' ' . $product['name']
                                    );
                                    ?>
                                </td>

                                <td><?php echo htmlspecialchars($product['category']); ?></td>

                                <td><?php echo money($product['price']); ?></td>
                                <td><?php echo money($product['cost'] ?? 0); ?></td>
                                <td>
                                    <?php $unitMargin = (float)$product['price'] - (float)($product['cost'] ?? 0); ?>
                                    <span class="admin-badge <?php echo $unitMargin < 0 ? 'red' : ''; ?>">
                                        <?php echo ($unitMargin < 0 ? 'Loss ' : 'Profit ') . money(abs($unitMargin)); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo (int)($productSales[$product['id']] ?? 0); ?>
                                </td>

                                <td>
                                    <span class="admin-badge <?php echo $stock === 0 ? 'red' : ''; ?>">
                                        <?php echo $stock; ?>
                                    </span>
                                </td>

                                <td>

                                    <form method="post" class="stock-form">

                                        <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">

                                        <input
                                            type="number"
                                            name="stock"
                                            min="0"
                                            value="<?php echo $stock; ?>"
                                            required
                                        >

                                        <button type="submit" name="update_stock">
                                            Save
                                        </button>

                                    </form>
                                    <details class="product-edit-details">
                                        <summary>Edit</summary>
                                        <form method="post" class="product-edit-form">
                                            <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                            <label>Name<input name="edit_name" value="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
                                            <label>Category<select name="edit_category" required>
                                                <?php foreach (array('Electronics','Fashion','Home & Kitchen','Books','Sports') as $categoryOption): ?>
                                                    <option value="<?php echo htmlspecialchars($categoryOption); ?>" <?php echo ($product['category'] ?? '') === $categoryOption ? 'selected' : ''; ?>><?php echo htmlspecialchars($categoryOption); ?></option>
                                                <?php endforeach; ?>
                                            </select></label>
                                            <label>Selling price (৳)<input type="number" name="edit_price" min="1" step="0.01" value="<?php echo (float)$product['price']; ?>" required></label>
                                            <label>Product cost (৳)<input type="number" name="edit_cost" min="0.01" step="0.01" value="<?php echo (float)($product['cost'] ?? 0); ?>" required></label>
                                            <label>Emoji<input name="edit_emoji" value="<?php echo htmlspecialchars($product['emoji'] ?? '📦', ENT_QUOTES, 'UTF-8'); ?>"></label>
                                            <label>Description<textarea name="edit_description" rows="2"><?php echo htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></label>
                                            <button type="submit" name="edit_product">Save changes</button>
                                        </form>
                                    </details>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- ADD PRODUCT -->

            <div class="admin-form-card">

                <h3>Add New Product</h3>
                <p class="muted">New products will start with 20 items in stock.</p>

                <form method="post">

                    <div class="admin-form-grid">

                        <label>
                            Product Name
                            <input type="text" name="name" required>
                        </label>

                        <label>
                            Category
                            <select name="category" required>
                                <option value="">Choose category</option>
                                <option>Electronics</option>
                                <option>Fashion</option>
                                <option>Home &amp; Kitchen</option>
                                <option>Books</option>
                                <option>Sports</option>
                            </select>
                        </label>

                        <label>
                            Price (৳)
                            <input type="number" name="price" min="1" required>
                        </label>

                        <label>
                            Product Cost (৳)
                            <input type="number" name="cost" min="0.01" step="0.01" required>
                        </label>

                        <label>
                            Product Emoji
                            <input type="text" name="emoji" placeholder="📦">
                        </label>

                    </div>

                    <label>
                        Description
                        <textarea name="description" rows="3"></textarea>
                    </label>

                    <button class="btn" type="submit" name="add_product">
                        + Add Product
                    </button>

                </form>

            </div>

            <div class="admin-form-card">
                <h3>Product Reviews</h3>
                <p class="muted">
                    Customer review submission and review management
                    will be added as a separate feature.
                </p>
            </div>

        </section>


        <!-- ORDERS -->

        <section id="orders" class="admin-panel">

            <div class="admin-panel-heading">
                <span class="eyebrow">ORDER MANAGEMENT</span>
                <h3>All Orders</h3>
            </div>

            <?php if (empty($orders)): ?>

                <p class="muted">No orders have been placed yet.</p>

            <?php else: ?>

                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Phone</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Invoice</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach (array_reverse($orders) as $order): ?>

                                <tr>

                                    <td><?php echo htmlspecialchars($order['id'] ?? ''); ?></td>

                                    <td><?php echo htmlspecialchars($order['name'] ?? ''); ?></td>

                                    <td><?php echo htmlspecialchars($order['phone'] ?? ''); ?></td>

                                    <td><?php echo htmlspecialchars($order['date'] ?? ''); ?></td>

                                    <td><?php echo money($order['total'] ?? 0); ?></td>

                                    <td>
                                        <span class="admin-badge <?php echo ($order['status'] ?? '') === 'Cancelled' ? 'red' : ''; ?>">
                                            <?php echo htmlspecialchars($order['status'] ?? 'Placed'); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            href="invoice.php?id=<?php echo urlencode($order['id'] ?? ''); ?>"
                                            target="_blank"
                                        >
                                            View Invoice
                                        </a>
                                    </td>

                                </tr>

                                <tr>
                                    <td colspan="7">

                                        <details>
                                            <summary>View order items and address</summary>

                                            <p>
                                                <strong>Address:</strong>
                                                <?php echo htmlspecialchars($order['address'] ?? ''); ?>
                                            </p>

                                            <?php foreach (($order['items'] ?? array()) as $item): ?>

                                                <p>
                                                    <?php echo htmlspecialchars($item['name'] ?? 'Product'); ?>
                                                    ×
                                                    <?php echo (int)($item['qty'] ?? 0); ?>
                                                    —
                                                    <?php echo money(($item['price'] ?? 0) * ($item['qty'] ?? 0)); ?>
                                                </p>

                                            <?php endforeach; ?>

                                        </details>

                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- CUSTOMERS -->

        <section id="customers" class="admin-panel">

            <div class="admin-panel-heading">
                <span class="eyebrow">CUSTOMER MANAGEMENT</span>
                <h3>Customer Report</h3>
                <p class="muted">
                    Search a customer and select View Report to see their details.
                </p>
                <p class="muted">
                    Customers are matched using name, phone number and address.
                </p>
            </div>

            <?php if (empty($customers)): ?>

                <p class="muted">No customer records available.</p>

            <?php else: ?>

                <!-- CUSTOMER LIST -->

                <div id="customerList">

                    <input
                        type="text"
                        id="customerSearch"
                        class="customer-search-box"
                        placeholder="Search customer by name, phone or address..."
                        oninput="searchCustomers()"
                    >

                    <div class="customer-report-list">

                        <?php foreach ($customers as $key => $customer): ?>

                            <div
                                class="customer-list-card"
                                data-search="<?php
                                    echo htmlspecialchars(
                                        strtolower(
                                            $customer['name'] . ' ' .
                                            $customer['phone'] . ' ' .
                                            $customer['address']
                                        ),
                                        ENT_QUOTES
                                    );
                                ?>"
                            >

                                <div class="customer-list-info">

                                    <h4>
                                        <?php echo htmlspecialchars($customer['name']); ?>
                                    </h4>

                                    <p>
                                        Customer ID:
                                        <?php echo htmlspecialchars((string)$customer['id']); ?>
                                    </p>

                                    <p>
                                        Phone:
                                        <?php echo htmlspecialchars($customer['phone']); ?>
                                    </p>

                                    <p>
                                        Address:
                                        <?php echo htmlspecialchars($customer['address']); ?>
                                    </p>

                                    <p>
                                        Total Orders:
                                        <?php echo (int)$customer['orders']; ?>
                                    </p>

                                </div>

                                <div class="customer-list-actions">

                                    <span class="admin-badge">
                                        <?php echo (int)$customer['orders']; ?> Orders
                                    </span>

                                    <button
                                        type="button"
                                        class="customer-view-btn"
                                        onclick="viewCustomer(<?php echo htmlspecialchars(json_encode((string)$key), ENT_QUOTES); ?>)"
                                    >
                                        View Report
                                    </button>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <p id="noCustomerFound" class="muted" style="display:none;">
                        No matching customer found.
                    </p>

                </div>

                <!-- INDIVIDUAL CUSTOMER REPORTS -->

                <?php foreach ($customers as $key => $customer): ?>

                    <div
                        class="customer-detail"
                        id="customer-<?php echo htmlspecialchars($key, ENT_QUOTES); ?>"
                    >

                        <button
                            type="button"
                            class="customer-back-btn"
                            onclick="backToCustomers()"
                        >
                            ← Back to Customers
                        </button>

                        <button
                            type="button"
                            class="customer-print-btn"
                            onclick="window.print()"
                        >
                            Print Report
                        </button>

                        <div class="customer-detail-header">

                            <h3>
                                <?php echo htmlspecialchars($customer['name']); ?>
                            </h3>

                            <p class="muted">
                                Customer ID:
                                <?php echo htmlspecialchars((string)$customer['id']); ?>
                            </p>

                            <p class="muted">
                                Phone:
                                <?php echo htmlspecialchars($customer['phone']); ?>
                            </p>

                            <p class="muted">
                                Address:
                                <?php echo htmlspecialchars($customer['address']); ?>
                            </p>

                        </div>

                        <div class="customer-report-info">

                            <div class="customer-info-box">
                                <span>Total Orders</span>
                                <strong>
                                    <?php echo (int)$customer['orders']; ?>
                                </strong>
                            </div>

                            <div class="customer-info-box">
                                <span>Total Spent</span>
                                <strong>
                                    <?php echo money($customer['spent']); ?>
                                </strong>
                            </div>

                            <div class="customer-info-box">
                                <span>Customer Phone</span>
                                <strong>
                                    <?php echo htmlspecialchars($customer['phone']); ?>
                                </strong>
                            </div>

                        </div>

                        <h4>Order History</h4>

                        <div class="customer-history-list">

                            <?php foreach (array_reverse($customer['history']) as $history): ?>

                                <?php
                                $historyStatus = $history['status'] ?? 'Placed';
                                ?>

                                <details class="customer-history-item">

                                    <summary>

                                        <span>
                                            Order #<?php echo htmlspecialchars($history['id'] ?? ''); ?>
                                        </span>

                                        <span class="customer-history-status <?php echo $historyStatus === 'Cancelled' ? 'cancelled' : ''; ?>">
                                            <?php echo htmlspecialchars($historyStatus); ?>
                                        </span>

                                    </summary>

                                    <div class="customer-history-content">

                                        <p>
                                            <strong>Order Date:</strong>
                                            <?php echo htmlspecialchars($history['date'] ?? ''); ?>
                                        </p>

                                        <p><strong>Products:</strong></p>

                                        <ul class="customer-history-products">

                                            <?php foreach (($history['items'] ?? array()) as $item): ?>

                                                <li>

                                                    <?php echo htmlspecialchars($item['name'] ?? 'Product'); ?>

                                                    ×

                                                    <?php echo (int)($item['qty'] ?? 0); ?>

                                                    —

                                                    <?php
                                                    echo money(
                                                        (float)($item['price'] ?? 0) *
                                                        (int)($item['qty'] ?? 0)
                                                    );
                                                    ?>

                                                </li>

                                            <?php endforeach; ?>

                                        </ul>

                                        <p>
                                            <strong>Order Total:</strong>
                                            <?php echo money($history['total'] ?? 0); ?>
                                        </p>

                                        <p>
                                            <strong>Payment Method:</strong>
                                            <?php echo htmlspecialchars($history['payment_method'] ?? 'Cash on Delivery'); ?>
                                        </p>

                                        <p>
                                            <strong>Payment Status:</strong>
                                            <?php echo htmlspecialchars($history['payment_status'] ?? 'Pending'); ?>
                                        </p>

                                        <p>
                                            <strong>Delivery Address:</strong>
                                            <?php echo htmlspecialchars($history['address'] ?? 'Not available'); ?>
                                        </p>

                                    </div>

                                </details>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>


        <!-- ANALYTICS -->
        <section id="analytics" class="admin-panel">
            <div class="admin-panel-heading">
                <span class="eyebrow">BUSINESS PERFORMANCE</span>
                <h3>Analytics & Reports</h3>
                <p class="muted">Open the dedicated monthly profit and loss dashboard.</p>
            </div>
            <div class="admin-form-card">
                <h3>Monthly business report</h3>
                <p class="muted">Review revenue, product costs, profit, loss, daily trends and product performance.</p>
                <a class="btn" href="admin_analytics.php">Open Analytics Dashboard →</a>
            </div>
        </section>


        <!-- PAYMENTS -->

        <section id="payments" class="admin-panel">

            <div class="admin-panel-heading">
                <span class="eyebrow">PAYMENT MANAGEMENT</span>
                <h3>Payments</h3>
                <p class="muted">View order payments and update payment status.</p>
            </div>

            <div class="admin-stats">

                <div class="admin-stat-card">
                    <span>Paid Amount</span>
                    <strong><?php echo money($paidAmount); ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Pending Amount</span>
                    <strong><?php echo money($pendingAmount); ?></strong>
                </div>

                <div class="admin-stat-card">
                    <span>Total Sales</span>
                    <strong><?php echo money($totalSales); ?></strong>
                </div>

            </div>

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Payment Method</th>
                            <th>Amount</th>
                            <th>Payment Status</th>
                            <th>Update Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach (array_reverse($orders) as $order): ?>

                            <?php
                            $paymentStatus = $order['payment_status'] ?? 'Pending';
                            $paymentMethod = $order['payment_method'] ?? 'Cash on Delivery';
                            ?>

                            <tr>

                                <td><?php echo htmlspecialchars($order['id'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($order['name'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($paymentMethod); ?></td>

                                <td><?php echo money($order['total'] ?? 0); ?></td>

                                <td>
                                    <span class="admin-badge <?php echo $paymentStatus === 'Paid' ? '' : 'orange'; ?>">
                                        <?php echo htmlspecialchars($paymentStatus); ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if (($order['status'] ?? '') !== 'Cancelled'): ?>

                                        <form method="post" class="payment-form">

                                            <input
                                                type="hidden"
                                                name="order_id"
                                                value="<?php echo htmlspecialchars($order['id'] ?? ''); ?>"
                                            >

                                            <select name="payment_status">

                                                <option
                                                    value="Pending"
                                                    <?php echo $paymentStatus === 'Pending' ? 'selected' : ''; ?>
                                                >
                                                    Pending
                                                </option>

                                                <option
                                                    value="Paid"
                                                    <?php echo $paymentStatus === 'Paid' ? 'selected' : ''; ?>
                                                >
                                                    Paid
                                                </option>

                                            </select>

                                            <button type="submit" name="update_payment">
                                                Save
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="admin-badge red">Cancelled Order</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($orders)): ?>

                            <tr>
                                <td colspan="6">No payment records available.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p class="muted">
                Note: Current checkout payment method is Cash on Delivery.
                Payment status is updated manually by the admin.
            </p>

        </section>

    </div>

</div>

</main>

<script>

// ADMIN MENU NAVIGATION

document.addEventListener("DOMContentLoaded", function () {

    const menuLinks = document.querySelectorAll(".admin-menu a");
    const panels = document.querySelectorAll(".admin-panel");

    function showPanel(panelId) {

        let found = false;

        panels.forEach(function (panel) {

            if (panel.id === panelId) {
                panel.classList.add("active");
                found = true;
            } else {
                panel.classList.remove("active");
            }

        });

        menuLinks.forEach(function (link) {

            if (link.dataset.panel === panelId) {
                link.classList.add("active");
            } else {
                link.classList.remove("active");
            }

        });

        if (!found) {
            showPanel("dashboard");
        }
    }

    menuLinks.forEach(function (link) {

        link.addEventListener("click", function (event) {

            const panelId = this.dataset.panel;
            if (!panelId) return;
            event.preventDefault();
            showPanel(panelId);
            history.replaceState(null, "", "#" + panelId);

        });

    });

    const initialPanel = window.location.hash.replace("#", "");

    if (initialPanel) {
        showPanel(initialPanel);
    }

});


// VIEW ONE CUSTOMER REPORT

function viewCustomer(customerKey) {

    const customerList = document.getElementById("customerList");

    if (customerList) {
        customerList.style.display = "none";
    }

    document.querySelectorAll(".customer-detail").forEach(function(detail) {
        detail.classList.remove("active");
    });

    const selectedCustomer = document.getElementById("customer-" + customerKey);

    if (selectedCustomer) {
        selectedCustomer.classList.add("active");

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    }

}


// BACK TO CUSTOMER LIST

function backToCustomers() {

    document.querySelectorAll(".customer-detail").forEach(function(detail) {
        detail.classList.remove("active");
    });

    const customerList = document.getElementById("customerList");

    if (customerList) {
        customerList.style.display = "block";
    }

}


// SEARCH CUSTOMER

function searchCustomers() {

    const searchInput = document.getElementById("customerSearch");
    const searchValue = searchInput.value.toLowerCase().trim();

    const customerCards = document.querySelectorAll(".customer-list-card");

    let visibleCount = 0;

    customerCards.forEach(function(card) {

        const customerData = card.dataset.search || "";

        if (customerData.includes(searchValue)) {
            card.style.display = "flex";
            visibleCount++;
        } else {
            card.style.display = "none";
        }

    });

    const noCustomerFound = document.getElementById("noCustomerFound");

    if (noCustomerFound) {
        noCustomerFound.style.display =
            visibleCount === 0 ? "block" : "none";
    }

}

</script>

<?php include "footer.php"; ?>
