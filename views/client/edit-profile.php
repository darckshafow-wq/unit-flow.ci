<?php clientLayoutStart('Modifier Profil', 'profile', '/client/profil.php'); ?>

<div class="p-card">
    <h2 style="margin:0 0 14px;font-size:17px;font-weight:800;color:var(--p-primary)">Informations personnelles</h2>
    <form method="post" action="/client/modifier-profil.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="info">

        <div class="p-field">
            <label for="cl-name">Nom complet</label>
            <input type="text" id="cl-name" name="name" class="p-input" required maxlength="100" value="<?= e($client['name'] ?? '') ?>">
        </div>

        <div class="p-field">
            <label for="cl-phone">Numéro de téléphone</label>
            <input type="tel" id="cl-phone" name="phone" class="p-input" inputmode="tel" required maxlength="20" value="<?= e($client['phone'] ?? '') ?>">
        </div>

        <div class="p-field">
            <label for="cl-email">Adresse e-mail</label>
            <input type="email" id="cl-email" class="p-input" value="<?= e($client['email'] ?? '') ?>" disabled style="background:var(--p-surface-muted);color:var(--p-text-muted)">
        </div>

        <button type="submit" class="p-btn p-btn-accent">
            <span class="material-symbols-outlined">save</span>
            Enregistrer les modifications
        </button>
    </form>
</div>

<div class="p-card">
    <h2 style="margin:0 0 14px;font-size:17px;font-weight:800;color:var(--p-primary)">Changer le mot de passe</h2>
    <form method="post" action="/client/modifier-profil.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">

        <div class="p-field">
            <label for="cl-cur-pass">Mot de passe actuel</label>
            <input type="password" id="cl-cur-pass" name="current_password" class="p-input" required autocomplete="current-password">
        </div>

        <div class="p-field">
            <label for="cl-new-pass">Nouveau mot de passe (min. 8 caractères)</label>
            <input type="password" id="cl-new-pass" name="new_password" class="p-input" minlength="8" required autocomplete="new-password">
        </div>

        <div class="p-field">
            <label for="cl-conf-pass">Confirmer le nouveau mot de passe</label>
            <input type="password" id="cl-conf-pass" name="confirm_password" class="p-input" minlength="8" required autocomplete="new-password">
        </div>

        <button type="submit" class="p-btn p-btn-primary">
            <span class="material-symbols-outlined">lock_reset</span>
            Mettre à jour le mot de passe
        </button>
    </form>
</div>

<?php clientLayoutEnd(); ?>
