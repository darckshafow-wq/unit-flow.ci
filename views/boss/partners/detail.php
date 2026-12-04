<?php
bossLayoutStart('Détail partenaire', 'partners');
$dailyLimit=(int)($partner['daily_limit']??0);
$monthlyLimit=(int)($partner['monthly_limit']??0);
$usedToday=(int)($partner['used_today']??0);
$usedMonth=(int)($partner['used_month']??0);
$dailyPercent=$dailyLimit>0?min(100,(int)round($usedToday*100/$dailyLimit)):0;
$monthlyPercent=$monthlyLimit>0?min(100,(int)round($usedMonth*100/$monthlyLimit)):0;
$tab=in_array($_GET['tab']??'', ['transactions','commissions','caisse','dossier'],true)?$_GET['tab']:'overview';
$partnerInitial=$partner&&preg_match('/^./u',(string)$partner['name'],$initial)?$initial[0]:'P';
?>
<?php if (!$partner): ?>
    <div class="page-header"><h1>Détail partenaire</h1><a class="btn btn-secondary" href="/boss/partenaires/liste.php">Retour</a></div>
    <div class="card"><p class="empty-state">Partenaire introuvable ou non rattaché à votre compte.</p></div>
<?php else: ?>
<div class="partner-detail">
    <div class="partner-detail-heading">
        <div>
            <div class="partner-breadcrumb"><a href="/boss/partenaires/liste.php">Partenaires</a><span>›</span><span>Profil partenaire</span></div>
            <div class="partner-title-row">
                <div class="partner-avatar"><?= e($partnerInitial) ?></div>
                <div>
                    <h1><?= e($partner['name']) ?></h1>
                    <p><?= e($partner['email']) ?><?= !empty($partner['phone'])?' · '.e($partner['phone']):'' ?></p>
                </div>
                <?php $pStatus = (string)($partner['partner_status'] ?? ($partner['is_active'] ? 'active' : 'suspended')); ?>
                <span class="partner-status <?= $partner['is_active']?'is-active':'is-inactive' ?>"><?= $partner['is_active']?'Actif':($pStatus==='disabled'?'Désactivé définitivement':'Suspendu') ?></span>
            </div>
        </div>
        <div class="partner-header-actions">
            <?php if ($pStatus !== 'disabled'): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="status_action" value="<?= $partner['is_active'] ? 'suspended' : 'active' ?>">
                    <button class="btn <?= $partner['is_active']?'btn-secondary':'btn-primary' ?>" type="submit"><?= $partner['is_active']?'Suspendre temporairement':'Activer le compte' ?></button>
                </form>
                <form method="post" onsubmit="return confirm('Désactiver définitivement ce partenaire ? Il ne pourra plus être réactivé.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="status_action" value="disabled">
                    <button class="btn btn-danger" type="submit">Désactiver définitivement</button>
                </form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Réinitialiser le code promo de ce partenaire ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_promo">
                <button class="btn btn-secondary" type="submit">Réinitialiser le code promo</button>
            </form>
        </div>
    </div>

    <div class="partner-kpis">
        <article class="partner-kpi"><div class="partner-kpi-top"><span>Volume aujourd’hui</span><i class="material-symbols-outlined">today</i></div><strong><?= formatMoney((int)$periodStats['today_volume']) ?></strong><small>Transactions réussies</small></article>
        <article class="partner-kpi"><div class="partner-kpi-top"><span>Volume du mois</span><i class="material-symbols-outlined">calendar_month</i></div><strong><?= formatMoney((int)$periodStats['month_volume']) ?></strong><small><?= (int)$periodStats['successful_transactions'] ?> ventes réussies au total</small></article>
        <article class="partner-kpi"><div class="partner-kpi-top"><span>Volume sur 30 jours</span><i class="material-symbols-outlined">trending_up</i></div><strong><?= formatMoney((int)$periodStats['volume_30d']) ?></strong><small>Montant des transactions réussies</small></article>
        <article class="partner-kpi"><div class="partner-kpi-top"><span>Commissions à payer</span><i class="material-symbols-outlined">payments</i></div><strong><?= formatMoney((int)$commissionStats['pending']) ?></strong><small><?= formatMoney((int)$commissionStats['paid']) ?> déjà payées</small></article>
    </div>

    <nav class="partner-tabs" aria-label="Sections du profil partenaire">
        <?php foreach (['overview'=>'Vue d’ensemble','transactions'=>'Transactions','commissions'=>'Commissions','caisse'=>'Caisses','dossier'=>'Dossier'] as $key=>$label): ?>
            <button type="button" class="partner-tab<?= $tab===$key?' is-selected':'' ?>" data-tab="<?= e($key) ?>" aria-selected="<?= $tab===$key?'true':'false' ?>"><?= e($label) ?></button>
        <?php endforeach; ?>
    </nav>

    <section class="partner-tab-panel<?= $tab==='overview'?' is-current':'' ?>" data-panel="overview" <?= $tab!=='overview'?'hidden':'' ?>>
        <div class="partner-columns">
            <div class="partner-main-column">
                <article class="partner-panel">
                    <div class="partner-panel-heading"><div><h2>Plafonds d’utilisation</h2><p>Consommation actuelle des limites attribuées.</p></div><span class="material-symbols-outlined">account_balance_wallet</span></div>
                    <div class="partner-limit">
                        <div class="partner-limit-heading"><strong>Plafond journalier</strong><span><?= formatMoney($usedToday) ?> / <?= formatMoney($dailyLimit) ?></span></div>
                        <div class="partner-progress"><span style="width:<?= $dailyPercent ?>%"></span></div>
                    </div>
                    <div class="partner-limit">
                        <div class="partner-limit-heading"><strong>Plafond mensuel</strong><span><?= formatMoney($usedMonth) ?> / <?= formatMoney($monthlyLimit) ?></span></div>
                        <div class="partner-progress is-blue"><span style="width:<?= $monthlyPercent ?>%"></span></div>
                    </div>
                    <p class="partner-footnote">Le plafond est consommé au prix de vente des transactions réussies. Les limites sont remises à zéro selon leur période.</p>
                </article>
                <article class="partner-panel">
                    <div class="partner-panel-heading"><div><h2>Activité récente</h2><p>Les dernières opérations enregistrées pour ce partenaire.</p></div><button type="button" class="partner-text-link" data-open-tab="transactions">Tout voir <span>→</span></button></div>
                    <?php if (!$transactions): ?>
                        <div class="partner-empty"><span class="material-symbols-outlined">receipt_long</span><p>Aucune transaction enregistrée.</p></div>
                    <?php else: ?>
                        <div class="partner-table-wrap"><table class="partner-table"><thead><tr><th>Offre / référence</th><th>Client</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead><tbody>
                        <?php foreach (array_slice($transactions,0,6) as $row): ?>
                            <tr><td><strong><?= e($row['offer_name']??'Offre supprimée') ?></strong><small><?= e($row['reference']) ?></small></td><td><?= e($row['client_phone']) ?></td><td><?= formatMoney((int)$row['amount']) ?></td><td><span class="partner-transaction-status status-<?= e($row['status']) ?>"><?= e(match($row['status']){'success'=>'Réussie','pending'=>'En attente','failed'=>'Échouée','cancelled'=>'Annulée',default=>$row['status']}) ?></span></td><td><?= formatDate($row['created_at']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </article>
            </div>
            <aside class="partner-side-column">
                <article class="partner-panel partner-promo-panel">
                    <div class="partner-panel-heading"><div><h2>Parrainage</h2><p>Code de recommandation du partenaire.</p></div><span class="material-symbols-outlined">qr_code_2</span></div>
                    <span class="partner-promo-label">CODE PROMO</span><strong class="partner-promo-code"><?= e($partner['promo_code']??'Non défini') ?></strong>
                    <p class="partner-footnote">Lien enregistré : <?= e($partner['qr_code']??'Aucun lien associé') ?></p>
                </article>
                <article class="partner-panel">
                    <div class="partner-panel-heading"><div><h2>Rémunération</h2><p>Configuration actuellement appliquée.</p></div><span class="material-symbols-outlined">percent</span></div>
                    <dl class="partner-definition-list"><div><dt>Taux par transaction réussie</dt><dd><?= e(number_format((float)($partner['commission_rate']??0),2,',',' ')) ?> %</dd></div><div><dt>Part fixe</dt><dd><?= formatMoney((int)($partner['commission_fixed_amount']??0)) ?></dd></div><div><dt>Commissions cumulées</dt><dd><?= formatMoney((int)$commissionStats['total']) ?></dd></div></dl>
                    <button type="button" class="partner-text-link" data-open-tab="commissions">Voir les commissions →</button>
                </article>
                <article class="partner-panel partner-edit-panel">
                    <div class="partner-panel-heading"><div><h2>Informations du compte</h2><p>Mettre à jour le profil et les commissions.</p></div></div>
                    <form method="post" class="partner-edit-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="update">
                        <label>Nom complet<input name="name" maxlength="100" value="<?= e($partner['name']) ?>" required></label>
                        <label>Adresse e-mail<input type="email" name="email" maxlength="150" value="<?= e($partner['email']) ?>" required></label>
                        <label>Téléphone<input name="phone" maxlength="20" value="<?= e($partner['phone']??'') ?>"></label>
                        <label>Taux de commission (%)<input type="number" name="commission_rate" min="0" max="100" step="0.01" value="<?= e((string)($partner['commission_rate']??0)) ?>" required></label>
                        <label>Commission fixe (FCFA)<input type="number" name="commission_fixed_amount" min="0" step="1" value="<?= e((string)($partner['commission_fixed_amount']??0)) ?>" required></label>
                        <button class="btn btn-primary" type="submit">Enregistrer les modifications</button>
                    </form>
                </article>
            </aside>
        </div>
    </section>

    <section class="partner-tab-panel<?= $tab==='transactions'?' is-current':'' ?>" data-panel="transactions" <?= $tab!=='transactions'?'hidden':'' ?>>
        <article class="partner-panel">
            <div class="partner-panel-heading"><div><h2>Historique des transactions</h2><p>Jusqu’aux 100 résultats les plus récents pour ce partenaire.</p></div></div>
            <form class="partner-filters" method="get" action="/boss/partenaires/detail.php">
                <input type="hidden" name="id" value="<?= (int)$partner['id'] ?>"><input type="hidden" name="tab" value="transactions">
                <label>Recherche<input type="search" name="q" value="<?= e($search) ?>" placeholder="Référence, téléphone ou offre"></label>
                <label>Statut<select name="status"><option value="">Tous les statuts</option><?php foreach(['success'=>'Réussie','pending'=>'En attente','failed'=>'Échouée','cancelled'=>'Annulée'] as $value=>$label): ?><option value="<?=e($value)?>" <?=$status===$value?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></label>
                <label>Opérateur<select name="operator"><option value="">Tous</option><?php foreach($operators as $name): ?><option value="<?=e($name)?>" <?=$operator===$name?'selected':''?>><?=e($name)?></option><?php endforeach; ?></select></label>
                <button class="btn btn-primary" type="submit">Filtrer</button>
                <a class="btn btn-secondary" href="/boss/partenaires/detail.php?id=<?= (int)$partner['id'] ?>&amp;tab=transactions">Effacer</a>
            </form>
            <?php if (!$transactions): ?><div class="partner-empty"><span class="material-symbols-outlined">search_off</span><p>Aucune transaction ne correspond à ces filtres.</p></div>
            <?php else: ?><div class="partner-table-wrap"><table class="partner-table"><thead><tr><th>Référence</th><th>Offre</th><th>Opérateur</th><th>Client</th><th>Montant</th><th>Commission</th><th>Statut</th><th>Date</th></tr></thead><tbody>
                <?php foreach($transactions as $row): ?><tr><td><?=e($row['reference'])?></td><td><?=e($row['offer_name']??'Offre supprimée')?></td><td><?=e($row['operator']??'—')?></td><td><?=e($row['client_phone'])?></td><td><?=formatMoney((int)$row['amount'])?></td><td><?=formatMoney((int)$row['commission_amount'])?></td><td><span class="partner-transaction-status status-<?=e($row['status'])?>"><?=e(match($row['status']){'success'=>'Réussie','pending'=>'En attente','failed'=>'Échouée','cancelled'=>'Annulée',default=>$row['status']})?></span></td><td><?=formatDate($row['created_at'])?></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </article>
    </section>

    <section class="partner-tab-panel<?= $tab==='commissions'?' is-current':'' ?>" data-panel="commissions" <?= $tab!=='commissions'?'hidden':'' ?>>
        <div class="partner-kpis partner-kpis-compact"><article class="partner-kpi"><div class="partner-kpi-top"><span>Total généré</span></div><strong><?=formatMoney((int)$commissionStats['total'])?></strong></article><article class="partner-kpi"><div class="partner-kpi-top"><span>En attente</span></div><strong><?=formatMoney((int)$commissionStats['pending'])?></strong></article><article class="partner-kpi"><div class="partner-kpi-top"><span>Payé</span></div><strong><?=formatMoney((int)$commissionStats['paid'])?></strong></article></div>
        <article class="partner-panel"><div class="partner-panel-heading"><div><h2>Détail des commissions</h2><p>Montants enregistrés par transaction, selon la configuration actuelle du partenaire.</p></div></div>
            <?php if (!$commissionRows): ?><div class="partner-empty"><span class="material-symbols-outlined">payments</span><p>Aucune commission enregistrée pour ce partenaire.</p></div>
            <?php else: ?><div class="partner-table-wrap"><table class="partner-table"><thead><tr><th>Date</th><th>Transaction</th><th>Offre</th><th>Montant commission</th><th>Statut</th></tr></thead><tbody>
                <?php foreach($commissionRows as $row): ?><tr><td><?=formatDate($row['created_at'])?></td><td><?=e($row['reference']??'Transaction supprimée')?></td><td><?=e($row['offer_name']??'—')?></td><td><?=formatMoney((int)$row['amount'])?></td><td><?=e($row['status']==='paid'?'Payée':'En attente')?></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </article>
    </section>

    <section class="partner-tab-panel<?= $tab==='caisse'?' is-current':'' ?>" data-panel="caisse" <?= $tab!=='caisse'?'hidden':'' ?>>
        <article class="partner-panel"><div class="partner-panel-heading"><div><h2>Historique des caisses</h2><p>Clôtures et reversements enregistrés pour ce partenaire.</p></div></div>
            <?php if (!$closures): ?><div class="partner-empty"><span class="material-symbols-outlined">point_of_sale</span><p>Aucune clôture de caisse n’a été enregistrée.</p></div>
            <?php else: ?><div class="partner-table-wrap"><table class="partner-table"><thead><tr><th>Période</th><th>Transactions</th><th>Montant attendu</th><th>Montant collecté</th><th>Statut</th><th>Note</th></tr></thead><tbody>
                <?php foreach($closures as $closure): ?><tr><td><?=formatDate($closure['period_start'])?> – <?=formatDate($closure['period_end'])?></td><td><?= (int)$closure['total_transactions'] ?></td><td><?=formatMoney((int)$closure['total_amount'])?></td><td><?=formatMoney((int)$closure['amount_collected'])?></td><td><span class="partner-transaction-status status-<?=e($closure['status'])?>"><?=e(match($closure['status']){'validated'=>'Validée','closed'=>'Clôturée','open'=>'Ouverte',default=>$closure['status']})?></span></td><td><?=e($closure['notes']?:'—')?></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </article>
    </section>

    <section class="partner-tab-panel<?= $tab==='dossier'?' is-current':'' ?>" data-panel="dossier" <?= $tab!=='dossier'?'hidden':'' ?>>
        <div class="partner-columns">
            <article class="partner-panel"><div class="partner-panel-heading"><div><h2>Informations du compte</h2><p>Données effectivement enregistrées pour le partenaire.</p></div></div>
                <dl class="partner-definition-list"><div><dt>Nom</dt><dd><?=e($partner['name'])?></dd></div><div><dt>E-mail</dt><dd><?=e($partner['email'])?></dd></div><div><dt>Téléphone</dt><dd><?=e($partner['phone']?:'Non renseigné')?></dd></div><div><dt>Zone de travail souhaitée</dt><dd><?=e(!empty($partner['zone'])?$partner['zone']:'Non renseignée')?></dd></div><div><dt>Code promo</dt><dd><?=e($partner['promo_code']?:'Non défini')?></dd></div><div><dt>Compte créé le</dt><dd><?=e(formatDate($partner['created_at']))?></dd></div><div><dt>État du compte</dt><dd><?=$partner['is_active']?'Actif':'Suspendu'?></dd></div></dl>
            </article>
            <article class="partner-panel"><div class="partner-panel-heading"><div><h2>Vérification et documents</h2><p>État des informations de conformité.</p></div></div>
                <div class="partner-empty"><span class="material-symbols-outlined">folder_open</span><p>Le projet ne stocke pas encore de pièces KYC, documents justificatifs, adresse commerciale ou coordonnées GPS. Aucune vérification documentaire n’est donc indiquée ici.</p></div>
            </article>
        </div>
    </section>
</div>
<script>
(() => {
    const buttons = [...document.querySelectorAll('.partner-tab')];
    const panels = [...document.querySelectorAll('.partner-tab-panel')];
    const selectTab = (name, updateUrl = true) => {
        buttons.forEach(button => {
            const selected = button.dataset.tab === name;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-selected', String(selected));
        });
        panels.forEach(panel => {
            const selected = panel.dataset.panel === name;
            panel.hidden = !selected;
            panel.classList.toggle('is-current', selected);
        });
        if (updateUrl) {
            const url = new URL(window.location.href);
            if (name === 'overview') url.searchParams.delete('tab');
            else url.searchParams.set('tab', name);
            history.replaceState(null, '', url);
        }
    };
    buttons.forEach(button => button.addEventListener('click', () => selectTab(button.dataset.tab)));
    document.querySelectorAll('[data-open-tab]').forEach(button => button.addEventListener('click', () => selectTab(button.dataset.openTab)));
})();
</script>
<?php endif; ?>
<?php bossLayoutEnd(); ?>
