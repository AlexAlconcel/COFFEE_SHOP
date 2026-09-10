<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'connections.php';
require_once __DIR__ . '/../includes/pastry_inventory.php';
pastry_seed_defaults($link);

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

// Ensure is_available column exists
$check_column = mysqli_query($link, "SHOW COLUMNS FROM pastries LIKE 'is_available'");
if (mysqli_num_rows($check_column) == 0) {
    mysqli_query($link, "ALTER TABLE pastries ADD COLUMN is_available TINYINT(1) NOT NULL DEFAULT 1 AFTER low_stock_threshold_pieces");
}

$edit_success = false;
$edit_error = null;
$toggle_success = false;
$toggle_error = null;

if (isset($_POST['submit_edit_pastry'])) {
    $id = (int) ($_POST['pastry_id'] ?? 0);
    $stock_batches = floatval($_POST['stock_batches'] ?? 0);
    $threshold = floatval($_POST['low_stock_threshold_pieces'] ?? 8);

    if ($id <= 0) {
        $edit_error = 'Invalid pastry.';
    } else {
        $sql = "UPDATE pastries SET stock_batches = $stock_batches, low_stock_threshold_pieces = $threshold WHERE id = $id";
        if (mysqli_query($link, $sql)) {
            $edit_success = true;
        } else {
            $edit_error = mysqli_error($link);
        }
    }
}

if (isset($_POST['submit_toggle_availability'])) {
    $id = (int) ($_POST['pastry_id'] ?? 0);
    $current_status = (int) ($_POST['current_status'] ?? 1);
    $new_status = $current_status == 1 ? 0 : 1;
    
    if ($id <= 0) {
        $toggle_error = 'Invalid pastry.';
    } else {
        $sql = "UPDATE pastries SET is_available = $new_status WHERE id = $id";
        if (mysqli_query($link, $sql)) {
            $toggle_success = true;
        } else {
            $toggle_error = mysqli_error($link);
        }
    }
}

$where_clause = '';
$order_by = 'pastry_name ASC';

if (!empty($_GET['status'])) {
    $status = $_GET['status'];
    if ($status === 'low') {
        $where_clause = ' WHERE (stock_batches * pieces_per_batch) <= low_stock_threshold_pieces AND stock_batches > 0';
    } elseif ($status === 'out') {
        $where_clause = ' WHERE stock_batches <= 0';
    } elseif ($status === 'ok') {
        $where_clause = ' WHERE (stock_batches * pieces_per_batch) > low_stock_threshold_pieces';
    }
}

if (!empty($_GET['sort'])) {
    switch ($_GET['sort']) {
        case 'name_desc':
            $order_by = 'pastry_name DESC';
            break;
        case 'stock_high':
            $order_by = '(stock_batches * pieces_per_batch) DESC';
            break;
        case 'stock_low':
            $order_by = '(stock_batches * pieces_per_batch) ASC';
            break;
        default:
            $order_by = 'pastry_name ASC';
    }
}

$pastries_query = mysqli_query($link, "SELECT * FROM pastries $where_clause ORDER BY $order_by");
$total_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM pastries"))['c'] ?? 0;
$low_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM pastries WHERE (stock_batches * pieces_per_batch) <= low_stock_threshold_pieces AND stock_batches > 0"))['c'] ?? 0;
$out_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) AS c FROM pastries WHERE stock_batches <= 0"))['c'] ?? 0;

include 'header.php';
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

<?php if ($edit_success): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Pastry stock updated successfully', { type: 'success', onClose: function() { window.location.href = 'pastries_inventory.php'; } });
});</script>
<?php elseif ($edit_error): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($edit_error); ?>', { type: 'error' });
});</script>
<?php elseif ($toggle_success): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Pastry availability updated successfully', { type: 'success', onClose: function() { window.location.href = 'pastries_inventory.php'; } });
});</script>
<?php elseif ($toggle_error): ?>
<script>document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($toggle_error); ?>', { type: 'error' });
});</script>
<?php endif; ?>

<div class="breadcrumbs">
    <div class="col-sm-4">
        <div class="page-header float-left">
            <div class="page-title">
                <h1>Pastries Inventory</h1>
            </div>
        </div>
    </div>
</div>

<div class="content mt-3">
    <div class="alert alert-info"><i class="fa fa-info-circle"></i> Stock is tracked in <strong>whole batches</strong> (8 pieces each). Selling <strong>1 piece</strong> deducts <strong>⅛</strong> of a batch from inventory.</div>

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header"><strong class="card-title">Filter & Sort Options</strong></div>
                <div class="card-body">
                    <form action="" method="get" class="form-inline flex-wrap">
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
                                <option value="stock_high" <?php echo (isset($_GET['sort']) && $_GET['sort'] === 'stock_high') ? 'selected' : ''; ?>>Pieces (high to low)</option>
                                <option value="stock_low" <?php echo (isset($_GET['sort']) && $_GET['sort'] === 'stock_low') ? 'selected' : ''; ?>>Pieces (low to high)</option>
                            </select>
                        </div>
                        <?php if (!empty($_GET['status']) || !empty($_GET['sort'])): ?>
                        <a href="pastries_inventory.php" class="btn btn-secondary btn-sm mb-2">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card"><div class="card-body text-center">
                <h6 class="text-muted">Total pastries</h6>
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
                    <strong class="card-title">Pastries</strong>
                    <span class="badge badge-primary float-right"><?php echo (int) $total_count; ?> items</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Pastry</th>
                                    <th>Pieces / batch</th>
                                    <th>Whole batches</th>
                                    <th>Pieces available</th>
                                    <th>Low alert (pieces)</th>
                                    <th>Status</th>
                                    <th>Availability</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $n = 0;
                                $has_rows = false;
                                while ($row = mysqli_fetch_assoc($pastries_query)):
                                    $has_rows = true;
                                    $n++;
                                    $per = max(1, (int) $row['pieces_per_batch']);
                                    $batches = floatval($row['stock_batches']);
                                    $pieces = pastry_pieces_available($row);
                                    $threshold = floatval($row['low_stock_threshold_pieces']);
                                    $is_available = isset($row['is_available']) ? (int) $row['is_available'] : 1;
                                    list($status_class, $status_text) = pastry_status_badge($pieces, $threshold);
                                ?>
                                <tr>
                                    <td><?php echo $n; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['pastry_name']); ?></strong></td>
                                    <td><?php echo $per; ?></td>
                                    <td><?php echo number_format($batches, 3); ?></td>
                                    <td><?php echo number_format($pieces, 1); ?></td>
                                    <td><?php echo number_format($threshold, 0); ?></td>
                                    <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td>
                                        <?php if ($is_available == 1): ?>
                                            <span class="badge badge-success">Enabled</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-pastry"
                                            data-toggle="modal" data-target="#editPastryModal"
                                            data-id="<?php echo (int) $row['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($row['pastry_name'], ENT_QUOTES); ?>"
                                            data-batches="<?php echo htmlspecialchars($row['stock_batches'], ENT_QUOTES); ?>"
                                            data-threshold="<?php echo htmlspecialchars($row['low_stock_threshold_pieces'], ENT_QUOTES); ?>"
                                            data-per="<?php echo $per; ?>">
                                            <i class="fa fa-edit" style="font-size: 20px;"></i>
                                        </button>
                                        <?php if ($is_available == 1): ?>
                                            <button type="button" class="btn btn-sm btn-outline-warning btn-toggle-availability"
                                                data-toggle="modal" data-target="#toggleAvailabilityModal"
                                                data-id="<?php echo (int) $row['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($row['pastry_name'], ENT_QUOTES); ?>"
                                                data-status="1"
                                                data-action="disable"
                                                style="margin-left: 4px;">
                                                <i class="fa fa-ban" style="font-size: 20px;"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-success btn-toggle-availability"
                                                data-toggle="modal" data-target="#toggleAvailabilityModal"
                                                data-id="<?php echo (int) $row['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($row['pastry_name'], ENT_QUOTES); ?>"
                                                data-status="0"
                                                data-action="enable"
                                                style="margin-left: 4px;">
                                                <i class="fa fa-check-circle" style="font-size: 20px;"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if (!$has_rows): ?>
                                <tr><td colspan="9" class="text-center">No pastries found. Add menu items with matching names to link stock.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editPastryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Pastry Stock</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <input type="hidden" name="pastry_id" id="edit_pastry_id">
                    <p class="text-muted mb-3" id="edit_pastry_label"></p>
                    <div class="form-group">
                        <label>Whole batches in stock</label>
                        <input type="number" name="stock_batches" id="edit_stock_batches" class="form-control" min="0" step="0.001" required>
                        <small class="form-text text-muted">1 batch = <span id="edit_pieces_per_batch">8</span> sellable pieces. Example: 2 batches = 16 pieces.</small>
                    </div>
                    <div class="form-group">
                        <label>Low stock alert (pieces)</label>
                        <input type="number" name="low_stock_threshold_pieces" id="edit_pastry_threshold" class="form-control" min="0" step="1" required>
                    </div>
                    <button type="submit" name="submit_edit_pastry" class="btn btn-info btn-block">
                        <i class="fa fa-save"></i> Update Pastry Stock
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="toggleAvailabilityModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" id="toggle_modal_header">
                <h5 class="modal-title" id="toggle_modal_title">Toggle Availability</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <input type="hidden" name="pastry_id" id="toggle_pastry_id">
                    <input type="hidden" name="current_status" id="toggle_current_status">
                    <div class="alert" id="toggle_alert">
                        <i class="fa fa-info-circle"></i> <span id="toggle_message"></span>
                    </div>
                    <p id="toggle_question"></p>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_toggle_availability" class="btn" id="toggle_submit_btn">
                            <i class="fa" id="toggle_icon"></i> <span id="toggle_btn_text"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
jQuery(document).ready(function($) {
    $('#editPastryModal').on('show.bs.modal', function(e) {
        var btn = $(e.relatedTarget);
        if (!btn.hasClass('btn-edit-pastry')) return;
        $('#edit_pastry_id').val(btn.data('id'));
        $('#edit_pastry_label').text(btn.data('name'));
        $('#edit_stock_batches').val(btn.data('batches'));
        $('#edit_pastry_threshold').val(btn.data('threshold'));
        $('#edit_pieces_per_batch').text(btn.data('per') || '8');
    });

    $('#toggleAvailabilityModal').on('show.bs.modal', function(e) {
        var btn = $(e.relatedTarget);
        if (!btn.hasClass('btn-toggle-availability')) return;
        
        var pastryId = btn.data('id');
        var pastryName = btn.data('name');
        var currentStatus = btn.data('status');
        var action = btn.data('action');
        
        $('#toggle_pastry_id').val(pastryId);
        $('#toggle_current_status').val(currentStatus);
        
        if (action === 'disable') {
            $('#toggle_modal_header').removeClass('bg-success').addClass('bg-warning');
            $('#toggle_modal_title').text('Disable Pastry');
            $('#toggle_alert').removeClass('alert-success').addClass('alert-warning');
            $('#toggle_message').html('<strong>Warning!</strong> This will hide the pastry from the user menu.');
            $('#toggle_question').html('Are you sure you want to disable <strong>' + pastryName + '</strong>?');
            $('#toggle_submit_btn').removeClass('btn-success').addClass('btn-warning');
            $('#toggle_icon').removeClass('fa-check-circle').addClass('fa-ban');
            $('#toggle_btn_text').text('Disable Pastry');
        } else {
            $('#toggle_modal_header').removeClass('bg-warning').addClass('bg-success');
            $('#toggle_modal_title').text('Enable Pastry');
            $('#toggle_alert').removeClass('alert-warning').addClass('alert-success');
            $('#toggle_message').html('<strong>Info:</strong> This will show the pastry in the user menu.');
            $('#toggle_question').html('Are you sure you want to enable <strong>' + pastryName + '</strong>?');
            $('#toggle_submit_btn').removeClass('btn-warning').addClass('btn-success');
            $('#toggle_icon').removeClass('fa-ban').addClass('fa-check-circle');
            $('#toggle_btn_text').text('Enable Pastry');
        }
    });
});
</script>
