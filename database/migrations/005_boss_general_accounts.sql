USE saas_transfert;

CREATE TABLE IF NOT EXISTS boss_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL UNIQUE,
    balance BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS account_movements (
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

INSERT IGNORE INTO boss_accounts (boss_id,balance)
SELECT id,0 FROM users WHERE role='boss';

SET @last_daily_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_ceilings' AND COLUMN_NAME='last_daily_reset_date'
);
SET @last_daily_sql = IF(
    @last_daily_exists=0,
    'ALTER TABLE partner_ceilings ADD COLUMN last_daily_reset_date DATE NULL',
    'DO 0'
);
PREPARE last_daily_stmt FROM @last_daily_sql;
EXECUTE last_daily_stmt;
DEALLOCATE PREPARE last_daily_stmt;

SET @last_monthly_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_ceilings' AND COLUMN_NAME='last_monthly_reset_date'
);
SET @last_monthly_sql = IF(
    @last_monthly_exists=0,
    'ALTER TABLE partner_ceilings ADD COLUMN last_monthly_reset_date DATE NULL',
    'DO 0'
);
PREPARE last_monthly_stmt FROM @last_monthly_sql;
EXECUTE last_monthly_stmt;
DEALLOCATE PREPARE last_monthly_stmt;

UPDATE partner_ceilings
SET last_daily_reset_date=COALESCE(last_daily_reset_date,last_reset_date),
    last_monthly_reset_date=COALESCE(last_monthly_reset_date,
        CASE WHEN last_reset_date IS NULL THEN NULL ELSE DATE_FORMAT(last_reset_date,'%Y-%m-01') END);
