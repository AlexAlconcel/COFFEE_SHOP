<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../admin/connections.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
menu_inventory_ensure_schema($link);

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: menu.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$menu_id = (int) $_GET['id'];
$quantity = isset($_GET['quantity']) ? (int) $_GET['quantity'] : 1;
$uses_sizes = menu_item_uses_sizes($link, $menu_id);
$serving_size = isset($_GET['serving_size']) ? $_GET['serving_size'] : 'medium';
if (!$uses_sizes) {
    $serving_size = 'medium';
} elseif (!in_array($serving_size, ['small', 'medium', 'large'], true)) {
    $serving_size = 'medium';
}
if ($quantity < 1) {
    $quantity = 1;
}

$res = mysqli_query($link, "SELECT * FROM menu WHERE id = $menu_id");
if (!$res || mysqli_num_rows($res) == 0) {
    header("Location: menu.php?error=notfound");
    exit();
}

$food_row = mysqli_fetch_array($res);
$food_name = $food_row['menu_name'];

$avail_status = menu_get_availability_status($link, $menu_id, $serving_size, $quantity);
if ($avail_status !== 'available') {
    $err = $avail_status === 'out_of_stock' ? 'out_of_stock' : 'unavailable';
    header("Location: coffee.php?id=$menu_id&error=$err");
    exit();
}

$size_esc = mysqli_real_escape_string($link, $serving_size);
$check = mysqli_query($link, "SELECT * FROM cart WHERE user_id = '$user_id' AND menu_id = '$menu_id' AND serving_size = '$size_esc'");

if ($check && mysqli_num_rows($check) > 0) {
    $row = mysqli_fetch_array($check);
    $new_quantity = $row['quantity'] + $quantity;
    $avail_status = menu_get_availability_status($link, $menu_id, $serving_size, $new_quantity);
    if ($avail_status !== 'available') {
        $err = $avail_status === 'out_of_stock' ? 'out_of_stock' : 'unavailable';
        header("Location: coffee.php?id=$menu_id&error=$err");
        exit();
    }
    mysqli_query($link, "UPDATE cart SET quantity = '$new_quantity' WHERE id = '{$row['id']}'");
} else {
    mysqli_query($link, "INSERT INTO cart (user_id, menu_id, serving_size, quantity) VALUES ('$user_id', '$menu_id', '$size_esc', '$quantity')");
}

$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'menu.php';

if (isset($_GET['order_now']) && $_GET['order_now'] == '1') {
    header("Location: checkout.php");
} else {
    $sep = strpos($referrer, '?') !== false ? '&' : '?';
    header("Location: {$referrer}{$sep}cart_success=1&item=" . urlencode($food_name));
}
exit();

