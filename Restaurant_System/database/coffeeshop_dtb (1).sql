-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 09, 2026 at 01:05 AM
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
(1, 'admin', 'admin', NULL, NULL, 'admin', '2026-05-08 22:35:02', '2025-05-13 12:51:14', '2026-05-08 22:35:02'),
(3, 'cashier', 'cashier', NULL, NULL, 'staff', '2026-05-08 22:52:21', '2026-05-08 22:51:05', '2026-05-08 22:52:21');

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
  `menu_veg_nonveg` enum('veg','nonveg') DEFAULT NULL,
  `menu_ingredients` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `menu_name`, `menu_category`, `menu_description`, `menu_image`, `menu_original_price`, `menu_discount_price`, `menu_stock`, `menu_veg_nonveg`, `menu_ingredients`, `created_at`, `updated_at`) VALUES
(99, 'Classic Black Coffee', 'Brewed & Drip Coffee', 'Simple, smooth, and easy to drink.', 'images/08b063ddabca6fcacd2c2e102d120467.png', 100.00, 80.00, 999, 'veg', '', '2026-05-05 06:43:45', '2026-05-08 22:28:55'),
(100, 'Espresso', 'Espresso-Based Drinks', 'A strong, concentrated shot of coffee wi', 'images/a741bc89dfee79d0fd308f60205ec9a3.png', 100.00, 70.00, 0, 'veg', '', '2026-05-05 08:06:40', '2026-05-08 21:37:02'),
(102, 'Americano', 'Espresso-Based Drinks', 'hahaha hahaha hahaha', 'images/44a7275fd31cee066ae6321573818a85.png', 100.00, 75.00, 12, NULL, NULL, '2026-05-05 17:34:00', '2026-05-05 17:34:00'),
(103, 'Iced Latte', 'Cold Brew & Iced Coffee', '', 'images/633e6db13e1ed69c9daea7a88bdb4d4d.png', 140.00, 100.00, 20, NULL, NULL, '2026-05-08 21:42:27', '2026-05-08 21:42:27');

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

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `price`, `quantity`, `created_at`) VALUES
(88, 69, 100, 70.00, 1, '2026-05-08 21:33:21'),
(89, 70, 99, 80.00, 1, '2026-05-08 22:28:55');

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
  ADD PRIMARY KEY (`id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `menu_categories`
--
ALTER TABLE `menu_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
