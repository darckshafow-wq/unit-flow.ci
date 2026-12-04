CREATE DATABASE IF NOT EXISTS saas_transfert CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saas_transfert;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    promo_code VARCHAR(30) NULL,
    qr_code VARCHAR(255) NULL,
    commission_rate DECIMAL(5,2) NOT NULL DEFAULT 2.00,
    commission_fixed_amount INT UNSIGNED NOT NULL DEFAULT 0,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'boss', 'partenaire', 'client') NOT NULL DEFAULT 'partenaire',
    referred_by_partner_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    partner_status ENUM('active', 'suspended', 'disabled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_boss (boss_id),
    INDEX idx_role (role),
    UNIQUE KEY unique_promo_code (promo_code)
) ENGINE=InnoDB;

CREATE TABLE boss_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL UNIQUE,
    balance BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscription_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    max_partners INT UNSIGNED NOT NULL DEFAULT 5,
    max_transactions_month INT UNSIGNED NOT NULL DEFAULT 1500,
    price_trial INT UNSIGNED NOT NULL DEFAULT 0,
    trial_days SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    price_weekly INT UNSIGNED DEFAULT 0,
    price_monthly INT UNSIGNED DEFAULT 0,
    price_quarterly INT UNSIGNED DEFAULT 0,
    price_yearly INT UNSIGNED DEFAULT 0,
    has_client_platform TINYINT(1) NOT NULL DEFAULT 0,
    features JSON NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    period ENUM('trial', 'weekly', 'monthly', 'quarterly', 'yearly') NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id)
) ENGINE=InnoDB;

CREATE TABLE offers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    operator VARCHAR(50) NOT NULL,
    type ENUM('data', 'voix', 'unites', 'mixte') NOT NULL DEFAULT 'data',
    operator_price INT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE boss_offers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    offer_id INT UNSIGNED NOT NULL,
    sale_price INT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_boss_offer (boss_id, offer_id),
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE partner_ceilings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    partner_id INT UNSIGNED NOT NULL,
    boss_id INT UNSIGNED NOT NULL,
    daily_limit INT UNSIGNED NOT NULL DEFAULT 50000,
    monthly_limit INT UNSIGNED NOT NULL DEFAULT 500000,
    used_today INT UNSIGNED NOT NULL DEFAULT 0,
    used_month INT UNSIGNED NOT NULL DEFAULT 0,
    last_reset_date DATE NULL,
    last_daily_reset_date DATE NULL,
    last_monthly_reset_date DATE NULL,
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_partner (partner_id),
    FOREIGN KEY (partner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(30) NOT NULL UNIQUE,
    boss_id INT UNSIGNED NOT NULL,
    partner_id INT UNSIGNED NOT NULL,
    client_id INT UNSIGNED NULL,
    offer_id INT UNSIGNED NULL,
    client_phone VARCHAR(20) NOT NULL,
    amount INT UNSIGNED NOT NULL,
    cost INT UNSIGNED DEFAULT 0,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Espèces',
    payment_status ENUM('unpaid', 'paid', 'refund_pending', 'refunded') NOT NULL DEFAULT 'unpaid',
    payment_reference VARCHAR(60) NULL,
    refund_reference VARCHAR(60) NULL,
    status ENUM('pending', 'awaiting_agency', 'success', 'failed', 'failed_after_payment', 'refunded', 'cancelled') DEFAULT 'pending',
    operator_response TEXT NULL,
    failure_reason VARCHAR(255) NULL,
    executed_at DATETIME NULL,
    refunded_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_boss_trans (boss_id),
    INDEX idx_partner_trans (partner_id),
    INDEX idx_client_trans (client_id),
    INDEX idx_status (status),
    FOREIGN KEY (boss_id) REFERENCES users(id),
    FOREIGN KEY (partner_id) REFERENCES users(id),
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE client_transaction_reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT UNSIGNED NOT NULL UNIQUE,
    client_id INT UNSIGNED NOT NULL,
    boss_id INT UNSIGNED NOT NULL,
    category ENUM('not_received','wrong_number','payment_problem','other') NOT NULL,
    message VARCHAR(1000) NOT NULL,
    status ENUM('open','in_review','resolved','rejected') NOT NULL DEFAULT 'open',
    resolution_note VARCHAR(1000) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_client_reports_boss_status (boss_id,status,created_at),
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE account_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    type ENUM('recharge','debit','adjustment') NOT NULL,
    amount BIGINT UNSIGNED NOT NULL,
    balance_after BIGINT UNSIGNED NOT NULL,
    partner_id INT UNSIGNED NULL,
    transaction_id INT UNSIGNED NULL,
    payment_method VARCHAR(50) NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_account_transaction (transaction_id),
    INDEX idx_account_movements_boss_created (boss_id,created_at),
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (partner_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cash_closures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    partner_id INT UNSIGNED NOT NULL,
    period_start DATETIME NOT NULL,
    period_end DATETIME NOT NULL,
    total_transactions INT UNSIGNED DEFAULT 0,
    total_amount INT UNSIGNED DEFAULT 0,
    amount_collected INT UNSIGNED DEFAULT 0,
    status ENUM('open', 'closed', 'validated') DEFAULT 'open',
    validated_at DATETIME NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (boss_id) REFERENCES users(id),
    FOREIGN KEY (partner_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE commissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    partner_id INT UNSIGNED NOT NULL,
    transaction_id INT UNSIGNED NULL,
    amount INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending', 'paid') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (partner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
