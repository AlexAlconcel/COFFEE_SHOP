<?php 
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include 'connections.php';
    include 'header.php';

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
        $menu_stock = isset($_POST['menu_stock']) ? intval($_POST['menu_stock']) : 0;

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
                        $insert_sql = "INSERT INTO menu (id, menu_name, menu_category, menu_description, menu_image, menu_original_price, menu_discount_price, menu_stock) VALUES (NULL, '$menu_name', '$menu_category', '$menu_description', '$dst_db', '$menu_original_price', '$menu_discount_price', '$menu_stock')";
                        if (!mysqli_query($link, $insert_sql)) {
                            $add_menu_error = mysqli_error($link);
                        } else {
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
        $menu_stock = isset($_POST['menu_stock']) ? intval($_POST['menu_stock']) : 0;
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
                    $update_sql = "UPDATE menu SET menu_name='$menu_name', menu_category='$menu_category', menu_description='$menu_description', menu_image='$menu_image_to_save', menu_original_price='$menu_original_price', menu_discount_price='$menu_discount_price', menu_stock='$menu_stock' WHERE id=$edit_id";
                    if (!mysqli_query($link, $update_sql)) {
                        $edit_menu_error = mysqli_error($link);
                    } else {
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
?>
<?php if ($add_menu_success): ?>
<script type="text/javascript">
    alert('Menu Added Successfully');
    window.location.href = 'display_menu.php';
</script>
<?php elseif ($add_menu_error): ?>
<script type="text/javascript">
    alert('<?php echo addslashes($add_menu_error); ?>');
</script>
<?php endif; ?>

<?php if ($edit_menu_success): ?>
<script type="text/javascript">
    alert('Menu Updated Successfully');
    window.location.href = 'display_menu.php';
</script>
<?php elseif ($edit_menu_error): ?>
<script type="text/javascript">
    alert('<?php echo addslashes($edit_menu_error); ?>');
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
                                      <th scope="col">Stock</th>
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
                                                <?php if($row["menu_stock"] > 0): ?>
                                                    <span class="badge badge-success"><?php echo $row["menu_stock"]; ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Out of Stock</span>
                                                <?php endif; ?>
                                            </td>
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
                                                        data-stock="<?php echo htmlspecialchars($row['menu_stock'], ENT_QUOTES); ?>"
                                                        data-image="<?php echo htmlspecialchars($row['menu_image'], ENT_QUOTES); ?>"
                                                    ><i class="fa fa-edit" style="font-size: 20px;"></i></button>
                                                    <a href="delete_menu.php?id=<?php echo $row["id"]; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this item?')"><i class="fa fa-trash" style="font-size: 20px;"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                    
                                    if(mysqli_num_rows($res) == 0) {
                                        echo '<tr><td colspan="11" class="text-center">No menu items found</td></tr>';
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
    <div class="modal-dialog modal-lg" role="document">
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

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menu_stock" class="control-label mb-1">Stock Quantity</label>
                                <input id="menu_stock" name="menu_stock" type="number" min="0" class="form-control" placeholder="Enter stock quantity" value="0" required>
                            </div>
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
    <div class="modal-dialog modal-lg" role="document">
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

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label mb-1">Stock Quantity</label>
                                <input id="edit_menu_stock" name="menu_stock" type="number" min="0" class="form-control" required>
                            </div>
                        </div>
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
            alert('Please select a valid image file');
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
                    alert('Error uploading image. Please try again.');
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
            alert('Please upload a menu image');
            e.preventDefault();
            return false;
        }
        return true;
    });

    $('form[name="edit_menu_form"]').on('submit', function(e){
        var imgSrc = $('#uploaded_image_edit img').first().attr('src');
        var existing = $('#existing_menu_image').val();
        if ((imgSrc === 'images/camera.jpg' || !imgSrc) && (!existing || existing === '')) {
            alert('Please upload a menu image');
            e.preventDefault();
            return false;
        }
        return true;
    });

    $(document).on('click', '.btn-edit-menu', function(){
        var btn = $(this);
        $('#edit_menu_id').val(btn.data('id'));
        $('#edit_menu_name').val(btn.data('name'));
        $('#edit_menu_category').val(btn.data('category'));
        $('#edit_menu_description').val(btn.data('description'));
        $('#edit_menu_original_price').val(btn.data('original-price'));
        $('#edit_menu_discount_price').val(btn.data('discount-price'));
        $('#edit_menu_stock').val(btn.data('stock'));
        var img = btn.data('image') || 'images/camera.jpg';
        $('#existing_menu_image').val(btn.data('image') || '');
        $('#uploaded_image_edit').html('<img src="' + img + '" id="image1_edit" height="150" width="150" style="object-fit: contain; cursor: pointer; background-color: white; margin: auto;">');
        var count = ($('#edit_menu_description').val() || '').length;
        $('#charCountEdit').text(count + ' / 40 characters');
        currentUploadTarget = 'edit';
    });

    <?php if ($add_menu_error): ?>
    $('#addMenuModal').modal('show');
    <?php endif; ?>

    <?php if ($edit_menu_error): ?>
    $('#editMenuModal').modal('show');
    <?php endif; ?>
});
</script>

