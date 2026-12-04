<?php
clientLayoutStart('Paiement', 'payment', '/client/souscrire.php');
$needsAgencyChoice = empty($client['boss_id']) || (isset($sponsorCapable) && $sponsorCapable && empty($sponsorCapable['capable']));
$debugMode = (getenv('APP_DEBUG') === 'true') || (getenv('APP_ENV') ?: 'local') === 'local';
?>

<?php if (!$offers && empty($selectedOffer)): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">inventory_2</span>
        <strong>Aucune offre disponible</strong>
        <span>Revenez plus tard ou rattachez un code promo partenaire.</span>
        <a href="/client/code-promo.php" class="p-btn p-btn-primary" style="margin-top:16px">Entrer un code promo</a>
    </div>
<?php else: ?>
    <form id="client-pay-form"
          method="post"
          action="/client/paiement.php"
          data-operator-config="<?= e(json_encode(Validator::operatorClientConfig(), JSON_UNESCAPED_UNICODE)) ?>"
          data-offer-operator="<?= e((string)($selectedOffer['operator'] ?? '')) ?>">
        <?= csrf_field() ?>
        <?= idempotency_field() ?>
        <input type="hidden" name="action" value="pay_now">

        <div class="p-card">
            <div class="p-field" style="margin-bottom:0">
                <label for="pay-offer-select">Offre sélectionnée</label>
                <select name="offer_id" id="pay-offer-select" class="p-select" required>
                    <?php foreach ($offers as $o): ?>
                        <option value="<?= (int)$o['id'] ?>"
                                data-price="<?= (int)$o['price'] ?>"
                                data-operator="<?= e($o['operator']) ?>"
                                <?= ($selectedOffer && (int)$selectedOffer['id'] === (int)$o['id']) ? 'selected' : '' ?>>
                            <?= e($o['operator'] . ' — ' . $o['name'] . ' (' . formatMoney($o['price']) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="p-card">
            <div class="p-field" style="margin-bottom:6px">
                <label for="client-recipient-phone">Numéro à recharger (Côte d’Ivoire)</label>
                <input id="client-recipient-phone"
                       name="client_phone"
                       type="tel"
                       class="p-input p-phone-big"
                       inputmode="tel"
                       autocomplete="tel"
                       placeholder="07 01 02 03 04"
                       value="<?= e($recipientPhone) ?>"
                       required>
                <div id="client-phone-detected" class="p-detected-op-row" hidden></div>
            </div>
            <p id="client-phone-check-feedback"
               class="p-alert <?= !empty($phoneValidationError) ? 'p-alert-error' : 'p-alert-info' ?>"
               style="margin-top:10px;margin-bottom:0"
               role="status"
               aria-live="polite">
                <?= e($phoneValidationMessage ?: 'Saisissez le numéro pour vérifier la compatibilité avec l’opérateur de l’offre.') ?>
            </p>
        </div>

        <?php if ($needsAgencyChoice): ?>
            <div class="p-card">
                <div class="p-field" style="margin-bottom:0">
                    <label for="pay-boss-select">Agence de traitement</label>
                    <?php if (isset($sponsorCapable) && $sponsorCapable && empty($sponsorCapable['capable'])): ?>
                        <div class="p-alert p-alert-warning" style="margin-bottom:10px">
                            <span class="material-symbols-outlined">info</span>
                            <div>Votre agence habituelle est indisponible (<?= e($sponsorCapable['reason'] ?? 'rupture de solde') ?>). Sélectionnez une autre agence :</div>
                        </div>
                    <?php endif; ?>
                    <select name="boss_id" id="pay-boss-select" class="p-select" required>
                        <option value="">Choisir une agence disponible...</option>
                        <?php foreach ($capableAgencies as $ag): ?>
                            <option value="<?= (int)$ag['boss_id'] ?>"<?= (int)$chosenBossId === (int)$ag['boss_id'] ? ' selected' : '' ?>>
                                <?= e($ag['agency_name'] . (!empty($ag['city']) ? ' — ' . $ag['city'] : '') . ' (' . formatMoney($ag['sale_price']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php else: ?>
            <input type="hidden" name="boss_id" value="<?= (int)$chosenBossId ?>">
        <?php endif; ?>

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
                               id="cpay-<?= e(preg_replace('/\W+/', '-', strtolower($mLabel))) ?>"
                               value="<?= e($mLabel) ?>"
                               <?= $first ? 'checked' : '' ?>>
                        <label class="p-pay-label" for="cpay-<?= e(preg_replace('/\W+/', '-', strtolower($mLabel))) ?>">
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

        <button type="submit" id="client-pay-btn" class="p-btn p-btn-accent" style="min-height:58px;font-size:17px">
            <span class="material-symbols-outlined">lock</span>
            <span id="client-pay-btn-text">
                Payer <?= $selectedOffer ? formatMoney($selectedOffer['price']) : '' ?>
            </span>
        </button>
    </form>

    <a href="/client/souscrire.php<?= $selectedOffer ? '?offer_id=' . (int)$selectedOffer['id'] : '' ?>" class="p-btn p-btn-secondary" style="margin-top:10px">
        <span class="material-symbols-outlined">tune</span>
        Parcours guidé étape par étape
    </a>
<?php endif; ?>

<?php clientLayoutEnd(); ?>
