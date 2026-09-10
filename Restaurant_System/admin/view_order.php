<?php
session_start();
include "connections.php";

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Check if order ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_orders.php");
    exit();
}

$order_id = intval($_GET['id']);

// Handle order status update
if(isset($_POST['update_status'])) {
    $new_status = mysqli_real_escape_string($link, $_POST['order_status']);
    
    if(in_array($new_status, ['pending', 'processing', 'completed', 'cancelled'])) {
        mysqli_query($link, "UPDATE orders SET order_status='$new_status' WHERE id=$order_id");
        
        header("Location: view_order.php?id=$order_id&msg=updated");
        exit();
    }
}

// Get order details
$order_query = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone 
               FROM orders o 
               JOIN users u ON o.user_id = u.id
               WHERE o.id = $order_id";
$order_result = mysqli_query($link, $order_query);

if(mysqli_num_rows($order_result) == 0) {
    header("Location: manage_orders.php");
    exit();
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$items_query = "SELECT oi.*, f.menu_name, f.menu_image 
               FROM order_items oi
               JOIN menu f ON oi.menu_id = f.id
               WHERE oi.order_id = $order_id";
$items_result = mysqli_query($link, $items_query);

include "header.php";
?>

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>View Order</h1>
            </div>
        </div>
    </div>
    <div class="col-sm-8">
        <div class="page-header float-right mt-2">
            <div class="page-title">
                <form action="manage_orders.php" method="get" class="form-inline">
                    <select name="status" class="form-control mr-2" onchange="this.form.submit()">
                        <option value="">All Orders</option>
                        <option value="pending">Pending Orders</option>
                        <option value="completed">Completed Orders</option>
                        <option value="cancelled">Cancelled Orders</option>
                    </select>
                    
                    <select name="sort" class="form-control" onchange="this.form.submit()">
                        <option value="">Sort by Date</option>
                        <option value="date_desc">Newest First</option>
                        <option value="date_asc">Oldest First</option>
                    </select>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="animated fadeIn">
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
        <div class="alert alert-success">
            Order status updated successfully.
        </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Order #<?php echo $order['order_number']; ?></strong>
                        <div class="float-right">
                            <?php 
                            $order_status_class = '';
                            switch($order['order_status']) {
                                case 'pending': $order_status_class = 'badge-warning'; break;
                                case 'completed': $order_status_class = 'badge-success'; break;
                                case 'cancelled': $order_status_class = 'badge-danger'; break;
                            }
                            ?>
                            <span class="badge <?php echo $order_status_class; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <p><strong>Order Date:</strong> <?php echo date('F d, Y h:i A', strtotime($order['created_at'])); ?></p>
                        <p><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                        <p>
                            <strong>Payment Status:</strong> 
                            <?php 
                            $payment_status_class = '';
                            switch($order['payment_status']) {
                                case 'pending': $payment_status_class = 'badge-warning'; break;
                                case 'paid': $payment_status_class = 'badge-success'; break;
                                case 'failed': $payment_status_class = 'badge-danger'; break;
                            }
                            ?>
                            <span class="badge <?php echo $payment_status_class; ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </p>
                        
                        <hr>
                        
                        <h5>Update Order Status</h5>
                        <form action="" method="post">
                            <div class="form-group">
                                <select name="order_status" class="form-control">
                                    <option value="pending" <?php if($order['order_status'] == 'pending') echo 'selected'; ?>>Pending</option>
                                    <option value="completed" <?php if($order['order_status'] == 'completed') echo 'selected'; ?>>Completed</option>
                                    <option value="cancelled" <?php if($order['order_status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                                </select>
                            </div>
                            <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                        </form>
                        
                        <hr>
                        
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Customer Information</strong>
                    </div>
                    <div class="card-body">
                        <p><strong>Name:</strong> <?php echo $order['customer_name']; ?></p>
                        <p><strong>Email:</strong> <?php echo $order['customer_email']; ?></p>
                        <p><strong>Phone:</strong> <?php echo $order['customer_phone']; ?></p>
                        
                        <hr>
                        
                        <h5>Shipping Address</h5>
                        <p>
                            <?php echo $order['shipping_name']; ?><br>
                            <?php echo $order['shipping_address']; ?><br>
                            <?php echo $order['shipping_city']; ?>, <?php echo $order['shipping_state']; ?> <?php echo $order['shipping_zip_code']; ?><br>
                            <?php echo $order['shipping_country']; ?><br>
                            <?php echo $order['shipping_phone']; ?>
                        </p>
                        
                        <?php if(!empty($order['notes'])): ?>
                        <hr>
                        
                        <h5>Order Notes</h5>
                        <p><?php echo $order['notes']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Order Items</strong>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th width="80">Image</th>
                                    <th>Item</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal = 0;
                                while($item = mysqli_fetch_assoc($items_result)): 
                                    $item_total = $item['price'] * $item['quantity'];
                                    $subtotal += $item_total;
                                ?>
                                <tr>
                                    <td>
                                        <?php if(!empty($item['menu_image'])): ?>
                                        <img src="<?php echo $item['menu_image']; ?>" alt="<?php echo $item['menu_name']; ?>" width="60">
                                        <?php else: ?>
                                        <img src="assets/images/no-image.png" alt="No Image" width="60">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $item['menu_name']; ?></td>
                                    <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>₱<?php echo number_format($item_total, 2); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-right"><strong>Subtotal:</strong></td>
                                    <td>₱<?php echo number_format($subtotal, 2); ?></td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-right"><strong>Shipping Fee:</strong></td>
                                    <td>₱50.00</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-right"><strong>Total:</strong></td>
                                    <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?> 