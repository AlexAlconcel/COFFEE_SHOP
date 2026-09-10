<?php 
    include 'connections.php';
    include 'header.php';
?>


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
                            <table id="bootstrap-data-table" class="table table-bordered table-striped">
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
                                $res=mysqli_query($link,"select * from menu_categories");
                                while($row = mysqli_fetch_array($res)) 
                                {
                                    $count=$count+1;
                                    echo "<tr>";
                                    echo "<td>" . $count . "</td>";
                                    echo "<td>" . htmlspecialchars($row["menu_categories"]) . "</td>";
                                    echo "<td class='action-col'>"
                                        . "<button type='button' class='btn btn-outline-primary btn-xs me-1 edit-category-btn' style='padding:2px 10px;font-size:13px;' data-toggle='modal' data-target='#editCategoryModal' data-id='" . $row["id"] . "' data-category='" . htmlspecialchars($row["menu_categories"]) . "'><i class='fa fa-edit' style='font-size: 20px;'></i></button>"
                                        . "<a href='delete_categories.php?id=" . $row["id"] . "' class='btn btn-outline-danger btn-xs' style='padding:2px 10px;font-size:13px;margin-left:4px;' onclick=\"return confirm('Are you sure you want to delete this category?');\"><i class='fa fa-trash' style='font-size: 20px;'></i></a>"
                                        . "</td>";
                                    echo "</tr>";
                                }
                                ?>
                              </tbody>
                            </table>
                            <style>
                            #bootstrap-data-table th, #bootstrap-data-table td {
                                vertical-align: middle;
                            }
                            #bootstrap-data-table th.action-col, #bootstrap-data-table td.action-col {
                                width: 140px;
                                min-width: 120px;
                                max-width: 160px;
                                text-align: center;
                            }
                            </style>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Content Area-->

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
                        <form id="add_category_form" method="post">
                            <div class="form-group">
                                <label for="add_menu_categories" class="control-label mb-1">Category Name</label>
                                <input id="add_menu_categories" name="menu_categories" type="text" class="form-control" placeholder="Enter Category" required>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-lg btn-info btn-block" style="background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);" name="submit1">
                                    <span>Add Category</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Category Modal -->
        <div class="modal fade" id="editCategoryModal" tabindex="-1" role="dialog" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editCategoryModalLabel">Edit Category</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="edit_category_form" method="post">
                            <input type="hidden" name="category_id" id="edit_category_id">
                            <div class="form-group">
                                <label for="edit_menu_categories" class="control-label mb-1">Category Name</label>
                                <input id="edit_menu_categories" name="menu_categories" type="text" class="form-control" placeholder="Enter Category" required>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-lg btn-info btn-block" style="background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);" name="submit_edit">
                                    <span>Update Category</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
<?php 
    if(isset($_POST['submit1'])){
        $count = 0;
        $res = mysqli_query($link,"select * from menu_categories where menu_categories = '$_POST[menu_categories]'") or die(mysqli_error($link));
        $count = mysqli_num_rows($res);
        if ($count > 0)
        {
            echo "<script>alert('Category Already Exists');</script>";
        } else {
            mysqli_query($link,"insert into menu_categories (id, menu_categories) values(NULL,'$_POST[menu_categories]')") or die(mysqli_error($link));
            echo "<script>alert('Category Added Successfully'); window.location.href = window.location.href;</script>";
        }
    }

    // Handle edit category form submission
    if(isset($_POST['submit_edit'])){
        $category_id = intval($_POST['id']);
        $category_name = mysqli_real_escape_string($link, $_POST['menu_categories']);
        
        // Check if category name already exists (excluding current category)
        $count = 0;
        $res = mysqli_query($link,"select * from menu_categories where menu_categories = '$category_name' AND id != $category_id") or die(mysqli_error($link));
        $count = mysqli_num_rows($res);
        
        if ($count > 0)
        {
            echo "<script>alert('Category Already Exists');</script>";
        } else {
            $update_result = mysqli_query($link,"update menu_categories set menu_categories = '$category_name' where id = $category_id") or die(mysqli_error($link));
            echo "<script>alert('Category Updated Successfully'); window.location.href = window.location.href;</script>";
        }
    }


?>

<!-- DataTables JS -->
<link rel="stylesheet" href="assets/css/lib/datatable/dataTables.bootstrap.min.css">

<script>
jQuery(document).ready(function($){
    // Handle edit category modal show event
    $('#editCategoryModal').on('show.bs.modal', function (e) {
        var button = $(e.relatedTarget); // Button that triggered the modal
        var categoryId = button.data('id'); // Extract info from data-* attributes
        var categoryName = button.data('category');
        
        console.log('Edit modal opening - Category ID:', categoryId, 'Category Name:', categoryName);
        
        // Update the modal's content
        $('#edit_category_id').val(categoryId);
        $('#edit_menu_categories').val(categoryName);
        
        console.log('Form field values - ID:', $('#edit_category_id').val(), 'Name:', $('#edit_menu_categories').val());
    });
    
    // Handle add category form submission
    $('#add_category_form').on('submit', function(e){
        e.preventDefault();
        
        $.ajax({
            url: window.location.href,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response){
                // The response will contain an alert and redirect if successful
                // or just an alert if there's an error
                $('body').append(response);
            },
            error: function(){
                alert('Error adding category. Please try again.');
            }
        });
    });
    
    // Force form submission for edit category
    $('#edit_category_form').on('submit', function(e) {
        // Let the form submit normally
        return true;
    });
});
</script>

<?php
    include 'footer.php';
?>

