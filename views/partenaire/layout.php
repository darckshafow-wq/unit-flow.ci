<?php
function partnerOperatorClass(?string $operator): string
{
    $op = strtolower(trim((string)$operator));
    if (str_contains($op, 'mtn')) return 'mtn';
    if (str_contains($op, 'orange')) return 'orange';
    if (str_contains($op, 'moov')) return 'moov';
    return 'other';
}

function partnerStatusLabel(string $status): string
{
    return match ($status) {
        'success' => 'Réussie',
        'pending' => 'En attente',
        'awaiting_agency' => 'Choix agence',
        'failed_after_payment' => 'Échouée après paiement',
        'refunded' => 'Remboursée',
        'failed' => 'Échouée',
        'cancelled' => 'Annulée',
        'validated' => 'Validée',
        'closed' => 'En attente',
        'open' => 'Ouverte',
        'paid' => 'Payée',
        default => ucfirst($status),
    };
}

function partnerCeilingLevel(int $percent): string
{
    if ($percent >= 90) return 'danger';
    if ($percent >= 70) return 'warning';
    return 'ok';
}

function partenaireLayoutContext(?array $set = null): array
{
    static $context = [];
    if ($set !== null) {
        $context = $set;
    }
    return $context;
}

function partenaireLayoutStart(string $title, string $active, ?string $backUrl = null): void
{
    $ctx = partenaireLayoutContext();
    $promoEnabled = !empty($ctx['promoEnabled']);
    $clientPlatformEnabled = !empty($ctx['clientPlatformEnabled']);
    $subscriptionAccess = $ctx['subscriptionAccess'] ?? [];
    $unreadCount = (int)($ctx['unreadNotificationsCount'] ?? 0);
    $partnerName = (string)Session::get('user_name', 'Partenaire');
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0B2239">
    <title><?= e($title) ?> - UnitFlow CI</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <link rel="stylesheet" href="/assets/css/partenaire-mobile.css">
</head>
<body>
<div class="p-app">
    <aside class="p-sidebar" aria-label="Navigation partenaire">
        <div class="p-sidebar-brand">
            <span class="p-brand-mark">TP</span>
            <div>
                <strong>UnitFlow CI</strong>
                <small>Espace Partenaire</small>
            </div>
        </div>
        <nav>
            <a href="/partenaire/index.php"<?= $active === 'dashboard' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">home</span>Accueil
            </a>
            <a href="/partenaire/nouvelle-transaction.php"<?= $active === 'transaction' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">add_circle</span>Nouvelle vente
            </a>
            <a href="/partenaire/historique.php"<?= $active === 'history' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">receipt_long</span>Historique
            </a>
            <a href="/partenaire/mon-plafond.php"<?= $active === 'ceiling' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">speed</span>Mon plafond
            </a>
            <a href="/partenaire/ma-caisse.php"<?= $active === 'cash' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">account_balance_wallet</span>Ma caisse
            </a>
            <?php if (!empty($promoEnabled)): ?>
            <a href="/partenaire/mon-code.php"<?= $active === 'promo' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">qr_code_2</span>Code promo & QR
            </a>
            <?php endif; ?>
            <?php if (!empty($clientPlatformEnabled)): ?>
            <a href="/partenaire/mes-clients.php"<?= $active === 'clients' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">groups</span>Mes clients
            </a>
            <?php endif; ?>
            <a href="/partenaire/mes-commissions.php"<?= $active === 'commissions' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">payments</span>Mes commissions
            </a>
            <a href="/partenaire/notifications.php"<?= $active === 'notifications' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">notifications</span>Notifications
                <?php if ($unreadCount > 0): ?><span style="margin-left:auto;background:#EF4444;color:#fff;border-radius:999px;padding:1px 7px;font-size:11px;font-weight:800"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="/partenaire/profil.php"<?= $active === 'profile' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">person</span>Mon profil
            </a>
            <a href="/auth/logout.php">
                <span class="material-symbols-outlined">logout</span>Déconnexion
            </a>
        </nav>
    </aside>

    <div class="p-content-shell">
        <header class="p-topbar">
            <div class="p-topbar-left">
                <?php if ($backUrl): ?>
                    <a href="<?= e($backUrl) ?>" class="p-back-btn" aria-label="Retour">
                        <span class="material-symbols-outlined">arrow_back</span>
                    </a>
                <?php else: ?>
                    <span class="p-brand-mark" aria-hidden="true">TP</span>
                <?php endif; ?>
                <div class="p-topbar-title">
                    <span>TransfertPro CI • <?= e($partnerName) ?></span>
                    <strong><?= e($title) ?></strong>
                </div>
            </div>
            <div class="p-topbar-actions">
                <a href="/partenaire/mon-plafond.php" class="p-icon-btn" aria-label="Mon plafond" title="Mon plafond">
                    <span class="material-symbols-outlined">speed</span>
                </a>
                <a href="/partenaire/notifications.php" class="p-icon-btn" aria-label="Notifications" title="Notifications">
                    <span class="material-symbols-outlined">notifications</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="p-notif-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </header>

        <main class="p-main">
            <?php if (!empty($subscriptionAccess) && empty($subscriptionAccess['writable'])): ?>
                <div class="p-alert p-alert-error">
                    <span class="material-symbols-outlined">lock</span>
                    <div>Compte en lecture seule : <?= e($subscriptionAccess['reason'] ?? 'Abonnement expiré.') ?> Contactez votre Boss.</div>
                </div>
            <?php endif; ?>
            <?php
            $flash = bossFlash();
            if ($flash):
                $isErr = ($flash['type'] ?? '') === 'error';
            ?>
                <div class="p-alert <?= $isErr ? 'p-alert-error' : 'p-alert-success' ?> p-alert-dismissible" data-p-dismissible>
                    <span class="material-symbols-outlined"><?= $isErr ? 'error' : 'check_circle' ?></span>
                    <div><?= e($flash['message']) ?></div>
                    <button type="button" class="p-alert-close" aria-label="Fermer"><span class="material-symbols-outlined" style="font-size:18px">close</span></button>
                </div>
            <?php endif;
}

function partenaireLayoutEnd(): void
{
    $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $activeMap = [
        'index.php' => 'dashboard',
        'historique.php' => 'history',
        'transaction-detail.php' => 'history',
        'nouvelle-transaction.php' => 'transaction',
        'ma-caisse.php' => 'cash',
        'profil.php' => 'profile',
        'modifier-profil.php' => 'profile',
    ];
    $navTab = $activeMap[$currentScript] ?? '';
    ?>
        </main>
    </div>

    <nav class="p-bottom-nav" aria-label="Menu mobile principal">
        <a href="/partenaire/index.php" class="p-nav-item<?= $navTab === 'dashboard' ? ' active' : '' ?>">
            <span class="material-symbols-outlined">home</span>
            <span>Accueil</span>
        </a>
        <a href="/partenaire/historique.php" class="p-nav-item<?= $navTab === 'history' ? ' active' : '' ?>">
            <span class="material-symbols-outlined">receipt_long</span>
            <span>Historique</span>
        </a>
        <a href="/partenaire/nouvelle-transaction.php" class="p-nav-center" aria-label="Nouvelle transaction">
            <span class="p-nav-fab">
                <span class="material-symbols-outlined">add</span>
            </span>
            <span>Vendre</span>
        </a>
        <a href="/partenaire/ma-caisse.php" class="p-nav-item<?= $navTab === 'cash' ? ' active' : '' ?>">
            <span class="material-symbols-outlined">account_balance_wallet</span>
            <span>Caisse</span>
        </a>
        <a href="/partenaire/profil.php" class="p-nav-item<?= $navTab === 'profile' ? ' active' : '' ?>">
            <span class="material-symbols-outlined">person</span>
            <span>Profil</span>
        </a>
    </nav>
</div>
<div id="p-confirm-modal" class="p-modal" hidden>
    <div class="p-modal-backdrop" data-p-modal-close></div>
    <div class="p-modal-card" role="dialog" aria-modal="true" aria-labelledby="p-confirm-title">
        <h3 id="p-confirm-title">Confirmation requise</h3>
        <p id="p-confirm-message">Voulez-vous vraiment continuer ?</p>
        <div class="p-modal-actions">
            <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-p-modal-close>Annuler</button>
            <button type="button" id="p-confirm-ok" class="p-btn p-btn-primary p-btn-sm">Confirmer</button>
        </div>
    </div>
</div>
<div id="p-toast" class="p-toast" role="status" aria-live="polite"></div>
<script src="/assets/js/partenaire.js"></script>
</body>
</html>
    <?php
}
