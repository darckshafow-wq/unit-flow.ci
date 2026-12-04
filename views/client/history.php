<?php clientLayoutStart('Mes achats', 'history'); ?>

<form method="get" action="/client/historique.php">
    <div class="p-search-box">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher par offre, opérateur ou référence...">
        <?php if ($search !== '' || $status !== '' || $period !== 'all'): ?>
            <a href="/client/historique.php" style="color:var(--p-text-muted);display:inline-flex" aria-label="Effacer">
                <span class="material-symbols-outlined">close</span>
            </a>
        <?php endif; ?>
    </div>
    <input type="hidden" name="period" value="<?= e($period) ?>">
    <input type="hidden" name="status" value="<?= e($status) ?>">
</form>

<div class="p-chip-row">
    <?php
    $periods = ['today' => 'Aujourd’hui', 'week' => 'Cette semaine', 'month' => 'Ce mois', 'all' => 'Tout'];
    foreach ($periods as $pk => $pLabel):
        $url = '/client/historique.php?' . http_build_query(array_filter(['period' => $pk, 'q' => $search, 'status' => $status], static fn($v) => $v !== ''));
    ?>
        <a href="<?= e($url) ?>" class="p-chip<?= $period === $pk ? ' active' : '' ?>"><?= e($pLabel) ?></a>
    <?php endforeach; ?>
</div>

<div class="p-chip-row" aria-label="Filtrer par statut">
    <?php
    $statuses = [
        '' => 'Tous statuts',
        'success' => 'Réussis',
        'awaiting_agency' => 'Choix d’agence',
        'refunded' => 'Remboursés',
        'failed' => 'Échoués',
    ];
    foreach ($statuses as $sk => $sLabel):
        $url = '/client/historique.php?' . http_build_query(array_filter(['period' => $period, 'q' => $search, 'status' => $sk], static fn($v) => $v !== ''));
    ?>
        <a href="<?= e($url) ?>" class="p-chip<?= $status === $sk ? ' active' : '' ?>"><?= e($sLabel) ?></a>
    <?php endforeach; ?>
</div>

<div class="p-card" style="padding:12px 16px;display:flex;align-items:center;justify-content:space-between">
    <span style="font-size:13px;font-weight:700;color:var(--p-text-secondary)"><?= count($rows) ?> achat(s)</span>
    <strong style="font-size:16px;color:var(--p-primary)">Total : <?= formatMoney($totalSpent) ?></strong>
</div>

<?php if (!$rows): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">receipt_long</span>
        <strong>Aucun achat enregistré</strong>
        <span>Vos recharges et pass achetés apparaîtront ici.</span>
        <a href="/client/catalogue.php" class="p-btn p-btn-accent" style="margin-top:16px">Découvrir les offres</a>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($rows as $row):
            $opClass = clientOperatorClass($row['operator'] ?? '');
        ?>
            <a href="/client/transaction-detail.php?id=<?= (int)$row['id'] ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)($row['operator'] ?? 'OP'), 0, 6)) ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($row['offer_name'] ?? 'Forfait') ?></strong>
                        <span><?= e($row['reference']) ?> • <?= e($row['payment_method'] ?? '-') ?></span>
                        <small><?= formatDate($row['created_at']) ?></small>
                    </div>
                </div>
                <div class="p-tx-right">
                    <span class="p-tx-amount"><?= formatMoney($row['amount']) ?></span>
                    <span class="p-badge p-badge-<?= e(clientTransactionStatusClass($row)) ?>"><?= e(clientTransactionStatusLabel($row)) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
