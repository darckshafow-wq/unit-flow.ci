<?php
partenaireLayoutStart('Détail Transaction', 'history', '/partenaire/historique.php');
$status = (string)$transaction['status'];
$isSuccess = $status === 'success';
$isFailed = $status === 'failed' || $status === 'cancelled';
$opClass = partnerOperatorClass($transaction['operator'] ?? '');
$receiptText = "Reçu TransfertPro CI\n"
    . "Réf: " . $transaction['reference'] . "\n"
    . "Offre: " . ($transaction['operator'] ?? '') . " - " . ($transaction['offer_name'] ?? '-') . "\n"
    . "Client: " . $transaction['client_phone'] . "\n"
    . "Montant: " . formatMoney($transaction['amount']) . "\n"
    . "Statut: " . partnerStatusLabel($status) . "\n"
    . "Date: " . formatDate($transaction['executed_at'] ?: $transaction['created_at']);
?>

<section class="p-result-screen <?= $isSuccess ? 'success' : ($isFailed ? 'error' : '') ?>" style="<?= !$isSuccess && !$isFailed ? 'background:#FFFBEB;border:2px solid #FDE68A' : '' ?>">
    <div style="display:flex;flex-direction:column;align-items:center">
        <span class="p-op-badge <?= e($opClass) ?>" style="width:58px;height:58px;font-size:15px;margin-bottom:12px">
            <?= e(substr((string)($transaction['operator'] ?? 'OP'), 0, 6)) ?>
        </span>
        <span class="p-badge p-badge-<?= e($status) ?>" style="margin-bottom:8px;font-size:12.5px;padding:5px 12px">
            <?= e(partnerStatusLabel($status)) ?>
        </span>
        <strong style="font-size:28px;font-weight:900;color:var(--p-primary);margin-bottom:4px">
            <?= formatMoney($transaction['amount']) ?>
        </strong>
        <span style="font-size:13.5px;color:var(--p-text-secondary);font-weight:600">
            <?= e($transaction['offer_name'] ?? 'Offre') ?>
        </span>
    </div>
</section>

<div class="p-card">
    <div class="p-summary-list">
        <div class="p-summary-row">
            <span>Référence</span>
            <strong style="display:inline-flex;align-items:center;gap:6px">
                <?= e($transaction['reference']) ?>
                <button type="button" onclick="copyPartnerText('<?= e($transaction['reference']) ?>', 'Référence copiée')" style="border:0;background:var(--p-primary-soft);color:var(--p-primary);border-radius:6px;padding:4px 6px;cursor:pointer;display:inline-flex">
                    <span class="material-symbols-outlined" style="font-size:16px">content_copy</span>
                </button>
            </strong>
        </div>
        <div class="p-summary-row">
            <span>Numéro client</span>
            <strong><?= e($transaction['client_phone']) ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Opérateur</span>
            <strong><?= e($transaction['operator'] ?? '-') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Type d’offre</span>
            <strong><?= e(ucfirst((string)($transaction['offer_type'] ?? 'standard'))) ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Paiement encaissé</span>
            <strong><?= e($transaction['payment_method'] ?? 'Espèces') ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Votre commission</span>
            <strong style="color:var(--p-accent-dark)">
                +<?= formatMoney($transaction['commission_amount'] ?? 0) ?>
                <?php if (!empty($transaction['commission_status'])): ?>
                    (<?= e(partnerStatusLabel((string)$transaction['commission_status'])) ?>)
                <?php endif; ?>
            </strong>
        </div>
        <div class="p-summary-row">
            <span>Date & heure</span>
            <strong><?= formatDate($transaction['executed_at'] ?: $transaction['created_at']) ?></strong>
        </div>
    </div>
</div>

<div style="display:grid;gap:10px">
    <div class="p-btn-row">
        <button type="button" class="p-btn p-btn-secondary" onclick="copyPartnerText(<?= e(json_encode($receiptText)) ?>, 'Reçu copié')">
            <span class="material-symbols-outlined">content_copy</span>
            Copier reçu
        </button>
        <a class="p-btn p-btn-whatsapp" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($receiptText) ?>">
            <span class="material-symbols-outlined">share</span>
            WhatsApp
        </a>
    </div>
    <a href="/partenaire/nouvelle-transaction.php?phone=<?= rawurlencode((string)$transaction['client_phone']) ?>" class="p-btn p-btn-accent">
        <span class="material-symbols-outlined">replay</span>
        Nouvelle vente pour ce numéro
    </a>
    <?php if ($status === 'pending' && empty($transaction['executed_at'])): ?>
        <form method="post" action="/partenaire/transaction-detail.php?id=<?= (int)$transaction['id'] ?>" data-confirm="Annuler cette souscription avant son traitement ?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel_pending">
            <button type="submit" class="p-btn p-btn-danger-soft">
                <span class="material-symbols-outlined">cancel</span>
                Annuler avant traitement
            </button>
        </form>
    <?php else: ?>
        <div class="p-alert p-alert-info" style="margin-bottom:0">
            <span class="material-symbols-outlined">lock</span>
            <div>Souscription déjà traitée — l’annulation n’est plus possible.</div>
        </div>
    <?php endif; ?>
</div>

<?php partenaireLayoutEnd(); ?>
