<?php
// Only start session if one doesn't already exist
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../admin/connections.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Store intended destination in session
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

// Check if food id is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: menu.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$menu_id = mysqli_real_escape_string($link, $_GET['id']);
$quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;

// Validate quantity
if ($quantity < 1) {
    $quantity = 1;
}

// Check if food exists and is available
$res = mysqli_query($link, "SELECT * FROM menu WHERE id = '$menu_id'") or die(mysqli_error($link));

if (mysqli_num_rows($res) == 0) {
    header("Location: menu.php?error=notfound");
    exit();
}

$food_row = mysqli_fetch_array($res);

// Check if food is available based on stock quantity
if ($food_row['menu_stock'] <= 0) {
    header("Location: menu.php?error=unavailable");
    exit();
}

// Check if requested quantity is available in stock
if ($quantity > $food_row['menu_stock']) {
    // If requested quantity exceeds available stock, limit to available stock
    $quantity = $food_row['menu_stock'];
}

// Get food details for success message
$food_name = $food_row['menu_name'];

// Check if food is already in cart
$check = mysqli_query($link, "SELECT * FROM cart WHERE user_id = '$user_id' AND menu_id = '$menu_id'") or die(mysqli_error($link));

if (mysqli_num_rows($check) > 0) {
    // Update quantity
    $row = mysqli_fetch_array($check);
    $new_quantity = $row['quantity'] + $quantity;
    
    mysqli_query($link, "UPDATE cart SET quantity = '$new_quantity' WHERE id = '{$row['id']}'") or die(mysqli_error($link));
} else {
    // Add to cart
    mysqli_query($link, "INSERT INTO cart (user_id, menu_id, quantity) VALUES ('$user_id', '$menu_id', '$quantity')") or die(mysqli_error($link));
}

// Get the referring page
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'menu.php';

// Redirect based on whether order_now was clicked
if (isset($_GET['order_now']) && $_GET['order_now'] == '1') {
    // If "Order Now" was clicked, redirect to checkout
    header("Location: checkout.php");
} else {
    // Otherwise redirect back to the referring page with success message
    if (strpos($referrer, '?') !== false) {
        $redirect_url = $referrer . "&cart_success=1&item=" . urlencode($food_name);
    } else {
        $redirect_url = $referrer . "?cart_success=1&item=" . urlencode($food_name);
    }
    header("Location: $redirect_url");
}
exit();
?> 