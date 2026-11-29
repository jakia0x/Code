<?php
session_start();
$pageTitle="Order placed";
include "header.php";
?>
<main
    class="container narrow">
<div
    class="empty-panel success">
<div>🎉</div>
<h1>Order placed successfully!</h1>
<p>Your order ID: <strong>
<?php
echo htmlspecialchars($_SESSION['last_order']??'');
?>
</strong>
</p>
<p>You can check the order status or cancel it from My Orders.</p>
<a
    class="btn"
    href="orders.php">View my orders</a>
</div>
</main>
<?php
include "footer.php";
?>
