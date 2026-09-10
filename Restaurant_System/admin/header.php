<?php
// Dynamic page title based on current page
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Admin System";

switch($current_page) {
    case 'dashboard.php':
        $page_title = "Dashboard - Admin System";
        break;
    case 'display_menu.php':
        $page_title = "View All Products - Admin System";
        break;
    case 'add_new_menu.php':
        $page_title = "Add New Product - Admin System";
        break;
    case 'menu_categories.php':
        $page_title = "Product Categories - Admin System";
        break;
    case 'manage_orders.php':
        $page_title = "Manage Orders - Admin System";
        break;
    case 'order_reports.php':
        $page_title = "Order Reports - Admin System";
        break;
    case 'manage_users.php':
        $page_title = "Manage Users - Admin System";
        break;
    case 'profile.php':
        $page_title = "Admin Profile - Admin System";
        break;
    case 'settings.php':
        $page_title = "Settings - Admin System";
        break;
    default:
        // Keep default title
        break;
}
?>

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="Coffee Shop Management System">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" href="apple-icon.png">
    <link rel="shortcut icon" href="favicon.ico">

    <link rel="stylesheet" href="assets/css/normalize.css">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/css/themify-icons.css">
    <link rel="stylesheet" href="assets/css/flag-icon.min.css">
    <link rel="stylesheet" href="assets/css/cs-skin-elastic.css">
    <link rel="stylesheet" href="assets/scss/style.css">
    <link href="assets/css/lib/vector-map/jqvmap.min.css" rel="stylesheet">
    <link href="assets/css/lib/data-table/dataTables.bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/lib/data-table/buttons.bootstrap.min.css" rel="stylesheet">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>

    <style>
        /* Dashboard Modern Styles */
        .bg-primary-gradient {
            background: linear-gradient(135deg, #2c3e50 0%, #4ca1af 100%);
        }
        
        .bg-success-gradient {
            background: linear-gradient(135deg, #43a047 0%, #66bb6a 100%);
        }
        
        .bg-warning-gradient {
            background: linear-gradient(135deg, #ff9800 0%, #ffb74d 100%);
        }
        
        .bg-danger-gradient {
            background: linear-gradient(135deg, #e53935 0%, #ef5350 100%);
        }
        
        /* Text Colors */
        .text-pink { color: #D81B60 !important; }
        .text-purple { color: #8E24AA !important; }
        .text-blue { color: #3949AB !important; }
        .text-green { color: #43A047 !important; }
        
        /* Background Colors */
        .bg-light-pink { background-color: #FCE4EC !important; }
        .bg-light-purple { background-color: #F3E5F5 !important; }
        .bg-light-blue { background-color: #E8EAF6 !important; }
        
        /* Fix for select/combobox elements */
        select.form-control {
            height: auto !important;
            padding: 8px 12px;
            min-height: 38px;
            appearance: auto !important;
            -webkit-appearance: auto !important;
            -moz-appearance: auto !important;
            background-image: none !important;
            overflow: visible !important;
        }
        
        /* Ensure dropdown options are visible */
        select.form-control option {
            padding: 8px 12px;
            background-color: #fff;
            color: #333;
        }
        .bg-light-green { background-color: #E8F5E9 !important; }
        
        /* Button Styles */
        .btn-pink {
            background-color: #D81B60;
            color: white;
        }
        
        .btn-pink:hover {
            background-color: #C2185B;
            color: white;
        }
        
        .logout-btn {
            display: block;
            padding: 10px 15px;
            margin: 5px;
            font-size: 16px;
            font-weight: 600;
            color: #fff !important;
            background-color: #dc3545;
            border-radius: 4px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        /* Card Styles */
        .card {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-radius: 10px;
            overflow: hidden;
            border: none;
            margin-bottom: 20px;
        }
        
        .card:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            transform: translateY(-3px);
        }
        
        .card-header {
            font-weight: 600;
            letter-spacing: 0.5px;
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .card-title {
            font-weight: 600;
            color: #333;
        }
        
        /* Dashboard Specific */
        .rounded-lg {
            border-radius: 10px !important;
        }
        
        .shadow-sm {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
        }
        
        .chart-container {
            position: relative;
        }
        
        /* Badge Styles */
        .badge {
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 30px;
        }
        
        .badge-warning {
            background-color: #FFF3CD;
            color: #856404;
        }
        
        .badge-success {
            background-color: #D4EDDA;
            color: #155724;
        }
        
        .badge-danger {
            background-color: #F8D7DA;
            color: #721C24;
        }
        
        /* Custom Components */
        .stat-widget-one {
            padding: 20px 15px;
            text-align: center;
        }
        
        .stat-widget-one .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
        
        .stat-widget-one .stat-text {
            font-size: 14px;
            color: #868e96;
            margin-bottom: 5px;
        }
        
        .stat-widget-one .stat-digit {
            font-size: 24px;
            font-weight: 600;
        }
        
        .custom-tab .nav-link.active {
            border-color: #28a745;
            color: #28a745;
        }
        
        .page-title {
            margin-bottom: 30px;
            font-weight: 600;
        }

        
        /* Responsive Fixes */
        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }
            
            h3 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Left Panel -->
    <aside id="left-panel" class="left-panel">
        <nav class="navbar navbar-expand-sm navbar-default">
            <div class="navbar-header">
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#main-menu">
                    <i class="fa fa-bars"></i>
                </button>
                <a class="navbar-brand" href="dashboard.php">Admin</a>
                <a class="navbar-brand hidden" href="dashboard.php">RA</a>
            </div>

            <div id="main-menu" class="main-menu collapse navbar-collapse">
                <ul class="nav navbar-nav sidebar-menu">
                    <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                        <a href="dashboard.php"> 
                            <i class="menu-icon fa fa-dashboard"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <h3 class="menu-title">Product Management</h3>
                    <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'display_menu.php') ? 'active' : ''; ?>">
                        <a href="display_menu.php"> 
                            <i class="menu-icon fa fa-cutlery"></i>
                            <span>All Menu</span>
                        </a>
                    </li>
                    <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'menu_categories.php') ? 'active' : ''; ?>">
                        <a href="menu_categories.php"> 
                            <i class="menu-icon fa fa-list"></i>
                            <span>Categories</span>
                        </a>
                    </li>
                    
                    
                    <h3 class="menu-title">Order Management</h3>
                    <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_orders.php') ? 'active' : ''; ?>">
                        <a href="manage_orders.php"> 
                            <i class="menu-icon fa fa-user-circle"></i>
                            <span>User Orders</span>
                        </a>
                    </li>
                    <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'order_reports.php') ? 'active' : ''; ?>">
                        <a href="order_reports.php"> 
                            <i class="menu-icon fa fa-bar-chart"></i>
                            <span>Order Reports</span>
                        </a>
                    </li>
                    
                    <h3 class="menu-title">System</h3>
                    <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? 'active' : ''; ?>">
                        <a href="manage_users.php"> 
                            <i class="menu-icon fa fa-users"></i>
                            <span>Manage Users</span>
                        </a>
                    </li>
                    <li>
                        <a href="logout.php" class="logout-menu-item" onclick="return confirmLogout();">
                            <i class="menu-icon fa fa-sign-out"></i>
                            <span>Logout</span>
                        </a>

                        <script>
                        function confirmLogout() {
                            return confirm("Are you sure you want to log out?");
                        }
                        </script>
                    </li>
                </ul>
            </div>
        </nav>
    </aside>
    <style>
    /* Modern Sidebar Styling - Inspired by the reference design */
    .left-panel {
        background: #ffffff;
        box-shadow: 2px 0 20px rgba(0,0,0,0.1);
    }
    
    .navbar-default {
        background: transparent;
    }
    
    .sidebar-menu {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 5px;
        padding: 10px;
    }
    
    .sidebar-menu li {
        width: 100%;
        margin-bottom: 5px;
    }
    
    .sidebar-menu li a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        border-radius: 10px;
        transition: all 0.3s ease;
        font-weight: 500;
        color: #444;
    }
    
    .sidebar-menu li a:hover {
        box-shadow: inset 0 0 5px rgba(98, 0, 238, 0.1);
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        background-color:rgb(0, 0, 0);
        padding: 10px 15px;
    }
    
    .sidebar-menu li.active a {
        background-color:rgb(0, 0, 0);
        box-shadow: 0 4px 10px rgba(117, 117, 117, 0.3);
        padding: 10px 15px;
    }
    
    .sidebar-menu .menu-icon {
        font-size: 18px;
        width: 24px;
        text-align: center;
        transition: all 0.3s ease;
    }
    
    .sidebar-menu li a span {
        font-size: 15px;
    }
    
    .sidebar-menu .menu-title {
        color:rgb(255, 255, 255);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin: 15px 0 10px 10px;
        font-weight: 600;
    }
    
    .logout-menu-item {
        background: #fff0f0 !important;
        color: #d32f2f !important;
        margin-top: 15px;
    }
    
    .logout-menu-item:hover {
        background: linear-gradient(135deg, #d32f2f 0%, #ff6659 100%) !important;
        color: white !important;
    }
    
    /* Remove the old logout button styling */
    .logout-btn {
        display: none;
    }
</style>

    <!-- /#left-panel -->

    <!-- Right Panel -->
    <div id="right-panel" class="right-panel">
        <!-- Header-->
        <header id="header" class="header">
            <div class="header-menu">
                <div class="col-sm-7">
                    <div class="header-left">

                    </div>
                </div>

                <div class="col-sm-5">
                    <div class="user-area dropdown float-right">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <img class="user-avatar rounded-circle" src="images/admin.jfif" alt="User Avatar">
                        </a>
                    </div>
                </div>
            </div>
        </header>
        <!-- /header -->


        <div class="content mt-3">