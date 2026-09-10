<?php
/**
 * Ingredient-based menu availability, sizes, and stock helpers.
 */

require_once __DIR__ . '/pastry_inventory.php';

function ingredient_is_stock_tracked($ingredient_name)
{
    return strtolower(trim($ingredient_name)) !== 'water';
}

/** Coffee and espresso drinks use per-size ingredient recipes in the edit menu. */
function menu_category_uses_recipes($category)
{
    return (bool) preg_match('/coffee|espresso/i', trim((string) $category));
}

function menu_post_has_recipes($recipes_post)
{
    if (!is_array($recipes_post)) {
        return false;
    }
    foreach ($recipes_post as $size_rows) {
        if (!is_array($size_rows)) {
            continue;
        }
        foreach ($size_rows as $qty) {
            if (floatval($qty) > 0) {
                return true;
            }
        }
    }
    return false;
}

function menu_recipes_bootstrap()
{
    if (!function_exists('menu_apply_default_recipe_for_menu')) {
        require_once __DIR__ . '/../admin/includes/menu_recipes.php';
    }
}

/** Link standard recipe when a drink has none saved yet. */
function menu_ensure_default_recipe_if_empty($link, $menu_id, $menu_name, $category, $recipes_post = null)
{
    menu_recipes_bootstrap();
    if (!menu_category_uses_recipes($category)) {
        return false;
    }
    if (menu_has_ingredient_recipe($link, $menu_id)) {
        return false;
    }
    if ($recipes_post !== null && menu_post_has_recipes($recipes_post)) {
        return false;
    }
    return menu_apply_default_recipe_for_menu($link, $menu_id, $menu_name);
}

/** Backfill recipes for espresso/coffee menu items that have a built-in definition. */
function menu_recipe_sync_unlinked_drinks($link)
{
    menu_recipes_bootstrap();
    menu_recipe_ensure_schema($link);
    $res = mysqli_query($link, 'SELECT id, menu_name, menu_category FROM menu');
    while ($row = mysqli_fetch_assoc($res)) {
        if (!menu_category_uses_recipes($row['menu_category'])) {
            continue;
        }
        if (menu_has_ingredient_recipe($link, $row['id'])) {
            continue;
        }
        menu_apply_default_recipe_for_menu($link, (int) $row['id'], $row['menu_name']);
    }
}

/** Pastries and non-coffee items sell at one price (no Small/Medium/Large). */
function menu_item_uses_sizes($link, $menu_id)
{
    if (pastry_is_menu_item($link, $menu_id)) {
        return false;
    }
    if (menu_has_ingredient_recipe($link, $menu_id)) {
        return true;
    }
    $menu_id = (int) $menu_id;
    $row = mysqli_fetch_assoc(mysqli_query($link, "SELECT menu_category FROM menu WHERE id = $menu_id"));
    return $row && menu_category_uses_recipes($row['menu_category']);
}

function menu_get_item_unit_price($link, $menu_id, $serving_size = 'medium')
{
    $menu_id = (int) $menu_id;
    if (menu_item_uses_sizes($link, $menu_id)) {
        foreach (menu_get_sizes($link, $menu_id) as $sz) {
            if ($sz['size'] === $serving_size) {
                return (float) $sz['price'];
            }
        }
        $sizes = menu_get_sizes($link, $menu_id);
        if (!empty($sizes)) {
            return (float) $sizes[0]['price'];
        }
    }
    $menu = mysqli_fetch_assoc(mysqli_query($link, "SELECT menu_original_price, menu_discount_price FROM menu WHERE id = $menu_id"));
    if (!$menu) {
        return 0.0;
    }
    $orig = (float) $menu['menu_original_price'];
    $disc = (float) $menu['menu_discount_price'];
    if ($disc > 0 && $disc < $orig) {
        return $disc;
    }
    return $orig;
}

function menu_inventory_ensure_schema($link)
{
    pastry_inventory_ensure_schema($link);

    $t = mysqli_query($link, "SHOW TABLES LIKE 'menu_sizes'");
    if ($t && mysqli_num_rows($t) === 0) {
        mysqli_query($link, "CREATE TABLE menu_sizes (
            menu_id int(11) NOT NULL,
            serving_size enum('small','medium','large') NOT NULL,
            original_price decimal(10,2) NOT NULL DEFAULT 0,
            discount_price decimal(10,2) NOT NULL DEFAULT 0,
            PRIMARY KEY (menu_id, serving_size),
            FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    foreach (['cart', 'order_items', 'pos_order_items'] as $table) {
        $col = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE 'serving_size'");
        if ($col && mysqli_num_rows($col) === 0) {
            mysqli_query($link, "ALTER TABLE `$table`
                ADD COLUMN serving_size enum('small','medium','large') NOT NULL DEFAULT 'medium' AFTER menu_id");
        }
    }
}

function menu_has_ingredient_recipe($link, $menu_id)
{
    $menu_id = (int) $menu_id;
    $res = mysqli_query($link, "SELECT 1 FROM menu_ingredients WHERE menu_id = $menu_id LIMIT 1");
    return $res && mysqli_num_rows($res) > 0;
}

/**
 * Availability for one serving size / quantity.
 * unavailable  = missing recipe or required ingredient not configured
 * out_of_stock = recipe ok but not enough stock
 * available    = can be ordered
 */
function menu_get_availability_status($link, $menu_id, $serving_size = 'medium', $quantity = 1)
{
    $menu_id = (int) $menu_id;
    $quantity = max(1, (int) $quantity);
    $size = mysqli_real_escape_string($link, $serving_size);

    if (pastry_is_menu_item($link, $menu_id)) {
        $pastry = pastry_get_by_menu_id($link, $menu_id);
        if (!$pastry) {
            return 'unavailable';
        }
        // Check if pastry is disabled by admin
        $is_available = isset($pastry['is_available']) ? (int) $pastry['is_available'] : 1;
        if ($is_available == 0) {
            return 'unavailable';
        }
        return pastry_pieces_available($pastry) >= $quantity ? 'available' : 'out_of_stock';
    }

    $menu_row = mysqli_fetch_assoc(mysqli_query($link, "SELECT menu_stock, menu_category FROM menu WHERE id = $menu_id"));
    if (!$menu_row) {
        return 'unavailable';
    }

    $needs_recipe = menu_has_ingredient_recipe($link, $menu_id)
        || menu_category_uses_recipes($menu_row['menu_category']);

    if (!$needs_recipe) {
        $stock = (int) $menu_row['menu_stock'];
        if ($stock < $quantity) {
            return $stock <= 0 ? 'out_of_stock' : 'out_of_stock';
        }
        return 'available';
    }

    if (!menu_has_ingredient_recipe($link, $menu_id)) {
        return 'unavailable';
    }

    $sql = "SELECT mi.quantity_per_serving, i.ingredient_name, i.stock_quantity
            FROM menu_ingredients mi
            INNER JOIN ingredients i ON i.id = mi.ingredient_id
            WHERE mi.menu_id = $menu_id AND mi.serving_size = '$size'";
    $res = mysqli_query($link, $sql);
    if (!$res || mysqli_num_rows($res) === 0) {
        return 'unavailable';
    }

    $has_tracked = false;
    $insufficient = false;

    while ($row = mysqli_fetch_assoc($res)) {
        if (!ingredient_is_stock_tracked($row['ingredient_name'])) {
            continue;
        }
        $has_tracked = true;
        $needed = (float) $row['quantity_per_serving'] * $quantity;
        if ((float) $row['stock_quantity'] < $needed) {
            $insufficient = true;
        }
    }

    if (!$has_tracked) {
        return 'available';
    }
    return $insufficient ? 'out_of_stock' : 'available';
}

function menu_is_available_for_size($link, $menu_id, $serving_size, $quantity = 1)
{
    return menu_get_availability_status($link, $menu_id, $serving_size, $quantity) === 'available';
}

/** Best status for menu cards (checks all sizes when applicable). */
function menu_get_display_status($link, $menu_id)
{
    if (menu_item_uses_sizes($link, $menu_id)) {
        $has_available = false;
        $has_out_of_stock = false;
        foreach (['small', 'medium', 'large'] as $size) {
            $st = menu_get_availability_status($link, $menu_id, $size, 1);
            if ($st === 'available') {
                $has_available = true;
            } elseif ($st === 'out_of_stock') {
                $has_out_of_stock = true;
            }
        }
        if ($has_available) {
            return 'available';
        }
        if ($has_out_of_stock) {
            return 'out_of_stock';
        }
        return 'unavailable';
    }

    return menu_get_availability_status($link, $menu_id, 'medium', 1);
}

function menu_is_available($link, $menu_id, $serving_size = null)
{
    if ($serving_size !== null) {
        return menu_get_availability_status($link, $menu_id, $serving_size, 1) === 'available';
    }
    return menu_get_display_status($link, $menu_id) === 'available';
}

function menu_status_label($status)
{
    switch ($status) {
        case 'available':
            return 'Available';
        case 'out_of_stock':
            return 'Out of Stock';
        default:
            return 'Unavailable';
    }
}

function menu_available_sizes($link, $menu_id)
{
    $out = [];
    foreach (['small', 'medium', 'large'] as $size) {
        if (menu_is_available_for_size($link, $menu_id, $size, 1)) {
            $out[] = $size;
        }
    }
    return $out;
}

function menu_get_sizes($link, $menu_id)
{
    menu_inventory_ensure_schema($link);
    $menu_id = (int) $menu_id;
    $menu = mysqli_fetch_assoc(mysqli_query($link, "SELECT menu_original_price, menu_discount_price FROM menu WHERE id = $menu_id"));
    if (!$menu) {
        return [];
    }

    $base_orig = (float) $menu['menu_original_price'];
    $base_disc = (float) $menu['menu_discount_price'];
    if ($base_disc <= 0 || $base_disc >= $base_orig) {
        $base_disc = $base_orig;
    }

    $defaults = [
        'small' => ['mult_o' => 1.0, 'mult_d' => 1.0],
        'medium' => ['mult_o' => 1.15, 'mult_d' => 1.15],
        'large' => ['mult_o' => 1.3, 'mult_d' => 1.3],
    ];

    $sizes = [];
    $res = mysqli_query($link, "SELECT * FROM menu_sizes WHERE menu_id = $menu_id");
    while ($row = mysqli_fetch_assoc($res)) {
        $sizes[$row['serving_size']] = $row;
    }

    $labels = ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'];
    $result = [];
    foreach ($labels as $key => $label) {
        if (isset($sizes[$key])) {
            $orig = (float) $sizes[$key]['original_price'];
            $disc = (float) $sizes[$key]['discount_price'];
        } else {
            $orig = round($base_orig * $defaults[$key]['mult_o'], 2);
            $disc = round($base_disc * $defaults[$key]['mult_d'], 2);
        }
        $price = ($disc > 0 && $disc < $orig) ? $disc : $orig;
        $result[] = [
            'size' => $key,
            'label' => $label,
            'original_price' => $orig,
            'discount_price' => $disc,
            'price' => $price,
            'status' => menu_get_availability_status($link, $menu_id, $key, 1),
            'available' => menu_get_availability_status($link, $menu_id, $key, 1) === 'available',
        ];
    }
    return $result;
}

function menu_save_sizes($link, $menu_id, $sizes_post)
{
    menu_inventory_ensure_schema($link);
    $menu_id = (int) $menu_id;
    mysqli_query($link, "DELETE FROM menu_sizes WHERE menu_id = $menu_id");
    foreach (['small', 'medium', 'large'] as $size) {
        if (!isset($sizes_post[$size])) {
            continue;
        }
        $orig = floatval($sizes_post[$size]['original'] ?? 0);
        $disc = floatval($sizes_post[$size]['discount'] ?? 0);
        $size_esc = mysqli_real_escape_string($link, $size);
        mysqli_query($link, "INSERT INTO menu_sizes (menu_id, serving_size, original_price, discount_price)
            VALUES ($menu_id, '$size_esc', $orig, $disc)");
    }
}

function menu_save_recipes($link, $menu_id, $recipes_post)
{
    $menu_id = (int) $menu_id;
    mysqli_query($link, "DELETE FROM menu_ingredients WHERE menu_id = $menu_id");

    if (!is_array($recipes_post)) {
        return;
    }

    foreach (['small', 'medium', 'large'] as $size) {
        if (empty($recipes_post[$size]) || !is_array($recipes_post[$size])) {
            continue;
        }
        $size_esc = mysqli_real_escape_string($link, $size);
        foreach ($recipes_post[$size] as $ingredient_id => $qty) {
            $ingredient_id = (int) $ingredient_id;
            $qty = floatval($qty);
            if ($ingredient_id <= 0 || $qty <= 0) {
                continue;
            }
            mysqli_query($link, "INSERT INTO menu_ingredients (menu_id, ingredient_id, serving_size, quantity_per_serving)
                VALUES ($menu_id, $ingredient_id, '$size_esc', $qty)");
        }
    }
}

function menu_deduct_ingredients($link, $menu_id, $serving_size, $quantity = 1)
{
    require_once __DIR__ . '/ingredient_lots.php';

    $menu_id = (int) $menu_id;
    $quantity = max(1, (int) $quantity);
    $size = mysqli_real_escape_string($link, $serving_size);

    if (pastry_is_menu_item($link, $menu_id)) {
        pastry_deduct($link, $menu_id, $quantity);
        return;
    }

    if (!menu_has_ingredient_recipe($link, $menu_id)) {
        mysqli_query($link, "UPDATE menu SET menu_stock = GREATEST(0, menu_stock - $quantity) WHERE id = $menu_id");
        return;
    }

    ingredient_lots_ensure_schema($link);

    $sql = "SELECT mi.ingredient_id, mi.quantity_per_serving, i.ingredient_name
            FROM menu_ingredients mi
            INNER JOIN ingredients i ON i.id = mi.ingredient_id
            WHERE mi.menu_id = $menu_id AND mi.serving_size = '$size'";
    $res = mysqli_query($link, $sql);
    while ($row = mysqli_fetch_assoc($res)) {
        if (!ingredient_is_stock_tracked($row['ingredient_name'])) {
            continue;
        }
        $deduct = (float) $row['quantity_per_serving'] * $quantity;
        $iid = (int) $row['ingredient_id'];
        ingredient_lot_deduct($link, $iid, $deduct);
    }
}

function menu_get_recipe_for_edit($link, $menu_id)
{
    $menu_id = (int) $menu_id;
    $grouped = ['small' => [], 'medium' => [], 'large' => []];
    $sql = "SELECT mi.serving_size, mi.ingredient_id, mi.quantity_per_serving, i.ingredient_name, i.unit
            FROM menu_ingredients mi
            INNER JOIN ingredients i ON i.id = mi.ingredient_id
            WHERE mi.menu_id = $menu_id";
    $res = mysqli_query($link, $sql);
    while ($row = mysqli_fetch_assoc($res)) {
        $grouped[$row['serving_size']][] = $row;
    }
    return $grouped;
}

function menu_list_trackable_ingredients($link)
{
    $list = [];
    $res = mysqli_query($link, "SELECT id, ingredient_name, unit FROM ingredients ORDER BY ingredient_name ASC");
    while ($row = mysqli_fetch_assoc($res)) {
        if (ingredient_is_stock_tracked($row['ingredient_name'])) {
            $list[] = $row;
        }
    }
    return $list;
}

/** All ingredients for recipe linking (includes water). */
function menu_list_recipe_ingredients($link)
{
    $list = [];
    $res = mysqli_query($link, "SELECT id, ingredient_name, unit FROM ingredients ORDER BY ingredient_name ASC");
    while ($row = mysqli_fetch_assoc($res)) {
        $list[] = $row;
    }
    return $list;
}
