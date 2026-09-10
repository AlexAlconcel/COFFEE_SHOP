<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
require_once __DIR__ . '/includes/menu_recipes.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$menu_id = isset($_GET['menu_id']) ? (int) $_GET['menu_id'] : 0;
if ($menu_id <= 0) {
    echo json_encode(['error' => 'Invalid menu']);
    exit;
}

menu_inventory_ensure_schema($link);
menu_recipe_ensure_schema($link);

$menu = mysqli_fetch_assoc(mysqli_query($link, "SELECT id, menu_name, menu_original_price, menu_discount_price FROM menu WHERE id = $menu_id"));
if (!$menu) {
    echo json_encode(['error' => 'Not found']);
    exit;
}

$sizes = menu_get_sizes($link, $menu_id);
$size_prices = [];
foreach ($sizes as $s) {
    $size_prices[$s['size']] = [
        'original' => $s['original_price'],
        'discount' => $s['discount_price'],
    ];
}

$recipes = menu_get_recipe_for_edit($link, $menu_id);
$ingredients = menu_list_recipe_ingredients($link);

$has_default = isset(menu_recipe_definitions()[strtolower(trim($menu['menu_name']))]);

echo json_encode([
    'menu_id' => $menu_id,
    'menu_name' => $menu['menu_name'],
    'sizes' => $size_prices,
    'recipes' => $recipes,
    'ingredients' => $ingredients,
    'has_default_recipe' => $has_default,
]);
