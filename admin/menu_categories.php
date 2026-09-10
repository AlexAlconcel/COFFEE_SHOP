<?php
session_start();
include 'connections.php';

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Process form submissions before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit1'])) {
        $category_name = mysqli_real_escape_string($link, trim($_POST['menu_categories'] ?? ''));
        if ($category_name === '') {
            $msg = ['type' => 'warning', 'text' => 'Category name is required.'];
        } else {
            $res = mysqli_query($link, "SELECT id FROM menu_categories WHERE menu_categories = '$category_name' LIMIT 1");
            if ($res && mysqli_num_rows($res) > 0) {
                $msg = ['type' => 'warning', 'text' => 'Category Already Exists'];
            } else {
                mysqli_query($link, "INSERT INTO menu_categories (menu_categories) VALUES ('$category_name')")
                    or die(mysqli_error($link));
                $msg = ['type' => 'success', 'text' => 'Category Added Successfully'];
            }
        }

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode($msg);
            exit();
        }
        $_SESSION['category_flash'] = $msg;
        header('Location: menu_categories.php');
        exit();
    }

    if (isset($_POST['submit_edit'])) {
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $category_name = mysqli_real_escape_string($link, trim($_POST['menu_categories'] ?? ''));

        if ($category_id <= 0 || $category_name === '') {
            $msg = ['type' => 'error', 'text' => 'Invalid category data. Please try again.'];
        } else {
            $res = mysqli_query($link,
                "SELECT id FROM menu_categories WHERE menu_categories = '$category_name' AND id != $category_id LIMIT 1"
            );
            if ($res && mysqli_num_rows($res) > 0) {
                $msg = ['type' => 'warning', 'text' => 'Category Already Exists'];
            } else {
                mysqli_query($link,
                    "UPDATE menu_categories SET menu_categories = '$category_name' WHERE id = $category_id"
                ) or die(mysqli_error($link));
                if (mysqli_affected_rows($link) === 0) {
                    $check = mysqli_query($link, "SELECT id FROM menu_categories WHERE id = $category_id LIMIT 1");
                    if (!$check || mysqli_num_rows($check) === 0) {
                        $msg = ['type' => 'error', 'text' => 'Category not found.'];
                    } else {
                        $msg = ['type' => 'success', 'text' => 'Category Updated Successfully'];
                    }
                } else {
                    $msg = ['type' => 'success', 'text' => 'Category Updated Successfully'];
                }
            }
        }

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode($msg);
            exit();
        }
        $_SESSION['category_flash'] = $msg;
        header('Location: menu_categories.php');
        exit();
    }
}

$flash = null;
if (!empty($_SESSION['category_flash'])) {
    $flash = $_SESSION['category_flash'];
    unset($_SESSION['category_flash']);
}

include 'header.php';
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">

        <div class="content mt-3">
            <div class="row">
            <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong class="card-title">Categories</strong>
                            <button type="button" class="btn btn-success" data-toggle="modal" data-target="#addCategoryModal">
                                <i class="fa fa-plus"></i> Add New Category
                            </button>
                        </div>
                        <div class="card-body">
                            <table id="bootstrap-data-table" class="table table-bordered table-striped data-table">
                              <thead class="thead-dark">
                                <tr>
                                  <th scope="col">#</th>
                                  <th scope="col">Categories</th>
                                  <th scope="col" class="action-col">Action</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php
                                $count = 0;
                                $res = mysqli_query($link, "SELECT * FROM menu_categories ORDER BY menu_categories ASC");
                                while ($row = mysqli_fetch_array($res)) {
                                    $count++;
                                    $cat_name = htmlspecialchars($row['menu_categories'], ENT_QUOTES, 'UTF-8');
                                    $cat_attr = htmlspecialchars($row['menu_categories'], ENT_QUOTES, 'UTF-8');
                                    echo '<tr>';
                                    echo '<td>' . $count . '</td>';
                                    echo '<td>' . $cat_name . '</td>';
                                    echo '<td class="action-col">'
                                        . '<a href="delete_categories.php?id=' . (int) $row['id'] . '" class="btn btn-outline-danger btn-xs" style="padding:2px 10px;font-size:13px;" data-confirm="Are you sure you want to delete this category?">'
                                        . '<i class="fa fa-trash" style="font-size: 20px;"></i></a>'
                                        . '</td>';
                                    echo '</tr>';
                                }
                                ?>
                              </tbody>
                            </table>
                            <style>
                            #bootstrap-data-table th, #bootstrap-data-table td {
                                vertical-align: middle;
                            }
                            #bootstrap-data-table th.action-col, #bootstrap-data-table td.action-col {
                                width: 80px;
                                min-width: 70px;
                                max-width: 90px;
                                text-align: center;
                            }
                            </style>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Category Modal -->
        <div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addCategoryModalLabel">Add New Category</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="add_category_form" method="post" action="menu_categories.php">
                            <div class="form-group">
                                <label for="add_menu_categories" class="control-label mb-1">Category Name</label>
                                <input id="add_menu_categories" name="menu_categories" type="text" class="form-control" placeholder="Enter Category" required>
                            </div>
                            <div>
                                <input type="hidden" name="submit1" value="1">
                                <button type="submit" class="btn btn-lg btn-info btn-block" style="background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);">
                                    <span>Add Category</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

<link rel="stylesheet" href="assets/css/lib/datatable/dataTables.bootstrap.min.css">

<script>
jQuery(document).ready(function($){
    <?php if ($flash): ?>
    AppDialog.alert(<?php echo json_encode($flash['text']); ?>, { type: <?php echo json_encode($flash['type']); ?> });
    <?php endif; ?>

    // Add category form AJAX submission
    $('#add_category_form').on('submit', function(e){
        e.preventDefault();
        var $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(data){
                if (data.type === 'success') {
                    AppDialog.alert(data.text, { type: 'success', onClose: function(){ window.location.reload(); } });
                } else {
                    AppDialog.alert(data.text, { type: data.type || 'warning' });
                }
            },
            error: function(){
                AppDialog.alert('Error adding category. Please try again.', { type: 'error' });
            }
        });
    });
});
</script>

<?php include 'footer.php'; ?>
