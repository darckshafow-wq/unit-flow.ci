<?php superAdminLayoutStart('Vue globale','dashboard'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Console propriétaire</div><h1>Vue globale de la plateforme</h1><p>Suivi des Boss, du catalogue et de l’activité de tous les espaces SaaS.</p></div></header>
    <div class="platform-kpis">
        <article><span>Boss inscrits</span><strong><?=$stats['bosses']?></strong><small><?=$stats['active_bosses']?> comptes actifs</small></article>
        <article><span>Catalogue global</span><strong><?=$stats['active_offers']?> / <?=$stats['offers']?></strong><small>Offres actives sur la plateforme</small></article>
        <article><span>Transactions</span><strong><?=number_format($stats['transactions'],0,',',' ')?></strong><small>Tous les espaces Boss</small></article>
        <article><span>Volume réussi</span><strong><?=formatMoney($stats['volume'])?></strong><small>Total plateforme</small></article>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Transactions récentes</h2><p>Activité tous Boss confondus.</p></div><a href="/superadmin/transactions.php">Toutes les transactions →</a></header>
        <div class="table-wrap"><table class="platform-table"><thead><tr><th>Référence</th><th>Boss</th><th>Partenaire</th><th>Offre</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead><tbody>
        <?php if(!$recent): ?><tr><td colspan="7" class="empty-state">Aucune transaction enregistrée.</td></tr>
        <?php else: foreach($recent as $row): ?><tr><td><strong><?=e($row['reference'])?></strong></td><td><?=e($row['boss_name'])?></td><td><?=e($row['partner_name']??'—')?></td><td><?=e($row['offer_name']??'—')?></td><td><?=formatMoney($row['amount'])?></td><td><span class="platform-status <?=e($row['status'])?>"><?=e($row['status'])?></span></td><td><?=e(formatDate($row['created_at']))?></td></tr><?php endforeach; endif; ?>
        </tbody></table></div>
    </div>
</section>
<?php superAdminLayoutEnd(); ?>
