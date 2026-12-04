<?php
require_once __DIR__ . '/../app/config/constants.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/helpers/functions.php';

Session::start();

$promo = trim((string)($_GET['promo'] ?? ''));
if ($promo !== '') {
    if (Auth::check() && Auth::role() === ROLE_CLIENT) {
        redirect('/client/code-promo.php?promo=' . urlencode($promo));
    }
    if (!Auth::check()) {
        redirect('/client/register.php?promo=' . urlencode($promo));
    }
}

$plans = [];
try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT code, name, max_partners, max_transactions_month, price_monthly, has_client_platform
                        FROM subscription_plans WHERE is_active=1 ORDER BY price_monthly ASC, id ASC LIMIT 4");
    $plans = $stmt->fetchAll() ?: [];
} catch (Throwable $e) {
    $plans = [];
}

if (!$plans) {
    $plans = [
        ['code' => 'frere', 'name' => 'Frère', 'max_partners' => 1, 'max_transactions_month' => 300, 'price_monthly' => 5000, 'has_client_platform' => 0],
        ['code' => 'starter', 'name' => 'Starter', 'max_partners' => 5, 'max_transactions_month' => 2000, 'price_monthly' => 15000, 'has_client_platform' => 0],
        ['code' => 'pro', 'name' => 'Pro', 'max_partners' => 20, 'max_transactions_month' => 10000, 'price_monthly' => 35000, 'has_client_platform' => 1],
        ['code' => 'business', 'name' => 'Business', 'max_partners' => 0, 'max_transactions_month' => 0, 'price_monthly' => 75000, 'has_client_platform' => 1],
    ];
}

$isLoggedIn = Auth::check();
require __DIR__ . '/../views/landing.php';
