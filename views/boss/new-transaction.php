<?php bossLayoutStart('Nouvelle souscription directe', 'new-transaction'); ?>

<?php
$accountBalance = (int)($accountSummary['balance'] ?? 0);
$operators = [
    'MTN' => ['label' => 'MTN Côte d’Ivoire', 'prefixes' => '05, 04, 45, 55', 'class' => 'mtn', 'short' => 'MTN', 'offers' => []],
    'Orange' => ['label' => 'Orange Côte d’Ivoire', 'prefixes' => '07, 08, 47, 57', 'class' => 'orange', 'short' => 'OM', 'offers' => []],
    'Moov' => ['label' => 'Moov Africa CI', 'prefixes' => '01, 02, 03, 41, 51', 'class' => 'moov', 'short' => 'MOOV', 'offers' => []],
];

foreach ($offers as &$offer) {
    $opKey = Validator::normalizeOperatorKey((string)($offer['operator'] ?? ''));
    if ($opKey === null || !isset($operators[$opKey])) {
        $rawOp = trim((string)($offer['operator'] ?? 'Autre'));
        $opKey = $rawOp !== '' ? $rawOp : 'Autre';
        if (!isset($operators[$opKey])) {
            $operators[$opKey] = [
                'label' => $opKey,
                'prefixes' => 'Préfixes opérateur',
                'class' => 'other',
                'short' => strtoupper(substr($opKey, 0, 4)),
                'offers' => [],
            ];
        }
    }
    $offer['_op_key'] = $opKey;
    $operators[$opKey]['offers'][] = $offer;
}
unset($offer);
$recentPhones = $recentPhones ?? [];
?>

<div class="partner-page-header">
    <div>
        <div class="partner-breadcrumb" style="margin-bottom:6px"><a href="/boss/transactions.php">Transactions</a> <span>›</span> <span>Souscription directe</span></div>
        <h1>Souscription directe Agence</h1>
        <p>Sélectionnez un réseau, vérifiez le numéro client en direct et exécutez le pass depuis votre Compte Général.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="/boss/offres.php">Gérer les offres</a>
        <a class="btn btn-secondary" href="/boss/transactions.php">Transactions</a>
    </div>
</div>

<section class="boss-float-banner" style="margin-bottom:20px">
    <div>
        <span class="material-symbols-outlined">account_balance</span>
        <div>
            <small>Solde Compte Général disponible</small>
            <strong><?= formatMoney($accountBalance) ?></strong>
        </div>
    </div>
    <a href="/boss/compte-general.php">Recharger <span class="material-symbols-outlined">arrow_forward</span></a>
</section>

<?php if ($result): ?>
    <?php if (!empty($result['success'])): ?>
        <div class="boss-success-hero" role="status">
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px">
                <svg class="boss-success-svg" viewBox="0 0 64 64" aria-hidden="true">
                    <circle cx="32" cy="32" r="28"/>
                    <path d="M19 33 L28 42 L45 23"/>
                </svg>
                <div>
                    <h2 style="margin:0;color:#166534;font-size:20px">Souscription directe réussie !</h2>
                    <p style="margin:4px 0 0;color:#15803D;font-size:13.5px"><?= e($result['message']) ?></p>
                </div>
            </div>
            <div class="boss-kv-list" style="background:#FFFFFF;padding:16px;border-radius:14px;border:1px solid #DCFCE7;margin-bottom:16px">
                <div class="boss-kv-row"><span>Référence</span><strong><?= e($result['reference']) ?></strong></div>
                <div class="boss-kv-row"><span>Réseau &amp; Offre</span><strong><?= e($result['operator'] . ' — ' . $result['offer_name']) ?></strong></div>
                <div class="boss-kv-row"><span>Numéro bénéficiaire</span><strong><?= e($result['client_phone']) ?></strong></div>
                <div class="boss-kv-row"><span>Montant encaissé</span><strong style="color:#15803D"><?= formatMoney($result['amount']) ?></strong></div>
                <div class="boss-kv-row"><span>Coût débité</span><strong><?= formatMoney($result['cost']) ?></strong></div>
                <div class="boss-kv-row"><span>Marge nette Agence</span><strong style="color:#16A34A">+<?= formatMoney((int)$result['amount'] - (int)$result['cost']) ?></strong></div>
                <div class="boss-kv-row"><span>Paiement reçu</span><strong><?= e($result['payment_method']) ?></strong></div>
            </div>
            <div class="actions">
                <a href="/boss/nouvelle-transaction.php" class="btn btn-primary">
                    <span class="material-symbols-outlined">add_circle</span>
                    Nouvelle souscription
                </a>
                <a href="/boss/transaction-detail.php?id=<?= (int)$result['transaction_id'] ?>" class="btn btn-secondary">
                    <span class="material-symbols-outlined">visibility</span>
                    Voir le détail
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-error boss-shake" role="alert" data-dismissible style="margin-bottom:20px">
            <div class="alert-body">
                <span class="material-symbols-outlined">error</span>
                <div>
                    <strong>Souscription non effectuée</strong><br>
                    <?= nl2br(e($result['message'])) ?>
                </div>
            </div>
            <button type="button" class="alert-close" aria-label="Fermer"><span class="material-symbols-outlined" style="font-size:18px">close</span></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if (!$offers): ?>
    <div class="dashboard-panel">
        <div class="boss-error-state" style="margin-bottom:0">
            <div class="boss-error-state-info">
                <span class="material-symbols-outlined">inventory_2</span>
                <div>
                    <h3>Aucune offre active dans votre catalogue</h3>
                    <p>Activez des pass ou fixez vos prix de vente avant d’exécuter une souscription directe.</p>
                </div>
            </div>
            <a href="/boss/offres.php" class="btn btn-primary btn-sm">Configurer mes offres</a>
        </div>
    </div>
<?php else: ?>
    <form id="boss-tx-form"
          method="post"
          action="/boss/nouvelle-transaction.php"
          data-balance="<?= $accountBalance ?>"
          data-operator-config="<?= e(json_encode(Validator::operatorClientConfig(), JSON_UNESCAPED_UNICODE)) ?>">
        <?= csrf_field() ?>
        <?= idempotency_field() ?>
        <input type="hidden" id="boss-op-input" value="">
        <input type="hidden" id="boss-offer-input" name="offer_id" value="">

        <div class="boss-tx-workspace">
            <div class="boss-tx-flow">
                <!-- CADRE 1 : RÉSEAU -->
                <section class="boss-tx-card" id="boss-step-op">
                    <div class="boss-tx-card-head">
                        <div class="boss-tx-step-title">
                            <span class="boss-tx-step-num">1</span>
                            <div>
                                <h2>Choix du réseau / opérateur</h2>
                                <small>Sélectionnez l’opérateur pour filtrer les offres et contrôler le préfixe</small>
                            </div>
                        </div>
                        <span id="boss-op-status" class="badge badge-pending">À choisir</span>
                    </div>

                    <div class="boss-op-grid">
                        <?php foreach ($operators as $opKey => $op): $count = count($op['offers']); ?>
                            <button type="button"
                                    class="boss-op-card"
                                    data-boss-op="<?= e($opKey) ?>"
                                    data-op-label="<?= e($op['label']) ?>"
                                    <?= $count === 0 ? 'disabled' : '' ?>>
                                <div class="boss-op-card-top">
                                    <span class="boss-op-badge <?= e($op['class']) ?>"><?= e($op['short']) ?></span>
                                    <span style="font-size:12px;font-weight:800;color:#475569"><?= $count ?> offre(s)</span>
                                </div>
                                <div>
                                    <strong><?= e($op['label']) ?></strong>
                                    <span class="boss-op-prefixes">Préfixes : <?= e($op['prefixes']) ?></span>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- CADRE 2 : NUMÉRO CLIENT -->
                <section class="boss-tx-card" id="boss-step-phone">
                    <div class="boss-tx-card-head">
                        <div class="boss-tx-step-title">
                            <span class="boss-tx-step-num">2</span>
                            <div>
                                <h2>Numéro bénéficiaire (Côte d’Ivoire)</h2>
                                <small>10 chiffres obligatoires — détection automatique de l’opérateur</small>
                            </div>
                        </div>
                        <span id="boss-phone-status" class="badge badge-pending">En attente</span>
                    </div>

                    <div class="boss-phone-box">
                        <input type="tel"
                               id="boss-phone-input"
                               name="client_phone"
                               class="boss-phone-input-lg"
                               inputmode="tel"
                               autocomplete="tel"
                               placeholder="Ex : 07 01 02 03 04"
                               required>

                        <div id="boss-phone-detected" class="boss-detected-pill" hidden></div>

                        <div id="boss-phone-error" class="alert alert-error boss-shake" role="alert" style="margin:0" hidden>
                            <div class="alert-body">
                                <span class="material-symbols-outlined">warning</span>
                                <div id="boss-phone-error-text"></div>
                            </div>
                        </div>

                        <?php if ($recentPhones): ?>
                            <div>
                                <small style="display:block;font-size:11.5px;font-weight:700;color:#64748B;margin-bottom:6px">Numéros récents :</small>
                                <div class="boss-recent-chips">
                                    <?php foreach ($recentPhones as $rp): ?>
                                        <button type="button" class="boss-recent-chip" data-pick-phone="<?= e($rp) ?>">
                                            <span class="material-symbols-outlined" style="font-size:15px">history</span>
                                            <?= e($rp) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- CADRE 3 : OFFRES -->
                <section class="boss-tx-card" id="boss-step-offer">
                    <div class="boss-tx-card-head">
                        <div class="boss-tx-step-title">
                            <span class="boss-tx-step-num">3</span>
                            <div>
                                <h2>Offres disponibles</h2>
                                <small id="boss-offers-subtitle">Toutes les offres actives (filtre automatique selon le réseau)</small>
                            </div>
                        </div>
                        <span id="boss-offer-status" class="badge badge-pending">À choisir</span>
                    </div>

                    <div class="boss-offer-filter-row">
                        <input type="search" id="boss-offer-search" class="boss-offer-search" placeholder="Rechercher une offre (ex: 5 Go, Pass, MTN)...">
                        <button type="button" id="boss-offers-show-all" class="btn btn-secondary btn-sm" hidden>Tous les réseaux</button>
                    </div>

                    <div class="boss-offer-grid" id="boss-offer-grid">
                        <?php foreach ($offers as $o):
                            $opKey = (string)($o['_op_key'] ?? (Validator::normalizeOperatorKey((string)($o['operator'] ?? '')) ?? trim((string)($o['operator'] ?? 'Autre'))));
                            $price = (int)$o['price'];
                            $cost = (int)$o['cost'];
                            $margin = $price - $cost;
                            $overBalance = $cost > $accountBalance;
                        ?>
                            <button type="button"
                                    class="boss-offer-card<?= $overBalance ? ' is-over-balance' : '' ?>"
                                    data-boss-offer
                                    data-offer-id="<?= (int)$o['id'] ?>"
                                    data-operator="<?= e($opKey) ?>"
                                    data-offer-name="<?= e($o['name']) ?>"
                                    data-price="<?= $price ?>"
                                    data-cost="<?= $cost ?>"
                                    data-search="<?= e(strtolower($o['operator'] . ' ' . $o['name'] . ' ' . ($o['type'] ?? '') . ' ' . $price)) ?>">
                                <div class="boss-offer-top">
                                    <span class="boss-offer-type"><?= e($opKey . ' · ' . ($o['type'] ?? 'Pass')) ?></span>
                                    <?php if ($overBalance): ?>
                                        <span style="font-size:10.5px;font-weight:800;color:#DC2626">Solde insuffisant</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="boss-offer-name"><?= e($o['name']) ?></div>
                                    <?php if (!empty($o['description'])): ?>
                                        <div class="boss-offer-desc"><?= e($o['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="boss-offer-footer">
                                    <span class="boss-offer-price"><?= formatMoney($price) ?></span>
                                    <span class="boss-offer-margin">Coût <?= formatMoney($cost) ?> · Marge <?= ($margin >= 0 ? '+' : '') . formatMoney($margin) ?></span>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div id="boss-no-offers-msg" class="empty-state" style="padding:18px" hidden>
                        Aucune offre ne correspond à ce filtre.
                    </div>
                </section>

                <!-- CADRE 4 : PAIEMENT -->
                <section class="boss-tx-card is-complete" id="boss-step-pay">
                    <div class="boss-tx-card-head">
                        <div class="boss-tx-step-title">
                            <span class="boss-tx-step-num">4</span>
                            <div>
                                <h2>Moyen de paiement encaissé</h2>
                                <small>Comment le client a réglé l’agence</small>
                            </div>
                        </div>
                        <span class="badge badge-success">Prêt</span>
                    </div>

                    <div class="boss-pay-grid">
                        <?php
                        $methods = [
                            'Espèces' => 'payments',
                            'Wave' => 'qr_code',
                            'Orange Money' => 'smartphone',
                            'MTN MoMo' => 'smartphone',
                            'Moov Money' => 'smartphone',
                        ];
                        $firstMethod = true;
                        foreach ($methods as $label => $icon):
                            $pid = 'boss-pay-' . preg_replace('/\W+/', '-', strtolower($label));
                        ?>
                            <div class="boss-pay-pill">
                                <input type="radio" name="payment_method" id="<?= e($pid) ?>" value="<?= e($label) ?>" <?= $firstMethod ? 'checked' : '' ?>>
                                <label for="<?= e($pid) ?>">
                                    <span class="material-symbols-outlined" style="font-size:18px"><?= e($icon) ?></span>
                                    <span><?= e($label) ?></span>
                                </label>
                            </div>
                        <?php $firstMethod = false; endforeach; ?>
                    </div>
                </section>
            </div>

            <!-- COLONNE DROITE : RÉCAPITULATIF STICKY -->
            <aside class="boss-tx-sticky-summary" aria-label="Récapitulatif de la souscription">
                <h2>
                    <span class="material-symbols-outlined" style="color:#16A34A">receipt_long</span>
                    Récapitulatif en direct
                </h2>

                <div class="boss-kv-list" style="margin-bottom:16px">
                    <div class="boss-kv-row"><span>Réseau</span><strong id="recap-op">Non sélectionné</strong></div>
                    <div class="boss-kv-row"><span>Numéro client</span><strong id="recap-phone">—</strong></div>
                    <div class="boss-kv-row"><span>Offre</span><strong id="recap-offer">Non sélectionnée</strong></div>
                    <div class="boss-kv-row"><span>Paiement reçu</span><strong id="recap-pay">Espèces</strong></div>
                    <div class="boss-kv-row"><span>Montant à encaisser</span><strong id="recap-price" style="color:#15803D;font-size:16px">0 FCFA</strong></div>
                    <div class="boss-kv-row"><span>Coût débité du solde</span><strong id="recap-cost">0 FCFA</strong></div>
                    <div class="boss-kv-row"><span>Marge nette Agence</span><strong id="recap-margin" style="color:#16A34A">0 FCFA</strong></div>
                    <div class="boss-kv-row"><span>Solde après opération</span><strong id="recap-balance-after"><?= formatMoney($accountBalance) ?></strong></div>
                </div>

                <div id="recap-balance-warn" class="alert alert-error boss-shake" style="margin-bottom:14px" hidden>
                    <div class="alert-body">
                        <span class="material-symbols-outlined">account_balance_wallet</span>
                        <span>Solde Compte Général insuffisant pour le coût de cette offre.</span>
                    </div>
                </div>

                <button type="button" id="boss-tx-open-confirm" class="btn btn-primary" style="width:100%;min-height:50px;font-size:15px">
                    <span class="material-symbols-outlined">bolt</span>
                    Vérifier et exécuter
                </button>
            </aside>
        </div>
    </form>

    <!-- Popup de confirmation animée avant exécution -->
    <div id="boss-tx-confirm-modal" class="boss-modal" hidden>
        <div class="boss-modal-backdrop" data-tx-modal-close></div>
        <div class="boss-modal-card" role="dialog" aria-modal="true" aria-labelledby="boss-tx-modal-title">
            <h3 id="boss-tx-modal-title">Confirmer la souscription directe ?</h3>
            <p>Vérifiez ces informations avant le débit immédiat de votre Compte Général.</p>
            <div class="boss-kv-list" style="background:#F8FAFC;padding:14px;border-radius:12px;border:1px solid #E2E8F0;margin-bottom:18px">
                <div class="boss-kv-row"><span>Réseau</span><strong id="modal-op">-</strong></div>
                <div class="boss-kv-row"><span>Numéro client</span><strong id="modal-phone">-</strong></div>
                <div class="boss-kv-row"><span>Offre</span><strong id="modal-offer">-</strong></div>
                <div class="boss-kv-row"><span>Montant encaissé</span><strong id="modal-price" style="color:#15803D">-</strong></div>
                <div class="boss-kv-row"><span>Coût débité</span><strong id="modal-cost">-</strong></div>
                <div class="boss-kv-row"><span>Paiement</span><strong id="modal-pay">-</strong></div>
            </div>
            <div class="boss-modal-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-tx-modal-close>Modifier</button>
                <button type="button" id="boss-tx-confirm-submit" class="btn btn-primary btn-sm">
                    <span class="material-symbols-outlined" style="font-size:17px">check_circle</span>
                    Confirmer et envoyer
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var form = document.getElementById('boss-tx-form');
        if (!form) return;

        var opConfig = {};
        try { opConfig = JSON.parse(form.getAttribute('data-operator-config') || '{}'); } catch (e) {}
        var currentBalance = parseInt(form.getAttribute('data-balance') || '0', 10);

        var opInput = document.getElementById('boss-op-input');
        var offerInput = document.getElementById('boss-offer-input');
        var phoneInput = document.getElementById('boss-phone-input');
        var offerSearch = document.getElementById('boss-offer-search');
        var detectedEl = document.getElementById('boss-phone-detected');
        var phoneErrorEl = document.getElementById('boss-phone-error');
        var phoneErrorText = document.getElementById('boss-phone-error-text');
        var openConfirmBtn = document.getElementById('boss-tx-open-confirm');
        var modal = document.getElementById('boss-tx-confirm-modal');
        var confirmSubmitBtn = document.getElementById('boss-tx-confirm-submit');

        var opCards = Array.from(form.querySelectorAll('[data-boss-op]'));
        var offerCards = Array.from(form.querySelectorAll('[data-boss-offer]'));
        var payRadios = Array.from(form.querySelectorAll('input[name="payment_method"]'));

        var state = {
            operator: '',
            offerId: '',
            offerName: '',
            price: 0,
            cost: 0,
            payment: 'Espèces'
        };

        function formatFcfa(n) {
            return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
        }

        function extractLocal(raw) {
            var d = String(raw || '').replace(/\D+/g, '');
            if (d.indexOf('00225') === 0 && d.length >= 13) return d.slice(5);
            if (d.indexOf('225') === 0 && d.length >= 11) return d.slice(3);
            return d;
        }

        function detectOp(raw) {
            var local = extractLocal(raw);
            if (local.length < 2) return null;
            var p = local.slice(0, 2);
            for (var k of Object.keys(opConfig)) {
                if ((opConfig[k].prefixes || []).indexOf(p) !== -1) return k;
            }
            return null;
        }

        function setStepBadge(id, done, text) {
            var el = document.getElementById(id);
            if (!el) return;
            el.className = 'badge ' + (done ? 'badge-success' : 'badge-pending');
            el.textContent = text;
        }

        function selectOperator(opKey, preserveOffer) {
            state.operator = opKey || '';
            opInput.value = state.operator;
            opCards.forEach(function (c) {
                c.classList.toggle('selected', c.getAttribute('data-boss-op') === state.operator);
            });
            var step1 = document.getElementById('boss-step-op');
            if (step1) step1.classList.toggle('is-complete', !!state.operator);
            setStepBadge('boss-op-status', !!state.operator, state.operator || 'À choisir');

            var subTitle = document.getElementById('boss-offers-subtitle');
            if (subTitle) {
                subTitle.textContent = state.operator
                    ? 'Offres actives pour ' + state.operator
                    : 'Toutes les offres actives (filtre automatique selon le réseau)';
            }
            var showAllBtn = document.getElementById('boss-offers-show-all');
            if (showAllBtn) {
                showAllBtn.hidden = !state.operator;
            }

            if (!preserveOffer && state.offerId) {
                var selectedCard = offerCards.find(function (c) { return c.getAttribute('data-offer-id') === state.offerId; });
                if (selectedCard && state.operator && selectedCard.getAttribute('data-operator') !== state.operator) {
                    clearOffer();
                }
            }
            filterOffers();
            checkPhone();
            updateRecap();
        }

        function clearOffer() {
            state.offerId = '';
            state.offerName = '';
            state.price = 0;
            state.cost = 0;
            offerInput.value = '';
            offerCards.forEach(function (c) { c.classList.remove('selected'); });
            var step3 = document.getElementById('boss-step-offer');
            if (step3) step3.classList.remove('is-complete');
            setStepBadge('boss-offer-status', false, 'À choisir');
        }

        function filterOffers() {
            var q = (offerSearch ? offerSearch.value : '').trim().toLowerCase();
            var visibleCount = 0;
            offerCards.forEach(function (card) {
                var matchOp = !state.operator || card.getAttribute('data-operator') === state.operator;
                var matchSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
                var show = matchOp && matchSearch;
                card.style.display = show ? 'flex' : 'none';
                if (show) visibleCount++;
            });
            var emptyMsg = document.getElementById('boss-no-offers-msg');
            if (emptyMsg) emptyMsg.hidden = visibleCount > 0;
        }

        function checkPhone() {
            var raw = (phoneInput.value || '').replace(/\s+/g, '');
            var local = extractLocal(raw);
            var detected = detectOp(raw);
            var validFormat = /^0[0-9]{9}$/.test(local);

            if (detected && opConfig[detected]) {
                var labelDet = opConfig[detected].label || detected;
                var html = '<span>Opérateur détecté : <strong>' + labelDet + '</strong></span>';
                if (state.operator && state.operator !== detected) {
                    html += '<button type="button" class="btn btn-secondary btn-sm" id="boss-switch-op-btn" style="padding:4px 10px;min-height:28px;font-size:11.5px">Basculer vers ' + detected + '</button>';
                }
                detectedEl.innerHTML = html;
                detectedEl.hidden = false;
                var sw = document.getElementById('boss-switch-op-btn');
                if (sw) {
                    sw.addEventListener('click', function () { selectOperator(detected, false); });
                }
                if (!state.operator) {
                    selectOperator(detected, true);
                }
            } else {
                detectedEl.hidden = true;
            }

            if (state.operator && local.length >= 2 && detected !== state.operator) {
                var chosenLabel = (opConfig[state.operator] && opConfig[state.operator].label) || state.operator;
                phoneErrorText.innerHTML = 'Ce numéro ne correspond pas à l’opérateur <strong>' + chosenLabel + '</strong>. Veuillez vérifier le numéro ou changer d’opérateur.';
                phoneErrorEl.hidden = false;
                phoneInput.classList.add('is-invalid');
                document.getElementById('boss-step-phone').classList.remove('is-complete');
                setStepBadge('boss-phone-status', false, 'Invalide');
                updateRecap();
                return false;
            }

            phoneErrorEl.hidden = true;
            phoneInput.classList.remove('is-invalid');
            var okPhone = validFormat && (!state.operator || detected === state.operator);
            document.getElementById('boss-step-phone').classList.toggle('is-complete', okPhone);
            setStepBadge('boss-phone-status', okPhone, okPhone ? 'Vérifié' : 'À saisir');
            updateRecap();
            return okPhone;
        }

        function updateRecap() {
            var checkedPay = payRadios.find(function (r) { return r.checked; });
            state.payment = checkedPay ? checkedPay.value : 'Espèces';

            var margin = state.price - state.cost;
            var projected = currentBalance - state.cost;

            document.getElementById('recap-op').textContent = state.operator || 'Non sélectionné';
            document.getElementById('recap-phone').textContent = (phoneInput.value || '').trim() || '—';
            document.getElementById('recap-offer').textContent = state.offerName || 'Non sélectionnée';
            document.getElementById('recap-pay').textContent = state.payment;
            document.getElementById('recap-price').textContent = formatFcfa(state.price);
            document.getElementById('recap-cost').textContent = formatFcfa(state.cost);
            var mEl = document.getElementById('recap-margin');
            mEl.textContent = (margin >= 0 ? '+' : '') + formatFcfa(margin);
            mEl.style.color = margin >= 0 ? '#16A34A' : '#DC2626';

            var balAfterEl = document.getElementById('recap-balance-after');
            balAfterEl.textContent = formatFcfa(projected);
            balAfterEl.style.color = projected < 0 ? '#DC2626' : '#0B2239';
            document.getElementById('recap-balance-warn').hidden = projected >= 0;
        }

        opCards.forEach(function (card) {
            card.addEventListener('click', function () {
                if (card.disabled) return;
                selectOperator(card.getAttribute('data-boss-op'), false);
            });
        });

        offerCards.forEach(function (card) {
            card.addEventListener('click', function () {
                var id = card.getAttribute('data-offer-id');
                var op = card.getAttribute('data-operator');
                state.offerId = id;
                state.offerName = card.getAttribute('data-offer-name');
                state.price = parseInt(card.getAttribute('data-price') || '0', 10);
                state.cost = parseInt(card.getAttribute('data-cost') || '0', 10);
                offerInput.value = id;

                offerCards.forEach(function (c) { c.classList.toggle('selected', c === card); });
                document.getElementById('boss-step-offer').classList.add('is-complete');
                setStepBadge('boss-offer-status', true, 'Sélectionnée');

                if (op && state.operator !== op) {
                    selectOperator(op, true);
                } else {
                    updateRecap();
                }
            });
        });

        form.querySelectorAll('[data-pick-phone]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                phoneInput.value = chip.getAttribute('data-pick-phone');
                checkPhone();
            });
        });

        if (offerSearch) {
            offerSearch.addEventListener('input', filterOffers);
        }
        var showAllBtn = document.getElementById('boss-offers-show-all');
        if (showAllBtn) {
            showAllBtn.addEventListener('click', function () {
                if (offerSearch) offerSearch.value = '';
                selectOperator('', true);
            });
        }
        phoneInput.addEventListener('input', checkPhone);
        payRadios.forEach(function (r) { r.addEventListener('change', updateRecap); });

        function validateReady() {
            var raw = (phoneInput.value || '').replace(/\s+/g, '');
            var local = extractLocal(raw);
            if (!/^0[0-9]{9}$/.test(local)) {
                window.showBossToast('Saisissez un numéro Côte d’Ivoire valide (10 chiffres).', 'error');
                phoneInput.focus();
                return false;
            }
            if (!checkPhone()) {
                window.showBossToast('Le numéro ne correspond pas au réseau sélectionné.', 'error');
                phoneInput.focus();
                return false;
            }
            if (!state.offerId) {
                window.showBossToast('Veuillez sélectionner une offre à activer.', 'error');
                document.getElementById('boss-step-offer').scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            if (currentBalance < state.cost) {
                window.showBossToast('Solde Compte Général insuffisant pour cette offre.', 'error');
                return false;
            }
            return true;
        }

        openConfirmBtn.addEventListener('click', function () {
            if (!validateReady()) return;
            document.getElementById('modal-op').textContent = state.operator || '-';
            document.getElementById('modal-phone').textContent = (phoneInput.value || '').trim();
            document.getElementById('modal-offer').textContent = state.offerName;
            document.getElementById('modal-price').textContent = formatFcfa(state.price);
            document.getElementById('modal-cost').textContent = formatFcfa(state.cost);
            document.getElementById('modal-pay').textContent = state.payment;
            modal.hidden = false;
        });

        modal.querySelectorAll('[data-tx-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () { modal.hidden = true; });
        });

        confirmSubmitBtn.addEventListener('click', function () {
            confirmSubmitBtn.disabled = true;
            confirmSubmitBtn.innerHTML = '<span class="material-symbols-outlined">hourglass_top</span> Exécution...';
            modal.hidden = true;
            form.submit();
        });

        filterOffers();
        updateRecap();
    })();
    </script>
<?php endif; ?>

<?php bossLayoutEnd(); ?>
