<?php
/**
 * Shared POS receipt HTML (matches cashier POS modal + print layout).
 */

require_once __DIR__ . '/pos_orders_helper.php';

function pos_receipt_logo_url($from_admin = true)
{
    if (file_exists(__DIR__ . '/../cashier/images/logocoffee.png')) {
        return $from_admin ? '../cashier/images/logocoffee.png' : 'images/logocoffee.png';
    }
    return $from_admin ? '../user/assets/images/logocoffee.png' : '../user/assets/images/logocoffee.png';
}

function pos_receipt_fetch($link, $order_id)
{
    pos_orders_ensure_schema($link);
    $order_id = (int) $order_id;
    $order = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM pos_orders WHERE id = $order_id"));
    if (!$order) {
        return null;
    }

    $has_size = pos_order_items_have_serving_size($link);
    $size_col = $has_size ? ', poi.serving_size' : '';
    $res = mysqli_query($link,
        "SELECT poi.*, m.menu_name $size_col
         FROM pos_order_items poi
         INNER JOIN menu m ON poi.menu_id = m.id
         WHERE poi.pos_order_id = $order_id
         ORDER BY poi.id ASC"
    );
    $items = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $items[] = $row;
    }

    return ['order' => $order, 'items' => $items];
}

function pos_receipt_format_date($datetime)
{
    return date('n/j/Y, g:i:s A', strtotime($datetime));
}

function pos_receipt_item_label($item)
{
    $name = $item['menu_name'] ?? 'Item';
    if (!empty($item['serving_size'])) {
        $name .= ' (' . ucfirst($item['serving_size']) . ')';
    }
    return $name;
}

function pos_receipt_render_html(array $data, array $options = [])
{
    $order = $data['order'];
    $items = $data['items'];
    $from_admin = !isset($options['from_admin']) || $options['from_admin'];
    $logo = $options['logo_url'] ?? pos_receipt_logo_url($from_admin);

    $payment = ucfirst($order['payment_method'] ?? 'cash');
    $status = ucfirst($order['order_status'] ?? 'completed');
    $cash_paid = isset($order['cash_paid']) ? (float) $order['cash_paid'] : 0;
    $change = isset($order['change_amount']) ? (float) $order['change_amount'] : 0;

    ob_start();
    ?>
    <div class="receipt-container">
        <div class="receipt-header text-center">
            <img src="<?php echo htmlspecialchars($logo); ?>" alt="Driftwood Coffee" style="height: 50px; margin-bottom: 15px;">
            <h2>Driftwood Coffee</h2>
            <p>Point of Sale Receipt</p>
            <p><strong>Order #:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Date:</strong> <?php echo pos_receipt_format_date($order['created_at']); ?></p>
            <p><strong>Cashier:</strong> <?php echo htmlspecialchars($order['cashier_username']); ?></p>
        </div>

        <div class="receipt-body">
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(pos_receipt_item_label($item)); ?></td>
                        <td class="text-center"><?php echo (int) $item['quantity']; ?></td>
                        <td class="text-right">₱<?php echo number_format((float) $item['price'], 2); ?></td>
                        <td class="text-right">₱<?php echo number_format((float) $item['price'] * (int) $item['quantity'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="receipt-summary mt-3">
            <div class="row">
                <div class="col-8">Subtotal:</div>
                <div class="col-4 text-right">₱<?php echo number_format((float) $order['subtotal'], 2); ?></div>
            </div>
            <div class="row">
                <div class="col-8">Tax (10%):</div>
                <div class="col-4 text-right">₱<?php echo number_format((float) $order['tax'], 2); ?></div>
            </div>
            <div class="row">
                <div class="col-8">Service Charge (5%):</div>
                <div class="col-4 text-right">₱<?php echo number_format((float) $order['service_charge'], 2); ?></div>
            </div>
            <hr>
            <div class="row font-weight-bold">
                <div class="col-8">Total:</div>
                <div class="col-4 text-right">₱<?php echo number_format((float) $order['total_amount'], 2); ?></div>
            </div>
            <div class="row mt-2">
                <div class="col-8">Cash Paid:</div>
                <div class="col-4 text-right">₱<?php echo number_format($cash_paid, 2); ?></div>
            </div>
            <div class="row font-weight-bold text-success">
                <div class="col-8">Change:</div>
                <div class="col-4 text-right">₱<?php echo number_format($change, 2); ?></div>
            </div>
        </div>

        <div class="receipt-footer text-center mt-4">
            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($payment); ?></p>
            <p><strong>Order Status:</strong> <?php echo htmlspecialchars($status); ?></p>
            <p>Thank you for your purchase!</p>
            <p>Please come again!</p>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function pos_receipt_screen_styles()
{
    return <<<'CSS'
.pos-receipt-modal .modal-header {
    background: linear-gradient(135deg, #4ca1af 0%, #2c3e50 100%);
    color: #fff;
}
.pos-receipt-modal .modal-header .close {
    color: #fff;
    opacity: 1;
    text-shadow: none;
}
.pos-receipt-modal .modal-title {
    font-weight: 600;
}
.pos-receipt-modal .receipt-container {
    background: #fff;
    border-radius: 15px;
    padding: 10px 5px;
}
.pos-receipt-modal .receipt-header {
    text-align: center;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 2px solid #4ca1af;
}
.pos-receipt-modal .receipt-header h2 {
    color: #4ca1af;
    margin-bottom: 8px;
    font-size: 1.5rem;
}
.pos-receipt-modal .receipt-footer {
    text-align: center;
    margin-top: 24px;
    padding-top: 16px;
    border-top: 1px solid #ddd;
    color: #666;
    font-size: 14px;
}
.pos-receipt-modal .table thead th {
    background: #4ca1af;
    color: #fff;
    border: none;
}
.pos-receipt-modal .modal-footer .btn {
    border-radius: 25px;
    padding: 10px 22px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.pos-receipt-modal .modal-footer .btn-print-receipt {
    background: linear-gradient(135deg, #4ca1af 0%, #2c3e50 100%);
    border: none;
    color: #fff;
}
.pos-receipt-modal .modal-footer .btn-close-receipt {
    background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
    border: none;
    color: #fff;
}
CSS;
}

function pos_receipt_print_styles()
{
    return <<<'CSS'
body { font-family: Arial, sans-serif; margin: 20px; padding: 0; background: white; }
.receipt-container { max-width: 400px; margin: 0 auto; background: white; padding: 20px; border: 1px solid #ddd; }
.receipt-header { text-align: center; margin-bottom: 20px; }
.receipt-body { margin-bottom: 20px; }
.receipt-summary { margin-bottom: 20px; }
.receipt-footer { text-align: center; font-size: 12px; margin-top: 20px; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 5px; text-align: left; border-bottom: 1px solid #eee; }
th { border-bottom: 1px solid #ddd; background: #f8f9fa; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.font-weight-bold { font-weight: bold; }
.text-success { color: #28a745; }
hr { border: 1px solid #ddd; margin: 10px 0; }
.row { display: flex; flex-wrap: wrap; margin-bottom: 4px; }
.col-8 { flex: 0 0 66.666%; max-width: 66.666%; }
.col-4 { flex: 0 0 33.333%; max-width: 33.333%; }
.mt-2 { margin-top: 8px; }
.mt-3 { margin-top: 12px; }
.mt-4 { margin-top: 16px; }
@media print {
    body { margin: 0; }
    .receipt-container { border: none; box-shadow: none; }
    .no-print { display: none !important; }
}
CSS;
}
