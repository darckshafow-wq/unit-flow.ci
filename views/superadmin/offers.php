<?php
superAdminLayoutStart('Catalogue global','offers');
$types=['data'=>'Data','voix'=>'Voix','unites'=>'Unités','mixte'=>'Mixte'];
?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Référentiel central</div><h1>Catalogue global des offres</h1><p>Créez et gérez les offres de référence. Les Boss règlent ensuite leur prix de vente et leur disponibilité par réseau.</p></div></header>
    <div class="platform-kpis">
        <article><span>Offres globales</span><strong><?=$stats['total']?></strong><small>Références disponibles</small></article>
        <article><span>Offres actives</span><strong><?=$stats['active']?></strong><small>Proposées aux Boss</small></article>
        <article><span>Offres activées par Boss</span><strong><?=number_format($stats['enabled_pairs'],0,',',' ')?></strong><small>Configurations de réseau actives</small></article>
    </div>
    <details class="platform-panel platform-create-offer">
        <summary><span class="material-symbols-outlined">add_circle</span>Ajouter une offre au catalogue global</summary>
        <form method="post" class="platform-form-grid"><?=csrf_field()?><input type="hidden" name="action" value="create">
            <label>Nom<input name="name" maxlength="150" required placeholder="Pass Data 1 Go - 24h"></label>
            <label>Opérateur<input name="operator" maxlength="50" required placeholder="MTN"></label>
            <label>Type<select name="type"><?php foreach($types as $key=>$label): ?><option value="<?=e($key)?>"><?=e($label)?></option><?php endforeach; ?></select></label>
            <label>Prix opérateur (FCFA)<input type="number" min="0" step="1" name="operator_price" required></label>
            <label>Ordre global<input type="number" min="0" step="1" name="sort_order" value="0" required></label>
            <label class="platform-form-wide">Description<input name="description" maxlength="255" placeholder="Volume et durée de validité"></label>
            <button type="submit" class="platform-primary-action">Créer l’offre globale</button>
        </form>
    </details>
    <form method="get" class="platform-filters">
        <input type="search" name="q" value="<?=e($search)?>" placeholder="Rechercher une offre ou un opérateur">
        <select name="operator"><option value="">Tous les opérateurs</option><?php foreach($operators as $operator): ?><option value="<?=e($operator)?>" <?=$operatorFilter===$operator?'selected':''?>><?=e($operator)?></option><?php endforeach; ?></select>
        <select name="type"><option value="all">Tous les types</option><?php foreach($types as $key=>$label): ?><option value="<?=e($key)?>" <?=$typeFilter===$key?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select>
        <select name="status"><option value="all">Tous les statuts</option><option value="active" <?=$statusFilter==='active'?'selected':''?>>Actives</option><option value="inactive" <?=$statusFilter==='inactive'?'selected':''?>>Inactives</option></select>
        <button type="submit" class="platform-primary-action">Filtrer</button>
    </form>
    <div class="platform-panel">
        <div class="table-wrap"><table class="platform-table platform-offers-table">
            <thead><tr><th>Offre globale</th><th>Opérateur</th><th>Type</th><th>Prix opérateur</th><th>Boss activés</th><th>Transactions réussies</th><th>État global</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if(!$filtered): ?><tr><td colspan="8" class="empty-state">Aucune offre ne correspond à ces filtres.</td></tr>
            <?php else: foreach($filtered as $offer): ?>
                <tr><td><strong><?=e($offer['name'])?></strong><small><?=e($offer['description']??'—')?></small></td><td><?=e($offer['operator'])?></td><td><?=e($types[$offer['type']]??$offer['type'])?></td><td><?=formatMoney($offer['operator_price'])?></td><td><?=number_format((int)$offer['active_bosses'],0,',',' ')?></td><td><?=number_format((int)$offer['sales'],0,',',' ' )?><small><?=formatMoney($offer['volume'])?></small></td><td><span class="platform-status <?=$offer['is_active']?'active':'inactive'?>"><?=$offer['is_active']?'Active':'Inactive'?></span></td><td>
                    <details class="platform-inline-edit"><summary>Modifier</summary><form method="post" class="platform-subscription-form"><?=csrf_field()?><input type="hidden" name="action" value="update"><input type="hidden" name="offer_id" value="<?=(int)$offer['id']?>"><label>Nom<input name="name" maxlength="150" value="<?=e($offer['name'])?>" required></label><label>Description<input name="description" maxlength="255" value="<?=e($offer['description']??'')?>"></label><label>Opérateur<input name="operator" maxlength="50" value="<?=e($offer['operator'])?>" required></label><label>Type<select name="type"><?php foreach($types as $key=>$label): ?><option value="<?=e($key)?>" <?=$offer['type']===$key?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></label><label>Prix opérateur<input type="number" min="0" name="operator_price" value="<?=(int)$offer['operator_price']?>" required></label><label>Ordre<input type="number" min="0" name="sort_order" value="<?=(int)$offer['sort_order']?>" required></label><button type="submit">Enregistrer</button></form></details>
                    <form method="post" class="platform-inline-form"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="offer_id" value="<?=(int)$offer['id']?>"><button type="submit" class="platform-action <?=$offer['is_active']?'danger':''?>"><?=$offer['is_active']?'Désactiver':'Activer'?></button></form>
                </td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
        <footer class="platform-table-footer"><?=count($filtered)?> offre(s) affichée(s).</footer>
    </div>
</section>
<?php superAdminLayoutEnd(); ?>
