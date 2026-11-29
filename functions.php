<?php
function getProducts() {
    $file = __DIR__ . "/data/products.json";
    return json_decode(file_get_contents($file), true) ?: array();
}
function saveOrders($orders) {
    file_put_contents(__DIR__ . "/data/orders.json", json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function getOrders() {
    $file = __DIR__ . "/data/orders.json";
    return json_decode(file_get_contents($file), true) ?: array();
}
function findProduct($id) {
    foreach (getProducts() as $product) {
        if ($product["id"] == $id) return $product;
    }
    return false;
}
function cartCount() {
    $count = 0;
    if (isset($_SESSION["cart"])) foreach ($_SESSION["cart"] as $qty) $count += $qty;
    return $count;
}
function money($amount) {
    return "৳" . number_format($amount);
}
?>
