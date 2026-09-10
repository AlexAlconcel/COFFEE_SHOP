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
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$filter_date = isset($_GET['filter_date']) ? trim($_GET['filter_date']) : '';

// Handle status filter
if(isset($_GET['status']) && in_array($_GET['status'], ['pending', 'processing', 'completed', 'cancelled'])) {
    $status_filter = " WHERE o.order_status='" . mysqli_real_escape_string($link, $_GET['status']) . "'";
} else {
    // Exclude pending_payment orders from all views
    $status_filter = " WHERE o.order_status != 'pending_payment'";
}

// Date range (preferred) or legacy single-day filter
if ($date_from !== '' || $date_to !== '') {
    $parts = [];
    if ($date_from !== '') {
        $parts[] = "DATE(o.created_at) >= '" . mysqli_real_escape_string($link, $date_from) . "'";
    }
    if ($date_to !== '') {
        $parts[] = "DATE(o.created_at) <= '" . mysqli_real_escape_string($link, $date_to) . "'";
    }
    $date_clause = implode(' AND ', $parts);
    if ($status_filter === '') {
        $date_filter = ' WHERE ' . $date_clause;
    } else {
        $date_filter = ' AND ' . $date_clause;
    }
} elseif ($filter_date !== '') {
    $fd = mysqli_real_escape_string($link, $filter_date);
    if ($status_filter === '') {
        $date_filter = " WHERE DATE(o.created_at) = '$fd'";
    } else {
        $date_filter = " AND DATE(o.created_at) = '$fd'";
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
$orders_query = "SELECT o.*, COALESCE(u.name, o.shipping_name) as customer_name, COALESCE(u.phone, o.shipping_phone) as customer_phone 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id AND o.user_id > 0
                $status_filter
                $date_filter
                ORDER BY $order_by $sort_order";
$orders = mysqli_query($link, $orders_query);

include "header.php";
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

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
                                    <option value="processing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'processing') ? 'selected' : ''; ?>>Processing Orders</option>
                                    <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'selected' : ''; ?>>Completed Orders</option>
                                    <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled Orders</option>
                                </select>
                                
                                <select name="sort" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="date_desc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] == '' || $_GET['sort'] == 'date_desc') ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="date_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'date_asc') ? 'selected' : ''; ?>>Oldest First</option>
                                </select>

                                <span class="ml-2 mr-1 small text-muted">From</span>
                                <input type="date" name="date_from" class="form-control form-control-sm ml-1"
                                    value="<?php echo htmlspecialchars($date_from); ?>" title="Start date">
                                <span class="ml-2 mr-1 small text-muted">To</span>
                                <input type="date" name="date_to" class="form-control form-control-sm ml-1"
                                    value="<?php echo htmlspecialchars($date_to); ?>" title="End date">

                                <button type="submit" class="btn btn-sm btn-primary ml-2">Apply</button>

                                <?php
                                $export_q = http_build_query(array_filter([
                                    'type' => 'online',
                                    'status' => isset($_GET['status']) ? $_GET['status'] : '',
                                    'date_from' => $date_from,
                                    'date_to' => $date_to,
                                    'filter_date' => $filter_date,
                                ]));
                                ?>
                                <a href="export_orders_csv.php?<?php echo htmlspecialchars($export_q); ?>"
                                   class="btn btn-sm btn-success ml-2" title="Export filtered orders to CSV">
                                    <i class="fa fa-download"></i> Export CSV
                                </a>

                                <?php if(isset($_GET['status']) || isset($_GET['sort']) || $date_from !== '' || $date_to !== '' || $filter_date !== ''): ?>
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
                        <table id="bootstrap-data-table" class="table table-striped table-bordered no-auto-datatable">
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
                                            case 'unpaid': $payment_status_class = 'badge-warning'; break;
                                            case 'paid': $payment_status_class = 'badge-success'; break;
                                            case 'failed': $payment_status_class = 'badge-danger'; break;
                                            default: $payment_status_class = 'badge-secondary'; break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $payment_status_class; ?>">
                                            <?php echo ucfirst($order['payment_status'] ?: 'Unknown'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $order_status_class = '';
                                        switch($order['order_status']) {
                                            case 'pending': $order_status_class = 'badge-warning'; break;
                                            case 'pending_payment': $order_status_class = 'badge-info'; break;
                                            case 'processing': $order_status_class = 'badge-danger'; break;
                                            case 'completed': $order_status_class = 'badge-success'; break;
                                            case 'cancelled': $order_status_class = 'badge-secondary'; break;
                                            default: $order_status_class = 'badge-secondary'; break;
                                        }
                                        $status_label = $order['order_status'] == 'pending_payment' ? 'Awaiting Payment' : ucfirst($order['order_status']);
                                        ?>
                                        <span class="badge <?php echo $order_status_class; ?>">
                                            <?php echo $status_label ?: 'Unknown'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary" title="View order">
                                            <i class="fa fa-eye" style="font-size: 20px;"></i>
                                        </a>
                                        <a href="print_receipt.php?type=online&id=<?php echo (int)$order['id']; ?>&print=1" class="btn btn-sm btn-outline-info" target="_blank" title="Reprint receipt">
                                            <i class="fa fa-print" style="font-size: 20px;"></i>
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

<script>
jQuery(document).ready(function($) {
    if ($.fn.DataTable && $('#bootstrap-data-table').length) {
        if ($.fn.DataTable.isDataTable('#bootstrap-data-table')) {
            $('#bootstrap-data-table').DataTable().destroy();
        }
        $('#bootstrap-data-table').DataTable({
            responsive: false,
            pageLength: 10,
            lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
            searching: true,
            ordering: true,
            dom: 'lfrtip',
            order: [[6, 'desc']],
            columnDefs: [{ orderable: false, targets: 7 }],
            language: {
                search: 'Search:',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                paginate: { previous: 'Previous', next: 'Next' }
            }
        });
    }
});
</script>
