<?php
// Simple test to verify redirect works
ob_start();
session_start();

// Simulate a test order ID
$test_order_id = 999;

echo "<!-- This should not appear if redirect works -->";

// Clean output buffer
while (ob_get_level()) {
    ob_end_clean();
}

// Test redirect
header("Location: gcash_payment.php?order_id=" . $test_order_id);
exit();
?>
