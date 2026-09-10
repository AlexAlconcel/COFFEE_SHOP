<?php
require_once __DIR__ . '/includes/cashier_auth.php';
require_once __DIR__ . '/includes/order_status.php';

$page_title = 'Orders - Cashier';

// Ensure cashier_id column exists in orders table
$check_col = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'cashier_id'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($link, "ALTER TABLE orders ADD COLUMN cashier_id INT NULL DEFAULT NULL AFTER user_id");
    mysqli_query($link, "ALTER TABLE orders ADD INDEX idx_cashier_id (cashier_id)");
}

$status_filter = isset($_GET['status']) && in_array($_GET['status'], ['pending', 'completed', 'cancelled'], true)
    ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) && in_array($_GET['type'], ['online', 'pos', 'all'], true) ? $_GET['type'] : 'all';

$msg = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'updated') {
    $msg = 'Order status updated successfully.';
}
if (isset($_GET['msg']) && $_GET['msg'] === 'locked') {
    $msg = 'Cannot update: order is cancelled or completed.';
}

// Handle status update (online orders only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_online_status'])) {
    $order_id = (int) $_POST['order_id'];
    $current = mysqli_fetch_assoc(mysqli_query($link, "SELECT order_status, cashier_id FROM orders WHERE id = $order_id LIMIT 1"));
    $current_status = $current['order_status'] ?? '';
    if (in_array($current_status, ['cancelled', 'completed'], true)) {
        header('Location: orders.php?msg=locked' . ($status_filter ? '&status=' . urlencode($status_filter) : '') . ($type_filter !== 'all' ? '&type=' . urlencode($type_filter) : ''));
        exit();
    }
    $new_status = mysqli_real_escape_string($link, $_POST['order_status']);
    if (in_array($new_status, ['pending', 'completed', 'cancelled'], true)) {
        // Assign this cashier to the order if not already assigned
        if (empty($current['cashier_id'])) {
            mysqli_query($link, "UPDATE orders SET order_status = '$new_status', cashier_id = $cashier_id WHERE id = $order_id");
        } else {
            mysqli_query($link, "UPDATE orders SET order_status = '$new_status' WHERE id = $order_id");
        }
        header('Location: orders.php?msg=updated' . ($status_filter ? '&status=' . urlencode($status_filter) : '') . ($type_filter !== 'all' ? '&type=' . urlencode($type_filter) : ''));
        exit();
    }
}

$orders_list = [];

if ($type_filter === 'all' || $type_filter === 'online') {
    // Show all online orders that came in during THIS cashier's shift
    $where = "o.created_at >= '$shift_started_sql' AND o.order_status != 'pending_payment'";
    if ($status_filter) {
        $where .= " AND o.order_status = '" . mysqli_real_escape_string($link, $status_filter) . "'";
    }
    $q = mysqli_query($link,
        "SELECT o.id, o.order_number, o.order_status, o.payment_method, o.payment_status,
                o.total_amount, o.created_at, o.shipping_name, o.shipping_phone, o.cashier_id,
                COALESCE(u.name, o.shipping_name) AS customer_name,
                'online' AS order_type
         FROM orders o
         LEFT JOIN users u ON o.user_id = u.id AND o.user_id > 0
         WHERE $where
         ORDER BY o.created_at DESC
         LIMIT 200"
    );
    while ($row = mysqli_fetch_assoc($q)) {
        $orders_list[] = $row;
    }
}

if ($type_filter === 'all' || $type_filter === 'pos') {
    // Show only POS orders created by THIS cashier
    $where = "cashier_id = $cashier_id";
    if ($status_filter) {
        $where .= " AND order_status = '" . mysqli_real_escape_string($link, $status_filter) . "'";
    }
    $q = mysqli_query($link,
        "SELECT id, order_number, order_status, payment_method,
                total_amount, created_at, cashier_username AS customer_name,
                'pos' AS order_type, 'paid' AS payment_status, cashier_id
         FROM pos_orders
         WHERE $where
         ORDER BY created_at DESC
         LIMIT 200"
    );
    while ($row = mysqli_fetch_assoc($q)) {
        $orders_list[] = $row;
    }
}

usort($orders_list, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});

include __DIR__ . '/includes/cashier_layout_head.php';
?>

<div class="card-custom p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-list-alt"></i> All Orders</h4>
    </div>

    <?php if ($msg): ?>
    <div class="alert <?php echo (isset($_GET['msg']) && $_GET['msg'] === 'locked') ? 'alert-warning' : 'alert-success'; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <form method="get" class="form-row align-items-end mb-4">
        <div class="form-group col-md-3">
            <label class="small font-weight-bold">Order type</label>
            <select name="type" class="form-control" onchange="this.form.submit()">
                <option value="all" <?php echo $type_filter === 'all' ? 'selected' : ''; ?>>All types</option>
                <option value="online" <?php echo $type_filter === 'online' ? 'selected' : ''; ?>>Online</option>
                <option value="pos" <?php echo $type_filter === 'pos' ? 'selected' : ''; ?>>In-Store (POS)</option>
            </select>
        </div>
        <div class="form-group col-md-3">
            <label class="small font-weight-bold">Status</label>
            <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        <div class="form-group col-md-2">
            <a href="orders.php" class="btn btn-secondary btn-block">Reset</a>
        </div>
    </form>

    <p class="text-muted small mb-3">
        <span class="<?php echo order_status_badge_class('pending'); ?>">Pending</span> = yellow &nbsp;
        <span class="<?php echo order_status_badge_class('completed'); ?>">Completed</span> = green
    </p>

    <div class="table-responsive">
        <table class="table table-hover table-orders table-bordered mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Type</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders_list)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No orders found.</td></tr>
                <?php else: ?>
                <?php foreach ($orders_list as $order): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                    <td>
                        <?php if ($order['order_type'] === 'pos'): ?>
                            <span class="type-badge-pos">In-Store</span>
                        <?php else: ?>
                            <span class="type-badge-online">Online</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($order['customer_name'] ?: 'Walk-in'); ?>
                        <?php if (!empty($order['shipping_phone'])): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($order['shipping_phone']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                    <td>
                        <?php
                        $payment_labels = [
                            'cash_on_delivery' => 'Cash On Delivery',
                            'paypal' => 'PayPal',
                            'credit_card' => 'Credit Card',
                            'debit_card' => 'Debit Card',
                            'cash' => 'Cash'
                        ];
                        $pm = $order['payment_method'] ?? 'cash';
                        echo htmlspecialchars($payment_labels[$pm] ?? ucfirst(str_replace('_', ' ', $pm)));
                        
                        if ($order['order_type'] === 'online' && !empty($order['payment_status'])) {
                            $ps_class = '';
                            $ps_label = '';
                            switch($order['payment_status']) {
                                case 'paid':
                                    $ps_class = 'badge-success';
                                    $ps_label = 'Paid';
                                    break;
                                case 'pending':
                                    $ps_class = 'badge-warning';
                                    $ps_label = 'Pending';
                                    break;
                                case 'unpaid':
                                    $ps_class = 'badge-warning';
                                    $ps_label = 'Unpaid';
                                    break;
                                case 'failed':
                                    $ps_class = 'badge-danger';
                                    $ps_label = 'Failed';
                                    break;
                                default:
                                    $ps_class = 'badge-secondary';
                                    $ps_label = ucfirst($order['payment_status']);
                            }
                            echo '<br><span class="badge ' . $ps_class . ' badge-sm">' . $ps_label . '</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <span class="<?php echo order_status_badge_class($order['order_status']); ?>">
                            <?php echo order_status_label($order['order_status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y g:i A', strtotime($order['created_at'])); ?></td>
                    <td>
                        <?php if ($order['order_type'] === 'online'): ?>
                        <?php $online_locked = in_array($order['order_status'], ['cancelled', 'completed'], true); ?>
                        <?php if (!$online_locked): ?>
                        <form method="post" class="form-inline d-flex flex-wrap" style="gap:4px;">
                            <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                            <input type="hidden" name="update_online_status" value="1">
                            <select name="order_status" class="form-control form-control-sm" style="width:auto;">
                                <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="completed" <?php echo $order['order_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Update</button>
                        </form>
                        <?php else: ?>
                        <span class="text-muted small"><i class="fas fa-lock"></i> Locked</span>
                        <?php endif; ?>
                        <a href="view_order.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-sm btn-outline-info mt-1">View</a>
                        <?php else: ?>
                        <a href="view_pos_order.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-sm btn-outline-info">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/cashier_layout_foot.php'; ?>
