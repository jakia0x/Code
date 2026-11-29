<?php
session_start();
require_once "functions.php";
if(empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}
$message="";
$total=0;
foreach($_SESSION['cart'] as $id=>$qty) {
    $p=findProduct($id);
    if($p)$total+=$p['price']*$qty;
}
if($_SERVER['REQUEST_METHOD']==='POST') {
    $name=trim($_POST['name']??'');
    $phone=trim($_POST['phone']??'');
    $address=trim($_POST['address']??'');
    if($name===''||$phone===''||$address==='')$message="Please fill in all fields.";
    else {
        $orders=getOrders();
        $orderId="ES".date("ymdHis").rand(10,99);
        $items=array();
        foreach($_SESSION['cart'] as $id=>$qty) {
            $p=findProduct($id);
            if($p)$items[]=array("name"=>$p['name'],"price"=>$p['price'],"qty"=>$qty);
        }
        $orders[]=array("id"=>$orderId,"customer_id"=>session_id(),"name"=>$name,"phone"=>$phone,"address"=>$address,"items"=>$items,"total"=>$total,"status"=>"Placed","date"=>date("d M Y, h:i A"));
        saveOrders($orders);
        $_SESSION['last_order']=$orderId;
        $_SESSION['customer_name']=$name;
        $_SESSION['cart']=array();
        header("Location: order_success.php");
        exit;
    }
}
$pageTitle="Checkout";
include "header.php";
?>
<main
    class="container narrow">
<a
    class="back"
    href="cart.php">← Back to cart</a>
<div
    class="section-head">
<div>
<span
    class="eyebrow">ALMOST THERE</span>
<h2>Checkout</h2>
</div>
</div>
<?php
if($message!=='') {
?>
<p
    class="error">
<?php
echo htmlspecialchars($message);
?>
</p>
<?php
}
?>
<div
    class="checkout-layout">
<form
    class="form-card"
    method="post">
<h3>Delivery information</h3>
<label>Full name<input
    name="name" required>
</label>
<label>Mobile number<input
    name="phone" required>
</label>
<label>Delivery address<textarea
    name="address" rows="4" required>
</textarea>
</label>
<button
    class="btn"
    type="submit">Place order ·
<?php
echo money($total);
?>
</button>
</form>
<aside
    class="summary">
<h3>Order summary</h3>
<?php
foreach($_SESSION['cart'] as $id=>$qty) {
    $p=findProduct($id);
    if($p) {
?>
<p>
<?php
echo htmlspecialchars($p['name']);
?>
×
<?php
echo $qty;
?>
<b>
<?php
echo money($p['price']*$qty);
?>
</b>
</p>
<?php
}
}
?>
<hr>
<div
    class="total">Total <strong>
<?php
echo money($total);
?>
</strong>
</div>
<small>Cash on delivery</small>
</aside>
</div>
</main>
<?php
include "footer.php";
?>
