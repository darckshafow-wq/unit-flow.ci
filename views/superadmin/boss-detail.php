<?php superAdminLayoutStart('Détail du Boss','bosses'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Compte SaaS · #<?=(int)$boss['id']?></div><h1><?=e($boss['name'])?></h1><p><?=e($boss['email'])?><?=!empty($boss['phone'])?' · '.e($boss['phone']):''?></p></div><div class="platform-heading-actions"><a class="platform-secondary-action" href="/superadmin/bosses.php">Retour aux Boss</a><a class="platform-primary-action" href="/superadmin/boss/form.php?id=<?=(int)$boss['id']?>">Modifier</a></div></header>
    <div class="platform-kpis">
        <article><span>Statut du compte</span><strong><?=$boss['is_active']?'Actif':'Suspendu'?></strong><small>Inscrit le <?=e(formatDate($boss['created_at']))?></small></article>
        <article><span>Abonnement actuel</span><strong><?=e($boss['plan_name']??'Aucun plan')?></strong><small><?=e($boss['subscription_status']??'Sans abonnement')?><?=!empty($boss['ends_at'])?' · échéance '.e(formatDate($boss['ends_at'])):''?></small></article>
        <article><span>Transactions</span><strong><?=number_format((int)$stats['transactions'],0,',',' ')?></strong><small><?=number_format((int)$stats['successful_transactions'],0,',',' ' )?> réussies</small></article>
        <article><span>Volume réussi</span><strong><?=formatMoney($stats['volume'])?></strong><small>Toutes périodes</small></article>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Historique des abonnements</h2><p>Les affectations précédentes sont conservées.</p></div></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Plan</th><th>Période</th><th>Début</th><th>Expiration</th><th>Statut</th></tr></thead><tbody>
            <?php if(!$subscriptions): ?><tr><td colspan="5" class="empty-state">Aucun abonnement enregistré.</td></tr><?php else: foreach($subscriptions as $subscription): ?>
                <tr><td><strong><?=e($subscription['plan_name'])?></strong></td><td><?=e($subscription['period'])?></td><td><?=e(formatDate($subscription['starts_at']))?></td><td><?=e(formatDate($subscription['ends_at']))?></td><td><span class="platform-status <?=e($subscription['status'])?>"><?=e($subscription['status'])?></span></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Partenaires (<?=count($partners)?>)</h2><p>Liste limitée aux 100 comptes les plus récents.</p></div></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Partenaire</th><th>Identifiant</th><th>Téléphone</th><th>Inscription</th><th>Statut</th></tr></thead><tbody>
            <?php if(!$partners): ?><tr><td colspan="5" class="empty-state">Aucun partenaire rattaché à ce Boss.</td></tr><?php else: foreach($partners as $partner): ?>
                <tr><td><strong><?=e($partner['name'])?></strong></td><td><?=e($partner['email'])?></td><td><?=e($partner['phone']??'—')?></td><td><?=e(formatDate($partner['created_at']))?></td><td><span class="platform-status <?=$partner['is_active']?'active':'inactive'?>"><?=$partner['is_active']?'Actif':'Inactif'?></span></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Transactions récentes</h2><p>Les 20 dernières opérations.</p></div><a href="/superadmin/transactions.php?boss_id=<?=(int)$boss['id']?>">Toutes →</a></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Référence</th><th>Partenaire</th><th>Offre</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead><tbody>
            <?php if(!$recent): ?><tr><td colspan="6" class="empty-state">Aucune transaction enregistrée.</td></tr><?php else: foreach($recent as $transaction): ?>
                <tr><td><strong><?=e($transaction['reference'])?></strong></td><td><?=e($transaction['partner_name']??'—')?></td><td><?=e($transaction['offer_name']??'—')?></td><td><?=formatMoney($transaction['amount'])?></td><td><span class="platform-status <?=e($transaction['status'])?>"><?=e($transaction['status'])?></span></td><td><?=e(formatDate($transaction['created_at']))?></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
</section>
<?php superAdminLayoutEnd(); ?>
