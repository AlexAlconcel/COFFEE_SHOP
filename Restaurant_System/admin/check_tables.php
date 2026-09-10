<?php
include "connections.php";

// Check if the order_reports table exists
$check_table = mysqli_query($link, "SHOW TABLES LIKE 'order_reports'");
echo "order_reports table exists: " . (mysqli_num_rows($check_table) > 0 ? "Yes" : "No") . "<br>";

// Check the structure of the orders table
$check_orders = mysqli_query($link, "DESCRIBE orders");
echo "<h3>Orders Table Structure:</h3>";
echo "<pre>";
while ($row = mysqli_fetch_assoc($check_orders)) {
    print_r($row);
    echo "<br>";
}
echo "</pre>";

// List all tables in the database
$tables = mysqli_query($link, "SHOW TABLES");
echo "<h3>All Tables in Database:</h3>";
echo "<ul>";
while ($table = mysqli_fetch_row($tables)) {
    echo "<li>" . $table[0] . "</li>";
}
echo "</ul>";
?>
