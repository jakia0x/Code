
<?php

function getProducts() {
    $file = __DIR__ . "/data/products.json";
    return json_decode(file_get_contents($file), true) ?: array();
}

function saveOrders($orders) {
    file_put_contents(
        __DIR__ . "/data/orders.json",
        json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

function getOrders() {
    $file = __DIR__ . "/data/orders.json";
    return json_decode(file_get_contents($file), true) ?: array();
}

function findProduct($id) {
    foreach (getProducts() as $product) {
        if ($product["id"] == $id) {
            return $product;
        }
    }

    return false;
}

function cartCount() {
    $count = 0;

    if (isset($_SESSION["cart"])) {
        foreach ($_SESSION["cart"] as $qty) {
            $count += $qty;
        }
    }

    return $count;
}

function money($amount) {
    return "৳" . number_format($amount);
}


/* SEND ORDER EMAILS TO CUSTOMER AND ADMIN */

function sendOrderEmails($order) {

    $autoload = __DIR__ . "/vendor/autoload.php";
    $configFile = __DIR__ . "/config/mail.php";

    $result = array(
        "customer" => false,
        "admin" => false
    );

    if (!file_exists($autoload) || !file_exists($configFile)) {
        error_log("EasyShop: PHPMailer or mail configuration not found.");
        return $result;
    }

    require_once $autoload;

    $mailConfig = require $configFile;

    $itemRows = "";

    foreach ($order['items'] as $item) {

        $itemName = htmlspecialchars(
            $item['name'],
            ENT_QUOTES,
            'UTF-8'
        );

        $quantity = (int)$item['qty'];

        $price = number_format(
            $item['price'] * $quantity
        );

        $itemRows .= "
            <tr>
                <td style='padding:10px;border-bottom:1px solid #eee;'>
                    {$itemName}
                </td>

                <td style='padding:10px;border-bottom:1px solid #eee;'>
                    {$quantity}
                </td>

                <td style='padding:10px;border-bottom:1px solid #eee;'>
                    ৳{$price}
                </td>
            </tr>
        ";
    }

    $customerName = htmlspecialchars(
        $order['name'],
        ENT_QUOTES,
        'UTF-8'
    );

    $orderId = htmlspecialchars(
        $order['id'],
        ENT_QUOTES,
        'UTF-8'
    );

    $customerEmail = $order['email'];

    $phone = htmlspecialchars(
        $order['phone'],
        ENT_QUOTES,
        'UTF-8'
    );

    $address = nl2br(htmlspecialchars(
        $order['address'],
        ENT_QUOTES,
        'UTF-8'
    ));

    $total = number_format($order['total']);

    $commonContent = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #eee;padding:25px;'>

            <h2 style='color:#315b45;'>EasyShop</h2>

            <p><strong>Order ID:</strong> {$orderId}</p>

            <table style='width:100%;border-collapse:collapse;text-align:left;'>

                <thead>
                    <tr style='background:#f2f6f1;'>
                        <th style='padding:10px;'>Product</th>
                        <th style='padding:10px;'>Qty</th>
                        <th style='padding:10px;'>Price</th>
                    </tr>
                </thead>

                <tbody>
                    {$itemRows}
                </tbody>

            </table>

            <h3 style='color:#315b45;'>
                Total: ৳{$total}
            </h3>

            <p>Payment Method: Cash on Delivery</p>
            <p>Order Date: " . htmlspecialchars($order['date'], ENT_QUOTES, 'UTF-8') . "</p>

        </div>
    ";

    /*
       1. CUSTOMER EMAIL
    */

    try {

        $customerMail = new PHPMailer\PHPMailer\PHPMailer(true);

        $customerMail->isSMTP();
        $customerMail->Host = $mailConfig['host'];
        $customerMail->SMTPAuth = true;
        $customerMail->Username = $mailConfig['username'];
        $customerMail->Password = $mailConfig['password'];
        $customerMail->SMTPSecure = $mailConfig['encryption'];
        $customerMail->Port = $mailConfig['port'];

        $customerMail->setFrom(
            $mailConfig['from_email'],
            $mailConfig['from_name']
        );

        $customerMail->addAddress(
            $customerEmail,
            $order['name']
        );

        $customerMail->isHTML(true);
        $customerMail->CharSet = 'UTF-8';

        $customerMail->Subject =
            "EasyShop Order Confirmation - " . $order['id'];

        $customerMail->Body = "
            <h3>Hello {$customerName}!</h3>

            <p>Thank you for shopping with EasyShop.</p>

            <p>Your order has been placed successfully.</p>

            {$commonContent}

            <p>We will contact you regarding your delivery.</p>

            <p>Thank you for shopping with EasyShop!</p>
        ";

        $customerMail->AltBody =
            "Your EasyShop order has been placed successfully. Order ID: " .
            $order['id'] .
            ". Total: " .
            money($order['total']);

        $customerMail->send();

        $result['customer'] = true;

    } catch (Exception $e) {

        error_log(
            "EasyShop Customer Email Error: " . $e->getMessage()
        );
    }


    /*
       2. ADMIN EMAIL NOTIFICATION
    */

    try {

        $adminEmail = $mailConfig['admin_email'];

        $adminMail = new PHPMailer\PHPMailer\PHPMailer(true);

        $adminMail->isSMTP();
        $adminMail->Host = $mailConfig['host'];
        $adminMail->SMTPAuth = true;
        $adminMail->Username = $mailConfig['username'];
        $adminMail->Password = $mailConfig['password'];
        $adminMail->SMTPSecure = $mailConfig['encryption'];
        $adminMail->Port = $mailConfig['port'];

        $adminMail->setFrom(
            $mailConfig['from_email'],
            $mailConfig['from_name']
        );

        $adminMail->addAddress($adminEmail);

        $adminMail->isHTML(true);
        $adminMail->CharSet = 'UTF-8';

        $adminMail->Subject =
            "New Order Received - EasyShop - " . $order['id'];

        $adminMail->Body = "
            <h2 style='color:#315b45;'>New Order Received!</h2>

            <p>A new customer has placed an order on EasyShop.</p>

            <h3>Customer Information</h3>

            <p><strong>Name:</strong> {$customerName}</p>
            <p><strong>Email:</strong> " . htmlspecialchars($customerEmail, ENT_QUOTES, 'UTF-8') . "</p>
            <p><strong>Phone:</strong> {$phone}</p>
            <p><strong>Address:</strong> {$address}</p>

            {$commonContent}

            <p>Please check your EasyShop Admin Panel for order management.</p>
        ";

        $adminMail->AltBody =
            "New EasyShop Order Received. Order ID: " .
            $order['id'] .
            ". Customer: " .
            $order['name'] .
            ". Total: " .
            money($order['total']);

        $adminMail->send();

        $result['admin'] = true;

    } catch (Exception $e) {

        error_log(
            "EasyShop Admin Email Error: " . $e->getMessage()
        );
    }

    return $result;
}

?>
