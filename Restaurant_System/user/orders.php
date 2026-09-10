<?php
include 'header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Set alert message in session
    $_SESSION['alert_message'] = "Please log in first to view your orders.";
    $_SESSION['alert_type'] = "warning";
    
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $records_per_page;

// Sorting settings
$sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

// Validate sort column to prevent SQL injection
$allowed_columns = ['created_at'];
if (!in_array($sort_column, $allowed_columns)) {
    $sort_column = 'created_at';
}

// Validate sort order
if ($sort_order != 'ASC' && $sort_order != 'DESC') {
    $sort_order = 'DESC';
}

// Get total number of orders for pagination
$count_query = "SELECT COUNT(*) as total FROM orders WHERE user_id = '$user_id'";
$count_result = mysqli_query($link, $count_query) or die(mysqli_error($link));
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get all orders for the user with pagination and sorting
$orders_query = "SELECT * FROM orders WHERE user_id = '$user_id' ORDER BY $sort_column $sort_order LIMIT $offset, $records_per_page";
$orders_result = mysqli_query($link, $orders_query) or die(mysqli_error($link));
$orders_count = mysqli_num_rows($orders_result);
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>My Orders</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>My Orders</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Orders Section -->
<section class="orders-section">
    <div class="auto-container">
        <div class="sec-title">
            <h2>Order History</h2>
            <div class="text">View and track your orders</div>
        </div>
        
        <?php if (isset($_SESSION['checkout_error'])): ?>
            <div class="alert alert-danger mb-4">
                <?php 
                echo $_SESSION['checkout_error'];
                unset($_SESSION['checkout_error']);
                ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
        
        <?php if ($total_records == 0) { ?>
            <div class="empty-orders text-center">
                <div class="icon mb-4">
                    <span class="fas fa-shopping-bag" style="font-size: 60px; color: #ccc;"></span>
                </div>
                <h3>No Orders Yet</h3>
                <p>You haven't placed any orders yet.</p>
                <a href="menu.php" class="theme-btn btn-style-one mt-3"><span class="txt">Shop Now</span></a>
            </div>
        <?php } else { ?>
            <div class="orders-container">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h5>Your Orders (<?php echo $total_records; ?>)</h5>
                    </div>
                    <div class="col-md-6 text-right">
                        <div class="form-inline justify-content-end">
                            <label for="sort-select" class="mr-2">Sort by:</label>
                            <select id="sort-select" class="form-control form-control-sm" onchange="window.location = this.value;">
                                <option value="?sort=created_at&order=DESC<?php echo isset($_GET['page']) ? '&page='.$_GET['page'] : ''; ?>" <?php echo ($sort_column == 'created_at' && $sort_order == 'DESC') ? 'selected' : ''; ?>>Newest first</option>
                                <option value="?sort=created_at&order=ASC<?php echo isset($_GET['page']) ? '&page='.$_GET['page'] : ''; ?>" <?php echo ($sort_column == 'created_at' && $sort_order == 'ASC') ? 'selected' : ''; ?>>Oldest first</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered order-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Order Status</th>
                                <th>Payment Method</th>
                                <th>Payment Status</th>
                                <th>Total</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = mysqli_fetch_array($orders_result)) { ?>
                            <tr>
                                <td><?php echo $order['order_number']; ?></td>
                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <?php 
                                        switch ($order['order_status']) {
                                            case 'pending':
                                                echo '<span class="badge badge-warning">Pending</span>';
                                                break;
                                            case 'completed':
                                                echo '<span class="badge badge-success">Completed</span>';
                                                break;
                                            case 'cancelled':
                                                echo '<span class="badge badge-danger">Cancelled</span>';
                                                break;
                                            default:
                                                echo '<span class="badge badge-secondary">Unknown</span>';
                                                break;
                                        }
                                    ?>
                                </td>
                                <td><?php echo ($order['payment_method'] == 'cash_on_delivery') ? 'Cash On Delivery' : 'PayPal'; ?></td>
                                <td>
                                    <?php 
                                        switch ($order['payment_status']) {
                                            case 'pending':
                                                echo '<span class="badge badge-warning">Pending</span>';
                                                break;
                                            case 'paid':
                                                echo '<span class="badge badge-success">Paid</span>';
                                                break;
                                            case 'failed':
                                                echo '<span class="badge badge-danger">Failed</span>';
                                                break;
                                            default:
                                                echo '<span class="badge badge-secondary">Unknown</span>';
                                                break;
                                        }
                                    ?>
                                </td>
                                <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <a href="order_details.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination-container">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="pagination-info">Showing <?php echo min($total_records, $offset + 1); ?> to <?php echo min($total_records, $offset + $records_per_page); ?> of <?php echo $total_records; ?> entries</p>
                        </div>
                        <div class="col-md-6">
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-end">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=1<?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>" aria-label="First">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    // Calculate range of page numbers to show
                                    $range = 2; // Show 2 pages before and after current page
                                    $start = max(1, $page - $range);
                                    $end = min($total_pages, $page + $range);
                                    
                                    // Always show first page
                                    if ($start > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page=1'.
                                            (isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : '').'">1</a></li>';
                                        if ($start > 2) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                    }
                                    
                                    // Show page numbers
                                    for ($i = $start; $i <= $end; $i++) {
                                        $active = ($i == $page) ? 'active' : '';
                                        echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.
                                            (isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : '').'">'.$i.'</a></li>';
                                    }
                                    
                                    // Always show last page
                                    if ($end < $total_pages) {
                                        if ($end < $total_pages - 1) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                        echo '<li class="page-item"><a class="page-link" href="?page='.$total_pages.
                                            (isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : '').'">'.$total_pages.'</a></li>';
                                    }
                                    ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>" aria-label="Last">
                                            <span aria-hidden="true">&raquo;&raquo;</span>
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <style>
                    .pagination-container {
                        margin-top: 20px;
                    }
                    .pagination-info {
                        padding-top: 10px;
                    }
                    .page-link {
                        color: #000;
                        background-color: #fff;
                        border: 1px solid #dee2e6;
                    }
                    .page-item.active .page-link {
                        background-color: #000;
                        border-color: #000;
                    }
                    .page-link:hover {
                        color: #fff;
                        background-color: #333;
                        border-color: #333;
                    }
                    .form-inline.justify-content-end {
                        display: flex;
                        justify-content: flex-end;
                    }
                    #sort-select {
                        width: auto;
                        min-width: 200px;
                        border-radius: 4px;
                        border: 1px solid #ddd;
                        padding: 6px 12px;
                        background-color: white;
                    }
                    #sort-select:focus {
                        outline: none;
                        box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
                        border-color: #999;
                    }
                    .orders-container {
                        background-color: #fff;
                        border-radius: 8px;
                        box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
                        padding: 20px;
                        margin-bottom: 30px;
                    }
                    @media (max-width: 767px) {
                        .col-md-6.text-right {
                            text-align: left !important;
                            margin-top: 10px;
                        }
                        .form-inline.justify-content-end {
                            justify-content: flex-start;
                        }
                    }
                </style>
            </div>
        <?php } ?>
    </div>
</section>
<!-- End Orders Section -->

<?php include 'footer.php'; ?> 