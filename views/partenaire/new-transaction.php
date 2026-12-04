<?php
partenaireLayoutStart('Nouvelle Transaction', 'transaction', '/partenaire/index.php');

$operators = [
    'MTN' => ['label' => 'MTN Côte d’Ivoire', 'desc' => 'Pass Internet, Voix & Unités MTN', 'class' => 'mtn', 'short' => 'MTN', 'offers' => []],
    'Orange' => ['label' => 'Orange Côte d’Ivoire', 'desc' => 'Pass Data, Appels & Mix Orange', 'class' => 'orange', 'short' => 'OM', 'offers' => []],
    'Moov' => ['label' => 'Moov Africa CI', 'desc' => 'Forfaits Data & Voix Moov', 'class' => 'moov', 'short' => 'MOOV', 'offers' => []],
];

foreach ($offers as $offer) {
    $opRaw = trim((string)($offer['operator'] ?? 'Autre'));
    $matchedKey = null;
    foreach (array_keys($operators) as $key) {
        if (strcasecmp($opRaw, $key) === 0 || stripos($opRaw, $key) !== false) {
            $matchedKey = $key;
            break;
        }
    }
    if ($matchedKey === null) {
        if (!isset($operators[$opRaw])) {
            $operators[$opRaw] = [
                'label' => $opRaw,
                'desc' => 'Offres ' . $opRaw,
                'class' => 'other',
                'short' => strtoupper(substr($opRaw, 0, 4)),
                'offers' => [],
            ];
        }
        $matchedKey = $opRaw;
    }
    $offer['_operator_group'] = $matchedKey;
    $operators[$matchedKey]['offers'][] = $offer;
}
?>

<?php if ($result): ?>
    <?php if (!empty($result['success'])): ?>
        <section class="p-result-screen success">
            <svg class="p-checkmark-svg" viewBox="0 0 80 80" aria-hidden="true">
                <circle class="p-checkmark-circle" cx="40" cy="40" r="35"/>
                <path class="p-checkmark-check" d="M24 41 L35 52 L56 29"/>
            </svg>
            <h2>Transaction réussie !</h2>
            <p>La vente a été exécutée et votre plafond a été mis à jour.</p>

            <div class="p-card" style="text-align:left;margin-bottom:16px">
                <div class="p-summary-list">
                    <div class="p-summary-row">
                        <span>Référence</span>
                        <strong><?= e($result['reference']) ?></strong>
                    </div>
                    <div class="p-summary-row">
                        <span>Opérateur & Offre</span>
                        <strong><?= e(($result['operator'] ?? '') . ' — ' . ($result['offer_name'] ?? '')) ?></strong>
                    </div>
                    <div class="p-summary-row">
                        <span>Numéro client</span>
                        <strong><?= e($result['client_phone'] ?? '') ?></strong>
                    </div>
                    <div class="p-summary-row">
                        <span>Montant encaissé</span>
                        <strong style="color:var(--p-accent-dark);font-size:17px"><?= formatMoney($result['amount'] ?? 0) ?></strong>
                    </div>
                    <div class="p-summary-row">
                        <span>Paiement client</span>
                        <strong><?= e($result['payment_method'] ?? 'Espèces') ?></strong>
                    </div>
                    <div class="p-summary-row">
                        <span>Commission gagnée</span>
                        <strong style="color:var(--p-accent)">+<?= formatMoney($result['commission_amount'] ?? 0) ?></strong>
                    </div>
                </div>
            </div>

            <div style="display:grid;gap:10px">
                <a href="/partenaire/nouvelle-transaction.php" class="p-btn p-btn-accent">
                    <span class="material-symbols-outlined">add_circle</span>
                    Nouvelle transaction
                </a>
                <?php if (!empty($result['transaction_id'])): ?>
                <a href="/partenaire/transaction-detail.php?id=<?= (int)$result['transaction_id'] ?>" class="p-btn p-btn-secondary">
                    <span class="material-symbols-outlined">receipt_long</span>
                    Voir le reçu détaillé
                </a>
                <?php endif; ?>
                <a href="/partenaire/index.php" class="p-btn p-btn-primary">
                    <span class="material-symbols-outlined">home</span>
                    Retour à l’accueil
                </a>
            </div>
        </section>
    <?php else: ?>
        <section class="p-result-screen error">
            <div class="p-error-circle">
                <span class="material-symbols-outlined">close</span>
            </div>
            <h2>Transaction échouée</h2>
            <p><?= nl2br(e($result['message'])) ?></p>

            <div style="display:grid;gap:10px">
                <a href="/partenaire/nouvelle-transaction.php" class="p-btn p-btn-primary">
                    <span class="material-symbols-outlined">refresh</span>
                    Réessayer
                </a>
                <?php if (($result['error_type'] ?? '') === 'ceiling'): ?>
                <a href="/partenaire/mon-plafond.php" class="p-btn p-btn-secondary">
                    <span class="material-symbols-outlined">speed</span>
                    Consulter mon plafond
                </a>
                <?php endif; ?>
                <a href="/partenaire/index.php" class="p-btn p-btn-secondary">
                    <span class="material-symbols-outlined">home</span>
                    Retour à l’accueil
                </a>
            </div>
        </section>
    <?php endif; ?>
<?php else: ?>

    <div class="p-card" style="padding:12px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px">
        <div style="display:flex;align-items:center;gap:8px">
            <span class="material-symbols-outlined" style="color:var(--p-primary)">account_balance_wallet</span>
            <span style="font-size:13px;font-weight:700;color:var(--p-text-secondary)">Plafond du jour restant</span>
        </div>
        <strong style="font-size:15px;font-weight:800;color:<?= $ceiling['remaining_daily'] > 0 ? 'var(--p-accent-dark)' : 'var(--p-danger)' ?>">
            <?= formatMoney($ceiling['remaining_daily']) ?>
        </strong>
    </div>

    <?php if (!$offers): ?>
        <div class="p-card p-empty">
            <span class="material-symbols-outlined">local_offer</span>
            <strong>Aucune offre disponible</strong>
            <span>Votre Boss n’a activé aucune offre pour le moment. Contactez-le pour commencer à vendre.</span>
        </div>
    <?php else: ?>

    <div id="tx-wizard"
         data-comm-rate="<?= e((string)($partnerRule['commission_rate'] ?? 0)) ?>"
         data-comm-fixed="<?= (int)($partnerRule['commission_fixed_amount'] ?? 0) ?>"
         data-operator-config="<?= e(json_encode(Validator::operatorClientConfig(), JSON_UNESCAPED_UNICODE)) ?>">

        <div class="p-stepper" aria-label="Progression">
            <span class="p-step-pill active"></span>
            <span class="p-step-pill"></span>
            <span class="p-step-pill"></span>
            <span class="p-step-pill"></span>
        </div>

        <form id="tx-wizard-form" method="post" action="/partenaire/nouvelle-transaction.php">
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <input type="hidden" id="tx-operator-input" value="">
            <input type="hidden" name="offer_id" id="tx-offer-input" value="" required>

            <!-- ÉTAPE 1 : RÉSEAU / OPÉRATEUR -->
            <section class="p-wizard-step active" data-step="1">
                <div class="p-step-header">
                    <div>
                        <span>Étape 1 sur 4</span>
                        <h2>Choisissez le réseau</h2>
                    </div>
                </div>
                <div class="p-operator-grid">
                    <?php foreach ($operators as $opKey => $op): $count = count($op['offers']); ?>
                        <button type="button"
                                class="p-operator-card"
                                data-operator-btn="<?= e($opKey) ?>"
                                <?= $count === 0 ? 'disabled' : '' ?>>
                            <span class="p-operator-logo <?= e($op['class']) ?>"><?= e($op['short']) ?></span>
                            <span class="p-operator-meta">
                                <strong><?= e($op['label']) ?></strong>
                                <span><?= $count > 0 ? $count . ' offre(s) disponible(s)' : 'Aucune offre activée' ?></span>
                            </span>
                            <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ÉTAPE 2 : NUMÉRO CLIENT & VÉRIFICATION -->
            <section class="p-wizard-step" data-step="2">
                <div class="p-step-header">
                    <div>
                        <span>Étape 2 sur 4 • <strong id="tx-selected-op-label" style="color:var(--p-primary)"></strong></span>
                        <h2>Numéro du client</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-prev-step="1">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Réseau
                    </button>
                </div>

                <div class="p-card">
                    <div class="p-field" style="margin-bottom:10px">
                        <label for="tx-phone-input">Téléphone bénéficiaire (Côte d’Ivoire : 10 chiffres)</label>
                        <div class="p-phone-input-wrap">
                            <input type="tel"
                                   id="tx-phone-input"
                                   name="client_phone"
                                   class="p-input p-phone-big"
                                   inputmode="tel"
                                   autocomplete="tel"
                                   placeholder="07 01 02 03 04"
                                   value="<?= e($preselectedPhone) ?>"
                                   required>
                            <button type="button" id="tx-contacts-btn" class="p-contacts-btn" title="Choisir dans mes contacts">
                                <span class="material-symbols-outlined" style="font-size:22px">contacts</span>
                                <span>Contacts</span>
                            </button>
                        </div>
                        <div id="tx-phone-detected" class="p-detected-op-row" hidden></div>
                    </div>

                    <div id="tx-phone-op-error" class="p-alert p-alert-error" role="alert" style="margin-top:10px;margin-bottom:4px" hidden>
                        <span class="material-symbols-outlined">error</span>
                        <div id="tx-phone-op-error-text"></div>
                    </div>

                    <?php if (!empty($recentContacts)): ?>
                        <div style="margin-top:12px">
                            <small style="display:block;font-size:12px;font-weight:700;color:var(--p-text-muted);margin-bottom:8px">Numéros récents</small>
                            <div class="p-chip-row" style="margin-bottom:0">
                                <?php foreach ($recentContacts as $rc): ?>
                                    <button type="button" class="p-chip" data-quick-phone="<?= e($rc['phone']) ?>">
                                        <span class="material-symbols-outlined" style="font-size:16px">history</span>
                                        <?= e($rc['phone']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="button" id="tx-step2-next" class="p-btn p-btn-primary">
                    Vérifier et choisir l’offre
                    <span class="material-symbols-outlined">arrow_forward</span>
                </button>
            </section>

            <!-- ÉTAPE 3 : OFFRE -->
            <section class="p-wizard-step" data-step="3">
                <div class="p-step-header">
                    <div>
                        <span>Étape 3 sur 4</span>
                        <h2>Choisissez l’offre</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-prev-step="2">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Numéro
                    </button>
                </div>

                <div class="p-alert p-alert-info" id="tx-step3-phone-pill" style="margin-bottom:14px"></div>

                <div class="p-offer-grid">
                    <?php foreach ($offers as $offer):
                        $opGroup = $offer['_operator_group'] ?? $offer['operator'];
                        foreach ($operators as $k => $opInfo) {
                            if (strcasecmp($offer['operator'], $k) === 0 || stripos($offer['operator'], $k) !== false) {
                                $opGroup = $k;
                                break;
                            }
                        }
                    ?>
                        <button type="button"
                                class="p-offer-card"
                                data-offer-card
                                data-operator="<?= e($opGroup) ?>"
                                data-offer-id="<?= (int)$offer['id'] ?>"
                                data-offer-name="<?= e($offer['name']) ?>"
                                data-offer-price="<?= (int)$offer['price'] ?>">
                            <div class="p-offer-info">
                                <span class="p-offer-type"><?= e($offer['type'] ?? 'offre') ?></span>
                                <strong><?= e($offer['name']) ?></strong>
                                <?php if (!empty($offer['description'])): ?>
                                    <small><?= e($offer['description']) ?></small>
                                <?php endif; ?>
                            </div>
                            <span class="p-offer-price"><?= formatMoney($offer['price']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div id="tx-no-offers" class="p-card p-empty" hidden>
                    <span class="material-symbols-outlined">inventory_2</span>
                    <strong>Aucune offre pour cet opérateur</strong>
                </div>
            </section>

            <!-- ÉTAPE 4 : RÉCAPITULATIF & PAIEMENT -->
            <section class="p-wizard-step" data-step="4">
                <div class="p-step-header">
                    <div>
                        <span>Étape 4 sur 4</span>
                        <h2>Confirmer la vente</h2>
                    </div>
                    <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-prev-step="3">
                        <span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Offre
                    </button>
                </div>

                <div class="p-card">
                    <div class="p-summary-list">
                        <div class="p-summary-row">
                            <span>Opérateur</span>
                            <strong id="sum-operator">-</strong>
                        </div>
                        <div class="p-summary-row">
                            <span>Offre choisie</span>
                            <strong id="sum-offer">-</strong>
                        </div>
                        <div class="p-summary-row">
                            <span>Numéro du client</span>
                            <strong id="sum-phone" style="font-size:16px;color:var(--p-primary)">-</strong>
                        </div>
                        <div class="p-summary-row">
                            <span>Montant à encaisser</span>
                            <strong id="sum-amount" style="font-size:19px;color:var(--p-accent-dark)">0 FCFA</strong>
                        </div>
                        <div class="p-summary-row">
                            <span>Votre commission estimée</span>
                            <strong id="sum-commission" style="color:var(--p-accent)">0 FCFA</strong>
                        </div>
                    </div>
                </div>

                <div class="p-card">
                    <label style="display:block;font-size:13.5px;font-weight:800;color:var(--p-primary);margin-bottom:10px">
                        Comment le client a-t-il payé ?
                    </label>
                    <div class="p-pay-grid" style="margin-bottom:0">
                        <?php
                        $methods = [
                            'Espèces' => 'payments',
                            'Wave' => 'qr_code',
                            'Orange Money' => 'smartphone',
                            'MTN MoMo' => 'smartphone',
                            'Moov Money' => 'smartphone',
                        ];
                        $first = true;
                        foreach ($methods as $label => $icon):
                        ?>
                            <div class="p-pay-option">
                                <input type="radio"
                                       name="payment_method"
                                       id="pay-<?= e(preg_replace('/\W+/', '-', strtolower($label))) ?>"
                                       value="<?= e($label) ?>"
                                       <?= $first ? 'checked' : '' ?>>
                                <label class="p-pay-label" for="pay-<?= e(preg_replace('/\W+/', '-', strtolower($label))) ?>">
                                    <span class="material-symbols-outlined" style="font-size:20px;color:var(--p-primary)"><?= e($icon) ?></span>
                                    <span><?= e($label) ?></span>
                                </label>
                            </div>
                        <?php $first = false; endforeach; ?>
                    </div>
                </div>

                <div style="display:grid;gap:10px">
                    <button type="submit" id="tx-submit-btn" class="p-btn p-btn-accent" style="min-height:58px;font-size:17px">
                        <span class="material-symbols-outlined">check_circle</span>
                        Valider la vente
                    </button>
                    <a href="/partenaire/nouvelle-transaction.php" class="p-btn p-btn-danger-soft">
                        <span class="material-symbols-outlined">close</span>
                        Annuler avant traitement
                    </a>
                </div>
            </section>
        </form>
    </div>

    <!-- Bottom sheet fallback pour Contacts / Clients parrainés -->
    <div id="tx-contacts-sheet" class="p-sheet" hidden>
        <div class="p-sheet-backdrop" data-close-sheet></div>
        <div class="p-sheet-panel">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <strong style="font-size:17px;color:var(--p-primary)">Sélectionner un contact</strong>
                <button type="button" class="p-btn p-btn-secondary p-btn-sm" data-close-sheet>Fermer</button>
            </div>
            <?php if (empty($referredClients) && empty($recentContacts)): ?>
                <div class="p-empty" style="padding:20px">
                    <span class="material-symbols-outlined">contacts</span>
                    <strong>Aucun contact enregistré</strong>
                    <span>Saisissez le numéro directement ou inscrivez vos clients dans « Mes clients ».</span>
                </div>
            <?php else: ?>
                <div class="p-list">
                    <?php foreach ($referredClients as $cl): ?>
                        <button type="button" class="p-tx-card" style="width:100%;text-align:left;cursor:pointer" data-pick-contact="<?= e($cl['phone']) ?>">
                            <div class="p-tx-left">
                                <span class="p-op-badge"><?= e(strtoupper(substr($cl['name'], 0, 2))) ?></span>
                                <div class="p-tx-info">
                                    <strong><?= e($cl['name']) ?></strong>
                                    <span><?= e($cl['phone']) ?></span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined" style="color:var(--p-accent)">add_circle</span>
                        </button>
                    <?php endforeach; ?>
                    <?php foreach ($recentContacts as $rc): ?>
                        <button type="button" class="p-tx-card" style="width:100%;text-align:left;cursor:pointer" data-pick-contact="<?= e($rc['phone']) ?>">
                            <div class="p-tx-left">
                                <span class="p-op-badge"><span class="material-symbols-outlined" style="font-size:18px">history</span></span>
                                <div class="p-tx-info">
                                    <strong>Client récent</strong>
                                    <span><?= e($rc['phone']) ?></span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined" style="color:var(--p-accent)">add_circle</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php endif; ?>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
