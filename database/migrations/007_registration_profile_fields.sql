USE saas_transfert;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS business_name VARCHAR(120) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS whatsapp_phone VARCHAR(20) NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS city VARCHAR(80) NULL AFTER whatsapp_phone,
    ADD COLUMN IF NOT EXISTS zone VARCHAR(100) NULL AFTER city,
    ADD COLUMN IF NOT EXISTS referral_source VARCHAR(80) NULL AFTER zone,
    ADD COLUMN IF NOT EXISTS phone_verified_at DATETIME NULL AFTER is_active;

ALTER TABLE users
    ADD INDEX IF NOT EXISTS idx_users_phone (phone);
