<?php
require_once __DIR__ . '/includes/cashier_auth.php';
require_once __DIR__ . '/includes/order_status.php';

$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$order_id) {
    header('Location: orders.php');
    exit();
}

$order = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM pos_orders WHERE id = $order_id"));
if (!$order) {
    header('Location: orders.php');
    exit();
}

$items = mysqli_query($link,
    "SELECT poi.*, m.menu_name FROM pos_order_items poi
     JOIN menu m ON poi.menu_id = m.id WHERE poi.pos_order_id = $order_id"
);

$page_title = 'POS ' . $order['order_number'];
include __DIR__ . '/includes/cashier_layout_head.php';
?>

<div class="card-custom p-4">
    <a href="orders.php" class="btn btn-sm btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to orders</a>
    <h4>Order #<?php echo htmlspecialchars($order['order_number']); ?></h4>
    <span class="type-badge-pos">In-Store</span>
    <span class="<?php echo order_status_badge_class($order['order_status']); ?> ml-2"><?php echo order_status_label($order['order_status']); ?></span>

    <p class="mt-3 mb-1"><strong>Cashier:</strong> <?php echo htmlspecialchars($order['cashier_username']); ?></p>
    <p class="text-muted small"><?php echo date('M d, Y g:i A', strtotime($order['created_at'])); ?></p>

    <table class="table table-bordered mt-3">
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
    </table>

    <div class="row mt-2">
        <div class="col-6">Subtotal</div><div class="col-6 text-right">₱<?php echo number_format($order['subtotal'], 2); ?></div>
        <div class="col-6">Tax</div><div class="col-6 text-right">₱<?php echo number_format($order['tax'], 2); ?></div>
        <div class="col-6">Service</div><div class="col-6 text-right">₱<?php echo number_format($order['service_charge'], 2); ?></div>
        <div class="col-6"><strong>Total</strong></div><div class="col-6 text-right"><strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong></div>
        <?php if (!empty($order['cash_paid'])): ?>
        <div class="col-6">Cash paid</div><div class="col-6 text-right">₱<?php echo number_format($order['cash_paid'], 2); ?></div>
        <div class="col-6">Change</div><div class="col-6 text-right">₱<?php echo number_format($order['change_amount'], 2); ?></div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/cashier_layout_foot.php'; ?>
