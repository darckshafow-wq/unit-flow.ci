<?php
clientLayoutStart('Accueil Client', 'home');
$clientName = (string)($client['name'] ?? 'Client');
$hasPartner = !empty($client['referred_by_partner_id']);
?>

<section class="p-hero-card">
    <div class="p-hero-greeting">
        <div>
            <small>Recharge & Pass Internet</small>
            <h1>Bonjour, <?= e($clientName) ?></h1>
        </div>
        <?php if ($hasPartner): ?>
            <span class="p-status-pill"><span class="p-status-dot"></span><?= e($client['partner_promo_code'] ?: 'Parrainé') ?></span>
        <?php endif; ?>
    </div>
    <p style="margin:0 0 14px;font-size:13.5px;color:rgba(255,255,255,0.88)">
        Achetez vos pass internet, forfaits voix et unités en quelques secondes.
    </p>
    <a href="/client/souscrire.php" class="p-btn p-btn-accent">
        <span class="material-symbols-outlined">bolt</span>
        Souscrire un pass maintenant
    </a>
</section>

<?php if (!empty($awaitingAgencyTx)): ?>
    <a href="/client/choisir-agence.php?tx_id=<?= (int)$awaitingAgencyTx['id'] ?>" class="p-alert p-alert-warning" style="text-decoration:none">
        <span class="material-symbols-outlined">storefront</span>
        <div>
            <strong>Action requise • <?= e($awaitingAgencyTx['reference']) ?></strong><br>
            Paiement confirmé (<?= formatMoney((int)$awaitingAgencyTx['amount']) ?>). Choisissez une agence disponible pour activer votre forfait →
        </div>
    </a>
<?php endif; ?>

<?php if (!$hasPartner): ?>
    <a href="/client/code-promo.php" class="p-card" style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#EFF6FF;border-color:#BFDBFE">
        <div style="display:flex;align-items:center;gap:12px">
            <span class="p-kpi-icon"><span class="material-symbols-outlined">confirmation_number</span></span>
            <div>
                <strong style="display:block;font-size:14px;color:var(--p-primary)">Vous avez un code promo ?</strong>
                <small style="color:var(--p-text-secondary);font-size:12.5px">Rattachez votre compte à un partenaire</small>
            </div>
        </div>
        <span class="material-symbols-outlined" style="color:var(--p-primary)">chevron_right</span>
    </a>
<?php endif; ?>

<div class="p-section-head">
    <h2>Choisir un opérateur</h2>
    <a href="/client/catalogue.php">Catalogue <span class="material-symbols-outlined" style="font-size:16px">chevron_right</span></a>
</div>

<div class="c-op-pills">
    <a href="/client/souscrire.php?operator=MTN" class="c-op-pill">
        <span class="p-op-badge mtn">MTN</span>
        <span>MTN CI</span>
    </a>
    <a href="/client/souscrire.php?operator=Orange" class="c-op-pill">
        <span class="p-op-badge orange">OM</span>
        <span>Orange CI</span>
    </a>
    <a href="/client/souscrire.php?operator=Moov" class="c-op-pill">
        <span class="p-op-badge moov">MOOV</span>
        <span>Moov Africa</span>
    </a>
</div>

<div class="p-section-head">
    <h2>Offres populaires</h2>
    <a href="/client/catalogue.php">Tout voir <span class="material-symbols-outlined" style="font-size:16px">chevron_right</span></a>
</div>

<?php if (!$popularOffers): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">inventory_2</span>
        <strong>Aucune offre disponible</strong>
        <span>Les offres activées apparaîtront ici très prochainement.</span>
    </div>
<?php else: ?>
    <div class="c-popular-grid">
        <?php foreach ($popularOffers as $offer):
            $opClass = clientOperatorClass($offer['operator'] ?? '');
        ?>
            <a href="/client/offre.php?id=<?= (int)$offer['id'] ?>" class="c-offer-tile">
                <div>
                    <div class="c-offer-tile-top">
                        <span class="p-op-badge <?= e($opClass) ?>" style="width:34px;height:34px;border-radius:9px;font-size:10px">
                            <?= e(substr((string)$offer['operator'], 0, 4)) ?>
                        </span>
                        <span class="p-offer-type" style="margin:0"><?= e($offer['type'] ?? 'pass') ?></span>
                    </div>
                    <strong style="margin-top:10px"><?= e($offer['name']) ?></strong>
                    <?php if (!empty($offer['description'])): ?>
                        <small><?= e($offer['description']) ?></small>
                    <?php endif; ?>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px">
                    <span class="c-offer-tile-price"><?= formatMoney($offer['price']) ?></span>
                    <span class="material-symbols-outlined" style="font-size:20px;color:var(--p-primary)">arrow_forward</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($recentTransactions)): ?>
    <div class="p-section-head">
        <h2>Vos derniers achats</h2>
        <a href="/client/historique.php">Historique <span class="material-symbols-outlined" style="font-size:16px">chevron_right</span></a>
    </div>
    <div class="p-list">
        <?php foreach ($recentTransactions as $tx):
            $opClass = clientOperatorClass($tx['operator'] ?? '');
        ?>
            <a href="/client/transaction-detail.php?id=<?= (int)$tx['id'] ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)($tx['operator'] ?? 'OP'), 0, 6)) ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($tx['offer_name'] ?? 'Forfait') ?></strong>
                        <span><?= e($tx['client_phone']) ?></span>
                        <small><?= formatDate($tx['created_at']) ?></small>
                    </div>
                </div>
                <div class="p-tx-right">
                    <span class="p-tx-amount"><?= formatMoney($tx['amount']) ?></span>
                    <span class="p-badge p-badge-<?= e(clientTransactionStatusClass($tx)) ?>"><?= e(clientTransactionStatusLabel($tx)) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
