<?php bossLayoutStart('Clients réseau', 'clients'); ?>

<div class="partner-page-header">
    <div>
        <h1>Clients de votre réseau</h1>
        <p>Clients inscrits ou parrainés par vos partenaires via code promo et QR code</p>
    </div>
    <a class="partner-primary-action" href="/boss/commissions.php">
        <span class="material-symbols-outlined">qr_code_2</span>
        <span>Performance Codes Promo</span>
    </a>
</div>

<section class="summary-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <article class="summary-card">
        <div class="summary-card-head"><span>Total clients</span><span class="metric-icon">groups</span></div>
        <strong><?= (int)($kpis['total'] ?? 0) ?></strong>
        <div class="metric-muted">Comptes enregistrés</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Parrainés via code</span><span class="metric-icon">confirmation_number</span></div>
        <strong><?= (int)($kpis['referred'] ?? 0) ?></strong>
        <div class="metric-positive">Rattachés à un partenaire</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Volume cumulé</span><span class="metric-icon">payments</span></div>
        <strong><?= formatMoney((int)($kpis['volume'] ?? 0)) ?></strong>
        <div class="metric-positive">Achats réussis</div>
    </article>
</section>

<form class="partner-toolbar" method="get">
    <div style="display:flex;gap:12px;flex-wrap:wrap;width:100%;align-items:center">
        <label class="partner-search" style="flex:1;min-width:220px">
            <span class="material-symbols-outlined">search</span>
            <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Rechercher par nom, téléphone ou e-mail...">
        </label>
        <select name="partner" style="min-height:40px;border:1px solid #d8e0e8;border-radius:8px;padding:8px 12px;background:#fff">
            <option value="">Tous les partenaires</option>
            <?php foreach ($partners as $p): ?>
                <option value="<?= (int)$p['id'] ?>"<?= (string)$partnerFilter === (string)$p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="partner-filter-button" type="submit">Filtrer</button>
        <?php if (!empty($search) || !empty($partnerFilter)): ?>
            <a class="btn btn-secondary btn-sm" href="/boss/clients.php">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<section class="partner-table-card">
    <?php if (!$rows): ?>
        <div class="boss-empty-state">
            <span class="material-symbols-outlined">groups</span>
            <h3>Aucun client trouvé</h3>
            <p>Les clients inscrits via vos partenaires ou la plateforme client apparaîtront ici.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Téléphone</th>
                        <th>Partenaire rattaché</th>
                        <th>Code promo</th>
                        <th>Transactions</th>
                        <th>Volume</th>
                        <th>Inscription</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['name']) ?></strong><small style="display:block;color:#64748b"><?= e($row['email']) ?></small></td>
                        <td><strong><?= e($row['phone'] ?? '-') ?></strong></td>
                        <td>
                            <?php if (!empty($row['referred_by_partner_id'])): ?>
                                <a href="/boss/partenaires/detail.php?id=<?= (int)$row['referred_by_partner_id'] ?>" style="font-weight:700;color:#1e3a5f"><?= e($row['partner_name'] ?? 'Partenaire') ?></a>
                            <?php else: ?>
                                <span style="color:#64748b">Direct</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge" style="background:#e8eff7;color:#1e3a5f"><?= e($row['partner_promo_code'] ?: '—') ?></span></td>
                        <td><strong><?= (int)$row['transaction_count'] ?></strong></td>
                        <td><strong><?= formatMoney((int)$row['volume']) ?></strong></td>
                        <td><?= formatDate($row['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php bossLayoutEnd(); ?>
