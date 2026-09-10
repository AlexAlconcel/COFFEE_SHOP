<?php
session_start();
include '../admin/connections.php';
require_once __DIR__ . '/../includes/online_orders_helper.php';
online_orders_ensure_schema($link);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = (int) $_GET['order_id'];

$order_query = mysqli_query(
    $link,
    "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id"
);

if (!$order_query || mysqli_num_rows($order_query) === 0) {
    header("Location: index.php");
    exit();
}

$order = mysqli_fetch_array($order_query);

if (isset($_GET['action'])) {
    $action = $_GET['action'];

    if ($action === 'cancel' && online_order_user_can_cancel($order)) {
        mysqli_query(
            $link,
            "UPDATE orders SET order_status = 'cancelled', payment_status = 'failed'
             WHERE id = $order_id AND user_id = $user_id"
        );
        header("Location: order_confirmation.php?order_id=$order_id");
        exit();
    }

}

$order_query = mysqli_query(
    $link,
    "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id"
);
$order = mysqli_fetch_array($order_query);

include 'header.php';

// Get order items
$items_query = mysqli_query(
    $link,
    "SELECT oi.*, m.menu_name, m.menu_image
     FROM order_items oi
     JOIN menu m ON oi.menu_id = m.id
     WHERE oi.order_id = '$order_id'"
) or die(mysqli_error($link));

$items = [];
$subtotal = 0;

while ($row = mysqli_fetch_array($items_query)) {

    $item_total = $row['price'] * $row['quantity'];
    $subtotal += $item_total;

    $row['item_total'] = $item_total;
    $items[] = $row;
}

$shipping_fee = 50;
$total = $subtotal + $shipping_fee;
?>

<!-- Page Title -->
<section class="page-title" style="background-image:url(assets/images/background/11.jpg)">
    <div class="auto-container">

        <h1>Order Confirmation</h1>

        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Order Confirmation</li>
        </ul>

    </div>
</section>

<!-- Order Confirmation -->
<section class="order-confirmation-section">

    <div class="auto-container">

        <div class="confirmation-card">

            <!-- HEADER -->
            <div class="confirmation-header <?php echo ($order['order_status'] == 'cancelled') ? 'cancelled' : (($order['order_status'] == 'pending_payment') ? 'warning' : 'success'); ?>">

                <div class="icon-box">
                    <i class="<?php echo ($order['order_status'] == 'cancelled') ? 'fas fa-times-circle' : (($order['order_status'] == 'pending_payment') ? 'fas fa-clock' : 'fas fa-check-circle'); ?>"></i>
                </div>

                <h2>
                    <?php
                    if ($order['order_status'] == 'cancelled') {
                        echo 'Order Cancelled';
                    } elseif ($order['order_status'] == 'pending_payment') {
                        echo 'Payment Required';
                    } elseif (isset($_GET['payment_success'])) {
                        echo 'Payment Successful!';
                    } else {
                        echo 'Order Placed Successfully!';
                    }
                    ?>
                </h2>

                <p>
                    <?php
                    if ($order['order_status'] == 'cancelled') {
                        echo 'Your order has been cancelled.';
                    } elseif ($order['order_status'] == 'pending_payment') {
                        echo 'Your order has been created but payment is still pending. Please complete your payment to confirm the order.';
                    } elseif (isset($_GET['payment_success'])) {
                        echo 'Your payment has been processed successfully! Your order is now confirmed and will be processed by our team shortly.';
                    } elseif ($order['order_status'] == 'processing') {
                        echo 'Your order has been confirmed by the store. You can confirm receipt from My Orders when it arrives.';
                    } elseif ($order['order_status'] == 'completed') {
                        echo 'This order is complete. Thank you for your purchase!';
                    } else {
                        echo 'Thank you for your order. Your order has been received and will be processed shortly.';
                    }
                    ?>
                </p>

            </div>

            <!-- CONTENT -->
            <div class="confirmation-content">

                <!-- ORDER INFO -->
                <div class="info-grid">

                    <div class="info-card">
                        <h5>Order Number</h5>
                        <p><?php echo $order['order_number']; ?></p>
                    </div>

                    <div class="info-card">
                        <h5>Date</h5>
                        <p><?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                    </div>

                    <div class="info-card">
                        <h5>Payment Method</h5>

                        <p>
                            <?php
                            $payment_labels = [
                                'cash_on_delivery' => 'Cash On Delivery',
                                'paypal' => 'PayPal',
                                'credit_card' => 'Credit Card',
                                'debit_card' => 'Debit Card'
                            ];
                            echo $payment_labels[$order['payment_method']] ?? ucwords(str_replace('_', ' ', $order['payment_method']));
                            ?>
                        </p>

                    </div>

                    <div class="info-card">

                        <h5>Payment Status</h5>

                        <?php
                        echo '<span class="status-badge ' . online_order_payment_badge_class($order) . '">'
                            . htmlspecialchars(online_order_payment_label($order)) . '</span>';
                        ?>

                    </div>

                    <div class="info-card">
                        <h5>Order Status</h5>
                        <?php
                        echo '<span class="status-badge ' . online_order_status_badge_class($order) . '">'
                            . htmlspecialchars(online_order_status_label($order)) . '</span>';
                        ?>
                    </div>

                </div>

                <!-- ORDER ITEMS -->
                <div class="order-items">

                    <h3>Order Details</h3>

                    <div class="table-responsive">

                        <table class="table">

                            <thead>

                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($items as $item) { ?>

                                <tr>

                                    <td>

                                        <div class="product-info">

                                            <img
                                                src="<?php echo '../admin/' . $item['menu_image']; ?>"
                                                alt="<?php echo htmlspecialchars($item['menu_name']); ?>"
                                            >

                                            <div>
                                                <h6><?php echo htmlspecialchars($item['menu_name']); ?></h6>
                                            </div>

                                        </div>

                                    </td>

                                    <td class="text-center">
                                        <?php echo $item['quantity']; ?>
                                    </td>

                                    <td class="text-end">
                                        ₱<?php echo number_format($item['price'], 2); ?>
                                    </td>

                                    <td class="text-end">
                                        ₱<?php echo number_format($item['item_total'], 2); ?>
                                    </td>

                                </tr>

                                <?php } ?>

                            </tbody>

                            <tfoot>

                                <tr>

                                    <th colspan="3" class="text-end">Subtotal</th>

                                    <td class="text-end">
                                        ₱<?php echo number_format($subtotal, 2); ?>
                                    </td>

                                </tr>

                                <tr>

                                    <th colspan="3" class="text-end">Shipping</th>

                                    <td class="text-end">
                                        ₱<?php echo number_format($shipping_fee, 2); ?>
                                    </td>

                                </tr>

                                <tr class="grand-total">

                                    <th colspan="3" class="text-end">Total</th>

                                    <td class="text-end">
                                        ₱<?php echo number_format($total, 2); ?>
                                    </td>

                                </tr>

                            </tfoot>

                        </table>

                    </div>

                </div>

                <!-- SHIPPING + NOTES -->
                <div class="details-grid">

                    <div class="details-card">

                        <h4>Shipping Address</h4>

                        <ul>

                            <li>
                                <strong><?php echo $order['shipping_name']; ?></strong>
                            </li>

                            <li><?php echo $order['shipping_address']; ?></li>

                            <li>
                                <?php
                                echo $order['shipping_city'] . ', ' .
                                     $order['shipping_state'] . ' ' .
                                     $order['shipping_zip_code'];
                                ?>
                            </li>

                            <li><?php echo $order['shipping_country']; ?></li>

                            <li>
                                <strong>Email:</strong>
                                <?php echo $order['shipping_email']; ?>
                            </li>

                            <li>
                                <strong>Phone:</strong>
                                <?php echo $order['shipping_phone']; ?>
                            </li>

                        </ul>

                    </div>

                    <div class="details-card">

                        <h4>Order Notes</h4>

                        <?php if (!empty($order['notes'])) { ?>

                            <p>
                                <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                            </p>

                        <?php } else { ?>

                            <p class="muted">No notes provided.</p>

                        <?php } ?>

                    </div>

                </div>

                <!-- ACTION BUTTONS -->
                <div class="text-center mt-4">

                    <div class="d-flex flex-wrap justify-content-center align-items-center action-buttons">

                        <?php if (online_order_user_can_cancel($order)): ?>
                        <a href="order_confirmation.php?order_id=<?php echo $order_id; ?>&action=cancel"
                           class="theme-btn btn-style-one1 action-btn danger-outline-btn"
                           data-confirm="Are you sure you want to cancel this order?">
                            <i class="fas fa-times-circle" style="margin-right:10px;"></i>
                            Cancel Order
                        </a>
                        <?php endif; ?>

                        <a href="index.php" class="theme-btn btn-style-one1 action-btn secondary-btn">
                            <i class="fas fa-shopping-bag" style="margin-right:10px;"></i>
                            Continue Shopping
                        </a>

                        <a href="orders.php" class="theme-btn btn-style-one1 action-btn secondary-btn">
                            <i class="fas fa-list-alt" style="margin-right:10px;"></i>
                            View All Orders
                        </a>

                    </div>

                </div>

            </div>
        </div>
    </div>
</section>

<style>

:root{
    --coffee-brown:#C68642;
    --coffee-brown-dark:#a86f35;
    --coffee-title:#5c4033;
    --coffee-shadow:rgba(198,134,66,0.35);
    --coffee-shadow-hover:rgba(168,111,53,0.45);
}

body{
    background:rgba(241,241,241,0.8);
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

/* SECTION */
.order-confirmation-section{
    padding:60px 0;
}

/* CARD */
.confirmation-card{
    background:#fff;
    border-radius:14px;
    overflow:hidden;
    box-shadow:
        0 10px 25px rgba(0,0,0,0.12),
        0 6px 10px rgba(0,0,0,0.08);
}

/* HEADER */
.confirmation-header{
    padding:50px 20px;
    text-align:center;
    color:#fff;
}

.confirmation-header.success{
    background:#28a745;
}

.confirmation-header.cancelled{
    background:#dc3545;
}

.confirmation-header .icon-box{
    margin-bottom:15px;
}

.confirmation-header .icon-box i{
    font-size:65px;
}

.confirmation-header h2{
    margin-bottom:10px;
    font-weight:700;
}

.confirmation-header p{
    margin:0;
    font-size:16px;
}

/* CONTENT */
.confirmation-content{
    padding:40px;
}

/* INFO GRID */
.info-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:40px;
}

.info-card{
    background:#f8f8f8;
    border-radius:10px;
    padding:20px;
    transition:all .3s ease;
}

.info-card:hover{
    transform:translateY(-5px);
    box-shadow:0 8px 20px rgba(0,0,0,0.12);
}

.info-card h5{
    margin-bottom:10px;
    color:#777;
    font-size:15px;
}

.info-card p{
    margin:0;
    font-weight:700;
    color:#222;
}

/* BADGES */
.status-badge{
    display:inline-block;
    padding:8px 16px;
    border-radius:30px;
    font-weight:600;
    font-size:14px;
}

.success-badge{
    background:#28a745;
    color:#fff;
}

.danger-badge{
    background:#dc3545;
    color:#fff;
}

.warning-badge{
    background:#ffc107;
    color:#222;
}

/* TABLE */
.order-items{
    margin-bottom:50px;
}

.order-items h3{
    margin-bottom:20px;
    color:var(--coffee-title);
}

.table{
    width:100%;
}

.table thead{
    background:#f8f8f8;
}

.table th,
.table td{
    padding:16px;
    vertical-align:middle;
}

.product-info{
    display:flex;
    align-items:center;
}

.product-info img{
    width:65px;
    height:65px;
    object-fit:cover;
    border-radius:8px;
    margin-right:15px;
}

.grand-total td,
.grand-total th{
    font-size:18px;
    font-weight:700;
}

/* DETAILS */
.details-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(300px,1fr));
    gap:25px;
    margin-bottom:40px;
}

.details-card{
    background:#f8f8f8;
    border-radius:12px;
    padding:25px;
}

.details-card h4{
    margin-bottom:20px;
    color:var(--coffee-title);
}

.details-card ul{
    list-style:none;
    padding:0;
    margin:0;
}

.details-card ul li{
    margin-bottom:10px;
}

.muted{
    color:#777;
}

/* BUTTON CONTAINER */
.action-buttons{
    gap:20px;
}

/* BUTTONS */
.theme-btn.btn-style-one1.action-btn{
    background-color:var(--coffee-brown)!important;
    color:#fff!important;
    border:2px solid var(--coffee-brown)!important;
    padding:12px 28px;
    border-radius:6px;
    font-weight:600;
    transition:all 0.4s ease,transform 0.3s ease;
    text-transform:uppercase;
    letter-spacing:0.5px;
    box-shadow:0 6px 14px var(--coffee-shadow);
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:240px;
    text-decoration:none;
}

/* PRIMARY BUTTON HOVER */
.theme-btn.btn-style-one1.action-btn:hover{
    background-color:#fff!important;
    color:var(--coffee-brown)!important;
    border-color:var(--coffee-brown)!important;
    box-shadow:0 10px 22px var(--coffee-shadow-hover);
    transform:translateY(-3px);
}

/* SECONDARY BUTTON */
.secondary-btn{
    background:#fff!important;
    color:var(--coffee-brown)!important;
    border:2px solid var(--coffee-brown)!important;
    box-shadow:none!important;
}

/* SECONDARY BUTTON HOVER */
.secondary-btn:hover{
    background:var(--coffee-brown)!important;
    color:#fff!important;
    box-shadow:0 10px 22px var(--coffee-shadow-hover)!important;
}

.danger-outline-btn{
    background:#fff!important;
    color:#dc3545!important;
    border:2px solid #dc3545!important;
    box-shadow:none!important;
}

.danger-outline-btn:hover{
    background:#dc3545!important;
    color:#fff!important;
}

/* RESPONSIVE */
@media(max-width:768px){

    .confirmation-content{
        padding:25px;
    }

    .theme-btn.btn-style-one1.action-btn{
        width:100%;
    }

    .action-buttons{
        gap:15px;
    }

}

</style>

<?php include 'footer.php'; ?>