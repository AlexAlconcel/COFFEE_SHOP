<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/../includes/pos_receipt.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid order id']);
    exit;
}

$data = pos_receipt_fetch($link, $order_id);
if (!$data) {
    http_response_code(404);
    echo json_encode(['error' => 'Order not found']);
    exit;
}

echo json_encode([
    'html' => pos_receipt_render_html($data),
    'order_number' => $data['order']['order_number'],
]);
