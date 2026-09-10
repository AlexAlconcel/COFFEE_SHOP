<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/../includes/sales_analytics.php';
require_once __DIR__ . '/../includes/pos_orders_helper.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

pos_orders_ensure_schema($link);

$period = isset($_GET['period']) ? strtolower($_GET['period']) : 'daily';
if (!in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
    $period = 'daily';
}

$ref_date = !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$stats = sales_analytics_combined($link, $period, $ref_date);
$chart_points = sales_analytics_chart_points($link, $period, $ref_date);

$chart_labels = json_encode(array_keys($chart_points));
$chart_online = json_encode(array_column($chart_points, 'online'));
$chart_pos = json_encode(array_column($chart_points, 'pos'));

include 'header.php';
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">
<style>
.analytics-wrap {
    min-height: calc(100vh - 58px);
    overflow: visible;
    padding: 12px 18px 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: #F5F1ED;
}
.stat-card { 
    border: none; 
    border-radius: 10px; 
    background: #fff; 
    box-shadow: 0 1px 4px rgba(0,0,0,.07); 
}
.stat-icon { 
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center; 
}
.stat-icon i { 
    font-size: 16px; 
}
.filter-card {
    border: none;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,.07);
    padding: 16px;
}
.chart-card {
    border: none;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,.07);
}
</style>

<div class="analytics-wrap">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center" style="flex-shrink:0;">
        <div>
            <h1 style="font-size:22px;font-weight:700;color:#2D2D2D;margin:0;">Sales Analytics 📊</h1>
            <p style="font-size:11px;color:#8B8B8B;margin:0;">Track your sales performance across all channels.</p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-card">
        <form method="get" class="form-inline flex-wrap align-items-center">
            <div class="btn-group mr-3 mb-2" role="group">
                <?php foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $key => $label): ?>
                <a href="?period=<?php echo $key; ?>&date=<?php echo urlencode($ref_date); ?>"
                   class="btn btn-sm <?php echo $period === $key ? 'btn-primary' : 'btn-outline-secondary'; ?>"
                   style="<?php echo $period === $key ? 'background:#8B6F47;border-color:#8B6F47;' : 'color:#6B7280;border-color:#E5E7EB;'; ?>"><?php echo $label; ?></a>
                <?php endforeach; ?>
            </div>
            <div class="form-group mb-2">
                <input type="date" name="date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($stats['range']['ref_date']); ?>" style="border-color:#E5E7EB;">
                <input type="hidden" name="period" value="<?php echo htmlspecialchars($period); ?>">
            </div>
            <button type="submit" class="btn btn-sm mb-2 ml-2" style="background:#8B6F47;color:#fff;border:none;">Apply</button>
        </form>
        <p class="text-muted mb-0 mt-2" style="font-size:11px;"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($stats['range']['label']); ?></p>
    </div>

    <!-- Stats Cards Row -->
    <div class="row" style="flex-shrink:0;margin:0 -6px;">
        <?php
        $analytics_stats = [
            [
                'label' => 'Total Sales',
                'value' => '₱' . number_format($stats['total_revenue'], 2),
                'icon' => 'fa-money',
                'bg' => '#FFF4E6',
                'ic' => '#D4956C',
                'subtitle' => ''
            ],
            [
                'label' => 'Total Orders',
                'value' => number_format($stats['total_orders']),
                'icon' => 'fa-shopping-bag',
                'bg' => '#ECFDF5',
                'ic' => '#7FB069',
                'subtitle' => ''
            ],
            [
                'label' => 'Online Sales',
                'value' => '₱' . number_format($stats['online']['revenue'], 2),
                'icon' => 'fa-globe',
                'bg' => '#EFF6FF',
                'ic' => '#5B8DBE',
                'subtitle' => (int) $stats['online']['order_count'] . ' orders'
            ],
            [
                'label' => 'POS / In-store',
                'value' => '₱' . number_format($stats['pos']['revenue'], 2),
                'icon' => 'fa-shopping-cart',
                'bg' => '#FEF3C7',
                'ic' => '#D97706',
                'subtitle' => (int) $stats['pos']['order_count'] . ' transactions'
            ],
        ];
        foreach ($analytics_stats as $s): ?>
        <div class="col-6 col-lg-3" style="padding:0 6px;margin-bottom:10px;">
            <div class="stat-card" style="padding:12px 14px;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="stat-icon" style="background:<?php echo $s['bg']; ?>">
                        <i class="fa <?php echo $s['icon']; ?>" style="color:<?php echo $s['ic']; ?>;"></i>
                    </div>
                </div>
                <div style="font-size:10px;font-weight:600;color:#8B8B8B;text-transform:uppercase;letter-spacing:.3px;"><?php echo $s['label']; ?></div>
                <div style="font-size:20px;font-weight:700;color:#2D2D2D;line-height:1.2;margin-top:4px;"><?php echo $s['value']; ?></div>
                <?php if ($s['subtitle']): ?>
                <div style="font-size:10px;color:#8B8B8B;margin-top:2px;"><?php echo $s['subtitle']; ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Chart Section -->
    <div class="chart-card">
        <div style="padding:12px 16px;border-bottom:1px solid #f5f5f5;">
            <strong style="font-size:14px;color:#2D2D2D;">Sales Breakdown</strong>
        </div>
        <div style="padding:16px;">
            <canvas id="salesAnalyticsChart" height="100"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
    var ctx = document.getElementById('salesAnalyticsChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo $chart_labels; ?>,
            datasets: [
                {
                    label: 'Online',
                    data: <?php echo $chart_online; ?>,
                    backgroundColor: 'rgba(23, 162, 184, 0.7)'
                },
                {
                    label: 'POS / In-store',
                    data: <?php echo $chart_pos; ?>,
                    backgroundColor: 'rgba(255, 193, 7, 0.8)'
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) { return '₱' + v.toLocaleString(); }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.dataset.label + ': ₱' + parseFloat(ctx.raw).toFixed(2);
                        }
                    }
                }
            }
        }
    });
})();
</script>

<?php include 'footer.php'; ?>
