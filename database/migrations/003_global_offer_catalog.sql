USE saas_transfert;

ALTER TABLE users
    MODIFY role ENUM('super_admin','boss','partenaire','client') NOT NULL DEFAULT 'partenaire';

SET @operator_price_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'offers' AND COLUMN_NAME = 'operator_price'
);
SET @operator_price_sql = IF(
    @operator_price_exists = 0,
    'ALTER TABLE offers ADD COLUMN operator_price INT UNSIGNED NOT NULL DEFAULT 0',
    'DO 0'
);
PREPARE operator_price_stmt FROM @operator_price_sql;
EXECUTE operator_price_stmt;
DEALLOCATE PREPARE operator_price_stmt;

CREATE TABLE IF NOT EXISTS boss_offer_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    offer_id INT UNSIGNED NOT NULL,
    price INT UNSIGNED NOT NULL,
    cost INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_boss_offer (boss_id, offer_id),
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS boss_offers (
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

UPDATE offers
SET operator_price=COALESCE(cost,price)
WHERE operator_price=0;

INSERT IGNORE INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
SELECT o.boss_id,o.id,COALESCE(settings.price,o.price),
       COALESCE(settings.is_active,o.is_active),COALESCE(settings.sort_order,o.sort_order)
FROM offers o
LEFT JOIN boss_offer_settings settings ON settings.offer_id=o.id AND settings.boss_id=o.boss_id
WHERE o.boss_id IS NOT NULL;

INSERT IGNORE INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
SELECT settings.boss_id,settings.offer_id,settings.price,settings.is_active,settings.sort_order
FROM boss_offer_settings settings
JOIN offers o ON o.id=settings.offer_id;

UPDATE offers SET boss_id=NULL WHERE boss_id IS NOT NULL;

ALTER TABLE offers
    MODIFY price INT UNSIGNED NULL DEFAULT NULL,
    MODIFY cost INT UNSIGNED NULL DEFAULT NULL;
