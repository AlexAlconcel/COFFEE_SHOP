<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/../includes/pos_orders_helper.php';
require_once __DIR__ . '/../includes/pos_receipt.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$type = isset($_GET['type']) ? strtolower($_GET['type']) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$auto_print = !empty($_GET['print']);

if ($id <= 0 || !in_array($type, ['online', 'pos'], true)) {
    die('Invalid receipt request.');
}

pos_orders_ensure_schema($link);

$store_name = 'Driftwood Coffee';
$receipt_styles = <<<'CSS'
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
        .receipt-wrap { max-width: 420px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,.1); padding: 28px; }
        .receipt-header { text-align: center; border-bottom: 2px solid #4ca1af; padding-bottom: 16px; margin-bottom: 16px; }
        .receipt-header h1 { margin: 0 0 6px; font-size: 22px; color: #2c3e50; }
        .receipt-header p { margin: 4px 0; color: #666; font-size: 13px; }
        .item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #e0e0e0; font-size: 14px; }
        .item-name { flex: 1; padding-right: 8px; }
        .item-meta { font-size: 12px; color: #888; }
        .summary { margin-top: 16px; border-top: 2px solid #4ca1af; padding-top: 12px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 14px; }
        .summary-row.total { font-weight: 700; font-size: 17px; color: #4ca1af; margin-top: 8px; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #888; }
        .toolbar { text-align: center; margin-top: 20px; }
        .btn { display: inline-block; padding: 10px 22px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; margin: 4px; text-decoration: none; font-size: 14px; }
        .btn-print { background: #4ca1af; color: #fff; }
        .btn-back { background: #6c757d; color: #fff; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-wrap { box-shadow: none; border-radius: 0; max-width: 100%; }
            .toolbar { display: none; }
        }
CSS;

if ($type === 'pos') {
    $receipt_data = pos_receipt_fetch($link, $id);
    if (!$receipt_data) {
        die('POS order not found.');
    }
    $order = $receipt_data['order'];
    $items = $receipt_data['items'];
    $receipt_title = 'POS / In-Store Receipt';
    $back_url = 'view_pos_order.php?id=' . $id;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($store_name); ?> — Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style><?php echo $receipt_styles; ?></style>
</head>
<body>
    <div class="receipt-wrap">
        <div class="receipt-header">
            <h1><?php echo htmlspecialchars($store_name); ?></h1>
            <p><?php echo htmlspecialchars($receipt_title); ?></p>
            <p><strong>Order #:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Date:</strong> <?php echo date('M d, Y g:i A', strtotime($order['created_at'])); ?></p>
            <p><strong>Cashier:</strong> <?php echo htmlspecialchars($order['cashier_username']); ?></p>
        </div>

        <?php foreach ($items as $item): ?>
        <div class="item">
            <div class="item-name">
                <?php echo htmlspecialchars(pos_receipt_item_label($item)); ?>
                <div class="item-meta">
                    Qty: <?php echo (int) $item['quantity']; ?>
                    × ₱<?php echo number_format($item['price'], 2); ?>
                </div>
            </div>
            <div>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
        </div>
        <?php endforeach; ?>

        <div class="summary">
            <div class="summary-row"><span>Subtotal</span><span>₱<?php echo number_format((float) $order['subtotal'], 2); ?></span></div>
            <div class="summary-row"><span>Tax</span><span>₱<?php echo number_format((float) $order['tax'], 2); ?></span></div>
            <div class="summary-row"><span>Service charge</span><span>₱<?php echo number_format((float) $order['service_charge'], 2); ?></span></div>
            <div class="summary-row total"><span>Total</span><span>₱<?php echo number_format($order['total_amount'], 2); ?></span></div>
            <div class="summary-row"><span>Payment</span><span><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'] ?? 'cash')); ?></span></div>
            <div class="summary-row"><span>Status</span><span><?php echo ucfirst($order['order_status']); ?></span></div>
            <?php if (!empty($order['cash_paid'])): ?>
            <div class="summary-row"><span>Cash paid</span><span>₱<?php echo number_format((float) $order['cash_paid'], 2); ?></span></div>
            <div class="summary-row"><span>Change</span><span>₱<?php echo number_format((float) $order['change_amount'], 2); ?></span></div>
            <?php endif; ?>
        </div>

        <div class="footer">
            <p>Thank you for your purchase!</p>
        </div>

        <div class="toolbar">
            <button type="button" class="btn btn-print" onclick="window.print()">Print Receipt</button>
            <a href="<?php echo htmlspecialchars($back_url); ?>" class="btn btn-back">Back to order</a>
        </div>
    </div>
    <?php if ($auto_print): ?>
    <script>window.addEventListener('load', function() { window.print(); });</script>
    <?php endif; ?>
</body>
</html>
    <?php
    exit;
}

$receipt_title = 'Online Order Receipt';
$shipping_fee = 50.00;
$back_url = 'view_order.php?id=' . $id;
$order = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT o.*, COALESCE(u.name, o.shipping_name) AS customer_name,
            COALESCE(u.email, o.shipping_email) AS customer_email,
            COALESCE(u.phone, o.shipping_phone) AS customer_phone
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id AND o.user_id > 0
     WHERE o.id = $id"
));
if (!$order) {
    die('Online order not found.');
}
$items = [];
$items_res = mysqli_query($link,
    "SELECT oi.*, m.menu_name
     FROM order_items oi
     JOIN menu m ON oi.menu_id = m.id
     WHERE oi.order_id = $id"
);
while ($items_res && ($row = mysqli_fetch_assoc($items_res))) {
    $items[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($store_name); ?> — Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style><?php echo $receipt_styles; ?></style>
</head>
<body>
    <div class="receipt-wrap">
        <div class="receipt-header">
            <h1><?php echo htmlspecialchars($store_name); ?></h1>
            <p><?php echo htmlspecialchars($receipt_title); ?></p>
            <p><strong>Order #:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Date:</strong> <?php echo date('M d, Y g:i A', strtotime($order['created_at'])); ?></p>
            <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
        </div>

        <?php foreach ($items as $item): ?>
        <div class="item">
            <div class="item-name">
                <?php echo htmlspecialchars($item['menu_name']); ?>
                <div class="item-meta">
                    Qty: <?php echo (int) $item['quantity']; ?>
                    × ₱<?php echo number_format($item['price'], 2); ?>
                </div>
            </div>
            <div>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
        </div>
        <?php endforeach; ?>

        <div class="summary">
            <?php
            $subtotal = 0;
            foreach ($items as $it) {
                $subtotal += $it['price'] * $it['quantity'];
            }
            ?>
            <div class="summary-row"><span>Subtotal</span><span>₱<?php echo number_format($subtotal, 2); ?></span></div>
            <div class="summary-row"><span>Shipping</span><span>₱<?php echo number_format($shipping_fee, 2); ?></span></div>
            <div class="summary-row total"><span>Total</span><span>₱<?php echo number_format($order['total_amount'], 2); ?></span></div>
            <div class="summary-row"><span>Payment</span><span><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'] ?? 'cash')); ?></span></div>
            <div class="summary-row"><span>Status</span><span><?php echo ucfirst($order['order_status']); ?></span></div>
        </div>

        <div class="footer">
            <p>Thank you for your purchase!</p>
        </div>

        <div class="toolbar">
            <button type="button" class="btn btn-print" onclick="window.print()">Print Receipt</button>
            <a href="<?php echo htmlspecialchars($back_url); ?>" class="btn btn-back">Back to order</a>
        </div>
    </div>
    <?php if ($auto_print): ?>
    <script>window.addEventListener('load', function() { window.print(); });</script>
    <?php endif; ?>
</body>
</html>
