<?php superAdminLayoutStart('Transactions globales','transactions'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Vue consolidée</div><h1>Transactions de la plateforme</h1><p>Consultation des opérations tous Boss confondus.</p></div></header>
    <form method="get" class="platform-filters">
        <select name="boss_id"><option value="">Tous les Boss</option><?php foreach($bosses as $boss): ?><option value="<?=(int)$boss['id']?>" <?=(int)$bossId===(int)$boss['id']?'selected':''?>><?=e($boss['name'])?></option><?php endforeach; ?></select>
        <select name="status"><option value="">Tous les statuts</option><?php foreach(['success'=>'Réussies','pending'=>'En attente','failed'=>'Échouées','cancelled'=>'Annulées'] as $key=>$label): ?><option value="<?=e($key)?>" <?=$status===$key?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select>
        <label>Du <input type="date" name="from" value="<?=e(is_string($_GET['from']??null)?$_GET['from']:'')?>"></label>
        <label>Au <input type="date" name="to" value="<?=e(is_string($_GET['to']??null)?$_GET['to']:'')?>"></label>
        <button type="submit" class="platform-primary-action">Filtrer</button>
    </form>
    <div class="platform-panel"><div class="table-wrap"><table class="platform-table">
        <thead><tr><th>Référence</th><th>Boss</th><th>Partenaire</th><th>Client</th><th>Offre</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead><tbody>
        <?php if(!$transactions): ?><tr><td colspan="8" class="empty-state">Aucune transaction trouvée.</td></tr>
        <?php else: foreach($transactions as $row): ?><tr><td><strong><?=e($row['reference'])?></strong></td><td><?=e($row['boss_name'])?></td><td><?=e($row['partner_name']??'—')?></td><td><?=e($row['client_phone'])?></td><td><?=e($row['offer_name']??'—')?><?=!empty($row['operator'])?' · '.e($row['operator']):''?></td><td><?=formatMoney($row['amount'])?></td><td><span class="platform-status <?=e($row['status'])?>"><?=e($row['status'])?></span></td><td><?=e(formatDate($row['created_at']))?></td></tr><?php endforeach; endif; ?>
        </tbody></table></div><footer class="platform-table-footer">Affichage limité aux 500 opérations les plus récentes pour ce filtre.</footer></div>
</section>
<?php superAdminLayoutEnd(); ?>
