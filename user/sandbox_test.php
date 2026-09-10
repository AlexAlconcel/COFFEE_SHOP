<?php
// Include header
include 'header.php';
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>PayPal Sandbox Test</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>PayPal Sandbox Test</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->

<!-- Test Section -->
<section class="test-section">
    <div class="auto-container">
        <div class="sec-title text-center">
            <h2>PayPal Sandbox Testing</h2>
            <div class="text">This page helps you test PayPal Sandbox integration</div>
        </div>
        
        <div class="row clearfix">
            <div class="col-lg-6 col-md-12 col-sm-12 offset-lg-3">
                <div class="test-container bg-light p-4 rounded shadow-sm">
                    <h3>Direct PayPal Sandbox Test</h3>
                    <p>Below are several options to test the PayPal integration:</p>
                    
                    <div class="test-options">
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Option 1: PayPal Standard Button</h5>
                            </div>
                            <div class="card-body">
                                <div id="paypal-button-container"></div>
                            </div>
                        </div>
                        
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Option 2: Direct Sandbox Login</h5>
                            </div>
                            <div class="card-body">
                                <p>Use these credentials to test the PayPal Sandbox:</p>
                                <div class="sandbox-info bg-white p-3 rounded border">
                                    <p><strong>Sandbox URL:</strong> <a href="https://www.sandbox.paypal.com" target="_blank">https://www.sandbox.paypal.com</a></p>
                                    <p><strong>Buyer Account:</strong> sb-47csld24902922@personal.example.com</p>
                                    <p><strong>Password:</strong> test1234</p>
                                </div>
                                <a href="https://www.sandbox.paypal.com" target="_blank" class="btn btn-primary btn-lg mt-3">
                                    <i class="fab fa-paypal mr-2"></i> Access PayPal Sandbox
                                </a>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5>Option 3: Checkout Flow Test</h5>
                            </div>
                            <div class="card-body">
                                <p>Test the complete checkout flow with PayPal:</p>
                                <ol>
                                    <li>Add items to your cart</li>
                                    <li>Proceed to checkout</li>
                                    <li>Select PayPal as payment method</li>
                                    <li>Complete the transaction with the sandbox credentials</li>
                                </ol>
                                <a href="menu.php" class="btn btn-success mt-2">Go to Menu</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End Test Section -->

<!-- PayPal SDK -->
<script src="https://www.paypal.com/sdk/js?client-id=sb&currency=USD"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Render the PayPal button
        if (typeof paypal !== 'undefined') {
            paypal.Buttons({
                // Set up the transaction
                createOrder: function(data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: {
                                value: '9.99'
                            },
                            description: 'Test Order'
                        }]
                    });
                },
                
                // Finalize the transaction
                onApprove: function(data, actions) {
                    return actions.order.capture().then(function(orderData) {
                        // Show a success message
                        AppDialog.alert('Transaction completed! Transaction ID: ' + 
                              orderData.purchase_units[0].payments.captures[0].id, { type: 'success' });
                    });
                },
                
                onError: function(err) {
                    console.error('PayPal Error:', err);
                    AppDialog.alert('There was an error processing your payment: ' + err, { type: 'error' });
                }
            }).render('#paypal-button-container');
        } else {
            document.getElementById('paypal-button-container').innerHTML = 
                '<div class="alert alert-danger">PayPal SDK failed to load. Please check your internet connection and try again.</div>';
        }
    });
</script>

<?php include 'footer.php'; ?> 
