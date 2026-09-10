<?php
session_start();
include "connections.php";
require_once __DIR__ . '/../includes/pos_orders_helper.php';
require_once __DIR__ . '/../includes/admin_settings_helper.php';
require_once __DIR__ . '/../includes/ingredient_lots.php';
pos_orders_ensure_schema($link);
admin_settings_ensure_schema($link);
ingredient_lots_ensure_schema($link);

$show_login_success = false;
if (isset($_SESSION['login_success']) && $_SESSION['login_success'] === true) {
    $show_login_success = true;
    unset($_SESSION['login_success']);
}

$target_save_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_daily_target'])) {
    $new_target = floatval($_POST['daily_income_target'] ?? 0);
    admin_income_targets_save($link, $new_target);
    $target_save_message = 'Daily income target updated.';
}

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

$total_customers  = mysqli_num_rows(mysqli_query($link, "SELECT id FROM users"));
$total_food_items = mysqli_num_rows(mysqli_query($link, "SELECT id FROM menu"));
$total_orders     = mysqli_num_rows(mysqli_query($link, "SELECT id FROM orders"));

$revenue_row   = mysqli_fetch_assoc(mysqli_query($link, "SELECT SUM(total_amount) as revenue FROM orders WHERE payment_status='paid'"));
$online_revenue = floatval($revenue_row['revenue'] ?? 0);
$pos_row        = mysqli_fetch_assoc(mysqli_query($link, "SELECT COALESCE(SUM(total_amount),0) as revenue FROM pos_orders WHERE order_status!='cancelled'"));
$total_revenue  = $online_revenue + floatval($pos_row['revenue'] ?? 0);

$recent_orders = mysqli_query($link, "SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 5");

$monthly_sales = [];
$check_col = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'created_at'");
if (mysqli_num_rows($check_col) > 0) {
    for ($i = 1; $i <= 12; $i++) {
        $m = str_pad($i, 2, '0', STR_PAD_LEFT);
        $y = date('Y');
        $r = mysqli_fetch_assoc(mysqli_query($link, "SELECT SUM(total_amount) as s FROM orders WHERE payment_status='paid' AND MONTH(created_at)='$m' AND YEAR(created_at)='$y'"));
        $monthly_sales[] = floatval($r['s'] ?? 0);
    }
} else {
    for ($i = 0; $i < 12; $i++) $monthly_sales[] = 0;
}

$income_targets = admin_income_targets_get($link);
$daily_target   = $income_targets['daily'];
$today          = date('Y-m-d');
$today_sales    = admin_today_income($link, $today);
$target_pct     = $daily_target > 0 ? min(($today_sales / $daily_target) * 100, 100) : 0;

$low_stock_ingredients = ingredient_get_low_stock_list($link, 15);
$expiring_lots_raw     = ingredient_get_expiring_lots($link, 7, 20);

// Merge expiring lots with the same ingredient name and expiry date
$expiring_lots = [];
$merged_keys = [];
foreach ($expiring_lots_raw as $lot) {
    $key = $lot['ingredient_name'] . '|' . ($lot['expiry_date'] ?? '');
    if (!isset($merged_keys[$key])) {
        $merged_keys[$key] = $lot;
    }
}
$expiring_lots = array_values($merged_keys);

include "header.php";
?>
<style>
/* Dashboard — allow scrolling for all content */
.right-panel { 
    margin-left: 240px !important;
    width: calc(100% - 240px) !important;
}
.dash-wrap {
    min-height: calc(100vh - 58px);
    overflow: visible;
    padding: 12px 18px 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: #F5F1ED;
}
/* ---- stat cards ---- */
.stat-card { border:none; border-radius:10px; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.07); }
.stat-icon { width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center; }
.stat-icon i { font-size:16px; }
.sparkline { width:100%;height:100%; }
/* ---- middle row ---- */
.alert-card { border:none;border-radius:10px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.07);overflow:hidden; }
.alert-list  { list-style:none;padding:0;margin:0; }
.alert-item  { padding:7px 12px;border-bottom:1px solid #f5f5f5;display:flex;align-items:center;gap:8px; }
.alert-item:last-child { border-bottom:none; }
.alert-thumb { width:22px;height:22px;border-radius:5px;object-fit:cover;flex-shrink:0; }

</style>

<div class="dash-wrap">

  <!-- ===== TOP: page title + date ===== -->
  <div class="d-flex justify-content-between align-items-center" style="flex-shrink:0;">
    <div>
      <h1 style="font-size:22px;font-weight:700;color:#2D2D2D;margin:0;">Dashboard ☕</h1>
      <p style="font-size:11px;color:#8B8B8B;margin:0;">Welcome back, Admin! Here's what's happening at Driftwood Coffee.</p>
    </div>
    <button class="btn btn-outline-secondary btn-sm" style="font-size:11px;border-color:#ddd;">
      <i class="fa fa-calendar mr-1"></i><?php echo date('M d, Y'); ?>
    </button>
  </div>

  <?php if ($target_save_message): ?>
  <div class="alert alert-success alert-dismissible fade show py-1 px-3 mb-0" style="font-size:12px;">
    <?php echo htmlspecialchars($target_save_message); ?>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
  <?php endif; ?>

  <!-- ===== ROW 1: 4 stat cards ===== -->
  <div class="row" style="flex-shrink:0;margin:0 -6px;">
    <?php
    $stats = [
      ['label'=>'Total Orders',    'value'=>number_format($total_orders),          'icon'=>'fa-shopping-bag', 'bg'=>'#FFF4E6','ic'=>'#D4956C','trend'=>'12%','pts'=>'0,20 20,15 40,18 60,10 80,12 100,8', 'sc'=>'#D4956C'],
      ['label'=>'Total Income',    'value'=>'₱'.number_format($total_revenue,2),   'icon'=>'fa-money',        'bg'=>'#ECFDF5','ic'=>'#7FB069','trend'=>'8.5%','pts'=>'0,25 20,20 40,22 60,15 80,18 100,12','sc'=>'#7FB069'],
      ['label'=>'Total Customers', 'value'=>number_format($total_customers),        'icon'=>'fa-users',        'bg'=>'#F3E8FF','ic'=>'#9B7EBD','trend'=>'3%',  'pts'=>'0,22 20,18 40,20 60,16 80,14 100,10','sc'=>'#9B7EBD'],
      ['label'=>'Products',        'value'=>number_format($total_food_items),       'icon'=>'fa-cube',         'bg'=>'#EFF6FF','ic'=>'#5B8DBE','trend'=>'5%',  'pts'=>'0,18 20,16 40,19 60,14 80,16 100,11','sc'=>'#5B8DBE'],
    ];
    foreach ($stats as $s): ?>
    <div class="col-6 col-lg-3" style="padding:0 6px;">
      <div class="stat-card" style="padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-start mb-1">
          <div class="stat-icon" style="background:<?php echo $s['bg']; ?>">
            <i class="fa <?php echo $s['icon']; ?>" style="color:<?php echo $s['ic']; ?>;"></i>
          </div>
          <span style="font-size:10px;font-weight:600;color:#059669;background:rgba(5,150,105,.08);padding:2px 6px;border-radius:4px;">
            <i class="fa fa-arrow-up"></i> <?php echo $s['trend']; ?>
          </span>
        </div>
        <div style="font-size:10px;font-weight:600;color:#8B8B8B;text-transform:uppercase;letter-spacing:.3px;"><?php echo $s['label']; ?></div>
        <div style="font-size:20px;font-weight:700;color:#2D2D2D;line-height:1.2;"><?php echo $s['value']; ?></div>
        <div style="font-size:10px;color:#8B8B8B;">from yesterday</div>
        <div style="height:22px;margin-top:4px;">
          <svg viewBox="0 0 100 30" class="sparkline">
            <polyline points="<?php echo $s['pts']; ?>" fill="none" stroke="<?php echo $s['sc']; ?>" stroke-width="2"/>
          </svg>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- ===== ROW 2: Low Stock | Expiring | Sales Chart ===== -->
  <div class="row" style="margin:0 -6px;">

    <!-- Low Stock Ingredients -->
    <div class="col-lg-3" style="padding:0 6px;margin-bottom:10px;">
      <div class="alert-card" style="height:280px;display:flex;flex-direction:column;">
        <div class="d-flex align-items-center justify-content-between" style="padding:9px 12px;border-bottom:1px solid #f5f5f5;flex-shrink:0;">
          <div class="d-flex align-items-center gap-2">
            <span style="background:#F59E0B;width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;">
              <i class="fa fa-exclamation-triangle" style="color:#fff;font-size:11px;"></i>
            </span>
            <strong style="font-size:12px;margin-left:6px;">Low Stock Ingredients</strong>
          </div>
          <a href="Inventory.php" style="font-size:10px;color:#F59E0B;font-weight:600;">View all</a>
        </div>
        <ul class="alert-list" style="overflow-y:auto;flex:1;">
          <?php if (!empty($low_stock_ingredients)):
            foreach (array_slice($low_stock_ingredients, 0, 4) as $ing): 
              // Determine icon based on ingredient type/name
              $icon = 'fa-cube'; // default
              $name_lower = strtolower($ing['ingredient_name']);
              if (strpos($name_lower, 'milk') !== false) $icon = 'fa-glass';
              elseif (strpos($name_lower, 'coffee') !== false || strpos($name_lower, 'espresso') !== false) $icon = 'fa-coffee';
              elseif (strpos($name_lower, 'sugar') !== false || strpos($name_lower, 'syrup') !== false) $icon = 'fa-tint';
              elseif (strpos($name_lower, 'cream') !== false || strpos($name_lower, 'whip') !== false) $icon = 'fa-birthday-cake';
              elseif (strpos($name_lower, 'chocolate') !== false || strpos($name_lower, 'cocoa') !== false) $icon = 'fa-square';
              elseif (strpos($name_lower, 'vanilla') !== false || strpos($name_lower, 'caramel') !== false) $icon = 'fa-flask';
              elseif (strpos($name_lower, 'water') !== false) $icon = 'fa-tint';
              elseif (strpos($name_lower, 'ice') !== false) $icon = 'fa-snowflake-o';
          ?>
          <li class="alert-item">
            <div style="width:28px;height:28px;border-radius:6px;background:#FFF4E6;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="fa <?php echo $icon; ?>" style="color:#D97706;font-size:14px;"></i>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:11px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($ing['ingredient_name']); ?></div>
              <div style="font-size:9px;color:#8B8B8B;"><?php echo number_format($ing['stock_quantity'],1).' '.htmlspecialchars($ing['unit']); ?> left</div>
            </div>
            <div style="font-size:9px;color:#D97706;font-weight:600;"><?php $rl = !empty($ing['reorder_level']) ? $ing['reorder_level'] : 15; echo round(($ing['stock_quantity']/$rl)*100); ?>%</div>
          </li>
          <?php endforeach; else: ?>
          <li class="alert-item" style="justify-content:center;color:#8B8B8B;font-size:11px;">No low stock items</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <div class="col-lg-3" style="padding:0 6px;margin-bottom:10px;">
      <!-- Expiring Within 7 Days -->
      <div class="alert-card" style="height:280px;display:flex;flex-direction:column;">
        <div class="d-flex align-items-center justify-content-between" style="padding:9px 12px;border-bottom:1px solid #f5f5f5;flex-shrink:0;">
          <div class="d-flex align-items-center">
            <span style="background:#EF4444;width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;">
              <i class="fa fa-clock-o" style="color:#fff;font-size:11px;"></i>
            </span>
            <strong style="font-size:12px;margin-left:6px;">Expiring Within 7 Days</strong>
          </div>
          <a href="Inventory.php" style="font-size:10px;color:#EF4444;font-weight:600;">View all</a>
        </div>
        <ul class="alert-list" style="overflow-y:auto;flex:1;">
          <?php if (!empty($expiring_lots)):
            foreach (array_slice($expiring_lots, 0, 4) as $lot):
              $dl  = isset($lot['days_left']) ? (int)$lot['days_left'] : 0;
              $lbl = $dl < 0 ? 'Expired' : ($dl === 0 ? 'Today' : $dl.'d left');
              $bc  = $dl < 0 ? '#FEF2F2' : ($dl <= 3 ? '#FFF4E6' : '#F3F4F6');
              $tc  = $dl < 0 ? '#DC2626' : ($dl <= 3 ? '#D97706' : '#6B7280');
              $exp_date = isset($lot['expiry_date']) ? date('M d', strtotime($lot['expiry_date'])) : 'Today';
              
              // Determine icon based on ingredient type/name
              $icon = 'fa-cube'; // default
              $name_lower = strtolower($lot['ingredient_name']);
              if (strpos($name_lower, 'milk') !== false) $icon = 'fa-glass';
              elseif (strpos($name_lower, 'coffee') !== false || strpos($name_lower, 'espresso') !== false) $icon = 'fa-coffee';
              elseif (strpos($name_lower, 'sugar') !== false || strpos($name_lower, 'syrup') !== false) $icon = 'fa-tint';
              elseif (strpos($name_lower, 'cream') !== false || strpos($name_lower, 'whip') !== false) $icon = 'fa-birthday-cake';
              elseif (strpos($name_lower, 'chocolate') !== false || strpos($name_lower, 'cocoa') !== false) $icon = 'fa-square';
              elseif (strpos($name_lower, 'vanilla') !== false || strpos($name_lower, 'caramel') !== false) $icon = 'fa-flask';
              elseif (strpos($name_lower, 'water') !== false) $icon = 'fa-tint';
              elseif (strpos($name_lower, 'ice') !== false) $icon = 'fa-snowflake-o';
          ?>
          <li class="alert-item">
            <div style="width:28px;height:28px;border-radius:6px;background:#FEF2F2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="fa <?php echo $icon; ?>" style="color:#DC2626;font-size:14px;"></i>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:11px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($lot['ingredient_name']); ?></div>
              <div style="font-size:9px;color:#8B8B8B;"><?php echo $exp_date; ?></div>
            </div>
            <span style="background:<?php echo $bc;?>;color:<?php echo $tc;?>;padding:2px 6px;border-radius:8px;font-size:9px;font-weight:600;white-space:nowrap;"><?php echo $lbl; ?></span>
          </li>
          <?php endforeach; else: ?>
          <li class="alert-item" style="justify-content:center;color:#8B8B8B;font-size:11px;">No expiring items</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <!-- Sales Figures Chart -->
    <div class="col-lg-6" style="padding:0 6px;margin-bottom:10px;">
      <div class="alert-card" style="height:280px;display:flex;flex-direction:column;">
        <div class="d-flex align-items-center justify-content-between" style="padding:9px 12px;border-bottom:1px solid #f5f5f5;flex-shrink:0;">
          <strong style="font-size:12px;">Sales Figures</strong>

        </div>
        <div style="flex:1;padding:10px 12px;min-height:0;">
          <canvas id="salesChart" style="width:100%;height:100%;"></canvas>
        </div>
      </div>
    </div>

  </div><!-- end row 2 -->

  <!-- ===== ROW 3: Daily Target + Recent Orders ===== -->
  <div class="row" style="margin:0 -6px;">

    <!-- Daily Target Income -->
    <div class="col-lg-3" style="padding:0 6px;margin-bottom:10px;">
      <div class="alert-card" style="height:280px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:14px 12px;text-align:center;">
        <div class="d-flex align-items-center justify-content-between w-100 mb-2">
          <strong style="font-size:12px;">Daily Target Income</strong>
          <i class="fa fa-bullseye" style="color:#8B6F47;font-size:14px;"></i>
        </div>
        <div style="position:relative;display:inline-block;margin-bottom:8px;width:120px;height:120px;">
          <canvas id="dailyTargetChart" width="120" height="120" style="display:block;"></canvas>
          <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
            <div style="font-size:20px;font-weight:700;color:#2D2D2D;line-height:1;"><?php echo round($target_pct); ?>%</div>
          </div>
        </div>
        <div style="font-size:18px;font-weight:700;color:#2D2D2D;margin-bottom:2px;">₱<?php echo number_format($today_sales,2); ?></div>
        <div style="font-size:10px;color:#8B8B8B;margin-bottom:10px;">Target: ₱<?php echo number_format($daily_target,2); ?></div>
        <form method="post" class="w-100">
          <div style="font-size:10px;color:#8B8B8B;font-weight:600;margin-bottom:4px;text-align:left;">Set daily target (₱)</div>
          <div class="input-group input-group-sm">
            <input type="number" name="daily_income_target" class="form-control" min="0" step="100"
                   value="<?php echo htmlspecialchars((string)$daily_target); ?>"
                   required style="font-size:11px;">
            <div class="input-group-append">
              <button type="submit" name="save_daily_target" value="1"
                      style="background:#8B6F47;color:#fff;border:none;padding:0 12px;border-radius:0 5px 5px 0;font-size:11px;font-weight:600;">Save</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Recent Orders Table - Beside Daily Target -->
    <div class="col-lg-9" style="padding:0 6px;margin-bottom:10px;">
      <div class="alert-card" style="height:280px;display:flex;flex-direction:column;padding:0;overflow:hidden;">
        <div class="d-flex align-items-center justify-content-between" style="padding:12px 16px;border-bottom:1px solid #f5f5f5;flex-shrink:0;">
          <strong style="font-size:13px;color:#2D2D2D;">Recent Orders</strong>
          <a href="manage_orders.php" style="font-size:11px;color:#8B6F47;font-weight:600;text-decoration:none;">View all</a>
        </div>
        <div style="overflow-y:auto;flex:1;">
          <table style="width:100%;border-collapse:collapse;font-size:11px;">
            <thead style="position:sticky;top:0;background:#FAFAFA;z-index:1;">
              <tr style="border-bottom:1px solid #f0f0f0;">
                <th style="padding:8px 12px;text-align:left;font-weight:600;color:#8B8B8B;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">Order ID</th>
                <th style="padding:8px 12px;text-align:left;font-weight:600;color:#8B8B8B;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">Customer</th>
                <th style="padding:8px 12px;text-align:left;font-weight:600;color:#8B8B8B;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">Items</th>
                <th style="padding:8px 12px;text-align:left;font-weight:600;color:#8B8B8B;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">Amount</th>
                <th style="padding:8px 12px;text-align:left;font-weight:600;color:#8B8B8B;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">Status</th>
                <th style="padding:8px 12px;text-align:left;font-weight:600;color:#8B8B8B;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($recent_orders) > 0):
                while ($order = mysqli_fetch_assoc($recent_orders)):
                  $status_colors = [
                    'pending' => ['bg'=>'#FFF4E6','text'=>'#D97706'],
                    'confirmed' => ['bg'=>'#EFF6FF','text'=>'#2563EB'],
                    'preparing' => ['bg'=>'#F3E8FF','text'=>'#9333EA'],
                    'ready' => ['bg'=>'#ECFDF5','text'=>'#059669'],
                    'completed' => ['bg'=>'#ECFDF5','text'=>'#059669'],
                    'cancelled' => ['bg'=>'#FEF2F2','text'=>'#DC2626']
                  ];
                  $status = strtolower($order['order_status'] ?? 'pending');
                  $colors = $status_colors[$status] ?? $status_colors['pending'];
              ?>
              <tr style="border-bottom:1px solid #f5f5f5;">
                <td style="padding:10px 12px;color:#2D2D2D;font-weight:600;">#<?php echo htmlspecialchars($order['id']); ?></td>
                <td style="padding:10px 12px;color:#2D2D2D;"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                <td style="padding:10px 12px;color:#8B8B8B;">
                  <?php
                  $items = mysqli_query($link, "SELECT COUNT(*) as cnt FROM order_items WHERE order_id=".(int)$order['id']);
                  $item_count = mysqli_fetch_assoc($items)['cnt'] ?? 0;
                  echo $item_count . ' item' . ($item_count != 1 ? 's' : '');
                  ?>
                </td>
                <td style="padding:10px 12px;color:#2D2D2D;font-weight:600;">₱<?php echo number_format($order['total_amount'], 2); ?></td>
                <td style="padding:10px 12px;">
                  <span style="background:<?php echo $colors['bg']; ?>;color:<?php echo $colors['text']; ?>;padding:3px 8px;border-radius:10px;font-size:10px;font-weight:600;text-transform:capitalize;">
                    <?php echo htmlspecialchars($status); ?>
                  </span>
                </td>
                <td style="padding:10px 12px;color:#8B8B8B;font-size:10px;">
                  <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                </td>
              </tr>
              <?php endwhile; else: ?>
              <tr>
                <td colspan="6" style="padding:24px;text-align:center;color:#8B8B8B;font-size:11px;">No recent orders</td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div><!-- end row 3 -->

</div><!-- /.dash-wrap -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

  /* ---- Sales Chart ---- */
  const yearData  = <?php echo json_encode(array_map('floatval', $monthly_sales)); ?>;
  const labels12  = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  const salesCtx = document.getElementById('salesChart');
  const salesChart = new Chart(salesCtx, {
    type: 'line',
    data: {
      labels: labels12,
      datasets: [{
        data: yearData,
        borderColor: '#D4956C',
        backgroundColor: 'rgba(212,149,108,0.12)',
        tension: 0.4,
        fill: true,
        pointRadius: 3,
        pointHoverRadius: 5,
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false },
        tooltip: {
          backgroundColor: '#2D2D2D',
          callbacks: { label: ctx => '₱' + ctx.parsed.y.toLocaleString() }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: '#F0F0F0' },
          ticks: { font:{size:9}, callback: v => v >= 1000 ? (v/1000)+'k' : v }
        },
        x: { grid: { display: false }, ticks: { font:{size:9} } }
      }
    }
  });

  document.getElementById('salesPeriod').addEventListener('change', function () {
    /* placeholder – extend with real weekly/monthly data if needed */
    salesChart.update();
  });

  /* ---- Daily Target Doughnut ---- */
  const pct = <?php echo round($target_pct); ?>;
  const targetCanvas = document.getElementById('dailyTargetChart');
  if (targetCanvas) {
    new Chart(targetCanvas, {
      type: 'doughnut',
      data: {
        datasets: [{
          data: [pct, 100 - pct],
          backgroundColor: ['#8B6F47', '#F0EDE9'],
          borderWidth: 0,
          hoverOffset: 0
        }]
      },
      options: {
        cutout: '76%',
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { display: false }, tooltip: { enabled: false } }
      }
    });
  } else {
    console.error('dailyTargetChart canvas not found');
  }
});
</script>

<?php if ($show_login_success): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var t = document.createElement('div');
  t.style.cssText = 'position:fixed;top:20px;right:20px;background:#28a745;color:#fff;padding:12px 22px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.15);z-index:9999;font-size:14px;font-weight:600;';
  t.innerHTML = '<i class="fa fa-check-circle mr-2"></i>Successfully logged in!';
  document.body.appendChild(t);
  setTimeout(function () { t.style.opacity='0';t.style.transition='opacity .3s'; setTimeout(function(){t.remove();},300); }, 3000);
});
</script>
<?php endif; ?>

<?php include "footer.php"; ?>
