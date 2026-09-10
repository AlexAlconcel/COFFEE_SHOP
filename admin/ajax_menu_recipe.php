<?php
session_start();
include 'connections.php';
require_once __DIR__ . '/includes/menu_recipes.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$menu_id = isset($_GET['menu_id']) ? (int) $_GET['menu_id'] : 0;
if ($menu_id <= 0) {
    echo '<p class="text-muted mb-0">Invalid menu.</p>';
    exit;
}

$menu_res = mysqli_query($link, "SELECT menu_name FROM menu WHERE id = $menu_id LIMIT 1");
$menu_row = mysqli_fetch_assoc($menu_res);
if (!$menu_row) {
    echo '<p class="text-muted mb-0">Menu not found.</p>';
    exit;
}

$grouped = menu_recipe_get_for_menu($link, $menu_id);
if (empty($grouped)) {
    echo '<p class="text-muted mb-0">No recipe linked for this item.</p>';
    exit;
}

$size_labels = ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'];
foreach ($size_labels as $size_key => $size_label):
    if (empty($grouped[$size_key])) {
        continue;
    }
?>
<div class="mb-3">
    <h6 class="font-weight-bold text-uppercase"><?php echo $size_label; ?></h6>
    <table class="table table-sm table-bordered mb-0">
        <thead class="thead-light">
            <tr><th>Ingredient</th><th>Qty</th><th>Unit</th></tr>
        </thead>
        <tbody>
            <?php foreach ($grouped[$size_key] as $line): ?>
            <tr>
                <td><?php echo htmlspecialchars($line['ingredient_name']); ?></td>
                <td><?php echo number_format((float) $line['quantity_per_serving'], 2); ?></td>
                <td><?php echo htmlspecialchars($line['unit']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endforeach; ?>
