<?php
bossLayoutStart('Réclamations Clients','client-reports');
$categoryLabels=['not_received'=>'Forfait non reçu','wrong_number'=>'Mauvais numéro','payment_problem'=>'Problème de paiement','other'=>'Autre'];
$statusLabels=['open'=>'À traiter','in_review'=>'En cours de traitement','resolved'=>'Résolu','rejected'=>'Refusé'];
$transactionStatusLabels=['success'=>'Réussie','pending'=>'En attente','failed'=>'Échouée','cancelled'=>'Annulée'];
?>
<section class="subscription-page">
    <header class="platform-heading">
        <div><div class="platform-eyebrow">Service Client</div><h1>Réclamations Clients</h1><p>Consultez et traitez les problèmes signalés pour vos transactions.</p></div>
    </header>
    <?php if (!$reports): ?>
        <div class="platform-panel"><p class="empty-state">Aucun signalement pour le moment.</p></div>
    <?php else: foreach($reports as $report): ?>
        <article class="platform-panel" style="display:grid;gap:14px">
            <div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap">
                <div>
                    <strong><?=e($report['client_name'])?></strong>
                    <small style="display:block;color:#64748b"><?=e($report['client_phone']??'')?></small>
                </div>
                <span class="platform-status <?=$report['status']==='resolved'?'active':($report['status']==='rejected'?'inactive':'pending')?>">
                    <?=e($statusLabels[$report['status']]??$report['status'])?>
                </span>
            </div>
            <div>
                <strong><?=e($categoryLabels[$report['category']]??'Signalement')?></strong>
                <p><?=nl2br(e($report['message']))?></p>
            </div>
            <div class="subscription-plan-limits">
                Transaction <?=e($report['reference'])?> · <?=e(($report['operator']??'').' — '.($report['offer_name']??'Offre'))?>
                · <?=e($report['recipient_phone'])?> · <?=formatMoney($report['amount'])?>
                · <?=e($transactionStatusLabels[$report['transaction_status']]??$report['transaction_status'])?>
            </div>
            <?php if (!empty($report['resolution_note'])): ?>
                <div class="subscription-welcome"><strong>Dernière réponse :</strong> <?=nl2br(e($report['resolution_note']))?></div>
            <?php endif; ?>
            <?php if (in_array($report['status'],['open','in_review'],true)): ?>
                <form method="post" class="platform-form-grid">
                    <?=csrf_field()?>
                    <input type="hidden" name="report_id" value="<?=(int)$report['id']?>">
                    <label>État
                        <select name="status" required>
                            <option value="in_review" <?=$report['status']==='in_review'?'selected':''?>>En cours de traitement</option>
                            <option value="resolved">Résolu</option>
                            <option value="rejected">Refusé</option>
                        </select>
                    </label>
                    <label>Réponse au Client
                        <textarea name="resolution_note" maxlength="1000" rows="3" placeholder="Indiquez les vérifications faites ou la résolution."></textarea>
                    </label>
                    <button class="platform-primary-action" type="submit">Enregistrer la réponse</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; endif; ?>
</section>
<?php bossLayoutEnd(); ?>
