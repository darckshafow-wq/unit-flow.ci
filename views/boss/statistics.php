<?php
bossLayoutStart('Statistiques', 'stats');
$maxChartVolume = max(1, ...array_column($chart, 'volume'));
$maxChannelVolume = max(1, ...array_column($operators, 'volume'));
$volumeChange = $kpis['volume_change'];
?>
<section class="analytics-page">
    <div class="analytics-heading">
        <div>
            <div class="analytics-eyebrow">Rapports & analytiques <span>• Données de la période sélectionnée</span></div>
            <h1>Analytiques & Statistiques</h1>
            <p>Suivez les volumes traités, les moyens de paiement et la performance de vos partenaires.</p>
        </div>
        <div class="analytics-actions">
            <form method="get" class="analytics-period">
                <button type="submit" name="period" value="month" class="<?= $period === 'month' ? 'selected' : '' ?>">Ce mois</button>
                <button type="submit" name="period" value="7days" class="<?= $period === '7days' ? 'selected' : '' ?>">7 derniers jours</button>
                <?php if ($statisticsLevel==='advanced'): ?><button type="button" class="custom-period-toggle" onclick="document.getElementById('custom-period').hidden = !document.getElementById('custom-period').hidden">Personnalisée</button>
                <div id="custom-period" class="custom-period" <?= $period !== 'custom' ? 'hidden' : '' ?>>
                    <input type="hidden" name="period" value="custom">
                    <label>Du <input type="date" name="from" value="<?=e($fromDate)?>"></label>
                    <label>Au <input type="date" name="to" value="<?=e($toDate)?>"></label>
                    <button type="submit">Appliquer</button>
                </div><?php endif; ?>
            </form>
            <?php if (!empty($subscriptionAccess['subscription']['features']['export_csv'])): ?><a class="analytics-export" href="?period=<?=e($period)?>&amp;from=<?=e($fromDate)?>&amp;to=<?=e($toDate)?>&amp;export=csv">
                <span class="material-symbols-outlined">download</span>Exporter le rapport
            </a><?php endif; ?>
        </div>
    </div>

    <div class="analytics-kpis">
        <article class="analytics-card">
            <div class="analytics-card-label">Volume total traité <span class="material-symbols-outlined">payments</span></div>
            <strong><?=formatMoney($kpis['volume'])?></strong>
            <p class="<?= $volumeChange !== null && $volumeChange >= 0 ? 'trend-up' : 'trend-down' ?>">
                <?= $volumeChange === null ? 'Pas de période précédente comparable' : sprintf('%+.1f%% vs période précédente', $volumeChange) ?>
            </p>
        </article>
        <article class="analytics-card">
            <div class="analytics-card-label">Commissions générées <span class="material-symbols-outlined">percent</span></div>
            <strong><?=formatMoney($kpis['commissions'])?></strong>
            <p>Commissions enregistrées pendant la période</p>
        </article>
        <article class="analytics-card">
            <div class="analytics-card-label">Taux de réussite <span class="material-symbols-outlined">verified</span></div>
            <strong><?=e((string)$kpis['success_rate'])?>%</strong>
            <p><?=number_format((int)$kpis['success_count'], 0, ',', ' ')?> transactions réussies sur <?=number_format((int)$kpis['transaction_count'], 0, ',', ' ')?></p>
        </article>
        <article class="analytics-card">
            <div class="analytics-card-label">Partenaires actifs <span class="material-symbols-outlined">hub</span></div>
            <strong><?=number_format((int)$kpis['active_partners'], 0, ',', ' ')?></strong>
            <p>Sur <?=number_format((int)$kpis['total_partners'], 0, ',', ' ')?> partenaires enregistrés</p>
        </article>
    </div>

    <div class="analytics-main-grid">
        <section class="analytics-panel analytics-chart-panel">
            <div class="analytics-panel-heading">
                <div><h2>Évolution des transactions</h2><p>Volume réussi par période, en FCFA</p></div>
                <span class="analytics-date-range"><?=e($fromDate)?> – <?=e($toDate)?></span>
            </div>
            <?php if ((int)$kpis['transaction_count'] === 0): ?>
                <p class="empty-state">Aucune transaction sur cette période.</p>
            <?php else: ?>
                <div class="analytics-chart" role="img" aria-label="Graphique du volume traité par période">
                    <?php foreach ($chart as $bar): ?>
                        <?php $height = $bar['volume'] > 0 ? max(5, (int)round($bar['volume'] * 100 / $maxChartVolume)) : 0; ?>
                        <div class="analytics-bar-column" title="<?=e($bar['label'])?> : <?=e(formatMoney($bar['volume']))?>, <?=number_format((int)$bar['transactions'], 0, ',', ' ')?> transactions">
                            <span class="analytics-bar-value"><?=$bar['volume'] > 0 ? e(formatMoney($bar['volume'])) : ''?></span>
                            <div class="analytics-bar <?= $bar['volume'] > 0 ? '' : 'empty' ?>" style="height: <?=$height?>%"></div>
                            <span class="analytics-bar-label"><?=e($bar['label'])?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="analytics-legend"><span></span> Volume des transactions réussies</div>
        </section>

        <section class="analytics-panel">
            <div class="analytics-panel-heading"><div><h2>Moyens de paiement</h2><p>Répartition du volume réussi</p></div></div>
            <?php if (!$operators): ?>
                <p class="empty-state">Aucune donnée de paiement pour cette période.</p>
            <?php else: ?>
                <div class="analytics-channel-list">
                    <?php foreach ($operators as $channel): ?>
                        <?php $share = (int)round((int)$channel['volume'] * 100 / $maxChannelVolume); ?>
                        <div class="analytics-channel">
                            <div class="analytics-channel-heading">
                                <span><?=e($channel['channel'])?></span>
                                <strong><?=number_format((int)$channel['volume'], 0, ',', ' ')?> FCFA</strong>
                            </div>
                            <div class="analytics-progress"><span style="width: <?=$share?>%"></span></div>
                            <small><?=number_format((int)$channel['transaction_count'], 0, ',', ' ')?> transactions</small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="analytics-bottom-grid">
        <section class="analytics-panel">
            <div class="analytics-panel-heading"><div><h2>Performance des partenaires</h2><p>Classement par volume réussi sur la période</p></div></div>
            <?php if (!$partners): ?>
                <p class="empty-state">Aucun partenaire enregistré.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="analytics-table">
                        <thead><tr><th>Partenaire</th><th>Transactions</th><th>Volume traité</th><th>Taux de réussite</th></tr></thead>
                        <tbody>
                        <?php foreach ($partners as $rank => $partner): ?>
                            <tr>
                                <td><span class="analytics-rank"><?=($rank + 1)?></span><?=e($partner['name'])?></td>
                                <td><?=number_format((int)$partner['transaction_count'], 0, ',', ' ')?></td>
                                <td><strong><?=formatMoney($partner['volume'])?></strong></td>
                                <td><span class="analytics-rate <?= (float)$partner['success_rate'] >= 90 ? 'good' : 'attention' ?>"><?=e((string)$partner['success_rate'])?>%</span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="analytics-panel">
            <div class="analytics-panel-heading"><div><h2>Heures de pointe</h2><p>Créneaux avec le plus fort volume réussi</p></div><span class="material-symbols-outlined analytics-heading-icon">schedule</span></div>
            <?php if (!$peakHours): ?>
                <p class="empty-state">Aucune donnée disponible pour cette période.</p>
            <?php else: ?>
                <div class="analytics-peaks">
                    <?php foreach ($peakHours as $peak): ?>
                        <?php $hour = (int)$peak['hour']; $nextHour = ($hour + 1) % 24; ?>
                        <div class="analytics-peak">
                            <strong><?=sprintf('%02d:00 – %02d:00', $hour, $nextHour)?></strong>
                            <span><?=number_format((int)$peak['volume'], 0, ',', ' ')?> FCFA</span>
                            <small><?=number_format((int)$peak['transaction_count'], 0, ',', ' ')?> transactions</small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php bossLayoutEnd(); ?>
