-- Fix pos_orders.id and pos_order_items.id to PRIMARY KEY + AUTO_INCREMENT
-- Run once in phpMyAdmin if automatic migration on page load does not run.
-- Backup your database before running.

SET FOREIGN_KEY_CHECKS = 0;

-- Re-number pos_orders (uses unique order_number)
SET @n := 0;
UPDATE pos_orders SET id = (@n := @n + 1) ORDER BY created_at ASC, order_number ASC;

-- Link orphaned line items to orders by created_at window
UPDATE pos_order_items poi
INNER JOIN pos_orders po ON poi.pos_order_id = 0
    AND poi.created_at >= po.created_at
    AND poi.created_at < COALESCE(
        (SELECT MIN(po2.created_at) FROM pos_orders po2 WHERE po2.created_at > po.created_at),
        '9999-12-31 23:59:59'
    )
SET poi.pos_order_id = po.id
WHERE poi.pos_order_id = 0;

ALTER TABLE pos_orders DROP PRIMARY KEY;
ALTER TABLE pos_orders MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

SET @max_oid := (SELECT COALESCE(MAX(id), 0) + 1 FROM pos_orders);
SET @sql := CONCAT('ALTER TABLE pos_orders AUTO_INCREMENT = ', @max_oid);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @m := 0;
UPDATE pos_order_items SET id = (@m := @m + 1) ORDER BY created_at ASC, pos_order_id ASC;

ALTER TABLE pos_order_items DROP PRIMARY KEY;
ALTER TABLE pos_order_items MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY;

SET FOREIGN_KEY_CHECKS = 1;
