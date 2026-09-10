<?php
// Test if order INSERT query works with actual table structure
session_start();
include '../admin/connections.php';

echo "<h1>Testing Order Insert Query</h1>";

// Test query structure (without actually inserting)
$test_user_id = 1;
$test_order_number = "TEST-" . time();
$test_order_status = "pending_payment";
$test_payment_method = "gcash";
$test_payment_status = "unpaid";
$test_total = 100.00;
$test_name = "Test User";
$test_email = "test@test.com";
$test_phone = "09123456789";
$test_address = "Test Address";
$test_city = "Test City";
$test_state = "Test State";
$test_zip = "1234";
$test_notes = "Test notes";

// This is the query structure we're using now (NO shipping_country)
$order_query = "INSERT INTO orders (user_id, order_number, order_status, payment_method, payment_status, total_amount, 
                shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, 
                shipping_state, shipping_zip_code, notes, created_at) 
                VALUES ('$test_user_id', '$test_order_number', '$test_order_status', '$test_payment_method', '$test_payment_status', '$test_total', 
                '$test_name', '$test_email', '$test_phone', '$test_address', '$test_city', '$test_state', '$test_zip', '$test_notes', NOW())";

echo "<h2>Query Structure:</h2>";
echo "<pre>" . htmlspecialchars($order_query) . "</pre>";

echo "<h2>Columns in Query:</h2>";
echo "<ol>";
echo "<li>user_id</li>";
echo "<li>order_number</li>";
echo "<li>order_status</li>";
echo "<li>payment_method</li>";
echo "<li>payment_status</li>";
echo "<li>total_amount</li>";
echo "<li>shipping_name</li>";
echo "<li>shipping_email</li>";
echo "<li>shipping_phone</li>";
echo "<li>shipping_address</li>";
echo "<li>shipping_city</li>";
echo "<li>shipping_state</li>";
echo "<li>shipping_zip_code</li>";
echo "<li>notes</li>";
echo "<li>created_at</li>";
echo "</ol>";

echo "<h2>Actual Table Structure:</h2>";
$result = mysqli_query($link, "DESCRIBE orders");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Test Insert (Dry Run)</h2>";
echo "<p><strong>Note:</strong> This will NOT actually insert data, just test the query syntax.</p>";

// Test the query syntax
$test_result = mysqli_query($link, "EXPLAIN $order_query");
if ($test_result) {
    echo "<p style='color: green; font-weight: bold;'>✓ Query syntax is VALID!</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>✗ Query syntax ERROR: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><a href='gcash_diagnostic.php'>← Back to Diagnostic</a></p>";
?>
