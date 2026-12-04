<?php bossLayoutStart('Plafonds', 'ceilings');
$globalDaily = 0;
$globalUsed = 0;
$critical = 0;
$partnerDistributionData = [];
foreach ($rows as $row) {
    $globalDaily += (int)$row['daily_limit'];
    $globalUsed += (int)$row['used_today'];
    $percent = (int)$row['daily_limit'] > 0 ? round((int)$row['used_today'] * 100 / (int)$row['daily_limit']) : 0;
    if ($percent >= 90) $critical++;
    if (!isset($row['is_active']) || (int)$row['is_active'] === 1) {
        $partnerDistributionData[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'clients_count' => (int)($row['clients_count'] ?? 0),
        ];
    }
}
$globalPercent = $globalDaily > 0 ? round($globalUsed * 100 / $globalDaily) : 0;
?>

<div class="ceiling-page-header">
    <div>
        <h1>Gestion des plafonds &amp; limites</h1>
        <p>Surveillance, configuration individuelle et répartition dynamique en fonction des partenaires et clients associés</p>
    </div>
    <div class="ceiling-header-actions">
        <?php if (($subscriptionAccess['subscription']['features']['ceilings'] ?? '') === 'advanced'): ?>
            <a class="ceiling-secondary-action" href="?reset=1"><span class="material-symbols-outlined">restart_alt</span>Réinitialiser</a>
        <?php endif; ?>
        <a class="ceiling-primary-action" href="#ceiling-table"><span class="material-symbols-outlined">tune</span>Ajuster les plafonds</a>
    </div>
</div>

<section class="float-allocation-summary">
    <div><span>Solde Compte Général</span><strong><?= formatMoney($accountSummary['balance']) ?></strong></div>
    <div><span>Total plafonds journaliers attribués</span><strong><?= formatMoney($accountSummary['daily_allocated']) ?></strong></div>
    <div class="<?= ((int)$accountSummary['available_to_allocate'] < 0) ? 'is-overallocated' : '' ?>"><span>Reste disponible à allouer</span><strong><?= formatMoney($accountSummary['available_to_allocate']) ?></strong></div>
    <a href="/boss/compte-general.php">Recharger / voir les mouvements <span class="material-symbols-outlined">arrow_forward</span></a>
</section>

<?php if ((int)$accountSummary['available_to_allocate'] < 0): ?>
    <div class="boss-error-state" role="alert">
        <div class="boss-error-state-info">
            <span class="material-symbols-outlined">warning</span>
            <div>
                <h3>Plafonds cumulés supérieurs au solde</h3>
                <p>Le total des plafonds journaliers dépasse votre Compte Général de <?= formatMoney(abs((int)$accountSummary['available_to_allocate'])) ?>. Utilisez la répartition dynamique ci-dessous ou rechargez le compte.</p>
            </div>
        </div>
        <a href="/boss/compte-general.php" class="btn btn-primary btn-sm">Recharger</a>
    </div>
<?php endif; ?>

<section class="ceiling-kpis">
    <article>
        <div class="ceiling-kpi-head"><span>Plafond journalier global</span><span class="material-symbols-outlined">account_balance_wallet</span></div>
        <strong><?= number_format($globalDaily, 0, ',', ' ') ?> <small>XOF</small></strong>
        <p class="ceiling-positive">Capacité de vente, distincte du solde</p>
    </article>
    <article>
        <div class="ceiling-kpi-head"><span>Plafond utilisé</span><span class="material-symbols-outlined">analytics</span></div>
        <strong><?= number_format($globalUsed, 0, ',', ' ') ?> <small>XOF</small></strong>
        <div class="ceiling-kpi-progress"><span><?= $globalPercent ?>% du total</span><div><i style="width:<?= min(100, $globalPercent) ?>%"></i></div></div>
    </article>
    <article>
        <div class="ceiling-kpi-head"><span>Seuil critique</span><span class="material-symbols-outlined danger">warning</span></div>
        <strong class="ceiling-warning"><?= $critical ?> <small>partenaires</small></strong>
        <p class="ceiling-warning-label">&gt;90% consommation</p>
    </article>
    <article>
        <div class="ceiling-kpi-head"><span>Partenaires surveillés</span><span class="material-symbols-outlined">pending_actions</span></div>
        <strong><?= count($rows) ?> <small>dossiers</small></strong>
        <p>Capacité individuelle active</p>
    </article>
</section>

<?php if ($partnerDistributionData): ?>
<section class="ceiling-distribute-card">
    <div class="ceiling-distribute-head">
        <div>
            <h2>Répartition dynamique des plafonds</h2>
            <p>Distribuez automatiquement un budget journalier entre vos <?= count($partnerDistributionData) ?> partenaire(s) actif(s), de façon équitable ou pondérée selon leurs clients parrainés.</p>
        </div>
        <span class="material-symbols-outlined" style="color:#0058be;font-size:26px">auto_graph</span>
    </div>
    <form method="post"
          id="ceiling-distribute-form"
          class="ceiling-distribute-form"
          data-partners="<?= e(json_encode($partnerDistributionData)) ?>"
          data-confirm="Appliquer cette répartition dynamique sur tous vos partenaires actifs ?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="distribute">
        <label>
            Budget journalier à répartir (FCFA)
            <input type="number" name="budget" min="1" max="<?= max(1, (int)$accountSummary['balance']) ?>" value="<?= max(0, (int)$accountSummary['balance']) ?>" required>
        </label>
        <label>
            Mode de répartition
            <select name="mode">
                <option value="clients_weighted">Pondérée par clients associés</option>
                <option value="equal">Équitable (parts égales)</option>
            </select>
        </label>
        <label>
            Multiplicateur mensuel (× jour)
            <input type="number" name="monthly_multiplier" min="1" max="31" value="10" required>
        </label>
        <button type="submit" class="btn btn-primary" style="min-height:42px">Appliquer la répartition</button>
    </form>
    <div class="ceiling-preview-box">
        <strong>Aperçu en direct de la répartition :</strong>
        <div id="ceiling-preview-list" class="ceiling-preview-list"></div>
    </div>
</section>
<?php endif; ?>

<div class="ceiling-toolbar">
    <label class="ceiling-search"><span class="material-symbols-outlined">search</span><input id="ceilingSearch" type="search" placeholder="Rechercher par nom ou ID..." oninput="filterCeilings()"></label>
    <label class="ceiling-filter"><span>Statut:</span><select id="ceilingStatus" onchange="filterCeilings()"><option value="all">Tous</option><option value="normal">Normal</option><option value="warning">Proche du seuil</option><option value="critical">Critique</option></select></label>
</div>

<section id="ceiling-table" class="ceiling-table-card">
<?php if (!$rows): ?>
    <div class="boss-empty-state">
        <span class="material-symbols-outlined">account_balance_wallet</span>
        <h3>Aucun plafond configuré</h3>
        <p>Ajoutez un partenaire pour configurer et surveiller ses plafonds de vente.</p>
        <a href="/boss/partenaires/ajouter.php" class="btn btn-primary btn-sm">Ajouter un partenaire</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="ceiling-table">
            <thead><tr><th>Partenaire &amp; Clients</th><th>Plafond journalier / max</th><th>Consommation journalier</th><th>Plafond mensuel</th><th>Statut</th><th class="align-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row):
                $dp = (int)$row['daily_limit'] > 0 ? min(100, round((int)$row['used_today'] * 100 / (int)$row['daily_limit'])) : 0;
                $mp = (int)$row['monthly_limit'] > 0 ? min(100, round((int)$row['used_month'] * 100 / (int)$row['monthly_limit'])) : 0;
                $status = $dp >= 100 || $mp >= 100 ? 'critical' : ($dp >= 80 || $mp >= 80 ? 'warning' : 'normal');
                $statusLabel = $status === 'critical' ? 'Critique' : ($status === 'warning' ? 'Proche du seuil' : 'Normal');
            ?>
                <tr data-search="<?= e(strtolower($row['name'] . ' PRT-' . $row['id'])) ?>" data-status="<?= $status ?>">
                    <td>
                        <strong><?= e($row['name']) ?></strong>
                        <small>PRT-<?= str_pad((string)(int)$row['id'], 4, '0', STR_PAD_LEFT) ?> · <?= (int)($row['clients_count'] ?? 0) ?> client(s) associé(s)</small>
                    </td>
                    <td>
                        <div class="ceiling-limit-line"><strong><?= number_format((int)$row['used_today'], 0, ',', ' ') ?> XOF</strong><span><?= number_format((int)$row['daily_limit'], 0, ',', ' ') ?> XOF max</span></div>
                        <div class="ceiling-progress"><i class="<?= $status ?>" style="width:<?= $dp ?>%"></i></div>
                        <small class="ceiling-percent <?= $status ?>"><?= $dp ?>% utilisé</small>
                    </td>
                    <td><strong><?= number_format((int)$row['used_today'], 0, ',', ' ') ?> XOF</strong><small>Journalier</small></td>
                    <td>
                        <div class="ceiling-limit-line"><strong><?= number_format((int)$row['used_month'], 0, ',', ' ') ?> XOF</strong><span><?= number_format((int)$row['monthly_limit'], 0, ',', ' ') ?> XOF max</span></div>
                        <div class="ceiling-progress"><i class="<?= $mp >= 100 ? 'critical' : ($mp >= 80 ? 'warning' : 'normal') ?>" style="width:<?= $mp ?>%"></i></div>
                        <small><?= $mp ?>% utilisé</small>
                    </td>
                    <td><span class="ceiling-status <?= $status ?>"><i></i><?= $statusLabel ?></span></td>
                    <td>
                        <form method="post" class="ceiling-edit"><?= csrf_field() ?>
                            <input type="hidden" name="partner_id" value="<?= (int)$row['id'] ?>">
                            <input type="number" name="daily_limit" value="<?= (int)$row['daily_limit'] ?>" min="0" title="Plafond journalier">
                            <input type="number" name="monthly_limit" value="<?= (int)$row['monthly_limit'] ?>" min="0" title="Plafond mensuel">
                            <button class="ceiling-edit-action" type="submit" title="Modifier"><span class="material-symbols-outlined">edit</span></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<script>
function filterCeilings() {
    const search = document.getElementById('ceilingSearch').value.toLowerCase();
    const status = document.getElementById('ceilingStatus').value;
    document.querySelectorAll('.ceiling-table tbody tr').forEach(row => {
        const matchesSearch = row.dataset.search.includes(search);
        const matchesStatus = status === 'all' || row.dataset.status === status;
        row.style.display = matchesSearch && matchesStatus ? '' : 'none';
    });
}
</script>

<?php bossLayoutEnd(); ?>
