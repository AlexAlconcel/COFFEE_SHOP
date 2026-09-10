<?php
if (session_status() == PHP_SESSION_NONE) session_start();
include '../admin/connections.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$menu_id = isset($_GET['menu_id']) ? intval($_GET['menu_id']) : 0;

if ($menu_id > 0) {
    // Get menu name for notification
    $menu_query = mysqli_query($link, "SELECT menu_name FROM menu WHERE id = '$menu_id'");
    $menu_data = mysqli_fetch_array($menu_query);
    $menu_name = $menu_data ? $menu_data['menu_name'] : 'Item';
    
    // Check if already favorite
    $res = mysqli_query($link, "SELECT * FROM favorites WHERE user_id = '$user_id' AND menu_id = '$menu_id'");
    if (mysqli_num_rows($res) > 0) {
        // Remove from favorites
        mysqli_query($link, "DELETE FROM favorites WHERE user_id = '$user_id' AND menu_id = '$menu_id'");
        $action = 'removed';
    } else {
        // Add to favorites
        mysqli_query($link, "INSERT IGNORE INTO favorites (user_id, menu_id) VALUES ('$user_id', '$menu_id')");
        $action = 'added';
    }
}

// Redirect back to referring page with notification
$ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'menu.php';
$separator = strpos($ref, '?') !== false ? '&' : '?';
$redirect_url = $ref . $separator . 'favorite_action=' . $action . '&item=' . urlencode($menu_name);
header("Location: $redirect_url");
exit();
?> 
