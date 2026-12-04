<?php clientAuthLayoutStart('Connexion Client', 'Connectez-vous avec votre téléphone +225 ou e-mail'); ?>

<h2>Connexion Client</h2>
<p class="c-auth-sub">Entrez votre numéro de téléphone ou adresse e-mail.</p>

<?php if (!empty($error)): ?>
    <div class="p-alert p-alert-error">
        <span class="material-symbols-outlined">error</span>
        <div><?= e($error) ?></div>
    </div>
<?php endif; ?>

<form method="post" action="/client/login.php">
    <?= csrf_field() ?>
    <div class="p-field">
        <label for="login-id">Numéro de téléphone ou e-mail</label>
        <input type="text" id="login-id" name="identifier" class="p-input" required autocomplete="username" placeholder="07 01 02 03 04 ou nom@exemple.com" value="<?= e($identifier) ?>">
    </div>

    <div class="p-field">
        <label for="login-pass">Mot de passe</label>
        <div class="pw-wrap">
            <input type="password" id="login-pass" name="password" class="p-input" required autocomplete="current-password" placeholder="••••••••">
            <button type="button" class="pw-toggle-btn" data-toggle-pw="login-pass" aria-label="Afficher">
                <span class="material-symbols-outlined" style="font-size:19px">visibility</span>
            </button>
        </div>
    </div>

    <div style="text-align:right;margin:-4px 0 16px">
        <a href="/client/mot-de-passe-oublie.php" style="font-size:13px;font-weight:700;color:var(--p-primary)">Mot de passe oublié ?</a>
    </div>

    <button type="submit" class="p-btn p-btn-accent">
        <span class="material-symbols-outlined">login</span>
        Se connecter
    </button>
</form>

<p class="c-auth-footer">
    Nouveau ici ? <a href="/client/register.php">Créer un compte client</a>
</p>
<p class="c-auth-footer" style="margin-top:8px">
    <a href="/auth/login.php">Connexion Boss / Partenaire</a>
</p>

<?php clientAuthLayoutEnd(); ?>
