<?php
clientLayoutStart('Choix de l’agence', 'subscribe', '/client/index.php');
?>

<?php if (!empty($tx)): ?>
    <div class="p-alert p-alert-success">
        <span class="material-symbols-outlined">verified</span>
        <div>
            <strong>Paiement Mobile Money confirmé !</strong><br>
            Référence <?= e($tx['reference']) ?> · <?= formatMoney((int)$tx['amount']) ?> déjà payé.
        </div>
    </div>

    <div class="p-alert p-alert-warning">
        <span class="material-symbols-outlined">storefront</span>
        <div>
            Votre agence habituelle est momentanément en rupture de solde. Choisissez une autre agence disponible ci-dessous pour activer votre forfait <strong>sans repayer</strong>.
        </div>
    </div>

    <div class="p-card">
        <div class="p-summary-list">
            <div class="p-summary-row"><span>Offre</span><strong><?= e(($tx['operator'] ?? '') . ' — ' . ($tx['offer_name'] ?? 'Forfait')) ?></strong></div>
            <div class="p-summary-row"><span>Numéro</span><strong><?= e($tx['client_phone']) ?></strong></div>
            <div class="p-summary-row"><span>Montant payé</span><strong style="color:var(--p-accent-dark)"><?= formatMoney((int)$tx['amount']) ?></strong></div>
        </div>
    </div>

    <?php if (!empty($capableAgencies)): ?>
        <h2 style="font-size:16px;font-weight:800;color:var(--p-primary);margin:0 0 10px">Agences disponibles immédiatement</h2>
        <div class="c-agency-list" style="margin-bottom:16px">
            <?php foreach ($capableAgencies as $ag): ?>
                <form method="post" action="/client/choisir-agence.php?tx_id=<?= (int)$tx['id'] ?>">
                    <?= csrf_field() ?>
                    <?= idempotency_field() ?>
                    <input type="hidden" name="action" value="select_agency">
                    <input type="hidden" name="boss_id" value="<?= (int)$ag['boss_id'] ?>">
                    <button type="submit" class="c-agency-card">
                        <div class="c-agency-meta">
                            <strong><?= e($ag['agency_name']) ?></strong>
                            <small><?= !empty($ag['city']) ? e($ag['city']) . ' · ' : '' ?>Disponible immédiatement</small>
                        </div>
                        <div style="text-align:right;flex-shrink:0">
                            <span class="p-badge p-badge-success">Activer</span>
                            <small style="display:block;font-size:11px;color:var(--p-text-muted);margin-top:4px"><?= formatMoney((int)$ag['sale_price']) ?></small>
                        </div>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="p-card p-empty">
            <span class="material-symbols-outlined">cloud_off</span>
            <strong>Aucune autre agence disponible pour le moment</strong>
            <span>Vous pouvez demander un remboursement automatique immédiat.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="/client/choisir-agence.php?tx_id=<?= (int)$tx['id'] ?>">
        <?= csrf_field() ?>
        <?= idempotency_field() ?>
        <input type="hidden" name="action" value="request_refund">
        <button type="submit" class="p-btn p-btn-danger-soft">
            <span class="material-symbols-outlined">assignment_return</span>
            Annuler et demander le remboursement
        </button>
    </form>
<?php else: ?>
    <div class="p-card">
        <h2 style="margin:0 0 6px;font-size:17px;color:var(--p-primary)">Agences disponibles pour <?= e($offer['operator'] . ' — ' . $offer['name']) ?></h2>
        <p style="margin:0 0 14px;font-size:13px;color:var(--p-text-secondary)">Sélectionnez l’agence qui traitera votre souscription.</p>
        <?php if (empty($capableAgencies)): ?>
            <div class="p-empty" style="padding:18px">
                <span class="material-symbols-outlined">cloud_off</span>
                <strong>Aucune agence disponible actuellement</strong>
            </div>
        <?php else: ?>
            <div class="c-agency-list">
                <?php foreach ($capableAgencies as $ag): ?>
                    <a href="/client/paiement.php?offer_id=<?= (int)$offer['id'] ?>&amp;boss_id=<?= (int)$ag['boss_id'] ?>" class="c-agency-card">
                        <div class="c-agency-meta">
                            <strong><?= e($ag['agency_name']) ?></strong>
                            <small><?= !empty($ag['city']) ? e($ag['city']) . ' · ' : '' ?>Solde & offre disponibles</small>
                        </div>
                        <strong style="color:var(--p-accent-dark)"><?= formatMoney((int)$ag['sale_price']) ?> →</strong>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
