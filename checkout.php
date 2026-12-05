
<?php
session_start();
require_once "functions.php";

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$message = "";
$total = 0;

// Calculate cart total.
foreach ($_SESSION['cart'] as $id => $qty) {

    $product = findProduct($id);

    if ($product) {
        $total += $product['price'] * $qty;
    }
}

// Process checkout.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $paymentMethod = 'Cash on Delivery';

    if (
        $name === '' ||
        $email === '' ||
        $phone === '' ||
        $address === ''
    ) {

        $message = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } else {

        $products = getProducts();
        $stockProblem = false;

        // Check stock for every cart product.
        foreach ($_SESSION['cart'] as $id => $qty) {

            $found = false;

            foreach ($products as $product) {

                if ((string)$product['id'] === (string)$id) {

                    $found = true;

                    if ((int)($product['stock'] ?? 20) < (int)$qty) {
                        $stockProblem = true;
                    }

                    break;
                }
            }

            if (!$found) {
                $stockProblem = true;
            }
        }

        if ($stockProblem) {

            $message = "Sorry, one or more products do not have enough stock. Please update your cart.";

        } else {

            $orders = getOrders();

            $orderId = "ES" . date("ymdHis") . rand(10, 99);

            $items = array();
            $newTotal = 0;

            // Create order items and decrease stock.
            foreach ($_SESSION['cart'] as $id => $qty) {

                foreach ($products as &$product) {

                    if ((string)$product['id'] === (string)$id) {

                        $items[] = array(
                            "product_id" => $product['id'],
                            "name" => $product['name'],
                            "price" => (float)$product['price'],
                            "cost" => (float)($product['cost'] ?? 0),
                            "qty" => (int)$qty
                        );

                        $product['stock'] =
                            (int)($product['stock'] ?? 20) - (int)$qty;

                        $newTotal +=
                            (float)$product['price'] * (int)$qty;

                        break;
                    }
                }

                unset($product);
            }

            // Save updated stock.
            file_put_contents(
                __DIR__ . "/data/products.json",
                json_encode(
                    $products,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                ),
                LOCK_EX
            );

            // Create order.
            $newOrder = array(
                "id" => $orderId,
                "customer_id" => session_id(),
                "name" => $name,
                "email" => $email,
                "phone" => $phone,
                "address" => $address,
                "items" => $items,
                "total" => $newTotal,
                "status" => "Placed",
                "payment_method" => $paymentMethod,
                "payment_status" => "Pending",
                "email_status" => "Pending",
                "customer_email_status" => "Pending",
                "admin_email_status" => "Pending",
                "date" => date("d M Y, h:i A")
            );

            // Save order first.
            $orders[] = $newOrder;
            saveOrders($orders);

            // Send emails to customer and admin.
            $emailResults = sendOrderEmails($newOrder);

            // Update email statuses.
            $newOrder['customer_email_status'] =
                $emailResults['customer'] ? "Sent" : "Failed";

            $newOrder['admin_email_status'] =
                $emailResults['admin'] ? "Sent" : "Failed";

            if (
                $emailResults['customer'] &&
                $emailResults['admin']
            ) {

                $newOrder['email_status'] = "Sent";

            } elseif (
                $emailResults['customer'] ||
                $emailResults['admin']
            ) {

                $newOrder['email_status'] = "Partial";

            } else {

                $newOrder['email_status'] = "Failed";
            }

            // Save updated email status.
            $orders[count($orders) - 1] = $newOrder;
            saveOrders($orders);

            // Save session information.
            $_SESSION['last_order'] = $orderId;
            $_SESSION['customer_name'] = $name;
            $_SESSION['cart'] = array();

            $_SESSION['email_sent'] = $emailResults['customer'];
            $_SESSION['admin_email_sent'] = $emailResults['admin'];

            header("Location: order_success.php");
            exit;
        }
    }
}

$pageTitle = "Checkout";
include "header.php";
?>

<main class="container narrow">

    <a class="back" href="cart.php">
        ← Back to cart
    </a>

    <div class="section-head">
        <div>
            <span class="eyebrow">ALMOST THERE</span>
            <h2>Checkout</h2>
        </div>
    </div>

    <?php if ($message !== ''): ?>

        <p class="error">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <div class="checkout-layout">

        <!-- DELIVERY INFORMATION -->

        <form class="form-card" method="post">

            <h3>Delivery Information</h3>

            <label>
                Full name
                <input
                    type="text"
                    name="name"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                    required
                >
            </label>

            <label>
                Email address
                <input
                    type="email"
                    name="email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    placeholder="example@gmail.com"
                    required
                >
            </label>

            <label>
                Mobile number
                <input
                    type="text"
                    name="phone"
                    value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                    required
                >
            </label>

            <label>
                Delivery address
                <textarea
                    name="address"
                    rows="4"
                    required
                ><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
            </label>

            <h3>Payment Method</h3>

            <div style="padding:14px;border:1px solid #e5e8e1;border-radius:8px;margin-bottom:18px;">

                <label style="display:flex;align-items:center;gap:10px;margin:0;">

                    <input
                        type="radio"
                        checked
                        disabled
                        style="width:auto;margin:0;"
                    >

                    <span>
                        Cash on Delivery
                        <small style="display:block;color:#777;margin-top:4px;">
                            Pay when your order is delivered.
                        </small>
                    </span>

                </label>

            </div>

            <button class="btn" type="submit">
                Place Order · <?php echo money($total); ?>
            </button>

        </form>

        <!-- ORDER SUMMARY -->

        <aside class="summary">

            <h3>Order Summary</h3>

            <?php foreach ($_SESSION['cart'] as $id => $qty): ?>

                <?php $product = findProduct($id); ?>

                <?php if ($product): ?>

                    <p>

                        <?php echo htmlspecialchars($product['name']); ?>

                        ×

                        <?php echo (int)$qty; ?>

                        <b>
                            <?php echo money($product['price'] * $qty); ?>
                        </b>

                    </p>

                    <small>
                        Available stock:
                        <?php echo (int)($product['stock'] ?? 20); ?>
                    </small>

                <?php endif; ?>

            <?php endforeach; ?>

            <hr>

            <div class="total">

                Total

                <strong>
                    <?php echo money($total); ?>
                </strong>

            </div>

            <small>Payment: Cash on Delivery</small>

        </aside>

    </div>

</main>

<?php include "footer.php"; ?>
