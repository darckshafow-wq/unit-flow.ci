<?php
partenaireLayoutStart('Tableau de bord', 'dashboard');
$dailyPct = (int)($ceiling['daily_percent'] ?? 0);
$barClass = $dailyPct >= 90 ? 'danger' : ($dailyPct >= 70 ? 'warn' : '');
$partnerName = (string)Session::get('user_name', 'Partenaire');
?>

<section class="p-hero-card">
    <div class="p-hero-greeting">
        <div>
            <small>Bienvenue sur votre espace</small>
            <h1>Bonjour, <?= e($partnerName) ?></h1>
        </div>
        <span class="p-status-pill"><span class="p-status-dot"></span>Agent actif</span>
    </div>
    <a href="/partenaire/mon-plafond.php" class="p-hero-main-metric" style="display:block">
        <span>Plafond restant aujourd’hui</span>
        <strong><?= formatMoney($ceiling['remaining_daily']) ?></strong>
        <div class="p-hero-bar">
            <span class="<?= e($barClass) ?>" style="width: <?= max(4, $dailyPct) ?>%"></span>
        </div>
        <small style="display:flex;justify-content:space-between;margin-top:8px;color:rgba(255,255,255,0.82);font-size:11.5px">
            <span>Utilisé : <?= formatMoney($ceiling['used_today']) ?> (<?= $dailyPct ?>%)</span>
            <span>Limite : <?= formatMoney($ceiling['daily_limit']) ?></span>
        </small>
    </a>
</section>

<section class="p-kpi-grid">
    <a href="/partenaire/historique.php?period=today" class="p-kpi-card">
        <div class="p-kpi-head">
            <span class="p-kpi-label">Transactions du jour</span>
            <span class="p-kpi-icon green"><span class="material-symbols-outlined">swap_horiz</span></span>
        </div>
        <div class="p-kpi-value"><?= (int)$todayCount ?></div>
        <div class="p-kpi-sub">Volume : <?= formatMoney($todayVolume) ?></div>
    </a>

    <a href="/partenaire/ma-caisse.php" class="p-kpi-card">
        <div class="p-kpi-head">
            <span class="p-kpi-label">À reverser (Caisse)</span>
            <span class="p-kpi-icon <?= $cash > 0 ? 'amber' : 'green' ?>"><span class="material-symbols-outlined">account_balance_wallet</span></span>
        </div>
        <div class="p-kpi-value"><?= formatMoney($cash) ?></div>
        <div class="p-kpi-sub"><?= (int)$cashCount ?> vente(s) à clôturer</div>
    </a>
</section>

<a href="/partenaire/nouvelle-transaction.php" class="p-btn p-btn-accent" style="min-height:56px;font-size:16px">
    <span class="material-symbols-outlined">add_circle</span>
    Nouvelle Transaction
</a>

<section class="p-shortcuts" aria-label="Raccourcis">
    <a href="/partenaire/mon-plafond.php" class="p-shortcut">
        <span class="p-shortcut-icon"><span class="material-symbols-outlined">speed</span></span>
        <span>Plafond</span>
    </a>
    <?php if (!empty($promoEnabled)): ?>
    <a href="/partenaire/mon-code.php" class="p-shortcut">
        <span class="p-shortcut-icon green"><span class="material-symbols-outlined">qr_code_2</span></span>
        <span>Code QR</span>
    </a>
    <?php endif; ?>
    <?php if (!empty($clientPlatformEnabled)): ?>
    <a href="/partenaire/mes-clients.php" class="p-shortcut">
        <span class="p-shortcut-icon"><span class="material-symbols-outlined">groups</span></span>
        <span>Clients</span>
    </a>
    <?php endif; ?>
    <a href="/partenaire/mes-commissions.php" class="p-shortcut">
        <span class="p-shortcut-icon green"><span class="material-symbols-outlined">payments</span></span>
        <span>Commissions</span>
    </a>
</section>

<div class="p-section-head">
    <h2>Transactions récentes</h2>
    <a href="/partenaire/historique.php">Tout voir <span class="material-symbols-outlined" style="font-size:16px">chevron_right</span></a>
</div>

<?php if (!$rows): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">receipt_long</span>
        <strong>Aucune transaction récente</strong>
        <span>Appuyez sur « Nouvelle Transaction » pour réaliser votre première vente.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($rows as $row): ?>
            <?php $opClass = partnerOperatorClass($row['operator'] ?? ''); ?>
            <a href="/partenaire/transaction-detail.php?id=<?= (int)$row['id'] ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)($row['operator'] ?? 'OP'), 0, 6)) ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($row['offer_name'] ?? 'Offre') ?></strong>
                        <span><?= e($row['client_phone']) ?></span>
                        <small><?= formatDate($row['created_at']) ?></small>
                    </div>
                </div>
                <div class="p-tx-right">
                    <span class="p-tx-amount"><?= formatMoney($row['amount']) ?></span>
                    <span class="p-badge p-badge-<?= e($row['status']) ?>"><?= e(partnerStatusLabel($row['status'])) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
