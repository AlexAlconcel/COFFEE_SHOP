<?php
/**
 * Ingredient quantities per menu item and serving size.
 * One espresso shot = 18g beans + 30ml water (Small espresso basis).
 */

function menu_recipe_ensure_schema($link)
{
    $col = mysqli_query($link, "SHOW COLUMNS FROM menu_ingredients LIKE 'serving_size'");
    if ($col && mysqli_num_rows($col) === 0) {
        mysqli_query($link, "ALTER TABLE menu_ingredients
            ADD COLUMN serving_size ENUM('small','medium','large') NOT NULL DEFAULT 'medium' AFTER ingredient_id");
    }
    $idx2 = mysqli_query($link, "SHOW INDEX FROM menu_ingredients WHERE Key_name = 'menu_ingredient_size_unique'");
    if (!$idx2 || mysqli_num_rows($idx2) === 0) {
        $idx_old = mysqli_query($link, "SHOW INDEX FROM menu_ingredients WHERE Key_name = 'menu_ingredient_unique'");
        if ($idx_old && mysqli_num_rows($idx_old) > 0) {
            @mysqli_query($link, 'ALTER TABLE menu_ingredients ADD INDEX idx_menu_id (menu_id)');
            mysqli_query($link, 'ALTER TABLE menu_ingredients DROP INDEX menu_ingredient_unique');
        }
        mysqli_query($link, 'ALTER TABLE menu_ingredients
            ADD UNIQUE KEY menu_ingredient_size_unique (menu_id, ingredient_id, serving_size)');
    }

    $extras = [
        ['water', 'ml', 50000, 5000],
        ['cold brew concentrate', 'ml', 10000, 1000],
    ];
    foreach ($extras as $ing) {
        $name = mysqli_real_escape_string($link, $ing[0]);
        $unit = mysqli_real_escape_string($link, $ing[1]);
        mysqli_query($link, "INSERT IGNORE INTO ingredients (ingredient_name, unit, stock_quantity, low_stock_threshold)
            VALUES ('$name', '$unit', {$ing[2]}, {$ing[3]})");
    }
}

function menu_recipe_espresso_shots($count)
{
    return [
        'Espresso beans' => 18 * $count,
        'water' => 30 * $count,
    ];
}

/** Espresso shot(s) plus additional water (e.g. Americano). */
function menu_recipe_with_shots_and_water($shot_count, $added_water_ml)
{
    $base = menu_recipe_espresso_shots($shot_count);
    $base['water'] = (30 * $shot_count) + $added_water_ml;
    return $base;
}

function menu_recipe_cold_brew_base($total_ml)
{
    return [
        'cold brew concentrate' => round($total_ml * 2 / 3, 3),
        'water' => round($total_ml / 3, 3),
    ];
}

function menu_recipe_ice_cups($cups)
{
    return ['ice' => 150 * $cups];
}

function menu_recipe_definitions()
{
    $s = 'small';
    $m = 'medium';
    $l = 'large';

    return [
        'Espresso' => [
            $s => ['Espresso beans' => 18, 'water' => 30],
            $m => ['Espresso beans' => 20, 'water' => 40],
            $l => ['Espresso beans' => 22, 'water' => 60],
        ],
        'Americano' => [
            $s => menu_recipe_with_shots_and_water(1, 180),
            $m => menu_recipe_with_shots_and_water(2, 240),
            $l => menu_recipe_with_shots_and_water(3, 300),
        ],
        'Cappuccino' => [
            $s => array_merge(menu_recipe_espresso_shots(1), ['milk' => 150]),
            $m => array_merge(menu_recipe_espresso_shots(2), ['milk' => 200]),
            $l => array_merge(menu_recipe_espresso_shots(3), ['milk' => 250]),
        ],
        'Latte' => [
            $s => array_merge(menu_recipe_espresso_shots(1), ['milk' => 180]),
            $m => array_merge(menu_recipe_espresso_shots(2), ['milk' => 240]),
            $l => array_merge(menu_recipe_espresso_shots(3), ['milk' => 300]),
        ],
        'Caramel Macchiato' => [
            $s => array_merge(menu_recipe_espresso_shots(1), ['milk' => 180, 'vanilla syrup' => 15, 'caramel syrup' => 15]),
            $m => array_merge(menu_recipe_espresso_shots(2), ['milk' => 240, 'vanilla syrup' => 20, 'caramel syrup' => 20]),
            $l => array_merge(menu_recipe_espresso_shots(3), ['milk' => 300, 'vanilla syrup' => 30, 'caramel syrup' => 30]),
        ],
        'House Blend Drip Coffee' => [
            $s => ['Medium roast coffee beans' => 18, 'water' => 240],
            $m => ['Medium roast coffee beans' => 24, 'water' => 350],
            $l => ['Medium roast coffee beans' => 32, 'water' => 475],
        ],
        'Dark Roast Coffee' => [
            $s => ['Dark roast coffee beans' => 18, 'water' => 240],
            $m => ['Dark roast coffee beans' => 24, 'water' => 350],
            $l => ['Dark roast coffee beans' => 32, 'water' => 475],
        ],
        'Medium Roast Coffee' => [
            $s => ['Medium roast coffee beans' => 18, 'water' => 240],
            $m => ['Medium roast coffee beans' => 24, 'water' => 350],
            $l => ['Medium roast coffee beans' => 32, 'water' => 475],
        ],
        'Single-Origin Pour Over' => [
            $s => ['Medium roast coffee beans' => 18, 'water' => 240],
            $m => ['Medium roast coffee beans' => 24, 'water' => 350],
            $l => ['Medium roast coffee beans' => 32, 'water' => 475],
        ],
        'French Press Coffee' => [
            $s => ['Medium roast coffee beans' => 18, 'water' => 240],
            $m => ['Medium roast coffee beans' => 24, 'water' => 350],
            $l => ['Medium roast coffee beans' => 32, 'water' => 475],
        ],
        'Classic Cold Brew' => [
            $s => array_merge(['cold brew concentrate' => 120, 'water' => 60], menu_recipe_ice_cups(1)),
            $m => array_merge(['cold brew concentrate' => 180, 'water' => 90], menu_recipe_ice_cups(1.5)),
            $l => array_merge(['cold brew concentrate' => 240, 'water' => 120], menu_recipe_ice_cups(2)),
        ],
        'Iced Americano' => [
            $s => array_merge(menu_recipe_with_shots_and_water(1, 180), menu_recipe_ice_cups(1)),
            $m => array_merge(menu_recipe_with_shots_and_water(2, 240), menu_recipe_ice_cups(1.5)),
            $l => array_merge(menu_recipe_with_shots_and_water(3, 300), menu_recipe_ice_cups(2)),
        ],
        'Iced Latte' => [
            $s => array_merge(menu_recipe_espresso_shots(1), ['milk' => 180], menu_recipe_ice_cups(1)),
            $m => array_merge(menu_recipe_espresso_shots(2), ['milk' => 240], menu_recipe_ice_cups(1.5)),
            $l => array_merge(menu_recipe_espresso_shots(3), ['milk' => 300], menu_recipe_ice_cups(2)),
        ],
        'Vanilla Sweet Cream Cold Brew' => [
            $s => array_merge(menu_recipe_cold_brew_base(180), ['vanilla syrup' => 15, 'heavy cream' => 30], menu_recipe_ice_cups(1)),
            $m => array_merge(menu_recipe_cold_brew_base(240), ['vanilla syrup' => 20, 'heavy cream' => 40], menu_recipe_ice_cups(1.5)),
            $l => array_merge(menu_recipe_cold_brew_base(300), ['vanilla syrup' => 30, 'heavy cream' => 60], menu_recipe_ice_cups(2)),
        ],
        'Iced Mocha' => [
            $s => array_merge(menu_recipe_espresso_shots(1), ['milk' => 180, 'chocolate syrup' => 20], menu_recipe_ice_cups(1)),
            $m => array_merge(menu_recipe_espresso_shots(2), ['milk' => 240, 'chocolate syrup' => 30], menu_recipe_ice_cups(1.5)),
            $l => array_merge(menu_recipe_espresso_shots(3), ['milk' => 300, 'chocolate syrup' => 40], menu_recipe_ice_cups(2)),
        ],
        'Hot Chocolate' => [
            $s => ['milk' => 240, 'chocolate syrup' => 30, 'cocoa powder' => 5],
            $m => ['milk' => 350, 'chocolate syrup' => 40, 'cocoa powder' => 8],
            $l => ['milk' => 475, 'chocolate syrup' => 50, 'cocoa powder' => 10],
        ],
        'Matcha Latte' => [
            $s => ['Matcha powder' => 5, 'milk' => 240],
            $m => ['Matcha powder' => 7, 'milk' => 350],
            $l => ['Matcha powder' => 10, 'milk' => 475],
        ],
    ];
}

/**
 * @return array{linked:int, skipped:array, missing_ingredients:array, missing_menus:array}
 */
function menu_recipe_seed($link, $force = false)
{
    menu_recipe_ensure_schema($link);

    $definitions = menu_recipe_definitions();
    $ingredient_map = [];
    $res = mysqli_query($link, 'SELECT id, ingredient_name FROM ingredients');
    while ($row = mysqli_fetch_assoc($res)) {
        $ingredient_map[strtolower(trim($row['ingredient_name']))] = (int) $row['id'];
    }

    $menu_map = [];
    $menu_res = mysqli_query($link, 'SELECT id, menu_name FROM menu');
    while ($row = mysqli_fetch_assoc($menu_res)) {
        $menu_map[strtolower(trim($row['menu_name']))] = (int) $row['id'];
    }

    $menu_ids_to_seed = [];
    foreach ($definitions as $menu_name => $_sizes) {
        $key = strtolower($menu_name);
        if (isset($menu_map[$key])) {
            $menu_ids_to_seed[] = $menu_map[$key];
        }
    }

    if (!$force && !empty($menu_ids_to_seed)) {
        $ids_sql = implode(',', array_map('intval', $menu_ids_to_seed));
        $existing = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM menu_ingredients WHERE menu_id IN ($ids_sql)"));
        if ((int) ($existing['c'] ?? 0) > 0) {
            return [
                'linked' => 0,
                'skipped' => ['Recipes already linked. Use re-sync to update.'],
                'missing_ingredients' => [],
                'missing_menus' => [],
            ];
        }
    }

    if (!empty($menu_ids_to_seed)) {
        $ids_sql = implode(',', array_map('intval', $menu_ids_to_seed));
        mysqli_query($link, "DELETE FROM menu_ingredients WHERE menu_id IN ($ids_sql)");
    }

    $linked = 0;
    $missing_ingredients = [];
    $missing_menus = [];

    foreach ($definitions as $menu_name => $sizes) {
        $menu_key = strtolower($menu_name);
        if (!isset($menu_map[$menu_key])) {
            $missing_menus[] = $menu_name;
            continue;
        }
        $menu_id = $menu_map[$menu_key];

        foreach ($sizes as $serving_size => $ingredients) {
            foreach ($ingredients as $ingredient_name => $qty) {
                $ing_key = strtolower(trim($ingredient_name));
                if (!isset($ingredient_map[$ing_key])) {
                    $missing_ingredients[$ingredient_name] = true;
                    continue;
                }
                $ingredient_id = $ingredient_map[$ing_key];
                $size_esc = mysqli_real_escape_string($link, $serving_size);
                $qty_val = floatval($qty);
                $sql = "INSERT INTO menu_ingredients (menu_id, ingredient_id, serving_size, quantity_per_serving)
                        VALUES ($menu_id, $ingredient_id, '$size_esc', $qty_val)
                        ON DUPLICATE KEY UPDATE quantity_per_serving = $qty_val";
                if (mysqli_query($link, $sql)) {
                    $linked++;
                }
            }
        }
    }

    return [
        'linked' => $linked,
        'skipped' => [],
        'missing_ingredients' => array_keys($missing_ingredients),
        'missing_menus' => $missing_menus,
    ];
}

/** Apply built-in recipe for one menu by name (if defined). */
function menu_apply_default_recipe_for_menu($link, $menu_id, $menu_name)
{
    menu_recipe_ensure_schema($link);
    $definitions = menu_recipe_definitions();
    $key = strtolower(trim($menu_name));
    if (!isset($definitions[$key])) {
        return false;
    }
    $ingredient_map = [];
    $res = mysqli_query($link, 'SELECT id, ingredient_name FROM ingredients');
    while ($row = mysqli_fetch_assoc($res)) {
        $ingredient_map[strtolower(trim($row['ingredient_name']))] = (int) $row['id'];
    }
    $menu_id = (int) $menu_id;
    mysqli_query($link, "DELETE FROM menu_ingredients WHERE menu_id = $menu_id");
    $sizes = $definitions[$key];
    foreach ($sizes as $serving_size => $ingredients) {
        foreach ($ingredients as $ingredient_name => $qty) {
            $ing_key = strtolower(trim($ingredient_name));
            if (!isset($ingredient_map[$ing_key])) {
                continue;
            }
            $ingredient_id = $ingredient_map[$ing_key];
            $size_esc = mysqli_real_escape_string($link, $serving_size);
            $qty_val = floatval($qty);
            mysqli_query($link, "INSERT INTO menu_ingredients (menu_id, ingredient_id, serving_size, quantity_per_serving)
                VALUES ($menu_id, $ingredient_id, '$size_esc', $qty_val)");
        }
    }
    return true;
}

function menu_recipe_get_for_menu($link, $menu_id)
{
    $menu_id = (int) $menu_id;
    $sql = "SELECT mi.serving_size, mi.quantity_per_serving, i.ingredient_name, i.unit
            FROM menu_ingredients mi
            INNER JOIN ingredients i ON i.id = mi.ingredient_id
            WHERE mi.menu_id = $menu_id
            ORDER BY FIELD(mi.serving_size, 'small', 'medium', 'large'), i.ingredient_name";
    $res = mysqli_query($link, $sql);
    $grouped = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $size = $row['serving_size'];
        if (!isset($grouped[$size])) {
            $grouped[$size] = [];
        }
        $grouped[$size][] = $row;
    }
    return $grouped;
}
