<?php
session_start();
require_once __DIR__ . "/../functions.php";
header("Content-Type: application/json");
$id = intval($_POST["id"] ?? 0);
$product = findProduct($id);
if (!$product) {
    echo json_encode(array("success"=>false,"message"=>"Product not found"));
    exit;
}
if (!isset($_SESSION["cart"])) $_SESSION["cart"] = array();
if (!isset($_SESSION["cart"][$id])) $_SESSION["cart"][$id] = 0;
$_SESSION["cart"][$id]++;
echo json_encode(array("success"=>true,"message"=>"Added to cart!","count"=>cartCount()));
?>
