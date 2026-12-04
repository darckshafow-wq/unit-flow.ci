<?php superAdminLayoutStart('Journal d’activité','logs'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Sécurité & traçabilité</div><h1>Journal d’activité</h1><p>Dernières entrées actuellement enregistrées par l’application.</p></div></header>
    <div class="platform-panel"><div class="table-wrap"><table class="platform-table">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Description</th><th>Adresse IP</th></tr></thead><tbody>
        <?php if(!$logs): ?><tr><td colspan="5" class="empty-state">Aucune entrée enregistrée dans le journal.</td></tr><?php else: foreach($logs as $log): ?>
            <tr><td><?=e(formatDate($log['created_at']))?></td><td><?=e($log['user_name']??'Système')?><?=!empty($log['user_role'])?' · '.e($log['user_role']):''?></td><td><strong><?=e($log['action'])?></strong></td><td><?=e($log['description']??'—')?></td><td><?=e($log['ip_address']??'—')?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div><footer class="platform-table-footer">Affichage limité aux 200 entrées les plus récentes.</footer></div>
</section>
<?php superAdminLayoutEnd(); ?>
