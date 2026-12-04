<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B2239">
    <title>Inscription Boss - UnitFlow CI</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>
    <div class="auth-shell wide">
        <div class="auth-showcase">
            <a href="/" class="auth-logo">
                <span class="auth-logo-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M6 5v8a6 6 0 0 0 12 0V5" stroke="#fff" stroke-width="3.2" stroke-linecap="round"/>
                        <circle cx="18" cy="5" r="2.2" fill="#0B2239"/>
                    </svg>
                </span>
                <span class="auth-logo-text">
                    <strong>UnitFlow <span>CI</span></strong>
                    <small>Transferts • Abonnements • Croissance</small>
                </span>
            </a>
            <h2>Créez votre <span>agence digitale</span> en Côte d’Ivoire</h2>
            <p>Votre compte démarre immédiatement sur le <strong>Plan Frère</strong> (<?= (int)($freePlan['trial_days'] ?? 15) ?> jours gratuits), évolutif à tout moment.</p>
            <div class="auth-points">
                <div class="auth-point"><span class="material-symbols-outlined">verified_user</span><span>Vérification SMS OTP +225 pour sécuriser votre activité</span></div>
                <div class="auth-point"><span class="material-symbols-outlined">account_balance</span><span>Compte Général, plafonds dynamiques et contrôle caisse</span></div>
                <div class="auth-point"><span class="material-symbols-outlined">workspace_premium</span><span>Upgrade instantané vers Starter, Pro ou Business</span></div>
            </div>
        </div>

        <div class="login-card">
            <div class="auth-role-tabs" aria-label="Type de compte">
                <a href="/auth/register.php" class="auth-role-tab active">Boss</a>
                <a href="/client/register.php" class="auth-role-tab">Client</a>
                <a href="/partenaire/register.php" class="auth-role-tab">Partenaire</a>
            </div>

            <h1>Inscription <span>Boss</span></h1>
            <p class="subtitle">Espace professionnel pour gérer votre réseau et vos ventes.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($step === 'otp'): ?>
                <div class="otp-box">
                    <p style="font-size:13.5px;color:#0B2239;font-weight:700;margin-bottom:8px">
                        Vérification SMS du numéro <?= e($otpPhone) ?>
                    </p>
                    <p style="font-size:12.5px;color:#475569;margin-bottom:12px">
                        Saisissez le code OTP à 6 chiffres envoyé par SMS pour activer votre compte Boss et votre Plan Frère.
                    </p>
                    <?php if (!empty($demoOtp)): ?>
                        <div class="alert alert-info" style="margin-bottom:12px">
                            Code SMS de vérification : <strong style="letter-spacing:.15em"><?= e($demoOtp) ?></strong>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="/auth/register.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verify_otp">
                        <div class="form-group">
                            <label for="boss-otp">Code OTP (6 chiffres)</label>
                            <input type="text" id="boss-otp" name="otp_code" class="otp-code-input" inputmode="numeric" maxlength="6" required placeholder="000000" autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary">Valider et activer le Plan Frère</button>
                    </form>
                    <div style="display:flex;justify-content:space-between;gap:10px;margin-top:12px">
                        <form method="post" action="/auth/register.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="resend_otp">
                            <button type="submit" style="border:0;background:none;color:#0B2239;font-weight:700;font-size:12.5px;cursor:pointer">Renvoyer le code</button>
                        </form>
                        <form method="post" action="/auth/register.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="back_to_form">
                            <button type="submit" style="border:0;background:none;color:#64748B;font-weight:700;font-size:12.5px;cursor:pointer">Modifier les informations</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <form method="post" action="/auth/register.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_form">

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="boss-name">Nom complet *</label>
                            <input type="text" id="boss-name" name="name" maxlength="100" required placeholder="Ex : Kouamé Yao" value="<?= e($fields['name']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="boss-biz">Nom de l’activité / Entreprise *</label>
                            <input type="text" id="boss-biz" name="business_name" maxlength="120" required placeholder="Ex : Cash Express Kouamé" value="<?= e($fields['business_name']) ?>">
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="boss-phone">Téléphone principal (+225) *</label>
                            <div class="ci-phone-group">
                                <span class="ci-phone-prefix">🇨🇮 +225</span>
                                <input type="tel" id="boss-phone-display" data-ci-phone="phone" inputmode="tel" required placeholder="07 01 02 03 04" value="<?= e(preg_replace('/^\+?225/', '', $fields['phone'])) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="boss-wa">Numéro WhatsApp (optionnel)</label>
                            <div class="ci-phone-group">
                                <span class="ci-phone-prefix">🇨🇮 +225</span>
                                <input type="tel" id="boss-wa-display" data-ci-phone="whatsapp_phone" inputmode="tel" placeholder="Si différent" value="<?= e(preg_replace('/^\+?225/', '', $fields['whatsapp_phone'])) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="boss-email">Adresse e-mail *</label>
                            <input type="email" id="boss-email" name="email" maxlength="150" required placeholder="contact@entreprise.ci" value="<?= e($fields['email']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="boss-city">Ville / Zone d’activité *</label>
                            <input type="text" id="boss-city" name="city" maxlength="80" required list="ci-cities" placeholder="Ex : Abidjan, Yamoussoukro..." value="<?= e($fields['city']) ?>">
                            <datalist id="ci-cities">
                                <option value="Abidjan">
                                <option value="Yamoussoukro">
                                <option value="Bouaké">
                                <option value="San-Pédro">
                                <option value="Daloa">
                                <option value="Korhogo">
                                <option value="Man">
                            </datalist>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="boss-ref">Comment avez-vous connu UnitFlow CI ? (optionnel)</label>
                        <select id="boss-ref" name="referral_source">
                            <option value="">Sélectionner (facultatif)</option>
                            <?php foreach (['Réseaux sociaux', 'Partenaire / Recommandation', 'Recherche Google', 'Publicité', 'Autre'] as $src): ?>
                                <option value="<?= e($src) ?>"<?= $fields['referral_source'] === $src ? ' selected' : '' ?>><?= e($src) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="boss-password">Mot de passe (min. 8 car.) *</label>
                            <div class="pw-wrap">
                                <input type="password" id="boss-password" name="password" minlength="8" required autocomplete="new-password" data-password-strength="boss-pw-meter">
                                <button type="button" class="pw-toggle-btn" data-toggle-pw="boss-password" aria-label="Afficher le mot de passe">
                                    <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
                                </button>
                            </div>
                            <div class="pw-strength-meter" id="boss-pw-meter">
                                <div class="pw-strength-track"><div class="pw-strength-fill"></div></div>
                                <span class="pw-strength-label">Minimum 8 caractères</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="boss-password-confirm">Confirmer le mot de passe *</label>
                            <div class="pw-wrap">
                                <input type="password" id="boss-password-confirm" name="password_confirmation" minlength="8" required autocomplete="new-password">
                                <button type="button" class="pw-toggle-btn" data-toggle-pw="boss-password-confirm" aria-label="Afficher la confirmation">
                                    <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" <?= !$freePlan || (int)$freePlan['price_trial'] !== 0 || (int)$freePlan['trial_days'] < 1 ? 'disabled' : '' ?>>
                        Continuer (Vérification SMS) →
                    </button>
                </form>

                <button type="button" class="btn btn-whatsapp-auth" data-whatsapp-coming>
                    <span class="material-symbols-outlined" style="font-size:20px">chat</span>
                    Continuer avec WhatsApp
                </button>
                <div id="wa-coming-notice" class="alert alert-info" style="margin-top:10px;margin-bottom:0" hidden>
                    L’authentification directe WhatsApp arrive bientôt. Utilisez votre numéro +225 ci-dessus !
                </div>
            <?php endif; ?>

            <p class="auth-link">Vous avez déjà un compte ? <a href="/auth/login.php">Se connecter</a></p>
            <p class="auth-link" style="margin-top:8px"><a href="/">← Retour à l’accueil</a></p>
        </div>
    </div>
    <script src="/assets/js/auth-forms.js"></script>
</body>
</html>
