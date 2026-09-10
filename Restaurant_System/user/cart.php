<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Turn off output buffering to ensure errors are shown
if (ob_get_level()) ob_end_clean();
ob_start();

// Set a time limit for script execution
set_time_limit(30);

// Include header first to establish database connection
include 'header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Set alert message in session
    $_SESSION['alert_message'] = "Please log in first to view your cart.";
    $_SESSION['alert_type'] = "warning";
    
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Simplified cart update process
if (isset($_POST['update_cart'])) {
    $updated_count = 0;
    
    foreach ($_POST['quantity'] as $item_id => $quantity) {
        $item_id = mysqli_real_escape_string($link, $item_id);
        $quantity = (int)$quantity;
        
        if ($quantity < 1) {
            $quantity = 1;
        } else if ($quantity > 10) {
            $quantity = 10;
        }
        
        // Simple update query
        $query = "UPDATE cart SET quantity = $quantity WHERE id = $item_id AND user_id = $user_id";
        $result = mysqli_query($link, $query);
        
        if ($result) {
            $updated_count++;
        } else {
            // Log error
            error_log("Failed to update cart item: " . mysqli_error($link));
        }
    }
    
    $_SESSION['cart_success'] = "<strong>Success!</strong> Your cart has been updated. ($updated_count items)";
    header("Location: cart.php");
    exit();
}

// Remove item from cart - simple version
if (isset($_GET['remove'])) {
    $item_id = mysqli_real_escape_string($link, $_GET['remove']);
    $query = "DELETE FROM cart WHERE id = '$item_id' AND user_id = '$user_id'";
    
    if (mysqli_query($link, $query)) {
        $_SESSION['cart_success'] = "<strong>Success!</strong> Item removed from your cart.";
    } else {
        $_SESSION['cart_error'] = "<strong>Error!</strong> Failed to remove item: " . mysqli_error($link);
        error_log("Failed to remove cart item: " . mysqli_error($link));
    }
    
    header("Location: cart.php");
    exit();
}

// Get cart items - with error checking
$cart_items = [];
$cart_total = 0;
$cart_count = 0;

$cart_query = "SELECT c.id, c.quantity, f.id as menu_id, f.menu_name, f.menu_image, 
               f.menu_original_price, f.menu_discount_price, f.menu_category, f.menu_stock
               FROM cart c
               JOIN menu f ON c.menu_id = f.id
               WHERE c.user_id = '$user_id'";

$cart_result = mysqli_query($link, $cart_query);

if (!$cart_result) {
    error_log("Cart query failed: " . mysqli_error($link));
    $cart_error = "Failed to retrieve cart items: " . mysqli_error($link);
} else {
    $cart_count = mysqli_num_rows($cart_result);
    
    while ($row = mysqli_fetch_assoc($cart_result)) {
        // Calculate price
        $price = ($row['menu_discount_price'] > 0 && $row['menu_discount_price'] < $row['menu_original_price']) 
                 ? $row['menu_discount_price'] 
                 : $row['menu_original_price'];
        
        $item_total = $price * $row['quantity'];
        $cart_total += $item_total;
        
        $row['item_price'] = $price;
        $row['item_total'] = $item_total;
        
        $cart_items[] = $row;
    }
}

// Calculate shipping fee and total
$shipping_fee = 50.00;
$grand_total = $cart_total + $shipping_fee;
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Shopping Cart</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Shopping Cart</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Cart Section -->
<section class="cart-section">
    <div class="auto-container">
        <!-- Alert Messages -->
        <?php if (isset($_SESSION['checkout_error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['checkout_error'];
                unset($_SESSION['checkout_error']);
                ?>
                <button type="button" class="close" onclick="this.parentNode.remove()">×</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['cart_success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['cart_success'];
                unset($_SESSION['cart_success']);
                ?>
                <button type="button" class="close" onclick="this.parentNode.remove()">×</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['cart_error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['cart_error'];
                unset($_SESSION['cart_error']);
                ?>
                <button type="button" class="close" onclick="this.parentNode.remove()">×</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($cart_error)): ?>
            <div class="alert alert-danger">
                <?php echo $cart_error; ?>
                <button type="button" class="close" onclick="this.parentNode.remove()">×</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success">
                <strong>Success!</strong> Item added to your cart successfully.
                <button type="button" class="close" onclick="this.parentNode.remove()">×</button>
            </div>
        <?php endif; ?>
        
        <?php if ($cart_count == 0): ?>
            <div class="empty-cart text-center">
                <div class="icon mb-4">
                    <span class="flaticon-shopping-cart" style="font-size: 60px; color: #ccc;"></span>
                </div>
                <h3>Your Cart is Empty</h3>
                <p>You haven't added any items to your cart yet.</p>
                <a href="menu.php" class="theme-btn btn-style-one mt-3"><span class="txt">Continue Shopping</span></a>
            </div>
        <?php else: ?>
            <!-- Cart Items -->
            <form method="post" action="cart.php">
                <div class="cart-outer">
                    <div class="table-responsive">
                        <table class="cart-table">
                            <thead class="cart-header">
                                <tr>
                                    <th class="prod-column">Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th>Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td class="prod-column">
                                        <div class="column-box">
                                            <figure class="prod-thumb">
                                                <a href="coffee.php?id=<?php echo $item['menu_id']; ?>">
                                                    <img src="<?php echo "../admin/" . $item['menu_image']; ?>" alt="">
                                                </a>
                                            </figure>
                                            <h4>
                                                <a href="coffee.php?id=<?php echo $item['menu_id']; ?>"><?php echo htmlspecialchars($item['menu_name']); ?></a>
                                            </h4>
                                            <div class="category" style="margin-top:2px;"><?php echo htmlspecialchars($item['menu_category']); ?></div>
                                            <div class="stock-info" style="margin-top:3px;">
                                                <?php if ($item['menu_stock'] <= 0) { ?>
                                                    <span style="color:#c30010;font-weight:bold;">Out of Stock</span>
                                                <?php } else if ($item['menu_stock'] <= 5) { ?>
                                                    <span style="color:#ff9800;font-weight:bold;">Low Stock: <?php echo $item['menu_stock']; ?></span>
                                                <?php } else { ?>
                                                    <span style="color:#28a745;font-weight:bold;">Available</span>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="price">₱<?php echo number_format($item['item_price'], 2); ?></td>
                                    <td class="qty">
                                        <div class="item-quantity">
                                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['menu_stock']; ?>" class="quantity-input" data-item-id="<?php echo $item['id']; ?>" data-price="<?php echo $item['item_price']; ?>">
                                        </div>
                                    </td>
                                    <td class="sub-total">₱<?php echo number_format($item['item_total'], 2); ?></td>
                                    <td>
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" class="remove-btn" onclick="return confirm('Are you sure you want to remove this item from your cart?');">
                                            <span class="fas fa-times"></span>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="cart-options clearfix">
                        <div class="pull-left">
            
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Cart Total -->
            <div class="row clearfix">
                <div class="column col-lg-7 col-md-12 col-sm-12"></div>
                <div class="column col-lg-5 col-md-12 col-sm-12">
                    <div class="cart-total-box">
                        <h3>Cart Totals</h3>
                        <ul class="totals-table">
                            <li class="clearfix">
                                <span class="col title">Subtotal</span>
                                <span class="col price">₱<?php echo number_format($cart_total, 2); ?></span>
                            </li>
                            <li class="clearfix">
                                <span class="col title">Shipping Fee</span>
                                <span class="col price">₱<?php echo number_format($shipping_fee, 2); ?></span>
                            </li>
                            <li class="clearfix total">
                                <span class="col title">Total</span>
                                <span class="col price">₱<?php echo number_format($grand_total, 2); ?></span>
                            </li>
                        </ul>
                        <a href="checkout.php" class="theme-btn proceed-btn">Proceed to Checkout</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<!-- End Cart Section -->

<style>
/* Clean styles for cart page */
.alert {
    padding: 15px 20px;
    margin-bottom: 20px;
    border-radius: 5px;
    border-left: 5px solid;
    position: relative;
}
.alert-success {
    background-color: #d4edda;
    color: #155724;
    border-color: #28a745;
}
.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border-color: #dc3545;
}
.alert .close {
    position: absolute;
    top: 15px;
    right: 15px;
    cursor: pointer;
    background: none;
    border: none;
    font-size: 20px;
    opacity: 0.6;
}
.alert .close:hover {
    opacity: 1;
}

.empty-cart {
    padding: 50px 0;
}

.category {
    font-size: 14px;
    color: #777;
    margin-top: 5px;
}

.quantity-input {
    width: 70px;
    padding: 8px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 4px;
}
.quantity-input:focus {
    border-color: #e91e63;
    outline: none;
}

.remove-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    background-color: #f8d7da;
    color: #dc3545;
    border-radius: 50%;
    transition: all 0.3s ease;
}
.remove-btn:hover {
    background-color: #dc3545;
    color: #fff;
}

/* Consistent button styling for cart and checkout pages */
.theme-btn.cart-btn,
.theme-btn.proceed-btn,
button[name="place_order"].theme-btn {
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

.theme-btn.cart-btn:hover,
.theme-btn.proceed-btn:hover,
button[name="place_order"].theme-btn:hover {
    background-color: #fff;
    color: #e91e63;
    border-color: #e91e63;
    box-shadow: 0 5px 15px rgba(233, 30, 99, 0.2);
    transform: translateY(-2px);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto hide alerts after 5 seconds
    var alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(function() {
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(function() {
                    if (alert.parentNode) {
                        alert.parentNode.removeChild(alert);
                    }
                }, 500);
            });
        }, 5000);
    }
    
    // Automatic cart update functionality
    var quantityInputs = document.querySelectorAll('.quantity-input');
    var updateTimeout;
    
    quantityInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            var self = this;
            
            // Clear previous timeout
            clearTimeout(updateTimeout);
            
            // Set a small delay to avoid too many requests
            updateTimeout = setTimeout(function() {
                updateCartItem(self);
            }, 500);
        });
    });
    
    function updateCartItem(input) {
        var itemId = input.dataset.itemId;
        var quantity = parseInt(input.value);
        var maxStock = parseInt(input.max);
        
        // Validate quantity
        if (quantity < 1) {
            quantity = 1;
            input.value = 1;
        } else if (quantity > maxStock) {
            quantity = maxStock;
            input.value = maxStock;
        }
        
        // Show loading state
        input.style.opacity = '0.5';
        
        // Create and send AJAX request
        var formData = new FormData();
        formData.append('item_id', itemId);
        formData.append('quantity', quantity);
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'update_cart_item.php', true);
        
        xhr.onload = function() {
            input.style.opacity = '1';
            
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    
                    if (response.success) {
                        // Update the subtotal for this item
                        var row = input.closest('tr');
                        var subtotalCell = row.querySelector('.sub-total');
                        subtotalCell.textContent = '₱' + response.item_total;
                        
                        // Update cart totals
                        updateCartTotals(response);
                    }
                } catch (e) {
                    // Silently handle errors
                }
            }
        };
        
        xhr.onerror = function() {
            input.style.opacity = '1';
            // Silently handle errors
        };
        
        xhr.send(formData);
    }
    
    function updateCartTotals(response) {
        // Get all price elements in the totals table
        var totalCells = document.querySelectorAll('.totals-table .price');
        
        if (totalCells.length >= 3) {
            // Update subtotal (first price element)
            totalCells[0].textContent = '₱' + response.subtotal;
            
            // Update shipping fee (second price element)
            totalCells[1].textContent = '₱' + response.shipping_fee;
            
            // Update grand total (third price element)
            totalCells[2].textContent = '₱' + response.grand_total;
        }
        
        // Alternative approach using more specific selectors
        var subtotalLi = document.querySelector('.totals-table li:nth-child(1) .price');
        var shippingLi = document.querySelector('.totals-table li:nth-child(2) .price');
        var totalLi = document.querySelector('.totals-table li:nth-child(3) .price');
        
        if (subtotalLi) subtotalLi.textContent = '₱' + response.subtotal;
        if (shippingLi) shippingLi.textContent = '₱' + response.shipping_fee;
        if (totalLi) totalLi.textContent = '₱' + response.grand_total;
    }
    
});

</script>

<?php include 'footer.php'; ?> 