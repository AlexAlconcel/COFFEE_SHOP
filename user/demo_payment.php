<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../admin/connections.php';
require_once __DIR__ . '/../includes/payment_transactions.php';

// Ensure payment transactions table exists
payment_transactions_ensure_schema($link);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if user is blocked
$status_check = mysqli_query($link, "SELECT status FROM users WHERE id = '$user_id'");
$user_status = mysqli_fetch_assoc($status_check);

if (isset($user_status['status']) && $user_status['status'] == 'blocked') {
    $_SESSION['checkout_error'] = "Your account has been blocked. You cannot complete payments.";
    header("Location: orders.php");
    exit();
}

// Check if order_id is provided
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = mysqli_real_escape_string($link, $_GET['order_id']);

// Check if order exists and belongs to the user
$order_query = mysqli_query($link, "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'");
if (!$order_query || mysqli_num_rows($order_query) == 0) {
    header("Location: orders.php");
    exit();
}

$order = mysqli_fetch_array($order_query);

// Check if payment method is GCash
if ($order['payment_method'] != 'gcash') {
    header("Location: order_confirmation.php?order_id=" . $order_id);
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

// Process GCash payment
if (isset($_POST['complete_payment'])) {
    $gcash_number = mysqli_real_escape_string($link, trim($_POST['gcash_number'] ?? ''));
    $gcash_name = mysqli_real_escape_string($link, trim($_POST['gcash_name'] ?? ''));
    $reference_number = mysqli_real_escape_string($link, trim($_POST['reference_number'] ?? ''));
    
    // Remove spaces from mobile number for validation
    $gcash_number_clean = preg_replace('/\s+/', '', $gcash_number);
    
    // Simple validation
    if (empty($gcash_number) || empty($gcash_name)) {
        $error = "Please fill in all required payment details.";
    } elseif (strlen($gcash_number_clean) < 11) {
        $error = "Invalid GCash mobile number. Must be 11 digits.";
    } else {
        // Generate transaction ID
        $transaction_id = 'GCASH-' . time() . '-' . rand(1000, 9999);
        
        // Get last 4 digits of mobile number
        $mobile_last_four = substr($gcash_number_clean, -4);
        
        // Simulate payment processing
        sleep(1);
        
        require_once __DIR__ . '/../includes/menu_inventory.php';
        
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
            
            // Create payment transaction record
            $transaction_data = [
                'order_id' => $order_id,
                'transaction_id' => $transaction_id,
                'payment_method' => 'gcash',
                'payment_status' => 'completed',
                'amount' => $order['total_amount'],
                'currency' => 'PHP',
                'payer_name' => $gcash_name,
                'payer_email' => $order['shipping_email'],
                'card_last_four' => $mobile_last_four
            ];
            
            if (!payment_transaction_create($link, $transaction_data)) {
                throw new Exception("Error creating payment transaction record.");
            }
            
            mysqli_commit($link);
            
            // Set success message in session
            $_SESSION['payment_success'] = true;
            $_SESSION['payment_message'] = 'Payment completed successfully! Your order is now being processed.';
            
            // Redirect to My Orders page
            header("Location: orders.php");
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
        <h1>Payment Checkout</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li><a href="orders.php">My Orders</a></li>
            <li>Payment</li>
        </ul>
    </div>
</section>

<!-- Payment Section -->
<section class="payment-section" style="padding: 60px 0;">
    <div class="auto-container">
        <div class="row clearfix">
            <!-- Order Summary -->
            <div class="col-lg-5 col-md-12 col-sm-12">
                <div class="order-summary-box" style="background: #f9f9f9; padding: 30px; border-radius: 12px; margin-bottom: 30px;">
                    <h3 style="margin-bottom: 20px; color: #333;">Order Summary</h3>
                    <div class="order-info" style="margin-bottom: 20px;">
                        <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
                        <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                        <p><strong>Payment Method:</strong> <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></p>
                    </div>
                    
                    <h4 style="margin: 20px 0 15px 0; color: #333;">Items</h4>
                    <div class="order-items">
                        <?php 
                        $subtotal = 0;
                        foreach ($items as $item) { 
                            $item_total = $item['price'] * $item['quantity'];
                            $subtotal += $item_total;
                        ?>
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0;">
                            <div>
                                <strong><?php echo htmlspecialchars($item['menu_name']); ?></strong>
                                <span style="color: #666; font-size: 14px;"> x <?php echo $item['quantity']; ?></span>
                            </div>
                            <div>₱<?php echo number_format($item_total, 2); ?></div>
                        </div>
                        <?php } ?>
                        
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0;">
                            <div><strong>Subtotal:</strong></div>
                            <div>₱<?php echo number_format($subtotal, 2); ?></div>
                        </div>
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0;">
                            <div><strong>Shipping Fee:</strong></div>
                            <div>₱<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></div>
                        </div>
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 15px 0; font-size: 18px;">
                            <div><strong>Total:</strong></div>
                            <div><strong style="color: #C68642;">₱<?php echo number_format($order['total_amount'], 2); ?></strong></div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
                        <p style="margin: 0; font-size: 14px; color: #856404;">
                            <i class="fa fa-info-circle"></i> <strong>Demo Mode:</strong> This is a simulated payment for testing purposes. No real transaction will occur.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Payment Form -->
            <div class="col-lg-7 col-md-12 col-sm-12">
                <div class="payment-form-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 0 20px rgba(0,0,0,0.1);">
                    <div style="text-align: center; margin-bottom: 30px;">
                        <div style="background: #007DFF; width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center;">
                            <span style="color: #fff; font-size: 36px; font-weight: 700;">G</span>
                        </div>
                        <h3 style="color: #007DFF; font-weight: 700;">GCash Payment</h3>
                        <p style="color: #666;">Enter your GCash details below</p>
                    </div>
                    
                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger" style="margin-bottom: 20px;">
                        <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="post" action="" id="paymentForm">
                        <div class="form-group">
                            <label for="gcash_name"><strong>Account Name</strong></label>
                            <input type="text" class="form-control" id="gcash_name" name="gcash_name" placeholder="Juan Dela Cruz" required style="padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                        </div>
                        
                        <div class="form-group">
                            <label for="gcash_number"><strong>GCash Mobile Number</strong></label>
                            <input type="text" class="form-control" id="gcash_number" name="gcash_number" placeholder="09XX XXX XXXX" maxlength="13" required style="padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                            <small class="form-text text-muted">Demo number: 09171234567 (any valid PH mobile number)</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="reference_number"><strong>Reference Number (Optional)</strong></label>
                            <input type="text" class="form-control" id="reference_number" name="reference_number" placeholder="Enter reference number if available" style="padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                            <small class="form-text text-muted">You can leave this blank for demo purposes</small>
                        </div>
                        
                        <div style="margin: 30px 0; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #007DFF;">
                            <p style="margin: 0; font-size: 14px; color: #0d47a1;">
                                <i class="fa fa-info-circle"></i> <strong>Demo Mode:</strong> This is a simulated GCash payment. Enter any valid mobile number to proceed.
                            </p>
                        </div>
                        
                        <div style="margin: 20px 0; padding: 15px; background: #e8f5e9; border-radius: 8px; border-left: 4px solid #4caf50;">
                            <p style="margin: 0; font-size: 14px; color: #2e7d32;">
                                <i class="fa fa-lock"></i> <strong>Secure Payment:</strong> Your payment information is encrypted and secure.
                            </p>
                        </div>
                        
                        <button type="submit" name="complete_payment" class="btn btn-block" id="payBtn" style="background: #007DFF; color: #fff; padding: 15px; font-size: 18px; font-weight: 600; border: none; border-radius: 8px; transition: all 0.3s ease;">
                            <i class="fa fa-mobile"></i> Pay with GCash ₱<?php echo number_format($order['total_amount'], 2); ?>
                        </button>
                        
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="checkout.php?order_id=<?php echo $order_id; ?>" style="color: #666; text-decoration: none;">
                                <i class="fa fa-arrow-left"></i> Change Payment Method
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.payment-section input:focus {
    border-color: #007DFF !important;
    box-shadow: 0 0 0 0.2rem rgba(0, 125, 255, 0.25) !important;
}

#payBtn:hover {
    background: #0056b3 !important;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 125, 255, 0.3);
}

#payBtn:disabled {
    background: #ccc !important;
    cursor: not-allowed;
}

.processing {
    position: relative;
    pointer-events: none;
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
    const form = document.getElementById('paymentForm');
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
