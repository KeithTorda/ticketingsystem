-- =====================================================
-- ICT SERVICE REQUEST AND TICKETING MANAGEMENT SYSTEM
-- ASC-Luna Campus
-- COMPLETE FRESH DATABASE INSTALLATION
-- =====================================================
-- 
-- Instructions:
-- 1. Drop existing database (if any)
-- 2. Create new database
-- 3. Import this file
-- 
-- Command: mysql -u mona -pdin < database-complete-fresh-install.sql
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

-- Drop database if exists
DROP DATABASE IF EXISTS `ticketing_db`;

-- Create new database
CREATE DATABASE `ticketing_db` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `ticketing_db`;

-- =====================================================
-- TABLE: users
-- =====================================================
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff','client') NOT NULL DEFAULT 'client',
  `office` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active',
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_notification_check` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_reset_token` (`reset_token`),
  KEY `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `office`, `phone`, `status`) VALUES
(1, 'System Administrator', 'admin@system.com', '$2y$10$uGfREicAB18gMjHLkZjZMeHd.rooIMz9NWhqkoq5HjFDLt1jV.ZwC', 'admin', 'ICT Office', '09123456789', 'active'),
(2, 'John Doe - ICT Staff', 'john@system.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'ICT Department', '09123456790', 'active'),
(3, 'Jane Smith - ICT Staff', 'jane@system.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'ICT Department', '09123456791', 'active'),
(4, 'Juan Dela Cruz - Employee', 'client@gmail.com', '$2y$10$uGfREicAB18gMjHLkZjZMeHd.rooIMz9NWhqkoq5HjFDLt1jV.ZwC', 'client', 'Registrar Office', '09123456792', 'active'),
(5, 'Maria Santos - Employee', 'maria@gmail.com', '$2y$10$uGfREicAB18gMjHLkZjZMeHd.rooIMz9NWhqkoq5HjFDLt1jV.ZwC', 'client', 'Library', '09123456793', 'active');

-- =====================================================
-- TABLE: tickets
-- =====================================================
CREATE TABLE `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` varchar(20) NOT NULL,
  `client_id` int(11) NOT NULL,
  `requesting_office` varchar(200) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `service_type` varchar(100) DEFAULT NULL,
  `service_type_other` text DEFAULT NULL,
  `service_reference_no` varchar(50) DEFAULT NULL,
  `date_rendered` date DEFAULT NULL,
  `time_started` datetime DEFAULT NULL,
  `time_ended` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `category` varchar(100) NOT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` enum('submitted','assigned','in_progress','on_hold','resolved','confirmed','closed') DEFAULT 'submitted',
  `awaiting_confirmation` tinyint(1) DEFAULT 0,
  `confirmed_by` int(11) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_id` (`ticket_id`),
  KEY `client_id` (`client_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_service_type` (`service_type`),
  KEY `idx_tickets_requesting_office` (`requesting_office`),
  KEY `idx_tickets_awaiting_confirmation` (`awaiting_confirmation`),
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_tickets_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample ticket
INSERT INTO `tickets` (`id`, `ticket_id`, `client_id`, `requesting_office`, `contact_number`, `service_type`, `title`, `description`, `category`, `priority`, `status`, `created_at`) VALUES
(1, 'TK20250001', 4, 'Registrar Office', '09123456792', 'ICT Equipment Repair', 'ICT Equipment Repair', 'Computer not turning on. Checked power cable and everything seems fine.', 'ICT Equipment Repair', 'high', 'submitted', NOW());

-- =====================================================
-- TABLE: ticket_updates
-- =====================================================
CREATE TABLE `ticket_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `previous_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `time_started` datetime DEFAULT NULL,
  `time_ended` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `staff_id` (`staff_id`),
  KEY `idx_ticket_updates_ticket_id` (`ticket_id`),
  CONSTRAINT `ticket_updates_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ticket_updates_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: service_action_steps
-- =====================================================
CREATE TABLE `service_action_steps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `step_number` int(11) NOT NULL,
  `action_taken` text NOT NULL,
  `tools_used` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `idx_ticket_steps` (`ticket_id`),
  CONSTRAINT `service_action_steps_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: service_types
-- =====================================================
CREATE TABLE `service_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert service types
INSERT INTO `service_types` (`id`, `type_name`, `description`, `is_active`, `display_order`) VALUES
(1, 'ICT Equipment Repair', 'Computer, printer, and other ICT equipment repairs', 1, 1),
(2, 'Preventive Maintenance', 'Regular maintenance and system check-ups', 1, 2),
(3, 'Network Infrastructure Support', 'Network connectivity, WiFi, and infrastructure issues', 1, 3),
(4, 'Software/System Troubleshooting', 'Application errors and system problems', 1, 4),
(5, 'User Assistance/Technical Support', 'General user support and technical assistance', 1, 5),
(6, 'Installation/Configuration', 'Software and hardware installation and setup', 1, 6),
(7, 'Others', 'Other ICT-related services not listed above', 1, 7);

-- =====================================================
-- TABLE: email_notifications
-- =====================================================
CREATE TABLE `email_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `subject` varchar(500) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('submitted','assigned','in_progress','resolved','confirmed','closed') NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `recipient_id` (`recipient_id`),
  KEY `idx_ticket_notifications` (`ticket_id`),
  KEY `idx_recipient_notifications` (`recipient_id`),
  CONSTRAINT `email_notifications_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `email_notifications_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: notifications (for future use)
-- =====================================================
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('ticket','status','user','system') NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-info-circle',
  `color` enum('primary','success','warning','info','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `ticket_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `ticket_id` (`ticket_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VIEW: ticket_details_view
-- =====================================================
CREATE OR REPLACE VIEW `ticket_details_view` AS
SELECT 
    t.id,
    t.ticket_id,
    t.title,
    t.description,
    t.requesting_office,
    t.contact_number,
    t.service_type,
    t.service_type_other,
    t.service_reference_no,
    t.date_rendered,
    t.time_started,
    t.time_ended,
    t.remarks,
    t.category,
    t.priority,
    t.status,
    t.awaiting_confirmation,
    t.created_at as submitted_at,
    t.updated_at,
    requester.id as requester_id,
    requester.name as requester_name,
    requester.email as requester_email,
    requester.office as requester_office,
    requester.phone as requester_phone,
    staff.id as staff_id,
    staff.name as staff_name,
    staff.email as staff_email,
    confirmer.id as confirmer_id,
    confirmer.name as confirmer_name,
    t.confirmed_at,
    TIMESTAMPDIFF(HOUR, t.created_at, t.updated_at) as hours_open,
    TIMESTAMPDIFF(MINUTE, t.time_started, t.time_ended) as service_duration_minutes
FROM tickets t
LEFT JOIN users requester ON t.client_id = requester.id
LEFT JOIN users staff ON t.assigned_to = staff.id
LEFT JOIN users confirmer ON t.confirmed_by = confirmer.id;

-- =====================================================
-- AUTO INCREMENT VALUES
-- =====================================================
ALTER TABLE `users` AUTO_INCREMENT = 6;
ALTER TABLE `tickets` AUTO_INCREMENT = 2;
ALTER TABLE `ticket_updates` AUTO_INCREMENT = 1;
ALTER TABLE `service_action_steps` AUTO_INCREMENT = 1;
ALTER TABLE `service_types` AUTO_INCREMENT = 8;
ALTER TABLE `email_notifications` AUTO_INCREMENT = 1;
ALTER TABLE `notifications` AUTO_INCREMENT = 1;

COMMIT;

-- =====================================================
-- INSTALLATION COMPLETE!
-- =====================================================
-- 
-- Default Login Credentials:
-- 
-- ADMIN:
--   Email: admin@system.com
--   Password: password
-- 
-- ICT STAFF:
--   Email: john@system.com
--   Password: password
-- 
-- EMPLOYEE:
--   Email: client@gmail.com
--   Password: password
-- 
-- ⚠️ IMPORTANT: Change these passwords after first login!
-- 
-- Database: ticketing_db
-- Tables Created: 7
-- Views Created: 1
-- Sample Users: 5
-- Sample Tickets: 1
-- Service Types: 7
-- 
-- System: ICT Service Request and Ticketing Management System
-- Institution: ASC-Luna Campus
-- Version: 2.0
-- 
-- =====================================================

SELECT 'Database created successfully!' as Status,
       'ticketing_db' as Database_Name,
       COUNT(*) as Total_Tables
FROM information_schema.tables 
WHERE table_schema = 'ticketing_db'; 