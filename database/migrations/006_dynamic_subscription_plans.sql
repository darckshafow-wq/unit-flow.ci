USE saas_transfert;

SET @has_price_trial = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'subscription_plans'
      AND COLUMN_NAME = 'price_trial'
);
SET @price_trial_sql = IF(
    @has_price_trial = 0,
    'ALTER TABLE subscription_plans ADD COLUMN price_trial INT UNSIGNED NOT NULL DEFAULT 0 AFTER max_transactions_month',
    'DO 0'
);
PREPARE price_trial_stmt FROM @price_trial_sql;
EXECUTE price_trial_stmt;
DEALLOCATE PREPARE price_trial_stmt;

SET @has_trial_days = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'subscription_plans'
      AND COLUMN_NAME = 'trial_days'
);
SET @trial_days_sql = IF(
    @has_trial_days = 0,
    'ALTER TABLE subscription_plans ADD COLUMN trial_days SMALLINT UNSIGNED NOT NULL DEFAULT 15 AFTER price_trial',
    'DO 0'
);
PREPARE trial_days_stmt FROM @trial_days_sql;
EXECUTE trial_days_stmt;
DEALLOCATE PREPARE trial_days_stmt;

SET @subscription_period_type = (
    SELECT COLUMN_TYPE FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'subscriptions'
      AND COLUMN_NAME = 'period'
    LIMIT 1
);
SET @subscription_period_sql = IF(
    @subscription_period_type IS NOT NULL AND @subscription_period_type NOT LIKE "%'trial'%",
    "ALTER TABLE subscriptions MODIFY period ENUM('trial','weekly','monthly','quarterly','yearly') NOT NULL",
    'DO 0'
);
PREPARE subscription_period_stmt FROM @subscription_period_sql;
EXECUTE subscription_period_stmt;
DEALLOCATE PREPARE subscription_period_stmt;

INSERT INTO subscription_plans
    (code,name,max_partners,max_transactions_month,price_trial,trial_days,price_weekly,price_monthly,price_quarterly,price_yearly,has_client_platform,features,is_active)
VALUES
    ('frere','Frère',1,300,0,15,0,5000,0,0,0,
     JSON_OBJECT('account_float',true,'ceilings','basic','promo_qr',true,'cash_management','basic','offer_catalog',true,'client_platform',false,'commissions','basic','statistics','basic','export_csv',false,'history_days',15,'support','standard','max_boss_users',1,'white_label',false,'api_access',false),1),
    ('starter','Starter',5,2000,0,15,0,15000,40000,140000,0,
     JSON_OBJECT('account_float',true,'ceilings','standard','promo_qr',true,'cash_management','standard','offer_catalog',true,'client_platform',false,'commissions','standard','statistics','basic','export_csv',false,'history_days',90,'support','standard','max_boss_users',1,'white_label',false,'api_access',false),1),
    ('pro','Pro',20,10000,0,15,0,35000,95000,320000,1,
     JSON_OBJECT('account_float',true,'ceilings','advanced','promo_qr',true,'cash_management','standard','offer_catalog',true,'client_platform',true,'commissions','advanced','statistics','advanced','export_csv',true,'history_days',0,'support','priority','max_boss_users',2,'white_label',false,'api_access',false),1),
    ('business','Business',0,0,0,15,0,75000,200000,700000,1,
     JSON_OBJECT('account_float',true,'ceilings','advanced','promo_qr',true,'cash_management','standard','offer_catalog',true,'client_platform',true,'commissions','advanced','statistics','advanced','export_csv',true,'history_days',0,'support','dedicated','max_boss_users',0,'white_label',true,'api_access',true),1)
ON DUPLICATE KEY UPDATE
    max_partners=IF(features IS NULL,VALUES(max_partners),max_partners),
    max_transactions_month=IF(features IS NULL,VALUES(max_transactions_month),max_transactions_month),
    price_trial=IF(features IS NULL,VALUES(price_trial),price_trial),
    trial_days=IF(features IS NULL,VALUES(trial_days),trial_days),
    price_weekly=IF(features IS NULL,VALUES(price_weekly),price_weekly),
    price_monthly=IF(features IS NULL,VALUES(price_monthly),price_monthly),
    price_quarterly=IF(features IS NULL,VALUES(price_quarterly),price_quarterly),
    price_yearly=IF(features IS NULL,VALUES(price_yearly),price_yearly),
    has_client_platform=IF(features IS NULL,VALUES(has_client_platform),has_client_platform),
    features=COALESCE(features,VALUES(features));
