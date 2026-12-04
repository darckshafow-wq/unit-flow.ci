<?php bossLayoutStart('Tableau de bord', 'dashboard'); ?>

<section class="executive-banner">
    <div>
        <div class="eyebrow">Tableau de bord exécutif</div>
        <h1>Bonjour, <?= e(Session::get('user_name', 'Directeur')) ?></h1>
        <p>Synthèse globale des flux financiers et des opérations en temps réel.</p>
    </div>
    <div class="banner-actions">
        <?php if (!empty($subscriptionAccess['subscription']['features']['offer_catalog'])): ?><a class="btn executive-btn-primary" href="/boss/nouvelle-transaction.php">Nouvelle souscription</a><?php endif; ?>
        <?php if (!empty($subscriptionAccess['subscription']['features']['export_csv'])): ?><a class="btn executive-btn" href="/boss/transactions.php?export=csv">Exporter le rapport</a><?php endif; ?>
        <?php if (!empty($subscriptionUsage['partners_reached'])): ?>
            <button type="button" class="btn executive-btn-primary" data-open-plan-modal data-modal-reason="Limite de <?= (int)$subscriptionUsage['partners_limit'] ?> partenaire(s) atteinte. Passez à un plan supérieur.">Upgrader le plan</button>
        <?php else: ?>
            <a class="btn executive-btn" href="/boss/partenaires/ajouter.php">Nouveau partenaire</a>
        <?php endif; ?>
        <button type="button" class="btn executive-btn" data-open-plan-modal>Voir les plans</button>
    </div>
</section>

<section class="summary-grid">
    <article class="summary-card">
        <div class="summary-card-head"><span>Volume global du jour</span><span class="metric-icon">payments</span></div>
        <strong><?= number_format((int)$stats['today_volume'], 0, ',', ' ') ?> <small>XOF</small></strong>
        <div class="metric-positive"><?= (int)$stats['today_count'] ?> transactions aujourd'hui</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Commissions totales</span><span class="metric-icon">percent</span></div>
        <strong><?= number_format((int)$stats['commissions'], 0, ',', ' ') ?> <small>XOF</small></strong>
        <div class="metric-muted"><?= (int)$stats['validated_count'] ?> transactions validées</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Partenaires actifs</span><span class="metric-icon">handshake</span></div>
        <strong><?= (int)$stats['active_partners'] ?> <small>/ <?= (int)$stats['total_partners'] ?></small></strong>
        <div class="metric-positive"><span class="status-dot"></span> En ligne et opérationnels</div>
    </article>
    <article class="summary-card">
        <div class="summary-card-head"><span>Alertes plafond</span><span class="metric-icon danger-icon">warning</span></div>
        <strong><?= (int)$stats['ceiling_alerts'] ?> <small>partenaires</small></strong>
        <div class="metric-danger">Proches du seuil critique</div>
    </article>
</section>

<section class="boss-float-banner">
    <div><span class="material-symbols-outlined">account_balance</span><div><small>Compte Général · solde disponible</small><strong><?=formatMoney($accountSummary['balance'])?></strong><small><?=formatMoney($accountSummary['daily_allocated'])?> de plafonds journaliers alloués</small></div></div>
    <a href="/boss/compte-general.php">Gérer le compte <span class="material-symbols-outlined">arrow_forward</span></a>
</section>

<section class="dashboard-columns">
    <div class="dashboard-primary">
        <article class="dashboard-panel">
            <div class="panel-header"><div><h2>Flux des 7 derniers jours</h2><p>Volume global journalier en millions XOF</p></div></div>
            <?php
            $days=[];
            for($i=6;$i>=0;$i--){
                $date=date('Y-m-d',strtotime("-{$i} days"));
                $volume=0;
                foreach($daily as $row){if(substr((string)$row['day'],0,10)===$date){$volume=(int)$row['volume'];break;}}
                $days[]=['date'=>$date,'volume'=>$volume];
            }
            $maxVolume=max(array_column($days,'volume')); $maxVolume=$maxVolume>0?$maxVolume:1;
            ?>
            <div class="executive-chart">
                <?php foreach($days as $day): ?>
                    <?php $height=max(8,round($day['volume']*100/$maxVolume)); ?>
                    <div class="chart-column">
                        <span class="chart-tooltip"><?= number_format($day['volume']/1000000,1,',',' ') ?>M</span>
                        <div class="chart-bar" style="height:<?= $height ?>%"></div>
                        <span class="chart-label"><?= $day['date']===date('Y-m-d')?'Auj.':date('D',strtotime($day['date'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="dashboard-panel">
            <div class="panel-header"><h2>Dernières transactions globales</h2><a href="/boss/transactions.php">Voir tout</a></div>
            <?php if(!$transactions): ?>
                <p class="empty-state">Aucune transaction pour le moment.</p>
            <?php else: ?>
            <div class="table-wrap"><table class="executive-table">
                <thead><tr><th>ID</th><th>Partenaire</th><th>Offre</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody><?php foreach($transactions as $row): ?><tr>
                    <td><strong><?=e($row['reference'])?></strong></td>
                    <td><?=e($row['partner_name']??'-')?></td>
                    <td><?=e($row['offer_name']??'-')?></td>
                    <td><strong><?=number_format((int)$row['amount'],0,',',' ')?> XOF</strong></td>
                    <td><span class="transaction-status status-<?=e($row['status'])?>"><?=e($row['status'])?></span></td>
                </tr><?php endforeach;?></tbody>
            </table></div>
            <?php endif; ?>
        </article>
    </div>

    <aside class="dashboard-secondary">
        <?php $hasBalAlert = ($balanceAlert['level'] ?? 'ok') !== 'ok'; $totalAlertCount = count($alerts) + ($hasBalAlert ? 1 : 0); ?>
        <article class="dashboard-panel">
            <div class="panel-header"><h2>Alertes & actions</h2><span class="alert-count"><?= $totalAlertCount ?></span></div>
            <?php if ($totalAlertCount === 0): ?>
                <p class="empty-state">Aucune alerte urgente.</p>
            <?php else: ?>
                <div class="action-alert-list">
                <?php if ($hasBalAlert): ?>
                    <div class="action-alert">
                        <div><strong><?= e((string)$balanceAlert['title']) ?></strong><span class="metric-danger"><?= ($balanceAlert['level'] ?? '') === 'critical' ? 'Critique' : 'Solde bas' ?></span></div>
                        <p><?= e((string)$balanceAlert['message']) ?></p>
                        <a class="mini-action" href="/boss/compte-general.php">Recharger le Compte Général</a>
                    </div>
                <?php endif; ?>
                <?php foreach($alerts as $alert):
                    $percent=(int)$alert['daily_limit']>0?min(100,round((int)$alert['used_today']*100/(int)$alert['daily_limit'])):0;
                ?>
                    <div class="action-alert">
                        <div><strong><?=e($alert['name'])?></strong><span class="metric-danger">Seuil <?= $percent ?>%</span></div>
                        <p>Plafond de revente critique atteint (<?=number_format((int)$alert['used_today'],0,',',' ')?> / <?=number_format((int)$alert['daily_limit'],0,',',' ')?> XOF).</p>
                        <a class="mini-action" href="/boss/plafonds.php">Ajuster plafond</a>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
        <article class="dashboard-panel">
            <h2>État du système</h2>
            <div class="system-status">
                <div><span><i class="status-dot"></i> API Gateway B2B</span><strong>Opérationnel</strong></div>
                <div><span><i class="status-dot"></i> Passerelle caisse</span><strong>Opérationnel</strong></div>
                <div><span><i class="status-dot"></i> Synchronisation</span><strong>Temps réel</strong></div>
            </div>
        </article>
    </aside>
</section>

<?php bossLayoutEnd(); ?>
