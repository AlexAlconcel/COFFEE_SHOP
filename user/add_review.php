<?php
session_start();
include '../admin/connections.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if all required parameters are provided
if (!isset($_POST['menu_id'], $_POST['order_id'], $_POST['rating'], $_POST['review_text'])) {
    header("Location: orders.php?msg=invalid");
    exit();
}

$user_id = $_SESSION['user_id'];
$menu_id = intval($_POST['menu_id']);
$order_id = intval($_POST['order_id']);
$rating = intval($_POST['rating']);
$review_text = mysqli_real_escape_string($link, $_POST['review_text']);

// Validate rating
if ($rating < 1 || $rating > 5) {
    header("Location: order_details.php?order_id=$order_id&msg=invalid_rating");
    exit();
}

// Check if order exists and is completed
$order_check = mysqli_query($link, "SELECT order_status FROM orders WHERE id = '$order_id' AND user_id = '$user_id'");
$order = mysqli_fetch_assoc($order_check);

if (!$order || $order['order_status'] != 'completed') {
    header("Location: order_details.php?order_id=$order_id&msg=invalid_order");
    exit();
}

// Check if user has already reviewed this item in this order
$check_query = "SELECT id FROM reviews WHERE user_id = '$user_id' AND menu_id = '$menu_id' AND order_id = '$order_id'";
$check_result = mysqli_query($link, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    // Update existing review
    $query = "UPDATE reviews 
              SET rating = '$rating', 
                  review_text = '$review_text', 
                  created_at = CURRENT_TIMESTAMP 
              WHERE user_id = '$user_id' 
              AND menu_id = '$menu_id' 
              AND order_id = '$order_id'";
} else {
    // Insert new review
    $query = "INSERT INTO reviews (user_id, menu_id, order_id, rating, review_text) 
              VALUES ('$user_id', '$menu_id', '$order_id', '$rating', '$review_text')";
}

if (mysqli_query($link, $query)) {
    header("Location: order_details.php?order_id=$order_id&msg=review_added");
} else {
    header("Location: order_details.php?order_id=$order_id&msg=error");
}
exit();
?> 
