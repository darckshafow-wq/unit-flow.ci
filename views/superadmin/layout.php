<?php
function superAdminLayoutStart(string $title,string $active):void
{
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=e($title)?> - Super Admin - UnitFlow CI</title>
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
        <div class="logo">UnitFlow CI<span>Super Admin</span></div>
        <nav>
            <a href="/superadmin/index.php"<?=$active==='dashboard'?' class="active"':''?>><span class="material-symbols-outlined">dashboard</span>Vue globale</a>
            <a href="/superadmin/bosses.php"<?=$active==='bosses'?' class="active"':''?>><span class="material-symbols-outlined">business</span>Comptes Boss</a>
            <a href="/superadmin/offres.php"<?=$active==='offers'?' class="active"':''?>><span class="material-symbols-outlined">inventory_2</span>Catalogue global</a>
            <a href="/superadmin/transactions.php"<?=$active==='transactions'?' class="active"':''?>><span class="material-symbols-outlined">swap_horiz</span>Transactions</a>
            <a href="/superadmin/statistiques.php"<?=$active==='statistics'?' class="active"':''?>><span class="material-symbols-outlined">query_stats</span>Statistiques</a>
            <a href="/superadmin/plans.php"<?=$active==='plans'?' class="active"':''?>><span class="material-symbols-outlined">workspace_premium</span>Plans SaaS</a>
            <a href="/superadmin/logs.php"<?=$active==='logs'?' class="active"':''?>><span class="material-symbols-outlined">history</span>Journal d’activité</a>
            <a href="/superadmin/parametres.php"<?=$active==='settings'?' class="active"':''?>><span class="material-symbols-outlined">settings</span>Paramètres plateforme</a>
            <a href="/auth/logout.php"><span class="material-symbols-outlined">logout</span>Déconnexion</a>
        </nav>
    </aside>
    <header class="boss-header">
        <div class="boss-header-left">
            <button type="button" id="boss-menu-toggle" class="boss-menu-toggle" aria-label="Ouvrir le menu" aria-expanded="false">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <div class="superadmin-header-title">Administration de la plateforme UnitFlow CI</div>
        </div>
        <div class="boss-header-actions"><span class="boss-avatar"><span class="material-symbols-outlined">admin_panel_settings</span></span></div>
    </header>
    <main class="main-content">
    <?php
    $flash=$_SESSION['_superadmin_flash']??null;
    unset($_SESSION['_superadmin_flash']);
    if ($flash):
        $isErr = ($flash['type'] ?? '') === 'error';
    ?>
        <div class="alert alert-<?= $isErr ? 'error boss-shake' : 'success' ?>" data-dismissible role="<?= $isErr ? 'alert' : 'status' ?>">
            <div class="alert-body">
                <span class="material-symbols-outlined"><?= $isErr ? 'error' : 'check_circle' ?></span>
                <span><?=e($flash['message'])?></span>
            </div>
            <button type="button" class="alert-close" aria-label="Fermer"><span class="material-symbols-outlined" style="font-size:18px">close</span></button>
        </div>
    <?php endif;
}

function superAdminLayoutEnd():void
{
    ?>
    </main>
</div>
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
