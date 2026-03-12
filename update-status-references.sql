-- Quick Status Reference Update Script
-- This updates any remaining 'pending' to 'submitted' and 'completed' to 'resolved'

-- Update any pending tickets to submitted
UPDATE tickets SET status = 'submitted' WHERE status = 'pending';

-- Update any completed tickets to resolved (if not confirmed)
UPDATE tickets SET status = 'resolved' WHERE status = 'completed' AND (confirmed_by IS NULL OR confirmed_by = 0);

-- Update ticket_updates table
UPDATE ticket_updates SET previous_status = 'submitted' WHERE previous_status = 'pending';
UPDATE ticket_updates SET new_status = 'submitted' WHERE new_status = 'pending';
UPDATE ticket_updates SET previous_status = 'resolved' WHERE previous_status = 'completed';
UPDATE ticket_updates SET new_status = 'resolved' WHERE new_status = 'completed';

SELECT 'Status references updated successfully!' as message; 