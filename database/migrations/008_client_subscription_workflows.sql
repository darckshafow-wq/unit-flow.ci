USE saas_transfert;

ALTER TABLE transactions
    MODIFY status ENUM('pending', 'awaiting_agency', 'success', 'failed', 'failed_after_payment', 'refunded', 'cancelled') DEFAULT 'pending';

SET @has_payment_status = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'payment_status'
);
SET @sql_payment_status = IF(
    @has_payment_status = 0,
    "ALTER TABLE transactions ADD COLUMN payment_status ENUM('unpaid','paid','refund_pending','refunded') NOT NULL DEFAULT 'unpaid' AFTER payment_method",
    'DO 0'
);
PREPARE stmt_ps FROM @sql_payment_status;
EXECUTE stmt_ps;
DEALLOCATE PREPARE stmt_ps;

SET @has_payment_ref = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'payment_reference'
);
SET @sql_payment_ref = IF(
    @has_payment_ref = 0,
    'ALTER TABLE transactions ADD COLUMN payment_reference VARCHAR(60) NULL AFTER payment_status',
    'DO 0'
);
PREPARE stmt_pr FROM @sql_payment_ref;
EXECUTE stmt_pr;
DEALLOCATE PREPARE stmt_pr;

SET @has_refund_ref = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'refund_reference'
);
SET @sql_refund_ref = IF(
    @has_refund_ref = 0,
    'ALTER TABLE transactions ADD COLUMN refund_reference VARCHAR(60) NULL AFTER payment_reference',
    'DO 0'
);
PREPARE stmt_rr FROM @sql_refund_ref;
EXECUTE stmt_rr;
DEALLOCATE PREPARE stmt_rr;

SET @has_refunded_at = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'refunded_at'
);
SET @sql_refunded_at = IF(
    @has_refunded_at = 0,
    'ALTER TABLE transactions ADD COLUMN refunded_at DATETIME NULL AFTER executed_at',
    'DO 0'
);
PREPARE stmt_ra FROM @sql_refunded_at;
EXECUTE stmt_ra;
DEALLOCATE PREPARE stmt_ra;

SET @has_failure_reason = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'failure_reason'
);
SET @sql_failure_reason = IF(
    @has_failure_reason = 0,
    'ALTER TABLE transactions ADD COLUMN failure_reason VARCHAR(255) NULL AFTER operator_response',
    'DO 0'
);
PREPARE stmt_fr FROM @sql_failure_reason;
EXECUTE stmt_fr;
DEALLOCATE PREPARE stmt_fr;

UPDATE transactions
SET payment_status = 'paid'
WHERE status = 'success' AND payment_status = 'unpaid';
