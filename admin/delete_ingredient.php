<?php
session_start();
include 'connections.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    mysqli_query($link, "DELETE FROM ingredients WHERE id = $id");
}

header('Location: Inventory.php');
exit();
