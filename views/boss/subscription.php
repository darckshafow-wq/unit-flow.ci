<?php
bossLayoutStart('Mon abonnement', 'subscription');
$periodLabels = ['trial' => 'Essai gratuit', 'weekly' => 'Semaine', 'monthly' => 'Mensuel', 'quarterly' => '3 mois', 'yearly' => 'Annuel'];
$u = $usage ?? ($subscriptionUsage ?? []);
$pCount = (int)($u['partners_count'] ?? 0);
$pLimit = (int)($u['partners_limit'] ?? 0);
$pPct = $pLimit > 0 ? min(100, (int)round($pCount * 100 / $pLimit)) : 0;

$txCount = (int)($u['transactions_month'] ?? 0);
$txLimit = (int)($u['transactions_limit'] ?? 0);
$txPct = $txLimit > 0 ? min(100, (int)round($txCount * 100 / $txLimit)) : 0;

$daysLeft = $u['days_remaining'] ?? null;
?>
<section class="subscription-page">
    <header class="platform-heading">
        <div>
            <div class="platform-eyebrow">Votre espace SaaS • UnitFlow CI</div>
            <h1>Mon abonnement</h1>
            <p>Suivez votre consommation en temps réel, renouvelez ou passez à un plan supérieur immédiatement.</p>
        </div>
        <button type="button" class="btn btn-primary" data-open-plan-modal>
            <span class="material-symbols-outlined">workspace_premium</span>
            Changer de plan / Renouveler
        </button>
    </header>

    <?php if ($welcome): ?>
        <div class="subscription-welcome"><strong>Bienvenue sur UnitFlow CI !</strong> Votre compte Boss et son essai gratuit sont prêts.</div>
    <?php endif; ?>

    <article class="subscription-current">
        <div>
            <span class="subscription-label">Formule actuelle</span>
            <h2><?= e($currentSubscription['name'] ?? 'Aucun plan actif') ?></h2>
            <?php if ($currentSubscription): ?>
                <p><?= e($periodLabels[$currentSubscription['period']] ?? $currentSubscription['period']) ?>
                    · du <?= e(formatDate($currentSubscription['starts_at'])) ?>
                    au <?= e(formatDate($currentSubscription['ends_at'])) ?></p>
                <p class="subscription-limits">
                    <?= (int)$currentSubscription['max_partners'] === 0 ? 'Partenaires illimités' : (int)$currentSubscription['max_partners'] . ' partenaires max' ?>
                    · <?= (int)$currentSubscription['max_transactions_month'] === 0 ? 'Transactions illimitées' : number_format((int)$currentSubscription['max_transactions_month'], 0, ',', ' ') . ' transactions / mois' ?>
                </p>
            <?php else: ?>
                <p>Aucun abonnement actif. Choisissez une formule pour démarrer immédiatement.</p>
            <?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span class="subscription-state <?= $subscriptionAccess['writable'] ? 'active' : 'inactive' ?>">
                <?= $subscriptionAccess['writable'] ? 'Actif' : 'Expiré' ?>
            </span>
            <button type="button" class="btn btn-primary btn-sm" data-open-plan-modal>
                <?= $subscriptionAccess['writable'] ? 'Upgrader / Renouveler' : 'Activer un plan' ?>
            </button>
        </div>
    </article>

    <section class="sub-usage-grid">
        <article class="sub-usage-card">
            <div class="summary-card-head"><span>Partenaires utilisés</span><span class="metric-icon">handshake</span></div>
            <strong style="font-size:22px;color:#0B2239"><?= $pCount ?> <small style="font-size:13px;color:#64748B">/ <?= $pLimit === 0 ? 'Illimité' : $pLimit ?></small></strong>
            <?php if ($pLimit > 0): ?>
                <div class="progress" style="margin-top:10px"><div class="progress-bar <?= $pPct >= 100 ? 'danger' : ($pPct >= 80 ? 'warning' : '') ?>" style="width:<?= $pPct ?>%"></div></div>
                <small style="display:block;margin-top:6px;color:#64748B"><?= $pPct ?>% de la capacité utilisée</small>
            <?php endif; ?>
        </article>

        <article class="sub-usage-card">
            <div class="summary-card-head"><span>Transactions ce mois</span><span class="metric-icon">swap_horiz</span></div>
            <strong style="font-size:22px;color:#0B2239"><?= number_format($txCount, 0, ',', ' ') ?> <small style="font-size:13px;color:#64748B">/ <?= $txLimit === 0 ? 'Illimité' : number_format($txLimit, 0, ',', ' ') ?></small></strong>
            <?php if ($txLimit > 0): ?>
                <div class="progress" style="margin-top:10px"><div class="progress-bar <?= $txPct >= 100 ? 'danger' : ($txPct >= 80 ? 'warning' : '') ?>" style="width:<?= $txPct ?>%"></div></div>
                <small style="display:block;margin-top:6px;color:#64748B"><?= $txPct ?>% du quota mensuel</small>
            <?php endif; ?>
        </article>

        <article class="sub-usage-card">
            <div class="summary-card-head"><span>Validité restante</span><span class="metric-icon">event</span></div>
            <strong style="font-size:22px;color:<?= ($daysLeft !== null && $daysLeft <= 3) ? '#DC2626' : '#16A34A' ?>">
                <?= $daysLeft === null ? '—' : ($daysLeft . ' jour(s)') ?>
            </strong>
            <small style="display:block;margin-top:6px;color:#64748B">
                <?= $subscriptionAccess['writable'] ? 'Renouvelable à tout moment sans coupure' : 'Passage en lecture seule' ?>
            </small>
        </article>
    </section>

    <div class="subscription-plan-grid">
        <?php foreach ($plans as $plan):
            $isCurrent = $currentSubscription && (int)$currentSubscription['plan_id'] === (int)$plan['id'];
            $isRec = ($plan['code'] ?? '') === 'pro';
            $planFeatures = is_array($plan['features']) ? $plan['features'] : (json_decode((string)$plan['features'], true) ?: []);
            $hasClient = !empty($planFeatures['client_platform']) || !empty($plan['has_client_platform']);
        ?>
            <article class="subscription-plan-card <?= $isCurrent ? 'current' : '' ?>">
                <div>
                    <div class="subscription-plan-heading">
                        <h2><?= e($plan['name']) ?></h2>
                        <?php if ($isCurrent): ?>
                            <span>Plan actuel</span>
                        <?php elseif ($isRec): ?>
                            <span style="background:#DCFCE7;color:#166534">Recommandé</span>
                        <?php endif; ?>
                    </div>
                    <p class="subscription-plan-limits" style="margin-top:8px">
                        <?= (int)$plan['max_partners'] === 0 ? 'Partenaires illimités' : (int)$plan['max_partners'] . ' partenaire(s)' ?>
                        · <?= (int)$plan['max_transactions_month'] === 0 ? 'Transactions illimitées' : number_format((int)$plan['max_transactions_month'], 0, ',', ' ') . ' ventes / mois' ?>
                    </p>
                    <ul style="margin:12px 0">
                        <li><?= $hasClient ? 'Plateforme Client incluse' : 'Sans plateforme Client' ?></li>
                        <li><?= !empty($planFeatures['export_csv']) ? 'Export Excel / CSV inclus' : 'Sans export CSV' ?></li>
                        <li><?= ($planFeatures['statistics'] ?? '') === 'advanced' ? 'Statistiques avancées' : 'Statistiques de base' ?></li>
                    </ul>
                </div>
                <div>
                    <div class="subscription-prices" style="margin-bottom:14px">
                        <span>Mensuel <strong><?= formatMoney($plan['price_monthly']) ?></strong></span>
                        <span>3 mois <strong><?= formatMoney($plan['price_quarterly']) ?></strong></span>
                        <span>Annuel <strong><?= formatMoney($plan['price_yearly']) ?></strong></span>
                    </div>
                    <button type="button"
                            class="btn btn-primary"
                            style="width:100%"
                            data-open-plan-modal
                            data-plan-select="<?= (int)$plan['id'] ?>">
                        <?= $isCurrent ? 'Renouveler' : ($currentSubscription && (int)$plan['id'] > (int)$currentSubscription['plan_id'] ? 'Upgrader maintenant' : 'Choisir ce plan') ?>
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php bossLayoutEnd(); ?>
