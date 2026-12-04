<?php bossLayoutStart('Détail transaction', 'transactions'); ?>

<div class="partner-page-header">
    <div>
        <div class="partner-breadcrumb" style="margin-bottom:6px"><a href="/boss/transactions.php">Transactions</a> <span>›</span> <span>Détail</span></div>
        <h1><?= $transaction ? e($transaction['reference']) : 'Transaction introuvable' ?></h1>
        <p>Analyse complète de l’opération, marge nette et commission associée</p>
    </div>
    <a class="btn btn-secondary" href="/boss/transactions.php">← Retour aux transactions</a>
</div>

<?php if (!$transaction): ?>
    <div class="boss-error-state" role="alert">
        <div class="boss-error-state-info">
            <span class="material-symbols-outlined">search_off</span>
            <div>
                <h3>Transaction introuvable</h3>
                <p>Cette transaction n’existe pas ou n’appartient pas à votre réseau.</p>
            </div>
        </div>
        <a href="/boss/transactions.php" class="btn btn-primary btn-sm">Voir les transactions</a>
    </div>
<?php else:
    $status = (string)$transaction['status'];
    $statusLabel = match ($status) {
        'success' => 'Réussie',
        'pending' => 'En attente',
        'awaiting_agency' => 'Choix agence client',
        'failed_after_payment' => 'Échouée après paiement',
        'refunded' => 'Remboursée',
        'failed' => 'Échouée',
        'cancelled' => 'Annulée',
        default => $status,
    };
    $margin = (int)$transaction['amount'] - (int)$transaction['cost'];
    $netMargin = $margin - (int)($transaction['commission_amount'] ?? 0);
?>
    <section class="summary-grid">
        <article class="summary-card">
            <div class="summary-card-head"><span>Montant vente</span><span class="metric-icon">payments</span></div>
            <strong><?= formatMoney((int)$transaction['amount']) ?></strong>
            <div class="metric-muted">Encaissé client</div>
        </article>
        <article class="summary-card">
            <div class="summary-card-head"><span>Coût opérateur</span><span class="metric-icon">account_balance</span></div>
            <strong><?= formatMoney((int)$transaction['cost']) ?></strong>
            <div class="metric-muted">Débité du Compte Général</div>
        </article>
        <article class="summary-card">
            <div class="summary-card-head"><span>Commission partenaire</span><span class="metric-icon">percent</span></div>
            <strong><?= formatMoney((int)($transaction['commission_amount'] ?? 0)) ?></strong>
            <div class="metric-muted"><?= !empty($transaction['commission_status']) ? ($transaction['commission_status'] === 'paid' ? 'Payée' : 'En attente') : 'Aucune' ?></div>
        </article>
        <article class="summary-card">
            <div class="summary-card-head"><span>Marge nette Boss</span><span class="metric-icon">trending_up</span></div>
            <strong style="color:<?= $netMargin >= 0 ? '#15803d' : '#dc2626' ?>"><?= formatMoney($netMargin) ?></strong>
            <div class="metric-positive">Après coût &amp; commission</div>
        </article>
    </section>

<?php
    $isPartnerSale = !empty($transaction['partner_id']) && (int)$transaction['partner_id'] !== (int)$transaction['boss_id'];
    $channelLabel = ($transaction['operator_response'] ?? '') === 'BOSS_DIRECT'
        ? 'Souscription directe Agence'
        : (str_starts_with((string)($transaction['operator_response'] ?? ''), 'SELF_SERVICE')
            ? ($isPartnerSale ? 'Client Self-Service (Parrainé)' : 'Client Self-Service')
            : 'Agent Partenaire');
?>
    <div class="boss-detail-grid">
        <article class="dashboard-panel">
            <div class="panel-header"><h2>Informations de la transaction</h2><span class="badge badge-<?= e($status) ?>"><?= e($statusLabel) ?></span></div>
            <?php if (!empty($transaction['failure_reason'])): ?>
                <div class="alert alert-error boss-shake" role="alert" style="margin-bottom:14px">
                    <div class="alert-body">
                        <span class="material-symbols-outlined">error</span>
                        <span><strong>Motif d’échec :</strong> <?= e((string)$transaction['failure_reason']) ?></span>
                    </div>
                </div>
            <?php endif; ?>
            <div class="boss-kv-list">
                <div class="boss-kv-row"><span>Référence</span><strong><?= e($transaction['reference']) ?></strong></div>
                <div class="boss-kv-row"><span>Opérateur</span><strong><?= e($transaction['operator'] ?? '-') ?></strong></div>
                <div class="boss-kv-row"><span>Offre</span><strong><?= e($transaction['offer_name'] ?? '-') ?></strong></div>
                <div class="boss-kv-row"><span>Numéro client</span><strong><?= e($transaction['client_phone']) ?></strong></div>
                <div class="boss-kv-row"><span>Moyen de paiement</span><strong><?= e($transaction['payment_method'] ?? '-') ?></strong></div>
                <div class="boss-kv-row"><span>Canal</span><strong><?= e($channelLabel) ?></strong></div>
                <?php if (!empty($transaction['payment_reference'])): ?>
                    <div class="boss-kv-row"><span>Réf. paiement</span><strong><?= e($transaction['payment_reference']) ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($transaction['refund_reference'])): ?>
                    <div class="boss-kv-row"><span>Réf. remboursement</span><strong style="color:#6D28D9"><?= e($transaction['refund_reference']) ?></strong></div>
                <?php endif; ?>
                <div class="boss-kv-row"><span>Date de création</span><strong><?= formatDate($transaction['created_at']) ?></strong></div>
                <div class="boss-kv-row"><span>Date d’exécution</span><strong><?= formatDate($transaction['executed_at']) ?></strong></div>
            </div>
        </article>

        <article class="dashboard-panel">
            <div class="panel-header"><h2><?= $isPartnerSale ? 'Partenaire & Actions' : 'Exécution & Actions' ?></h2></div>
            <div class="boss-kv-list" style="margin-bottom:20px">
                <?php if ($isPartnerSale): ?>
                    <div class="boss-kv-row"><span>Partenaire</span><strong><?= e($transaction['partner_name'] ?? '-') ?></strong></div>
                    <div class="boss-kv-row"><span>E-mail</span><strong><?= e($transaction['partner_email'] ?? '-') ?></strong></div>
                    <div class="boss-kv-row"><span>Téléphone</span><strong><?= e($transaction['partner_phone'] ?? '-') ?></strong></div>
                <?php else: ?>
                    <div class="boss-kv-row"><span>Origine</span><strong><?= e($channelLabel) ?></strong></div>
                <?php endif; ?>
            </div>

            <?php if ($isPartnerSale): ?>
                <a href="/boss/partenaires/detail.php?id=<?= (int)$transaction['partner_id'] ?>" class="btn btn-secondary" style="margin-bottom:12px">Voir la fiche partenaire</a>
            <?php endif; ?>

            <?php if ($status === 'pending'): ?>
                <div style="padding-top:14px;border-top:1px solid #eef2f6">
                    <p style="font-size:13px;color:#64748b;margin-bottom:12px">Cette transaction est en attente. Vous pouvez la résoudre manuellement :</p>
                    <div class="actions">
                        <form method="post" data-confirm="Marquer cette transaction comme RÉUSSIE et générer la commission ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="new_status" value="success">
                            <button type="submit" class="btn btn-success btn-sm">Valider (Succès)</button>
                        </form>
                        <form method="post" data-confirm="Marquer cette transaction comme ÉCHOUÉE ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="new_status" value="failed">
                            <button type="submit" class="btn btn-danger btn-sm">Marquer échouée</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </article>
    </div>
<?php endif; ?>

<?php bossLayoutEnd(); ?>
