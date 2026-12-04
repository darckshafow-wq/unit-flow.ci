USE saas_transfert;

SET @has_client_id = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'transactions'
      AND COLUMN_NAME = 'client_id'
);
SET @client_id_sql = IF(
    @has_client_id = 0,
    'ALTER TABLE transactions ADD COLUMN client_id INT UNSIGNED NULL AFTER partner_id, ADD INDEX idx_client_trans (client_id), ADD CONSTRAINT fk_transactions_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE SET NULL',
    'DO 0'
);
PREPARE client_id_stmt FROM @client_id_sql;
EXECUTE client_id_stmt;
DEALLOCATE PREPARE client_id_stmt;

CREATE TABLE IF NOT EXISTS client_transaction_reports (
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
    CONSTRAINT fk_client_report_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_client_report_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_client_report_boss FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
