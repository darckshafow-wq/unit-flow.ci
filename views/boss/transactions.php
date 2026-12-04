<?php bossLayoutStart('Transactions', 'transactions'); ?>

<div class="transaction-page-header">
    <div>
        <h1>Gestion des transactions</h1>
        <p>Suivi en temps réel de l’ensemble des flux financiers et reventes</p>
    </div>
    <div class="transaction-header-actions">
        <button class="transaction-filter-button" type="button" onclick="document.getElementById('transaction-filters').scrollIntoView({behavior:'smooth'})">
            <span class="material-symbols-outlined">filter_list</span> Filtres avancés
        </button>
        <?php if (!empty($subscriptionAccess['subscription']['features']['export_csv'])): ?><a class="transaction-export-button" href="?<?= e(http_build_query(array_merge($_GET, ['export'=>'csv']))) ?>"><span class="material-symbols-outlined">download</span> Exporter CSV</a><?php endif; ?>
    </div>
</div>

<section class="transaction-kpis">
    <article>
        <div class="transaction-kpi-head"><span>Volume total traité</span><span class="transaction-kpi-icon"><span class="material-symbols-outlined">trending_up</span></span></div>
        <strong><?= number_format((int)$kpi['volume'], 0, ',', ' ') ?> <small>XOF</small></strong>
        <p class="transaction-kpi-positive">Flux enregistrés sur la plateforme</p>
    </article>
    <article>
        <div class="transaction-kpi-head"><span>Transactions réussies</span><span class="transaction-kpi-icon success"><span class="material-symbols-outlined">verified</span></span></div>
        <strong><?= number_format((float)$kpi['success_rate'], 1, ',', '.') ?>% <small><?= (int)$kpi['success_count'] ?> succès</small></strong>
        <p>Taux de conversion global</p>
    </article>
    <article>
        <div class="transaction-kpi-head"><span>En attente</span><span class="transaction-kpi-icon pending"><span class="material-symbols-outlined">hourglass_top</span></span></div>
        <strong><?= (int)$kpi['pending_count'] ?> <small>En cours</small></strong>
        <p>Transactions à vérifier</p>
    </article>
    <article>
        <div class="transaction-kpi-head"><span>Litiges / échecs</span><span class="transaction-kpi-icon danger"><span class="material-symbols-outlined">warning</span></span></div>
        <strong class="danger"><?= (int)$kpi['failed_count'] ?> <small>À traiter</small></strong>
        <p>Intervention manuelle nécessaire</p>
    </article>
</section>

<form id="transaction-filters" class="transaction-toolbar" method="get">
    <label class="transaction-search">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="phone" value="<?= e($phone) ?>" placeholder="Rechercher par ID, numéro, partenaire...">
    </label>
    <label class="transaction-select"><span class="material-symbols-outlined">calendar_today</span><input type="date" name="from" value="<?= e($from) ?>"><input type="date" name="to" value="<?= e($to) ?>"></label>
    <label class="transaction-select"><span>Statut:</span><select name="status"><option value="">Tous</option><?php foreach(['pending'=>'En cours','awaiting_agency'=>'Choix agence','success'=>'Succès','failed'=>'Échoué','failed_after_payment'=>'Échoué après paiement','refunded'=>'Remboursé','cancelled'=>'Annulé'] as $s=>$sLabel): ?><option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($sLabel) ?></option><?php endforeach; ?></select></label>
    <label class="transaction-select"><span>Opérateur:</span><select name="operator"><option value="">Tous</option><?php foreach(['MTN','Orange','Moov'] as $o): ?><option value="<?= e($o) ?>"<?= $operator === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
    <label class="transaction-select"><span>Partenaire:</span><select name="partner"><option value="">Tous</option><?php foreach($partners as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (string)$partner === (string)$p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></label>
    <button class="transaction-submit" type="submit">Appliquer</button>
</form>

<section class="transaction-table-card">
    <?php if (!$rows): ?>
        <p class="empty-state">Aucune transaction correspondant aux filtres.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="transaction-table">
            <thead><tr><th>ID Transaction</th><th>Date / Heure</th><th>Partenaire</th><th>Type / Offre</th><th>Bénéficiaire</th><th class="align-right">Montant brut</th><th class="align-right">Commission</th><th class="align-center">Statut</th><th class="align-center">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row):
                $commission = (int)($row['commission_fixed_amount'] ?? 0);
                $commission += (int)round(((int)$row['amount'] * (float)($row['commission_rate'] ?? 0)) / 100);
                $status = (string)$row['status'];
                $statusLabel = match ($status) {
                    'success' => 'Succès',
                    'failed' => 'Échoué',
                    'pending' => 'En cours',
                    'awaiting_agency' => 'Choix agence',
                    'failed_after_payment' => 'Échoué après paiement',
                    'refunded' => 'Remboursé',
                    default => 'Annulé',
                };
            ?>
                <tr>
                    <td><strong class="transaction-id"><?= e($row['reference']) ?></strong></td>
                    <td><?= formatDate($row['created_at']) ?></td>
                    <td><strong><?= e(($row['operator_response'] ?? '') === 'BOSS_DIRECT' ? 'Agence (Direct)' : ($row['partner_name'] ?? '-')) ?></strong></td>
                    <td><strong><?= e($row['offer_name'] ?? '-') ?></strong><small><?= e($row['operator'] ?? '-') ?></small></td>
                    <td class="phone-cell"><?= e($row['client_phone']) ?></td>
                    <td class="align-right"><strong><?= number_format((int)$row['amount'], 0, ',', ' ') ?> XOF</strong></td>
                    <td class="align-right <?= $status === 'success' ? 'commission-positive' : 'commission-zero' ?>"><?= $status === 'success' ? '+' : '' ?><?= number_format($commission, 0, ',', ' ') ?> XOF</td>
                    <td class="align-center"><span class="transaction-status status-<?= e($status) ?>"><i></i><?= e($statusLabel) ?></span></td>
                    <td class="align-center"><div class="transaction-actions"><a class="transaction-action" href="/boss/transaction-detail.php?id=<?= (int)$row['id'] ?>" title="Voir détail transaction"><span class="material-symbols-outlined">visibility</span></a><?php if (!empty($row['partner_id']) && (int)$row['partner_id'] !== (int)($row['boss_id'] ?? 0)): ?><a class="transaction-action" href="/boss/partenaires/detail.php?id=<?= (int)$row['partner_id'] ?>" title="Fiche partenaire"><span class="material-symbols-outlined">person</span></a><?php endif; ?></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<div class="transaction-pagination">
    <p>Affichage de <strong>1–<?= count($rows) ?></strong> sur <strong><?= count($rows) ?></strong> transactions</p>
    <div><button disabled>Précédent</button><button class="active">1</button><button disabled>Suivant</button></div>
</div>

<?php bossLayoutEnd(); ?>
