-- PAMM Comprehensive Security & Performance Fixes
-- Run all these SQL commands in order

-- 1. Add missing columns if not exists (MySQL 8.0+)
-- Note: These use IF NOT EXISTS pattern which requires separate execution
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_secret VARCHAR(32) DEFAULT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_enabled TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS language VARCHAR(5) DEFAULT 'en';

-- 2. Performance Indexes
ALTER TABLE investor_allocations ADD INDEX idx_investor_name (investor_name);
ALTER TABLE investor_allocations ADD INDEX idx_starting_capital (starting_capital);
ALTER TABLE withdrawals ADD INDEX idx_status (status);
ALTER TABLE withdrawals ADD INDEX idx_investor_status (investor_name, status);
ALTER TABLE broker_balance ADD INDEX idx_recorded_at (recorded_at);
ALTER TABLE broker_log ADD INDEX idx_log_date (log_date);
ALTER TABLE audit_logs ADD INDEX idx_created_at (created_at);
ALTER TABLE audit_logs ADD INDEX idx_user_id (user_id);

-- 3. Ensure default settings
INSERT INTO settings (setting_key, setting_value) VALUES 
('theme', 'light'),
('language', 'en'),
('company_name', 'PAMM'),
('fee_rate', '20'),
('myr_rate', '4.2'),
('allow_investor_signup', '0'),
('require_2fa', '0'),
('session_timeout', '3600'),
('primary_color', '#2563eb'),
('timezone', 'Asia/Kuala_Lumpur')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- 4. Default currency rates
DELETE FROM currency_rates;
INSERT INTO currency_rates (currency_code, rate_to_usd) VALUES 
('USD', 1), ('MYR', 4.2), ('EUR', 0.92), ('GBP', 0.79), ('SGD', 1.34);

-- 5. Sample data if tables are empty
INSERT INTO users (username, password, role) 
SELECT 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users LIMIT 1);

INSERT INTO investor_allocations (investor_name, starting_capital, qr_code)
SELECT 'Demo Investor', 1000.00, 'QR-DEMO-001'
WHERE NOT EXISTS (SELECT 1 FROM investor_allocations LIMIT 1);

INSERT INTO broker_balance (balance)
SELECT 1000.00
WHERE NOT EXISTS (SELECT 1 FROM broker_balance LIMIT 1);