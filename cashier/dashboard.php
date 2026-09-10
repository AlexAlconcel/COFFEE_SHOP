<?php
require_once __DIR__ . '/includes/cashier_auth.php';
require_once __DIR__ . '/includes/order_status.php';

$page_title = 'Cashier Dashboard - Driftwood Coffee';

// Ensure cashier_id column exists in orders table
$check_col = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'cashier_id'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($link, "ALTER TABLE orders ADD COLUMN cashier_id INT NULL DEFAULT NULL AFTER user_id");
    mysqli_query($link, "ALTER TABLE orders ADD INDEX idx_cashier_id (cashier_id)");
}

// Shift stats: online orders that came in during THIS cashier's shift - exclude pending_payment
$online_stats = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT COUNT(*) AS order_count, COALESCE(SUM(total_amount), 0) AS total_sales
     FROM orders
     WHERE created_at >= '$shift_started_sql'
     AND order_status != 'cancelled'
     AND order_status != 'pending_payment'"
));

// POS stats: this cashier's in-store sales since shift start
$pos_stats = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT COUNT(*) AS order_count, COALESCE(SUM(total_amount), 0) AS total_sales
     FROM pos_orders
     WHERE cashier_id = $cashier_id
     AND created_at >= '$shift_started_sql'
     AND order_status != 'cancelled'"
));

$online_count = (int) ($online_stats['order_count'] ?? 0);
$online_sales = (float) ($online_stats['total_sales'] ?? 0);
$pos_count = (int) ($pos_stats['order_count'] ?? 0);
$pos_sales = (float) ($pos_stats['total_sales'] ?? 0);
$total_count = $online_count + $pos_count;
$total_sales = $online_sales + $pos_sales;

// Status breakdown (online orders during THIS shift) - exclude pending_payment
$status_rows = mysqli_query($link,
    "SELECT order_status, COUNT(*) AS cnt FROM orders
     WHERE created_at >= '$shift_started_sql'
     AND order_status != 'pending_payment'
     GROUP BY order_status"
);
$status_counts = ['pending' => 0, 'processing' => 0, 'completed' => 0, 'cancelled' => 0];
while ($sr = mysqli_fetch_assoc($status_rows)) {
    $status_counts[$sr['order_status']] = (int) $sr['cnt'];
}

// Recent transactions (merged) - orders during THIS shift - exclude pending_payment orders
$recent = [];
$online_recent = mysqli_query($link,
    "SELECT o.id, o.order_number, o.order_status, o.total_amount, o.created_at,
            COALESCE(u.name, o.shipping_name) AS customer_name, 'online' AS order_type
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     WHERE o.created_at >= '$shift_started_sql'
     AND o.order_status != 'pending_payment'
     ORDER BY o.created_at DESC LIMIT 8"
);
while ($row = mysqli_fetch_assoc($online_recent)) {
    $recent[] = $row;
}
$pos_recent = mysqli_query($link,
    "SELECT id, order_number, order_status, total_amount, created_at,
            cashier_username AS customer_name, 'pos' AS order_type
     FROM pos_orders
     WHERE cashier_id = $cashier_id
     AND created_at >= '$shift_started_sql'
     ORDER BY created_at DESC LIMIT 8"
);
while ($row = mysqli_fetch_assoc($pos_recent)) {
    $recent[] = $row;
}
usort($recent, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});
$recent = array_slice($recent, 0, 10);

include __DIR__ . '/includes/cashier_layout_head.php';
?>

<div class="shift-banner">
    <div>
        <i class="fas fa-clock"></i>
        <strong>Current shift</strong> started <?php echo date('M d, Y g:i A', strtotime($shift_started_at)); ?>
        — <?php echo htmlspecialchars($cashier_username); ?>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stat-card stat-total">
            <div class="icon-wrapper">
                <i class="fas fa-coins"></i>
            </div>
            <p>Total shift sales</p>
            <h3>₱<?php echo number_format($total_sales, 2); ?></h3>
            <small><?php echo $total_count; ?> transaction(s)</small>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stat-card stat-online">
            <div class="icon-wrapper">
                <i class="fas fa-globe"></i>
            </div>
            <p>Online orders</p>
            <h3>₱<?php echo number_format($online_sales, 2); ?></h3>
            <small><?php echo $online_count; ?> order(s)</small>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stat-card stat-pos">
            <div class="icon-wrapper">
                <i class="fas fa-store"></i>
            </div>
            <p>In-store (your POS)</p>
            <h3>₱<?php echo number_format($pos_sales, 2); ?></h3>
            <small><?php echo $pos_count; ?> sale(s)</small>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stat-card stat-count">
            <div class="icon-wrapper">
                <i class="fas fa-tasks"></i>
            </div>
            <p>Online by status</p>
            <h3 style="font-size:1rem;line-height:1.8;">
                <span class="<?php echo order_status_badge_class('pending'); ?>" style="font-size:0.7rem;display:inline-block;margin:2px;"><?php echo $status_counts['pending']; ?> Pending</span>
                <span class="<?php echo order_status_badge_class('processing'); ?>" style="font-size:0.7rem;display:inline-block;margin:2px;"><?php echo $status_counts['processing']; ?> Processing</span>
                <span class="<?php echo order_status_badge_class('completed'); ?>" style="font-size:0.7rem;display:inline-block;margin:2px;"><?php echo $status_counts['completed']; ?> Done</span>
            </h3>
        </div>
    </div>
</div>

<div class="card-custom p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="fas fa-history"></i> Recent shift transactions</h4>
        <a href="orders.php" class="btn btn-sm btn-primary">
            View all orders <i class="fas fa-arrow-right ml-1"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-orders mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Type</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No transactions yet this shift.</td></tr>
                <?php else: ?>
                <?php foreach ($recent as $order): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                    <td>
                        <?php if ($order['order_type'] === 'pos'): ?>
                            <span class="type-badge-pos"><i class="fas fa-store"></i> In-Store</span>
                        <?php else: ?>
                            <span class="type-badge-online"><i class="fas fa-globe"></i> Online</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <i class="fas fa-user" style="color: #a89f91; margin-right: 6px;"></i>
                        <?php echo htmlspecialchars($order['customer_name'] ?: '—'); ?>
                    </td>
                    <td><strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                    <td><span class="<?php echo order_status_badge_class($order['order_status']); ?>"><?php echo order_status_label($order['order_status']); ?></span></td>
                    <td><?php echo date('g:i A', strtotime($order['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/cashier_layout_foot.php'; ?>
