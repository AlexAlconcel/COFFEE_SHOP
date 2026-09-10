<?php
/** @var string $page_title */
if (!isset($page_title)) {
    $page_title = 'Cashier - Driftwood Coffee';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght:400;600;700&display=swap" rel="stylesheet">
    <?php $app_dialog_base = '../assets'; include __DIR__ . '/../../includes/app-dialog.php'; ?>
    <style>
        :root {
            --primary-brown: #8B6F47;
            --dark-brown: #5d4e37;
            --light-brown: #a89f91;
            --cream: #F6F1EB;
            --accent-brown: #6d5638;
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
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: #4a3f35 !important;
        }
        
        .navbar-custom .nav-link {
            color: #5d4e37;
            font-weight: 500;
            padding: 8px 16px;
            margin: 0 4px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .navbar-custom .nav-link:hover {
            background: #F6F1EB;
            color: #8B6F47;
        }
        
        .navbar-custom .nav-link.active {
            background: #8B6F47;
            color: #fff !important;
        }
        
        .navbar-custom .nav-link i {
            margin-right: 6px;
        }
        
        /* User dropdown */
        .user-dropdown {
            position: relative;
            display: inline-block;
        }
        
        .user-toggle {
            display: flex;
            align-items: center;
            background: #fff;
            border: 2px solid #e0d5c7;
            border-radius: 50px;
            padding: 8px 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .user-toggle:hover {
            border-color: #8B6F47;
            background: #F6F1EB;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8B6F47, #6d5638);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 16px;
            margin-right: 10px;
        }
        
        .user-info {
            text-align: left;
            margin-right: 8px;
        }
        
        .user-name {
            font-weight: 600;
            color: #4a3f35;
            font-size: 14px;
            display: block;
        }
        
        .user-role {
            font-size: 11px;
            color: #8B6F47;
        }
        
        .user-toggle i.fa-chevron-down {
            color: #8B6F47;
            font-size: 12px;
        }
        
        .user-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 8px;
            background: #fff;
            border: 1px solid #e0d5c7;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(93, 78, 55, 0.15);
            min-width: 200px;
            display: none;
            z-index: 1000;
        }
        
        .user-menu.show {
            display: block;
        }
        
        .user-menu a {
            display: block;
            padding: 12px 20px;
            color: #5d4e37;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .user-menu a:first-child {
            border-radius: 12px 12px 0 0;
        }
        
        .user-menu a:last-child {
            border-radius: 0 0 12px 12px;
            border-top: 1px solid #F6F1EB;
            color: #dc3545;
        }
        
        .user-menu a:hover {
            background: #F6F1EB;
        }
        
        .user-menu a i {
            margin-right: 10px;
            width: 16px;
        }
        
        /* Fix dropdown height for better text visibility */
        select.form-control,
        select.form-control-sm {
            min-height: 38px;
            height: auto;
            padding: 8px 12px;
            line-height: 1.5;
        }
        
        select.form-control-sm {
            min-height: 32px;
            padding: 6px 10px;
            font-size: 14px;
        }
        
        select.form-control option {
            padding: 8px;
            line-height: 1.6;
        }
        
        .main-container {
            padding: 24px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Shift Banner */
        .shift-banner {
            background: linear-gradient(135deg, #fff8e1, #ffe8cc);
            border-left: 5px solid #8B6F47;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 24px;
            color: #5d4e37;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(139, 111, 71, 0.1);
        }
        
        .shift-banner i {
            color: #8B6F47;
            margin-right: 12px;
            font-size: 18px;
        }
        
        .shift-banner .btn-end-shift {
            background: #8B6F47;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
        }
        
        .shift-banner .btn-end-shift:hover {
            background: #6d5638;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(139, 111, 71, 0.2);
        }
        
        /* Stat Cards */
        .stat-card {
            background: #fff;
            border-radius: 16px;
            padding: 24px;
            height: 100%;
            box-shadow: 0 2px 8px rgba(93, 78, 55, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            opacity: 0.05;
            font-family: 'Font Awesome 6 Free';
            font-size: 80px;
            font-weight: 900;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(93, 78, 55, 0.12);
        }
        
        .stat-card .icon-wrapper {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            font-size: 24px;
        }
        
        .stat-total .icon-wrapper {
            background: linear-gradient(135deg, #8B6F47, #6d5638);
            color: #fff;
        }
        
        .stat-total::before {
            content: '\f51e';
            color: #8B6F47;
        }
        
        .stat-online .icon-wrapper {
            background: linear-gradient(135deg, #7ec8d8, #5a9aa8);
            color: #fff;
        }
        
        .stat-online::before {
            content: '\f0ac';
            color: #7ec8d8;
        }
        
        .stat-pos .icon-wrapper {
            background: linear-gradient(135deg, #a89f91, #8B6F47);
            color: #fff;
        }
        
        .stat-pos::before {
            content: '\f54e';
            color: #a89f91;
        }
        
        .stat-count .icon-wrapper {
            background: linear-gradient(135deg, #d4a574, #c69563);
            color: #fff;
        }
        
        .stat-count::before {
            content: '\f0ae';
            color: #d4a574;
        }
        
        .stat-card p {
            margin: 0 0 8px 0;
            color: #8B6F47;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0 0 8px 0;
            color: #4a3f35;
        }
        
        .stat-card small {
            color: #a89f91;
            font-size: 0.85rem;
        }
        
        /* Card Custom */
        .card-custom {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(93, 78, 55, 0.08);
            border: none;
        }
        
        .card-custom h4 {
            color: #4a3f35;
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        
        .card-custom h4 i {
            color: #8B6F47;
            margin-right: 10px;
        }
        
        /* Table */
        .table-orders {
            margin-bottom: 0;
        }
        
        .table-orders thead th {
            background: #F6F1EB;
            color: #5d4e37;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 14px 12px;
        }
        
        .table-orders tbody tr {
            border-bottom: 1px solid #f0ebe3;
            transition: all 0.2s ease;
        }
        
        .table-orders tbody tr:hover {
            background: #faf8f5;
        }
        
        .table-orders tbody td {
            padding: 14px 12px;
            vertical-align: middle;
            color: #5d4e37;
        }
        
        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
            letter-spacing: 0.3px;
        }
        
        .status-pending-payment {
            background: #ffe5cc;
            color: #cc5500;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #e2e3e5;
            color: #383d41;
        }
        
        /* Smaller badge for payment status */
        .badge-sm {
            font-size: 0.7rem;
            padding: 4px 10px;
        }
        
        /* Type Badges */
        .type-badge-online {
            background: #d1ecf1;
            color: #0c5460;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .type-badge-pos {
            background: #d4edda;
            color: #155724;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Buttons */
        .btn-primary {
            background: #8B6F47;
            border: none;
            border-radius: 8px;
            padding: 8px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #6d5638;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(139, 111, 71, 0.2);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                padding: 16px;
            }
            
            .stat-card h3 {
                font-size: 1.5rem;
            }
            
            .shift-banner {
                flex-direction: column;
                text-align: center;
            }
            
            .shift-banner .btn-end-shift {
                margin-top: 12px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <img src="images/logocoffee.png" alt="Logo" style="height: 42px; margin-right: 10px;">
                Driftwood Coffee
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#cashierNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="cashierNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'pos.php' ? 'active' : ''; ?>" href="pos.php">
                            <i class="fas fa-cash-register"></i> POS
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['orders.php', 'view_order.php']) ? 'active' : ''; ?>" href="orders.php">
                            <i class="fas fa-receipt"></i> Orders
                        </a>
                    </li>
                </ul>
                <div class="user-dropdown">
                    <div class="user-toggle" onclick="toggleUserMenu()">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($cashier_username); ?></span>
                            <span class="user-role">Cashier</span>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="user-menu" id="userMenu">
                        <a href="logout.php" data-confirm="Are you sure you want to log out?">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    <div class="container-fluid main-container">
