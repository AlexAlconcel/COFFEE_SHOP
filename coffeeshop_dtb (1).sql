-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 11, 2026 at 06:50 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `coffeeshop_dtb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_login`
--

CREATE TABLE `admin_login` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','manager','staff') DEFAULT 'admin',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_login`
--

INSERT INTO `admin_login` (`id`, `username`, `password`, `full_name`, `email`, `role`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin', NULL, NULL, 'admin', '2026-05-09 00:20:53', '2025-05-13 12:51:14', '2026-05-09 00:20:53'),
(4, 'cashier1', 'cashier1', 'cashier1', 'cashier1@driftwood.com', 'staff', '2026-05-09 01:30:18', '2026-05-09 00:17:21', '2026-05-09 01:30:18'),
(5, 'cashier2', 'cashier2', 'cashier2', 'cashier2@driftwood.com', 'staff', NULL, '2026-05-09 00:17:21', '2026-05-09 00:17:21'),
(6, 'cashier3', 'cashier3', 'cashier3', 'cashier3@driftwood.com', 'staff', NULL, '2026-05-09 00:17:21', '2026-05-09 00:17:21');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `menu_id`, `created_at`) VALUES
(22, 12, 99, '2026-05-05 07:58:31');

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `menu_name` varchar(255) NOT NULL,
  `menu_category` varchar(100) NOT NULL,
  `menu_description` text DEFAULT NULL,
  `menu_image` varchar(255) DEFAULT NULL,
  `menu_original_price` decimal(10,2) NOT NULL,
  `menu_discount_price` decimal(10,2) NOT NULL,
  `menu_stock` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `menu_name`, `menu_category`, `menu_description`, `menu_image`, `menu_original_price`, `menu_discount_price`, `menu_stock`, `created_at`, `updated_at`) VALUES
(106, 'Butter Croissant', 'Food & Pastries', 'Flaky, buttery pastry baked fresh daily.', 'images/315773d1d7c6bd109638dbeaa323a480.png', 120.00, 99.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:44:14'),
(107, 'Chocolate Chip Muffin', 'Food & Pastries', 'Soft muffin loaded with rich chocolate chips.', 'images/71c45aa3e90fc97cbfbdefcc42ae39a0.png', 130.00, 109.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:45:44'),
(108, 'Blueberry Cheesecake Slice', 'Food & Pastries', 'Creamy cheesecake topped with sweet blueberry sauce.', 'images/46946789c9d11e327ba5bfa6338e5507.png', 180.00, 159.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:43:58'),
(109, 'Ham & Cheese Sandwich', 'Food & Pastries', 'Toasted sandwich with savory ham and melted cheese.', 'images/f9cc95c3e779391d924aa481196f91bb.png', 150.00, 129.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:48:09'),
(110, 'Banana Bread', 'Food & Pastries', 'Moist homemade banana bread with a sweet flavor.', 'images/1d7f340e6217646a8ff8e7f6f3fbda85.png', 110.00, 95.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:43:39'),
(111, 'Espresso', 'Espresso-Based Drinks', 'Strong and bold shot of pure coffee energy.', 'images/9e2eba640be9bdbbce441a6b14534931.png', 90.00, 79.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:47:03'),
(112, 'Americano', 'Espresso-Based Drinks', 'Smooth espresso blended with hot water.', 'images/9028846fb7a7db45ad8b95e8a4559578.png', 110.00, 95.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:43:08'),
(113, 'Cappuccino', 'Espresso-Based Drinks', 'Creamy espresso drink with velvety milk foam.', 'images/46b1014a3acdc601f90b94eef58a3ba2.png', 140.00, 119.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:44:39'),
(114, 'Latte', 'Espresso-Based Drinks', 'Smooth espresso mixed with steamed milk.', 'images/981c7fe5694e5b2c10e08aa0adcf6357.png', 150.00, 129.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:51:17'),
(115, 'Caramel Macchiato', 'Espresso-Based Drinks', 'Sweet espresso drink with caramel drizzle.', 'images/53139cc1eb458af7eb9e6f362005b010.png', 170.00, 149.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:45:01'),
(116, 'House Blend Drip Coffee', 'Brewed & Drip Coffee', 'Balanced and smooth brewed coffee.', 'images/5a2a0993746a7d1d90dd3d4903ab3e51.png', 120.00, 99.00, 99, '2026-05-09 00:41:50', '2026-05-09 01:08:59'),
(117, 'Dark Roast Coffee', 'Brewed & Drip Coffee', 'Bold coffee with deep roasted flavor.', 'images/4a9cb61999fedb6380f30b2385a0f96e.png', 130.00, 109.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:46:40'),
(118, 'Medium Roast Coffee', 'Brewed & Drip Coffee', 'Rich and balanced coffee with smooth finish.', 'images/bed70891e095c7bd302a9b8ff7112bb5.png', 130.00, 109.00, 98, '2026-05-09 00:41:50', '2026-05-09 01:14:27'),
(119, 'Single-Origin Pour Over', 'Brewed & Drip Coffee', 'Hand-brewed coffee with unique bean flavors.', 'images/c0d4f994a92a89631097fd10cecd3ae1.png', 180.00, 159.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:53:17'),
(120, 'French Press Coffee', 'Brewed & Drip Coffee', 'Full-bodied coffee brewed for rich taste.', 'images/2253ce0343b0f6358f8caafeafafb4e8.png', 170.00, 149.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:47:31'),
(121, 'Classic Cold Brew', 'Cold Brew & Iced Coffee', 'Slow-steeped cold coffee with smooth finish.', 'images/e166e009bea840f2148dab66420d6cf9.png', 160.00, 139.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:46:20'),
(122, 'Iced Americano', 'Cold Brew & Iced Coffee', 'Chilled espresso and water over ice.', 'images/68e26c85877b323589f470262583af13.png', 130.00, 109.00, 98, '2026-05-09 00:41:50', '2026-05-09 01:08:59'),
(123, 'Iced Latte', 'Cold Brew & Iced Coffee', 'Creamy iced espresso drink with milk.', 'images/57925531b9a0339728b1a88a7c29d515.png', 160.00, 139.00, 95, '2026-05-09 00:41:50', '2026-05-09 01:24:42'),
(124, 'Vanilla Sweet Cream Cold Brew', 'Cold Brew & Iced Coffee', 'Refreshing cold brew topped with vanilla cream.', 'images/b2027e497fe98ff964984b92cce83cf8.png', 190.00, 169.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:53:41'),
(125, 'Iced Mocha', 'Cold Brew & Iced Coffee', 'Chocolate-infused iced coffee with creamy milk.', 'images/a8051220b3448f72f7d85cbe85ce8fe0.png', 180.00, 159.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:50:22'),
(126, 'Hot Chocolate', 'Non-Coffee Beverages', 'Rich and creamy chocolate drink.', 'images/dc7786ae379996905f1e3eb5b83e1f43.png', 150.00, 129.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:48:37'),
(127, 'Matcha Latte', 'Non-Coffee Beverages', 'Creamy green tea latte with earthy matcha.', 'images/009db795ac879a426c261aa3034bc840.png', 170.00, 149.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:52:23'),
(128, 'Chai Tea Latte', 'Non-Coffee Beverages', 'Spiced tea blended with creamy milk.', 'images/d56f299ff3bce4894760aa8bde8dd56c.png', 160.00, 139.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:45:28'),
(129, 'Fresh Lemonade', 'Non-Coffee Beverages', 'Refreshing citrus drink with lemon twist.', 'images/d4ede3928777199df2011e8dfd6e894b.png', 120.00, 99.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:47:49'),
(130, 'Iced Peach Tea', 'Non-Coffee Beverages', 'Chilled tea infused with juicy peach flavor.', 'images/0995928953a31bd46a541974914afeea.png', 140.00, 119.00, 100, '2026-05-09 00:41:50', '2026-05-09 00:50:53');

-- --------------------------------------------------------

--
-- Table structure for table `menu_categories`
--

CREATE TABLE `menu_categories` (
  `id` int(11) NOT NULL,
  `menu_categories` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_categories`
--

INSERT INTO `menu_categories` (`id`, `menu_categories`, `created_at`, `updated_at`) VALUES
(22, 'Food & Pastries', '2026-05-04 07:38:10', '2026-05-04 07:38:10'),
(23, 'Espresso-Based Drinks', '2026-05-04 07:38:32', '2026-05-04 07:38:32'),
(24, 'Brewed & Drip Coffee', '2026-05-04 07:38:42', '2026-05-04 07:38:42'),
(25, 'Cold Brew & Iced Coffee', '2026-05-04 07:38:49', '2026-05-04 07:38:49'),
(27, '	Non-Coffee Beverages', '2026-05-05 17:36:25', '2026-05-05 17:36:25'),
(37, 'dasdadwda', '2026-05-09 01:28:58', '2026-05-09 01:28:58');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `order_status` enum('pending','processing','completed','cancelled') DEFAULT 'pending',
  `payment_method` enum('cash_on_delivery','paypal') NOT NULL,
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_name` varchar(100) NOT NULL,
  `shipping_email` varchar(100) NOT NULL,
  `shipping_phone` varchar(20) NOT NULL,
  `shipping_address` text NOT NULL,
  `shipping_city` varchar(50) NOT NULL,
  `shipping_state` varchar(50) NOT NULL,
  `shipping_zip_code` varchar(20) NOT NULL,
  `shipping_country` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `order_status`, `payment_method`, `payment_status`, `total_amount`, `shipping_name`, `shipping_email`, `shipping_phone`, `shipping_address`, `shipping_city`, `shipping_state`, `shipping_zip_code`, `shipping_country`, `notes`, `created_at`, `updated_at`) VALUES
(69, 12, 'ORD-1778276001-12', 'completed', 'cash_on_delivery', 'paid', 120.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Other', '', '2026-05-08 21:33:21', '2026-05-08 21:34:46'),
(70, 12, 'ORD-1778279335-12', 'completed', 'cash_on_delivery', 'paid', 130.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Other', '', '2026-05-08 22:28:55', '2026-05-08 22:29:29');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_reports`
--

CREATE TABLE `order_reports` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `report_reason` varchar(255) DEFAULT NULL,
  `report_time` datetime DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `paypal_transactions`
--

CREATE TABLE `paypal_transactions` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `payment_status` varchar(50) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_currency` varchar(10) NOT NULL,
  `payer_email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_orders`
--

CREATE TABLE `pos_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `cashier_id` int(11) NOT NULL,
  `cashier_username` varchar(100) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) NOT NULL,
  `service_charge` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` enum('pending','completed','cancelled') DEFAULT 'completed',
  `payment_method` enum('cash','card','mobile') DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pos_orders`
--

INSERT INTO `pos_orders` (`id`, `order_number`, `cashier_id`, `cashier_username`, `subtotal`, `tax`, `service_charge`, `total_amount`, `order_status`, `payment_method`, `notes`, `created_at`, `updated_at`) VALUES
(3, 'POS-20260509030803-2118', 4, 'cashier1', 248.00, 24.80, 12.40, 285.20, 'completed', 'cash', NULL, '2026-05-09 01:08:03', '2026-05-09 01:08:03'),
(4, 'POS-20260509030859-9772', 4, 'cashier1', 456.00, 45.60, 22.80, 524.40, 'completed', 'cash', NULL, '2026-05-09 01:08:59', '2026-05-09 01:08:59'),
(5, 'POS-20260509031327-3077', 4, 'cashier1', 139.00, 13.90, 6.95, 159.85, 'completed', 'cash', NULL, '2026-05-09 01:13:27', '2026-05-09 01:13:27'),
(6, 'POS-20260509031427-4134', 4, 'cashier1', 109.00, 10.90, 5.45, 125.35, 'completed', 'cash', NULL, '2026-05-09 01:14:27', '2026-05-09 01:14:27'),
(7, 'POS-20260509032333-5852', 4, 'cashier1', 139.00, 13.90, 6.95, 159.85, 'completed', 'cash', NULL, '2026-05-09 01:23:33', '2026-05-09 01:23:33'),
(8, 'POS-20260509032442-8843', 4, 'cashier1', 139.00, 13.90, 6.95, 159.85, 'completed', 'cash', NULL, '2026-05-09 01:24:42', '2026-05-09 01:24:42');

-- --------------------------------------------------------

--
-- Table structure for table `pos_order_items`
--

CREATE TABLE `pos_order_items` (
  `id` int(11) NOT NULL,
  `pos_order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pos_order_items`
--

INSERT INTO `pos_order_items` (`id`, `pos_order_id`, `menu_id`, `quantity`, `price`, `created_at`) VALUES
(3, 3, 123, 1, 139.00, '2026-05-09 01:08:03'),
(4, 3, 122, 1, 109.00, '2026-05-09 01:08:03'),
(5, 4, 123, 1, 139.00, '2026-05-09 01:08:59'),
(6, 4, 122, 1, 109.00, '2026-05-09 01:08:59'),
(7, 4, 118, 1, 109.00, '2026-05-09 01:08:59'),
(8, 4, 116, 1, 99.00, '2026-05-09 01:08:59'),
(9, 5, 123, 1, 139.00, '2026-05-09 01:13:27'),
(10, 6, 118, 1, 109.00, '2026-05-09 01:14:27'),
(11, 7, 123, 1, 139.00, '2026-05-09 01:23:33'),
(12, 8, 123, 1, 139.00, '2026-05-09 01:24:42');

-- --------------------------------------------------------

--
-- Stand-in structure for view `pos_sales_summary`
-- (See below for the actual view)
--
CREATE TABLE `pos_sales_summary` (
`sale_date` date
,`cashier_username` varchar(100)
,`total_orders` bigint(21)
,`total_sales` decimal(32,2)
,`average_order_value` decimal(14,6)
);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` between 1 and 5),
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `menu_id`, `order_id`, `rating`, `review_text`, `created_at`) VALUES
(23, 12, 100, 69, 5, 'sarap', '2026-05-08 21:34:55'),
(24, 12, 99, 70, 5, 'grabe sa sarap', '2026-05-08 22:29:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('active','blocked') DEFAULT 'active',
  `security_question` varchar(255) DEFAULT NULL,
  `security_answer` varchar(255) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `address`, `city`, `state`, `zip_code`, `country`, `created_at`, `updated_at`, `status`, `security_question`, `security_answer`, `profile_image`) VALUES
(4, 'Gerald Eleserio', 'eleseriogerald26@gmail.com', '$2y$10$RKOrRriKnKJUT0WGnBIB2uGKLYv229qzM/ZzyxiSC8DE6/4T35kRm', '09946820585', 'malapit sayo', 'dasma', 'cavite', '4114', 'Other', '2025-05-13 05:52:37', '2026-05-04 13:22:27', 'active', NULL, NULL, NULL),
(5, 'Giohannes Babia', 'giohannesbabia019@gmail.com', '$2y$10$tTtbVOAB05sxgpOG2uOyhePxwovUs8cnGjE14O2JbksNA1fUsobCe', '09182289011', 'malapit sayo', 'dasma', 'cavite', '4114', 'USA', '2025-05-13 15:28:08', '2025-05-13 15:46:21', 'active', NULL, NULL, NULL),
(6, 'Aldwin Balba', 'aldwin@gmail.com', '$2y$10$0AliZxMczi.gpsVYMyKYPe6Er2ywa0L0Myj3kCRGPBi9a5lazy26m', '09123456789', 'sa malapit, silang, cavite', NULL, NULL, NULL, NULL, '2025-05-14 01:51:58', '2025-05-14 01:55:27', 'active', NULL, NULL, NULL),
(9, 'Gerald Eleserio', 'gerald.eleserio@cvsu.ph.edu', '$2y$10$qplkP8GaUqPk3p6dXNX5CO6Zvq.UZFl5MiaSbAN.U9RvLvU9.AbWO', '09946820585', 'dyan', 'dasma', 'cavite', '4114', 'Other', '2025-05-30 15:22:39', '2025-06-12 01:26:55', 'active', 'What is your favorite food?', 'adobo', 'uploads/profile_images/user_9_1749691615.jpg'),
(10, 'Signmund Melo', 'melo@gmail.com', '$2y$10$9QeCtY3O8GZTC25B.Ce4OOe5Lhq9GHda/FGV0Y0WACDe6xjw4HDVq', '09182289011', 'dyan', 'dasma', 'cavite', '4114', 'USA', '2025-05-30 18:03:22', '2025-06-18 07:50:09', 'active', 'What city were you born in?', 'silang', 'uploads/profile_images/user_10_1750233009.png'),
(12, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '$2y$10$odHhRe1b5H8HVIUEK5qP2uNXwdTnoTyOEbeJ26oiZYlw1ABuEJ1ra', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Other', '2026-05-04 07:39:53', '2026-05-08 21:33:21', 'active', 'What is your favorite food?', 'adobo', NULL);

-- --------------------------------------------------------

--
-- Structure for view `pos_sales_summary`
--
DROP TABLE IF EXISTS `pos_sales_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`` SQL SECURITY DEFINER VIEW `pos_sales_summary`  AS SELECT cast(`po`.`created_at` as date) AS `sale_date`, `po`.`cashier_username` AS `cashier_username`, count(0) AS `total_orders`, sum(`po`.`total_amount`) AS `total_sales`, avg(`po`.`total_amount`) AS `average_order_value` FROM `pos_orders` AS `po` WHERE `po`.`order_status` = 'completed' GROUP BY cast(`po`.`created_at` as date), `po`.`cashier_username` ORDER BY cast(`po`.`created_at` as date) DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_login`
--
ALTER TABLE `admin_login`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_favorite` (`user_id`,`menu_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_menu_category` (`menu_category`),
  ADD KEY `idx_menu_stock` (`menu_stock`),
  ADD KEY `idx_menu_name` (`menu_name`);

--
-- Indexes for table `menu_categories`
--
ALTER TABLE `menu_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `order_reports`
--
ALTER TABLE `order_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `paypal_transactions`
--
ALTER TABLE `paypal_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `pos_orders`
--
ALTER TABLE `pos_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cashier_id` (`cashier_id`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `pos_order_items`
--
ALTER TABLE `pos_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pos_order_id` (`pos_order_id`),
  ADD KEY `idx_menu_id` (`menu_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_review` (`user_id`,`menu_id`,`order_id`),
  ADD KEY `menu_id` (`menu_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_login`
--
ALTER TABLE `admin_login`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;

--
-- AUTO_INCREMENT for table `menu_categories`
--
ALTER TABLE `menu_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `order_reports`
--
ALTER TABLE `order_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `paypal_transactions`
--
ALTER TABLE `paypal_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pos_orders`
--
ALTER TABLE `pos_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `pos_order_items`
--
ALTER TABLE `pos_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `paypal_transactions`
--
ALTER TABLE `paypal_transactions`
  ADD CONSTRAINT `paypal_transactions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_orders`
--
ALTER TABLE `pos_orders`
  ADD CONSTRAINT `fk_pos_orders_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `admin_login` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_order_items`
--
ALTER TABLE `pos_order_items`
  ADD CONSTRAINT `pos_order_items_ibfk_1` FOREIGN KEY (`pos_order_id`) REFERENCES `pos_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pos_order_items_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
