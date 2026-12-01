<?php
session_start();
require_once "functions.php";

$orderId = $_GET['id'] ?? ($_SESSION['last_order'] ?? '');

$order = null;
$isAdmin = !empty($_SESSION['admin']);

foreach (getOrders() as $savedOrder) {

    if (($savedOrder['id'] ?? '') === $orderId) {

        if (
            $isAdmin ||
            ($savedOrder['customer_id'] ?? '') === session_id()
        ) {
            $order = $savedOrder;
        }

        break;
    }
}

if (!$order) {
    http_response_code(404);
    echo "Invoice not found.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Invoice <?php echo htmlspecialchars($order['id']); ?> - EasyShop
    </title>

    <style>

        body {
            font-family: Arial, sans-serif;
            color: #222;
            background: #f5f6f2;
            margin: 0;
            padding: 30px;
        }

        .invoice {
            max-width: 760px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border: 1px solid #e5e7e1;
        }

        .top {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            border-bottom: 2px solid #315b45;
            padding-bottom: 20px;
        }

        .brand {
            font-size: 26px;
            font-weight: bold;
            color: #315b45;
        }

        .muted {
            color: #777;
            font-size: 13px;
        }

        .details {
            margin: 25px 0;
            line-height: 1.8;
        }

        .items {
            width: 100%;
            border-collapse: collapse;
        }

        .items th,
        .items td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .items th {
            background: #edf2e9;
        }

        .total {
            text-align: right;
            font-size: 20px;
            font-weight: bold;
            margin-top: 25px;
        }

        .actions {
            text-align: center;
            margin: 20px;
        }

        .actions button {
            background: #315b45;
            color: white;
            border: 0;
            padding: 12px 22px;
            border-radius: 6px;
            cursor: pointer;
        }

        @media print {

            body {
                background: white;
                padding: 0;
            }

            .invoice {
                border: 0;
                padding: 15px;
            }

            .actions {
                display: none;
            }
        }

    </style>

</head>

<body>

    <div class="actions">

        <button onclick="window.print()">
            Print / Save as PDF
        </button>

    </div>

    <div class="invoice">

        <div class="top">

            <div>

                <div class="brand">
                    EasyShop
                </div>

                <p class="muted">
                    Order Invoice
                </p>

            </div>

            <div>

                <strong>Invoice</strong>

                <br>

                <?php echo htmlspecialchars($order['id']); ?>

                <br>

                <span class="muted">
                    <?php echo htmlspecialchars($order['date'] ?? ''); ?>
                </span>

            </div>

        </div>

        <!-- CUSTOMER DETAILS -->

        <div class="details">

            <strong>Customer:</strong>
            <?php echo htmlspecialchars($order['name']); ?>

            <br>

            <strong>Phone:</strong>
            <?php echo htmlspecialchars($order['phone']); ?>

            <br>

            <strong>Delivery Address:</strong>
            <?php echo htmlspecialchars($order['address']); ?>

            <br>

            <strong>Order Status:</strong>
            <?php echo htmlspecialchars($order['status']); ?>

        </div>

        <!-- ORDER ITEMS -->

        <table class="items">

            <thead>

                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach (($order['items'] ?? array()) as $item): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($item['name']); ?>
                        </td>

                        <td>
                            <?php echo money($item['price']); ?>
                        </td>

                        <td>
                            <?php echo (int)$item['qty']; ?>
                        </td>

                        <td>
                            <?php
                            echo money($item['price'] * $item['qty']);
                            ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <!-- TOTAL -->

        <div class="total">

            Total:
            <?php echo money($order['total']); ?>

        </div>

        <p class="muted" style="margin-top:40px;text-align:center">

            Thank you for shopping with EasyShop!

        </p>

    </div>

</body>

</html>