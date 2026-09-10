<?php
session_start();
include "connections.php";
require_once __DIR__ . '/../includes/pos_orders_helper.php';

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

pos_orders_ensure_schema($link);

$status_filter = '';
$sort_order = 'DESC';
$date_filter = '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$filter_date = isset($_GET['filter_date']) ? trim($_GET['filter_date']) : '';

if (isset($_GET['status']) && in_array($_GET['status'], ['pending', 'processing', 'completed', 'cancelled'], true)) {
    $status_filter = " WHERE order_status='" . mysqli_real_escape_string($link, $_GET['status']) . "'";
}

if ($date_from !== '' || $date_to !== '') {
    $parts = [];
    if ($date_from !== '') {
        $parts[] = "DATE(created_at) >= '" . mysqli_real_escape_string($link, $date_from) . "'";
    }
    if ($date_to !== '') {
        $parts[] = "DATE(created_at) <= '" . mysqli_real_escape_string($link, $date_to) . "'";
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
        $date_filter = " WHERE DATE(created_at) = '$fd'";
    } else {
        $date_filter = " AND DATE(created_at) = '$fd'";
    }
}

if (isset($_GET['sort']) && $_GET['sort'] === 'date_asc') {
    $sort_order = 'ASC';
}

$orders = mysqli_query($link,
    "SELECT * FROM pos_orders $status_filter $date_filter ORDER BY created_at $sort_order"
);

include "header.php";
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>POS / In-Store Orders</h1>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="alert alert-info mb-3">
        <strong>In-store sales</strong> from the cashier POS. Online orders are under
        <a href="manage_orders.php">User Orders (Online)</a>.
    </div>

    <div class="animated fadeIn">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">POS Orders List</strong>
                        <div class="float-right">
                            <form action="" method="get" class="form-inline">
                                <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                                    <option value="" <?php echo empty($_GET['status']) ? 'selected' : ''; ?>>All Orders</option>
                                    <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo (isset($_GET['status']) && $_GET['status'] === 'processing') ? 'selected' : ''; ?>>Processing</option>
                                    <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] === 'completed') ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                </select>

                                <select name="sort" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                                    <option value="date_desc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] !== 'date_asc') ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="date_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] === 'date_asc') ? 'selected' : ''; ?>>Oldest First</option>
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
                                    'type' => 'pos',
                                    'status' => isset($_GET['status']) ? $_GET['status'] : '',
                                    'date_from' => $date_from,
                                    'date_to' => $date_to,
                                    'filter_date' => $filter_date,
                                ]));
                                ?>
                                <a href="export_orders_csv.php?<?php echo htmlspecialchars($export_q); ?>"
                                   class="btn btn-sm btn-success ml-2" title="Export filtered POS orders to CSV">
                                    <i class="fa fa-download"></i> Export CSV
                                </a>

                                <?php if (!empty($_GET['status']) || !empty($_GET['sort']) || $date_from !== '' || $date_to !== '' || $filter_date !== ''): ?>
                                <a href="pos_orders.php" class="btn btn-sm btn-secondary ml-2">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
                    <div class="alert alert-success mb-0 mx-3 mt-3">Order status updated successfully.</div>
                    <?php endif; ?>

                    <div class="card-body">
                        <table id="bootstrap-data-table" class="table table-striped table-bordered no-auto-datatable">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Cashier</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                    <th>Order Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $row_count = 0;
                                while ($order = mysqli_fetch_assoc($orders)):
                                    $row_count++;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['cashier_username']); ?></td>
                                    <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td><?php echo ucfirst($order['payment_method']); ?></td>
                                    <td>
                                        <?php
                                        $order_status_class = 'badge-warning';
                                        if ($order['order_status'] === 'processing') {
                                            $order_status_class = 'badge-danger';
                                        } elseif ($order['order_status'] === 'completed') {
                                            $order_status_class = 'badge-success';
                                        } elseif ($order['order_status'] === 'cancelled') {
                                            $order_status_class = 'badge-secondary';
                                        }
                                        ?>
                                        <span class="badge <?php echo $order_status_class; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="view_pos_order.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-sm btn-outline-primary" title="View order">
                                            <i class="fa fa-eye" style="font-size: 20px;"></i>
                                        </a>
                                        <a href="print_receipt.php?type=pos&id=<?php echo (int) $order['id']; ?>&print=1" class="btn btn-sm btn-outline-info" target="_blank" title="Reprint receipt">
                                            <i class="fa fa-print" style="font-size: 20px;"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if ($row_count === 0): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No POS orders found</td>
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
            order: [[5, 'desc']],
            columnDefs: [{ orderable: false, targets: 6 }],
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
