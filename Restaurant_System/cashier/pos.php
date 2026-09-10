<?php
session_start();
include "../admin/connections.php";

// Check if cashier is logged in
if (!isset($_SESSION["cashier_id"])) {
    header("Location: index.php");
    exit();
}

$cashier_id = $_SESSION["cashier_id"];
$cashier_username = $_SESSION["cashier_username"];

// Get menu items
$menu_query = "SELECT * FROM menu WHERE menu_stock > 0 ORDER BY menu_category ASC, menu_name ASC";
$menu_result = mysqli_query($link, $menu_query);

// Get categories
$cat_query = "SELECT DISTINCT menu_category FROM menu WHERE menu_category != '' ORDER BY menu_category ASC";
$cat_result = mysqli_query($link, $cat_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Driftwood Coffee POS - Point of Sale</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4ca1af;
            --secondary-color: #2c3e50;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --light-bg: #f8f9fa;
        }

        body {
            background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            border-radius: 0 0 15px 15px;
        }

        .main-container {
            padding: 15px;
            max-width: 1800px;
            margin: 0 auto;
        }

        .card-custom {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .card-custom:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        .category-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 25px;
            padding: 8px 20px;
            margin: 5px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .category-btn:hover, .category-btn.active {
            background: var(--secondary-color);
            transform: scale(1.05);
        }

        .product-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            margin: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .product-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(76, 161, 175, 0.3);
        }

        .product-card.selected {
            border-color: var(--success-color);
            background: linear-gradient(135deg, #f8fff8 0%, #e8f5e8 100%);
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .product-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .product-price {
            color: var(--primary-color);
            font-weight: bold;
            font-size: 16px;
        }

        .cart-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .quantity-btn:hover {
            transform: scale(1.1);
        }

        .quantity-btn.minus {
            background: var(--danger-color);
            color: white;
        }

        .quantity-btn.plus {
            background: var(--success-color);
            color: white;
        }

        .total-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
        }

        .checkout-btn {
            background: var(--success-color);
            border: none;
            border-radius: 25px;
            padding: 15px 30px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .checkout-btn:hover {
            background: #218838;
            transform: scale(1.05);
        }

        .clear-btn {
            background: var(--danger-color);
            border: none;
            border-radius: 25px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .clear-btn:hover {
            background: #c82333;
            transform: scale(1.05);
        }

        .search-box {
            background: white;
            border-radius: 25px;
            border: 2px solid #e0e0e0;
            padding: 10px 20px;
            margin-bottom: 20px;
        }

        .search-box:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(76, 161, 175, 0.25);
        }

        /* Modern Modal Styles */
        .modal {
            display: none !important;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.show {
            display: block !important;
            opacity: 1;
        }

        .modal-backdrop {
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }

        .modal-dialog {
            position: fixed !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            margin: 0 !important;
            padding: 20px;
            max-width: 800px;
            width: calc(100% - 40px);
            animation: modalSlideIn 0.3s ease;
        }

        .modal-content {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 800px;
            width: 100%;
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .modal-content:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.4);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            padding: 20px 30px;
            border-radius: 20px 20px 0 0;
        }

        .modal-title {
            font-weight: 600;
            font-size: 1.5rem;
            margin: 0;
        }

        .modal-header .close {
            color: white;
            opacity: 0.8;
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }

        .modal-header .close:hover {
            opacity: 1;
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-footer {
            background: #f8f9fa;
            border: none;
            padding: 20px 30px;
            border-radius: 0 0 20px 20px;
        }

        /* Order Summary Specific Styles */
        .order-summary-container {
            animation: fadeInUp 0.5s ease;
        }

        .alert-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: none;
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(33, 150, 243, 0.2);
        }

        .order-items h6, .order-summary-totals h6 {
            color: var(--secondary-color);
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
        }

        .table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .table thead th {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table tbody td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .order-summary-totals .row {
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-summary-totals .row:last-of-type {
            border-bottom: none;
            padding-top: 15px;
            font-size: 1.2rem;
        }

        /* Receipt Container Styles */
        .receipt-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--primary-color);
        }

        .receipt-header h2 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            color: #666;
            font-size: 14px;
        }

        /* Modal Button Styles */
        .modal-footer .btn {
            border-radius: 25px;
            padding: 10px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .modal-footer .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        /* Animations */
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.8);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Modal */
        @media (max-width: 768px) {
            .modal-dialog {
                padding: 10px;
            }
            
            .modal-content {
                border-radius: 15px;
            }
            
            .modal-header {
                padding: 15px 20px;
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .modal-footer {
                padding: 15px 20px;
            }
            
            .modal-footer .btn {
                padding: 8px 15px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom" style="position: sticky; top: 0; z-index: 1000;">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <img src="images/logocoffee.png" alt="Driftwood Coffee" style="height: 40px; margin-right: 10px;"> Driftwood Coffee
            </a>
            <div class="navbar-nav ml-auto">
                <span class="navbar-text mr-3" id="cashier_username">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($cashier_username); ?>
                </span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid main-container">
        <div class="row">
            <!-- Products Section -->
            <div class="col-lg-8">
                <div class="card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <input type="text" id="searchInput" class="form-control search-box" placeholder="Search products..." style="width: 300px;">
                    </div>

                    <!-- Category Filter -->
                    <div class="mb-4" id="categoryFilter">
                        <button class="category-btn active" data-category="all">All</button>
                        <?php while ($cat_row = mysqli_fetch_assoc($cat_result)): ?>
                            <button class="category-btn" data-category="<?php echo strtolower($cat_row['menu_category']); ?>">
                                <?php echo htmlspecialchars($cat_row['menu_category']); ?>
                            </button>
                        <?php endwhile; ?>
                    </div>

                    <!-- Products Grid -->
                    <div class="row" id="productsContainer">
                        <?php 
                        mysqli_data_seek($menu_result, 0); // Reset result pointer
                        while ($row = mysqli_fetch_assoc($menu_result)): 
                            $price = ($row['menu_discount_price'] > 0 && $row['menu_discount_price'] < $row['menu_original_price']) 
                                    ? $row['menu_discount_price'] 
                                    : $row['menu_original_price'];
                        ?>
                            <div class="col-md-3 col-sm-6 product-item" 
                                 data-category="<?php echo strtolower($row['menu_category']); ?>"
                                 data-name="<?php echo strtolower($row['menu_name']); ?>"
                                 data-id="<?php echo $row['id']; ?>"
                                 data-name="<?php echo htmlspecialchars($row['menu_name']); ?>"
                                 data-price="<?php echo $price; ?>">
                                <div class="product-card" onclick="addToCart(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['menu_name']); ?>', <?php echo $price; ?>)">
                                    <div>
                                        <img src="../admin/<?php echo $row['menu_image']; ?>" alt="<?php echo htmlspecialchars($row['menu_name']); ?>" class="product-image">
                                        <div class="product-name"><?php echo htmlspecialchars($row['menu_name']); ?></div>
                                    </div>
                                    <div class="product-price">₱<?php echo number_format($price, 2); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Cart Section -->
            <div class="col-lg-4">
                <div class="card-custom p-4" style="position: sticky; top: 80px; max-height: calc(100vh - 100px); overflow-y: auto; z-index: 100;">
                    <h4 class="mb-4">
                        <i class="fas fa-shopping-cart"></i> Current Order
                    </h4>

                    <!-- Cart Items -->
                    <div id="cartItems" style="max-height: 400px; overflow-y: auto;">
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                            <p>No items in cart</p>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="total-section mt-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span id="subtotal">₱0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (10%):</span>
                            <span id="tax">₱0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Service Charge (5%):</span>
                            <span id="service">₱0.00</span>
                        </div>
                        <hr class="my-3" style="border-color: rgba(255,255,255,0.3);">
                        <div class="d-flex justify-content-between">
                            <h5>Total:</h5>
                            <h5 id="total">₱0.00</h5>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-4">
                        <button class="btn btn-block clear-btn mb-2" onclick="clearCart()">
                            <i class="fas fa-trash"></i> Clear Cart
                        </button>
                        <button class="btn btn-block checkout-btn" onclick="checkout()">
                            <i class="fas fa-credit-card"></i> Checkout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let cart = [];
        let currentCategory = 'all';

        // Category Filter
        $('.category-btn').click(function() {
            $('.category-btn').removeClass('active');
            $(this).addClass('active');
            currentCategory = $(this).data('category');
            filterProducts();
        });

        // Search Filter
        $('#searchInput').on('input', function() {
            filterProducts();
        });

        function filterProducts() {
            const searchTerm = $('#searchInput').val().toLowerCase();
            
            $('.product-item').each(function() {
                const name = $(this).data('name');
                const category = $(this).data('category');
                const matchesSearch = name.includes(searchTerm);
                const matchesCategory = currentCategory === 'all' || category === currentCategory;
                
                if (matchesSearch && matchesCategory) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }

        function addToCart(id, name, price) {
            const existingItem = cart.find(item => item.id === id);
            
            if (existingItem) {
                existingItem.quantity++;
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: price,
                    quantity: 1
                });
            }
            
            updateCartDisplay();
        }

        function removeFromCart(id) {
            cart = cart.filter(item => item.id !== id);
            updateCartDisplay();
        }

        function updateQuantity(id, change) {
            const item = cart.find(item => item.id === id);
            if (item) {
                item.quantity += change;
                if (item.quantity <= 0) {
                    removeFromCart(id);
                } else {
                    updateCartDisplay();
                }
            }
        }

        function updateCartDisplay() {
            const cartContainer = $('#cartItems');
            
            if (cart.length === 0) {
                cartContainer.html(`
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                        <p>No items in cart</p>
                    </div>
                `);
            } else {
                let html = '';
                cart.forEach(item => {
                    html += `
                        <div class="cart-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${item.name}</strong><br>
                                    <small>₱${item.price.toFixed(2)} each</small>
                                </div>
                                <div class="quantity-controls">
                                    <button class="quantity-btn minus" onclick="updateQuantity(${item.id}, -1)">-</button>
                                    <span class="mx-2">${item.quantity}</span>
                                    <button class="quantity-btn plus" onclick="updateQuantity(${item.id}, 1)">+</button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                cartContainer.html(html);
            }
            
            updateTotals();
        }

        function updateTotals() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const tax = subtotal * 0.10;
            const service = subtotal * 0.05;
            const total = subtotal + tax + service;
            
            $('#subtotal').text('₱' + subtotal.toFixed(2));
            $('#tax').text('₱' + tax.toFixed(2));
            $('#service').text('₱' + service.toFixed(2));
            $('#total').text('₱' + total.toFixed(2));
        }

        function clearCart() {
            if (confirm('Are you sure you want to clear the cart?')) {
                cart = [];
                updateCartDisplay();
            }
        }

        function checkout() {
            if (cart.length === 0) {
                alert('Please add items to cart first');
                return;
            }
            
            // Show order summary modal first
            showOrderSummary();
        }

        function showOrderSummary() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const tax = subtotal * 0.10;
            const service = subtotal * 0.05;
            const total = subtotal + tax + service;
            const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            
            let summaryHTML = `
                <div class="order-summary-container">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Please review your order details before confirming checkout.
                    </div>
                    
                    <div class="order-items mb-4">
                        <h6><i class="fas fa-list"></i> Order Items (${itemCount} items)</h6>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Price</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
            `;
            
            cart.forEach(item => {
                summaryHTML += `
                    <tr>
                        <td>${item.name}</td>
                        <td class="text-center">${item.quantity}</td>
                        <td class="text-right">₱${item.price.toFixed(2)}</td>
                        <td class="text-right">₱${(item.price * item.quantity).toFixed(2)}</td>
                    </tr>
                `;
            });
            
            summaryHTML += `
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="order-summary-totals">
                        <h6><i class="fas fa-calculator"></i> Order Summary</h6>
                        <div class="row">
                            <div class="col-8">Subtotal:</div>
                            <div class="col-4 text-right">₱${subtotal.toFixed(2)}</div>
                        </div>
                        <div class="row">
                            <div class="col-8">Tax (10%):</div>
                            <div class="col-4 text-right">₱${tax.toFixed(2)}</div>
                        </div>
                        <div class="row">
                            <div class="col-8">Service Charge (5%):</div>
                            <div class="col-4 text-right">₱${service.toFixed(2)}</div>
                        </div>
                        <hr>
                        <div class="row font-weight-bold text-success">
                            <div class="col-8">Total Amount:</div>
                            <div class="col-4 text-right">₱${total.toFixed(2)}</div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#orderSummaryContent').html(summaryHTML);
            $('#orderSummaryModal').modal('show');
        }

        function confirmCheckout() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const tax = subtotal * 0.10;
            const service = subtotal * 0.05;
            const total = subtotal + tax + service;
            
            // Final confirmation alert
            const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            const confirmMessage = `Are you sure you want to process this order?\n\n` +
                `Items: ${itemCount}\n` +
                `Total: ₱${total.toFixed(2)}\n\n` +
                `This action cannot be undone.`;
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            // Hide order summary modal and show processing
            $('#orderSummaryModal').modal('hide');
            
            // Show loading state
            const checkoutBtn = document.querySelector('.checkout-btn');
            checkoutBtn.disabled = true;
            checkoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            // Send order to server
            $.ajax({
                url: 'receipt.php',
                method: 'POST',
                data: {
                    cart: JSON.stringify(cart),
                    subtotal: subtotal.toFixed(2),
                    tax: tax.toFixed(2),
                    service: service.toFixed(2),
                    total: total.toFixed(2)
                },
                success: function(response) {
                    // Generate receipt HTML and show modal
                    generateReceiptHTML(cart, subtotal, tax, service, total);
                    
                    // Clear cart and reset button
                    cart = [];
                    updateCartDisplay();
                    checkoutBtn.disabled = false;
                    checkoutBtn.innerHTML = '<i class="fas fa-credit-card"></i> Checkout';
                    
                    // Show receipt modal
                    $('#receiptModal').modal('show');
                },
                error: function() {
                    alert('Error processing order. Please try again.');
                    checkoutBtn.disabled = false;
                    checkoutBtn.innerHTML = '<i class="fas fa-credit-card"></i> Checkout';
                    $('#orderSummaryModal').modal('show');
                }
            });
        }

        // Keyboard shortcuts
        $(document).keydown(function(e) {
            if (e.ctrlKey && e.key === 'Delete') {
                clearCart();
            }
            if (e.ctrlKey && e.key === 'Enter') {
                checkout();
            }
        });

        function generateReceiptHTML(cart, subtotal, tax, service, total) {
            const orderNumber = 'POS-' + new Date().getTime().toString().slice(-6);
            const currentDate = new Date().toLocaleString();
            
            let receiptHTML = `
                <div class="receipt-container">
                    <div class="receipt-header text-center">
                        <img src="images/logocoffee.png" alt="Driftwood Coffee" style="height: 50px; margin-bottom: 15px;">
                        <h2>Driftwood Coffee</h2>
                        <p>Point of Sale Receipt</p>
                        <p><strong>Order #:</strong> ${orderNumber}</p>
                        <p><strong>Date:</strong> ${currentDate}</p>
                        <p><strong>Cashier:</strong> ${$('#cashier_username').text()}</p>
                    </div>

                    <div class="receipt-body">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Price</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
            `;
            
            cart.forEach(item => {
                receiptHTML += `
                    <tr>
                        <td>${item.name}</td>
                        <td class="text-center">${item.quantity}</td>
                        <td class="text-right">₱${item.price.toFixed(2)}</td>
                        <td class="text-right">₱${(item.price * item.quantity).toFixed(2)}</td>
                    </tr>
                `;
            });
            
            receiptHTML += `
                            </tbody>
                        </table>
                    </div>

                    <div class="receipt-summary">
                        <div class="row">
                            <div class="col-8">Subtotal:</div>
                            <div class="col-4 text-right">₱${subtotal.toFixed(2)}</div>
                        </div>
                        <div class="row">
                            <div class="col-8">Tax (10%):</div>
                            <div class="col-4 text-right">₱${tax.toFixed(2)}</div>
                        </div>
                        <div class="row">
                            <div class="col-8">Service Charge (5%):</div>
                            <div class="col-4 text-right">₱${service.toFixed(2)}</div>
                        </div>
                        <hr>
                        <div class="row font-weight-bold">
                            <div class="col-8">Total:</div>
                            <div class="col-4 text-right">₱${total.toFixed(2)}</div>
                        </div>
                    </div>

                    <div class="receipt-footer text-center mt-4">
                        <p><strong>Payment Method:</strong> Cash</p>
                        <p><strong>Order Status:</strong> Completed</p>
                        <p>Thank you for your purchase!</p>
                        <p>Please come again!</p>
                    </div>
                </div>
            `;
            
            $('#receiptContent').html(receiptHTML);
        }

        function printReceipt() {
            const receiptContent = $('#receiptContent').html();
            
            // Create print content with proper styling
            const printContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Driftwood Coffee - Receipt</title>
                    <style>
                        body { 
                            font-family: Arial, sans-serif; 
                            margin: 20px; 
                            padding: 0;
                            background: white;
                        }
                        .receipt-container { 
                            max-width: 400px; 
                            margin: 0 auto; 
                            background: white;
                            padding: 20px;
                            border: 1px solid #ddd;
                        }
                        .receipt-header { 
                            text-align: center; 
                            margin-bottom: 20px; 
                        }
                        .receipt-body { 
                            margin-bottom: 20px; 
                        }
                        .receipt-summary { 
                            margin-bottom: 20px; 
                        }
                        .receipt-footer { 
                            text-align: center; 
                            font-size: 12px; 
                            margin-top: 20px;
                        }
                        table { 
                            width: 100%; 
                            border-collapse: collapse; 
                        }
                        th, td { 
                            padding: 5px; 
                            text-align: left; 
                            border-bottom: 1px solid #eee;
                        }
                        th { 
                            border-bottom: 1px solid #ddd; 
                            background: #f8f9fa;
                        }
                        .text-center { text-align: center; }
                        .text-right { text-align: right; }
                        hr { 
                            border: 1px solid #ddd; 
                            margin: 10px 0; 
                        }
                        @media print {
                            body { margin: 0; }
                            .receipt-container { 
                                border: none; 
                                box-shadow: none;
                            }
                        }
                    </style>
                </head>
                <body>
                    ${receiptContent}
                </body>
                </html>
            `;
            
            // Try to open print window
            try {
                const printWindow = window.open('', '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
                
                if (printWindow) {
                    printWindow.document.write(printContent);
                    printWindow.document.close();
                    
                    // Wait for content to load before printing
                    setTimeout(() => {
                        printWindow.print();
                        printWindow.close();
                    }, 500);
                } else {
                    // Fallback: alert user about popup blocker
                    alert('Please allow popups for this website to print receipts. Alternatively, you can use Ctrl+P to print the receipt.');
                }
            } catch (e) {
                alert('Error opening print window. Please check your browser settings and allow popups for this site.');
            }
        }

        function newOrder() {
            $('#receiptModal').modal('hide');
            // Cart is already cleared, ready for new order
        }
    </script>

    <!-- Order Summary Modal -->
    <div class="modal fade" id="orderSummaryModal" tabindex="-1" role="dialog" aria-labelledby="orderSummaryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderSummaryModalLabel">
                        <i class="fas fa-shopping-cart"></i> Order Summary
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="orderSummaryContent">
                    <!-- Order summary will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-arrow-left"></i> Back to Cart
                    </button>
                    <button type="button" class="btn btn-success" onclick="confirmCheckout()">
                        <i class="fas fa-check"></i> Confirm Checkout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1" role="dialog" aria-labelledby="receiptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="receiptModalLabel">
                        <i class="fas fa-receipt"></i> Order Receipt
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="receiptContent">
                    <!-- Receipt content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printReceipt()">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                    <button type="button" class="btn btn-success" onclick="newOrder()">
                        <i class="fas fa-plus"></i> New Order
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
