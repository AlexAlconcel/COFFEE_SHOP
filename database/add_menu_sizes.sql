-- Size pricing and cart/order size tracking

CREATE TABLE IF NOT EXISTS `menu_sizes` (
  `menu_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL,
  `original_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`menu_id`, `serving_size`),
  CONSTRAINT `menu_sizes_menu_fk` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `cart`
  ADD COLUMN IF NOT EXISTS `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium' AFTER `menu_id`;

ALTER TABLE `order_items`
  ADD COLUMN IF NOT EXISTS `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium' AFTER `menu_id`;

ALTER TABLE `pos_order_items`
  ADD COLUMN IF NOT EXISTS `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium' AFTER `menu_id`;
