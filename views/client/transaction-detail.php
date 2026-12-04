<?php
clientLayoutStart('Détail de l’achat', 'history', '/client/historique.php');
$status = (string)$transaction['status'];
$legacyUnverified=clientTransactionNeedsVerification($transaction);
$isSuccess = $status === 'success' && !$legacyUnverified;
$isFailed = in_array($status, ['failed', 'failed_after_payment', 'cancelled'], true);
$statusLabel=clientTransactionStatusLabel($transaction);
$statusClass=clientTransactionStatusClass($transaction);
$opClass = clientOperatorClass($transaction['operator'] ?? '');
$receiptText = "Reçu TransfertPro CI\n"
    . "Réf: " . $transaction['reference'] . "\n"
    . "Offre: " . ($transaction['operator'] ?? '') . " - " . ($transaction['offer_name'] ?? '-') . "\n"
    . "Numéro: " . $transaction['client_phone'] . "\n"
    . "Montant: " . formatMoney($transaction['amount']) . "\n"
    . "Statut: " . $statusLabel . "\n"
    . "Date: " . formatDate($transaction['executed_at'] ?: $transaction['created_at']);
?>

<section class="p-result-screen <?= $isSuccess ? 'success' : ($isFailed ? 'error' : '') ?>" style="<?= !$isSuccess && !$isFailed ? 'background:#FFFBEB;border:2px solid #FDE68A' : '' ?>">
    <div style="display:flex;flex-direction:column;align-items:center">
        <span class="p-op-badge <?= e($opClass) ?>" style="width:58px;height:58px;font-size:15px;margin-bottom:12px">
            <?= e(substr((string)($transaction['operator'] ?? 'OP'), 0, 6)) ?>
        </span>
        <span class="p-badge p-badge-<?= e($statusClass) ?>" style="margin-bottom:8px;font-size:12.5px;padding:5px 12px">
            <?= e($statusLabel) ?>
        </span>
        <strong style="font-size:28px;font-weight:900;color:var(--p-primary);margin-bottom:4px">
            <?= formatMoney($transaction['amount']) ?>
        </strong>
        <span style="font-size:14px;color:var(--p-text-secondary);font-weight:600">
            <?= e($transaction['offer_name'] ?? 'Forfait') ?>
        </span>
    </div>
</section>

<?php if (!empty($transaction['failure_reason'])): ?>
    <div class="p-alert p-alert-error">
        <span class="material-symbols-outlined">error</span>
        <div><strong>Détail de l’incident :</strong> <?= e((string)$transaction['failure_reason']) ?></div>
    </div>
<?php endif; ?>

<?php if($legacyUnverified): ?>
    <div class="p-alert p-alert-info">
        <span class="material-symbols-outlined">info</span>
        <div>Cette transaction date d’avant l’intégration du paiement Mobile Money. Le statut historique ne prouve ni le paiement ni la livraison du forfait.</div>
    </div>
<?php endif; ?>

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
            <span>Numéro rechargé</span>
            <strong><?= e($transaction['client_phone']) ?></strong>
        </div>
        <div class="p-summary-row">
            <span>Opérateur</span>
            <strong><?= e($transaction['operator'] ?? '-') ?></strong>
        </div>
        <?php if (!empty($agencyInfo['agency_name'])): ?>
        <div class="p-summary-row">
            <span>Agence</span>
            <strong><?= e($agencyInfo['agency_name']) ?></strong>
        </div>
        <?php endif; ?>
        <div class="p-summary-row">
            <span>Paiement utilisé</span>
            <strong><?= e($transaction['payment_method'] ?? '-') ?></strong>
        </div>
        <?php if (!empty($transaction['payment_reference'])): ?>
        <div class="p-summary-row">
            <span>Réf. paiement</span>
            <strong><?= e($transaction['payment_reference']) ?></strong>
        </div>
        <?php endif; ?>
        <?php if (!empty($transaction['refund_reference'])): ?>
        <div class="p-summary-row">
            <span>Réf. remboursement</span>
            <strong style="color:#5B21B6"><?= e($transaction['refund_reference']) ?></strong>
        </div>
        <?php endif; ?>
        <div class="p-summary-row">
            <span>Date & heure</span>
            <strong><?= formatDate($transaction['executed_at'] ?: $transaction['created_at']) ?></strong>
        </div>
    </div>
</div>

<?php if ($status === 'awaiting_agency'): ?>
    <a href="/client/choisir-agence.php?tx_id=<?= (int)$transaction['id'] ?>" class="p-btn p-btn-accent" style="margin-bottom:10px">
        <span class="material-symbols-outlined">storefront</span>
        Choisir une autre agence pour activer
    </a>
<?php endif; ?>

<div style="display:grid;gap:10px">
    <?php if (in_array($status, ['success', 'refunded', 'failed_after_payment'], true) && !$legacyUnverified): ?>
    <a href="/client/recu.php?id=<?= (int)$transaction['id'] ?>" class="p-btn p-btn-primary">
        <span class="material-symbols-outlined">download</span>
        Télécharger le reçu
    </a>
    <?php endif; ?>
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
    <?php if (!empty($transaction['offer_id'])): ?>
        <a href="/client/souscrire.php?offer_id=<?= (int)$transaction['offer_id'] ?>" class="p-btn p-btn-accent">
            <span class="material-symbols-outlined">replay</span>
            Racheter cette offre
        </a>
    <?php endif; ?>
</div>

<?php if (in_array($status, ['pending', 'awaiting_agency', 'failed_after_payment'], true)): ?>
<script>
(function () {
    var txId = <?= (int)$transaction['id'] ?>;
    var currentStatus = <?= json_encode($status) ?>;
    var timer = setInterval(function () {
        fetch('/client/statut-transaction.php?id=' + txId, { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && data.success && data.status && data.status !== currentStatus) {
                    clearInterval(timer);
                    window.location.reload();
                }
            })
            .catch(function () {});
    }, 5000);
})();
</script>
<?php endif; ?>

<section class="p-card">
    <h2 style="margin:0 0 12px;color:var(--p-primary);font-size:16px">Un problème avec cet achat ?</h2>
    <?php if (!empty($report)): ?>
        <?php
        $reportStatusLabels=['open'=>'Reçu par le Boss','in_review'=>'En cours de traitement','resolved'=>'Résolu','rejected'=>'Clôturé'];
        $reportCategoryLabels=['not_received'=>'Forfait non reçu','wrong_number'=>'Mauvais numéro','payment_problem'=>'Problème de paiement','other'=>'Autre'];
        ?>
        <div class="p-summary-list">
            <div class="p-summary-row"><span>Votre signalement</span><strong><?=e($reportCategoryLabels[$report['category']]??'Autre')?></strong></div>
            <div class="p-summary-row"><span>État</span><strong><?=e($reportStatusLabels[$report['status']]??$report['status'])?></strong></div>
            <p><?=nl2br(e($report['message']))?></p>
            <?php if (!empty($report['resolution_note'])): ?>
                <div class="p-alert p-alert-info"><div><strong>Réponse du Boss</strong><br><?=nl2br(e($report['resolution_note']))?></div></div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p style="color:var(--p-text-secondary);font-size:13px">Le Boss responsable recevra votre message et pourra mettre à jour le suivi.</p>
        <?php if (empty($transaction['boss_id'])): ?>
            <p class="p-alert p-alert-info">Cette ancienne transaction n’a pas de Boss associé pour le suivi depuis l’application.</p>
        <?php else: ?>
            <form method="post" action="/client/transaction-detail.php?id=<?=(int)$transaction['id']?>">
                <?=csrf_field()?>
                <div class="p-field">
                    <label for="report-category">Motif</label>
                    <select class="p-select" id="report-category" name="category" required>
                        <option value="">Choisir un motif</option>
                        <option value="not_received">Je n’ai pas reçu le forfait</option>
                        <option value="wrong_number">Le numéro bénéficiaire est incorrect</option>
                        <option value="payment_problem">Problème lié au paiement</option>
                        <option value="other">Autre problème</option>
                    </select>
                </div>
                <div class="p-field">
                    <label for="report-message">Expliquez le problème (1 000 caractères maximum)</label>
                    <textarea class="p-input" id="report-message" name="message" rows="4" maxlength="1000" required></textarea>
                </div>
                <button class="p-btn p-btn-accent" type="submit">
                    <span class="material-symbols-outlined">support_agent</span>Envoyer au Boss
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php clientLayoutEnd(); ?>
