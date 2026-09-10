-- Per-size recipes for menu items (Small / Medium / Large)

ALTER TABLE `menu_ingredients`
  ADD COLUMN IF NOT EXISTS `serving_size` ENUM('small','medium','large') NOT NULL DEFAULT 'medium' AFTER `ingredient_id`;

-- MySQL < 8.0: run manually if IF NOT EXISTS fails:
-- ALTER TABLE `menu_ingredients` ADD COLUMN `serving_size` ENUM('small','medium','large') NOT NULL DEFAULT 'medium' AFTER `ingredient_id`;

ALTER TABLE `menu_ingredients` DROP INDEX IF EXISTS `menu_ingredient_unique`;
ALTER TABLE `menu_ingredients` ADD UNIQUE KEY `menu_ingredient_size_unique` (`menu_id`, `ingredient_id`, `serving_size`);

-- Extra ingredients used in drink recipes
INSERT IGNORE INTO `ingredients` (`ingredient_name`, `unit`, `stock_quantity`, `low_stock_threshold`) VALUES
('water', 'ml', 50000, 5000),
('cold brew concentrate', 'ml', 10000, 1000);
