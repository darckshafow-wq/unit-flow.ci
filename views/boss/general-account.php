<?php bossLayoutStart('Compte Général','general-account');
$movementLabels=['recharge'=>'Recharge','debit'=>'Débit transaction','adjustment'=>'Ajustement'];
?>
<section class="float-page">
    <header class="float-heading">
        <div><div class="float-eyebrow">Trésorerie du réseau</div><h1>Compte Général</h1><p>Le float du Boss finance les ventes des partenaires. Chaque vente débitera son coût opérateur.</p></div>
        <a class="float-secondary-action" href="/boss/plafonds.php">Gérer les plafonds</a>
    </header>
    <section class="float-summary">
        <article class="float-balance-card"><span>Solde actuel</span><strong><?=formatMoney($accountSummary['balance'])?></strong><small>Solde du compte après les recharges et débits enregistrés.</small></article>
        <article><span>Plafonds journaliers attribués</span><strong><?=formatMoney($accountSummary['daily_allocated'])?></strong><small>Capacité de vente cumulée accordée au réseau.</small></article>
        <article class="<?=((int)$accountSummary['available_to_allocate']<0)?'is-overallocated':''?>"><span>Disponible à allouer</span><strong><?=formatMoney($accountSummary['available_to_allocate'])?></strong><small>Solde moins total des plafonds journaliers.</small></article>
    </section>

    <?php if((int)$accountSummary['available_to_allocate']<0): ?>
        <div class="float-warning"><span class="material-symbols-outlined">warning</span>Les plafonds journaliers existants dépassent le solde du Compte Général. Rechargez le compte ou réduisez les plafonds avant toute nouvelle attribution.</div>
    <?php endif; ?>

    <div class="float-columns">
        <section class="float-panel">
            <header><span class="material-symbols-outlined">add_card</span><div><h2>Enregistrer une recharge</h2><p>La recharge est ajoutée au solde et inscrite à l’historique.</p></div></header>
            <form method="post" class="float-recharge-form">
                <?=csrf_field()?>
                <?=idempotency_field()?>
                <label>Montant (FCFA)<input type="number" name="amount" min="1" step="1" required placeholder="50000"></label>
                <label>Moyen de recharge<select name="payment_method" required><option value="">Choisir un moyen</option><option>Wave</option><option>Orange Money</option><option>MTN Money</option><option>Moov Money</option><option>Espèces</option><option>Virement</option><option>Autre</option></select></label>
                <label>Note / référence (facultatif)<input type="text" name="note" maxlength="255" placeholder="Référence du dépôt ou commentaire"></label>
                <button type="submit">Confirmer la recharge</button>
            </form>
            <p class="float-disclaimer">Cette action enregistre une recharge déjà effectuée. Aucun paiement mobile n’est initié automatiquement.</p>
        </section>
        <section class="float-panel float-rules">
            <header><span class="material-symbols-outlined">info</span><div><h2>Règles du compte</h2><p>Le Compte Général et les plafonds sont complémentaires.</p></div></header>
            <ul><li>Les ventes réussies débitent le coût opérateur du solde.</li><li>Le plafond partenaire est consommé selon le prix de vente.</li><li>Une vente est refusée si son plafond ou le solde disponible est insuffisant.</li><li>Les nouveaux plafonds journaliers cumulés ne peuvent dépasser le solde actuel.</li></ul>
        </section>
    </div>

    <section class="float-panel float-history">
        <header><div><h2>Historique des mouvements</h2><p>Les 100 mouvements les plus récents, du plus récent au plus ancien.</p></div></header>
        <div class="table-wrap"><table class="float-table"><thead><tr><th>Date</th><th>Mouvement</th><th>Montant</th><th>Partenaire / Référence</th><th>Moyen / Note</th><th>Solde après</th></tr></thead><tbody>
            <?php if(!$movements): ?><tr><td colspan="6" class="empty-state">Aucun mouvement. Effectuez une recharge pour alimenter le compte.</td></tr>
            <?php else: foreach($movements as $movement): $isDebit=$movement['type']==='debit'; ?>
                <tr>
                    <td><?=e(formatDate($movement['created_at']))?></td>
                    <td><span class="float-movement-type <?=$isDebit?'debit':'recharge'?>"><?=e($movementLabels[$movement['type']]??$movement['type'])?></span></td>
                    <td class="<?=$isDebit?'float-amount-debit':'float-amount-credit'?>"><?=$isDebit?'−':'+'?> <?=formatMoney($movement['amount'])?></td>
                    <td><?=e($movement['partner_name']??'—')?><?=!empty($movement['reference'])?'<small>'.e($movement['reference']).'</small>':''?></td>
                    <td><?=e($movement['payment_method']??'—')?><?=!empty($movement['note'])?'<small>'.e($movement['note']).'</small>':''?></td>
                    <td><strong><?=formatMoney($movement['balance_after'])?></strong></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</section>
<?php bossLayoutEnd(); ?>
