<?php
partenaireLayoutStart('Mon Profil', 'profile');
$name = (string)($partner['name'] ?? Session::get('user_name', 'Partenaire'));
$initials = strtoupper(mb_substr(trim($name), 0, 2));
$rate = (float)($partner['commission_rate'] ?? 0);
$fixed = (int)($partner['commission_fixed_amount'] ?? 0);
?>

<div class="p-hero-card">
    <div style="display:flex;align-items:center;gap:14px">
        <span class="p-avatar-lg"><?= e($initials ?: 'PA') ?></span>
        <div style="min-width:0">
            <span class="p-status-pill" style="margin-bottom:6px"><span class="p-status-dot"></span>Agent Partenaire</span>
            <h1 style="margin:0;font-size:20px;color:#fff"><?= e($name) ?></h1>
            <small style="display:block;margin-top:3px;color:rgba(255,255,255,0.82);font-size:13px">
                Agence : <?= e($partner['agency_name'] ?? $partner['boss_name'] ?? 'Mon agence') ?>
            </small>
        </div>
    </div>
</div>

<div class="p-card">
    <div class="p-summary-list">
        <div class="p-summary-row">
            <span>Agence rattachée</span>
            <strong style="color:var(--p-primary)"><?= e($partner['agency_name'] ?? $partner['boss_name'] ?? '-') ?></strong>
        </div>
        <?php if (!empty($partner['zone'])): ?>
        <div class="p-summary-row">
            <span>Zone de travail</span>
            <strong><?= e($partner['zone']) ?></strong>
        </div>
        <?php endif; ?>
        <div class="p-summary-row">
            <span>Téléphone</span>
            <strong><?= e($partner['phone'] ?? 'Non renseigné') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>E-mail</span>
            <strong><?= e($partner['email'] ?? '-') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Code promo</span>
            <strong style="color:var(--p-primary);letter-spacing:.06em"><?= e($partner['promo_code'] ?? '-') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Règle de commission</span>
            <strong style="color:var(--p-accent-dark)">
                <?= rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') ?>%<?= $fixed > 0 ? ' + ' . formatMoney($fixed) : '' ?>
            </strong>
        </div>
        <div class="p-summary-row">
            <span>Plafond journalier</span>
            <strong><?= formatMoney($ceiling['daily_limit'] ?? 0) ?></strong>
        </div>
    </div>
</div>

<div class="p-menu-card">
    <a href="/partenaire/modifier-profil.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon"><span class="material-symbols-outlined">edit</span></span>
            <div class="p-menu-text">
                <strong>Modifier mon profil</strong>
                <small>Nom, téléphone et mot de passe</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>

    <a href="/partenaire/notifications.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon"><span class="material-symbols-outlined">notifications</span></span>
            <div class="p-menu-text">
                <strong>Notifications</strong>
                <small>Alertes plafond, caisses & paiements</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>

    <a href="/partenaire/mon-plafond.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon"><span class="material-symbols-outlined">speed</span></span>
            <div class="p-menu-text">
                <strong>Mon plafond</strong>
                <small>Journalier & mensuel disponible</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>

    <?php if (!empty($promoEnabled)): ?>
    <a href="/partenaire/mon-code.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon" style="background:var(--p-accent-soft);color:var(--p-accent)"><span class="material-symbols-outlined">qr_code_2</span></span>
            <div class="p-menu-text">
                <strong>Mon code promo & QR</strong>
                <small><?= (int)$clientsCount ?> client(s) parrainé(s)</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>
    <?php endif; ?>

    <?php if (!empty($clientPlatformEnabled)): ?>
    <a href="/partenaire/mes-clients.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon"><span class="material-symbols-outlined">groups</span></span>
            <div class="p-menu-text">
                <strong>Mes clients</strong>
                <small>Liste et création de clients</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>
    <?php endif; ?>

    <a href="/partenaire/mes-commissions.php" class="p-menu-item">
        <div class="p-menu-left">
            <span class="p-menu-icon" style="background:var(--p-accent-soft);color:var(--p-accent)"><span class="material-symbols-outlined">payments</span></span>
            <div class="p-menu-text">
                <strong>Mes commissions</strong>
                <small>Historique et gains</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    </a>
</div>

<a href="/auth/logout.php" class="p-btn p-btn-danger-soft">
    <span class="material-symbols-outlined">logout</span>
    Se déconnecter
</a>

<?php partenaireLayoutEnd(); ?>
