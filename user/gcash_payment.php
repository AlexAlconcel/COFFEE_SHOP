<?php
session_start();
include '../admin/connections.php';
require_once __DIR__ . '/../includes/menu_inventory.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if order_id is provided
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    header("Location: cart.php");
    exit();
}

$order_id = mysqli_real_escape_string($link, $_GET['order_id']);

// Get order details
$order_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'");
if (!$order_query || mysqli_num_rows($order_query) == 0) {
    header("Location: cart.php");
    exit();
}

$order = mysqli_fetch_array($order_query);

// Check if payment method is GCash
if ($order['payment_method'] != 'gcash') {
    header("Location: order_confirmation.php?order_id=" . $order_id);
    exit();
}

// Check if already paid
if ($order['payment_status'] == 'paid') {
    header("Location: orders.php");
    exit();
}

// Get order items
$items_query = "SELECT oi.*, f.menu_name, f.menu_image
                FROM order_items oi
                JOIN menu f ON oi.menu_id = f.id
                WHERE oi.order_id = '$order_id'";
$items_result = mysqli_query($link, $items_query);
$items = [];
while ($row = mysqli_fetch_array($items_result)) {
    $items[] = $row;
}

$error = '';

// Process GCash payment
if (isset($_POST['pay_now'])) {
    $gcash_number = mysqli_real_escape_string($link, trim($_POST['gcash_number'] ?? ''));
    $gcash_name = mysqli_real_escape_string($link, trim($_POST['gcash_name'] ?? ''));
    $reference_number = mysqli_real_escape_string($link, trim($_POST['reference_number'] ?? ''));
    
    // Remove spaces from mobile number for validation
    $gcash_number_clean = preg_replace('/\s+/', '', $gcash_number);
    
    // Validation
    if (empty($gcash_number) || empty($gcash_name)) {
        $error = "Please fill in all required payment details.";
    } elseif (strlen($gcash_number_clean) < 11) {
        $error = "Invalid GCash mobile number. Must be 11 digits.";
    } else {
        // Generate transaction ID
        $transaction_id = 'GCASH-' . time() . '-' . rand(1000, 9999);
        
        // Simulate payment processing
        sleep(1);
        
        mysqli_begin_transaction($link);
        
        try {
            // Get order items to deduct stock
            $items_query = mysqli_query($link, "SELECT * FROM order_items WHERE order_id = '$order_id'");
            
            if (!$items_query) {
                throw new Exception("Error fetching order items: " . mysqli_error($link));
            }
            
            // Deduct stock for each item
            while ($item = mysqli_fetch_assoc($items_query)) {
                $menu_id = $item['menu_id'];
                $serving_size = $item['serving_size'];
                $quantity = $item['quantity'];
                
                // Check if still available
                if (!menu_is_available_for_size($link, $menu_id, $serving_size, $quantity)) {
                    throw new Exception("Sorry, some items are no longer available. Your payment was not processed.");
                }
                
                // Deduct ingredients/stock
                menu_deduct_ingredients($link, $menu_id, $serving_size, $quantity);
            }
            
            // Update order: Payment Status = PAID, Order Status = PENDING
            $update_query = "UPDATE orders SET 
                            payment_status = 'paid',
                            order_status = 'pending',
                            transaction_id = '$transaction_id',
                            updated_at = NOW()
                            WHERE id = '$order_id' AND user_id = '$user_id'";
            
            if (!mysqli_query($link, $update_query)) {
                throw new Exception("Error updating order: " . mysqli_error($link));
            }
            
            // Verify the update worked
            $verify = mysqli_query($link, "SELECT payment_status, order_status FROM orders WHERE id = '$order_id'");
            $verify_row = mysqli_fetch_assoc($verify);
            
            if ($verify_row['payment_status'] != 'paid' || $verify_row['order_status'] != 'pending') {
                throw new Exception("Order update verification failed.");
            }
            
            mysqli_commit($link);
            
            // Set success message in session
            $_SESSION['payment_success'] = true;
            $_SESSION['payment_message'] = 'Payment completed successfully! Your order is now being processed.';
            
            // Redirect to order overview page (for GCash orders)
            header("Location: order_overview.php?order_id=" . $order_id);
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($link);
            $error = $e->getMessage();
        }
    }
}

include 'header.php';
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>GCash Payment</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li><a href="cart.php">Cart</a></li>
            <li><a href="checkout.php">Checkout</a></li>
            <li>GCash Payment</li>
        </ul>
    </div>
</section>

<!-- GCash Payment Section -->
<section class="gcash-payment-section" style="padding: 60px 0; background: #f5f5f5;">
    <div class="auto-container">
        <div class="row clearfix">
            
            <!-- Order Summary Column -->
            <div class="col-lg-5 col-md-12 col-sm-12">
                <div class="order-summary-box" style="background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
                    <h3 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #007DFF; padding-bottom: 10px;">Order Summary</h3>
                    
                    <div class="order-info" style="margin-bottom: 20px;">
                        <p style="margin: 8px 0;"><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
                        <p style="margin: 8px 0;"><strong>Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                        <p style="margin: 8px 0;"><strong>Payment Method:</strong> <span style="color: #007DFF; font-weight: 600;">GCash</span></p>
                    </div>
                    
                    <h4 style="margin: 20px 0 15px 0; color: #333;">Items Ordered</h4>
                    <div class="order-items">
                        <?php 
                        $subtotal = 0;
                        foreach ($items as $item) { 
                            $item_total = $item['price'] * $item['quantity'];
                            $subtotal += $item_total;
                        ?>
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e0e0e0;">
                            <div style="flex: 1;">
                                <strong style="color: #333;"><?php echo htmlspecialchars($item['menu_name']); ?></strong>
                                <span style="color: #666; font-size: 14px;"> x <?php echo $item['quantity']; ?></span>
                                <?php if (!empty($item['serving_size']) && $item['serving_size'] != 'medium'): ?>
                                <span style="color: #999; font-size: 12px;"> (<?php echo ucfirst($item['serving_size']); ?>)</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-weight: 600; color: #333;">₱<?php echo number_format($item_total, 2); ?></div>
                        </div>
                        <?php } ?>
                        
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e0e0e0;">
                            <div><strong>Subtotal:</strong></div>
                            <div style="font-weight: 600;">₱<?php echo number_format($subtotal, 2); ?></div>
                        </div>
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 2px solid #007DFF;">
                            <div><strong>Shipping Fee:</strong></div>
                            <div style="font-weight: 600;">₱<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></div>
                        </div>
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 15px 0; font-size: 20px;">
                            <div><strong>Total Amount:</strong></div>
                            <div><strong style="color: #007DFF;">₱<?php echo number_format($order['total_amount'], 2); ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- GCash Payment Form Column -->
            <div class="col-lg-7 col-md-12 col-sm-12">
                <div class="gcash-form-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    
                    <!-- GCash Header -->
                    <div style="text-align: center; margin-bottom: 30px;">
                        <div style="background: linear-gradient(135deg, #007DFF 0%, #0056b3 100%); width: 100px; height: 100px; border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 15px rgba(0, 125, 255, 0.3);">
                            <i class="fa fa-mobile" style="color: #fff; font-size: 48px;"></i>
                        </div>
                        <h2 style="color: #007DFF; font-weight: 700; margin-bottom: 5px;">GCash Payment</h2>
                        <p style="color: #666; font-size: 14px;">Complete your payment securely with GCash</p>
                    </div>
                    
                    <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="margin-bottom: 20px; padding: 15px; background: #fee; border-left: 4px solid #dc3545; border-radius: 4px;">
                        <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Payment Form -->
                    <form method="post" action="" id="gcashPaymentForm">
                        
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label for="gcash_name" style="font-weight: 600; color: #333; margin-bottom: 8px; display: block;">
                                <i class="fa fa-user" style="color: #007DFF; margin-right: 5px;"></i> Account Name <span style="color: #dc3545;">*</span>
                            </label>
                            <input type="text" class="form-control" id="gcash_name" name="gcash_name" placeholder="Juan Dela Cruz" required 
                                   style="padding: 14px; border-radius: 8px; border: 2px solid #ddd; font-size: 15px; transition: all 0.3s;">
                            <small class="form-text text-muted" style="font-size: 12px; color: #999;">Enter the name registered to your GCash account</small>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label for="gcash_number" style="font-weight: 600; color: #333; margin-bottom: 8px; display: block;">
                                <i class="fa fa-mobile" style="color: #007DFF; margin-right: 5px;"></i> GCash Mobile Number <span style="color: #dc3545;">*</span>
                            </label>
                            <input type="text" class="form-control" id="gcash_number" name="gcash_number" placeholder="09XX XXX XXXX" maxlength="13" required 
                                   style="padding: 14px; border-radius: 8px; border: 2px solid #ddd; font-size: 15px; transition: all 0.3s;">
                            <small class="form-text text-muted" style="font-size: 12px; color: #999;">Demo: Enter any valid 11-digit Philippine mobile number</small>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 25px;">
                            <label for="reference_number" style="font-weight: 600; color: #333; margin-bottom: 8px; display: block;">
                                <i class="fa fa-hashtag" style="color: #007DFF; margin-right: 5px;"></i> Reference Number <span style="color: #999; font-weight: 400;">(Optional)</span>
                            </label>
                            <input type="text" class="form-control" id="reference_number" name="reference_number" placeholder="Enter reference number if available" 
                                   style="padding: 14px; border-radius: 8px; border: 2px solid #ddd; font-size: 15px; transition: all 0.3s;">
                            <small class="form-text text-muted" style="font-size: 12px; color: #999;">You can leave this blank for demo purposes</small>
                        </div>
                        
                        <!-- Info Box -->
                        <div style="margin: 25px 0; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #007DFF;">
                            <p style="margin: 0; font-size: 13px; color: #0d47a1; line-height: 1.6;">
                                <i class="fa fa-info-circle" style="margin-right: 5px;"></i> 
                                <strong>Demo Mode:</strong> This is a simulated GCash payment for testing. Enter any valid mobile number to proceed. No real transaction will occur.
                            </p>
                        </div>
                        
                        <!-- Security Info -->
                        <div style="margin: 20px 0; padding: 15px; background: #e8f5e9; border-radius: 8px; border-left: 4px solid #4caf50;">
                            <p style="margin: 0; font-size: 13px; color: #2e7d32; line-height: 1.6;">
                                <i class="fa fa-lock" style="margin-right: 5px;"></i> 
                                <strong>Secure Payment:</strong> Your payment information is encrypted and secure.
                            </p>
                        </div>
                        
                        <!-- Pay Button -->
                        <button type="submit" name="pay_now" class="btn btn-block" id="payBtn" 
                                style="background: linear-gradient(135deg, #007DFF 0%, #0056b3 100%); color: #fff; padding: 16px; font-size: 18px; font-weight: 700; border: none; border-radius: 8px; transition: all 0.3s; box-shadow: 0 4px 15px rgba(0, 125, 255, 0.3); text-transform: uppercase; letter-spacing: 0.5px;">
                            <i class="fa fa-mobile" style="margin-right: 8px;"></i> Pay ₱<?php echo number_format($order['total_amount'], 2); ?> Now
                        </button>
                        
                        <!-- Cancel Link -->
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="cart.php" style="color: #666; text-decoration: none; font-size: 14px; transition: color 0.3s;">
                                <i class="fa fa-arrow-left" style="margin-right: 5px;"></i> Cancel and Return to Cart
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
        </div>
    </div>
</section>

<style>
/* Form Input Focus Effects */
.gcash-form-box input:focus {
    border-color: #007DFF !important;
    box-shadow: 0 0 0 0.2rem rgba(0, 125, 255, 0.25) !important;
    outline: none;
}

/* Button Hover Effect */
#payBtn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 125, 255, 0.4);
}

#payBtn:active {
    transform: translateY(0);
}

#payBtn:disabled {
    background: #ccc !important;
    cursor: not-allowed;
    box-shadow: none;
}

/* Processing State */
.processing {
    position: relative;
    pointer-events: none;
    opacity: 0.7;
}

.processing::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 3px solid #fff;
    border-top-color: transparent;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 768px) {
    .gcash-form-box, .order-summary-box {
        padding: 20px !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Format GCash mobile number with spaces
    const gcashNumber = document.getElementById('gcash_number');
    gcashNumber.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
        
        // Format as 09XX XXX XXXX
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
    
    // Handle form submission
    const form = document.getElementById('gcashPaymentForm');
    const payBtn = document.getElementById('payBtn');
    
    form.addEventListener('submit', function(e) {
        // Validate mobile number format
        const mobileValue = gcashNumber.value.replace(/\s/g, '');
        if (mobileValue.length < 11) {
            e.preventDefault();
            alert('Please enter a valid 11-digit mobile number');
            return;
        }
        
        payBtn.disabled = true;
        payBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing Payment...';
        payBtn.classList.add('processing');
    });
});
</script>

<?php include 'footer.php'; ?>
