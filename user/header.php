<?php
// Only start session if one doesn't already exist
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../admin/connections.php';
require_once __DIR__ . '/../includes/online_orders_helper.php';
online_orders_ensure_schema($link);

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

// Get cart count and orders awaiting receipt confirmation
$cart_count = 0;
$orders_awaiting_count = 0;
if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $res = mysqli_query($link, "SELECT SUM(quantity) as cart_count FROM cart WHERE user_id = '$user_id'");
    $row = mysqli_fetch_array($res);
    $cart_count = $row['cart_count'] ? $row['cart_count'] : 0;
    $orders_awaiting_count = online_orders_awaiting_receive_count($link, $user_id);
}

// Dynamic page title based on current page
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Driftwood Coffee | Home";

switch($current_page) {
    case 'index.php':
        $page_title = "Driftwood Coffee | Home";
        break;
    case 'menu.php':
        $page_title = "Menu - Driftwood Coffee";
        break;
    case 'about.php':
        $page_title = "About Us - Driftwood Coffee";
        break;
    case 'cart.php':
        $page_title = "Shopping Cart - Driftwood Coffee";
        break;
    case 'profile.php':
        $page_title = "My Profile - Driftwood Coffee";
        break;
    case 'favorites.php':
        $page_title = "My Favorites - Driftwood Coffee";
        break;
    case 'orders.php':
        $page_title = "My Orders - Driftwood Coffee";
        break;
    case 'login.php':
        $page_title = "Login - Driftwood Coffee";
        break;
    case 'register.php':
        $page_title = "Register - Driftwood Coffee";
        break;
    case 'checkout.php':
        $page_title = "Checkout - Driftwood Coffee";
        break;
    default:
        // Keep default title
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo $page_title; ?></title>
    <!-- Stylesheets -->
    <link href="assets/css/bootstrap.css" rel="stylesheet">
    <link href="assets/vendors/flat-icon/flaticon.css" rel="stylesheet">
    <!-- Rev slider css -->
    <link href="assets/vendors/revolution/css/settings.css" rel="stylesheet">
    <link href="assets/vendors/revolution/css/layers.css" rel="stylesheet">
    <link href="assets/vendors/revolution/css/navigation.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/responsive.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@400;600;700&amp;family=Open+Sans:wght@400;600;700;800&amp;family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,700&amp;family=Poppins:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <?php $app_dialog_base = '../assets'; include __DIR__ . '/../includes/app-dialog.php'; ?>
    <!-- Responsive -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <style>
    .main-header .social-box .orders-nav-link {
        position: relative;
        display: inline-block;
        padding-right: 8px;
    }
    .main-header .social-box .orders-nav-badge {
        position: absolute;
        top: -8px;
        right: -14px;
        min-width: 20px;
        height: 20px;
        font-size: 11px;
        line-height: 20px;
        border-radius: 50%;
        text-align: center;
        padding: 0 4px;
    }

    /* Remove the shadow gradient below the header on ALL pages */
    .main-header .header-upper:after {
        display: none !important;
    }

    /* Sticky Header Fixes */
    .sticky-header {
        background: linear-gradient(180deg, #5c4536 0%, #4a3728 55%, #3d2e22 100%) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        padding: 8px 0 !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        z-index: 99999 !important;
    }

    /* Increase navigation font size in sticky header */
    .sticky-header .navigation > li > a {
        font-size: 16px !important;
        font-weight: 500 !important;
        padding: 10px 20px !important;
        color: #fff !important;
    }

    .sticky-header .navigation > li > a:hover {
        color: #fcc462 !important;
    }

    /* Ensure sticky header stays on top of everything */
    .main-header.fixed-header .sticky-header {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        z-index: 99999 !important;
        background: linear-gradient(180deg, #5c4536 0%, #4a3728 55%, #3d2e22 100%);
    }

    /* Adjust logo size in sticky header */
    .sticky-header .logo {
        flex-shrink: 0;
    }

    .sticky-header .logo img {
        max-height: 70px !important;
        width: auto !important;
    }

    /* Push navigation to the right and add proper spacing */
    .sticky-header .auto-container {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        padding: 0 40px !important;
    }

    .sticky-header .logo.pull-left {
        margin-right: auto;
    }

    .sticky-header .right-col {
        display: flex !important;
        align-items: center !important;
        margin-left: auto !important;
        flex: 1 !important;
        justify-content: flex-end !important;
    }

    .sticky-header .navigation {
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
    }

    /* Make sure sticky header is always visible when scrolling */
    .sticky-header.animated.slideInDown {
        animation-duration: 0.5s;
    }

    /* Add Order Now section to sticky header */
    .sticky-header .order-info {
        display: inline-block;
        margin-left: 30px;
        color: #fcc462;
        font-size: 14px;
        font-weight: 600;
        text-align: right;
    }

    .sticky-header .order-info span {
        display: block;
        color: #fff;
        font-size: 18px;
        font-weight: 700;
    }

    .sticky-header .order-info span a {
        color: #fff;
        text-decoration: none;
    }

    .sticky-header .order-info span a:hover {
        color: #fcc462;
    }

    /* Mobile-only navigation items - hidden on desktop */
    .mobile-only {
        display: none !important;
    }

    /* Show mobile-only items on mobile devices */
    @media only screen and (max-width: 767px) {
        .mobile-only {
            display: block !important;
        }
    }
    </style>
</head>

<body>
    <div class="page-wrapper">
        <!-- Preloader -->
        <div class="preloader"></div>

        <header class="main-header">
            <!--Header Top-->
            <div class="header-top" style="background-color:#d9cbb0; color:#3d2e22">
                <div class="auto-container clearfix">
                    <div class="top-left">
                        <!-- Info List -->
                        <ul class="info-list">
                            <li><a href="mailto:info@driftwoodcoffee.com" style="color: black"><span class="icon far fa-envelope"></span> driftwoodcoffee.com</a></li>
                        </ul>
                    </div>
                    <div class="top-right clearfix">
                        <!--Social Box-->
                        <ul class="social-box">
                            <?php if ($is_logged_in) { ?>
                                <li><a href="profile.php" style="color: black"><span class="fa fa-user-alt"></span> My Account</a></li>
                                <li>
                                    <a href="orders.php" class="orders-nav-link" style="color: black">
                                        <span class="fa fa-shopping-bag"></span> My Orders
                                        <?php if ($orders_awaiting_count > 0): ?>
                                        <span class="total-cart orders-nav-badge" style="background-color:#28a745;color:white"><?php echo (int) $orders_awaiting_count; ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                                <li>
                                    <a href="logout.php" data-confirm="Are you sure you want to log out?" style="color: black">
                                        <span class="fa fa-sign-out-alt"></span> Logout
                                    </a>
                                </li>

                            <?php } else { ?>
                                <li><a href="login.php" style="color: black"><span class="fa fa-sign-in-alt"></span> Login</a></li>
                                <li><a href="register.php" style="color: black"><span class="fa fa-user-plus"></span> Register</a></li>
                            <?php } ?>
                        </ul>
                        <div class="option-list">
                            <!-- Cart Button -->
                            <div class="cart-btn">
                                <a href="cart.php" class="icon flaticon-shopping-cart" style="color: black">
                                    <span class="total-cart" style="background-color: #5c4536;color:white"><?php echo $cart_count; ?></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Header Top -->

            <!-- Header Upper -->
            <div class="header-upper">
                <div class="inner-container">
                    <div class="auto-container clearfix">
                        <!--Info-->
                        <div class="logo-outer">
                            <div class="logo" style="margin-top: 0px;"><a href="index.php"><img src="assets/images/logocoffee.png" width="85px" alt="" title=""></a></div>
                        </div>

                        <!--Nav Box-->
                        <div class="nav-outer clearfix">
                            <!-- Main Menu -->
                            <nav class="main-menu navbar-expand-md navbar-light">
                                <div class="navbar-header">
                                    <!-- Toggle Button -->
                                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                                        <span class="icon flaticon-menu"></span>
                                    </button>
                                </div>

                                <div class="collapse navbar-collapse clearfix" id="navbarSupportedContent">
                                    <ul class="navigation clearfix">
                                        <li><a href="index.php">Home</a></li>
                                        <li><a href="menu.php">Menu</a></li>
                                        <li><a href="<?php echo $is_logged_in ? 'favorites.php' : 'login.php?redirect=favorites'; ?>">Favorites</a></li>
                                        <li><a href="about.php">About Us</a></li>
                                        <?php if ($is_logged_in) { ?>
                                            <li class="mobile-only"><a href="profile.php"><span class="fa fa-user-alt"></span> My Account</a></li>
                                            <li class="mobile-only">
                                                <a href="orders.php">
                                                    <span class="fa fa-shopping-bag"></span> My Orders
                                                    <?php if ($orders_awaiting_count > 0): ?>
                                                        <span class="badge badge-success" style="background-color:#28a745;color:white;padding:2px 6px;border-radius:10px;font-size:11px;margin-left:5px;"><?php echo (int) $orders_awaiting_count; ?></span>
                                                    <?php endif; ?>
                                                </a>
                                            </li>
                                            <li class="mobile-only"><a href="cart.php"><span class="flaticon-shopping-cart"></span> Cart (<?php echo $cart_count; ?>)</a></li>
                                            <li class="mobile-only"><a href="logout.php" data-confirm="Are you sure you want to log out?"><span class="fa fa-sign-out-alt"></span> Logout</a></li>
                                        <?php } else { ?>
                                            <li class="mobile-only"><a href="login.php"><span class="fa fa-sign-in-alt"></span> Login</a></li>
                                            <li class="mobile-only"><a href="register.php"><span class="fa fa-user-plus"></span> Register</a></li>
                                            <li class="mobile-only"><a href="cart.php"><span class="flaticon-shopping-cart"></span> Cart (<?php echo $cart_count; ?>)</a></li>
                                        <?php } ?>
                                    </ul>
                                </div>
                            </nav>
                            <!-- Main Menu End-->

                            <div class="outer-box">
                                <div class="order">
                                    Order Now
                                    <span><a href="about.php">1800 123 4567</a></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--End Header Upper-->

            <!--Sticky Header-->
            <div class="sticky-header">
                <div class="auto-container clearfix">
                    <!--Logo-->
                    <div class="logo pull-left">
                        <a href="index.php" class="img-responsive"><img src="assets/images/logocoffee.png" alt="" title="" height="90" width="90" style="margin-top: 0px;"></a>
                    </div>

                    <!--Right Col-->
                    <div class="right-col pull-right">
                        <!-- Main Menu -->
                        <nav class="main-menu navbar-expand-md">
                            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent1" aria-controls="navbarSupportedContent1" aria-expanded="false" aria-label="Toggle navigation">
                                <span class="icon-bar"></span>
                                <span class="icon-bar"></span>
                                <span class="icon-bar"></span>
                            </button>

                            <div class="navbar-collapse collapse clearfix" id="navbarSupportedContent1">
                                <ul class="navigation clearfix">
                                    <li><a href="index.php">Home</a></li>
                                    <li><a href="menu.php">Menu</a></li>
                                    <li><a href="<?php echo $is_logged_in ? 'favorites.php' : 'login.php?redirect=favorites'; ?>">Favorites</a></li>
                                    <li><a href="about.php">About Us</a></li>
                                    <?php if ($is_logged_in) { ?>
                                        <li class="mobile-only"><a href="profile.php"><span class="fa fa-user-alt"></span> My Account</a></li>
                                        <li class="mobile-only">
                                            <a href="orders.php">
                                                <span class="fa fa-shopping-bag"></span> My Orders
                                                <?php if ($orders_awaiting_count > 0): ?>
                                                    <span class="badge badge-success" style="background-color:#28a745;color:white;padding:2px 6px;border-radius:10px;font-size:11px;margin-left:5px;"><?php echo (int) $orders_awaiting_count; ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                        <li class="mobile-only"><a href="cart.php"><span class="flaticon-shopping-cart"></span> Cart (<?php echo $cart_count; ?>)</a></li>
                                        <li class="mobile-only"><a href="logout.php" data-confirm="Are you sure you want to log out?"><span class="fa fa-sign-out-alt"></span> Logout</a></li>
                                    <?php } else { ?>
                                        <li class="mobile-only"><a href="login.php"><span class="fa fa-sign-in-alt"></span> Login</a></li>
                                        <li class="mobile-only"><a href="register.php"><span class="fa fa-user-plus"></span> Register</a></li>
                                        <li class="mobile-only"><a href="cart.php"><span class="flaticon-shopping-cart"></span> Cart (<?php echo $cart_count; ?>)</a></li>
                                    <?php } ?>
                                </ul>
                            </div>
                        </nav><!-- Main Menu End-->
                        
                        <!-- Order Now Info -->
                        <div class="order-info">
                            Order Now
                            <span><a href="about.php">1800 123 4567</a></span>
                        </div>
                    </div>
                </div>
            </div>
            <!--End Sticky Header-->
        </header>
        <!-- End Main Header -->
    </div>
</body>
</html> 