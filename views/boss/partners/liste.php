<?php bossLayoutStart('Gestion des partenaires', 'partners');
$total = count($partners);
$active = 0;
$suspended = 0;
$disabled = 0;
foreach ($partners as $partner) {
    $pStatus = (string)($partner['partner_status'] ?? ((int)$partner['is_active'] === 1 ? 'active' : 'suspended'));
    if ((int)$partner['is_active'] === 1 && $pStatus === 'active') {
        $active++;
    } elseif ($pStatus === 'disabled') {
        $disabled++;
    } else {
        $suspended++;
    }
}
?>
<div class="partner-page-header">
    <div>
        <h1>Gestion des partenaires</h1>
        <p>Liste complète de tous les points de vente et partenaires enregistrés</p>
    </div>
    <?php if (!empty($subscriptionUsage['partners_reached'])): ?>
        <button type="button"
                class="partner-primary-action"
                data-open-plan-modal
                data-modal-reason="Limite de <?= (int)$subscriptionUsage['partners_limit'] ?> partenaire(s) atteinte sur votre plan actuel. Passez à un plan supérieur pour en ajouter davantage.">
            <span class="material-symbols-outlined">workspace_premium</span>
            <span>Upgrader pour ajouter</span>
        </button>
    <?php else: ?>
        <a class="partner-primary-action" href="/boss/partenaires/ajouter.php">
            <span class="material-symbols-outlined">add</span>
            <span>Ajouter un partenaire</span>
        </a>
    <?php endif; ?>
</div>

<section class="partner-kpis">
    <article><div><p>Total partenaires</p><h3><?= $total ?></h3></div><span class="partner-kpi-icon">groups</span></article>
    <article><div><p>Actifs</p><h3><?= $active ?></h3></div><span class="partner-kpi-icon success">check_circle</span></article>
    <article><div><p>Suspendus (temp.)</p><h3><?= $suspended ?></h3></div><span class="partner-kpi-icon pending">schedule</span></article>
    <article><div><p>Désactivés (déf.)</p><h3><?= $disabled ?></h3></div><span class="partner-kpi-icon suspended">block</span></article>
</section>

<form class="partner-toolbar" method="get">
    <label class="partner-search">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher par nom, téléphone, email...">
    </label>
    <button class="partner-filter-button" type="submit">Rechercher</button>
</form>

<section class="partner-table-card">
    <?php if (!$partners): ?>
        <p class="empty-state">Aucun partenaire trouvé.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="partner-table">
            <thead>
                <tr>
                    <th>ID / Logo</th>
                    <th>Nom &amp; responsable</th>
                    <th>Téléphone</th>
                    <th>Type</th>
                    <th>Plafond actuel / Max</th>
                    <th>Solde / À reverser</th>
                    <th>Statut</th>
                    <th class="align-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($partners as $index => $partner):
                $limit = (int)($partner['daily_limit'] ?? 50000);
                $used = (int)($partner['used_today'] ?? 0);
                $percent = $limit > 0 ? min(100, round($used * 100 / $limit)) : 0;
                $initials = strtoupper(substr(trim((string)$partner['name']), 0, 1));
                $partnerVolume = (int)$partner['transaction_volume'];
                $pStatus = (string)($partner['partner_status'] ?? ((int)$partner['is_active'] === 1 ? 'active' : 'suspended'));
                $isActive = (int)$partner['is_active'] === 1 && $pStatus === 'active';
                $status = $isActive ? 'Actif' : ($pStatus === 'disabled' ? 'Désactivé' : 'Suspendu');
            ?>
                <tr>
                    <td>
                        <div class="partner-id"><span class="partner-avatar"><?= e($initials) ?></span><span>#PRT-<?= str_pad((string)(int)$partner['id'], 3, '0', STR_PAD_LEFT) ?></span></div>
                    </td>
                    <td><strong><?= e($partner['name']) ?></strong><small><?= e($partner['email']) ?></small></td>
                    <td><strong><?= e($partner['phone'] ?? '-') ?></strong><small><?= e($partner['email']) ?></small></td>
                    <td><span class="partner-type">Partenaire</span></td>
                    <td>
                        <strong><?= number_format($used, 0, ',', ' ') ?> / <?= number_format($limit, 0, ',', ' ') ?> XOF</strong>
                        <div class="partner-progress"><span style="width: <?= $percent ?>%"></span></div>
                    </td>
                    <td><strong><?= number_format($partnerVolume, 0, ',', ' ') ?> XOF</strong></td>
                    <td><span class="partner-status <?= $isActive ? 'active' : 'suspended' ?>"><i></i><?= e($status) ?></span></td>
                    <td>
                        <div class="partner-actions">
                            <a class="partner-action" href="/boss/partenaires/detail.php?id=<?= (int)$partner['id'] ?>" title="Voir détail"><span class="material-symbols-outlined">visibility</span></a>
                            <a class="partner-action" href="/boss/partenaires/detail.php?id=<?= (int)$partner['id'] ?>" title="Modifier"><span class="material-symbols-outlined">edit</span></a>
                            <?php if ($pStatus !== 'disabled'): ?>
                                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$partner['id'] ?>"><input type="hidden" name="status_action" value="<?= $isActive ? 'suspended' : 'active' ?>"><button class="partner-action" type="submit" title="<?= $isActive ? 'Suspendre temporairement' : 'Activer' ?>"><span class="material-symbols-outlined"><?= $isActive ? 'pause_circle' : 'check_circle' ?></span></button></form>
                                <form method="post" onsubmit="return confirm('Désactiver définitivement ce partenaire ? Cette action est irréversible.');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$partner['id'] ?>"><input type="hidden" name="status_action" value="disabled"><button class="partner-action danger" type="submit" title="Désactiver définitivement"><span class="material-symbols-outlined">block</span></button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php bossLayoutEnd(); ?>
