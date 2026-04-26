-- Update schema with fixes
-- Run these SQL commands in MySQL

-- Ensure audit_logs table exists
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add missing columns to users (MySQL 8.0+ syntax)
ALTER TABLE users ADD COLUMN totp_secret VARCHAR(32) DEFAULT NULL;
ALTER TABLE users ADD COLUMN totp_enabled TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN language VARCHAR(5) DEFAULT 'en';

-- Add indexes for performance
ALTER TABLE investor_allocations ADD INDEX idx_investor_name (investor_name);
ALTER TABLE investor_allocations ADD INDEX idx_starting_capital (starting_capital);
ALTER TABLE withdrawals ADD INDEX idx_status (status);
ALTER TABLE withdrawals ADD INDEX idx_investor_status (investor_name, status);
ALTER TABLE broker_balance ADD INDEX idx_recorded_at (recorded_at);
ALTER TABLE broker_log ADD INDEX idx_log_date (log_date);
ALTER TABLE audit_logs ADD INDEX idx_created_at (created_at);
ALTER TABLE audit_logs ADD INDEX idx_user_id (user_id);

-- Ensure settings for language exists
INSERT INTO settings (setting_key, setting_value) VALUES ('language', 'en') ON DUPLICATE KEY UPDATE setting_value = 'en';

-- Sample investors with data
DELETE FROM investor_allocations;
INSERT INTO investor_allocations (investor_name, starting_capital, loss_carryover, qr_code) VALUES 
('Iqbal', 190.90, 0, 'QR-Iqbal-001'),
('Musa', 190.90, 0, 'QR-Musa-001');

-- Update broker balance
DELETE FROM broker_balance;
INSERT INTO broker_balance (balance) VALUES (381.81);

-- Make sure theme setting exists
INSERT INTO settings (setting_key, setting_value) VALUES ('theme', 'light') ON DUPLICATE KEY UPDATE setting_value = 'light';
INSERT INTO settings (setting_key, setting_value) VALUES ('company_name', 'PAMM') ON DUPLICATE KEY UPDATE setting_value = 'PAMM';
INSERT INTO settings (setting_key, setting_value) VALUES ('fee_rate', '20') ON DUPLICATE KEY UPDATE setting_value = '20';
INSERT INTO settings (setting_key, setting_value) VALUES ('myr_rate', '4.2') ON DUPLICATE KEY UPDATE setting_value = '4.2';
INSERT INTO settings (setting_key, setting_value) VALUES ('allow_investor_signup', '0') ON DUPLICATE KEY UPDATE setting_value = '0';

-- Make sure currency_rates exists
DELETE FROM currency_rates;
INSERT INTO currency_rates (currency_code, rate_to_usd) VALUES ('USD', 1), ('MYR', 4.2);