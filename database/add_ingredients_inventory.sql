-- Ingredient-based inventory for coffee shop

CREATE TABLE IF NOT EXISTS `ingredients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ingredient_name` varchar(120) NOT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'units',
  `stock_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(10,2) NOT NULL DEFAULT 10.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ingredient_name` (`ingredient_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Links menu items to ingredients (for future recipe / deduction logic)
CREATE TABLE IF NOT EXISTS `menu_ingredients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `menu_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `serving_size` enum('small','medium','large') NOT NULL DEFAULT 'medium',
  `quantity_per_serving` decimal(10,3) NOT NULL DEFAULT 1.000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `menu_ingredient_size_unique` (`menu_id`, `ingredient_id`, `serving_size`),
  KEY `ingredient_id` (`ingredient_id`),
  KEY `idx_menu_id` (`menu_id`),
  FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `ingredients` (`ingredient_name`, `unit`, `stock_quantity`, `low_stock_threshold`) VALUES
('water', 'ml', 50000, 5000),
('cold brew concentrate', 'ml', 10000, 1000);
