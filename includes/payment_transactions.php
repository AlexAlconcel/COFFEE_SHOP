<?php
/**
 * Payment Transactions Helper
 * Handles payment transaction records for online payments
 */

/**
 * Ensure payment_transactions table exists
 */
function payment_transactions_ensure_schema($link) {
    // Check if table exists
    $check = mysqli_query($link, "SHOW TABLES LIKE 'payment_transactions'");
    if (mysqli_num_rows($check) > 0) {
        return true;
    }
    
    // Create table
    $sql = "CREATE TABLE IF NOT EXISTS `payment_transactions` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `order_id` int(11) NOT NULL,
      `transaction_id` varchar(100) NOT NULL,
      `payment_method` enum('paypal','credit_card','debit_card','gcash','paymaya') NOT NULL,
      `payment_status` enum('pending','completed','failed','refunded') NOT NULL DEFAULT 'completed',
      `amount` decimal(10,2) NOT NULL,
      `currency` varchar(10) NOT NULL DEFAULT 'PHP',
      `payer_name` varchar(255) DEFAULT NULL,
      `payer_email` varchar(255) DEFAULT NULL,
      `card_last_four` varchar(4) DEFAULT NULL,
      `transaction_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `transaction_id` (`transaction_id`),
      KEY `order_id` (`order_id`),
      KEY `payment_status` (`payment_status`),
      KEY `transaction_date` (`transaction_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!mysqli_query($link, $sql)) {
        error_log("Failed to create payment_transactions table: " . mysqli_error($link));
        return false;
    }
    
    // Add transaction_id column to orders table if it doesn't exist
    $check_col = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'transaction_id'");
    if (mysqli_num_rows($check_col) == 0) {
        mysqli_query($link, "ALTER TABLE orders ADD COLUMN transaction_id varchar(100) DEFAULT NULL AFTER payment_status");
        mysqli_query($link, "ALTER TABLE orders ADD INDEX idx_transaction_id (transaction_id)");
    }
    
    return true;
}

/**
 * Create a payment transaction record
 */
function payment_transaction_create($link, $data) {
    payment_transactions_ensure_schema($link);
    
    $order_id = (int) ($data['order_id'] ?? 0);
    $transaction_id = mysqli_real_escape_string($link, $data['transaction_id'] ?? '');
    $payment_method = mysqli_real_escape_string($link, $data['payment_method'] ?? 'credit_card');
    $payment_status = mysqli_real_escape_string($link, $data['payment_status'] ?? 'completed');
    $amount = (float) ($data['amount'] ?? 0);
    $currency = mysqli_real_escape_string($link, $data['currency'] ?? 'PHP');
    $payer_name = isset($data['payer_name']) ? mysqli_real_escape_string($link, $data['payer_name']) : null;
    $payer_email = isset($data['payer_email']) ? mysqli_real_escape_string($link, $data['payer_email']) : null;
    $card_last_four = isset($data['card_last_four']) ? mysqli_real_escape_string($link, $data['card_last_four']) : null;
    
    // Validate required fields
    if ($order_id <= 0 || empty($transaction_id)) {
        return false;
    }
    
    // Check if transaction already exists
    $check = mysqli_query($link, "SELECT id FROM payment_transactions WHERE transaction_id = '$transaction_id' LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        return true; // Already exists, consider it success
    }
    
    // Insert transaction
    $sql = "INSERT INTO payment_transactions 
            (order_id, transaction_id, payment_method, payment_status, amount, currency, payer_name, payer_email, card_last_four, transaction_date)
            VALUES 
            ($order_id, '$transaction_id', '$payment_method', '$payment_status', $amount, '$currency', " .
            ($payer_name ? "'$payer_name'" : "NULL") . ", " .
            ($payer_email ? "'$payer_email'" : "NULL") . ", " .
            ($card_last_four ? "'$card_last_four'" : "NULL") . ", NOW())";
    
    if (mysqli_query($link, $sql)) {
        return mysqli_insert_id($link);
    }
    
    error_log("Failed to create payment transaction: " . mysqli_error($link));
    return false;
}

/**
 * Get payment transaction by order ID
 */
function payment_transaction_get_by_order($link, $order_id) {
    payment_transactions_ensure_schema($link);
    
    $order_id = (int) $order_id;
    $result = mysqli_query($link, "SELECT * FROM payment_transactions WHERE order_id = $order_id ORDER BY created_at DESC LIMIT 1");
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return null;
}

/**
 * Get payment transaction by transaction ID
 */
function payment_transaction_get_by_id($link, $transaction_id) {
    payment_transactions_ensure_schema($link);
    
    $transaction_id = mysqli_real_escape_string($link, $transaction_id);
    $result = mysqli_query($link, "SELECT * FROM payment_transactions WHERE transaction_id = '$transaction_id' LIMIT 1");
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return null;
}

/**
 * Update payment transaction status
 */
function payment_transaction_update_status($link, $transaction_id, $status) {
    payment_transactions_ensure_schema($link);
    
    $transaction_id = mysqli_real_escape_string($link, $transaction_id);
    $status = mysqli_real_escape_string($link, $status);
    
    if (!in_array($status, ['pending', 'completed', 'failed', 'refunded'])) {
        return false;
    }
    
    $sql = "UPDATE payment_transactions SET payment_status = '$status', updated_at = NOW() WHERE transaction_id = '$transaction_id'";
    return mysqli_query($link, $sql);
}

/**
 * Get all transactions for an order (in case of refunds/retries)
 */
function payment_transaction_get_all_by_order($link, $order_id) {
    payment_transactions_ensure_schema($link);
    
    $order_id = (int) $order_id;
    $result = mysqli_query($link, "SELECT * FROM payment_transactions WHERE order_id = $order_id ORDER BY created_at DESC");
    
    $transactions = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $transactions[] = $row;
        }
    }
    
    return $transactions;
}

/**
 * Format payment method for display
 */
function payment_method_label($method) {
    $labels = [
        'paypal' => 'PayPal',
        'credit_card' => 'Credit Card',
        'debit_card' => 'Debit Card',
        'gcash' => 'GCash',
        'paymaya' => 'PayMaya',
        'cash_on_delivery' => 'Cash on Delivery'
    ];
    
    return $labels[$method] ?? ucwords(str_replace('_', ' ', $method));
}

/**
 * Mask card number for security (show only last 4 digits)
 */
function mask_card_number($card_number) {
    $card_number = preg_replace('/\s+/', '', $card_number);
    if (strlen($card_number) < 4) {
        return '****';
    }
    return str_repeat('*', strlen($card_number) - 4) . substr($card_number, -4);
}
