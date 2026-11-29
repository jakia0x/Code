<?php
require_once __DIR__ . "/functions.php";
if (!isset($pageTitle)) $pageTitle = "EasyShop";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta
    name="viewport" content="width=device-width, initial-scale=1.0">
<title>
<?php
echo htmlspecialchars($pageTitle);
?>
| EasyShop</title>
<?php
$projectPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if ($projectPath === '') {
    $projectPath = '';
}
?>
<link rel="stylesheet" href="<?php echo htmlspecialchars($projectPath . '/assets/css/style.css'); ?>?v=2">
<script src="<?php echo htmlspecialchars($projectPath . '/assets/js/script.js'); ?>?v=2" defer></script>
</head>
<body>
<header
    class="topbar">
<a
    class="brand"
    href="index.php">🛍️ EasyShop</a>
<nav>
<a
    href="index.php">Home</a>
<a
    href="orders.php">My Orders</a>
<a
    href="cart.php">Cart <span
    class="count">
<?php
echo cartCount();
?>
</span>
</a>
<a
    href="admin_login.php">Admin</a>
</nav>
</header>
