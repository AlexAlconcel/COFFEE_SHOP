<?php
session_start();
include "../admin/connections.php";
require_once __DIR__ . '/../includes/menu_inventory.php';
require_once __DIR__ . '/../includes/pos_orders_helper.php';

header('Content-Type: application/json; charset=utf-8');

function pos_receipt_json_error($message, $code = 400)
{
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit();
}

// Check if cashier is logged in
if (!isset($_SESSION["cashier_id"])) {
    pos_receipt_json_error('Session expired. Please log in again.', 401);
}

$cashier_id = (int) $_SESSION["cashier_id"];
$cashier_username = mysqli_real_escape_string($link, $_SESSION["cashier_username"] ?? 'Cashier');

pos_orders_ensure_schema($link);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_receipt_json_error('Invalid request method.', 405);
}

$cart = json_decode($_POST['cart'] ?? '[]', true);
if (!is_array($cart) || count($cart) === 0) {
    pos_receipt_json_error('Cart is empty.');
}

$subtotal = floatval($_POST['subtotal'] ?? 0);
$tax = floatval($_POST['tax'] ?? 0);
$service = floatval($_POST['service'] ?? 0);
$total = floatval($_POST['total'] ?? 0);
$cash_paid = floatval($_POST['cash_paid'] ?? 0);
$change_amount = floatval($_POST['change_amount'] ?? 0);

if ($cash_paid < $total) {
    pos_receipt_json_error('Cash paid is less than the total amount.');
}

$order_number = 'POS-' . date('YmdHis') . '-' . rand(1000, 9999);
$order_number_sql = mysqli_real_escape_string($link, $order_number);

mysqli_begin_transaction($link);

$order_query = "INSERT INTO pos_orders (
    order_number, cashier_id, cashier_username, subtotal, tax,
    service_charge, total_amount, cash_paid, change_amount, order_status, payment_method, created_at
) VALUES (
    '$order_number_sql', $cashier_id, '$cashier_username', $subtotal, $tax,
    $service, $total, $cash_paid, $change_amount, 'completed', 'cash', NOW()
)";

if (!mysqli_query($link, $order_query)) {
    mysqli_rollback($link);
    pos_receipt_json_error('Could not save order. ' . mysqli_error($link), 500);
}

$pos_order_id = pos_orders_resolve_insert_id($link, $order_number);
if ($pos_order_id <= 0) {
    mysqli_rollback($link);
    pos_receipt_json_error('Order saved but could not resolve order id.', 500);
}

foreach ($cart as $item) {
    $menu_id = (int) ($item['id'] ?? 0);
    $quantity = (int) ($item['quantity'] ?? 0);
    $price = floatval($item['price'] ?? 0);
    $serving_size = isset($item['size']) ? mysqli_real_escape_string($link, $item['size']) : 'medium';
    if (!in_array($serving_size, ['small', 'medium', 'large'], true)) {
        $serving_size = 'medium';
    }

    if ($menu_id <= 0 || $quantity <= 0) {
        mysqli_rollback($link);
        pos_receipt_json_error('Invalid cart item.');
    }

    if (pos_order_items_have_serving_size($link)) {
        $item_query = "INSERT INTO pos_order_items (
            pos_order_id, menu_id, serving_size, quantity, price, created_at
        ) VALUES (
            $pos_order_id, $menu_id, '$serving_size', $quantity, $price, NOW()
        )";
    } else {
        $item_query = "INSERT INTO pos_order_items (
            pos_order_id, menu_id, quantity, price, created_at
        ) VALUES (
            $pos_order_id, $menu_id, $quantity, $price, NOW()
        )";
    }

    if (!mysqli_query($link, $item_query)) {
        mysqli_rollback($link);
        pos_receipt_json_error('Could not save order items. ' . mysqli_error($link), 500);
    }

    menu_deduct_ingredients($link, $menu_id, $serving_size, $quantity);
}

mysqli_commit($link);

echo json_encode([
    'success' => true,
    'order_id' => $pos_order_id,
    'order_number' => $order_number,
]);
exit();
