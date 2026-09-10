<?php 
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include 'connections.php';
    require_once __DIR__ . '/../includes/menu_inventory.php';
    require_once __DIR__ . '/includes/menu_recipes.php';
    menu_inventory_ensure_schema($link);
    pastry_seed_defaults($link);
    menu_recipe_sync_unlinked_drinks($link);

    $add_menu_success = false;
    $add_menu_error = null;

    $edit_menu_success = false;
    $edit_menu_error = null;

    if (isset($_POST['submit_add_menu'])) {
        $menu_name = isset($_POST['menu_name']) ? mysqli_real_escape_string($link, $_POST['menu_name']) : '';
        $menu_category = isset($_POST['menu_category']) ? mysqli_real_escape_string($link, $_POST['menu_category']) : '';
        $menu_description = isset($_POST['menu_description']) ? mysqli_real_escape_string($link, $_POST['menu_description']) : '';
        $menu_original_price = isset($_POST['menu_original_price']) ? floatval($_POST['menu_original_price']) : 0;
        $menu_discount_price = isset($_POST['menu_discount_price']) ? floatval($_POST['menu_discount_price']) : 0;
        if ($menu_name === '') {
            $add_menu_error = 'Menu name is required.';
        } elseif (!isset($_SESSION["image_name01"]) || $_SESSION["image_name01"] === '') {
            $add_menu_error = 'Please upload and crop an image.';
        } else {
            $img_name = basename($_SESSION["image_name01"]);
            $src = 'temp_photo/' . $img_name;
            $dst = 'images/' . $img_name;

            if (!file_exists($src)) {
                $add_menu_error = 'Cropped image not found. Please try uploading again.';
            } else {
                if (!@copy($src, $dst)) {
                    $add_menu_error = 'Failed to save image.';
                } else {
                    $dst_db = 'images/' . $img_name;
                    $exists_res = mysqli_query($link, "SELECT id FROM menu WHERE menu_name='$menu_name' LIMIT 1");
                    if ($exists_res && mysqli_num_rows($exists_res) > 0) {
                        $add_menu_error = 'Menu already exists.';
                    } else {
                        $insert_sql = "INSERT INTO menu (id, menu_name, menu_category, menu_description, menu_image, menu_original_price, menu_discount_price, menu_stock) VALUES (NULL, '$menu_name', '$menu_category', '$menu_description', '$dst_db', '$menu_original_price', '$menu_discount_price', 0)";
                        if (!mysqli_query($link, $insert_sql)) {
                            $add_menu_error = mysqli_error($link);
                        } else {
                            $new_id = (int) mysqli_insert_id($link);
                            pastry_ensure_for_menu($link, $new_id, $menu_name, $menu_category);
                            if (menu_category_uses_recipes($menu_category)) {
                                if (isset($_POST['size_prices']) && is_array($_POST['size_prices'])) {
                                    menu_save_sizes($link, $new_id, $_POST['size_prices']);
                                }
                                $recipes_post = isset($_POST['recipe']) && is_array($_POST['recipe']) ? $_POST['recipe'] : null;
                                if ($recipes_post !== null) {
                                    menu_save_recipes($link, $new_id, $recipes_post);
                                }
                                if (!empty($_POST['apply_default_recipe'])) {
                                    menu_apply_default_recipe_for_menu($link, $new_id, $menu_name);
                                } else {
                                    menu_ensure_default_recipe_if_empty($link, $new_id, $menu_name, $menu_category, $recipes_post);
                                }
                            }
                            $add_menu_success = true;
                        }
                    }
                }
            }
        }

        unset($_SESSION["image_name01"]);
    }

    if (isset($_POST['submit_edit_menu'])) {
        $edit_id = isset($_POST['menu_id']) ? intval($_POST['menu_id']) : 0;
        $menu_name = isset($_POST['menu_name']) ? mysqli_real_escape_string($link, $_POST['menu_name']) : '';
        $menu_category = isset($_POST['menu_category']) ? mysqli_real_escape_string($link, $_POST['menu_category']) : '';
        $menu_description = isset($_POST['menu_description']) ? mysqli_real_escape_string($link, $_POST['menu_description']) : '';
        $menu_original_price = isset($_POST['menu_original_price']) ? floatval($_POST['menu_original_price']) : 0;
        $menu_discount_price = isset($_POST['menu_discount_price']) ? floatval($_POST['menu_discount_price']) : 0;
        $existing_image = isset($_POST['existing_menu_image']) ? mysqli_real_escape_string($link, $_POST['existing_menu_image']) : '';

        if ($edit_id <= 0) {
            $edit_menu_error = 'Invalid menu item.';
        } elseif ($menu_name === '') {
            $edit_menu_error = 'Menu name is required.';
        } else {
            $menu_image_to_save = $existing_image;
            if (isset($_SESSION["image_name01"]) && $_SESSION["image_name01"] !== '') {
                $img_name = basename($_SESSION["image_name01"]);
                $src = 'temp_photo/' . $img_name;
                $dst = 'images/' . $img_name;
                if (!file_exists($src)) {
                    $edit_menu_error = 'Cropped image not found. Please try uploading again.';
                } else {
                    if (!@copy($src, $dst)) {
                        $edit_menu_error = 'Failed to save image.';
                    } else {
                        $menu_image_to_save = 'images/' . $img_name;
                    }
                }
            }

            if (!$edit_menu_error) {
                $exists_res = mysqli_query($link, "SELECT id FROM menu WHERE menu_name='$menu_name' AND id <> $edit_id LIMIT 1");
                if ($exists_res && mysqli_num_rows($exists_res) > 0) {
                    $edit_menu_error = 'Menu already exists.';
                } else {
                    $update_sql = "UPDATE menu SET menu_name='$menu_name', menu_category='$menu_category', menu_description='$menu_description', menu_image='$menu_image_to_save', menu_original_price='$menu_original_price', menu_discount_price='$menu_discount_price' WHERE id=$edit_id";
                    if (!mysqli_query($link, $update_sql)) {
                        $edit_menu_error = mysqli_error($link);
                    } else {
                        pastry_ensure_for_menu($link, $edit_id, $menu_name, $menu_category);
                        if (menu_category_uses_recipes($menu_category)) {
                            if (isset($_POST['size_prices']) && is_array($_POST['size_prices'])) {
                                menu_save_sizes($link, $edit_id, $_POST['size_prices']);
                            }
                            $recipes_post = isset($_POST['recipe']) && is_array($_POST['recipe']) ? $_POST['recipe'] : null;
                            if ($recipes_post !== null) {
                                menu_save_recipes($link, $edit_id, $recipes_post);
                            }
                            if (!empty($_POST['apply_default_recipe'])) {
                                menu_apply_default_recipe_for_menu($link, $edit_id, $menu_name);
                            } else {
                                menu_ensure_default_recipe_if_empty($link, $edit_id, $menu_name, $menu_category, $recipes_post);
                            }
                        } else {
                            mysqli_query($link, "DELETE FROM menu_ingredients WHERE menu_id = $edit_id");
                            mysqli_query($link, "DELETE FROM menu_sizes WHERE menu_id = $edit_id");
                        }
                        $edit_menu_success = true;
                    }
                }
            }
        }

        unset($_SESSION["image_name01"]);
    }

    // Handling filter and sort options
    $where_clause = "";
    $order_by = "menu_name ASC"; // Default sorting

    // Category filter
    if(isset($_GET['category']) && $_GET['category'] != "") {
        $category = mysqli_real_escape_string($link, $_GET['category']);
        $where_clause = " WHERE menu_category = '$category'";
    }

    // Sorting options
    if(isset($_GET['sort'])) {
        switch($_GET['sort']) {
            case 'name_asc':
                $order_by = "menu_name ASC";
                break;
            case 'name_desc':
                $order_by = "menu_name DESC";
                break;
            case 'price_high':
                $order_by = "menu_original_price DESC";
                break;
            case 'price_low':
                $order_by = "menu_original_price ASC";
                break;
        }
    }

    $categories_query = mysqli_query($link, "SELECT DISTINCT menu_category FROM menu ORDER BY menu_category");
    $recipe_ingredients = menu_list_recipe_ingredients($link);

    include 'header.php';
?>
<link rel="stylesheet" href="assets/css/coffee-theme.css">
<style>
    #editMenuModal .modal-dialog.modal-menu-wide,
    #addMenuModal .modal-dialog.modal-menu-wide {
        max-width: min(1200px, 96vw);
        width: 96vw;
    }
</style>
<?php if ($add_menu_success): ?>
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Menu Added Successfully', { type: 'success', onClose: function() { window.location.href = 'display_menu.php'; } });
});
</script>
<?php elseif ($add_menu_error): ?>
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($add_menu_error); ?>', { type: 'error' });
});
</script>
<?php endif; ?>

<?php if ($edit_menu_success): ?>
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('Menu Updated Successfully', { type: 'success', onClose: function() { window.location.href = 'display_menu.php'; } });
});
</script>
<?php elseif ($edit_menu_error): ?>
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    AppDialog.alert('<?php echo addslashes($edit_menu_error); ?>', { type: 'error' });
});
</script>
<?php endif; ?>
<!-- Include necessary CSS for image cropping -->
<link rel="stylesheet" href="cropping_css/croppie.css"/>
        <!-- Content Area-->
        <div class="breadcrumbs">
            <div class="col-sm-4">
                <div class="page-header float-left">
                    <div class="page-title">
                        <h1>Display Added Menu Items</h1>
                    </div>
                </div>
            </div>
            <div class="col-sm-8">
                <div class="page-header float-right">
                    <div class="page-title">
                        <ol class="breadcrumb text-right">
                            <li><button type="button" class="btn btn-success" data-toggle="modal" data-target="#addMenuModal"><i class="fa fa-plus"></i> Add New Menu</button></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="content mt-3">
            <!-- Filter and Sort Options -->
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <strong class="card-title">Filter & Sort Options</strong>
                        </div>
                        <div class="card-body">
                            <form action="" method="get" class="form-inline">
                                <div class="form-group mr-3">
                                    <label class="mr-2">Category:</label>
                                    <select name="category" class="form-control" onchange="this.form.submit()">
                                        <option value="">All Categories</option>
                                        <?php while($cat = mysqli_fetch_array($categories_query)): ?>
                                            <option value="<?php echo $cat['menu_category']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['menu_category']) ? 'selected' : ''; ?>>
                                                <?php echo $cat['menu_category']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group mr-3">
                                    <label class="mr-2">Sort By:</label>
                                    <select name="sort" class="form-control" onchange="this.form.submit()">
                                        <option value="name_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'name_asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
                                        <option value="name_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'name_desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
                                        <option value="price_high" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_high') ? 'selected' : ''; ?>>Price (High to Low)</option>
                                        <option value="price_low" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_low') ? 'selected' : ''; ?>>Price (Low to High)</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <strong class="card-title">Menu Items</strong>
                            <span class="badge badge-primary float-right">
                                <?php 
                                    $count_query = mysqli_query($link, "SELECT COUNT(*) as total FROM menu $where_clause");
                                    $count_result = mysqli_fetch_assoc($count_query);
                                    echo $count_result['total'] . " items";
                                ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                  <thead class="thead-dark">
                                    <tr>
                                      <th scope="col">#</th>
                                      <th scope="col">Image</th>
                                      <th scope="col">Name</th>
                                      <th scope="col">Category</th> 
                                      <th scope="col">Description</th>
                                      <th scope="col">Price</th>
                                      <th scope="col">Disc. Price</th>
                                      <th scope="col">Actions</th>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    <?php 
                                    $count = 0;
                                    $res = mysqli_query($link, "SELECT * FROM menu $where_clause ORDER BY $order_by");
                                    while($row = mysqli_fetch_array($res)) 
                                    {
                                        $count=$count+1;
                                        ?>
                                        <tr>
                                            <td><?php echo $count; ?></td>
                                            <td><img src="<?php echo $row["menu_image"]; ?>" class="img-thumbnail" height="80" width="80"></td>
                                            <td><?php echo $row["menu_name"]; ?></td>
                                            <td><?php echo $row["menu_category"]; ?></td>
                                            <td><?php echo substr($row["menu_description"], 0, 50) . (strlen($row["menu_description"]) > 50 ? "..." : ""); ?></td>
                                            <td>₱<?php echo number_format($row["menu_original_price"], 2); ?></td>
                                            <td>₱<?php echo number_format($row["menu_discount_price"], 2); ?></td>
                                            <td>
                                            <div class="btn-group" role="group" style="gap: 10px;">
                                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-menu"
                                                        data-toggle="modal" data-target="#editMenuModal"
                                                        data-id="<?php echo (int)$row['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($row['menu_name'], ENT_QUOTES); ?>"
                                                        data-category="<?php echo htmlspecialchars($row['menu_category'], ENT_QUOTES); ?>"
                                                        data-description="<?php echo htmlspecialchars($row['menu_description'], ENT_QUOTES); ?>"
                                                        data-original-price="<?php echo htmlspecialchars($row['menu_original_price'], ENT_QUOTES); ?>"
                                                        data-discount-price="<?php echo htmlspecialchars($row['menu_discount_price'], ENT_QUOTES); ?>"
                                                        data-image="<?php echo htmlspecialchars($row['menu_image'], ENT_QUOTES); ?>"
                                                    ><i class="fa fa-edit" style="font-size: 20px;"></i></button>
                                                    <a href="delete_menu.php?id=<?php echo $row["id"]; ?>" class="btn btn-sm btn-outline-danger" data-confirm="Are you sure you want to delete this item?"><i class="fa fa-trash" style="font-size: 20px;"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                    
                                    if(mysqli_num_rows($res) == 0) {
                                        echo '<tr><td colspan="8" class="text-center">No menu items found</td></tr>';
                                    }
                                    ?>
                                  </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Content Area-->

<!-- Add New Menu Modal -->
<div class="modal fade" id="addMenuModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-menu-wide" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Menu</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form name="add_menu_form" action="" method="post">
                    <div class="form-group">
                        <label for="menu_image" class="control-label mb-1">Menu Image</label>
                        <div id="uploaded_image_add" class="mb-3" style="background-color: white; display: inline-block; padding: 5px; border-radius: 8px; border: 1px solid #ddd; width: 162px; height: 162px; text-align: center;">
                            <img src="images/camera.jpg" id="image1_add" height="150" width="150" style="object-fit: contain; cursor: pointer; background-color: white; margin: auto;">
                        </div>
                        <button type="button" class="btn btn-info btn-sm upload_image_btn" onclick="document.getElementById('upload_image').click();"><i class="fa fa-upload"></i> Upload Image</button>
                        <small class="form-text text-muted mt-2">Click on the image or button to upload a new image</small>
                        <input type="file" name="upload_image" id="upload_image" accept="image/*" style="display:none">  
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menu_name" class="control-label mb-1">Menu Name</label>
                                <input id="menu_name" name="menu_name" type="text" class="form-control" placeholder="Enter Menu Name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menu_category" class="control-label mb-1">Menu Category</label>
                                <select name="menu_category" id="menu_category" class="form-control">
                                    <?php
                                    $cat_res2 = mysqli_query($link,"select * from menu_categories order by menu_categories asc");
                                    while($cat_row2 = mysqli_fetch_array($cat_res2))
                                    {
                                        echo "<option>";
                                        echo $cat_row2["menu_categories"];
                                        echo "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="menu_description" class="control-label mb-1">Menu Description</label>
                        <textarea name="menu_description" id="menu_description" class="form-control" placeholder="Enter a detailed description" rows="3" maxlength="40"></textarea>
                        <small id="charCount" class="form-text text-muted">0 / 40 characters</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menu_original_price" class="control-label mb-1">Original Price (₱)</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">₱</span>
                                    </div>
                                    <input id="menu_original_price" name="menu_original_price" type="number" step="0.01" min="0" class="form-control" placeholder="0.00" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menu_discount_price" class="control-label mb-1">Discount Price (₱)</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">₱</span>
                                    </div>
                                    <input id="menu_discount_price" name="menu_discount_price" type="number" step="0.01" min="0" class="form-control" placeholder="0.00" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="addCoffeeExtrasSection" style="display:none;">
                        <hr><h6 class="font-weight-bold">Size prices</h6>
                        <div class="row mb-3">
                            <?php foreach (['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'] as $sk => $sl): ?>
                            <div class="col-md-4"><div class="card"><div class="card-body py-2">
                                <strong><?php echo $sl; ?></strong>
                                <label class="small mb-0 mt-2">Original ₱</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="size_prices[<?php echo $sk; ?>][original]">
                                <label class="small mb-0 mt-1">Discount ₱</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="size_prices[<?php echo $sk; ?>][discount]">
                            </div></div></div>
                            <?php endforeach; ?>
                        </div>
                        <hr>
                        <h6 class="font-weight-bold mb-0">Ingredients per size</h6>
                        <p class="text-muted small">Water is in recipes but does not affect availability.</p>
                        <ul class="nav nav-tabs">
                            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#add-recipe-small">Small</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#add-recipe-medium">Medium</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#add-recipe-large">Large</a></li>
                        </ul>
                        <div class="tab-content border border-top-0 p-3 mb-3">
                            <?php foreach (['small','medium','large'] as $rsize): ?>
                            <div class="tab-pane fade <?php echo $rsize==='small'?'show active':''; ?>" id="add-recipe-<?php echo $rsize; ?>">
                                <table class="table table-sm table-bordered mb-2"><thead class="thead-light"><tr><th>Ingredient</th><th width="160">Quantity</th><th width="40"></th></tr></thead>
                                <tbody id="add_recipe_rows_<?php echo $rsize; ?>"></tbody></table>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-add-recipe-row" data-size="<?php echo $rsize; ?>" data-mode="add"><i class="fa fa-plus"></i> Add</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-lg btn-info btn-block" name="submit_add_menu">
                            <i class="fa fa-save mr-2"></i> Save Menu Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Menu Modal -->
<div class="modal fade" id="editMenuModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-menu-wide" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Menu</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form name="edit_menu_form" action="" method="post">
                    <input type="hidden" name="menu_id" id="edit_menu_id">
                    <input type="hidden" name="existing_menu_image" id="existing_menu_image">

                    <div class="form-group">
                        <label class="control-label mb-1">Menu Image</label>
                        <div id="uploaded_image_edit" class="mb-3" style="background-color: white; display: inline-block; padding: 5px; border-radius: 8px; border: 1px solid #ddd; width: 162px; height: 162px; text-align: center;">
                            <img src="images/camera.jpg" id="image1_edit" height="150" width="150" style="object-fit: contain; cursor: pointer; background-color: white; margin: auto;">
                        </div>
                        <button type="button" class="btn btn-info btn-sm upload_image_btn" onclick="document.getElementById('upload_image').click();"><i class="fa fa-upload"></i> Upload Image</button>
                        <small class="form-text text-muted mt-2">Click on the image or button to upload a new image</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1">Menu Name</label>
                                <input id="edit_menu_name" name="menu_name" type="text" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1">Menu Category</label>
                                <select name="menu_category" id="edit_menu_category" class="form-control">
                                    <?php
                                    $cat_res3 = mysqli_query($link,"select * from menu_categories order by menu_categories asc");
                                    while($cat_row3 = mysqli_fetch_array($cat_res3))
                                    {
                                        echo "<option>";
                                        echo $cat_row3["menu_categories"];
                                        echo "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label mb-1">Menu Description</label>
                        <textarea name="menu_description" id="edit_menu_description" class="form-control" rows="3" maxlength="40"></textarea>
                        <small id="charCountEdit" class="form-text text-muted">0 / 40 characters</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1">Original Price (₱)</label>
                                <input id="edit_menu_original_price" name="menu_original_price" type="number" step="0.01" min="0" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1">Discount Price (₱)</label>
                                <input id="edit_menu_discount_price" name="menu_discount_price" type="number" step="0.01" min="0" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <div id="editCoffeeExtrasSection" style="display:none;">
                    <hr><h6 class="font-weight-bold">Size prices</h6>
                    <div class="row mb-3">
                        <?php foreach (['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'] as $sk => $sl): ?>
                        <div class="col-md-4"><div class="card"><div class="card-body py-2">
                            <strong><?php echo $sl; ?></strong>
                            <label class="small mb-0 mt-2">Original ₱</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="size_prices[<?php echo $sk; ?>][original]" id="size_orig_<?php echo $sk; ?>">
                            <label class="small mb-0 mt-1">Discount ₱</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="size_prices[<?php echo $sk; ?>][discount]" id="size_disc_<?php echo $sk; ?>">
                        </div></div></div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold mb-0">Ingredients per size</h6>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnApplyDefaultRecipe" style="display:none;">Load standard recipe</button>
                    </div>
                    <p class="text-muted small">Water is in recipes but does not affect availability.</p>
                    <ul class="nav nav-tabs"><li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#recipe-small">Small</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#recipe-medium">Medium</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#recipe-large">Large</a></li></ul>
                    <div class="tab-content border border-top-0 p-3 mb-3">
                        <?php foreach (['small','medium','large'] as $rsize): ?>
                        <div class="tab-pane fade <?php echo $rsize==='small'?'show active':''; ?>" id="recipe-<?php echo $rsize; ?>">
                            <table class="table table-sm table-bordered mb-2"><thead class="thead-light"><tr><th>Ingredient</th><th width="160">Quantity</th><th width="40"></th></tr></thead>
                            <tbody id="recipe_rows_<?php echo $rsize; ?>"></tbody></table>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-add-recipe-row" data-mode="edit" data-size="<?php echo $rsize; ?>"><i class="fa fa-plus"></i> Add</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="apply_default_recipe" id="apply_default_recipe" value="0">
                    </div>

                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-lg btn-info btn-block" name="submit_edit_menu">
                            <i class="fa fa-save mr-2"></i> Update Menu Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Image Upload Modal -->
<div id="uploadimageModal" class="modal" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Upload & Crop Image</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div id="image_demo" style="width:350px; margin:0 auto; background-color: white;"></div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-12 text-center">
                        <button class="btn btn-success crop_image"><i class="fa fa-crop"></i> Crop & Upload Image</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script src="cropping_js/croppie.js"></script>
<script src="cropping_js/exif.js"></script>

<script>
jQuery(document).ready(function($){
    var currentUploadTarget = 'add';

    $('#addMenuModal').on('shown.bs.modal', function(){
        $('#menu_name').trigger('focus');
        currentUploadTarget = 'add';
        toggleCoffeeExtrasForForm('add');
    });

    $('#editMenuModal').on('shown.bs.modal', function(){
        $('#edit_menu_name').trigger('focus');
        currentUploadTarget = 'edit';
    });

    $(document).on('click', '#image1_add', function(){
        currentUploadTarget = 'add';
        $('#upload_image').click();
    });

    $(document).on('click', '#image1_edit', function(){
        currentUploadTarget = 'edit';
        $('#upload_image').click();
    });

    $(document).on('click', '#uploaded_image_add img', function(){
        currentUploadTarget = 'add';
        $('#upload_image').click();
    });

    $(document).on('click', '#uploaded_image_edit img', function(){
        currentUploadTarget = 'edit';
        $('#upload_image').click();
    });

    $(document).on('click', '.upload_image_btn', function(){
        if ($('#editMenuModal').hasClass('show')) {
            currentUploadTarget = 'edit';
        } else {
            currentUploadTarget = 'add';
        }
        $('#upload_image').click();
    });

    var $image_crop = $('#image_demo').croppie({
        backgroundColor: 'white',
        enableExif: true,
        enableOrientation: true,
        enableZoom: true,
        mouseWheelZoom: true,
        showZoomer: true,
        viewport: {
            width: 200,
            height: 200,
            type: 'square',
            backgroundColor: 'white'
        },
        boundary: {
            width: 300,
            height: 300,
            backgroundColor: 'white'
        },
        enforceBoundary: false
    });

    $('#upload_image').on('change', function(){
        var file = this.files[0];
        if (file && file.type.match('image.*')) {
            var reader = new FileReader();
            reader.onload = function(event){
                $('#uploadimageModal').modal('show');
                setTimeout(function() {
                    $image_crop.croppie('bind', {
                        url: event.target.result,
                        orientation: 1
                    });
                }, 300);
            }
            reader.readAsDataURL(file);
        } else {
            AppDialog.alert('Please select a valid image file', { type: 'warning' });
            $(this).val('');
        }
    });

    $('.crop_image').click(function(){
        $image_crop.croppie('result', {
            type: 'canvas',
            size: 'viewport',
            format: 'png',
            quality: 1.0,
            backgroundColor: 'white'
        }).then(function(response){
            $.ajax({
                url: 'crop_and_upload01.php',
                type: 'POST',
                data: { image: response },
                success: function(data){
                    $('#uploadimageModal').modal('hide');
                    var $container = (currentUploadTarget === 'edit') ? $('#uploaded_image_edit') : $('#uploaded_image_add');
                    $container.html(data);
                    var $img = $container.find('img').first();
                    if ($img.length) {
                        $img.attr('id', (currentUploadTarget === 'edit') ? 'image1_edit' : 'image1_add');
                        $img.attr('height', 150);
                        $img.attr('width', 150);
                        $img.css({
                            'object-fit': 'contain',
                            'cursor': 'pointer',
                            'background-color': 'white',
                            'margin': 'auto'
                        });
                    }
                    $('#upload_image').val('');
                },
                error: function(){
                    AppDialog.alert('Error uploading image. Please try again.', { type: 'error' });
                }
            });
        });
    });

    document.getElementById('menu_description').addEventListener('input', function () {
        var count = this.value.length;
        document.getElementById('charCount').textContent = count + ' / 40 characters';
    });

    document.getElementById('edit_menu_description').addEventListener('input', function () {
        var count = this.value.length;
        document.getElementById('charCountEdit').textContent = count + ' / 40 characters';
    });

    $('form[name="add_menu_form"]').on('submit', function(e){
        var src = $('#uploaded_image_add img').first().attr('src') || '';
        if (src === '' || src.indexOf('camera.jpg') !== -1) {
            AppDialog.alert('Please upload a menu image', { type: 'warning' });
            e.preventDefault();
            return false;
        }
        return true;
    });

    $('form[name="edit_menu_form"]').on('submit', function(e){
        var imgSrc = $('#uploaded_image_edit img').first().attr('src');
        var existing = $('#existing_menu_image').val();
        if ((imgSrc === 'images/camera.jpg' || !imgSrc) && (!existing || existing === '')) {
            AppDialog.alert('Please upload a menu image', { type: 'warning' });
            e.preventDefault();
            return false;
        }
        return true;
    });

    var allIngredients = <?php echo json_encode($recipe_ingredients); ?>;

    function getIngredientUnit(ingredientId) {
        var found = allIngredients.find(function(ing) { return String(ing.id) === String(ingredientId); });
        return found ? found.unit : 'units';
    }

    function buildIngredientOptions(selectedId) {
        var html = '<option value="">Select ingredient</option>';
        allIngredients.forEach(function(ing) {
            var sel = (String(selectedId) === String(ing.id)) ? ' selected' : '';
            html += '<option value="' + ing.id + '" data-unit="' + ing.unit + '"' + sel + '>' + ing.ingredient_name + '</option>';
        });
        return html;
    }

    function updateRowUnitLabel($row) {
        var ingId = $row.find('.recipe-ing-select').val();
        var unit = ingId ? getIngredientUnit(ingId) : '—';
        $row.find('.recipe-unit-label').text(unit);
    }

    function isCoffeeCategory(cat) {
        return cat && /coffee|espresso/i.test(String(cat));
    }

    function toggleCoffeeExtrasForForm(formMode) {
        var cat = formMode === 'add' ? $('#menu_category').val() : $('#edit_menu_category').val();
        var show = isCoffeeCategory(cat);
        var sectionId = formMode === 'add' ? '#addCoffeeExtrasSection' : '#editCoffeeExtrasSection';
        $(sectionId).toggle(show);
    }

    $('#menu_category').on('change', function() { toggleCoffeeExtrasForForm('add'); });
    $('#edit_menu_category').on('change', function() { toggleCoffeeExtrasForForm('edit'); });

    function addRecipeRow(size, ingredientId, qty, mode) {
        mode = mode || 'edit';
        var tbodyId = (mode === 'add' ? 'add_recipe_rows_' : 'recipe_rows_') + size;
        var rowHtml = '<tr>' +
            '<td><select class="form-control form-control-sm recipe-ing-select">' + buildIngredientOptions(ingredientId) + '</select></td>' +
            '<td><div class="input-group input-group-sm">' +
            '<input type="number" step="0.001" min="0" class="form-control recipe-qty" value="' + (qty !== undefined && qty !== null ? qty : '') + '">' +
            '<div class="input-group-append"><span class="input-group-text recipe-unit-label">—</span></div>' +
            '</div></td>' +
            '<td><button type="button" class="btn btn-sm btn-link text-danger btn-remove-recipe-row">&times;</button></td></tr>';
        var $row = $(rowHtml);
        $('#' + tbodyId).append($row);
        if (ingredientId) {
            $row.find('.recipe-ing-select').val(String(ingredientId));
        }
        updateRowUnitLabel($row);
        $row.find('.recipe-qty').on('input change', function() { syncRecipeInputNames(size, mode); });
        $row.find('.recipe-ing-select').on('change', function() {
            updateRowUnitLabel($row);
            syncRecipeInputNames(size, mode);
        });
        syncRecipeInputNames(size, mode);
    }

    function syncRecipeInputNames(size, mode) {
        mode = mode || 'edit';
        var tbodyId = (mode === 'add' ? 'add_recipe_rows_' : 'recipe_rows_') + size;
        $('#' + tbodyId + ' tr').each(function() {
            var ingId = $(this).find('.recipe-ing-select').val();
            $(this).find('.recipe-qty').attr('name', ingId ? 'recipe[' + size + '][' + ingId + ']' : '');
        });
    }

    function clearRecipeTables(mode) {
        mode = mode || 'edit';
        var prefix = mode === 'add' ? 'add_recipe_rows_' : 'recipe_rows_';
        ['small','medium','large'].forEach(function(s) { $('#' + prefix + s).empty(); });
    }

    $(document).on('click', '.btn-add-recipe-row', function() {
        addRecipeRow($(this).data('size'), '', '', $(this).data('mode') || 'edit');
    });
    $(document).on('click', '.btn-remove-recipe-row', function() {
        var paneId = $(this).closest('.tab-pane').attr('id') || '';
        var mode = paneId.indexOf('add-recipe') === 0 ? 'add' : 'edit';
        var size = paneId.replace('add-recipe-', '').replace('recipe-', '');
        $(this).closest('tr').remove();
        syncRecipeInputNames(size, mode);
    });

    $('#btnApplyDefaultRecipe').on('click', function() {
        $('#apply_default_recipe').val('1');
        AppDialog.alert('Standard recipe will be applied when you save.', { type: 'info' });
    });

    $(document).on('click', '.btn-edit-menu', function(){
        var btn = $(this);
        var menuId = btn.data('id');
        $('#edit_menu_id').val(menuId);
        $('#edit_menu_name').val(btn.data('name'));
        $('#edit_menu_category').val(btn.data('category'));
        toggleCoffeeExtrasForForm('edit');
        $('#edit_menu_description').val(btn.data('description'));
        $('#edit_menu_original_price').val(btn.data('original-price'));
        $('#edit_menu_discount_price').val(btn.data('discount-price'));
        $('#apply_default_recipe').val('0');
        var img = btn.data('image') || 'images/camera.jpg';
        $('#existing_menu_image').val(btn.data('image') || '');
        $('#uploaded_image_edit').html('<img src="' + img + '" id="image1_edit" height="150" width="150" style="object-fit: contain; cursor: pointer; background-color: white; margin: auto;">');
        var count = ($('#edit_menu_description').val() || '').length;
        $('#charCountEdit').text(count + ' / 40 characters');
        currentUploadTarget = 'edit';
        clearRecipeTables('edit');
        $('#btnApplyDefaultRecipe').hide();
        if (!isCoffeeCategory($('#edit_menu_category').val())) {
            return;
        }
        $.getJSON('ajax_menu_product_data.php', { menu_id: menuId }, function(data) {
            if (data.error) return;
            if (data.sizes) {
                ['small','medium','large'].forEach(function(s) {
                    if (data.sizes[s]) {
                        $('#size_orig_' + s).val(data.sizes[s].original);
                        $('#size_disc_' + s).val(data.sizes[s].discount);
                    }
                });
            }
            if (data.recipes) {
                ['small','medium','large'].forEach(function(s) {
                    (data.recipes[s] || []).forEach(function(line) {
                        addRecipeRow(s, line.ingredient_id, line.quantity_per_serving, 'edit');
                    });
                });
            }
            if (data.has_default_recipe) $('#btnApplyDefaultRecipe').show();
        });
    });

    <?php if ($add_menu_error): ?>
    $('#addMenuModal').modal('show');
    <?php endif; ?>

    <?php if ($edit_menu_error): ?>
    $('#editMenuModal').modal('show');
    <?php endif; ?>
});
</script>

