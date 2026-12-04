<?php partenaireLayoutStart('Historique', 'history'); ?>

<form method="get" action="/partenaire/historique.php">
    <div class="p-search-box">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="phone" value="<?= e($phone) ?>" placeholder="Rechercher par numéro, référence ou offre...">
        <?php if ($phone !== '' || $status !== '' || $period !== 'all'): ?>
            <a href="/partenaire/historique.php" style="color:var(--p-text-muted);display:inline-flex" aria-label="Réinitialiser">
                <span class="material-symbols-outlined">close</span>
            </a>
        <?php endif; ?>
    </div>

    <input type="hidden" name="period" value="<?= e($period) ?>">
    <input type="hidden" name="status" value="<?= e($status) ?>">
</form>

<div class="p-chip-row" aria-label="Filtres rapides par période">
    <?php
    $periods = [
        'today' => 'Aujourd’hui',
        'week' => 'Cette semaine',
        'month' => 'Ce mois',
        'all' => 'Tout',
    ];
    foreach ($periods as $key => $label):
        $url = '/partenaire/historique.php?' . http_build_query(array_filter([
            'period' => $key,
            'phone' => $phone,
            'status' => $status,
        ], static fn($v) => $v !== ''));
    ?>
        <a href="<?= e($url) ?>" class="p-chip<?= $period === $key ? ' active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="p-chip-row" aria-label="Filtres par statut">
    <?php
    $statuses = [
        '' => 'Tous statuts',
        'success' => 'Réussies',
        'pending' => 'En attente',
        'failed' => 'Échouées',
    ];
    foreach ($statuses as $sKey => $sLabel):
        $url = '/partenaire/historique.php?' . http_build_query(array_filter([
            'period' => $period !== 'all' ? $period : '',
            'phone' => $phone,
            'status' => $sKey,
            'date' => $date,
        ], static fn($v) => $v !== ''));
    ?>
        <a href="<?= e($url) ?>" class="p-chip<?= $status === $sKey ? ' active' : '' ?>"><?= e($sLabel) ?></a>
    <?php endforeach; ?>
</div>

<div class="p-card" style="padding:12px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px">
    <div>
        <small style="display:block;font-size:11.5px;color:var(--p-text-muted);font-weight:600"><?= count($rows) ?> transaction(s) • <?= (int)$successCount ?> réussie(s)</small>
        <strong style="font-size:17px;color:var(--p-primary)"><?= formatMoney($totalVolume) ?></strong>
    </div>
    <form method="get" style="display:flex;align-items:center;gap:6px">
        <input type="hidden" name="phone" value="<?= e($phone) ?>">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <input type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()" class="p-input" style="min-height:40px;padding:6px 10px;font-size:13px;width:auto">
    </form>
</div>

<?php if (!$rows): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">search_off</span>
        <strong>Aucune transaction trouvée</strong>
        <span>Essayez un autre filtre ou effectuez une nouvelle vente.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($rows as $row): ?>
            <?php $opClass = partnerOperatorClass($row['operator'] ?? ''); ?>
            <a href="/partenaire/transaction-detail.php?id=<?= (int)$row['id'] ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)($row['operator'] ?? 'OP'), 0, 6)) ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($row['client_phone']) ?></strong>
                        <span><?= e($row['offer_name'] ?? 'Offre') ?></span>
                        <small><?= e($row['reference']) ?> • <?= formatDate($row['created_at']) ?></small>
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
