<?php partenaireLayoutStart('Mes Clients', 'clients', '/partenaire/index.php'); ?>

<form method="get" action="/partenaire/mes-clients.php">
    <div class="p-search-box">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Rechercher un client par nom ou numéro...">
        <?php if (!empty($search)): ?>
            <a href="/partenaire/mes-clients.php" style="color:var(--p-text-muted);display:inline-flex" aria-label="Effacer">
                <span class="material-symbols-outlined">close</span>
            </a>
        <?php endif; ?>
    </div>
</form>

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px">
    <span style="font-size:13.5px;font-weight:700;color:var(--p-text-secondary)"><?= count($rows) ?> client(s) parrainé(s)</span>
    <a href="/partenaire/creer-client.php" class="p-btn p-btn-accent p-btn-sm">
        <span class="material-symbols-outlined" style="font-size:19px">person_add</span>
        Nouveau client
    </a>
</div>

<?php if (!$rows): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">groups</span>
        <strong>Aucun client rattaché</strong>
        <span>Inscrivez un client avec le bouton ci-dessus ou partagez votre code promo.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($rows as $row):
            $initials = strtoupper(mb_substr(trim((string)$row['name']), 0, 2));
        ?>
            <a href="/partenaire/client-detail.php?id=<?= (int)$row['id'] ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge"><?= e($initials ?: 'CL') ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($row['name']) ?></strong>
                        <span><?= e($row['phone'] ?? '-') ?></span>
                        <small>Inscrit le <?= formatDate($row['created_at']) ?></small>
                    </div>
                </div>
                <div class="p-tx-right">
                    <span class="p-tx-amount"><?= formatMoney($row['volume']) ?></span>
                    <span class="p-badge p-badge-success"><?= (int)$row['transaction_count'] ?> vente(s)</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
