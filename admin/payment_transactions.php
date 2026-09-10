<?php
session_start();
include "connections.php";
require_once __DIR__ . '/../includes/payment_transactions.php';

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Ensure table exists
payment_transactions_ensure_schema($link);

// Get filter parameters
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$payment_method = isset($_GET['payment_method']) ? trim($_GET['payment_method']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

// Build query
$where_clauses = [];

if ($date_from !== '') {
    $where_clauses[] = "DATE(pt.transaction_date) >= '" . mysqli_real_escape_string($link, $date_from) . "'";
}
if ($date_to !== '') {
    $where_clauses[] = "DATE(pt.transaction_date) <= '" . mysqli_real_escape_string($link, $date_to) . "'";
}
if ($payment_method !== '') {
    $where_clauses[] = "pt.payment_method = '" . mysqli_real_escape_string($link, $payment_method) . "'";
}
if ($status !== '') {
    $where_clauses[] = "pt.payment_status = '" . mysqli_real_escape_string($link, $status) . "'";
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

// Get transactions
$query = "SELECT pt.*, o.order_number, o.shipping_name, o.shipping_email 
          FROM payment_transactions pt
          LEFT JOIN orders o ON pt.order_id = o.id
          $where_sql
          ORDER BY pt.transaction_date DESC
          LIMIT 200";

$transactions = mysqli_query($link, $query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_count,
                SUM(CASE WHEN payment_status = 'completed' THEN amount ELSE 0 END) as total_completed,
                SUM(CASE WHEN payment_status = 'failed' THEN 1 ELSE 0 END) as failed_count
                FROM payment_transactions pt
                $where_sql";
$stats = mysqli_fetch_assoc(mysqli_query($link, $stats_query));

include "header.php";
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Payment Transactions</h1>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="animated fadeIn">
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Total Transactions</h6>
                        <h3><?php echo number_format($stats['total_count']); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Completed Amount</h6>
                        <h3 class="text-success">₱<?php echo number_format($stats['total_completed'], 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Failed Transactions</h6>
                        <h3 class="text-danger"><?php echo number_format($stats['failed_count']); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <strong class="card-title">Payment Transactions</strong>
                        <div class="float-right">
                            <form action="" method="get" class="form-inline">
                                <input type="date" name="date_from" class="form-control form-control-sm mr-2" 
                                       value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From">
                                <input type="date" name="date_to" class="form-control form-control-sm mr-2" 
                                       value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To">
                                
                                <select name="payment_method" class="form-control form-control-sm mr-2">
                                    <option value="">All Methods</option>
                                    <option value="paypal" <?php echo $payment_method === 'paypal' ? 'selected' : ''; ?>>PayPal</option>
                                    <option value="credit_card" <?php echo $payment_method === 'credit_card' ? 'selected' : ''; ?>>Credit Card</option>
                                    <option value="debit_card" <?php echo $payment_method === 'debit_card' ? 'selected' : ''; ?>>Debit Card</option>
                                </select>
                                
                                <select name="status" class="form-control form-control-sm mr-2">
                                    <option value="">All Status</option>
                                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                    <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                </select>
                                
                                <button type="submit" class="btn btn-sm btn-primary mr-2">Filter</button>
                                
                                <?php if($date_from || $date_to || $payment_method || $status): ?>
                                <a href="payment_transactions.php" class="btn btn-sm btn-secondary">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Transaction ID</th>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Payment Method</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Card</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($transactions) == 0): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No transactions found</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php while($txn = mysqli_fetch_array($transactions)): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($txn['transaction_id']); ?></code></td>
                                        <td>
                                            <a href="view_order.php?id=<?php echo $txn['order_id']; ?>">
                                                <?php echo htmlspecialchars($txn['order_number']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($txn['payer_name'] ?: $txn['shipping_name']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($txn['payer_email'] ?: $txn['shipping_email']); ?></small>
                                        </td>
                                        <td><?php echo payment_method_label($txn['payment_method']); ?></td>
                                        <td><strong>₱<?php echo number_format($txn['amount'], 2); ?></strong></td>
                                        <td>
                                            <?php
                                            $badge_class = '';
                                            switch($txn['payment_status']) {
                                                case 'completed': $badge_class = 'badge-success'; break;
                                                case 'failed': $badge_class = 'badge-danger'; break;
                                                case 'refunded': $badge_class = 'badge-warning'; break;
                                                default: $badge_class = 'badge-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <?php echo ucfirst($txn['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y g:i A', strtotime($txn['transaction_date'])); ?></td>
                                        <td>
                                            <?php if($txn['card_last_four']): ?>
                                                <span class="text-muted">****<?php echo htmlspecialchars($txn['card_last_four']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
