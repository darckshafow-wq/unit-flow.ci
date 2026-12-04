<?php partenaireLayoutStart('Notifications', 'notifications', '/partenaire/index.php'); ?>

<?php
$unread = 0;
foreach ($items as $it) {
    if (empty($it['read'])) $unread++;
}
?>

<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px">
    <span style="font-size:13.5px;font-weight:700;color:var(--p-text-secondary)">
        <?= $unread > 0 ? $unread . ' non lue(s)' : 'Toutes vos notifications sont lues' ?>
    </span>
    <?php if ($unread > 0): ?>
        <form method="post" action="/partenaire/notifications.php">
            <?= csrf_field() ?>
            <button type="submit" name="mark_all_read" value="1" class="p-btn p-btn-secondary p-btn-sm">
                <span class="material-symbols-outlined" style="font-size:18px">done_all</span>
                Tout marquer lu
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (!$items): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">notifications_none</span>
        <strong>Aucune notification</strong>
        <span>Vous recevrez ici les alertes de plafond, validations de caisse et commissions payées.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($items as $item):
            $type = (string)($item['type'] ?? 'info');
            $iconClass = match ($type) {
                'success' => 'green',
                'warning' => 'amber',
                'danger' => 'red',
                default => '',
            };
        ?>
            <a href="<?= e($item['link'] ?? '#') ?>"
               class="p-card"
               style="margin-bottom:0;display:flex;align-items:flex-start;gap:12px;<?= empty($item['read']) ? 'border-left:4px solid var(--p-accent)' : 'opacity:0.85' ?>">
                <span class="p-kpi-icon <?= e($iconClass) ?>" style="width:42px;height:42px;border-radius:12px">
                    <span class="material-symbols-outlined"><?= e($item['icon'] ?? 'notifications') ?></span>
                </span>
                <div style="min-width:0;flex:1">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                        <strong style="font-size:14.5px;color:var(--p-primary)"><?= e($item['title']) ?></strong>
                        <?php if (empty($item['read'])): ?>
                            <span style="width:8px;height:8px;border-radius:50%;background:var(--p-accent);flex-shrink:0"></span>
                        <?php endif; ?>
                    </div>
                    <p style="margin:4px 0 6px;font-size:13px;color:var(--p-text-secondary);line-height:1.4">
                        <?= e($item['message']) ?>
                    </p>
                    <small style="font-size:11.5px;color:var(--p-text-muted)"><?= formatDate($item['time']) ?></small>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
