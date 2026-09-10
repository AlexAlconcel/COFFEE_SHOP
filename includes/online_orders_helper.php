<?php
/**
 * Online order workflow (user ↔ cashier).
 *
 * PayPal: paid online → store completes → Ready to Receive → user confirms receipt.
 * COD: payment pending until delivery → store completes → Ready to Receive → user pays & confirms → Completed + Paid.
 */

function online_orders_ensure_schema($link)
{
    $col = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'user_received_at'");
    if ($col && mysqli_num_rows($col) === 0) {
        mysqli_query($link, "ALTER TABLE orders ADD COLUMN user_received_at DATETIME NULL DEFAULT NULL AFTER updated_at");
    }
}

function online_order_is_cod($order)
{
    return is_array($order) && ($order['payment_method'] ?? '') === 'cash_on_delivery';
}

function online_order_is_gcash($order)
{
    return is_array($order) && ($order['payment_method'] ?? '') === 'gcash';
}

function online_order_is_paypal($order)
{
    return is_array($order) && in_array(($order['payment_method'] ?? ''), ['paypal', 'credit_card', 'debit_card']);
}

function online_order_user_has_confirmed_received($order)
{
    return is_array($order) && !empty($order['user_received_at'])
        && $order['user_received_at'] !== '0000-00-00 00:00:00';
}

/** Customer journey finished (received / paid on delivery). */
function online_order_is_customer_complete($order)
{
    if (!is_array($order)) {
        return false;
    }
    if (online_order_user_has_confirmed_received($order)) {
        return true;
    }
    // COD cannot be "Ready to Receive" and paid — paid on delivery means done
    if (online_order_is_cod($order) && ($order['payment_status'] ?? '') === 'paid') {
        return true;
    }
    return false;
}

/**
 * Store has prepared order; customer should confirm receipt.
 * GCash/PayPal: only when already paid online.
 * COD: only while payment is still pending (pay on delivery).
 */
function online_order_awaiting_user_receive($order)
{
    if (!is_array($order)) {
        return false;
    }
    if (online_order_is_customer_complete($order)) {
        return false;
    }
    $status = $order['order_status'] ?? '';
    if ($status === 'cancelled' || $status === 'pending' || $status === 'pending_payment') {
        return false;
    }
    if (!in_array($status, ['processing', 'completed'], true)) {
        return false;
    }

    // GCash and PayPal: must be paid already
    if (online_order_is_gcash($order) || online_order_is_paypal($order)) {
        return ($order['payment_status'] ?? '') === 'paid';
    }
    // COD: payment still pending (will pay on delivery)
    if (online_order_is_cod($order)) {
        $ps = $order['payment_status'] ?? 'pending';
        return in_array($ps, ['pending', 'unpaid'], true);
    }
    return false;
}

function online_orders_awaiting_receive_count($link, $user_id)
{
    online_orders_ensure_schema($link);
    $user_id = (int) $user_id;
    $row = mysqli_fetch_assoc(mysqli_query(
        $link,
        "SELECT COUNT(*) AS c FROM orders
         WHERE user_id = $user_id
         AND order_status IN ('processing', 'completed')
         AND (user_received_at IS NULL OR user_received_at = '0000-00-00 00:00:00')
         AND (
             (payment_method IN ('paypal', 'gcash', 'credit_card', 'debit_card') AND payment_status = 'paid')
             OR (payment_method = 'cash_on_delivery' AND payment_status IN ('pending', 'unpaid'))
         )"
    ));
    return (int) ($row['c'] ?? 0);
}

function online_order_user_can_cancel($order)
{
    // Can only cancel if pending or pending_payment
    $status = $order['order_status'] ?? '';
    return in_array($status, ['pending', 'pending_payment']);
}

function online_order_user_can_confirm_received($order)
{
    return online_order_awaiting_user_receive($order);
}

function online_order_confirm_received_sql($order)
{
    // COD: Mark as completed AND paid (they pay on delivery when confirming receipt)
    if (online_order_is_cod($order)) {
        return "UPDATE orders SET user_received_at = NOW(), order_status = 'completed', payment_status = 'paid' WHERE id = ";
    }
    // GCash/PayPal: Already paid, just update received timestamp (status stays completed)
    return "UPDATE orders SET user_received_at = NOW() WHERE id = ";
}

function online_order_status_label($order)
{
    if (!is_array($order)) {
        return 'Unknown';
    }
    
    $order_status = $order['order_status'] ?? '';
    
    // Cancelled
    if ($order_status === 'cancelled') {
        return 'Cancelled';
    }
    
    // Awaiting payment (GCash not yet paid)
    if ($order_status === 'pending_payment') {
        return 'Awaiting Payment';
    }
    
    // Customer has confirmed receipt
    if (online_order_is_customer_complete($order)) {
        return 'Completed';
    }
    
    // Ready to receive (cashier completed, waiting for user confirmation)
    if (online_order_awaiting_user_receive($order)) {
        return 'Ready to Receive';
    }
    
    // Pending (initial state after order placed)
    if ($order_status === 'pending') {
        return 'Pending';
    }
    
    // Processing
    if ($order_status === 'processing') {
        return 'Processing';
    }
    
    // Completed
    if ($order_status === 'completed') {
        return 'Completed';
    }
    
    return ucfirst($order_status ?: 'Unknown');
}

function online_order_payment_label($order)
{
    if (!is_array($order)) {
        return 'Unknown';
    }
    
    $payment_status = $order['payment_status'] ?? '';
    $order_status = $order['order_status'] ?? '';
    
    // Failed payment
    if ($payment_status === 'failed') {
        return 'Failed';
    }
    
    // GCash/PayPal: Show actual payment status (paid/unpaid)
    if (online_order_is_gcash($order) || online_order_is_paypal($order)) {
        if ($payment_status === 'paid') {
            return 'Paid';
        }
        if ($payment_status === 'unpaid') {
            return 'Unpaid';
        }
        return 'Pending';
    }
    
    // COD: Payment is pending until user confirms receipt
    if (online_order_is_cod($order)) {
        if ($payment_status === 'paid') {
            return 'Paid';
        }
        // Still pending even if order is completed (pay on delivery)
        return 'Pending';
    }
    
    // Default fallback
    if ($payment_status === 'paid') {
        return 'Paid';
    }
    return 'Pending';
}

function online_order_status_badge_class($order)
{
    $label = online_order_status_label($order);
    switch ($label) {
        case 'Completed':
            return 'success-badge';
        case 'Cancelled':
            return 'danger-badge';
        case 'Awaiting Payment':
            return 'info-badge';
        case 'Ready to Receive':
            return 'warning-badge';
        case 'Pending':
            return 'warning-badge';
        default:
            return 'warning-badge';
    }
}

function online_order_payment_badge_class($order)
{
    $label = online_order_payment_label($order);
    switch ($label) {
        case 'Paid':
            return 'success-badge';
        case 'Failed':
            return 'danger-badge';
        default:
            return 'warning-badge';
    }
}
