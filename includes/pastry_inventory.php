<?php
/**
 * Pastry batch inventory (1 batch = 8 sellable pieces).
 */

function pastry_inventory_ensure_schema($link)
{
    $t = mysqli_query($link, "SHOW TABLES LIKE 'pastries'");
    if ($t && mysqli_num_rows($t) === 0) {
        mysqli_query($link, "CREATE TABLE pastries (
            id int(11) NOT NULL AUTO_INCREMENT,
            menu_id int(11) DEFAULT NULL,
            pastry_name varchar(120) NOT NULL,
            stock_batches decimal(10,3) NOT NULL DEFAULT 0,
            pieces_per_batch int(11) NOT NULL DEFAULT 8,
            low_stock_threshold_pieces decimal(10,2) NOT NULL DEFAULT 8,
            is_available TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY pastry_name (pastry_name),
            UNIQUE KEY menu_id (menu_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        // Ensure is_available column exists
        $check_column = mysqli_query($link, "SHOW COLUMNS FROM pastries LIKE 'is_available'");
        if (mysqli_num_rows($check_column) == 0) {
            mysqli_query($link, "ALTER TABLE pastries ADD COLUMN is_available TINYINT(1) NOT NULL DEFAULT 1 AFTER low_stock_threshold_pieces");
        }
    }
}

function menu_category_is_pastry($category)
{
    $c = strtolower(trim((string) $category));
    return strpos($c, 'pastries') !== false || strpos($c, 'food & pastries') !== false;
}

function pastry_default_items()
{
    return [
        'Banana Bread',
        'Blueberry Cheesecake',
        'Butter Croissant',
        'Chocolate Chip Muffin',
    ];
}

/** Create or update a pastries row for a Food & Pastries menu item. */
function pastry_ensure_for_menu($link, $menu_id, $menu_name, $category)
{
    pastry_inventory_ensure_schema($link);
    $menu_id = (int) $menu_id;
    $name_esc = mysqli_real_escape_string($link, trim($menu_name));

    if (!menu_category_is_pastry($category)) {
        mysqli_query($link, "DELETE FROM pastries WHERE menu_id = $menu_id");
        return;
    }

    if ($name_esc === '') {
        return;
    }

    $by_menu = mysqli_query($link, "SELECT id FROM pastries WHERE menu_id = $menu_id LIMIT 1");
    if ($by_menu && mysqli_num_rows($by_menu) > 0) {
        mysqli_query($link, "UPDATE pastries SET pastry_name = '$name_esc' WHERE menu_id = $menu_id");
        return;
    }

    $by_name = mysqli_query($link, "SELECT id, menu_id FROM pastries WHERE pastry_name = '$name_esc' LIMIT 1");
    if ($by_name && ($row = mysqli_fetch_assoc($by_name))) {
        $pid = (int) $row['id'];
        mysqli_query($link, "UPDATE pastries SET menu_id = $menu_id, pastry_name = '$name_esc' WHERE id = $pid");
        return;
    }

    mysqli_query($link, "INSERT INTO pastries (menu_id, pastry_name, stock_batches, pieces_per_batch, low_stock_threshold_pieces)
        VALUES ($menu_id, '$name_esc', 10, 8, 8)");
}

function pastry_seed_defaults($link)
{
    pastry_inventory_ensure_schema($link);

    $menu_res = mysqli_query($link, 'SELECT id, menu_name, menu_category FROM menu');
    while ($menu_res && ($menu_row = mysqli_fetch_assoc($menu_res))) {
        if (menu_category_is_pastry($menu_row['menu_category'])) {
            pastry_ensure_for_menu($link, $menu_row['id'], $menu_row['menu_name'], $menu_row['menu_category']);
        }
    }

    foreach (pastry_default_items() as $name) {
        $name_esc = mysqli_real_escape_string($link, $name);
        $menu_res = mysqli_query($link, "SELECT id, menu_name, menu_category FROM menu WHERE menu_name = '$name_esc' LIMIT 1");
        if ($menu_res && ($menu_row = mysqli_fetch_assoc($menu_res))) {
            pastry_ensure_for_menu($link, $menu_row['id'], $menu_row['menu_name'], $menu_row['menu_category']);
        }
    }
}

function pastry_get_by_menu_id($link, $menu_id)
{
    pastry_inventory_ensure_schema($link);
    $menu_id = (int) $menu_id;
    $res = mysqli_query($link, "SELECT * FROM pastries WHERE menu_id = $menu_id LIMIT 1");
    return ($res && mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res) : null;
}

function pastry_is_menu_item($link, $menu_id)
{
    return pastry_get_by_menu_id($link, $menu_id) !== null;
}

function pastry_pieces_available($pastry_row)
{
    if (!$pastry_row) {
        return 0;
    }
    $per = max(1, (int) $pastry_row['pieces_per_batch']);
    return (float) $pastry_row['stock_batches'] * $per;
}

function pastry_is_available($link, $menu_id, $quantity = 1)
{
    $pastry = pastry_get_by_menu_id($link, $menu_id);
    if (!$pastry) {
        return false;
    }
    // Check if pastry is disabled by admin
    $is_available = isset($pastry['is_available']) ? (int) $pastry['is_available'] : 1;
    if ($is_available == 0) {
        return false;
    }
    $quantity = max(1, (int) $quantity);
    return pastry_pieces_available($pastry) >= $quantity;
}

function pastry_deduct($link, $menu_id, $quantity = 1)
{
    $pastry = pastry_get_by_menu_id($link, $menu_id);
    if (!$pastry) {
        return;
    }
    $quantity = max(1, (int) $quantity);
    $per = max(1, (int) $pastry['pieces_per_batch']);
    $deduct_batches = $quantity / $per;
    $pid = (int) $pastry['id'];
    mysqli_query($link, "UPDATE pastries SET stock_batches = GREATEST(0, stock_batches - $deduct_batches) WHERE id = $pid");
}

function pastry_status_badge($pieces_available, $threshold_pieces)
{
    if ($pieces_available <= 0) {
        return ['badge-danger', 'Out of stock'];
    }
    if ($pieces_available <= (float) $threshold_pieces) {
        return ['badge-warning', 'Low stock'];
    }
    return ['badge-success', 'In stock'];
}
