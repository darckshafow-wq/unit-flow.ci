USE saas_transfert;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS promo_code VARCHAR(30) NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS qr_code VARCHAR(255) NULL AFTER promo_code,
    ADD COLUMN IF NOT EXISTS commission_rate DECIMAL(5,2) NOT NULL DEFAULT 2.00 AFTER qr_code,
    ADD COLUMN IF NOT EXISTS commission_fixed_amount INT UNSIGNED NOT NULL DEFAULT 0 AFTER commission_rate,
    ADD COLUMN IF NOT EXISTS referred_by_partner_id INT UNSIGNED NULL AFTER role,
    ADD UNIQUE INDEX IF NOT EXISTS unique_promo_code (promo_code);
ALTER TABLE transactions
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NOT NULL DEFAULT 'Espèces';

CREATE TABLE IF NOT EXISTS commissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    boss_id INT UNSIGNED NOT NULL,
    partner_id INT UNSIGNED NOT NULL,
    transaction_id INT UNSIGNED NULL,
    amount INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (boss_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (partner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL
) ENGINE=InnoDB;
