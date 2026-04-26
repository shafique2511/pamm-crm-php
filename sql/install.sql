-- PAMM Installation Script
-- Run these SQL commands in order to set up the database

-- 1. Create database (run in MySQL first):
-- CREATE DATABASE pamm_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE pamm_db;

-- 2. Core Schema
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'investor') DEFAULT 'investor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS investor_allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_name VARCHAR(100) NOT NULL,
    starting_capital DECIMAL(15,2) DEFAULT 0,
    loss_carryover DECIMAL(15,2) DEFAULT 0,
    share_percent DECIMAL(10,8) DEFAULT 0,
    individual_profit DECIMAL(15,2) DEFAULT 0,
    manager_fee DECIMAL(15,2) DEFAULT 0,
    net_profit DECIMAL(15,2) DEFAULT 0,
    reinvest_amount DECIMAL(15,2) DEFAULT 0,
    cash_payout DECIMAL(15,2) DEFAULT 0,
    ending_capital DECIMAL(15,2) DEFAULT 0,
    qr_code VARCHAR(255) DEFAULT '',
    fee_collected DECIMAL(15,2) DEFAULT 0,
    unpaid_fee DECIMAL(15,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS broker_balance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    balance DECIMAL(15,2) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS currency_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    currency_code VARCHAR(3) UNIQUE NOT NULL,
    rate_to_usd DECIMAL(10,4) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS manager_wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opening_balance DECIMAL(15,2) DEFAULT 0,
    closing_balance DECIMAL(15,2) DEFAULT 0,
    fees_added DECIMAL(15,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS broker_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_date DATE NOT NULL,
    balance_before DECIMAL(15,2) NOT NULL,
    balance_after DECIMAL(15,2) NOT NULL,
    pool_profit DECIMAL(15,2) DEFAULT 0,
    fees_earned DECIMAL(15,2) DEFAULT 0,
    cash_payouts DECIMAL(15,2) DEFAULT 0,
    roi_percent DECIMAL(10,8) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_name VARCHAR(100) NOT NULL,
    invoice_date DATE NOT NULL,
    starting_balance DECIMAL(15,2) DEFAULT 0,
    gross_profit DECIMAL(15,2) DEFAULT 0,
    manager_fee DECIMAL(15,2) DEFAULT 0,
    net_profit DECIMAL(15,2) DEFAULT 0,
    payout_usd DECIMAL(15,2) DEFAULT 0,
    payout_myr DECIMAL(15,2) DEFAULT 0,
    status ENUM('pending', 'paid') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_name VARCHAR(100) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_by INT,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Indexes for Performance
ALTER TABLE investor_allocations ADD INDEX idx_investor_name (investor_name);
ALTER TABLE withdrawals ADD INDEX idx_status (status);
ALTER TABLE broker_balance ADD INDEX idx_recorded_at (recorded_at);
ALTER TABLE audit_logs ADD INDEX idx_created_at (created_at);

-- 4. Default Users (password: admin123)
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager');

-- 5. Settings
INSERT INTO settings (setting_key, setting_value) VALUES 
('theme', 'light'),
('language', 'en'),
('company_name', 'PAMM'),
('fee_rate', '20');

-- 6. Currency Rates
INSERT INTO currency_rates (currency_code, rate_to_usd) VALUES 
('USD', 1), ('MYR', 4.2);

-- 7. Sample Data
INSERT INTO investor_allocations (investor_name, starting_capital, qr_code) VALUES 
('Demo', 1000.00, 'QR-DEMO-001');

INSERT INTO broker_balance (balance) VALUES (1000.00);