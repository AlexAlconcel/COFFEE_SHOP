-- Add processing status to POS orders (matches online orders workflow)
ALTER TABLE `pos_orders`
  MODIFY COLUMN `order_status` enum('pending','processing','completed','cancelled') DEFAULT 'completed';
