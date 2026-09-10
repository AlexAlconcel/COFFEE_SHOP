<?php
echo "<h1>Testing GCash Payment Page</h1>";

// Test 1: Check if file exists
$file = __DIR__ . '/gcash_payment.php';
echo "<h2>Test 1: File Existence</h2>";
if (file_exists($file)) {
    echo "<p style='color:green;'>✓ gcash_payment.php EXISTS</p>";
    echo "<p>Location: $file</p>";
    echo "<p>Size: " . filesize($file) . " bytes</p>";
} else {
    echo "<p style='color:red;'>✗ gcash_payment.php NOT FOUND</p>";
}

// Test 2: Check if we can include it
echo "<h2>Test 2: Include Test</h2>";
echo "<p>Attempting to include gcash_payment.php...</p>";

// Start session first
session_start();
$_SESSION['user_id'] = 12; // Set a test user ID
$_GET['order_id'] = 1; // Set a test order ID

echo "<p style='color:blue;'>Session user_id set to: " . $_SESSION['user_id'] . "</p>";
echo "<p style='color:blue;'>GET order_id set to: " . $_GET['order_id'] . "</p>";

echo "<hr>";
echo "<h2>Test 3: Try to load the page</h2>";
echo "<p><a href='gcash_payment.php?order_id=1' target='_blank'>Click here to open gcash_payment.php with order_id=1</a></p>";
echo "<p><strong>Note:</strong> This will redirect to cart.php if order doesn't exist or doesn't belong to user.</p>";

echo "<hr>";
echo "<h2>Test 4: Check Database</h2>";
include '../admin/connections.php';

// Check if there are any GCash orders
$query = "SELECT id, order_number, user_id, payment_method, payment_status FROM orders WHERE payment_method = 'gcash' ORDER BY id DESC LIMIT 5";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<p style='color:green;'>✓ Found GCash orders in database:</p>";
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><th>Order ID</th><th>Order Number</th><th>User ID</th><th>Payment Method</th><th>Payment Status</th><th>Test Link</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['order_number'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['payment_method'] . "</td>";
        echo "<td>" . $row['payment_status'] . "</td>";
        echo "<td><a href='gcash_payment.php?order_id=" . $row['id'] . "' target='_blank'>Open Payment Page</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p><strong>Note:</strong> You must be logged in as the user who created the order to view the payment page.</p>";
} else {
    echo "<p style='color:red;'>✗ No GCash orders found in database</p>";
    echo "<p>Create a GCash order first by clicking 'Pay with GCash' on checkout page.</p>";
}

echo "<hr>";
echo "<p><a href='checkout.php'>Go to Checkout</a> | <a href='test_gcash_flow.php'>GCash Flow Test</a></p>";
?>
