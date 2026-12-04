USE saas_transfert;

INSERT IGNORE INTO users (name,email,phone,password,role,is_active)
VALUES ('Admin','admin','0700000001','$2y$12$0/dP08kBzAs0k0zb6sGpo.AcAUYr2W//GTbu7SE74dcFjk82QvOuC','boss',1);

SET @boss_id = (SELECT id FROM users WHERE email='admin');

INSERT IGNORE INTO boss_accounts (boss_id,balance)
SELECT id,0 FROM users WHERE id=@boss_id AND role='boss';

INSERT IGNORE INTO subscription_plans (code,name,max_partners,max_transactions_month,price_monthly,is_active)
VALUES ('starter','Starter',10,5000,15000,1);

INSERT IGNORE INTO subscriptions (boss_id,plan_id,period,starts_at,ends_at,status)
SELECT @boss_id,id,'monthly',NOW(),DATE_ADD(NOW(),INTERVAL 1 MONTH),'active'
FROM subscription_plans WHERE code='starter';

INSERT IGNORE INTO users (boss_id,name,email,phone,promo_code,qr_code,password,role,is_active,commission_rate)
VALUES
(@boss_id,'Awa Koné','awa@partenaire.ci','0700001001','AWA2026','/promo/AWA2026','$2y$12$qQGEtRc1BP3Lf3APdYooc.pLj/f4YqUmtusqmKZvmiwqOGPzZz7/i','partenaire',1,2.50),
(@boss_id,'Moussa Traoré','moussa@partenaire.ci','0700001002','MOUSSA26','/promo/MOUSSA26','$2y$12$qQGEtRc1BP3Lf3APdYooc.pLj/f4YqUmtusqmKZvmiwqOGPzZz7/i','partenaire',1,3.00);

INSERT IGNORE INTO partner_ceilings (partner_id,boss_id,daily_limit,monthly_limit,used_today,used_month)
SELECT id,@boss_id,50000,500000,18000,120000 FROM users WHERE email='awa@partenaire.ci';

INSERT IGNORE INTO partner_ceilings (partner_id,boss_id,daily_limit,monthly_limit,used_today,used_month)
SELECT id,@boss_id,75000,750000,68000,220000 FROM users WHERE email='moussa@partenaire.ci';

INSERT IGNORE INTO offers (name,description,operator,type,operator_price,is_active,sort_order)
VALUES
('Pass jour 500 Mo','Pass internet journalier','MTN','data',400,1,1),
('Pass semaine 2 Go','Pass internet hebdomadaire','Orange','data',1700,1,2),
('Forfait voix 1000 F','Crédits voix','Moov','voix',850,1,3);

INSERT IGNORE INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
SELECT @boss_id,id,500,1,1 FROM offers WHERE name='Pass jour 500 Mo' AND operator='MTN';
INSERT IGNORE INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
SELECT @boss_id,id,2000,1,2 FROM offers WHERE name='Pass semaine 2 Go' AND operator='Orange';
INSERT IGNORE INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
SELECT @boss_id,id,1000,1,3 FROM offers WHERE name='Forfait voix 1000 F' AND operator='Moov';

INSERT IGNORE INTO transactions (reference,boss_id,partner_id,offer_id,client_phone,amount,cost,status,executed_at)
SELECT 'TX-DEMO-001',@boss_id,p.id,o.id,'0701010101',500,400,'success',NOW()
FROM users p JOIN offers o ON o.name='Pass jour 500 Mo' WHERE p.email='awa@partenaire.ci';

INSERT IGNORE INTO transactions (reference,boss_id,partner_id,offer_id,client_phone,amount,cost,status,executed_at)
SELECT 'TX-DEMO-002',@boss_id,p.id,o.id,'0702020202',2000,1700,'failed',NOW()
FROM users p JOIN offers o ON o.name='Pass semaine 2 Go' WHERE p.email='moussa@partenaire.ci';

INSERT IGNORE INTO cash_closures (boss_id,partner_id,period_start,period_end,total_transactions,total_amount,amount_collected,status)
SELECT @boss_id,id,NOW() - INTERVAL 1 DAY,NOW(),2,2500,2500,'open' FROM users WHERE email='awa@partenaire.ci';
