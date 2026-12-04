<?php clientLayoutStart('Catalogue des offres', 'catalogue', '/client/index.php'); ?>

<form method="get" action="/client/catalogue.php">
    <div class="p-search-box">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher un pass internet, voix...">
        <?php if ($search !== '' || $operator !== '' || $type !== ''): ?>
            <a href="/client/catalogue.php" style="color:var(--p-text-muted);display:inline-flex" aria-label="Effacer">
                <span class="material-symbols-outlined">close</span>
            </a>
        <?php endif; ?>
    </div>
    <input type="hidden" name="operator" value="<?= e($operator) ?>">
    <input type="hidden" name="type" value="<?= e($type) ?>">
</form>

<div class="p-chip-row" aria-label="Filtrer par opérateur">
    <?php
    $ops = ['' => 'Tous opérateurs', 'MTN' => 'MTN', 'Orange' => 'Orange', 'Moov' => 'Moov'];
    foreach ($ops as $k => $label):
        $url = '/client/catalogue.php?' . http_build_query(array_filter(['operator' => $k, 'type' => $type, 'q' => $search], static fn($v) => $v !== ''));
    ?>
        <a href="<?= e($url) ?>" class="p-chip<?= strcasecmp($operator, $k) === 0 ? ' active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="p-chip-row" aria-label="Filtrer par type">
    <?php
    $types = ['' => 'Tous types', 'data' => 'Internet / Data', 'voix' => 'Voix / Appels', 'unites' => 'Unités', 'mixte' => 'Mixte'];
    foreach ($types as $tk => $tLabel):
        $url = '/client/catalogue.php?' . http_build_query(array_filter(['operator' => $operator, 'type' => $tk, 'q' => $search], static fn($v) => $v !== ''));
    ?>
        <a href="<?= e($url) ?>" class="p-chip<?= strcasecmp($type, $tk) === 0 ? ' active' : '' ?>"><?= e($tLabel) ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$offers): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">search_off</span>
        <strong>Aucune offre trouvée</strong>
        <span>Essayez un autre opérateur ou réinitialisez les filtres.</span>
    </div>
<?php else: ?>
    <div class="p-offer-grid">
        <?php foreach ($offers as $offer):
            $opClass = clientOperatorClass($offer['operator'] ?? '');
        ?>
            <a href="/client/offre.php?id=<?= (int)$offer['id'] ?>" class="p-offer-card">
                <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)$offer['operator'], 0, 5)) ?></span>
                <div class="p-offer-info">
                    <span class="p-offer-type"><?= e($offer['type'] ?? 'pass') ?></span>
                    <strong><?= e($offer['name']) ?></strong>
                    <?php if (!empty($offer['description'])): ?>
                        <small><?= e($offer['description']) ?></small>
                    <?php endif; ?>
                </div>
                <div style="text-align:right;flex-shrink:0">
                    <span class="p-offer-price"><?= formatMoney($offer['price']) ?></span>
                    <small style="display:block;font-size:11px;color:var(--p-primary);font-weight:700;margin-top:3px">Acheter →</small>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
