-- PAMM Database Schema
-- Wave 1 Core features

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'investor') DEFAULT 'investor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Investor allocations table (14 columns)
CREATE TABLE investor_allocations (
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

-- Broker balance tracking
CREATE TABLE broker_balance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    balance DECIMAL(15,2) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Currency rates
CREATE TABLE currency_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    currency_code VARCHAR(3) UNIQUE NOT NULL,
    rate_to_usd DECIMAL(10,4) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Manager wallet for fees
CREATE TABLE manager_wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opening_balance DECIMAL(15,2) DEFAULT 0,
    closing_balance DECIMAL(15,2) DEFAULT 0,
    fees_added DECIMAL(15,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Broker/Trade log
CREATE TABLE broker_log (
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

-- Invoices
CREATE TABLE invoices (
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

-- Settings
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Wave 2 Pro tables
CREATE TABLE withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_name VARCHAR(100) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_by INT,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ib_referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    referrer_name VARCHAR(100) NOT NULL,
    referred_name VARCHAR(100) NOT NULL,
    commission_rate DECIMAL(5,2) DEFAULT 1.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);