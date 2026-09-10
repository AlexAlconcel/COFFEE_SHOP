<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../admin/connections.php';
require_once __DIR__ . '/../../includes/pos_orders_helper.php';
pos_orders_ensure_schema($link);

if (!isset($_SESSION['cashier_id'])) {
    header('Location: index.php');
    exit();
}

$cashier_id = (int) $_SESSION['cashier_id'];
$cashier_username = $_SESSION['cashier_username'] ?? 'Cashier';

if (empty($_SESSION['shift_started_at'])) {
    $_SESSION['shift_started_at'] = date('Y-m-d H:i:s');
}

$shift_started_at = $_SESSION['shift_started_at'];
$shift_started_sql = mysqli_real_escape_string($link, $shift_started_at);
