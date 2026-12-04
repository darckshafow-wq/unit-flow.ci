<?php
clientLayoutStart('Confirmation', 'subscribe', '/client/index.php');
$isSuccess = !empty($result['success']);
$outcome = (string)($result['outcome'] ?? ($isSuccess ? 'success' : 'failed'));
$isRefunded = $outcome === 'refunded' || $outcome === 'failed_after_payment';
?>

<?php if ($isSuccess): ?>
    <section class="p-result-screen success">
        <svg class="p-checkmark-svg" viewBox="0 0 80 80" aria-hidden="true">
            <circle class="p-checkmark-circle" cx="40" cy="40" r="35"/>
            <path class="p-checkmark-check" d="M24 41 L35 52 L56 29"/>
        </svg>
        <h2>Souscription réussie !</h2>
        <p><?= e($result['message'] ?? 'Votre forfait a été activé.') ?></p>

        <div class="p-card" style="text-align:left;margin-bottom:16px">
            <div class="p-summary-list">
                <div class="p-summary-row"><span>Référence</span><strong><?= e($result['reference'] ?? '-') ?></strong></div>
                <div class="p-summary-row"><span>Offre</span><strong><?= e(($result['operator'] ?? '') . ' — ' . ($result['offer_name'] ?? '')) ?></strong></div>
                <div class="p-summary-row"><span>Numéro rechargé</span><strong><?= e($result['client_phone'] ?? '-') ?></strong></div>
                <?php if (!empty($result['agency_name'])): ?>
                    <div class="p-summary-row"><span>Agence</span><strong><?= e($result['agency_name']) ?></strong></div>
                <?php endif; ?>
                <div class="p-summary-row"><span>Moyen de paiement</span><strong><?= e($result['payment_method'] ?? '-') ?></strong></div>
                <?php if (!empty($result['payment_reference'])): ?>
                    <div class="p-summary-row"><span>Réf. paiement</span><strong><?= e($result['payment_reference']) ?></strong></div>
                <?php endif; ?>
                <div class="p-summary-row">
                    <span>Montant payé</span>
                    <strong style="color:var(--p-accent-dark);font-size:17px"><?= formatMoney($result['amount'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

        <div style="display:grid;gap:10px">
            <?php if (!empty($result['transaction_id'])): ?>
                <a href="/client/recu.php?id=<?= (int)$result['transaction_id'] ?>" class="p-btn p-btn-primary">
                    <span class="material-symbols-outlined">download</span>
                    Télécharger le reçu
                </a>
                <a href="/client/transaction-detail.php?id=<?= (int)$result['transaction_id'] ?>" class="p-btn p-btn-secondary">
                    <span class="material-symbols-outlined">receipt_long</span>
                    Voir le détail
                </a>
            <?php endif; ?>
            <a href="/client/souscrire.php" class="p-btn p-btn-accent">
                <span class="material-symbols-outlined">bolt</span>
                Nouvelle souscription
            </a>
            <a href="/client/index.php" class="p-btn p-btn-secondary">
                <span class="material-symbols-outlined">home</span>
                Retour à l’accueil
            </a>
        </div>
    </section>
<?php elseif ($isRefunded): ?>
    <section class="p-result-screen error">
        <div class="p-error-circle" style="background:#EDE9FE;color:#5B21B6">
            <span class="material-symbols-outlined">assignment_return</span>
        </div>
        <h2><?= $outcome === 'refunded' ? 'Souscription annulée & remboursée' : 'Échec après paiement — Remboursement en cours' ?></h2>
        <p><?= nl2br(e($result['message'] ?? 'La souscription a échoué après le paiement.')) ?></p>

        <div class="p-card" style="text-align:left;margin-bottom:16px">
            <div class="c-timeline">
                <div class="c-tl-step done">
                    <span class="c-tl-dot"><span class="material-symbols-outlined" style="font-size:15px">check</span></span>
                    <div class="c-tl-body">
                        <strong>Paiement Mobile Money réussi</strong>
                        <small><?= formatMoney($result['amount'] ?? 0) ?><?= !empty($result['payment_reference']) ? ' · Réf ' . e($result['payment_reference']) : '' ?></small>
                    </div>
                </div>
                <div class="c-tl-step danger">
                    <span class="c-tl-dot"><span class="material-symbols-outlined" style="font-size:15px">close</span></span>
                    <div class="c-tl-body">
                        <strong>Échec de la souscription (Échoué après paiement)</strong>
                        <small><?= e($result['failure_reason'] ?? 'Activation opérateur impossible') ?></small>
                    </div>
                </div>
                <div class="c-tl-step <?= $outcome === 'refunded' ? 'refunded' : 'warn' ?>">
                    <span class="c-tl-dot"><span class="material-symbols-outlined" style="font-size:15px">currency_exchange</span></span>
                    <div class="c-tl-body">
                        <strong><?= $outcome === 'refunded' ? 'Statut final : Remboursé' : 'Remboursement en cours' ?></strong>
                        <small><?= !empty($result['refund_reference']) ? 'Réf. remboursement : ' . e($result['refund_reference']) : 'Traitement automatique lancé' ?></small>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:grid;gap:10px">
            <?php if (!empty($result['transaction_id'])): ?>
                <a href="/client/transaction-detail.php?id=<?= (int)$result['transaction_id'] ?>" class="p-btn p-btn-secondary">
                    <span class="material-symbols-outlined">receipt_long</span>
                    Voir le détail
                </a>
            <?php endif; ?>
            <a href="/client/souscrire.php" class="p-btn p-btn-primary">
                <span class="material-symbols-outlined">refresh</span>
                Réessayer une souscription
            </a>
            <a href="/client/aide.php" class="p-btn p-btn-secondary">
                <span class="material-symbols-outlined">support_agent</span>
                Contacter le support
            </a>
        </div>
    </section>
<?php else: ?>
    <section class="p-result-screen error">
        <div class="p-error-circle">
            <span class="material-symbols-outlined">close</span>
        </div>
        <h2><?= !empty($result['legacy_unverified']) ? 'Ancien achat à vérifier' : 'Paiement non abouti' ?></h2>
        <p><?= nl2br(e($result['message'] ?? 'Une erreur est survenue lors du paiement.')) ?></p>

        <div style="display:grid;gap:10px">
            <?php if (!empty($result['legacy_unverified']) && !empty($result['transaction_id'])): ?>
                <a href="/client/transaction-detail.php?id=<?= (int)$result['transaction_id'] ?>" class="p-btn p-btn-primary">
                    <span class="material-symbols-outlined">support_agent</span>Voir l’achat et contacter le Boss
                </a>
            <?php elseif (empty($result['legacy_unverified'])): ?>
                <a href="/client/souscrire.php<?= !empty($result['offer_id']) ? '?offer_id=' . (int)$result['offer_id'] : '' ?>" class="p-btn p-btn-primary">
                    <span class="material-symbols-outlined">refresh</span>Réessayer la souscription
                </a>
            <?php endif; ?>
            <a href="/client/aide.php" class="p-btn p-btn-secondary">
                <span class="material-symbols-outlined">support_agent</span>Aide / Support
            </a>
        </div>
    </section>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
