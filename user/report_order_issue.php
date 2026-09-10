<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../admin/connections.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
    $report_reason = isset($_POST['report_reason']) ? trim($_POST['report_reason']) : '';

    if (!$user_id) {
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit();
    }

    if ($order_id && $user_id && $report_reason) {
        $stmt = mysqli_prepare($link, "INSERT INTO order_reports (order_id, user_id, report_reason) VALUES (?, ?, ?)");
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . mysqli_error($link)]);
            exit();
        }
        mysqli_stmt_bind_param($stmt, 'iis', $order_id, $user_id, $report_reason);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Report submitted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Execute failed: ' . mysqli_stmt_error($stmt)]);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid input. order_id: ' . $order_id . ', user_id: ' . $user_id . ', report_reason: ' . $report_reason]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
} 
