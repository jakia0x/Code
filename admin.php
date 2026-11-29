<?php
session_start();
require_once "functions.php";

if (empty($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

$message = "";
$error = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $emoji = trim($_POST['emoji'] ?? '📦');
    $description = trim($_POST['description'] ?? '');

    $categories = array('Electronics', 'Fashion', 'Home & Kitchen', 'Books', 'Sports');

    if ($name === '' || $price <= 0 || !in_array($category, $categories, true)) {
        $error = "Please enter a product name, valid category and price.";
    } else {
        $products = getProducts();
        $newId = 1;

        foreach ($products as $product) {
            if ($product['id'] >= $newId) {
                $newId = $product['id'] + 1;
            }
        }

        $products[] = array(
            'id' => $newId,
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'emoji' => $emoji !== '' ? $emoji : '📦',
            'description' => $description !== '' ? $description : $name . ' from our ' . $category . ' collection.'
        );

        file_put_contents(
            __DIR__ . '/data/products.json',
            json_encode($products, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        $message = "New product added successfully.";
    }
}

$orders = getOrders();
$products = getProducts();
$pageTitle = "Admin panel";
include "header.php";
?>
<main class="container">
    <div class="section-head">
        <div>
            <span class="eyebrow">STORE MANAGEMENT</span>
            <h2>Admin dashboard</h2>
        </div>
        <a class="back" href="admin_logout.php">Log out</a>
    </div>

    <div class="admin-stats">
        <div>
            <strong><?php echo count($products); ?></strong>
            <span>Products</span>
        </div>
        <div>
            <strong><?php echo count($orders); ?></strong>
            <span>Total orders</span>
        </div>
        <div>
            <strong><?php echo count(array_filter($orders, function ($order) {
                return $order['status'] === 'Placed';
            })); ?></strong>
            <span>Active orders</span>
        </div>
    </div>

    <section class="admin-product-form">
        <div class="section-head">
            <div>
                <span class="eyebrow">INVENTORY</span>
                <h3>Add a new product</h3>
            </div>
            <span class="product-total">Manage your store</span>
        </div>

        <?php if ($message !== ''): ?>
            <p class="success-message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="post" class="admin-add-form">
            <div class="admin-form-grid">
                <label>
                    Product name
                    <input type="text" name="name" placeholder="e.g. Wireless Keyboard" required>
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
                    <input type="number" name="price" min="1" step="1" placeholder="1500" required>
                </label>
                <label>
                    Product emoji
                    <input type="text" name="emoji" maxlength="12" placeholder="📦">
                </label>
            </div>
            <label>
                Product description
                <textarea name="description" rows="3" placeholder="Write a short product description..."></textarea>
            </label>
            <button class="btn" type="submit" name="add_product">＋ Add Product</button>
        </form>
    </section>

    <h3>All orders</h3>
    <?php if (!$orders): ?>
        <p class="muted">No orders have been placed yet.</p>
    <?php endif; ?>

    <?php foreach (array_reverse($orders) as $order): ?>
        <article class="order-card">
            <div class="order-top">
                <div>
                    <strong><?php echo htmlspecialchars($order['id']); ?></strong>
                    <small>
                        <?php echo htmlspecialchars($order['name']); ?>
                        · <?php echo htmlspecialchars($order['phone']); ?>
                    </small>
                    <small><?php echo htmlspecialchars($order['address']); ?></small>
                </div>
                <span class="status <?php echo strtolower($order['status']); ?>">
                    <?php echo htmlspecialchars($order['status']); ?>
                </span>
            </div>
            <div class="order-bottom">
                <strong><?php echo money($order['total']); ?></strong>
                <small><?php echo htmlspecialchars($order['date']); ?></small>
            </div>
        </article>
    <?php endforeach; ?>
</main>
<?php include "footer.php"; ?>
