<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and include database connection
session_start();
include '../admin/connections.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo "Error: User not logged in";
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if required parameters are provided
if (!isset($_POST['order_id']) || empty($_POST['order_id']) || !isset($_POST['transaction_id']) || empty($_POST['transaction_id'])) {
    http_response_code(400); // Bad Request
    echo "Error: Missing required parameters";
    exit();
}

$order_id = mysqli_real_escape_string($link, $_POST['order_id']);
$transaction_id = mysqli_real_escape_string($link, $_POST['transaction_id']);

// Verify the order belongs to the user
$verify_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'");
if (!$verify_query || mysqli_num_rows($verify_query) == 0) {
    http_response_code(403); // Forbidden
    echo "Error: Order not found or does not belong to user";
    exit();
}

// Update the order status and payment information
$update_query = "UPDATE orders SET 
                payment_status = 'paid',
                order_status = 'processing',
                transaction_id = '$transaction_id',
                updated_at = NOW()
                WHERE id = '$order_id' AND user_id = '$user_id'";

$update_result = mysqli_query($link, $update_query);
if (!$update_result) {
    http_response_code(500); // Internal Server Error
    echo "Error updating order: " . mysqli_error($link);
    exit();
}

// Create an entry in the payment history table
$payment_query = "INSERT INTO payment_history (order_id, transaction_id, payment_method, amount, status, created_at)
                  SELECT id, '$transaction_id', payment_method, total_amount, 'completed', NOW()
                  FROM orders WHERE id = '$order_id'";

$payment_result = mysqli_query($link, $payment_query);
if (!$payment_result) {
    // Log error but don't fail the request
    error_log("Failed to create payment history: " . mysqli_error($link));
}

// Return success response
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Order status updated successfully',
    'order_id' => $order_id,
    'transaction_id' => $transaction_id
]);
?> 