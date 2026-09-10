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
    case 'Inventory.php':
        $page_title = "Ingredients - Admin System";
        break;
    case 'pastries_inventory.php':
        $page_title = "Pastries Inventory - Admin System";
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
    case 'pos_orders.php':
        $page_title = "POS Transactions - Admin System";
        break;
    case 'view_pos_order.php':
        $page_title = "View POS Order - Admin System";
        break;
    case 'order_reports.php':
        $page_title = "Order Reports - Admin System";
        break;
    case 'analytics.php':
        $page_title = "Sales Analytics - Admin System";
        break;
    case 'print_receipt.php':
        $page_title = "Print Receipt - Admin System";
        break;
    case 'manage_users.php':
        $page_title = "Manage Users - Admin System";
        break;
    case 'profile.php':
        $page_title = "Admin Profile - Admin System";
        break;
    default:
        break;
}
?>

<!DOCTYPE html>
<html lang="en">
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
    <link href="assets/css/modern-admin.css" rel="stylesheet">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>
    <?php $app_dialog_base = '../assets'; include __DIR__ . '/../includes/app-dialog.php'; ?>

<style>
:root {
    --sidebar-bg: #2A1A0E;
    --sidebar-hover: rgba(240, 217, 181, 0.08);
    --sidebar-active: #8B6F47;
    --header-bg: #F5F1ED;
    --card-bg: #FFFFFF;
    --text-dark: #2D2D2D;
    --text-muted: #8B8B8B;
    --border-color: #E8E8E8;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* Fix dropdown height for better text visibility */
select.form-control,
select.form-control-sm {
    min-height: 42px !important;
    height: auto !important;
    padding: 10px 12px !important;
    line-height: 1.6 !important;
    font-size: 14px !important;
}

select.form-control-sm {
    min-height: 36px !important;
    padding: 8px 10px !important;
    font-size: 13px !important;
}

select.form-control option,
select.form-control-sm option {
    padding: 10px !important;
    line-height: 1.8 !important;
    min-height: 36px !important;
}

html {
    background: var(--header-bg) !important;
    overflow-x: hidden;
}

body {
    background: var(--header-bg) !important;
    font-family: 'Open Sans', sans-serif !important;
    overflow-x: hidden;
    margin: 0 !important;
    padding: 0 !important;
}

/* Kill any wrapper backgrounds */
body::before,
body::after,
html::before,
html::after {
    display: none !important;
}

/* Ensure proper layout structure */
#right-panel,
.right-panel {
    margin-left: 240px !important;
    min-height: 100vh;
    background: var(--header-bg) !important;
    width: calc(100% - 240px) !important;
    display: block !important;
    position: relative;
}

/* ===== SIDEBAR - Fixed & Non-Scrollable ===== */
.left-panel {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    width: 240px !important;
    height: 100vh !important;
    background: var(--sidebar-bg) !important;
    z-index: 1000 !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
}

/* Kill any parent container backgrounds */
aside,
aside.left-panel,
#left-panel {
    background: var(--sidebar-bg) !important;
}

/* Logo Section */
.sidebar-brand {
    background: var(--sidebar-bg);
    padding: 20px 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    flex-shrink: 0;
}

.sidebar-logo-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}

.sidebar-logo-img {
    width: 42px;
    height: 42px;
    object-fit: contain;
    filter: brightness(1.1);
}

.sidebar-logo-text {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
}

.sidebar-brand-name {
    font-size: 18px;
    font-weight: 700;
    color: #F0D9B5;
    letter-spacing: 0.5px;
}

.sidebar-brand-sub {
    font-size: 10px;
    color: rgba(240, 217, 181, 0.5);
    font-weight: 400;
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* Navigation Menu */
.main-menu {
    background: var(--sidebar-bg);
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 8px 0;
}

.main-menu::-webkit-scrollbar {
    width: 4px;
}

.main-menu::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 2px;
}

.main-menu::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-menu {
    list-style: none;
    padding: 0 12px;
    margin: 0;
}

.sidebar-menu li {
    width: 100%;
    margin-bottom: 2px;
}

/* Section Labels */
.menu-section-label {
    color: rgba(240, 217, 181, 0.35);
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    padding: 16px 12px 8px;
    pointer-events: none;
    user-select: none;
}

/* Menu Items */
.sidebar-menu li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 8px;
    color: rgba(240, 217, 181, 0.75);
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
    position: relative;
}

.sidebar-menu li a:hover {
    background: var(--sidebar-hover);
    color: #F0D9B5;
    transform: translateX(2px);
}

/* Active State - Clear Emphasis */
.sidebar-menu li.active > a {
    background: var(--sidebar-active);
    color: #FFFFFF;
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.sidebar-menu li.active > a .menu-icon {
    color: #FFFFFF;
}

.menu-icon {
    font-size: 15px;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
    color: rgba(240, 217, 181, 0.7);
    transition: color 0.2s ease;
}

.sidebar-menu li a:hover .menu-icon {
    color: #F0D9B5;
}

/* Right Panel - Content Area */
.right-panel {
    margin-left: 240px !important;
    min-height: 100vh;
    background: var(--header-bg);
    width: calc(100% - 240px) !important;
    display: block !important;
}

.content {
    padding: 20px 24px;
    min-height: calc(100vh - 60px);
    width: 100%;
}

/* Header */
.header {
    background: #FFFFFF;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
    padding: 10px 0;
    position: sticky;
    top: 0;
    z-index: 999;
}

.header-search {
    max-width: 450px;
}

.search-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 14px;
    color: #9E9E9E;
    font-size: 14px;
}

.search-input {
    width: 100%;
    padding: 8px 70px 8px 40px;
    border: 1px solid #E0E0E0;
    border-radius: 8px;
    font-size: 13px;
    transition: all 0.3s ease;
    background: #FFFFFF;
}

.search-input:focus {
    outline: none;
    border-color: #8B6F47;
    background: #FFFFFF;
    box-shadow: 0 0 0 2px rgba(139, 111, 71, 0.1);
}

.search-shortcut {
    position: absolute;
    right: 14px;
    background: #F5F5F5;
    padding: 3px 7px;
    border-radius: 4px;
    font-size: 11px;
    color: #9E9E9E;
    border: 1px solid #E0E0E0;
}

.header-right {
    gap: 10px;
}

.header-icon-btn {
    background: #FFFFFF;
    border: 1px solid #E0E0E0;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #424242;
    font-size: 16px;
    transition: all 0.2s ease;
    position: relative;
    cursor: pointer;
}

.header-icon-btn:hover {
    background: #F5F5F5;
    border-color: #D0D0D0;
}

.notification-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #E53935;
    color: white;
    font-size: 9px;
    font-weight: 700;
    padding: 2px 5px;
    border-radius: 8px;
    min-width: 16px;
    text-align: center;
}

.user-profile-btn {
    background: transparent;
    border: none;
    padding: 4px 10px;
    border-radius: 8px;
    transition: all 0.2s ease;
    cursor: pointer;
}

.user-profile-btn:hover {
    background: #F5F5F5;
}

.user-avatar {
    width: 32px;
    height: 32px;
    object-fit: cover;
    border-radius: 50%;
}

.user-info {
    text-align: left;
}

.user-name {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #212121;
    line-height: 1.2;
}

.user-role {
    display: block;
    font-size: 11px;
    color: #757575;
}

/* Dropdown Styles */
.notification-dropdown,
.user-menu-dropdown {
    border: none;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
    padding: 0;
    min-width: 300px;
    margin-top: 6px;
}

.dropdown-header {
    padding: 14px 18px;
    border-bottom: 1px solid #E0E0E0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dropdown-header h6 {
    font-size: 14px;
    font-weight: 600;
    color: #212121;
    margin: 0;
}

.dropdown-body {
    max-height: 280px;
    overflow-y: auto;
}

.notification-item {
    display: flex;
    gap: 10px;
    padding: 10px 18px;
}

.notification-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.notification-content p {
    font-size: 13px;
    color: #212121;
    font-weight: 500;
    margin: 0;
}

.notification-content small {
    font-size: 11px;
}

.dropdown-footer {
    padding: 10px 18px;
    border-top: 1px solid #E0E0E0;
}

.dropdown-footer a {
    color: #8B6F47;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.user-menu-dropdown {
    min-width: 180px;
}

.user-menu-dropdown .dropdown-item {
    padding: 10px 18px;
    font-size: 13px;
    color: #424242;
    transition: all 0.2s ease;
}

.user-menu-dropdown .dropdown-item:hover {
    background: #F5F5F5;
}

/* Cards */
.card {
    background: var(--card-bg);
    border: none;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    margin-bottom: 16px;
}

.card:hover {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

.card-header {
    background-color: transparent;
    border-bottom: 1px solid var(--border-color);
    font-weight: 600;
    padding: 14px 18px;
    color: var(--text-dark);
    font-size: 14px;
}

.card-body {
    padding: 18px;
}

/* Buttons */
.btn-brown {
    background-color: #6B4E3D;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 13px;
    transition: all 0.3s ease;
}

.btn-brown:hover {
    background-color: #5A4232;
    color: white;
    transform: translateY(-1px);
}

/* Utility Classes */
.bg-light-orange { background-color: #FFF4E6 !important; }
.bg-light-green { background-color: #ECFDF5 !important; }
.text-orange { color: #D4956C !important; }
.text-green { color: #7FB069 !important; }

/* ===== MOBILE HAMBURGER MENU ===== */
.mobile-menu-toggle {
    display: none;
    position: fixed;
    top: 12px;
    left: 12px;
    z-index: 1100;
    background: #8B6F47;
    border: none;
    width: 44px;
    height: 44px;
    border-radius: 8px;
    color: white;
    font-size: 20px;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
}

.mobile-menu-toggle:hover {
    background: #6B4E3D;
    transform: scale(1.05);
}

.mobile-menu-toggle:active {
    transform: scale(0.95);
}

/* Sidebar overlay for mobile */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.sidebar-overlay.active {
    display: block;
    opacity: 1;
}

/* Mobile sidebar open state */
body.sidebar-open .left-panel {
    transform: translateX(0) !important;
}

body.sidebar-open .sidebar-overlay {
    display: block;
    opacity: 1;
}

/* ===== RESPONSIVE BREAKPOINTS ===== */

/* Tablets and below (768px) */
@media (max-width: 768px) {
    /* Show mobile menu toggle */
    .mobile-menu-toggle {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Hide sidebar by default on mobile */
    .left-panel {
        transform: translateX(-100%);
        transition: transform 0.3s ease;
        z-index: 1001;
    }
    
    /* Full width content on mobile */
    .right-panel,
    #right-panel {
        margin-left: 0 !important;
        width: 100% !important;
    }
    
    /* Header adjustments */
    .header {
        padding-left: 60px;
    }
    
    .header-search {
        max-width: 100%;
        display: none; /* Hide search on mobile */
    }
    
    .search-shortcut {
        display: none;
    }
    
    /* User profile compact */
    .user-info {
        display: none;
    }
    
    .user-profile-btn {
        padding: 6px !important;
    }
    
    .user-profile-btn .fa-chevron-down {
        display: none;
    }
    
    /* Content padding */
    .content {
        padding: 16px 12px;
    }
    
    /* Cards */
    .card {
        margin-bottom: 12px;
    }
    
    .card-header {
        padding: 12px 14px;
        font-size: 13px;
    }
    
    .card-body {
        padding: 14px;
    }
    
    /* Responsive Tables */
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 8px;
    }
    
    .table {
        min-width: 600px;
        font-size: 12px;
    }
    
    .table th,
    .table td {
        padding: 8px 10px;
        white-space: nowrap;
    }
    
    /* Buttons */
    .btn {
        font-size: 12px;
        padding: 6px 12px;
    }
    
    .btn-sm {
        font-size: 11px;
        padding: 4px 8px;
    }
    
    /* Form controls */
    .form-control {
        font-size: 14px;
        padding: 10px 12px;
    }
    
    .form-group {
        margin-bottom: 14px;
    }
    
    /* Stats cards - stack on mobile */
    .col-lg-3,
    .col-md-6 {
        margin-bottom: 12px;
    }
    
    /* Modal adjustments */
    .modal-dialog {
        margin: 10px;
        max-width: calc(100% - 20px);
    }
    
    .modal-body {
        padding: 16px;
    }
    
    /* Dropdown menus */
    .dropdown-menu {
        max-width: calc(100vw - 30px);
    }
    
    /* Page titles */
    h1, .h1 {
        font-size: 22px;
    }
    
    h2, .h2 {
        font-size: 20px;
    }
    
    h3, .h3 {
        font-size: 18px;
    }
    
    h4, .h4 {
        font-size: 16px;
    }
    
    /* Breadcrumbs */
    .breadcrumb {
        font-size: 12px;
        padding: 8px 12px;
    }
    
    /* Action buttons group */
    .btn-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    
    /* Filter sections */
    .filter-section .row {
        margin-bottom: 8px;
    }
    
    /* DataTables specific */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
        margin-bottom: 12px;
    }
    
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        margin-top: 12px;
        font-size: 12px;
    }
    
    /* Image previews */
    .product-image,
    .menu-image {
        max-width: 100%;
        height: auto;
    }
}

/* Small phones (480px and below) */
@media (max-width: 480px) {
    .content {
        padding: 12px 8px;
    }
    
    .card-header {
        padding: 10px 12px;
        font-size: 12px;
    }
    
    .card-body {
        padding: 12px;
    }
    
    .table {
        font-size: 11px;
    }
    
    .table th,
    .table td {
        padding: 6px 8px;
    }
    
    .btn {
        font-size: 11px;
        padding: 5px 10px;
    }
    
    h1, .h1 {
        font-size: 20px;
    }
    
    h2, .h2 {
        font-size: 18px;
    }
    
    h3, .h3 {
        font-size: 16px;
    }
    
    /* Stack form elements */
    .form-row .col,
    .form-row [class*="col-"] {
        margin-bottom: 10px;
    }
    
    /* User dropdown */
    .user-menu-dropdown {
        min-width: 160px;
    }
    
    .notification-dropdown {
        min-width: 280px;
    }
}

/* Tablets in landscape (769px to 1024px) */
@media (min-width: 769px) and (max-width: 1024px) {
    .right-panel,
    #right-panel {
        margin-left: 240px !important;
        width: calc(100% - 240px) !important;
    }
    
    .content {
        padding: 18px 20px;
    }
    
    /* Adjust grid for tablets */
    .col-lg-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}

/* Desktop (1025px and above) */
@media (min-width: 1025px) {
    .right-panel,
    #right-panel {
        margin-left: 240px !important;
        width: calc(100% - 240px) !important;
    }
}

/* ===== TOUCH-FRIENDLY ENHANCEMENTS ===== */
@media (hover: none) and (pointer: coarse) {
    /* Increase touch targets */
    .btn,
    .form-control,
    select,
    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="number"],
    textarea {
        min-height: 44px;
        font-size: 16px; /* Prevents zoom on iOS */
    }
    
    .sidebar-menu li a {
        padding: 14px 16px;
        min-height: 48px;
    }
    
    .header-icon-btn {
        width: 44px;
        height: 44px;
    }
    
    /* Larger checkboxes and radios */
    input[type="checkbox"],
    input[type="radio"] {
        width: 20px;
        height: 20px;
    }
}

/* ===== PRINT STYLES ===== */
@media print {
    .left-panel,
    .header,
    .mobile-menu-toggle,
    .sidebar-overlay,
    .btn,
    .dropdown {
        display: none !important;
    }
    
    .right-panel,
    #right-panel {
        margin-left: 0 !important;
        width: 100% !important;
    }
    
    .content {
        padding: 0;
    }
    
    .card {
        box-shadow: none;
        border: 1px solid #ddd;
        page-break-inside: avoid;
    }
}
</style>
</head>

<body>
    <!-- Left Panel / Sidebar -->
    <aside class="left-panel">
        <!-- Logo / Brand -->
        <div class="sidebar-brand">
            <a href="dashboard.php" class="sidebar-logo-link">
                <img src="assets/images/logocoffee.png" alt="Driftwood Coffee" class="sidebar-logo-img">
                <div class="sidebar-logo-text">
                    <span class="sidebar-brand-name">Driftwood</span>
                    <span class="sidebar-brand-sub">Coffee</span>
                </div>
            </a>
        </div>

        <!-- Navigation Menu -->
        <nav class="main-menu">
            <ul class="sidebar-menu">
                <!-- MAIN -->
                <li class="menu-section-label">MAIN</li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                    <a href="dashboard.php">
                        <i class="menu-icon fa fa-th-large"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- PRODUCT MANAGEMENT -->
                <li class="menu-section-label">PRODUCT MANAGEMENT</li>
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

                <!-- INVENTORY MANAGEMENT -->
                <li class="menu-section-label">INVENTORY MANAGEMENT</li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'Inventory.php') ? 'active' : ''; ?>">
                    <a href="Inventory.php">
                        <i class="menu-icon fa fa-cubes"></i>
                        <span>Ingredients</span>
                    </a>
                </li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'pastries_inventory.php') ? 'active' : ''; ?>">
                    <a href="pastries_inventory.php">
                        <i class="menu-icon fa fa-birthday-cake"></i>
                        <span>Pastries</span>
                    </a>
                </li>

                <!-- ORDER MANAGEMENT -->
                <li class="menu-section-label">ORDER MANAGEMENT</li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_orders.php') ? 'active' : ''; ?>">
                    <a href="manage_orders.php">
                        <i class="menu-icon fa fa-user-circle"></i>
                        <span>Online</span>
                    </a>
                </li>
                <li class="<?php echo in_array(basename($_SERVER['PHP_SELF']), ['pos_orders.php', 'view_pos_order.php']) ? 'active' : ''; ?>">
                    <a href="pos_orders.php">
                        <i class="menu-icon fa fa-shopping-basket"></i>
                        <span>In-Store</span>
                    </a>
                </li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'analytics.php') ? 'active' : ''; ?>">
                    <a href="analytics.php">
                        <i class="menu-icon fa fa-line-chart"></i>
                        <span>Analytics</span>
                    </a>
                </li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'order_reports.php') ? 'active' : ''; ?>">
                    <a href="order_reports.php">
                        <i class="menu-icon fa fa-bar-chart"></i>
                        <span>Order Reports</span>
                    </a>
                </li>

                <!-- SYSTEM -->
                <li class="menu-section-label">SYSTEM</li>
                <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? 'active' : ''; ?>">
                    <a href="manage_users.php">
                        <i class="menu-icon fa fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>
    <!-- /#left-panel -->

    <!-- Right Panel -->
    <div id="right-panel" class="right-panel">
        <!-- Header -->
        <header id="header" class="header">
            <div class="header-menu">
                <div class="container-fluid">
                    <div class="d-flex align-items-center justify-content-end" style="padding: 8px 16px;">
                        <!-- User Profile - Top Right Only -->
                        <div class="dropdown user-dropdown">
                            <button class="user-profile-btn d-flex align-items-center" data-toggle="dropdown" style="border: 1px solid #E0E0E0; border-radius: 8px; padding: 6px 12px; background: white;">
                                <div class="user-avatar-wrapper">
                                    <i class="fa fa-user-circle" style="font-size: 28px; color: #8B6F47;"></i>
                                </div>
                                <div class="user-info ml-2">
                                    <span class="user-name">Admin User</span>
                                    <small class="user-role">Administrator</small>
                                </div>
                                <i class="fa fa-chevron-down ml-2" style="font-size: 11px; color: #8B8B8B;"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right user-menu-dropdown">
                                <a href="#" onclick="confirmLogout(event)" class="dropdown-item text-danger">
                                    <i class="fa fa-sign-out mr-2"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <!-- /header -->

        <script>
        function confirmLogout(event) {
            event.preventDefault();
            AppDialog.confirm('Are you sure you want to logout from your admin account?', {
                confirmText: 'Logout',
                cancelText: 'Cancel',
                backdrop: 'static'
            }).then(function(ok) {
                if (ok) {
                    window.location.href = 'logout.php';
                }
            });
        }
        </script>

        <div class="content">
