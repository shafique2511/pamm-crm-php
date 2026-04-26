-- Wave 2 additional tables
CREATE TABLE IF NOT EXISTS investor_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS fee_tiers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tier_name VARCHAR(50) NOT NULL,
    min_amount DECIMAL(15,2) DEFAULT 0,
    max_amount DECIMAL(15,2) DEFAULT 0,
    fee_percent DECIMAL(5,2) DEFAULT 20,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS fund_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_investor VARCHAR(100),
    to_investor VARCHAR(100),
    amount DECIMAL(15,2) NOT NULL,
    transfer_type ENUM('deposit','withdrawal','transfer') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS monthly_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_month DATE NOT NULL,
    total_capital DECIMAL(15,2) DEFAULT 0,
    total_profit DECIMAL(15,2) DEFAULT 0,
    total_fees DECIMAL(15,2) DEFAULT 0,
    investor_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Wave 3 additional tables
CREATE TABLE IF NOT EXISTS benchmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    benchmark_type VARCHAR(20) NOT NULL,
    value DECIMAL(10,2) DEFAULT 0,
    recorded_at DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    api_key VARCHAR(64) UNIQUE NOT NULL,
    api_secret VARCHAR(64) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Extra settings for Wave 3
INSERT INTO settings (setting_key, setting_value) VALUES 
('allow_investor_signup', '0'),
('language', 'en')
ON DUPLICATE KEY UPDATE setting_value = 'en';