
<?php

function getProducts() {
    $file = __DIR__ . "/data/products.json";
    if (!is_file($file) || !is_readable($file)) return array();
    $json = file_get_contents($file);
    $products = json_decode($json, true);
    return is_array($products) ? $products : array();
}

function saveProducts($products) {
    $file = __DIR__ . "/data/products.json";
    $json = json_encode(array_values($products), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return $json !== false && file_put_contents($file, $json, LOCK_EX) !== false;
}

function ensureProductCostFields(&$products) {
    $changed = false;
    foreach ($products as &$product) {
        if (!array_key_exists('cost', $product)) {
            $product['cost'] = 0;
            $changed = true;
        }
        if (!array_key_exists('stock', $product)) {
            $product['stock'] = 20;
            $changed = true;
        }
    }
    unset($product);
    if ($changed) saveProducts($products);
    return $changed;
}

function parseOrderDate($value) {
    if (!$value) return false;
    $timestamp = strtotime((string)$value);
    return $timestamp ?: false;
}

function getAnalyticsData($days = 30) {
    $products = getProducts();
    ensureProductCostFields($products);
    $productById = array();
    foreach ($products as $product) $productById[(string)($product['id'] ?? '')] = $product;

    $end = new DateTimeImmutable('today 23:59:59');
    $start = $end->modify('-' . max(1, (int)$days - 1) . ' days')->setTime(0, 0, 0);
    $daily = array();
    for ($i = 0; $i < max(1, (int)$days); $i++) {
        $day = $start->modify('+' . $i . ' days');
        $daily[$day->format('Y-m-d')] = array('label' => $day->format('d M'), 'revenue' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'loss' => 0.0, 'orders' => 0, 'units' => 0);
    }

    $totals = array('units' => 0, 'orders' => 0, 'revenue' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'loss' => 0.0, 'net' => 0.0);
    $productStats = array();
    $orders = getOrders();
    foreach ($orders as $order) {
        if (($order['status'] ?? 'Placed') === 'Cancelled') continue;
        $timestamp = parseOrderDate($order['date'] ?? '');
        if (!$timestamp) continue;
        $date = (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone(date_default_timezone_get()));
        $key = $date->format('Y-m-d');
        if (!isset($daily[$key])) continue;
        $daily[$key]['orders']++;
        $totals['orders']++;
        foreach (($order['items'] ?? array()) as $item) {
            $qty = max(0, (int)($item['qty'] ?? 0));
            if (!$qty) continue;
            $productId = (string)($item['product_id'] ?? '');
            $current = $productById[$productId] ?? array();
            if (!$current && !empty($item['name'])) {
                foreach ($products as $candidate) {
                    if (strcasecmp((string)($candidate['name'] ?? ''), (string)$item['name']) === 0) {
                        $current = $candidate;
                        $productId = (string)($candidate['id'] ?? '');
                        break;
                    }
                }
            }
            $selling = (float)($item['price'] ?? 0);
            // Prefer the immutable cost snapshot stored with the order item.
            // Support legacy key names; only fall back to current catalog cost when
            // the order has no historical cost snapshot at all.
            if (array_key_exists('cost', $item) && is_numeric($item['cost'])) {
                $unitCost = (float)$item['cost'];
            } elseif (array_key_exists('cost_price', $item) && is_numeric($item['cost_price'])) {
                $unitCost = (float)$item['cost_price'];
            } elseif (array_key_exists('unit_cost', $item) && is_numeric($item['unit_cost'])) {
                $unitCost = (float)$item['unit_cost'];
            } else {
                $unitCost = (float)($current['cost'] ?? 0);
            }
            $revenue = $selling * $qty;
            $cost = $unitCost * $qty;
            $margin = $revenue - $cost;
            $totals['units'] += $qty;
            $totals['revenue'] += $revenue;
            $totals['cost'] += $cost;
            if ($margin >= 0) $totals['profit'] += $margin; else $totals['loss'] += abs($margin);
            $daily[$key]['units'] += $qty;
            $daily[$key]['revenue'] += $revenue;
            $daily[$key]['cost'] += $cost;
            if ($margin >= 0) $daily[$key]['profit'] += $margin; else $daily[$key]['loss'] += abs($margin);
            $statKey = $productId !== '' ? $productId : (string)($item['name'] ?? 'Unknown');
            if (!isset($productStats[$statKey])) $productStats[$statKey] = array('id' => $productId, 'name' => $item['name'] ?? ($current['name'] ?? 'Unknown'), 'qty' => 0, 'revenue' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'loss' => 0.0);
            $productStats[$statKey]['qty'] += $qty;
            $productStats[$statKey]['revenue'] += $revenue;
            $productStats[$statKey]['cost'] += $cost;
            if ($margin >= 0) $productStats[$statKey]['profit'] += $margin; else $productStats[$statKey]['loss'] += abs($margin);
        }
    }
    foreach ($daily as &$row) $row['net'] = $row['profit'] - $row['loss'];
    unset($row);
    $totals['net'] = $totals['profit'] - $totals['loss'];
    uasort($productStats, function($a, $b) { return $b['qty'] <=> $a['qty']; });
    $best = !empty($productStats) ? reset($productStats) : null;
    $worst = !empty($productStats) ? end($productStats) : null;
    $monthly = array();
    foreach ($daily as $key => $row) {
        $monthKey = substr($key, 0, 7);
        if (!isset($monthly[$monthKey])) $monthly[$monthKey] = array('month' => date('F Y', strtotime($key)), 'units' => 0, 'orders' => 0, 'revenue' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'loss' => 0.0, 'net' => 0.0);
        foreach (array('units','orders','revenue','cost','profit','loss') as $field) $monthly[$monthKey][$field] += $row[$field];
        $monthly[$monthKey]['net'] = $monthly[$monthKey]['profit'] - $monthly[$monthKey]['loss'];
    }
    return array('start' => $start, 'end' => $end, 'totals' => $totals, 'daily' => $daily, 'products' => $productStats, 'best' => $best, 'worst' => $worst, 'monthly' => $monthly);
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
