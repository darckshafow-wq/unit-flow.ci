<?php superAdminLayoutStart('Comptes Boss','bosses'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Clients SaaS</div><h1>Gestion des comptes Boss</h1><p>Consultez les abonnements et l’activité, suspendez un accès ou affectez un plan.</p></div><a class="platform-primary-action" href="/superadmin/boss/form.php">Ajouter un Boss</a></header>
    <div class="platform-panel">
        <div class="table-wrap"><table class="platform-table platform-bosses-table">
            <thead><tr><th>Compte Boss</th><th>Plan / abonnement</th><th>Activité globale</th><th>Accès</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if(!$bosses): ?><tr><td colspan="5" class="empty-state">Aucun compte Boss.</td></tr>
            <?php else: foreach($bosses as $boss): ?>
                <?php $subStart=date('Y-m-d'); ?>
                <tr>
                    <td><a class="platform-boss-link" href="/superadmin/boss/detail.php?id=<?=(int)$boss['id']?>"><strong><?=e($boss['name'])?></strong></a><small><?=e($boss['email'])?><?=!empty($boss['phone'])?' · '.e($boss['phone']):''?></small><small>Inscrit le <?=e(formatDate($boss['created_at']))?></small><a class="platform-text-link" href="/superadmin/boss/form.php?id=<?=(int)$boss['id']?>">Modifier le compte</a></td>
                    <td><strong><?=e($boss['plan_name']??'Aucun plan')?></strong><small><?=e($boss['subscription_status']??'sans abonnement')?><?=!empty($boss['ends_at'])?' · expire '.e(formatDate($boss['ends_at'])):''?></small>
                        <?php if($plans): ?><details class="platform-inline-edit"><summary>Modifier l’abonnement</summary><form method="post" class="platform-subscription-form"><?=csrf_field()?><input type="hidden" name="action" value="subscription"><input type="hidden" name="boss_id" value="<?=(int)$boss['id']?>"><label>Plan<select name="plan_id" class="subscription-plan-select" required><?php foreach($plans as $plan): ?><option value="<?=(int)$plan['id']?>" data-trial="<?= (int)$plan['price_trial'] ?>" data-trial-days="<?= (int)$plan['trial_days'] ?>" data-weekly="<?= (int)$plan['price_weekly'] ?>" data-monthly="<?= (int)$plan['price_monthly'] ?>" data-quarterly="<?= (int)$plan['price_quarterly'] ?>" data-yearly="<?= (int)$plan['price_yearly'] ?>" <?=($boss['plan_name']??'')===$plan['name']?'selected':''?>><?=e($plan['name'])?></option><?php endforeach; ?></select></label><label>Période<select name="period" class="subscription-period-select" required><option value="trial" <?=($boss['subscription_period']??'')==='trial'?'selected':''?>>Essai</option><option value="weekly" <?=($boss['subscription_period']??'')==='weekly'?'selected':''?>>Semaine</option><option value="monthly" <?=!isset($boss['subscription_period'])||$boss['subscription_period']==='monthly'?'selected':''?>>Mois</option><option value="quarterly" <?=($boss['subscription_period']??'')==='quarterly'?'selected':''?>>3 mois</option><option value="yearly" <?=($boss['subscription_period']??'')==='yearly'?'selected':''?>>Année</option></select></label><label>Début<input type="date" name="starts_at" value="<?=e($subStart)?>" required></label><small class="subscription-price-preview">Tarif catalogue : —</small><button type="submit">Affecter ce plan</button><small>La date de fin est calculée selon la période. Le paiement n’est pas traité par cette console.</small></form></details><?php endif; ?>
                    </td>
                    <td><strong><?=number_format((int)$boss['transaction_count'],0,',',' ' )?> transactions</strong><small><?=formatMoney($boss['volume'])?> réussis</small></td>
                    <td><span class="platform-status <?=$boss['is_active']?'active':'inactive'?>"><?=$boss['is_active']?'Actif':'Suspendu'?></span></td>
                    <td><form method="post" data-confirm="<?= $boss['is_active'] ? 'Suspendre immédiatement ce compte Boss et tous ses accès ?' : 'Réactiver ce compte Boss ?' ?>"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="boss_id" value="<?=(int)$boss['id']?>"><button type="submit" class="platform-action <?=$boss['is_active']?'danger':''?>"><?=$boss['is_active']?'Suspendre':'Réactiver'?></button></form></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>
</section>
<script>
document.querySelectorAll('.platform-subscription-form').forEach(form => {
    const plan = form.querySelector('.subscription-plan-select');
    const period = form.querySelector('.subscription-period-select');
    const preview = form.querySelector('.subscription-price-preview');
    const updatePrice = () => {
        const selected = plan.options[plan.selectedIndex];
        const price = selected.dataset[period.value] ?? '0';
        const duration = period.value === 'trial' ? ` · ${selected.dataset.trialDays} jours` : '';
        preview.textContent = `Tarif catalogue : ${Number(price).toLocaleString('fr-FR')} FCFA${duration}`;
    };
    plan.addEventListener('change', updatePrice);
    period.addEventListener('change', updatePrice);
    updatePrice();
});
</script>
<?php superAdminLayoutEnd(); ?>
