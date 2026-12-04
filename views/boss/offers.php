<?php
bossLayoutStart('Catalogue des offres', 'offers');
$typeLabels=['data'=>'Forfaits Data / Internet','voix'=>'Crédit & Voix','unites'=>'Unités','mixte'=>'Offres mixtes'];
$exportQuery=$_GET;
$exportQuery['export']='csv';
?>
<section class="catalog-page">
    <header class="catalog-heading">
        <div>
            <div class="catalog-eyebrow">Catalogue global <span>• Offres gérées par le Super Admin</span></div>
            <h1>Offres disponibles pour mon réseau</h1>
            <p>Activez les offres souhaitées, définissez votre prix de vente et choisissez leur ordre d’affichage pour vos partenaires.</p>
        </div>
        <div class="catalog-actions">
            <?php if (!empty($subscriptionAccess['subscription']['features']['export_csv'])): ?><a class="catalog-export" href="?<?=e(http_build_query($exportQuery))?>"><span class="material-symbols-outlined">download</span>Exporter le catalogue CSV</a><?php endif; ?>
        </div>
    </header>

    <div class="catalog-kpis">
        <article class="catalog-kpi"><div><span>Offres activées pour mon réseau</span><strong><?=number_format($activeOffers,0,',',' ')?></strong><small>sur <?=number_format(count($rows),0,',',' ' )?> offres globales</small></div><i class="material-symbols-outlined">inventory_2</i></article>
        <article class="catalog-kpi"><div><span>Marge unitaire moyenne estimée</span><strong><?=formatMoney($marginAverage)?></strong><small>prix de vente moins prix opérateur</small></div><i class="material-symbols-outlined">query_stats</i></article>
        <article class="catalog-kpi"><div><span>Commission partenaire moyenne</span><strong><?=number_format((float)$partnerStats['average_commission_rate'],2,',',' ' )?>%</strong><small><?=number_format((int)$partnerStats['partner_count'],0,',',' ' )?> partenaires actifs</small></div><i class="material-symbols-outlined">handshake</i></article>
        <article class="catalog-kpi"><div><span>Volume de revente (30 jours)</span><strong><?=formatMoney($volume30d)?></strong><small><?=number_format($sales30d,0,',',' ' )?> transactions réussies</small></div><i class="material-symbols-outlined">payments</i></article>
    </div>

    <div class="catalog-workspace">
        <div class="catalog-main">
            <form method="get" class="catalog-toolbar">
                <div class="catalog-filter-row">
                    <label class="catalog-search"><span class="material-symbols-outlined">search</span><input type="search" name="q" value="<?=e($search)?>" placeholder="Rechercher une offre, un opérateur..."></label>
                    <select name="operator" aria-label="Filtrer par opérateur">
                        <option value="">Tous les opérateurs</option>
                        <?php foreach($operators as $operator): ?><option value="<?=e($operator)?>" <?=$operatorFilter===$operator?'selected':''?>><?=e($operator)?></option><?php endforeach; ?>
                    </select>
                    <select name="status" aria-label="Filtrer par statut">
                        <option value="all" <?=$statusFilter==='all'?'selected':''?>>Tous les statuts</option>
                        <option value="active" <?=$statusFilter==='active'?'selected':''?>>Activées par moi</option>
                        <option value="paused" <?=$statusFilter==='paused'?'selected':''?>>Non activées</option>
                    </select>
                    <?php if($typeFilter!=='all'): ?><input type="hidden" name="type" value="<?=e($typeFilter)?>"><?php endif; ?>
                    <button class="catalog-filter-submit" type="submit">Filtrer</button>
                </div>
                <nav class="catalog-categories" aria-label="Filtrer par catégorie">
                    <a class="<?=$typeFilter==='all'?'active':''?>" href="?<?=e(http_build_query(array_merge($_GET,['type'=>'all'])))?>">Toutes (<?=$categories['all']?>)</a>
                    <?php foreach($typeLabels as $type=>$label): ?>
                        <?php if(($categories[$type]??0)>0): ?><a class="<?=$typeFilter===$type?'active':''?>" href="?<?=e(http_build_query(array_merge($_GET,['type'=>$type])))?>"><?=e($label)?> (<?=$categories[$type]?>)</a><?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            </form>

            <div class="catalog-table-panel">
                <div class="table-wrap">
                    <table class="catalog-table">
                        <thead><tr><th>Offre &amp; opérateur</th><th>Prix opérateur</th><th>Mon prix de vente</th><th>Commission estimée</th><th>Marge (vente - opérateur)</th><th>Volume (30 j)</th><th>Statut réseau</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if(!$filteredRows): ?>
                            <tr><td colspan="8"><p class="empty-state">Aucune offre ne correspond à ces filtres.</p></td></tr>
                        <?php else: foreach($filteredRows as $row): ?>
                            <tr>
                                <td><div class="catalog-product"><span class="catalog-operator-mark"><?=e(strtoupper(substr($row['operator'],0,3)))?></span><span><strong><?=e($row['name'])?></strong><small><?=e($typeLabels[$row['type']]??$row['type'])?> · <?=e($row['operator'])?></small></span></div></td>
                                <td class="catalog-muted"><?=formatMoney($row['operator_price'])?></td>
                                <td class="catalog-number"><?=formatMoney($row['sale_price'])?></td>
                                <td><strong><?=number_format((float)$partnerStats['average_commission_rate'],2,',',' ' )?>%</strong><small class="catalog-subvalue">~ <?=formatMoney($row['partner_commission'])?></small></td>
                                <td class="<?=$row['platform_margin']<0?'catalog-negative':''?>"><strong><?=formatMoney($row['platform_margin'])?></strong><small class="catalog-subvalue"><?=number_format((float)$row['platform_margin_rate'],2,',',' ' )?>% par vente</small></td>
                                <td><strong><?=formatMoney($row['volume'])?></strong><small class="catalog-subvalue"><?=number_format((int)$row['sales'],0,',',' ' )?> ventes réussies</small></td>
                                <td><span class="catalog-status <?=$row['global_is_active']?($row['is_active']?'active':'paused'):'global-off'?>"><i></i><?=!$row['global_is_active']?'Bloquée globalement':($row['is_active']?'Activée':'Non activée')?></span></td>
                                <td><div class="catalog-row-actions">
                                    <details class="catalog-edit">
                                        <summary title="Modifier mon prix de vente et l’ordre" <?=$row['global_is_active']?'':'aria-disabled="true"'?>><span class="material-symbols-outlined">edit</span></summary>
                                        <form method="post" class="catalog-edit-form">
                                            <?=csrf_field()?><input type="hidden" name="action" value="update"><input type="hidden" name="offer_id" value="<?=(int)$row['id']?>">
                                            <label>Prix opérateur<input type="number" value="<?=(int)$row['operator_price']?>" disabled></label>
                                            <label>Mon prix de vente<input type="number" min="0" name="sale_price" value="<?=(int)$row['sale_price']?>" required <?=$row['global_is_active']?'':'disabled'?>></label>
                                            <label>Ordre d’affichage<input type="number" min="0" name="sort_order" value="<?=(int)$row['sort_order']?>" required <?=$row['global_is_active']?'':'disabled'?>></label>
                                            <button type="submit" <?=$row['global_is_active']?'':'disabled'?>>Enregistrer</button>
                                        </form>
                                    </details>
                                    <form method="post" class="catalog-toggle-form">
                                        <?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="offer_id" value="<?=(int)$row['id']?>">
                                        <button class="catalog-toggle <?=$row['is_active']?'on':''?>" type="submit" aria-label="<?=$row['is_active']?'Désactiver':'Activer'?> <?=e($row['name'])?>" title="<?=!$row['global_is_active']?'Désactivée par le Super Admin':($row['is_active']?'Désactiver pour mes partenaires':'Activer pour mes partenaires')?>" <?=$row['global_is_active']?'':'disabled'?>></button>
                                    </form>
                                </div></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="catalog-table-footer"><?=number_format(count($filteredRows),0,',',' ' )?> offre(s) affichée(s) sur <?=number_format(count($rows),0,',',' ' )?> pour cet espace</footer>
            </div>
        </div>

        <aside class="catalog-sidebar">
            <section class="catalog-side-panel">
                <div class="catalog-side-heading"><span class="material-symbols-outlined">emoji_events</span><div><h2>Meilleures ventes</h2><p>Offres les plus vendues sur 30 jours</p></div></div>
                <?php if(!$topOffers): ?><p class="catalog-side-empty">Aucune vente réussie sur les 30 derniers jours.</p><?php else: ?>
                    <ol class="catalog-top-list"><?php foreach($topOffers as $index=>$offer): ?><li><span class="catalog-rank"><?=$index+1?></span><span class="catalog-top-name"><strong><?=e($offer['name'])?></strong><small><?=e($offer['operator'])?></small></span><span class="catalog-top-sales"><?=number_format((int)$offer['sales'],0,',',' ' )?></span></li><?php endforeach; ?></ol>
                <?php endif; ?>
            </section>
            <section class="catalog-side-panel catalog-info-panel">
                <div class="catalog-side-heading"><span class="material-symbols-outlined">info</span><div><h2>Catalogue global</h2><p>Offres fournies par la plateforme</p></div></div>
                <div class="catalog-info-box"><strong>Les informations opérateur sont en lecture seule</strong><p>Le Super Admin gère le prix opérateur, la description et l’activation globale. Vous ne pouvez modifier que votre prix de vente, votre statut réseau et l’ordre.</p></div>
            </section>
            <section class="catalog-side-panel">
                <div class="catalog-side-heading"><span class="material-symbols-outlined">campaign</span><div><h2>Promotions</h2><p>Campagnes commerciales</p></div></div>
                <div class="catalog-info-box"><strong>Gestion promotionnelle non disponible</strong><p>Les campagnes et commissions spécifiques par offre ne sont pas encore enregistrées dans le système.</p></div>
            </section>
        </aside>
    </div>
</section>

<?php bossLayoutEnd(); ?>
