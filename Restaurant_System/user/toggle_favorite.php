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
    // Check if already favorite
    $res = mysqli_query($link, "SELECT * FROM favorites WHERE user_id = '$user_id' AND menu_id = '$menu_id'");
    if (mysqli_num_rows($res) > 0) {
        // Remove from favorites
        mysqli_query($link, "DELETE FROM favorites WHERE user_id = '$user_id' AND menu_id = '$menu_id'");
    } else {
        // Add to favorites
        mysqli_query($link, "INSERT IGNORE INTO favorites (user_id, menu_id) VALUES ('$user_id', '$menu_id')");
    }
}

// Redirect back to referring page
$ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'menu.php';
header("Location: $ref");
exit();
?> 