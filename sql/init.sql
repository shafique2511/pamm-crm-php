-- PAMM Default Data
-- Run after schema_complete.sql

USE pamm_db;

-- Default users (password: admin123)
-- bcrypt hash for 'admin123'
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager'),
('investor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'investor');

-- Currency rates
INSERT INTO currency_rates (currency_code, rate_to_usd) VALUES 
('USD', 1),
('MYR', 4.2),
('EUR', 0.92),
('GBP', 0.79),
('SGD', 1.34);

-- Settings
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
('timezone', 'Asia/Kuala_Lumpur');

-- Sample investors
INSERT INTO investor_allocations (investor_name, starting_capital, loss_carryover, qr_code) VALUES 
('Iqbal', 190.90, 0, 'QR-IQBAL-001'),
('Musa', 190.90, 0, 'QR-MUSA-001');

-- Broker balance
INSERT INTO broker_balance (balance) VALUES (381.81);

-- Fee tiers
INSERT INTO fee_tiers (tier_name, min_amount, max_amount, fee_percent) VALUES 
('Bronze', 0, 1000, 25),
('Silver', 1000, 5000, 20),
('Gold', 5000, 999999, 15);

-- Investor groups
INSERT INTO investor_groups (group_name, description) VALUES 
('VIP', 'High value investors'),
('Standard', 'Regular investors');