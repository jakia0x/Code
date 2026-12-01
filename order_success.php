
<?php
session_start();

$pageTitle = "Order placed";

$orderId = $_SESSION['last_order'] ?? '';

$customerEmailSent = $_SESSION['email_sent'] ?? false;
$adminEmailSent = $_SESSION['admin_email_sent'] ?? false;

// Clear email status after reading.
unset($_SESSION['email_sent']);
unset($_SESSION['admin_email_sent']);

include "header.php";
?>

<main class="container narrow">

    <div class="empty-panel success">

        <div>🎉</div>

        <h1>Order placed successfully!</h1>

        <p>
            Your order ID:
            <strong>
                <?php echo htmlspecialchars($orderId); ?>
            </strong>
        </p>

        <p>
            You can check the order status or cancel it from My Orders.
        </p>

        <div style="margin:20px 0;padding:15px;background:#f5f7f3;border-radius:8px;text-align:left;">

            <h3 style="margin-bottom:12px;">
                Email Notification Status
            </h3>

            <p style="margin-bottom:10px;">

                <strong>Customer Email:</strong>

                <?php if ($customerEmailSent): ?>

                    <span style="color:green;">
                        ✓ Sent successfully
                    </span>

                <?php else: ?>

                    <span style="color:#c0392b;">
                        ✗ Failed to send
                    </span>

                <?php endif; ?>

            </p>

            <p>

                <strong>Admin Email:</strong>

                <?php if ($adminEmailSent): ?>

                    <span style="color:green;">
                        ✓ Sent successfully
                    </span>

                <?php else: ?>

                    <span style="color:#c0392b;">
                        ✗ Failed to send
                    </span>

                <?php endif; ?>

            </p>

        </div>

        <a class="btn" href="orders.php">
            View my orders
        </a>

    </div>

</main>

<?php
include "footer.php";
?>
