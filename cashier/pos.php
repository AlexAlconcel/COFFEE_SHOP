<?php
session_start();
include "../admin/connections.php";
require_once __DIR__ . '/../includes/menu_inventory.php';
require_once __DIR__ . '/../includes/pos_orders_helper.php';
require_once __DIR__ . '/includes/cashier_auth.php';

menu_inventory_ensure_schema($link);
pos_orders_ensure_schema($link);

$page_title = 'Point of Sale - Driftwood Coffee';

// Get all menu items (availability checked per product/size)
$menu_query = "SELECT * FROM menu ORDER BY menu_category ASC, menu_name ASC";
$menu_result = mysqli_query($link, $menu_query);

// Get categories
$cat_query = "SELECT DISTINCT menu_category FROM menu WHERE menu_category != '' ORDER BY menu_category ASC";
$cat_result = mysqli_query($link, $cat_query);

include __DIR__ . '/includes/cashier_layout_head.php';
?>
<style>
        :root {
            --primary-brown: #8B6F47;
            --dark-brown: #5d4e37;
            --light-brown: #a89f91;
            --cream: #F6F1EB;
            --accent-brown: #6d5638;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #F6F1EB;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Navbar */
        .navbar-custom {
            background: #fff;
            box-shadow: 0 2px 8px rgba(93, 78, 55, 0.1);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: #4a3f35 !important;
        }

        .navbar-custom .btn-outline-primary {
            border-color: #8B6F47;
            color: #8B6F47;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .navbar-custom .btn-outline-primary:hover {
            background: #8B6F47;
            color: #fff;
        }

        .navbar-custom .btn-outline-danger {
            border-color: #dc3545;
            color: #dc3545;
            border-radius: 8px;
            font-weight: 500;
        }

        .navbar-custom .btn-outline-danger:hover {
            background: #dc3545;
            color: #fff;
        }

        .navbar-text {
            color: #5d4e37;
            font-weight: 500;
        }

        .main-container {
            padding: 24px;
            max-width: 1800px;
            margin: 0 auto;
        }

        .card-custom {
            background: #fff;
            border: none;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(93, 78, 55, 0.08);
            transition: all 0.3s ease;
        }

        .card-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(93, 78, 55, 0.12);
        }

        .category-btn {
            background: #8B6F47;
            color: white;
            border: none;
            border-radius: 25px;
            padding: 10px 24px;
            margin: 5px;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 14px;
        }

        .category-btn:hover, .category-btn.active {
            background: #6d5638;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(139, 111, 71, 0.3);
        }

        /* Category Dropdown */
        .category-dropdown {
            min-width: 320px;
            max-width: 100%;
            width: auto;
            height: 48px;
            border: 2px solid #e0d5c7;
            border-radius: 10px;
            padding: 12px 20px;
            font-weight: 500;
            color: #5d4e37;
            background: white;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 16px;
            line-height: 1.5;
        }

        .category-dropdown:focus {
            border-color: #8B6F47;
            box-shadow: 0 0 0 0.2rem rgba(139, 111, 71, 0.2);
            outline: none;
        }

        .category-dropdown option {
            padding: 12px;
            color: #5d4e37;
            font-size: 15px;
        }

        @media (max-width: 768px) {
            .category-dropdown {
                min-width: 100%;
            }
        }

        .product-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            margin: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid #f0ebe3;
            height: 220px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .product-card:hover {
            border-color: #8B6F47;
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(139, 111, 71, 0.2);
        }

        .product-card.selected {
            border-color: var(--success-color);
            background: linear-gradient(135deg, #f8fff8 0%, #e8f5e8 100%);
        }

        .product-image {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 12px;
            margin: 0 auto 12px;
            border: 2px solid #f0ebe3;
        }

        .product-name {
            font-weight: 600;
            color: #4a3f35;
            margin-bottom: 8px;
            font-size: 15px;
        }

        .product-price {
            color: #8B6F47;
            font-weight: bold;
            font-size: 17px;
        }

        .cart-item {
            background: #faf8f5;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            border-left: 4px solid #8B6F47;
            animation: slideIn 0.3s ease;
            transition: all 0.3s ease;
        }

        .cart-item:hover {
            background: #f5f2ed;
            box-shadow: 0 2px 8px rgba(139, 111, 71, 0.1);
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

        .cart-item strong {
            color: #4a3f35;
        }

        .cart-item small {
            color: #8B6F47;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .quantity-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: bold;
        }

        .quantity-btn:hover {
            transform: scale(1.15);
        }

        .quantity-btn.minus {
            background: var(--danger-color);
            color: white;
        }

        .quantity-btn.plus {
            background: var(--success-color);
            color: white;
        }

        .quantity-controls span {
            font-weight: 600;
            color: #4a3f35;
            min-width: 30px;
            text-align: center;
        }

        .total-section {
            background: linear-gradient(135deg, #8B6F47 0%, #6d5638 100%);
            color: white;
            border-radius: 12px;
            padding: 20px;
        }

        .total-section hr {
            border-color: rgba(255,255,255,0.3);
        }

        .checkout-btn {
            background: var(--success-color);
            border: none;
            border-radius: 10px;
            padding: 14px 30px;
            font-weight: 700;
            transition: all 0.3s ease;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .checkout-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(40, 167, 69, 0.3);
        }

        .clear-btn {
            background: var(--danger-color);
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            transition: all 0.3s ease;
            color: white;
            font-weight: 600;
        }

        .clear-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(220, 53, 69, 0.3);
        }

        .search-box {
            background: white;
            border-radius: 10px;
            border: 2px solid #e0d5c7;
            padding: 10px 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .search-box:focus {
            border-color: #8B6F47;
            box-shadow: 0 0 0 0.2rem rgba(139, 111, 71, 0.2);
            outline: none;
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
            background: rgba(93, 78, 55, 0.7);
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
            background: #fff;
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(93, 78, 55, 0.3);
            overflow: hidden;
            max-width: 800px;
            width: 100%;
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .modal-content:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 70px rgba(93, 78, 55, 0.4);
        }

        .modal-header {
            background: linear-gradient(135deg, #8B6F47 0%, #6d5638 100%);
            color: white;
            border: none;
            padding: 20px 30px;
            border-radius: 16px 16px 0 0;
        }

        .modal-title {
            font-weight: 600;
            font-size: 1.5rem;
            margin: 0;
        }

        .modal-header .close {
            color: white;
            opacity: 0.9;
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
            background: #faf8f5;
            border: none;
            padding: 20px 30px;
            border-radius: 0 0 16px 16px;
        }

        /* Order Summary Specific Styles */
        .order-summary-container {
            animation: fadeInUp 0.5s ease;
        }

        .alert-info {
            background: linear-gradient(135deg, #fff8e1 0%, #ffe8cc 100%);
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 25px;
            color: #5d4e37;
            box-shadow: 0 2px 8px rgba(139, 111, 71, 0.1);
        }

        .order-items h6, .order-summary-totals h6, .payment-section h6 {
            color: #4a3f35;
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #8B6F47;
        }

        .payment-section {
            background: #faf8f5;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            border: 2px solid #f0ebe3;
        }

        .payment-section .form-control {
            border-radius: 10px;
            font-weight: 600;
            text-align: right;
            border: 2px solid #e0d5c7;
        }

        .payment-section .form-control:focus {
            border-color: #8B6F47;
            box-shadow: 0 0 0 0.2rem rgba(139, 111, 71, 0.2);
        }

        .change-display {
            font-size: 1.25rem;
            font-weight: bold;
            color: #8B6F47;
        }

        .change-display.insufficient {
            color: var(--danger-color);
        }

        /* Checkout confirmation modal */
        .confirm-checkout-body {
            text-align: center;
        }

        .confirm-checkout-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #fff8e1 0%, #ffe8cc 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #8B6F47;
        }

        .confirm-checkout-message {
            font-size: 1.1rem;
            color: #4a3f35;
            margin-bottom: 25px;
        }

        .confirm-checkout-details {
            background: #faf8f5;
            border-radius: 12px;
            padding: 20px 25px;
            text-align: left;
            margin-bottom: 20px;
            border: 2px solid #f0ebe3;
        }

        .confirm-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0ebe3;
        }

        .confirm-detail-row:last-child {
            border-bottom: none;
        }

        .confirm-detail-row.highlight {
            background: rgba(40, 167, 69, 0.08);
            margin: 0 -10px;
            padding: 12px 10px;
            border-radius: 10px;
            border-bottom: none;
        }

        .confirm-detail-row .label {
            color: #8B6F47;
            font-weight: 500;
        }

        .confirm-detail-row .value {
            font-weight: 600;
            color: #4a3f35;
        }

        .confirm-detail-row.highlight .value {
            color: var(--success-color);
            font-size: 1.15rem;
        }

        .confirm-checkout-warning {
            background: linear-gradient(135deg, #fff8e1 0%, #ffe8cc 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 15px;
            color: #5d4e37;
            font-size: 0.9rem;
            margin: 0;
        }

        .table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(93, 78, 55, 0.08);
        }

        .table thead th {
            background: #8B6F47;
            color: white;
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table tbody td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0ebe3;
            vertical-align: middle;
            color: #5d4e37;
        }

        .table tbody tr:hover {
            background: #faf8f5;
        }

        .order-summary-totals .row {
            padding: 8px 0;
            border-bottom: 1px solid #f0ebe3;
        }

        .order-summary-totals .row:last-of-type {
            border-bottom: none;
            padding-top: 15px;
            font-size: 1.2rem;
        }

        /* Receipt Container Styles */
        .receipt-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(93, 78, 55, 0.08);
            animation: fadeInUp 0.5s ease;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #8B6F47;
        }

        .receipt-header h2 {
            color: #8B6F47;
            margin-bottom: 10px;
            font-family: 'Playfair Display', serif;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0d5c7;
            color: #8B6F47;
            font-size: 14px;
        }

        /* Modal Button Styles */
        .modal-footer .btn {
            border-radius: 10px;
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
            background: linear-gradient(135deg, #8B6F47 0%, #6d5638 100%);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .badge-danger {
            background: var(--danger-color);
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        /* Animations */
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.9);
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

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f0ebe3;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: #8B6F47;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #6d5638;
        }

        /* Responsive Modal */
        @media (max-width: 768px) {
            .modal-dialog {
                padding: 10px;
            }
            
            .modal-content {
                border-radius: 12px;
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

            .main-container {
                padding: 16px;
            }

            .product-card {
                height: 200px;
            }

            #cartPanel {
                position: relative;
                top: 0;
                max-height: none;
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Main Content -->
    <div class="row">
            <!-- Products Section -->
            <div class="col-lg-8">
                <div class="card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <input type="text" id="searchInput" class="form-control search-box" placeholder="Search products..." style="width: 300px;">
                    </div>

                    <!-- Category Filter -->
                    <div class="mb-4 d-flex align-items-center" id="categoryFilter">
                        <label for="categorySelect" class="mr-3 mb-0" style="font-weight: 600; color: #5d4e37;">
                            <i class="fas fa-filter"></i> Filter by Category:
                        </label>
                        <select id="categorySelect" class="form-control category-dropdown">
                            <option value="all">All Categories</option>
                            <?php 
                            // Define custom order for categories
                            $category_order = [
                                'Brewed & Drip Coffee',
                                'Cold Brew & Iced Coffee',
                                'Espresso-Based Drinks',
                                'Food & Pastries',
                                'Non-Coffee Beverages'
                            ];
                            
                            // Get all categories from database
                            mysqli_data_seek($cat_result, 0);
                            $categories = [];
                            while ($cat_row = mysqli_fetch_assoc($cat_result)) {
                                $categories[] = $cat_row['menu_category'];
                            }
                            
                            // Display categories in custom order
                            foreach ($category_order as $ordered_cat) {
                                if (in_array($ordered_cat, $categories)) {
                                    echo '<option value="' . strtolower($ordered_cat) . '">' . htmlspecialchars($ordered_cat) . '</option>';
                                }
                            }
                            
                            // Display any remaining categories not in the custom order
                            foreach ($categories as $cat) {
                                if (!in_array($cat, $category_order)) {
                                    echo '<option value="' . strtolower($cat) . '">' . htmlspecialchars($cat) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <!-- Products Grid -->
                    <div class="row" id="productsContainer">
                        <?php 
                        mysqli_data_seek($menu_result, 0); // Reset result pointer
                        while ($row = mysqli_fetch_assoc($menu_result)): 
                            $uses_sizes = menu_item_uses_sizes($link, $row['id']);
                            $sizes = $uses_sizes ? menu_get_sizes($link, $row['id']) : [];
                            $is_available = menu_is_available($link, $row['id']);
                            $unit_price = menu_get_item_unit_price($link, $row['id']);
                            $from_price = $uses_sizes && !empty($sizes) ? min(array_column($sizes, 'price')) : $unit_price;
                            $sizes_json = htmlspecialchars(json_encode($sizes), ENT_QUOTES, 'UTF-8');
                        ?>
                            <div class="col-md-3 col-sm-6 product-item" 
                                 data-category="<?php echo strtolower($row['menu_category']); ?>"
                                 data-name="<?php echo strtolower($row['menu_name']); ?>">
                                <div class="product-card" style="position:relative;<?php echo $is_available ? '' : 'opacity:0.55;'; ?>"
                                     onclick="handleProductClick(<?php echo (int)$row['id']; ?>, <?php echo htmlspecialchars(json_encode($row['menu_name']), ENT_QUOTES); ?>, <?php echo $is_available ? 'true' : 'false'; ?>, <?php echo $uses_sizes ? 'true' : 'false'; ?>, <?php echo $sizes_json; ?>, <?php echo $unit_price; ?>)">
                                    <div>
                                        <img src="../admin/<?php echo $row['menu_image']; ?>" alt="<?php echo htmlspecialchars($row['menu_name']); ?>" class="product-image">
                                        <div class="product-name"><?php echo htmlspecialchars($row['menu_name']); ?></div>
                                    </div>
                                    <?php if (!$is_available): ?><span class="badge badge-danger" style="position:absolute;top:8px;right:8px;">Unavailable</span><?php endif; ?>
                                    <div class="product-price"><?php echo $uses_sizes ? 'from ' : ''; ?>₱<?php echo number_format($from_price, 2); ?><?php echo $uses_sizes ? '' : ' / pc'; ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Cart Section -->
            <div class="col-lg-4">
                <div id="cartPanel" class="card-custom p-4" style="position: sticky; top: 80px; max-height: calc(100vh - 100px); overflow-y: auto; z-index: 100;">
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

                    <!-- Cart notices (empty cart, etc.) -->
                    <div id="cartNoticeSlot"></div>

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

    <!-- Size Selection Modal -->
    <div class="modal fade" id="posSizeModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Select size</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body" id="posSizeModalBody"></div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <?php $app_dialog_base = '../assets'; include __DIR__ . '/../includes/app-dialog-footer.php'; ?>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<?php include __DIR__ . '/includes/cashier_layout_foot.php'; ?>

    <script>
        let cart = [];
        let currentCategory = 'all';

        // Category Filter - Dropdown
        $('#categorySelect').on('change', function() {
            currentCategory = $(this).val();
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

        let pendingProduct = null;

        function handleProductClick(id, name, isAvailable, usesSizes, sizes, unitPrice) {
            if (!isAvailable) {
                AppDialog.toast('This item is unavailable (out of stock).', 'warning', 4500, { anchor: '#cartNoticeSlot' });
                return;
            }
            if (usesSizes && sizes && sizes.length) {
                openSizeModal(id, sizes, name, true);
            } else {
                addToCart(id, name, parseFloat(unitPrice), 'medium', false);
            }
        }

        function openSizeModal(id, sizes, name, isAvailable) {
            if (!isAvailable) {
                AppDialog.toast('This item is unavailable (ingredients out of stock).', 'warning', 4500, { anchor: '#cartNoticeSlot' });
                return;
            }
            pendingProduct = { id: id, name: name, sizes: sizes };
            let html = '<p class="mb-3"><strong>' + name + '</strong> — choose size:</p><div class="list-group">';
            sizes.forEach(function(sz) {
                const dis = sz.available ? '' : ' disabled';
                const label = sz.label + ' — ₱' + parseFloat(sz.price).toFixed(2) + (sz.available ? '' : ' (Unavailable)');
                html += '<button type="button" class="list-group-item list-group-item-action pos-size-pick" data-size="' + sz.size + '" data-price="' + sz.price + '"' + dis + '>' + label + '</button>';
            });
            html += '</div>';
            $('#posSizeModalBody').html(html);
            $('#posSizeModal').modal('show');
        }

        $(document).on('click', '.pos-size-pick', function() {
            if (!pendingProduct || $(this).prop('disabled')) return;
            addToCart(pendingProduct.id, pendingProduct.name, parseFloat($(this).data('price')), $(this).data('size'), true);
            $('#posSizeModal').modal('hide');
            pendingProduct = null;
        });

        function addToCart(id, name, price, size, usesSizes) {
            usesSizes = usesSizes === true;
            size = size || 'medium';
            const key = usesSizes ? (id + '_' + size) : (id + '_piece');
            const existingItem = cart.find(item => item.cartKey === key);
            
            if (existingItem) {
                existingItem.quantity++;
            } else {
                cart.push({
                    cartKey: key,
                    id: id,
                    name: name,
                    price: price,
                    size: size,
                    usesSizes: usesSizes,
                    quantity: 1
                });
            }
            
            updateCartDisplay();
        }

        function removeFromCart(cartKey) {
            cart = cart.filter(item => item.cartKey !== cartKey);
            updateCartDisplay();
        }

        function updateQuantity(cartKey, change) {
            const item = cart.find(item => item.cartKey === cartKey);
            if (item) {
                item.quantity += change;
                if (item.quantity <= 0) {
                    removeFromCart(cartKey);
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
                                    <strong>${item.name}</strong> <small class="text-muted">(${item.usesSizes ? item.size.charAt(0).toUpperCase() + item.size.slice(1) : 'per piece'})</small><br>
                                    <small>₱${item.price.toFixed(2)} each</small>
                                </div>
                                <div class="quantity-controls">
                                    <button class="quantity-btn minus" onclick="updateQuantity('${item.cartKey}', -1)">-</button>
                                    <span class="mx-2">${item.quantity}</span>
                                    <button class="quantity-btn plus" onclick="updateQuantity('${item.cartKey}', 1)">+</button>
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
            if (cart.length === 0) {
                AppDialog.toast('Your cart is already empty.', 'warning', 4500, { anchor: '#cartNoticeSlot' });
                return;
            }

            AppDialog.confirm('Are you sure you want to clear the cart?', { confirmText: 'Yes, Clear Cart' }).then(function(ok) {
                if (ok) {
                    cart = [];
                    updateCartDisplay();
                }
            });
        }

        function checkout() {
            if (cart.length === 0) {
                AppDialog.toast('Please add items to cart first', 'warning', 4500, { anchor: '#cartNoticeSlot' });
                return;
            }
            
            // Show order summary modal first
            showOrderSummary();
        }

        let currentOrderTotal = 0;
        let pendingCheckout = null;

        function formatMoney(amount) {
            return '₱' + (Math.round(amount * 100) / 100).toFixed(2);
        }

        function showOrderSummary() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const tax = subtotal * 0.10;
            const service = subtotal * 0.05;
            const total = subtotal + tax + service;
            currentOrderTotal = total;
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

                    <div class="payment-section">
                        <h6><i class="fas fa-money-bill-wave"></i> Cash Payment</h6>
                        <div class="form-group mb-3">
                            <label for="cashPaid"><i class="fas fa-hand-holding-usd"></i> Cash Paid by Customer</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">₱</span>
                                </div>
                                <input type="number" class="form-control" id="cashPaid" min="0" max="999999.99" step="0.01"
                                       placeholder="0.00" oninput="updateChange()">
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="col-8"><strong>Change:</strong></div>
                            <div class="col-4 text-right change-display" id="changeAmount">₱0.00</div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#orderSummaryContent').html(summaryHTML);
            $('#orderSummaryModal').modal('show');
            setTimeout(function() { $('#cashPaid').focus(); }, 300);
        }

        function updateChange() {
            const cashPaid = Math.round((parseFloat($('#cashPaid').val()) || 0) * 100) / 100;
            const change = Math.round((cashPaid - currentOrderTotal) * 100) / 100; // Round to avoid -0.00
            const changeEl = $('#changeAmount');

            if (change < 0) {
                // Insufficient payment
                changeEl.text('₱' + change.toFixed(2) + ' (insufficient)').addClass('insufficient');
            } else if (change === 0) {
                // Exact amount
                changeEl.text('₱0.00').removeClass('insufficient');
            } else {
                // Has change
                changeEl.text('₱' + change.toFixed(2)).removeClass('insufficient');
            }
        }

        function confirmCheckout() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const tax = subtotal * 0.10;
            const service = subtotal * 0.05;
            const total = Math.round((subtotal + tax + service) * 100) / 100;
            const cashPaid = Math.round((parseFloat($('#cashPaid').val()) || 0) * 100) / 100;
            const changeAmount = Math.max(0, Math.round((cashPaid - total) * 100) / 100);

            if (!cashPaid || cashPaid <= 0) {
                AppDialog.alert('Please enter the cash amount paid by the customer.', { type: 'warning', onClose: function() { $('#cashPaid').focus(); } });
                return;
            }

            if (cashPaid < total) {
                AppDialog.alert('Cash paid (' + formatMoney(cashPaid) + ') is less than the total amount (' + formatMoney(total) + ').', { type: 'warning', onClose: function() { $('#cashPaid').focus(); } });
                return;
            }

            const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0);

            pendingCheckout = {
                subtotal, tax, service, total, cashPaid, changeAmount, itemCount
            };

            showCheckoutConfirmModal();
        }

        function showCheckoutConfirmModal() {
            const data = pendingCheckout;
            if (!data) return;

            $('#confirmItemCount').text(data.itemCount);
            $('#confirmTotal').text(formatMoney(data.total));
            $('#confirmCashPaid').text(formatMoney(data.cashPaid));
            $('#confirmChange').text(formatMoney(data.changeAmount));

            $('#orderSummaryModal').one('hidden.bs.modal', function() {
                $('#checkoutConfirmModal').modal('show');
            }).modal('hide');
        }

        function cancelCheckoutConfirm() {
            $('#checkoutConfirmModal').one('hidden.bs.modal', function() {
                $('#orderSummaryModal').modal('show');
            }).modal('hide');
        }

        function processConfirmedCheckout() {
            const data = pendingCheckout;
            if (!data) return;

            $('#checkoutConfirmModal').modal('hide');

            const checkoutBtn = document.querySelector('.checkout-btn');
            checkoutBtn.disabled = true;
            checkoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            $.ajax({
                url: 'receipt.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    cart: JSON.stringify(cart),
                    subtotal: data.subtotal.toFixed(2),
                    tax: data.tax.toFixed(2),
                    service: data.service.toFixed(2),
                    total: data.total.toFixed(2),
                    cash_paid: data.cashPaid.toFixed(2),
                    change_amount: data.changeAmount.toFixed(2)
                },
                success: function(response) {
                    if (!response || !response.success) {
                        AppDialog.alert((response && response.error) ? response.error : 'Error processing order. Please try again.', { type: 'error' });
                        checkoutBtn.disabled = false;
                        checkoutBtn.innerHTML = '<i class="fas fa-credit-card"></i> Checkout';
                        $('#orderSummaryModal').modal('show');
                        return;
                    }

                    const savedCart = cart.slice();
                    generateReceiptHTML(
                        savedCart,
                        data.subtotal,
                        data.tax,
                        data.service,
                        data.total,
                        data.cashPaid,
                        data.changeAmount,
                        response.order_number
                    );

                    cart = [];
                    pendingCheckout = null;
                    updateCartDisplay();
                    checkoutBtn.disabled = false;
                    checkoutBtn.innerHTML = '<i class="fas fa-credit-card"></i> Checkout';

                    $('#receiptModal').modal('show');
                },
                error: function(xhr) {
                    let message = 'Error processing order. Please try again.';
                    try {
                        const err = JSON.parse(xhr.responseText);
                        if (err && err.error) {
                            message = err.error;
                        }
                    } catch (e) { /* ignore */ }
                    AppDialog.alert(message, { type: 'error' });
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

        function generateReceiptHTML(cart, subtotal, tax, service, total, cashPaid, changeAmount, orderNumber) {
            orderNumber = orderNumber || ('POS-' + new Date().getTime().toString().slice(-6));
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
                        <div class="row mt-2">
                            <div class="col-8">Cash Paid:</div>
                            <div class="col-4 text-right">₱${cashPaid.toFixed(2)}</div>
                        </div>
                        <div class="row font-weight-bold text-success">
                            <div class="col-8">Change:</div>
                            <div class="col-4 text-right">₱${changeAmount.toFixed(2)}</div>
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
                <!-- POS Specific Styles -->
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
                    AppDialog.alert('Please allow popups for this website to print receipts. Alternatively, you can use Ctrl+P to print the receipt.', { type: 'warning' });
                }
            } catch (e) {
                AppDialog.alert('Error opening print window. Please check your browser settings and allow popups for this site.', { type: 'error' });
            }
        }

        function newOrder() {
            $('#receiptModal').modal('hide');
            // Cart is already cleared, ready for new order
        }
    </script>

    <!-- Checkout Confirmation Modal -->
    <div class="modal fade" id="checkoutConfirmModal" tabindex="-1" role="dialog" aria-labelledby="checkoutConfirmModalLabel" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="checkoutConfirmModalLabel">
                        <i class="fas fa-clipboard-check"></i> Confirm Order
                    </h5>
                    <button type="button" class="close" onclick="cancelCheckoutConfirm()" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body confirm-checkout-body">
                    <div class="confirm-checkout-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <p class="confirm-checkout-message">
                        Are you sure you want to process this order?
                    </p>
                    <div class="confirm-checkout-details">
                        <div class="confirm-detail-row">
                            <span class="label"><i class="fas fa-box"></i> Items</span>
                            <span class="value" id="confirmItemCount">0</span>
                        </div>
                        <div class="confirm-detail-row">
                            <span class="label"><i class="fas fa-receipt"></i> Total Amount</span>
                            <span class="value" id="confirmTotal">₱0.00</span>
                        </div>
                        <div class="confirm-detail-row">
                            <span class="label"><i class="fas fa-hand-holding-usd"></i> Cash Paid</span>
                            <span class="value" id="confirmCashPaid">₱0.00</span>
                        </div>
                        <div class="confirm-detail-row highlight">
                            <span class="label"><i class="fas fa-coins"></i> Change</span>
                            <span class="value" id="confirmChange">₱0.00</span>
                        </div>
                    </div>
                    <p class="confirm-checkout-warning mb-0">
                        <i class="fas fa-exclamation-triangle"></i>
                        This action cannot be undone.
                    </p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" onclick="cancelCheckoutConfirm()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-success px-4" onclick="processConfirmedCheckout()">
                        <i class="fas fa-check"></i> Yes, Process Order
                    </button>
                </div>
            </div>
        </div>
    </div>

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
