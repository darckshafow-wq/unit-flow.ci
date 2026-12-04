USE saas_transfert;

SET @has_client_platform_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'subscription_plans'
      AND COLUMN_NAME = 'has_client_platform'
);
SET @has_client_platform_sql = IF(
    @has_client_platform_exists = 0,
    'ALTER TABLE subscription_plans ADD COLUMN has_client_platform TINYINT(1) NOT NULL DEFAULT 0',
    'DO 0'
);
PREPARE has_client_platform_stmt FROM @has_client_platform_sql;
EXECUTE has_client_platform_stmt;
DEALLOCATE PREPARE has_client_platform_stmt;
