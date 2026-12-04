<?php
superAdminLayoutStart('Plans SaaS','plans');
$supportLevels=['standard'=>'Standard','priority'=>'Prioritaire','dedicated'=>'Dédié'];
$createFeatures=['account_float'=>true,'ceilings'=>'standard','promo_qr'=>true,'cash_management'=>'standard','offer_catalog'=>true,
    'client_platform'=>false,'commissions'=>'standard','statistics'=>'basic','export_csv'=>false,'history_days'=>90,
    'support'=>'standard','max_boss_users'=>1,'white_label'=>false,'api_access'=>false];
$renderPlanFields=static function(array $values,bool $isEdit=false) use($supportLevels): void {
    $select=function(string $key,string $label,array $options) use($values): void {
        echo '<label>'.e($label).'<select name="'.e($key).'" required>';
        foreach($options as $value=>$optionLabel) {
            $selected=(string)($values[$key]??'')===(string)$value?' selected':'';
            echo '<option value="'.e((string)$value).'"'.$selected.'>'.e($optionLabel).'</option>';
        }
        echo '</select></label>';
    };
    $checkbox=function(string $key,string $label) use($values): void {
        echo '<label class="platform-checkbox"><input type="checkbox" name="'.e($key).'" value="1" '.(!empty($values[$key])?'checked':'').'> '.e($label).'</label>';
    };
    if (!$isEdit) {
        echo '<label>Code unique<input name="code" pattern="[a-z0-9_-]{2,50}" required placeholder="starter"></label>';
    }
    echo '<label>Nom du plan<input name="name" maxlength="100" value="'.e($values['name']??'').'" required></label>';
    echo '<label>Partenaires maximum<input type="number" min="0" name="max_partners" value="'.(int)($values['max_partners']??0).'" required><small>0 = illimité</small></label>';
    echo '<label>Transactions par mois<input type="number" min="0" name="max_transactions_month" value="'.(int)($values['max_transactions_month']??0).'" required><small>0 = illimité</small></label>';
    echo '<label>Prix de l’essai (FCFA)<input type="number" min="0" name="price_trial" value="'.(int)($values['price_trial']??0).'" required></label>';
    echo '<label>Durée de l’essai (jours)<input type="number" min="1" max="365" name="trial_days" value="'.(int)($values['trial_days']??15).'" required></label>';
    foreach(['weekly'=>'Prix semaine','monthly'=>'Prix mensuel','quarterly'=>'Prix 3 mois','yearly'=>'Prix annuel'] as $period=>$label) {
        echo '<label>'.e($label).' (FCFA)<input type="number" min="0" name="price_'.e($period).'" value="'.(int)($values['price_'.$period]??0).'" required></label>';
    }
    $checkbox('account_float','Compte Général (Float)');
    $select('ceilings','Gestion des plafonds',['none'=>'Non inclus','basic'=>'Basique','standard'=>'Oui','advanced'=>'Avancée']);
    $checkbox('promo_qr','Code promo et QR Code');
    $select('cash_management','Gestion de caisse',['none'=>'Non incluse','basic'=>'Basique','standard'=>'Oui','advanced'=>'Avancée']);
    $checkbox('offer_catalog','Catalogue des offres');
    $checkbox('client_platform','Plateforme Client');
    $select('commissions','Commissions',['none'=>'Non incluses','basic'=>'Basiques','standard'=>'Oui','advanced'=>'Avancées']);
    $select('statistics','Statistiques',['none'=>'Non incluses','basic'=>'Basiques','advanced'=>'Avancées']);
    $checkbox('export_csv','Export CSV');
    echo '<label>Historique transactions (jours)<input type="number" min="0" max="36500" name="history_days" value="'.(int)($values['history_days']??0).'" required><small>0 = illimité</small></label>';
    $select('support','Support',$supportLevels);
    echo '<label>Utilisateurs Boss maximum<input type="number" min="0" name="max_boss_users" value="'.(int)($values['max_boss_users']??1).'" required><small>0 = illimité</small></label>';
    $checkbox('white_label','Marque blanche disponible');
    $checkbox('api_access','Accès API');
};
?>
<section class="platform-page">
    <header class="platform-heading">
        <div><div class="platform-eyebrow">Offres commerciales</div><h1>Plans d’abonnement SaaS</h1><p>Modifiez les prix, quotas et options disponibles. Une limite égale à 0 signifie « illimité ».</p></div>
    </header>
    <details class="platform-panel platform-create-offer">
        <summary><span class="material-symbols-outlined">add_circle</span>Créer un plan</summary>
        <form method="post" class="platform-form-grid plan-editor-form">
            <?=csrf_field()?>
            <?php $renderPlanFields($createFeatures); ?>
            <button class="platform-primary-action" type="submit">Créer le plan</button>
        </form>
    </details>
    <div class="platform-panel">
        <div class="table-wrap"><table class="platform-table">
            <thead><tr><th>Plan</th><th>Quotas</th><th>Tarifs</th><th>Fonctionnalités</th><th>Abonnements</th><th>Statut / Actions</th></tr></thead>
            <tbody>
            <?php if(!$plans): ?><tr><td colspan="6" class="empty-state">Aucun plan défini.</td></tr>
            <?php else: foreach($plans as $plan): $feature=$plan['feature_values']; ?>
                <tr>
                    <td><strong><?=e($plan['name'])?></strong><small>Code : <?=e($plan['code'])?></small></td>
                    <td><?=((int)$plan['max_partners']===0?'Illimité':number_format((int)$plan['max_partners'],0,',',' '))?> partenaires<small><?=((int)$plan['max_transactions_month']===0?'Illimité':number_format((int)$plan['max_transactions_month'],0,',',' '))?> transactions / mois</small></td>
                    <td><small>Essai <?=formatMoney($plan['price_trial'])?> / <?= (int)$plan['trial_days'] ?> j</small><small>Mois <?=formatMoney($plan['price_monthly'])?></small><small>3 mois <?=formatMoney($plan['price_quarterly'])?></small><small>Année <?=formatMoney($plan['price_yearly'])?></small></td>
                    <td class="plan-feature-summary">
                        <?=!empty($feature['client_platform'])?'Plateforme Client':'Sans plateforme Client'?>
                        <small><?=!empty($feature['account_float'])?'Compte Général':'Sans Compte Général'?> · <?=!empty($feature['promo_qr'])?'Promo + QR':'Sans promo/QR'?> · <?=!empty($feature['offer_catalog'])?'Catalogue actif':'Sans catalogue'?></small>
                        <small>Plafonds : <?=e(ucfirst((string)$feature['ceilings']))?> · Caisse : <?=e(ucfirst((string)$feature['cash_management']))?></small>
                        <small>Commissions : <?=e(ucfirst((string)$feature['commissions']))?> · Statistiques : <?=e(ucfirst((string)$feature['statistics']))?></small>
                        <small><?=!empty($feature['export_csv'])?'Export CSV':'Sans export'?> · Historique : <?=((int)$feature['history_days']===0?'illimité':(int)$feature['history_days'].' jours')?></small>
                        <small>Support <?=e((string)$feature['support'])?> · Utilisateurs Boss : <?=((int)$feature['max_boss_users']===0?'illimités':(int)$feature['max_boss_users'])?></small>
                        <small><?=!empty($feature['white_label'])?'Marque blanche disponible':'Sans marque blanche'?> · <?=!empty($feature['api_access'])?'API disponible':'Sans API'?></small>
                    </td>
                    <td><?=number_format((int)$plan['active_subscriptions'],0,',',' ')?></td>
                    <td>
                        <span class="platform-status <?=$plan['is_active']?'active':'inactive'?>"><?=$plan['is_active']?'Actif':'Inactif'?></span>
                        <details class="platform-inline-edit plan-edit-details">
                            <summary>Modifier le plan</summary>
                            <form method="post" class="platform-form-grid plan-editor-form">
                                <?=csrf_field()?><input type="hidden" name="plan_id" value="<?=(int)$plan['id']?>">
                                <?php $values=array_merge($plan['feature_values'],$plan,['name'=>$plan['name']]); $renderPlanFields($values,true); ?>
                                <button type="submit">Enregistrer</button>
                            </form>
                        </details>
                        <form method="post" class="platform-inline-form"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="plan_id" value="<?=(int)$plan['id']?>"><button type="submit" class="platform-action <?=$plan['is_active']?'danger':''?>"><?=$plan['is_active']?'Désactiver':'Activer'?></button></form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>
</section>
<?php superAdminLayoutEnd(); ?>
