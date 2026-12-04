USE saas_transfert;

SET @has_partner_status = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'partner_status'
);
SET @sql_partner_status = IF(
    @has_partner_status = 0,
    "ALTER TABLE users ADD COLUMN partner_status ENUM('active','suspended','disabled') NOT NULL DEFAULT 'active' AFTER is_active",
    'DO 0'
);
PREPARE stmt_ps FROM @sql_partner_status;
EXECUTE stmt_ps;
DEALLOCATE PREPARE stmt_ps;

UPDATE users
SET partner_status = 'suspended'
WHERE role = 'partenaire' AND is_active = 0 AND partner_status = 'active';
