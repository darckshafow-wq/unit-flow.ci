<?php clientAuthLayoutStart('Mot de passe oublié', 'Récupération sécurisée de votre accès'); ?>

<h2>Mot de passe oublié</h2>

<?php if (!empty($error)): ?>
    <div class="p-alert p-alert-error">
        <span class="material-symbols-outlined">error</span>
        <div><?= e($error) ?></div>
    </div>
<?php endif; ?>

<?php if ($step === 'done'): ?>
    <div class="p-alert p-alert-success">
        <span class="material-symbols-outlined">check_circle</span>
        <div><?= e($success) ?></div>
    </div>
    <a href="/client/login.php" class="p-btn p-btn-accent">
        <span class="material-symbols-outlined">login</span>
        Aller à la connexion
    </a>
<?php elseif ($step === 'reset'): ?>
    <p class="c-auth-sub">Entrez le code de vérification à 6 chiffres et votre nouveau mot de passe.</p>
    <?php if (!empty($demoCode)): ?>
        <div class="p-alert p-alert-info">
            <span class="material-symbols-outlined">key</span>
            <div>Code de vérification temporaire : <strong style="letter-spacing:.12em"><?= e($demoCode) ?></strong></div>
        </div>
    <?php endif; ?>
    <form method="post" action="/client/mot-de-passe-oublie.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">

        <div class="p-field">
            <label for="reset-code">Code à 6 chiffres</label>
            <input type="text" id="reset-code" name="reset_code" class="p-input p-phone-big" inputmode="numeric" maxlength="6" required placeholder="000000">
        </div>

        <div class="p-field">
            <label for="reset-pass">Nouveau mot de passe (min. 8 caractères)</label>
            <input type="password" id="reset-pass" name="new_password" class="p-input" minlength="8" required autocomplete="new-password">
        </div>

        <div class="p-field">
            <label for="reset-conf">Confirmer le mot de passe</label>
            <input type="password" id="reset-conf" name="confirm_password" class="p-input" minlength="8" required autocomplete="new-password">
        </div>

        <button type="submit" class="p-btn p-btn-accent">
            <span class="material-symbols-outlined">lock_reset</span>
            Réinitialiser le mot de passe
        </button>
    </form>
<?php else: ?>
    <p class="c-auth-sub">Saisissez l’adresse e-mail ou le téléphone associé à votre compte client.</p>
    <form method="post" action="/client/mot-de-passe-oublie.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request">
        <div class="p-field">
            <label for="forgot-id">Téléphone ou e-mail</label>
            <input type="text" id="forgot-id" name="identifier" class="p-input" required placeholder="0701020304 ou nom@exemple.com" value="<?= e($identifier) ?>">
        </div>
        <button type="submit" class="p-btn p-btn-primary">
            <span class="material-symbols-outlined">send</span>
            Recevoir un code de réinitialisation
        </button>
    </form>
<?php endif; ?>

<p class="c-auth-footer">
    <a href="/client/login.php">Retour à la connexion</a>
</p>

<?php clientAuthLayoutEnd(); ?>
