-- PAMM Database Schema - Complete
-- Run these SQL commands to set up the database

-- Create database
CREATE DATABASE IF NOT EXISTS pamm_db;
USE pamm_db;

-- Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'investor') DEFAULT 'investor',
    totp_secret VARCHAR(32) DEFAULT NULL,
    totp_enabled TINYINT(1) DEFAULT 0,
    language VARCHAR(5) DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Investor allocations table (14 columns)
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

-- Broker balance tracking
CREATE TABLE IF NOT EXISTS broker_balance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    balance DECIMAL(15,2) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Currency rates
CREATE TABLE IF NOT EXISTS currency_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    currency_code VARCHAR(3) UNIQUE NOT NULL,
    rate_to_usd DECIMAL(10,4) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Manager wallet for fees
CREATE TABLE IF NOT EXISTS manager_wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opening_balance DECIMAL(15,2) DEFAULT 0,
    closing_balance DECIMAL(15,2) DEFAULT 0,
    fees_added DECIMAL(15,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Broker/Trade log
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

-- Invoices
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

-- Withdrawals
CREATE TABLE IF NOT EXISTS withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_name VARCHAR(100) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_by INT,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- IB Referrals
CREATE TABLE IF NOT EXISTS ib_referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    referrer_name VARCHAR(100) NOT NULL,
    referred_name VARCHAR(100) NOT NULL,
    commission_rate DECIMAL(5,2) DEFAULT 1.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Investor Groups
CREATE TABLE IF NOT EXISTS investor_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fee Tiers
CREATE TABLE IF NOT EXISTS fee_tiers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tier_name VARCHAR(50) NOT NULL,
    min_amount DECIMAL(15,2) DEFAULT 0,
    max_amount DECIMAL(15,2) DEFAULT 0,
    fee_percent DECIMAL(5,2) DEFAULT 20,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fund Transfers
CREATE TABLE IF NOT EXISTS fund_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_investor VARCHAR(100),
    to_investor VARCHAR(100),
    amount DECIMAL(15,2) NOT NULL,
    transfer_type ENUM('deposit', 'withdrawal', 'transfer') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message VARCHAR(255) NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Monthly Reports
CREATE TABLE IF NOT EXISTS monthly_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_month DATE NOT NULL,
    total_capital DECIMAL(15,2) DEFAULT 0,
    total_profit DECIMAL(15,2) DEFAULT 0,
    total_fees DECIMAL(15,2) DEFAULT 0,
    investor_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Documents
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_name VARCHAR(100) NOT NULL,
    doc_type VARCHAR(50) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    uploaded_by INT,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Messages
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_user VARCHAR(50) NOT NULL,
    to_user VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Email Queue
CREATE TABLE IF NOT EXISTS email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    to_email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Benchmarks
CREATE TABLE IF NOT EXISTS benchmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    benchmark_type VARCHAR(20) NOT NULL,
    value DECIMAL(10,2) DEFAULT 0,
    recorded_at DATE NOT NULL
);

-- API Keys
CREATE TABLE IF NOT EXISTS api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    api_key VARCHAR(64) UNIQUE NOT NULL,
    api_secret VARCHAR(64) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Settings
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Audit Logs
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index for performance
CREATE INDEX idx_investor_name ON investor_allocations(investor_name);
CREATE INDEX idx_log_date ON broker_log(log_date);
CREATE INDEX idx_created_at ON audit_logs(created_at);
CREATE INDEX idx_invoice_date ON invoices(invoice_date);