<?php
/**
 * POS orders schema helpers for admin and cashier.
 */

function pos_orders_table_exists($link)
{
    $t = mysqli_query($link, "SHOW TABLES LIKE 'pos_orders'");
    return $t && mysqli_num_rows($t) > 0;
}

function pos_orders_column_meta($link, $table, $column)
{
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $column = preg_replace('/[^a-z0-9_]/i', '', $column);
    $res = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($res && mysqli_num_rows($res) > 0) {
        return mysqli_fetch_assoc($res);
    }
    return null;
}

function pos_orders_id_needs_fix($link)
{
    if (!pos_orders_table_exists($link)) {
        return false;
    }
    $col = pos_orders_column_meta($link, 'pos_orders', 'id');
    if (!$col) {
        return true;
    }
    $extra = strtolower($col['Extra'] ?? '');
    $key = strtolower($col['Key'] ?? '');
    return strpos($extra, 'auto_increment') === false || $key !== 'pri';
}

function pos_order_items_id_needs_fix($link)
{
    $t = mysqli_query($link, "SHOW TABLES LIKE 'pos_order_items'");
    if (!$t || mysqli_num_rows($t) === 0) {
        return false;
    }
    $col = pos_orders_column_meta($link, 'pos_order_items', 'id');
    if (!$col) {
        return true;
    }
    $extra = strtolower($col['Extra'] ?? '');
    $key = strtolower($col['Key'] ?? '');
    return strpos($extra, 'auto_increment') === false || $key !== 'pri';
}

/** Re-number rows and add PRIMARY KEY + AUTO_INCREMENT on id. */
function pos_orders_fix_id_schema($link)
{
    if (!pos_orders_table_exists($link)) {
        return;
    }

    mysqli_query($link, 'SET FOREIGN_KEY_CHECKS=0');

    $res = mysqli_query($link, 'SELECT order_number FROM pos_orders ORDER BY created_at ASC, order_number ASC');
    if ($res) {
        $id = 1;
        while ($row = mysqli_fetch_assoc($res)) {
            $on = mysqli_real_escape_string($link, $row['order_number']);
            mysqli_query($link, "UPDATE pos_orders SET id = $id WHERE order_number = '$on' LIMIT 1");
            $id++;
        }
    }

    $orders = [];
    $o_res = mysqli_query($link, 'SELECT id, created_at FROM pos_orders ORDER BY created_at ASC, id ASC');
    while ($o_res && ($o = mysqli_fetch_assoc($o_res))) {
        $orders[] = $o;
    }

    $count = count($orders);
    for ($i = 0; $i < $count; $i++) {
        $oid = (int) $orders[$i]['id'];
        $start = mysqli_real_escape_string($link, $orders[$i]['created_at']);
        $end = '9999-12-31 23:59:59';
        if ($i + 1 < $count) {
            $end = mysqli_real_escape_string($link, $orders[$i + 1]['created_at']);
        }
        mysqli_query($link, "UPDATE pos_order_items SET pos_order_id = $oid
            WHERE pos_order_id = 0 AND created_at >= '$start' AND created_at < '$end'");
    }

    $pk = mysqli_query($link, "SHOW KEYS FROM pos_orders WHERE Key_name = 'PRIMARY'");
    if ($pk && mysqli_num_rows($pk) > 0) {
        mysqli_query($link, 'ALTER TABLE pos_orders DROP PRIMARY KEY');
    }
    mysqli_query($link, 'ALTER TABLE pos_orders MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY');

    $max_row = mysqli_fetch_assoc(mysqli_query($link, 'SELECT COALESCE(MAX(id), 0) + 1 AS n FROM pos_orders'));
    $next_ai = (int) ($max_row['n'] ?? 1);
    if ($next_ai < 1) {
        $next_ai = 1;
    }
    mysqli_query($link, "ALTER TABLE pos_orders AUTO_INCREMENT = $next_ai");

    pos_order_items_fix_id_schema($link);

    mysqli_query($link, 'SET FOREIGN_KEY_CHECKS=1');
}

function pos_order_items_fix_id_schema($link)
{
    $t = mysqli_query($link, "SHOW TABLES LIKE 'pos_order_items'");
    if (!$t || mysqli_num_rows($t) === 0) {
        return;
    }

    mysqli_query($link, 'SET @pos_item_row := 0');
    mysqli_query($link, 'UPDATE pos_order_items SET id = (@pos_item_row := @pos_item_row + 1) ORDER BY created_at ASC, pos_order_id ASC, menu_id ASC');

    $pk = mysqli_query($link, "SHOW KEYS FROM pos_order_items WHERE Key_name = 'PRIMARY'");
    if ($pk && mysqli_num_rows($pk) > 0) {
        mysqli_query($link, 'ALTER TABLE pos_order_items DROP PRIMARY KEY');
    }
    mysqli_query($link, 'ALTER TABLE pos_order_items MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY');

    $max_row = mysqli_fetch_assoc(mysqli_query($link, 'SELECT COALESCE(MAX(id), 0) + 1 AS n FROM pos_order_items'));
    $next_ai = (int) ($max_row['n'] ?? 1);
    if ($next_ai < 1) {
        $next_ai = 1;
    }
    mysqli_query($link, "ALTER TABLE pos_order_items AUTO_INCREMENT = $next_ai");
}

function pos_orders_create_tables($link)
{
    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `pos_orders` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `order_number` varchar(50) NOT NULL,
        `cashier_id` int(11) NOT NULL,
        `cashier_username` varchar(100) NOT NULL,
        `subtotal` decimal(10,2) NOT NULL,
        `tax` decimal(10,2) NOT NULL,
        `service_charge` decimal(10,2) NOT NULL,
        `total_amount` decimal(10,2) NOT NULL,
        `cash_paid` decimal(10,2) DEFAULT NULL,
        `change_amount` decimal(10,2) DEFAULT NULL,
        `order_status` enum('pending','processing','completed','cancelled') DEFAULT 'completed',
        `payment_method` enum('cash','card','mobile') DEFAULT 'cash',
        `notes` text DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_cashier_id` (`cashier_id`),
        KEY `idx_order_number` (`order_number`),
        KEY `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `pos_order_items` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `pos_order_id` int(11) NOT NULL,
        `menu_id` int(11) NOT NULL,
        `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium',
        `quantity` int(11) NOT NULL,
        `price` decimal(10,2) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_pos_order_id` (`pos_order_id`),
        KEY `idx_menu_id` (`menu_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function pos_orders_ensure_schema($link)
{
    if (!pos_orders_table_exists($link)) {
        pos_orders_create_tables($link);
    }

    if (pos_orders_id_needs_fix($link)) {
        pos_orders_fix_id_schema($link);
    } elseif (pos_order_items_id_needs_fix($link)) {
        mysqli_query($link, 'SET FOREIGN_KEY_CHECKS=0');
        pos_order_items_fix_id_schema($link);
        mysqli_query($link, 'SET FOREIGN_KEY_CHECKS=1');
    }

    $status = mysqli_query($link, "SHOW COLUMNS FROM pos_orders LIKE 'order_status'");
    if ($status && ($col = mysqli_fetch_assoc($status))) {
        if (strpos($col['Type'], 'processing') === false) {
            mysqli_query($link, "ALTER TABLE pos_orders
                MODIFY COLUMN order_status enum('pending','processing','completed','cancelled') DEFAULT 'completed'");
        }
    }

    $pm = mysqli_query($link, "SHOW COLUMNS FROM pos_orders LIKE 'payment_method'");
    if ($pm && mysqli_num_rows($pm) === 0) {
        mysqli_query($link, "ALTER TABLE pos_orders
            ADD COLUMN payment_method enum('cash','card','mobile') DEFAULT 'cash' AFTER order_status");
    }

    $cash = mysqli_query($link, "SHOW COLUMNS FROM pos_orders LIKE 'cash_paid'");
    if ($cash && mysqli_num_rows($cash) === 0) {
        mysqli_query($link, "ALTER TABLE pos_orders
            ADD COLUMN cash_paid decimal(10,2) DEFAULT NULL AFTER total_amount,
            ADD COLUMN change_amount decimal(10,2) DEFAULT NULL AFTER cash_paid");
    }

    $items_t = mysqli_query($link, "SHOW TABLES LIKE 'pos_order_items'");
    if ($items_t && mysqli_num_rows($items_t) > 0) {
        $ss = mysqli_query($link, "SHOW COLUMNS FROM pos_order_items LIKE 'serving_size'");
        if ($ss && mysqli_num_rows($ss) === 0) {
            mysqli_query($link, "ALTER TABLE pos_order_items
                ADD COLUMN serving_size enum('small','medium','large') NOT NULL DEFAULT 'medium' AFTER menu_id");
        }
    }
}

/**
 * Resolve POS order id after INSERT (mysqli_insert_id can be 0 without AUTO_INCREMENT).
 */
function pos_orders_resolve_insert_id($link, $order_number)
{
    $order_number = mysqli_real_escape_string($link, $order_number);
    $id = (int) mysqli_insert_id($link);
    if ($id > 0) {
        return $id;
    }
    $row = mysqli_fetch_assoc(mysqli_query($link, "SELECT id FROM pos_orders WHERE order_number = '$order_number' ORDER BY id DESC LIMIT 1"));
    return $row ? (int) $row['id'] : 0;
}

function pos_order_items_have_serving_size($link)
{
    $ss = mysqli_query($link, "SHOW COLUMNS FROM pos_order_items LIKE 'serving_size'");
    return $ss && mysqli_num_rows($ss) > 0;
}
