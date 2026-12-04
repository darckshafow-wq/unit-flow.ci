<?php
bossLayoutStart('Centre de notifications', 'notifications');
$unread = 0;
foreach ($items as $it) {
    if (empty($it['read'])) $unread++;
}
?>

<div class="partner-page-header">
    <div>
        <h1>Alertes &amp; Notifications</h1>
        <p><?= $unread > 0 ? $unread . ' alerte(s) non lue(s) nécessitant votre attention' : 'Toutes vos alertes sont à jour' ?></p>
    </div>
    <?php if ($unread > 0): ?>
        <form method="post">
            <?= csrf_field() ?>
            <button type="submit" name="mark_all_read" value="1" class="btn btn-primary">
                <span class="material-symbols-outlined">done_all</span>
                Tout marquer comme lu
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (!$items): ?>
    <div class="dashboard-panel boss-empty-state">
        <span class="material-symbols-outlined">notifications_off</span>
        <h3>Aucune alerte active</h3>
        <p>Votre Compte Général, vos plafonds et vos caisses sont tous à l’équilibre.</p>
    </div>
<?php else: ?>
    <div class="boss-notif-list">
        <?php foreach ($items as $item):
            $type = (string)($item['type'] ?? 'info');
            $iconBg = $type === 'danger' ? '#fee2e2' : ($type === 'warning' ? '#fef3c7' : '#dcfce7');
            $iconColor = $type === 'danger' ? '#dc2626' : ($type === 'warning' ? '#b45309' : '#16a34a');
        ?>
            <a href="<?= e($item['link'] ?? '#') ?>" class="boss-notif-card<?= empty($item['read']) ? ' unread' : '' ?>">
                <span class="metric-icon" style="background:<?= $iconBg ?>;color:<?= $iconColor ?>;flex-shrink:0">
                    <span class="material-symbols-outlined"><?= e($item['icon'] ?? 'notifications') ?></span>
                </span>
                <div style="flex:1;min-width:0">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
                        <strong style="color:#022448;font-size:15px"><?= e($item['title']) ?></strong>
                        <small style="color:#64748b;white-space:nowrap"><?= formatDate($item['time']) ?></small>
                    </div>
                    <p style="margin:5px 0 0;color:#475569;font-size:13.5px"><?= e($item['message']) ?></p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php bossLayoutEnd(); ?>
