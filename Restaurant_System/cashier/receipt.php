<?php
session_start();
include "../admin/connections.php";
require_once __DIR__ . '/../../includes/pos_orders_helper.php';

// Check if cashier is logged in
if (!isset($_SESSION["cashier_id"])) {
    header("Location: index.php");
    exit();
}

$cashier_id = $_SESSION["cashier_id"];
$cashier_username = $_SESSION["cashier_username"];

pos_orders_ensure_schema($link);

// Process order data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart = json_decode($_POST['cart'], true);
    $subtotal = floatval($_POST['subtotal']);
    $tax = floatval($_POST['tax']);
    $service = floatval($_POST['service']);
    $total = floatval($_POST['total']);
    
    // Generate order number
    $order_number = 'POS-' . date('YmdHis') . '-' . rand(1000, 9999);
    
    // Insert into orders table (we'll create a new table for POS orders)
    $order_query = "INSERT INTO pos_orders (
        order_number, cashier_id, cashier_username, subtotal, tax, 
        service_charge, total_amount, order_status, created_at
    ) VALUES (
        '$order_number', '$cashier_id', '$cashier_username', $subtotal, $tax, 
        $service, $total, 'completed', NOW()
    )";
    
    $order_result = mysqli_query($link, $order_query);
    if (!$order_result) {
        http_response_code(500);
        echo json_encode(['error' => 'Could not save order.']);
        exit();
    }
    $pos_order_id = pos_orders_resolve_insert_id($link, $order_number);
    if ($pos_order_id <= 0) {
        http_response_code(500);
        echo json_encode(['error' => 'Order saved but could not resolve order id.']);
        exit();
    }
    
    // Insert order items
    foreach ($cart as $item) {
        $menu_id = intval($item['id']);
        $quantity = intval($item['quantity']);
        $price = floatval($item['price']);
        
        $item_query = "INSERT INTO pos_order_items (
            pos_order_id, menu_id, quantity, price, created_at
        ) VALUES (
            $pos_order_id, $menu_id, $quantity, $price, NOW()
        )";
        
        mysqli_query($link, $item_query);
        
        // Update menu stock
        $stock_query = "UPDATE menu SET menu_stock = menu_stock - $quantity WHERE id = $menu_id";
        mysqli_query($link, $stock_query);
    }
    
    // Redirect to receipt page
    header("Location: receipt_fixed.php?order_id=$pos_order_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Driftwood Coffee POS - Point of Sale</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .processing-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="processing-container">
        <h2>
            <i class="fas fa-coffee"></i> Driftwood Coffee
        </h2>
        <p>Point of Sale Receipt</p>
        <div class="spinner"></div>
        <p class="mt-3">Please wait while we process your order...</p>
    </div>
</body>
</html>
