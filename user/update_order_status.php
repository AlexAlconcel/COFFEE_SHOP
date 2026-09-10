<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and include database connection
session_start();
include '../admin/connections.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
require_once __DIR__ . '/../includes/payment_transactions.php';

// Ensure payment transactions table exists
payment_transactions_ensure_schema($link);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if required parameters are provided
if (!isset($_POST['order_id']) || empty($_POST['order_id']) || !isset($_POST['transaction_id']) || empty($_POST['transaction_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit();
}

$order_id = mysqli_real_escape_string($link, $_POST['order_id']);
$transaction_id = mysqli_real_escape_string($link, $_POST['transaction_id']);

// Verify the order belongs to the user
$verify_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'");
if (!$verify_query || mysqli_num_rows($verify_query) == 0) {
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Order not found or does not belong to user']);
    exit();
}

$order = mysqli_fetch_assoc($verify_query);

// Start transaction
mysqli_begin_transaction($link);

try {
    // Get order items to deduct stock
    $items_query = mysqli_query($link, "SELECT * FROM order_items WHERE order_id = '$order_id'");
    if (!$items_query) {
        throw new Exception("Failed to fetch order items: " . mysqli_error($link));
    }
    
    // Deduct stock for each item (only if order was pending_payment)
    if ($order['order_status'] == 'pending_payment') {
        while ($item = mysqli_fetch_assoc($items_query)) {
            $menu_id = $item['menu_id'];
            $serving_size = $item['serving_size'];
            $quantity = $item['quantity'];
            
            // Check if still available
            if (!menu_is_available_for_size($link, $menu_id, $serving_size, $quantity)) {
                throw new Exception("Insufficient stock for order items. Payment will be refunded.");
            }
            
            // Deduct ingredients/stock
            menu_deduct_ingredients($link, $menu_id, $serving_size, $quantity);
        }
    }
    
    // Update the order status and payment information
    $update_query = "UPDATE orders SET 
                    payment_status = 'paid',
                    order_status = 'pending',
                    transaction_id = '$transaction_id',
                    updated_at = NOW()
                    WHERE id = '$order_id' AND user_id = '$user_id'";
    
    $update_result = mysqli_query($link, $update_query);
    if (!$update_result) {
        throw new Exception("Error updating order: " . mysqli_error($link));
    }
    
    // Create payment transaction record
    $transaction_data = [
        'order_id' => $order_id,
        'transaction_id' => $transaction_id,
        'payment_method' => $order['payment_method'],
        'payment_status' => 'completed',
        'amount' => $order['total_amount'],
        'currency' => 'PHP',
        'payer_email' => $order['shipping_email']
    ];
    
    payment_transaction_create($link, $transaction_data);
    
    // Create an entry in the payment history table (if table exists)
    $payment_query = "INSERT INTO payment_history (order_id, transaction_id, payment_method, amount, status, created_at)
                      SELECT id, '$transaction_id', payment_method, total_amount, 'completed', NOW()
                      FROM orders WHERE id = '$order_id'";
    
    $payment_result = mysqli_query($link, $payment_query);
    if (!$payment_result) {
        // Log error but don't fail the request (table might not exist)
        error_log("Failed to create payment history: " . mysqli_error($link));
    }
    
    // Commit transaction
    mysqli_commit($link);
    
    // Return success response
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'message' => 'Order status updated successfully',
        'order_id' => $order_id,
        'transaction_id' => $transaction_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction
    mysqli_rollback($link);
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?> 
