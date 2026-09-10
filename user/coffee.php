<?php
include 'header.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
menu_inventory_ensure_schema($link);
menu_recipe_sync_unlinked_drinks($link);

// Check if food id is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: menu.php");
    exit();
}

$id = mysqli_real_escape_string($link, $_GET['id']);

// Get food details - removed the food_availability = 'yes' condition to allow checking availability
$res = mysqli_query($link, "SELECT * FROM menu WHERE id = '$id'") or die(mysqli_error($link));

// Check if food exists
if (mysqli_num_rows($res) == 0) {
    header("Location: menu.php");
    exit();
}

$row = mysqli_fetch_array($res);

$uses_sizes = menu_item_uses_sizes($link, $row['id']);
$menu_sizes = $uses_sizes ? menu_get_sizes($link, $row['id']) : [];
$food_status = menu_get_display_status($link, $row['id']);
$food_available = ($food_status === 'available');
$default_size = null;
if ($uses_sizes) {
    foreach ($menu_sizes as $sz) {
        if (!empty($sz['available'])) {
            $default_size = $sz;
            break;
        }
    }
    if (!$default_size && !empty($menu_sizes)) {
        $default_size = $menu_sizes[0];
    }
}
$piece_price = menu_get_item_unit_price($link, $row['id']);
$piece_orig = (float) $row['menu_original_price'];

// Check if this food has a discount
$discount = false;
if ($row["menu_discount_price"] < $row["menu_original_price"] && $row["menu_discount_price"] > 0) {
    $discount = true;
}

// Get foods from the same category that are in stock
$category = $row['menu_category'];
$similar_foods = mysqli_query($link, "SELECT * FROM menu WHERE menu_category = '$category' AND id != '$id' ORDER BY RAND() LIMIT 6") or die(mysqli_error($link));

// Get food reviews
$reviews_query = "SELECT r.*, u.name as reviewer_name 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.menu_id = $id 
                ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($link, $reviews_query);

// Calculate average rating
$avg_rating_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
                    FROM reviews 
                    WHERE menu_id = $id";
$avg_rating_result = mysqli_query($link, $avg_rating_query);
$rating_data = mysqli_fetch_assoc($avg_rating_result);
$avg_rating = round($rating_data['avg_rating'], 1);
$total_reviews = $rating_data['total_reviews'];
?>

<!-- Success Toast Notification -->
<?php if(isset($_GET['cart_success']) && $_GET['cart_success'] == '1'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof AppDialog !== 'undefined') {
        var itemName = '<?php echo isset($_GET['item']) ? addslashes(htmlspecialchars($_GET['item'])) : 'Item'; ?>';
        AppDialog.toast('Item added to cart: ' + itemName, 'success', 4000);
        
        // Update cart count in header
        var cartBadge = document.querySelector('.total-cart');
        if (cartBadge) {
            var currentCount = parseInt(cartBadge.textContent) || 0;
            cartBadge.textContent = currentCount + 1;
        }
        
        // Remove the query parameters from URL without reloading
        if (window.history && window.history.replaceState) {
            var url = new URL(window.location);
            url.searchParams.delete('cart_success');
            url.searchParams.delete('item');
            window.history.replaceState({}, document.title, url.toString());
        }
    }
});
</script>
<?php endif; ?>

<!-- Favorite Toast Notification -->
<?php if(isset($_GET['favorite_action'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof AppDialog !== 'undefined') {
        var itemName = '<?php echo isset($_GET['item']) ? addslashes(htmlspecialchars($_GET['item'])) : 'Item'; ?>';
        var action = '<?php echo $_GET['favorite_action']; ?>';
        
        if (action === 'added') {
            AppDialog.toast('Item added to favorites: ' + itemName, 'success', 4000);
        } else if (action === 'removed') {
            AppDialog.toast('Item removed from favorites: ' + itemName, 'info', 4000);
        }
        
        // Remove the query parameters from URL without reloading
        if (window.history && window.history.replaceState) {
            var url = new URL(window.location);
            url.searchParams.delete('favorite_action');
            url.searchParams.delete('item');
            window.history.replaceState({}, document.title, url.toString());
        }
    }
});
</script>
<?php endif; ?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1><?php echo $row['menu_name']; ?></h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li><a href="menu.php">Menu</a></li>
            <li><?php echo $row['menu_name']; ?></li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!--Shop Single Section-->
<section class="shop-single-section">
    <div class="auto-container">
        <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger mb-4">
            <?php echo $_GET['error'] === 'out_of_stock'
                ? 'This item is out of stock for the selected size/quantity.'
                : 'This item is unavailable (missing ingredients or not configured).'; ?>
        </div>
        <?php endif; ?>
        <div class="shop-single">
            <div class="food-details-card">
            <div class="product-details">
                <!--Basic Details-->
                <div class="basic-details">
                    <div class="row clearfix">
                        <div class="image-column col-lg-6 col-md-12 col-sm-12">
                            <figure class="image-box">
                                <img src="<?php echo "../admin/" . $row['menu_image']; ?>" alt="<?php echo $row['menu_name']; ?>">
                                <?php if ($food_status !== 'available') {
                                    $img_badge_bg = $food_status === 'out_of_stock' ? '#dc3545' : '#3B2A1A';
                                ?>
                                <div class="in-stock" style="position:absolute;top:10px;right:10px;background:<?php echo $img_badge_bg; ?>;color:white;padding:5px 15px;border-radius:3px;font-weight:bold;font-size:14px;">
                                    <?php echo htmlspecialchars(strtoupper(menu_status_label($food_status))); ?>
                                </div>
                                <?php } ?>
                            </figure>
                        </div>
                        <div class="info-column col-lg-6 col-md-12 col-sm-12">
                            <div class="inner-column">
                                <h2><?php echo $row['menu_name']; ?></h2>
                                <div class="text"><?php echo $row['menu_description']; ?></div>
                                
                                <div class="price" id="productPriceDisplay">
                                    <?php
                                    $display_price = $uses_sizes && $default_size ? $default_size['price'] : $piece_price;
                                    $display_orig = $uses_sizes && $default_size ? $default_size['original_price'] : $piece_orig;
                                    if ($display_orig > $display_price && $display_price > 0) { ?>
                                        <del id="productPriceOrig">₱<?php echo number_format($display_orig, 2); ?></del>
                                        <span id="productPriceDisc"> ₱<?php echo number_format($display_price, 2); ?></span>
                                    <?php } else { ?>
                                        <span id="productPriceSingle">₱<?php echo number_format($display_price, 2); ?></span>
                                    <?php } ?>
                                    <div class="text-muted small mt-1" id="productLineTotal">Total: ₱<?php echo number_format($display_price, 2); ?></div>
                                </div>
                                
                                <div class="category">Category: <span><?php echo $row['menu_category']; ?></span></div>
                                
                                
                                <?php if (!$food_available) { ?>
                                <div class="alert alert-danger mt-3">
                                    <strong>This item is currently <?php echo htmlspecialchars(strtolower(menu_status_label($food_status))); ?>.</strong>
                                    Please check back later or choose another item from our menu.
                                </div>
                                <?php } else { ?>
                                <form action="add_to_cart.php" method="get" class="cart-form" id="addToCartForm"
                                    data-uses-sizes="<?php echo $uses_sizes ? '1' : '0'; ?>"
                                    data-unit-price="<?php echo $piece_price; ?>"
                                    data-unit-original="<?php echo $piece_orig; ?>">
                                    <?php if ($uses_sizes): ?>
                                    <div class="form-group">
                                        <label class="d-block">Size:</label>
                                        <div class="size-options">
                                            <?php
                                            $checked_set = false;
                                            foreach ($menu_sizes as $sz):
                                                $checked = (!$checked_set && $sz['available']) ? 'checked' : '';
                                                if ($checked) { $checked_set = true; }
                                            ?>
                                            <label class="size-radio-label <?php echo $sz['available'] ? '' : 'text-muted'; ?>" style="display:block;margin-bottom:8px;cursor:<?php echo $sz['available'] ? 'pointer' : 'not-allowed'; ?>;">
                                                <input type="radio" name="serving_size" class="serving-size-radio" value="<?php echo htmlspecialchars($sz['size']); ?>"
                                                    data-price="<?php echo $sz['price']; ?>"
                                                    data-original="<?php echo $sz['original_price']; ?>"
                                                    <?php echo $checked; ?> <?php echo $sz['available'] ? '' : 'disabled'; ?>>
                                                <?php echo htmlspecialchars($sz['label']); ?> — ₱<?php echo number_format($sz['price'], 2); ?>
                                                <?php
                                                if (empty($sz['available'])) {
                                                    $sz_label = isset($sz['status']) ? menu_status_label($sz['status']) : 'Unavailable';
                                                    echo ' <em>(' . htmlspecialchars($sz_label) . ')</em>';
                                                }
                                                ?>
                                            </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <input type="hidden" name="serving_size" value="medium">
                                    <p class="text-muted small mb-3">Sold per piece — ₱<?php echo number_format($piece_price, 2); ?> each</p>
                                    <?php endif; ?>
                                    <div class="form-group">
                                        <label>Quantity:</label>
                                        <div class="quantity-box">
                                            <div class="item-quantity">
                                                <input type="number" name="quantity" id="quantity" value="1" min="1" max="99">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <button type="submit" class="theme-btn btn-style-one1"><span class="txt">Add to Cart</span></button>
                                    </div>
                                </form>
                                <style>
                                    body {
                                        background-color: rgba(241, 241, 241, 0.8);
                                    }

                                    .food-details-card {
                                        background: #fff;
                                        padding: 30px;
                                        border-radius: 8px;
                                        box-shadow: 0 5px 15px rgba(0,0,0,0.08); /* Softer shadow */
                                        margin-bottom: 40px;
                                    }
                                    /* Consistent button styling for cart and checkout pages */
                                    .theme-btn.btn-style-one1,
                                    button[name="addToCartBtn"].theme-btn.btn-style-one1 {
                                        background-color: #C68642;
                                        color: #fff;
                                        border: 2px solid #C68642;
                                        padding: 10px 25px; /* Default for general buttons */
                                        border-radius: 5px;
                                        font-weight: 600;
                                        transition: all 0.3s ease;
                                        text-transform: uppercase;
                                        letter-spacing: 0.5px;
                                    }

                                    .theme-btn.btn-style-one1:hover,
                                    button[name="addToCartBtn"].theme-btn.btn-style-one1:hover {
                                        background-color: #fff !important;
                                        color: #C68642 !important;
                                        border-color: #C68642;
                                        box-shadow: 0 5px 15px rgba(233, 30, 99, 0.2);
                                        transform: translateY(-2px);
                                    }

                                    /* Food item card styling from menu.php */
                                    .shop-item .inner-box {
                                        background: white;
                                        overflow: hidden;
                                        height: 450px; 
                                        display: flex;
                                        flex-direction: column;
                                        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                                        border-radius: 8px;
                                        transition: all 0.3s ease;
                                        margin-bottom: 20px; 
                                    }

                                    .shop-item .inner-box:hover {
                                        transform: translateY(-5px);
                                        box-shadow: 0 8px 16px rgba(0,0,0,0.2);
                                    }
                                    
                                    .shop-item .image {
                                        position: relative;
                                        height: 250px; 
                                    }
                                    .shop-item .image img {
                                        height: 100%; 
                                        width: 100%;
                                        object-fit: cover;
                                    }

                                    .shop-item .lower-content {
                                        flex: 1;
                                        display: flex;
                                        flex-direction: column;
                                        padding: 10px; 
                                    }

                                    .shop-item .lower-content h3 {
                                        margin-bottom: 3px;
                                        height: auto; 
                                        max-height: 2.6em; /* Approx 2 lines */
                                        line-height: 1.3em;
                                        overflow: hidden;
                                    }

                                    .shop-item .lower-content .category {
                                        font-size: 0.85em;
                                        color: #666;
                                        margin-bottom: 3px;
                                        height: 1.3em; /* Approx 1 line */
                                        line-height: 1.3em;
                                        overflow: hidden;
                                    }

                                    .shop-item .lower-content .text { /* Description */
                                        font-size: 0.9em;
                                        height: auto; 
                                        max-height: 2.6em; /* Approx 2 lines for 40 chars */
                                        line-height: 1.3em;
                                        overflow: hidden;
                                        margin-bottom: 3px; 
                                    }

                                    .shop-item .lower-content .price {
                                        margin-bottom: 5px; 
                                    }
                                    .price del {
                                        margin-right: 5px; 
                                    }

                                    .shop-item .stock-info {
                                        margin-bottom: 3px; 
                                        line-height: 1; 
                                        display:flex; 
                                        align-items:center; 
                                        justify-content:space-between; 
                                        margin-top:5px; 
                                    }

                                    /* Rule to align button at the bottom */
                                    .shop-item .lower-content > .text-center {
                                        margin-top: auto;
                                        padding-top: 10px; 
                                    }
                                    /* End of Food item card styling */

                                    /* Original Add to Cart button style for this page - ensure it's distinct if needed */
                                    /* Consistent button styling for cart and checkout pages */
                                    .theme-btn.btn-style-one2,
                                    button[name="addToCartBtn"].theme-btn {
                                        background-color: #C68642;
                                        color: #fff;
                                        border: 2px solid #C68642;
                                        padding: 10px 25px;
                                        border-radius: 5px;
                                        font-weight: 600;
                                        transition: all 0.3s ease;
                                        text-transform: uppercase;
                                        letter-spacing: 0.5px;
                                    }

                                    .theme-btn.btn-style-one2:hover,
                                    button[name="addToCartBtn"].theme-btn.btn-style-one2:hover {
                                        background-color: #fff !important;
                                        color: #C68642 !important;
                                        border-color: #C68642 !important;
                                        box-shadow: 0 5px 15px rgba(233, 30, 99, 0.2);
                                        transform: translateY(-2px);
                                    }
                                    </style>
                                
                                <script>
                                document.getElementById('addToCartForm').addEventListener('submit', function(e) {
                                    var quantity = parseInt(document.getElementById('quantity').value);
                                    var stock = parseInt(document.getElementById('available_stock').value);
                                    
                                    if (stock <= 2 && quantity > stock) {
                                        e.preventDefault();
                                        AppDialog.toast('This food item is low in stock. Only ' + stock + ' available.', 'warning');
                                        document.getElementById('quantity').value = stock;
                                    }
                                });
                                
                                document.getElementById('quantity').addEventListener('change', function() {
                                    var quantity = parseInt(this.value);
                                    var stock = parseInt(document.getElementById('available_stock').value);
                                    
                                    if (quantity > stock) {
                                        this.value = stock;
                                        if (stock <= 2) {
                                            AppDialog.toast('This food item is low in stock. Only ' + stock + ' available.', 'warning');
                                        }
                                    }
                                });
                                </script>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                <!--Basic Details-->
            </div>
            </div> <!-- Closing food-details-card -->
        </div>
        
        <!-- Related Products -->
        <div class="related-products">
            <h2>Similar Foods</h2>
            <div class="row clearfix">
                <?php
                while ($similar_row = mysqli_fetch_array($similar_foods)) {
                    $similar_discount = false;
                    if ($similar_row["menu_discount_price"] < $similar_row["menu_original_price"] && $similar_row["menu_discount_price"] > 0) {
                        $similar_discount = true;
                    }
                ?>
                <div class="shop-item col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="image">
                            <a href="coffee.php?id=<?php echo $similar_row['id']; ?>">
                                <img src="<?php echo "../admin/" . $similar_row['menu_image']; ?>" alt="" style="height:250px;object-fit:cover;"/>
                            </a>
                            <?php if ($similar_discount) { ?>
                            <?php } ?>  
                        </div>
                        <div class="lower-content">
                            <h3><a href="coffee.php?id=<?php echo $similar_row['id']; ?>"><?php echo $similar_row['menu_name']; ?></a></h3>
                            <div class="text"><?php echo substr($similar_row['menu_description'], 0, 60) . '...'; ?></div>
                            <div class="price">
                                <?php if ($similar_discount) { ?>
                                    <del>₱<?php echo number_format($similar_row['menu_original_price'], 2); ?></del> ₱<?php echo number_format($similar_row['menu_discount_price'], 2); ?>
                                <?php } else { ?>
                                    ₱<?php echo number_format($similar_row['menu_original_price'], 2); ?>
                                <?php } ?>
                                <div class="stock-info" style="display:flex;align-items:center;justify-content:space-between;margin-top:5px;">
                            <div>
                                <?php if ($row['menu_stock'] <= 0) { ?>
                                    <span style="color:#3B2A1A;font-weight:bold;">UNAVAILABLE</span>
                                <?php } else if ($row['menu_stock'] <= 5) { ?>
                                    <span style="color:#C68642;font-weight:bold;">LOW STOCK: <?php echo $row['menu_stock']; ?></span>
                                <?php } else { ?>
                                    <span style="color:#28a745;font-weight:bold;">IN STOCK</span>
                                <?php } ?>
                            </div>
                                
                            </div>
                                <div class="mt-2 text-center">
                                    <a href="coffee.php?id=<?php echo $similar_row['id']; ?>" class="theme-btn btn-style-one2 btn-sm" style="background:#C68642;color:white;font-size:12px;padding:5px 15px;">Order Now</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>  
            </div>
        </div>
        <!-- End Related Products -->

        <!-- Reviews Section -->
        <div class="reviews-section mt-5">
            <h2>Customer Reviews</h2>
            <div class="row">
                <div class="col-md-4">
                    <div class="overall-rating text-center p-4 border">
                        <h3>Overall Rating</h3>
                        <div class="rating-big mb-3">
                            <span class="display-4"><?php echo $avg_rating; ?></span>
                            <div class="text-warning">
                                <?php 
                                $full_stars = floor($avg_rating);
                                $half_star = $avg_rating - $full_stars >= 0.5;
                                
                                for($i = 1; $i <= 5; $i++) {
                                    if($i <= $full_stars) {
                                        echo '<i class="fas fa-star fa-2x"></i>';
                                    } elseif($i == $full_stars + 1 && $half_star) {
                                        echo '<i class="fas fa-star-half-alt fa-2x"></i>';
                                    } else {
                                        echo '<i class="far fa-star fa-2x"></i>';
                                    }
                                }
                                ?>
                            </div>
                            <p class="text-muted mt-2">Based on <?php echo $total_reviews; ?> reviews</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <?php if(mysqli_num_rows($reviews_result) > 0): ?>
                        <?php while($review = mysqli_fetch_assoc($reviews_result)): ?>
                            <div class="review-item border p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($review['reviewer_name']); ?></h5>
                                        <div class="text-warning">
                                            <?php 
                                            for($i = 1; $i <= 5; $i++) {
                                                if($i <= $review['rating']) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo date('F d, Y', strtotime($review['created_at'])); ?></small>
                                </div>
                                <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No reviews yet for this item.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- End Reviews Section -->
    </div>
</section>
<!--End Shop Single Section-->

<script>
(function() {
    function formatMoney(n) {
        return '₱' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
    function updateProductPrice() {
        var form = document.getElementById('addToCartForm');
        var usesSizes = form && form.getAttribute('data-uses-sizes') === '1';
        var qty = parseInt(document.getElementById('quantity').value, 10) || 1;
        var price, orig;
        if (usesSizes) {
            var radio = document.querySelector('.serving-size-radio:checked');
            if (!radio) return;
            price = parseFloat(radio.getAttribute('data-price')) || 0;
            orig = parseFloat(radio.getAttribute('data-original')) || 0;
        } else {
            price = parseFloat(form.getAttribute('data-unit-price')) || 0;
            orig = parseFloat(form.getAttribute('data-unit-original')) || 0;
        }
        var lineTotal = price * qty;
        var origEl = document.getElementById('productPriceOrig');
        var discEl = document.getElementById('productPriceDisc');
        var singleEl = document.getElementById('productPriceSingle');
        var totalEl = document.getElementById('productLineTotal');
        if (orig > price && price > 0) {
            if (origEl) { origEl.style.display = ''; origEl.textContent = formatMoney(orig); }
            if (discEl) { discEl.style.display = ''; discEl.textContent = ' ' + formatMoney(price); }
            if (singleEl) singleEl.style.display = 'none';
        } else {
            if (singleEl) {
                singleEl.style.display = '';
                singleEl.textContent = formatMoney(price);
            }
            if (origEl) origEl.style.display = 'none';
            if (discEl) discEl.style.display = 'none';
        }
        if (totalEl) totalEl.textContent = 'Total: ' + formatMoney(lineTotal);
    }
    var sizeRadios = document.querySelectorAll('.serving-size-radio');
    if (sizeRadios.length) {
        sizeRadios.forEach(function(r) {
            r.addEventListener('change', updateProductPrice);
        });
    }
    var qtyInput = document.getElementById('quantity');
    if (qtyInput) {
        qtyInput.addEventListener('input', updateProductPrice);
        qtyInput.addEventListener('change', updateProductPrice);
    }
    updateProductPrice();
})();
</script>

<?php include 'footer.php'; ?> 
