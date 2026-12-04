<?php clientAuthLayoutStart('Inscription Client', 'Créez votre compte en 30 secondes avec votre numéro +225'); ?>

<div class="auth-role-tabs" aria-label="Type de compte">
    <a href="/auth/register.php" class="auth-role-tab">Boss</a>
    <a href="/client/register.php" class="auth-role-tab active">Client</a>
    <a href="/partenaire/register.php" class="auth-role-tab">Partenaire</a>
</div>

<h2>Inscription rapide Client</h2>
<p class="c-auth-sub">Votre numéro de téléphone sert directement d’identifiant.</p>

<?php if (!empty($promoPartner)): ?>
    <div class="p-alert p-alert-success">
        <span class="material-symbols-outlined">verified</span>
        <div>Code promo <strong><?= e($promoPartner['promo_code']) ?></strong> reconnu — parrainé par <strong><?= e($promoPartner['name']) ?></strong>.</div>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="p-alert p-alert-error">
        <span class="material-symbols-outlined">error</span>
        <div><?= e($error) ?></div>
    </div>
<?php endif; ?>

<?php if (($step ?? 'form') === 'otp'): ?>
    <div style="background:#F8FAFC;border:1.5px solid var(--p-border);border-radius:14px;padding:16px;margin-bottom:14px">
        <p style="margin:0 0 6px;font-size:14px;font-weight:800;color:var(--p-primary)">
            Vérification SMS : <?= e($otpPhone ?? '') ?>
        </p>
        <p style="margin:0 0 12px;font-size:13px;color:var(--p-text-secondary)">
            Saisissez le code OTP à 6 chiffres pour activer votre compte client.
        </p>
        <?php if (!empty($demoOtp)): ?>
            <div class="p-alert p-alert-info">
                <span class="material-symbols-outlined">sms</span>
                <div>Code SMS de vérification : <strong style="letter-spacing:.14em"><?= e($demoOtp) ?></strong></div>
            </div>
        <?php endif; ?>
        <form method="post" action="/client/register.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify_otp">
            <div class="p-field">
                <label for="cl-otp">Code OTP (6 chiffres)</label>
                <input type="text" id="cl-otp" name="otp_code" class="p-input otp-code-input" inputmode="numeric" maxlength="6" required placeholder="000000" autofocus>
            </div>
            <button type="submit" class="p-btn p-btn-accent">
                <span class="material-symbols-outlined">verified</span>
                Valider mon numéro
            </button>
        </form>
        <div style="display:flex;justify-content:space-between;margin-top:12px">
            <form method="post" action="/client/register.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend_otp">
                <button type="submit" style="border:0;background:none;color:var(--p-primary);font-weight:700;font-size:13px;cursor:pointer">Renvoyer le code</button>
            </form>
            <form method="post" action="/client/register.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="back_to_form">
                <button type="submit" style="border:0;background:none;color:var(--p-text-muted);font-weight:700;font-size:13px;cursor:pointer">Modifier</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <form method="post" action="/client/register.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_form">

        <div class="p-field">
            <label for="reg-phone-display">Numéro de téléphone (+225) *</label>
            <div class="ci-phone-group">
                <span class="ci-phone-prefix">🇨🇮 +225</span>
                <input type="tel" id="reg-phone-display" data-ci-phone="phone" class="p-input" inputmode="tel" required placeholder="07 01 02 03 04" value="<?= e(preg_replace('/^\+?225/', '', $phone)) ?>">
            </div>
        </div>

        <div class="p-field">
            <label for="reg-name">Nom complet *</label>
            <input type="text" id="reg-name" name="name" class="p-input" required maxlength="100" placeholder="Ex : Kouadio Jean" value="<?= e($name) ?>">
        </div>

        <div class="promo-highlight-box">
            <div class="p-field" style="margin-bottom:0">
                <label for="reg-promo">
                    <span class="material-symbols-outlined" style="font-size:18px">confirmation_number</span>
                    Code Promo Partenaire (facultatif)
                </label>
                <input type="text" id="reg-promo" name="promo_code" class="p-input" style="text-transform:uppercase;letter-spacing:.1em;font-weight:800" maxlength="30" placeholder="Ex : AWA2026" value="<?= e($promoCode) ?>">
            </div>
        </div>

        <?php if (!empty($companies)): ?>
            <div class="p-field">
                <label for="reg-boss">Entreprise / Agence dans le SaaS (facultatif)</label>
                <select id="reg-boss" name="boss_id" class="p-select">
                    <option value="">Aucune / Attribution automatique</option>
                    <?php foreach ($companies as $comp):
                        $compName = trim((string)($comp['business_name'] ?? '')) !== '' ? (string)$comp['business_name'] : (string)$comp['name'];
                        $compCity = trim((string)($comp['city'] ?? ''));
                        $compLabel = $compName . ($compCity !== '' ? ' — ' . $compCity : '');
                    ?>
                        <option value="<?= (int)$comp['id'] ?>"<?= (string)($selectedBossId ?? '') === (string)(int)$comp['id'] ? ' selected' : '' ?>><?= e($compLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="p-field">
            <label for="reg-pass">Mot de passe (min. 6 caractères) *</label>
            <div class="pw-wrap">
                <input type="password" id="reg-pass" name="password" class="p-input" minlength="6" required autocomplete="new-password" data-password-strength="cl-pw-meter">
                <button type="button" class="pw-toggle-btn" data-toggle-pw="reg-pass" aria-label="Afficher le mot de passe">
                    <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
                </button>
            </div>
            <div class="pw-strength-meter" id="cl-pw-meter">
                <div class="pw-strength-track"><div class="pw-strength-fill"></div></div>
                <span class="pw-strength-label">Minimum 6 caractères</span>
            </div>
        </div>

        <div class="p-field">
            <label for="reg-confirm">Confirmer le mot de passe *</label>
            <div class="pw-wrap">
                <input type="password" id="reg-confirm" name="password_confirmation" class="p-input" minlength="6" required autocomplete="new-password">
                <button type="button" class="pw-toggle-btn" data-toggle-pw="reg-confirm" aria-label="Afficher la confirmation">
                    <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
                </button>
            </div>
        </div>

        <button type="submit" class="p-btn p-btn-accent" style="margin-top:6px">
            <span class="material-symbols-outlined">sms</span>
            Créer mon compte (Code SMS)
        </button>
    </form>

    <button type="button" class="p-btn p-btn-whatsapp" style="margin-top:10px" data-whatsapp-coming>
        <span class="material-symbols-outlined">chat</span>
        Continuer avec WhatsApp
    </button>
    <div id="wa-coming-notice" class="p-alert p-alert-info" style="margin-top:10px;margin-bottom:0" hidden>
        <span class="material-symbols-outlined">info</span>
        <div>La connexion directe WhatsApp sera bientôt activée. Inscrivez-vous en 10 secondes avec votre numéro +225 !</div>
    </div>
<?php endif; ?>

<p class="c-auth-footer">
    Déjà inscrit ? <a href="/client/login.php">Se connecter</a>
</p>

<?php clientAuthLayoutEnd(); ?>
