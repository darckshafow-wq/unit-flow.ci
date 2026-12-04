<?php
clientLayoutStart('Nouvelle souscription', 'subscribe', '/client/index.php');
$operatorsMeta = [
    'MTN' => ['label' => 'MTN Côte d’Ivoire', 'desc' => 'Pass Data, Voix & Unités MTN', 'class' => 'mtn', 'short' => 'MTN'],
    'Orange' => ['label' => 'Orange Côte d’Ivoire', 'desc' => 'Pass Internet, Appels & Mix Orange', 'class' => 'orange', 'short' => 'OM'],
    'Moov' => ['label' => 'Moov Africa CI', 'desc' => 'Forfaits Data & Voix Moov', 'class' => 'moov', 'short' => 'MOOV'],
];
$opCounts = ['MTN' => 0, 'Orange' => 0, 'Moov' => 0];
foreach ($offersPayload as $opItem) {
    $k = $opItem['operator'];
    if (isset($opCounts[$k])) {
        $opCounts[$k]++;
    }
}
$debugMode = (getenv('APP_DEBUG') === 'true') || (getenv('APP_ENV') ?: 'local') === 'local';
?>

<?php if (!$offersPayload): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">inventory_2</span>
        <strong>Aucune offre disponible</strong>
        <span>Revenez plus tard ou rattachez un code promo partenaire.</span>
        <a href="/client/code-promo.php" class="p-btn p-btn-primary" style="margin-top:16px">Entrer un code promo</a>
    </div>
<?php else: ?>
    <div id="client-sub-wizard"
         data-offers="<?= e(json_encode($offersPayload, JSON_UNESCAPED_UNICODE)) ?>"
         data-operator-config="<?= e(json_encode(Validator::operatorClientConfig(), JSON_UNESCAPED_UNICODE)) ?>"
         data-is-sponsored="<?= $isSponsored ? '1' : '0' ?>"
         data-sponsor-agency="<?= e($client['effective_agency_name'] ?? '') ?>"
         data-preselect-op="<?= e($preselectedOperator) ?>"
         data-preselect-offer="<?= (int)$preselectedOfferId ?>">

        <div class="p-stepper" aria-label="Progression de souscription">
            <span class="p-step-pill active"></span>
            <span class="p-step-pill"></span>
            <span class="p-step-pill"></span>
            <span class="p-step-pill"></span>
            <span class="p-step-pill"></span>
        </div>

        <form id="client-sub-form" method="post" action="/client/paiement.php">
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <input type="hidden" name="action" value="pay_now">
            <input type="hidden" name="offer_id" id="cs-offer-input" value="">
            <input type="hidden" name="boss_id" id="cs-boss-input" value="<?= (int)($client['boss_id'] ?? 0) ?>">

            <!-- ÉTAPE 1 : RÉSEAU -->
            <section class="p-wizard-step active" data-cs-step="1">
                <div class="p-step-header">
                    <div>
                        <span>Étape 1 • Réseau</span>
                        <h2>Choisissez le réseau</h2>
                    </div>
                </div>
                <div class="p-operator-grid">
                    <?php foreach ($operatorsMeta as $opKey => $meta): $cnt = $opCounts[$opKey] ?? 0; ?>
                        <button type="button"
                                class="p-operator-card"
                                data-cs-op="<?= e($opKey) ?>"
                                <?= $cnt === 0 ? 'disabled' : '' ?>>
                            <span class="p-operator-logo <?= e($meta['class']) ?>"><?= e($meta['short']) ?></span>
                            <span class="p-operator-meta">
                                <strong><?= e($meta['label']) ?></strong>
                                <span><?= $cnt > 0 ? $cnt . ' offre(s) disponible(s)' : 'Aucune offre active' ?></span>
                            </span>
                            <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ÉTAPE 2 : NUMÉRO -->
            <section class="p-wizard-step" data-cs-step="2">
                <div class="p-step-header">
                    <div>
                        <span>Étape 2 • <strong id="cs-op-badge" style="color:var(--p-primary)"></strong></span>
                        <h2>Numéro à recharger</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-cs-back="1">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Réseau
                    </button>
                </div>

                <div class="p-card">
                    <div class="p-field" style="margin-bottom:6px">
                        <label for="cs-phone-input">Numéro Côte d’Ivoire (10 chiffres)</label>
                        <input type="tel"
                               id="cs-phone-input"
                               name="client_phone"
                               class="p-input p-phone-big"
                               inputmode="tel"
                               autocomplete="tel"
                               placeholder="07 01 02 03 04"
                               value="<?= e($client['phone'] ?? '') ?>"
                               required>
                        <div id="cs-phone-detected" class="p-detected-op-row" hidden></div>
                    </div>
                    <div id="cs-phone-error" class="p-alert p-alert-error" role="alert" style="margin-top:10px;margin-bottom:0" hidden>
                        <span class="material-symbols-outlined">error</span>
                        <div id="cs-phone-error-text"></div>
                    </div>
                </div>

                <button type="button" id="cs-step2-next" class="p-btn p-btn-primary">
                    Vérifier et choisir l’offre
                    <span class="material-symbols-outlined">arrow_forward</span>
                </button>
            </section>

            <!-- ÉTAPE 3 : OFFRE -->
            <section class="p-wizard-step" data-cs-step="3">
                <div class="p-step-header">
                    <div>
                        <span>Étape 3 • Offre</span>
                        <h2>Choisissez votre pass</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-cs-back="2">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Numéro
                    </button>
                </div>

                <div class="p-alert p-alert-info" id="cs-step3-summary-pill" style="margin-bottom:14px"></div>
                <div id="cs-offer-list" class="p-offer-grid"></div>
            </section>

            <!-- ÉTAPE 4 : AGENCE (affichée uniquement si nécessaire) -->
            <section class="p-wizard-step" data-cs-step="4">
                <div class="p-step-header">
                    <div>
                        <span>Étape 4 • Agence</span>
                        <h2>Choisissez une agence</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-cs-back="3">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Offres
                    </button>
                </div>

                <div id="cs-agency-notice" class="p-alert p-alert-warning" style="margin-bottom:14px">
                    <span class="material-symbols-outlined">storefront</span>
                    <div id="cs-agency-notice-text">Choisissez une agence disponible pour traiter votre souscription.</div>
                </div>

                <div id="cs-agency-list" class="c-agency-list"></div>
                <div id="cs-no-agency" class="p-card p-empty" hidden>
                    <span class="material-symbols-outlined">cloud_off</span>
                    <strong>Aucune agence disponible pour cette offre</strong>
                    <span>Réessayez dans quelques instants ou contactez le support.</span>
                    <a href="/client/aide.php" class="p-btn p-btn-secondary" style="margin-top:12px">Contacter le support</a>
                </div>
            </section>

            <!-- ÉTAPE 5 : RÉCAPITULATIF & PAIEMENT -->
            <section class="p-wizard-step" data-cs-step="5">
                <div class="p-step-header">
                    <div>
                        <span>Étape finale • Récapitulatif</span>
                        <h2>Confirmer & Payer</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" id="cs-step5-back">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Modifier
                    </button>
                </div>

                <div class="p-card">
                    <div class="p-summary-list">
                        <div class="p-summary-row"><span>Réseau</span><strong id="cs-sum-op">-</strong></div>
                        <div class="p-summary-row"><span>Numéro vérifié</span><strong id="cs-sum-phone">-</strong></div>
                        <div class="p-summary-row"><span>Offre</span><strong id="cs-sum-offer">-</strong></div>
                        <div class="p-summary-row"><span>Agence de traitement</span><strong id="cs-sum-agency">-</strong></div>
                        <div class="p-summary-row"><span>Montant à payer</span><strong id="cs-sum-price" style="font-size:19px;color:var(--p-accent-dark)">0 FCFA</strong></div>
                    </div>
                </div>

                <div class="p-card">
                    <label style="display:block;font-size:13.5px;font-weight:800;color:var(--p-primary);margin-bottom:10px">
                        Moyen de paiement Mobile Money
                    </label>
                    <div class="p-pay-grid" style="margin-bottom:0">
                        <?php
                        $methods = [
                            'Wave' => 'c-pay-wave',
                            'Orange Money' => 'c-pay-om',
                            'MTN MoMo' => 'c-pay-mtn',
                            'Moov Money' => 'c-pay-moov',
                        ];
                        $first = true;
                        foreach ($methods as $mLabel => $dotClass):
                        ?>
                            <div class="p-pay-option">
                                <input type="radio"
                                       name="payment_method"
                                       id="cspay-<?= e(preg_replace('/\W+/', '-', strtolower($mLabel))) ?>"
                                       value="<?= e($mLabel) ?>"
                                       <?= $first ? 'checked' : '' ?>>
                                <label class="p-pay-label" for="cspay-<?= e(preg_replace('/\W+/', '-', strtolower($mLabel))) ?>">
                                    <span class="c-pay-dot <?= e($dotClass) ?>"></span>
                                    <span><?= e($mLabel) ?></span>
                                </label>
                            </div>
                        <?php $first = false; endforeach; ?>
                    </div>
                </div>

                <?php if (!$gatewayConfigured): ?>
                    <div class="p-alert p-alert-info" style="margin-bottom:12px">
                        <span class="material-symbols-outlined">science</span>
                        <div>Mode démonstration Mobile Money actif (aucun prélèvement réel tant que la passerelle n’est pas connectée).</div>
                    </div>
                    <?php if ($debugMode): ?>
                        <label class="p-card" style="display:flex;align-items:center;gap:10px;padding:12px 14px;cursor:pointer;font-size:13px;font-weight:600;color:var(--p-text-secondary)">
                            <input type="checkbox" name="simulate_post_pay_failure" value="1">
                            <span>Tester l’éventualité D (échec après paiement + remboursement automatique)</span>
                        </label>
                    <?php endif; ?>
                <?php endif; ?>

                <button type="submit" id="cs-pay-submit" class="p-btn p-btn-accent" style="min-height:58px;font-size:17px">
                    <span class="material-symbols-outlined">lock</span>
                    <span id="cs-pay-submit-label">Payer et souscrire</span>
                </button>
            </section>
        </form>
    </div>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
