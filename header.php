<?php
require_once __DIR__ . "/functions.php";
if (!isset($pageTitle)) $pageTitle = "EasyShop";
$projectPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($projectPath === '/') $projectPath = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#090b0a">
<title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | EasyShop</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo htmlspecialchars($projectPath . '/assets/css/style.css'); ?>?v=5">
<script src="<?php echo htmlspecialchars($projectPath . '/assets/js/script.js'); ?>?v=2" defer></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">E</span><span>Easy<span class="brand-accent">Shop</span></span></a>
    <nav aria-label="Main navigation">
        <a href="index.php">Home</a>
        <a href="orders.php">My Orders</a>
        <a href="cart.php">Cart <span class="count"><?php echo cartCount(); ?></span></a>
        <a class="nav-admin" href="admin_login.php">Admin <span aria-hidden="true">↗</span></a>
    </nav>
</header>
