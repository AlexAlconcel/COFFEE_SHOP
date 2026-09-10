<?php
include 'header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if order_id is provided
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = mysqli_real_escape_string($link, $_GET['order_id']);

// Check if payment was canceled
if (isset($_GET['cancel']) && $_GET['cancel'] == 1) {
    // Update order status to canceled
    mysqli_query($link, "UPDATE orders SET order_status = 'cancelled', payment_status = 'failed' WHERE id = '$order_id' AND user_id = '$user_id'") or die(mysqli_error($link));
}

// Check if order exists and belongs to the user
$order_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'") or die(mysqli_error($link));

if (mysqli_num_rows($order_query) == 0) {
    header("Location: index.php");
    exit();
}

$order = mysqli_fetch_array($order_query);

// Get order items
$items_query = "SELECT oi.*, f.menu_name, f.menu_image 
                FROM order_items oi
                JOIN menu f ON oi.menu_id = f.id
                WHERE oi.order_id = '$order_id'";
$items_result = mysqli_query($link, $items_query) or die(mysqli_error($link));
$items = [];
$subtotal = 0;

while ($row = mysqli_fetch_array($items_result)) {
    $item_total = $row['price'] * $row['quantity'];
    $subtotal += $item_total;
    $row['item_total'] = $item_total;
    $items[] = $row;
}

$shipping_fee = 50.00;
$total = $subtotal + $shipping_fee;
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Order Confirmation</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Order Confirmation</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Order Confirmation Section -->
<section class="order-confirmation-section py-5">
    <div class="auto-container">
        <div class="card shadow border-0 rounded-lg">
            <div class="card-body p-0">
                <div class="confirmation-header <?php echo ($order['order_status'] == 'cancelled') ? 'bg-danger' : 'bg-success'; ?> text-white text-center py-4 px-3">
                    <div class="icon-box mb-3">
                        <span class="<?php echo ($order['order_status'] == 'cancelled') ? 'fas fa-times' : 'fas fa-check'; ?> fa-3x"></span>
                    </div>
                    <h2 class="mb-2"><?php echo ($order['order_status'] == 'cancelled') ? 'Order Cancelled' : 'Order Placed Successfully!'; ?></h2>
                    <div class="text">
                        <?php echo ($order['order_status'] == 'cancelled') ? 'Your order has been cancelled.' : 'Thank you for your order. Your order has been received and is now being processed.'; ?>
                    </div>
                </div>
                
                <div class="order-details p-4">
                    <!-- Order Summary -->
                    <div class="order-summary mb-5">
                        <div class="row">
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="info-card p-3 bg-light rounded h-100">
                                    <h5 class="text-muted mb-2">Order Number</h5>
                                    <p class="mb-0 fw-bold"><?php echo $order['order_number']; ?></p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="info-card p-3 bg-light rounded h-100">
                                    <h5 class="text-muted mb-2">Date</h5>
                                    <p class="mb-0 fw-bold"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="info-card p-3 bg-light rounded h-100">
                                    <h5 class="text-muted mb-2">Payment Method</h5>
                                    <p class="mb-0 fw-bold"><?php echo ($order['payment_method'] == 'cash_on_delivery') ? 'Cash On Delivery' : 'PayPal'; ?></p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="info-card p-3 bg-light rounded h-100">
                                    <h5 class="text-muted mb-2">Payment Status</h5>
                                    <?php 
                                        $status_class = '';
                                        $status_text = '';
                                        
                                        if ($order['payment_status'] == 'paid') {
                                            $status_class = 'bg-success';
                                            $status_text = 'Paid';
                                        } else if ($order['payment_status'] == 'failed') {
                                            $status_class = 'bg-danger';
                                            $status_text = 'Failed';
                                        } else {
                                            $status_class = 'bg-warning';
                                            $status_text = 'Pending';
                                        }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?> px-3 py-2"><?php echo $status_text; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <div class="order-items mb-5">
                        <h4 class="mb-4 border-bottom pb-2">Order Details</h4>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-center">Quantity</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item) { ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="product-image me-3">
                                                    <img src="<?php echo "../admin/" . $item['menu_image']; ?>" alt="<?php echo $item['menu_name']; ?>" class="rounded" style="margin-right: 10px; width: 60px; height: 60px; object-fit: cover;">
                                                </div>
                                                <div class="product-details">
                                                    <h6 class="mb-0"><?php echo $item['menu_name']; ?></h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center align-middle"><?php echo $item['quantity']; ?></td>
                                        <td class="text-end align-middle">₱<?php echo number_format($item['price'], 2); ?></td>
                                        <td class="text-end align-middle">₱<?php echo number_format($item['item_total'], 2); ?></td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3" class="text-end">Subtotal</th>
                                        <td class="text-end">₱<?php echo number_format($subtotal, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <th colspan="3" class="text-end">Shipping</th>
                                        <td class="text-end">₱<?php echo number_format($shipping_fee, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <th colspan="3" class="text-end">Total</th>
                                        <td class="text-end fw-bold">₱<?php echo number_format($total, 2); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Shipping & Order Info -->
                    <div class="row mb-5">
                        <div class="col-lg-6 mb-4 mb-lg-0">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0">Shipping Address</h5>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-2"><strong><?php echo $order['shipping_name']; ?></strong></li>
                                        <li class="mb-2"><?php echo $order['shipping_address']; ?></li>
                                        <li class="mb-2"><?php echo $order['shipping_city'] . ', ' . $order['shipping_state'] . ' ' . $order['shipping_zip_code']; ?></li>
                                        <li class="mb-2"><?php echo $order['shipping_country']; ?></li>
                                        <li class="mb-2"><strong>Email:</strong> <?php echo $order['shipping_email']; ?></li>
                                        <li><strong>Phone:</strong> <?php echo $order['shipping_phone']; ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0">Order Notes</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($order['notes'])) { ?>
                                        <p class="mb-0"><?php echo $order['notes']; ?></p>
                                    <?php } else { ?>
                                        <p class="text-muted mb-0">No notes provided.</p>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="text-center mt-4">
                        <div class="row justify-content-center">
                            <div class="col-lg-8">
                                <a href="index.php" class="btn btn-primary me-3 mb-3 mb-sm-0 px-4 py-2">
                                    <i class="fas fa-shopping-bag me-2" style="margin-right:10px"></i>Continue Shopping
                                </a>
                                <a href="orders.php" class="btn btn-outline-dark px-4 py-2">
                                    <i class="fas fa-list-alt me-2" style="margin-right:10px"></i>View All Orders
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Order Confirmation Section -->

<style>
.order-confirmation-section {
    background-color: #f8f9fa;
    padding: 60px 0;
}
.confirmation-header {
    border-radius: 8px 8px 0 0;
}
.bg-success {
    background-color: #28a745 !important;
}
.bg-danger {
    background-color: #dc3545 !important;
}
.bg-warning {
    background-color: #ffc107 !important;
    color: #212529 !important;
}
.info-card {
    transition: all 0.3s ease;
}
.info-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.15);
}
.btn-primary {
    background-color: #e91e63;
    border-color: #e91e63;
}
.btn-primary:hover {
    background-color:rgb(78, 12, 34);
    border-color: rgb(78, 12, 34);
}
.btn-outline-dark:hover {
    background-color: #343a40;
    color: #fff;
}
.table th, .table td {
    vertical-align: middle;
}
.badge {
    font-weight: 500;
    font-size: 85%;
    border-radius: 4px;
}
@media (max-width: 767px) {
    .order-confirmation-section {
        padding: 30px 0;
    }
}
</style>

<?php include 'footer.php'; ?> 