-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 18, 2026 at 05:11 PM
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
(1, 'admin', 'admin', NULL, NULL, 'admin', '2026-05-18 13:48:37', '2025-05-13 12:51:14', '2026-05-18 13:48:37'),
(4, 'cashier1', 'cashier1', 'cashier1', 'cashier1@driftwood.com', 'staff', '2026-05-18 14:00:36', '2026-05-08 16:17:21', '2026-05-18 14:00:36'),
(5, 'cashier2', 'cashier2', 'cashier2', 'cashier2@driftwood.com', 'staff', NULL, '2026-05-08 16:17:21', '2026-05-08 16:17:21'),
(6, 'cashier3', 'cashier3', 'cashier3', 'cashier3@driftwood.com', 'staff', NULL, '2026-05-08 16:17:21', '2026-05-08 16:17:21');

-- --------------------------------------------------------

--
-- Table structure for table `admin_settings`
--

CREATE TABLE `admin_settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_settings`
--

INSERT INTO `admin_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('daily_income_target', '30000', '2026-05-18 14:03:04');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium',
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
(22, 12, 99, '2026-05-05 07:58:31'),
(23, 13, 131, '2026-05-11 10:18:53'),
(26, 12, 110, '2026-05-16 13:24:20');

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL,
  `ingredient_name` varchar(120) NOT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'units',
  `stock_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(10,2) NOT NULL DEFAULT 10.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id`, `ingredient_name`, `unit`, `stock_quantity`, `low_stock_threshold`, `created_at`, `updated_at`) VALUES
(1, 'Espresso beans', 'g', 4388.00, 500.00, '2026-05-16 07:50:52', '2026-05-18 12:39:26'),
(2, 'milk', 'ml', 25.00, 1000.00, '2026-05-16 07:50:52', '2026-05-16 08:44:49'),
(3, 'vanilla syrup', 'ml', 1970.00, 200.00, '2026-05-16 07:50:52', '2026-05-18 12:16:14'),
(4, 'caramel syrup', 'ml', 14000.00, 200.00, '2026-05-16 07:50:52', '2026-05-18 11:01:36'),
(5, 'Medium roast coffee beans', 'g', 2844.00, 300.00, '2026-05-16 07:50:52', '2026-05-18 11:45:11'),
(6, 'ice', 'g', 7475.00, 800.00, '2026-05-16 07:50:52', '2026-05-18 12:21:15'),
(7, 'heavy cream', 'ml', 2940.00, 300.00, '2026-05-16 07:50:52', '2026-05-18 12:16:14'),
(8, 'cocoa powder', 'g', 1500.00, 150.00, '2026-05-16 07:50:52', '2026-05-16 07:50:52'),
(9, 'chocolate syrup', 'ml', 3000.00, 200.00, '2026-05-16 07:50:52', '2026-05-18 11:01:19'),
(10, 'Matcha powder', 'g', 790.00, 100.00, '2026-05-16 07:50:52', '2026-05-16 08:44:49'),
(11, 'Dark roast coffee beans', 'g', 2958.00, 300.00, '2026-05-16 07:50:52', '2026-05-18 12:42:09'),
(12, 'water', 'ml', 50000.00, 5000.00, '2026-05-16 08:08:15', '2026-05-16 08:08:15'),
(13, 'cold brew concentrate', 'ml', 9620.00, 1000.00, '2026-05-16 08:08:15', '2026-05-18 12:21:15');

-- --------------------------------------------------------

--
-- Table structure for table `ingredient_lots`
--

CREATE TABLE `ingredient_lots` (
  `id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `qty_received` decimal(10,2) NOT NULL,
  `qty_remaining` decimal(10,2) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `received_at` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('active','depleted','expired') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredient_lots`
--

INSERT INTO `ingredient_lots` (`id`, `ingredient_id`, `qty_received`, `qty_remaining`, `expiry_date`, `received_at`, `notes`, `status`) VALUES
(1, 1, 4460.00, 4388.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(2, 2, 25.00, 25.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(3, 3, 2000.00, 1970.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(4, 4, 2000.00, 2000.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(5, 5, 2880.00, 2844.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(6, 6, 8000.00, 7475.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(7, 7, 3000.00, 2940.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(8, 8, 1500.00, 1500.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(9, 9, 2000.00, 2000.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(10, 10, 790.00, 790.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(11, 11, 3000.00, 2958.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(12, 12, 50000.00, 50000.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(13, 13, 10000.00, 9620.00, NULL, '2026-05-18 18:36:34', 'Opening balance', 'active'),
(14, 4, 5000.00, 5000.00, '2026-05-19', '2026-05-18 18:37:01', '', 'active'),
(15, 4, 1000.00, 1000.00, '2026-05-21', '2026-05-18 18:37:21', '', 'active'),
(16, 4, 5000.00, 5000.00, '2026-05-28', '2026-05-18 18:40:01', '', 'active'),
(17, 9, 1000.00, 1000.00, '2026-05-19', '2026-05-18 19:01:19', '', 'active'),
(18, 4, 1000.00, 1000.00, '2026-05-19', '2026-05-18 19:01:36', '', 'active');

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
  `menu_veg_nonveg` enum('veg','nonveg') DEFAULT NULL,
  `menu_ingredients` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `menu_name`, `menu_category`, `menu_description`, `menu_image`, `menu_original_price`, `menu_discount_price`, `menu_stock`, `menu_veg_nonveg`, `menu_ingredients`, `created_at`, `updated_at`) VALUES
(106, 'Butter Croissant', 'Food & Pastries', 'Flaky, buttery pastry baked fresh daily.', 'images/315773d1d7c6bd109638dbeaa323a480.png', 120.00, 99.00, 89, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 05:58:37'),
(107, 'Chocolate Chip Muffin', 'Food & Pastries', 'Soft muffin loaded with rich chocolate chips.', 'images/71c45aa3e90fc97cbfbdefcc42ae39a0.png', 130.00, 109.00, 100, NULL, NULL, '2026-05-08 16:41:50', '2026-05-08 16:45:44'),
(108, 'Blueberry Cheesecake Slice', 'Food & Pastries', 'Creamy cheesecake topped with sweet blueberry sauce.', 'images/46946789c9d11e327ba5bfa6338e5507.png', 180.00, 159.00, 97, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 10:10:00'),
(110, 'Banana Bread', 'Food & Pastries', 'Moist homemade banana bread with a sweet flavor.', 'images/1d7f340e6217646a8ff8e7f6f3fbda85.png', 110.00, 95.00, 100, NULL, NULL, '2026-05-08 16:41:50', '2026-05-08 16:43:39'),
(111, 'Espresso', 'Espresso-Based Drinks', 'Strong and bold shot of pure coffee energy.', 'images/9e2eba640be9bdbbce441a6b14534931.png', 90.00, 79.00, 98, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 05:58:37'),
(112, 'Americano', 'Espresso-Based Drinks', 'Smooth espresso blended with hot water.', 'images/9028846fb7a7db45ad8b95e8a4559578.png', 110.00, 95.00, 100, NULL, NULL, '2026-05-08 16:41:50', '2026-05-08 16:43:08'),
(113, 'Cappuccino', 'Espresso-Based Drinks', 'Creamy espresso drink with velvety milk foam.', 'images/46b1014a3acdc601f90b94eef58a3ba2.png', 140.00, 119.00, 98, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(114, 'Latte', 'Espresso-Based Drinks', 'Smooth espresso mixed with steamed milk.', 'images/981c7fe5694e5b2c10e08aa0adcf6357.png', 150.00, 129.00, 99, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 05:58:37'),
(115, 'Caramel Macchiato', 'Espresso-Based Drinks', 'Sweet espresso drink with caramel drizzle.', 'images/53139cc1eb458af7eb9e6f362005b010.png', 170.00, 149.00, 98, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 06:45:23'),
(116, 'House Blend Drip Coffee', 'Brewed & Drip Coffee', 'Balanced and smooth brewed coffee.', 'images/5a2a0993746a7d1d90dd3d4903ab3e51.png', 120.00, 99.00, 95, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(117, 'Dark Roast Coffee', 'Brewed & Drip Coffee', 'Bold coffee with deep roasted flavor.', 'images/4a9cb61999fedb6380f30b2385a0f96e.png', 130.00, 109.00, 95, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(118, 'Medium Roast Coffee', 'Brewed & Drip Coffee', 'Rich and balanced coffee with smooth finish.', 'images/bed70891e095c7bd302a9b8ff7112bb5.png', 130.00, 109.00, 93, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(119, 'Single-Origin Pour Over', 'Brewed & Drip Coffee', 'Hand-brewed coffee with unique bean flavors.', 'images/c0d4f994a92a89631097fd10cecd3ae1.png', 180.00, 159.00, 94, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(120, 'French Press Coffee', 'Brewed & Drip Coffee', 'Full-bodied coffee brewed for rich taste.', 'images/2253ce0343b0f6358f8caafeafafb4e8.png', 170.00, 149.00, 98, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 06:11:02'),
(121, 'Classic Cold Brew', 'Cold Brew & Iced Coffee', 'Slow-steeped cold coffee with smooth finish.', 'images/e166e009bea840f2148dab66420d6cf9.png', 160.00, 139.00, 97, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(122, 'Iced Americano', 'Cold Brew & Iced Coffee', 'Chilled espresso and water over ice.', 'images/68e26c85877b323589f470262583af13.png', 130.00, 109.00, 94, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(123, 'Iced Latte', 'Cold Brew & Iced Coffee', 'Creamy iced espresso drink with milk.', 'images/57925531b9a0339728b1a88a7c29d515.png', 160.00, 139.00, 88, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(124, 'Vanilla Sweet Cream Cold Brew', 'Cold Brew & Iced Coffee', 'Refreshing cold brew topped with vanilla cream.', 'images/b2027e497fe98ff964984b92cce83cf8.png', 190.00, 169.00, 91, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(125, 'Iced Mocha', 'Cold Brew & Iced Coffee', 'Chocolate-infused iced coffee with creamy milk.', 'images/a8051220b3448f72f7d85cbe85ce8fe0.png', 180.00, 159.00, 86, NULL, NULL, '2026-05-08 16:41:50', '2026-05-16 07:00:52'),
(126, 'Hot Chocolate', 'Non-Coffee Beverages', 'Rich and creamy chocolate drink.', 'images/dc7786ae379996905f1e3eb5b83e1f43.png', 150.00, 129.00, 100, NULL, NULL, '2026-05-08 16:41:50', '2026-05-08 16:48:37'),
(127, 'Matcha Latte', 'Non-Coffee Beverages', 'Creamy green tea latte with earthy matcha.', 'images/009db795ac879a426c261aa3034bc840.png', 170.00, 149.00, 100, NULL, NULL, '2026-05-08 16:41:50', '2026-05-08 16:52:23'),
(132, 'Pandesal', 'Food & Pastries', '', 'images/49c6c15018f0ed26e332db0bbce3514f.png', 5.00, 2.00, 0, NULL, NULL, '2026-05-16 10:04:12', '2026-05-16 10:04:12');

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
(27, '	Non-Coffee Beverages', '2026-05-05 17:36:25', '2026-05-05 17:36:25');

-- --------------------------------------------------------

--
-- Table structure for table `menu_ingredients`
--

CREATE TABLE `menu_ingredients` (
  `id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium',
  `quantity_per_serving` decimal(10,3) NOT NULL DEFAULT 1.000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_ingredients`
--

INSERT INTO `menu_ingredients` (`id`, `menu_id`, `ingredient_id`, `serving_size`, `quantity_per_serving`, `created_at`) VALUES
(1, 111, 1, 'small', 18.000, '2026-05-16 08:08:15'),
(2, 111, 12, 'small', 30.000, '2026-05-16 08:08:15'),
(3, 111, 1, 'medium', 20.000, '2026-05-16 08:08:15'),
(4, 111, 12, 'medium', 40.000, '2026-05-16 08:08:15'),
(5, 111, 1, 'large', 22.000, '2026-05-16 08:08:15'),
(6, 111, 12, 'large', 60.000, '2026-05-16 08:08:15'),
(22, 114, 1, 'small', 18.000, '2026-05-16 08:08:15'),
(23, 114, 12, 'small', 30.000, '2026-05-16 08:08:15'),
(24, 114, 2, 'small', 180.000, '2026-05-16 08:08:15'),
(25, 114, 1, 'medium', 36.000, '2026-05-16 08:08:15'),
(26, 114, 12, 'medium', 60.000, '2026-05-16 08:08:15'),
(27, 114, 2, 'medium', 240.000, '2026-05-16 08:08:15'),
(28, 114, 1, 'large', 54.000, '2026-05-16 08:08:15'),
(29, 114, 12, 'large', 90.000, '2026-05-16 08:08:15'),
(30, 114, 2, 'large', 300.000, '2026-05-16 08:08:15'),
(31, 115, 1, 'small', 18.000, '2026-05-16 08:08:15'),
(32, 115, 12, 'small', 30.000, '2026-05-16 08:08:15'),
(33, 115, 2, 'small', 180.000, '2026-05-16 08:08:15'),
(34, 115, 3, 'small', 15.000, '2026-05-16 08:08:15'),
(35, 115, 4, 'small', 15.000, '2026-05-16 08:08:15'),
(36, 115, 1, 'medium', 36.000, '2026-05-16 08:08:15'),
(37, 115, 12, 'medium', 60.000, '2026-05-16 08:08:15'),
(38, 115, 2, 'medium', 240.000, '2026-05-16 08:08:15'),
(39, 115, 3, 'medium', 20.000, '2026-05-16 08:08:15'),
(40, 115, 4, 'medium', 20.000, '2026-05-16 08:08:15'),
(41, 115, 1, 'large', 54.000, '2026-05-16 08:08:15'),
(42, 115, 12, 'large', 90.000, '2026-05-16 08:08:15'),
(43, 115, 2, 'large', 300.000, '2026-05-16 08:08:15'),
(44, 115, 3, 'large', 30.000, '2026-05-16 08:08:15'),
(45, 115, 4, 'large', 30.000, '2026-05-16 08:08:15'),
(46, 116, 5, 'small', 18.000, '2026-05-16 08:08:15'),
(47, 116, 12, 'small', 240.000, '2026-05-16 08:08:15'),
(48, 116, 5, 'medium', 24.000, '2026-05-16 08:08:15'),
(49, 116, 12, 'medium', 350.000, '2026-05-16 08:08:15'),
(50, 116, 5, 'large', 32.000, '2026-05-16 08:08:15'),
(51, 116, 12, 'large', 475.000, '2026-05-16 08:08:15'),
(52, 117, 11, 'small', 18.000, '2026-05-16 08:08:15'),
(53, 117, 12, 'small', 240.000, '2026-05-16 08:08:15'),
(54, 117, 11, 'medium', 24.000, '2026-05-16 08:08:15'),
(55, 117, 12, 'medium', 350.000, '2026-05-16 08:08:15'),
(56, 117, 11, 'large', 32.000, '2026-05-16 08:08:15'),
(57, 117, 12, 'large', 475.000, '2026-05-16 08:08:15'),
(58, 118, 5, 'small', 18.000, '2026-05-16 08:08:15'),
(59, 118, 12, 'small', 240.000, '2026-05-16 08:08:15'),
(60, 118, 5, 'medium', 24.000, '2026-05-16 08:08:15'),
(61, 118, 12, 'medium', 350.000, '2026-05-16 08:08:15'),
(62, 118, 5, 'large', 32.000, '2026-05-16 08:08:15'),
(63, 118, 12, 'large', 475.000, '2026-05-16 08:08:15'),
(64, 119, 5, 'small', 18.000, '2026-05-16 08:08:16'),
(65, 119, 12, 'small', 240.000, '2026-05-16 08:08:16'),
(66, 119, 5, 'medium', 24.000, '2026-05-16 08:08:16'),
(67, 119, 12, 'medium', 350.000, '2026-05-16 08:08:16'),
(68, 119, 5, 'large', 32.000, '2026-05-16 08:08:16'),
(69, 119, 12, 'large', 475.000, '2026-05-16 08:08:16'),
(70, 120, 5, 'small', 18.000, '2026-05-16 08:08:16'),
(71, 120, 12, 'small', 240.000, '2026-05-16 08:08:16'),
(72, 120, 5, 'medium', 24.000, '2026-05-16 08:08:16'),
(73, 120, 12, 'medium', 350.000, '2026-05-16 08:08:16'),
(74, 120, 5, 'large', 32.000, '2026-05-16 08:08:16'),
(75, 120, 12, 'large', 475.000, '2026-05-16 08:08:16'),
(76, 121, 13, 'small', 120.000, '2026-05-16 08:08:16'),
(77, 121, 12, 'small', 60.000, '2026-05-16 08:08:16'),
(78, 121, 6, 'small', 150.000, '2026-05-16 08:08:16'),
(79, 121, 13, 'medium', 180.000, '2026-05-16 08:08:16'),
(80, 121, 12, 'medium', 90.000, '2026-05-16 08:08:16'),
(81, 121, 6, 'medium', 225.000, '2026-05-16 08:08:16'),
(82, 121, 13, 'large', 240.000, '2026-05-16 08:08:16'),
(83, 121, 12, 'large', 120.000, '2026-05-16 08:08:16'),
(84, 121, 6, 'large', 300.000, '2026-05-16 08:08:16'),
(85, 122, 1, 'small', 18.000, '2026-05-16 08:08:16'),
(86, 122, 12, 'small', 210.000, '2026-05-16 08:08:16'),
(87, 122, 6, 'small', 150.000, '2026-05-16 08:08:16'),
(88, 122, 1, 'medium', 36.000, '2026-05-16 08:08:16'),
(89, 122, 12, 'medium', 300.000, '2026-05-16 08:08:16'),
(90, 122, 6, 'medium', 225.000, '2026-05-16 08:08:16'),
(91, 122, 1, 'large', 54.000, '2026-05-16 08:08:16'),
(92, 122, 12, 'large', 390.000, '2026-05-16 08:08:16'),
(93, 122, 6, 'large', 300.000, '2026-05-16 08:08:16'),
(94, 123, 1, 'small', 18.000, '2026-05-16 08:08:16'),
(95, 123, 12, 'small', 30.000, '2026-05-16 08:08:16'),
(96, 123, 2, 'small', 180.000, '2026-05-16 08:08:16'),
(97, 123, 6, 'small', 150.000, '2026-05-16 08:08:16'),
(98, 123, 1, 'medium', 36.000, '2026-05-16 08:08:16'),
(99, 123, 12, 'medium', 60.000, '2026-05-16 08:08:16'),
(100, 123, 2, 'medium', 240.000, '2026-05-16 08:08:16'),
(101, 123, 6, 'medium', 225.000, '2026-05-16 08:08:16'),
(102, 123, 1, 'large', 54.000, '2026-05-16 08:08:16'),
(103, 123, 12, 'large', 90.000, '2026-05-16 08:08:16'),
(104, 123, 2, 'large', 300.000, '2026-05-16 08:08:16'),
(105, 123, 6, 'large', 300.000, '2026-05-16 08:08:16'),
(106, 124, 13, 'small', 120.000, '2026-05-16 08:08:16'),
(107, 124, 12, 'small', 60.000, '2026-05-16 08:08:16'),
(108, 124, 3, 'small', 15.000, '2026-05-16 08:08:16'),
(109, 124, 7, 'small', 30.000, '2026-05-16 08:08:16'),
(110, 124, 6, 'small', 150.000, '2026-05-16 08:08:16'),
(111, 124, 13, 'medium', 160.000, '2026-05-16 08:08:16'),
(112, 124, 12, 'medium', 80.000, '2026-05-16 08:08:16'),
(113, 124, 3, 'medium', 20.000, '2026-05-16 08:08:16'),
(114, 124, 7, 'medium', 40.000, '2026-05-16 08:08:16'),
(115, 124, 6, 'medium', 225.000, '2026-05-16 08:08:16'),
(116, 124, 13, 'large', 200.000, '2026-05-16 08:08:16'),
(117, 124, 12, 'large', 100.000, '2026-05-16 08:08:16'),
(118, 124, 3, 'large', 30.000, '2026-05-16 08:08:16'),
(119, 124, 7, 'large', 60.000, '2026-05-16 08:08:16'),
(120, 124, 6, 'large', 300.000, '2026-05-16 08:08:16'),
(121, 125, 1, 'small', 18.000, '2026-05-16 08:08:16'),
(122, 125, 12, 'small', 30.000, '2026-05-16 08:08:16'),
(123, 125, 2, 'small', 180.000, '2026-05-16 08:08:16'),
(124, 125, 9, 'small', 20.000, '2026-05-16 08:08:16'),
(125, 125, 6, 'small', 150.000, '2026-05-16 08:08:16'),
(126, 125, 1, 'medium', 36.000, '2026-05-16 08:08:16'),
(127, 125, 12, 'medium', 60.000, '2026-05-16 08:08:16'),
(128, 125, 2, 'medium', 240.000, '2026-05-16 08:08:16'),
(129, 125, 9, 'medium', 30.000, '2026-05-16 08:08:16'),
(130, 125, 6, 'medium', 225.000, '2026-05-16 08:08:16'),
(131, 125, 1, 'large', 54.000, '2026-05-16 08:08:16'),
(132, 125, 12, 'large', 90.000, '2026-05-16 08:08:16'),
(133, 125, 2, 'large', 300.000, '2026-05-16 08:08:16'),
(134, 125, 9, 'large', 40.000, '2026-05-16 08:08:16'),
(135, 125, 6, 'large', 300.000, '2026-05-16 08:08:16'),
(136, 126, 2, 'small', 240.000, '2026-05-16 08:08:16'),
(137, 126, 9, 'small', 30.000, '2026-05-16 08:08:16'),
(138, 126, 8, 'small', 5.000, '2026-05-16 08:08:16'),
(139, 126, 2, 'medium', 350.000, '2026-05-16 08:08:16'),
(140, 126, 9, 'medium', 40.000, '2026-05-16 08:08:16'),
(141, 126, 8, 'medium', 8.000, '2026-05-16 08:08:16'),
(142, 126, 2, 'large', 475.000, '2026-05-16 08:08:16'),
(143, 126, 9, 'large', 50.000, '2026-05-16 08:08:16'),
(144, 126, 8, 'large', 10.000, '2026-05-16 08:08:16'),
(145, 127, 10, 'small', 5.000, '2026-05-16 08:08:16'),
(146, 127, 2, 'small', 240.000, '2026-05-16 08:08:16'),
(147, 127, 10, 'medium', 7.000, '2026-05-16 08:08:16'),
(148, 127, 2, 'medium', 350.000, '2026-05-16 08:08:16'),
(149, 127, 10, 'large', 10.000, '2026-05-16 08:08:16'),
(150, 127, 2, 'large', 475.000, '2026-05-16 08:08:16'),
(151, 112, 1, 'small', 18.000, '2026-05-16 10:30:09'),
(152, 112, 12, 'small', 210.000, '2026-05-16 10:30:09'),
(153, 112, 1, 'medium', 36.000, '2026-05-16 10:30:09'),
(154, 112, 12, 'medium', 300.000, '2026-05-16 10:30:09'),
(155, 112, 1, 'large', 54.000, '2026-05-16 10:30:09'),
(156, 112, 12, 'large', 390.000, '2026-05-16 10:30:09'),
(166, 113, 1, 'small', 18.000, '2026-05-16 10:30:47'),
(167, 113, 2, 'small', 150.000, '2026-05-16 10:30:47'),
(168, 113, 12, 'small', 30.000, '2026-05-16 10:30:47'),
(169, 113, 1, 'medium', 36.000, '2026-05-16 10:30:47'),
(170, 113, 2, 'medium', 200.000, '2026-05-16 10:30:47'),
(171, 113, 12, 'medium', 60.000, '2026-05-16 10:30:47'),
(172, 113, 1, 'large', 54.000, '2026-05-16 10:30:47'),
(173, 113, 2, 'large', 250.000, '2026-05-16 10:30:47'),
(174, 113, 12, 'large', 90.000, '2026-05-16 10:30:47');

-- --------------------------------------------------------

--
-- Table structure for table `menu_sizes`
--

CREATE TABLE `menu_sizes` (
  `menu_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL,
  `original_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_price` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_sizes`
--

INSERT INTO `menu_sizes` (`menu_id`, `serving_size`, `original_price`, `discount_price`) VALUES
(112, 'small', 110.00, 95.00),
(112, 'medium', 126.50, 109.25),
(112, 'large', 143.00, 123.50),
(113, 'small', 140.00, 119.00),
(113, 'medium', 161.00, 136.85),
(113, 'large', 182.00, 154.70);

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_received_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `order_status`, `payment_method`, `payment_status`, `total_amount`, `shipping_name`, `shipping_email`, `shipping_phone`, `shipping_address`, `shipping_city`, `shipping_state`, `shipping_zip_code`, `shipping_country`, `notes`, `created_at`, `updated_at`, `user_received_at`) VALUES
(75, 12, 'ORD-1778914662-12', 'completed', 'cash_on_delivery', 'paid', 209.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 06:57:42', '2026-05-16 07:01:19', NULL),
(76, 12, 'ORD-1778920308-12', 'completed', 'cash_on_delivery', 'paid', 221.35, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 08:31:48', '2026-05-16 08:39:53', NULL),
(77, 12, 'ORD-1778920847-12', 'completed', 'cash_on_delivery', 'paid', 1285.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 08:40:47', '2026-05-16 08:40:58', NULL),
(78, 12, 'ORD-1778920953-12', 'completed', 'cash_on_delivery', 'paid', 3924.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 08:42:33', '2026-05-16 08:42:41', NULL),
(79, 12, 'ORD-1778921089-12', 'completed', 'cash_on_delivery', 'paid', 243.70, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 08:44:49', '2026-05-16 08:45:00', NULL),
(80, 12, 'ORD-1778926200-12', 'completed', 'cash_on_delivery', 'paid', 368.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 10:10:00', '2026-05-16 10:10:15', NULL),
(81, 12, 'ORD-1778937928-12', 'completed', 'cash_on_delivery', 'paid', 430.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 13:25:28', '2026-05-16 13:45:20', NULL),
(82, 12, 'ORD-1778939067-12', 'cancelled', 'paypal', 'failed', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-16 13:44:27', '2026-05-16 13:45:04', NULL),
(83, 12, 'ORD-1779105269-12', 'cancelled', 'paypal', 'failed', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 11:54:29', '2026-05-18 11:56:06', NULL),
(84, 12, 'ORD-1779105394-12', 'completed', 'cash_on_delivery', 'paid', 209.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 11:56:34', '2026-05-18 13:32:45', '2026-05-18 21:32:45'),
(85, 12, 'ORD-1779105684-12', 'completed', 'cash_on_delivery', 'paid', 430.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:01:24', '2026-05-18 12:01:43', NULL),
(86, 12, 'ORD-1779105729-12', 'completed', 'cash_on_delivery', 'paid', 368.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:02:09', '2026-05-18 13:32:38', '2026-05-18 21:32:38'),
(87, 12, 'ORD-1779105822-12', 'completed', 'cash_on_delivery', 'paid', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:03:42', '2026-05-18 12:04:02', NULL),
(88, 12, 'ORD-1779105867-12', 'completed', 'cash_on_delivery', 'paid', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:04:27', '2026-05-18 13:32:31', '2026-05-18 21:32:31'),
(89, 12, 'ORD-1779106574-12', 'cancelled', 'cash_on_delivery', 'failed', 269.70, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:16:14', '2026-05-18 12:18:52', NULL),
(90, 12, 'ORD-1779106875-12', 'completed', 'cash_on_delivery', 'paid', 209.85, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:21:15', '2026-05-18 13:30:57', '2026-05-18 21:30:57'),
(91, 12, 'ORD-1779107966-12', 'completed', 'cash_on_delivery', 'paid', 129.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:39:26', '2026-05-18 12:54:13', '2026-05-18 20:54:13'),
(92, 12, 'ORD-1779108129-12', 'completed', 'cash_on_delivery', 'paid', 159.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 12:42:09', '2026-05-18 12:53:17', '2026-05-18 20:53:17'),
(93, 12, 'ORD-1779111085-12', 'completed', 'cash_on_delivery', 'paid', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 13:31:25', '2026-05-18 13:32:04', '2026-05-18 21:32:04'),
(94, 12, 'ORD-1779111208-12', 'cancelled', 'cash_on_delivery', 'failed', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 13:33:28', '2026-05-18 13:33:35', NULL),
(95, 12, 'ORD-1779113812-12', 'completed', 'cash_on_delivery', 'pending', 145.00, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '', '2026-05-18 14:16:52', '2026-05-18 14:18:46', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium',
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `serving_size`, `price`, `quantity`, `created_at`) VALUES
(94, 75, 108, 'medium', 159.00, 1, '2026-05-16 06:57:42'),
(95, 76, 120, 'medium', 171.35, 1, '2026-05-16 08:31:48'),
(96, 77, 112, 'large', 123.50, 10, '2026-05-16 08:40:47'),
(97, 78, 127, 'large', 193.70, 20, '2026-05-16 08:42:33'),
(98, 79, 127, 'large', 193.70, 1, '2026-05-16 08:44:49'),
(99, 80, 108, 'small', 159.00, 2, '2026-05-16 10:10:00'),
(100, 81, 110, 'medium', 95.00, 4, '2026-05-16 13:25:28'),
(101, 82, 110, 'medium', 95.00, 1, '2026-05-16 13:44:27'),
(102, 83, 112, 'small', 95.00, 1, '2026-05-18 11:54:29'),
(103, 84, 108, 'medium', 159.00, 1, '2026-05-18 11:56:34'),
(104, 85, 110, 'medium', 95.00, 4, '2026-05-18 12:01:24'),
(105, 86, 108, 'medium', 159.00, 2, '2026-05-18 12:02:09'),
(106, 87, 112, 'small', 95.00, 1, '2026-05-18 12:03:42'),
(107, 88, 112, 'small', 95.00, 1, '2026-05-18 12:04:27'),
(108, 89, 124, 'large', 219.70, 1, '2026-05-18 12:16:14'),
(109, 90, 121, 'medium', 159.85, 1, '2026-05-18 12:21:15'),
(110, 91, 111, 'small', 79.00, 1, '2026-05-18 12:39:26'),
(111, 92, 117, 'small', 109.00, 1, '2026-05-18 12:42:09'),
(112, 93, 110, 'medium', 95.00, 1, '2026-05-18 13:31:25'),
(113, 94, 110, 'medium', 95.00, 1, '2026-05-18 13:33:28'),
(114, 95, 110, 'medium', 95.00, 1, '2026-05-18 14:16:52');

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

--
-- Dumping data for table `order_reports`
--

INSERT INTO `order_reports` (`id`, `order_id`, `user_id`, `report_reason`, `report_time`, `status`) VALUES
(14, 73, 12, 'Ang Sarap', '2026-05-16 14:48:47', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `pastries`
--

CREATE TABLE `pastries` (
  `id` int(11) NOT NULL,
  `menu_id` int(11) DEFAULT NULL,
  `pastry_name` varchar(120) NOT NULL,
  `stock_batches` decimal(10,3) NOT NULL DEFAULT 0.000,
  `pieces_per_batch` int(11) NOT NULL DEFAULT 8,
  `low_stock_threshold_pieces` decimal(10,2) NOT NULL DEFAULT 8.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pastries`
--

INSERT INTO `pastries` (`id`, `menu_id`, `pastry_name`, `stock_batches`, `pieces_per_batch`, `low_stock_threshold_pieces`) VALUES
(1, 110, 'Banana Bread', 8.500, 8, 8.00),
(2, NULL, 'Blueberry Cheesecake', 10.000, 8, 8.00),
(3, 106, 'Butter Croissant', 10.000, 8, 8.00),
(4, 107, 'Chocolate Chip Muffin', 10.000, 8, 8.00),
(5, 108, 'Blueberry Cheesecake Slice', 9.625, 8, 8.00),
(6, 132, 'Pandesal', 10.000, 8, 8.00);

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
  `cash_paid` decimal(10,2) DEFAULT NULL,
  `change_amount` decimal(10,2) DEFAULT NULL,
  `order_status` enum('pending','processing','completed','cancelled') DEFAULT 'completed',
  `payment_method` enum('cash','card','mobile') DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pos_orders`
--

INSERT INTO `pos_orders` (`id`, `order_number`, `cashier_id`, `cashier_username`, `subtotal`, `tax`, `service_charge`, `total_amount`, `cash_paid`, `change_amount`, `order_status`, `payment_method`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'POS-20260518134511-3220', 4, 'cashier1', 109.00, 10.90, 5.45, 125.35, 126.00, 0.65, 'completed', 'cash', NULL, '2026-05-18 11:45:11', '2026-05-18 11:45:11');

-- --------------------------------------------------------

--
-- Table structure for table `pos_order_history`
--

CREATE TABLE `pos_order_history` (
  `id` int(11) NOT NULL,
  `pos_order_id` int(11) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `event_label` varchar(255) NOT NULL,
  `event_detail` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_order_items`
--

CREATE TABLE `pos_order_items` (
  `id` int(11) NOT NULL,
  `pos_order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium',
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pos_order_items`
--

INSERT INTO `pos_order_items` (`id`, `pos_order_id`, `menu_id`, `serving_size`, `quantity`, `price`, `created_at`) VALUES
(1, 3, 122, 'medium', 1, 109.00, '2026-05-08 17:08:03'),
(2, 3, 123, 'medium', 1, 139.00, '2026-05-08 17:08:03'),
(3, 4, 116, 'medium', 1, 99.00, '2026-05-08 17:08:59'),
(4, 4, 118, 'medium', 1, 109.00, '2026-05-08 17:08:59'),
(5, 4, 122, 'medium', 1, 109.00, '2026-05-08 17:08:59'),
(6, 4, 123, 'medium', 1, 139.00, '2026-05-08 17:08:59'),
(7, 5, 123, 'medium', 1, 139.00, '2026-05-08 17:13:27'),
(8, 6, 118, 'medium', 1, 109.00, '2026-05-08 17:14:27'),
(9, 7, 123, 'medium', 1, 139.00, '2026-05-08 17:23:33'),
(10, 8, 123, 'medium', 1, 139.00, '2026-05-08 17:24:42'),
(11, 0, 118, 'medium', 1, 109.00, '2026-05-11 10:22:07'),
(12, 0, 131, 'medium', 1, 10.00, '2026-05-16 05:53:38'),
(13, 0, 106, 'medium', 11, 99.00, '2026-05-16 05:58:37'),
(14, 0, 111, 'medium', 2, 79.00, '2026-05-16 05:58:37'),
(15, 0, 114, 'medium', 1, 129.00, '2026-05-16 05:58:37'),
(16, 0, 115, 'medium', 1, 149.00, '2026-05-16 05:58:37'),
(17, 0, 116, 'medium', 1, 99.00, '2026-05-16 05:58:37'),
(18, 0, 117, 'medium', 1, 109.00, '2026-05-16 05:58:37'),
(19, 0, 120, 'medium', 1, 149.00, '2026-05-16 05:58:37'),
(20, 0, 122, 'medium', 2, 109.00, '2026-05-16 05:58:37'),
(21, 0, 125, 'medium', 12, 159.00, '2026-05-16 05:58:37'),
(22, 0, 124, 'medium', 6, 169.00, '2026-05-16 05:58:38'),
(23, 0, 129, 'medium', 17, 99.00, '2026-05-16 05:58:38'),
(24, 0, 130, 'medium', 5, 119.00, '2026-05-16 05:58:38'),
(25, 0, 118, 'medium', 1, 109.00, '2026-05-16 06:06:47'),
(26, 0, 116, 'medium', 1, 99.00, '2026-05-16 06:11:02'),
(27, 0, 120, 'medium', 1, 149.00, '2026-05-16 06:11:02'),
(28, 0, 121, 'medium', 1, 139.00, '2026-05-16 06:11:02'),
(29, 0, 122, 'medium', 1, 109.00, '2026-05-16 06:11:02'),
(30, 0, 123, 'medium', 1, 139.00, '2026-05-16 06:11:02'),
(31, 0, 118, 'medium', 1, 109.00, '2026-05-16 06:42:46'),
(32, 0, 113, 'medium', 2, 119.00, '2026-05-16 07:00:52'),
(33, 0, 116, 'medium', 2, 99.00, '2026-05-16 07:00:52'),
(34, 0, 117, 'medium', 4, 109.00, '2026-05-16 07:00:52'),
(35, 0, 118, 'medium', 2, 109.00, '2026-05-16 07:00:52'),
(36, 0, 119, 'medium', 6, 159.00, '2026-05-16 07:00:52'),
(37, 0, 121, 'medium', 2, 139.00, '2026-05-16 07:00:52'),
(38, 0, 122, 'medium', 1, 109.00, '2026-05-16 07:00:52'),
(39, 0, 123, 'medium', 6, 139.00, '2026-05-16 07:00:52'),
(40, 0, 124, 'medium', 1, 169.00, '2026-05-16 07:00:52'),
(41, 0, 125, 'medium', 2, 159.00, '2026-05-16 07:00:52'),
(42, 0, 116, 'medium', 1, 113.85, '2026-05-16 10:43:44'),
(43, 0, 116, 'small', 1, 99.00, '2026-05-16 10:45:22'),
(44, 0, 118, 'small', 1, 109.00, '2026-05-16 10:53:57'),
(45, 0, 116, 'small', 1, 99.00, '2026-05-16 10:55:59'),
(46, 0, 116, 'small', 1, 99.00, '2026-05-16 11:06:11'),
(47, 0, 116, 'small', 1, 99.00, '2026-05-18 10:45:31'),
(48, 0, 117, 'medium', 1, 125.35, '2026-05-18 11:03:49'),
(49, 1, 118, 'small', 1, 109.00, '2026-05-18 11:45:11');

-- --------------------------------------------------------

--
-- Table structure for table `pos_sales_summary`
--

CREATE TABLE `pos_sales_summary` (
  `sale_date` date DEFAULT NULL,
  `cashier_username` varchar(100) DEFAULT NULL,
  `total_orders` bigint(21) DEFAULT NULL,
  `total_sales` decimal(32,2) DEFAULT NULL,
  `average_order_value` decimal(14,6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(24, 12, 99, 70, 5, 'grabe sa sarap', '2026-05-08 22:29:40'),
(25, 13, 131, 72, 5, 'Medyo malagkit at maalat at malansa konti lang', '2026-05-11 10:20:01'),
(26, 12, 124, 74, 5, 'Ang sarap bulldozer', '2026-05-16 06:49:57');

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
(12, 'Gerald Eleserio', 'gewald.eleserio.08@gmail.com', '$2y$10$odHhRe1b5H8HVIUEK5qP2uNXwdTnoTyOEbeJ26oiZYlw1ABuEJ1ra', '09946820585', 'San Isidro Labrador 1 Dasmarinas Cavite', 'Dasmarinas', 'cavite', '4114', 'Canada', '2026-05-04 07:39:53', '2026-05-18 13:48:42', 'active', 'What is your favorite food?', 'adobo', 'uploads/profile_images/user_12_1778914300.png'),
(13, 'Signmund Melo', 'emarito@gmail.com', '$2y$10$R9veXIKB7LRN/WRNirbvHO6dlMfhzBoYOVIS9L0Be/bJ9BYNrDHfe', '09182289011', 'dyan', 'dasma', 'cavite', '4114', 'USA', '2026-05-11 10:11:28', '2026-05-11 10:19:29', 'active', 'What is your mother\'s maiden name?', 'ert', NULL);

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
-- Indexes for table `admin_settings`
--
ALTER TABLE `admin_settings`
  ADD PRIMARY KEY (`setting_key`);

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
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ingredient_name` (`ingredient_name`);

--
-- Indexes for table `ingredient_lots`
--
ALTER TABLE `ingredient_lots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ingredient_id` (`ingredient_id`),
  ADD KEY `idx_fefo` (`ingredient_id`,`status`,`expiry_date`,`received_at`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_categories`
--
ALTER TABLE `menu_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_ingredients`
--
ALTER TABLE `menu_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `menu_ingredient_size_unique` (`menu_id`,`ingredient_id`,`serving_size`),
  ADD KEY `ingredient_id` (`ingredient_id`),
  ADD KEY `idx_menu_id` (`menu_id`);

--
-- Indexes for table `menu_sizes`
--
ALTER TABLE `menu_sizes`
  ADD PRIMARY KEY (`menu_id`,`serving_size`);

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
-- Indexes for table `pastries`
--
ALTER TABLE `pastries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pastry_name` (`pastry_name`),
  ADD UNIQUE KEY `menu_id` (`menu_id`);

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
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pos_order_history`
--
ALTER TABLE `pos_order_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pos_order_id` (`pos_order_id`);

--
-- Indexes for table `pos_order_items`
--
ALTER TABLE `pos_order_items`
  ADD PRIMARY KEY (`id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=129;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=379;

--
-- AUTO_INCREMENT for table `ingredient_lots`
--
ALTER TABLE `ingredient_lots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=133;

--
-- AUTO_INCREMENT for table `menu_categories`
--
ALTER TABLE `menu_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `menu_ingredients`
--
ALTER TABLE `menu_ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `order_reports`
--
ALTER TABLE `order_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `pastries`
--
ALTER TABLE `pastries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `paypal_transactions`
--
ALTER TABLE `paypal_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pos_orders`
--
ALTER TABLE `pos_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pos_order_history`
--
ALTER TABLE `pos_order_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pos_order_items`
--
ALTER TABLE `pos_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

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
-- Constraints for table `ingredient_lots`
--
ALTER TABLE `ingredient_lots`
  ADD CONSTRAINT `ingredient_lots_ingredient_fk` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menu_ingredients`
--
ALTER TABLE `menu_ingredients`
  ADD CONSTRAINT `menu_ingredients_ibfk_1` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `menu_ingredients_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menu_sizes`
--
ALTER TABLE `menu_sizes`
  ADD CONSTRAINT `menu_sizes_ibfk_1` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
