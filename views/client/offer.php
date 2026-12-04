<?php
clientLayoutStart('Détail de l’offre', 'catalogue', '/client/catalogue.php');
$opClass = clientOperatorClass($offer['operator'] ?? '');
?>

<div class="p-hero-card">
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px">
        <span class="p-operator-logo <?= e($opClass) ?>" style="width:58px;height:58px"><?= e(strtoupper(substr((string)$offer['operator'], 0, 4))) ?></span>
        <div>
            <span class="p-status-pill" style="margin-bottom:6px"><?= e($offer['operator']) ?> • <?= e(strtoupper((string)($offer['type'] ?? 'offre'))) ?></span>
            <h1 style="margin:0;font-size:21px;color:#fff"><?= e($offer['name']) ?></h1>
        </div>
    </div>
    <div class="p-hero-main-metric">
        <span>Prix TTC</span>
        <strong><?= formatMoney($offer['price']) ?></strong>
    </div>
</div>

<div class="p-card">
    <h2 style="margin:0 0 10px;font-size:16px;font-weight:800;color:var(--p-primary)">À propos de cette offre</h2>
    <p style="margin:0 0 14px;font-size:14px;color:var(--p-text-secondary)">
        <?= e($offer['description'] ?: 'Forfait officiel activé instantanément sur votre ligne mobile après validation du paiement.') ?>
    </p>
    <div class="p-summary-list">
        <div class="p-summary-row">
            <span>Opérateur</span>
            <strong><?= e($offer['operator']) ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Catégorie</span>
            <strong><?= e(ucfirst((string)($offer['type'] ?? 'Pass'))) ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Numéro par défaut</span>
            <strong><?= e($client['phone'] ?? 'À saisir') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Activation</span>
            <strong style="color:var(--p-accent-dark)">Instantanée</strong>
        </div>
    </div>
</div>

<div style="display:grid;gap:10px">
    <a href="/client/souscrire.php?offer_id=<?= (int)$offer['id'] ?>" class="p-btn p-btn-accent" style="min-height:56px;font-size:16.5px">
        <span class="material-symbols-outlined">shopping_cart_checkout</span>
        Souscrire (<?= formatMoney($offer['price']) ?>)
    </a>
    <a href="/client/catalogue.php" class="p-btn p-btn-secondary">
        Voir d’autres offres
    </a>
</div>

<?php clientLayoutEnd(); ?>
