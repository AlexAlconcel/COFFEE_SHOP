-- SQL file to add additional cashier accounts for activity tracking
-- These accounts will be used by admin to monitor cashier activity

-- Insert additional cashier accounts
INSERT INTO `admin_login` (`id`, `username`, `password`, `full_name`, `email`, `role`, `created_at`, `updated_at`) VALUES
(4, 'cashier1', 'cashier1', 'cashier1', 'cashier1@driftwood.com', 'staff', NOW(), NOW()),
(5, 'cashier2', 'cashier2', 'cashier2', 'cashier2@driftwood.com', 'staff', NOW(), NOW()),
(6, 'cashier3', 'cashier3', 'cashier3', 'cashier3@driftwood.com', 'staff', NOW(), NOW());

-- Note: The existing cashier account (id=3) remains unchanged
-- All cashier accounts use the same password: 'cashier'

-- Create view for cashier activity monitoring
CREATE OR REPLACE VIEW `cashier_activity_log` AS
SELECT 
    al.id as log_id,
    al.cashier_id,
    al.cashier_username,
    al.action_type,
    al.description,
    al.created_at as activity_time,
    al.ip_address,
    al.user_agent
FROM (
    -- This will be populated when activity log table is created
    SELECT 
        NULL as log_id,
        id as cashier_id,
        username as cashier_username,
        'login' as action_type,
        'Cashier logged in' as description,
        last_login as activity_time,
        NULL as ip_address,
        NULL as user_agent
    FROM admin_login 
    WHERE role = 'staff'
) al;

-- Create activity log table for detailed tracking (optional)
CREATE TABLE IF NOT EXISTS `cashier_activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cashier_id` int(11) NOT NULL,
  `cashier_username` varchar(100) NOT NULL,
  `action_type` enum('login','logout','sale','void','refund') DEFAULT 'login',
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_cashier_id` (`cashier_id`),
  INDEX `idx_action_type` (`action_type`),
  INDEX `idx_created_at` (`created_at`),
  FOREIGN KEY (`cashier_id`) REFERENCES `admin_login`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Update existing cashier account to ensure proper role
UPDATE `admin_login` 
SET `role` = 'staff', `updated_at` = NOW() 
WHERE `username` = 'cashier';
