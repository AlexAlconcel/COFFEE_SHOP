-- SQL file to add POS (Point of Sale) tables to the coffee shop database
-- These tables are needed for cashier POS functionality

-- Table for POS Orders (separate from online user orders)
CREATE TABLE IF NOT EXISTS `pos_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) NOT NULL,
  `cashier_id` int(11) NOT NULL,
  `cashier_username` varchar(100) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) NOT NULL,
  `service_charge` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `cash_paid` decimal(10,2) DEFAULT NULL,
  `change_amount` decimal(10,2) DEFAULT NULL,
  `order_status` enum('pending','completed','cancelled') DEFAULT 'completed',
  `payment_method` enum('cash','card','mobile') DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_cashier_id` (`cashier_id`),
  INDEX `idx_order_number` (`order_number`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for POS Order Items
CREATE TABLE IF NOT EXISTS `pos_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pos_order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_pos_order_id` (`pos_order_id`),
  INDEX `idx_menu_id` (`menu_id`),
  FOREIGN KEY (`pos_order_id`) REFERENCES `pos_orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_id`) REFERENCES `menu`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add foreign key constraint for pos_orders
ALTER TABLE `pos_orders` 
ADD CONSTRAINT `fk_pos_orders_cashier` 
FOREIGN KEY (`cashier_id`) REFERENCES `admin_login`(`id`) ON DELETE CASCADE;

-- Note: The existing admin_login table already has the cashier account
-- Username: cashier, Password: cashier, Role: staff
-- This account should be able to access the POS system

-- Additional indexes for better performance
CREATE INDEX IF NOT EXISTS `idx_menu_category` ON `menu` (`menu_category`);
CREATE INDEX IF NOT EXISTS `idx_menu_stock` ON `menu` (`menu_stock`);
CREATE INDEX IF NOT EXISTS `idx_menu_name` ON `menu` (`menu_name`);

-- View for POS Sales Summary (optional)
CREATE OR REPLACE VIEW `pos_sales_summary` AS
SELECT 
    DATE(po.created_at) as sale_date,
    po.cashier_username,
    COUNT(*) as total_orders,
    SUM(po.total_amount) as total_sales,
    AVG(po.total_amount) as average_order_value
FROM pos_orders po
WHERE po.order_status = 'completed'
GROUP BY DATE(po.created_at), po.cashier_username
ORDER BY sale_date DESC;
