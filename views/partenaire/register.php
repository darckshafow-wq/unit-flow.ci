<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B2239">
    <title>Inscription Partenaire - UnitFlow CI</title>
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
            <h2>Devenez <span>agent partenaire</span> sur le terrain</h2>
            <p>Vendez des pass MTN, Orange et Moov sans avancer votre propre capital et percevez des commissions.</p>
            <div class="auth-points">
                <div class="auth-point"><span class="material-symbols-outlined">handshake</span><span>Le Boss configure votre plafond journalier et vos offres</span></div>
                <div class="auth-point"><span class="material-symbols-outlined">qr_code_2</span><span>Code promo unique &amp; QR code pour parrainer vos clients</span></div>
                <div class="auth-point"><span class="material-symbols-outlined">payments</span><span>Suivi transparent de votre caisse et de vos commissions</span></div>
            </div>
        </div>

        <div class="login-card">
            <div class="auth-role-tabs" aria-label="Type de compte">
                <a href="/auth/register.php" class="auth-role-tab">Boss</a>
                <a href="/client/register.php" class="auth-role-tab">Client</a>
                <a href="/partenaire/register.php" class="auth-role-tab active">Partenaire</a>
            </div>

            <h1>Inscription <span>Partenaire</span></h1>
            <p class="subtitle">Note : votre Boss peut aussi créer votre compte directement depuis son espace.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-info" style="background:#DCFCE7;color:#166534;border-color:#BBF7D0">
                    <?= e($success) ?>
                </div>
                <a href="/auth/login.php" class="btn btn-primary">Aller à la connexion</a>
            <?php else: ?>
                <form method="post" action="/partenaire/register.php">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="pt-name">Nom complet *</label>
                        <input type="text" id="pt-name" name="name" maxlength="100" required placeholder="Ex : Awa Koné" value="<?= e($fields['name']) ?>">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="pt-phone-display">Téléphone (+225) *</label>
                            <div class="ci-phone-group">
                                <span class="ci-phone-prefix">🇨🇮 +225</span>
                                <input type="tel" id="pt-phone-display" data-ci-phone="phone" inputmode="tel" required placeholder="07 00 00 10 01" value="<?= e(preg_replace('/^\+?225/', '', $fields['phone'])) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="pt-email">E-mail (optionnel)</label>
                            <input type="email" id="pt-email" name="email" maxlength="150" placeholder="awa@exemple.ci" value="<?= e($fields['email']) ?>">
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="pt-boss-id">Pour quelle entreprise déjà dans le SaaS ? *</label>
                            <select id="pt-boss-id" name="boss_id" <?= !empty($bosses) ? 'required' : '' ?>>
                                <option value="">Choisir une entreprise...</option>
                                <?php foreach ($bosses as $b):
                                    $companyName = trim((string)($b['business_name'] ?? '')) !== '' ? (string)$b['business_name'] : (string)$b['name'];
                                    $city = trim((string)($b['city'] ?? ''));
                                    $label = $companyName . ($city !== '' ? ' — ' . $city : '') . ($companyName !== $b['name'] ? ' (' . $b['name'] . ')' : '');
                                ?>
                                    <option value="<?= (int)$b['id'] ?>"<?= (string)($fields['boss_id'] ?? '') === (string)(int)$b['id'] ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                                <option value="__identifier__"<?= ($fields['boss_id'] ?? '') === '__identifier__' || (($fields['boss_id'] ?? '') === '' && ($fields['boss_identifier'] ?? '') !== '') ? ' selected' : '' ?>>Autre (téléphone ou e-mail du Boss)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="pt-zone">Où voulez-vous travailler ? (Ville / Zone / Campus) *</label>
                            <input type="text" id="pt-zone" name="zone" maxlength="100" required placeholder="Ex : Abidjan - Cocody, Bouaké, INPHB" value="<?= e($fields['zone']) ?>">
                        </div>
                    </div>

                    <div class="form-group" id="pt-boss-identifier-wrap"<?= (($fields['boss_id'] ?? '') === '__identifier__' || (($fields['boss_id'] ?? '') === '' && ($fields['boss_identifier'] ?? '') !== '') || empty($bosses)) ? '' : ' hidden' ?>>
                        <label for="pt-boss">Téléphone ou e-mail du Boss</label>
                        <input type="text" id="pt-boss" name="boss_identifier" maxlength="150" placeholder="Ex : 0700000001 ou boss@entreprise.ci" value="<?= e($fields['boss_identifier']) ?>">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="pt-pass">Mot de passe (min. 8 car.) *</label>
                            <div class="pw-wrap">
                                <input type="password" id="pt-pass" name="password" minlength="8" required autocomplete="new-password" data-password-strength="pt-pw-meter">
                                <button type="button" class="pw-toggle-btn" data-toggle-pw="pt-pass" aria-label="Afficher">
                                    <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
                                </button>
                            </div>
                            <div class="pw-strength-meter" id="pt-pw-meter">
                                <div class="pw-strength-track"><div class="pw-strength-fill"></div></div>
                                <span class="pw-strength-label">Minimum 8 caractères</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="pt-conf">Confirmer le mot de passe *</label>
                            <div class="pw-wrap">
                                <input type="password" id="pt-conf" name="password_confirmation" minlength="8" required autocomplete="new-password">
                                <button type="button" class="pw-toggle-btn" data-toggle-pw="pt-conf" aria-label="Afficher">
                                    <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Envoyer ma demande d’inscription</button>
                </form>
            <?php endif; ?>

            <p class="auth-link">Déjà partenaire ? <a href="/auth/login.php">Se connecter</a></p>
            <p class="auth-link" style="margin-top:8px"><a href="/">← Retour à l’accueil</a></p>
        </div>
    </div>
    <script src="/assets/js/auth-forms.js"></script>
    <script>
    (function () {
        var select = document.getElementById('pt-boss-id');
        var wrap = document.getElementById('pt-boss-identifier-wrap');
        var input = document.getElementById('pt-boss');
        if (!select || !wrap) return;
        function sync() {
            var isManual = select.value === '__identifier__' || select.options.length <= 2;
            wrap.hidden = !isManual;
            if (input) input.required = isManual && select.options.length <= 2;
        }
        sync();
        select.addEventListener('change', sync);
    })();
    </script>
</body>
</html>
