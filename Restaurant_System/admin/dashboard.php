<?php
session_start();
include "connections.php";

// Check if admin is logged in
if(!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// Get dashboard statistics
$total_customers = mysqli_num_rows(mysqli_query($link, "SELECT id FROM users"));
$total_food_items = mysqli_num_rows(mysqli_query($link, "SELECT id FROM menu"));
$total_categories = mysqli_num_rows(mysqli_query($link, "SELECT id FROM menu_categories"));
$total_orders = mysqli_num_rows(mysqli_query($link, "SELECT id FROM orders"));

// Pending orders
$pending_orders = mysqli_num_rows(mysqli_query($link, "SELECT id FROM orders WHERE order_status='pending'"));

// Total revenue
$revenue_query = mysqli_query($link, "SELECT SUM(total_amount) as revenue FROM orders WHERE payment_status='paid'");
$revenue_row = mysqli_fetch_assoc($revenue_query);
$total_revenue = $revenue_row['revenue'] ? $revenue_row['revenue'] : 0;

// Recent orders
$recent_orders = mysqli_query($link, "SELECT o.*, u.name as customer_name FROM orders o 
                                       JOIN users u ON o.user_id = u.id 
                                       ORDER BY o.created_at DESC LIMIT 5");

// Get most popular products based on order count
$popular_food_query = "SELECT f.id, f.menu_name, f.menu_description, f.menu_image, f.menu_original_price, f.menu_discount_price, 
                     COUNT(oi.menu_id) as order_count, SUM(oi.quantity) as total_quantity 
                     FROM menu f 
                     LEFT JOIN order_items oi ON f.id = oi.menu_id 
                     GROUP BY f.id, f.menu_name, f.menu_description, f.menu_image, f.menu_original_price, f.menu_discount_price 
                     ORDER BY total_quantity DESC, order_count DESC 
                     LIMIT 3";

// Check if query executes successfully
$popular_food = mysqli_query($link, $popular_food_query);
if (!$popular_food) {
    // Fallback to simple query if the join fails (in case order_items table structure is different)
    $popular_food = mysqli_query($link, "SELECT id, menu_name, menu_description, menu_image, menu_original_price, menu_discount_price FROM menu ORDER BY id DESC LIMIT 3");
}

// Get sales data for chart (monthly, weekly, daily)
$monthly_sales = [];
$weekly_sales = [];
$daily_sales = [];

// Check if created_at column exists in orders table
$check_column = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'created_at'");
if(mysqli_num_rows($check_column) > 0) {
    // Get monthly sales for the current year
    for($i = 1; $i <= 12; $i++) {
        $month = str_pad($i, 2, '0', STR_PAD_LEFT);
        $year = date('Y');
        $sales_query = mysqli_query($link, "SELECT SUM(total_amount) as monthly_sales FROM orders 
                                         WHERE payment_status='paid' 
                                         AND MONTH(created_at) = '$month' 
                                         AND YEAR(created_at) = '$year'");
        $sales_row = mysqli_fetch_assoc($sales_query);
        $monthly_sales[] = $sales_row['monthly_sales'] ? floatval($sales_row['monthly_sales']) : 0;
    }
    

    // Fallback if created_at column doesn't exist
    for($i = 1; $i <= 12; $i++) {
        $monthly_sales[] = rand(5000, 20000); // Random data for demonstration
    }
}

// Removed Popular Food categories code since the section has been removed

// Calculate daily target
$daily_target = 30000; // Set your daily target here
$today = date('Y-m-d');

// Check if the created_at column exists in the orders table
$check_column = mysqli_query($link, "SHOW COLUMNS FROM orders LIKE 'created_at'");

if (mysqli_num_rows($check_column) > 0) {
    $today_sales_query = mysqli_query($link, "SELECT SUM(total_amount) as today_sales 
                                         FROM orders 
                                         WHERE DATE(created_at) = '$today' 
                                         AND payment_status = 'paid'");
} else {
    // Fallback if created_at doesn't exist - just get all paid orders
    $today_sales_query = mysqli_query($link, "SELECT SUM(total_amount) as today_sales 
                                         FROM orders 
                                         WHERE payment_status = 'paid'");
}

$today_sales_data = mysqli_fetch_assoc($today_sales_query);
$today_sales = $today_sales_data['today_sales'] ? floatval($today_sales_data['today_sales']) : 0;
$target_percentage = min(($today_sales / $daily_target) * 100, 100);

// Income targets configuration
$income_targets = [
    'daily' => 1000,    // Change daily target
    'weekly' => 7000,   // Change weekly target
    'monthly' => 30000  // Change monthly target
];

// Get current period dates
$today = date('Y-m-d');
$current_week_start = date('Y-m-d', strtotime('monday this week'));
$current_week_end = date('Y-m-d', strtotime('sunday this week'));
$current_month_start = date('Y-m-01');
$current_month_end = date('Y-m-t');

// Get actual income for different periods
$daily_income_query = mysqli_query($link, "SELECT COALESCE(SUM(total_amount), 0) as income 
                                         FROM orders 
                                         WHERE DATE(created_at) = '$today' 
                                         AND payment_status = 'paid'");
$daily_income = mysqli_fetch_assoc($daily_income_query)['income'] ?? 0;

$weekly_income_query = mysqli_query($link, "SELECT COALESCE(SUM(total_amount), 0) as income 
                                          FROM orders 
                                          WHERE DATE(created_at) BETWEEN '$current_week_start' AND '$current_week_end'
                                          AND payment_status = 'paid'");
$weekly_income = mysqli_fetch_assoc($weekly_income_query)['income'] ?? 0;

$monthly_income_query = mysqli_query($link, "SELECT COALESCE(SUM(total_amount), 0) as income 
                                           FROM orders 
                                           WHERE DATE(created_at) BETWEEN '$current_month_start' AND '$current_month_end'
                                           AND payment_status = 'paid'");
$monthly_income = mysqli_fetch_assoc($monthly_income_query)['income'] ?? 0;

// Calculate target percentages - ensure we have numeric values
$daily_income = floatval($daily_income);
$weekly_income = floatval($weekly_income);
$monthly_income = floatval($monthly_income);

$daily_target_percentage = $income_targets['daily'] > 0 ? min(($daily_income / $income_targets['daily']) * 100, 100) : 0;
$weekly_target_percentage = $income_targets['weekly'] > 0 ? min(($weekly_income / $income_targets['weekly']) * 100, 100) : 0;
$monthly_target_percentage = $income_targets['monthly'] > 0 ? min(($monthly_income / $income_targets['monthly']) * 100, 100) : 0;

include "header.php";
?>

<!-- Dashboard Header -->
<div class="content mt-3">
    <h1 class="mb-4">Dashboard</h1>

    <!-- Stats Cards Row -->
    <div class="row mb-4">
        <!-- Orders Card -->
        <div class="col-sm-6 col-lg-3">
            <div class="card rounded-lg shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-light-pink p-3 mr-3">
                            <i class="fa fa-shopping-cart text-pink"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Orders</h6>
                            <h3 class="mb-0 font-weight-bold"><?php echo number_format($total_orders); ?></h3>
                        </div>
                    </div>
                    <div class="chart-container mt-auto">
                        <img src="assets/images/chart-line-pink.svg" alt="Chart" class="img-fluid" style="max-height: 80px;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Customers Card -->
        <div class="col-sm-6 col-lg-3">
            <div class="card rounded-lg shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-light-purple p-3 mr-3">
                            <i class="fa fa-users text-purple"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Customers</h6>
                            <h3 class="mb-0 font-weight-bold"><?php echo number_format($total_customers); ?></h3>
                        </div>
                    </div>
                    <div class="chart-container mt-auto">
                        <img src="assets/images/chart-line-purple.svg" alt="Chart" class="img-fluid" style="max-height: 80px;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Card -->
        <div class="col-sm-6 col-lg-3">
            <div class="card rounded-lg shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-light-blue p-3 mr-3">
                            <i class="fa fa-cutlery text-blue"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Products</h6>
                            <h3 class="mb-0 font-weight-bold"><?php echo number_format($total_food_items); ?></h3>
                        </div>
                    </div>
                    <div class="chart-container mt-auto">
                        <img src="assets/images/chart-line-blue.svg" alt="Chart" class="img-fluid" style="max-height: 80px;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Income Card -->
        <div class="col-sm-6 col-lg-3">
            <div class="card rounded-lg shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-light-green p-3 mr-3">
                            <i class="fa fa-money text-green"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Income</h6>
                            <h3 class="mb-0 font-weight-bold">₱<?php echo number_format($total_revenue, 2); ?></h3>
                        </div>
                    </div>
                    <div class="chart-container mt-auto">
                        <img src="assets/images/chart-line-green.svg" alt="Chart" class="img-fluid" style="max-height: 80px;">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales Figures Row -->
    <div class="row mb-4">
        <!-- Sales Figures -->
        <div class="col-lg-12">
            <div class="card rounded-lg shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">Sales Figures</h5>
                    </div>
                    <div class="chart-container" style="height: 300px;">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Target and Favorite Items Row -->
    <div class="row mb-4">
        <!-- Daily Target Income -->
        <div class="col-lg-4">
            <div class="card rounded-lg shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">Daily Target Income</h5>
                        <button class="btn btn-sm btn-link text-muted">
                            <i class="fa fa-ellipsis-v"></i>
                        </button>
                    </div>
                    <div class="text-center mb-3">
                        <div class="position-relative d-inline-block">
                            <canvas id="dailyTargetChart" width="200" height="200"></canvas>
                            <div class="position-absolute" style="top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                <h2 class="mb-0"><?php echo round($target_percentage); ?>%</h2>
                            </div>
                        </div>
                    </div>
                    <div class="text-center">
                        <h3 class="mb-1">₱<?php echo number_format($today_sales, 2); ?></h3>
                        <p class="text-muted mb-0">From ₱<?php echo number_format($daily_target, 2); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Most Favorite Items -->
        <div class="col-lg-8">
            <div class="card rounded-lg shadow-sm">
                <div class="card-header bg-white border-0 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Best-Selling Items</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php 
                        // Reset the result pointer to use it again
                        mysqli_data_seek($popular_food, 0);
                        
                        // Use the food items from the database query
                        $count = 0;
                        while($food = mysqli_fetch_assoc($popular_food)): 
                            $count++;
                            // Get food name and description
                            $food_name = isset($food['menu_name']) ? $food['menu_name'] : 'Food Item ' . $count;
                            $description = isset($food['menu_description']) ? $food['menu_description'] : '(Special Item)';
                            // Get the price
                            $price = isset($food['menu_discount_price']) ? $food['menu_discount_price'] : (isset($food['menu_original_price']) ? $food['menu_original_price'] : 10.99 * $count);
                            // Get the order count
                            $order_count = isset($food['order_count']) ? $food['order_count'] : 0;
                            $total_quantity = isset($food['total_quantity']) ? $food['total_quantity'] : 0;
                            // Get image path directly from the food table in the database
                            $image_path = 'assets/images/burger.jpg'; // Default image
                            
                            if(isset($food['menu_image']) && !empty($food['menu_image'])) {
                                // Images are stored in the admin/images/ directory
                                // The menu_image column contains values like 'images/filename.jpg'
                                $image_path = $food['menu_image'];
                            }
                        ?>
                        <div class="col-md-4">
                            <div class="card border-0 mb-3">
                                <div class="position-relative">
                                    <img src="<?php echo $image_path; ?>" class="card-img-top rounded" alt="<?php echo $food_name; ?>" style="height: 150px; object-fit: cover;">
                                    <div class="position-absolute badge bg-success" style="top: 10px; right: 10px;">
                                        <i class="fa fa-shopping-cart"></i> <?php echo $total_quantity; ?>
                                    </div>
                                </div>
                                <div class="card-body px-0 pb-0">
                                    <h6 class="card-title mb-1" style = "margin-left: 10px;"><?php echo $food_name; ?></h6>
                                    <p class="card-text text-muted small mb-2" style = "margin-left: 10px;"><?php echo $description; ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="text-primary mb-0" style = "margin-left: 10px;" >₱<?php echo number_format($price, 2); ?></h5>
                                        <span class="badge bg-info rounded-pill" style = "margin-bottom: 10px; margin-right: 10px;" >Ordered <?php echo $order_count; ?> times</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        
                        <?php if(mysqli_num_rows($popular_food) == 0): ?>
                        <!-- Fallback if no food items are found -->
                        <?php 
                        $food_items = [
                            ['name' => 'Asian Sesame Salad', 'price' => 140.00, 'description' => 'Mixed greens, carrots, mandarin oranges, sesame dressing.', 'quantity' => 7],
                            ['name' => 'Bruschetta', 'price' => 100.00, 'description' => 'Toasted bread topped with fresh tomato, basil, and balsamic.', 'quantity' => 5],
                            ['name' => 'Adobo', 'price' => 85.00, 'description' => 'Traditional Filipino dish with marinated meat.', 'quantity' => 3]
                        ];
                        
                        foreach ($food_items as $item): 
                        ?>
                        <div class="col-md-4">
                            <div class="card border-0 mb-3">
                                <div class="position-relative">
                                    <img src="assets/images/food-<?php echo rand(1,5); ?>.jpg" class="card-img-top rounded" alt="<?php echo $item['name']; ?>" style="height: 150px; object-fit: cover;">
                                    <div class="position-absolute badge bg-success" style="top: 10px; right: 10px;">
                                        <i class="fa fa-shopping-cart"></i> <?php echo $item['quantity']; ?>
                                    </div>
                                </div>
                                <div class="card-body px-0 pb-0">
                                    <h6 class="card-title mb-1"><?php echo $item['name']; ?></h6>
                                    <p class="card-text text-muted small mb-2"><?php echo $item['description']; ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="text-primary mb-0">₱<?php echo number_format($item['price'], 2); ?></h5>
                                        <span class="badge bg-info rounded-pill">Ordered <?php echo rand(2, 6); ?> times</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders and Trending Menus Row -->
    <div class="row">
        <!-- Recent Order Request -->
        <div class="col-lg-12">
            <div class="card rounded-lg shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">Recent Order Request</h5>
                        <button class="btn btn-sm btn-link text-muted">
                            <i class="fa fa-ellipsis-v"></i>
                        </button>
                    </div>
                    <?php if(mysqli_num_rows($recent_orders) > 0): ?>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 80px">Item</th>
                                <th>Customer</th>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Payment</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php 
                        // Reset the pointer to use it again
                        mysqli_data_seek($recent_orders, 0);
                        
                        while($order = mysqli_fetch_assoc($recent_orders)): 
                            // Get the first food item from this order
                            $order_id = $order['id'];
                            $food_image_query = mysqli_query($link, "SELECT f.menu_image, f.menu_name 
                                                                FROM order_items oi 
                                                                JOIN menu f ON oi.menu_id = f.id 
                                                                WHERE oi.order_id = $order_id 
                                                                LIMIT 1");
                            $food_image = "assets/images/food-icon.jpg"; // Default image path
                            $food_name = "Food"; // Default name
                            $is_default_image = true;
                            
                            if(mysqli_num_rows($food_image_query) > 0) {
                                $food_data = mysqli_fetch_assoc($food_image_query);
                                if(!empty($food_data['menu_image'])) {
                                    $food_image = $food_data['menu_image']; // Use the actual food image path directly
                                    $food_name = $food_data['menu_name'];
                                    $is_default_image = false;
                                }
                            }
                            
                            $status_class = '';
                            $status_text = '';
                            switch($order['order_status']) {
                                case 'pending': 
                                    $status_class = 'badge-warning'; 
                                    $status_text = 'Pending';
                                    break;
                                case 'completed': 
                                    $status_class = 'badge-success'; 
                                    $status_text = 'Completed';
                                    break;
                                case 'cancelled': 
                                    $status_class = 'badge-danger'; 
                                    $status_text = 'Cancelled';
                                    break;
                            }
                        ?>
                        <tr>
                            <td>
                                <?php if($food_image == "assets/images/food-icon.jpg"): ?>
                                    <img src="<?php echo $food_image; ?>" class="rounded" width="50" height="50" alt="<?php echo $food_name; ?>" style="object-fit: cover;">
                                <?php else: ?>
                                    <img src="<?php echo $food_image; ?>" class="rounded" width="50" height="50" alt="<?php echo $food_name; ?>" style="object-fit: cover;">
                                <?php endif; ?>
                            </td>
                            <td>
                                <h6 class="mb-0"><?php echo $order['customer_name']; ?></h6>
                            </td>
                            <td>
                                <p class="text-muted mb-0 small">#<?php echo $order['order_number']; ?></p>
                            </td>
                            <td>
                                <p class="text-muted mb-0 small"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                            </td>
                            <td>
                                <span class="badge <?php echo $order['payment_status'] == 'paid' ? 'badge-success' : 'badge-warning'; ?> px-2 py-1"><?php echo ucfirst($order['payment_method']); ?></span>
                            </td>
                            <td>
                                <h6 class="mb-0">₱<?php echo number_format($order['total_amount'], 2); ?></h6>
                            </td>
                            <td>
                                <span class="badge <?php echo $status_class; ?> px-3 py-1"><?php echo $status_text; ?></span>
                            </td>
                            <td>
                            <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-eye" style="font-size: 20px;"></i>
                            </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <p class="mb-0">No recent orders found</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Add Chart.js library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Helper function to get week number
Date.prototype.getWeek = function() {
    var onejan = new Date(this.getFullYear(), 0, 1);
    return Math.ceil((((this - onejan) / 86400000) + onejan.getDay() + 1) / 7);
};

// Format date as DD/MM
function formatDate(daysAgo) {
    const date = new Date();
    date.setDate(date.getDate() - daysAgo);
    return (date.getDate() < 10 ? '0' : '') + date.getDate() + '/' + 
           ((date.getMonth() + 1) < 10 ? '0' : '') + (date.getMonth() + 1);
}

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize sales chart
    // Sales Chart Data
    const monthlyData = {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            type: 'line',
            label: 'Monthly Sales',
            data: <?php echo json_encode(array_map('floatval', $monthly_sales)); ?>,
            borderColor: '#D81B60',
            tension: 0.4,
            pointBackgroundColor: '#D81B60',
            pointRadius: 4,
            pointHoverRadius: 6,
            fill: false
        }, {
            type: 'bar',
            label: 'Monthly Sales',
            data: <?php echo json_encode(array_map('floatval', $monthly_sales)); ?>,
            backgroundColor: '#F8BBD0',
            hoverBackgroundColor: '#D81B60',
            barPercentage: 0.6,
            categoryPercentage: 0.7
        }]
    };

    const weeklyData = {
        labels: [
            'Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6', 'Week 7', 'This Week'
        ],
        datasets: [{
            type: 'line',
            label: 'Weekly Sales',
            data: <?php echo json_encode(array_map('floatval', $weekly_sales)); ?>,
            borderColor: '#D81B60',
            tension: 0.4,
            pointBackgroundColor: '#D81B60',
            pointRadius: 4,
            pointHoverRadius: 6,
            fill: false
        }, {
            type: 'bar',
            label: 'Weekly Sales',
            data: <?php echo json_encode(array_map('floatval', $weekly_sales)); ?>,
            backgroundColor: '#F8BBD0',
            hoverBackgroundColor: '#D81B60',
            barPercentage: 0.6,
            categoryPercentage: 0.7
        }]
    };

    const dailyData = {
        labels: [
            formatDate(13), formatDate(12), formatDate(11), formatDate(10),
            formatDate(9), formatDate(8), formatDate(7), formatDate(6),
            formatDate(5), formatDate(4), formatDate(3), formatDate(2),
            formatDate(1), 'Today'
        ],
        datasets: [{
            type: 'line',
            label: 'Daily Sales',
            data: <?php echo json_encode(array_map('floatval', $daily_sales)); ?>,
            borderColor: '#D81B60',
            tension: 0.4,
            pointBackgroundColor: '#D81B60',
            pointRadius: 4,
            pointHoverRadius: 6,
            fill: false
        }, {
            type: 'bar',
            label: 'Daily Sales',
            data: <?php echo json_encode(array_map('floatval', $daily_sales)); ?>,
            backgroundColor: '#F8BBD0',
            hoverBackgroundColor: '#D81B60',
            barPercentage: 0.6,
            categoryPercentage: 0.7
        }]
    };
    
    // Chart initialization

    // Chart options
    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    drawBorder: false
                },
                ticks: {
                    callback: function(value) {
                        return value >= 1000 ? value / 1000 + 'k' : value;
                    }
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    };

    // Initialize Sales Chart
    const salesCtx = document.getElementById('salesChart');
    if (salesCtx) {
        const salesChart = new Chart(salesCtx, {
            type: 'bar',
            data: monthlyData,
            options: chartOptions
        });

        // Add event listeners for view buttons
        const monthView = document.getElementById('monthView');
        const weekView = document.getElementById('weekView');
        const dayView = document.getElementById('dayView');

        if (monthView) {
            monthView.addEventListener('click', function() {
                setActiveButton(this);
                updateChart('month');
            });
        }

        if (weekView) {
            weekView.addEventListener('click', function() {
                setActiveButton(this);
                updateChart('week');
            });
        }

        if (dayView) {
            dayView.addEventListener('click', function() {
                setActiveButton(this);
                updateChart('day');
            });
        }

        // Function to update chart based on selected view
        function updateChart(view) {
            salesChart.data = view === 'month' ? monthlyData : 
                             view === 'week' ? weeklyData : dailyData;
            salesChart.update();
        }

        // Function to set active button
        function setActiveButton(button) {
            document.querySelectorAll('.btn-group .btn').forEach(btn => {
                btn.classList.remove('active');
            });
            button.classList.add('active');
        }
    }

    // Daily Target Chart
    const dailyTargetCtx = document.getElementById('dailyTargetChart').getContext('2d');
    const dailyTargetChart = new Chart(dailyTargetCtx, {
        type: 'doughnut',
        data: {
            labels: ['Achieved', 'Remaining'],
            datasets: [{
                data: [<?php echo round($target_percentage); ?>, <?php echo 100 - round($target_percentage); ?>],
                backgroundColor: ['#D81B60', '#f0f0f0'],
                borderWidth: 0,
                hoverOffset: 0
            }]
        },
        options: {
            cutout: '75%',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    enabled: false
                }
            }
        }
    });
})
</script>

<?php include "footer.php"; ?>


