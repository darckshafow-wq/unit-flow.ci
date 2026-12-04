<?php bossLayoutStart('Commissions & Promotions', 'commissions'); ?>

<div class="partner-page-header">
    <div>
        <h1>Commissions &amp; Parrainages</h1>
        <p>Suivi des commissions dues, paiements partenaires et performance des codes promo</p>
    </div>
    <div class="banner-actions">
        <?php if (($subscriptionAccess['subscription']['features']['commissions'] ?? '') === 'advanced'): ?>
            <form method="post">
                <?= csrf_field() ?>
                <button class="btn executive-btn" name="calculate" value="1" type="submit">Calculer manquantes</button>
            </form>
        <?php endif; ?>
        <?php if ((int)($summary['pending'] ?? 0) > 0): ?>
            <form method="post" data-confirm="Marquer toutes les commissions en attente (<?= e(formatMoney($summary['pending'])) ?>) comme payées ?">
                <?= csrf_field() ?>
                <button class="btn executive-btn-primary" name="pay_all" value="1" type="submit">Tout marquer payé</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="summary-grid">
    <article class="summary-card">
        <div class="summary-card-head"><span>Total commissions</span><span class="metric-icon">percent</span></div>
        <strong><?= formatMoney((int)($summary['total'] ?? 0)) ?></strong>
        <div class="metric-muted">Cumul global généré</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>En attente de paiement</span><span class="metric-icon danger-icon">schedule</span></div>
        <strong style="color:#b45309"><?= formatMoney((int)($summary['pending'] ?? 0)) ?></strong>
        <div class="metric-danger">À reverser aux partenaires</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Déjà payées</span><span class="metric-icon">paid</span></div>
        <strong style="color:#15803d"><?= formatMoney((int)($summary['paid'] ?? 0)) ?></strong>
        <div class="metric-positive">Règlements validés</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Ce mois-ci</span><span class="metric-icon">calendar_month</span></div>
        <strong><?= formatMoney((int)($summary['month'] ?? 0)) ?></strong>
        <div class="metric-muted">Période en cours</div>
    </article>
</section>

<form class="partner-toolbar" method="get">
    <div style="display:flex;gap:12px;flex-wrap:wrap;width:100%;align-items:center">
        <select name="status" style="min-height:40px;border:1px solid #d8e0e8;border-radius:8px;padding:8px 12px;background:#fff">
            <option value="">Tous les statuts</option>
            <option value="pending"<?= ($statusFilter ?? '') === 'pending' ? ' selected' : '' ?>>En attente</option>
            <option value="paid"<?= ($statusFilter ?? '') === 'paid' ? ' selected' : '' ?>>Payées</option>
        </select>
        <select name="partner" style="min-height:40px;border:1px solid #d8e0e8;border-radius:8px;padding:8px 12px;background:#fff">
            <option value="">Tous les partenaires</option>
            <?php foreach ($partners as $p): ?>
                <option value="<?= (int)$p['id'] ?>"<?= (string)$partnerFilter === (string)$p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="partner-filter-button" type="submit">Filtrer</button>
        <?php if ($statusFilter !== '' || $partnerFilter !== ''): ?>
            <a class="btn btn-secondary btn-sm" href="/boss/commissions.php">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<section class="dashboard-panel" style="margin-bottom:24px">
    <div class="panel-header">
        <div>
            <h2>Historique des commissions</h2>
            <p><?= count($rows) ?> ligne(s) affichée(s)</p>
        </div>
    </div>
    <?php if (!$rows): ?>
        <div class="boss-empty-state">
            <span class="material-symbols-outlined">payments</span>
            <h3>Aucune commission enregistrée</h3>
            <p>Les commissions sont générées automatiquement après chaque transaction réussie.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Partenaire</th>
                        <th>Transaction</th>
                        <th>Offre / Client</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['partner_name']) ?></strong></td>
                        <td>
                            <?php if (!empty($row['transaction_id'])): ?>
                                <a href="/boss/transaction-detail.php?id=<?= (int)$row['transaction_id'] ?>" style="font-weight:700;color:#1e3a5f"><?= e($row['reference'] ?? '-') ?></a>
                            <?php else: ?>
                                <?= e($row['reference'] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['offer_name'] ?? '-') ?> <small style="display:block;color:#64748b"><?= e($row['client_phone'] ?? '') ?></small></td>
                        <td><strong><?= formatMoney($row['amount']) ?></strong></td>
                        <td><span class="badge <?= $row['status'] === 'paid' ? 'badge-success' : 'badge-pending' ?>"><?= $row['status'] === 'paid' ? 'Payée' : 'En attente' ?></span></td>
                        <td><?= formatDate($row['created_at']) ?></td>
                        <td>
                            <?php if ($row['status'] !== 'paid'): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <button class="btn btn-success btn-sm" type="submit">Marquer payée</button>
                                </form>
                            <?php else: ?>
                                <small style="color:#15803d;font-weight:600">Payée le <?= formatDate($row['paid_at']) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="dashboard-panel">
    <div class="panel-header">
        <div>
            <h2>Performance Codes Promo &amp; Règles par partenaire</h2>
            <p>Clients parrainés et barème de commission appliqué à chaque agent</p>
        </div>
    </div>
    <?php if (empty($partnerPromoStats)): ?>
        <div class="boss-empty-state">
            <span class="material-symbols-outlined">qr_code_2</span>
            <h3>Aucun partenaire actif</h3>
            <p>Ajoutez des partenaires pour suivre leurs codes promo et parrainages.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Partenaire</th>
                        <th>Code Promo</th>
                        <th>Clients parrainés</th>
                        <th>Barème</th>
                        <th>En attente</th>
                        <th>Total commissions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($partnerPromoStats as $ps): ?>
                    <tr>
                        <td><a href="/boss/partenaires/detail.php?id=<?= (int)$ps['id'] ?>" style="font-weight:700;color:#1e3a5f"><?= e($ps['name']) ?></a></td>
                        <td><span class="badge" style="background:#e8eff7;color:#1e3a5f;letter-spacing:.05em"><?= e($ps['promo_code'] ?: '-') ?></span></td>
                        <td><strong><?= (int)$ps['clients_count'] ?></strong> client(s)</td>
                        <td><?= number_format((float)$ps['commission_rate'], 2, ',', ' ') ?>%<?= (int)$ps['commission_fixed_amount'] > 0 ? ' + ' . formatMoney($ps['commission_fixed_amount']) : '' ?></td>
                        <td><strong style="color:#b45309"><?= formatMoney($ps['pending_commissions']) ?></strong></td>
                        <td><strong><?= formatMoney($ps['total_commissions']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php bossLayoutEnd(); ?>
