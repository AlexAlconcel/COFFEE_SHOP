<?php
// Clean output buffer to prevent any HTML/output before JSON
if (ob_get_level()) ob_end_clean();
ob_start();

// Disable error display but log errors
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Start session for user authentication
session_start();

// Database connection - using the same connection as the main system
$link = mysqli_connect("localhost", "root", "", "coffeeshop_dtb") or die("Could not connect");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Set JSON response header
header('Content-Type: application/json');

// Check if required parameters are present
if (!isset($_POST['item_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit();
}

$item_id = mysqli_real_escape_string($link, $_POST['item_id']);
$quantity = (int)$_POST['quantity'];

// Validate quantity
if ($quantity < 1) {
    $quantity = 1;
}

// Update cart item
$query = "UPDATE cart SET quantity = $quantity WHERE id = $item_id AND user_id = $user_id";
$result = mysqli_query($link, $query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($link)]);
    exit();
}

// Get updated item details
$item_query = "SELECT c.id, c.quantity, f.menu_original_price, f.menu_discount_price, f.menu_stock
               FROM cart c
               JOIN menu f ON c.menu_id = f.id
               WHERE c.id = $item_id AND c.user_id = $user_id";

$item_result = mysqli_query($link, $item_query);

if (!$item_result) {
    echo json_encode(['success' => false, 'message' => 'Failed to retrieve updated item']);
    exit();
}

$item = mysqli_fetch_assoc($item_result);

// Calculate price
$price = ($item['menu_discount_price'] > 0 && $item['menu_discount_price'] < $item['menu_original_price']) 
         ? $item['menu_discount_price'] 
         : $item['menu_original_price'];

$item_total = $price * $item['quantity'];

// Get updated cart totals
$total_query = "SELECT SUM(
    CASE 
        WHEN f.menu_discount_price > 0 AND f.menu_discount_price < f.menu_original_price 
        THEN f.menu_discount_price * c.quantity 
        ELSE f.menu_original_price * c.quantity 
    END
) as subtotal
FROM cart c
JOIN menu f ON c.menu_id = f.id
WHERE c.user_id = $user_id";

$total_result = mysqli_query($link, $total_query);
$total_row = mysqli_fetch_assoc($total_result);
$subtotal = $total_row['subtotal'];

// Calculate shipping and grand total (assuming same logic as main cart)
$shipping_fee = ($subtotal > 0) ? 50 : 0; // Example shipping fee
$grand_total = $subtotal + $shipping_fee;

// Clean output buffer and send JSON
ob_end_clean();

echo json_encode([
    'success' => true,
    'item_total' => number_format($item_total, 2),
    'subtotal' => number_format($subtotal, 2),
    'shipping_fee' => number_format($shipping_fee, 2),
    'grand_total' => number_format($grand_total, 2),
    'quantity' => $item['quantity']
]);
exit();
?>

