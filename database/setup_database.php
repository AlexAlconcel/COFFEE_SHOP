<?php
// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection details
$host = 'localhost';
$user = 'root';
$password = '';

// Connect to MySQL server
$conn = mysqli_connect($host, $user, $password);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "<h2>Coffee Shop Management System Database Setup</h2>";

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS coffeeshop_dtb";
if (mysqli_query($conn, $sql)) {
    echo "<p style='color:green'>✓ Database 'coffeeshop_dtb' created successfully or already exists.</p>";
} else {
    echo "<p style='color:red'>✗ Error creating database: " . mysqli_error($conn) . "</p>";
    exit;
}

// Select the database
mysqli_select_db($conn, "coffeeshop_dtb");

// Create orders table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS orders (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    order_number VARCHAR(50) NOT NULL,
    order_status VARCHAR(20) NOT NULL DEFAULT 'pending',
    payment_method VARCHAR(50) NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'pending',
    transaction_id VARCHAR(255) NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_name VARCHAR(100) NOT NULL,
    shipping_email VARCHAR(100) NOT NULL,
    shipping_phone VARCHAR(20) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    shipping_city VARCHAR(100) NOT NULL,
    shipping_state VARCHAR(100) NOT NULL,
    shipping_zip_code VARCHAR(20) NOT NULL,
    shipping_country VARCHAR(100) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
)";

if (mysqli_query($conn, $sql)) {
    echo "<p style='color:green'>✓ Table 'orders' created successfully or already exists.</p>";
} else {
    echo "<p style='color:red'>✗ Error creating table: " . mysqli_error($conn) . "</p>";
}

// Create order_items table
$sql = "CREATE TABLE IF NOT EXISTS order_items (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) NOT NULL,
    food_id INT(11) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT(11) NOT NULL,
    KEY (order_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p style='color:green'>✓ Table 'order_items' created successfully or already exists.</p>";
} else {
    echo "<p style='color:red'>✗ Error creating table: " . mysqli_error($conn) . "</p>";
}

// Create payment_history table
$sql = "CREATE TABLE IF NOT EXISTS payment_history (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) NOT NULL,
    transaction_id VARCHAR(255) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY (order_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p style='color:green'>✓ Table 'payment_history' created successfully or already exists.</p>";
} else {
    echo "<p style='color:red'>✗ Error creating table: " . mysqli_error($conn) . "</p>";
}

// Check if the orders table needs updating
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'transaction_id'");
if (mysqli_num_rows($check_column) == 0) {
    // Add transaction_id column
    $alter_sql = "ALTER TABLE orders ADD COLUMN transaction_id VARCHAR(255) NULL AFTER payment_status";
    if (mysqli_query($conn, $alter_sql)) {
        echo "<p style='color:green'>✓ Added transaction_id column to orders table.</p>";
    } else {
        echo "<p style='color:red'>✗ Error adding transaction_id column: " . mysqli_error($conn) . "</p>";
    }
}

$check_column = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'updated_at'");
if (mysqli_num_rows($check_column) == 0) {
    // Add updated_at column
    $alter_sql = "ALTER TABLE orders ADD COLUMN updated_at DATETIME NULL AFTER created_at";
    if (mysqli_query($conn, $alter_sql)) {
        echo "<p style='color:green'>✓ Added updated_at column to orders table.</p>";
    } else {
        echo "<p style='color:red'>✗ Error adding updated_at column: " . mysqli_error($conn) . "</p>";
    }
}

// Close connection
mysqli_close($conn);

echo "<div style='margin-top: 20px; padding: 10px; background-color: #f8f9fa; border-radius: 5px;'>";
echo "<p><strong>Setup Complete!</strong> Your database has been configured with PayPal integration support.</p>";
echo "<p>Next steps:</p>";
echo "<ul>";
echo "<li><a href='user/index.php'>Go to homepage</a></li>";
echo "<li><a href='user/checkout.php'>Test checkout process</a></li>";
echo "<li><a href='user/orders.php'>View orders</a></li>";
echo "</ul>";
echo "</div>";
?> 