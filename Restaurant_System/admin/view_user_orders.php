<?php
session_start();
include "connections.php";

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Check if user ID is provided
if(!isset($_GET['user_id']) || empty($_GET['user_id'])) {
    header("Location: manage_users.php");
    exit();
}

$user_id = intval($_GET['user_id']);

// Get user details
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($link, $user_query);

if(mysqli_num_rows($user_result) == 0) {
    header("Location: manage_users.php");
    exit();
}

$user = mysqli_fetch_assoc($user_result);

// Get user's orders
$orders_query = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$orders = mysqli_query($link, $orders_query);

include "header.php";
?>

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Orders for <?php echo $user['name']; ?></h1>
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
                        <strong class="card-title">User Information</strong>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Name:</strong> <?php echo $user['name']; ?></p>
                                <p><strong>Email:</strong> <?php echo $user['email']; ?></p>
                                <p><strong>Phone:</strong> <?php echo $user['phone']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Address:</strong> <?php echo $user['address']; ?></p>
                                <p><strong>City:</strong> <?php echo $user['city']; ?></p>
                                <p><strong>Registered On:</strong> <?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Orders List</strong>
                        <a href="manage_users.php" class="btn btn-primary btn-sm float-right">
                            <i class="fa fa-arrow-left"></i> Back to Users
                        </a>
                    </div>
                    <div class="card-body">
                        <table id="bootstrap-data-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Order #</th>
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
                                    <td colspan="7" class="text-center">No orders found for this user</td>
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
<script>
$(document).ready(function() {
    $('#bootstrap-data-table').DataTable({
        responsive: true,
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
        searching: true,
        ordering: true,
        language: {
            paginate: {
                previous: "Previous",
                next: "Next"
            },
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "Showing 0 to 0 of 0 entries",
            lengthMenu: "Show _MENU_ entries"
        },
        columnDefs: [
            { targets: 0, orderable: true },  // Order #
            { targets: 1, orderable: true },  // Amount
            { targets: 2, orderable: true },  // Payment Method
            { targets: 3, orderable: true },  // Payment Status
            { targets: 4, orderable: true },  // Order Status
            { targets: 5, orderable: true },  // Date
            { targets: 6, orderable: false }  // Action
        ]
    });
});
</script> 