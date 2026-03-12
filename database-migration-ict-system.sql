-- =====================================================
-- ICT SERVICE REQUEST AND TICKETING MANAGEMENT SYSTEM
-- ASC-Luna Campus
-- Database Migration Script
-- =====================================================

-- Add new columns to tickets table
ALTER TABLE tickets 
ADD COLUMN requesting_office VARCHAR(200) NULL AFTER client_id,
ADD COLUMN contact_number VARCHAR(50) NULL AFTER requesting_office,
ADD COLUMN service_type VARCHAR(100) NULL AFTER contact_number,
ADD COLUMN service_type_other TEXT NULL AFTER service_type,
ADD COLUMN service_reference_no VARCHAR(50) NULL AFTER service_type_other,
ADD COLUMN date_rendered DATE NULL AFTER service_reference_no,
ADD COLUMN time_started DATETIME NULL AFTER date_rendered,
ADD COLUMN time_ended DATETIME NULL AFTER time_started,
ADD COLUMN remarks TEXT NULL AFTER time_ended,
ADD COLUMN awaiting_confirmation BOOLEAN DEFAULT FALSE AFTER status,
ADD COLUMN confirmed_by INT NULL AFTER awaiting_confirmation,
ADD COLUMN confirmed_at DATETIME NULL AFTER confirmed_by;

-- Update status enum to include new statuses
ALTER TABLE tickets 
MODIFY COLUMN status ENUM('submitted','assigned','in_progress','resolved','confirmed','closed','on_hold') DEFAULT 'submitted';

-- Create service action steps table
CREATE TABLE IF NOT EXISTS service_action_steps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    step_number INT NOT NULL,
    action_taken TEXT NOT NULL,
    tools_used TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    INDEX idx_ticket_steps (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create email notifications log table
CREATE TABLE IF NOT EXISTS email_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    recipient_id INT NOT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('submitted','assigned','in_progress','resolved','confirmed','closed') NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id),
    INDEX idx_ticket_notifications (ticket_id),
    INDEX idx_recipient_notifications (recipient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key for confirmed_by
ALTER TABLE tickets 
ADD CONSTRAINT fk_tickets_confirmed_by 
FOREIGN KEY (confirmed_by) REFERENCES users(id);

-- Update existing tickets to 'submitted' status
UPDATE tickets SET status = 'submitted' WHERE status = 'pending';

-- Add indices for better performance
CREATE INDEX idx_tickets_service_type ON tickets(service_type);
CREATE INDEX idx_tickets_requesting_office ON tickets(requesting_office);
CREATE INDEX idx_tickets_awaiting_confirmation ON tickets(awaiting_confirmation);

-- Create service types reference table for consistency
CREATE TABLE IF NOT EXISTS service_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default service types
INSERT INTO service_types (type_name, description, display_order) VALUES
('ICT Equipment Repair', 'Computer, printer, and other ICT equipment repairs', 1),
('Preventive Maintenance', 'Regular maintenance and system check-ups', 2),
('Network Infrastructure Support', 'Network connectivity, WiFi, and infrastructure issues', 3),
('Software/System Troubleshooting', 'Application errors and system problems', 4),
('User Assistance/Technical Support', 'General user support and technical assistance', 5),
('Installation/Configuration', 'Software and hardware installation and setup', 6),
('Others', 'Other ICT-related services not listed above', 7);

-- Update ticket_updates table to include time tracking
ALTER TABLE ticket_updates
ADD COLUMN time_started DATETIME NULL AFTER remarks,
ADD COLUMN time_ended DATETIME NULL AFTER time_started;

-- Create view for comprehensive ticket information
CREATE OR REPLACE VIEW ticket_details_view AS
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
-- Migration completed successfully
-- ===================================================== 