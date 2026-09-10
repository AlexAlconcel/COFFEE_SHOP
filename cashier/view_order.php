<?php
require_once __DIR__ . '/includes/cashier_auth.php';
require_once __DIR__ . '/includes/order_status.php';

$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$order_id) {
    header('Location: orders.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_status'])) {
    $current = mysqli_fetch_assoc(mysqli_query($link, "SELECT order_status FROM orders WHERE id = $order_id LIMIT 1"));
    $current_status = $current['order_status'] ?? '';
    if (in_array($current_status, ['cancelled', 'completed'], true)) {
        header("Location: view_order.php?id=$order_id&msg=locked");
        exit();
    }
    $new_status = mysqli_real_escape_string($link, $_POST['order_status']);
    if (in_array($new_status, ['pending', 'processing', 'completed', 'cancelled'], true)) {
        mysqli_query($link, "UPDATE orders SET order_status = '$new_status' WHERE id = $order_id");
        header("Location: view_order.php?id=$order_id&msg=updated");
        exit();
    }
}

$order = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT o.*, COALESCE(u.name, o.shipping_name) AS customer_name,
            COALESCE(u.email, o.shipping_email) AS customer_email,
            COALESCE(u.phone, o.shipping_phone) AS customer_phone
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id AND o.user_id > 0
     WHERE o.id = $order_id"
));
if (!$order) {
    header('Location: orders.php');
    exit();
}

$order_locked = in_array($order['order_status'], ['cancelled', 'completed'], true);

$items = mysqli_query($link,
    "SELECT oi.*, m.menu_name FROM order_items oi
     JOIN menu m ON oi.menu_id = m.id WHERE oi.order_id = $order_id"
);

$page_title = 'Order ' . $order['order_number'];
include __DIR__ . '/includes/cashier_layout_head.php';
?>

<div class="card-custom p-4 mb-3">
    <a href="orders.php" class="btn btn-sm btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to orders</a>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?><div class="alert alert-success">Order updated.</div><?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'locked'): ?><div class="alert alert-warning">This order is <?php echo htmlspecialchars($order['order_status']); ?> and cannot be updated.</div><?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div>
            <h4>Order #<?php echo htmlspecialchars($order['order_number']); ?></h4>
            <span class="type-badge-online">Online</span>
            <span class="<?php echo order_status_badge_class($order['order_status']); ?> ml-2"><?php echo order_status_label($order['order_status']); ?></span>
        </div>
        <?php if ($order_locked): ?>
        <p class="text-muted small mb-0"><i class="fas fa-lock"></i> Status cannot be changed (order is <?php echo htmlspecialchars($order['order_status']); ?>).</p>
        <?php else: ?>
        <form method="post" class="form-inline">
            <select name="order_status" class="form-control form-control-sm mr-2">
                <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="processing" <?php echo $order['order_status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                <option value="completed" <?php echo $order['order_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Update status</button>
        </form>
        <?php endif; ?>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <h6>Customer</h6>
            <p class="mb-1"><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
            <p class="mb-1"><?php echo htmlspecialchars($order['customer_email']); ?></p>
            <p class="mb-0"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
        </div>
        <div class="col-md-6">
            <h6>Shipping</h6>
            <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($order['shipping_address'] . ', ' . $order['shipping_city'])); ?></p>
        </div>
    </div>

    <table class="table table-bordered">
        <thead class="thead-light"><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
        <tbody>
            <?php while ($item = mysqli_fetch_assoc($items)): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['menu_name']); ?></td>
                <td><?php echo (int) $item['quantity']; ?></td>
                <td>₱<?php echo number_format($item['price'], 2); ?></td>
                <td>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="3" class="text-right">Total</th><th>₱<?php echo number_format($order['total_amount'], 2); ?></th></tr>
        </tfoot>
    </table>
    <p class="text-muted small mb-0">Payment: <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?> — <?php echo ucfirst($order['payment_status']); ?></p>
</div>

<?php include __DIR__ . '/includes/cashier_layout_foot.php'; ?>
