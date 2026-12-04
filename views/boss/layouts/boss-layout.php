<?php
function bossLayoutContext(?array $set = null): array
{
    static $context = [];
    if ($set !== null) {
        $context = $set;
    }
    return $context;
}

function bossLayoutStart(string $title, string $active): void
{
    $ctx = bossLayoutContext();
    $subscriptionAccess = $ctx['subscriptionAccess'] ?? null;
    if ($subscriptionAccess === null) {
        require_once __DIR__ . '/../../../app/models/Subscription.php';
        $subModel = new Subscription();
        $subscriptionAccess = $subModel->accessForBoss((int)Session::get('boss_id', 0));
    }
    $subscriptionUsage = $ctx['subscriptionUsage'] ?? [];
    $planFeatures = $subscriptionAccess['subscription']['features'] ?? [];
    $clientPlatformEnabled = !empty($planFeatures['client_platform']) || !empty($subscriptionAccess['subscription']['has_client_platform']);
    $unreadCount = (int)($ctx['unreadNotificationsCount'] ?? 0);
    $balanceAlert = $ctx['balanceAlert'] ?? ['level' => 'ok'];
    $pageError = $ctx['pageError'] ?? null;
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - UnitFlow CI</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/boss-enhanced.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap">
</head>
<body>
<div class="dashboard">
    <div id="boss-sidebar-backdrop" class="boss-sidebar-backdrop"></div>
    <aside class="sidebar">
        <div class="logo">UnitFlow CI <span>Espace Boss</span></div>
        <nav>
            <a href="/boss/index.php"<?= $active === 'dashboard' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">dashboard</span>Dashboard</a>
            <a href="/boss/abonnement.php"<?= $active === 'subscription' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">workspace_premium</span>Mon abonnement</a>
            <a href="/boss/partenaires/liste.php"<?= $active === 'partners' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">handshake</span>Partenaires</a>
            <?php if ($clientPlatformEnabled): ?>
                <a href="/boss/clients.php"<?= $active === 'clients' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">groups</span>Clients réseau</a>
            <?php endif; ?>
            <a href="/boss/transactions.php"<?= $active === 'transactions' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">swap_horiz</span>Transactions</a>
            <?php if (!empty($planFeatures['offer_catalog'])): ?><a href="/boss/nouvelle-transaction.php"<?= $active === 'new-transaction' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">add_circle</span>Nouvelle souscription</a><?php endif; ?>
            <a href="/boss/reclamations.php"<?= $active === 'client-reports' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">support_agent</span>Réclamations Clients</a>
            <?php if (!empty($planFeatures['account_float'])): ?><a href="/boss/compte-general.php"<?= $active === 'general-account' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">account_balance</span>Compte Général</a><?php endif; ?>
            <?php if (!empty($planFeatures['ceilings']) && $planFeatures['ceilings'] !== 'none'): ?><a href="/boss/plafonds.php"<?= $active === 'ceilings' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">account_balance_wallet</span>Plafonds</a><?php endif; ?>
            <?php if (!empty($planFeatures['cash_management']) && $planFeatures['cash_management'] !== 'none'): ?><a href="/boss/caisse.php"<?= $active === 'cash' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">point_of_sale</span>Caisse</a><?php endif; ?>
            <?php if (!empty($planFeatures['offer_catalog'])): ?><a href="/boss/offres.php"<?= $active === 'offers' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">local_offer</span>Offres</a><?php endif; ?>
            <?php if (!empty($planFeatures['commissions']) && $planFeatures['commissions'] !== 'none'): ?><a href="/boss/commissions.php"<?= $active === 'commissions' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">percent</span>Commissions</a><?php endif; ?>
            <?php if (!empty($planFeatures['statistics']) && $planFeatures['statistics'] !== 'none'): ?><a href="/boss/statistiques.php"<?= $active === 'stats' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">bar_chart</span>Statistiques</a><?php endif; ?>
            <a href="/boss/notifications.php"<?= $active === 'notifications' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">notifications</span>Notifications
                <?php if ($unreadCount > 0): ?><span class="boss-nav-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="/boss/parametres.php"<?= $active === 'settings' ? ' class="active"' : '' ?>><span class="material-symbols-outlined">settings</span>Paramètres</a>
            <a href="/auth/logout.php"><span class="material-symbols-outlined">logout</span>Déconnexion</a>
        </nav>
    </aside>
    <header class="boss-header">
        <div class="boss-header-left">
            <button type="button" id="boss-menu-toggle" class="boss-menu-toggle" aria-label="Ouvrir le menu" aria-expanded="false">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <form class="boss-search" action="/boss/transactions.php" method="get">
                <span class="material-symbols-outlined">search</span>
                <input name="phone" type="search" placeholder="Rechercher une transaction...">
            </form>
        </div>
        <div class="boss-header-actions">
            <button type="button" class="btn btn-primary btn-sm" data-open-plan-modal style="min-height:36px">
                <span class="material-symbols-outlined" style="font-size:17px">workspace_premium</span>
                <span><?= e($subscriptionAccess['subscription']['name'] ?? 'Choisir un plan') ?></span>
            </button>
            <a href="/boss/notifications.php" class="boss-bell-btn" title="Centre de notifications" aria-label="Notifications">
                <span class="material-symbols-outlined">notifications</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="boss-bell-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <a href="/boss/parametres.php" class="boss-avatar" title="Paramètres du compte">
                <span class="material-symbols-outlined">person</span>
            </a>
        </div>
    </header>
    <main class="main-content">
    <?php
    $expiryAlert = $subscriptionUsage['expiry_alert'] ?? null;
    $daysRem = (int)($subscriptionUsage['days_remaining'] ?? 0);
    if (empty($subscriptionAccess['writable'])):
    ?>
        <div class="sub-alert-banner danger">
            <div class="sub-alert-banner-left">
                <span class="material-symbols-outlined">lock</span>
                <span><strong>Mode lecture seule :</strong> <?= e($subscriptionAccess['reason'] ?? 'Abonnement expiré.') ?> Renouvelez ou activez un plan pour débloquer les opérations.</span>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-open-plan-modal>Activer / Renouveler</button>
        </div>
    <?php elseif ($expiryAlert === 'critical' || $expiryAlert === 'warning'): ?>
        <div class="sub-alert-banner <?= $expiryAlert === 'critical' ? 'danger' : 'warning' ?>">
            <div class="sub-alert-banner-left">
                <span class="material-symbols-outlined">event_upcoming</span>
                <span>
                    <strong><?= $expiryAlert === 'critical' ? 'Alerte J-' . $daysRem . ' :' : 'Rappel J-' . $daysRem . ' :' ?></strong>
                    Votre abonnement <strong><?= e($subscriptionAccess['subscription']['name'] ?? '') ?></strong> expire dans <?= $daysRem ?> jour(s).
                </span>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-open-plan-modal>Renouveler maintenant</button>
        </div>
    <?php endif;
    if (!empty($subscriptionUsage['transactions_reached'])): ?>
        <div class="sub-alert-banner danger">
            <div class="sub-alert-banner-left">
                <span class="material-symbols-outlined">swap_horiz</span>
                <span>Limite mensuelle atteinte (<?= (int)$subscriptionUsage['transactions_month'] ?>/<?= (int)$subscriptionUsage['transactions_limit'] ?> transactions). Les nouvelles ventes sont bloquées.</span>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-open-plan-modal data-modal-reason="Limite mensuelle de transactions atteinte. Passez à un plan supérieur.">Upgrader maintenant</button>
        </div>
    <?php endif;
    if (($balanceAlert['level'] ?? 'ok') !== 'ok'): ?>
        <div class="sub-alert-banner <?= ($balanceAlert['level'] ?? '') === 'critical' ? 'danger' : 'warning' ?>">
            <div class="sub-alert-banner-left">
                <span class="material-symbols-outlined"><?= ($balanceAlert['level'] ?? '') === 'critical' ? 'emergency_home' : 'savings' ?></span>
                <span><strong><?= e((string)$balanceAlert['title']) ?> :</strong> <?= e((string)$balanceAlert['message']) ?></span>
            </div>
            <a href="/boss/compte-general.php" class="btn btn-primary btn-sm">Recharger maintenant</a>
        </div>
    <?php endif;
    if (!empty($pageError)):
    ?>
        <div class="boss-error-state" role="alert">
            <div class="boss-error-state-info">
                <span class="material-symbols-outlined">error</span>
                <div>
                    <h3>Erreur de chargement des données</h3>
                    <p><?= e((string)$pageError) ?></p>
                </div>
            </div>
            <a href="<?= e($_SERVER['REQUEST_URI'] ?? '/boss/index.php') ?>" class="btn btn-secondary btn-sm">Réessayer</a>
        </div>
    <?php endif;
    $flash = bossFlash();
    if ($flash):
        $isError = ($flash['type'] ?? '') === 'error';
    ?>
        <div class="alert alert-<?= $isError ? 'error' : 'success' ?>" data-dismissible>
            <div class="alert-body">
                <span class="material-symbols-outlined"><?= $isError ? 'error' : 'check_circle' ?></span>
                <span><?= e($flash['message']) ?></span>
            </div>
            <button type="button" class="alert-close" aria-label="Fermer"><span class="material-symbols-outlined" style="font-size:18px">close</span></button>
        </div>
    <?php endif;
}

function bossLayoutEnd(): void
{
    $ctx = bossLayoutContext();
    $plans = $ctx['subscriptionPlans'] ?? [];
    $subAccess = $ctx['subscriptionAccess'] ?? [];
    $currentSub = $subAccess['subscription'] ?? null;
    $isWritable = !empty($subAccess['writable']);
    $currentPlanId = $currentSub ? (int)$currentSub['plan_id'] : 0;
    $upgradeReason = $ctx['upgradeModalReason'] ?? null;
    $autoOpen = !empty($upgradeReason) || (!$isWritable && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'abonnement.php');
    $currentUri = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/boss/index.php'), PHP_URL_PATH) ?: '/boss/index.php';
    ?>
    </main>
</div>

<?php if ($plans): ?>
<div id="boss-plan-modal"
     class="sub-modal"
     data-current-plan-id="<?= $currentPlanId ?>"
     data-is-writable="<?= $isWritable ? '1' : '0' ?>"
     data-auto-open="<?= $autoOpen ? '1' : '0' ?>"
     hidden>
    <div class="sub-modal-backdrop" data-close-plan-modal></div>
    <div class="sub-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="sub-modal-title">
        <div class="sub-modal-head">
            <div>
                <h2 id="sub-modal-title">Choisissez votre plan UnitFlow CI</h2>
                <p>Débloquez instantanément plus de partenaires, de transactions et la plateforme Client.</p>
            </div>
            <button type="button" class="sub-modal-close" data-close-plan-modal aria-label="Fermer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div id="sub-modal-reason" class="sub-reason-pill"<?= empty($upgradeReason) && $isWritable ? ' hidden' : '' ?>>
            <span class="material-symbols-outlined">warning</span>
            <span id="sub-modal-reason-text"><?= e($upgradeReason ?: (!$isWritable ? 'Votre abonnement est expiré ou inactif. Choisissez un plan pour réactiver votre espace.' : '')) ?></span>
        </div>

        <div class="sub-duration-bar" role="tablist" aria-label="Durée de facturation">
            <button type="button" class="sub-duration-btn active" data-sub-period="monthly">Mensuel</button>
            <button type="button" class="sub-duration-btn" data-sub-period="quarterly">3 Mois <small>-10%</small></button>
            <button type="button" class="sub-duration-btn" data-sub-period="yearly">Annuel <small>-20%</small></button>
        </div>

        <div class="sub-modal-plans">
            <?php
            $planPayloads = [];
            $defaultSelectedId = $currentPlanId;
            foreach ($plans as $idx => $p):
                $pId = (int)$p['id'];
                $isCurrent = $pId === $currentPlanId;
                $isRec = ($p['code'] ?? '') === 'pro';
                $feat = is_array($p['features']) ? $p['features'] : (json_decode((string)$p['features'], true) ?: []);
                $hasClient = !empty($feat['client_platform']) || !empty($p['has_client_platform']);
                $hasCsv = !empty($feat['export_csv']);
                $hasAdvStats = ($feat['statistics'] ?? '') === 'advanced';
                $supportLbl = match ($feat['support'] ?? 'standard') {
                    'priority' => 'Support prioritaire',
                    'dedicated' => 'Support dédié 24/7',
                    default => 'Support standard',
                };

                $pMonth = (int)($p['price_monthly'] ?? 0);
                $pQuarter = (int)($p['price_quarterly'] ?? 0) ?: (int)round($pMonth * 3 * 0.9);
                $pYear = (int)($p['price_yearly'] ?? 0) ?: (int)round($pMonth * 12 * 0.8);

                if ($defaultSelectedId === 0 && $isRec) $defaultSelectedId = $pId;
                $planPayloads[$pId] = [
                    'id' => $pId,
                    'name' => $p['name'],
                    'code' => $p['code'],
                    'is_current' => $isCurrent,
                    'monthly' => $pMonth,
                    'quarterly' => $pQuarter,
                    'yearly' => $pYear,
                    'features' => [
                        (int)$p['max_partners'] === 0 ? 'Partenaires illimités' : 'Jusqu’à ' . (int)$p['max_partners'] . ' partenaire(s)',
                        (int)$p['max_transactions_month'] === 0 ? 'Transactions illimitées' : number_format((int)$p['max_transactions_month'], 0, ',', ' ') . ' transactions / mois',
                        $hasClient ? 'Plateforme Client incluse' : 'Plateforme Client non incluse',
                        $hasCsv ? 'Export CSV / Excel inclus' : 'Sans export CSV',
                        $hasAdvStats ? 'Statistiques avancées' : 'Statistiques de base',
                        $supportLbl,
                    ],
                ];
            endforeach;
            if ($defaultSelectedId === 0 && !empty($plans)) {
                $defaultSelectedId = (int)$plans[0]['id'];
            }
            if ($isWritable && $currentPlanId > 0) {
                foreach ($plans as $p) {
                    if ((int)$p['id'] > $currentPlanId) {
                        $defaultSelectedId = (int)$p['id'];
                        break;
                    }
                }
            }

            foreach ($plans as $p):
                $pId = (int)$p['id'];
                $pl = $planPayloads[$pId];
                $isRec = ($p['code'] ?? '') === 'pro';
            ?>
                <button type="button"
                        class="sub-modal-plan<?= $pId === $defaultSelectedId ? ' selected' : '' ?>"
                        data-plan-card="<?= $pId ?>"
                        data-plan-json="<?= e(json_encode($pl)) ?>">
                    <div class="sub-modal-badges">
                        <?php if ($pl['is_current']): ?><span class="sub-tag current">Plan actuel</span><?php endif; ?>
                        <?php if ($isRec): ?><span class="sub-tag rec">Recommandé</span><?php endif; ?>
                    </div>
                    <h3><?= e($p['name']) ?></h3>
                    <div class="sub-modal-plan-price" data-plan-price="<?= $pId ?>">
                        <?= number_format($pl['monthly'], 0, ',', ' ') ?> FCFA
                        <small>/ mois</small>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>

        <form method="post" action="/boss/abonnement.php" class="sub-modal-selected-box" id="sub-modal-form">
            <?= csrf_field() ?>
            <input type="hidden" name="plan_id" id="sub-modal-plan-id" value="<?= $defaultSelectedId ?>">
            <input type="hidden" name="period" id="sub-modal-period" value="monthly">
            <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">

            <div>
                <div style="display:flex;align-items:baseline;justify-content:space-between;gap:10px">
                    <h3 id="sub-selected-name" style="margin:0;color:#0B2239;font-size:18px">-</h3>
                    <strong id="sub-selected-price" style="color:#16A34A;font-size:20px">-</strong>
                </div>
                <ul id="sub-selected-features" class="sub-selected-features"></ul>
            </div>

            <div class="sub-modal-checkout">
                <label style="font-size:12.5px;font-weight:700;color:#334155">Moyen de paiement</label>
                <select name="payment_method" id="sub-modal-payment">
                    <option value="Wave">Wave Côte d’Ivoire</option>
                    <option value="Orange Money">Orange Money</option>
                    <option value="MTN MoMo">MTN MoMo</option>
                    <option value="Moov Money">Moov Money</option>
                </select>
                <button type="submit" id="sub-modal-submit" class="btn btn-primary" style="min-height:48px;font-size:15px">
                    Activer ce plan
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div id="boss-confirm-modal" class="boss-modal" hidden>
    <div class="boss-modal-backdrop" data-boss-modal-close></div>
    <div class="boss-modal-card" role="dialog" aria-modal="true" aria-labelledby="boss-confirm-title">
        <h3 id="boss-confirm-title">Confirmation requise</h3>
        <p id="boss-confirm-message">Voulez-vous vraiment effectuer cette action ?</p>
        <div class="boss-modal-actions">
            <button type="button" class="btn btn-secondary btn-sm" data-boss-modal-close>Annuler</button>
            <button type="button" id="boss-confirm-ok" class="btn btn-primary btn-sm">Confirmer</button>
        </div>
    </div>
</div>
<div id="boss-toast" class="boss-toast" role="status" aria-live="polite"></div>
<script src="/assets/js/boss.js"></script>
</body>
</html>
    <?php
}
