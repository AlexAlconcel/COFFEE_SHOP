<?php
include 'header.php';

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

// Check if food is available based on stock quantity
$food_available = ($row["menu_stock"] > 0);

// Check if this food has a discount
$discount = false;
if ($row["menu_discount_price"] < $row["menu_original_price"] && $row["menu_discount_price"] > 0) {
    $discount = true;
}

// Get foods from the same category that are in stock
$category = $row['menu_category'];
$similar_foods = mysqli_query($link, "SELECT * FROM menu WHERE menu_category = '$category' AND id != '$id' AND menu_stock > 0 ORDER BY RAND() LIMIT 3") or die(mysqli_error($link));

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
        <div class="shop-single">
            <div class="food-details-card">
            <div class="product-details">
                <!--Basic Details-->
                <div class="basic-details">
                    <div class="row clearfix">
                        <div class="image-column col-lg-6 col-md-12 col-sm-12">
                            <figure class="image-box">
                                <img src="<?php echo "../admin/" . $row['menu_image']; ?>" alt="<?php echo $row['menu_name']; ?>">
                                <?php if (!$food_available) { ?>
                                <div class="unavailable" style="position:absolute;top:10px;right:10px;background:#c30010;color:white;padding:5px 15px;border-radius:3px;font-weight:bold;font-size:16px;">UNAVAILABLE</div>
                                <?php } else if ($row['menu_stock'] <= 5) { ?>
                                <div class="low-stock" style="position:absolute;top:10px;right:10px;background:#ff9800;color:white;padding:5px 15px;border-radius:3px;font-weight:bold;">LOW STOCK: <?php echo $row['menu_stock']; ?></div>
                                <?php } else { ?>
                                <div class="in-stock" style="position:absolute;top:10px;right:10px;background:#28a745;color:white;padding:5px 15px;border-radius:3px;font-weight:bold;">Available</div>
                                <?php } ?>
                            </figure>
                        </div>
                        <div class="info-column col-lg-6 col-md-12 col-sm-12">
                            <div class="inner-column">
                                <h2><?php echo $row['menu_name']; ?></h2>
                                <div class="text"><?php echo $row['menu_description']; ?></div>
                                
                                <div class="price">
                                    <?php if ($discount) { ?>
                                        <del>₱<?php echo number_format($row['menu_original_price'], 2); ?></del> ₱<?php echo number_format($row['menu_discount_price'], 2); ?>
                                    <?php } else { ?>
                                        ₱<?php echo number_format($row['menu_original_price'], 2); ?>
                                    <?php } ?>
                                </div>
                                
                                <div class="category">Category: <span><?php echo $row['menu_category']; ?></span></div>
                                
                                
                                <?php if (!$food_available) { ?>
                                <div class="alert alert-danger mt-3">
                                    <strong>This item is currently unavailable.</strong> Please check back later or choose another item from our menu.
                                </div>
                                <?php } else { ?>
                                <form action="add_to_cart.php" method="get" class="cart-form" id="addToCartForm">
                                    <div class="form-group">
                                        <label>Quantity:</label>
                                        <div class="quantity-box">
                                            <div class="item-quantity">
                                                <input type="number" name="quantity" id="quantity" value="1" min="1" max="<?php echo $row['menu_stock']; ?>">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <input type="hidden" id="available_stock" value="<?php echo $row['menu_stock']; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <button type="submit" class="theme-btn btn-style-one1" id="image.png"><span class="txt">Add to Cart</span></button>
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
                                        background-color: #e91e63;
                                        color: #fff;
                                        border: 2px solid #e91e63;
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
                                        color: #e91e63 !important;
                                        border-color: #e91e63;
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
                                        background-color: #e91e63;
                                        color: #fff;
                                        border: 2px solid #e91e63;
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
                                        color: #e91e63 !important;
                                        border-color: #e91e63 !important;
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
                                        alert('This food item is low in stock. Only ' + stock + ' available.');
                                        document.getElementById('quantity').value = stock;
                                    }
                                });
                                
                                document.getElementById('quantity').addEventListener('change', function() {
                                    var quantity = parseInt(this.value);
                                    var stock = parseInt(document.getElementById('available_stock').value);
                                    
                                    if (quantity > stock) {
                                        this.value = stock;
                                        if (stock <= 2) {
                                            alert('This food item is low in stock. Only ' + stock + ' available.');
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
                                    <span style="color:#c30010;font-weight:bold;">UNAVAILABLE</span>
                                <?php } else if ($row['menu_stock'] <= 5) { ?>
                                    <span style="color:#ff9800;font-weight:bold;">LOW STOCK: <?php echo $row['menu_stock']; ?></span>
                                <?php } else { ?>
                                    <span style="color:#28a745;font-weight:bold;">IN STOCK</span>
                                <?php } ?>
                            </div>
                                
                            </div>
                                <div class="mt-2 text-center">
                                    <a href="coffee.php?id=<?php echo $similar_row['id']; ?>" class="theme-btn btn-style-one2 btn-sm" style="background:#e91e63;color:white;font-size:12px;padding:5px 15px;">Order Now</a>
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

<?php include 'footer.php'; ?> 