<?php
session_start();
require_once "functions.php";
if(!isset($_SESSION['cart'])) $_SESSION['cart']=array();
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_cart'])) {
    foreach($_POST['qty'] as $id=>$qty) {
        $qty=intval($qty);
        if($qty<=0) unset($_SESSION['cart'][$id]);
        else $_SESSION['cart'][$id]=min($qty,99);
    }
    header("Location: cart.php");
    exit;
}
if(isset($_GET['remove'])) {
    unset($_SESSION['cart'][intval($_GET['remove'])]);
    header("Location: cart.php");
    exit;
}
$total=0;
$pageTitle="Your Cart";
include "header.php";
?>
<main
    class="container narrow">
<div
    class="section-head">
<div>
<span
    class="eyebrow">YOUR BAG</span>
<h2>Shopping cart</h2>
</div>
<a
    class="back"
    href="index.php">Continue shopping →</a>
</div>
<?php
if(empty($_SESSION['cart'])) {
?>
<div
    class="empty-panel">
<div>🛒</div>
<h2>Your cart is empty</h2>
<p>Looks like you haven't added anything yet.</p>
<a
    class="btn"
    href="index.php">Start shopping</a>
</div>
<?php
}
else {
?>
<form
    method="post">
<div
    class="cart-list">
<?php
foreach($_SESSION['cart'] as $id=>$qty) {
    $p=findProduct($id);
    if(!$p)continue;
    $sub=$p['price']*$qty;
    $total+=$sub;
?>
<div
    class="cart-row">
<div
    class="cart-emoji">
<?php
echo $p['emoji'];
?>
</div>
<div
    class="cart-name">
<strong>
<?php
echo htmlspecialchars($p['name']);
?>
</strong>
<small>
<?php
echo money($p['price']);
?>
each</small>
</div>
<input
    class="qty"
    type="number" min="0" max="99"
    name="qty[
<?php
echo $id;
?>
]"
    value="
<?php
echo $qty;
?>
">
<strong>
<?php
echo money($sub);
?>
</strong>
<a
    class="remove"
    href="cart.php?remove=
<?php
echo $id;
?>
">Remove</a>
</div>
<?php
}
?>
</div>
<div
    class="cart-actions">
<button
    class="btn secondary"
    name="update_cart">Update cart</button>
<div
    class="total">Total <strong>
<?php
echo money($total);
?>
</strong>
</div>
</div>
<div
    class="checkout-row">
<a
    class="btn"
    href="checkout.php">Proceed to checkout →</a>
</div>
</form>
<?php
}
?>
</main>
<?php
include "footer.php";
?>
