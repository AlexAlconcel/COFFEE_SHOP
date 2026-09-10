<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
include '../admin/connections.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check for POST request with required parameters
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['order_id']) || !isset($_POST['transaction_id']) || !isset($_POST['action'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request parameters']);
        exit();
    }
    
    $order_id = mysqli_real_escape_string($link, $_POST['order_id']);
    $transaction_id = mysqli_real_escape_string($link, $_POST['transaction_id']);
    $action = mysqli_real_escape_string($link, $_POST['action']);
} 
// Also support GET requests as a backup
else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['order_id']) || !isset($_GET['transaction_id']) || !isset($_GET['action'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request parameters']);
        exit();
    }
    
    $order_id = mysqli_real_escape_string($link, $_GET['order_id']);
    $transaction_id = mysqli_real_escape_string($link, $_GET['transaction_id']);
    $action = mysqli_real_escape_string($link, $_GET['action']);
}
else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit();
}

// Verify order belongs to user
$order_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'");
if (mysqli_num_rows($order_query) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Order not found or does not belong to user']);
    exit();
}

$order = mysqli_fetch_array($order_query);

// Process payment completion
if ($action === 'complete_payment') {
    // Update order status to paid
    $update_query = "UPDATE orders SET 
                     payment_status = 'paid', 
                     transaction_id = '$transaction_id',
                     order_status = 'processing'
                     WHERE id = '$order_id' AND user_id = '$user_id'";
    
    if (mysqli_query($link, $update_query)) {
        // Double check that the update was applied
        $check_update = mysqli_query($link, "SELECT payment_status FROM orders WHERE id = '$order_id'");
        $updated_order = mysqli_fetch_assoc($check_update);
        
        if ($updated_order['payment_status'] !== 'paid') {
            // Try one more time with a simpler query
            mysqli_query($link, "UPDATE orders SET payment_status = 'paid' WHERE id = '$order_id'");
        }
        
        // Record transaction in paypal_transactions table if it exists
        $check_table = mysqli_query($link, "SHOW TABLES LIKE 'paypal_transactions'");
        if (mysqli_num_rows($check_table) > 0) {
            $amount = $order['total_amount'];
            $email = $order['shipping_email'];
            
            mysqli_query($link, "INSERT INTO paypal_transactions 
                       (order_id, transaction_id, payment_status, payment_amount, payment_currency, payer_email) 
                       VALUES ('$order_id', '$transaction_id', 'completed', '$amount', 'PHP', '$email')");
        }
        
        echo json_encode(['status' => 'success', 'message' => 'Payment status updated successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update payment status: ' . mysqli_error($link)]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
?> 