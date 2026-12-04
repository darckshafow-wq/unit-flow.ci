<?php
partenaireLayoutStart('Mon Plafond', 'ceiling', '/partenaire/index.php');
$dailyPct = (int)($ceiling['daily_percent'] ?? 0);
$monthlyPct = (int)($ceiling['monthly_percent'] ?? 0);
$dailyTier = partnerCeilingLevel($dailyPct);
$monthlyTier = partnerCeilingLevel($monthlyPct);

$radius = 74;
$circumference = round(2 * M_PI * $radius, 2);
$dailyOffset = round($circumference * (1 - min(100, $dailyPct) / 100), 2);
$monthlyOffset = round($circumference * (1 - min(100, $monthlyPct) / 100), 2);
?>

<div class="p-card p-gauge-card">
    <span style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--p-text-muted)">Plafond journalier</span>
    <div class="p-gauge-wrap">
        <svg class="p-gauge-svg" viewBox="0 0 184 184" aria-hidden="true">
            <circle class="p-gauge-bg" cx="92" cy="92" r="<?= $radius ?>"/>
            <circle class="p-gauge-fill <?= e($dailyTier) ?>"
                    cx="92" cy="92" r="<?= $radius ?>"
                    stroke-dasharray="<?= $circumference ?>"
                    stroke-dashoffset="<?= $dailyOffset ?>"/>
        </svg>
        <div class="p-gauge-center">
            <strong><?= $dailyPct ?>%</strong>
            <span>utilisé aujourd’hui</span>
        </div>
    </div>

    <div class="p-kpi-grid cols-3" style="width:100%;margin-bottom:4px">
        <div class="p-kpi-card" style="box-shadow:none;background:var(--p-surface-muted);padding:10px">
            <span class="p-kpi-label">Utilisé</span>
            <strong style="font-size:13.5px;color:var(--p-text)"><?= formatMoney($ceiling['used_today']) ?></strong>
        </div>
        <div class="p-kpi-card" style="box-shadow:none;background:var(--p-surface-muted);padding:10px">
            <span class="p-kpi-label">Total</span>
            <strong style="font-size:13.5px;color:var(--p-primary)"><?= formatMoney($ceiling['daily_limit']) ?></strong>
        </div>
        <div class="p-kpi-card" style="box-shadow:none;background:var(--p-accent-soft);padding:10px">
            <span class="p-kpi-label" style="color:#166534">Restant</span>
            <strong style="font-size:13.5px;color:#166534"><?= formatMoney($ceiling['remaining_daily']) ?></strong>
        </div>
    </div>
</div>

<?php if ($dailyPct >= 90): ?>
    <div class="p-alert p-alert-error">
        <span class="material-symbols-outlined">gpp_bad</span>
        <div>Alerte critique : vous avez utilisé <?= $dailyPct ?>% de votre plafond journalier. Contactez votre Boss si besoin.</div>
    </div>
<?php elseif ($dailyPct >= 70): ?>
    <div class="p-alert p-alert-warning">
        <span class="material-symbols-outlined">warning</span>
        <div>Attention : vous approchez de votre limite journalière (<?= $dailyPct ?>% utilisés).</div>
    </div>
<?php endif; ?>

<div class="p-card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
        <div>
            <span style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--p-text-muted)">Plafond mensuel</span>
            <strong style="display:block;font-size:21px;font-weight:900;color:var(--p-primary);margin-top:2px"><?= formatMoney($ceiling['monthly_limit']) ?></strong>
        </div>
        <span class="p-badge <?= $monthlyTier === 'danger' ? 'p-badge-failed' : ($monthlyTier === 'warning' ? 'p-badge-pending' : 'p-badge-success') ?>">
            <?= $monthlyPct ?>% utilisé
        </span>
    </div>

    <div class="p-progress-track">
        <div class="p-progress-bar <?= e($monthlyTier) ?>" style="width: <?= $monthlyPct ?>%"></div>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;color:var(--p-text-secondary)">
        <span>Utilisé : <?= formatMoney($ceiling['used_month']) ?></span>
        <span style="color:var(--p-accent-dark)">Reste : <?= formatMoney($ceiling['remaining_monthly']) ?></span>
    </div>
</div>

<div class="p-card" style="background:var(--p-primary-soft);border-color:#CBD5E1">
    <div style="display:flex;align-items:flex-start;gap:10px">
        <span class="material-symbols-outlined" style="color:var(--p-primary)">info</span>
        <div style="font-size:13px;color:var(--p-primary)">
            <strong>Règles du plafond</strong>
            <p style="margin:4px 0 0;color:var(--p-text-secondary)">
                Votre plafond journalier se réinitialise automatiquement chaque jour, et votre plafond mensuel le 1er de chaque mois. Seul votre Boss peut modifier ces limites.
            </p>
        </div>
    </div>
</div>

<?php partenaireLayoutEnd(); ?>
