<?php superAdminLayoutStart($boss?'Modifier un Boss':'Ajouter un Boss','bosses'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Clients SaaS</div><h1><?=$boss?'Modifier le compte Boss':'Créer un compte Boss'?></h1><p>Le nouvel identifiant servira à la connexion. Le mot de passe est stocké sous forme hachée.</p></div></header>
    <form method="post" class="platform-panel platform-form-grid platform-account-form">
        <?=csrf_field()?><?php if($boss): ?><input type="hidden" name="boss_id" value="<?=(int)$boss['id']?>"><?php endif; ?>
        <label>Nom du Boss<input name="name" maxlength="100" required value="<?=e($boss['name']??'')?>"></label>
        <label>Identifiant / e-mail<input name="email" maxlength="150" required autocomplete="username" value="<?=e($boss['email']??'')?>"></label>
        <label>Téléphone<input name="phone" maxlength="20" value="<?=e($boss['phone']??'')?>"></label>
        <label>Mot de passe<?=$boss?' (laisser vide pour conserver)':''?><input type="password" name="password" minlength="12" <?=$boss?'':'required'?> autocomplete="<?=$boss?'new-password':'new-password'?>" placeholder="<?=$boss?'Nouveau mot de passe (12 caractères minimum)':'12 caractères minimum'?>"></label>
        <?php if(!$boss): ?>
            <label>Plan initial<select name="plan_id" class="new-boss-plan" required><?php foreach($plans as $plan): ?><option value="<?=(int)$plan['id']?>" data-trial="<?= (int)$plan['price_trial'] ?>" data-trial-days="<?= (int)$plan['trial_days'] ?>" data-weekly="<?= (int)$plan['price_weekly'] ?>" data-monthly="<?= (int)$plan['price_monthly'] ?>" data-quarterly="<?= (int)$plan['price_quarterly'] ?>" data-yearly="<?= (int)$plan['price_yearly'] ?>" <?= (int)$plan['id']===$defaultPlanId?'selected':'' ?>><?=e($plan['name'])?></option><?php endforeach; ?></select></label>
            <label>Période<select name="period" class="new-boss-period" required><option value="trial" selected>Essai</option><option value="weekly">Semaine</option><option value="monthly">Mois</option><option value="quarterly">3 mois</option><option value="yearly">Année</option></select></label>
            <label>Date de début<input type="date" name="starts_at" value="<?=e(date('Y-m-d'))?>" required></label>
            <div class="new-boss-price-preview">Tarif catalogue : —</div>
            <p class="platform-muted-note">L’abonnement est activé manuellement à la création. Le paiement n’est pas traité par cette plateforme.</p>
        <?php endif; ?>
        <label class="platform-checkbox"><input type="checkbox" name="is_active" value="1" <?=!$boss||$boss['is_active']?'checked':''?>> Compte actif</label>
        <div class="platform-form-actions"><a class="platform-secondary-action" href="/superadmin/bosses.php">Annuler</a><button type="submit" class="platform-primary-action"><?=$boss?'Enregistrer les modifications':'Créer le compte Boss'?></button></div>
    </form>
</section>
<?php if(!$boss): ?>
<script>
(() => {
    const plan=document.querySelector('.new-boss-plan');
    const period=document.querySelector('.new-boss-period');
    const preview=document.querySelector('.new-boss-price-preview');
    const update=()=>{
        const selected=plan.options[plan.selectedIndex];
        const price=selected.dataset[period.value]??'0';
        const trial=period.value==='trial'?` · ${selected.dataset.trialDays} jours`:'';
        preview.textContent=`Tarif catalogue : ${Number(price).toLocaleString('fr-FR')} FCFA${trial}`;
    };
    plan.addEventListener('change',update);
    period.addEventListener('change',update);
    update();
})();
</script>
<?php endif; ?>
<?php superAdminLayoutEnd(); ?>
