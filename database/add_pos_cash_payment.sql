-- Add cash payment fields to POS orders for cashier transactions
ALTER TABLE `pos_orders`
  ADD COLUMN `cash_paid` decimal(10,2) DEFAULT NULL AFTER `total_amount`,
  ADD COLUMN `change_amount` decimal(10,2) DEFAULT NULL AFTER `cash_paid`;
