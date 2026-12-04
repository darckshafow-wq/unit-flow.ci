<?php superAdminLayoutStart('Statistiques globales','statistics'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Supervision plateforme</div><h1>Statistiques globales</h1><p>Volumes et activité consolidés sur les espaces de tous les Boss.</p></div></header>
    <div class="platform-kpis">
        <article><span>Transactions</span><strong><?=number_format($stats['transactions'],0,',',' ')?></strong><small>Tous statuts</small></article>
        <article><span>Taux de réussite</span><strong><?=number_format($stats['success_rate'],1,',',' ' )?>%</strong><small><?=number_format($stats['success'],0,',',' ' )?> réussies</small></article>
        <article><span>Volume réussi</span><strong><?=formatMoney($stats['volume'])?></strong><small>Montants des transactions réussies</small></article>
        <article><span>Comptes Boss</span><strong><?=number_format($stats['bosses'],0,',',' ')?></strong><small>Réseaux SaaS</small></article>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Activité quotidienne (30 jours)</h2><p>Jours sans transaction non affichés.</p></div></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Date</th><th>Transactions</th><th>Réussies</th><th>Volume réussi</th></tr></thead><tbody>
            <?php if(!$daily): ?><tr><td colspan="4" class="empty-state">Aucune transaction sur cette période.</td></tr><?php else: foreach($daily as $day): ?>
                <tr><td><?=e($day['day'])?></td><td><?=number_format((int)$day['transactions'],0,',',' ')?></td><td><?=number_format((int)$day['successful'],0,',',' ')?></td><td><?=formatMoney($day['volume'])?></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Répartition par opérateur</h2><p>Montants des ventes réussies.</p></div></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Opérateur</th><th>Transactions</th><th>Réussies</th><th>Volume réussi</th></tr></thead><tbody>
            <?php if(!$operators): ?><tr><td colspan="4" class="empty-state">Aucune donnée d’opérateur.</td></tr><?php else: foreach($operators as $operator): ?>
                <tr><td><strong><?=e($operator['operator'])?></strong></td><td><?=number_format((int)$operator['transactions'],0,',',' ')?></td><td><?=number_format((int)$operator['successful'],0,',',' ')?></td><td><?=formatMoney($operator['volume'])?></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Classement des Boss</h2><p>Classé par volume de transactions réussies.</p></div></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Boss</th><th>Transactions</th><th>Volume réussi</th></tr></thead><tbody>
            <?php if(!$bosses): ?><tr><td colspan="3" class="empty-state">Aucun compte Boss.</td></tr><?php else: foreach($bosses as $bossRow): ?>
                <tr><td><a class="platform-boss-link" href="/superadmin/boss/detail.php?id=<?=(int)$bossRow['id']?>"><strong><?=e($bossRow['name'])?></strong></a></td><td><?=number_format((int)$bossRow['transactions'],0,',',' ')?></td><td><?=formatMoney($bossRow['volume'])?></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
</section>
<?php superAdminLayoutEnd(); ?>
