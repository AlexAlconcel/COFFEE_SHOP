<?php
/**
 * CSV export helpers for online and POS orders.
 */

function orders_export_sanitize_filename($name)
{
    return preg_replace('/[^a-zA-Z0-9_-]+/', '_', $name);
}

function orders_export_build_date_where($link, $date_from, $date_to, $column = 'created_at')
{
    $column = preg_replace('/[^a-z0-9_]/i', '', $column);
    $where = '1=1';
    if ($date_from !== '') {
        $df = mysqli_real_escape_string($link, $date_from);
        $where .= " AND DATE($column) >= '$df'";
    }
    if ($date_to !== '') {
        $dt = mysqli_real_escape_string($link, $date_to);
        $where .= " AND DATE($column) <= '$dt'";
    }
    return $where;
}

function orders_export_online_csv($link, $date_from = '', $date_to = '', $status = '')
{
    $where = orders_export_build_date_where($link, $date_from, $date_to, 'o.created_at');
    if ($status !== '' && in_array($status, ['pending', 'processing', 'completed', 'cancelled'], true)) {
        $st = mysqli_real_escape_string($link, $status);
        $where .= " AND o.order_status = '$st'";
    }

    $sql = "SELECT o.id, o.order_number, o.order_status, o.payment_method, o.payment_status,
                   o.total_amount, o.created_at,
                   COALESCE(u.name, o.shipping_name) AS customer_name,
                   COALESCE(u.email, o.shipping_email) AS customer_email,
                   COALESCE(u.phone, o.shipping_phone) AS customer_phone,
                   o.shipping_address, o.shipping_city, o.shipping_state, o.shipping_zip_code,
                   o.shipping_country, o.notes
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id AND o.user_id > 0
            WHERE $where
            ORDER BY o.created_at DESC";

    return mysqli_query($link, $sql);
}

function orders_export_pos_csv($link, $date_from = '', $date_to = '', $status = '')
{
    $where = orders_export_build_date_where($link, $date_from, $date_to, 'created_at');
    if ($status !== '' && in_array($status, ['pending', 'processing', 'completed', 'cancelled'], true)) {
        $st = mysqli_real_escape_string($link, $status);
        $where .= " AND order_status = '$st'";
    }

    $sql = "SELECT id, order_number, order_status, payment_method, total_amount,
                   cash_paid, change_amount, cashier_username, created_at
            FROM pos_orders
            WHERE $where
            ORDER BY created_at DESC";

    return mysqli_query($link, $sql);
}

function orders_export_stream_online($link, $date_from, $date_to, $status)
{
    $res = orders_export_online_csv($link, $date_from, $date_to, $status);
    $filename = 'online_orders_' . date('Y-m-d_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($out, [
        'Order ID', 'Order Number', 'Customer', 'Email', 'Phone',
        'Order Status', 'Payment Method', 'Payment Status', 'Total (PHP)',
        'Address', 'City', 'State', 'Zip', 'Country', 'Notes', 'Created At',
    ]);

    while ($res && ($row = mysqli_fetch_assoc($res))) {
        fputcsv($out, [
            $row['id'],
            $row['order_number'],
            $row['customer_name'],
            $row['customer_email'],
            $row['customer_phone'],
            $row['order_status'],
            $row['payment_method'],
            $row['payment_status'],
            $row['total_amount'],
            $row['shipping_address'],
            $row['shipping_city'],
            $row['shipping_state'],
            $row['shipping_zip_code'],
            $row['shipping_country'],
            $row['notes'],
            $row['created_at'],
        ]);
    }
    fclose($out);
    exit();
}

function orders_export_stream_pos($link, $date_from, $date_to, $status)
{
    $res = orders_export_pos_csv($link, $date_from, $date_to, $status);
    $filename = 'pos_orders_' . date('Y-m-d_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($out, [
        'Order ID', 'Order Number', 'Cashier', 'Order Status', 'Payment Method',
        'Total (PHP)', 'Cash Paid', 'Change', 'Created At',
    ]);

    while ($res && ($row = mysqli_fetch_assoc($res))) {
        fputcsv($out, [
            $row['id'],
            $row['order_number'],
            $row['cashier_username'],
            $row['order_status'],
            $row['payment_method'] ?? 'cash',
            $row['total_amount'],
            $row['cash_paid'],
            $row['change_amount'],
            $row['created_at'],
        ]);
    }
    fclose($out);
    exit();
}
