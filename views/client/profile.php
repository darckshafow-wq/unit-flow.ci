<?php
clientLayoutStart('Mon Profil', 'profile');
$name = (string)($client['name'] ?? 'Client');
$initials = strtoupper(mb_substr(trim($name), 0, 2));
$hasPartner = !empty($client['referred_by_partner_id']);
?>

<div class="p-hero-card">
    <div style="display:flex;align-items:center;gap:14px">
        <span class="p-avatar-lg"><?= e($initials ?: 'CL') ?></span>
        <div style="min-width:0">
            <span class="p-status-pill" style="margin-bottom:6px"><span class="p-status-dot"></span>Compte Client</span>
            <h1 style="margin:0;font-size:20px;color:#fff"><?= e($name) ?></h1>
            <small style="display:block;margin-top:3px;color:rgba(255,255,255,0.82);font-size:13px">
                <?= (int)$txCount ?> achat(s) réussi(s)
            </small>
        </div>
    </div>
</div>

<div class="p-card">
    <div class="p-summary-list">
        <div class="p-summary-row">
            <span>Téléphone</span>
            <strong><?= e($client['phone'] ?? '-') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>E-mail</span>
            <strong><?= e($client['email'] ?? '-') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Partenaire rattaché</span>
            <strong style="color:<?= $hasPartner ? 'var(--p-accent-dark)' : 'var(--p-text-muted)' ?>">
                <?= $hasPartner ? e(($client['partner_name'] ?: 'Partenaire') . ' (' . ($client['partner_promo_code'] ?: '') . ')') : 'Aucun' ?>
            </strong>
        </div>
        <div class="p-summary-row">
            <span>Agence liée</span>
            <strong style="color:<?= !empty($client['effective_agency_name']) ? 'var(--p-primary)' : 'var(--p-text-muted)' ?>">
                <?= !empty($client['effective_agency_name']) ? e($client['effective_agency_name']) : 'Choix libre par souscription' ?>
            </strong>
        </div>
    </div>
</div>

<div class="p-menu-card">
    <a href="/client/modifier-profil.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon"><span class="material-symbols-outlined">edit</span></span>
            <div class="p-menu-text">
                <strong>Modifier mon profil</strong>
                <small>Nom, téléphone et mot de passe</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>

    <a href="/client/code-promo.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon" style="background:var(--p-accent-soft);color:var(--p-accent)"><span class="material-symbols-outlined">confirmation_number</span></span>
            <div class="p-menu-text">
                <strong>Mon code promo</strong>
                <small><?= $hasPartner ? 'Modifier votre partenaire rattaché' : 'Entrer un code promo partenaire' ?></small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>

    <a href="/client/notifications.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon"><span class="material-symbols-outlined">notifications</span></span>
            <div class="p-menu-text">
                <strong>Notifications</strong>
                <small>Confirmations d’achat et alertes</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>

    <a href="/client/aide.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon" style="background:#EFF6FF;color:#1D4ED8"><span class="material-symbols-outlined">support_agent</span></span>
            <div class="p-menu-text">
                <strong>Aide &amp; Support</strong>
                <small>FAQ, remboursement et assistance directe</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>
</div>

<a href="/auth/logout.php" class="p-btn p-btn-danger-soft">
    <span class="material-symbols-outlined">logout</span>
    Se déconnecter
</a>

<?php clientLayoutEnd(); ?>
