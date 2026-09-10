<?php
session_start();
include "connections.php";
require_once __DIR__ . '/../includes/pos_orders_helper.php';

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Check if order ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: pos_orders.php");
    exit();
}

$order_id = intval($_GET['id']);

pos_orders_ensure_schema($link);

// Handle order status update
if(isset($_POST['update_status'])) {
    $new_status = mysqli_real_escape_string($link, $_POST['order_status']);

    if(in_array($new_status, ['pending', 'processing', 'completed', 'cancelled'])) {
        mysqli_query($link, "UPDATE pos_orders SET order_status='$new_status' WHERE id=$order_id");

        header("Location: view_pos_order.php?id=$order_id&msg=updated");
        exit();
    }
}

// Get order details
$order_query = "SELECT * FROM pos_orders WHERE id = $order_id";
$order_result = mysqli_query($link, $order_query);

if(mysqli_num_rows($order_result) == 0) {
    header("Location: pos_orders.php");
    exit();
}

$order = mysqli_fetch_assoc($order_result);

// Get order items
$has_size = pos_order_items_have_serving_size($link);
$size_select = $has_size ? ', poi.serving_size' : '';
$items_query = "SELECT poi.*, m.menu_name, m.menu_image $size_select
               FROM pos_order_items poi
               JOIN menu m ON poi.menu_id = m.id
               WHERE poi.pos_order_id = $order_id
               ORDER BY poi.id ASC";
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
                <form action="pos_orders.php" method="get" class="form-inline">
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
    <div class="mb-3">
        <a href="pos_orders.php" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> Back to orders</a>
        <a href="print_receipt.php?type=pos&id=<?php echo $order_id; ?>&print=1" class="btn btn-info btn-sm" target="_blank"><i class="fa fa-print"></i> Reprint Receipt</a>
        <a href="print_receipt.php?type=pos&id=<?php echo $order_id; ?>" class="btn btn-outline-info btn-sm" target="_blank"><i class="fa fa-file-text-o"></i> View Receipt</a>
    </div>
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
                                case 'processing': $order_status_class = 'badge-danger'; break;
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
                            <span class="badge badge-success">Paid</span>
                        </p>

                        <hr>

                        
                        <hr>

                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Transaction Information</strong>
                    </div>
                    <div class="card-body">
                        <p><strong>Cashier:</strong> <?php echo $order['cashier_username']; ?></p>
                        <?php if(!empty($order['cash_paid'])): ?>
                        <p><strong>Cash Paid:</strong> ₱<?php echo number_format($order['cash_paid'], 2); ?></p>
                        <p><strong>Change:</strong> ₱<?php echo number_format($order['change_amount'], 2); ?></p>
                        <?php endif; ?>

                        <hr>

                        <h5>Order Summary</h5>
                        <p>
                            <strong>Subtotal:</strong> ₱<?php echo number_format($order['subtotal'], 2); ?><br>
                            <strong>Tax:</strong> ₱<?php echo number_format($order['tax'], 2); ?><br>
                            <strong>Service Charge:</strong> ₱<?php echo number_format($order['service_charge'], 2); ?><br>
                            <strong>Total:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?>
                        </p>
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
                                    $display_name = $item['menu_name'];
                                    if($has_size && !empty($item['serving_size'])) {
                                        $display_name .= ' (' . ucfirst($item['serving_size']) . ')';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <?php if(!empty($item['menu_image'])): ?>
                                        <img src="<?php echo $item['menu_image']; ?>" alt="<?php echo $item['menu_name']; ?>" width="60">
                                        <?php else: ?>
                                        <img src="assets/images/no-image.png" alt="No Image" width="60">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $display_name; ?></td>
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
                                    <td colspan="4" class="text-right"><strong>Tax:</strong></td>
                                    <td>₱<?php echo number_format($order['tax'], 2); ?></td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-right"><strong>Service Charge:</strong></td>
                                    <td>₱<?php echo number_format($order['service_charge'], 2); ?></td>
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
