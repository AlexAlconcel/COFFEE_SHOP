<?php
include 'header.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
menu_inventory_ensure_schema($link);
menu_recipe_sync_unlinked_drinks($link);

// Get filter parameters
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT * FROM menu";
$where_clauses = array();

// Add filter conditions
if (!empty($category)) {
    $category = mysqli_real_escape_string($link, $category);
    $where_clauses[] = "menu_category = '$category'";
}

if (!empty($search)) {
    $search = mysqli_real_escape_string($link, $search);
    $where_clauses[] = "(menu_name LIKE '%$search%' OR menu_description LIKE '%$search%')";
}





// Combine all WHERE clauses
if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

// Add default sorting
$query .= " ORDER BY menu_name ASC";

// Before the menu loop, check if user is logged in and get their favorites
$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$user_favorites = array();
if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $fav_res = mysqli_query($link, "SELECT menu_id FROM favorites WHERE user_id = '$user_id'");
    while ($fav_row = mysqli_fetch_array($fav_res)) {
        $user_favorites[] = $fav_row['menu_id'];
    }
}
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Menu</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Menu</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Shop Section -->
<section class="shop-section">
    <div class="auto-container">
        <!-- Success Toast Notification for Cart -->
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

        <?php if(isset($_GET['error']) && $_GET['error'] == 'unavailable'): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof AppDialog !== 'undefined') {
                AppDialog.toast('Sorry! The item you are trying to add is currently unavailable.', 'error', 4000);
                
                // Remove the error parameter from URL
                if (window.history && window.history.replaceState) {
                    var url = new URL(window.location);
                    url.searchParams.delete('error');
                    window.history.replaceState({}, document.title, url.toString());
                }
            }
        });
        </script>
        <?php endif; ?>
        
        <!-- Filter Section -->
        <div class="shop-filters">
            <form id="filter-form" action="" method="get" class="filter-form">
                <div class="row">
                    <div class="form-group col-md-4">
                        <label>Search</label>
                        <input type="text" id="search-input" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search food..." class="form-control">
                    </div>
                    
                    <div class="form-group col-md-3">
                        <label>Category</label>
                        <select id="category-select" name="category" class="form-control">
                            <option value="">All Categories</option>
                            <?php
                            $cat_res = mysqli_query($link, "SELECT * FROM menu_categories ORDER BY menu_categories ASC") or die(mysqli_error($link));
                            while ($cat_row = mysqli_fetch_array($cat_res)) {
                                $selected = ($category == $cat_row['menu_categories']) ? 'selected' : '';
                                echo "<option value='" . $cat_row['menu_categories'] . "' $selected>" . $cat_row['menu_categories'] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    

                </div>
            </form>
        </div>
        
<style>
    :root {
        --coffee-brown: #C68642;
        --coffee-brown-title: #5c4033;
    }

    /* Food names — override global red link color */
    .shop-item .lower-content h3,
    .shop-item .lower-content h3 a {
        color: var(--coffee-brown-title) !important;
    }

    .shop-item .lower-content h3 a:hover,
    .shop-item .lower-content h3 a:focus {
        color: var(--coffee-brown) !important;
    }

    /* Animations */
    @keyframes popup {
        0% {
            opacity: 0;
            transform: scale(0.85);
        }
        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes fadeInUp {
        0% {
            opacity: 0;
            transform: translateY(15px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Enhanced button styling with deeper shadow and pop-up effect */
    .theme-btn.btn-style-one1,
    button[name="place_order"].theme-btn {
        background-color: #C68642 !important;
        color: #fff !important;
        border: 2px solid #C68642;
        padding: 10px 25px;
        border-radius: 5px;
        font-weight: 600;
        transition: all 0.4s ease, transform 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 6px 14px rgba(198, 134, 66, 0.35);
    }

    .theme-btn.btn-style-one1.btn-sm {
        padding: 5px 15px;
        font-size: 12px;
    }

    /* Hover effect with pop-up and glowing shadow */
    a.theme-btn.btn-style-one1.btn-sm:hover,
    a.theme-btn.btn-style-one1:hover,
    button[name="place_order"].theme-btn:hover,
    button[name="addToCartBtn"].theme-btn.btn-style-one1:hover {
        background-color: #fff !important;
        color: #C68642 !important;
        border-color: #C68642;
        box-shadow: 0 10px 22px rgba(168, 111, 53, 0.45);
        transform: scale(1.06) translateY(-3px);
    }

    /* Card styling with more shadow and animation */
    .shop-item .inner-box {
        background: white;
        overflow: hidden;
        height: 450px;
        display: flex;
        flex-direction: column;
        box-shadow: 
            0 10px 20px rgba(0, 0, 0, 0.12),
            0 6px 6px rgba(0, 0, 0, 0.1),
            0 0 10px rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        transition: all 0.4s ease;
        margin-bottom: 20px;
        transform: scale(1);
        animation: popup 0.5s ease-out;
    }

    .shop-item .inner-box:hover {
        transform: scale(1.05) translateY(-6px);
        box-shadow: 
            0 20px 40px rgba(0, 0, 0, 0.25),
            0 10px 15px rgba(0, 0, 0, 0.15),
            0 0 20px rgba(0, 0, 0, 0.1);
    }

    .shop-item .image {
        position: relative;
        height: 250px;
        overflow: hidden;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }

    .shop-item .image img {
        height: 100%;
        width: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .shop-item .inner-box:hover .image img {
        transform: scale(1.1);
    }

    .shop-item .lower-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 10px;
        animation: fadeInUp 0.6s ease forwards;
    }

    .shop-item .lower-content h3 {
        margin-bottom: 3px;
        max-height: 2.6em;
        line-height: 1.3em;
        overflow: hidden;
        font-weight: 600;
    }

    .shop-item .lower-content .category {
        font-size: 0.85em;
        color: #666;
        margin-bottom: 3px;
        height: 1.3em;
        line-height: 1.3em;
        overflow: hidden;
    }

    .shop-item .lower-content .text {
        font-size: 0.9em;
        max-height: 2.6em;
        line-height: 1.3em;
        overflow: hidden;
        margin-bottom: 3px;
        color: #444;
    }

    .shop-item .lower-content .price {
        margin-bottom: 10px;
        font-size: 1.0em;
        font-weight: bold;
        color: #000;
    }

    .shop-item .price del {
        margin-right: 5px;
        color: #999;
        font-weight: normal;
    }

    .shop-item .stock-info {
        margin-bottom: 3px;
        line-height: 1;
        color: #888;
        font-size: 0.85em;
    }
</style>



        <div id="food-items-container" class="row clearfix">
            <?php
            $res = mysqli_query($link, $query) or die(mysqli_error($link));
            $count = mysqli_num_rows($res);
            
            if ($count == 0) {
                echo '<div class="col-12 text-center"><h3>No food items found.</h3></div>';
            }
            
            while ($row = mysqli_fetch_array($res)) {
                $discount = false;
                if ($row["menu_discount_price"] < $row["menu_original_price"] && $row["menu_discount_price"] > 0) {
                    $discount = true;
                }
                $item_status = menu_get_display_status($link, $row['id']);
                $item_available = ($item_status === 'available');
            ?>
            <div class="shop-item col-lg-4 col-md-6 col-sm-12">
                <div class="inner-box" style="box-shadow: 0 4px 8px rgba(0,0,0,0.1); border-radius: 8px; transition: all 0.3s ease; margin-bottom: 20px; height: 450px; display: flex; flex-direction: column;" onmouseover="this.style.boxShadow='0 8px 16px rgba(0,0,0,0.2)'" onmouseout="this.style.boxShadow='0 4px 8px rgba(0,0,0,0.1)'">
                    <div class="image" style="position:relative; height: 250px;">
                        <a href="coffee.php?id=<?php echo $row['id']; ?>">
                            <img src="<?php echo "../admin/" . $row['menu_image']; ?>" alt="" style="height:250px;width:100%;object-fit:cover;"/>
                        </a>
                        <?php if ($item_status !== 'available') {
                            $badge_bg = $item_status === 'out_of_stock' ? '#dc3545' : '#3B2A1A';
                        ?>
                        <div class="unavailable" style="position:absolute;top:10px;right:10px;background:<?php echo $badge_bg; ?>;color:white;padding:3px 10px;border-radius:3px;font-weight:bold;z-index:10;font-size:12px;"><?php echo htmlspecialchars(menu_status_label($item_status)); ?></div>
                        <?php } ?>
                    

                    </div>
                    <div class="lower-content">
                        <h3><a href="coffee.php?id=<?php echo $row['id']; ?>"><?php echo $row['menu_name']; ?></a></h3>
                        <div class="category"><?php echo $row['menu_category']; ?></div>
                        <div class="text"><?php echo substr($row['menu_description'], 0, 60) . '...'; ?></div>

                            <div class="price">
                                <?php if ($row['menu_discount_price'] > 0 && $row['menu_discount_price'] < $row['menu_original_price']): ?>
                                    <del>₱<?php echo number_format($row['menu_original_price'], 2); ?></del> ₱<?php echo number_format($row['menu_discount_price'], 2); ?>
                                <?php else: ?>
                                    ₱<?php echo number_format($row['menu_original_price'], 2); ?>
                                <?php endif; ?>
                            </div>

                            <div class="stock-info" style="display:flex;align-items:center;justify-content:space-between;margin-top:5px;">
                            <div>
                                <?php if ($item_status === 'available') { ?>
                                    <span style="color:#28a745;font-weight:bold;">AVAILABLE</span>
                                <?php } ?>
                            </div>
                            <div>
                                <?php if ($is_logged_in) { ?>
                                    <a href="toggle_favorite.php?menu_id=<?php echo $row['id']; ?>" class="favorite-btn"
                                       title="<?php echo in_array($row['id'], $user_favorites) ? 'Remove from Favorites' : 'Add to Favorites'; ?>">
                                        <i class="<?php echo in_array($row['id'], $user_favorites) ? 'fas' : 'far'; ?> fa-heart"
                                           style="font-size:18px; <?php echo in_array($row['id'], $user_favorites) ? 'color:#C68642;' : 'color:#999;'; ?>"></i>
                                    </a>
                                <?php } else { ?>
                                    <a href="login.php" class="favorite-btn" title="Login to add to Favorites">
                                        <i class="far fa-heart" style="font-size:18px; color:#999;"></i>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                        <?php if ($item_available) { ?>
                        <div class="mt-2 text-center">
                            <a href="coffee.php?id=<?php echo $row['id']; ?>" class="theme-btn btn-style-one1 btn-sm">Order Now</a>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</section>
<!-- End Shop Section -->

<!-- CSS Animations -->
<style>
@keyframes fadeInRight {
    from {
        opacity: 0;
        transform: translateX(50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes fadeOutRight {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(50px);
    }
}

@keyframes fadeIn {
    from { 
        opacity: 0;
        transform: translateY(20px);
    }
    to { 
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}
body {
    background-color:rgb(241, 241, 241);
}

.fade-in {
    animation: fadeIn 0.5s cubic-bezier(0.26, 0.53, 0.74, 1.48);
}

.pulse {
    animation: pulse 0.5s;
}

.shop-item {
    transition: all 0.4s ease;
    opacity: 0;
    transform: translateY(20px);
}

.shop-item.animated {
    opacity: 1;
    transform: translateY(0);
}

#food-items-container {
    min-height: 300px;
    position: relative;
}

.loading-container {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
}

.loading-spinner {
    border: 5px solid #f3f3f3;
    border-top: 5px solid #C68642;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<!-- Real-time Filtering Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded');
    
    // Auto-submit filter form when any filter changes
    document.getElementById('category-select').addEventListener('change', function() {
        document.getElementById('filter-form').submit();
    });
    
    

    
    // Add debounce for search input to avoid too many requests
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            document.getElementById('filter-form').submit();
        }, 500); // Wait 500ms after user stops typing
    });
    

    
    // Set timeout to hide success message
    setTimeout(function() {
        var alertElement = document.getElementById('cart-success-alert');
        if (alertElement) {
            alertElement.style.display = 'none';
        }
    }, 5000);
    
    // Animate initial items with staggered delay
    animateItems();
    
    // Function to animate items with staggered delay
    function animateItems() {
        var items = document.getElementsByClassName('shop-item');
        for (var i = 0; i < items.length; i++) {
            (function(index) {
                setTimeout(function() {
                    items[index].classList.add('animated');
                }, 100 * index);
            })(i);
        }
    }
    
    // Function to update URL with current filter parameters
    function updateURL() {
        console.log('updateURL function called');
        var search = document.getElementById('search-input').value;
        var category = document.getElementById('category-select').value;
        var sort = document.getElementById('sort-select').value;
        
        console.log('Filters:', {
            search: search,
            category: category,
            sort: sort
        });
        
        var newURL = window.location.protocol + "//" + window.location.host + window.location.pathname + 
                    '?search=' + encodeURIComponent(search) + 
                    '&category=' + encodeURIComponent(category) + 
                    '&sort=' + encodeURIComponent(sort);
        
        // Use history.pushState to change URL without reloading page
        window.history.pushState({path: newURL}, '', newURL);
        
        // Make AJAX request to get filtered results
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'filter_foods.php?search=' + encodeURIComponent(search) + 
                '&category=' + encodeURIComponent(category) + 
                '&sort=' + encodeURIComponent(sort), true);
        
        // Before sending the request - show loading spinner
        document.getElementById('food-items-container').innerHTML = '<div class="loading-container"><div class="loading-spinner"></div><h3>Finding the perfect dishes for you...</h3></div>';
        
        xhr.onload = function() {
            if (this.status >= 200 && this.status < 300) {
                console.log('AJAX request successful');
                
                // Replace container content with new filtered items
                document.getElementById('food-items-container').innerHTML = this.responseText;
                
                // Animate items with staggered delay
                animateItems();
                
                // Add pulse animation to the container
                var container = document.getElementById('food-items-container');
                container.classList.add('pulse');
                setTimeout(function() {
                    container.classList.remove('pulse');
                }, 500);
            } else {
                console.error('AJAX request failed with status:', this.status);
                document.getElementById('food-items-container').innerHTML = '<div class="col-12 text-center"><h3>Error loading items. Please try again.</h3></div>';
            }
        };
        
        xhr.onerror = function() {
            console.error('AJAX request failed');
            document.getElementById('food-items-container').innerHTML = '<div class="col-12 text-center"><h3>Error loading items. Please try again.</h3></div>';
        };
        
        xhr.send();
    }
    
    // Debounce function to prevent too many requests
    function debounce(func, wait) {
        var timeout;
        return function() {
            var context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                func.apply(context, args);
            }, wait);
        };
    }
    
    // Add event listeners to all form fields with debouncing
    document.getElementById('search-input').addEventListener('input', debounce(function() {
        updateURL();
    }, 300));
    
    document.getElementById('category-select').addEventListener('change', function() {
        console.log('Category changed to:', this.value);
        updateURL();
    });
    
    
    document.getElementById('sort-select').addEventListener('change', function() {
        console.log('Sort changed to:', this.value);
        updateURL();
    });
    
    console.log('All event listeners attached');
});
</script>

<?php include 'footer.php'; ?> 
