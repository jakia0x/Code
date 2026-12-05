<?php
session_start();
require_once __DIR__ . '/functions.php';
if (empty($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit;
}
$data = getAnalyticsData(30);
$t = $data['totals'];
$daily = $data['daily'];
$products = array_values($data['products']);
$maxRevenue = 0;
$maxProfit = 0;
foreach ($daily as $row) {
    $maxRevenue = max($maxRevenue, $row['revenue']);
    $maxProfit = max($maxProfit, $row['profit'], $row['loss']);
}
function chartPolyline($rows, $field, $max, $width = 760, $height = 220)
{
    $count = max(1, count($rows));
    $points = array();
    $i = 0;
    foreach ($rows as $row) {
        $x = 35 + ($count > 1 ? ($i / ($count - 1)) * ($width - 65) : 0);
        $y = $height - 28 - (($max > 0 ? $row[$field] / $max : 0) * ($height - 60));
        $points[] = round($x, 1) . ',' . round($y, 1);
        $i++;
    }
    return implode(' ', $points);
}
$pageTitle = 'Analytics';
include __DIR__ . '/header.php';
?>
<main class="container admin-analytics-page">
    <div class="admin-layout">
        <aside class="admin-sidebar no-print">
            <div class="admin-sidebar-title">EASYSHOP ADMIN</div>
            <nav class="admin-menu">
                <a href="admin.php#dashboard">▦ Dashboard</a>
                <a href="admin.php#products">▣ Products</a>
                <a href="admin.php#orders">▤ Orders</a>
                <a href="admin.php#customers">♙ Customers</a>
                <a href="admin_analytics.php" class="active">▥ Analytics</a>
                <a href="admin.php#payments">৳ Payments</a>
            </nav>
        </aside>
        <section class="admin-main">
            <div class="admin-top">
                <div><span class="eyebrow">BUSINESS INTELLIGENCE</span>
                    <h2>Analytics & Reports</h2>
                    <p class="muted">Rolling 30-day performance overview</p>
                </div><a class="back no-print" href="admin.php">← Back to Admin</a>
            </div>
            <div class="analytics-toolbar no-print">
                <div><span class="admin-badge">REPORT PERIOD</span>
                    <strong><?php echo $data['start']->format('d M Y'); ?> –
                        <?php echo $data['end']->format('d M Y'); ?></strong></div>
                <a class="btn" href="admin_monthly_report.php">Print Monthly Report ↗</a>
            </div>
            <div class="analytics-kpis">
                <div class="kpi-card"><span>TOTAL PRODUCTS
                        SOLD</span><strong><?php echo number_format($t['units']); ?></strong></div>
                <div class="kpi-card gold"><span>TOTAL
                        ORDERS</span><strong><?php echo number_format($t['orders']); ?></strong></div>
                <div class="kpi-card gold"><span>TOTAL
                        REVENUE</span><strong><?php echo money($t['revenue']); ?></strong></div>
                <div class="kpi-card"><span>TOTAL COST</span><strong><?php echo money($t['cost']); ?></strong></div>
                <div class="kpi-card"><span>TOTAL PROFIT</span><strong><?php echo money($t['profit']); ?></strong></div>
                <div class="kpi-card red"><span>TOTAL LOSS</span><strong><?php echo money($t['loss']); ?></strong></div>
                <div class="kpi-card <?php echo $t['net'] < 0 ? 'red' : ''; ?>">
                    <span><?php echo $t['net'] < 0 ? 'NET LOSS' : 'NET PROFIT'; ?></span><strong><?php echo money(abs($t['net'])); ?></strong>
                </div>
                <div class="kpi-card gold"><span>AVERAGE ORDER
                        VALUE</span><strong><?php echo money($t['orders'] ? $t['revenue'] / $t['orders'] : 0); ?></strong>
                </div>
            </div>
            <div class="chart-grid" style="margin-top:18px">
                <div class="chart-card">
                    <h3>Daily Sales Revenue</h3>
                    <div class="chart-legend"><span><i class="legend-dot" style="background:#b7f77a"></i>Revenue</span>
                    </div>
                    <div class="chart-scroll"><svg class="chart-svg" viewBox="0 0 760 220" role="img"
                            aria-label="Daily sales revenue chart">
                            <defs>
                                <linearGradient id="revFill" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0" stop-color="#b7f77a" stop-opacity=".28" />
                                    <stop offset="1" stop-color="#b7f77a" stop-opacity="0" />
                                </linearGradient>
                            </defs><?php for ($g = 0; $g < 4; $g++):
                                $gy = 25 + $g * 48; ?>
                                <line x1="35" y1="<?php echo $gy; ?>" x2="735" y2="<?php echo $gy; ?>" stroke="#ffffff"
                                    stroke-opacity=".09" stroke-dasharray="4 5" /><?php endfor; ?>
                            <polyline fill="none" stroke="#b7f77a" stroke-width="3" stroke-linecap="round"
                                stroke-linejoin="round"
                                points="<?php echo chartPolyline($daily, 'revenue', $maxRevenue); ?>" /><text x="35"
                                y="210" fill="#9aa69d"
                                font-size="10"><?php echo reset($daily)['label'] ?? ''; ?></text><text x="735" y="210"
                                text-anchor="end" fill="#9aa69d"
                                font-size="10"><?php echo end($daily)['label'] ?? ''; ?></text>
                        </svg></div>
                </div>
                <div class="chart-card">
                    <h3>Profit & Loss</h3>
                    <div class="chart-legend"><span><i class="legend-dot"
                                style="background:#f5c84b"></i>Profit</span><span><i class="legend-dot"
                                style="background:#ff7777"></i>Loss</span></div>
                    <div class="chart-scroll"><svg class="chart-svg" viewBox="0 0 760 220" role="img"
                            aria-label="Profit and loss chart">
                            <polyline fill="none" stroke="#f5c84b" stroke-width="3" stroke-linecap="round"
                                points="<?php echo chartPolyline($daily, 'profit', $maxProfit); ?>" />
                            <polyline fill="none" stroke="#ff7777" stroke-width="2.5" stroke-linecap="round"
                                points="<?php echo chartPolyline($daily, 'loss', $maxProfit); ?>" /><text x="35" y="210"
                                fill="#9aa69d" font-size="10"><?php echo reset($daily)['label'] ?? ''; ?></text><text
                                x="735" y="210" text-anchor="end" fill="#9aa69d"
                                font-size="10"><?php echo end($daily)['label'] ?? ''; ?></text>
                        </svg></div>
                </div>
            </div>
            <div class="chart-card" style="margin-top:16px">
                <h3>Monthly Sales Summary</h3>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Units Sold</th>
                                <th>Orders</th>
                                <th>Revenue</th>
                                <th>Cost Price</th>
                                <th>Profit</th>
                                <th>Loss</th>
                                <th>Net Profit / Loss</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($data['monthly'] as $month): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($month['month']); ?></td>
                                    <td><?php echo number_format($month['units']); ?></td>
                                    <td><?php echo number_format($month['orders']); ?></td>
                                    <td><?php echo money($month['revenue']); ?></td>
                                    <td><?php echo money($month['cost']); ?></td>
                                    <td><?php echo money($month['profit']); ?></td>
                                    <td><?php echo money($month['loss']); ?></td>
                                    <td><?php echo money($month['net']); ?></td>
                                </tr><?php endforeach; ?><?php if (!$data['monthly']): ?>
                                <tr>
                                    <td colspan="8">No sales in this report period.</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="chart-grid" style="margin-top:16px">
                <div class="chart-card">
                    <h3>Best Selling Product</h3><?php if ($data['best']): ?>
                        <h2 style="color:var(--green)"><?php echo htmlspecialchars($data['best']['name']); ?></h2>
                        <p><?php echo number_format($data['best']['qty']); ?> units sold ·
                            <?php echo money($data['best']['revenue']); ?> revenue</p><?php else: ?>
                        <p>No product sales in this period.</p><?php endif; ?>
                </div>
                <div class="chart-card">
                    <h3>Lowest Selling Product</h3><?php if ($data['worst']): ?>
                        <h2 style="color:var(--gold)"><?php echo htmlspecialchars($data['worst']['name']); ?></h2>
                        <p><?php echo number_format($data['worst']['qty']); ?> units sold ·
                            <?php echo money($data['worst']['revenue']); ?> revenue</p><?php else: ?>
                        <p>No product sales in this period.</p><?php endif; ?>
                </div>
            </div>
            <div class="chart-card" style="margin-top:16px">
                <h3>Product Performance</h3>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Units Sold</th>
                                <th>Revenue</th>
                                <th>Cost Price</th>
                                <th>Profit</th>
                                <th>Loss</th>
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
                                </tr><?php endforeach; ?><?php if (!$products): ?>
                                <tr>
                                    <td colspan="6">No product sales recorded.</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="muted" style="font-size:11px;margin-top:14px">Cost note: New orders use the product cost saved at
                checkout. Older orders without a cost snapshot use the current product cost and may be estimates. Enter
                actual product costs in Admin → Products for meaningful reports.</p>
        </section>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>