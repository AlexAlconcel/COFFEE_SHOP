-- Add profile_image column to users table
ALTER TABLE `users` ADD COLUMN `profile_image` VARCHAR(255) DEFAULT NULL AFTER `country`;

-- Create uploads directory for profile images if it doesn't exist
-- Note: This is a comment for manual execution, as SQL doesn't directly handle directory creation
-- You'll need to manually create this directory: /uploads/profile_images/ 