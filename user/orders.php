<?php
require_once __DIR__ . '/../includes/online_orders_helper.php';
include 'header.php';
online_orders_ensure_schema($link);

// CHECK IF USER IS LOGGED IN
if (!isset($_SESSION['user_id'])) {

    $_SESSION['alert_message'] = "Please log in first to view your orders.";
    $_SESSION['alert_type'] = "warning";

    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* PAGINATION */
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $records_per_page;

/* SORTING */
$sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_order  = isset($_GET['order']) ? $_GET['order'] : 'DESC';

/* VALIDATE SORT COLUMN */
$allowed_columns = ['created_at'];

if (!in_array($sort_column, $allowed_columns)) {
    $sort_column = 'created_at';
}

/* VALIDATE SORT ORDER */
if ($sort_order != 'ASC' && $sort_order != 'DESC') {
    $sort_order = 'DESC';
}

/* TOTAL RECORDS */
$count_query = "
    SELECT COUNT(*) as total 
    FROM orders 
    WHERE user_id = '$user_id'
";

$count_result = mysqli_query($link, $count_query) or die(mysqli_error($link));

$total_records = mysqli_fetch_assoc($count_result)['total'];

$total_pages = ceil($total_records / $records_per_page);

/* GET ORDERS */
$orders_query = "
    SELECT * 
    FROM orders 
    WHERE user_id = '$user_id' 
    ORDER BY $sort_column $sort_order 
    LIMIT $offset, $records_per_page
";

$orders_result = mysqli_query($link, $orders_query) or die(mysqli_error($link));

$orders_count = mysqli_num_rows($orders_result);
?>

<!-- PAGE TITLE -->
<section class="page-title" style="background-image:url(assets/images/background/11.jpg)">

    <div class="auto-container">

        <h1>My Orders</h1>

        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>My Orders</li>
        </ul>

    </div>

</section>
<!-- END PAGE TITLE -->

<!-- ORDERS SECTION -->
<section class="orders-section">

    <div class="auto-container">

        <div class="sec-title">

            <h2>Order History</h2>

            <div class="text">
                View and track your orders
            </div>

        </div>

        <!-- ALERT -->
        <?php if (isset($_SESSION['checkout_error'])): ?>

            <div class="alert alert-danger mb-4">

                <?php
                echo $_SESSION['checkout_error'];
                unset($_SESSION['checkout_error']);
                ?>

                <button type="button" class="close" data-dismiss="alert">

                    <span>&times;</span>

                </button>

            </div>

        <?php endif; ?>
        
        <?php if (isset($_SESSION['payment_success'])): ?>

            <div class="alert alert-success mb-4">

                <i class="fas fa-check-circle"></i>
                <?php
                echo $_SESSION['payment_message'] ?? 'Payment completed successfully!';
                unset($_SESSION['payment_success']);
                unset($_SESSION['payment_message']);
                ?>

                <button type="button" class="close" data-dismiss="alert">

                    <span>&times;</span>

                </button>

            </div>

        <?php endif; ?>

        <!-- EMPTY STATE -->
        <?php if ($total_records == 0) { ?>

            <div class="empty-orders text-center">

                <div class="icon mb-4">

                    <span class="fas fa-shopping-bag"></span>

                </div>

                <h3>No Orders Yet</h3>

                <p>You haven't placed any orders yet.</p>

                <a href="menu.php" class="shop-btn">
                    Shop Now
                </a>

            </div>

        <?php } else { ?>

            <!-- ORDERS CONTAINER -->
            <div class="orders-container">

                <!-- TOP BAR -->
                <div class="row mb-3">

                    <div class="col-md-6">

                        <h5>
                            Your Orders (<?php echo $total_records; ?>)
                        </h5>

                    </div>

                    <div class="col-md-6 text-right">

                        <div class="form-inline justify-content-end">

                            <label for="sort-select" class="mr-2">
                                Sort by:
                            </label>

                            <select
                                id="sort-select"
                                class="form-control form-control-sm"
                                onchange="window.location = this.value;"
                            >

                                <option
                                    value="?sort=created_at&order=DESC<?php echo isset($_GET['page']) ? '&page='.$_GET['page'] : ''; ?>"
                                    <?php echo ($sort_column == 'created_at' && $sort_order == 'DESC') ? 'selected' : ''; ?>
                                >
                                    Newest first
                                </option>

                                <option
                                    value="?sort=created_at&order=ASC<?php echo isset($_GET['page']) ? '&page='.$_GET['page'] : ''; ?>"
                                    <?php echo ($sort_column == 'created_at' && $sort_order == 'ASC') ? 'selected' : ''; ?>
                                >
                                    Oldest first
                                </option>

                            </select>

                        </div>

                    </div>

                </div>

                <!-- TABLE -->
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

                                <td>
                                    <?php echo $order['order_number']; ?>
                                </td>

                                <td>
                                    <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                </td>

                                <!-- ORDER STATUS -->
                                <td>

                                    <?php

                                    $order_lbl = online_order_status_label($order);
                                    $order_badge = 'badge-secondary';
                                    if ($order_lbl === 'Completed') {
                                        $order_badge = 'badge-success';
                                    } elseif ($order_lbl === 'Cancelled') {
                                        $order_badge = 'badge-danger';
                                    } elseif ($order_lbl === 'Awaiting Payment') {
                                        $order_badge = 'badge-info';
                                    } elseif ($order_lbl === 'Ready to Receive') {
                                        $order_badge = 'badge-info';
                                    } elseif ($order_lbl === 'Pending') {
                                        $order_badge = 'badge-warning';
                                    }
                                    echo '<span class="badge ' . $order_badge . '">' . htmlspecialchars($order_lbl) . '</span>';

                                    ?>

                                </td>

                                <!-- PAYMENT METHOD -->
                                <td>

                                    <?php
                                    $payment_labels = [
                                        'cash_on_delivery' => 'Cash On Delivery',
                                        'gcash' => 'GCash',
                                        'paypal' => 'PayPal',
                                        'credit_card' => 'Credit Card',
                                        'debit_card' => 'Debit Card'
                                    ];
                                    echo $payment_labels[$order['payment_method']] ?? ucwords(str_replace('_', ' ', $order['payment_method']));
                                    ?>

                                </td>

                                <!-- PAYMENT STATUS -->
                                <td>

                                    <?php

                                    $pay_lbl = online_order_payment_label($order);
                                    $pay_badge = 'badge-warning';
                                    if ($pay_lbl === 'Paid') {
                                        $pay_badge = 'badge-success';
                                    } elseif ($pay_lbl === 'Failed') {
                                        $pay_badge = 'badge-danger';
                                    }
                                    echo '<span class="badge ' . $pay_badge . '">' . htmlspecialchars($pay_lbl) . '</span>';

                                    ?>

                                </td>

                                <!-- TOTAL -->
                                <td>

                                    ₱<?php echo number_format($order['total_amount'], 2); ?>

                                </td>

                                <!-- ACTION -->
                                <td>

                                    <a
                                        href="order_details.php?order_id=<?php echo $order['id']; ?>"
                                        class="view-details-btn"
                                    >
                                        View Details
                                    </a>

                                </td>

                            </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->
                <?php if ($total_pages > 1): ?>

                <div class="pagination-container">

                    <div class="row">

                        <div class="col-md-6">

                            <p class="pagination-info">

                                Showing
                                <?php echo min($total_records, $offset + 1); ?>

                                to
                                <?php echo min($total_records, $offset + $records_per_page); ?>

                                of
                                <?php echo $total_records; ?>

                                entries

                            </p>

                        </div>

                        <div class="col-md-6">

                            <nav aria-label="Page navigation">

                                <ul class="pagination justify-content-end">

                                    <!-- PREVIOUS -->
                                    <?php if ($page > 1): ?>

                                    <li class="page-item">

                                        <a
                                            class="page-link"
                                            href="?page=1<?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>"
                                        >
                                            &laquo;&laquo;
                                        </a>

                                    </li>

                                    <li class="page-item">

                                        <a
                                            class="page-link"
                                            href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>"
                                        >
                                            &laquo;
                                        </a>

                                    </li>

                                    <?php endif; ?>

                                    <!-- PAGE NUMBERS -->
                                    <?php

                                    $range = 2;

                                    $start = max(1, $page - $range);

                                    $end = min($total_pages, $page + $range);

                                    if ($start > 1) {

                                        echo '
                                        <li class="page-item">
                                            <a class="page-link" href="?page=1'.
                                            (isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : '').
                                            '">1</a>
                                        </li>';

                                        if ($start > 2) {

                                            echo '
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>';
                                        }
                                    }

                                    for ($i = $start; $i <= $end; $i++) {

                                        $active = ($i == $page) ? 'active' : '';

                                        echo '
                                        <li class="page-item '.$active.'">
                                            <a class="page-link" href="?page='.$i.
                                            (isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : '').
                                            '">'.$i.'</a>
                                        </li>';
                                    }

                                    if ($end < $total_pages) {

                                        if ($end < $total_pages - 1) {

                                            echo '
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>';
                                        }

                                        echo '
                                        <li class="page-item">
                                            <a class="page-link" href="?page='.$total_pages.
                                            (isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : '').
                                            '">'.$total_pages.'</a>
                                        </li>';
                                    }

                                    ?>

                                    <!-- NEXT -->
                                    <?php if ($page < $total_pages): ?>

                                    <li class="page-item">

                                        <a
                                            class="page-link"
                                            href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>"
                                        >
                                            &raquo;
                                        </a>

                                    </li>

                                    <li class="page-item">

                                        <a
                                            class="page-link"
                                            href="?page=<?php echo $total_pages; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'].'&order='.$_GET['order'] : ''; ?>"
                                        >
                                            &raquo;&raquo;
                                        </a>

                                    </li>

                                    <?php endif; ?>

                                </ul>

                            </nav>

                        </div>

                    </div>

                </div>

                <?php endif; ?>

            </div>

        <?php } ?>

    </div>

</section>
<!-- END ORDERS SECTION -->

<style>

:root{
    --coffee-brown:#C68642;
    --coffee-brown-dark:#a86f35;
    --coffee-shadow:rgba(198,134,66,0.35);
    --coffee-shadow-hover:rgba(168,111,53,0.45);
}

/* CONTAINER */
.orders-container{
    background:#fff;
    border-radius:10px;
    box-shadow:0 0 12px rgba(0,0,0,0.06);
    padding:25px;
    margin-bottom:30px;
}

/* EMPTY */
.empty-orders{
    background:#fff;
    border-radius:10px;
    padding:60px 20px;
    box-shadow:0 0 12px rgba(0,0,0,0.05);
}

.empty-orders .icon span{
    font-size:60px;
    color:#ccc;
}

/* TABLE */
.order-table{
    margin-bottom:0;
}

.order-table thead{
    background:#f8f8f8;
}

.order-table th{
    font-weight:700;
}

.order-table th,
.order-table td{
    vertical-align:middle;
    padding:16px;
}

/* BADGES */
.badge{
    padding:7px 12px;
    border-radius:20px;
    font-size:13px;
    font-weight:600;
}

.badge-warning{
    background:#ffc107;
    color:#222;
}

.badge-success{
    background:#28a745;
    color:#fff;
}

.badge-danger{
    background:#dc3545;
    color:#fff;
}

.badge-secondary{
    background:#6c757d;
    color:#fff;
}

/* VIEW DETAILS BUTTON */
.view-details-btn{
    background:var(--coffee-brown);
    color:#fff!important;
    border:2px solid var(--coffee-brown);
    padding:10px 18px;
    border-radius:6px;
    font-weight:600;
    text-decoration:none;
    display:inline-block;
    transition:all 0.3s ease;
    box-shadow:0 6px 14px var(--coffee-shadow);
}

/* BUTTON HOVER */
.view-details-btn:hover{
    background:#fff;
    color:var(--coffee-brown)!important;
    border-color:var(--coffee-brown);
    transform:translateY(-2px);
    box-shadow:0 10px 22px var(--coffee-shadow-hover);
}

/* SHOP BUTTON */
.shop-btn{
    background:var(--coffee-brown);
    color:#fff!important;
    padding:12px 26px;
    border-radius:6px;
    text-decoration:none;
    display:inline-block;
    margin-top:15px;
    transition:all 0.3s ease;
}

.shop-btn:hover{
    background:#fff;
    color:var(--coffee-brown)!important;
    border:2px solid var(--coffee-brown);
}

/* PAGINATION */
.pagination-container{
    margin-top:25px;
}

.pagination-info{
    padding-top:10px;
}

.page-link{
    color:var(--coffee-brown);
    background:#fff;
    border:1px solid #ddd;
}

.page-item.active .page-link{
    background:var(--coffee-brown);
    border-color:var(--coffee-brown);
    color:#fff;
}

.page-link:hover{
    background:var(--coffee-brown);
    color:#fff;
    border-color:var(--coffee-brown);
}

/* SORT */
.form-inline.justify-content-end{
    display:flex;
    justify-content:flex-end;
}

#sort-select{
    width:auto;
    min-width:200px;
    border-radius:6px;
    border:1px solid #ddd;
    padding:6px 12px;
    background:#fff;
}

#sort-select:focus{
    outline:none;
    box-shadow:0 0 0 0.15rem rgba(198,134,66,0.2);
    border-color:var(--coffee-brown);
}

/* RESPONSIVE */
@media(max-width:767px){

    .col-md-6.text-right{
        text-align:left!important;
        margin-top:10px;
    }

    .form-inline.justify-content-end{
        justify-content:flex-start;
    }

    .view-details-btn{
        width:100%;
        text-align:center;
    }
    
    /* Orders section padding */
    .orders-section {
        padding: 60px 0 40px;
    }
    
    /* Page title */
    .page-title h1 {
        font-size: 28px;
    }
    
    /* Section title */
    .sec-title h2 {
        font-size: 24px;
    }
    
    .sec-title .text {
        font-size: 14px;
    }
    
    /* Orders container */
    .orders-container {
        padding: 15px;
    }
    
    /* Make table scrollable horizontally */
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 20px;
    }
    
    /* Table adjustments */
    .order-table {
        min-width: 700px;
        font-size: 13px;
    }
    
    .order-table th,
    .order-table td {
        padding: 12px 10px;
        white-space: nowrap;
    }
    
    /* Badge sizing */
    .badge {
        padding: 5px 10px;
        font-size: 11px;
    }
    
    /* Sort dropdown */
    #sort-select {
        min-width: 150px;
        font-size: 13px;
    }
    
    /* Pagination */
    .pagination-info {
        font-size: 13px;
        margin-bottom: 15px;
    }
    
    .pagination {
        font-size: 13px;
    }
    
    .page-link {
        padding: 6px 10px;
    }

}

/* Mobile phones (480px and below) */
@media(max-width:480px){
    
    .orders-section {
        padding: 40px 0 30px;
    }
    
    .page-title {
        padding: 80px 0 60px;
    }
    
    .page-title h1 {
        font-size: 24px;
    }
    
    .sec-title h2 {
        font-size: 20px;
    }
    
    .sec-title .text {
        font-size: 13px;
    }
    
    /* Orders container */
    .orders-container {
        padding: 12px;
    }
    
    /* Top bar stacking */
    .orders-container .row.mb-3 {
        margin-bottom: 15px !important;
    }
    
    .orders-container h5 {
        font-size: 16px;
        margin-bottom: 10px;
    }
    
    /* Sort section */
    .form-inline label {
        font-size: 13px;
        margin-bottom: 5px;
        display: block;
        width: 100%;
    }
    
    #sort-select {
        width: 100%;
        min-width: 100%;
        font-size: 13px;
    }
    
    /* Table further reduced */
    .order-table {
        min-width: 600px;
        font-size: 12px;
    }
    
    .order-table th,
    .order-table td {
        padding: 10px 8px;
    }
    
    /* Badge smaller */
    .badge {
        padding: 4px 8px;
        font-size: 10px;
    }
    
    /* View details button */
    .view-details-btn {
        padding: 8px 14px;
        font-size: 12px;
    }
    
    /* Empty state */
    .empty-orders {
        padding: 40px 15px;
    }
    
    .empty-orders .icon span {
        font-size: 50px;
    }
    
    .empty-orders h3 {
        font-size: 20px;
    }
    
    .empty-orders p {
        font-size: 14px;
    }
    
    .shop-btn {
        padding: 10px 20px;
        font-size: 14px;
    }
    
    /* Pagination adjustments */
    .pagination-container {
        margin-top: 15px;
    }
    
    .pagination-info {
        font-size: 12px;
        text-align: center;
        margin-bottom: 10px;
    }
    
    .pagination {
        justify-content: center !important;
        font-size: 12px;
    }
    
    .page-link {
        padding: 5px 8px;
        font-size: 12px;
    }
    
    /* Alert messages */
    .alert {
        padding: 12px 15px;
        font-size: 13px;
    }
}

/* Extra small devices (360px and below) */
@media(max-width:360px){
    
    .page-title h1 {
        font-size: 20px;
    }
    
    .sec-title h2 {
        font-size: 18px;
    }
    
    .orders-container {
        padding: 10px;
    }
    
    .order-table {
        min-width: 550px;
        font-size: 11px;
    }
    
    .order-table th,
    .order-table td {
        padding: 8px 6px;
    }
    
    .badge {
        padding: 3px 6px;
        font-size: 9px;
    }
    
    .view-details-btn {
        padding: 6px 12px;
        font-size: 11px;
    }
}

/* Landscape orientation optimization */
@media(max-width:767px) and (orientation: landscape){
    
    .page-title {
        padding: 60px 0 40px;
    }
    
    .orders-section {
        padding: 40px 0 30px;
    }
    
    .order-table {
        font-size: 12px;
    }
}

</style>

<?php include 'footer.php'; ?>