<?php bossLayoutStart('Caisse', 'cash');
$totalCollected = 0;
$pendingAmount = 0;
$pendingCount = 0;
$validatedCount = 0;
$discrepancyAmount = 0;
$discrepancyCount = 0;
$totalCount = count($rows);
foreach ($rows as $row) {
    $gross = (int)$row['total_amount'];
    $collected = (int)$row['amount_collected'];
    $difference = $gross - $collected;
    if ($row['status'] === 'validated') {
        $totalCollected += $gross;
        $validatedCount++;
    } else {
        $pendingAmount += $collected;
        $pendingCount++;
    }
    if ($difference !== 0) {
        $discrepancyAmount += abs($difference);
        $discrepancyCount++;
    }
}
?>

<div class="cash-page-header">
    <div>
        <h1>Gestion de la caisse &amp; réconciliation</h1>
        <p>Suivi des flux d'espèces, dépôts et validation des réconciliations partenaires</p>
    </div>
    <div class="cash-header-actions">
        <?php if (!empty($subscriptionAccess['subscription']['features']['export_csv'])): ?><a class="cash-secondary-action" href="?export=csv"><span class="material-symbols-outlined">download</span>Exporter le rapport</a><?php endif; ?>
        <?php if (($subscriptionAccess['subscription']['features']['cash_management']??'')==='advanced'): ?><form method="post" data-confirm="Valider toutes les caisses conformes sans écart ?"><?= csrf_field() ?><button class="cash-primary-action" name="validate_all" value="1" type="submit"><span class="material-symbols-outlined">done_all</span>Valider les caisses conformes</button></form><?php endif; ?>
    </div>
</div>

<section class="cash-kpis">
    <article><div class="cash-kpi-head"><span>Total encaissé</span><span class="cash-kpi-icon"><span class="material-symbols-outlined">payments</span></span></div><strong><?= number_format($totalCollected, 0, ',', ' ') ?> <small>XOF</small></strong><p class="positive">Caisses validées</p></article>
    <article><div class="cash-kpi-head"><span>En attente reversement</span><span class="cash-kpi-icon blue"><span class="material-symbols-outlined">schedule</span></span></div><strong><?= number_format($pendingAmount, 0, ',', ' ') ?> <small>XOF</small></strong><p><?= $pendingCount ?> caisses en attente</p></article>
    <article><div class="cash-kpi-head"><span>Écarts / litiges</span><span class="cash-kpi-icon danger"><span class="material-symbols-outlined">error</span></span></div><strong class="danger"><?= number_format($discrepancyAmount, 0, ',', ' ') ?> <small>XOF</small></strong><p class="danger"><?= $discrepancyCount ?> signalé(s)</p></article>
    <article><div class="cash-kpi-head"><span>Caisses validées</span><span class="cash-kpi-icon neutral"><span class="material-symbols-outlined">task_alt</span></span></div><strong><?= $validatedCount ?> <small>/ <?= $totalCount ?></small></strong><div class="cash-kpi-progress"><i style="width:<?= $totalCount > 0 ? round($validatedCount*100/$totalCount) : 0 ?>%"></i></div></article>
</section>

<section class="cash-layout">
    <div class="cash-main">
        <div class="cash-toolbar">
            <label class="cash-search"><span class="material-symbols-outlined">search</span><input id="cashSearch" type="search" placeholder="Rechercher par partenaire..." oninput="filterCash()"></label>
            <select id="cashStatus" onchange="filterCash()"><option value="all">Statut : Tous</option><option value="validated">Validé</option><option value="open">En attente</option><option value="closed">En retard</option></select>
        </div>

        <div class="cash-table-card">
            <?php if (!$rows): ?>
                <p class="empty-state">Aucune caisse enregistrée.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table class="cash-table">
                    <thead><tr><th>Partenaire &amp; ID</th><th>Période</th><th>Montant encaissé</th><th>Écart constaté</th><th>Statut</th><th class="align-right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row):
                        $gross=(int)$row['total_amount']; $collected=(int)$row['amount_collected']; $difference=$gross-$collected;
                        $status=(string)$row['status'];
                        $statusLabel=$status==='validated'?'Validé':($status==='closed'?'En retard':'En attente');
                    ?>
                        <tr data-search="<?= e(strtolower($row['partner_name'].' PRT-'.$row['partner_id'])) ?>" data-status="<?= e($status) ?>">
                            <td><strong><?= e($row['partner_name']) ?></strong><small>ID: PRT-<?= str_pad((string)(int)$row['partner_id'],4,'0',STR_PAD_LEFT) ?><?= !empty($row['notes']) ? ' · ' . e($row['notes']) : '' ?></small></td>
                            <td><strong><?= formatDate($row['period_start']) ?></strong><small>jusqu'au <?= formatDate($row['period_end']) ?></small></td>
                            <td><strong><?= number_format($gross,0,',',' ') ?> XOF</strong></td>
                            <td class="<?= $difference!==0?'cash-discrepancy':'' ?>"><?= $difference>0?'-':($difference<0?'+' :'') ?><?= number_format(abs($difference),0,',',' ') ?> XOF</td>
                            <td><span class="cash-status <?= $status ?>"><i></i><?= e($statusLabel) ?></span></td>
                            <td>
                                <?php if ($status !== 'validated'): ?>
                                <form method="post" class="cash-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input name="notes" placeholder="Note"><button class="cash-validate" type="submit" title="Valider"><span class="material-symbols-outlined">check</span></button><button class="cash-late" name="late" value="1" type="submit" title="Marquer en retard"><span class="material-symbols-outlined">schedule</span></button></form>
                                <?php else: ?>
                                <div class="cash-validated"><span class="material-symbols-outlined">check_circle</span><?= formatDate($row['validated_at']) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="cash-table-footer"><span>Affichage de 1 à <?= count($rows) ?> sur <?= count($rows) ?> caisses</span></div>
            <?php endif; ?>
        </div>
    </div>

    <aside class="cash-sidebar">
        <article class="cash-alert-card">
            <div class="cash-alert-head"><h2><span class="material-symbols-outlined">warning</span>Alertes de réconciliation</h2><span><?= $discrepancyCount ?> actifs</span></div>
            <p>Les caisses présentant des écarts ou retards nécessitent une action du superviseur.</p>
            <?php $alertCount=0; foreach ($rows as $row):
                $difference=(int)$row['total_amount']-(int)$row['amount_collected'];
                if ($difference!==0 || $row['status']==='closed'):
                    $alertCount++;
            ?>
                <div class="cash-alert-item"><div><strong><?= e($row['partner_name']) ?></strong><span><?= $difference!==0 ? number_format(abs($difference),0,',',' ').' XOF' : 'RETARD' ?></span></div><p><?= $difference!==0?'Divergence entre les montants déclarés et enregistrés.':'Le reversement a été marqué en retard.' ?></p><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="cash-alert-action" type="submit" name="late" value="1">Ouvrir le litige</button></form></div>
            <?php endif; endforeach; if ($alertCount===0): ?><p class="empty-state">Aucune alerte active.</p><?php endif; ?>
        </article>
    </aside>
</section>

<script>
function filterCash() {
    const search = document.getElementById('cashSearch').value.toLowerCase();
    const status = document.getElementById('cashStatus').value;
    document.querySelectorAll('.cash-table tbody tr').forEach(row => {
        row.style.display = row.dataset.search.includes(search) && (status==='all'||row.dataset.status===status) ? '' : 'none';
    });
}
</script>
<?php bossLayoutEnd(); ?>
