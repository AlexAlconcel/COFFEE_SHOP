-- Ingredient lots for FEFO stock and expiry tracking

CREATE TABLE IF NOT EXISTS `ingredient_lots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ingredient_id` int(11) NOT NULL,
  `qty_received` decimal(10,2) NOT NULL,
  `qty_remaining` decimal(10,2) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `received_at` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('active','depleted','expired') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `ingredient_id` (`ingredient_id`),
  KEY `idx_fefo` (`ingredient_id`,`status`,`expiry_date`,`received_at`),
  CONSTRAINT `ingredient_lots_ingredient_fk` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
