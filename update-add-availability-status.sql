-- =====================================================
-- DATABASE UPDATE: Add Staff Availability Feature
-- =====================================================
-- This migration adds the ability for staff to mark themselves
-- as available or unavailable for ticket assignments
-- =====================================================

-- Add availability_status column to users table
ALTER TABLE `users` 
ADD COLUMN `availability_status` enum('available','unavailable') DEFAULT 'available' 
AFTER `last_notification_check`;

-- Set all existing staff members as available by default
UPDATE `users` SET `availability_status` = 'available' WHERE `role` = 'staff';

-- Create index for faster availability queries
ALTER TABLE `users` ADD INDEX `idx_users_availability` (`role`, `availability_status`, `status`);

COMMIT;

SELECT 'Staff availability feature added successfully!' as Status,
       'availability_status column added to users table' as Update_Info;

