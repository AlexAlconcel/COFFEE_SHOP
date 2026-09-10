<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/../includes/orders_export_helper.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$type = isset($_GET['type']) && $_GET['type'] === 'pos' ? 'pos' : 'online';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

// Legacy single-day filter
if ($date_from === '' && $date_to === '' && !empty($_GET['filter_date'])) {
    $date_from = trim($_GET['filter_date']);
    $date_to = trim($_GET['filter_date']);
}

if ($type === 'pos') {
    require_once __DIR__ . '/../includes/pos_orders_helper.php';
    pos_orders_ensure_schema($link);
    orders_export_stream_pos($link, $date_from, $date_to, $status);
}

orders_export_stream_online($link, $date_from, $date_to, $status);
