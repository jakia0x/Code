<?php
session_start();
require_once "functions.php";
$products=getProducts();
$pageTitle="Shop";
include "header.php";
?>
<section
    class="hero">
<div>
<span
    class="eyebrow">WELCOME TO EASYSHOP</span>
<h1>Find something<br>
<em>you’ll love.</em>
</h1>
<p>Explore everyday essentials at friendly prices.</p>
<a
    class="btn"
    href="#shop">Explore products ↓</a>
</div>
<div
    class="hero-art">🛍️<span>50+ products</span>
</div>
</section>
<main
    class="container"
    id="shop">
<div
    class="section-head">
<div>
<span
    class="eyebrow">OUR COLLECTION</span>
<h2>Shop all products</h2>
</div>
<p>Pick your favourite items</p>
</div>
<div
    class="filters">
<input
    type="search"
    id="searchInput"
    placeholder="Search products..." aria-label="Search products">
<select
    id="categoryFilter">
<option
    value="all">All categories</option>
<?php
foreach(array_keys(array_column($products,"category","category")) as $cat) {
?>
<option
    value="
<?php
echo htmlspecialchars($cat);
?>
">
<?php
echo htmlspecialchars($cat);
?>
</option>
<?php
}
?>
</select>
</div>
<div
    class="product-grid"
    id="productGrid">
<?php
foreach($products as $p) {
?>
<article
    class="product-card"
    data-name="
<?php
echo htmlspecialchars(strtolower($p['name']));
?>
"
    data-category="
<?php
echo htmlspecialchars($p['category']);
?>
">
<a
    class="product-visual"
    href="details.php?id=
<?php
echo $p['id'];
?>
">
<span>
<?php
echo $p['emoji'];
?>
</span>
<small>
<?php
echo htmlspecialchars($p['category']);
?>
</small>
</a>
<div
    class="product-info">
<h3>
<?php
echo htmlspecialchars($p['name']);
?>
</h3>
<div
    class="product-bottom">
<strong>
<?php
echo money($p['price']);
?>
</strong>
<button
    class="add-btn"
    data-id="
<?php
echo $p['id'];
?>
">+ Add</button>
</div>
<a
    class="details-link"
    href="details.php?id=
<?php
echo $p['id'];
?>
">View details →</a>
</div>
</article>
<?php
}
?>
</div>
<p
    id="noResults"
    class="empty" hidden>No products found. Try another search.</p>
<p
    id="cartMessage"
    class="notice" aria-live="polite">
</p>
</main>
<?php
include "footer.php";
?>
