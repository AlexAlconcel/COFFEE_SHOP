<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Turn off output buffering to ensure errors are shown
ob_end_clean();
ob_start();

session_start();
include '../admin/connections.php';
include 'paypal_config.php'; // Include PayPal configuration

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
    // Set error message in session
    $_SESSION['checkout_error'] = "Your account has been blocked. You cannot complete payments. Please contact the administrator.";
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
if (!$order_query) {
    die("Database error: " . mysqli_error($link));
}

if (mysqli_num_rows($order_query) == 0) {
    header("Location: orders.php");
    exit();
}

$order = mysqli_fetch_array($order_query);

// Check if payment method is PayPal
if ($order['payment_method'] != 'paypal') {
    header("Location: order_confirmation.php?order_id=" . $order_id);
    exit();
}

// Get order items
$items_query = "SELECT oi.*, f.menu_name, f.menu_image
                FROM order_items oi
                JOIN menu f ON oi.menu_id = f.id
                WHERE oi.order_id = '$order_id'";
$items_result = mysqli_query($link, $items_query);
if (!$items_result) {
    die("Database error: " . mysqli_error($link));
}

$items = [];
while ($row = mysqli_fetch_array($items_result)) {
    $items[] = $row;
}

// Flush output to ensure page renders
ob_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>PayPal Checkout - Restaurant System</title>
    <!-- Stylesheets -->
    <link href="assets/css/bootstrap.css" rel="stylesheet">
    <link href="assets/vendors/flat-icon/flaticon.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/responsive.css" rel="stylesheet">
    <link rel="shortcut icon" href="assets/images/logo-02.png" type="image/x-icon">
    <link rel="icon" href="assets/images/logo-02.png" type="image/x-icon">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Responsive -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    
    <!-- PayPal SDK with client ID from config -->
    <script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=USD&debug=true"></script>
</head>

<body>
    <div class="page-wrapper">
        <!-- Preloader -->
        <div class="preloader"></div>
        
        <!-- Page Title -->
        <section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
            <div class="auto-container">
                <h1>PayPal Checkout</h1>
                <ul class="bread-crumb clearfix">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="orders.php">My Orders</a></li>
                    <li>PayPal Checkout</li>
                </ul>
            </div>
        </section>
        <!-- End Page Title -->
        
        <!-- PayPal Section -->
        <section class="paypal-section">
            <div class="auto-container">
                <div class="sec-title text-center">
                    <h2>Complete Your Payment</h2>
                    <div class="text">Please complete your payment with PayPal to process your order.</div>
                </div>
                
                <div class="row clearfix">
                    <div class="col-lg-6 col-md-12 col-sm-12">
                        <div class="order-details">
                            <h3>Order Summary</h3>
                            <div class="order-info">
                                <ul>
                                    <li><strong>Order Number:</strong> <?php echo $order['order_number']; ?></li>
                                    <li><strong>Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></li>
                                    <li><strong>Total Amount:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?></li>
                                    <li><strong>USD Amount:</strong> $<?php echo number_format(convertPHPtoUSD($order['total_amount']), 2); ?> (Approximate)</li>
                                </ul>
                            </div>
                            
                            <h4>Items</h4>
                            <div class="order-items">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Quantity</th>
                                            <th>Price</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $subtotal = 0;
                                        foreach ($items as $item) { 
                                            $item_total = $item['price'] * $item['quantity'];
                                            $subtotal += $item_total;
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if (!empty($item['menu_image'])) { ?>
                                                    <img src="<?php echo "../admin/" . $item['menu_image']; ?>" alt="<?php echo $item['menu_name']; ?>" class="rounded" style="margin-right: 10px; width: 60px; height: 60px; object-fit: cover;">
                                                    <?php } ?>
                                                    <?php echo $item['menu_name']; ?>
                                                </div>
                                            </td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                            <td>₱<?php echo number_format($item_total, 2); ?></td>
                                        </tr>
                                        <?php } ?>
                                        <tr>
                                            <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                            <td>₱<?php echo number_format($subtotal, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="text-right"><strong>Shipping Fee:</strong></td>
                                            <td>₱<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                            <td><strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-4">
                                <a href="order_confirmation.php?order_id=<?php echo $order_id; ?>&cancel=1" class="theme-btn btn-style-two">Cancel Payment</a>
<a href="checkout.php?order_id=<?php echo $order_id; ?>" class="theme-btn btn-style-two">Change Payment Method</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-6 col-md-12 col-sm-12">
                        <div class="paypal-button-container text-center">
                            <div class="mb-4">
                                <img src="assets/images/paypal-logo.png" alt="PayPal" style="height:100px;">
                                <div class="mt-2 text-muted">Pay with your PayPal account</div>
                            </div>
                            
                            <!-- PayPal Button Container -->
                            <div id="paypal-button-container"></div>
                            
                            <!-- Fallback button in case PayPal doesn't load -->
                            <div id="fallback-button" style="display:none; margin-top: 20px;">
                                <p class="alert alert-info">Having trouble with PayPal? Try our direct sandbox access:</p>
                                <a href="https://www.sandbox.paypal.com" target="_blank" class="btn btn-primary btn-lg btn-block">
                                    <i class="fab fa-paypal mr-2"></i> Go to PayPal Sandbox
                                </a>
                                <p class="small text-muted mt-2">
                                    Demo credentials: <br>
                                    Email: sb-47csld24902922@personal.example.com<br>
                                    Password: test1234
                                </p>
                            </div>
                            
                            <div id="payment-success" class="mt-4" style="display:none;">
                                <div class="alert alert-success">
                                    <strong>Payment Successful!</strong><br>
                                    ₱<?= number_format($order['total_amount'], 2) ?> has been processed through PayPal.<br>
                                    Transaction ID: <span id="transaction-id"></span>
                                </div>
                                <a href="order_confirmation.php?order_id=<?= $order_id ?>" class="theme-btn btn-style-two mt-2">Go to Order Confirmation</a>
                            </div>
                            
                            <div id="payment-error" class="mt-4" style="display:none;">
                                <div class="alert alert-danger">
                                    <strong>Payment Failed!</strong><br>
                                    <span id="error-message">There was an error processing your payment.</span>
                                </div>
                                <button onclick="window.location.reload()" class="theme-btn btn-style-two mt-2">Try Again</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- End PayPal Section -->
        
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelector('.preloader').style.display = 'none';
                
                // Show fallback button after 5 seconds if PayPal hasn't loaded
                setTimeout(function() {
                    if (typeof paypal === 'undefined' || document.querySelectorAll('#paypal-button-container iframe').length === 0) {
                        document.getElementById('fallback-button').style.display = 'block';
                    }
                }, 5000);
                
                // Check if PayPal is available
                if (typeof paypal !== 'undefined') {
                    console.log('PayPal SDK loaded');
                    
                    // Render the PayPal button
                    try {
                        paypal.Buttons({
                            // Set up the transaction
                            createOrder: function(data, actions) {
                                return actions.order.create({
                                    purchase_units: [{
                                        amount: {
                                            value: '<?php echo convertPHPtoUSD($order['total_amount']); ?>' // Convert PHP to USD
                                        },
                                        description: 'Order #<?php echo $order['order_number']; ?>'
                                    }]
                                });
                            },
                            
                            // Finalize the transaction
                            onApprove: function(data, actions) {
                                return actions.order.capture().then(function(orderData) {
                                    // Successful capture
                                    var transaction = orderData.purchase_units[0].payments.captures[0];
                                    document.getElementById('transaction-id').textContent = transaction.id;
                                    document.getElementById('payment-success').style.display = 'block';
                                    
                                    // Update order status via AJAX
                                    updateOrderStatus(transaction.id);
                                });
                            },
                            
                            onError: function(err) {
                                console.error('PayPal Error:', err);
                                document.getElementById('error-message').textContent = 'There was an error processing your payment: ' + err;
                                document.getElementById('payment-error').style.display = 'block';
                            }
                        }).render('#paypal-button-container');
                    } catch (e) {
                        console.error('Error rendering PayPal button:', e);
                        document.getElementById('error-message').textContent = 'There was an error rendering the PayPal button: ' + e.message;
                        document.getElementById('payment-error').style.display = 'block';
                    }
                } else {
                    console.error('PayPal SDK not loaded');
                    document.getElementById('error-message').textContent = 'PayPal SDK not loaded';
                    document.getElementById('payment-error').style.display = 'block';
                }
                
                // Function to update order status
                function updateOrderStatus(transactionId) {
                    // Create a new XMLHttpRequest object
                    var xhr = new XMLHttpRequest();
                    
                    // Configure it to make a POST request to a PHP script that will update the order
                    xhr.open('POST', 'update_order_status.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    
                    // Set up a callback function to handle the response
                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            console.log('Order status updated successfully');
                            console.log(xhr.responseText);
                        } else {
                            console.error('Error updating order status:', xhr.responseText);
                        }
                    };
                    
                    // Send the request with the order ID and transaction ID
                    xhr.send('order_id=<?php echo $order_id; ?>&transaction_id=' + transactionId);
                }
            });
        </script>
        
        <style>
            .order-details {
                background-color: #f9f9f9;
                border-radius: 8px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 0 10px rgba(0,0,0,0.05);
            }
            .order-info ul {
                list-style: none;
                padding: 0;
                margin: 0 0 20px 0;
            }
            .order-info ul li {
                padding: 8px 0;
                border-bottom: 1px solid #eee;
            }
            .paypal-button-container {
                background-color: #fff;
                border-radius: 8px;
                padding: 30px;
                box-shadow: 0 0 10px rgba(0,0,0,0.05);
            }
            @media (max-width: 767px) {
                .paypal-button-container {
                    margin-top: 20px;
                }
            }
        </style>
        
        <!-- Scripts -->
        <script src="assets/js/jquery.js"></script>
        <script src="assets/js/popper.min.js"></script>
        <script src="assets/js/bootstrap.min.js"></script>
        <script src="assets/js/jquery-ui.js"></script>
        <script src="assets/js/jquery.fancybox.js"></script>
        <script src="assets/js/owl.js"></script>
        <script src="assets/js/appear.js"></script>
        <script src="assets/js/wow.js"></script>
        <script src="assets/js/parallax.min.js"></script>
        <script src="assets/js/script.js"></script>
    </div>
</body>
</html> 