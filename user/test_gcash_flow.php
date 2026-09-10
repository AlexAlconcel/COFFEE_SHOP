<?php
session_start();
include '../admin/connections.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>GCash Flow Test</title>";
echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .info{color:blue;} pre{background:#f4f4f4;padding:10px;border-radius:5px;}</style>";
echo "</head><body>";
echo "<h1>GCash Payment Flow Test</h1>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p class='error'>❌ Not logged in. <a href='login.php'>Login first</a></p>";
    echo "</body></html>";
    exit();
}

$user_id = $_SESSION['user_id'];
echo "<p class='success'>✓ User logged in (ID: $user_id)</p>";

// Check for recent GCash orders
echo "<h2>Recent GCash Orders</h2>";
$gcash_orders = mysqli_query($link, "SELECT * FROM orders WHERE payment_method = 'gcash' ORDER BY created_at DESC LIMIT 5");

if (mysqli_num_rows($gcash_orders) > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr style='background:#f0f0f0;'><th>Order ID</th><th>Order Number</th><th>Status</th><th>Payment</th><th>Total</th><th>Created</th><th>Action</th></tr>";
    
    while ($order = mysqli_fetch_assoc($gcash_orders)) {
        echo "<tr>";
        echo "<td>" . $order['id'] . "</td>";
        echo "<td>" . $order['order_number'] . "</td>";
        echo "<td>" . $order['order_status'] . "</td>";
        echo "<td>" . $order['payment_status'] . "</td>";
        echo "<td>₱" . number_format($order['total_amount'], 2) . "</td>";
        echo "<td>" . date('M j, Y g:i A', strtotime($order['created_at'])) . "</td>";
        echo "<td><a href='gcash_payment.php?order_id=" . $order['id'] . "' target='_blank'>Open Payment Page</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='info'>No GCash orders found yet.</p>";
}

// Check error log
echo "<h2>Recent Error Log Entries</h2>";
$log_file = '../order_errors.log';
if (file_exists($log_file)) {
    $lines = file($log_file);
    $last_lines = array_slice($lines, -30);
    
    echo "<pre style='max-height:400px;overflow-y:auto;'>";
    foreach ($last_lines as $line) {
        if (strpos($line, 'GCASH') !== false) {
            echo "<strong style='color:#007DFF;'>" . htmlspecialchars($line) . "</strong>";
        } elseif (strpos($line, 'ERROR') !== false) {
            echo "<strong style='color:red;'>" . htmlspecialchars($line) . "</strong>";
        } else {
            echo htmlspecialchars($line);
        }
    }
    echo "</pre>";
} else {
    echo "<p class='info'>No error log file found yet.</p>";
}

// Test direct access to gcash_payment.php
echo "<h2>Test Direct Access</h2>";
echo "<p>Try accessing gcash_payment.php directly:</p>";
echo "<ul>";
echo "<li><a href='gcash_payment.php' target='_blank'>gcash_payment.php (no order_id)</a> - Should redirect to cart</li>";
echo "<li><a href='gcash_payment.php?order_id=999' target='_blank'>gcash_payment.php?order_id=999</a> - Should redirect to cart (invalid order)</li>";
echo "</ul>";

// Check if gcash_payment.php exists
$gcash_file = __DIR__ . '/gcash_payment.php';
if (file_exists($gcash_file)) {
    echo "<p class='success'>✓ gcash_payment.php exists</p>";
    echo "<p>File size: " . number_format(filesize($gcash_file)) . " bytes</p>";
} else {
    echo "<p class='error'>❌ gcash_payment.php NOT FOUND!</p>";
}

// Test form submission
echo "<h2>Test GCash Order Creation</h2>";
echo "<p>This will simulate clicking the GCash button:</p>";

// Check if user has items in cart
$cart_check = mysqli_query($link, "SELECT COUNT(*) as count FROM cart WHERE user_id = '$user_id'");
$cart_data = mysqli_fetch_assoc($cart_check);
$cart_count = $cart_data['count'];

if ($cart_count > 0) {
    echo "<p class='success'>✓ You have $cart_count item(s) in cart</p>";
    echo "<form method='post' action='checkout.php' style='background:#f9f9f9;padding:20px;border-radius:5px;'>";
    echo "<input type='hidden' name='place_order_gcash' value='1'>";
    echo "<input type='hidden' name='name' value='Test User'>";
    echo "<input type='hidden' name='email' value='test@test.com'>";
    echo "<input type='hidden' name='phone' value='09123456789'>";
    echo "<input type='hidden' name='address' value='Test Address'>";
    echo "<input type='hidden' name='city' value='Test City'>";
    echo "<input type='hidden' name='state' value='Test State'>";
    echo "<input type='hidden' name='zip_code' value='1234'>";
    echo "<input type='hidden' name='country' value='Philippines'>";
    echo "<input type='hidden' name='notes' value='Test order from diagnostic'>";
    echo "<p><strong>⚠️ Warning:</strong> This will create a real order and clear your cart!</p>";
    echo "<button type='submit' style='background:#007DFF;color:#fff;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;font-size:16px;'>Create Test GCash Order</button>";
    echo "</form>";
} else {
    echo "<p class='error'>❌ Cart is empty. <a href='index.php'>Add items to cart first</a></p>";
}

echo "<hr>";
echo "<p><a href='gcash_diagnostic.php'>← Back to Diagnostic</a> | <a href='checkout.php'>Go to Checkout</a></p>";
echo "</body></html>";
?>
