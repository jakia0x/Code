<?php
session_start();
require_once __DIR__ . '/functions.php';
if (empty($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit;
}
$data = getAnalyticsData(30);
$t = $data['totals'];
$products = array_values($data['products']);
$pageTitle = 'Monthly Report';
include __DIR__ . '/header.php';
?>
<main class="container admin-analytics-page">
    <div class="report-head">
        <div><span class="eyebrow">EASYSHOP · MANAGEMENT REPORT</span>
            <h1>Monthly Sales & Profit Report</h1>
            <p>Report period: <?php echo $data['start']->format('d F Y'); ?> –
                <?php echo $data['end']->format('d F Y'); ?></p>
        </div>
        <div class="no-print"><button class="btn" type="button" onclick="window.print()">Print Monthly Report ⎙</button>
            <a class="back" href="admin_analytics.php">Back to Analytics</a></div>
    </div>
    <div class="analytics-kpis" style="margin-top:24px">
        <div class="kpi-card"><span>PRODUCTS SOLD</span><strong><?php echo number_format($t['units']); ?></strong></div>
        <div class="kpi-card gold"><span>ORDERS</span><strong><?php echo number_format($t['orders']); ?></strong></div>
        <div class="kpi-card gold"><span>TOTAL SALES /
                REVENUE</span><strong><?php echo money($t['revenue']); ?></strong></div>
        <div class="kpi-card"><span>TOTAL PURCHASING COST</span><strong><?php echo money($t['cost']); ?></strong></div>
        <div class="kpi-card"><span>TOTAL PROFIT</span><strong><?php echo money($t['profit']); ?></strong></div>
        <div class="kpi-card red"><span>TOTAL LOSS</span><strong><?php echo money($t['loss']); ?></strong></div>
        <div class="kpi-card <?php echo $t['net'] < 0 ? 'red' : ''; ?>">
            <span><?php echo $t['net'] < 0 ? 'NET LOSS' : 'NET PROFIT'; ?></span><strong><?php echo money(abs($t['net'])); ?></strong>
        </div>
        <div class="kpi-card gold"><span>AVERAGE ORDER
                VALUE</span><strong><?php echo money($t['orders'] ? $t['revenue'] / $t['orders'] : 0); ?></strong></div>
    </div>
    <div class="chart-card" style="margin-top:18px">
        <h3>Product Statistics</h3>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity Sold</th>
                        <th>Revenue</th>
                        <th>Purchasing Cost</th>
                        <th>Profit</th>
                        <th>Loss</th>
                        <th>Net Profit / Loss</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo number_format($product['qty']); ?></td>
                            <td><?php echo money($product['revenue']); ?></td>
                            <td><?php echo money($product['cost']); ?></td>
                            <td><?php echo money($product['profit']); ?></td>
                            <td><?php echo money($product['loss']); ?></td>
                            <td><?php echo money($product['profit'] - $product['loss']); ?></td>
                        </tr><?php endforeach; ?><?php if (!$products): ?>
                        <tr>
                            <td colspan="7">No sales found.</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="chart-card" style="margin-top:18px">
        <h3>Daily Sales Summary</h3>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Units Sold</th>
                        <th>Orders</th>
                        <th>Revenue</th>
                        <th>Purchasing Cost</th>
                        <th>Profit</th>
                        <th>Loss</th>
                        <th>Net Profit / Loss</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($data['daily'] as $date => $row):
                    if (!$row['orders'] && !$row['units'])
                        continue; ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($date)); ?></td>
                            <td><?php echo $row['units']; ?></td>
                            <td><?php echo $row['orders']; ?></td>
                            <td><?php echo money($row['revenue']); ?></td>
                            <td><?php echo money($row['cost']); ?></td>
                            <td><?php echo money($row['profit']); ?></td>
                            <td><?php echo money($row['loss']); ?></td>
                            <td><?php echo money($row['profit'] - $row['loss']); ?></td>
                        </tr><?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="chart-card" style="margin-top:18px">
        <h3>Product Highlights</h3>
        <p><strong>Best selling:</strong>
            <?php echo $data['best'] ? htmlspecialchars($data['best']['name']) . ' (' . (int) $data['best']['qty'] . ' units)' : 'No sales'; ?>
        </p>
        <p><strong>Lowest selling among sold products:</strong>
            <?php echo $data['worst'] ? htmlspecialchars($data['worst']['name']) . ' (' . (int) $data['worst']['qty'] . ' units)' : 'No sales'; ?>
        </p>
        <p><strong>Net result:</strong> <?php echo $t['net'] >= 0 ? 'Profit ' : 'Loss ';
        echo money(abs($t['net'])); ?></p>
    </div>
    <p class="muted" style="font-size:11px;margin-top:15px">Prepared by EasyShop Admin · Generated on
        <?php echo date('d M Y, h:i A'); ?>. Historical orders created before cost snapshots were introduced use current
        catalog cost as an estimate where available.</p>
</main>
<?php include __DIR__ . '/footer.php'; ?>