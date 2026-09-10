<?php
// Only start session if one doesn't already exist
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../admin/connections.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

// Get cart count
$cart_count = 0;
if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $res = mysqli_query($link, "SELECT SUM(quantity) as cart_count FROM cart WHERE user_id = '$user_id'");
    $row = mysqli_fetch_array($res);
    $cart_count = $row['cart_count'] ? $row['cart_count'] : 0;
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
    <!-- Responsive -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
</head>

<body>
    <div class="page-wrapper">
        <!-- Preloader -->
        <div class="preloader"></div>

        <header class="main-header">
            <!--Header Top-->
            <div class="header-top" style="background-color:#f2e39c; color:black">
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
                                <li><a href="orders.php" style="color: black"><span class="fa fa-shopping-bag"></span> My Orders</a></li>
                                <li>
                                    <a href="#" onclick="confirmLogout()" style="color: black">
                                        <span class="fa fa-sign-out-alt"></span> Logout
                                    </a>
                                    <script>
                                    function confirmLogout() {
                                        if (confirm("Are you sure you want to log out?")) {
                                            window.location.href = "logout.php";
                                        }
                                    }
                                    </script>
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
                                    <span class="total-cart" style="background-color: #a40301;color:white"><?php echo $cart_count; ?></span>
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
                            <div class="logo" style="margin-top: 0px;"><a href="index.php"><img src="assets/images/logocoffee.png" width="100px" alt="" title=""></a></div>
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
                                    </ul>
                                </div>
                            </nav>
                            <!-- Main Menu End-->

                            <div class="outer-box">
                                <div class="order">
                                    Order Now
                                    <span><a href="menu.php">1800 123 4567</a></span>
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
                                </ul>
                            </div>
                        </nav><!-- Main Menu End-->
                    </div>
                </div>
            </div>
            <!--End Sticky Header-->
        </header>
        <!-- End Main Header -->
    </div>
</body>
</html> 