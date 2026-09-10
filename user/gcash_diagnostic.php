<!DOCTYPE html>
<html>
<head>
    <title>GCash Payment Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #007DFF; border-bottom: 3px solid #007DFF; padding-bottom: 10px; }
        h2 { color: #333; margin-top: 30px; border-left: 4px solid #007DFF; padding-left: 10px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #007DFF; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        table th { background: #f8f8f8; font-weight: 600; }
        .code { background: #f4f4f4; padding: 10px; border-radius: 5px; font-family: monospace; margin: 10px 0; overflow-x: auto; }
        .btn { display: inline-block; padding: 10px 20px; background: #007DFF; color: #fff; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 GCash Payment System Diagnostic</h1>
        <p>This page checks if all GCash payment components are properly configured.</p>

        <?php
        session_start();
        include '../admin/connections.php';

        // Check 1: File Existence
        echo "<h2>1. File Existence Check</h2>";
        $files_to_check = [
            'checkout.php' => __DIR__ . '/checkout.php',
            'gcash_payment.php' => __DIR__ . '/gcash_payment.php',
            'order_overview.php' => __DIR__ . '/order_overview.php',
            'order_confirmation.php' => __DIR__ . '/order_confirmation.php',
        ];

        echo "<table>";
        echo "<tr><th>File</th><th>Status</th><th>Size</th><th>Readable</th></tr>";
        foreach ($files_to_check as $name => $path) {
            $exists = file_exists($path);
            $size = $exists ? filesize($path) : 0;
            $readable = $exists ? is_readable($path) : false;
            
            echo "<tr>";
            echo "<td><strong>$name</strong></td>";
            echo "<td>" . ($exists ? "<span class='success'>✓ EXISTS</span>" : "<span class='error'>✗ NOT FOUND</span>") . "</td>";
            echo "<td>" . ($exists ? number_format($size) . " bytes" : "N/A") . "</td>";
            echo "<td>" . ($readable ? "<span class='success'>YES</span>" : "<span class='error'>NO</span>") . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Check 2: Database Tables
        echo "<h2>2. Database Tables Check</h2>";
        $tables_to_check = ['orders', 'order_items', 'cart', 'users', 'menu', 'payment_transactions'];
        
        echo "<table>";
        echo "<tr><th>Table</th><th>Status</th><th>Row Count</th></tr>";
        foreach ($tables_to_check as $table) {
            $query = mysqli_query($link, "SHOW TABLES LIKE '$table'");
            $exists = mysqli_num_rows($query) > 0;
            
            $count = 0;
            if ($exists) {
                $count_query = mysqli_query($link, "SELECT COUNT(*) as count FROM $table");
                $count_row = mysqli_fetch_assoc($count_query);
                $count = $count_row['count'];
            }
            
            echo "<tr>";
            echo "<td><strong>$table</strong></td>";
            echo "<td>" . ($exists ? "<span class='success'>✓ EXISTS</span>" : "<span class='error'>✗ NOT FOUND</span>") . "</td>";
            echo "<td>" . ($exists ? number_format($count) : "N/A") . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Check 3: Recent GCash Orders
        echo "<h2>3. Recent GCash Orders</h2>";
        $gcash_orders = mysqli_query($link, "SELECT id, order_number, order_status, payment_status, payment_method, total_amount, created_at 
                                             FROM orders 
                                             WHERE payment_method = 'gcash' 
                                             ORDER BY created_at DESC 
                                             LIMIT 5");
        
        if (mysqli_num_rows($gcash_orders) > 0) {
            echo "<table>";
            echo "<tr><th>Order ID</th><th>Order Number</th><th>Order Status</th><th>Payment Status</th><th>Amount</th><th>Created</th></tr>";
            while ($order = mysqli_fetch_assoc($gcash_orders)) {
                echo "<tr>";
                echo "<td>" . $order['id'] . "</td>";
                echo "<td>" . $order['order_number'] . "</td>";
                echo "<td>" . $order['order_status'] . "</td>";
                echo "<td>" . $order['payment_status'] . "</td>";
                echo "<td>₱" . number_format($order['total_amount'], 2) . "</td>";
                echo "<td>" . date('M j, Y g:i A', strtotime($order['created_at'])) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<div class='info'>No GCash orders found in database yet.</div>";
        }

        // Check 4: Log File
        echo "<h2>4. Error Log Check</h2>";
        $log_file = '../order_errors.log';
        if (file_exists($log_file)) {
            echo "<p class='success'>✓ Log file exists at: <code>$log_file</code></p>";
            echo "<p>File size: " . number_format(filesize($log_file)) . " bytes</p>";
            
            // Show last 20 lines
            $lines = file($log_file);
            $last_lines = array_slice($lines, -20);
            
            echo "<h3>Last 20 Log Entries:</h3>";
            echo "<div class='code'>";
            foreach ($last_lines as $line) {
                if (strpos($line, 'ERROR') !== false) {
                    echo "<span class='error'>" . htmlspecialchars($line) . "</span>";
                } elseif (strpos($line, 'GCASH') !== false) {
                    echo "<span style='color: #007DFF; font-weight: bold;'>" . htmlspecialchars($line) . "</span>";
                } else {
                    echo htmlspecialchars($line);
                }
            }
            echo "</div>";
        } else {
            echo "<p class='warning'>⚠ Log file not found. It will be created when first GCash order is attempted.</p>";
        }

        // Check 5: Session Info
        echo "<h2>5. Session Information</h2>";
        if (isset($_SESSION['user_id'])) {
            echo "<p class='success'>✓ User is logged in (User ID: " . $_SESSION['user_id'] . ")</p>";
            
            $user_query = mysqli_query($link, "SELECT name, email FROM users WHERE id = " . $_SESSION['user_id']);
            if ($user = mysqli_fetch_assoc($user_query)) {
                echo "<p>Name: <strong>" . htmlspecialchars($user['name']) . "</strong></p>";
                echo "<p>Email: <strong>" . htmlspecialchars($user['email']) . "</strong></p>";
            }
        } else {
            echo "<p class='warning'>⚠ No user logged in. You need to log in to test checkout.</p>";
        }

        // Check 6: Cart Status
        if (isset($_SESSION['user_id'])) {
            echo "<h2>6. Cart Status</h2>";
            $cart_query = mysqli_query($link, "SELECT COUNT(*) as count FROM cart WHERE user_id = " . $_SESSION['user_id']);
            $cart_data = mysqli_fetch_assoc($cart_query);
            $cart_count = $cart_data['count'];
            
            if ($cart_count > 0) {
                echo "<p class='success'>✓ Cart has $cart_count item(s)</p>";
            } else {
                echo "<p class='warning'>⚠ Cart is empty. Add items to cart to test checkout.</p>";
            }
        }
        ?>

        <h2>7. Test Actions</h2>
        <div class="info">
            <p><strong>Use these links to test the GCash payment system:</strong></p>
            <a href="test_gcash_page.php" class="btn">Test File Access</a>
            <a href="test_gcash_redirect.php" class="btn">Test Redirect</a>
            <a href="checkout.php" class="btn">Go to Checkout</a>
            <a href="index.php" class="btn">Go to Menu</a>
            <a href="cart.php" class="btn">View Cart</a>
        </div>

        <h2>8. Expected Flow</h2>
        <div class="info">
            <h3>GCash Payment Flow:</h3>
            <ol>
                <li>User adds items to cart</li>
                <li>User goes to checkout and fills billing details</li>
                <li>User clicks <strong>"Pay with GCash"</strong> button (blue button)</li>
                <li>System creates order with status: <code>pending_payment</code>, payment: <code>unpaid</code></li>
                <li>User is redirected to <code>gcash_payment.php</code></li>
                <li>User fills GCash details (Account Name, Mobile Number)</li>
                <li>User clicks <strong>"Pay Now"</strong></li>
                <li>System deducts stock and updates order: status: <code>pending</code>, payment: <code>paid</code></li>
                <li>User is redirected to <code>order_overview.php</code> (success page)</li>
            </ol>
        </div>

        <h2>9. Troubleshooting</h2>
        <div class="info">
            <p><strong>If GCash payment doesn't work:</strong></p>
            <ul>
                <li>Check the error log file: <code>c:\xampp\htdocs\COFFEE_SHOP\order_errors.log</code></li>
                <li>Look for "===== GCASH BUTTON CLICKED =====" entries</li>
                <li>Check browser console (F12) for JavaScript errors</li>
                <li>Verify all form fields are filled before clicking GCash button</li>
                <li>Make sure you're logged in and have items in cart</li>
            </ul>
        </div>
    </div>
</body>
</html>
