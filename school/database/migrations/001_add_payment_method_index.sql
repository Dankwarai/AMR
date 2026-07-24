-- Add index on payments table for faster financial queries
ALTER TABLE payments ADD INDEX idx_payment_method (payment_method);
ALTER TABLE payments ADD INDEX idx_payment_date (payment_date);
