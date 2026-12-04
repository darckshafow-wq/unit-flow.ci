<?php
function clientOperatorClass(?string $operator): string
{
    $op = strtolower(trim((string)$operator));
    if (str_contains($op, 'mtn')) return 'mtn';
    if (str_contains($op, 'orange')) return 'orange';
    if (str_contains($op, 'moov')) return 'moov';
    return 'other';
}

function clientStatusLabel(string $status): string
{
    return match ($status) {
        'success' => 'Réussi',
        'pending' => 'En attente de traitement',
        'awaiting_agency' => 'Choix d’agence requis',
        'failed_after_payment' => 'Échoué après paiement',
        'refunded' => 'Remboursé',
        'failed' => 'Échoué',
        'cancelled' => 'Annulé',
        default => ucfirst($status),
    };
}

function clientTransactionNeedsVerification(array $transaction): bool
{
    return empty($transaction['client_id'])&&($transaction['operator_response']??'')==='SELF_SERVICE';
}

function clientTransactionStatusLabel(array $transaction): string
{
    return clientTransactionNeedsVerification($transaction)
        ? 'À vérifier'
        : clientStatusLabel((string)$transaction['status']);
}

function clientTransactionStatusClass(array $transaction): string
{
    if (clientTransactionNeedsVerification($transaction)) {
        return 'pending';
    }
    return match ((string)$transaction['status']) {
        'awaiting_agency' => 'pending',
        'failed_after_payment' => 'failed',
        'refunded' => 'refunded',
        default => (string)$transaction['status'],
    };
}

function clientLayoutContext(?array $set = null): array
{
    static $context = [];
    if ($set !== null) {
        $context = $set;
    }
    return $context;
}

function clientLayoutStart(string $title, string $active, ?string $backUrl = null): void
{
    $ctx = clientLayoutContext();
    $client = $ctx['client'] ?? [];
    $unreadCount = (int)($ctx['unreadNotificationsCount'] ?? 0);
    $clientName = (string)($client['name'] ?? Session::get('user_name', 'Client'));
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1E3A5F">
    <title><?= e($title) ?> - TransfertPro CI</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <link rel="stylesheet" href="/assets/css/partenaire-mobile.css">
    <link rel="stylesheet" href="/assets/css/client-mobile.css">
</head>
<body>
<div class="p-app">
    <aside class="p-sidebar" aria-label="Navigation client">
        <div class="p-sidebar-brand">
            <span class="p-brand-mark">TP</span>
            <div>
                <strong>TransfertPro CI</strong>
                <small>Espace Client</small>
            </div>
        </div>
        <nav>
            <a href="/client/index.php"<?= $active === 'home' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">home</span>Accueil
            </a>
            <a href="/client/souscrire.php"<?= $active === 'subscribe' || $active === 'payment' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">bolt</span>Nouvelle souscription
            </a>
            <a href="/client/catalogue.php"<?= $active === 'catalogue' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">grid_view</span>Catalogue offres
            </a>
            <a href="/client/historique.php"<?= $active === 'history' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">receipt_long</span>Mes achats
            </a>
            <a href="/client/code-promo.php"<?= $active === 'promo' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">confirmation_number</span>Code promo
            </a>
            <a href="/client/notifications.php"<?= $active === 'notifications' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">notifications</span>Notifications
                <?php if ($unreadCount > 0): ?><span style="margin-left:auto;background:#EF4444;color:#fff;border-radius:999px;padding:1px 7px;font-size:11px;font-weight:800"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="/client/aide.php"<?= $active === 'support' ? ' class="active"' : '' ?>>
                <span class="material-symbols-outlined">support_agent</span>Aide / Support
            </a>
            <a href="/client/profil.php"<?= $active === 'profile' ? ' class="active"' : '' ?>>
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
                    <span>TransfertPro CI • <?= e($clientName) ?></span>
                    <strong><?= e($title) ?></strong>
                </div>
            </div>
            <div class="p-topbar-actions">
                <a href="/client/aide.php" class="p-icon-btn" aria-label="Aide et support" title="Aide / Support">
                    <span class="material-symbols-outlined">support_agent</span>
                </a>
                <a href="/client/notifications.php" class="p-icon-btn" aria-label="Notifications" title="Notifications">
                    <span class="material-symbols-outlined">notifications</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="p-notif-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </header>

        <main class="p-main">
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

function clientLayoutEnd(): void
{
    $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $activeMap = [
        'index.php' => 'home',
        'catalogue.php' => 'subscribe',
        'offre.php' => 'subscribe',
        'souscrire.php' => 'subscribe',
        'choisir-agence.php' => 'subscribe',
        'paiement.php' => 'subscribe',
        'confirmation.php' => 'subscribe',
        'historique.php' => 'history',
        'transaction-detail.php' => 'history',
        'recu.php' => 'history',
        'profil.php' => 'profile',
        'modifier-profil.php' => 'profile',
        'code-promo.php' => 'profile',
        'aide.php' => 'profile',
    ];
    $navTab = $activeMap[$currentScript] ?? '';
    ?>
        </main>
    </div>

    <nav class="p-bottom-nav c-bottom-nav-4" aria-label="Navigation client mobile">
        <a href="/client/index.php" class="p-nav-item<?= $navTab === 'home' ? ' active' : '' ?>">
            <span class="material-symbols-outlined">home</span>
            <span>Accueil</span>
        </a>
        <a href="/client/souscrire.php" class="p-nav-center<?= $navTab === 'subscribe' ? ' active' : '' ?>" aria-label="Souscrire à un pass">
            <span class="p-nav-fab">
                <span class="material-symbols-outlined">bolt</span>
            </span>
            <span>Souscrire</span>
        </a>
        <a href="/client/historique.php" class="p-nav-item<?= $navTab === 'history' ? ' active' : '' ?>">
            <span class="material-symbols-outlined">receipt_long</span>
            <span>Historique</span>
        </a>
        <a href="/client/profil.php" class="p-nav-item<?= $navTab === 'profile' ? ' active' : '' ?>">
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

function clientAuthLayoutStart(string $title, string $subtitle = 'Pass Internet, Voix & Unités en Côte d’Ivoire'): void
{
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
    <link rel="stylesheet" href="/assets/css/client-mobile.css">
</head>
<body>
<div class="c-auth-shell">
    <div class="c-auth-grid">
        <div class="c-auth-brand">
            <span class="p-brand-mark">UF</span>
            <h1>UnitFlow <span>CI</span></h1>
            <p><?= e($subtitle) ?></p>
            <div class="c-auth-features">
                <div class="c-auth-feat"><span class="material-symbols-outlined">bolt</span><span>Activation instantanée MTN, Orange &amp; Moov</span></div>
                <div class="c-auth-feat"><span class="material-symbols-outlined">verified_user</span><span>Paiements Wave, Orange Money &amp; MoMo sécurisés</span></div>
                <div class="c-auth-feat"><span class="material-symbols-outlined">confirmation_number</span><span>Avantages exclusifs avec code promo partenaire</span></div>
            </div>
        </div>
        <div class="c-auth-card">
    <?php
}

function clientAuthLayoutEnd(): void
{
    ?>
        </div>
    </div>
</div>
<script src="/assets/js/auth-forms.js"></script>
</body>
</html>
    <?php
}
