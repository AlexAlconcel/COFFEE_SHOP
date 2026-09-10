<?php
// Start output buffering to allow header redirects
ob_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../admin/connections.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
menu_inventory_ensure_schema($link);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Store intended destination in session
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

// Determine if we are updating payment based on GET or POST
$order_id_from_request = null;
if (isset($_GET['order_id']) && !empty($_GET['order_id'])) {
    $order_id_from_request = $_GET['order_id'];
} elseif (isset($_POST['order_id']) && !empty($_POST['order_id'])) {
    $order_id_from_request = $_POST['order_id'];
}

$is_updating_payment = $order_id_from_request !== null;
$order_id_to_update = null;
$order_to_update = null;
$order_items = [];

$user_id = $_SESSION['user_id'];

// Check if user is blocked
$status_check = mysqli_query($link, "SELECT status FROM users WHERE id = '$user_id'");
$user_status = mysqli_fetch_assoc($status_check);

if (isset($user_status['status']) && $user_status['status'] == 'blocked') {
    // Set error message in session
    $_SESSION['checkout_error'] = "Your account has been blocked. You cannot place orders. Please contact the administrator.";
    header("Location: cart.php");
    exit();
}

// Check if cart is empty - simplified query
$cart_check = mysqli_query($link, "SELECT COUNT(*) as count FROM cart WHERE user_id = '$user_id'");
if (!$cart_check) {
    die("Database error: " . mysqli_error($link));
}
$cart_count = mysqli_fetch_array($cart_check)['count'];

if ($is_updating_payment) {
    $order_id_to_update = mysqli_real_escape_string($link, $order_id_from_request);
    $order_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id_to_update' AND user_id = '$user_id'");
    if (mysqli_num_rows($order_query) > 0) {
        $order_to_update = mysqli_fetch_assoc($order_query);
        $items_query = "SELECT oi.*, f.menu_name, f.menu_image, f.menu_original_price, f.menu_discount_price
                        FROM order_items oi
                        JOIN menu f ON oi.menu_id = f.id
                        WHERE oi.order_id = '$order_id_to_update'";
        $items_result = mysqli_query($link, $items_query);
        while ($row = mysqli_fetch_assoc($items_result)) {
            $order_items[] = $row;
        }
    } else {
        header("Location: orders.php");
        exit();
    }
} elseif ($cart_count == 0) {
    header("Location: cart.php");
    exit();
}

// Get user information
$user_query = mysqli_query($link, "SELECT * FROM users WHERE id = '$user_id'");
if (!$user_query) {
    die("Database error: " . mysqli_error($link));
}
$user = mysqli_fetch_array($user_query);

// Get cart items - simplified query
$cart_query = "SELECT c.id, c.quantity, c.serving_size, f.id as menu_id, f.menu_name, f.menu_image, f.menu_original_price, f.menu_discount_price
               FROM cart c
               JOIN menu f ON c.menu_id = f.id
               WHERE c.user_id = '$user_id'";
$cart_result = mysqli_query($link, $cart_query);
if (!$cart_result) {
    die("Database error: " . mysqli_error($link));
}
$cart_items = [];
$cart_total = 0;

while ($row = mysqli_fetch_array($cart_result)) {
    $sz = $row['serving_size'] ?? 'medium';
    $row['uses_sizes'] = menu_item_uses_sizes($link, $row['menu_id']);
    $price = menu_get_item_unit_price($link, $row['menu_id'], $row['uses_sizes'] ? $sz : 'medium');
    $row['serving_size'] = $sz;
    
    $item_total = $price * $row['quantity'];
    $cart_total += $item_total;
    
    $row['item_price'] = $price;
    $row['item_total'] = $item_total;
    
    $cart_items[] = $row;
}

// Process checkout
$error = '';
$success = '';
$redirect_url = '';

// Handle COD order
if (isset($_POST['place_order']) || isset($_POST['update_payment'])) {
    $payment_method = mysqli_real_escape_string($link, $_POST['payment_method']);

    if (isset($_POST['order_id']) && !empty($_POST['order_id'])) {
        // Logic to update payment method
        $order_id = mysqli_real_escape_string($link, $_POST['order_id']);
        $payment_status = ($payment_method == 'cash_on_delivery') ? 'pending' : 'unpaid';

        $update_query = "UPDATE orders SET payment_method = ?, payment_status = ? WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($stmt, "ssii", $payment_method, $payment_status, $order_id, $user_id);
        mysqli_stmt_execute($stmt);

        if ($payment_method == 'paypal') {
            header("Location: paypal_checkout.php?order_id=" . $order_id);
        } else {
            header("Location: order_confirmation.php?order_id=" . $order_id);
        }
        exit();
    }
    try {
        // Create error log file if it doesn't exist
        $log_file = "../order_errors.log";
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Starting order process\n", FILE_APPEND);
        
        // Start transaction
        mysqli_begin_transaction($link);
        
        $payment_method = mysqli_real_escape_string($link, $_POST['payment_method']);
        $name = mysqli_real_escape_string($link, $_POST['name']);
        $email = mysqli_real_escape_string($link, $_POST['email']);
        $phone = mysqli_real_escape_string($link, $_POST['phone']);
        $address = mysqli_real_escape_string($link, $_POST['address']);
        $city = mysqli_real_escape_string($link, $_POST['city']);
        $state = mysqli_real_escape_string($link, $_POST['state']);
        $zip_code = mysqli_real_escape_string($link, $_POST['zip_code']);
        $country = mysqli_real_escape_string($link, $_POST['country']);
        $notes = isset($_POST['notes']) ? mysqli_real_escape_string($link, $_POST['notes']) : '';
        
        // Log input data
        $input_log = "User ID: $user_id, Payment: $payment_method, Name: $name, Email: $email\n";
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Input data: " . $input_log, FILE_APPEND);
        
        // Validate inputs
        if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($city) || empty($state) || empty($zip_code) || empty($country)) {
            throw new Exception("Please fill in all required fields.");
        }
        
        // Generate unique order number
        $order_number = "ORD-" . time() . "-" . $user_id;
        
        // COD: order is pending immediately
        $payment_status = 'pending';
        $order_status = 'pending';
        
        // Include shipping fee in total amount
        $total_amount = $cart_total + 50.00;
        
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Prepared order: Order #$order_number, Status: $order_status, Payment: $payment_status, Total: $total_amount\n", FILE_APPEND);
        
        // Insert order (no shipping_country column in table)
        $order_query = "INSERT INTO orders (user_id, order_number, order_status, payment_method, payment_status, total_amount, 
                        shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, 
                        shipping_state, shipping_zip_code, notes, created_at) 
                        VALUES ('$user_id', '$order_number', '$order_status', '$payment_method', '$payment_status', '$total_amount', 
                        '$name', '$email', '$phone', '$address', '$city', '$state', '$zip_code', '$notes', NOW())";
        
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Order query: " . $order_query . "\n", FILE_APPEND);
        
        $order_result = mysqli_query($link, $order_query);
        if (!$order_result) {
            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Order insert error: " . mysqli_error($link) . "\n", FILE_APPEND);
            throw new Exception("Failed to place order: " . mysqli_error($link));
        }
        
        $order_id = mysqli_insert_id($link);
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Order created with ID: " . $order_id . "\n", FILE_APPEND);
        
        // Insert order items (but don't deduct stock yet for PayPal)
        foreach ($cart_items as $item) {
            $menu_id = $item['menu_id'];
            $price = $item['item_price'];
            $quantity = $item['quantity'];
            
            // Insert order item
            $serving_size = isset($item['serving_size']) ? mysqli_real_escape_string($link, $item['serving_size']) : 'medium';
            if (!in_array($serving_size, ['small', 'medium', 'large'])) {
                $serving_size = 'medium';
            }
            $item_query = "INSERT INTO order_items (order_id, menu_id, serving_size, price, quantity) 
                        VALUES ('$order_id', '$menu_id', '$serving_size', '$price', '$quantity')";
            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Item query: " . $item_query . "\n", FILE_APPEND);
            
            $item_result = mysqli_query($link, $item_query);
            
            if (!$item_result) {
                file_put_contents($log_file, date('Y-m-d H:i:s') . " - Order item insert error: " . mysqli_error($link) . "\n", FILE_APPEND);
                throw new Exception("Failed to add order items: " . mysqli_error($link));
            }
            
            // Check availability
            if (!menu_is_available_for_size($link, $menu_id, $serving_size, $quantity)) {
                throw new Exception("Insufficient ingredients for this order. Please review your cart.");
            }
            
            // Deduct stock for COD orders
            menu_deduct_ingredients($link, $menu_id, $serving_size, $quantity);
        }
        
        // Clear cart
        $cart_result = mysqli_query($link, "DELETE FROM cart WHERE user_id = '$user_id'");
        if (!$cart_result) {
            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Failed to clear cart: " . mysqli_error($link) . "\n", FILE_APPEND);
            throw new Exception("Failed to clear cart: " . mysqli_error($link));
        }
        
        // Update user profile if information has changed (remove country if column doesn't exist)
        $profile_result = mysqli_query($link, "UPDATE users SET phone = '$phone', address = '$address', city = '$city', 
                    state = '$state', zip_code = '$zip_code' 
                    WHERE id = '$user_id'");
        
        if (!$profile_result) {
            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Failed to update profile: " . mysqli_error($link) . "\n", FILE_APPEND);
            throw new Exception("Failed to update profile: " . mysqli_error($link));
        }
        
        // Commit transaction
        mysqli_commit($link);
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Transaction committed successfully\n", FILE_APPEND);
        
        // Redirect to order confirmation
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - Redirecting to order confirmation\n", FILE_APPEND);
        
        // Clear output buffer and redirect
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Try PHP header redirect first
        if (!headers_sent()) {
            header("Location: order_confirmation.php?order_id=" . $order_id);
            exit();
        }
        
        // Fallback to JavaScript redirect
        echo '<script>window.location.href="order_confirmation.php?order_id=' . $order_id . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=order_confirmation.php?order_id=' . $order_id . '"></noscript>';
        exit();
        
    } catch (Exception $e) {
        // Rollback the transaction in case of error
        mysqli_rollback($link);
        $error = $e->getMessage();
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - ERROR: " . $error . "\n", FILE_APPEND);
    }
}

// Include header after order processing to allow redirects
include 'header.php';
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>Checkout</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li><a href="cart.php">Cart</a></li>
            <li>Checkout</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Checkout Page -->
<div class="checkout-page">
    <div class="auto-container">
        <?php if ($is_updating_payment): ?>
        <!-- Update Payment Method View -->
        <div class="sec-title">
            <h2>Change Payment Method for Order #<?php echo htmlspecialchars($order_to_update['order_number']); ?></h2>
        </div>
        <form method="post" action="checkout.php">
            <input type="hidden" name="order_id" value="<?php echo $order_id_to_update; ?>">
            <div class="row clearfix">
                <div class="col-lg-7 col-md-12 col-sm-12">
                    <div class="shop-order-box">
                         <ul class="order-list">
                            <li>Product<span>TOTAL</span></li>
                            <?php foreach ($order_items as $item): ?>
                                <?php 
                                $price = ($item['menu_discount_price'] > 0 && $item['menu_discount_price'] < $item['menu_original_price']) 
                                         ? $item['menu_discount_price'] 
                                         : $item['menu_original_price'];
                                $item_total = $price * $item['quantity'];
                                ?>
                                <li><?php echo htmlspecialchars($item['menu_name']); ?> x <?php echo $item['quantity']; ?><span>₱<?php echo number_format($item_total, 2); ?></span></li>
                            <?php endforeach; ?>
                            <li class="total">TOTAL<span class="dark">₱<?php echo number_format($order_to_update['total_amount'], 2); ?></span></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-5 col-md-12 col-sm-12">
                    <div class="shop-order-box">
                        <div class="sec-title">
                            <h2>Select New Payment Method</h2>
                        </div>
                        <div class="payment-options">
                            <ul>
                                <li>
                                    <div class="radio-option">
                                        <input type="radio" name="payment_method" id="payment-1" value="cash_on_delivery" <?php echo ($order_to_update['payment_method'] == 'cash_on_delivery') ? 'checked' : ''; ?>>
                                        <label for="payment-1"><strong>Cash On Delivery</strong></label>
                                    </div>
                                </li>
                                <li>
                                    <div class="radio-option">
                                        <input type="radio" name="payment_method" id="payment-2" value="paypal" <?php echo ($order_to_update['payment_method'] == 'paypal') ? 'checked' : ''; ?>>
                                        <label for="payment-2"><strong>PayPal</strong></label>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <button type="submit" name="update_payment" class="theme-btn btn-style-one1"><span class="txt">Place Orde:</span></button>
                    </div>
                </div>
            </div>
        </form>
        <?php else: ?>
        <!-- Original Checkout View -->
    <div class="auto-container">
        <?php if (!empty($error)) { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>
        
        <?php if (!empty($success)) { ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php if (!empty($redirect_url)) { ?>
                <div class="alert alert-info">Redirecting to confirmation page... If not redirected automatically, <a href="<?php echo $redirect_url; ?>">click here</a>.</div>
            <?php } ?>
        <?php } ?>
        
        <!-- Billing Details -->
        <div class="billing-details">
            <div class="shop-form">
                <form method="post" action="">
                    <div class="row clearfix">
                        <div class="col-lg-7 col-md-12 col-sm-12">
                            <div class="sec-title">
                                <h2>Billing Details</h2>
                            </div>
                            <div class="billing-inner">
                                <div class="row clearfix">
                                    <!-- Form Group -->
                                    <div class="form-group col-md-12 col-sm-12 col-xs-12">
                                        <div class="field-label">Full Name <sup>*</sup></div>
                                        <input type="text" name="name" value="<?php echo $user['name']; ?>" placeholder="Your Full Name" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-6 col-sm-6 col-xs-12">
                                        <div class="field-label">Email Address <sup>*</sup></div>
                                        <input type="email" name="email" value="<?php echo $user['email']; ?>" placeholder="Your Email" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-6 col-sm-6 col-xs-12">
                                        <div class="field-label">Phone <sup>*</sup></div>
                                        <input type="text" name="phone" value="<?php echo $user['phone']; ?>" placeholder="Your Phone Number" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-12 col-sm-12 col-xs-12">
                                        <div class="field-label">Address <sup>*</sup></div>
                                        <input type="text" name="address" value="<?php echo $user['address']; ?>" placeholder="Street Address" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-6 col-sm-6 col-xs-12">
                                        <div class="field-label">City <sup>*</sup></div>
                                        <input type="text" name="city" value="<?php echo $user['city']; ?>" placeholder="City" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-6 col-sm-6 col-xs-12">
                                        <div class="field-label">State <sup>*</sup></div>
                                        <input type="text" name="state" value="<?php echo $user['state']; ?>" placeholder="State" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-6 col-sm-6 col-xs-12">
                                        <div class="field-label">Zip Code <sup>*</sup></div>
                                        <input type="text" name="zip_code" value="<?php echo $user['zip_code']; ?>" placeholder="Zip Code" required>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="form-group col-md-6 col-sm-6 col-xs-12">
                                        <div class="field-label">Country <sup>*</sup></div>
                                        <input type="text" name="country" value="Philippines" readonly required style="background-color: #f5f5f5;">
                                    </div>
                                    
                                    <div class="form-group col-md-12 col-sm-12 col-xs-12">
                                        <div class="field-label">Order Notes</div>
                                        <textarea name="notes" placeholder="Note about your order, e.g. special notes for delivery"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-5 col-md-12 col-sm-12">
                            <div class="sec-title">
                                <h2>Your Order</h2>
                            </div>
                            <div class="shop-order-box">
                                <ul class="order-list">
                                    <li>Product<span>TOTAL</span></li>
                                    <?php foreach ($cart_items as $item) { ?>
                                    <li><?php echo $item['menu_name']; ?> x <?php echo $item['quantity']; ?><span>₱<?php echo number_format($item['item_total'], 2); ?></span></li>
                                    <?php } ?>
                                    <li>Subtotal<span class="dark">₱<?php echo number_format($cart_total, 2); ?></span></li>
                                    <li>Shipping And Handling<span>₱50.00</span></li>
                                    <li class="total">TOTAL<span class="dark">₱<?php echo number_format($cart_total + 50.00, 2); ?></span></li>
                                </ul>
                                
                                <!-- Place Order -->
                                <div class="place-order">
                                    <!-- Hidden input for payment method -->
                                    <input type="hidden" name="payment_method" id="payment_method" value="cash_on_delivery">
                                    
                                    <!-- COD Place Order Button -->
                                    <button type="submit" name="place_order" class="theme-btn btn-style-one1" style="width: 100%;">
                                        <i class="fa fa-money" style="margin-right: 8px; font-size: 18px;"></i>
                                        <span class="txt">Place Order (Cash on Delivery)</span>
                                    </button>
                                </div>
                                <!-- End Place Order -->
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!-- End Billing Details -->
            <?php endif; ?>
    </div>
</div>
<!-- End Checkout Page -->

<style>
/* Consistent button styling for cart and checkout pages */
.theme-btn.btn-style-one1,
.theme-btn.cart-btn,
.theme-btn.proceed-btn,
button[name="place_order"].theme-btn {
    background-color: #C68642;
    color: #fff;
    border: 2px solid #C68642;
    padding: 15px 25px;
    border-radius: 5px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    cursor: pointer;
}

.theme-btn.btn-style-one1:hover,
.theme-btn.cart-btn:hover,
.theme-btn.proceed-btn:hover,
button[name="place_order"].theme-btn:hover {
    background-color: #fff;
    color: #C68642;
    border-color: #C68642;
    box-shadow: 0 5px 15px rgba(198, 134, 66, 0.3);
    transform: translateY(-2px);
}

/* COD Button Specific */
.cod-btn {
    background-color: #C68642 !important;
    border: 2px solid #C68642 !important;
}

.cod-btn:hover {
    background-color: #fff !important;
    color: #C68642 !important;
    border-color: #C68642 !important;
}

/* GCash Button Styling */
.gcash-btn {
    cursor: pointer;
}

.gcash-btn:hover {
    background: linear-gradient(135deg, #0056b3 0%, #003d82 100%) !important;
    box-shadow: 0 5px 15px rgba(0, 125, 255, 0.4);
    transform: translateY(-2px);
}

.gcash-btn:active {
    transform: translateY(0);
}

/* GCash Modal - Minimal styling, let Bootstrap handle positioning */
#gcashModal .modal-content {
    border-radius: 15px;
    overflow: hidden;
}

#gcashModal .modal-header {
    background: linear-gradient(135deg, #007DFF 0%, #0056b3 100%);
    color: #fff;
    border: none;
    padding: 20px;
}

#gcashModal .modal-body {
    padding: 30px;
}

#gcashModal .form-control {
    padding: 15px;
    font-size: 16px;
    border: 2px solid #ddd;
    border-radius: 8px;
}
</style>

<script>
// GCash Modal Step Navigation
function gcashNextStep(step) {
    // Hide all steps
    document.querySelectorAll('.gcash-step').forEach(el => el.style.display = 'none');
    
    // Validate based on current step
    if (step === 2) {
        const phone = document.getElementById('gcash_phone').value.replace(/\s/g, '');
        if (phone.length < 11) {
            alert('Please enter a valid 11-digit mobile number');
            document.getElementById('gcash-step-1').style.display = 'block';
            return;
        }
        // Display phone number in OTP step
        document.getElementById('gcash_phone_display').textContent = document.getElementById('gcash_phone').value;
    } else if (step === 3) {
        const pin = document.getElementById('gcash_pin').value;
        if (pin.length < 4) {
            alert('Please enter a 4-digit MPIN');
            document.getElementById('gcash-step-2').style.display = 'block';
            return;
        }
    }
    
    // Show target step
    document.getElementById('gcash-step-' + step).style.display = 'block';
}

// GCash Confirm Payment
function gcashConfirmPayment() {
    const otp = document.getElementById('gcash_otp').value;
    if (otp.length < 6) {
        alert('Please enter a 6-digit OTP code');
        return;
    }
    
    // Disable confirm button and show loading
    const confirmBtn = document.getElementById('gcashConfirmBtn');
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="fa fa-spinner fa-spin" style="margin-right: 8px;"></i> Processing Payment...';
    
    // Get form data
    const checkoutForm = document.querySelector('form[action=""]');
    
    // Add GCash payment indicator
    const gcashInput = document.createElement('input');
    gcashInput.type = 'hidden';
    gcashInput.name = 'place_order_gcash';
    gcashInput.value = '1';
    checkoutForm.appendChild(gcashInput);
    
    // Add GCash details
    const phoneInput = document.createElement('input');
    phoneInput.type = 'hidden';
    phoneInput.name = 'gcash_phone';
    phoneInput.value = document.getElementById('gcash_phone').value;
    checkoutForm.appendChild(phoneInput);
    
    // Close modal and submit form
    $('#gcashModal').modal('hide');
    
    // Submit after modal closes
    setTimeout(function() {
        checkoutForm.submit();
    }, 500);
}

document.addEventListener('DOMContentLoaded', function() {
    const gcashBtn = document.getElementById('gcashPaymentBtn');
    const checkoutForm = document.querySelector('form[action=""]');
    const paymentMethodInput = document.getElementById('payment_method');
    const codBtn = document.querySelector('button[name="place_order"]');
    
    // Format phone number input
    const gcashPhoneInput = document.getElementById('gcash_phone');
    if (gcashPhoneInput) {
        gcashPhoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.length <= 4) {
                    value = value;
                } else if (value.length <= 7) {
                    value = value.slice(0, 4) + ' ' + value.slice(4);
                } else {
                    value = value.slice(0, 4) + ' ' + value.slice(4, 7) + ' ' + value.slice(7, 11);
                }
            }
            e.target.value = value;
        });
    }
    
    // Only allow numbers in PIN
    const gcashPinInput = document.getElementById('gcash_pin');
    if (gcashPinInput) {
        gcashPinInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    }
    
    // Only allow numbers in OTP
    const gcashOtpInput = document.getElementById('gcash_otp');
    if (gcashOtpInput) {
        gcashOtpInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    }
    
    // GCash button handler - Open modal instead of submitting
    if (gcashBtn && checkoutForm) {
        gcashBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Validate form fields first
            const name = document.querySelector('input[name="name"]').value.trim();
            const email = document.querySelector('input[name="email"]').value.trim();
            const phone = document.querySelector('input[name="phone"]').value.trim();
            const address = document.querySelector('input[name="address"]').value.trim();
            const city = document.querySelector('input[name="city"]').value.trim();
            const state = document.querySelector('input[name="state"]').value.trim();
            const zip_code = document.querySelector('input[name="zip_code"]').value.trim();
            
            if (!name || !email || !phone || !address || !city || !state || !zip_code) {
                alert('Please fill in all required billing details before proceeding to payment.');
                return;
            }
            
            // Reset modal to step 1
            document.querySelectorAll('.gcash-step').forEach(el => el.style.display = 'none');
            document.getElementById('gcash-step-1').style.display = 'block';
            
            // Clear previous inputs
            document.getElementById('gcash_phone').value = '';
            document.getElementById('gcash_pin').value = '';
            document.getElementById('gcash_otp').value = '';
            
            // Open modal with Bootstrap defaults
            $('#gcashModal').modal('show');
        });
    }
    
    // COD button handler
    if (codBtn) {
        codBtn.addEventListener('click', function(e) {
            const gcashInput = checkoutForm.querySelector('input[name="place_order_gcash"]');
            if (!gcashInput && paymentMethodInput) {
                paymentMethodInput.value = 'cash_on_delivery';
            }
        });
    }
    
    // Reset modal when closed
    $('#gcashModal').on('hidden.bs.modal', function () {
        document.querySelectorAll('.gcash-step').forEach(el => el.style.display = 'none');
        document.getElementById('gcash-step-1').style.display = 'block';
        document.getElementById('gcashConfirmBtn').disabled = false;
        document.getElementById('gcashConfirmBtn').innerHTML = '<i class="fa fa-check-circle" style="margin-right: 8px;"></i> Confirm Payment';
    });
});
</script>

<?php include 'footer.php'; ?> 
