
<?php
session_start();
require_once "functions.php";

$p = findProduct($_GET['id'] ?? 0);

if (!$p) {
    header("Location: index.php");
    exit;
}

$pageTitle = $p['name'];
include "header.php";
?>

<main class="container narrow">

    <a class="back" href="index.php">← Back to shop</a>

    <section class="detail-card">

        <div class="detail-visual">
            <?php echo $p['emoji']; ?>
        </div>

        <div>
            <span class="eyebrow">
                <?php echo htmlspecialchars($p['category']); ?>
            </span>

            <h1>
                <?php echo htmlspecialchars($p['name']); ?>
            </h1>

            <h2 class="detail-price">
                <?php echo money($p['price']); ?>
            </h2>

            <p>
                <?php echo htmlspecialchars($p['description']); ?>
            </p>

            <button
                class="btn add-btn"
                data-id="<?php echo $p['id']; ?>"
            >
                Add to cart
            </button>

            <p id="cartMessage" class="notice"></p>
        </div>

    </section>

</main>

<?php
include "footer.php";
?>
