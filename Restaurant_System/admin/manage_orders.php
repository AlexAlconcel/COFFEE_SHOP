<?php
session_start();
include "connections.php";

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Get status filter if provided
$status_filter = '';
$sort_order = 'DESC'; // Default sort order (newest first)
$order_by = 'o.created_at'; // Default sort field
$date_filter = '';

// Handle status filter
if(isset($_GET['status']) && in_array($_GET['status'], ['pending', 'completed', 'cancelled'])) {
    $status_filter = " WHERE o.order_status='" . $_GET['status'] . "'";
}

// Handle date filter
if(isset($_GET['filter_date']) && !empty($_GET['filter_date'])) {
    $filter_date = mysqli_real_escape_string($link, $_GET['filter_date']);
    if(empty($status_filter)) {
        $date_filter = " WHERE DATE(o.created_at) = '$filter_date'";
    } else {
        $date_filter = " AND DATE(o.created_at) = '$filter_date'";
    }
}

// Handle date sorting
if(isset($_GET['sort'])) {
    if($_GET['sort'] == 'date_asc') {
        $sort_order = 'ASC';
    } else {
        // For any other value including date_desc, use DESC
        $sort_order = 'DESC';
    }
}

// Get orders with customer details
$orders_query = "SELECT o.*, u.name as customer_name, u.phone as customer_phone 
                FROM orders o 
                JOIN users u ON o.user_id = u.id
                $status_filter
                $date_filter
                ORDER BY $order_by $sort_order";
$orders = mysqli_query($link, $orders_query);

include "header.php";
?>

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Manage Orders</h1>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="animated fadeIn">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Orders List</strong>
                        <div class="float-right">
                            <form action="" method="get" class="form-inline">
                                <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                                    <option value="" <?php echo (!isset($_GET['status']) || $_GET['status'] == '') ? 'selected' : ''; ?>>All Orders</option>
                                    <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending Orders</option>
                                    <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'selected' : ''; ?>>Completed Orders</option>
                                    <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled Orders</option>
                                </select>
                                
                                <select name="sort" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="date_desc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] == '' || $_GET['sort'] == 'date_desc') ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="date_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'date_asc') ? 'selected' : ''; ?>>Oldest First</option>
                                </select>

                                <div class="input-group ml-2">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                    </div>
                                    <input type="date" name="filter_date" class="form-control form-control-sm" value="<?php echo isset($_GET['filter_date']) ? $_GET['filter_date'] : ''; ?>" onchange="this.form.submit()">
                                </div>
                                
                                <?php if(isset($_GET['status']) || isset($_GET['sort']) || isset($_GET['filter_date'])): ?>
                                <a href="manage_orders.php" class="btn btn-sm btn-secondary ml-2">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    
                    <?php if(isset($_GET['msg'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        if($_GET['msg'] == 'updated') echo "Order status updated successfully.";
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <table id="bootstrap-data-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                    <th>Payment Status</th>
                                    <th>Order Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($order = mysqli_fetch_array($orders)): ?>
                                <tr>
                                    <td><?php echo $order['order_number']; ?></td>
                                    <td>
                                        <?php echo $order['customer_name']; ?><br>
                                        <small><?php echo $order['customer_phone']; ?></small>
                                    </td>
                                    <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></td>
                                    <td>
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
                                    </td>
                                    <td>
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
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fa fa-eye" style="font-size: 20px;"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if(mysqli_num_rows($orders) == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No orders found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>

<!-- DataTables -->
<script src="assets/js/lib/data-table/datatables.min.js"></script>
<script src="assets/js/lib/data-table/dataTables.bootstrap.min.js"></script>
