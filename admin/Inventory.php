<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'connections.php';
require_once __DIR__ . '/includes/menu_recipes.php';
require_once __DIR__ . '/../includes/ingredient_lots.php';
menu_recipe_ensure_schema($link);
ingredient_lots_ensure_schema($link);

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$default_ingredients = [
    ['Espresso beans', 'g', 5000, 500],
    ['milk', 'ml', 10000, 1000],
    ['vanilla syrup', 'ml', 2000, 200],
    ['caramel syrup', 'ml', 2000, 200],
    ['Medium roast coffee beans', 'g', 3000, 300],
    ['ice', 'g', 8000, 800],
    ['heavy cream', 'ml', 3000, 300],
    ['cocoa powder', 'g', 1500, 150],
    ['chocolate syrup', 'ml', 2000, 200],
    ['Matcha powder', 'g', 1000, 100],
    ['Dark roast coffee beans', 'g', 3000, 300],
    ['cold brew concentrate', 'ml', 10000, 1000],
];

$count_res = mysqli_query($link, "SELECT COUNT(*) AS c FROM ingredients WHERE LOWER(ingredient_name) <> 'water'");
$count_row = mysqli_fetch_assoc($count_res);
if ((int) $count_row['c'] === 0) {
    foreach ($default_ingredients as $ing) {
        $name = mysqli_real_escape_string($link, $ing[0]);
        $unit = mysqli_real_escape_string($link, $ing[1]);
        $stock = floatval($ing[2]);
        $threshold = floatval($ing[3]);
        mysqli_query($link, "INSERT INTO ingredients (ingredient_name, unit, stock_quantity, low_stock_threshold)
            VALUES ('$name', '$unit', 0, $threshold)");
        $new_id = (int) mysqli_insert_id($link);
        if ($new_id > 0 && $stock > 0) {
            ingredient_lot_receive($link, $new_id, $stock, null, 'Initial stock');
        }
    }
}

$add_success = false;
$add_error = null;
$edit_success = false;
$edit_error = null;
$receive_success = false;
$receive_error = null;

if (isset($_POST['submit_add_ingredient'])) {
    $name = trim($_POST['ingredient_name'] ?? '');
    $unit = trim($_POST['unit'] ?? 'units');
    $stock = floatval($_POST['stock_quantity'] ?? 0);
    $threshold = floatval($_POST['low_stock_threshold'] ?? 10);
    $expiry = trim($_POST['expiry_date'] ?? '');

    if ($name === '') {
        $add_error = 'Ingredient name is required.';
    } else {
        $name_esc = mysqli_real_escape_string($link, $name);
        $unit_esc = mysqli_real_escape_string($link, $unit);
        $exists = mysqli_query($link, "SELECT id FROM ingredients WHERE ingredient_name = '$name_esc' LIMIT 1");
        if ($exists && mysqli_num_rows($exists) > 0) {
            $add_error = 'This ingredient already exists.';
        } else {
            $sql = "INSERT INTO ingredients (ingredient_name, unit, stock_quantity, low_stock_threshold)
                    VALUES ('$name_esc', '$unit_esc', 0, $threshold)";
            if (mysqli_query($link, $sql)) {
                $new_id = (int) mysqli_insert_id($link);
                if ($stock > 0) {
                    ingredient_lot_receive($link, $new_id, $stock, $expiry !== '' ? $expiry : null, 'Initial stock');
                }
                $add_success = true;
            } else {
                $add_error = mysqli_error($link);
            }
        }
    }
}

if (isset($_POST['submit_edit_ingredient'])) {
    $id = (int) ($_POST['ingredient_id'] ?? 0);
    $name = trim($_POST['ingredient_name'] ?? '');
    $unit = trim($_POST['unit'] ?? 'units');
    $threshold = floatval($_POST['low_stock_threshold'] ?? 10);

    if ($id <= 0 || $name === '') {
        $edit_error = 'Invalid ingredient data.';
    } else {
        $name_esc = mysqli_real_escape_string($link, $name);
        $unit_esc = mysqli_real_escape_string($link, $unit);
        $exists = mysqli_query($link, "SELECT id FROM ingredients WHERE ingredient_name = '$name_esc' AND id <> $id LIMIT 1");
        if ($exists && mysqli_num_rows($exists) > 0) {
            $edit_error = 'Another ingredient already uses this name.';
        } else {
            $sql = "UPDATE ingredients SET ingredient_name='$name_esc', unit='$unit_esc',
                    low_stock_threshold=$threshold WHERE id=$id";
            if (mysqli_query($link, $sql)) {
                $edit_success = true;
            } else {
                $edit_error = mysqli_error($link);
            }
        }
    }
}

if (isset($_POST['submit_receive_stock'])) {
    $id = (int) ($_POST['ingredient_id'] ?? 0);
    $qty = floatval($_POST['receive_quantity'] ?? 0);
    $expiry = trim($_POST['expiry_date'] ?? '');
    $notes = trim($_POST['receive_notes'] ?? '');

    if ($id <= 0 || $qty <= 0) {
        $receive_error = 'Enter a valid quantity to receive.';
    } else {
        if (ingredient_lot_receive($link, $id, $qty, $expiry !== '' ? $expiry : null, $notes)) {
            $receive_success = true;
        } else {
            $receive_error = mysqli_error($link) ?: 'Could not record stock delivery.';
        }
    }
}

$where_clause = " WHERE LOWER(ingredient_name) <> 'water'";
$order_by = 'ingredient_name ASC';

// Search functionality
if (!empty($_GET['search'])) {
    $search = mysqli_real_escape_string($link, $_GET['search']);
    $where_clause .= " AND ingredient_name LIKE '%$search%'";
}

if (!empty($_GET['status'])) {
    $status = $_GET['status'];
    if ($status === 'low') {
        $where_clause .= ' AND stock_quantity <= low_stock_threshold AND stock_quantity > 0';
    } elseif ($status === 'out') {
        $where_clause .= ' AND stock_quantity <= 0';
    } elseif ($status === 'ok') {
        $where_clause .= ' AND stock_quantity > low_stock_threshold';
    }
}

if (!empty($_GET['sort'])) {
    switch ($_GET['sort']) {
        case 'name_desc':
            $order_by = 'ingredient_name DESC';
            break;
        case 'stock_high':
            $order_by = 'stock_quantity DESC';
            break;
        case 'stock_low':
            $order_by = 'stock_quantity ASC';
            break;
        default:
            $order_by = 'ingredient_name ASC';
    }
}

$ingredients_query = mysqli_query($link, "SELECT * FROM ingredients $where_clause ORDER BY $order_by");
$inv_filter = "LOWER(ingredient_name) <> 'water'";
$total_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM ingredients WHERE $inv_filter"))['c'] ?? 0;
$low_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM ingredients WHERE $inv_filter AND stock_quantity <= low_stock_threshold AND stock_quantity > 0"))['c'] ?? 0;
$out_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM ingredients WHERE $inv_filter AND stock_quantity <= 0"))['c'] ?? 0;

include 'header.php';
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

<?php if ($add_success): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Ingredient added successfully', { type: 'success', onClose: function() { window.location.href = 'Inventory.php'; } });
});</script>
<?php elseif ($add_error): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($add_error); ?>', { type: 'error' });
});</script>
<?php endif; ?>

<?php if ($edit_success): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Ingredient details updated', { type: 'success', onClose: function() { window.location.href = 'Inventory.php'; } });
});</script>
<?php elseif ($edit_error): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($edit_error); ?>', { type: 'error' });
});</script>
<?php endif; ?>

<?php if ($receive_success): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Stock received and recorded as a new lot', { type: 'success', onClose: function() { window.location.href = 'Inventory.php'; } });
});</script>
<?php elseif ($receive_error): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($receive_error); ?>', { type: 'error' });
});</script>
<?php endif; ?>

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Ingredients</h1>
            </div>
        </div>
    </div>
    <div class="col-sm-8">
        <div class="page-header float-right">
            <div class="page-title">
                <ol class="breadcrumb text-right">
                    <li>
                        <button type="button" class="btn btn-success" data-toggle="modal" data-target="#addIngredientModal">
                            <i class="fa fa-plus"></i> Add Ingredient
                        </button>
                    </li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="alert alert-info"><i class="fa fa-info-circle"></i> Link ingredients to each product under <strong>All Menu → Edit</strong>. Use <strong>Receive stock</strong> for deliveries (each delivery is a lot with its own expiry). Water is hidden here.</div>

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <strong class="card-title">Filter & Sort Options</strong>
                </div>
                <div class="card-body">
                    <form action="" method="get" class="form-inline flex-wrap">
                        <div class="form-group mr-3 mb-2" style="flex: 1; min-width: 250px;">
                            <label class="mr-2"><i class="fa fa-search"></i> Search:</label>
                            <input type="text" name="search" class="form-control" placeholder="Search ingredients..." 
                                   value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" 
                                   style="flex: 1;">
                        </div>
                        <div class="form-group mr-3 mb-2">
                            <label class="mr-2">Stock status:</label>
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="">All</option>
                                <option value="ok" <?php echo (isset($_GET['status']) && $_GET['status'] === 'ok') ? 'selected' : ''; ?>>In stock</option>
                                <option value="low" <?php echo (isset($_GET['status']) && $_GET['status'] === 'low') ? 'selected' : ''; ?>>Low stock</option>
                                <option value="out" <?php echo (isset($_GET['status']) && $_GET['status'] === 'out') ? 'selected' : ''; ?>>Out of stock</option>
                            </select>
                        </div>
                        <div class="form-group mr-3 mb-2">
                            <label class="mr-2">Sort by:</label>
                            <select name="sort" class="form-control" onchange="this.form.submit()">
                                <option value="name_asc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] === 'name_asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
                                <option value="name_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] === 'name_desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
                                <option value="stock_high" <?php echo (isset($_GET['sort']) && $_GET['sort'] === 'stock_high') ? 'selected' : ''; ?>>Stock (high to low)</option>
                                <option value="stock_low" <?php echo (isset($_GET['sort']) && $_GET['sort'] === 'stock_low') ? 'selected' : ''; ?>>Stock (low to high)</option>
                            </select>
                        </div>
                        
                        
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card"><div class="card-body text-center">
                <h6 class="text-muted">Total ingredients</h6>
                <h3><?php echo (int) $total_count; ?></h3>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body text-center">
                <h6 class="text-muted">Low stock</h6>
                <h3 class="text-warning"><?php echo (int) $low_count; ?></h3>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body text-center">
                <h6 class="text-muted">Out of stock</h6>
                <h3 class="text-danger"><?php echo (int) $out_count; ?></h3>
            </div></div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <strong class="card-title">Ingredients</strong>
                    <span class="badge badge-primary float-right"><?php echo (int) $total_count; ?> items</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered no-auto-datatable">
                            <thead class="thead-dark">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Ingredient</th>
                                    <th scope="col">Unit</th>
                                    <th scope="col">Stock</th>
                                    <th scope="col">Lots</th>
                                    <th scope="col">Earliest expiry</th>
                                    <th scope="col">Low alert at</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $n = 0;
                                $has_rows = false;
                                while ($row = mysqli_fetch_assoc($ingredients_query)):
                                    $has_rows = true;
                                    $n++;
                                    $iid = (int) $row['id'];
                                    $stock = floatval($row['stock_quantity']);
                                    $threshold = floatval($row['low_stock_threshold']);
                                    $lot_count = ingredient_lot_count_active($link, $iid);
                                    $expiry_summary = ingredient_expiry_summary($link, $iid);
                                    if ($stock <= 0) {
                                        $status_class = 'badge-danger';
                                        $status_text = 'Out of stock';
                                    } elseif ($stock <= $threshold) {
                                        $status_class = 'badge-warning';
                                        $status_text = 'Low stock';
                                    } else {
                                        $status_class = 'badge-success';
                                        $status_text = 'In stock';
                                    }
                                ?>
                                <tr>
                                    <td><?php echo $n; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['ingredient_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['unit']); ?></td>
                                    <td><?php echo number_format($stock, 2); ?></td>
                                    <td><?php echo $lot_count; ?></td>
                                    <td><?php echo ingredient_format_expiry_badge($expiry_summary) ?: '<span class="text-muted">—</span>'; ?></td>
                                    <td><?php echo number_format($threshold, 2); ?></td>
                                    <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td>
                                        <div class="btn-group" role="group" style="gap: 6px; flex-wrap: wrap;">
                                            <button type="button" class="btn btn-sm btn-success btn-receive-stock"
                                                data-toggle="modal" data-target="#receiveStockModal"
                                                data-id="<?php echo $iid; ?>"
                                                data-name="<?php echo htmlspecialchars($row['ingredient_name'], ENT_QUOTES); ?>"
                                                data-unit="<?php echo htmlspecialchars($row['unit'], ENT_QUOTES); ?>"
                                                data-stock="<?php echo htmlspecialchars($row['stock_quantity'], ENT_QUOTES); ?>"
                                                title="Receive delivery">
                                                <i class="fa fa-truck"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-ingredient"
                                                data-toggle="modal" data-target="#editIngredientModal"
                                                data-id="<?php echo $iid; ?>"
                                                data-name="<?php echo htmlspecialchars($row['ingredient_name'], ENT_QUOTES); ?>"
                                                data-unit="<?php echo htmlspecialchars($row['unit'], ENT_QUOTES); ?>"
                                                data-threshold="<?php echo htmlspecialchars($row['low_stock_threshold'], ENT_QUOTES); ?>"
                                                title="Edit details">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary btn-view-lots"
                                                data-toggle="modal" data-target="#viewLotsModal"
                                                data-id="<?php echo $iid; ?>"
                                                data-name="<?php echo htmlspecialchars($row['ingredient_name'], ENT_QUOTES); ?>"
                                                title="View lots">
                                                <i class="fa fa-list"></i>
                                            </button>
                                            <a href="delete_ingredient.php?id=<?php echo $iid; ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete this ingredient and all its lots?">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if (!$has_rows): ?>
                                <tr><td colspan="9" class="text-center">No ingredients found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Ingredient Modal -->
<div class="modal fade" id="addIngredientModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Ingredient</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <div class="form-group">
                        <label>Ingredient name</label>
                        <input type="text" name="ingredient_name" class="form-control" required placeholder="e.g. Espresso beans">
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select name="unit" class="form-control">
                            <option value="g">g (grams)</option>
                            <option value="ml">ml (milliliters)</option>
                            <option value="units">units</option>
                            <option value="oz">oz</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Initial stock quantity</label>
                        <input type="number" name="stock_quantity" class="form-control" min="0" step="0.01" value="0">
                        <small class="form-text text-muted">Creates one opening lot.</small>
                    </div>
                    <div class="form-group">
                        <label>Expiry date (optional)</label>
                        <input type="date" name="expiry_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Low stock alert threshold</label>
                        <input type="number" name="low_stock_threshold" class="form-control" min="0" step="0.01" value="10" required>
                    </div>
                    <button type="submit" name="submit_add_ingredient" class="btn btn-info btn-block">
                        <i class="fa fa-save"></i> Save Ingredient
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Receive stock -->
<div class="modal fade" id="receiveStockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Receive stock</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <input type="hidden" name="ingredient_id" id="receive_ingredient_id">
                    <p class="mb-2"><strong id="receive_ingredient_label"></strong></p>
                    <p class="text-muted small mb-3">Current total: <span id="receive_current_stock"></span></p>
                    <div class="form-group">
                        <label>Quantity received</label>
                        <input type="number" name="receive_quantity" id="receive_quantity" class="form-control" min="0.01" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Expiry date (optional)</label>
                        <input type="date" name="expiry_date" id="receive_expiry_date" class="form-control">
                        <small class="form-text text-muted">Set for perishables; leave blank for dry goods.</small>
                    </div>
                    <div class="form-group">
                        <label>Notes (optional)</label>
                        <input type="text" name="receive_notes" class="form-control" placeholder="e.g. Supplier delivery">
                    </div>
                    <button type="submit" name="submit_receive_stock" class="btn btn-success btn-block">
                        <i class="fa fa-truck"></i> Record delivery
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit details -->
<div class="modal fade" id="editIngredientModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit ingredient details</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <input type="hidden" name="ingredient_id" id="edit_ingredient_id">
                    <div class="form-group">
                        <label>Ingredient name</label>
                        <input type="text" name="ingredient_name" id="edit_ingredient_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select name="unit" id="edit_ingredient_unit" class="form-control">
                            <option value="g">g (grams)</option>
                            <option value="ml">ml (milliliters)</option>
                            <option value="units">units</option>
                            <option value="oz">oz</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Low stock alert threshold</label>
                        <input type="number" name="low_stock_threshold" id="edit_low_stock_threshold" class="form-control" min="0" step="0.01" required>
                    </div>
                    <p class="text-muted small">To change stock, use <strong>Receive stock</strong>. Orders deduct earliest expiry first (FEFO).</p>
                    <button type="submit" name="submit_edit_ingredient" class="btn btn-info btn-block">
                        <i class="fa fa-save"></i> Update details
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- View lots -->
<div class="modal fade" id="viewLotsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Stock lots — <span id="view_lots_title"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="view_lots_body">
                <p class="text-muted">Loading…</p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
jQuery(document).ready(function($) {
    function readBtnData(e, selector) {
        var btn = $(e.relatedTarget).closest(selector);
        return btn.length ? btn : $();
    }

    $('#editIngredientModal').on('show.bs.modal', function(e) {
        var btn = readBtnData(e, '.btn-edit-ingredient');
        if (!btn.length) return;
        $('#edit_ingredient_id').val(btn.attr('data-id'));
        $('#edit_ingredient_name').val(btn.attr('data-name'));
        $('#edit_ingredient_unit').val(btn.attr('data-unit'));
        $('#edit_low_stock_threshold').val(btn.attr('data-threshold'));
    });

    $('#receiveStockModal').on('show.bs.modal', function(e) {
        var btn = readBtnData(e, '.btn-receive-stock');
        if (!btn.length) return;
        var unit = btn.attr('data-unit') || '';
        var stock = parseFloat(btn.attr('data-stock')) || 0;
        $('#receive_ingredient_id').val(btn.attr('data-id'));
        $('#receive_ingredient_label').text(btn.attr('data-name'));
        $('#receive_current_stock').text(stock.toFixed(2) + ' ' + unit);
        $('#receive_quantity').val('');
        $('#receive_expiry_date').val('');
        $('input[name="receive_notes"]').val('');
    });

    $('#viewLotsModal').on('show.bs.modal', function(e) {
        var btn = readBtnData(e, '.btn-view-lots');
        if (!btn.length) return;
        var id = btn.attr('data-id');
        $('#view_lots_title').text(btn.attr('data-name'));
        $('#view_lots_body').html('<p class="text-muted">Loading…</p>');
        $.get('ajax_ingredient_lots.php', { ingredient_id: id }, function(html) {
            $('#view_lots_body').html(html);
        }).fail(function() {
            $('#view_lots_body').html('<p class="text-danger">Could not load lots.</p>');
        });
    });
});
</script>
