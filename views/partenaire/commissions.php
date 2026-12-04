<?php
partenaireLayoutStart('Mes Commissions', 'commissions', '/partenaire/index.php');
$rate = (float)($partnerRule['commission_rate'] ?? 0);
$fixed = (int)($partnerRule['commission_fixed_amount'] ?? 0);
?>

<section class="p-hero-card">
    <div class="p-hero-greeting" style="margin-bottom:8px">
        <div>
            <small>Total des commissions gagnées</small>
            <h1 style="font-size:29px;margin-top:4px"><?= formatMoney($total) ?></h1>
        </div>
        <span class="p-status-pill">
            <?= rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') ?>%<?= $fixed > 0 ? ' + ' . formatMoney($fixed) : '' ?>
        </span>
    </div>
    <small style="color:rgba(255,255,255,0.82);font-size:12.5px">
        Ce mois-ci : <strong><?= formatMoney($period) ?></strong>
    </small>
</section>

<section class="p-kpi-grid">
    <div class="p-kpi-card">
        <div class="p-kpi-head">
            <span class="p-kpi-label">En attente</span>
            <span class="p-kpi-icon amber"><span class="material-symbols-outlined">schedule</span></span>
        </div>
        <div class="p-kpi-value"><?= formatMoney($pending) ?></div>
        <div class="p-kpi-sub">À percevoir</div>
    </div>

    <div class="p-kpi-card">
        <div class="p-kpi-head">
            <span class="p-kpi-label">Déjà payées</span>
            <span class="p-kpi-icon green"><span class="material-symbols-outlined">paid</span></span>
        </div>
        <div class="p-kpi-value"><?= formatMoney($paid) ?></div>
        <div class="p-kpi-sub">Versées par le Boss</div>
    </div>
</section>

<div class="p-chip-row">
    <a href="/partenaire/mes-commissions.php" class="p-chip<?= ($statusFilter ?? '') === '' ? ' active' : '' ?>">Toutes</a>
    <a href="/partenaire/mes-commissions.php?status=pending" class="p-chip<?= ($statusFilter ?? '') === 'pending' ? ' active' : '' ?>">En attente</a>
    <a href="/partenaire/mes-commissions.php?status=paid" class="p-chip<?= ($statusFilter ?? '') === 'paid' ? ' active' : '' ?>">Payées</a>
</div>

<?php if (!$rows): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">payments</span>
        <strong>Aucune commission enregistrée</strong>
        <span>Vos commissions s’affichent automatiquement après chaque vente réussie.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($rows as $row):
            $opClass = partnerOperatorClass($row['operator'] ?? '');
        ?>
            <a href="<?= !empty($row['transaction_id']) ? '/partenaire/transaction-detail.php?id=' . (int)$row['transaction_id'] : '#' ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)($row['operator'] ?? 'COM'), 0, 5)) ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($row['offer_name'] ?? ($row['reference'] ?? 'Commission')) ?></strong>
                        <span><?= e($row['client_phone'] ?? ($row['reference'] ?? '-')) ?></span>
                        <small><?= formatDate($row['created_at']) ?></small>
                    </div>
                </div>
                <div class="p-tx-right">
                    <span class="p-tx-amount" style="color:var(--p-accent-dark)">+<?= formatMoney($row['amount']) ?></span>
                    <span class="p-badge p-badge-<?= e($row['status']) ?>"><?= e(partnerStatusLabel($row['status'])) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
