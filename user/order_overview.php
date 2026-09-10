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

// Check if this is a GCash order
if ($order['payment_method'] != 'gcash') {
    header("Location: order_confirmation.php?order_id=$order_id");
    exit();
}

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

// Check if payment success message should be shown
$show_payment_success = isset($_SESSION['payment_success']) && $_SESSION['payment_success'] === true;
if ($show_payment_success) {
    unset($_SESSION['payment_success']);
}
?>

<!-- Page Title -->
<section class="page-title" style="background-image:url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Order Overview</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Order Overview</li>
        </ul>
    </div>
</section>

<!-- Order Overview -->
<section class="order-confirmation-section">
    <div class="auto-container">
        <div class="confirmation-card">

            <!-- HEADER -->
            <div class="confirmation-header success">
                <div class="icon-box">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2>Payment Successful!</h2>
                <p>Your GCash payment has been processed successfully! Your order is now confirmed and will be processed by our team shortly.</p>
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
                        <p><span style="color: #007DFF; font-weight: 700;">GCash</span></p>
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
                                            <img src="<?php echo '../admin/' . $item['menu_image']; ?>" 
                                                 alt="<?php echo htmlspecialchars($item['menu_name']); ?>">
                                            <div>
                                                <h6><?php echo htmlspecialchars($item['menu_name']); ?></h6>
                                                <?php if (!empty($item['serving_size']) && $item['serving_size'] != 'medium'): ?>
                                                <small style="color: #999;">(<?php echo ucfirst($item['serving_size']); ?>)</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                    <td class="text-end">₱<?php echo number_format($item['price'], 2); ?></td>
                                    <td class="text-end">₱<?php echo number_format($item['item_total'], 2); ?></td>
                                </tr>
                                <?php } ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Subtotal</th>
                                    <td class="text-end">₱<?php echo number_format($subtotal, 2); ?></td>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Shipping</th>
                                    <td class="text-end">₱<?php echo number_format($shipping_fee, 2); ?></td>
                                </tr>
                                <tr class="grand-total">
                                    <th colspan="3" class="text-end">Total</th>
                                    <td class="text-end">₱<?php echo number_format($total, 2); ?></td>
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
                            <li><strong><?php echo $order['shipping_name']; ?></strong></li>
                            <li><?php echo $order['shipping_address']; ?></li>
                            <li><?php echo $order['shipping_city'] . ', ' . $order['shipping_state'] . ' ' . $order['shipping_zip_code']; ?></li>
                            <li><strong>Email:</strong> <?php echo $order['shipping_email']; ?></li>
                            <li><strong>Phone:</strong> <?php echo $order['shipping_phone']; ?></li>
                        </ul>
                    </div>

                    <div class="details-card">
                        <h4>Order Notes</h4>
                        <?php if (!empty($order['notes'])) { ?>
                            <p><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
                        <?php } else { ?>
                            <p class="muted">No notes provided.</p>
                        <?php } ?>
                    </div>
                </div>

                <!-- ACTION BUTTONS -->
                <div class="text-center mt-4">
                    <div class="d-flex flex-wrap justify-content-center align-items-center action-buttons">
                        <a href="index.php" class="theme-btn btn-style-one1 action-btn secondary-btn">
                            <i class="fas fa-shopping-bag" style="margin-right:10px;"></i>
                            Continue Shopping
                        </a>
                        <a href="orders.php" class="theme-btn btn-style-one1 action-btn">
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

.order-confirmation-section{
    padding:60px 0;
}

.confirmation-card{
    background:#fff;
    border-radius:14px;
    overflow:hidden;
    box-shadow:0 10px 25px rgba(0,0,0,0.12), 0 6px 10px rgba(0,0,0,0.08);
}

.confirmation-header{
    padding:50px 20px;
    text-align:center;
    color:#fff;
}

.confirmation-header.success{
    background:#28a745;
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

.confirmation-content{
    padding:40px;
}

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

.table th, .table td{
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

.grand-total td, .grand-total th{
    font-size:18px;
    font-weight:700;
}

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

.action-buttons{
    gap:20px;
}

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

.theme-btn.btn-style-one1.action-btn:hover{
    background-color:#fff!important;
    color:var(--coffee-brown)!important;
    border-color:var(--coffee-brown)!important;
    box-shadow:0 10px 22px var(--coffee-shadow-hover);
    transform:translateY(-3px);
}

.secondary-btn{
    background:#fff!important;
    color:var(--coffee-brown)!important;
    border:2px solid var(--coffee-brown)!important;
    box-shadow:none!important;
}

.secondary-btn:hover{
    background:var(--coffee-brown)!important;
    color:#fff!important;
    box-shadow:0 10px 22px var(--coffee-shadow-hover)!important;
}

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
