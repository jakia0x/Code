
<?php
session_start();
require_once "functions.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: orders.php");
    exit;
}

$id = trim($_POST['order_id'] ?? '');

if ($id === '') {
    header("Location: orders.php");
    exit;
}

$orders = getOrders();
$products = getProducts();

$orderFound = false;

foreach ($orders as $orderIndex => $order) {

    if (
        (string)($order['id'] ?? '') === (string)$id &&
        (string)($order['customer_id'] ?? '') === (string)session_id() &&
        ($order['status'] ?? '') === 'Placed'
    ) {

        // Restore product stock.
        foreach (($order['items'] ?? array()) as $item) {

            $productId = $item['product_id'] ?? null;
            $quantity = (int)($item['qty'] ?? 0);

            if ($productId === null || $quantity <= 0) {
                continue;
            }

            foreach ($products as $productIndex => $product) {

                if (
                    (string)($product['id'] ?? '') ===
                    (string)$productId
                ) {

                    $products[$productIndex]['stock'] =
                        (int)($product['stock'] ?? 20) + $quantity;

                    break;
                }
            }
        }

        // Update order status.
        $orders[$orderIndex]['status'] = 'Cancelled';

        $orderFound = true;

        break;
    }
}

if ($orderFound) {

    // Save updated products.
    file_put_contents(
        __DIR__ . "/data/products.json",
        json_encode(
            $products,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ),
        LOCK_EX
    );

    // Save updated orders.
    saveOrders($orders);
}

header("Location: orders.php");
exit;
?>
