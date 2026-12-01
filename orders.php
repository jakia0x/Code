
<?php
session_start();
require_once "functions.php";

$orders = getOrders();
$mine = array();

foreach ($orders as $o) {
    if (($o['customer_id'] ?? '') === session_id()) {
        $mine[] = $o;
    }
}

$pageTitle = "My Orders";
include "header.php";
?>

<main class="container narrow">

    <div class="section-head">
        <div>
            <span class="eyebrow">ORDER HISTORY</span>
            <h2>My orders</h2>
        </div>

        <a class="back" href="index.php">Shop more →</a>
    </div>

    <?php if (empty($mine)): ?>

        <div class="empty-panel">
            <div>📦</div>
            <h2>No orders yet</h2>
            <p>Your placed orders will appear here.</p>
            <a class="btn" href="index.php">Explore products</a>
        </div>

    <?php else: ?>

        <?php foreach (array_reverse($mine) as $o): ?>

            <article class="order-card">

                <div class="order-top">
                    <div>
                        <small>ORDER ID</small>

                        <strong>
                            <?php echo htmlspecialchars($o['id']); ?>
                        </strong>

                        <small>
                            <?php echo htmlspecialchars($o['date']); ?>
                        </small>
                    </div>

                    <span class="status <?php echo strtolower($o['status']); ?>">
                        <?php echo htmlspecialchars($o['status']); ?>
                    </span>
                </div>

                <div class="order-items">

                    <?php foreach ($o['items'] as $it): ?>

                        <p>
                            <?php echo htmlspecialchars($it['name']); ?>
                            ×
                            <?php echo (int)$it['qty']; ?>

                            <b>
                                <?php echo money($it['price'] * $it['qty']); ?>
                            </b>
                        </p>

                    <?php endforeach; ?>

                </div>

                <div class="order-bottom">

                    <strong>
                        Total: <?php echo money($o['total']); ?>
                    </strong>

                    <?php if (($o['status'] ?? '') === 'Placed'): ?>

                        <form
                            method="post"
                            action="cancel_order.php"
                            onsubmit="return confirm('Are you sure you want to cancel this order?');"
                        >

                            <input
                                type="hidden"
                                name="order_id"
                                value="<?php echo htmlspecialchars($o['id'], ENT_QUOTES, 'UTF-8'); ?>"
                            >

                            <button type="submit" class="cancel-btn">
                                Cancel order
                            </button>

                        </form>

                    <?php elseif (($o['status'] ?? '') === 'Cancelled'): ?>

                        <span class="muted">This order is cancelled</span>

                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

<?php include "footer.php"; ?>
