<?php
// Only start session if one doesn't already exist
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../admin/connections.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if required parameters are provided
if (!isset($_GET['order_id']) || empty($_GET['order_id']) || !isset($_GET['transaction_id']) || empty($_GET['transaction_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = mysqli_real_escape_string($link, $_GET['order_id']);
$transaction_id = mysqli_real_escape_string($link, $_GET['transaction_id']);

// Check if order exists and belongs to the user
$order_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'") or die(mysqli_error($link));

if (mysqli_num_rows($order_query) == 0) {
    header("Location: index.php");
    exit();
}

$order = mysqli_fetch_array($order_query);

// Update order payment status
mysqli_query($link, "UPDATE orders SET payment_status = 'paid' WHERE id = '$order_id'") or die(mysqli_error($link));

// Insert transaction details into PayPal transactions table
$amount = $order['total_amount'];
$email = $order['shipping_email'];

mysqli_query($link, "INSERT INTO paypal_transactions (order_id, transaction_id, payment_status, payment_amount, payment_currency, payer_email) 
                    VALUES ('$order_id', '$transaction_id', 'completed', '$amount', 'USD', '$email')") or die(mysqli_error($link));

// Redirect to order confirmation
header("Location: order_confirmation.php?order_id=" . $order_id);
exit();
?> 