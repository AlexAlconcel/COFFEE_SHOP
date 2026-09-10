<?php 
session_start();
include 'connections.php';
include 'header.php';

$id = $_GET['id'];
$menu_name = "";
$menu_category = "";
$menu_description = "";
$menu_original_price = "";
$menu_discount_price = "";
$menu_stock = 0;
$menu_veg_nonveg = "";
$menu_ingredients = "";
$menu_image = "";

// Fetch the existing food data
$res = mysqli_query($link, "select * from menu where id = '$id'");
while($row = mysqli_fetch_array($res))
{
    $menu_name = $row["menu_name"];
    $menu_category = $row["menu_category"];
    $menu_description = $row["menu_description"];
    $menu_original_price = $row["menu_original_price"];
    $menu_discount_price = $row["menu_discount_price"];
    $menu_stock = isset($row["menu_stock"]) ? $row["menu_stock"] : 0;
    $menu_veg_nonveg = $row["menu_veg_nonveg"];
    $menu_ingredients = $row["menu_ingredients"];
    $menu_image = $row["menu_image"];
}
?>
<!-- Include necessary CSS for image cropping -->
<link rel="stylesheet" href="cropping_css/croppie.css"/>

<style>
    .form-group {
        margin-bottom: 20px;
    }
    .form-control {
        border-radius: 8px;
        padding: 10px 15px;
        border: 1px solid #ddd;
        transition: all 0.3s ease;
    }
    .form-control:focus {
        border-color: #4ca1af;
        box-shadow: 0 0 0 0.2rem rgba(76, 161, 175, 0.25);
    }
    .control-label {
        font-weight: 600;
        margin-bottom: 8px;
        color: #333;
    }
    .btn-info {
        background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
        border: none;
        transition: all 0.3s ease;
    }
    .btn-info:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        background: linear-gradient(135deg, #1c2e40 0%, #3c919f 100%);
    }
    .btn-success {
        background: linear-gradient(135deg, #43a047 0%, #66bb6a 100%);
        border: none;
    }
    .btn-success:hover {
        background: linear-gradient(135deg, #388e3c 0%, #56ab5a 100%);
    }
    #uploaded_image {
        background-color: white;
    }
    #uploaded_image img {
        border-radius: 8px;
        object-fit: contain;
        border: 2px solid #ddd;
        transition: all 0.3s ease;
        background-color: white;
    }
    #uploaded_image img:hover {
        border-color: #4ca1af;
    }
    .upload-btn-wrapper {
        position: relative;
        display: inline-block;
        margin-top: 10px;
    }
    .alert {
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .card {
        border-radius: 10px;
    }
    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        padding: 15px 20px;
    }
    .card-body {
        padding: 25px;
    }
    textarea {
        min-height: 100px;
    }
    .modal-content {
        border-radius: 10px;
        border: none;
    }
    .modal-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        padding: 15px 20px;
    }
    .modal-body {
        padding: 25px;
    }
    .modal-footer {
        border-top: 1px solid rgba(0,0,0,0.05);
        padding: 15px 20px;
    }
</style>


        <div class="content mt-3">
            <div class="row">
            <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <strong class="card-title">Food Details</strong>
                        </div>
                        <div class="card-body">
                          <!-- Credit Card -->
                          <div id="pay-invoice">
                              <div class="card-body">
                              <div class="alert alert-success" role="alert" id="success" style="display: none;">
                                             Food Updated Successfully
                                        </div>
                                        <div class="alert alert-danger" role="alert" id="error" style="display: none;">
                                            Error: Could not update food item. Please try again.
                                        </div>
                                  <form name = "form1" action="" method="post">

                                  <div class="form-group">
                                        <label for="menu_image" class="control-label mb-1">Menu Image</label>
                                        <div id="uploaded_image" class="mb-3" style="background-color: white; display: inline-block; padding: 5px; border-radius: 8px; border: 1px solid #ddd; width: 162px; height: 162px; text-align: center;">
                                            <img src="<?php if(!isset($menu_image) || $menu_image == "") {echo "images/camera.jpg";} else {echo $menu_image;} ?>" id="image1" height="150" width="150" style="object-fit: contain; cursor: pointer; background-color: white; margin: auto;">
                                        </div>
                                        <button type="button" class="btn btn-info btn-sm" onclick="document.getElementById('upload_image').click();"><i class="fa fa-upload"></i> Upload Image</button>
                                        <small class="form-text text-muted mt-2">Click on the image or button to upload a new image</small>
                                        <input type="file" name="upload_image" id="upload_image" accept="image/*" style="display:none">  
                                    </div>

                                      <div class="row">
                                          <div class="col-md-6">
                                              <div class="form-group">
                                                  <label for="menu_name" class="control-label mb-1">Menu Name</label>
                                                  <input id="menu_name" name="menu_name" type="text" class="form-control" placeholder="Enter Menu Name" value="<?php echo htmlspecialchars($menu_name); ?>" required>
                                              </div>
                                          </div>
                                          <div class="col-md-6">
                                              <div class="form-group">
                                                  <label for="menu_category" class="control-label mb-1">Menu Category</label>
                                                  <select name="menu_category" id="menu_category" class="form-control">
                                                      <?php
                                                      $res = mysqli_query($link,"select * from menu_categories order by menu_categories asc");
                                                      while($row = mysqli_fetch_array($res))
                                                      {
                                                          echo "<option " . ($menu_category == $row["menu_categories"] ? "selected" : "") . ">";
                                                          echo $row["menu_categories"];
                                                          echo "</option>";  
                                                      }
                                                      ?>
                                                  </select>
                                              </div>
                                          </div>
                                      </div>

                                      <div class="form-group">
                                          <label for="menu_description" class="control-label mb-1">Menu Description</label>
                                          <textarea name="menu_description" 
                                          id="menu_description" 
                                          class="form-control" 
                                          placeholder="Enter a detailed description of the menu item" 
                                          rows="3" 
                                          maxlength="40"><?php echo htmlspecialchars($menu_description); ?></textarea>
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
                                                      <input id="menu_original_price" name="menu_original_price" type="number" step="0.01" min="0" class="form-control" placeholder="0.00" value="<?php echo htmlspecialchars($menu_original_price); ?>" required>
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
                                                      <input id="menu_discount_price" name="menu_discount_price" type="number" step="0.01" min="0" class="form-control" placeholder="0.00" value="<?php echo htmlspecialchars($menu_discount_price); ?>" required>
                                                  </div>
                                              </div>
                                          </div>
                                      </div>

                                      <div class="row">
                                          <div class="col-md-6">
                                               <div class="form-group">
                                                   <label for="menu_stock" class="control-label mb-1">Stock Quantity</label>
                                                   <input id="menu_stock" name="menu_stock" type="number" min="0" class="form-control" placeholder="Enter stock quantity" value="<?php echo htmlspecialchars($menu_stock); ?>" required>
                                                   <small class="form-text text-muted">Enter 0 for out of stock items. Items with 0 stock will be shown as unavailable.</small>
                                               </div>
                                           </div>
                                          <div class="col-md-4">
                                              <div class="form-group">
                                                  <label for="menu_veg_nonveg" class="control-label mb-1">Food Type</label>
                                                  <select name="menu_veg_nonveg" id="menu_veg_nonveg" class="form-control">
                                                      <option value="veg" <?php echo ($menu_veg_nonveg == "veg") ? "selected" : ""; ?>>Vegetarian</option>
                                                      <option value="nonveg" <?php echo ($menu_veg_nonveg == "nonveg") ? "selected" : ""; ?>>Non-Vegetarian</option>
                                                  </select>
                                              </div>
                                          </div>
                                      </div>

                                      <div class="form-group">
                                          <label for="menu_ingredients" class="control-label mb-1">Menu Ingredients</label>
                                          <textarea id="menu_ingredients" name="menu_ingredients" class="form-control" placeholder="Enter ingredients separated by commas (e.g. Salt, Pepper, Garlic)" rows="3"><?php echo htmlspecialchars($menu_ingredients); ?></textarea>
                                          <small class="form-text text-muted">List all ingredients used in this menu item</small>
                                      </div>

                                      <div class="form-group mt-4">
                                          <button type="submit" class="btn btn-lg btn-info btn-block" name="submit1">
                                              <i class="fa fa-save mr-2"></i> Save Food Item
                                          </button>
                                      </div>
                                      <br>
                                      
                                  </form>
                              </div>
                            </div>
                        </div>
                    </div> <!-- .card -->
                </div>
            </div>
            
        </div>
        <!-- Content Area-->
<?php 
    if(isset($_POST['submit1'])){

        $ingredients = mysqli_real_escape_string($link, $_POST['menu_ingredients']);
        
        // Get stock value from form
        $stock = (int)$_POST['menu_stock'];
        
        // Check if a new image was uploaded
        if(isset($_SESSION["image_name01"]) && $_SESSION["image_name01"] != "") {
            // Copy the new image from temp directory to images directory
            copy('temp_photo/' . $_SESSION["image_name01"], 'images/' . $_SESSION["image_name01"]);
            $dst1 = "images/" . $_SESSION["image_name01"];
            
            // Update the food record with the new image
            mysqli_query($link, "UPDATE menu SET 
                menu_name = '$_POST[menu_name]', 
                menu_category = '$_POST[menu_category]', 
                menu_description = '$_POST[menu_description]', 
                menu_image = '$dst1', 
                menu_original_price = '$_POST[menu_original_price]', 
                menu_discount_price = '$_POST[menu_discount_price]', 
                menu_stock = '$stock',
                menu_veg_nonveg = '$_POST[menu_veg_nonveg]', 
                menu_ingredients = '$ingredients' 
                WHERE id = '$id'") or die(mysqli_error($link));
                
            // Clear the session variable
            unset($_SESSION["image_name01"]);
        } else {
            // Update the food record without changing the image
            mysqli_query($link, "UPDATE menu SET 
                menu_name = '$_POST[menu_name]', 
                menu_category = '$_POST[menu_category]', 
                menu_description = '$_POST[menu_description]', 
                menu_original_price = '$_POST[menu_original_price]', 
                menu_discount_price = '$_POST[menu_discount_price]', 
                menu_stock = '$stock',
                menu_veg_nonveg = '$_POST[menu_veg_nonveg]', 
                menu_ingredients = '$ingredients' 
                WHERE id = '$id'") or die(mysqli_error($link));
        }
        
        // Show success message
        ?>
        <script type="text/javascript">
            document.getElementById("error").style.display = "none";
            document.getElementById("success").style.display = "block";

            // Redirect back to display_menu.php after a short delay
            setTimeout(function(){
                window.location.href = "display_menu.php";
            }, 1500);
        </script>
        <?php
    }
?>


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

<!-- Add Croppie JS after footer to avoid conflicts -->
<script src="cropping_js/croppie.js"></script>
<script src="cropping_js/exif.js"></script>

<script>
// Wait for document to be fully loaded
jQuery(document).ready(function($){
    // Make the image clickable to trigger file upload
    $('#image1').click(function(){
        $('#upload_image').click();
    });
    
    // Initialize Croppie with improved sensitivity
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
    
    // When a file is selected, show the modal and prepare the image
    $('#upload_image').on('change', function(){
        var file = this.files[0];
        
        // Validate file type
        if (file && file.type.match('image.*')) {
            var reader = new FileReader();
            reader.onload = function(event){
                // First show the modal so DOM is ready
                $('#uploadimageModal').modal('show');
                
                // Short delay to ensure modal is fully visible before binding
                setTimeout(function() {
                    $image_crop.croppie('bind', {
                        url: event.target.result,
                        orientation: 1
                    }).then(function(){
                        console.log('Image bound successfully');
                    });
                }, 300);
            }
            reader.readAsDataURL(file);
        } else {
            AppDialog.alert('Please select a valid image file', { type: 'warning' });
            $(this).val('');
        }
    });
    
    // When crop button is clicked, process the image
    $('.crop_image').click(function(event){
        $image_crop.croppie('result', {
            type: 'canvas',
            size: 'viewport',
            format: 'png',  // Using PNG to preserve transparency
            quality: 1.0,
            backgroundColor: 'white'
        }).then(function(response){
            $.ajax({
                url: "crop_and_upload01.php",
                type: "POST",
                data: {"image": response},
                success: function(data){
                    $('#uploadimageModal').modal('hide');
                    $('#uploaded_image').html(data);
                },
                error: function(xhr, status, error) {
                    AppDialog.alert('Error uploading image. Please try again.', { type: 'error' });
                    console.error(error);
                }
            });
        });
    });
    
    // Form validation before submit
    $('form[name="form1"]').on('submit', function(e){
        // Check if an image has been uploaded
        if ($('#image1').attr('src') === 'images/camera.jpg') {
            AppDialog.alert('Please upload a food image', { type: 'warning' });
            e.preventDefault();
            return false;
        }
        return true;
    });
});

document.getElementById('menu_description').addEventListener('input', function () {
    const count = this.value.length;
    document.getElementById('charCount').textContent = `${count} / 40 characters`;
});

</script>

